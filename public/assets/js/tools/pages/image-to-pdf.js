/**
 * Modul halaman Alat: Gambar ke PDF (/alat/gambar-ke-pdf).
 * Mengubah hingga 40 gambar (JPG/PNG/WebP, termasuk foto kamera ber-EXIF) menjadi 1 PDF di browser.
 */

import { LIMITS, clampDimensionsToMaxPixels } from '../core/limits.js';
import { ERROR_CODES, MICROCOPY, ToolError } from '../core/errors.js';
import { validateFiles } from '../core/files.js';
import { defaultName, formatBytes, formatMegabytesNumber, sanitizeFilename } from '../core/format.js';
import { needsExifTransform, readJpegExifOrientation } from '../core/exif.js';
import { computeImagePageLayout } from '../core/image-pdf-layout.js';
import { loadToolPrefs, saveToolPrefs } from '../core/prefs.js';
import { createProgressTracker } from '../core/progress.js';
import { createLifecycle, releaseCanvas } from '../core/lifecycle.js';
import { triggerBlobDownload } from '../core/download.js';
import { loadPdfLib } from '../core/loader.js';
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

const TOOL_SLUG = 'image-to-pdf';

const DEFAULT_PREFS = Object.freeze({
  pageSize: 'a4',
  orientation: 'auto',
  margin: 'small',
  quality: 'original',
});

const ALLOWED_PREFS = Object.freeze({
  pageSize: ['a4', 'letter', 'fit'],
  orientation: ['auto', 'portrait', 'landscape'],
  margin: ['none', 'small', 'medium'],
  quality: ['original', 'compact'],
});

const PAGE_SIZE_LABELS = Object.freeze({
  a4: 'A4',
  letter: 'Letter',
  fit: 'Sesuai gambar',
});

const ORIENTATION_LABELS = Object.freeze({
  auto: 'Otomatis',
  portrait: 'Potret',
  landscape: 'Lanskap',
});

const MARGIN_LABELS = Object.freeze({
  none: 'Tanpa margin',
  small: 'Margin kecil (20 pt)',
  medium: 'Margin sedang (40 pt)',
});

let nextImageId = 1;

function isOutOfMemoryError(err) {
  const msg = String((err && err.message) || '');
  return err instanceof RangeError || /out of memory|allocation failed/i.test(msg);
}

/**
 * Terapkan transformasi EXIF 2..8 secara manual pada konteks kanvas 2D
 * (hanya dipakai bila browser lama tidak mendukung opsi { imageOrientation: 'from-image' }).
 */
function applyManualExifTransform(ctx, orientation, drawW, drawH) {
  switch (orientation) {
    case 2:
      ctx.translate(drawW, 0);
      ctx.scale(-1, 1);
      break;
    case 3:
      ctx.translate(drawW, drawH);
      ctx.rotate(Math.PI);
      break;
    case 4:
      ctx.translate(0, drawH);
      ctx.scale(1, -1);
      break;
    case 5:
      ctx.rotate(0.5 * Math.PI);
      ctx.scale(1, -1);
      break;
    case 6:
      ctx.rotate(0.5 * Math.PI);
      ctx.translate(0, -drawW);
      break;
    case 7:
      ctx.rotate(0.5 * Math.PI);
      ctx.translate(drawH, -drawW);
      ctx.scale(-1, 1);
      break;
    case 8:
      ctx.rotate(-0.5 * Math.PI);
      ctx.translate(-drawH, 0);
      break;
    default:
      break;
  }
}

async function canvasToUint8Array(canvas, mimeType, quality) {
  const blob = await new Promise((resolve, reject) => {
    canvas.toBlob(
      (b) => {
        if (b) {
          resolve(b);
        } else {
          reject(new Error('Gagal mengenkode kanvas gambar.'));
        }
      },
      mimeType,
      quality
    );
  });
  const buf = await blob.arrayBuffer();
  return new Uint8Array(buf);
}

/**
 * Decode Blob gambar menjadi ImageBitmap dengan menghormati imageOrientation: 'from-image'.
 * Mengembalikan { bitmap, manualExif } di mana manualExif=true bila browser tidak menerima opsi imageOrientation.
 */
