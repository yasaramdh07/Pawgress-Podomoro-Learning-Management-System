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

export const DOC_COMPRESS_MICROCOPY = Object.freeze({
  LEGACY_OFFICE: 'Format lama (.doc/.ppt/.xls). Simpan ulang sebagai .docx/.pptx/.xlsx.',
  LOCKED: 'Berkas ini terkunci password dan belum bisa diproses.',
  MACRO: 'Berkas dengan makro belum didukung.',
  SUSPICIOUS_ZIP: 'Struktur berkas ini tidak wajar, jadi tidak diproses.',
  VERIFICATION_FAILED: 'Hasil kompres tidak lolos pemeriksaan, jadi dibuang. Coba tingkat lain.',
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

  // Cek ASCII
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

  // Cek UTF-16LE (dipakai nama stream direktori OLE2 seperti "E\0n\0c\0r\0y\0p\0t\0e\0d\0P\0a\0c\0k\0a\0g\0e\0")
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
 * Deteksi header awal berkas dokumen dari magic bytes (tanpa membuka ZIP).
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
 * Validasi daftar entri ZIP Office (perlindungan zip bomb & deteksi format PPTX/DOCX/XLSX).
 * Dijalankan pada metadata entri SEBELUM mendekompres isi berkas apa pun.
 *
 * @param {Array<{ name: string, dir?: boolean, uncompressedSize?: number }>} entries
 * @param {{ maxEntries?: number, maxUncompressedBytes?: number }} [limits]
 * @returns {{
 *   ok: boolean,
 *   reason: 'suspicious_zip'|'macro'|'not_office'|null,
 *   message: string|null,
 *   kind: 'pptx'|'docx'|'xlsx'|null,
 *   mediaImageCount: number,
 *   totalUncompressedBytes: number
 * }}
 */
export function inspectOfficeZipEntries(entries, limits = {}) {
  const maxEntries = Number(limits.maxEntries) || OFFICE_ZIP_LIMITS.MAX_ENTRIES;
  const maxUncompressed = Number(limits.maxUncompressedBytes) || OFFICE_ZIP_LIMITS.MAX_UNCOMPRESSED_BYTES;

  const fail = (reason, message) => ({
    ok: false,
    reason,
    message,
    kind: null,
    mediaImageCount: 0,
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
  let mediaImageCount = 0;

  for (const entry of entries) {
    const rawName = String((entry && entry.name) || '');
    if (!isSafeZipEntryPath(rawName)) {
      return fail('suspicious_zip', DOC_COMPRESS_MICROCOPY.SUSPICIOUS_ZIP);
    }

    const size = Number(entry && entry.uncompressedSize);
    if (Number.isFinite(size)) {
      if (size < 0) {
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
    }
    if (lower === 'ppt/presentation.xml') {
      hasPptMain = true;
    } else if (lower === 'word/document.xml') {
      hasWordMain = true;
    } else if (lower === 'xl/workbook.xml') {
      hasXlMain = true;
    }

    if (lower.endsWith('/vbaproject.bin') || lower === 'vbaproject.bin' || lower.endsWith('/vbadata.xml')) {
      hasMacro = true;
    }

    if (
      !entry.dir &&
      /^(ppt|word|xl)\/media\/[^/]+\.(jpe?g|png|gif|webp|bmp|tiff?|emf|wmf|svg)$/i.test(norm)
    ) {
      mediaImageCount += 1;
    }
  }

  if (!hasContentTypes) {
    return fail('not_office', null);
  }

  let kind = null;
  if (hasPptMain) {
    kind = 'pptx';
  } else if (hasWordMain) {
    kind = 'docx';
  } else if (hasXlMain) {
    kind = 'xlsx';
  }

  if (!kind) {
    return fail('not_office', null);
  }

  if (hasMacro) {
    return fail('macro', DOC_COMPRESS_MICROCOPY.MACRO);
  }

  return {
    ok: true,
    reason: null,
    message: null,
    kind,
    mediaImageCount,
    totalUncompressedBytes: totalUncompressed,
  };
}
