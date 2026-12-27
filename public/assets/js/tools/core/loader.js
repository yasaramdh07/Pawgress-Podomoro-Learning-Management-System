/**
 * Pemuat malas (lazy-loader) satu kali untuk pustaka vendor lokal fitur Alat.
 * Seluruh berkas di-host sendiri di /assets/vendor/ (same-origin, tanpa CDN pihak ketiga).
 */

export const VENDOR_PATHS = Object.freeze({
  pdfLib: '/assets/vendor/pdf-lib-1.17.1/pdf-lib.min.js',
  pdfJs: '/assets/vendor/pdfjs-6.5.438/pdf.min.mjs',
  pdfJsWorker: '/assets/vendor/pdfjs-6.5.438/pdf.worker.min.mjs',
  jsZip: '/assets/vendor/jszip-3.10.2/jszip.min.js',
});

const scriptPromises = new Map();
let pdfJsPromise = null;

function loadClassicScriptOnce(src, globalGetter) {
  if (typeof window === 'undefined' || typeof document === 'undefined') {
    return Promise.reject(new Error('Pemuat skrip membutuhkan lingkungan browser.'));
  }

  const existingGlobal = globalGetter();
  if (existingGlobal) {
    return Promise.resolve(existingGlobal);
  }

  if (scriptPromises.has(src)) {
    return scriptPromises.get(src);
  }

  const promise = new Promise((resolve, reject) => {
    const existingTag = document.querySelector(`script[data-px-vendor-src="${src}"]`);
    if (existingTag && existingGlobal) {
      resolve(existingGlobal);
      return;
    }

    const script = document.createElement('script');
    script.src = src;
    script.async = true;
    script.dataset.pxVendorSrc = src;

    script.addEventListener('load', () => {
      const loaded = globalGetter();
      if (loaded) {
        resolve(loaded);
      } else {
        scriptPromises.delete(src);
        reject(new Error(`Pustaka ${src} selesai dimuat tetapi objek global tidak ditemukan.`));
      }
    });

    script.addEventListener('error', () => {
      scriptPromises.delete(src);
      script.remove();
      reject(new Error(`Gagal memuat pustaka lokal ${src}.`));
    });

    document.head.appendChild(script);
  });

  scriptPromises.set(src, promise);
  return promise;
}

/**
 * Muat pdf-lib (UMD minified) sekali saja.
 * @returns {Promise<any>}
 */
export function loadPdfLib() {
  return loadClassicScriptOnce(VENDOR_PATHS.pdfLib, () => window.PDFLib || null);
}

/**
 * Muat JSZip (minified) sekali saja.
 * @returns {Promise<any>}
 */
export function loadJsZip() {
  return loadClassicScriptOnce(VENDOR_PATHS.jsZip, () => window.JSZip || null);
}

/**
 * Muat pdf.js (legacy minified ES module) sekali saja dengan worker same-origin.
 * @returns {Promise<any>}
 */
export function loadPdfJs() {
  if (pdfJsPromise) {
    return pdfJsPromise;
  }

  pdfJsPromise = import(VENDOR_PATHS.pdfJs)
    .then((mod) => {
      if (mod && mod.GlobalWorkerOptions) {
        mod.GlobalWorkerOptions.workerSrc = VENDOR_PATHS.pdfJsWorker;
      }
      return mod;
    })
    .catch((err) => {
      pdfJsPromise = null;
      throw err;
    });

  return pdfJsPromise;
}
