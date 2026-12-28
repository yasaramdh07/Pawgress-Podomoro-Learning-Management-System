/**
 * Satu-satunya sumber konfigurasi tingkat kompres dokumen & tangga percobaan target ukuran
 * sesuai PRD Fase 5b bagian 3.2 dan 3.3. Modul ES murni tanpa akses DOM.
 */

import { MB } from './limits.js';

export const COMPRESS_STRATEGIES = Object.freeze({
  IMAGE_RECOMPRESS: 'image_recompress',
  RASTERIZE: 'rasterize',
});

export const COMPRESS_LEVEL_KEYS = Object.freeze({
  BALANCED: 'balanced',
  COMPACT: 'compact',
  EXTREME: 'extreme',
});

/**
 * Urutan tingkat dari paling ringan (kualitas tertinggi) ke paling hemat (ukuran terkecil).
 */
export const LEVEL_ORDER = Object.freeze([
  COMPRESS_LEVEL_KEYS.BALANCED,
  COMPRESS_LEVEL_KEYS.COMPACT,
  COMPRESS_LEVEL_KEYS.EXTREME,
]);

/**
 * Tabel parameter tingkat sesuai PRD Fase 5b bagian 3.2.
 */
export const COMPRESS_LEVELS = Object.freeze({
  balanced: Object.freeze({
    key: 'balanced',
    label: 'Seimbang',
    description: 'Kualitas masih bagus',
    jpegQuality: 0.75,
    maxDimensionPx: 2000,
    rasterScale: 1.5,
    rasterQuality: 0.75,
  }),
  compact: Object.freeze({
    key: 'compact',
    label: 'Hemat',
    description: 'Lebih kecil, sedikit turun',
    jpegQuality: 0.60,
    maxDimensionPx: 1400,
    rasterScale: 1.25,
    rasterQuality: 0.60,
  }),
  extreme: Object.freeze({
    key: 'extreme',
    label: 'Sangat hemat',
    description: 'Paling kecil, bisa agak buram',
    jpegQuality: 0.45,
    maxDimensionPx: 1000,
    rasterScale: 1.0,
    rasterQuality: 0.45,
  }),
});

export const TARGET_SIZE_PRESETS_MB = Object.freeze([1, 2, 5, 10]);

export const MAX_COMPRESS_ATTEMPTS = 4;
export const MAX_COMPRESS_FILES = 10;
export const MIN_IMAGE_SAVINGS_RATIO = 0.10;

/**
 * Ambil objek konfigurasi tingkat berdasarkan kuncinya (bawaan: 'balanced').
 *
 * @param {string} levelKey
 */
export function getCompressLevel(levelKey) {
  const key = String(levelKey || '');
  return Object.prototype.hasOwnProperty.call(COMPRESS_LEVELS, key)
    ? COMPRESS_LEVELS[key]
    : COMPRESS_LEVELS.balanced;
}

/**
 * Urai masukan target ukuran MB (mendukung koma atau titik desimal, mis. "3,5" atau "2").
 * Mengembalikan byte bulat atau null bila kosong/tidak valid.
 *
 * @param {string|number|null|undefined} rawMb
 * @returns {{ ok: boolean, bytes: number|null, mbValue: number|null, error: string|null }}
 */
export function parseTargetMegabytes(rawMb) {
  if (rawMb === null || rawMb === undefined) {
    return { ok: true, bytes: null, mbValue: null, error: null };
  }

  const str = String(rawMb).trim().replace(',', '.');
  if (str === '') {
    return { ok: true, bytes: null, mbValue: null, error: null };
  }

  if (!/^\d+(\.\d{1,2})?$/.test(str)) {
    return {
      ok: false,
      bytes: null,
      mbValue: null,
      error: 'Masukkan angka target ukuran yang valid (contoh: 2 atau 3,5).',
    };
  }

  const num = Number(str);
  if (!Number.isFinite(num) || num < 0.1 || num > 200) {
    return {
      ok: false,
      bytes: null,
      mbValue: null,
      error: 'Target ukuran harus antara 0,1 MB dan 200 MB.',
    };
  }

  return {
    ok: true,
    bytes: Math.round(num * MB),
    mbValue: num,
    error: null,
  };
}

