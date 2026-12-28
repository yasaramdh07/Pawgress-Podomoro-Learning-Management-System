/**
 * Logika murni Kompres Dokumen (PDF & ringkasan status) tanpa akses DOM:
 * - Kelayakan stream gambar PDF dari dictionary objek biasa
 * - Keputusan ganti gambar (hemat >= 10%)
 * - Perhitungan dimensi gambar & halaman raster (tanpa memperbesar, batas 16 MP)
 * - Penamaan hasil <nama>-kecil.<ekstensi>
 * - Evaluasi status hasil & ringkasan manusiawi Bahasa Indonesia
 */

import { LIMITS } from './limits.js';
import { MIN_IMAGE_SAVINGS_RATIO } from './compress-levels.js';
import { formatBytes, sanitizeFilename } from './format.js';

export const RESULT_STATUS = Object.freeze({
  SUCCESS: 'success',
  TARGET_UNMET: 'target_unmet',
  OPTIMAL: 'optimal',
  SKIPPED: 'skipped',
});

export const SKIP_REASON_LABELS = Object.freeze({
  jbig2: 'JBIG2 hitam-putih',
  ccitt: 'CCITT faks/hitam-putih',
  jpx: 'JPEG2000',
  cmyk: 'CMYK',
  indexed: 'berpalet',
  grayscale: 'grayscale',
  other_colorspace: 'ruang warna khusus',
  masked: 'bertopeng',
  smask: 'masker alfa (SMask)',
  custom_decode: 'kurva Decode khusus',
  multi_filter: 'filter ganda',
  bits_per_component: 'kedalaman bit bukan 8-bit',
  non_jpeg: 'bukan JPEG (PNG/Flate)',
  uncompressed: 'tanpa kompresi stream',
});

