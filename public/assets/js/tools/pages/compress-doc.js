/**
 * Modul halaman Alat: Kompres dokumen (/alat/kompres-dokumen) — Task 28 & 29 (PDF, PPTX, DOCX, XLSX).
 * Memproses hingga 10 dokumen secara berurutan di browser dengan 3 tingkat atau target ukuran
 * (maks. 4 percobaan penuh per berkas), progres dua tingkat, Batal, dan verifikasi wajib.
 */

import { LIMITS } from '../core/limits.js';
import { ERROR_CODES, MICROCOPY, ToolError } from '../core/errors.js';
import { formatBytes, formatMegabytesNumber, middleEllipsis } from '../core/format.js';
import {
  COMPRESS_LEVEL_KEYS,
  COMPRESS_LEVELS,
  MAX_COMPRESS_FILES,
  parseTargetMegabytes,
} from '../core/compress-levels.js';
import {
  RESULT_STATUS,
  buildCompressedFilename,
} from '../core/pdf-compress-logic.js';
import {
  DOC_COMPRESS_MICROCOPY,
  detectDocumentContainerFromBytes,
  inspectOfficeZipEntries,
} from '../core/doc-type-detector.js';
import { loadToolPrefs, saveToolPrefs } from '../core/prefs.js';
import { createProgressTracker } from '../core/progress.js';
import { createLifecycle } from '../core/lifecycle.js';
import { triggerBlobDownload } from '../core/download.js';
import { loadJsZip, loadPdfLib } from '../core/loader.js';
import { compressSinglePdfFile } from '../pdf-compressor.js';
import { compressSingleOfficeFile } from '../office-compressor.js';
import { bindToolUiControls } from '../ui-bindings.js';
import {
  announceLive,
  setHeaderWabulMood,
  setStepEnabled,
  showToolError,
} from '../dom-helpers.js';

const TOOL_SLUG = 'compress-doc';
const PREF_KEYS = ['level', 'targetPreset', 'targetCustomMb', 'allowRaster'];

const DEFAULT_PREFS = Object.freeze({
  level: COMPRESS_LEVEL_KEYS.BALANCED,
  targetPreset: '', // '', '1', '2', '5', '10', atau 'custom'
  targetCustomMb: '',
  allowRaster: false,
});

const ALLOWED_PREFS = Object.freeze({
  level: Object.values(COMPRESS_LEVEL_KEYS),
  targetPreset: ['', '1', '2', '5', '10', 'custom'],
});

const OFFICE_KINDS = new Set(['pptx', 'docx', 'xlsx']);

const OFFICE_LABELS = Object.freeze({
  pptx: 'PowerPoint',
  docx: 'Word',
  xlsx: 'Excel',
});

const KIND_ICONS_SVG = Object.freeze({
  pdf: '<svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" shape-rendering="crispEdges"><rect x="3" y="1" width="7" height="2"/><rect x="10" y="2" width="2" height="2"/><rect x="11" y="3" width="2" height="12"/><rect x="3" y="1" width="2" height="14"/><rect x="3" y="13" width="10" height="2"/><rect x="6" y="7" width="4" height="2"/><rect x="6" y="10" width="3" height="1"/></svg>',
  pptx: '<svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" shape-rendering="crispEdges"><rect x="1" y="2" width="14" height="2"/><rect x="1" y="4" width="2" height="8"/><rect x="13" y="4" width="2" height="8"/><rect x="1" y="11" width="14" height="2"/><rect x="4" y="6" width="4" height="4"/><rect x="9" y="6" width="3" height="1"/><rect x="9" y="8" width="3" height="2"/><rect x="7" y="13" width="2" height="2"/></svg>',
  docx: '<svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" shape-rendering="crispEdges"><rect x="3" y="1" width="7" height="2"/><rect x="10" y="2" width="2" height="2"/><rect x="11" y="3" width="2" height="12"/><rect x="3" y="1" width="2" height="14"/><rect x="3" y="13" width="10" height="2"/><rect x="6" y="5" width="4" height="2"/><rect x="6" y="8" width="4" height="2"/><rect x="6" y="11" width="3" height="1"/></svg>',
  xlsx: '<svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" shape-rendering="crispEdges"><rect x="2" y="2" width="12" height="2"/><rect x="2" y="12" width="12" height="2"/><rect x="2" y="4" width="2" height="8"/><rect x="12" y="4" width="2" height="8"/><rect x="6" y="4" width="2" height="8"/><rect x="4" y="7" width="8" height="2"/></svg>',
  skipped: '<svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" shape-rendering="crispEdges"><rect x="7" y="3" width="2" height="7"/><rect x="7" y="12" width="2" height="2"/></svg>',
});

const TRASH_SVG =
  '<svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" shape-rendering="crispEdges"><rect x="5" y="1" width="6" height="2"/><rect x="2" y="3" width="12" height="2"/><rect x="3" y="5" width="2" height="10"/><rect x="11" y="5" width="2" height="10"/><rect x="7" y="6" width="2" height="7"/><rect x="4" y="13" width="8" height="2"/></svg>';

const CHECK_SVG =
  '<svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" shape-rendering="crispEdges"><rect x="2" y="8" width="2" height="2"/><rect x="4" y="10" width="2" height="2"/><rect x="6" y="12" width="2" height="2"/><rect x="8" y="10" width="2" height="2"/><rect x="10" y="8" width="2" height="2"/><rect x="12" y="6" width="2" height="2"/><rect x="14" y="4" width="2" height="2"/></svg>';

const INFO_SVG =
  '<svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" shape-rendering="crispEdges"><rect x="5" y="1" width="6" height="2"/><rect x="5" y="13" width="6" height="2"/><rect x="1" y="5" width="2" height="6"/><rect x="13" y="5" width="2" height="6"/><rect x="7" y="4" width="2" height="2"/><rect x="7" y="7" width="2" height="5"/></svg>';

const ALERT_SVG =
  '<svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" shape-rendering="crispEdges"><rect x="7" y="2" width="2" height="8"/><rect x="7" y="12" width="2" height="2"/></svg>';

