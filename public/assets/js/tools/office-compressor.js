/**
 * Mesin kompres & verifikasi dokumen Office (PPTX, DOCX, XLSX) di browser memakai JSZip lokal.
 * - Anti zip-bomb sebelum dekompresi (maks. 1.000 entri, 500 MB terdekompresi, tolak path traversal)
 * - Hanya memproses JPEG (EXIF=1, hemat >= 10%) dan PNG (hanya perkecil resolusi, transparansi utuh, lebih kecil)
 *   di dalam folder ppt/media/, word/media/, atau xl/media/
 * - Nama entri, urutan entri ([Content_Types].xml pertama), dan seluruh XML/relasi tidak pernah diubah
 * - Dikemas ulang dengan DEFLATE level 9 dan wajib lolos verifikasi reload JSZip sebelum ditawarkan
 */

import { LIMITS } from './core/limits.js';
import {
  COMPRESS_LEVELS,
  MAX_COMPRESS_ATTEMPTS,
  buildCompressionLadder,
  chooseInitialLadderIndex,
  chooseNextLadderStep,
} from './core/compress-levels.js';
import { computeCompressedImageDimensions } from './core/pdf-compress-logic.js';
import {
  DOC_COMPRESS_MICROCOPY,
  OFFICE_MIMES,
  inspectOfficeZipEntries,
} from './core/doc-type-detector.js';
import {
  checkOfficeMediaEligibility,
  evaluateOfficeCompressionOutcome,
  isOfficeArchiveSmallerEnough,
  shouldReplaceOfficeMedia,
} from './core/office-compress-logic.js';
import { releaseCanvas } from './core/lifecycle.js';
import { loadJsZip } from './core/loader.js';

async function decodeImageNoExif(bytes, mime, lifecycle) {
  const blob = new Blob([bytes], { type: mime });
  try {
    const bmp = await createImageBitmap(blob, { imageOrientation: 'none' });
    return lifecycle.trackBitmap(bmp);
  } catch (err) {
    if (err instanceof TypeError) {
      const bmp = await createImageBitmap(blob);
      return lifecycle.trackBitmap(bmp);
    }
    throw err;
  }
}

async function encodeCanvasBytes(bitmap, width, height, mime, quality, transparent, lifecycle) {
  const canvas = lifecycle.trackCanvas(document.createElement('canvas'));
  try {
    canvas.width = Math.max(1, width);
    canvas.height = Math.max(1, height);
    const ctx = canvas.getContext('2d', { alpha: transparent });
    if (!ctx) {
      throw new Error('Kanvas browser tidak tersedia.');
    }

    if (transparent) {
      ctx.clearRect(0, 0, canvas.width, canvas.height);
    } else {
      ctx.fillStyle = '#ffffff';
      ctx.fillRect(0, 0, canvas.width, canvas.height);
    }

    ctx.imageSmoothingEnabled = true;
    ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);

    const outBlob = await new Promise((resolve, reject) => {
      canvas.toBlob(
        (b) => (b ? resolve(b) : reject(new Error('Gagal mengenkode gambar media Office.'))),
        mime,
        quality
      );
    });

    const buf = await outBlob.arrayBuffer();
    return new Uint8Array(buf);
  } finally {
    lifecycle.untrackCanvas(canvas);
    releaseCanvas(canvas);
  }
}

/**
 * Verifikasi wajib arsip Office hasil kompres:
 * Muat ulang dengan JSZip, pastikan lolos pemeriksaan struktur ([Content_Types].xml & bagian utama format ada),
 * serta jumlah entri sama persis dengan arsip asal.
 */