/**
 * Susun tangga kandidat langkah kompres dari yang paling ringan ke yang paling hemat.
 *
 * @param {{
 *   hasTarget: boolean,
 *   manualLevel?: 'balanced'|'compact'|'extreme',
 *   allowRaster?: boolean,
 *   docKind?: 'pdf'|'pptx'|'docx'|'xlsx'
 * }} options
 * @returns {Array<{
 *   strategy: 'image_recompress'|'rasterize',
 *   levelKey: 'balanced'|'compact'|'extreme',
 *   level: typeof COMPRESS_LEVELS.balanced,
 *   stepLabel: string
 * }>}
 */
export function buildCompressionLadder(options = {}) {
  const hasTarget = Boolean(options.hasTarget);
  const allowRaster = Boolean(options.allowRaster) && (options.docKind || 'pdf') === 'pdf';

  if (!hasTarget) {
    const level = getCompressLevel(options.manualLevel || COMPRESS_LEVEL_KEYS.BALANCED);
    const steps = [
      {
        strategy: COMPRESS_STRATEGIES.IMAGE_RECOMPRESS,
        levelKey: level.key,
        level,
        stepLabel: level.label,
      },
    ];

    if (allowRaster) {
      steps.push({
        strategy: COMPRESS_STRATEGIES.RASTERIZE,
        levelKey: level.key,
        level,
        stepLabel: `${level.label} (jadikan gambar)`,
      });
    }

    return steps;
  }

  const ladder = [];

  for (const key of LEVEL_ORDER) {
    const level = COMPRESS_LEVELS[key];
    ladder.push({
      strategy: COMPRESS_STRATEGIES.IMAGE_RECOMPRESS,
      levelKey: key,
      level,
      stepLabel: level.label,
    });
  }

  if (allowRaster) {
    for (const key of LEVEL_ORDER) {
      const level = COMPRESS_LEVELS[key];
      ladder.push({
        strategy: COMPRESS_STRATEGIES.RASTERIZE,
        levelKey: key,
        level,
        stepLabel: `${level.label} (jadikan gambar)`,
      });
    }
  }

  return ladder;
}

/**
 * Pilih indeks awal tangga berdasarkan estimasi ukuran sampel agar tidak membuang percobaan di HP.
 *
 * @param {{
 *   ladder: ReturnType<typeof buildCompressionLadder>,
 *   estimatedBalancedBytes?: number|null,
 *   estimatedCompactBytes?: number|null,
 *   targetBytes?: number|null,
 *   eligibleImages?: number|null
 * }} params
 * @returns {number}
 */
export function chooseInitialLadderIndex(params) {
  const ladder = (params && params.ladder) || [];
  if (ladder.length <= 1) {
    return 0;
  }

  // Bila sudah diketahui tidak ada gambar JPEG layak di PDF, langsung lompat ke raster (bila tersedia)
  if (params.eligibleImages === 0) {
    const firstRasterIdx = ladder.findIndex((s) => s.strategy === COMPRESS_STRATEGIES.RASTERIZE);
    return firstRasterIdx >= 0 ? firstRasterIdx : 0;
  }

  const target = Number(params.targetBytes) || 0;
  if (target <= 0) {
    return 0;
  }

  const estCompact = Number(params.estimatedCompactBytes) || 0;
  const estBalanced = Number(params.estimatedBalancedBytes) || 0;

  if (estCompact > 0 && estCompact > target * 1.2) {
    const extremeIdx = ladder.findIndex(
      (s) => s.strategy === COMPRESS_STRATEGIES.IMAGE_RECOMPRESS && s.levelKey === COMPRESS_LEVEL_KEYS.EXTREME
    );
    if (extremeIdx >= 0) {
      return extremeIdx;
    }
  }

  if (estBalanced > 0 && estBalanced > target * 1.25) {
    const compactIdx = ladder.findIndex(
      (s) => s.strategy === COMPRESS_STRATEGIES.IMAGE_RECOMPRESS && s.levelKey === COMPRESS_LEVEL_KEYS.COMPACT
    );
    if (compactIdx >= 0) {
      return compactIdx;
    }
  }

  return 0;
}

/**
 * Fungsi murni pemilih langkah berikutnya setelah satu percobaan selesai.
 * Menghormati batas maksimal 4 percobaan penuh per berkas.
 *
 * @param {{
 *   ladder: ReturnType<typeof buildCompressionLadder>,
 *   currentIndex: number,
 *   attemptsUsed: number,
 *   maxAttempts?: number,
 *   targetBytes?: number|null,
 *   originalBytes: number,
 *   lastResultBytes?: number|null,
 *   eligibleImages?: number|null
 * }} state
 * @returns {{
 *   done: boolean,
 *   reason: 'target_met'|'manual_done'|'max_attempts_reached'|'ladder_exhausted'|'no_eligible_images'|'continue',
 *   nextIndex: number|null,
 *   nextStep: ReturnType<typeof buildCompressionLadder>[number]|null
 * }}
 */
