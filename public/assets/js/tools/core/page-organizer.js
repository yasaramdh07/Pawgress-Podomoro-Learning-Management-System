/**
 * Pengelola susunan halaman PDF murni tanpa akses DOM.
 * Mendukung pilih/pilih semua/kosongkan, putar kiri/kanan (menghormati atribut Rotate asli halaman),
 * hapus (selalu menyisakan minimal 1 halaman), geser kiri/kanan, ekstraksi halaman terpilih,
 * serta riwayat urungkan (undo) minimal 20 langkah.
 */

import { LIMITS } from './limits.js';
import { sanitizeFilename } from './format.js';
import { extractPdfBaseName } from './split-plan.js';

/**
 * Normalisasi sudut putaran halaman PDF ke kelipatan 90 derajat dalam rentang [0, 90, 180, 270].
 *
 * @param {number} degrees
 * @returns {0|90|180|270}
 */
export function normalizeRotation(degrees) {
  const num = Number(degrees) || 0;
  const snapped = Math.round(num / 90) * 90;
  const mod = ((snapped % 360) + 360) % 360;
  if (mod === 90 || mod === 180 || mod === 270) {
    return mod;
  }
  return 0;
}

function clonePages(pages) {
  return pages.map((p) => ({ ...p }));
}

function pushUndoSnapshot(state) {
  const snapshot = {
    pages: clonePages(state.pages),
    selectedIds: [...state.selectedIds],
  };

  const maxUndo = Math.max(LIMITS.MIN_UNDO_STEPS, Number(state.maxUndo) || 25);
  const nextStack = [...state.undoStack, snapshot];
  if (nextStack.length > maxUndo) {
    nextStack.splice(0, nextStack.length - maxUndo);
  }
  return nextStack;
}

/**
 * Buat state awal pengatur halaman PDF.
 *
 * @param {number|Array<{ baseRotation?: number }>} pageSpecs Jumlah halaman atau daftar metadata halaman asal
 * @param {{ maxUndo?: number }} [options={}]
 */
export function createOrganizerState(pageSpecs, options = {}) {
  const maxUndo = Math.max(LIMITS.MIN_UNDO_STEPS, Math.floor(Number(options.maxUndo) || 25));

  let specsArray = [];
  if (typeof pageSpecs === 'number') {
    const count = Math.max(0, Math.min(LIMITS.MAX_PDF_PAGES, Math.floor(pageSpecs)));
    specsArray = Array.from({ length: count }, () => ({ baseRotation: 0 }));
  } else if (Array.isArray(pageSpecs)) {
    specsArray = pageSpecs.slice(0, LIMITS.MAX_PDF_PAGES);
  }

  const pages = specsArray.map((spec, index) => {
    const baseRotation = normalizeRotation(spec && spec.baseRotation != null ? spec.baseRotation : 0);
    return {
      id: `page-${index + 1}`,
      originalPageNumber: index + 1,
      sourceIndex: index,
      baseRotation,
      deltaRotation: 0,
      effectiveRotation: baseRotation,
    };
  });

  return {
    pages,
    selectedIds: [],
    undoStack: [],
    maxUndo,
  };
}

/**
 * Toggle status terpilih satu halaman berdasarkan ID. (Tidak menambah langkah undo.)
 */
export function toggleSelectPage(state, pageId) {
  if (!state || !state.pages.some((p) => p.id === pageId)) {
    return state;
  }

  const exists = state.selectedIds.includes(pageId);
  const selectedIds = exists
    ? state.selectedIds.filter((id) => id !== pageId)
    : [...state.selectedIds, pageId];

  return {
    ...state,
    selectedIds,
  };
}

/**
 * Pilih seluruh halaman yang masih ada di susunan.
 */
export function selectAllPages(state) {
  if (!state) {
    return state;
  }
  return {
    ...state,
    selectedIds: state.pages.map((p) => p.id),
  };
}

/**
 * Kosongkan seluruh pilihan halaman.
 */
export function clearSelection(state) {
  if (!state || state.selectedIds.length === 0) {
    return state;
  }
  return {
    ...state,
    selectedIds: [],
  };
}

