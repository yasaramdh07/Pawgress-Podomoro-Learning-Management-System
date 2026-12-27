/**
 * Perencana PDF ke Gambar murni tanpa akses DOM:
 * skala render + penurunan otomatis (batas piksel), pemilihan halaman, dan penamaan berpadding.
 */

import { LIMITS } from './limits.js';
import { parsePageRanges, sanitizeFilename } from './format.js';
import { extractPdfBaseName } from './split-plan.js';

export const SHARPNESS_SCALES = Object.freeze({
  light: 1,
  normal: 2,
  sharp: 3,
});

export const PAGE_SELECT_MODES = Object.freeze({
  ALL: 'all',
  RANGE: 'range',
  MANUAL: 'manual',
});

/**
 * Hitung skala render akhir untuk satu halaman (ukuran halaman dalam poin 72 dpi).
 * Bila hasil melebihi batas piksel, skala diturunkan agar muat (ukuran dibulatkan ke bawah).
 *
 * @param {number} pageWidthPt
 * @param {number} pageHeightPt
 * @param {number} requestedScale 1, 2, atau 3
 * @param {number} [maxPixels=LIMITS.MAX_CANVAS_PIXELS]
 */
export function computeRenderScale(pageWidthPt, pageHeightPt, requestedScale, maxPixels = LIMITS.MAX_CANVAS_PIXELS) {
  const w = Math.max(1, Number(pageWidthPt) || 1);
  const h = Math.max(1, Number(pageHeightPt) || 1);
  const requested = Math.max(0.1, Number(requestedScale) || 1);
  const limit = Math.max(1, Math.floor(Number(maxPixels) || LIMITS.MAX_CANVAS_PIXELS));

  let scale = requested;
  let width = Math.max(1, Math.round(w * scale));
  let height = Math.max(1, Math.round(h * scale));
  let reduced = false;

  if (width * height > limit) {
    scale = requested * Math.sqrt(limit / (w * requested * h * requested));
    width = Math.max(1, Math.floor(w * scale));
    height = Math.max(1, Math.floor(h * scale));
    while (width * height > limit && (width > 1 || height > 1)) {
      if (width >= height) {
        width -= 1;
      } else {
        height -= 1;
      }
    }
    reduced = true;
  }

  return {
    requestedScale: requested,
    scale,
    width,
    height,
    pixels: width * height,
    reduced,
  };
}

/**
 * Pilih halaman keluaran.
 *
 * @param {{
 *   mode: 'all'|'range'|'manual',
 *   totalPages: number,
 *   rangeInput?: string,
 *   manualPages?: number[]
 * }} params
 * @returns {{ ok: boolean, pages: number[], error: string|null, offendingPage: number|null }}
 */
export function selectPagesToRender(params) {
  const total = Math.floor(Number(params && params.totalPages) || 0);
  const mode = String((params && params.mode) || PAGE_SELECT_MODES.ALL);
  const fail = (error, offendingPage = null) => ({ ok: false, pages: [], error, offendingPage });

  if (total <= 0) {
    return fail('Jumlah halaman PDF tidak valid.');
  }

  if (mode === PAGE_SELECT_MODES.ALL) {
    return { ok: true, pages: Array.from({ length: total }, (_, i) => i + 1), error: null, offendingPage: null };
  }

  if (mode === PAGE_SELECT_MODES.RANGE) {
    const parsed = parsePageRanges(params.rangeInput ?? '', total, { allowOverlap: false });
    if (!parsed.ok) {
      return fail(parsed.error || 'Rentang halaman tidak valid.', parsed.offendingPage);
    }
    return { ok: true, pages: [...parsed.pages].sort((a, b) => a - b), error: null, offendingPage: null };
  }

  if (mode === PAGE_SELECT_MODES.MANUAL) {
    const unique = new Set();
    for (const raw of params.manualPages || []) {
      const p = Math.floor(Number(raw));
      if (!Number.isFinite(p) || p < 1 || p > total) {
        return fail(`Halaman ${raw} tidak ada. PDF ini ${total} halaman.`, Number(raw));
      }
      unique.add(p);
    }
    if (unique.size === 0) {
      return fail('Pilih minimal 1 halaman terlebih dahulu.');
    }
    return { ok: true, pages: [...unique].sort((a, b) => a - b), error: null, offendingPage: null };
  }

  return fail('Cara memilih halaman tidak dikenal.');
}

/**
 * Lebar padding nomor halaman (minimal 3 digit, mis. 001; 1000 halaman -> 0001).
 */
export function pagePadWidth(totalPages) {
  const total = Math.max(1, Math.floor(Number(totalPages) || 1));
  return Math.max(3, String(total).length);
}

/**
 * Nama berkas gambar halaman, mis. "dokumen-halaman-001.jpg".
 *
 * @param {string} baseName
 * @param {number} pageNumber
 * @param {number} totalPages Jumlah halaman PDF asal (menentukan lebar padding)
 * @param {'jpg'|'png'} ext
 */
export function buildPageImageFilename(baseName, pageNumber, totalPages, ext) {
  const base = extractPdfBaseName(baseName, 'dokumen');
  const safeExt = ext === 'png' ? 'png' : 'jpg';
  const padded = String(Math.max(1, Math.floor(Number(pageNumber) || 1))).padStart(pagePadWidth(totalPages), '0');

  return sanitizeFilename(`${base}-halaman-${padded}`, {
    fallback: `dokumen-halaman-${padded}`,
    extension: `.${safeExt}`,
  });
}

/**
 * Rencana keluaran: daftar nama berkas per halaman terpilih dan apakah perlu ZIP.
 */
export function buildImageOutputPlan({ pages, totalPages, baseName, format }) {
  const ext = format === 'png' ? 'png' : 'jpg';
  const base = extractPdfBaseName(baseName, 'dokumen');
  const files = (pages || []).map((pageNumber) => ({
    pageNumber,
    filename: buildPageImageFilename(base, pageNumber, totalPages, ext),
  }));

  return {
    ext,
    mime: ext === 'png' ? 'image/png' : 'image/jpeg',
    files,
    isZip: files.length > 1,
    zipFilename: sanitizeFilename(`${base}-gambar`, { fallback: 'pdf-ke-gambar', extension: '.zip' }),
  };
}
