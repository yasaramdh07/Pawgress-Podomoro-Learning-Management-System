/**
 * Deteksi tipe dokumen Kompres Dokumen dari isi berkas (magic bytes & struktur ZIP Office)
 * beserta perlindungan zip bomb (batas 1.000 entri, 500 MB terdekompresi, tolak path traversal).
 * Modul ES murni tanpa akses DOM.
 */

import { MB } from './limits.js';

export const OFFICE_ZIP_LIMITS = Object.freeze({
  MAX_ENTRIES: 1000,
  MAX_UNCOMPRESSED_BYTES: 500 * MB,
});

export const OFFICE_MAIN_PARTS = Object.freeze({
  pptx: 'ppt/presentation.xml',
  docx: 'word/document.xml',
  xlsx: 'xl/workbook.xml',
});

export const OFFICE_MIMES = Object.freeze({
  pptx: 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
  docx: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
  xlsx: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
});

export const DOC_COMPRESS_MICROCOPY = Object.freeze({
  LEGACY_OFFICE: 'Format lama (.doc/.ppt/.xls). Simpan ulang sebagai .docx/.pptx/.xlsx.',
  LOCKED: 'Berkas ini terkunci password dan belum bisa diproses.',
  MACRO: 'Berkas dengan makro belum didukung.',
  SUSPICIOUS_ZIP: 'Struktur berkas ini tidak wajar, jadi tidak diproses.',
  VERIFICATION_FAILED: 'Hasil kompres tidak lolos pemeriksaan, jadi dibuang. Coba tingkat lain.',
  HEAVY_AV_MEDIA: 'Berkas ini besar karena video/audio di dalamnya, yang tidak bisa dikompres di sini.',
  OFFICE_CHECK_BANNER: 'Buka hasilnya di PowerPoint/Word/Excel dulu sebelum dikirim.',
  unsupportedDoc(name) {
    const clean = String(name || 'Berkas ini').trim() || 'Berkas ini';
    return `${clean} bukan dokumen yang didukung alat ini.`;
  },
});

function toUint8(input) {
  if (input instanceof Uint8Array) {
    return input;
  }
  if (input instanceof ArrayBuffer) {
    return new Uint8Array(input);
  }
  if (ArrayBuffer.isView(input)) {
    return new Uint8Array(input.buffer, input.byteOffset, input.byteLength);
  }
  return new Uint8Array(0);
}

function containsAsciiOrUtf16Le(bytes, needle) {
  if (bytes.length < needle.length) {
    return false;
  }

  for (let i = 0; i <= bytes.length - needle.length; i += 1) {
    let match = true;
    for (let j = 0; j < needle.length; j += 1) {
      if (bytes[i + j] !== needle.charCodeAt(j)) {
        match = false;
        break;
      }
    }
    if (match) {
      return true;
    }
  }

  const wideLen = needle.length * 2;
  for (let i = 0; i <= bytes.length - wideLen; i += 1) {
    let match = true;
    for (let j = 0; j < needle.length; j += 1) {
      if (bytes[i + j * 2] !== needle.charCodeAt(j) || bytes[i + j * 2 + 1] !== 0x00) {
        match = false;
        break;
      }
    }
    if (match) {
      return true;
    }
  }

  return false;
}

/**
 * Deteksi kontainer dokumen dari magic bytes awal berkas.
 *
 * @param {Uint8Array|ArrayBuffer} headBuffer
 * @returns {'pdf'|'zip'|'ole_legacy'|'ole_encrypted'|'unknown'}
 */
