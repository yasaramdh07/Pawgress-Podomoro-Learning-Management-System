/**
 * Modul halaman Alat: PDF ke Gambar (/alat/pdf-ke-gambar).
 * Render pdf.js satu halaman per waktu -> toBlob -> kanvas 0x0; ZIP (STORE) dibangun bertahap.
 */

import { LIMITS } from '../core/limits.js';
import { ERROR_CODES, MICROCOPY, ToolError } from '../core/errors.js';
import { validateFiles } from '../core/files.js';
import { formatBytes, middleEllipsis } from '../core/format.js';
import { extractPdfBaseName } from '../core/split-plan.js';
import {
  PAGE_SELECT_MODES,
  SHARPNESS_SCALES,
  buildImageOutputPlan,
  computeRenderScale,
  selectPagesToRender,
} from '../core/pdf-render-plan.js';
import { loadToolPrefs, saveToolPrefs } from '../core/prefs.js';
import { createProgressTracker } from '../core/progress.js';
import { createLifecycle, releaseCanvas } from '../core/lifecycle.js';
import { triggerBlobDownload } from '../core/download.js';
import { loadJsZip, loadPdfJs } from '../core/loader.js';
import { createLazyPdfThumbnailPool } from '../pdf-thumbnails.js';
import { bindToolUiControls } from '../ui-bindings.js';
import {
  hideResultCard,
  setHeaderWabulMood,
  setProgressVisible,
  setStepEnabled,
  showResultCard,
  showToolError,
} from '../dom-helpers.js';

const TOOL_SLUG = 'pdf-to-image';
const MOBILE_PAGE_WARN = 30;

const DEFAULT_PREFS = Object.freeze({ format: 'jpg', sharpness: 'normal', quality: 85 });
const ALLOWED_PREFS = Object.freeze({
  format: ['jpg', 'png'],
  sharpness: ['light', 'normal', 'sharp'],
});

function isPasswordError(err) {
  if (!err) {
    return false;
  }
  const name = String(err.name || '');
  const msg = String(err.message || '');
  return err.code === ERROR_CODES.PDF_ENCRYPTED || name === 'PasswordException' || /password|encrypt/i.test(name + msg);
}

function isOutOfMemoryError(err) {
  const msg = String((err && err.message) || '');
  return err instanceof RangeError || /out of memory|allocation failed/i.test(msg);
}

