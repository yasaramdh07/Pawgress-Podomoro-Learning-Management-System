/**
 * Modul halaman Alat: Gambar (/alat/gambar) — kompres, ubah ukuran, ubah format di browser.
 */

import { LIMITS, clampDimensionsToMaxPixels } from '../core/limits.js';
import { ERROR_CODES, MICROCOPY, ToolError } from '../core/errors.js';
import { validateFiles } from '../core/files.js';
import { formatBytes, formatMegabytesNumber } from '../core/format.js';
import {
  OUTPUT_FORMATS,
  RESIZE_MODES,
  buildResultFilename,
  computeOutputDimensions,
  extensionForMime,
  resolveOutputFormat,
  savedPercent,
  shouldKeepOriginal,
} from '../core/image-resize.js';
import { loadToolPrefs, saveToolPrefs } from '../core/prefs.js';
import { createProgressTracker } from '../core/progress.js';
import { createLifecycle, releaseCanvas } from '../core/lifecycle.js';
import { triggerBlobDownload } from '../core/download.js';
import { loadJsZip } from '../core/loader.js';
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

const TOOL_SLUG = 'image-tools';
const PREF_KEYS = ['outputFormat', 'quality', 'resizeMode', 'maxWidth', 'percent'];

const DEFAULT_PREFS = Object.freeze({
  outputFormat: OUTPUT_FORMATS.ORIGINAL,
  quality: 80,
  resizeMode: RESIZE_MODES.NONE,
  maxWidth: 1920,
  percent: 50,
});

const ALLOWED_PREFS = Object.freeze({
  outputFormat: Object.values(OUTPUT_FORMATS),
  resizeMode: Object.values(RESIZE_MODES),
});

let nextImageId = 1;

function isOutOfMemoryError(err) {
  const msg = String((err && err.message) || '');
  return err instanceof RangeError || /out of memory|allocation failed/i.test(msg);
}

async function decodeBitmap(blob) {
  try {
    return await createImageBitmap(blob, { imageOrientation: 'from-image' });
  } catch (err) {
    if (err instanceof TypeError) {
      return createImageBitmap(blob);
    }
    throw err;
  }
}

function canvasToBlob(canvas, mime, quality) {
  return new Promise((resolve, reject) => {
    canvas.toBlob(
      (b) => (b ? resolve(b) : reject(new Error('Gagal mengenkode gambar.'))),
      mime,
      quality
    );
  });
}

async function detectWebpEncodeSupport() {
  try {
    const c = document.createElement('canvas');
    c.width = 1;
    c.height = 1;
    const blob = await canvasToBlob(c, 'image/webp', 0.8);
    releaseCanvas(c);
    return blob.type === 'image/webp';
  } catch (_e) {
    return false;
  }
}