/**
 * Apakah penghapusan halaman terpilih diizinkan (harus menyisakan minimal 1 halaman).
 */
export function canDeleteSelected(state) {
  if (!state || state.selectedIds.length === 0) {
    return false;
  }
  const selectedSet = new Set(state.selectedIds);
  const remainingCount = state.pages.filter((p) => !selectedSet.has(p.id)).length;
  return remainingCount >= 1;
}

/**
 * Putar semua halaman terpilih sebesar deltaDegrees (-90 untuk kiri, +90 untuk kanan).
 * Menghormati atribut Rotate asli halaman (effectiveRotation = normalize(baseRotation + deltaRotation)).
 */
export function rotateSelectedPages(state, deltaDegrees) {
  if (!state || state.selectedIds.length === 0) {
    return state;
  }

  const step = normalizeRotation(deltaDegrees);
  if (step === 0) {
    return state;
  }

  const selectedSet = new Set(state.selectedIds);
  let changed = false;

  const nextPages = state.pages.map((page) => {
    if (!selectedSet.has(page.id)) {
      return page;
    }
    changed = true;
    const deltaRotation = normalizeRotation(page.deltaRotation + step);
    const effectiveRotation = normalizeRotation(page.baseRotation + deltaRotation);
    return {
      ...page,
      deltaRotation,
      effectiveRotation,
    };
  });

  if (!changed) {
    return state;
  }

  return {
    ...state,
    pages: nextPages,
    undoStack: pushUndoSnapshot(state),
  };
}

/**
 * Putar satu halaman tertentu berdasarkan ID (-90 atau +90).
 */
export function rotatePage(state, pageId, deltaDegrees) {
  if (!state || !state.pages.some((p) => p.id === pageId)) {
    return state;
  }

  const step = normalizeRotation(deltaDegrees);
  if (step === 0) {
    return state;
  }

  const nextPages = state.pages.map((page) => {
    if (page.id !== pageId) {
      return page;
    }
    const deltaRotation = normalizeRotation(page.deltaRotation + step);
    const effectiveRotation = normalizeRotation(page.baseRotation + deltaRotation);
    return {
      ...page,
      deltaRotation,
      effectiveRotation,
    };
  });

  return {
    ...state,
    pages: nextPages,
    undoStack: pushUndoSnapshot(state),
  };
}

/**
 * Hapus halaman terpilih dari susunan.
 * Menolak penghapusan bila seluruh halaman dipilih agar dokumen tidak pernah kosong (0 halaman).
 */
export function deleteSelectedPages(state) {
  if (!canDeleteSelected(state)) {
    return state;
  }

  const selectedSet = new Set(state.selectedIds);
  const nextPages = state.pages.filter((page) => !selectedSet.has(page.id));

  return {
    ...state,
    pages: nextPages,
    selectedIds: [],
    undoStack: pushUndoSnapshot(state),
  };
}

/**
 * Geser satu halaman dari posisi fromIndex ke toIndex (0-based).
 * Bila di luar batas / di tepi (mis. halaman pertama digeser ke kiri), tidak melakukan apa-apa.
 */
export function movePage(state, fromIndex, toIndex) {
  if (!state) {
    return state;
  }

  const len = state.pages.length;
  if (
    !Number.isInteger(fromIndex) ||
    !Number.isInteger(toIndex) ||
    fromIndex < 0 ||
    fromIndex >= len ||
    toIndex < 0 ||
    toIndex >= len ||
    fromIndex === toIndex
  ) {
    return state;
  }

  const nextPages = clonePages(state.pages);
  const [moved] = nextPages.splice(fromIndex, 1);
  nextPages.splice(toIndex, 0, moved);

  return {
    ...state,
    pages: nextPages,
    undoStack: pushUndoSnapshot(state),
  };
}

/**
 * Geser seluruh halaman terpilih satu langkah ke kiri (-1) atau ke kanan (+1),
 * berhenti dengan aman saat menempel di tepi.
 *
 * @param {ReturnType<typeof createOrganizerState>} state
 * @param {-1|1} direction
 */