export function init(rootEl) {
  const lifecycle = createLifecycle();
  const q = (sel) => rootEl.querySelector(sel);

  const dropzoneBox = q('[data-px-dropzone-box]');
  const dropzoneInput = q('[data-px-dropzone-input]');
  const dropzoneAddBtn = q('[data-px-dropzone-add]');

  const warnBox = q('[data-px-pti-warn]');
  const warnText = q('[data-px-pti-warn-text]');
  const warnActions = q('[data-px-pti-warn-actions]');
  const warnConfirmBtn = q('[data-px-pti-warn-confirm]');
  const warnCancelBtn = q('[data-px-pti-warn-cancel]');

  const fileCard = q('[data-px-pti-file-card]');
  const fileThumb = q('[data-px-pti-thumb]');
  const fileNameEl = q('[data-px-pti-file-name]');
  const fileMetaEl = q('[data-px-pti-file-meta]');
  const removeBtn = q('[data-px-pti-remove]');

  const rangeInput = q('[data-px-pti-range-input]');
  const gridEl = q('[data-px-pti-grid]');
  const selectAllBtn = q('[data-px-pti-select-all]');
  const clearSelectBtn = q('[data-px-pti-clear-select]');
  const manualCount = q('[data-px-pti-manual-count]');
  const planErrorBox = q('[data-px-pti-plan-error]');
  const planErrorText = q('[data-px-pti-plan-error-text]');
  const estimateEl = q('[data-px-pti-estimate]');
  const qualityWrap = q('[data-px-pti-quality-wrap]');
  const qualityInput = q('[data-px-slider-input]');
  const baseNameInput = q('[data-px-pti-base-name]');
  const outputSummary = q('[data-px-pti-output-summary]');
  const notesList = q('[data-px-pti-notes]');

  const submitBtn = q('[data-px-tool-submit]');
  const cancelBtn = q('[data-px-progress-cancel]');

  const savedPrefs = loadToolPrefs(TOOL_SLUG, DEFAULT_PREFS, ALLOWED_PREFS);
  let prefs = { ...savedPrefs, pageMode: PAGE_SELECT_MODES.ALL };
  if (qualityInput) {
    qualityInput.value = String(prefs.quality);
    qualityInput.dispatchEvent(new Event('input'));
  }

  /** @type {{ file: Blob, name: string, size: number, pageCount: number, firstW: number, firstH: number }|null} */
  let currentPdf = null;
  let pdfDoc = null;
  let thumbPool = null;
  let manualSelected = new Set();
  let isBusy = false;
  let activeTracker = null;
  let activeDownload = null;
  let pendingWarnResolver = null;

  function clearActiveDownload() {
    if (activeDownload) {
      activeDownload.revoke();
      activeDownload = null;
    }
  }

  async function destroyDocs() {
    if (thumbPool) {
      const pool = thumbPool;
      thumbPool = null;
      await pool.destroy();
    }
    if (pdfDoc) {
      const doc = pdfDoc;
      pdfDoc = null;
      await lifecycle.destroyPdfDocument(doc);
    }
  }

  function currentSelection() {
    if (!currentPdf) {
      return null;
    }
    return selectPagesToRender({
      mode: prefs.pageMode,
      totalPages: currentPdf.pageCount,
      rangeInput: rangeInput ? rangeInput.value : '',
      manualPages: [...manualSelected],
    });
  }

  function currentBaseName() {
    return (baseNameInput && baseNameInput.value.trim()) || (currentPdf ? extractPdfBaseName(currentPdf.name) : 'dokumen');
  }

  function renderGrid() {
    if (!gridEl) {
      return;
    }
    if (thumbPool) {
      thumbPool.resetObservations();
    }
    gridEl.innerHTML = '';
    if (!currentPdf || prefs.pageMode !== PAGE_SELECT_MODES.MANUAL || !thumbPool) {
      return;
    }

    for (let n = 1; n <= currentPdf.pageCount; n += 1) {
      const selected = manualSelected.has(n);
      const card = document.createElement('div');
      card.className = `px-page-card${selected ? ' is-selected' : ''}`;
      card.setAttribute('role', 'listitem');
      card.dataset.pxPageNo = String(n);

      const pick = document.createElement('button');
      pick.type = 'button';
      pick.className = 'px-page-card__pick';
      pick.disabled = isBusy;
      pick.setAttribute('aria-pressed', selected ? 'true' : 'false');
      pick.setAttribute('aria-label', `Halaman ${n}`);

      const skel = document.createElement('div');
      skel.className = 'px-page-card__skeleton';
      skel.setAttribute('aria-hidden', 'true');
      pick.appendChild(skel);

      const check = document.createElement('span');
      check.className = 'px-page-card__check';
      check.hidden = !selected;
      check.textContent = '✓';

      const num = document.createElement('span');
      num.className = 'px-page-card__num';
      num.textContent = String(n);
      pick.append(check, num);

      pick.addEventListener('click', () => {
        if (isBusy) {
          return;
        }
        if (manualSelected.has(n)) {
          manualSelected.delete(n);
        } else {
          manualSelected.add(n);
        }
        card.classList.toggle('is-selected', manualSelected.has(n));
        pick.setAttribute('aria-pressed', manualSelected.has(n) ? 'true' : 'false');
        check.hidden = !manualSelected.has(n);
        onSelectionChanged();
      });

      card.appendChild(pick);
      gridEl.appendChild(card);

      thumbPool.observeSlot(card, n, (url) => {
        if (!pick.isConnected) {
          return;
        }
        const img = document.createElement('img');
        img.className = 'px-page-card__img';
        img.alt = `Halaman ${n}`;
        img.src = url;
        pick.insertBefore(img, pick.firstChild);
        skel.remove();
      });
    }
  }

  function updateEstimate() {
    if (!estimateEl) {
      return;
    }
    if (!currentPdf) {
      estimateEl.textContent = 'Perkiraan ukuran halaman pertama muncul setelah PDF dipilih.';
      return;
    }
    const scale = SHARPNESS_SCALES[prefs.sharpness] || 2;
    const calc = computeRenderScale(currentPdf.firstW, currentPdf.firstH, scale);
    estimateEl.textContent = `Halaman pertama ±${calc.width} x ${calc.height} px${
      calc.reduced ? ' (diturunkan otomatis, batas 16 megapiksel)' : ''
    }.`;
  }

  function onSelectionChanged() {
    clearActiveDownload();
    hideResultCard(rootEl);
    setStepEnabled(rootEl, 3, false);
    syncUiState(false);
  }

  function updateWarnings() {
    if (!warnBox || !warnText || pendingWarnResolver) {
      return;
    }
    warnBox.hidden = true;
    warnText.textContent = '';
    if (warnActions) {
      warnActions.hidden = true;
    }
  }

  function promptManyPagesConfirm(count) {
    if (!warnBox || !warnText || !warnActions) {
      return Promise.resolve(true);
    }
    warnText.textContent = `${count} halaman akan diproses. Di HP ini bisa lambat dan memakan memori. Lanjutkan?`;
    warnActions.hidden = false;
    warnBox.hidden = false;
    return new Promise((resolve) => {
      pendingWarnResolver = (ok) => {
        pendingWarnResolver = null;
        warnActions.hidden = true;
        warnBox.hidden = true;
        resolve(ok);
      };
    });
  }

  function syncUiState(rebuildGrid = false) {
    const hasFile = Boolean(currentPdf);

    if (dropzoneBox) {
      dropzoneBox.hidden = hasFile;
    }
    if (dropzoneAddBtn) {
      dropzoneAddBtn.hidden = !hasFile;
      dropzoneAddBtn.disabled = isBusy;
    }
    if (dropzoneInput) {
      dropzoneInput.disabled = isBusy;
    }
    if (fileCard) {
      fileCard.hidden = !hasFile;
    }
    if (hasFile && fileNameEl && fileMetaEl) {
      fileNameEl.title = currentPdf.name;
      fileNameEl.textContent = middleEllipsis(currentPdf.name, 34);
      fileMetaEl.textContent = `${currentPdf.pageCount} halaman · ${formatBytes(currentPdf.size)}`;
    }
    if (removeBtn) {
      removeBtn.disabled = isBusy;
    }

    setStepEnabled(rootEl, 2, hasFile && !isBusy);

    rootEl.querySelectorAll('[data-px-opt-group]').forEach((groupEl) => {
      const key = groupEl.dataset.pxOptGroup;
      groupEl.querySelectorAll('[data-px-opt-val]').forEach((btn) => {
        const active = btn.dataset.pxOptVal === prefs[key];
        btn.classList.toggle('is-active', active);
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        btn.disabled = !hasFile || isBusy;
      });
    });

    rootEl.querySelectorAll('[data-px-pti-panel]').forEach((panel) => {
      panel.hidden = panel.dataset.pxPtiPanel !== prefs.pageMode;
    });
    if (qualityWrap) {
      qualityWrap.hidden = prefs.format !== 'jpg';
    }

    if (rebuildGrid) {
      renderGrid();
    }
    if (manualCount) {
      manualCount.textContent = `${manualSelected.size} dipilih`;
    }
    if (selectAllBtn) {
      selectAllBtn.disabled = !hasFile || isBusy;
    }
    if (clearSelectBtn) {
      clearSelectBtn.disabled = !hasFile || isBusy || manualSelected.size === 0;
    }

    updateEstimate();

    const sel = currentSelection();
    const showError = hasFile && sel && !sel.ok && prefs.pageMode !== PAGE_SELECT_MODES.MANUAL;
    if (planErrorBox && planErrorText) {
      planErrorBox.hidden = !showError;
      planErrorText.textContent = showError ? sel.error : '';
    }
    if (rangeInput) {
      if (showError && prefs.pageMode === PAGE_SELECT_MODES.RANGE) {
        rangeInput.setAttribute('aria-invalid', 'true');
      } else {
        rangeInput.removeAttribute('aria-invalid');
      }
    }

    if (outputSummary) {
      if (hasFile && sel && sel.ok) {
        const plan = buildImageOutputPlan({
          pages: sel.pages,
          totalPages: currentPdf.pageCount,
          baseName: currentBaseName(),
          format: prefs.format,
        });
        outputSummary.textContent = plan.isZip
          ? `${plan.files.length} gambar akan dikemas dalam ${plan.zipFilename}`
          : `1 gambar: ${plan.files[0].filename}`;
      } else {
        outputSummary.textContent = '';
      }
    }

    if (submitBtn) {
      submitBtn.disabled = !hasFile || isBusy || !sel || !sel.ok;
    }
  }

  async function clearPdf() {
    clearActiveDownload();
    await destroyDocs();
    currentPdf = null;
    manualSelected = new Set();
    if (fileThumb) {
      fileThumb.textContent = 'PDF';
    }
    if (gridEl) {
      gridEl.innerHTML = '';
    }
    if (notesList) {
      notesList.hidden = true;
      notesList.innerHTML = '';
    }
    hideResultCard(rootEl);
    setStepEnabled(rootEl, 3, false);
    showToolError(rootEl, '');
    updateWarnings();
    syncUiState(false);
    setHeaderWabulMood(rootEl, 'happy');
  }

  async function handleFilesSelected(incoming) {
    if (isBusy || lifecycle.disposed || !incoming || incoming.length === 0) {
      return;
    }

    showToolError(rootEl, '');
    clearActiveDownload();
    hideResultCard(rootEl);
    setStepEnabled(rootEl, 3, false);

    const validation = await validateFiles([incoming[0]], { allowedKinds: ['pdf'], maxFiles: 1 });
    if (validation.errors.length > 0) {
      showToolError(rootEl, validation.errors[0].message);
      return;
    }
    if (validation.accepted.length === 0) {
      return;
    }

    const candidate = validation.accepted[0];
    isBusy = true;
    syncUiState(false);

    try {
      const pdfjs = await loadPdfJs();
      const buf = await candidate.file.arrayBuffer();
      let doc;
      try {
        doc = await pdfjs.getDocument({ data: new Uint8Array(buf), isEvalSupported: false }).promise;
      } catch (err) {
        if (isPasswordError(err)) {
          throw ToolError.pdfEncrypted();
        }
        throw err;
      }

      const pageCount = doc.numPages;
      if (pageCount <= 0) {
        await doc.destroy();
        throw new Error('Berkas PDF tidak memiliki halaman yang valid.');
      }
      if (pageCount > LIMITS.MAX_PDF_PAGES) {
        await doc.destroy();
        throw ToolError.tooManyPages(pageCount);
      }

      await destroyDocs();
      pdfDoc = lifecycle.trackPdfDocument(doc);

      const first = await doc.getPage(1);
      const vp = first.getViewport({ scale: 1 });
      if (typeof first.cleanup === 'function') {
        first.cleanup();
      }

      currentPdf = {
        file: candidate.file,
        name: candidate.name,
        size: candidate.size,
        pageCount,
        firstW: vp.width,
        firstH: vp.height,
      };
      manualSelected = new Set();

      if (baseNameInput) {
        baseNameInput.value = extractPdfBaseName(candidate.name, 'dokumen');
      }

      thumbPool = createLazyPdfThumbnailPool({
        file: candidate.file,
        lifecycle,
        targetWidth: 160,
        maxConcurrency: 2,
      });
      if (fileThumb) {
        fileThumb.textContent = 'PDF';
        thumbPool.observeSlot(fileThumb, 1, (url) => {
          if (!fileThumb.isConnected || !currentPdf) {
            return;
          }
          fileThumb.innerHTML = '';
          const img = document.createElement('img');
          img.src = url;
          img.alt = 'Halaman 1';
          img.width = 48;
          img.height = 48;
          fileThumb.appendChild(img);
        });
      }

      setHeaderWabulMood(rootEl, 'happy');
    } catch (err) {
      if (isPasswordError(err)) {
        showToolError(rootEl, ToolError.pdfEncrypted().message);
      } else if (err instanceof ToolError) {
        showToolError(rootEl, err.message);
      } else if (isOutOfMemoryError(err)) {
        showToolError(rootEl, ToolError.outOfMemory().message);
      } else {
        showToolError(rootEl, 'Berkas PDF ini rusak atau gagal dibaca.');
      }
    } finally {
      isBusy = false;
      syncUiState(true);
    }
  }

  async function renderOnePage(pageNumber, plan, quality) {
    let page = null;
    let canvas = null;
    try {
      page = await pdfDoc.getPage(pageNumber);
      const base = page.getViewport({ scale: 1 });
      const requested = SHARPNESS_SCALES[prefs.sharpness] || 2;
      const calc = computeRenderScale(base.width, base.height, requested);
      const viewport = page.getViewport({ scale: calc.scale });

      canvas = lifecycle.trackCanvas(document.createElement('canvas'));
      canvas.width = calc.width;
      canvas.height = calc.height;
      const ctx = canvas.getContext('2d', { alpha: false });
      if (!ctx) {
        throw new Error('Kanvas browser tidak tersedia.');
      }
      ctx.fillStyle = '#ffffff';
      ctx.fillRect(0, 0, canvas.width, canvas.height);

      await page.render({ canvasContext: ctx, viewport }).promise;

      const blob = await new Promise((resolve, reject) => {
        canvas.toBlob(
          (b) => (b ? resolve(b) : reject(new Error('Gagal mengenkode gambar.'))),
          plan.mime,
          plan.ext === 'jpg' ? quality : undefined
        );
      });

      return { blob, reduced: calc.reduced, width: calc.width, height: calc.height };
    } finally {
      if (page && typeof page.cleanup === 'function') {
        try {
          page.cleanup();
        } catch (_e) {
          // abaikan
        }
      }
      if (canvas) {
        lifecycle.untrackCanvas(canvas);
        releaseCanvas(canvas);
      }
    }
  }

  async function runConvert() {
    if (isBusy || !currentPdf || !pdfDoc || lifecycle.disposed) {
      return;
    }
    const sel = currentSelection();
    if (!sel || !sel.ok) {
      syncUiState(false);
      return;
    }

    const isMobile = window.innerWidth < 768;
    if (isMobile && sel.pages.length > MOBILE_PAGE_WARN) {
      const go = await promptManyPagesConfirm(sel.pages.length);
      if (!go) {
        return;
      }
    }

    const plan = buildImageOutputPlan({
      pages: sel.pages,
      totalPages: currentPdf.pageCount,
      baseName: currentBaseName(),
      format: prefs.format,
    });
    const quality = Math.min(1, Math.max(0.1, (Number(qualityInput ? qualityInput.value : prefs.quality) || 85) / 100));

    showToolError(rootEl, '');
    clearActiveDownload();
    hideResultCard(rootEl);
    if (notesList) {
      notesList.hidden = true;
      notesList.innerHTML = '';
    }

    isBusy = true;
    syncUiState(false);
    setStepEnabled(rootEl, 3, true);
    setHeaderWabulMood(rootEl, 'focus');

    const tracker = lifecycle.trackProgress(
      createProgressTracker({
        onUpdate({ percent, message }) {
          setProgressVisible(rootEl, true, percent, message);
        },
      })
    );
    activeTracker = tracker;

    const notes = [];
    const skipped = [];
    let produced = 0;

    try {
      const zip = plan.isZip ? new (await loadJsZip())() : null;
      let singleBlob = null;
      let singleName = '';
      let reducedCount = 0;

      for (let i = 0; i < plan.files.length; i += 1) {
        const entry = plan.files[i];
        tracker.update(i, plan.files.length, MICROCOPY.processingPage(i + 1, plan.files.length));
        await tracker.breathe();

        try {
          const result = await renderOnePage(entry.pageNumber, plan, quality);
          tracker.throwIfAborted();
          if (result.reduced) {
            reducedCount += 1;
          }
          if (zip) {
            zip.file(entry.filename, result.blob, { compression: 'STORE', binary: true });
          } else {
            singleBlob = result.blob;
            singleName = entry.filename;
          }
          produced += 1;
        } catch (pageErr) {
          tracker.throwIfAborted();
          if (isOutOfMemoryError(pageErr)) {
            throw pageErr;
          }
          skipped.push(entry.pageNumber);
        }
      }

      if (produced === 0) {
        setProgressVisible(rootEl, false);
        setStepEnabled(rootEl, 3, false);
        showToolError(rootEl, 'Tidak ada halaman yang berhasil diubah menjadi gambar.');
        return;
      }

      if (reducedCount > 0) {
        notes.push(`${reducedCount} halaman diturunkan resolusinya otomatis karena melebihi batas 16 megapiksel.`);
      }
      if (skipped.length > 0) {
        notes.push(`Halaman ${skipped.join(', ')} gagal dirender dan dilewati.`);
      }

      let outBlob;
      let outName;
      let title = 'Selesai!';
      let downloadLabel = 'Unduh gambar';

      if (zip) {
        tracker.update(plan.files.length, plan.files.length, 'Mengemas berkas ZIP...');
        await tracker.breathe();
        outBlob = await zip.generateAsync({ type: 'blob', compression: 'STORE', streamFiles: true });
        tracker.throwIfAborted();
        outName = plan.zipFilename;
        title = MICROCOPY.doneFiles(produced);
        downloadLabel = 'Unduh semua (ZIP)';
      } else {
        outBlob = singleBlob;
        outName = singleName;
      }

      const triggerDownload = () => {
        clearActiveDownload();
        activeDownload = triggerBlobDownload(outBlob, outName, {
          fallbackName: 'pdf-ke-gambar',
          lifecycle,
        });
      };
      triggerDownload();

      if (notesList && notes.length > 0) {
        notesList.innerHTML = '';
        notes.forEach((text) => {
          const li = document.createElement('li');
          li.textContent = text;
          notesList.appendChild(li);
        });
        notesList.hidden = false;
      }

      showResultCard(rootEl, {
        title,
        summary: `${outName} · ${produced} gambar · ${formatBytes(outBlob.size)}`,
        downloadLabel,
        onDownload: triggerDownload,
        onOpenTab: () => {
          if (activeDownload) {
            activeDownload.openInNewTab();
          }
        },
        onReset: () => {
          clearPdf();
        },
      });
    } catch (err) {
      setProgressVisible(rootEl, false);
      setStepEnabled(rootEl, 3, false);
      if (err && err.code === ERROR_CODES.CANCELLED) {
        showToolError(rootEl, ToolError.cancelled().message);
      } else if (isOutOfMemoryError(err)) {
        showToolError(rootEl, ToolError.outOfMemory().message);
      } else {
        showToolError(rootEl, (err && err.message) || 'Terjadi kendala saat mengubah PDF ke gambar.');
      }
    } finally {
      activeTracker = null;
      isBusy = false;
      syncUiState(false);
    }
  }

  rootEl.querySelectorAll('[data-px-opt-group]').forEach((groupEl) => {
    const key = groupEl.dataset.pxOptGroup;
    groupEl.querySelectorAll('[data-px-opt-val]').forEach((btn) => {
      lifecycle.listen(btn, 'click', () => {
        if (isBusy || btn.disabled) {
          return;
        }
        const val = btn.dataset.pxOptVal;
        const allowed = key === 'pageMode' ? Object.values(PAGE_SELECT_MODES) : ALLOWED_PREFS[key];
        if (!allowed || !allowed.includes(val)) {
          return;
        }
        prefs = { ...prefs, [key]: val };
        if (key !== 'pageMode') {
          saveToolPrefs(TOOL_SLUG, prefs, ['format', 'sharpness', 'quality']);
        }
        onSelectionChanged();
        if (key === 'pageMode') {
          renderGrid();
        }
      });
    });
  });

  if (rangeInput) {
    lifecycle.listen(rangeInput, 'input', () => {
      if (!isBusy) {
        onSelectionChanged();
      }
    });
  }
  if (baseNameInput) {
    lifecycle.listen(baseNameInput, 'input', () => {
      if (!isBusy) {
        syncUiState(false);
      }
    });
  }
  if (qualityInput) {
    lifecycle.listen(qualityInput, 'change', () => {
      prefs = { ...prefs, quality: Number(qualityInput.value) || 85 };
      saveToolPrefs(TOOL_SLUG, prefs, ['format', 'sharpness', 'quality']);
    });
  }

  if (selectAllBtn) {
    lifecycle.listen(selectAllBtn, 'click', () => {
      if (isBusy || !currentPdf) {
        return;
      }
      manualSelected = new Set(Array.from({ length: currentPdf.pageCount }, (_, i) => i + 1));
      onSelectionChanged();
      renderGrid();
    });
  }
  if (clearSelectBtn) {
    lifecycle.listen(clearSelectBtn, 'click', () => {
      if (isBusy) {
        return;
      }
      manualSelected = new Set();
      onSelectionChanged();
      renderGrid();
    });
  }
  if (removeBtn) {
    lifecycle.listen(removeBtn, 'click', () => {
      if (!isBusy) {
        clearPdf();
      }
    });
  }
  if (warnConfirmBtn) {
    lifecycle.listen(warnConfirmBtn, 'click', () => pendingWarnResolver && pendingWarnResolver(true));
  }
  if (warnCancelBtn) {
    lifecycle.listen(warnCancelBtn, 'click', () => pendingWarnResolver && pendingWarnResolver(false));
  }
  if (submitBtn) {
    lifecycle.listen(submitBtn, 'click', () => {
      runConvert();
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

  syncUiState(false);

  return {
    dispose() {
      clearActiveDownload();
      lifecycle.dispose();
    },
  };
}
