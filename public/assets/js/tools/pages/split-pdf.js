/**
 * Modul halaman Alat: Pisah PDF (/alat/pisah-pdf).
 * Memisahkan 1 PDF menurut rentang, setiap N halaman, atau satu berkas per halaman.
 * Satu hasil diunduh langsung sebagai .pdf; >1 hasil dikemas ZIP (JSZip compression STORE).
 */

import { LIMITS } from '../core/limits.js';
import { ERROR_CODES, MICROCOPY, ToolError } from '../core/errors.js';
import { validateFiles } from '../core/files.js';
import { formatBytes, middleEllipsis } from '../core/format.js';
import { SPLIT_MODES, buildSplitPlan, extractPdfBaseName } from '../core/split-plan.js';
import { loadToolPrefs, saveToolPrefs } from '../core/prefs.js';
import { createProgressTracker } from '../core/progress.js';
import { createLifecycle } from '../core/lifecycle.js';
import { triggerBlobDownload } from '../core/download.js';
import { loadJsZip, loadPdfLib } from '../core/loader.js';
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

const TOOL_SLUG = 'split-pdf';

const DEFAULT_PREFS = Object.freeze({
  mode: SPLIT_MODES.RANGES,
});

const ALLOWED_PREFS = Object.freeze({
  mode: [SPLIT_MODES.RANGES, SPLIT_MODES.EVERY_N, SPLIT_MODES.PER_PAGE],
});

const MAX_PREVIEW_ROWS = 40;

function isEncryptedPdfError(err) {
  if (!err) {
    return false;
  }
  const name = String(err.name || '');
  const msg = String(err.message || '');
  return (
    err.code === ERROR_CODES.PDF_ENCRYPTED ||
    name === 'EncryptedPDFError' ||
    /encrypt|password/i.test(name) ||
    /encrypt|password/i.test(msg)
  );
}

function isOutOfMemoryError(err) {
  const msg = String((err && err.message) || '');
  return err instanceof RangeError || /out of memory|allocation failed/i.test(msg);
}

