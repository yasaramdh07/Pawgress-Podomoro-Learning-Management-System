/**
 * Pemformat ukuran, pembersih nama berkas, pembuat nama bawaan, dan pengurai rentang halaman.
 * Modul ES murni tanpa akses DOM.
 */

import { LIMITS } from './limits.js';

const WINDOWS_RESERVED_NAMES = new Set([
  'con', 'prn', 'aux', 'nul',
  'com1', 'com2', 'com3', 'com4', 'com5', 'com6', 'com7', 'com8', 'com9',
  'lpt1', 'lpt2', 'lpt3', 'lpt4', 'lpt5', 'lpt6', 'lpt7', 'lpt8', 'lpt9',
]);

function formatDecimalId(value, decimals = 1) {
  const factor = Math.pow(10, decimals);
  const rounded = Math.round(value * factor) / factor;
  if (Number.isInteger(rounded) || decimals <= 0) {
    return String(Math.round(rounded));
  }
  return rounded.toFixed(decimals).replace(/\.0+$/, '').replace('.', ',');
}

/**
 * Format angka megabyte dalam desimal Indonesia (tanpa satuan "MB"), mis. "2,4".
 *
 * @param {number} bytes
 * @returns {string}
 */
export function formatMegabytesNumber(bytes) {
  const safe = Math.max(0, Number(bytes) || 0);
  const mb = safe / (1024 * 1024);
  if (mb < 0.1 && safe > 0) {
    return '0,1';
  }
  return formatDecimalId(mb, 1);
}

/**
 * Format ukuran byte ke Bahasa Indonesia, mis. "0 B", "512 B", "14,5 KB", "2,4 MB", "1,2 GB".
 *
 * @param {number} bytes
 * @returns {string}
 */
export function formatBytes(bytes) {
  const safe = Math.max(0, Math.floor(Number(bytes) || 0));

  if (safe < 1024) {
    return `${safe} B`;
  }

  const kb = safe / 1024;
  if (kb < 1024) {
    const decimals = kb >= 100 ? 0 : 1;
    return `${formatDecimalId(kb, decimals)} KB`;
  }

  const mb = kb / 1024;
  if (mb < 1024) {
    const decimals = mb >= 100 ? 0 : 1;
    return `${formatDecimalId(mb, decimals)} MB`;
  }

  const gb = mb / 1024;
  return `${formatDecimalId(gb, 2).replace(/,0$/, '')} GB`;
}

/**
 * Bersihkan nama berkas: buang komponen path/traversal, karakter kontrol & terlarang,
 * batasi panjang, dan gunakan nama cadangan bila hasilnya kosong.
 *
 * @param {string} rawName
 * @param {{ fallback?: string, extension?: string, maxLength?: number }} [options={}]
 * @returns {string}
 */