export function init(rootEl) {
  const lifecycle = createLifecycle();
  const q = (sel) => rootEl.querySelector(sel);

  const dropzoneBox = q('[data-px-dropzone-box]');
  const dropzoneInput = q('[data-px-dropzone-input]');
  const dropzoneAddBtn = q('[data-px-dropzone-add]');

  const warnBox = q('[data-px-img-warn]');
  const warnText = q('[data-px-img-warn-text]');
  const warnActions = q('[data-px-img-warn-actions]');
  const warnConfirmBtn = q('[data-px-img-warn-confirm]');
  const warnCancelBtn = q('[data-px-img-warn-cancel]');

  const fileListEl = q('[data-px-file-list]');
  const summaryWrap = q('[data-px-img-summary-wrap]');
  const summaryText = q('[data-px-img-summary]');

  const webpChip = q('[data-px-webp-chip]');
  const webpNote = q('[data-px-webp-note]');
  const pngNote = q('[data-px-png-note]');
  const qualityWrap = q('[data-px-img-quality-wrap]');
  const qualityInput = q('[data-px-slider-input]');
  const maxWidthInput = q('[data-px-img-max-width]');
  const percentInput = q('[data-px-img-percent]');
  const optErrorBox = q('[data-px-img-opt-error]');
  const optErrorText = q('[data-px-img-opt-error-text]');
  const resultsList = q('[data-px-img-results]');

  const submitBtn = q('[data-px-tool-submit]');
  const cancelBtn = q('[data-px-progress-cancel]');

  let prefs = loadToolPrefs(TOOL_SLUG, DEFAULT_PREFS, ALLOWED_PREFS);
  if (qualityInput) {
    qualityInput.value = String(prefs.quality);
    qualityInput.dispatchEvent(new Event('input'));
  }
  if (maxWidthInput) {
    maxWidthInput.value = String(prefs.maxWidth);
  }
  if (percentInput) {
    percentInput.value = String(prefs.percent);
  }

  /** @type {Array<{ id: string, file: Blob, name: string, size: number, kind: string, width: number, height: number, thumbUrl: string }>} */
  let items = [];
  let isBusy = false;
  let webpSupported = true;
  let activeTracker = null;
  let activeDownload = null;
  let pendingWarnResolver = null;

  function clearActiveDownload() {
    if (activeDownload) {
      activeDownload.revoke();
      activeDownload = null;
    }
  }

  function totalBytes() {
    return items.reduce((acc, it) => acc + it.size, 0);
  }

  function readOptions() {
    const quality = Math.min(1, Math.max(0.1, (Number(qualityInput ? qualityInput.value : prefs.quality) || 80) / 100));
    const maxWidth = Math.floor(Number(maxWidthInput ? maxWidthInput.value : prefs.maxWidth) || 0);
    const percent = Math.floor(Number(percentInput ? percentInput.value : prefs.percent) || 0);
    return { quality, maxWidth, percent };
  }

  function validateOptions() {
    const { maxWidth, percent } = readOptions();
    if (prefs.resizeMode === RESIZE_MODES.MAX_WIDTH && (maxWidth < 16 || maxWidth > 16000)) {
      return 'Lebar maksimal harus antara 16 dan 16.000 piksel.';
    }
    if (prefs.resizeMode === RESIZE_MODES.PERCENT && (percent < 10 || percent > 100)) {
      return 'Ukuran harus antara 10 dan 100 persen.';
    }
    if (prefs.outputFormat === OUTPUT_FORMATS.WEBP && !webpSupported) {
      return MICROCOPY_WEBP;
    }
    return null;
  }

  const MICROCOPY_WEBP = ToolError.webpUnsupported().message;

  function updateWarnings() {
    if (!warnBox || !warnText || pendingWarnResolver) {
      return;
    }
    if (totalBytes() >= LIMITS.WARN_TOTAL_BYTES) {
      warnText.textContent = `Total gambar ${formatMegabytesNumber(totalBytes())} MB. Proses bisa lambat di HP.`;
      warnBox.hidden = false;
    } else {
      warnBox.hidden = true;
    }
    if (warnActions) {
      warnActions.hidden = true;
    }
  }

  function promptHeavyConfirm() {
    if (!warnBox || !warnText || !warnActions) {
      return Promise.resolve(true);
    }
    warnText.textContent = MICROCOPY.totalWarning(formatMegabytesNumber(totalBytes()));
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

  function syncUiState() {
    const hasFiles = items.length > 0;
    const atLimit = items.length >= LIMITS.MAX_IMAGES;

    if (dropzoneBox) {
      dropzoneBox.hidden = hasFiles;
    }
    if (dropzoneAddBtn) {
      dropzoneAddBtn.hidden = !hasFiles || atLimit;
      dropzoneAddBtn.disabled = isBusy || atLimit;
    }
    if (dropzoneInput) {
      dropzoneInput.disabled = isBusy || atLimit;
    }

    setStepEnabled(rootEl, 2, hasFiles && !isBusy);

    rootEl.querySelectorAll('[data-px-opt-group]').forEach((groupEl) => {
      const key = groupEl.dataset.pxOptGroup;
      groupEl.querySelectorAll('[data-px-opt-val]').forEach((btn) => {
        const val = btn.dataset.pxOptVal;
        const active = val === prefs[key];
        btn.classList.toggle('is-active', active);
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        btn.disabled = isBusy || (key === 'outputFormat' && val === 'webp' && !webpSupported);
      });
    });

    if (webpChip) {
      webpChip.title = webpSupported ? '' : MICROCOPY_WEBP;
    }
    if (webpNote) {
      webpNote.hidden = webpSupported;
    }
    if (pngNote) {
      const pngOut =
        prefs.outputFormat === OUTPUT_FORMATS.PNG ||
        (prefs.outputFormat === OUTPUT_FORMATS.ORIGINAL && items.some((it) => it.kind === 'png'));
      pngNote.hidden = !pngOut;
    }
    if (qualityWrap) {
      const lossyPossible =
        prefs.outputFormat === OUTPUT_FORMATS.JPG ||
        prefs.outputFormat === OUTPUT_FORMATS.WEBP ||
        (prefs.outputFormat === OUTPUT_FORMATS.ORIGINAL && items.some((it) => it.kind !== 'png'));
      qualityWrap.hidden = !lossyPossible;
    }

    rootEl.querySelectorAll('[data-px-img-panel]').forEach((panel) => {
      panel.hidden = panel.dataset.pxImgPanel !== prefs.resizeMode;
    });

    const optError = hasFiles ? validateOptions() : null;
    if (optErrorBox && optErrorText) {
      optErrorBox.hidden = !optError;
      optErrorText.textContent = optError || '';
    }

    if (summaryWrap && summaryText) {
      summaryWrap.hidden = !hasFiles;
      if (hasFiles) {
        summaryText.textContent = `${items.length} dari ${LIMITS.MAX_IMAGES} gambar · ${formatBytes(totalBytes())}`;
      }
    }

    renderSortableFileRows(
      fileListEl,
      items.map((it) => ({
        id: it.id,
        name: it.name,
        meta: `${it.width}x${it.height} px · ${formatBytes(it.size)}`,
        thumbUrl: it.thumbUrl,
        badgeText: 'IMG',
      })),
      {
        onMove(from, to) {
          if (isBusy || to < 0 || to >= items.length || from === to) {
            return;
          }
          const [moved] = items.splice(from, 1);
          items.splice(to, 0, moved);
          invalidateResult();
          syncUiState();
          announceLive(rootEl, `${moved.name} dipindah ke posisi ${to + 1}`);
        },
        onRemove(idx) {
          if (isBusy || idx < 0 || idx >= items.length) {
            return;
          }
          const [removed] = items.splice(idx, 1);
          if (removed.thumbUrl) {
            lifecycle.revokeObjectUrl(removed.thumbUrl);
          }
          invalidateResult();
          updateWarnings();
          syncUiState();
          announceLive(rootEl, `${removed.name} dihapus dari daftar`);
        },
      }
    );

    if (submitBtn) {
      submitBtn.disabled = !hasFiles || isBusy || Boolean(optError);
    }
  }

  function invalidateResult() {
    clearActiveDownload();
    hideResultCard(rootEl);
    setStepEnabled(rootEl, 3, false);
    if (resultsList) {
      resultsList.hidden = true;
      resultsList.innerHTML = '';
    }
  }

  async function handleFilesSelected(incoming) {
    if (isBusy || lifecycle.disposed) {
      return;
    }
    showToolError(rootEl, '');
    invalidateResult();

    const validation = await validateFiles(incoming, {
      allowedKinds: ['jpeg', 'png', 'webp'],
      existingCount: items.length,
      existingTotalBytes: totalBytes(),
      maxFiles: LIMITS.MAX_IMAGES,
    });

    const messages = validation.errors.map((e) => e.message);
    const unreadable = [];

    if (validation.accepted.length > 0) {
      isBusy = true;
      syncUiState();
      try {
        for (const cand of validation.accepted) {
          if (lifecycle.disposed) {
            return;
          }
          let bmp = null;
          try {
            bmp = await decodeBitmap(cand.file);
            items.push({
              id: `imgtool-${nextImageId++}`,
              file: cand.file,
              name: cand.name,
              size: cand.size,
              kind: cand.typeInfo.kind,
              width: bmp.width,
              height: bmp.height,
              thumbUrl: lifecycle.trackObjectUrl(URL.createObjectURL(cand.file)),
            });
          } catch (_e) {
            unreadable.push(cand.name);
          } finally {
            if (bmp && typeof bmp.close === 'function') {
              bmp.close();
            }
          }
        }
      } finally {
        isBusy = false;
      }
    }

    if (unreadable.length > 0) {
      messages.push(`${unreadable.join(', ')} rusak atau tidak bisa dibaca browser ini sehingga dilewati.`);
    }
    if (messages.length > 0) {
      showToolError(rootEl, messages[0]);
    } else {
      setHeaderWabulMood(rootEl, 'happy');
    }

    updateWarnings();
    syncUiState();
  }

  async function processOne(item, opts) {
    const target = resolveOutputFormat(item.kind, prefs.outputFormat, { webpSupported });
    let bmp = null;
    let canvas = null;
    try {
      bmp = await decodeBitmap(item.file);
      const dims = computeOutputDimensions(bmp.width, bmp.height, {
        mode: prefs.resizeMode,
        maxWidth: opts.maxWidth,
        percent: opts.percent,
      });
      const safe = clampDimensionsToMaxPixels(dims.width, dims.height);

      canvas = lifecycle.trackCanvas(document.createElement('canvas'));
      canvas.width = safe.width;
      canvas.height = safe.height;
      const ctx = canvas.getContext('2d', { alpha: target.kind !== 'jpg' });
      if (!ctx) {
        throw new Error('Kanvas browser tidak tersedia.');
      }
      if (target.kind === 'jpg') {
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
      }
      ctx.imageSmoothingEnabled = true;
      ctx.imageSmoothingQuality = 'high';
      ctx.drawImage(bmp, 0, 0, canvas.width, canvas.height);

      if (typeof bmp.close === 'function') {
        bmp.close();
      }
      bmp = null;

      const blob = await canvasToBlob(canvas, target.mime, target.lossy ? opts.quality : undefined);
      const actualExt = extensionForMime(blob.type) || target.ext;

      return {
        blob,
        ext: actualExt,
        formatChanged: target.changed || actualExt !== (item.kind === 'jpeg' ? 'jpg' : item.kind),
        resized: safe.width !== item.width || safe.height !== item.height,
        width: safe.width,
        height: safe.height,
      };
    } finally {
      if (bmp && typeof bmp.close === 'function') {
        bmp.close();
      }
      if (canvas) {
        lifecycle.untrackCanvas(canvas);
        releaseCanvas(canvas);
      }
    }
  }

  function addResultRow(text, meta, variant) {
    if (!resultsList) {
      return;
    }
    const li = document.createElement('li');
    li.className = `px-img-results__item${variant ? ` px-img-results__item--${variant}` : ''}`;
    const strong = document.createElement('strong');
    strong.textContent = text;
    li.appendChild(strong);
    if (meta) {
      const span = document.createElement('span');
      span.className = 'px-img-results__meta';
      span.textContent = meta;
      li.appendChild(span);
    }
    resultsList.appendChild(li);
  }

  async function runProcess() {
    if (isBusy || items.length === 0 || lifecycle.disposed || validateOptions()) {
      return;
    }

    if (totalBytes() >= LIMITS.WARN_TOTAL_BYTES) {
      const ok = await promptHeavyConfirm();
      if (!ok) {
        return;
      }
    }

    const opts = readOptions();
    showToolError(rootEl, '');
    invalidateResult();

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

    const usedNames = new Set();
    /** @type {Array<{ filename: string, blob: Blob }>} */
    const outputs = [];
    let totalBefore = 0;
    let totalAfter = 0;
    let failed = 0;
    const rows = [];

    try {
      for (let i = 0; i < items.length; i += 1) {
        const item = items[i];
        tracker.update(i, items.length, `Memproses gambar ${i + 1} dari ${items.length}`);
        await tracker.breathe();

        try {
          const result = await processOne(item, opts);
          tracker.throwIfAborted();

          const keep = shouldKeepOriginal({
            formatChanged: result.formatChanged,
            resized: result.resized,
            beforeBytes: item.size,
            afterBytes: result.blob.size,
          });

          if (keep) {
            const origExt = item.kind === 'jpeg' ? 'jpg' : item.kind;
            const filename = buildResultFilename(item.name, origExt, usedNames);
            outputs.push({ filename, blob: item.file });
            totalBefore += item.size;
            totalAfter += item.size;
            rows.push({
              text: filename,
              meta: `${formatBytes(item.size)} · ${MICROCOPY.ALREADY_OPTIMAL}`,
              variant: 'warn',
            });
          } else {
            const filename = buildResultFilename(item.name, result.ext, usedNames);
            outputs.push({ filename, blob: result.blob });
            totalBefore += item.size;
            totalAfter += result.blob.size;
            const pct = savedPercent(item.size, result.blob.size);
            rows.push({
              text: filename,
              meta:
                pct > 0
                  ? `${MICROCOPY.savedPercent(pct, formatBytes(item.size), formatBytes(result.blob.size))} · ${result.width}x${result.height} px`
                  : `${formatBytes(item.size)} jadi ${formatBytes(result.blob.size)} · ${result.width}x${result.height} px`,
              variant: '',
            });
          }
        } catch (imgErr) {
          tracker.throwIfAborted();
          if (isOutOfMemoryError(imgErr)) {
            throw imgErr;
          }
          failed += 1;
          rows.push({
            text: item.name,
            meta: 'Gagal diproses dan dilewati.',
            variant: 'error',
          });
        }
      }

      if (outputs.length === 0) {
        setProgressVisible(rootEl, false);
        setStepEnabled(rootEl, 3, false);
        showToolError(rootEl, 'Tidak ada gambar yang berhasil diproses.');
        return;
      }

      let outBlob;
      let outName;
      let title = 'Selesai!';
      let downloadLabel = 'Unduh gambar';

      if (outputs.length === 1) {
        outBlob = outputs[0].blob;
        outName = outputs[0].filename;
      } else {
        tracker.update(items.length, items.length, 'Mengemas berkas ZIP...');
        await tracker.breathe();
        const JSZip = await loadJsZip();
        const zip = new JSZip();
        for (const out of outputs) {
          zip.file(out.filename, out.blob, { compression: 'STORE', binary: true });
        }
        outBlob = await zip.generateAsync({ type: 'blob', compression: 'STORE', streamFiles: true });
        tracker.throwIfAborted();
        outName = 'gambar-hasil.zip';
        title = MICROCOPY.doneFiles(outputs.length);
        downloadLabel = 'Unduh semua (ZIP)';
      }

      if (resultsList) {
        resultsList.innerHTML = '';
        rows.forEach((r) => addResultRow(r.text, r.meta, r.variant));
        resultsList.hidden = false;
      }

      const totalPct = savedPercent(totalBefore, totalAfter);
      const triggerDownload = () => {
        clearActiveDownload();
        activeDownload = triggerBlobDownload(outBlob, outName, { fallbackName: 'gambar-hasil', lifecycle });
      };
      triggerDownload();

      showResultCard(rootEl, {
        title,
        summary: `${outputs.length} gambar · ${formatBytes(totalBefore)} jadi ${formatBytes(totalAfter)}${
          totalPct > 0 ? ` (hemat ${totalPct}%)` : ''
        }${failed > 0 ? ` · ${failed} gagal` : ''}`,
        downloadLabel,
        onDownload: triggerDownload,
        onOpenTab: () => {
          if (activeDownload) {
            activeDownload.openInNewTab();
          }
        },
        onReset: () => {
          clearActiveDownload();
          items.forEach((it) => it.thumbUrl && lifecycle.revokeObjectUrl(it.thumbUrl));
          items = [];
          invalidateResult();
          showToolError(rootEl, '');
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
        showToolError(rootEl, (err && err.message) || 'Terjadi kendala saat memproses gambar.');
      }
    } finally {
      activeTracker = null;
      isBusy = false;
      syncUiState();
    }
  }

  function persistPrefs() {
    const o = readOptions();
    prefs = {
      ...prefs,
      quality: Math.round(o.quality * 100),
      maxWidth: o.maxWidth || prefs.maxWidth,
      percent: o.percent || prefs.percent,
    };
    saveToolPrefs(TOOL_SLUG, prefs, PREF_KEYS);
  }

  rootEl.querySelectorAll('[data-px-opt-group]').forEach((groupEl) => {
    const key = groupEl.dataset.pxOptGroup;
    groupEl.querySelectorAll('[data-px-opt-val]').forEach((btn) => {
      lifecycle.listen(btn, 'click', () => {
        if (isBusy || btn.disabled) {
          return;
        }
        const val = btn.dataset.pxOptVal;
        if (!ALLOWED_PREFS[key] || !ALLOWED_PREFS[key].includes(val)) {
          return;
        }
        prefs = { ...prefs, [key]: val };
        persistPrefs();
        invalidateResult();
        syncUiState();
      });
    });
  });

  rootEl.querySelectorAll('[data-px-width-preset]').forEach((btn) => {
    lifecycle.listen(btn, 'click', () => {
      if (isBusy || !maxWidthInput) {
        return;
      }
      maxWidthInput.value = btn.dataset.pxWidthPreset;
      persistPrefs();
      invalidateResult();
      syncUiState();
    });
  });

  [maxWidthInput, percentInput].forEach((el) => {
    if (el) {
      lifecycle.listen(el, 'input', () => {
        if (!isBusy) {
          invalidateResult();
          syncUiState();
        }
      });
      lifecycle.listen(el, 'change', persistPrefs);
    }
  });
  if (qualityInput) {
    lifecycle.listen(qualityInput, 'change', () => {
      persistPrefs();
      invalidateResult();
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
      runProcess();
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

  detectWebpEncodeSupport().then((supported) => {
    if (lifecycle.disposed) {
      return;
    }
    webpSupported = supported;
    if (!supported && prefs.outputFormat === OUTPUT_FORMATS.WEBP) {
      prefs = { ...prefs, outputFormat: OUTPUT_FORMATS.ORIGINAL };
    }
    syncUiState();
  });

  return {
    dispose() {
      clearActiveDownload();
      lifecycle.dispose();
    },
  };
}
