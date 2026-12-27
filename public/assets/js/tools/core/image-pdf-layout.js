/**
 * Perhitungan ukuran halaman PDF & penempatan gambar proporsional (contain + tengah).
 * Modul ES murni tanpa akses DOM.
 */

export const PAGE_SIZES_PT = Object.freeze({
  a4: Object.freeze({ shortSide: 595.28, longSide: 841.89 }),
  letter: Object.freeze({ shortSide: 612, longSide: 792 }),
});

export const MARGINS_PT = Object.freeze({
  none: 0,
  small: 20,
  medium: 40,
});

export const PX_TO_PT = 0.75;
export const MAX_PDF_PAGE_SIDE_PT = 14400;

/**
 * Ubah kunci margin ('none'|'small'|'medium') atau angka menjadi poin PDF.
 *
 * @param {'none'|'small'|'medium'|number} margin
 * @returns {number}
 */
export function resolveMarginPt(margin) {
  if (typeof margin === 'number' && Number.isFinite(margin)) {
    return Math.max(0, margin);
  }
  const key = String(margin || 'none').toLowerCase();
  return Object.prototype.hasOwnProperty.call(MARGINS_PT, key) ? MARGINS_PT[key] : 0;
}

/**
 * Hitung dimensi halaman PDF (poin) dan koordinat gambar (x, y, width, height)
 * agar gambar termuat proporsional (contain) tepat di tengah halaman.
 *
 * @param {number} imageWidthPx
 * @param {number} imageHeightPx
 * @param {{
 *   pageSize?: 'a4'|'letter'|'fit',
 *   orientation?: 'auto'|'portrait'|'landscape',
 *   margin?: 'none'|'small'|'medium'|number
 * }} [options={}]
 * @returns {{
 *   pageWidth: number,
 *   pageHeight: number,
 *   marginPt: number,
 *   x: number,
 *   y: number,
 *   drawWidth: number,
 *   drawHeight: number,
 *   resolvedOrientation: 'portrait'|'landscape'
 * }}
 */
export function computeImagePageLayout(imageWidthPx, imageHeightPx, options = {}) {
  const imgW = Math.max(1, Number(imageWidthPx) || 1);
  const imgH = Math.max(1, Number(imageHeightPx) || 1);

  const pageSizeKey = String(options.pageSize || 'a4').toLowerCase();
  const orientationOpt = String(options.orientation || 'auto').toLowerCase();
  let marginPt = resolveMarginPt(options.margin ?? 'none');

  let pageWidth;
  let pageHeight;
  let resolvedOrientation;

  if (pageSizeKey === 'fit') {
    let rawImgWpt = imgW * PX_TO_PT;
    let rawImgHpt = imgH * PX_TO_PT;
    let rawPageW = rawImgWpt + marginPt * 2;
    let rawPageH = rawImgHpt + marginPt * 2;

    const longestSide = Math.max(rawPageW, rawPageH);
    if (longestSide > MAX_PDF_PAGE_SIDE_PT) {
      const capScale = MAX_PDF_PAGE_SIDE_PT / longestSide;
      rawPageW *= capScale;
      rawPageH *= capScale;
      marginPt *= capScale;
    }

    pageWidth = Math.round(rawPageW * 100) / 100;
    pageHeight = Math.round(rawPageH * 100) / 100;
    resolvedOrientation = pageWidth > pageHeight ? 'landscape' : 'portrait';
  } else {
    const preset = PAGE_SIZES_PT[pageSizeKey] || PAGE_SIZES_PT.a4;

    if (orientationOpt === 'landscape') {
      resolvedOrientation = 'landscape';
    } else if (orientationOpt === 'portrait') {
      resolvedOrientation = 'portrait';
    } else {
      resolvedOrientation = imgW > imgH ? 'landscape' : 'portrait';
    }

    pageWidth = resolvedOrientation === 'landscape' ? preset.longSide : preset.shortSide;
    pageHeight = resolvedOrientation === 'landscape' ? preset.shortSide : preset.longSide;
  }

  // Pastikan margin tidak pernah menghabiskan seluruh halaman
  const safeMargin = Math.min(marginPt, Math.min(pageWidth, pageHeight) * 0.4);
  const availW = Math.max(1, pageWidth - safeMargin * 2);
  const availH = Math.max(1, pageHeight - safeMargin * 2);

  const scale = Math.min(availW / imgW, availH / imgH);
  const drawWidth = Math.round(imgW * scale * 100) / 100;
  const drawHeight = Math.round(imgH * scale * 100) / 100;

  const x = Math.round((safeMargin + (availW - drawWidth) / 2) * 100) / 100;
  const y = Math.round((safeMargin + (availH - drawHeight) / 2) * 100) / 100;

  return {
    pageWidth,
    pageHeight,
    marginPt: Math.round(safeMargin * 100) / 100,
    x,
    y,
    drawWidth,
    drawHeight,
    resolvedOrientation,
  };
}
