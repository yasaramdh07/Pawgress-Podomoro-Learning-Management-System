/**
 * Mesin kompres & verifikasi PDF di browser untuk fitur Kompres Dokumen (Task 28).
 * Mendukung:
 * - Strategi 1 "Hemat gambar" (pdf-lib PDFRawStream replacement untuk JPEG DeviceRGB 8-bit layak)
 * - Strategi 2 "Jadikan gambar" (pdf.js -> JPEG -> pdf-lib dengan ukuran poin asli, hanya atas izin)
 * - Estimasi sampel pada PDF besar bertarget ukuran
 * - Tangga percobaan maksimal 4 percobaan penuh per berkas
 * - Verifikasi wajib (reload pdf-lib + render halaman 1 pdf.js bukan kanvas kosong)
 */

import { LIMITS } from './core/limits.js';
import {
  COMPRESS_LEVELS,
  COMPRESS_STRATEGIES,
  MAX_COMPRESS_ATTEMPTS,
  MIN_IMAGE_SAVINGS_RATIO,
  buildCompressionLadder,
  chooseInitialLadderIndex,
  chooseNextLadderStep,
} from './core/compress-levels.js';
import {
  checkPdfImageEligibility,
  computeCompressedImageDimensions,
  computeRasterPageDimensions,
  evaluateCompressionOutcome,
  shouldReplaceCompressedImage,
} from './core/pdf-compress-logic.js';
import { DOC_COMPRESS_MICROCOPY } from './core/doc-type-detector.js';
import { releaseCanvas } from './core/lifecycle.js';
import { loadPdfJs, loadPdfLib } from './core/loader.js';

/**
 * Decode byte JPEG mentah tanpa menerapkan orientasi EXIF (seperti pembaca PDF standar).
 */