async function decodeImageBitmapFromBlob(blob, lifecycle) {
  if (typeof createImageBitmap === 'function') {
    try {
      const bmp = await createImageBitmap(blob, { imageOrientation: 'from-image' });
      return { bitmap: lifecycle.trackBitmap(bmp), manualExif: false };
    } catch (err) {
      // Bila browser melempar TypeError karena dictionary opsi belum didukung, coba tanpa opsi
      if (err instanceof TypeError) {
        const bmp = await createImageBitmap(blob);
        return { bitmap: lifecycle.trackBitmap(bmp), manualExif: true };
      }
      throw err;
    }
  }

  // Cadangan elemen <img> bila createImageBitmap tidak tersedia
  const tempUrl = lifecycle.trackObjectUrl(URL.createObjectURL(blob));
  try {
    const img = await new Promise((resolve, reject) => {
      const el = new Image();
      el.onload = () => resolve(el);
      el.onerror = () => reject(new Error('Gambar tidak dapat dibaca oleh browser.'));
      el.src = tempUrl;
    });
    return { bitmap: img, manualExif: false };
  } finally {
    lifecycle.revokeObjectUrl(tempUrl);
  }
}

export function init(rootEl) {
  const lifecycle = createLifecycle();

  const dropzoneBox = rootEl.querySelector('[data-px-dropzone-box]');
  const dropzoneInput = rootEl.querySelector('[data-px-dropzone-input]');
  const dropzoneAddBtn = rootEl.querySelector('[data-px-dropzone-add]');
  const cameraBtn = rootEl.querySelector('[data-px-dropzone-camera]');
  const cameraInput = rootEl.querySelector('[data-px-dropzone-camera-input]');

  const warnBox = rootEl.querySelector('[data-px-imgpdf-warn]');
  const warnText = rootEl.querySelector('[data-px-imgpdf-warn-text]');
  const warnActions = rootEl.querySelector('[data-px-imgpdf-warn-actions]');
  const warnConfirmBtn = rootEl.querySelector('[data-px-imgpdf-warn-confirm]');
  const warnCancelBtn = rootEl.querySelector('[data-px-imgpdf-warn-cancel]');

  const skipBox = rootEl.querySelector('[data-px-imgpdf-skip]');
  const skipTitle = rootEl.querySelector('[data-px-imgpdf-skip-title]');
  const skipText = rootEl.querySelector('[data-px-imgpdf-skip-text]');
  const skipConfirmBtn = rootEl.querySelector('[data-px-imgpdf-skip-confirm]');
  const skipCancelBtn = rootEl.querySelector('[data-px-imgpdf-skip-cancel]');

  const fileListEl = rootEl.querySelector('[data-px-file-list]');
  const summaryWrap = rootEl.querySelector('[data-px-imgpdf-summary-wrap]');
  const summaryText = rootEl.querySelector('[data-px-imgpdf-summary]');

  const orientationHint = rootEl.querySelector('[data-px-orientation-hint]');
  const previewSheet = rootEl.querySelector('[data-px-preview-sheet]');
  const previewInner = rootEl.querySelector('[data-px-preview-inner]');
  const previewImg = rootEl.querySelector('[data-px-preview-img]');
  const previewPlaceholder = rootEl.querySelector('[data-px-preview-placeholder]');
  const previewTitle = rootEl.querySelector('[data-px-preview-title]');
  const previewMeta = rootEl.querySelector('[data-px-preview-meta]');

  const outputNameInput = rootEl.querySelector('[data-px-output-name]');
  const submitBtn = rootEl.querySelector('[data-px-tool-submit]');
  const cancelBtn = rootEl.querySelector('[data-px-progress-cancel]');

  let prefs = loadToolPrefs(TOOL_SLUG, DEFAULT_PREFS, ALLOWED_PREFS);

  /**
   * @type {Array<{
   *   id: string,
   *   file: Blob,
   *   name: string,
   *   size: number,
   *   kind: 'jpeg'|'png'|'webp',
   *   width: number,
   *   height: number,
   *   exifOrientation: number,
   *   thumbUrl: string
   * }>}
   */
  let items = [];
  let isBusy = false;
  let activeDownload = null;
  let activeTracker = null;
  let heavyBatchConfirmed = false;
  let pendingWarnResolver = null;
  let pendingSkipResolver = null;

  if (outputNameInput && !outputNameInput.value.trim()) {
    outputNameInput.value = defaultName('gambar', new Date());
  }

  function getTotalBytes() {
    return items.reduce((acc, item) => acc + item.size, 0);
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
      pendingSkipResolver = (goAhead) => {
        pendingSkipResolver = null;
        skipBox.hidden = true;
        skipCancelBtn.hidden = true;
        resolve(goAhead);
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
    if (!warnBox || !warnText || pendingWarnResolver) {
      return;
    }

    const totalBytes = getTotalBytes();
    if (totalBytes >= LIMITS.WARN_TOTAL_BYTES) {
      warnText.textContent = `Total gambar ${formatMegabytesNumber(totalBytes)} MB. Proses bisa lambat di HP.`;
      if (warnActions) {
        warnActions.hidden = true;
      }
      warnBox.hidden = false;
    } else {
      warnBox.hidden = true;
      warnText.textContent = '';
      if (warnActions) {
        warnActions.hidden = true;
      }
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
      pendingWarnResolver = (confirmed) => {
        pendingWarnResolver = null;
        warnActions.hidden = true;
        updateWarnings();
        resolve(confirmed);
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

  function syncOptionChips() {
    rootEl.querySelectorAll('[data-px-opt-group]').forEach((groupEl) => {
      const key = groupEl.dataset.pxOptGroup;
      const currentVal = prefs[key];
      const disableGroup = key === 'orientation' && prefs.pageSize === 'fit';

      groupEl.querySelectorAll('[data-px-opt-val]').forEach((btn) => {
        const active = btn.dataset.pxOptVal === currentVal;
        btn.classList.toggle('is-active', active);
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        btn.disabled = disableGroup || isBusy;
      });
    });

    if (orientationHint) {
      orientationHint.textContent = prefs.pageSize === 'fit'
        ? 'Pada ukuran "Sesuai gambar", halaman mengikuti dimensi asli tiap gambar (maks. 14.400 pt).'
        : 'Otomatis mengikuti rasio tiap gambar.';
    }
  }

  function updateSamplePreview() {
    if (!previewSheet || !previewInner) {
      return;
    }

    const first = items[0] || null;
    const sampleW = first ? first.width : 1200;
    const sampleH = first ? first.height : 1600;

    const layout = computeImagePageLayout(sampleW, sampleH, prefs);
    const maxPreviewSide = 128;
    const scale = maxPreviewSide / Math.max(1, layout.pageWidth, layout.pageHeight);
    const boxW = Math.max(48, Math.round(layout.pageWidth * scale));
    const boxH = Math.max(48, Math.round(layout.pageHeight * scale));
    const padPx = Math.max(0, Math.round(layout.marginPt * scale));

    previewSheet.style.width = `${boxW}px`;
    previewSheet.style.height = `${boxH}px`;
    previewSheet.style.padding = `${padPx}px`;

    if (previewImg && previewPlaceholder) {
      if (first && first.thumbUrl) {
        previewImg.src = first.thumbUrl;
        previewImg.hidden = false;
        previewPlaceholder.hidden = true;
      } else {
        previewImg.removeAttribute('src');
        previewImg.hidden = true;
        previewPlaceholder.hidden = false;
      }
    }

    const sizeLabel = PAGE_SIZE_LABELS[prefs.pageSize] || 'A4';
    const orientLabel = prefs.pageSize === 'fit'
      ? (layout.resolvedOrientation === 'landscape' ? 'Lanskap' : 'Potret')
      : (ORIENTATION_LABELS[prefs.orientation] || 'Otomatis');

    if (previewTitle) {
      previewTitle.textContent = `${sizeLabel} · ${orientLabel}`;
    }
    if (previewMeta) {
      const marginLabel = MARGIN_LABELS[prefs.margin] || 'Tanpa margin';
      const qualityLabel = prefs.quality === 'compact' ? 'Kualitas hemat' : 'Kualitas asli';
      previewMeta.textContent = first
        ? `Contoh hal. 1 (${first.width}x${first.height} px) · ${marginLabel} · ${qualityLabel}`
        : `${marginLabel} · ${qualityLabel}`;
    }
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
    if (cameraBtn) {
      cameraBtn.hidden = atLimit;
      cameraBtn.disabled = isBusy || atLimit;
    }
    if (cameraInput) {
      cameraInput.disabled = isBusy || atLimit;
    }

    setStepEnabled(rootEl, 2, hasFiles && !isBusy);
    syncOptionChips();
    updateSamplePreview();

    if (submitBtn) {
      submitBtn.disabled = !hasFiles || isBusy;
    }

    if (summaryWrap && summaryText) {
      summaryWrap.hidden = !hasFiles;
      if (hasFiles) {
        summaryText.textContent = `${items.length} dari ${LIMITS.MAX_IMAGES} gambar · ${formatBytes(getTotalBytes())}`;
      }
    }

    renderSortableFileRows(
      fileListEl,
      items.map((item) => ({
        id: item.id,
        name: item.name,
        meta: `${item.width}x${item.height} px · ${formatBytes(item.size)}`,
        thumbUrl: item.thumbUrl,
        badgeText: 'IMG',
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

  async function inspectIncomingImage(candidate) {
    let exifOrientation = 1;
    if (candidate.typeInfo.kind === 'jpeg') {
      const headBuf = await candidate.file.slice(0, 131072).arrayBuffer();
      exifOrientation = readJpegExifOrientation(headBuf);
    }

    let decoded = null;
    try {
      decoded = await decodeImageBitmapFromBlob(candidate.file, lifecycle);
      let width = Number(decoded.bitmap.width || decoded.bitmap.naturalWidth) || 1;
      let height = Number(decoded.bitmap.height || decoded.bitmap.naturalHeight) || 1;

      if (decoded.manualExif && exifOrientation >= 5 && exifOrientation <= 8) {
        const tmp = width;
        width = height;
        height = tmp;
      }

      return { width, height, exifOrientation };
    } finally {
      if (decoded && decoded.bitmap) {
        lifecycle.closeBitmap(decoded.bitmap);
      }
    }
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
      allowedKinds: ['jpeg', 'png', 'webp'],
      existingCount: items.length,
      existingTotalBytes: getTotalBytes(),
      maxFiles: LIMITS.MAX_IMAGES,
    });

    const errorMessages = [];
    const unreadableNames = [];
    let hasHeicError = false;

    for (const err of validation.errors) {
      if (err.code === ERROR_CODES.HEIC_UNSUPPORTED) {
        hasHeicError = true;
      } else {
        errorMessages.push(err.message);
      }
    }

    if (validation.accepted.length > 0) {
      isBusy = true;
      syncUiState();

      try {
        for (const candidate of validation.accepted) {
          if (lifecycle.disposed) {
            return;
          }

          try {
            const meta = await inspectIncomingImage(candidate);
            const thumbUrl = lifecycle.trackObjectUrl(URL.createObjectURL(candidate.file));

            items.push({
              id: `img-${nextImageId++}`,
              file: candidate.file,
              name: candidate.name,
              size: candidate.size,
              kind: /** @type {'jpeg'|'png'|'webp'} */ (candidate.typeInfo.kind),
              width: meta.width,
              height: meta.height,
              exifOrientation: meta.exifOrientation,
              thumbUrl,
            });
            heavyBatchConfirmed = false;
          } catch (_decodeErr) {
            unreadableNames.push(candidate.name);
          }
        }
      } finally {
        isBusy = false;
      }
    }

    if (errorMessages.length > 0) {
      showToolError(rootEl, errorMessages[0]);
    } else if (!hasHeicError && unreadableNames.length === 0) {
      setHeaderWabulMood(rootEl, 'happy');
    }

    if (hasHeicError) {
      showNoticeSkipBox(
        'Format HEIC belum didukung',
        ToolError.heicUnsupported().message
      );
    } else if (unreadableNames.length > 0) {
      showNoticeSkipBox(
        'Gambar tidak bisa dibaca',
        `${unreadableNames.join(', ')} rusak atau tidak didukung browser ini sehingga dilewati.`
      );
    }

    updateWarnings();
    syncUiState();
  }

  /**
   * Render gambar ke kanvas (dibatasi 16 MP), encode ke PNG atau JPEG,
   * lalu segera lepaskan ImageBitmap dan kanvas (0x0).
   */
  async function rasterizeAndEncodeImage(item, targetMime, jpegQuality, whiteBackground) {
    let decoded = null;
    let canvas = null;

    try {
      decoded = await decodeImageBitmapFromBlob(item.file, lifecycle);
      const bmp = decoded.bitmap;
      const rawW = Number(bmp.width || bmp.naturalWidth) || 1;
      const rawH = Number(bmp.height || bmp.naturalHeight) || 1;

      const swapAxes = decoded.manualExif && item.exifOrientation >= 5 && item.exifOrientation <= 8;
      const orientedW = swapAxes ? rawH : rawW;
      const orientedH = swapAxes ? rawW : rawH;

      const clamped = clampDimensionsToMaxPixels(orientedW, orientedH, LIMITS.MAX_CANVAS_PIXELS);
      canvas = lifecycle.trackCanvas(document.createElement('canvas'));
      canvas.width = clamped.width;
      canvas.height = clamped.height;

      const ctx = canvas.getContext('2d', { alpha: !whiteBackground });
      if (!ctx) {
        throw new Error('Kanvas browser tidak tersedia.');
      }

      if (whiteBackground) {
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
      }

      if (decoded.manualExif && needsExifTransform(item.exifOrientation)) {
        ctx.save();
        const drawW = swapAxes ? canvas.height : canvas.width;
        const drawH = swapAxes ? canvas.width : canvas.height;
        applyManualExifTransform(ctx, item.exifOrientation, drawW, drawH);
        ctx.drawImage(bmp, 0, 0, drawW, drawH);
        ctx.restore();
      } else {
        ctx.drawImage(bmp, 0, 0, canvas.width, canvas.height);
      }

      // Segera lepaskan ImageBitmap sebelum tahap encode
      lifecycle.closeBitmap(bmp);
      decoded = null;

      const encodedBytes = await canvasToUint8Array(canvas, targetMime, jpegQuality);
      return encodedBytes;
    } finally {
      if (decoded && decoded.bitmap) {
        lifecycle.closeBitmap(decoded.bitmap);
      }
      if (canvas) {
        lifecycle.untrackCanvas(canvas);
        releaseCanvas(canvas);
      }
    }
  }

  /**
   * Sematkan satu item gambar ke PDFDocument sesuai aturan EXIF, format, kualitas, dan batas 16 MP.
   */
  async function embedSingleImage(pdfDoc, item) {
    const isCompact = prefs.quality === 'compact';
    const exceeds16Mp = item.width * item.height > LIMITS.MAX_CANVAS_PIXELS;

    if (item.kind === 'jpeg') {
      const rawBytes = new Uint8Array(await item.file.arrayBuffer());
      const orientation = readJpegExifOrientation(rawBytes);
      item.exifOrientation = orientation;

      // JPEG tanpa rotasi EXIF (orientasi 1), kualitas "asli", dan <= 16 MP: embedJpg langsung tanpa re-encode
      if (!needsExifTransform(orientation) && !isCompact && !exceeds16Mp) {
        return pdfDoc.embedJpg(rawBytes);
      }

      // JPEG dengan EXIF != 1, atau kualitas "hemat", atau > 16 MP: decode from-image -> kanvas -> JPEG (0,92 / 0,75)
      const q = isCompact ? 0.75 : 0.92;
      const reencoded = await rasterizeAndEncodeImage(item, 'image/jpeg', q, true);
      return pdfDoc.embedJpg(reencoded);
    }

    if (item.kind === 'png') {
      if (!isCompact && !exceeds16Mp) {
        const rawBytes = new Uint8Array(await item.file.arrayBuffer());
        return pdfDoc.embedPng(rawBytes);
      }

      if (isCompact) {
        // PNG opsi "hemat": ubah ke JPEG 0,75 dengan latar putih
        const jpegBytes = await rasterizeAndEncodeImage(item, 'image/jpeg', 0.75, true);
        return pdfDoc.embedJpg(jpegBytes);
      }

      // PNG "asli" tetapi > 16 MP: skalakan turun di kanvas transparan
      const pngBytes = await rasterizeAndEncodeImage(item, 'image/png', undefined, false);
      return pdfDoc.embedPng(pngBytes);
    }

    // WebP: decode ke kanvas -> encode ke JPEG latar putih (hemat) atau PNG (asli)
    if (isCompact) {
      const jpegBytes = await rasterizeAndEncodeImage(item, 'image/jpeg', 0.75, true);
      return pdfDoc.embedJpg(jpegBytes);
    }

    const pngBytes = await rasterizeAndEncodeImage(item, 'image/png', undefined, false);
    return pdfDoc.embedPng(pngBytes);
  }

  async function runImageToPdf() {
    if (isBusy || items.length === 0 || lifecycle.disposed) {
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
      const pdfDoc = await PDFLib.PDFDocument.create();
      let addedPages = 0;

      for (let i = 0; i < items.length; i += 1) {
        const item = items[i];
        tracker.update(i, items.length, MICROCOPY.processingPage(i + 1, items.length));
        await tracker.breathe();

        try {
          const embedded = await embedSingleImage(pdfDoc, item);
          const layout = computeImagePageLayout(embedded.width, embedded.height, prefs);
          const page = pdfDoc.addPage([layout.pageWidth, layout.pageHeight]);

          page.drawImage(embedded, {
            x: layout.x,
            y: layout.y,
            width: layout.drawWidth,
            height: layout.drawHeight,
          });
          addedPages += 1;
        } catch (imgErr) {
          tracker.throwIfAborted();
          if (isOutOfMemoryError(imgErr)) {
            throw imgErr;
          }

          const shouldSkip = await promptSkipDecision(
            'Gambar gagal diproses',
            `${item.name} tidak dapat dimasukkan ke PDF. Lewati gambar ini dan lanjutkan sisanya?`
          );

          if (!shouldSkip) {
            throw ToolError.cancelled();
          }
          setHeaderWabulMood(rootEl, 'focus');
        }
      }

      if (addedPages === 0) {
        setProgressVisible(rootEl, false);
        setStepEnabled(rootEl, 3, false);
        showToolError(rootEl, 'Tidak ada gambar valid yang dapat dijadikan halaman PDF.');
        return;
      }

      tracker.update(items.length, items.length, 'Menyimpan berkas PDF...');
      await tracker.breathe();

      const pdfBytes = await pdfDoc.save();
      tracker.throwIfAborted();

      const outBlob = new Blob([pdfBytes], { type: 'application/pdf' });
      const rawName = (outputNameInput ? outputNameInput.value.trim() : '') || defaultName('gambar', new Date());
      const cleanFilename = sanitizeFilename(rawName, {
        fallback: defaultName('gambar', new Date()),
        extension: '.pdf',
      });

      const triggerDownload = () => {
        clearActiveDownload();
        activeDownload = triggerBlobDownload(outBlob, cleanFilename, {
          fallbackName: 'gambar',
          extension: '.pdf',
          lifecycle,
        });
      };

      triggerDownload();

      showResultCard(rootEl, {
        title: 'Selesai!',
        summary: `${cleanFilename} · ${addedPages} halaman · ${formatBytes(outBlob.size)}`,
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
            outputNameInput.value = defaultName('gambar', new Date());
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
          (err && err.message) || 'Terjadi kendala saat membuat PDF dari gambar. Coba lagi.'
        );
      }
    } finally {
      activeTracker = null;
      isBusy = false;
      syncUiState();
    }
  }

  // Interaksi pemilih chip opsi + simpan preferensi (hanya opsi, tanpa nama berkas)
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
        saveToolPrefs(TOOL_SLUG, prefs, Object.keys(DEFAULT_PREFS));
        clearActiveDownload();
        hideResultCard(rootEl);
        setStepEnabled(rootEl, 3, false);
        syncOptionChips();
        updateSamplePreview();
      });
    });
  });

  bindToolUiControls(rootEl, lifecycle, {
    onFilesSelected: (files) => {
      handleFilesSelected(files);
    },
  });

  if (submitBtn) {
    lifecycle.listen(submitBtn, 'click', () => {
      runImageToPdf();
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