export function moveSelectedPages(state, direction) {
  if (!state || state.selectedIds.length === 0 || (direction !== -1 && direction !== 1)) {
    return state;
  }

  const selectedSet = new Set(state.selectedIds);
  const nextPages = clonePages(state.pages);
  let movedAny = false;

  if (direction === -1) {
    for (let i = 1; i < nextPages.length; i += 1) {
      if (selectedSet.has(nextPages[i].id) && !selectedSet.has(nextPages[i - 1].id)) {
        const tmp = nextPages[i - 1];
        nextPages[i - 1] = nextPages[i];
        nextPages[i] = tmp;
        movedAny = true;
      }
    }
  } else {
    for (let i = nextPages.length - 2; i >= 0; i -= 1) {
      if (selectedSet.has(nextPages[i].id) && !selectedSet.has(nextPages[i + 1].id)) {
        const tmp = nextPages[i + 1];
        nextPages[i + 1] = nextPages[i];
        nextPages[i] = tmp;
        movedAny = true;
      }
    }
  }

  if (!movedAny) {
    return state;
  }

  return {
    ...state,
    pages: nextPages,
    undoStack: pushUndoSnapshot(state),
  };
}

/**
 * Urungkan (undo) langkah perubahan terakhir.
 */
export function undoOrganizer(state) {
  if (!state || state.undoStack.length === 0) {
    return state;
  }

  const nextStack = state.undoStack.slice(0, -1);
  const lastSnapshot = state.undoStack[state.undoStack.length - 1];

  return {
    ...state,
    pages: clonePages(lastSnapshot.pages),
    selectedIds: [...lastSnapshot.selectedIds],
    undoStack: nextStack,
  };
}

/**
 * Bangun rencana keluaran "Simpan susunan" (seluruh halaman tersisa sesuai urutan & putaran baru).
 *
 * @param {ReturnType<typeof createOrganizerState>} state
 * @param {string} [rawBaseName='dokumen']
 */
export function buildSaveArrangementPlan(state, rawBaseName = 'dokumen') {
  const base = extractPdfBaseName(rawBaseName, 'dokumen');
  const pages = (state && state.pages) || [];

  if (pages.length === 0) {
    return {
      ok: false,
      error: 'Tidak ada halaman yang tersisa untuk disimpan.',
      filename: '',
      pageCount: 0,
      operations: [],
    };
  }

  const filename = sanitizeFilename(`${base}-tersusun`, {
    fallback: 'dokumen-tersusun',
    extension: '.pdf',
  });

  return {
    ok: true,
    error: null,
    filename,
    pageCount: pages.length,
    operations: pages.map((p) => ({
      id: p.id,
      sourceIndex: p.sourceIndex,
      originalPageNumber: p.originalPageNumber,
      baseRotation: p.baseRotation,
      deltaRotation: p.deltaRotation,
      effectiveRotation: p.effectiveRotation,
    })),
  };
}

/**
 * Bangun rencana keluaran "Ambil terpilih" (halaman terpilih dalam urutan susunan saat ini + putarannya).
 *
 * @param {ReturnType<typeof createOrganizerState>} state
 * @param {string} [rawBaseName='dokumen']
 */
export function buildExtractSelectedPlan(state, rawBaseName = 'dokumen') {
  const base = extractPdfBaseName(rawBaseName, 'dokumen');
  const pages = (state && state.pages) || [];
  const selectedSet = new Set((state && state.selectedIds) || []);
  const chosen = pages.filter((p) => selectedSet.has(p.id));

  if (chosen.length === 0) {
    return {
      ok: false,
      error: 'Pilih minimal 1 halaman terlebih dahulu.',
      filename: '',
      pageCount: 0,
      operations: [],
    };
  }

  const filename = sanitizeFilename(`${base}-pilihan`, {
    fallback: 'dokumen-pilihan',
    extension: '.pdf',
  });

  return {
    ok: true,
    error: null,
    filename,
    pageCount: chosen.length,
    operations: chosen.map((p) => ({
      id: p.id,
      sourceIndex: p.sourceIndex,
      originalPageNumber: p.originalPageNumber,
      baseRotation: p.baseRotation,
      deltaRotation: p.deltaRotation,
      effectiveRotation: p.effectiveRotation,
    })),
  };
}
