/**
 * Modul halaman Alat: Gabung PDF (/alat/gabung-pdf).
 * Menggabungkan 2+ berkas PDF secara berurutan di browser memakai pdf-lib lokal.
 */

import { LIMITS } from '../core/limits.js';
import { ERROR_CODES, MICROCOPY, ToolError } from '../core/errors.js';
import { validateFiles } from '../core/files.js';
import { defaultName, formatBytes, formatMegabytesNumber, sanitizeFilename } from '../core/format.js';
import { createProgressTracker } from '../core/progress.js';
import { createLifecycle, releaseCanvas } from '../core/lifecycle.js';
import { triggerBlobDownload } from '../core/download.js';
import { loadPdfJs, loadPdfLib } from '../core/loader.js';
import { bindToolUiControls } from '../ui-bindings.js';
import {
  announceLive,
  hideResultCard,
  renderSortableFileRows,
  setHeaderWabulMood,
  setProgressVisible,
  setStepEnabled,
  showResultCard,
  showToolError,
} from '../dom-helpers.js';

let nextItemId = 1;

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

  const dropzoneWrap = rootEl.querySelector('[data-px-dropzone]');
  const dropzoneBox = rootEl.querySelector('[data-px-dropzone-box]');
  const dropzoneInput = rootEl.querySelector('[data-px-dropzone-input]');
  const dropzoneAddBtn = rootEl.querySelector('[data-px-dropzone-add]');

  const warnBox = rootEl.querySelector('[data-px-merge-warn]');
  const warnText = rootEl.querySelector('[data-px-merge-warn-text]');
  const warnActions = rootEl.querySelector('[data-px-merge-warn-actions]');
  const warnConfirmBtn = rootEl.querySelector('[data-px-merge-warn-confirm]');
  const warnCancelBtn = rootEl.querySelector('[data-px-merge-warn-cancel]');

  const skipBox = rootEl.querySelector('[data-px-merge-skip]');
  const skipTitle = rootEl.querySelector('[data-px-merge-skip-title]');
  const skipText = rootEl.querySelector('[data-px-merge-skip-text]');
  const skipConfirmBtn = rootEl.querySelector('[data-px-merge-skip-confirm]');
  const skipCancelBtn = rootEl.querySelector('[data-px-merge-skip-cancel]');

  const fileListEl = rootEl.querySelector('[data-px-file-list]');
  const summaryWrap = rootEl.querySelector('[data-px-merge-summary-wrap]');
  const summaryText = rootEl.querySelector('[data-px-merge-summary]');
  const minHint = rootEl.querySelector('[data-px-merge-min-hint]');
  const outputNameInput = rootEl.querySelector('[data-px-output-name]');
  const submitBtn = rootEl.querySelector('[data-px-tool-submit]');
  const cancelBtn = rootEl.querySelector('[data-px-progress-cancel]');

  /** @type {Array<{ id: string, file: Blob, name: string, size: number, pageCount: number, thumbUrl: string|null }>} */
  let items = [];
  let isBusy = false;
  let activeDownload = null;
  let activeTracker = null;
  let heavyBatchConfirmed = false;
  let pendingSkipResolver = null;
  let pendingWarnResolver = null;
  let thumbQueuePromise = Promise.resolve();

  if (outputNameInput && !outputNameInput.value.trim()) {
    outputNameInput.value = defaultName('gabungan', new Date());
  }

  function getTotalBytes() {
    return items.reduce((acc, item) => acc + item.size, 0);
  }

  function getTotalPages() {
    return items.reduce((acc, item) => acc + item.pageCount, 0);
  }

  function clearActiveDownload() {
    if (activeDownload) {
      activeDownload.revoke();
      activeDownload = null;
    }
  }

  function hideSkipBox() {
    if (skipBox) {
      skipBox.hidden = true;
    }
    if (skipCancelBtn) {
      skipCancelBtn.hidden = true;
    }
    pendingSkipResolver = null;
  }

  function showNoticeSkipBox(title, message) {
    if (!skipBox || !skipTitle || !skipText) {
      showToolError(rootEl, message);
      return;
    }
    pendingSkipResolver = null;
    skipTitle.textContent = title;
    skipText.textContent = message;
    if (skipCancelBtn) {
      skipCancelBtn.hidden = true;
    }
    skipBox.hidden = false;
    setHeaderWabulMood(rootEl, 'sad');
  }

  function promptSkipDecision(title, message) {
    if (!skipBox || !skipTitle || !skipText || !skipConfirmBtn || !skipCancelBtn) {
      return Promise.resolve(false);
    }
    skipTitle.textContent = title;
    skipText.textContent = message;
    skipCancelBtn.hidden = false;
    skipBox.hidden = false;
    setHeaderWabulMood(rootEl, 'sad');

    return new Promise((resolve) => {
      pendingSkipResolver = (decision) => {
        pendingSkipResolver = null;
        skipBox.hidden = true;
        skipCancelBtn.hidden = true;
        resolve(decision);
      };
    });
  }

  if (skipConfirmBtn) {
    lifecycle.listen(skipConfirmBtn, 'click', () => {
      if (pendingSkipResolver) {
        pendingSkipResolver(true);
      } else {
        hideSkipBox();
        setHeaderWabulMood(rootEl, 'happy');
      }
    });
  }

  if (skipCancelBtn) {
    lifecycle.listen(skipCancelBtn, 'click', () => {
      if (pendingSkipResolver) {
        pendingSkipResolver(false);
      } else {
        hideSkipBox();
      }
    });
  }

  function updateWarnings() {
    if (!warnBox || !warnText) {
      return;
    }
    if (pendingWarnResolver) {
      return;
    }

    const totalBytes = getTotalBytes();
    const totalPages = getTotalPages();
    const isMobileViewport = typeof window !== 'undefined' && window.innerWidth < 768;

    const messages = [];
    if (totalBytes >= LIMITS.WARN_TOTAL_BYTES) {
      messages.push(`Total berkas ${formatMegabytesNumber(totalBytes)} MB. Proses bisa lambat di HP.`);
    }
    if (isMobileViewport && totalPages >= LIMITS.WARN_MOBILE_PDF_PAGES) {
      messages.push(`Total ${totalPages} halaman PDF cukup berat di HP. Tutup tab lain bila terasa lambat.`);
    }

    if (messages.length === 0) {
      warnBox.hidden = true;
      warnText.textContent = '';
      if (warnActions) {
        warnActions.hidden = true;
      }
      return;
    }

    warnText.textContent = messages.join(' ');
    if (warnActions) {
      warnActions.hidden = true;
    }
    warnBox.hidden = false;
  }

  function promptHeavyBatchConfirm(totalBytes) {
    if (!warnBox || !warnText || !warnActions) {
      return Promise.resolve(true);
    }

    warnText.textContent = MICROCOPY.totalWarning(formatMegabytesNumber(totalBytes));
    warnActions.hidden = false;
    warnBox.hidden = false;

    return new Promise((resolve) => {
      pendingWarnResolver = (goAhead) => {
        pendingWarnResolver = null;
        warnActions.hidden = true;
        updateWarnings();
        resolve(goAhead);
      };
    });
  }

  if (warnConfirmBtn) {
    lifecycle.listen(warnConfirmBtn, 'click', () => {
      if (pendingWarnResolver) {
        pendingWarnResolver(true);
      }
    });
  }

  if (warnCancelBtn) {
    lifecycle.listen(warnCancelBtn, 'click', () => {
      if (pendingWarnResolver) {
        pendingWarnResolver(false);
      }
    });
  }

  function syncUiState() {
    const hasFiles = items.length > 0;
    const canMerge = items.length >= LIMITS.MIN_MERGE_PDF_FILES && !isBusy;

    if (dropzoneBox) {
      dropzoneBox.hidden = hasFiles;
    }
    if (dropzoneAddBtn) {
      dropzoneAddBtn.hidden = !hasFiles;
      dropzoneAddBtn.disabled = isBusy;
    }
    if (dropzoneInput) {
      dropzoneInput.disabled = isBusy;
    }
    if (dropzoneWrap) {
      dropzoneWrap.classList.toggle('is-disabled', isBusy);
    }

    setStepEnabled(rootEl, 2, items.length >= LIMITS.MIN_MERGE_PDF_FILES && !isBusy);
    if (submitBtn) {
      submitBtn.disabled = !canMerge;
    }

    if (summaryWrap && summaryText) {
      summaryWrap.hidden = !hasFiles;
      if (hasFiles) {
        summaryText.textContent = `${items.length} berkas · ${getTotalPages()} halaman · ${formatBytes(getTotalBytes())}`;
      }
    }
    if (minHint) {
      minHint.hidden = items.length !== 1;
    }

    renderSortableFileRows(
      fileListEl,
      items.map((item) => ({
        id: item.id,
        name: item.name,
        meta: `${item.pageCount} halaman · ${formatBytes(item.size)}`,
        thumbUrl: item.thumbUrl,
        badgeText: 'PDF',
      })),
      {
        onMove(fromIdx, toIdx) {
          if (isBusy || toIdx < 0 || toIdx >= items.length || fromIdx === toIdx) {
            return;
          }
          const [moved] = items.splice(fromIdx, 1);
          items.splice(toIdx, 0, moved);
          clearActiveDownload();
          hideResultCard(rootEl);
          setStepEnabled(rootEl, 3, false);
          syncUiState();
          announceLive(rootEl, `${moved.name} dipindah ke posisi ${toIdx + 1}`);
        },
        onRemove(idx) {
          if (isBusy || idx < 0 || idx >= items.length) {
            return;
          }
          const [removed] = items.splice(idx, 1);
          if (removed && removed.thumbUrl) {
            lifecycle.revokeObjectUrl(removed.thumbUrl);
          }
          heavyBatchConfirmed = false;
          clearActiveDownload();
          hideResultCard(rootEl);
          setStepEnabled(rootEl, 3, false);
          updateWarnings();
          syncUiState();
          announceLive(rootEl, `${removed.name} dihapus dari daftar`);
        },
      }
    );
  }

  function enqueuePdfThumbnail(item) {
    thumbQueuePromise = thumbQueuePromise
      .then(async () => {
        if (lifecycle.disposed || !items.some((entry) => entry.id === item.id)) {
          return;
        }

        let pdfDoc = null;
        let canvas = null;

        try {
          const pdfjs = await loadPdfJs();
          if (lifecycle.disposed || !items.some((entry) => entry.id === item.id)) {
            return;
          }

          const rawBuf = await item.file.arrayBuffer();
          const loadingTask = pdfjs.getDocument({
            data: new Uint8Array(rawBuf),
            isEvalSupported: false,
          });
          pdfDoc = lifecycle.trackPdfDocument(await loadingTask.promise);

          const page = await pdfDoc.getPage(1);
          const baseViewport = page.getViewport({ scale: 1 });
          const maxSide = Math.max(1, baseViewport.width, baseViewport.height);
          const scale = 96 / maxSide;
          const viewport = page.getViewport({ scale });

          canvas = lifecycle.trackCanvas(document.createElement('canvas'));
          canvas.width = Math.max(1, Math.round(viewport.width));
          canvas.height = Math.max(1, Math.round(viewport.height));

          const ctx = canvas.getContext('2d', { alpha: false });
          if (ctx) {
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            await page.render({ canvasContext: ctx, viewport }).promise;

            const thumbBlob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
            if (thumbBlob && !lifecycle.disposed && items.some((entry) => entry.id === item.id)) {
              item.thumbUrl = lifecycle.trackObjectUrl(URL.createObjectURL(thumbBlob));
              syncUiState();
            }
          }

          if (typeof page.cleanup === 'function') {
            page.cleanup();
          }
        } catch (_err) {
          // Biarkan lencana teks 'PDF' bila thumbnail gagal dirender
        } finally {
          if (canvas) {
            lifecycle.untrackCanvas(canvas);
            releaseCanvas(canvas);
          }
          if (pdfDoc) {
            await lifecycle.destroyPdfDocument(pdfDoc);
          }
        }
      })
      .catch(() => {});
  }

  async function handleFilesSelected(incomingFiles) {
    if (isBusy || lifecycle.disposed) {
      return;
    }

    showToolError(rootEl, '');
    hideSkipBox();
    clearActiveDownload();
    hideResultCard(rootEl);
    setStepEnabled(rootEl, 3, false);

    const validation = await validateFiles(incomingFiles, {
      allowedKinds: ['pdf'],
      existingCount: items.length,
      existingTotalBytes: getTotalBytes(),
    });

    const errorMessages = validation.errors.map((err) => err.message);
    const skippedLockedNames = [];
    const skippedCorruptNames = [];

    if (validation.accepted.length > 0) {
      isBusy = true;
      syncUiState();

      try {
        const PDFLib = await loadPdfLib();
        let runningPages = getTotalPages();

        for (const candidate of validation.accepted) {
          if (lifecycle.disposed) {
            return;
          }

          try {
            const bytes = await candidate.file.arrayBuffer();
            const doc = await PDFLib.PDFDocument.load(bytes, { updateMetadata: false });

            if (doc.isEncrypted) {
              throw ToolError.pdfEncrypted();
            }

            const pageCount = doc.getPageCount();
            if (pageCount <= 0) {
              skippedCorruptNames.push(candidate.name);
              continue;
            }

            if (runningPages + pageCount > LIMITS.MAX_PDF_PAGES) {
              errorMessages.push(ToolError.tooManyPages(runningPages + pageCount).message);
              continue;
            }

            runningPages += pageCount;
            const entry = {
              id: `pdf-${nextItemId++}`,
              file: candidate.file,
              name: candidate.name,
              size: candidate.size,
              pageCount,
              thumbUrl: null,
            };

            items.push(entry);
            heavyBatchConfirmed = false;
            enqueuePdfThumbnail(entry);
          } catch (err) {
            if (isEncryptedPdfError(err)) {
              skippedLockedNames.push(candidate.name);
            } else if (isOutOfMemoryError(err)) {
              errorMessages.push(ToolError.outOfMemory().message);
              break;
            } else {
              skippedCorruptNames.push(candidate.name);
            }
          }
        }
      } catch (_loaderErr) {
        errorMessages.push('Pustaka pengolah PDF gagal dimuat. Muat ulang halaman lalu coba lagi.');
      } finally {
        isBusy = false;
      }
    }

    if (errorMessages.length > 0) {
      showToolError(rootEl, errorMessages[0]);
    } else if (skippedLockedNames.length === 0 && skippedCorruptNames.length === 0) {
      setHeaderWabulMood(rootEl, 'happy');
    }

    if (skippedLockedNames.length > 0) {
      const joined = skippedLockedNames.join(', ');
      showNoticeSkipBox(
        'PDF terkunci password',
        `${joined}: ${ToolError.pdfEncrypted().message} Berkas lainnya tetap siap digabung.`
      );
    } else if (skippedCorruptNames.length > 0) {
      const joined = skippedCorruptNames.join(', ');
      showNoticeSkipBox(
        'PDF tidak dapat dibaca',
        `${joined} rusak atau tidak valid sehingga tidak dimasukkan ke daftar.`
      );
    }

    updateWarnings();
    syncUiState();
  }

  async function runMerge() {
    if (isBusy || items.length < LIMITS.MIN_MERGE_PDF_FILES || lifecycle.disposed) {
      return;
    }

    const totalBytes = getTotalBytes();
    if (totalBytes >= LIMITS.WARN_TOTAL_BYTES && !heavyBatchConfirmed) {
      const confirmed = await promptHeavyBatchConfirm(totalBytes);
      if (!confirmed) {
        return;
      }
      heavyBatchConfirmed = true;
    }

    showToolError(rootEl, '');
    hideSkipBox();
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
      const mergedPdf = await PDFLib.PDFDocument.create();
      let mergedFileCount = 0;
      let mergedPageCount = 0;

      for (let i = 0; i < items.length; i += 1) {
        const item = items[i];
        tracker.update(i, items.length, `Memproses berkas ${i + 1} dari ${items.length}`);
        await tracker.breathe();

        try {
          const bytes = await item.file.arrayBuffer();
          const srcDoc = await PDFLib.PDFDocument.load(bytes, { updateMetadata: false });
          if (srcDoc.isEncrypted) {
            throw ToolError.pdfEncrypted();
          }

          const indices = srcDoc.getPageIndices();
          const copiedPages = await mergedPdf.copyPages(srcDoc, indices);
          for (const page of copiedPages) {
            mergedPdf.addPage(page);
          }

          mergedFileCount += 1;
          mergedPageCount += copiedPages.length;
        } catch (fileErr) {
          tracker.throwIfAborted();

          const locked = isEncryptedPdfError(fileErr);
          const title = locked ? 'PDF terkunci password' : 'Berkas gagal diproses';
          const reason = locked
            ? `${item.name}: ${ToolError.pdfEncrypted().message}`
            : `${item.name} tidak dapat digabung karena isinya rusak.`;

          const shouldSkip = await promptSkipDecision(
            title,
            `${reason} Lewati berkas ini dan lanjutkan berkas lainnya?`
          );

          if (!shouldSkip) {
            throw ToolError.cancelled();
          }
          setHeaderWabulMood(rootEl, 'focus');
        }
      }

      if (mergedFileCount < LIMITS.MIN_MERGE_PDF_FILES || mergedPageCount === 0) {
        setProgressVisible(rootEl, false);
        setStepEnabled(rootEl, 3, false);
        showToolError(rootEl, 'Minimal 2 berkas PDF valid diperlukan untuk menghasilkan gabungan.');
        return;
      }

      tracker.update(items.length, items.length, 'Menyimpan PDF gabungan...');
      await tracker.breathe();

      const mergedBytes = await mergedPdf.save();
      tracker.throwIfAborted();

      const outBlob = new Blob([mergedBytes], { type: 'application/pdf' });
      const rawName = (outputNameInput ? outputNameInput.value.trim() : '') || defaultName('gabungan', new Date());
      const cleanFilename = sanitizeFilename(rawName, {
        fallback: defaultName('gabungan', new Date()),
        extension: '.pdf',
      });

      const triggerDownload = () => {
        clearActiveDownload();
        activeDownload = triggerBlobDownload(outBlob, cleanFilename, {
          fallbackName: 'gabungan',
          extension: '.pdf',
          lifecycle,
        });
      };

      triggerDownload();

      showResultCard(rootEl, {
        title: 'Selesai!',
        summary: `${cleanFilename} · ${mergedPageCount} halaman dari ${mergedFileCount} berkas · ${formatBytes(outBlob.size)}`,
        downloadLabel: 'Unduh PDF',
        onDownload: triggerDownload,
        onOpenTab: () => {
          if (activeDownload) {
            activeDownload.openInNewTab();
          }
        },
        onReset: () => {
          clearActiveDownload();
          for (const item of items) {
            if (item.thumbUrl) {
              lifecycle.revokeObjectUrl(item.thumbUrl);
            }
          }
          items = [];
          heavyBatchConfirmed = false;
          if (outputNameInput) {
            outputNameInput.value = defaultName('gabungan', new Date());
          }
          hideResultCard(rootEl);
          setStepEnabled(rootEl, 3, false);
          showToolError(rootEl, '');
          hideSkipBox();
          updateWarnings();
          syncUiState();
          setHeaderWabulMood(rootEl, 'happy');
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
        showToolError(
          rootEl,
          (err && err.message) || 'Terjadi kendala saat menggabungkan PDF. Coba lagi.'
        );
      }
    } finally {
      activeTracker = null;
      isBusy = false;
      syncUiState();
    }
  }

  bindToolUiControls(rootEl, lifecycle, {
    onFilesSelected: (files) => {
      handleFilesSelected(files);
    },
  });

  if (submitBtn) {
    lifecycle.listen(submitBtn, 'click', () => {
      runMerge();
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