export function sanitizeFilename(rawName, options = {}) {
  const fallbackBase = String(options.fallback || 'hasil')
    .replace(/[^a-zA-Z0-9_-]+/g, '-')
    .replace(/^-+|-+$/g, '') || 'hasil';

  const maxLength = Math.max(12, Math.floor(Number(options.maxLength) || LIMITS.MAX_FILENAME_LENGTH));

  const forcedExtRaw = options.extension ? String(options.extension).trim() : '';
  const forcedExt = forcedExtRaw
    ? (forcedExtRaw.startsWith('.') ? forcedExtRaw.toLowerCase() : `.${forcedExtRaw.toLowerCase()}`)
    : '';

  let text = typeof rawName === 'string' ? rawName : String(rawName ?? '');

  // Buang null byte & karakter kontrol lebih dulu
  text = text.replace(/[\u0000-\u001F\u007F]+/g, '');

  // Ambil komponen terakhir setelah pemisah path ('/' atau '\') agar path traversal terbuang
  const segments = text.split(/[\\/]+/).filter((seg) => seg !== '' && seg !== '.' && seg !== '..');
  let leaf = segments.length > 0 ? segments[segments.length - 1] : '';

  // Buang karakter terlarang sistem berkas & HTML (< > : " / \ | ? * ` ')
  leaf = leaf
    .replace(/[<>:"/\\|?*`']+/g, ' ')
    .replace(/\.\.+/g, '.')
    .replace(/\s+/g, ' ')
    .trim()
    .replace(/^[.\-\s]+|[.\-\s]+$/g, '');

  let detectedExt = '';
  let basePart = leaf;

  if (forcedExt) {
    if (basePart.toLowerCase().endsWith(forcedExt)) {
      basePart = basePart.slice(0, basePart.length - forcedExt.length);
    }
    detectedExt = forcedExt;
  } else {
    const extMatch = basePart.match(/^(.*?)(\.[a-zA-Z0-9]{1,8})$/);
    if (extMatch && extMatch[1].trim() !== '') {
      basePart = extMatch[1];
      detectedExt = extMatch[2].toLowerCase();
    }
  }

  basePart = basePart
    .replace(/^[.\-\s]+|[.\-\s]+$/g, '')
    .trim();

  if (!basePart || WINDOWS_RESERVED_NAMES.has(basePart.toLowerCase())) {
    basePart = fallbackBase;
  }

  const maxBaseLen = Math.max(4, maxLength - detectedExt.length);
  if (basePart.length > maxBaseLen) {
    basePart = basePart.slice(0, maxBaseLen).replace(/^[.\-\s]+|[.\-\s]+$/g, '').trim();
    if (!basePart) {
      basePart = fallbackBase.slice(0, maxBaseLen);
    }
  }

  return `${basePart}${detectedExt}`;
}

/**
 * Buat nama berkas bawaan dengan tanggal lokal (mis. "gabungan-20261227.pdf").
 *
 * @param {string} prefix
 * @param {Date} [date=new Date()]
 * @param {string} [extension='']
 * @returns {string}
 */
export function defaultName(prefix, date = new Date(), extension = '') {
  const d = date instanceof Date && !Number.isNaN(date.getTime()) ? date : new Date();
  const yyyy = String(d.getFullYear());
  const mm = String(d.getMonth() + 1).padStart(2, '0');
  const dd = String(d.getDate()).padStart(2, '0');
  const raw = `${prefix || 'hasil'}-${yyyy}${mm}${dd}`;

  return sanitizeFilename(raw, {
    fallback: 'hasil',
    extension,
  });
}

/**
 * Potong nama berkas di tengah dengan elipsis agar ekstensi di ujung kanan selalu terlihat.
 *
 * @param {string} filename
 * @param {number} [maxChars=34]
 * @returns {string}
 */
export function middleEllipsis(filename, maxChars = 34) {
  const str = String(filename || '');
  const limit = Math.max(12, Math.floor(Number(maxChars) || 34));
  if (str.length <= limit) {
    return str;
  }

  const dotIdx = str.lastIndexOf('.');
  const ext = dotIdx > 0 && str.length - dotIdx <= 8 ? str.slice(dotIdx) : '';
  const tailKeep = Math.min(12, ext.length + 5);
  const headKeep = Math.max(4, limit - tailKeep - 1);

  return `${str.slice(0, headKeep)}…${str.slice(str.length - tailKeep)}`;
}

/**
 * Urai string rentang halaman seperti "1-3, 5, 8-10" terhadap jumlah halaman PDF.
 *
 * @param {string} input
 * @param {number} totalPages
 * @param {{ allowOverlap?: boolean }} [options={}]
 * @returns {{
 *   ok: boolean,
 *   code: string|null,
 *   error: string|null,
 *   offendingPage: number|null,
 *   ranges: Array<{ start: number, end: number, pages: number[], label: string }>,
 *   pages: number[]
 * }}
 */
export function parsePageRanges(input, totalPages, options = {}) {
  const total = Math.floor(Number(totalPages) || 0);
  const allowOverlap = Boolean(options.allowOverlap);

  if (total <= 0) {
    return {
      ok: false,
      code: 'INVALID_TOTAL',
      error: 'Jumlah halaman PDF tidak valid.',
      offendingPage: null,
      ranges: [],
      pages: [],
    };
  }

  const raw = typeof input === 'string' ? input.trim() : String(input ?? '').trim();
  if (!raw) {
    return {
      ok: false,
      code: 'EMPTY_RANGE',
      error: 'Masukkan nomor atau rentang halaman terlebih dahulu.',
      offendingPage: null,
      ranges: [],
      pages: [],
    };
  }

  const parts = raw.split(',');
  const ranges = [];
  const allPages = [];
  const seen = new Set();

  for (const rawPart of parts) {
    const token = rawPart.trim();
    if (!token) {
      return {
        ok: false,
        code: 'EMPTY_TOKEN',
        error: 'Ada tanda koma tanpa nomor halaman. Contoh format: 1-3, 5.',
        offendingPage: null,
        ranges: [],
        pages: [],
      };
    }

    const singleMatch = token.match(/^(\d+)$/);
    const rangeMatch = token.match(/^(\d+)\s*-\s*(\d+)$/);

    if (!singleMatch && !rangeMatch) {
      // Tangkap angka negatif seperti "-2" supaya pesan menyebut halaman bermasalah bila relevan
      const negMatch = token.match(/^(-\d+)$/);
      if (negMatch) {
        const badNum = Number(negMatch[1]);
        return {
          ok: false,
          code: 'OUT_OF_RANGE',
          error: `Halaman ${badNum} tidak ada. PDF ini ${total} halaman.`,
          offendingPage: badNum,
          ranges: [],
          pages: [],
        };
      }

      return {
        ok: false,
        code: 'INVALID_TOKEN',
        error: `"${token}" bukan nomor atau rentang halaman yang valid.`,
        offendingPage: null,
        ranges: [],
        pages: [],
      };
    }

    const start = Number(singleMatch ? singleMatch[1] : rangeMatch[1]);
    const end = Number(singleMatch ? singleMatch[1] : rangeMatch[2]);

    if (!Number.isSafeInteger(start) || !Number.isSafeInteger(end)) {
      return {
        ok: false,
        code: 'INVALID_TOKEN',
        error: `"${token}" bukan nomor halaman yang valid.`,
        offendingPage: null,
        ranges: [],
        pages: [],
      };
    }

    if (start < 1 || start > total) {
      return {
        ok: false,
        code: 'OUT_OF_RANGE',
        error: `Halaman ${start} tidak ada. PDF ini ${total} halaman.`,
        offendingPage: start,
        ranges: [],
        pages: [],
      };
    }

    if (end < 1 || end > total) {
      return {
        ok: false,
        code: 'OUT_OF_RANGE',
        error: `Halaman ${end} tidak ada. PDF ini ${total} halaman.`,
        offendingPage: end,
        ranges: [],
        pages: [],
      };
    }

    if (start > end) {
      return {
        ok: false,
        code: 'REVERSED_RANGE',
        error: `Rentang ${start}-${end} terbalik (halaman ${start} lebih besar dari ${end}).`,
        offendingPage: start,
        ranges: [],
        pages: [],
      };
    }

    const rangePages = [];
    for (let p = start; p <= end; p += 1) {
      if (!allowOverlap && seen.has(p)) {
        const isSingle = start === end;
        return {
          ok: false,
          code: isSingle ? 'DUPLICATE_PAGE' : 'OVERLAPPING_RANGE',
          error: `Halaman ${p} disebut lebih dari sekali.`,
          offendingPage: p,
          ranges: [],
          pages: [],
        };
      }
      seen.add(p);
      rangePages.push(p);
      allPages.push(p);
    }

    ranges.push({
      start,
      end,
      pages: rangePages,
      label: start === end ? `${start}` : `${start}-${end}`,
    });
  }

  return {
    ok: true,
    code: null,
    error: null,
    offendingPage: null,
    ranges,
    pages: allPages,
  };
}