export function detectDocumentContainerFromBytes(headBuffer) {
  const bytes = toUint8(headBuffer);
  if (bytes.length < 4) {
    return 'unknown';
  }

  // PDF: "%PDF-" dalam 1024 byte pertama
  const pdfLimit = Math.min(bytes.length - 5, 1020);
  for (let offset = 0; offset <= pdfLimit; offset += 1) {
    if (
      bytes[offset] === 0x25 &&
      bytes[offset + 1] === 0x50 &&
      bytes[offset + 2] === 0x44 &&
      bytes[offset + 3] === 0x46 &&
      bytes[offset + 4] === 0x2d
    ) {
      return 'pdf';
    }
  }

  // OLE2 Compound Document: D0 CF 11 E0 A1 B1 1A E1 (.doc/.ppt/.xls atau Office modern berpassword)
  if (
    bytes.length >= 8 &&
    bytes[0] === 0xd0 &&
    bytes[1] === 0xcf &&
    bytes[2] === 0x11 &&
    bytes[3] === 0xe0 &&
    bytes[4] === 0xa1 &&
    bytes[5] === 0xb1 &&
    bytes[6] === 0x1a &&
    bytes[7] === 0xe1
  ) {
    if (containsAsciiOrUtf16Le(bytes, 'EncryptedPackage')) {
      return 'ole_encrypted';
    }
    return 'ole_legacy';
  }

  // ZIP local file header: PK\x03\x04
  if (
    bytes[0] === 0x50 &&
    bytes[1] === 0x4b &&
    bytes[2] === 0x03 &&
    bytes[3] === 0x04
  ) {
    return 'zip';
  }

  return 'unknown';
}

/**
 * Periksa apakah nama entri ZIP aman (tanpa path traversal "..", tanpa diawali "/" atau "\\", tanpa null byte).
 *
 * @param {string} entryName
 * @returns {boolean}
 */
export function isSafeZipEntryPath(entryName) {
  if (typeof entryName !== 'string' || entryName.length === 0) {
    return false;
  }
  if (entryName.includes('\u0000')) {
    return false;
  }
  if (entryName.startsWith('/') || entryName.startsWith('\\') || /^[a-zA-Z]:/.test(entryName)) {
    return false;
  }

  const segments = entryName.split(/[\\/]+/);
  for (const seg of segments) {
    if (seg === '..') {
      return false;
    }
  }
  return true;
}

/**
 * Periksa apakah isi XML [Content_Types].xml menandakan dokumen bermakro (.pptm/.docm/.xlsm).
 *
 * @param {string} contentTypesXml
 * @returns {boolean}
 */
export function hasMacroContentType(contentTypesXml) {
  if (typeof contentTypesXml !== 'string' || !contentTypesXml) {
    return false;
  }
  return /macroEnabled|vbaProject|vbaData/i.test(contentTypesXml);
}

/**
 * Fungsi murni validasi struktur ZIP Office & anti zip-bomb.
 * Menerima daftar nama entri (string[]) ATAU objek metadata entri ({ name, dir?, uncompressedSize? }[])
 * SEBELUM mendekompres isi berkas apa pun.
 *
 * @param {Array<string|{ name: string, dir?: boolean, uncompressedSize?: number }>} entries
 * @param {{
 *   maxEntries?: number,
 *   maxUncompressedBytes?: number,
 *   contentTypesXml?: string|null,
 *   fileName?: string
 * }} [options={}]
 * @returns {{
 *   ok: boolean,
 *   reason: 'suspicious_zip'|'macro'|'not_office'|null,
 *   message: string|null,
 *   kind: 'pptx'|'docx'|'xlsx'|null,
 *   mediaPrefix: 'ppt/media/'|'word/media/'|'xl/media/'|null,
 *   mediaImageCount: number,
 *   mediaAvCount: number,
 *   totalUncompressedBytes: number
 * }}
 */
