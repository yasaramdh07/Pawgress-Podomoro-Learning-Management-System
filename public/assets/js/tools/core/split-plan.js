/**
 * Perencana pemisahan halaman PDF murni tanpa akses DOM.
 * Mendukung 3 mode: 'ranges' (rentang), 'every_n' (setiap N halaman), dan 'per_page' (satu per halaman).
 */

import { LIMITS } from './limits.js';
import { ToolError } from './errors.js';
import { parsePageRanges, sanitizeFilename } from './format.js';

export const SPLIT_MODES = Object.freeze({
  RANGES: 'ranges',
  EVERY_N: 'every_n',
  PER_PAGE: 'per_page',
});

/**
 * Ambil nama dasar berkas PDF tanpa ekstensi .pdf dan bersihkan dari path/karakter terlarang.
 *
 * @param {string} rawFilename
 * @param {string} [fallback='dokumen']
 * @returns {string}
 */
export function extractPdfBaseName(rawFilename, fallback = 'dokumen') {
  const cleanWithPdf = sanitizeFilename(rawFilename, {
    fallback,
    extension: '.pdf',
    maxLength: 60,
  });

  if (cleanWithPdf.toLowerCase().endsWith('.pdf')) {
    const stripped = cleanWithPdf.slice(0, -4).trim();
    return stripped || fallback;
  }

  return cleanWithPdf || fallback;
}

/**
 * Buat nama berkas bagian ke-k (mis. "<nama>-bagian-1.pdf").
 *
 * @param {string} baseName
 * @param {number} partNumber
 * @returns {string}
 */
export function buildSplitPartFilename(baseName, partNumber) {
  const base = extractPdfBaseName(baseName, 'dokumen');
  const part = Math.max(1, Math.floor(Number(partNumber) || 1));

  return sanitizeFilename(`${base}-bagian-${part}`, {
    fallback: `dokumen-bagian-${part}`,
    extension: '.pdf',
  });
}

/**
 * Bangun rencana pemisahan PDF dari mode dan parameter masukan.
 *
 * @param {{
 *   totalPages: number,
 *   mode: 'ranges'|'every_n'|'per_page',
 *   rangeInput?: string,
 *   everyN?: number|string,
 *   baseName?: string
 * }} params
 * @returns {{
 *   ok: boolean,
 *   code: string|null,
 *   error: string|null,
 *   offendingPage: number|null,
 *   mode: string,
 *   totalPages: number,
 *   files: Array<{
 *     partNumber: number,
 *     filename: string,
 *     pages: number[],
 *     pageIndices: number[],
 *     pageCount: number,
 *     rangeLabel: string
 *   }>,
 *   totalOutputFiles: number,
 *   isZip: boolean,
 *   zipFilename: string
 * }}
 */
export function buildSplitPlan(params) {
  const total = Math.floor(Number(params && params.totalPages) || 0);
  const mode = String((params && params.mode) || SPLIT_MODES.RANGES);
  const cleanBase = extractPdfBaseName((params && params.baseName) || 'dokumen', 'dokumen');

  const fail = (code, error, offendingPage = null) => ({
    ok: false,
    code,
    error,
    offendingPage,
    mode,
    totalPages: total,
    files: [],
    totalOutputFiles: 0,
    isZip: false,
    zipFilename: '',
  });

  if (total <= 0) {
    return fail('INVALID_TOTAL', 'Jumlah halaman PDF tidak valid.');
  }

  if (total > LIMITS.MAX_PDF_PAGES) {
    return fail('TOO_MANY_PAGES', ToolError.tooManyPages(total).message);
  }

  /** @type {Array<{ pages: number[], rangeLabel: string }>} */
  const groups = [];

  if (mode === SPLIT_MODES.RANGES) {
    const parsed = parsePageRanges(params.rangeInput ?? '', total, { allowOverlap: false });
    if (!parsed.ok) {
      return fail(parsed.code || 'INVALID_RANGE', parsed.error || 'Rentang halaman tidak valid.', parsed.offendingPage);
    }

    for (const r of parsed.ranges) {
      groups.push({
        pages: r.pages,
        rangeLabel: r.start === r.end ? `Hal. ${r.start}` : `Hal. ${r.start}-${r.end}`,
      });
    }
  } else if (mode === SPLIT_MODES.EVERY_N) {
    const rawN = params.everyN;
    const rawStr = typeof rawN === 'string' ? rawN.trim() : String(rawN ?? '').trim();

    if (rawStr === '' || !/^-?\d+$/.test(rawStr)) {
      return fail('INVALID_STEP', 'Masukkan jumlah halaman per berkas berupa bilangan bulat minimal 1.');
    }

    const n = Number(rawStr);
    if (!Number.isSafeInteger(n) || n < 1) {
      return fail('INVALID_STEP', 'Jumlah halaman per berkas minimal 1.');
    }

    for (let start = 1; start <= total; start += n) {
      const end = Math.min(total, start + n - 1);
      const pages = [];
      for (let p = start; p <= end; p += 1) {
        pages.push(p);
      }
      groups.push({
        pages,
        rangeLabel: start === end ? `Hal. ${start}` : `Hal. ${start}-${end}`,
      });
    }
  } else if (mode === SPLIT_MODES.PER_PAGE) {
    for (let p = 1; p <= total; p += 1) {
      groups.push({
        pages: [p],
        rangeLabel: `Hal. ${p}`,
      });
    }
  } else {
    return fail('UNKNOWN_MODE', 'Mode pemisahan PDF tidak dikenal.');
  }

  const files = groups.map((group, index) => {
    const partNumber = index + 1;
    return {
      partNumber,
      filename: buildSplitPartFilename(cleanBase, partNumber),
      pages: [...group.pages],
      pageIndices: group.pages.map((p) => p - 1),
      pageCount: group.pages.length,
      rangeLabel: group.rangeLabel,
    };
  });

  const zipFilename = sanitizeFilename(`${cleanBase}-pisah`, {
    fallback: 'pisah-pdf',
    extension: '.zip',
  });

  return {
    ok: true,
    code: null,
    error: null,
    offendingPage: null,
    mode,
    totalPages: total,
    files,
    totalOutputFiles: files.length,
    isZip: files.length > 1,
    zipFilename,
  };
}