async function decodeRawJpegNoExif(jpegBytes, lifecycle) {
  const blob = new Blob([jpegBytes], { type: 'image/jpeg' });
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

async function encodeBitmapToJpegBytes(bitmap, targetWidth, targetHeight, quality, lifecycle) {
  const canvas = lifecycle.trackCanvas(document.createElement('canvas'));
  try {
    canvas.width = Math.max(1, targetWidth);
    canvas.height = Math.max(1, targetHeight);
    const ctx = canvas.getContext('2d', { alpha: false });
    if (!ctx) {
      throw new Error('Kanvas browser tidak tersedia.');
    }

    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.imageSmoothingEnabled = true;
    ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);

    const outBlob = await new Promise((resolve, reject) => {
      canvas.toBlob(
        (b) => (b ? resolve(b) : reject(new Error('Gagal mengenkode kanvas JPEG.'))),
        'image/jpeg',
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
 * Ubah PDFDict stream pdf-lib menjadi objek JS biasa untuk diuji oleh checkPdfImageEligibility.
 */
function extractPlainImageDict(PDFLib, dict, context, isSmaskTarget) {
  const N = (name) => PDFLib.PDFName.of(name);

  const subtypeObj = dict.lookup(N('Subtype'));
  const subtype = subtypeObj instanceof PDFLib.PDFName ? subtypeObj.decodeText() : null;
  if (subtype !== 'Image') {
    return { subtype };
  }

  // Filter: bisa PDFName tunggal atau PDFArray
  const filterObj = dict.lookup(N('Filter'));
  let filters = [];
  if (filterObj instanceof PDFLib.PDFName) {
    filters = [filterObj.decodeText()];
  } else if (filterObj instanceof PDFLib.PDFArray) {
    const arr = filterObj.asArray();
    filters = arr.map((el) => {
      const resolved = el instanceof PDFLib.PDFRef ? context.lookup(el) : el;
      return resolved instanceof PDFLib.PDFName ? resolved.decodeText() : String(resolved || '');
    });
  }

  // ColorSpace: bisa PDFName (/DeviceRGB) atau PDFArray ([/Indexed ...], [/ICCBased ...])
  const csObj = dict.lookup(N('ColorSpace'));
  let colorSpace = null;
  if (csObj instanceof PDFLib.PDFName) {
    colorSpace = csObj.decodeText();
  } else if (csObj instanceof PDFLib.PDFArray) {
    const arr = csObj.asArray();
    const first = arr[0] instanceof PDFLib.PDFRef ? context.lookup(arr[0]) : arr[0];
    colorSpace = [first instanceof PDFLib.PDFName ? first.decodeText() : String(first || '')];
  } else if (csObj) {
    colorSpace = String(csObj);
  }

  const bpcObj = dict.lookup(N('BitsPerComponent'));
  const bitsPerComponent = bpcObj instanceof PDFLib.PDFNumber ? bpcObj.asNumber() : null;

  const hasDecode = dict.has(N('Decode')) || dict.has(N('D'));
  const hasMask = dict.has(N('Mask'));

  let imageMask = false;
  if (dict.has(N('ImageMask')) || dict.has(N('IM'))) {
    const imObj = dict.lookup(N('ImageMask')) || dict.lookup(N('IM'));
    imageMask = imObj === PDFLib.PDFBool.True || String(imObj) === 'true';
  }

  return {
    subtype,
    filters,
    colorSpace,
    bitsPerComponent,
    hasDecode,
    hasMask,
    imageMask,
    isSmaskTarget: Boolean(isSmaskTarget),
  };
}

/**
 * Pindai seluruh objek tidak langsung di dalam PDFDocument untuk memetakan stream gambar layak & dilewati.
 */
function scanPdfImageStreams(PDFLib, pdfDoc) {
  const indirectObjects = pdfDoc.context.enumerateIndirectObjects();
  const smaskKey = PDFLib.PDFName.of('SMask');
  const smaskRefTags = new Set();

  // Lintasan 1: kumpulkan semua objek yang menjadi target /SMask
  for (const [, obj] of indirectObjects) {
    const dict = obj instanceof PDFLib.PDFDict ? obj : (obj && obj.dict instanceof PDFLib.PDFDict ? obj.dict : null);
    if (!dict) {
      continue;
    }
    const smaskRef = dict.get(smaskKey);
    if (smaskRef instanceof PDFLib.PDFRef) {
      smaskRefTags.add(smaskRef.toString());
    }
  }

  const eligibleStreams = [];
  const skippedReasons = {};
  let skippedImages = 0;

  // Lintasan 2: evaluasi setiap PDFRawStream bertipe /Subtype /Image
  for (const [ref, obj] of indirectObjects) {
    if (!(obj instanceof PDFLib.PDFRawStream)) {
      continue;
    }

    const plainDict = extractPlainImageDict(
      PDFLib,
      obj.dict,
      pdfDoc.context,
      smaskRefTags.has(ref.toString())
    );

    if (plainDict.subtype !== 'Image') {
      continue;
    }

    const check = checkPdfImageEligibility(plainDict);
    if (!check.eligible) {
      const reason = check.reason || 'other';
      skippedReasons[reason] = (skippedReasons[reason] || 0) + 1;
      skippedImages += 1;
      continue;
    }

    eligibleStreams.push({
      ref,
      stream: obj,
      byteLength: obj.getContentsSize(),
    });
  }

  return {
    eligibleStreams,
    skippedImages,
    skippedReasons,
  };
}

/**
 * Periksa apakah kanvas memiliki piksel yang tidak sepenuhnya putih polos (#ffffff).
 */
function canvasHasVisibleContent(ctx, width, height) {
  if (width <= 0 || height <= 0) {
    return false;
  }
  const data = ctx.getImageData(0, 0, width, height).data;
  for (let i = 0; i < data.length; i += 4) {
    const r = data[i];
    const g = data[i + 1];
    const b = data[i + 2];
    const a = data[i + 3];
    if (a > 0 && (r < 252 || g < 252 || b < 252)) {
      return true;
    }
  }
  return false;
}

/**
 * Render halaman pertama PDF ke kanvas kecil untuk memverifikasi keutuhan & keberadaan isi visual.
 */
async function probeFirstPageRender(pdfBytes, lifecycle) {
  let pdfDoc = null;
  let page = null;
  let canvas = null;

  try {
    const pdfjs = await loadPdfJs();
    const loadingTask = pdfjs.getDocument({
      data: new Uint8Array(pdfBytes.slice(0)),
      isEvalSupported: false,
    });
    pdfDoc = lifecycle.trackPdfDocument(await loadingTask.promise);
    if (pdfDoc.numPages < 1) {
      return { ok: false, numPages: 0, hasInk: false };
    }

    page = await pdfDoc.getPage(1);
    const vp1 = page.getViewport({ scale: 1 });
    const scale = 180 / Math.max(1, vp1.width, vp1.height);
    const viewport = page.getViewport({ scale });

    canvas = lifecycle.trackCanvas(document.createElement('canvas'));
    canvas.width = Math.max(1, Math.round(viewport.width));
    canvas.height = Math.max(1, Math.round(viewport.height));

    const ctx = canvas.getContext('2d', { alpha: false, willReadFrequently: true });
    if (!ctx) {
      return { ok: false, numPages: pdfDoc.numPages, hasInk: false };
    }

    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    await page.render({ canvasContext: ctx, viewport }).promise;

    const hasInk = canvasHasVisibleContent(ctx, canvas.width, canvas.height);
    return { ok: true, numPages: pdfDoc.numPages, hasInk };
  } catch (_err) {
    return { ok: false, numPages: 0, hasInk: false };
  } finally {
    if (page && typeof page.cleanup === 'function') {
      try {
        page.cleanup();
      } catch (_e) {
        // abaikan
      }
    }
    if (canvas) {
      lifecycle.untrackCanvas(canvas);
      releaseCanvas(canvas);
    }
    if (pdfDoc) {
      await lifecycle.destroyPdfDocument(pdfDoc);
    }
  }
}

/**
 * Verifikasi wajib hasil PDF:
 * 1) Muat ulang dengan pdf-lib tanpa galat dan jumlah halaman utuh
 * 2) Render halaman pertama dengan pdf.js tanpa galat dan tidak kosong bila halaman asal memiliki isi visual
 */
export async function verifyCompressedPdfBytes(candidateBytes, expectedPageCount, sourceHasInkOnPage1, lifecycle) {
  try {
    const PDFLib = await loadPdfLib();
    const reloaded = await PDFLib.PDFDocument.load(candidateBytes, { updateMetadata: false });
    if (reloaded.getPageCount() !== expectedPageCount) {
      return false;
    }

    const renderProbe = await probeFirstPageRender(candidateBytes, lifecycle);
    if (!renderProbe.ok || renderProbe.numPages !== expectedPageCount) {
      return false;
    }

    if (sourceHasInkOnPage1 && !renderProbe.hasInk) {
      return false;
    }

    return true;
  } catch (_err) {
    return false;
  }
}

/**
 * Estimasi cepat dari maksimal 3 sampel gambar JPEG terbesar untuk membantu memilih langkah awal tangga
 * pada berkas PDF besar yang memakai target ukuran.
 */
async function estimateSampleProjection(sourceBytes, eligibleStreams, lifecycle, tracker) {
  if (eligibleStreams.length < 5 || sourceBytes.byteLength < 2 * 1024 * 1024) {
    return { estimatedBalancedBytes: null, estimatedCompactBytes: null };
  }

  const sorted = [...eligibleStreams].sort((a, b) => b.byteLength - a.byteLength);
  const picks = [
    sorted[0],
    sorted[Math.floor(sorted.length / 2)],
    sorted[sorted.length - 1],
  ];

  const totalEligibleOrig = eligibleStreams.reduce((acc, s) => acc + s.byteLength, 0);
  const nonEligibleOverhead = Math.max(0, sourceBytes.byteLength - totalEligibleOrig);

  let sampleOrigSum = 0;
  let sampleBalancedSum = 0;
  let sampleCompactSum = 0;

  for (const sample of picks) {
    tracker.throwIfAborted();
    let bmp = null;
    try {
      const raw = sample.stream.getContents();
      sampleOrigSum += raw.byteLength;
      bmp = await decodeRawJpegNoExif(raw, lifecycle);

      const dimsBal = computeCompressedImageDimensions(
        bmp.width,
        bmp.height,
        COMPRESS_LEVELS.balanced.maxDimensionPx,
        LIMITS.MAX_CANVAS_PIXELS
      );
      const bytesBal = await encodeBitmapToJpegBytes(
        bmp,
        dimsBal.width,
        dimsBal.height,
        COMPRESS_LEVELS.balanced.jpegQuality,
        lifecycle
      );
      const useBal = shouldReplaceCompressedImage(raw.byteLength, bytesBal.byteLength).replace
        ? bytesBal.byteLength
        : raw.byteLength;
      sampleBalancedSum += useBal;

      const dimsComp = computeCompressedImageDimensions(
        bmp.width,
        bmp.height,
        COMPRESS_LEVELS.compact.maxDimensionPx,
        LIMITS.MAX_CANVAS_PIXELS
      );
      const bytesComp = await encodeBitmapToJpegBytes(
        bmp,
        dimsComp.width,
        dimsComp.height,
        COMPRESS_LEVELS.compact.jpegQuality,
        lifecycle
      );
      const useComp = shouldReplaceCompressedImage(raw.byteLength, bytesComp.byteLength).replace
        ? bytesComp.byteLength
        : raw.byteLength;
      sampleCompactSum += useComp;
    } catch (_e) {
      return { estimatedBalancedBytes: null, estimatedCompactBytes: null };
    } finally {
      if (bmp) {
        lifecycle.closeBitmap(bmp);
      }
    }
    await tracker.breathe();
  }

  if (sampleOrigSum <= 0) {
    return { estimatedBalancedBytes: null, estimatedCompactBytes: null };
  }

  const balRatio = sampleBalancedSum / sampleOrigSum;
  const compRatio = sampleCompactSum / sampleOrigSum;

  return {
    estimatedBalancedBytes: Math.round(nonEligibleOverhead + totalEligibleOrig * balRatio),
    estimatedCompactBytes: Math.round(nonEligibleOverhead + totalEligibleOrig * compRatio),
  };
}

/**
 * Jalankan satu percobaan Strategi 1 ("Hemat gambar").
 */
async function executeImageRecompressAttempt({ sourceBytes, level, lifecycle, tracker, onItemProgress }) {
  const PDFLib = await loadPdfLib();
  const pdfDoc = await PDFLib.PDFDocument.load(sourceBytes, { updateMetadata: false });
  const scan = scanPdfImageStreams(PDFLib, pdfDoc);

  const totalImages = scan.eligibleStreams.length;
  if (totalImages === 0) {
    return {
      changed: false,
      bytes: null,
      eligibleImages: 0,
      replacedImages: 0,
      skippedImages: scan.skippedImages,
      skippedReasons: scan.skippedReasons,
    };
  }

  let replacedImages = 0;
  let unreplacedEligible = 0;
  const N = (name) => PDFLib.PDFName.of(name);

  for (let idx = 0; idx < totalImages; idx += 1) {
    const entry = scan.eligibleStreams[idx];
    if (typeof onItemProgress === 'function') {
      onItemProgress(idx + 1, totalImages, `Gambar ${idx + 1} dari ${totalImages}`);
    }
    await tracker.breathe();

    let bmp = null;
    try {
      const rawJpeg = entry.stream.getContents();
      bmp = await decodeRawJpegNoExif(rawJpeg, lifecycle);

      const dims = computeCompressedImageDimensions(
        bmp.width,
        bmp.height,
        level.maxDimensionPx,
        LIMITS.MAX_CANVAS_PIXELS
      );

      const newJpeg = await encodeBitmapToJpegBytes(
        bmp,
        dims.width,
        dims.height,
        level.jpegQuality,
        lifecycle
      );

      lifecycle.closeBitmap(bmp);
      bmp = null;

      const decision = shouldReplaceCompressedImage(
        rawJpeg.byteLength,
        newJpeg.byteLength,
        MIN_IMAGE_SAVINGS_RATIO
      );

      if (decision.replace) {
        // Klon dictionary asli agar referensi /SMask dan atribut lain tetap utuh
        const updatedDict = entry.stream.dict.clone(pdfDoc.context);
        updatedDict.set(N('Subtype'), N('Image'));
        updatedDict.set(N('Width'), PDFLib.PDFNumber.of(dims.width));
        updatedDict.set(N('Height'), PDFLib.PDFNumber.of(dims.height));
        updatedDict.set(N('ColorSpace'), N('DeviceRGB'));
        updatedDict.set(N('BitsPerComponent'), PDFLib.PDFNumber.of(8));
        updatedDict.set(N('Filter'), N('DCTDecode'));
        updatedDict.set(N('Length'), PDFLib.PDFNumber.of(newJpeg.byteLength));
        updatedDict.delete(N('DecodeParms'));
        updatedDict.delete(N('DP'));

        const replacementStream = PDFLib.PDFRawStream.of(updatedDict, newJpeg);
        pdfDoc.context.assign(entry.ref, replacementStream);
        replacedImages += 1;
      } else {
        unreplacedEligible += 1;
      }
    } catch (_decodeErr) {
      tracker.throwIfAborted();
      unreplacedEligible += 1;
    } finally {
      if (bmp) {
        lifecycle.closeBitmap(bmp);
      }
    }
  }

  if (replacedImages === 0) {
    return {
      changed: false,
      bytes: null,
      eligibleImages: totalImages,
      replacedImages: 0,
      skippedImages: scan.skippedImages,
      skippedReasons: scan.skippedReasons,
      unreplacedEligible,
    };
  }

  await tracker.breathe();
  const savedBytes = await pdfDoc.save({ useObjectStreams: true });
  tracker.throwIfAborted();

  return {
    changed: true,
    bytes: savedBytes,
    eligibleImages: totalImages,
    replacedImages,
    skippedImages: scan.skippedImages,
    skippedReasons: scan.skippedReasons,
    unreplacedEligible,
  };
}

/**
 * Jalankan satu percobaan Strategi 2 ("Jadikan gambar").
 */
async function executeRasterizeAttempt({ sourceBytes, level, lifecycle, tracker, onItemProgress }) {
  const [PDFLib, pdfjs] = await Promise.all([loadPdfLib(), loadPdfJs()]);
  let srcPdfJs = null;

  try {
    const loadingTask = pdfjs.getDocument({
      data: new Uint8Array(sourceBytes.slice(0)),
      isEvalSupported: false,
    });
    srcPdfJs = lifecycle.trackPdfDocument(await loadingTask.promise);
    const totalPages = srcPdfJs.numPages;
    const outPdf = await PDFLib.PDFDocument.create();

    for (let pageNum = 1; pageNum <= totalPages; pageNum += 1) {
      if (typeof onItemProgress === 'function') {
        onItemProgress(pageNum, totalPages, `Halaman ${pageNum} dari ${totalPages}`);
      }
      await tracker.breathe();

      let page = null;
      let canvas = null;
      try {
        page = await srcPdfJs.getPage(pageNum);
        const vp1 = page.getViewport({ scale: 1 });
        const pageWidthPt = Math.max(1, vp1.width);
        const pageHeightPt = Math.max(1, vp1.height);

        const dims = computeRasterPageDimensions(
          pageWidthPt,
          pageHeightPt,
          level.rasterScale,
          LIMITS.MAX_CANVAS_PIXELS
        );
        const renderVp = page.getViewport({ scale: dims.scale });

        canvas = lifecycle.trackCanvas(document.createElement('canvas'));
        canvas.width = dims.width;
        canvas.height = dims.height;

        const ctx = canvas.getContext('2d', { alpha: false });
        if (!ctx) {
          throw new Error('Kanvas browser tidak tersedia.');
        }
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        await page.render({ canvasContext: ctx, viewport: renderVp }).promise;

        const jpgBlob = await new Promise((resolve, reject) => {
          canvas.toBlob(
            (b) => (b ? resolve(b) : reject(new Error('Gagal mengenkode halaman JPEG.'))),
            'image/jpeg',
            level.rasterQuality
          );
        });

        // Segera bersihkan halaman pdf.js dan kanvas sebelum menyematkan ke PDF hasil
        if (typeof page.cleanup === 'function') {
          page.cleanup();
        }
        page = null;
        lifecycle.untrackCanvas(canvas);
        releaseCanvas(canvas);
        canvas = null;

        const jpgBytes = new Uint8Array(await jpgBlob.arrayBuffer());
        const embedded = await outPdf.embedJpg(jpgBytes);
        const outPage = outPdf.addPage([pageWidthPt, pageHeightPt]);
        outPage.drawImage(embedded, {
          x: 0,
          y: 0,
          width: pageWidthPt,
          height: pageHeightPt,
        });
      } finally {
        if (page && typeof page.cleanup === 'function') {
          try {
            page.cleanup();
          } catch (_e) {
            // abaikan
          }
        }
        if (canvas) {
          lifecycle.untrackCanvas(canvas);
          releaseCanvas(canvas);
        }
      }
    }

    await tracker.breathe();
    const savedBytes = await outPdf.save({ useObjectStreams: true });
    tracker.throwIfAborted();

    return {
      changed: true,
      bytes: savedBytes,
      eligibleImages: null,
      replacedImages: totalPages,
      skippedImages: 0,
      skippedReasons: {},
    };
  } finally {
    if (srcPdfJs) {
      await lifecycle.destroyPdfDocument(srcPdfJs);
    }
  }
}

/**
 * Orkestrator kompresi satu berkas PDF dengan tangga percobaan, batas 4 percobaan,
 * penyimpanan hasil terkecil, dan verifikasi wajib.
 *
 * @param {{
 *   file: Blob,
 *   pageCount: number,
 *   hasTarget: boolean,
 *   targetBytes: number|null,
 *   targetLabel: string|null,
 *   manualLevel: 'balanced'|'compact'|'extreme',
 *   allowRaster: boolean,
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
export async function compressSinglePdfFile(params) {
  const {
    file,
    pageCount,
    hasTarget,
    targetBytes,
    targetLabel,
    manualLevel,
    allowRaster,
    lifecycle,
    tracker,
    onProgress,
  } = params;

  const sourceBuffer = await file.arrayBuffer();
  const sourceBytes = new Uint8Array(sourceBuffer);
  const originalBytes = sourceBytes.byteLength;

  tracker.throwIfAborted();

  // Periksa kondisi halaman 1 sumber & pindai gambar awal sekali saja
  const PDFLib = await loadPdfLib();
  const initialDoc = await PDFLib.PDFDocument.load(sourceBytes, { updateMetadata: false });
  const initialScan = scanPdfImageStreams(PDFLib, initialDoc);
  const sourceProbe = await probeFirstPageRender(sourceBytes, lifecycle);
  const sourceHasInkOnPage1 = sourceProbe.ok ? sourceProbe.hasInk : true;

  const ladder = buildCompressionLadder({
    hasTarget,
    manualLevel,
    allowRaster,
    docKind: 'pdf',
  });

  const plannedMaxAttempts = Math.min(MAX_COMPRESS_ATTEMPTS, ladder.length);

  let est = { estimatedBalancedBytes: null, estimatedCompactBytes: null };
  if (hasTarget && initialScan.eligibleStreams.length >= 5) {
    est = await estimateSampleProjection(sourceBytes, initialScan.eligibleStreams, lifecycle, tracker);
  }

  let stepIndex = chooseInitialLadderIndex({
    ladder,
    estimatedBalancedBytes: est.estimatedBalancedBytes,
    estimatedCompactBytes: est.estimatedCompactBytes,
    targetBytes,
    eligibleImages: initialScan.eligibleStreams.length,
  });

  // Bila pada mode tanpa target tidak ada gambar JPEG layak tetapi pengguna mengizinkan raster,
  // lewati percobaan pertama yang pasti kosong dan langsung jalankan rasterize.
  if (!hasTarget && initialScan.eligibleStreams.length === 0 && allowRaster && ladder.length > 1) {
    stepIndex = 1;
  }

  let attemptsUsed = 0;
  let bestCandidate = null;
  let hadVerificationFailure = false;
  let lastMeta = {
    skippedImages: initialScan.skippedImages,
    skippedReasons: initialScan.skippedReasons,
  };

  while (stepIndex !== null && stepIndex < ladder.length && attemptsUsed < MAX_COMPRESS_ATTEMPTS) {
    tracker.throwIfAborted();
    const step = ladder[stepIndex];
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

    emitItem(0, 1, 'Menyiapkan dokumen...');
    await tracker.breathe();

    let attemptResult;
    if (step.strategy === COMPRESS_STRATEGIES.RASTERIZE) {
      attemptResult = await executeRasterizeAttempt({
        sourceBytes,
        level: step.level,
        lifecycle,
        tracker,
        onItemProgress: emitItem,
      });
    } else {
      attemptResult = await executeImageRecompressAttempt({
        sourceBytes,
        level: step.level,
        lifecycle,
        tracker,
        onItemProgress: emitItem,
      });
    }

    lastMeta = {
      skippedImages: attemptResult.skippedImages ?? initialScan.skippedImages,
      skippedReasons: attemptResult.skippedReasons ?? initialScan.skippedReasons,
    };

    let verifiedAttemptBytes = null;

    if (attemptResult.changed && attemptResult.bytes && attemptResult.bytes.byteLength < originalBytes) {
      emitItem(1, 1, 'Memeriksa keutuhan PDF hasil...');
      await tracker.breathe();

      const isValid = await verifyCompressedPdfBytes(
        attemptResult.bytes,
        pageCount,
        sourceHasInkOnPage1,
        lifecycle
      );

      if (isValid) {
        verifiedAttemptBytes = attemptResult.bytes.byteLength;
        if (!bestCandidate || attemptResult.bytes.byteLength < bestCandidate.bytes.byteLength) {
          bestCandidate = {
            bytes: attemptResult.bytes,
            strategyUsed: step.strategy,
            levelKey: step.levelKey,
            levelLabel: step.level.label,
            replacedImages: attemptResult.replacedImages,
            skippedImages: lastMeta.skippedImages,
            skippedReasons: lastMeta.skippedReasons,
          };
        }
      } else {
        hadVerificationFailure = true;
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
      eligibleImages:
        step.strategy === COMPRESS_STRATEGIES.IMAGE_RECOMPRESS
          ? (attemptResult.eligibleImages ?? initialScan.eligibleStreams.length)
          : null,
    });

    if (nextDecision.done) {
      break;
    }
    stepIndex = nextDecision.nextIndex;
  }

  // Bila ada percobaan yang mengecilkan berkas tetapi gagal verifikasi dan tidak ada kandidat lain yang lolos
  if (!bestCandidate && hadVerificationFailure) {
    return {
      verificationFailed: true,
      errorMessage: DOC_COMPRESS_MICROCOPY.VERIFICATION_FAILED,
      blob: null,
      outcome: null,
    };
  }

  const outcome = evaluateCompressionOutcome({
    originalBytes,
    candidateBytes: bestCandidate ? bestCandidate.bytes.byteLength : null,
    targetBytes: hasTarget ? targetBytes : null,
    targetLabel,
    strategyUsed: bestCandidate ? bestCandidate.strategyUsed : null,
    levelLabel: bestCandidate ? bestCandidate.levelLabel : null,
    replacedImages: bestCandidate ? bestCandidate.replacedImages : 0,
    skippedImages: bestCandidate ? bestCandidate.skippedImages : lastMeta.skippedImages,
    skippedReasons: bestCandidate ? bestCandidate.skippedReasons : lastMeta.skippedReasons,
  });

  return {
    verificationFailed: false,
    errorMessage: null,
    blob: outcome.useCandidate && bestCandidate
      ? new Blob([bestCandidate.bytes], { type: 'application/pdf' })
      : null,
    outcome,
    strategyUsed: bestCandidate ? bestCandidate.strategyUsed : null,
    levelLabel: bestCandidate ? bestCandidate.levelLabel : null,
    attemptsUsed,
  };
}
