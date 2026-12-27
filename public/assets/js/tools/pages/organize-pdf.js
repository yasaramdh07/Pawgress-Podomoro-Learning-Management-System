/**
 * Modul halaman Alat: Atur halaman PDF (/alat/atur-halaman).
 * Menyediakan kisi thumbnail malas (pdf.js ~160 px, IntersectionObserver, maks. 2 render serentak),
 * pilih/pilih semua/kosongkan, putar kiri/kanan (menghormati Rotate asli halaman),
 * hapus, geser kiri/kanan (tombol + seret laptop), urungkan >= 20 langkah,
 * serta keluaran "Simpan susunan" dan "Ambil terpilih".
 */

import { LIMITS } from '../core/limits.js';
import { ERROR_CODES, MICROCOPY, ToolError } from '../core/errors.js';
import { validateFiles } from '../core/files.js';
import { formatBytes, middleEllipsis } from '../core/format.js';
import { extractPdfBaseName } from '../core/split-plan.js';
import {
  buildExtractSelectedPlan,
  buildSaveArrangementPlan,
  canDeleteSelected,
  clearSelection,
  createOrganizerState,
  deleteSelectedPages,
  movePage,
  rotateSelectedPages,
  selectAllPages,
  toggleSelectPage,
  undoOrganizer,
} from '../core/page-organizer.js';
import { createProgressTracker } from '../core/progress.js';
import { createLifecycle } from '../core/lifecycle.js';
import { triggerBlobDownload } from '../core/download.js';
import { loadPdfLib } from '../core/loader.js';
import { createLazyPdfThumbnailPool } from '../pdf-thumbnails.js';
import { bindToolUiControls } from '../ui-bindings.js';
import {
  announceLive,
  hideResultCard,
  setHeaderWabulMood,
  setProgressVisible,
  setStepEnabled,
  showResultCard,
  showToolError,
} from '../dom-helpers.js';

const CHECK_ICON_SVG =
  '<svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" shape-rendering="crispEdges"><rect x="2" y="8" width="2" height="2"/><rect x="4" y="10" width="2" height="2"/><rect x="6" y="12" width="2" height="2"/><rect x="8" y="10" width="2" height="2"/><rect x="10" y="8" width="2" height="2"/><rect x="12" y="6" width="2" height="2"/><rect x="14" y="4" width="2" height="2"/></svg>';

const LEFT_ARROW_SVG =
  '<svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" shape-rendering="crispEdges"><rect x="2" y="7" width="12" height="2"/><rect x="4" y="5" width="2" height="6"/><rect x="6" y="3" width="2" height="2"/><rect x="6" y="11" width="2" height="2"/></svg>';

const RIGHT_ARROW_SVG =
  '<svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" shape-rendering="crispEdges"><rect x="2" y="7" width="12" height="2"/><rect x="10" y="5" width="2" height="6"/><rect x="8" y="3" width="2" height="2"/><rect x="8" y="11" width="2" height="2"/></svg>';