function stripSlash(name) {
  return String(name || '').trim().replace(/^\//, '');
}

function normalizeFilterList(rawFilter) {
  if (!rawFilter) {
    return [];
  }
  if (Array.isArray(rawFilter)) {
    return rawFilter.map(stripSlash).filter(Boolean);
  }
  const single = stripSlash(rawFilter);
  return single ? [single] : [];
}

function normalizeColorSpaceName(rawCs) {
  if (!rawCs) {
    return '';
  }
  if (Array.isArray(rawCs)) {
    return stripSlash(rawCs[0] || '');
  }
  return stripSlash(rawCs);
}

/**
 * Periksa apakah dictionary stream gambar PDF (berupa objek JS biasa) aman untuk dikompres ulang
 * sebagai JPEG DeviceRGB 8-bit pada Strategi 1 ("Hemat gambar").
 *
 * Syarat layak (PRD 3.4):
 * - Subtype: Image
 * - Bukan objek target SMask itu sendiri
 * - Tidak memiliki /ImageMask, /Mask, maupun /Decode
 * - Filter tunggal: DCTDecode
 * - ColorSpace: DeviceRGB
 * - BitsPerComponent: 8
 *
 * @param {{
 *   subtype?: string|null,
 *   filter?: string|string[]|null,
 *   filters?: string[]|null,
 *   colorSpace?: string|string[]|null,
 *   bitsPerComponent?: number|null,
 *   hasDecode?: boolean,
 *   decode?: unknown,
 *   hasMask?: boolean,
 *   mask?: unknown,
 *   imageMask?: boolean,
 *   hasImageMask?: boolean,
 *   isSmaskTarget?: boolean
 * }} dict
 * @returns {{ eligible: boolean, reason: string|null }}
 */
export function checkPdfImageEligibility(dict) {
  if (!dict || typeof dict !== 'object') {
    return { eligible: false, reason: 'not_image' };
  }

  const subtype = stripSlash(dict.subtype);
  if (subtype !== 'Image') {
    return { eligible: false, reason: 'not_image' };
  }

  if (dict.isSmaskTarget) {
    return { eligible: false, reason: 'smask' };
  }

  if (Boolean(dict.imageMask) || Boolean(dict.hasImageMask)) {
    return { eligible: false, reason: 'masked' };
  }

  if (Boolean(dict.hasMask) || (dict.mask !== undefined && dict.mask !== null && dict.mask !== false)) {
    return { eligible: false, reason: 'masked' };
  }

  if (Boolean(dict.hasDecode) || (dict.decode !== undefined && dict.decode !== null && dict.decode !== false)) {
    return { eligible: false, reason: 'custom_decode' };
  }

  const filters = normalizeFilterList(dict.filters !== undefined ? dict.filters : dict.filter);
  if (filters.length === 0) {
    return { eligible: false, reason: 'uncompressed' };
  }
  if (filters.length > 1) {
    return { eligible: false, reason: 'multi_filter' };
  }

  const onlyFilter = filters[0];
  if (onlyFilter === 'JBIG2Decode') {
    return { eligible: false, reason: 'jbig2' };
  }
  if (onlyFilter === 'CCITTFaxDecode') {
    return { eligible: false, reason: 'ccitt' };
  }
  if (onlyFilter === 'JPXDecode') {
    return { eligible: false, reason: 'jpx' };
  }
  if (onlyFilter !== 'DCTDecode') {
    return { eligible: false, reason: 'non_jpeg' };
  }

  const cs = normalizeColorSpaceName(dict.colorSpace);
  if (cs === 'DeviceGray' || cs === 'CalGray' || cs === 'G') {
    return { eligible: false, reason: 'grayscale' };
  }
  if (cs === 'DeviceCMYK' || cs === 'CMYK') {
    return { eligible: false, reason: 'cmyk' };
  }
  if (cs === 'Indexed' || cs === 'I') {
    return { eligible: false, reason: 'indexed' };
  }
  if (cs !== 'DeviceRGB' && cs !== 'RGB') {
    return { eligible: false, reason: 'other_colorspace' };
  }

  const bpc = Number(dict.bitsPerComponent);
  if (bpc !== 8) {
    return { eligible: false, reason: 'bits_per_component' };
  }

  return { eligible: true, reason: null };
}

/**
 * Keputusan apakah stream gambar asli diganti oleh hasil encode baru.
 * Hanya diganti bila ukuran baru minimal 10% lebih kecil (PRD 3.4).
 *
 * @param {number} originalBytes
 * @param {number} candidateBytes
 * @param {number} [minSavingsRatio=MIN_IMAGE_SAVINGS_RATIO]
 * @returns {{ replace: boolean, savedBytes: number, savingsRatio: number }}
 */
export function shouldReplaceCompressedImage(
  originalBytes,
  candidateBytes,
  minSavingsRatio = MIN_IMAGE_SAVINGS_RATIO
) {
  const orig = Math.floor(Number(originalBytes) || 0);
  const next = Math.floor(Number(candidateBytes) || 0);

  if (orig <= 0 || next <= 0 || next >= orig) {
    return { replace: false, savedBytes: 0, savingsRatio: 0 };
  }

  const savedBytes = orig - next;
  const savingsRatio = savedBytes / orig;
  const replace = savingsRatio + 1e-12 >= minSavingsRatio;

  return {
    replace,
    savedBytes: replace ? savedBytes : 0,
    savingsRatio,
  };
}

/**
 * Hitung dimensi baru gambar agar sisi terpanjang <= maxLongSidePx, tidak pernah memperbesar,
 * dan total piksel tidak melebihi batas kanvas 16 megapiksel.
 *
 * @param {number} width
 * @param {number} height
 * @param {number} maxLongSidePx
 * @param {number} [maxPixels=LIMITS.MAX_CANVAS_PIXELS]
 * @returns {{ width: number, height: number, scale: number, resized: boolean, clampedPixels: boolean }}
 */
export function computeCompressedImageDimensions(
  width,
  height,
  maxLongSidePx,
  maxPixels = LIMITS.MAX_CANVAS_PIXELS
) {
  const w = Math.max(1, Math.round(Number(width) || 1));
  const h = Math.max(1, Math.round(Number(height) || 1));
  const maxSide = Math.max(1, Math.floor(Number(maxLongSidePx) || 2000));
  const pixelLimit = Math.max(1, Math.floor(Number(maxPixels) || LIMITS.MAX_CANVAS_PIXELS));

  const longSide = Math.max(w, h);
  let scale = longSide > maxSide ? maxSide / longSide : 1;

  let outW = Math.max(1, Math.round(w * scale));
  let outH = Math.max(1, Math.round(h * scale));
  let clampedPixels = false;

  if (outW * outH > pixelLimit) {
    const pixelScale = Math.sqrt(pixelLimit / (outW * outH));
    outW = Math.max(1, Math.floor(outW * pixelScale));
    outH = Math.max(1, Math.floor(outH * pixelScale));
    while (outW * outH > pixelLimit && (outW > 1 || outH > 1)) {
      if (outW >= outH) {
        outW -= 1;
      } else {
        outH -= 1;
      }
    }
    clampedPixels = true;
  }

  return {
    width: outW,
    height: outH,
    scale: Math.min(1, outW / w),
    resized: outW !== w || outH !== h,
    clampedPixels,
  };
}

/**
 * Hitung skala & dimensi piksel untuk merender satu halaman PDF pada mode "Jadikan gambar" (72 dpi * rasterScale),
 * dibatasi maksimal 16 megapiksel.
 *
 * @param {number} pageWidthPt
 * @param {number} pageHeightPt
 * @param {number} rasterScale
 * @param {number} [maxPixels=LIMITS.MAX_CANVAS_PIXELS]
 */
export function computeRasterPageDimensions(
  pageWidthPt,
  pageHeightPt,
  rasterScale,
  maxPixels = LIMITS.MAX_CANVAS_PIXELS
) {
  const wPt = Math.max(1, Number(pageWidthPt) || 1);
  const hPt = Math.max(1, Number(pageHeightPt) || 1);
  const reqScale = Math.max(0.25, Number(rasterScale) || 1);
  const pixelLimit = Math.max(1, Math.floor(Number(maxPixels) || LIMITS.MAX_CANVAS_PIXELS));

  let scale = reqScale;
  let width = Math.max(1, Math.round(wPt * scale));
  let height = Math.max(1, Math.round(hPt * scale));
  let clamped = false;

  if (width * height > pixelLimit) {
    scale = reqScale * Math.sqrt(pixelLimit / (wPt * reqScale * hPt * reqScale));
    width = Math.max(1, Math.floor(wPt * scale));
    height = Math.max(1, Math.floor(hPt * scale));
    while (width * height > pixelLimit && (width > 1 || height > 1)) {
      if (width >= height) {
        width -= 1;
      } else {
        height -= 1;
      }
    }
    clamped = true;
  }

  return {
    scale,
    width,
    height,
    clamped,
  };
}

/**
 * Buat nama berkas hasil "<nama>-kecil.<ekstensi>" tanpa menimpa nama berkas lain di batch yang sama.
 *
 * @param {string} originalFilename
 * @param {string} [defaultExt='pdf']
 * @param {Set<string>|null} [usedNames=null]
 * @returns {string}
 */
export function buildCompressedFilename(originalFilename, defaultExt = 'pdf', usedNames = null) {
  const fallbackExt = String(defaultExt || 'pdf').replace(/^\./, '').toLowerCase() || 'pdf';
  const cleanLeaf = sanitizeFilename(originalFilename, { fallback: 'dokumen' });
  const extMatch = cleanLeaf.match(/^(.*?)(\.[a-zA-Z0-9]{1,8})$/);

  const base = extMatch && extMatch[1].trim() ? extMatch[1].trim() : cleanLeaf;
  const ext = extMatch ? extMatch[2].toLowerCase() : `.${fallbackExt}`;

  let candidate = sanitizeFilename(`${base}-kecil`, {
    fallback: 'dokumen-kecil',
    extension: ext,
  });

  if (usedNames instanceof Set) {
    let counter = 2;
    while (usedNames.has(candidate.toLowerCase())) {
      candidate = sanitizeFilename(`${base}-kecil-${counter}`, {
        fallback: `dokumen-kecil-${counter}`,
        extension: ext,
      });
      counter += 1;
    }
    usedNames.add(candidate.toLowerCase());
  }

  return candidate;
}

/**
 * Ringkas alasan gambar PDF yang dilewati menjadi teks ramah pengguna.
 *
 * @param {Record<string, number>} reasonCounts
 * @returns {string}
 */
export function formatSkippedImagesReason(reasonCounts) {
  if (!reasonCounts || typeof reasonCounts !== 'object') {
    return '';
  }

  const parts = [];
  for (const [reason, count] of Object.entries(reasonCounts)) {
    const n = Number(count) || 0;
    if (n <= 0) {
      continue;
    }
    const label = SKIP_REASON_LABELS[reason] || reason;
    parts.push(`${n} ${label}`);
  }

  return parts.join(', ');
}

/**
 * Evaluasi hasil terbaik terhadap ukuran asli dan target ukuran pengguna,
 * sekaligus menyusun teks status sesuai tabel microcopy desain-fase5b.md bagian 2.5 & 5.
 *
 * @param {{
 *   originalBytes: number,
 *   candidateBytes: number|null,
 *   targetBytes?: number|null,
 *   targetLabel?: string|null,
 *   strategyUsed?: 'image_recompress'|'rasterize'|null,
 *   levelLabel?: string|null,
 *   replacedImages?: number,
 *   skippedImages?: number,
 *   skippedReasons?: Record<string, number>
 * }} input
 */
export function evaluateCompressionOutcome(input) {
  const originalBytes = Math.max(0, Math.floor(Number(input && input.originalBytes) || 0));
  const rawCandidate =
    input && input.candidateBytes !== null && input.candidateBytes !== undefined
      ? Math.floor(Number(input.candidateBytes))
      : null;

  const hasCandidate = rawCandidate !== null && rawCandidate > 0 && rawCandidate < originalBytes;
  const hasTarget = input && input.targetBytes !== null && input.targetBytes !== undefined && Number(input.targetBytes) > 0;
  const targetBytes = hasTarget ? Math.floor(Number(input.targetBytes)) : null;
  const targetLabel = (input && input.targetLabel) || (targetBytes ? formatBytes(targetBytes) : '');

  // Bila tidak ada hasil yang lebih kecil dari aslinya -> buang hasil, laporkan "Sudah optimal"
  if (!hasCandidate) {
    return {
      status: RESULT_STATUS.OPTIMAL,
      useCandidate: false,
      originalBytes,
      finalBytes: originalBytes,
      savedBytes: 0,
      savedPercent: 0,
      beforeBarPercent: 100,
      afterBarPercent: 100,
      badgeText: 'Sudah optimal',
      badgeVariant: 'private',
      badgeIcon: 'info',
      headline: 'Sudah optimal. Berkas ini tidak bisa dikecilkan lagi dengan cara ini.',
      methodSummary: buildMethodSummaryText(input, false),
      textSelectable: true,
    };
  }

  const finalBytes = rawCandidate;
  const savedBytes = originalBytes - finalBytes;
  const savedPercent = originalBytes > 0 ? Math.max(1, Math.round((savedBytes / originalBytes) * 100)) : 0;
  const afterBarPercent = originalBytes > 0
    ? Math.max(4, Math.min(99, Math.round((finalBytes / originalBytes) * 100)))
    : 100;

  const isRaster = input && input.strategyUsed === 'rasterize';
  const methodSummary = buildMethodSummaryText(input, true);

  if (hasTarget && finalBytes > targetBytes) {
    return {
      status: RESULT_STATUS.TARGET_UNMET,
      useCandidate: true,
      originalBytes,
      finalBytes,
      savedBytes,
      savedPercent,
      beforeBarPercent: 100,
      afterBarPercent,
      badgeText: `Belum mencapai ${targetLabel}`,
      badgeVariant: 'new',
      badgeIcon: 'alert',
      headline: `Belum mencapai ${targetLabel}. Hasil terkecil: ${formatBytes(finalBytes)}.`,
      methodSummary,
      textSelectable: !isRaster,
    };
  }

  return {
    status: RESULT_STATUS.SUCCESS,
    useCandidate: true,
    originalBytes,
    finalBytes,
    savedBytes,
    savedPercent,
    beforeBarPercent: 100,
    afterBarPercent,
    badgeText: 'Berhasil',
    badgeVariant: 'done',
    badgeIcon: 'check',
    headline: `Berhasil. Hemat ${savedPercent}% (${formatBytes(originalBytes)} jadi ${formatBytes(finalBytes)}).`,
    methodSummary,
    textSelectable: !isRaster,
  };
}

function buildMethodSummaryText(input, usedCandidate) {
  if (!input || !usedCandidate) {
    const skipped = Number(input && input.skippedImages) || 0;
    if (skipped > 0) {
      const detail = formatSkippedImagesReason(input.skippedReasons || {});
      return `${skipped} gambar dilewati (formatnya tidak aman untuk diubah${detail ? `: ${detail}` : ''}). Berkas asli dipertahankan.`;
    }
    return 'Berkas asli sudah ringkas dan dipertahankan apa adanya.';
  }

  const levelLabel = input.levelLabel || 'Seimbang';
  if (input.strategyUsed === 'rasterize') {
    return `Cara: Jadikan gambar, tingkat ${levelLabel}. Teks PDF tidak bisa dipilih atau dicari lagi.`;
  }

  const replaced = Number(input.replacedImages) || 0;
  const skipped = Number(input.skippedImages) || 0;
  const detail = formatSkippedImagesReason(input.skippedReasons || {});

  const parts = [`Cara: Hemat gambar, tingkat ${levelLabel}.`];
  parts.push(`${replaced} gambar dikecilkan`);
  if (skipped > 0) {
    parts.push(`${skipped} dilewati (${detail || 'format tidak aman diubah'})`);
  }
  return `${parts[0]} ${parts.slice(1).join(', ')}. Teks tetap utuh.`;
}