export async function verifyCompressedOfficeBytes(candidateBytes, expectedKind, expectedEntryCount) {
  try {
    const JSZip = await loadJsZip();
    const reloaded = await JSZip.loadAsync(candidateBytes);
    const rawEntries = Object.values(reloaded.files).map((entry) => ({
      name: entry.unsafeOriginalName || entry.name,
      dir: Boolean(entry.dir),
      uncompressedSize:
        entry._data && typeof entry._data.uncompressedSize === 'number'
          ? entry._data.uncompressedSize
          : 0,
    }));

    if (expectedEntryCount > 0 && rawEntries.length !== expectedEntryCount) {
      return false;
    }

    const check = inspectOfficeZipEntries(rawEntries);
    return check.ok && check.kind === expectedKind;
  } catch (_err) {
    return false;
  }
}

/**
 * Kemas ulang arsip Office dengan DEFLATE level 9, mempertahankan urutan entri asli
 * dan memastikan [Content_Types].xml selalu berada pada urutan pertama.
 */
async function repackOfficeZip(JSZip, srcZip, replacements, tracker) {
  const outZip = new JSZip();
  const originalKeys = Object.keys(srcZip.files);

  const contentTypesKey =
    originalKeys.find((k) => k.replace(/\\/g, '/').toLowerCase() === '[content_types].xml') || null;

  const orderedKeys = contentTypesKey
    ? [contentTypesKey, ...originalKeys.filter((k) => k !== contentTypesKey)]
    : originalKeys;

  for (let i = 0; i < orderedKeys.length; i += 1) {
    if (i % 25 === 0) {
      await tracker.breathe();
    }
    const key = orderedKeys[i];
    const origEntry = srcZip.files[key];
    if (!origEntry) {
      continue;
    }

    const entryDate = origEntry.date instanceof Date ? origEntry.date : new Date();

    if (origEntry.dir) {
      outZip.file(key, new Uint8Array(0), {
        dir: true,
        date: entryDate,
        createFolders: false,
      });
      continue;
    }

    const payload = replacements.has(key)
      ? replacements.get(key)
      : await origEntry.async('uint8array');

    outZip.file(key, payload, {
      binary: true,
      date: entryDate,
      createFolders: false,
      compression: 'DEFLATE',
      compressionOptions: { level: 9 },
    });
  }

  await tracker.breathe();
  const outBytes = await outZip.generateAsync({
    type: 'uint8array',
    compression: 'DEFLATE',
    compressionOptions: { level: 9 },
  });
  tracker.throwIfAborted();

  return outBytes;
}

/**
 * Estimasi proyeksi ukuran pada dokumen Office besar yang memiliki >= 5 gambar JPEG layak.
 */
async function estimateOfficeSampleProjection(sourceBytesLen, mediaRecords, lifecycle, tracker) {
  const jpegRecords = mediaRecords.filter((r) => r.mediaType === 'jpeg');
  if (jpegRecords.length < 5 || sourceBytesLen < 2 * 1024 * 1024) {
    return { estimatedBalancedBytes: null, estimatedCompactBytes: null };
  }

  const sorted = [...jpegRecords].sort((a, b) => b.bytes.byteLength - a.bytes.byteLength);
  const picks = [sorted[0], sorted[Math.floor(sorted.length / 2)], sorted[sorted.length - 1]];

  const totalJpegOrig = jpegRecords.reduce((acc, r) => acc + r.bytes.byteLength, 0);
  const nonJpegOverhead = Math.max(0, sourceBytesLen - totalJpegOrig);

  let sampleOrig = 0;
  let sampleBal = 0;
  let sampleComp = 0;

  for (const sample of picks) {
    tracker.throwIfAborted();
    let bmp = null;
    try {
      sampleOrig += sample.bytes.byteLength;
      bmp = await decodeImageNoExif(sample.bytes, 'image/jpeg', lifecycle);

      const dBal = computeCompressedImageDimensions(
        bmp.width,
        bmp.height,
        COMPRESS_LEVELS.balanced.maxDimensionPx,
        LIMITS.MAX_CANVAS_PIXELS
      );
      const bBal = await encodeCanvasBytes(
        bmp,
        dBal.width,
        dBal.height,
        'image/jpeg',
        COMPRESS_LEVELS.balanced.jpegQuality,
        false,
        lifecycle
      );
      sampleBal += shouldReplaceOfficeMedia({
        mediaType: 'jpeg',
        originalBytes: sample.bytes.byteLength,
        candidateBytes: bBal.byteLength,
      }).replace
        ? bBal.byteLength
        : sample.bytes.byteLength;

      const dComp = computeCompressedImageDimensions(
        bmp.width,
        bmp.height,
        COMPRESS_LEVELS.compact.maxDimensionPx,
        LIMITS.MAX_CANVAS_PIXELS
      );
      const bComp = await encodeCanvasBytes(
        bmp,
        dComp.width,
        dComp.height,
        'image/jpeg',
        COMPRESS_LEVELS.compact.jpegQuality,
        false,
        lifecycle
      );
      sampleComp += shouldReplaceOfficeMedia({
        mediaType: 'jpeg',
        originalBytes: sample.bytes.byteLength,
        candidateBytes: bComp.byteLength,
      }).replace
        ? bComp.byteLength
        : sample.bytes.byteLength;
    } catch (_e) {
      return { estimatedBalancedBytes: null, estimatedCompactBytes: null };
    } finally {
      if (bmp) {
        lifecycle.closeBitmap(bmp);
      }
    }
    await tracker.breathe();
  }

  if (sampleOrig <= 0) {
    return { estimatedBalancedBytes: null, estimatedCompactBytes: null };
  }

  return {
    estimatedBalancedBytes: Math.round(nonJpegOverhead + totalJpegOrig * (sampleBal / sampleOrig)),
    estimatedCompactBytes: Math.round(nonJpegOverhead + totalJpegOrig * (sampleComp / sampleOrig)),
  };
}