export function chooseNextLadderStep(state) {
  const ladder = (state && state.ladder) || [];
  const currentIndex = Math.max(0, Math.floor(Number(state.currentIndex) || 0));
  const attemptsUsed = Math.max(1, Math.floor(Number(state.attemptsUsed) || 1));
  const maxAttempts = Math.max(1, Math.floor(Number(state.maxAttempts) || MAX_COMPRESS_ATTEMPTS));
  const hasTarget = state.targetBytes !== null && state.targetBytes !== undefined && Number(state.targetBytes) > 0;
  const targetBytes = hasTarget ? Number(state.targetBytes) : null;
  const originalBytes = Math.max(0, Number(state.originalBytes) || 0);
  const lastBytes =
    state.lastResultBytes !== null && state.lastResultBytes !== undefined
      ? Number(state.lastResultBytes)
      : null;

  // 1. Mode target: segera berhenti begitu ukuran hasil valid <= target (dan lebih kecil dari asli)
  if (hasTarget && lastBytes !== null && lastBytes <= targetBytes && lastBytes < originalBytes) {
    return {
      done: true,
      reason: 'target_met',
      nextIndex: null,
      nextStep: null,
    };
  }

  // 2. Mode manual (tanpa target): berhenti bila percobaan pertama sudah mengecilkan berkas
  if (!hasTarget) {
    if (lastBytes !== null && lastBytes < originalBytes) {
      return {
        done: true,
        reason: 'manual_done',
        nextIndex: null,
        nextStep: null,
      };
    }

    if (attemptsUsed >= maxAttempts || currentIndex + 1 >= ladder.length) {
      return {
        done: true,
        reason: 'ladder_exhausted',
        nextIndex: null,
        nextStep: null,
      };
    }

    const nextIdx = currentIndex + 1;
    return {
      done: false,
      reason: 'continue',
      nextIndex: nextIdx,
      nextStep: ladder[nextIdx],
    };
  }

  // 3. Batas maksimal percobaan (4 percobaan penuh)
  if (attemptsUsed >= maxAttempts) {
    return {
      done: true,
      reason: 'max_attempts_reached',
      nextIndex: null,
      nextStep: null,
    };
  }

  const currentStep = ladder[currentIndex] || null;

  // 4. Bila strategi 1 menemukan 0 gambar layak, jangan ulangi tingkat strategi 1 lain
  if (
    currentStep &&
    currentStep.strategy === COMPRESS_STRATEGIES.IMAGE_RECOMPRESS &&
    state.eligibleImages === 0
  ) {
    const rasterIdx = ladder.findIndex(
      (step, idx) => idx > currentIndex && step.strategy === COMPRESS_STRATEGIES.RASTERIZE
    );
    if (rasterIdx >= 0) {
      return {
        done: false,
        reason: 'continue',
        nextIndex: rasterIdx,
        nextStep: ladder[rasterIdx],
      };
    }
    return {
      done: true,
      reason: 'no_eligible_images',
      nextIndex: null,
      nextStep: null,
    };
  }

  if (currentIndex + 1 >= ladder.length) {
    return {
      done: true,
      reason: 'ladder_exhausted',
      nextIndex: null,
      nextStep: null,
    };
  }

  let nextIndex = currentIndex + 1;
  const remainingAttempts = maxAttempts - attemptsUsed;
  const remainingSteps = ladder.length - 1 - currentIndex;

  // Bila sisa jatah percobaan lebih sedikit dari sisa anak tangga (mis. jatah terakhir pada mode raster),
  // lompat ke tingkat raster yang sepadan dengan jarak ke target agar peluang mencapai target maksimal.
  if (remainingAttempts === 1 && remainingSteps > 1) {
    if (lastBytes !== null && targetBytes !== null) {
      if (lastBytes > targetBytes * 1.45) {
        nextIndex = ladder.length - 1; // rasterize extreme
      } else if (lastBytes > targetBytes * 1.15) {
        nextIndex = Math.min(ladder.length - 1, currentIndex + 2); // rasterize compact
      }
    } else {
      nextIndex = ladder.length - 1;
    }
  }

  return {
    done: false,
    reason: 'continue',
    nextIndex,
    nextStep: ladder[nextIndex],
  };
}