const ROTATE_MINI_SVG =
  '<svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" shape-rendering="crispEdges"><rect x="4" y="2" width="8" height="2"/><rect x="12" y="4" width="2" height="8"/><rect x="4" y="12" width="8" height="2"/><rect x="2" y="6" width="2" height="6"/><rect x="2" y="4" width="6" height="2"/></svg>';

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

  const warnBox = rootEl.querySelector('[data-px-org-warn]');
  const warnText = rootEl.querySelector('[data-px-org-warn-text]');

  const workspaceEl = rootEl.querySelector('[data-px-org-workspace]');
  const fileNameEl = rootEl.querySelector('[data-px-org-file-name]');
  const statusEl = rootEl.querySelector('[data-px-org-status]');
  const closeFileBtn = rootEl.querySelector('[data-px-org-close-file]');

  const selectAllBtn = rootEl.querySelector('[data-px-org-select-all]');
  const clearSelectBtn = rootEl.querySelector('[data-px-org-clear-select]');
  const baseNameInput = rootEl.querySelector('[data-px-org-base-name]');
  const gridEl = rootEl.querySelector('[data-px-org-grid]');

  const rotLeftBtn = rootEl.querySelector('[data-px-org-rot-left]');
  const rotRightBtn = rootEl.querySelector('[data-px-org-rot-right]');
  const deleteBtn = rootEl.querySelector('[data-px-org-delete]');
  const undoBtn = rootEl.querySelector('[data-px-org-undo]');
  const undoLabel = rootEl.querySelector('[data-px-org-undo-label]');
  const saveAllBtn = rootEl.querySelector('[data-px-org-save-all]');
  const extractBtn = rootEl.querySelector('[data-px-org-extract]');
  const cancelBtn = rootEl.querySelector('[data-px-progress-cancel]');

  /** @type {{ file: Blob, name: string, size: number, originalTotal: number }|null} */
  let currentPdf = null;
  let orgState = null;
  let thumbPool = null;
  let isBusy = false;
  let activeTracker = null;
  let activeDownload = null;
  let dragFromIndex = null;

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

  function applyThumbToCard(pickBtn, url, page) {
    const skel = pickBtn.querySelector('[data-px-page-skel]');
    let img = pickBtn.querySelector('[data-px-page-img]');

    if (!img) {
      img = document.createElement('img');
      img.className = 'px-page-card__img';
      img.dataset.pxPageImg = '';
      img.alt = `Halaman ${page.originalPageNumber}`;
      pickBtn.insertBefore(img, pickBtn.firstChild);
    }

    img.src = url;
    img.style.transform = page.deltaRotation !== 0 ? `rotate(${page.deltaRotation}deg)` : '';
    img.classList.toggle('px-page-card__img--rot-90', page.deltaRotation === 90);
    img.classList.toggle('px-page-card__img--rot-270', page.deltaRotation === 270);

    if (skel) {
      skel.remove();
    }
  }

  function renderPageGrid() {
    if (!gridEl) {
      return;
    }

    if (thumbPool) {
      thumbPool.resetObservations();
    }
    gridEl.innerHTML = '';

    if (!currentPdf || !orgState) {
      return;
    }

    const selectedSet = new Set(orgState.selectedIds);
    const totalActive = orgState.pages.length;

    orgState.pages.forEach((page, index) => {
      const isSelected = selectedSet.has(page.id);

      const card = document.createElement('div');
      card.className = `px-page-card${isSelected ? ' is-selected' : ''}`;
      card.setAttribute('role', 'listitem');
      card.draggable = totalActive > 1 && !isBusy;

      const pickBtn = document.createElement('button');
      pickBtn.type = 'button';
      pickBtn.className = 'px-page-card__pick';
      pickBtn.disabled = isBusy;
      pickBtn.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
      pickBtn.setAttribute(
        'aria-label',
        `Halaman ${page.originalPageNumber} di urutan ${index + 1}${
          page.deltaRotation ? `, diputar ${page.deltaRotation} derajat` : ''
        }`
      );

      const cachedThumb = thumbPool ? thumbPool.getCachedUrl(page.originalPageNumber) : null;
      if (cachedThumb) {
        applyThumbToCard(pickBtn, cachedThumb, page);
      } else {
        const skel = document.createElement('div');
        skel.className = 'px-page-card__skeleton';
        skel.dataset.pxPageSkel = '';
        skel.setAttribute('aria-hidden', 'true');
        pickBtn.appendChild(skel);

        if (thumbPool) {
          thumbPool.observeSlot(card, page.originalPageNumber, (url) => {
            if (!pickBtn.isConnected) {
              return;
            }
            applyThumbToCard(pickBtn, url, page);
          });
        }
      }

      // Lencana putaran kecil bila halaman diputar dari posisi asalnya
      const rotBadge = document.createElement('span');
      rotBadge.className = 'px-page-card__rot';
      rotBadge.hidden = page.deltaRotation === 0;
      if (page.deltaRotation !== 0) {
        rotBadge.innerHTML = `${ROTATE_MINI_SVG}<span>${page.deltaRotation}°</span>`;
      }

      // Lencana centang pink di kanan atas saat terpilih
      const checkBadge = document.createElement('span');
      checkBadge.className = 'px-page-card__check';
      checkBadge.hidden = !isSelected;
      checkBadge.innerHTML = CHECK_ICON_SVG;

      // Nomor halaman di sudut kiri bawah (menampilkan nomor asal bila urutan telah berubah)
      const numBadge = document.createElement('span');
      numBadge.className = 'px-page-card__num';
      numBadge.textContent =
        page.originalPageNumber === index + 1
          ? `${index + 1}`
          : `${index + 1} (#${page.originalPageNumber})`;

      pickBtn.append(rotBadge, checkBadge, numBadge);

      pickBtn.addEventListener('click', () => {
        if (isBusy || !orgState) {
          return;
        }
        orgState = toggleSelectPage(orgState, page.id);
        syncToolbarAndSelectionOnly();
      });

      const movesWrap = document.createElement('div');
      movesWrap.className = 'px-page-card__moves';

      const leftBtn = document.createElement('button');
      leftBtn.type = 'button';
      leftBtn.className = 'px-page-card__move-btn';
      leftBtn.disabled = isBusy || index === 0;
      leftBtn.setAttribute('aria-label', `Geser halaman ${page.originalPageNumber} ke kiri`);
      leftBtn.innerHTML = LEFT_ARROW_SVG;
      leftBtn.addEventListener('click', () => {
        if (isBusy || !orgState || index === 0) {
          return;
        }
        orgState = movePage(orgState, index, index - 1);
        invalidatePreviousResult();
        syncUiState(true);
        announceLive(rootEl, `Halaman ${page.originalPageNumber} dipindah ke urutan ${index}`);
      });

      const rightBtn = document.createElement('button');
      rightBtn.type = 'button';
      rightBtn.className = 'px-page-card__move-btn';
      rightBtn.disabled = isBusy || index === totalActive - 1;
      rightBtn.setAttribute('aria-label', `Geser halaman ${page.originalPageNumber} ke kanan`);
      rightBtn.innerHTML = RIGHT_ARROW_SVG;
      rightBtn.addEventListener('click', () => {
        if (isBusy || !orgState || index === totalActive - 1) {
          return;
        }
        orgState = movePage(orgState, index, index + 1);
        invalidatePreviousResult();
        syncUiState(true);
        announceLive(rootEl, `Halaman ${page.originalPageNumber} dipindah ke urutan ${index + 2}`);
      });

      movesWrap.append(leftBtn, rightBtn);
      card.append(pickBtn, movesWrap);

      // Seret halaman untuk mengurutkan di laptop
      card.addEventListener('dragstart', (event) => {
        if (isBusy) {
          event.preventDefault();
          return;
        }
        dragFromIndex = index;
        card.classList.add('is-dragging-page');
        if (event.dataTransfer) {
          event.dataTransfer.effectAllowed = 'move';
          event.dataTransfer.setData('text/plain', String(index));
        }
      });

      card.addEventListener('dragend', () => {
        dragFromIndex = null;
        card.classList.remove('is-dragging-page');
      });

      card.addEventListener('dragover', (event) => {
        if (dragFromIndex === null || dragFromIndex === index || isBusy) {
          return;
        }
        event.preventDefault();
        card.classList.add('is-drag-over-page');
      });

      card.addEventListener('dragleave', () => {
        card.classList.remove('is-drag-over-page');
      });

      card.addEventListener('drop', (event) => {
        event.preventDefault();
        card.classList.remove('is-drag-over-page');
        if (dragFromIndex !== null && dragFromIndex !== index && !isBusy && orgState) {
          const movedPage = orgState.pages[dragFromIndex];
          orgState = movePage(orgState, dragFromIndex, index);
          invalidatePreviousResult();
          syncUiState(true);
          if (movedPage) {
            announceLive(rootEl, `Halaman ${movedPage.originalPageNumber} dipindah ke urutan ${index + 1}`);
          }
        }
        dragFromIndex = null;
      });

      card.dataset.pxPageId = page.id;
      gridEl.appendChild(card);
    });
  }

  function invalidatePreviousResult() {
    clearActiveDownload();
    hideResultCard(rootEl);
    setStepEnabled(rootEl, 3, false);
  }

  function syncActionButtonsAndStatus() {
    const hasDoc = Boolean(currentPdf && orgState && orgState.pages.length > 0);
    const selectedCount = hasDoc ? orgState.selectedIds.length : 0;
    const undoCount = hasDoc ? orgState.undoStack.length : 0;

    if (statusEl && hasDoc) {
      statusEl.textContent = `${orgState.pages.length} halaman (${formatBytes(currentPdf.size)}) · ${selectedCount} dipilih`;
    }

    if (selectAllBtn) {
      selectAllBtn.disabled = !hasDoc || isBusy || selectedCount === orgState.pages.length;
    }
    if (clearSelectBtn) {
      clearSelectBtn.disabled = !hasDoc || isBusy || selectedCount === 0;
    }
    if (closeFileBtn) {
      closeFileBtn.disabled = isBusy;
    }
    if (baseNameInput) {
      baseNameInput.disabled = !hasDoc || isBusy;
    }

    if (rotLeftBtn) {
      rotLeftBtn.disabled = !hasDoc || isBusy || selectedCount === 0;
    }
    if (rotRightBtn) {
      rotRightBtn.disabled = !hasDoc || isBusy || selectedCount === 0;
    }
    if (deleteBtn) {
      deleteBtn.disabled = !hasDoc || isBusy || !canDeleteSelected(orgState);
    }
    if (undoBtn) {
      undoBtn.disabled = !hasDoc || isBusy || undoCount === 0;
    }
    if (undoLabel) {
      undoLabel.textContent = undoCount > 0 ? `Urungkan (${undoCount})` : 'Urungkan';
    }

    if (saveAllBtn) {
      saveAllBtn.disabled = !hasDoc || isBusy;
    }
    if (extractBtn) {
      extractBtn.disabled = !hasDoc || isBusy || selectedCount === 0;
    }
  }

  /**
   * Perbarui status terpilih kartu tanpa membangun ulang DOM kisi (agar fokus keyboard & posisi scroll terjaga).
   */
  function syncToolbarAndSelectionOnly() {
    if (gridEl && orgState) {
      const selectedSet = new Set(orgState.selectedIds);
      gridEl.querySelectorAll('[data-px-page-id]').forEach((cardEl) => {
        const pageId = cardEl.dataset.pxPageId;
        const selected = selectedSet.has(pageId);
        cardEl.classList.toggle('is-selected', selected);

        const pickBtn = cardEl.querySelector('.px-page-card__pick');
        if (pickBtn) {
          pickBtn.setAttribute('aria-pressed', selected ? 'true' : 'false');
        }
        const checkBadge = cardEl.querySelector('.px-page-card__check');
        if (checkBadge) {
          checkBadge.hidden = !selected;
        }
      });
    }
    syncActionButtonsAndStatus();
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
    if (currentPdf.originalTotal >= LIMITS.WARN_MOBILE_PDF_PAGES && isMobileViewport) {
      warnText.textContent = `PDF ini memiliki ${currentPdf.originalTotal} halaman. Thumbnail dimuat bertahap saat digulir agar HP tetap ringan.`;
      warnBox.hidden = false;
    } else if (currentPdf.originalTotal > LIMITS.WARN_MOBILE_PDF_PAGES) {
      warnText.textContent = `PDF ini memiliki ${currentPdf.originalTotal} halaman. Thumbnail dimuat malas saat mendekati layar.`;
      warnBox.hidden = false;
    } else {
      warnBox.hidden = true;
      warnText.textContent = '';
    }
  }

  function syncUiState(rebuildGrid = false) {
    const hasDoc = Boolean(currentPdf && orgState);

    if (dropzoneBox) {
      dropzoneBox.hidden = hasDoc;
    }
    if (dropzoneAddBtn) {
      dropzoneAddBtn.hidden = !hasDoc;
      dropzoneAddBtn.disabled = isBusy;
    }
    if (dropzoneInput) {
      dropzoneInput.disabled = isBusy;
    }

    if (workspaceEl) {
      workspaceEl.hidden = !hasDoc;
    }
    if (hasDoc && fileNameEl) {
      fileNameEl.title = currentPdf.name;
      fileNameEl.textContent = middleEllipsis(currentPdf.name, 34);
    }

    if (rebuildGrid) {
      renderPageGrid();
    }

    syncActionButtonsAndStatus();
  }

  async function closeDocument() {
    invalidatePreviousResult();
    await destroyThumbPool();
    currentPdf = null;
    orgState = null;
    if (gridEl) {
      gridEl.innerHTML = '';
    }
    showToolError(rootEl, '');
    updateWarnings();
    syncUiState(false);
    setHeaderWabulMood(rootEl, 'happy');
  }

  async function handleFilesSelected(incomingFiles) {
    if (isBusy || lifecycle.disposed || !incomingFiles || incomingFiles.length === 0) {
      return;
    }

    showToolError(rootEl, '');
    invalidatePreviousResult();

    const validation = await validateFiles([incomingFiles[0]], {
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
    syncUiState(false);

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

      // Baca atribut Rotate asli tiap halaman dari pdf-lib
      const pageSpecs = doc.getPages().map((p) => {
        const rotObj = typeof p.getRotation === 'function' ? p.getRotation() : null;
        const baseAngle = rotObj && typeof rotObj.angle === 'number' ? rotObj.angle : 0;
        return { baseRotation: baseAngle };
      });

      await destroyThumbPool();

      currentPdf = {
        file: candidate.file,
        name: candidate.name,
        size: candidate.size,
        originalTotal: pageCount,
      };

      orgState = createOrganizerState(pageSpecs, { maxUndo: 25 });

      if (baseNameInput) {
        baseNameInput.value = extractPdfBaseName(candidate.name, 'dokumen');
      }

      thumbPool = createLazyPdfThumbnailPool({
        file: candidate.file,
        lifecycle,
        targetWidth: 160,
        maxConcurrency: 2,
      });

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
      syncUiState(true);
    }
  }

  async function runExport(mode) {
    if (isBusy || !currentPdf || !orgState || lifecycle.disposed) {
      return;
    }

    const baseName =
      (baseNameInput && baseNameInput.value.trim()) || extractPdfBaseName(currentPdf.name, 'dokumen');

    const plan = mode === 'extract'
      ? buildExtractSelectedPlan(orgState, baseName)
      : buildSaveArrangementPlan(orgState, baseName);

    if (!plan.ok) {
      showToolError(rootEl, plan.error || 'Tidak ada halaman yang dipilih.');
      return;
    }

    showToolError(rootEl, '');
    invalidatePreviousResult();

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

    try {
      const PDFLib = await loadPdfLib();
      const srcBytes = await currentPdf.file.arrayBuffer();
      const srcDoc = await PDFLib.PDFDocument.load(srcBytes, { updateMetadata: false });
      if (srcDoc.isEncrypted) {
        throw ToolError.pdfEncrypted();
      }

      const outDoc = await PDFLib.PDFDocument.create();
      const totalOps = plan.operations.length;

      for (let i = 0; i < totalOps; i += 1) {
        const op = plan.operations[i];
        tracker.update(i, totalOps, MICROCOPY.processingPage(i + 1, totalOps));
        if (i % 4 === 0) {
          await tracker.breathe();
        }

        const [copiedPage] = await outDoc.copyPages(srcDoc, [op.sourceIndex]);
        copiedPage.setRotation(PDFLib.degrees(op.effectiveRotation));
        outDoc.addPage(copiedPage);
      }

      tracker.update(totalOps, totalOps, 'Menyimpan berkas PDF...');
      await tracker.breathe();

      const outBytes = await outDoc.save();
      tracker.throwIfAborted();

      const outBlob = new Blob([outBytes], { type: 'application/pdf' });
      const triggerDownload = () => {
        clearActiveDownload();
        activeDownload = triggerBlobDownload(outBlob, plan.filename, {
          fallbackName: mode === 'extract' ? 'pilihan' : 'tersusun',
          extension: '.pdf',
          lifecycle,
        });
      };

      triggerDownload();

      showResultCard(rootEl, {
        title: 'Selesai!',
        summary: `${plan.filename} · ${plan.pageCount} halaman · ${formatBytes(outBlob.size)}`,
        downloadLabel: 'Unduh PDF',
        onDownload: triggerDownload,
        onOpenTab: () => {
          if (activeDownload) {
            activeDownload.openInNewTab();
          }
        },
        onReset: () => {
          closeDocument();
        },
      });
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
        showToolError(rootEl, (err && err.message) || 'Terjadi kendala saat menyimpan susunan PDF.');
      }
    } finally {
      activeTracker = null;
      isBusy = false;
      syncUiState(false);
    }
  }

  if (selectAllBtn) {
    lifecycle.listen(selectAllBtn, 'click', () => {
      if (isBusy || !orgState) {
        return;
      }
      orgState = selectAllPages(orgState);
      syncToolbarAndSelectionOnly();
      announceLive(rootEl, `${orgState.selectedIds.length} halaman dipilih`);
    });
  }

  if (clearSelectBtn) {
    lifecycle.listen(clearSelectBtn, 'click', () => {
      if (isBusy || !orgState) {
        return;
      }
      orgState = clearSelection(orgState);
      syncToolbarAndSelectionOnly();
      announceLive(rootEl, 'Pilihan halaman dikosongkan');
    });
  }

  if (rotLeftBtn) {
    lifecycle.listen(rotLeftBtn, 'click', () => {
      if (isBusy || !orgState || orgState.selectedIds.length === 0) {
        return;
      }
      const count = orgState.selectedIds.length;
      orgState = rotateSelectedPages(orgState, -90);
      invalidatePreviousResult();
      syncUiState(true);
      announceLive(rootEl, `${count} halaman diputar 90 derajat ke kiri`);
    });
  }

  if (rotRightBtn) {
    lifecycle.listen(rotRightBtn, 'click', () => {
      if (isBusy || !orgState || orgState.selectedIds.length === 0) {
        return;
      }
      const count = orgState.selectedIds.length;
      orgState = rotateSelectedPages(orgState, 90);
      invalidatePreviousResult();
      syncUiState(true);
      announceLive(rootEl, `${count} halaman diputar 90 derajat ke kanan`);
    });
  }

  if (deleteBtn) {
    lifecycle.listen(deleteBtn, 'click', () => {
      if (isBusy || !orgState || !canDeleteSelected(orgState)) {
        return;
      }
      const count = orgState.selectedIds.length;
      orgState = deleteSelectedPages(orgState);
      invalidatePreviousResult();
      syncUiState(true);
      announceLive(rootEl, `${count} halaman dihapus. Tersisa ${orgState.pages.length} halaman.`);
    });
  }

  if (undoBtn) {
    lifecycle.listen(undoBtn, 'click', () => {
      if (isBusy || !orgState || orgState.undoStack.length === 0) {
        return;
      }
      orgState = undoOrganizer(orgState);
      invalidatePreviousResult();
      syncUiState(true);
      announceLive(rootEl, 'Perubahan terakhir diurungkan');
    });
  }

  if (saveAllBtn) {
    lifecycle.listen(saveAllBtn, 'click', () => {
      runExport('all');
    });
  }

  if (extractBtn) {
    lifecycle.listen(extractBtn, 'click', () => {
      runExport('extract');
    });
  }

  if (closeFileBtn) {
    lifecycle.listen(closeFileBtn, 'click', () => {
      if (!isBusy) {
        closeDocument();
      }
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