/**
 * Orkestrator kompresi satu dokumen Office (PPTX, DOCX, XLSX) dengan tangga percobaan (maks. 4),
 * pembersihan memori per gambar, dan verifikasi wajib.
 *
 * @param {{
 *   file: Blob,
 *   fileName: string,
 *   expectedKind: 'pptx'|'docx'|'xlsx',
 *   hasTarget: boolean,
 *   targetBytes: number|null,
 *   targetLabel: string|null,
 *   manualLevel: 'balanced'|'compact'|'extreme',
 *   lifecycle: ReturnType<import('./core/lifecycle.js').createLifecycle>,
 *   tracker: ReturnType<import('./core/progress.js').createProgressTracker>,
 *   onProgress?: (info: {
 *     attempt: number,
 *     maxAttempts: number,
 *     stepLabel: string,
 *     itemCurrent: number,
 *     itemTotal: number,
 *     itemText: string
 *   }) => void
 * }} params
 */
export async function compressSingleOfficeFile(params) {
  const {
    file,
    fileName,
    expectedKind,
    hasTarget,
    targetBytes,
    targetLabel,
    manualLevel,
    lifecycle,
    tracker,
    onProgress,
  } = params;

  const JSZip = await loadJsZip();
  const sourceBuf = await file.arrayBuffer();
  const sourceBytes = new Uint8Array(sourceBuf);
  const originalBytes = sourceBytes.byteLength;

  tracker.throwIfAborted();

  const srcZip = await JSZip.loadAsync(sourceBytes);
  const allEntries = Object.values(srcZip.files);
  const entryMeta = allEntries.map((entry) => ({
    name: entry.unsafeOriginalName || entry.name,
    dir: Boolean(entry.dir),
    uncompressedSize:
      entry._data && typeof entry._data.uncompressedSize === 'number'
        ? entry._data.uncompressedSize
        : 0,
  }));

  // 1. Perlindungan zip bomb SEBELUM mendekompres isi berkas apa pun
  const preCheck = inspectOfficeZipEntries(entryMeta, { fileName });
  if (!preCheck.ok) {
    throw new Error(preCheck.message || DOC_COMPRESS_MICROCOPY.SUSPICIOUS_ZIP);
  }

  // Baca [Content_Types].xml untuk memastikan tidak ada tipe konten makro tersembunyi
  const ctKey = Object.keys(srcZip.files).find(
    (k) => k.replace(/\\/g, '/').toLowerCase() === '[content_types].xml'
  );
  if (ctKey) {
    const ctXml = await srcZip.files[ctKey].async('string');
    const fullCheck = inspectOfficeZipEntries(entryMeta, { fileName, contentTypesXml: ctXml });
    if (!fullCheck.ok) {
      throw new Error(fullCheck.message || DOC_COMPRESS_MICROCOPY.MACRO);
    }
  }

  const kind = preCheck.kind || expectedKind;
  const mediaPrefix = preCheck.mediaPrefix;
  const expectedEntryCount = allEntries.length;

  // 2. Pindai seluruh entri di folder media (ppt/media/, word/media/, xl/media/)
  const eligibleMedia = [];
  const skippedReasons = {};
  let skippedImages = 0;
  let avBytes = 0;
  let avCount = 0;

  for (const [key, zipEntry] of Object.entries(srcZip.files)) {
    if (zipEntry.dir) {
      continue;
    }
    const quick = checkOfficeMediaEligibility(key, null, mediaPrefix);
    if (!quick.inMediaFolder) {
      continue;
    }

    await tracker.breathe();
    const rawBytes = await zipEntry.async('uint8array');

    if (quick.mediaType === 'video_audio') {
      avCount += 1;
      avBytes += rawBytes.byteLength;
      continue;
    }

    const fullElig = checkOfficeMediaEligibility(key, rawBytes, mediaPrefix);
    if (!fullElig.eligible) {
      skippedImages += 1;
      const reason = fullElig.reason || 'unsupported_media_format';
      skippedReasons[reason] = (skippedReasons[reason] || 0) + 1;
      continue;
    }

    eligibleMedia.push({
      key,
      mediaType: /** @type {'jpeg'|'png'} */ (fullElig.mediaType),
      bytes: rawBytes,
    });
  }

  const ladder = buildCompressionLadder({
    hasTarget,
    manualLevel,
    allowRaster: false,
    docKind: kind,
  });

  const plannedMaxAttempts = Math.min(MAX_COMPRESS_ATTEMPTS, ladder.length);

  let est = { estimatedBalancedBytes: null, estimatedCompactBytes: null };
  if (hasTarget && eligibleMedia.length >= 5) {
    est = await estimateOfficeSampleProjection(originalBytes, eligibleMedia, lifecycle, tracker);
  }

  let stepIndex = chooseInitialLadderIndex({
    ladder,
    estimatedBalancedBytes: est.estimatedBalancedBytes,
    estimatedCompactBytes: est.estimatedCompactBytes,
    targetBytes,
    eligibleImages: eligibleMedia.length,
  });

  let attemptsUsed = 0;
  let bestCandidate = null;
  let hadVerificationFailure = false;

  while (
    eligibleMedia.length > 0 &&
    stepIndex !== null &&
    stepIndex < ladder.length &&
    attemptsUsed < MAX_COMPRESS_ATTEMPTS
  ) {
    tracker.throwIfAborted();
    const step = ladder[stepIndex];
    const level = step.level;
    attemptsUsed += 1;

    const emitItem = (itemCurrent, itemTotal, itemText) => {
      if (typeof onProgress === 'function') {
        onProgress({
          attempt: attemptsUsed,
          maxAttempts: plannedMaxAttempts,
          stepLabel: step.stepLabel,
          itemCurrent,
          itemTotal,
          itemText,
        });
      }
    };

    const replacements = new Map();
    let replacedImages = 0;

    for (let idx = 0; idx < eligibleMedia.length; idx += 1) {
      const media = eligibleMedia[idx];
      emitItem(idx + 1, eligibleMedia.length, `Gambar ${idx + 1} dari ${eligibleMedia.length}`);
      await tracker.breathe();

      let bmp = null;
      try {
        const mime = media.mediaType === 'png' ? 'image/png' : 'image/jpeg';
        bmp = await decodeImageNoExif(media.bytes, mime, lifecycle);

        const dims = computeCompressedImageDimensions(
          bmp.width,
          bmp.height,
          level.maxDimensionPx,
          LIMITS.MAX_CANVAS_PIXELS
        );

        // PNG hanya diproses bila sisi terpanjang melebihi batas tingkat (diperkecil resolusinya)
        if (media.mediaType === 'png' && !dims.resized) {
          lifecycle.closeBitmap(bmp);
          bmp = null;
          continue;
        }

        const encoded = await encodeCanvasBytes(
          bmp,
          dims.width,
          dims.height,
          mime,
          media.mediaType === 'jpeg' ? level.jpegQuality : undefined,
          media.mediaType === 'png',
          lifecycle
        );

        lifecycle.closeBitmap(bmp);
        bmp = null;

        const decision = shouldReplaceOfficeMedia({
          mediaType: media.mediaType,
          originalBytes: media.bytes.byteLength,
          candidateBytes: encoded.byteLength,
          wasResized: dims.resized,
        });

        if (decision.replace) {
          replacements.set(media.key, encoded);
          replacedImages += 1;
        }
      } catch (_mediaErr) {
        tracker.throwIfAborted();
      } finally {
        if (bmp) {
          lifecycle.closeBitmap(bmp);
        }
      }
    }

    let verifiedAttemptBytes = null;

    if (replacedImages > 0) {
      emitItem(eligibleMedia.length, eligibleMedia.length, 'Mengemas ulang dokumen Office...');
      const repackedBytes = await repackOfficeZip(JSZip, srcZip, replacements, tracker);

      if (isOfficeArchiveSmallerEnough(originalBytes, repackedBytes.byteLength)) {
        emitItem(eligibleMedia.length, eligibleMedia.length, 'Memeriksa keutuhan dokumen...');
        const valid = await verifyCompressedOfficeBytes(repackedBytes, kind, expectedEntryCount);

        if (valid) {
          verifiedAttemptBytes = repackedBytes.byteLength;
          if (!bestCandidate || repackedBytes.byteLength < bestCandidate.bytes.byteLength) {
            bestCandidate = {
              bytes: repackedBytes,
              levelKey: step.levelKey,
              levelLabel: level.label,
              replacedImages,
            };
          }
        } else {
          hadVerificationFailure = true;
        }
      }
    }

    const nextDecision = chooseNextLadderStep({
      ladder,
      currentIndex: stepIndex,
      attemptsUsed,
      maxAttempts: MAX_COMPRESS_ATTEMPTS,
      targetBytes: hasTarget ? targetBytes : null,
      originalBytes,
      lastResultBytes: verifiedAttemptBytes,
      eligibleImages: eligibleMedia.length,
    });

    if (nextDecision.done) {
      break;
    }
    stepIndex = nextDecision.nextIndex;
  }

  if (!bestCandidate && hadVerificationFailure) {
    return {
      verificationFailed: true,
      errorMessage: DOC_COMPRESS_MICROCOPY.VERIFICATION_FAILED,
      blob: null,
      outcome: null,
    };
  }

  const outcome = evaluateOfficeCompressionOutcome({
    kind,
    originalBytes,
    candidateBytes: bestCandidate ? bestCandidate.bytes.byteLength : null,
    targetBytes: hasTarget ? targetBytes : null,
    targetLabel,
    levelLabel: bestCandidate ? bestCandidate.levelLabel : null,
    replacedImages: bestCandidate ? bestCandidate.replacedImages : 0,
    skippedImages,
    skippedReasons,
    avBytes,
    avCount,
  });

  const mime = OFFICE_MIMES[kind] || 'application/octet-stream';

  return {
    verificationFailed: false,
    errorMessage: null,
    blob: outcome.useCandidate && bestCandidate ? new Blob([bestCandidate.bytes], { type: mime }) : null,
    outcome,
    levelLabel: bestCandidate ? bestCandidate.levelLabel : null,
    attemptsUsed,
  };
}
