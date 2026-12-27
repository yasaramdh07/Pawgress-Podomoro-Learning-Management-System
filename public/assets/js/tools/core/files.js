/**
 * Deteksi tipe berkas dari isi (magic bytes) serta validasi ukuran & jumlah berkas.
 * Modul ES murni tanpa akses DOM.
 */

import { ToolError, MICROCOPY } from './errors.js';
import { formatMegabytesNumber } from './format.js';
import { LIMITS } from './limits.js';

const HEIC_BRANDS = new Set(['heic', 'heix', 'hevc', 'hevx', 'mif1', 'msf1']);

function toUint8Array(input) {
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

function asciiAt(bytes, offset, length) {
  if (offset < 0 || offset + length > bytes.length) {
    return '';
  }
  let out = '';
  for (let i = 0; i < length; i += 1) {
    out += String.fromCharCode(bytes[offset + i]);
  }
  return out;
}

/**
 * Deteksi tipe berkas murni dari magic bytes (PDF, JPEG, PNG, WebP, serta deteksi HEIC untuk pesan bantuan).
 *
 * @param {Uint8Array|ArrayBuffer} buffer
 * @returns {{ kind: 'pdf'|'jpeg'|'png'|'webp'|'heic', mime: string, ext: string }|null}
 */
export function detectFileTypeFromBytes(buffer) {
  const bytes = toUint8Array(buffer);
  if (bytes.length < 4) {
    return null;
  }

  // PNG: 89 50 4E 47 0D 0A 1A 0A
  if (
    bytes.length >= 8 &&
    bytes[0] === 0x89 &&
    bytes[1] === 0x50 &&
    bytes[2] === 0x4e &&
    bytes[3] === 0x47 &&
    bytes[4] === 0x0d &&
    bytes[5] === 0x0a &&
    bytes[6] === 0x1a &&
    bytes[7] === 0x0a
  ) {
    return { kind: 'png', mime: 'image/png', ext: 'png' };
  }

  // JPEG: FF D8 FF
  if (bytes[0] === 0xff && bytes[1] === 0xd8 && bytes[2] === 0xff) {
    return { kind: 'jpeg', mime: 'image/jpeg', ext: 'jpg' };
  }

  // WebP: "RIFF" .... "WEBP"
  if (
    bytes.length >= 12 &&
    asciiAt(bytes, 0, 4) === 'RIFF' &&
    asciiAt(bytes, 8, 4) === 'WEBP'
  ) {
    return { kind: 'webp', mime: 'image/webp', ext: 'webp' };
  }

  // PDF: "%PDF-" (biasanya di byte 0, spesifikasi PDF mengizinkan dalam 1024 byte pertama)
  const pdfScanLimit = Math.min(bytes.length - 5, 1020);
  for (let offset = 0; offset <= pdfScanLimit; offset += 1) {
    if (
      bytes[offset] === 0x25 &&
      bytes[offset + 1] === 0x50 &&
      bytes[offset + 2] === 0x44 &&
      bytes[offset + 3] === 0x46 &&
      bytes[offset + 4] === 0x2d
    ) {
      return { kind: 'pdf', mime: 'application/pdf', ext: 'pdf' };
    }
  }

  // ISO BMFF / HEIC: byte 4..7 = "ftyp" + brand HEIC/HEIF
  if (bytes.length >= 12 && asciiAt(bytes, 4, 4) === 'ftyp') {
    const majorBrand = asciiAt(bytes, 8, 4).toLowerCase();
    if (HEIC_BRANDS.has(majorBrand)) {
      return { kind: 'heic', mime: 'image/heic', ext: 'heic' };
    }
  }

  return null;
}

/**
 * Baca potongan awal (maks 1024 byte) dari Blob/File untuk mendeteksi magic bytes tanpa memuat seluruh berkas.
 *
 * @param {Blob|Uint8Array|ArrayBuffer} fileOrBytes
 * @returns {Promise<{ kind: 'pdf'|'jpeg'|'png'|'webp'|'heic', mime: string, ext: string }|null>}
 */
export async function detectFileType(fileOrBytes) {
  if (fileOrBytes && typeof fileOrBytes.slice === 'function') {
    const headBlob = fileOrBytes.slice(0, 1024);
    const buf = await headBlob.arrayBuffer();
    return detectFileTypeFromBytes(buf);
  }
  return detectFileTypeFromBytes(fileOrBytes);
}

/**
 * Validasi sekumpulan berkas (ukuran per berkas, total ukuran, jumlah maksimum, dan magic bytes).
 *
 * @param {Array<{ file: Blob & { name?: string, size?: number }, existingBytes?: number }|Blob>} incomingFiles
 * @param {{
 *   allowedKinds: Array<'pdf'|'jpeg'|'png'|'webp'>,
 *   existingCount?: number,
 *   existingTotalBytes?: number,
 *   maxFiles?: number,
 *   maxFileBytes?: number,
 *   maxTotalBytes?: number,
 *   warnTotalBytes?: number
 * }} rules
 * @returns {Promise<{
 *   accepted: Array<{ file: Blob, name: string, size: number, typeInfo: { kind: string, mime: string, ext: string } }>,
 *   errors: ToolError[],
 *   totalBytes: number,
 *   totalWarning: string|null
 * }>}
 */
export async function validateFiles(incomingFiles, rules) {
  const allowed = new Set(rules.allowedKinds || []);
  const existingCount = Math.max(0, Number(rules.existingCount) || 0);
  const maxFiles = rules.maxFiles != null ? Number(rules.maxFiles) : Infinity;
  const maxFileBytes = Number(rules.maxFileBytes) || LIMITS.MAX_FILE_BYTES;
  const maxTotalBytes = Number(rules.maxTotalBytes) || LIMITS.MAX_TOTAL_BYTES;
  const warnTotalBytes = Number(rules.warnTotalBytes) || LIMITS.WARN_TOTAL_BYTES;

  let runningCount = existingCount;
  let runningBytes = Math.max(0, Number(rules.existingTotalBytes) || 0);

  const accepted = [];
  const errors = [];

  for (const item of incomingFiles || []) {
    const blob = item && item.file ? item.file : item;
    if (!blob) {
      continue;
    }

    const name = String(blob.name || 'berkas');
    const size = Math.max(0, Number(blob.size) || 0);

    if (runningCount >= maxFiles) {
      if (maxFiles === LIMITS.MAX_IMAGES) {
        errors.push(ToolError.tooManyImages(maxFiles));
      } else {
        errors.push(new ToolError('TOO_MANY_FILES', `Maksimal ${maxFiles} berkas untuk alat ini.`));
      }
      break;
    }

    if (size > maxFileBytes) {
      errors.push(ToolError.fileTooLarge(formatMegabytesNumber(size), name));
      continue;
    }

    if (runningBytes + size > maxTotalBytes) {
      errors.push(ToolError.totalTooLarge(formatMegabytesNumber(runningBytes + size)));
      break;
    }

    const typeInfo = await detectFileType(blob);
    if (!typeInfo) {
      if (/\.heic$|\.heif$/i.test(name)) {
        errors.push(ToolError.heicUnsupported());
      } else {
        errors.push(ToolError.unsupportedType(name));
      }
      continue;
    }

    if (typeInfo.kind === 'heic' && !allowed.has('heic')) {
      errors.push(ToolError.heicUnsupported());
      continue;
    }

    if (!allowed.has(typeInfo.kind)) {
      errors.push(ToolError.unsupportedType(name));
      continue;
    }

    runningCount += 1;
    runningBytes += size;
    accepted.push({
      file: blob,
      name,
      size,
      typeInfo,
    });
  }

  const totalWarning = runningBytes >= warnTotalBytes
    ? MICROCOPY.totalWarning(formatMegabytesNumber(runningBytes))
    : null;

  return {
    accepted,
    errors,
    totalBytes: runningBytes,
    totalWarning,
  };
}
