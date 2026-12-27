/**
 * Perhitungan alat Gambar murni tanpa akses DOM:
 * dimensi hasil, pemilihan format/MIME/ekstensi, penamaan tanpa tabrakan, dan keputusan pertahankan asli.
 */

import { LIMITS, clampDimensionsToMaxPixels } from './limits.js';
import { sanitizeFilename } from './format.js';

export const RESIZE_MODES = Object.freeze({
  NONE: 'none',
  MAX_WIDTH: 'maxWidth',
  PERCENT: 'percent',
});

export const OUTPUT_FORMATS = Object.freeze({
  ORIGINAL: 'original',
  JPG: 'jpg',
  PNG: 'png',
  WEBP: 'webp',
});

const FORMAT_META = Object.freeze({
  jpg: { ext: 'jpg', mime: 'image/jpeg', lossy: true },
  png: { ext: 'png', mime: 'image/png', lossy: false },
  webp: { ext: 'webp', mime: 'image/webp', lossy: true },
});

/**
 * Hitung dimensi hasil. Tidak pernah memperbesar, rasio dijaga, dan dibatasi 16 megapiksel.
 *
 * @param {number} width
 * @param {number} height
 * @param {{ mode?: string, maxWidth?: number, percent?: number, maxPixels?: number }} [options]
 */
export function computeOutputDimensions(width, height, options = {}) {
  const w = Math.max(1, Math.round(Number(width) || 1));
  const h = Math.max(1, Math.round(Number(height) || 1));
  const mode = options.mode || RESIZE_MODES.NONE;
  const maxPixels = options.maxPixels || LIMITS.MAX_CANVAS_PIXELS;

  let scale = 1;
  if (mode === RESIZE_MODES.MAX_WIDTH) {
    const mw = Math.floor(Number(options.maxWidth) || 0);
    if (mw >= 1 && mw < w) {
      scale = mw / w;
    }
  } else if (mode === RESIZE_MODES.PERCENT) {
    const p = Number(options.percent) || 100;
    scale = Math.min(1, Math.max(1, p) / 100);
  }

  let outW = Math.max(1, Math.round(w * scale));
  let outH = Math.max(1, Math.round(h * scale));
  if (mode === RESIZE_MODES.MAX_WIDTH && scale < 1) {
    outW = Math.max(1, Math.floor(Number(options.maxWidth)));
  }

  const clamped = clampDimensionsToMaxPixels(outW, outH, maxPixels);

  return {
    width: clamped.width,
    height: clamped.height,
    scale: clamped.width / w,
    resized: clamped.width !== w || clamped.height !== h,
    clamped: clamped.clamped,
  };
}

/**
 * Pilih format keluaran akhir untuk satu berkas masukan.
 *
 * @param {'jpeg'|'png'|'webp'} inputKind
 * @param {'original'|'jpg'|'png'|'webp'} choice
 * @param {{ webpSupported?: boolean }} [caps]
 * @returns {{ ext: string, mime: string, kind: 'jpg'|'png'|'webp', lossy: boolean, changed: boolean, supported: boolean }}
 */
export function resolveOutputFormat(inputKind, choice, caps = {}) {
  const inputKey = inputKind === 'jpeg' ? 'jpg' : inputKind;
  const key = choice === OUTPUT_FORMATS.ORIGINAL || !FORMAT_META[choice] ? inputKey : choice;
  const meta = FORMAT_META[key] || FORMAT_META.jpg;
  const supported = key !== 'webp' || caps.webpSupported !== false;

  return {
    ext: meta.ext,
    mime: meta.mime,
    kind: key,
    lossy: meta.lossy,
    changed: key !== inputKey,
    supported,
  };
}

/**
 * Ekstensi dari MIME hasil encode sebenarnya (browser bisa diam-diam memakai PNG).
 */
export function extensionForMime(mime) {
  switch (String(mime || '').toLowerCase()) {
    case 'image/jpeg':
      return 'jpg';
    case 'image/webp':
      return 'webp';
    case 'image/png':
      return 'png';
    default:
      return null;
  }
}

/**
 * Susun nama hasil: nama asli + ekstensi baru, tanpa tabrakan ("foto.jpg", "foto-2.jpg", ...).
 *
 * @param {string} originalName
 * @param {string} ext
 * @param {Set<string>} usedNames Himpunan nama huruf kecil yang sudah dipakai (diubah in-place)
 */
export function buildResultFilename(originalName, ext, usedNames) {
  const safeExt = String(ext || 'jpg').replace(/^\./, '').toLowerCase();
  const leaf = sanitizeFilename(originalName, { fallback: 'gambar' });
  const dot = leaf.lastIndexOf('.');
  const base = dot > 0 ? leaf.slice(0, dot) : leaf;

  const used = usedNames instanceof Set ? usedNames : new Set();
  let candidate = sanitizeFilename(base, { fallback: 'gambar', extension: `.${safeExt}` });
  let counter = 2;
  while (used.has(candidate.toLowerCase())) {
    candidate = sanitizeFilename(`${base}-${counter}`, { fallback: 'gambar', extension: `.${safeExt}` });
    counter += 1;
  }
  used.add(candidate.toLowerCase());
  return candidate;
}

/**
 * Persen hemat (bulat, boleh negatif bila membesar).
 */
export function savedPercent(beforeBytes, afterBytes) {
  const before = Math.max(0, Number(beforeBytes) || 0);
  const after = Math.max(0, Number(afterBytes) || 0);
  if (before === 0) {
    return 0;
  }
  return Math.round(((before - after) / before) * 100);
}

/**
 * Pertahankan berkas asli bila format tidak berubah, gambar tidak diperkecil,
 * dan hasil encode ulang tidak lebih kecil.
 */
export function shouldKeepOriginal({ formatChanged, resized, beforeBytes, afterBytes }) {
  return !formatChanged && !resized && Number(afterBytes) >= Number(beforeBytes);
}