const CLOSE_SVG =
  '<svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" shape-rendering="crispEdges"><rect x="3" y="3" width="2" height="2"/><rect x="11" y="3" width="2" height="2"/><rect x="5" y="5" width="2" height="2"/><rect x="9" y="5" width="2" height="2"/><rect x="7" y="7" width="2" height="2"/><rect x="5" y="9" width="2" height="2"/><rect x="9" y="9" width="2" height="2"/><rect x="3" y="11" width="2" height="2"/><rect x="11" y="11" width="2" height="2"/></svg>';

let nextDocId = 1;

function isEncryptedPdfError(err) {
  if (!err) {
    return false;
  }
  const combined = `${err.name || ''} ${err.message || ''}`;
  return err.code === ERROR_CODES.PDF_ENCRYPTED || /encrypt|password/i.test(combined);
}

function isOutOfMemoryError(err) {
  const msg = String((err && err.message) || '');
  return err instanceof RangeError || /out of memory|allocation failed/i.test(msg);
}

function bindRadioGroupKeyboard(groupEl, selector, lifecycle, onActivate) {
  if (!groupEl) {
    return;
  }
  lifecycle.listen(groupEl, 'keydown', (event) => {
    if (!['ArrowRight', 'ArrowDown', 'ArrowLeft', 'ArrowUp'].includes(event.key)) {
      return;
    }
    const radios = Array.from(groupEl.querySelectorAll(selector)).filter((el) => !el.disabled);
    if (radios.length === 0) {
      return;
    }
    const currentIdx = radios.indexOf(document.activeElement);
    if (currentIdx < 0) {
      return;
    }
    event.preventDefault();
    const delta = event.key === 'ArrowRight' || event.key === 'ArrowDown' ? 1 : -1;
    const nextIdx = (currentIdx + delta + radios.length) % radios.length;
    const nextBtn = radios[nextIdx];
    nextBtn.focus();
    onActivate(nextBtn);
  });
}

