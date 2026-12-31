/* ==========================================================================
   Pawgress Service Worker Registration
   Mendaftarkan /sw.js (scope "/") setelah load pada konteks aman,
   tanpa auto-reload halaman saat ada pembaruan service worker.
   ========================================================================== */
(function () {
  'use strict';

  if (typeof window === 'undefined' || !window.isSecureContext) {
    return;
  }

  if (!('serviceWorker' in navigator)) {
    return;
  }

  function registerServiceWorker() {
    navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {
      // Gagal registrasi SW tidak boleh mengganggu jalannya aplikasi utama.
    });
  }

  if (document.readyState === 'complete') {
    registerServiceWorker();
  } else {
    window.addEventListener('load', registerServiceWorker, { once: true });
  }
})();