export function init(rootEl) {
  const lifecycle = createLifecycle();

  const dropzoneBox = rootEl.querySelector('[data-px-dropzone-box]');
  const dropzoneInput = rootEl.querySelector('[data-px-dropzone-input]');
  const dropzoneAddBtn = rootEl.querySelector('[data-px-dropzone-add]');

  const warnBox = rootEl.querySelector('[data-px-split-warn]');
  const warnText = rootEl.querySelector('[data-px-split-warn-text]');

  const fileCard = rootEl.querySelector('[data-px-split-file-card]');
  const fileThumb = rootEl.querySelector('[data-px-split-thumb]');
  const fileNameEl = rootEl.querySelector('[data-px-split-file-name]');
  const fileMetaEl = rootEl.querySelector('[data-px-split-file-meta]');
  const removeBtn = rootEl.querySelector('[data-px-split-remove]');

  const rangeInput = rootEl.querySelector('[data-px-split-range-input]');
  const everyNInput = rootEl.querySelector('[data-px-split-every-n]');
  const baseNameInput = rootEl.querySelector('[data-px-split-base-name]');
  const planErrorBox = rootEl.querySelector('[data-px-split-plan-error]');
  const planErrorText = rootEl.querySelector('[data-px-split-plan-error-text]');

  const previewWrap = rootEl.querySelector('[data-px-split-preview-wrap]');
  const previewSummary = rootEl.querySelector('[data-px-split-preview-summary]');
  const previewList = rootEl.querySelector('[data-px-split-preview-list]');

  const submitBtn = rootEl.querySelector('[data-px-tool-submit]');
  const cancelBtn = rootEl.querySelector('[data-px-progress-cancel]');

  let prefs = loadToolPrefs(TOOL_SLUG, DEFAULT_PREFS, ALLOWED_PREFS);

  /** @type {{ file: Blob, name: string, size: number, pageCount: number }|null} */
  let currentPdf = null;
  let thumbPool = null;
  let isBusy = false;
  let activeTracker = null;
  let activeDownload = null;

  function clearActiveDownload() {
    if (activeDownload) {
      activeDownload.revoke();
      activeDownload = null;
    }
  }

  async function destroyThumbPool() {
    if (thumbPool) {
      const pool = thumbPool;
      thumbPool = null;
      await pool.destroy();
    }
  }

  function computeCurrentPlan() {
    if (!currentPdf) {
      return null;
    }

    return buildSplitPlan({
      totalPages: currentPdf.pageCount,
      mode: prefs.mode,
      rangeInput: rangeInput ? rangeInput.value : '',
      everyN: everyNInput ? everyNInput.value : 2,
      baseName: (baseNameInput && baseNameInput.value.trim()) || extractPdfBaseName(currentPdf.name),
    });
  }

  function syncModeControls() {
    rootEl.querySelectorAll('[data-px-opt-group="mode"] [data-px-opt-val]').forEach((btn) => {
      const active = btn.dataset.pxOptVal === prefs.mode;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
      btn.disabled = !currentPdf || isBusy;
    });

    rootEl.querySelectorAll('[data-px-split-panel]').forEach((panel) => {
      panel.hidden = panel.dataset.pxSplitPanel !== prefs.mode;
    });
  }

  function renderPlanPreview(plan) {
    if (!planErrorBox || !planErrorText || !previewWrap || !previewSummary || !previewList) {
      return;
    }

    if (!currentPdf || !plan) {
      planErrorBox.hidden = true;
      planErrorText.textContent = '';
      previewWrap.hidden = true;
      previewList.innerHTML = '';
      if (rangeInput) {
        rangeInput.removeAttribute('aria-invalid');
      }
      if (everyNInput) {
        everyNInput.removeAttribute('aria-invalid');
      }
      return;
    }

    if (!plan.ok) {
      planErrorText.textContent = plan.error || 'Pengaturan pemisahan belum valid.';
      planErrorBox.hidden = false;
      previewWrap.hidden = true;
      previewList.innerHTML = '';

      if (prefs.mode === SPLIT_MODES.RANGES && rangeInput) {
        rangeInput.setAttribute('aria-invalid', 'true');
      }
      if (prefs.mode === SPLIT_MODES.EVERY_N && everyNInput) {
        everyNInput.setAttribute('aria-invalid', 'true');
      }
      return;
    }

    planErrorBox.hidden = true;
    planErrorText.textContent = '';
    if (rangeInput) {
      rangeInput.removeAttribute('aria-invalid');
    }
    if (everyNInput) {
      everyNInput.removeAttribute('aria-invalid');
    }

    previewSummary.textContent = plan.isZip
      ? `${plan.totalOutputFiles} berkas PDF (dikemas ZIP: ${plan.zipFilename})`
      : '1 berkas PDF (diunduh langsung)';

    previewList.innerHTML = '';
    const shownFiles = plan.files.slice(0, MAX_PREVIEW_ROWS);

    for (const entry of shownFiles) {
      const row = document.createElement('div');
      row.className = 'px-split-preview-row';

      const nameSpan = document.createElement('span');
      nameSpan.className = 'px-split-preview-row__name';
      nameSpan.title = entry.filename;
      nameSpan.textContent = middleEllipsis(entry.filename, 38);

      const metaSpan = document.createElement('span');
      metaSpan.className = 'px-split-preview-row__meta';
      metaSpan.textContent = `${entry.rangeLabel} · ${entry.pageCount} halaman`;

      row.append(nameSpan, metaSpan);
      previewList.appendChild(row);
    }

    if (plan.files.length > MAX_PREVIEW_ROWS) {
      const moreRow = document.createElement('div');
      moreRow.className = 'px-caption text-center py-1';
      moreRow.textContent = `...dan ${plan.files.length - MAX_PREVIEW_ROWS} berkas lainnya.`;
      previewList.appendChild(moreRow);
    }

    previewWrap.hidden = false;
  }

  function updateWarnings() {
    if (!warnBox || !warnText) {
      return;
    }

    if (!currentPdf) {
      warnBox.hidden = true;
      warnText.textContent = '';
      return;
    }

    const isMobileViewport = typeof window !== 'undefined' && window.innerWidth < 768;
    if (currentPdf.pageCount >= LIMITS.WARN_MOBILE_PDF_PAGES && isMobileViewport) {
      warnText.textContent = `PDF ini memiliki ${currentPdf.pageCount} halaman. Pemisahan banyak berkas di HP bisa memakan waktu sedikit lebih lama.`;
      warnBox.hidden = false;
    } else if (currentPdf.pageCount > LIMITS.WARN_MOBILE_PDF_PAGES) {
      warnText.textContent = `PDF ini memiliki ${currentPdf.pageCount} halaman. Di HP, disarankan menutup tab berat lainnya selama proses berjalan.`;
      warnBox.hidden = false;
    } else {
      warnBox.hidden = true;
      warnText.textContent = '';
    }
  }

  function syncUiState() {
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
    syncModeControls();

    const plan = computeCurrentPlan();
    renderPlanPreview(plan);

    if (submitBtn) {
      submitBtn.disabled = !hasFile || isBusy || !plan || !plan.ok;
    }
  }

  async function clearSelectedPdf() {
    clearActiveDownload();
    await destroyThumbPool();
    currentPdf = null;
    if (fileThumb) {
      fileThumb.textContent = 'PDF';
    }
    hideResultCard(rootEl);
    setStepEnabled(rootEl, 3, false);
    showToolError(rootEl, '');
    updateWarnings();
    syncUiState();
    setHeaderWabulMood(rootEl, 'happy');
  }

  async function handleFilesSelected(incomingFiles) {
    if (isBusy || lifecycle.disposed || !incomingFiles || incomingFiles.length === 0) {
      return;
    }

    showToolError(rootEl, '');
    clearActiveDownload();
    hideResultCard(rootEl);
    setStepEnabled(rootEl, 3, false);

    const single = [incomingFiles[0]];
    const validation = await validateFiles(single, {
      allowedKinds: ['pdf'],
      maxFiles: 1,
    });

    if (validation.errors.length > 0) {
      showToolError(rootEl, validation.errors[0].message);
      return;
    }

    if (validation.accepted.length === 0) {
      return;
    }

    const candidate = validation.accepted[0];
    isBusy = true;
    syncUiState();

    try {
      const PDFLib = await loadPdfLib();
      const bytes = await candidate.file.arrayBuffer();
      const doc = await PDFLib.PDFDocument.load(bytes, { updateMetadata: false });

      if (doc.isEncrypted) {
        throw ToolError.pdfEncrypted();
      }

      const pageCount = doc.getPageCount();
      if (pageCount <= 0) {
        throw new Error('Berkas PDF tidak memiliki halaman yang valid.');
      }
      if (pageCount > LIMITS.MAX_PDF_PAGES) {
        throw ToolError.tooManyPages(pageCount);
      }

      await destroyThumbPool();
      currentPdf = {
        file: candidate.file,
        name: candidate.name,
        size: candidate.size,
        pageCount,
      };

      const base = extractPdfBaseName(candidate.name, 'dokumen');
      if (baseNameInput) {
        baseNameInput.value = base;
      }
      if (rangeInput && !rangeInput.value.trim()) {
        rangeInput.value = pageCount >= 2 ? `1, 2-${pageCount}` : '1';
      }

      if (fileThumb) {
        fileThumb.textContent = 'PDF';
        thumbPool = createLazyPdfThumbnailPool({
          file: candidate.file,
          lifecycle,
          targetWidth: 160,
          maxConcurrency: 2,
        });
        thumbPool.observeSlot(fileThumb, 1, (url) => {
          if (!fileThumb || !currentPdf) {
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
      if (isEncryptedPdfError(err)) {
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
      updateWarnings();
      syncUiState();
    }
  }

  async function runSplit() {
    if (isBusy || !currentPdf || lifecycle.disposed) {
      return;
    }

    const plan = computeCurrentPlan();
    if (!plan || !plan.ok) {
      renderPlanPreview(plan);
      return;
    }

    showToolError(rootEl, '');
    clearActiveDownload();
    hideResultCard(rootEl);

    isBusy = true;
    syncUiState();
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

    try {
      const PDFLib = await loadPdfLib();
      const srcBytes = await currentPdf.file.arrayBuffer();
      const srcDoc = await PDFLib.PDFDocument.load(srcBytes, { updateMetadata: false });
      if (srcDoc.isEncrypted) {
        throw ToolError.pdfEncrypted();
      }

      if (!plan.isZip) {
        const onlyEntry = plan.files[0];
        tracker.update(0, 1, `Memproses ${onlyEntry.filename}...`);
        await tracker.breathe();

        const outDoc = await PDFLib.PDFDocument.create();
        const copied = await outDoc.copyPages(srcDoc, onlyEntry.pageIndices);
        for (const page of copied) {
          outDoc.addPage(page);
        }

        const outBytes = await outDoc.save();
        tracker.throwIfAborted();

        const outBlob = new Blob([outBytes], { type: 'application/pdf' });
        const triggerDownload = () => {
          clearActiveDownload();
          activeDownload = triggerBlobDownload(outBlob, onlyEntry.filename, {
            fallbackName: 'bagian-1',
            extension: '.pdf',
            lifecycle,
          });
        };

        triggerDownload();

        showResultCard(rootEl, {
          title: 'Selesai!',
          summary: `${onlyEntry.filename} · ${onlyEntry.pageCount} halaman · ${formatBytes(outBlob.size)}`,
          downloadLabel: 'Unduh PDF',
          onDownload: triggerDownload,
          onOpenTab: () => {
            if (activeDownload) {
              activeDownload.openInNewTab();
            }
          },
          onReset: () => {
            clearSelectedPdf();
          },
        });
      } else {
        const JSZip = await loadJsZip();
        const zip = new JSZip();

        for (let i = 0; i < plan.files.length; i += 1) {
          const entry = plan.files[i];
          tracker.update(i, plan.files.length, `Membuat berkas ${i + 1} dari ${plan.files.length}`);
          await tracker.breathe();

          const partDoc = await PDFLib.PDFDocument.create();
          const copied = await partDoc.copyPages(srcDoc, entry.pageIndices);
          for (const page of copied) {
            partDoc.addPage(page);
          }

          const partBytes = await partDoc.save();
          zip.file(entry.filename, partBytes, { compression: 'STORE' });
        }

        tracker.update(plan.files.length, plan.files.length, 'Mengemas berkas ZIP...');
        await tracker.breathe();

        const zipBlob = await zip.generateAsync({
          type: 'blob',
          compression: 'STORE',
        });
        tracker.throwIfAborted();

        const triggerDownload = () => {
          clearActiveDownload();
          activeDownload = triggerBlobDownload(zipBlob, plan.zipFilename, {
            fallbackName: 'pisah-pdf',
            extension: '.zip',
            lifecycle,
          });
        };

        triggerDownload();

        showResultCard(rootEl, {
          title: MICROCOPY.doneFiles(plan.files.length),
          summary: `${plan.zipFilename} · ${plan.files.length} berkas PDF · ${formatBytes(zipBlob.size)}`,
          downloadLabel: 'Unduh semua (ZIP)',
          onDownload: triggerDownload,
          onOpenTab: () => {
            if (activeDownload) {
              activeDownload.openInNewTab();
            }
          },
          onReset: () => {
            clearSelectedPdf();
          },
        });
      }
    } catch (err) {
      setProgressVisible(rootEl, false);
      setStepEnabled(rootEl, 3, false);

      if (err && err.code === ERROR_CODES.CANCELLED) {
        showToolError(rootEl, ToolError.cancelled().message);
      } else if (isEncryptedPdfError(err)) {
        showToolError(rootEl, ToolError.pdfEncrypted().message);
      } else if (isOutOfMemoryError(err)) {
        showToolError(rootEl, ToolError.outOfMemory().message);
      } else {
        showToolError(rootEl, (err && err.message) || 'Terjadi kendala saat memisahkan PDF.');
      }
    } finally {
      activeTracker = null;
      isBusy = false;
      syncUiState();
    }
  }

  rootEl.querySelectorAll('[data-px-opt-group="mode"] [data-px-opt-val]').forEach((btn) => {
    lifecycle.listen(btn, 'click', () => {
      if (isBusy || btn.disabled) {
        return;
      }
      const nextMode = btn.dataset.pxOptVal;
      if (!ALLOWED_PREFS.mode.includes(nextMode)) {
        return;
      }
      prefs = { ...prefs, mode: nextMode };
      saveToolPrefs(TOOL_SLUG, prefs, ['mode']);
      clearActiveDownload();
      hideResultCard(rootEl);
      setStepEnabled(rootEl, 3, false);
      syncUiState();
    });
  });

  [rangeInput, everyNInput, baseNameInput].forEach((inputEl) => {
    if (!inputEl) {
      return;
    }
    lifecycle.listen(inputEl, 'input', () => {
      if (isBusy) {
        return;
      }
      clearActiveDownload();
      hideResultCard(rootEl);
      setStepEnabled(rootEl, 3, false);
      syncUiState();
    });
  });

  if (removeBtn) {
    lifecycle.listen(removeBtn, 'click', () => {
      if (!isBusy) {
        clearSelectedPdf();
      }
    });
  }

  bindToolUiControls(rootEl, lifecycle, {
    onFilesSelected: (files) => {
      handleFilesSelected(files);
    },
  });

  if (submitBtn) {
    lifecycle.listen(submitBtn, 'click', () => {
      runSplit();
    });
  }

  if (cancelBtn) {
    lifecycle.listen(cancelBtn, 'click', () => {
      if (activeTracker) {
        activeTracker.cancel();
      }
    });
  }

  syncUiState();

  return {
    dispose() {
      clearActiveDownload();
      lifecycle.dispose();
    },
  };
}