export function inspectOfficeZipEntries(entries, options = {}) {
  const maxEntries = Number(options.maxEntries) || OFFICE_ZIP_LIMITS.MAX_ENTRIES;
  const maxUncompressed = Number(options.maxUncompressedBytes) || OFFICE_ZIP_LIMITS.MAX_UNCOMPRESSED_BYTES;

  const fail = (reason, message) => ({
    ok: false,
    reason,
    message,
    kind: null,
    mediaPrefix: null,
    mediaImageCount: 0,
    mediaAvCount: 0,
    totalUncompressedBytes: 0,
  });

  if (!Array.isArray(entries) || entries.length === 0 || entries.length > maxEntries) {
    return fail('suspicious_zip', DOC_COMPRESS_MICROCOPY.SUSPICIOUS_ZIP);
  }

  let totalUncompressed = 0;
  let hasContentTypes = false;
  let hasPptMain = false;
  let hasWordMain = false;
  let hasXlMain = false;
  let hasMacro = false;

  const mediaCounts = { pptx: 0, docx: 0, xlsx: 0 };
  const avCounts = { pptx: 0, docx: 0, xlsx: 0 };

  for (const item of entries) {
    const isStringItem = typeof item === 'string';
    const rawName = isStringItem ? item : String((item && item.name) || '');
    const isDir = !isStringItem && Boolean(item && item.dir);

    if (!isSafeZipEntryPath(rawName)) {
      return fail('suspicious_zip', DOC_COMPRESS_MICROCOPY.SUSPICIOUS_ZIP);
    }

    if (!isStringItem && item && item.uncompressedSize !== undefined) {
      const size = Number(item.uncompressedSize);
      if (!Number.isFinite(size) || size < 0) {
        return fail('suspicious_zip', DOC_COMPRESS_MICROCOPY.SUSPICIOUS_ZIP);
      }
      totalUncompressed += size;
      if (totalUncompressed > maxUncompressed) {
        return fail('suspicious_zip', DOC_COMPRESS_MICROCOPY.SUSPICIOUS_ZIP);
      }
    }

    const norm = rawName.replace(/\\/g, '/');
    const lower = norm.toLowerCase();

    if (lower === '[content_types].xml') {
      hasContentTypes = true;
    } else if (lower === OFFICE_MAIN_PARTS.pptx) {
      hasPptMain = true;
    } else if (lower === OFFICE_MAIN_PARTS.docx) {
      hasWordMain = true;
    } else if (lower === OFFICE_MAIN_PARTS.xlsx) {
      hasXlMain = true;
    }

    if (lower.endsWith('/vbaproject.bin') || lower === 'vbaproject.bin' || lower.endsWith('/vbadata.xml')) {
      hasMacro = true;
    }

    if (!isDir && !norm.endsWith('/')) {
      const mediaMatch = norm.match(/^(ppt|word|xl)\/media\/([^/]+)$/i);
      if (mediaMatch) {
        const folder = mediaMatch[1].toLowerCase();
        const leaf = mediaMatch[2];
        const bucket = folder === 'ppt' ? 'pptx' : (folder === 'word' ? 'docx' : 'xlsx');

        if (/\.(jpe?g|png|gif|webp|bmp|tiff?|emf|wmf|svg|ico|wdp)$/i.test(leaf)) {
          mediaCounts[bucket] += 1;
        } else if (/\.(mp4|m4v|mov|avi|wmv|webm|mkv|3gp|mp3|wav|m4a|aac|ogg|wma|flac)$/i.test(leaf)) {
          avCounts[bucket] += 1;
        }
      }
    }
  }

  if (!hasContentTypes) {
    return fail('not_office', DOC_COMPRESS_MICROCOPY.unsupportedDoc(options.fileName));
  }

  let kind = null;
  let mediaPrefix = null;
  if (hasPptMain) {
    kind = 'pptx';
    mediaPrefix = 'ppt/media/';
  } else if (hasWordMain) {
    kind = 'docx';
    mediaPrefix = 'word/media/';
  } else if (hasXlMain) {
    kind = 'xlsx';
    mediaPrefix = 'xl/media/';
  }

  if (!kind) {
    return fail('not_office', DOC_COMPRESS_MICROCOPY.unsupportedDoc(options.fileName));
  }

  if (
    hasMacro ||
    hasMacroContentType(options.contentTypesXml || '') ||
    /\.(pptm|docm|xlsm)$/i.test(String(options.fileName || '').trim())
  ) {
    return fail('macro', DOC_COMPRESS_MICROCOPY.MACRO);
  }

  return {
    ok: true,
    reason: null,
    message: null,
    kind,
    mediaPrefix,
    mediaImageCount: mediaCounts[kind],
    mediaAvCount: avCounts[kind],
    totalUncompressedBytes: totalUncompressed,
  };
}
