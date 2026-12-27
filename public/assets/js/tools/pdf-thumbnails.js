/**
 * Kolam perender thumbnail halaman PDF yang malas (IntersectionObserver) dengan batas
 * maksimal 2 render serentak, worker pdf.js same-origin, dan pembersihan kanvas/halaman segera.
 */

import { releaseCanvas } from './lifecycle.js';
import { loadPdfJs } from './loader.js';

/**
 * @param {{
 *   file: Blob,
 *   lifecycle: ReturnType<import('./lifecycle.js').createLifecycle>,
 *   targetWidth?: number,
 *   maxConcurrency?: number
 * }} options
 */
export function createLazyPdfThumbnailPool(options) {
  const {
    file,
    lifecycle,
    targetWidth = 160,
    maxConcurrency = 2,
  } = options;

  /** @type {Map<number, string>} */
  const thumbUrlCache = new Map();
  /** @type {Map<number, Set<(url: string) => void>>} */
  const waiters = new Map();
  /** @type {number[]} */
  const queue = [];
  const queuedSet = new Set();
  const activeSet = new Set();

  let activeWorkers = 0;
  let destroyed = false;
  let pdfDocPromise = null;
  let resolvedPdfDoc = null;

  /** @type {Map<Element, { pageNumber: number, callback: (url: string) => void }>} */
  const observedSlots = new Map();

  const observer = typeof IntersectionObserver === 'function'
    ? new IntersectionObserver(
        (entries) => {
          if (destroyed) {
            return;
          }
          for (const entry of entries) {
            if (!entry.isIntersecting) {
              continue;
            }
            const binding = observedSlots.get(entry.target);
            observer.unobserve(entry.target);
            observedSlots.delete(entry.target);
            if (binding) {
              requestThumbnail(binding.pageNumber, binding.callback);
            }
          }
        },
        { rootMargin: '220px 0px' }
      )
    : null;

  async function ensurePdfDoc() {
    if (destroyed || lifecycle.disposed) {
      throw new Error('Thumbnail pool sudah ditutup.');
    }
    if (!pdfDocPromise) {
      pdfDocPromise = (async () => {
        const pdfjs = await loadPdfJs();
        const buf = await file.arrayBuffer();
        if (destroyed || lifecycle.disposed) {
          throw new Error('Thumbnail pool sudah ditutup.');
        }
        const task = pdfjs.getDocument({
          data: new Uint8Array(buf),
          isEvalSupported: false,
        });
        const doc = await task.promise;
        if (destroyed || lifecycle.disposed) {
          await doc.destroy();
          throw new Error('Thumbnail pool sudah ditutup.');
        }
        resolvedPdfDoc = lifecycle.trackPdfDocument(doc);
        return resolvedPdfDoc;
      })();
    }
    return pdfDocPromise;
  }

  async function renderSinglePage(pageNumber) {
    let page = null;
    let canvas = null;

    try {
      const pdfDoc = await ensurePdfDoc();
      if (destroyed || lifecycle.disposed) {
        return null;
      }

      page = await pdfDoc.getPage(pageNumber);
      const baseViewport = page.getViewport({ scale: 1 });
      const safeBaseWidth = Math.max(1, baseViewport.width);
      const scale = targetWidth / safeBaseWidth;
      const viewport = page.getViewport({ scale });

      canvas = lifecycle.trackCanvas(document.createElement('canvas'));
      canvas.width = Math.max(1, Math.round(viewport.width));
      canvas.height = Math.max(1, Math.round(viewport.height));

      const ctx = canvas.getContext('2d', { alpha: false });
      if (!ctx) {
        return null;
      }

      ctx.fillStyle = '#ffffff';
      ctx.fillRect(0, 0, canvas.width, canvas.height);
      await page.render({ canvasContext: ctx, viewport }).promise;

      if (destroyed || lifecycle.disposed) {
        return null;
      }

      const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.85));
      if (!blob || destroyed || lifecycle.disposed) {
        return null;
      }

      const url = lifecycle.trackObjectUrl(URL.createObjectURL(blob));
      thumbUrlCache.set(pageNumber, url);
      return url;
    } catch (_err) {
      return null;
    } finally {
      if (page && typeof page.cleanup === 'function') {
        try {
          page.cleanup();
        } catch (_err) {
          // abaikan
        }
      }
      if (canvas) {
        lifecycle.untrackCanvas(canvas);
        releaseCanvas(canvas);
      }
    }
  }

  function pumpQueue() {
    if (destroyed || lifecycle.disposed) {
      return;
    }

    while (activeWorkers < maxConcurrency && queue.length > 0) {
      const pageNumber = queue.shift();
      queuedSet.delete(pageNumber);

      if (thumbUrlCache.has(pageNumber)) {
        const cachedUrl = thumbUrlCache.get(pageNumber);
        const cbs = waiters.get(pageNumber);
        waiters.delete(pageNumber);
        if (cbs && cachedUrl) {
          cbs.forEach((cb) => cb(cachedUrl));
        }
        continue;
      }

      // Bila tidak ada lagi slot kartu di layar yang menunggu halaman ini, lewati
      if (!waiters.has(pageNumber) || waiters.get(pageNumber).size === 0) {
        waiters.delete(pageNumber);
        continue;
      }

      activeWorkers += 1;
      activeSet.add(pageNumber);

      renderSinglePage(pageNumber)
        .then((url) => {
          const cbs = waiters.get(pageNumber);
          waiters.delete(pageNumber);
          if (url && cbs && !destroyed) {
            cbs.forEach((cb) => cb(url));
          }
        })
        .finally(() => {
          activeSet.delete(pageNumber);
          activeWorkers = Math.max(0, activeWorkers - 1);
          pumpQueue();
        });
    }
  }

  function requestThumbnail(pageNumber, callback) {
    if (destroyed || lifecycle.disposed || typeof callback !== 'function') {
      return;
    }

    if (thumbUrlCache.has(pageNumber)) {
      callback(thumbUrlCache.get(pageNumber));
      return;
    }

    if (!waiters.has(pageNumber)) {
      waiters.set(pageNumber, new Set());
    }
    waiters.get(pageNumber).add(callback);

    if (!queuedSet.has(pageNumber) && !activeSet.has(pageNumber)) {
      queuedSet.add(pageNumber);
      queue.push(pageNumber);
      pumpQueue();
    }
  }

  /**
   * Daftarkan elemen kartu halaman agar thumbnail-nya dirender saat mendekati viewport.
   *
   * @param {Element} slotEl
   * @param {number} pageNumber Nomor halaman asli 1-based
   * @param {(url: string) => void} callback
   */
  function observeSlot(slotEl, pageNumber, callback) {
    if (destroyed || !slotEl || typeof callback !== 'function') {
      return;
    }

    if (thumbUrlCache.has(pageNumber)) {
      callback(thumbUrlCache.get(pageNumber));
      return;
    }

    if (observer) {
      observedSlots.set(slotEl, { pageNumber, callback });
      observer.observe(slotEl);
    } else {
      requestThumbnail(pageNumber, callback);
    }
  }

  function resetObservations() {
    if (observer) {
      observer.disconnect();
    }
    observedSlots.clear();
    waiters.clear();
    queue.length = 0;
    queuedSet.clear();
  }

  async function destroy() {
    if (destroyed) {
      return;
    }
    destroyed = true;
    resetObservations();

    for (const url of thumbUrlCache.values()) {
      lifecycle.revokeObjectUrl(url);
    }
    thumbUrlCache.clear();

    if (resolvedPdfDoc) {
      const doc = resolvedPdfDoc;
      resolvedPdfDoc = null;
      await lifecycle.destroyPdfDocument(doc);
    }
  }

  lifecycle.onCleanup(() => {
    destroy();
  });

  return {
    getCachedUrl(pageNumber) {
      return thumbUrlCache.get(pageNumber) || null;
    },
    observeSlot,
    resetObservations,
    destroy,
  };
}
