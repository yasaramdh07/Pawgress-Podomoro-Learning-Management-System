/**
 * Logika murni kompres dokumen Office (PPTX, DOCX, XLSX) tanpa akses DOM:
 * - Kelayakan entri media di ppt/media/, word/media/, xl/media/ (termasuk penolakan JPEG ber-EXIF != 1)
 * - Keputusan ganti media (JPEG >= 10% lebih kecil; PNG hanya bila diperkecil & lebih kecil)
 * - Ambang hasil akhir arsip Office (minimal 5% lebih kecil, selain itu "Sudah optimal")
 * - Deteksi dominasi video/audio dan ringkasan hasil Office Bahasa Indonesia
 */

import { MIN_IMAGE_SAVINGS_RATIO } from './compress-levels.js';
import { detectFileTypeFromBytes } from './files.js';
import { needsExifTransform, readJpegExifOrientation } from './exif.js';
import { formatBytes } from './format.js';
import { DOC_COMPRESS_MICROCOPY } from './doc-type-detector.js';
import { RESULT_STATUS, shouldReplaceCompressedImage } from './pdf-compress-logic.js';

export const MIN_OFFICE_ARCHIVE_SAVINGS_RATIO = 0.05;

const AV_EXT_RE = /\.(mp4|m4v|mov|avi|wmv|webm|mkv|3gp|mp3|wav|m4a|aac|ogg|wma|flac)$/i;
const JPEG_EXT_RE = /\.(jpe?g)$/i;
const PNG_EXT_RE = /\.png$/i;
const OTHER_IMAGE_EXT_RE = /\.(gif|emf|wmf|svg|tiff?|bmp|webp|ico|wdp)$/i;

export const OFFICE_SKIP_LABELS = Object.freeze({
  exif_orientation: 'orientasi EXIF kamera',
  unsupported_media_format: 'format gambar tidak diubah (GIF/EMF/SVG/dll.)',
  video_audio: 'video/audio',
  magic_mismatch: 'isi gambar tidak sesuai ekstensi',
});

/**
 * Periksa kelayakan satu entri ZIP untuk diproses sebagai gambar media Office.
 * Hanya entri langsung di dalam `ppt/media/`, `word/media/`, atau `xl/media/` yang dipertimbangkan.
 *
 * @param {string} entryPath
 * @param {Uint8Array|ArrayBuffer|null} [bytes=null] Byte berkas media (bila sudah dibaca) untuk cek magic bytes & EXIF
 * @param {string|null} [expectedPrefix=null] Mis. 'ppt/media/' untuk PPTX
 * @returns {{
 *   inMediaFolder: boolean,
 *   eligible: boolean,
 *   mediaType: 'jpeg'|'png'|'video_audio'|'other_image'|'other'|null,
 *   reason: 'non_media'|'video_audio'|'unsupported_media_format'|'exif_orientation'|'magic_mismatch'|null,
 *   exifOrientation?: number
 * }}
 */
