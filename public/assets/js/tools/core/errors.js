/**
 * Kelas galat & microcopy Bahasa Indonesia sesuai docs/desain-fase5.md bagian 5.
 * Modul ES murni tanpa akses DOM.
 */

export const ERROR_CODES = Object.freeze({
  FILE_TOO_LARGE: 'FILE_TOO_LARGE',
  TOTAL_TOO_LARGE: 'TOTAL_TOO_LARGE',
  TOO_MANY_PAGES: 'TOO_MANY_PAGES',
  TOO_MANY_IMAGES: 'TOO_MANY_IMAGES',
  PDF_ENCRYPTED: 'PDF_ENCRYPTED',
  UNSUPPORTED_TYPE: 'UNSUPPORTED_TYPE',
  HEIC_UNSUPPORTED: 'HEIC_UNSUPPORTED',
  WEBP_UNSUPPORTED: 'WEBP_UNSUPPORTED',
  INVALID_RANGE: 'INVALID_RANGE',
  OUT_OF_MEMORY: 'OUT_OF_MEMORY',
  CANCELLED: 'CANCELLED',
  DOWNLOAD_FALLBACK: 'DOWNLOAD_FALLBACK',
});

export class ToolError extends Error {
  /**
   * @param {string} code
   * @param {string} message
   * @param {Record<string, unknown>} [meta={}]
   */
  constructor(code, message, meta = {}) {
    super(message);
    this.name = 'ToolError';
    this.code = code;
    this.meta = meta;
  }

  static fileTooLarge(sizeMbText, fileName = '') {
    return new ToolError(
      ERROR_CODES.FILE_TOO_LARGE,
      `Berkas ini ${sizeMbText} MB. Batasnya 50 MB per berkas.`,
      { sizeMbText, fileName }
    );
  }

  static totalTooLarge(totalMbText) {
    return new ToolError(
      ERROR_CODES.TOTAL_TOO_LARGE,
      `Total berkas ${totalMbText} MB. Batasnya 200 MB sekali proses.`,
      { totalMbText }
    );
  }

  static tooManyPages(pageCount) {
    return new ToolError(
      ERROR_CODES.TOO_MANY_PAGES,
      `PDF ini ${pageCount} halaman. Batasnya 300 halaman.`,
      { pageCount }
    );
  }

  static tooManyImages(limit = 40) {
    return new ToolError(
      ERROR_CODES.TOO_MANY_IMAGES,
      `Maksimal ${limit} gambar sekali proses.`,
      { limit }
    );
  }

  static pdfEncrypted() {
    return new ToolError(
      ERROR_CODES.PDF_ENCRYPTED,
      'PDF ini terkunci password dan belum bisa diproses.'
    );
  }

  static unsupportedType(fileName) {
    const label = String(fileName || 'Berkas ini').trim() || 'Berkas ini';
    return new ToolError(
      ERROR_CODES.UNSUPPORTED_TYPE,
      `${label} bukan berkas yang didukung alat ini.`,
      { fileName: label }
    );
  }

  static heicUnsupported() {
    return new ToolError(
      ERROR_CODES.HEIC_UNSUPPORTED,
      'Browser ini belum bisa membaca foto HEIC. Ubah format foto ke JPG di pengaturan kamera.'
    );
  }

  static webpUnsupported() {
    return new ToolError(
      ERROR_CODES.WEBP_UNSUPPORTED,
      'Browser ini belum bisa menyimpan WebP. Pilih JPG atau PNG.'
    );
  }

  static pageOutOfRange(page, total) {
    return new ToolError(
      ERROR_CODES.INVALID_RANGE,
      `Halaman ${page} tidak ada. PDF ini ${total} halaman.`,
      { page, total }
    );
  }

  static outOfMemory() {
    return new ToolError(
      ERROR_CODES.OUT_OF_MEMORY,
      'Berkas terlalu berat untuk perangkat ini. Coba kurangi jumlah halaman atau gambar.'
    );
  }

  static cancelled() {
    return new ToolError(
      ERROR_CODES.CANCELLED,
      'Proses dibatalkan. Tidak ada berkas yang dibuat.'
    );
  }

  static downloadFallback() {
    return new ToolError(
      ERROR_CODES.DOWNLOAD_FALLBACK,
      'Unduhan tidak mulai. Buka di tab baru.'
    );
  }
}

export const MICROCOPY = Object.freeze({
  PRIVACY_NOTE: 'Berkas diproses di perangkatmu dan tidak diunggah.',
  OFFICE_NOTE: 'Word/Excel ke PDF belum tersedia di sini.',
  CANCELLED: 'Proses dibatalkan. Tidak ada berkas yang dibuat.',
  ALREADY_OPTIMAL: 'Sudah optimal, ukuran asli dipertahankan.',
  DOWNLOAD_FALLBACK: 'Unduhan tidak mulai. Buka di tab baru.',
  totalWarning(totalMbText) {
    return `Total berkas ${totalMbText} MB. Proses bisa lambat di HP. Lanjutkan?`;
  },
  processingPage(current, total) {
    return `Memproses halaman ${current} dari ${total}`;
  },
  doneFiles(count) {
    return `Selesai! ${count} berkas siap diunduh.`;
  },
  savedPercent(percent, beforeText, afterText) {
    return `Hemat ${percent}% (${beforeText} jadi ${afterText})`;
  },
});
