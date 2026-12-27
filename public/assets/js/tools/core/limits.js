/**
 * Konstanta batas fitur Alat (PRD Fase 5 bagian 5).
 * Modul ES murni tanpa akses DOM.
 */

export const MB = 1024 * 1024;

export const LIMITS = Object.freeze({
  MAX_FILE_BYTES: 50 * MB,          // 50 MB per berkas
  WARN_TOTAL_BYTES: 100 * MB,       // peringatan pada 100 MB total
  MAX_TOTAL_BYTES: 200 * MB,        // 200 MB total sekali proses
  WARN_MOBILE_PDF_PAGES: 150,       // peringatan di HP pada 150 halaman
  MAX_PDF_PAGES: 300,               // batas 300 halaman PDF
  MAX_IMAGES: 40,                   // batas 40 gambar
  MAX_CANVAS_PIXELS: 16_000_000,    // 16 megapiksel per kanvas / decode
  MAX_FILENAME_LENGTH: 80,          // batas panjang nama berkas bersih
  MIN_MERGE_PDF_FILES: 2,           // minimal 2 PDF untuk Gabung PDF
  MIN_UNDO_STEPS: 20,               // minimal 20 langkah urungkan
});

/**
 * Turunkan dimensi lebar x tinggi secara proporsional bila melebihi batas piksel kanvas.
 *
 * @param {number} width
 * @param {number} height
 * @param {number} [maxPixels=LIMITS.MAX_CANVAS_PIXELS]
 * @returns {{ width: number, height: number, scale: number, clamped: boolean }}
 */
export function clampDimensionsToMaxPixels(width, height, maxPixels = LIMITS.MAX_CANVAS_PIXELS) {
  const w = Math.max(1, Math.round(Number(width) || 1));
  const h = Math.max(1, Math.round(Number(height) || 1));
  const limit = Math.max(1, Math.floor(Number(maxPixels) || LIMITS.MAX_CANVAS_PIXELS));
  const pixels = w * h;

  if (pixels <= limit) {
    return { width: w, height: h, scale: 1, clamped: false };
  }

  const scale = Math.sqrt(limit / pixels);
  const nextW = Math.max(1, Math.floor(w * scale));
  const nextH = Math.max(1, Math.floor(h * scale));

  return {
    width: nextW,
    height: nextH,
    scale,
    clamped: true,
  };
}