export function checkOfficeMediaEligibility(entryPath, bytes = null, expectedPrefix = null) {
  const norm = String(entryPath || '').replace(/\\/g, '/');

  if (expectedPrefix) {
    const prefLower = expectedPrefix.toLowerCase();
    if (!norm.toLowerCase().startsWith(prefLower)) {
      return {
        inMediaFolder: false,
        eligible: false,
        mediaType: null,
        reason: 'non_media',
      };
    }
    const rest = norm.slice(expectedPrefix.length);
    if (!rest || rest.includes('/')) {
      return {
        inMediaFolder: false,
        eligible: false,
        mediaType: null,
        reason: 'non_media',
      };
    }
  } else if (!/^(ppt|word|xl)\/media\/[^/]+$/i.test(norm)) {
    return {
      inMediaFolder: false,
      eligible: false,
      mediaType: null,
      reason: 'non_media',
    };
  }

  if (AV_EXT_RE.test(norm)) {
    return {
      inMediaFolder: true,
      eligible: false,
      mediaType: 'video_audio',
      reason: 'video_audio',
    };
  }

  if (JPEG_EXT_RE.test(norm)) {
    if (bytes !== null && bytes !== undefined) {
      const detected = detectFileTypeFromBytes(bytes);
      if (!detected || detected.kind !== 'jpeg') {
        return {
          inMediaFolder: true,
          eligible: false,
          mediaType: 'jpeg',
          reason: 'magic_mismatch',
        };
      }

      const orientation = readJpegExifOrientation(bytes);
      if (needsExifTransform(orientation)) {
        return {
          inMediaFolder: true,
          eligible: false,
          mediaType: 'jpeg',
          reason: 'exif_orientation',
          exifOrientation: orientation,
        };
      }

      return {
        inMediaFolder: true,
        eligible: true,
        mediaType: 'jpeg',
        reason: null,
        exifOrientation: 1,
      };
    }

    return {
      inMediaFolder: true,
      eligible: true,
      mediaType: 'jpeg',
      reason: null,
    };
  }

  if (PNG_EXT_RE.test(norm)) {
    if (bytes !== null && bytes !== undefined) {
      const detected = detectFileTypeFromBytes(bytes);
      if (!detected || detected.kind !== 'png') {
        return {
          inMediaFolder: true,
          eligible: false,
          mediaType: 'png',
          reason: 'magic_mismatch',
        };
      }
    }

    return {
      inMediaFolder: true,
      eligible: true,
      mediaType: 'png',
      reason: null,
    };
  }

  if (OTHER_IMAGE_EXT_RE.test(norm)) {
    return {
      inMediaFolder: true,
      eligible: false,
      mediaType: 'other_image',
      reason: 'unsupported_media_format',
    };
  }

  return {
    inMediaFolder: true,
    eligible: false,
    mediaType: 'other',
    reason: 'unsupported_media_format',
  };
}

/**
 * Keputusan apakah entri gambar di folder media Office diganti dengan byte hasil baru.
 * - JPEG: wajib hemat minimal 10% (PRD 3.5 / Prompt Task 29)
 * - PNG: hanya diganti bila resolusi diperkecil (wasResized=true) DAN ukuran hasil lebih kecil (< asli)
 *
 * @param {{
 *   mediaType: 'jpeg'|'png',
 *   originalBytes: number,
 *   candidateBytes: number,
 *   wasResized?: boolean
 * }} params
 * @returns {{ replace: boolean, savedBytes: number, savingsRatio: number }}
 */
export function shouldReplaceOfficeMedia(params) {
  const orig = Math.floor(Number(params && params.originalBytes) || 0);
  const next = Math.floor(Number(params && params.candidateBytes) || 0);
  const mediaType = String((params && params.mediaType) || '');

  if (orig <= 0 || next <= 0 || next >= orig) {
    return { replace: false, savedBytes: 0, savingsRatio: 0 };
  }

  if (mediaType === 'jpeg') {
    return shouldReplaceCompressedImage(orig, next, MIN_IMAGE_SAVINGS_RATIO);
  }

  if (mediaType === 'png') {
    if (!params.wasResized) {
      return { replace: false, savedBytes: 0, savingsRatio: 0 };
    }
    const savedBytes = orig - next;
    return {
      replace: savedBytes > 0,
      savedBytes,
      savingsRatio: savedBytes / orig,
    };
  }

  return { replace: false, savedBytes: 0, savingsRatio: 0 };
}

/**
 * Apakah hasil kemas ulang arsip Office memenuhi syarat minimal 5% lebih kecil dari aslinya.
 *
 * @param {number} originalArchiveBytes
 * @param {number|null|undefined} candidateArchiveBytes
 * @param {number} [minRatio=MIN_OFFICE_ARCHIVE_SAVINGS_RATIO]
 * @returns {boolean}
 */
export function isOfficeArchiveSmallerEnough(
  originalArchiveBytes,
  candidateArchiveBytes,
  minRatio = MIN_OFFICE_ARCHIVE_SAVINGS_RATIO
) {
  const orig = Math.floor(Number(originalArchiveBytes) || 0);
  const next =
    candidateArchiveBytes !== null && candidateArchiveBytes !== undefined
      ? Math.floor(Number(candidateArchiveBytes))
      : 0;

  if (orig <= 0 || next <= 0 || next >= orig) {
    return false;
  }

  const ratio = (orig - next) / orig;
  return ratio + 1e-12 >= minRatio;
}