export function init(rootEl) {
  const lifecycle = createLifecycle();
  const q = (sel) => rootEl.querySelector(sel);

  const dropzoneBox = q('[data-px-dropzone-box]');
  const dropzoneInput = q('[data-px-dropzone-input]');
  const dropzoneAddBtn = q('[data-px-dropzone-add]');

  const warnBox = q('[data-px-cdoc-warn]');
  const warnText = q('[data-px-cdoc-warn-text]');
  const warnActions = q('[data-px-cdoc-warn-actions]');
  const warnConfirmBtn = q('[data-px-cdoc-warn-confirm]');
  const warnCancelBtn = q('[data-px-cdoc-warn-cancel]');

  const fileListEl = q('[data-px-cdoc-file-list]');
  const summaryWrap = q('[data-px-cdoc-summary-wrap]');
  const summaryText = q('[data-px-cdoc-summary]');

  const targetGroup = q('[data-px-target-group]');
  const targetClearBtn = q('[data-px-target-clear]');
  const customWrap = q('[data-px-target-custom-wrap]');
  const customInput = q('[data-px-target-custom-input]');
  const targetErrorBox = q('[data-px-target-error]');
  const targetErrorText = q('[data-px-target-error-text]');

  const levelWrap = q('[data-px-level-wrap]');
  const levelGroup = q('[data-px-level-group]');
  const levelAutoBadge = q('[data-px-level-auto-badge]');

  const pdfOptionsWrap = q('[data-px-pdf-options-wrap]');
  const allowRasterCheck = q('[data-px-allow-raster]');
  const rasterBanner = q('[data-px-raster-banner]');

  const progressPanel = q('[data-px-cdoc-progress]');
  const progressBar = q('[data-px-cdoc-progress-bar]');
  const progressFill = progressBar ? progressBar.querySelector('i') : null;
  const progressAttemptEl = q('[data-px-cdoc-progress-attempt]');
  const progressItemEl = q('[data-px-cdoc-progress-item]');
  const cancelBtn = q('[data-px-cdoc-cancel]');

  const batchHead = q('[data-px-cdoc-batch-head]');
  const batchTitle = q('[data-px-cdoc-batch-title]');
  const batchDesc = q('[data-px-cdoc-batch-desc]');
  const zipBtn = q('[data-px-cdoc-zip-btn]');
  const resetBtn = q('[data-px-cdoc-reset-btn]');
  const resultsEl = q('[data-px-cdoc-results]');
  const placeholderEl = q('[data-px-cdoc-placeholder]');
  const submitBtn = q('[data-px-tool-submit]');

  const splitPdfUrl = (resultsEl && resultsEl.dataset.pxSplitUrl) || '/alat/pisah-pdf';

  let prefs = loadToolPrefs(TOOL_SLUG, DEFAULT_PREFS, ALLOWED_PREFS);
  if (customInput) {
    customInput.value = String(prefs.targetCustomMb || '');
  }
  if (allowRasterCheck) {
    allowRasterCheck.checked = Boolean(prefs.allowRaster);
  }

  /**
   * @type {Array<{
   *   id: string,
   *   file: Blob,
   *   name: string,
   *   size: number,
   *   kind: 'pdf'|'pptx'|'docx'|'xlsx'|'skipped',
   *   pageCount: number,
   *   mediaImageCount: number,
   *   skipReason: string|null,
   *   lastStatusBadge: { text: string, variant: string }|null
   * }>}
   */
  let items = [];
  let isBusy = false;
  let activeTracker = null;
  let activeDownloads = [];
  let pendingWarnResolver = null;
  let lastAttemptAnnounced = '';

  function persistPrefs() {
    saveToolPrefs(TOOL_SLUG, prefs, PREF_KEYS);
  }

  function clearActiveDownloads() {
    for (const dl of activeDownloads) {
      try {
        dl.revoke();
      } catch (_e) {
        // abaikan
      }
    }
    activeDownloads = [];
  }

  function getTotalBytes() {
    return items.reduce((acc, it) => acc + (it.kind !== 'skipped' ? it.size : 0), 0);
  }

  function getProcessableItems() {
    return items.filter((it) => (it.kind === 'pdf' || OFFICE_KINDS.has(it.kind)) && !it.skipReason);
  }

  function hasProcessablePdf() {
    return items.some((it) => it.kind === 'pdf' && !it.skipReason);
  }

  function resolveTargetConfig() {
    if (!prefs.targetPreset) {
      return { hasTarget: false, ok: true, bytes: null, label: null, error: null };
    }

    if (prefs.targetPreset === 'custom') {
      const rawVal = customInput ? customInput.value : prefs.targetCustomMb;
      if (!String(rawVal || '').trim()) {
        return {
          hasTarget: true,
          ok: false,
          bytes: null,
          label: null,
          error: 'Masukkan angka maksimal ukuran dalam MB.',
        };
      }
      const parsed = parseTargetMegabytes(rawVal);
      if (!parsed.ok || !parsed.bytes) {
        return {
          hasTarget: true,
          ok: false,
          bytes: null,
          label: null,
          error: parsed.error || 'Target ukuran belum valid.',
        };
      }
      const cleanLabel = `${String(parsed.mbValue).replace('.', ',')} MB`;
      return {
        hasTarget: true,
        ok: true,
        bytes: parsed.bytes,
        label: cleanLabel,
        error: null,
      };
    }

    const parsed = parseTargetMegabytes(prefs.targetPreset);
    return {
      hasTarget: true,
      ok: true,
      bytes: parsed.bytes,
      label: `${prefs.targetPreset} MB`,
      error: null,
    };
  }

  function renderFileRows() {
    if (!fileListEl) {
      return;
    }
    fileListEl.innerHTML = '';

    items.forEach((item, idx) => {
      const row = document.createElement('div');
      row.className = 'px-file-row';

      const lead = document.createElement('div');
      lead.className = 'px-file-row__lead';

      const thumb = document.createElement('div');
      thumb.className = 'px-file-row__thumb';
      thumb.innerHTML = KIND_ICONS_SVG[item.kind] || KIND_ICONS_SVG.skipped;

      const info = document.createElement('div');
      info.className = 'px-file-row__info';

      const nameLine = document.createElement('div');
      nameLine.className = 'd-flex flex-wrap align-items-center gap-2 min-w-0';

      const nameStrong = document.createElement('strong');
      nameStrong.className = 'px-file-row__name';
      nameStrong.title = item.name;
      nameStrong.textContent = middleEllipsis(item.name, 32);
      nameLine.appendChild(nameStrong);

      if (item.lastStatusBadge) {
        const stBadge = document.createElement('span');
        stBadge.className = `px-badge px-badge--${item.lastStatusBadge.variant}`;
        stBadge.textContent = item.lastStatusBadge.text;
        nameLine.appendChild(stBadge);
      }

      const metaSpan = document.createElement('span');
      metaSpan.className = 'px-caption';
      if (item.kind === 'pdf') {
        metaSpan.textContent = `${item.pageCount} halaman · ${formatBytes(item.size)}`;
      } else if (OFFICE_KINDS.has(item.kind)) {
        const kindLabel = OFFICE_LABELS[item.kind] || 'Office';
        metaSpan.textContent = `${kindLabel} · ${item.mediaImageCount} gambar · ${formatBytes(item.size)}`;
      } else {
        metaSpan.style.color = 'var(--coral)';
        metaSpan.textContent = `Dilewati: ${item.skipReason || 'Tidak didukung'}`;
      }

      info.append(nameLine, metaSpan);
      lead.append(thumb, info);

      const controls = document.createElement('div');
      controls.className = 'px-file-row__controls';

      const delBtn = document.createElement('button');
      delBtn.type = 'button';
      delBtn.className = 'px-file-row__btn px-file-row__btn--danger';
      delBtn.disabled = isBusy;
      delBtn.setAttribute('aria-label', `Hapus ${item.name}`);
      delBtn.innerHTML = TRASH_SVG;
      delBtn.addEventListener('click', () => {
        if (isBusy) {
          return;
        }
        const [removed] = items.splice(idx, 1);
        invalidateResults();
        updateWarnings();
        syncUiState();
        if (removed) {
          announceLive(rootEl, `${removed.name} dihapus dari daftar`);
        }
      });

      controls.appendChild(delBtn);
      row.append(lead, controls);
      fileListEl.appendChild(row);
    });
  }

  function updateWarnings() {
    if (!warnBox || !warnText || pendingWarnResolver) {
      return;
    }

    const totalBytes = getTotalBytes();
    const totalPdfPages = items
      .filter((it) => it.kind === 'pdf' && !it.skipReason)
      .reduce((acc, it) => acc + it.pageCount, 0);
    const isMobile = typeof window !== 'undefined' && window.innerWidth < 768;

    const msgs = [];
    if (totalBytes >= LIMITS.WARN_TOTAL_BYTES) {
      msgs.push(`Total berkas ${formatMegabytesNumber(totalBytes)} MB. Proses bisa lambat di HP.`);
    }
    if (isMobile && totalPdfPages >= LIMITS.WARN_MOBILE_PDF_PAGES) {
      msgs.push(`Total ${totalPdfPages} halaman PDF cukup besar di HP.`);
    }

    if (msgs.length === 0) {
      warnBox.hidden = true;
      warnText.textContent = '';
    } else {
      warnText.textContent = msgs.join(' ');
      warnBox.hidden = false;
    }
    if (warnActions) {
      warnActions.hidden = true;
    }
  }

  function promptHeavyBatchConfirm(totalBytes) {
    if (!warnBox || !warnText || !warnActions) {
      return Promise.resolve(true);
    }
    warnText.textContent = MICROCOPY.totalWarning(formatMegabytesNumber(totalBytes));
    warnActions.hidden = false;
    warnBox.hidden = false;

    return new Promise((resolve) => {
      pendingWarnResolver = (ok) => {
        pendingWarnResolver = null;
        warnActions.hidden = true;
        updateWarnings();
        resolve(ok);
      };
    });
  }

  function invalidateResults() {
    clearActiveDownloads();
    items.forEach((it) => {
      it.lastStatusBadge = null;
    });
    if (batchHead) {
      batchHead.hidden = true;
    }
    if (resultsEl) {
      resultsEl.hidden = true;
      resultsEl.innerHTML = '';
    }
    if (placeholderEl) {
      placeholderEl.hidden = false;
    }
    if (progressPanel) {
      progressPanel.hidden = true;
    }
    setStepEnabled(rootEl, 3, false);
  }

  function syncUiState() {
    const hasAnyRow = items.length > 0;
    const validItems = getProcessableItems();
    const hasValidDoc = validItems.length > 0;
    const hasPdf = hasProcessablePdf();
    const atLimit = items.length >= MAX_COMPRESS_FILES;

    if (dropzoneBox) {
      dropzoneBox.hidden = hasAnyRow;
    }
    if (dropzoneAddBtn) {
      dropzoneAddBtn.hidden = !hasAnyRow || atLimit;
      dropzoneAddBtn.disabled = isBusy || atLimit;
    }
    if (dropzoneInput) {
      dropzoneInput.disabled = isBusy || atLimit;
    }

    if (summaryWrap && summaryText) {
      summaryWrap.hidden = !hasAnyRow;
      if (hasAnyRow) {
        summaryText.textContent = `${items.length} dari ${MAX_COMPRESS_FILES} berkas · ${formatBytes(getTotalBytes())}`;
      }
    }

    renderFileRows();

    setStepEnabled(rootEl, 2, hasValidDoc && !isBusy);

    const targetCfg = resolveTargetConfig();

    if (targetGroup) {
      targetGroup.querySelectorAll('[data-px-target-chip]').forEach((btn) => {
        const val = btn.dataset.pxTargetChip;
        const checked = prefs.targetPreset === val;
        btn.classList.toggle('is-active', checked);
        btn.setAttribute('aria-checked', checked ? 'true' : 'false');
        btn.disabled = !hasValidDoc || isBusy;
      });
    }
    if (targetClearBtn) {
      targetClearBtn.hidden = !prefs.targetPreset;
      targetClearBtn.disabled = isBusy;
    }
    if (customWrap) {
      customWrap.hidden = prefs.targetPreset !== 'custom';
    }
    if (customInput) {
      customInput.disabled = !hasValidDoc || isBusy;
      if (!targetCfg.ok && prefs.targetPreset === 'custom') {
        customInput.setAttribute('aria-invalid', 'true');
      } else {
        customInput.removeAttribute('aria-invalid');
      }
    }
    if (targetErrorBox && targetErrorText) {
      const showErr = hasValidDoc && !targetCfg.ok;
      targetErrorBox.hidden = !showErr;
      targetErrorText.textContent = showErr ? targetCfg.error : '';
    }

    if (levelWrap) {
      levelWrap.classList.toggle('is-auto-selected', targetCfg.hasTarget);
    }
    if (levelAutoBadge) {
      levelAutoBadge.hidden = !targetCfg.hasTarget;
    }
    if (levelGroup) {
      levelGroup.querySelectorAll('[data-px-level-card]').forEach((btn) => {
        const val = btn.dataset.pxLevelCard;
        const checked = prefs.level === val;
        btn.classList.toggle('is-active', checked);
        btn.setAttribute('aria-checked', checked ? 'true' : 'false');
        btn.disabled = !hasValidDoc || isBusy || targetCfg.hasTarget;
      });
    }

    // Opsi "jadikan gambar" khusus PDF disembunyikan bila hanya ada berkas Office (PRD 3.5 / desain 2.3)
    if (pdfOptionsWrap) {
      pdfOptionsWrap.hidden = hasAnyRow && !hasPdf;
    }
    if (allowRasterCheck) {
      allowRasterCheck.checked = Boolean(prefs.allowRaster);
      allowRasterCheck.disabled = !hasPdf || isBusy;
    }
    if (rasterBanner) {
      rasterBanner.hidden = !prefs.allowRaster || !hasPdf;
    }

    if (submitBtn) {
      submitBtn.disabled = !hasValidDoc || isBusy || !targetCfg.ok;
    }
  }

  function setTwoLevelProgress(visible, percent, attemptLine, itemLine) {
    if (!progressPanel) {
      return;
    }
    progressPanel.hidden = !visible;
    if (visible && placeholderEl) {
      placeholderEl.hidden = true;
    }
    if (progressBar) {
      progressBar.setAttribute('aria-valuenow', String(percent));
    }
    if (progressFill) {
      progressFill.style.setProperty('--value', `${percent}%`);
    }
    if (progressAttemptEl && attemptLine && attemptLine !== lastAttemptAnnounced) {
      lastAttemptAnnounced = attemptLine;
      progressAttemptEl.textContent = attemptLine;
    }
    if (progressItemEl !== null && progressItemEl !== undefined) {
      progressItemEl.textContent = itemLine || '';
    }
  }

  async function inspectSelectedDocument(blob) {
    const name = String(blob.name || 'dokumen');
    const size = Math.max(0, Number(blob.size) || 0);

    if (size > LIMITS.MAX_FILE_BYTES) {
      return {
        kind: 'skipped',
        pageCount: 0,
        mediaImageCount: 0,
        skipReason: ToolError.fileTooLarge(formatMegabytesNumber(size), name).message,
      };
    }

    const headBuf = await blob.slice(0, 8192).arrayBuffer();
    const container = detectDocumentContainerFromBytes(headBuf);

    if (container === 'ole_encrypted') {
      return {
        kind: 'skipped',
        pageCount: 0,
        mediaImageCount: 0,
        skipReason: DOC_COMPRESS_MICROCOPY.LOCKED,
      };
    }

    if (container === 'ole_legacy') {
      return {
        kind: 'skipped',
        pageCount: 0,
        mediaImageCount: 0,
        skipReason: DOC_COMPRESS_MICROCOPY.LEGACY_OFFICE,
      };
    }

    if (container === 'pdf') {
      try {
        const PDFLib = await loadPdfLib();
        const bytes = await blob.arrayBuffer();
        const doc = await PDFLib.PDFDocument.load(bytes, { updateMetadata: false });
        if (doc.isEncrypted) {
          throw ToolError.pdfEncrypted();
        }
        const pageCount = doc.getPageCount();
        if (pageCount <= 0) {
          return {
            kind: 'skipped',
            pageCount: 0,
            mediaImageCount: 0,
            skipReason: 'Berkas PDF kosong atau rusak.',
          };
        }
        if (pageCount > LIMITS.MAX_PDF_PAGES) {
          return {
            kind: 'skipped',
            pageCount: 0,
            mediaImageCount: 0,
            skipReason: ToolError.tooManyPages(pageCount).message,
          };
        }

        return {
          kind: 'pdf',
          pageCount,
          mediaImageCount: 0,
          skipReason: null,
        };
      } catch (err) {
        if (isEncryptedPdfError(err)) {
          return {
            kind: 'skipped',
            pageCount: 0,
            mediaImageCount: 0,
            skipReason: DOC_COMPRESS_MICROCOPY.LOCKED,
          };
        }
        return {
          kind: 'skipped',
          pageCount: 0,
          mediaImageCount: 0,
          skipReason: 'Berkas PDF ini rusak atau tidak dapat dibaca.',
        };
      }
    }

    if (container === 'zip') {
      try {
        const JSZip = await loadJsZip();
        const zipBuf = await blob.arrayBuffer();
        const zip = await JSZip.loadAsync(zipBuf);

        const rawEntries = Object.values(zip.files).map((entry) => ({
          name: entry.unsafeOriginalName || entry.name,
          dir: Boolean(entry.dir),
          uncompressedSize:
            entry._data && typeof entry._data.uncompressedSize === 'number'
              ? entry._data.uncompressedSize
              : 0,
        }));

        // 1. Cek batas zip bomb & struktur entri sebelum membaca isi berkas apa pun
        let officeCheck = inspectOfficeZipEntries(rawEntries, { fileName: name });
        if (!officeCheck.ok) {
          return {
            kind: 'skipped',
            pageCount: 0,
            mediaImageCount: 0,
            skipReason: officeCheck.message || DOC_COMPRESS_MICROCOPY.unsupportedDoc(name),
          };
        }

        // 2. Baca [Content_Types].xml untuk mendeteksi format bermakro (.pptm/.docm/.xlsm)
        const ctKey = Object.keys(zip.files).find(
          (k) => k.replace(/\\/g, '/').toLowerCase() === '[content_types].xml'
        );
        if (ctKey) {
          const ctEntry = zip.files[ctKey];
          const ctSize = (ctEntry._data && ctEntry._data.uncompressedSize) || 0;
          if (ctSize <= 2 * 1024 * 1024) {
            const ctXml = await ctEntry.async('string');
            officeCheck = inspectOfficeZipEntries(rawEntries, {
              fileName: name,
              contentTypesXml: ctXml,
            });
            if (!officeCheck.ok) {
              return {
                kind: 'skipped',
                pageCount: 0,
                mediaImageCount: 0,
                skipReason: officeCheck.message || DOC_COMPRESS_MICROCOPY.MACRO,
              };
            }
          }
        }

        return {
          kind: officeCheck.kind,
          pageCount: 0,
          mediaImageCount: officeCheck.mediaImageCount,
          skipReason: null,
        };
      } catch (_zipErr) {
        return {
          kind: 'skipped',
          pageCount: 0,
          mediaImageCount: 0,
          skipReason: DOC_COMPRESS_MICROCOPY.SUSPICIOUS_ZIP,
        };
      }
    }

    return {
      kind: 'skipped',
      pageCount: 0,
      mediaImageCount: 0,
      skipReason: DOC_COMPRESS_MICROCOPY.unsupportedDoc(name),
    };
  }

  async function handleFilesSelected(incomingFiles) {
    if (isBusy || lifecycle.disposed || !incomingFiles || incomingFiles.length === 0) {
      return;
    }

    showToolError(rootEl, '');
    invalidateResults();

    isBusy = true;
    syncUiState();

    let runningBytes = getTotalBytes();
    const globalErrors = [];

    try {
      for (const file of incomingFiles) {
        if (lifecycle.disposed) {
          return;
        }
        if (!file) {
          continue;
        }

        if (items.length >= MAX_COMPRESS_FILES) {
          globalErrors.push(`Maksimal ${MAX_COMPRESS_FILES} dokumen sekali proses.`);
          break;
        }

        const size = Math.max(0, Number(file.size) || 0);
        if (size <= LIMITS.MAX_FILE_BYTES && runningBytes + size > LIMITS.MAX_TOTAL_BYTES) {
          globalErrors.push(ToolError.totalTooLarge(formatMegabytesNumber(runningBytes + size)).message);
          break;
        }

        const inspected = await inspectSelectedDocument(file);
        if (inspected.kind !== 'skipped') {
          runningBytes += size;
        }

        items.push({
          id: `cdoc-${nextDocId++}`,
          file,
          name: String(file.name || 'dokumen'),
          size,
          kind: inspected.kind,
          pageCount: inspected.pageCount,
          mediaImageCount: inspected.mediaImageCount,
          skipReason: inspected.skipReason,
          lastStatusBadge: null,
        });
      }
    } finally {
      isBusy = false;
    }

    if (globalErrors.length > 0) {
      showToolError(rootEl, globalErrors[0]);
    } else if (items.every((it) => it.kind === 'skipped')) {
      setHeaderWabulMood(rootEl, 'sad');
    } else {
      setHeaderWabulMood(rootEl, 'happy');
    }

    updateWarnings();
    syncUiState();
  }

  function buildStatusBadgeEl(status, text) {
    const span = document.createElement('span');
    let variant = 'private';
    let iconSvg = INFO_SVG;

    if (status === RESULT_STATUS.SUCCESS) {
      variant = 'done';
      iconSvg = CHECK_SVG;
    } else if (status === RESULT_STATUS.TARGET_UNMET) {
      variant = 'new';
      iconSvg = ALERT_SVG;
    } else if (status === RESULT_STATUS.OPTIMAL) {
      variant = 'private';
      iconSvg = INFO_SVG;
    } else {
      variant = 'urgent';
      iconSvg = CLOSE_SVG;
    }

    span.className = `px-badge px-badge--${variant}`;
    span.innerHTML = `${iconSvg}<span></span>`;
    span.querySelector('span').textContent = text;
    return span;
  }

  function createResultCardDom(record) {
    const card = document.createElement('div');
    card.className = `px-doc-result-card px-doc-result-card--${record.status}`;

    const head = document.createElement('div');
    head.className = 'd-flex flex-wrap align-items-center justify-content-between gap-2';

    const nameStrong = document.createElement('strong');
    nameStrong.className = 'px-prose m-0';
    nameStrong.title = record.originalName;
    nameStrong.textContent = middleEllipsis(record.originalName, 36);

    head.append(nameStrong, buildStatusBadgeEl(record.status, record.badgeText));
    card.appendChild(head);

    const headlineP = document.createElement('p');
    headlineP.className = 'px-prose m-0';
    headlineP.textContent = record.headline;
    card.appendChild(headlineP);

    if (record.showBars) {
      const barsWrap = document.createElement('div');
      barsWrap.className = 'px-doc-bars';
      barsWrap.setAttribute('role', 'img');
      barsWrap.setAttribute(
        'aria-label',
        `Perbandingan ukuran: sebelum ${formatBytes(record.originalBytes)}, sesudah ${formatBytes(record.finalBytes)}`
      );

      const beforeRow = document.createElement('div');
      beforeRow.className = 'px-doc-bar-row';
      beforeRow.innerHTML = `
        <span class="px-caption">Sebelum</span>
        <div class="px-progress"><i style="--value: ${record.beforeBarPercent}%"></i></div>
        <span class="px-caption">${formatBytes(record.originalBytes)}</span>
      `;

      const afterMod = record.status === RESULT_STATUS.TARGET_UNMET ? 'px-progress--gold' : 'px-progress--mint';
      const afterRow = document.createElement('div');
      afterRow.className = 'px-doc-bar-row';
      afterRow.innerHTML = `
        <span class="px-caption">Sesudah</span>
        <div class="px-progress ${afterMod}"><i style="--value: ${record.afterBarPercent}%"></i></div>
        <span class="px-caption">${formatBytes(record.finalBytes)}</span>
      `;

      barsWrap.append(beforeRow, afterRow);
      card.appendChild(barsWrap);
    }

    if (record.methodSummary) {
      const methodP = document.createElement('p');
      methodP.className = 'px-caption m-0';
      methodP.textContent = record.methodSummary;
      card.appendChild(methodP);
    }

    // Pesan khusus bila berkas Office besar karena video/audio tersemat
    if (record.avNotice && (!record.methodSummary || !record.methodSummary.includes(record.avNotice))) {
      const avBox = document.createElement('div');
      avBox.className = 'px-tool-warn-box';
      avBox.textContent = record.avNotice;
      card.appendChild(avBox);
    }

    // Banner pengingat buka hasil Office sebelum dikirim (desain-fase5b.md 2.6 & 5)
    if (record.officeCheckBanner) {
      const officeBanner = document.createElement('div');
      officeBanner.className = 'px-savings-notice';
      officeBanner.textContent = record.officeCheckBanner;
      card.appendChild(officeBanner);
    }

    if (record.usedRaster) {
      const rasterWarn = document.createElement('div');
      rasterWarn.className = 'px-tool-warn-box';
      rasterWarn.textContent = 'Perhatian: Teks pada PDF hasil ini tidak bisa dipilih atau dicari lagi.';
      card.appendChild(rasterWarn);
    }

    // Saran tindak lanjut saat target ukuran belum tercapai
    if (record.status === RESULT_STATUS.TARGET_UNMET && record.docKind === 'pdf') {
      const suggestBox = document.createElement('div');
      suggestBox.className = 'd-flex flex-column gap-2 pt-1';

      const suggestHint = document.createElement('span');
      suggestHint.className = 'px-caption';
      suggestHint.textContent = 'Coba pisah PDF jadi beberapa bagian lewat Pisah PDF.';
      suggestBox.appendChild(suggestHint);

      const suggestLinks = document.createElement('div');
      suggestLinks.className = 'd-flex flex-wrap gap-2';

      const splitLink = document.createElement('a');
      splitLink.href = splitPdfUrl;
      splitLink.className = 'px-btn px-btn--ghost';
      splitLink.textContent = 'Pisah PDF';
      suggestLinks.appendChild(splitLink);

      if (!prefs.allowRaster) {
        const allowRasterBtn = document.createElement('button');
        allowRasterBtn.type = 'button';
        allowRasterBtn.className = 'px-btn px-btn--lav';
        allowRasterBtn.textContent = 'Izinkan jadikan gambar';
        allowRasterBtn.addEventListener('click', () => {
          if (isBusy) {
            return;
          }
          prefs = { ...prefs, allowRaster: true };
          persistPrefs();
          syncUiState();
          runCompression();
        });
        suggestLinks.appendChild(allowRasterBtn);
      }

      suggestBox.appendChild(suggestLinks);
      card.appendChild(suggestBox);
    }

    if (record.blob && record.outputFilename) {
      const actions = document.createElement('div');
      actions.className = 'd-flex flex-wrap align-items-center gap-2 pt-1';

      const extDot = `.${record.docKind || 'pdf'}`;
      let lastDl = null;
      const doDownload = () => {
        lastDl = triggerBlobDownload(record.blob, record.outputFilename, {
          fallbackName: 'dokumen-kecil',
          extension: extDot,
          lifecycle,
        });
        activeDownloads.push(lastDl);
      };

      const dlBtn = document.createElement('button');
      dlBtn.type = 'button';
      dlBtn.className = 'px-btn';
      dlBtn.textContent = `Unduh (${record.outputFilename})`;
      dlBtn.addEventListener('click', doDownload);

      const tabBtn = document.createElement('button');
      tabBtn.type = 'button';
      tabBtn.className = 'px-btn px-btn--ghost';
      tabBtn.textContent = 'Buka di tab baru';
      tabBtn.addEventListener('click', () => {
        if (!lastDl) {
          lastDl = triggerBlobDownload(record.blob, record.outputFilename, {
            fallbackName: 'dokumen-kecil',
            extension: extDot,
            lifecycle,
          });
          activeDownloads.push(lastDl);
        } else {
          lastDl.openInNewTab();
        }
      });

      actions.append(dlBtn, tabBtn);
      card.appendChild(actions);
    }

    return card;
  }

  async function runCompression() {
    const validDocs = getProcessableItems();
    const targetCfg = resolveTargetConfig();
    if (isBusy || validDocs.length === 0 || !targetCfg.ok || lifecycle.disposed) {
      return;
    }

    const totalBytes = getTotalBytes();
    if (totalBytes >= LIMITS.WARN_TOTAL_BYTES) {
      const goAhead = await promptHeavyBatchConfirm(totalBytes);
      if (!goAhead) {
        return;
      }
    }

    showToolError(rootEl, '');
    invalidateResults();

    isBusy = true;
    lastAttemptAnnounced = '';
    syncUiState();
    setStepEnabled(rootEl, 3, true);
    setHeaderWabulMood(rootEl, 'focus');

    const tracker = lifecycle.trackProgress(createProgressTracker());
    activeTracker = tracker;

    const usedOutputNames = new Set();
    const resultRecords = [];
    const downloadableOutputs = [];

    try {
      let docCursor = 0;

      for (const item of items) {
        tracker.throwIfAborted();

        if (item.kind === 'skipped' || item.skipReason) {
          item.lastStatusBadge = { text: 'Dilewati', variant: 'urgent' };
          resultRecords.push({
            originalName: item.name,
            docKind: 'skipped',
            status: RESULT_STATUS.SKIPPED,
            badgeText: `Dilewati: ${middleEllipsis(item.skipReason || 'Tidak didukung', 28)}`,
            headline: item.skipReason || DOC_COMPRESS_MICROCOPY.unsupportedDoc(item.name),
            methodSummary: '',
            avNotice: null,
            officeCheckBanner: null,
            showBars: false,
            blob: null,
            outputFilename: null,
            usedRaster: false,
          });
          continue;
        }

        docCursor += 1;
        const filePrefix = validDocs.length > 1 ? `[Berkas ${docCursor}/${validDocs.length}] ` : '';

        const reportProgress = (info) => {
          const attemptLine = `${filePrefix}Percobaan ${info.attempt} dari ${info.maxAttempts}: ${info.stepLabel}`;
          const itemPct = info.itemTotal > 0 ? Math.round((info.itemCurrent / info.itemTotal) * 100) : 0;
          const overallPct = Math.min(
            99,
            Math.round(((docCursor - 1 + itemPct / 100) / validDocs.length) * 100)
          );
          setTwoLevelProgress(true, overallPct, attemptLine, info.itemText);
        };

        try {
          let res;
          if (item.kind === 'pdf') {
            res = await compressSinglePdfFile({
              file: item.file,
              pageCount: item.pageCount,
              hasTarget: targetCfg.hasTarget,
              targetBytes: targetCfg.bytes,
              targetLabel: targetCfg.label,
              manualLevel: prefs.level,
              allowRaster: Boolean(prefs.allowRaster),
              lifecycle,
              tracker,
              onProgress: reportProgress,
            });
          } else {
            res = await compressSingleOfficeFile({
              file: item.file,
              fileName: item.name,
              expectedKind: item.kind,
              hasTarget: targetCfg.hasTarget,
              targetBytes: targetCfg.bytes,
              targetLabel: targetCfg.label,
              manualLevel: prefs.level,
              lifecycle,
              tracker,
              onProgress: reportProgress,
            });
          }

          if (res.verificationFailed) {
            item.lastStatusBadge = { text: 'Gagal cek', variant: 'urgent' };
            resultRecords.push({
              originalName: item.name,
              docKind: item.kind,
              status: RESULT_STATUS.SKIPPED,
              badgeText: 'Dilewati: Gagal verifikasi',
              headline: res.errorMessage || DOC_COMPRESS_MICROCOPY.VERIFICATION_FAILED,
              methodSummary: 'Berkas asli tetap aman dan tidak ada hasil rusak yang ditawarkan.',
              avNotice: null,
              officeCheckBanner: null,
              showBars: false,
              blob: null,
              outputFilename: null,
              usedRaster: false,
            });
            continue;
          }

          const outcome = res.outcome;
          item.lastStatusBadge = {
            text: outcome.badgeText,
            variant: outcome.badgeVariant,
          };

          let outName = null;
          if (outcome.useCandidate && res.blob) {
            outName = buildCompressedFilename(item.name, item.kind, usedOutputNames);
            downloadableOutputs.push({
              filename: outName,
              ext: `.${item.kind}`,
              blob: res.blob,
            });
          }

          resultRecords.push({
            originalName: item.name,
            docKind: item.kind,
            status: outcome.status,
            badgeText: outcome.badgeText,
            headline: outcome.headline,
            methodSummary: outcome.methodSummary,
            avNotice: outcome.avNotice || null,
            officeCheckBanner: outcome.officeCheckBanner || null,
            showBars: true,
            originalBytes: outcome.originalBytes,
            finalBytes: outcome.finalBytes,
            beforeBarPercent: outcome.beforeBarPercent,
            afterBarPercent: outcome.afterBarPercent,
            blob: res.blob,
            outputFilename: outName,
            usedRaster: res.strategyUsed === 'rasterize' && outcome.useCandidate,
          });
        } catch (fileErr) {
          tracker.throwIfAborted();
          if (isOutOfMemoryError(fileErr)) {
            throw fileErr;
          }
          const msg = isEncryptedPdfError(fileErr)
            ? DOC_COMPRESS_MICROCOPY.LOCKED
            : ((fileErr && fileErr.message) || 'Berkas gagal diproses karena struktur dokumen tidak didukung.');
          item.lastStatusBadge = { text: 'Dilewati', variant: 'urgent' };
          resultRecords.push({
            originalName: item.name,
            docKind: item.kind,
            status: RESULT_STATUS.SKIPPED,
            badgeText: 'Dilewati: Galat berkas',
            headline: msg,
            methodSummary: '',
            avNotice: null,
            officeCheckBanner: null,
            showBars: false,
            blob: null,
            outputFilename: null,
            usedRaster: false,
          });
        }
      }

      setTwoLevelProgress(false, 100, '', '');

      if (resultsEl) {
        resultsEl.innerHTML = '';
        for (const rec of resultRecords) {
          resultsEl.appendChild(createResultCardDom(rec));
        }
        resultsEl.hidden = false;
      }
      if (placeholderEl) {
        placeholderEl.hidden = true;
      }

      const anyTargetUnmet = resultRecords.some((r) => r.status === RESULT_STATUS.TARGET_UNMET);
      const successCount = resultRecords.filter((r) => r.status === RESULT_STATUS.SUCCESS).length;
      const optimalCount = resultRecords.filter((r) => r.status === RESULT_STATUS.OPTIMAL).length;

      if (batchHead && batchTitle && batchDesc) {
        batchHead.classList.toggle('px-doc-batch-head--warn', anyTargetUnmet);

        if (anyTargetUnmet) {
          batchTitle.textContent = 'Hampir. Ini hasil terkecilnya.';
          batchDesc.textContent = `${downloadableOutputs.length} dokumen berhasil dikecilkan, tetapi ada yang belum mencapai batas ukuran target.`;
          setHeaderWabulMood(rootEl, 'focus');
        } else if (downloadableOutputs.length > 0) {
          batchTitle.textContent = 'Selesai!';
          batchDesc.textContent = `${downloadableOutputs.length} dokumen siap diunduh${
            optimalCount > 0 ? ` (${optimalCount} sudah optimal)` : ''
          }.`;
          setHeaderWabulMood(rootEl, 'excited');
        } else if (optimalCount > 0) {
          batchTitle.textContent = 'Sudah optimal';
          batchDesc.textContent = 'Seluruh dokumen yang dipilih sudah ringkas sehingga ukuran aslinya dipertahankan.';
          setHeaderWabulMood(rootEl, 'happy');
        } else {
          batchTitle.textContent = 'Tidak ada berkas yang dikecilkan';
          batchDesc.textContent = 'Periksa keterangan pada masing-masing baris berkas di bawah.';
          setHeaderWabulMood(rootEl, 'sad');
        }

        batchHead.hidden = false;
      }

      if (zipBtn) {
        if (downloadableOutputs.length > 1) {
          zipBtn.hidden = false;
          zipBtn.onclick = async () => {
            const JSZip = await loadJsZip();
            const zip = new JSZip();
            for (const out of downloadableOutputs) {
              zip.file(out.filename, out.blob, { compression: 'STORE', binary: true });
            }
            const zipBlob = await zip.generateAsync({
              type: 'blob',
              compression: 'STORE',
              streamFiles: true,
            });
            const dl = triggerBlobDownload(zipBlob, 'dokumen-kecil.zip', {
              fallbackName: 'dokumen-kecil',
              extension: '.zip',
              lifecycle,
            });
            activeDownloads.push(dl);
          };
        } else {
          zipBtn.hidden = true;
          zipBtn.onclick = null;
        }
      }

      if (downloadableOutputs.length === 1 && successCount === 1 && !anyTargetUnmet) {
        const only = downloadableOutputs[0];
        const dl = triggerBlobDownload(only.blob, only.filename, {
          fallbackName: 'dokumen-kecil',
          extension: only.ext,
          lifecycle,
        });
        activeDownloads.push(dl);
      }
    } catch (err) {
      setTwoLevelProgress(false, 0, '', '');
      setStepEnabled(rootEl, 3, false);

      if (err && err.code === ERROR_CODES.CANCELLED) {
        showToolError(rootEl, ToolError.cancelled().message);
      } else if (isOutOfMemoryError(err)) {
        showToolError(rootEl, ToolError.outOfMemory().message);
      } else {
        showToolError(rootEl, (err && err.message) || 'Terjadi kendala saat mengompres dokumen.');
      }
    } finally {
      activeTracker = null;
      isBusy = false;
      syncUiState();
    }
  }

  if (targetGroup) {
    const activateTargetBtn = (btn, allowToggleOff = true) => {
      if (isBusy || btn.disabled) {
        return;
      }
      const val = btn.dataset.pxTargetChip;
      const nextPreset = allowToggleOff && prefs.targetPreset === val ? '' : val;
      prefs = { ...prefs, targetPreset: nextPreset };
      persistPrefs();
      invalidateResults();
      syncUiState();
      if (nextPreset === 'custom' && customInput) {
        customInput.focus();
      }
    };

    targetGroup.querySelectorAll('[data-px-target-chip]').forEach((btn) => {
      lifecycle.listen(btn, 'click', () => activateTargetBtn(btn, true));
    });

    bindRadioGroupKeyboard(targetGroup, '[data-px-target-chip]', lifecycle, (btn) =>
      activateTargetBtn(btn, false)
    );
  }

  if (targetClearBtn) {
    lifecycle.listen(targetClearBtn, 'click', () => {
      if (isBusy) {
        return;
      }
      prefs = { ...prefs, targetPreset: '' };
      persistPrefs();
      invalidateResults();
      syncUiState();
    });
  }

  if (customInput) {
    lifecycle.listen(customInput, 'input', () => {
      if (isBusy) {
        return;
      }
      prefs = { ...prefs, targetCustomMb: customInput.value.trim() };
      persistPrefs();
      invalidateResults();
      syncUiState();
    });
  }

  if (levelGroup) {
    const activateLevelBtn = (btn) => {
      if (isBusy || btn.disabled) {
        return;
      }
      const val = btn.dataset.pxLevelCard;
      if (!Object.prototype.hasOwnProperty.call(COMPRESS_LEVELS, val)) {
        return;
      }
      prefs = { ...prefs, level: val };
      persistPrefs();
      invalidateResults();
      syncUiState();
    };

    levelGroup.querySelectorAll('[data-px-level-card]').forEach((btn) => {
      lifecycle.listen(btn, 'click', () => activateLevelBtn(btn));
    });

    bindRadioGroupKeyboard(levelGroup, '[data-px-level-card]', lifecycle, activateLevelBtn);
  }

  if (allowRasterCheck) {
    lifecycle.listen(allowRasterCheck, 'change', () => {
      if (isBusy) {
        return;
      }
      prefs = { ...prefs, allowRaster: Boolean(allowRasterCheck.checked) };
      persistPrefs();
      invalidateResults();
      syncUiState();
    });
  }

  if (warnConfirmBtn) {
    lifecycle.listen(warnConfirmBtn, 'click', () => pendingWarnResolver && pendingWarnResolver(true));
  }
  if (warnCancelBtn) {
    lifecycle.listen(warnCancelBtn, 'click', () => pendingWarnResolver && pendingWarnResolver(false));
  }

  if (resetBtn) {
    lifecycle.listen(resetBtn, 'click', () => {
      if (isBusy) {
        return;
      }
      items = [];
      invalidateResults();
      showToolError(rootEl, '');
      updateWarnings();
      syncUiState();
      setHeaderWabulMood(rootEl, 'happy');
    });
  }

  if (submitBtn) {
    lifecycle.listen(submitBtn, 'click', () => {
      runCompression();
    });
  }

  if (cancelBtn) {
    lifecycle.listen(cancelBtn, 'click', () => {
      if (activeTracker) {
        activeTracker.cancel();
      }
    });
  }

  bindToolUiControls(rootEl, lifecycle, {
    onFilesSelected: (files) => {
      handleFilesSelected(files);
    },
  });

  syncUiState();

  return {
    dispose() {
      clearActiveDownloads();
      lifecycle.dispose();
    },
  };
}
