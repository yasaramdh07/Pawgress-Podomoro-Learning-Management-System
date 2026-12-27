/**
 * Pengelola siklus hidup & pembersihan sumber daya halaman Alat untuk Turbo Drive.
 * Menjalankan seluruh pembersih pada turbo:before-cache (batalkan proses, lepas listener,
 * revoke object URL, kecilkan kanvas ke 0x0, tutup ImageBitmap, hancurkan dokumen pdf.js).
 */

/**
 * Kecilkan kanvas menjadi 0x0 agar memori bitmap GPU/browser segera dilepas.
 *
 * @param {HTMLCanvasElement|OffscreenCanvas|null|undefined} canvas
 */
export function releaseCanvas(canvas) {
  if (!canvas) {
    return;
  }
  try {
    canvas.width = 0;
    canvas.height = 0;
  } catch (_err) {
    // abaikan
  }
}

export function createLifecycle() {
  const cleanups = [];
  const objectUrls = new Set();
  const canvases = new Set();
  const bitmaps = new Set();
  const pdfDocs = new Set();
  const trackers = new Set();
  let disposed = false;

  function onCleanup(fn) {
    if (typeof fn === 'function') {
      cleanups.push(fn);
    }
    return fn;
  }

  function listen(target, eventName, handler, options) {
    if (!target || typeof target.addEventListener !== 'function') {
      return () => {};
    }
    target.addEventListener(eventName, handler, options);
    const off = () => {
      try {
        target.removeEventListener(eventName, handler, options);
      } catch (_err) {
        // abaikan
      }
    };
    cleanups.push(off);
    return off;
  }

  function trackObjectUrl(url) {
    if (url && typeof url === 'string') {
      objectUrls.add(url);
    }
    return url;
  }

  function revokeObjectUrl(url) {
    if (!url) {
      return;
    }
    objectUrls.delete(url);
    try {
      if (typeof URL !== 'undefined' && typeof URL.revokeObjectURL === 'function') {
        URL.revokeObjectURL(url);
      }
    } catch (_err) {
      // abaikan
    }
  }

  function revokeAllObjectUrls() {
    for (const url of Array.from(objectUrls)) {
      revokeObjectUrl(url);
    }
  }

  function trackCanvas(canvas) {
    if (canvas) {
      canvases.add(canvas);
    }
    return canvas;
  }

  function untrackCanvas(canvas) {
    if (canvas) {
      canvases.delete(canvas);
      releaseCanvas(canvas);
    }
  }

  function trackBitmap(bitmap) {
    if (bitmap) {
      bitmaps.add(bitmap);
    }
    return bitmap;
  }

  function closeBitmap(bitmap) {
    if (!bitmap) {
      return;
    }
    bitmaps.delete(bitmap);
    try {
      if (typeof bitmap.close === 'function') {
        bitmap.close();
      }
    } catch (_err) {
      // abaikan
    }
  }

  function trackPdfDocument(pdfDoc) {
    if (pdfDoc) {
      pdfDocs.add(pdfDoc);
    }
    return pdfDoc;
  }

  async function destroyPdfDocument(pdfDoc) {
    if (!pdfDoc) {
      return;
    }
    pdfDocs.delete(pdfDoc);
    try {
      if (typeof pdfDoc.cleanup === 'function') {
        await pdfDoc.cleanup();
      }
    } catch (_err) {
      // abaikan
    }
    try {
      if (typeof pdfDoc.destroy === 'function') {
        await pdfDoc.destroy();
      }
    } catch (_err) {
      // abaikan
    }
  }

  function trackProgress(tracker) {
    if (tracker) {
      trackers.add(tracker);
    }
    return tracker;
  }

  function dispose() {
    if (disposed) {
      return;
    }
    disposed = true;

    for (const tracker of Array.from(trackers)) {
      try {
        tracker.cancel();
      } catch (_err) {
        // abaikan
      }
    }
    trackers.clear();

    for (let i = cleanups.length - 1; i >= 0; i -= 1) {
      try {
        cleanups[i]();
      } catch (_err) {
        // abaikan
      }
    }
    cleanups.length = 0;

    revokeAllObjectUrls();

    for (const bmp of Array.from(bitmaps)) {
      closeBitmap(bmp);
    }
    bitmaps.clear();

    for (const canvas of Array.from(canvases)) {
      releaseCanvas(canvas);
    }
    canvases.clear();

    for (const doc of Array.from(pdfDocs)) {
      destroyPdfDocument(doc);
    }
    pdfDocs.clear();
  }

  if (typeof document !== 'undefined') {
    const handleBeforeCache = () => {
      dispose();
    };
    document.addEventListener('turbo:before-cache', handleBeforeCache, { once: true });
    cleanups.push(() => {
      document.removeEventListener('turbo:before-cache', handleBeforeCache);
    });
  }

  return {
    get disposed() {
      return disposed;
    },
    onCleanup,
    listen,
    trackObjectUrl,
    revokeObjectUrl,
    revokeAllObjectUrls,
    trackCanvas,
    untrackCanvas,
    trackBitmap,
    closeBitmap,
    trackPdfDocument,
    destroyPdfDocument,
    trackProgress,
    dispose,
  };
}