/**
 * Evaluasi hasil akhir kompresi berkas Office (PPTX/DOCX/XLSX) beserta pesan khusus video/audio
 * dan banner pengingat pemeriksaan dokumen.
 *
 * @param {{
 *   kind: 'pptx'|'docx'|'xlsx',
 *   originalBytes: number,
 *   candidateBytes: number|null,
 *   targetBytes?: number|null,
 *   targetLabel?: string|null,
 *   levelLabel?: string|null,
 *   replacedImages?: number,
 *   skippedImages?: number,
 *   skippedReasons?: Record<string, number>,
 *   avBytes?: number,
 *   avCount?: number
 * }} input
 */
export function evaluateOfficeCompressionOutcome(input) {
  const originalBytes = Math.max(0, Math.floor(Number(input && input.originalBytes) || 0));
  const rawCandidate =
    input && input.candidateBytes !== null && input.candidateBytes !== undefined
      ? Math.floor(Number(input.candidateBytes))
      : null;

  const meetsFivePercent = isOfficeArchiveSmallerEnough(originalBytes, rawCandidate);
  const hasTarget =
    input && input.targetBytes !== null && input.targetBytes !== undefined && Number(input.targetBytes) > 0;
  const targetBytes = hasTarget ? Math.floor(Number(input.targetBytes)) : null;
  const targetLabel = (input && input.targetLabel) || (targetBytes ? formatBytes(targetBytes) : '');

  const avBytes = Math.max(0, Math.floor(Number(input && input.avBytes) || 0));
  const avCount = Math.max(0, Math.floor(Number(input && input.avCount) || 0));
  const replaced = Math.max(0, Math.floor(Number(input && input.replacedImages) || 0));
  const skipped = Math.max(0, Math.floor(Number(input && input.skippedImages) || 0));

  const avIsSignificant =
    avCount > 0 &&
    (avBytes >= 1024 * 1024 ||
      (originalBytes > 0 && avBytes / originalBytes >= 0.2) ||
      !meetsFivePercent ||
      (hasTarget && rawCandidate !== null && rawCandidate > targetBytes));

  const avMessage = avIsSignificant ? DOC_COMPRESS_MICROCOPY.HEAVY_AV_MEDIA : null;

  // Hasil tidak minimal 5% lebih kecil -> dibuang & dilaporkan "Sudah optimal"
  if (!meetsFivePercent) {
    const methodParts = [];
    if (skipped > 0) {
      methodParts.push(`${skipped} gambar dilewati.`);
    }
    if (avMessage) {
      methodParts.push(avMessage);
    } else {
      methodParts.push('Berkas asli sudah optimal dan dipertahankan apa adanya.');
    }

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
      methodSummary: methodParts.join(' '),
      avNotice: avMessage,
      officeCheckBanner: null,
    };
  }

  const finalBytes = rawCandidate;
  const savedBytes = originalBytes - finalBytes;
  const savedPercent = originalBytes > 0 ? Math.max(1, Math.round((savedBytes / originalBytes) * 100)) : 0;
  const afterBarPercent = originalBytes > 0
    ? Math.max(4, Math.min(99, Math.round((finalBytes / originalBytes) * 100)))
    : 100;

  const levelLabel = (input && input.levelLabel) || 'Seimbang';
  const methodSummary = buildOfficeMethodSummary(levelLabel, replaced, skipped, input && input.skippedReasons);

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
      avNotice: avMessage,
      officeCheckBanner: DOC_COMPRESS_MICROCOPY.OFFICE_CHECK_BANNER,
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
    avNotice: avMessage,
    officeCheckBanner: DOC_COMPRESS_MICROCOPY.OFFICE_CHECK_BANNER,
  };
}

function buildOfficeMethodSummary(levelLabel, replaced, skipped, skippedReasons) {
  const details = [];
  if (skippedReasons && typeof skippedReasons === 'object') {
    for (const [key, count] of Object.entries(skippedReasons)) {
      if (key === 'video_audio' || (Number(count) || 0) <= 0) {
        continue;
      }
      const label = OFFICE_SKIP_LABELS[key] || key;
      details.push(`${count} ${label}`);
    }
  }

  const parts = [`Cara: Tingkat ${levelLabel}.`, `${replaced} gambar dikecilkan`];
  if (skipped > 0) {
    parts.push(`${skipped} dilewati${details.length > 0 ? ` (${details.join(', ')})` : ''}`);
  }
  return `${parts[0]} ${parts.slice(1).join(', ')}. Tata letak dokumen tetap sama.`;
}
