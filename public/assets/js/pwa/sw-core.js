/* ==========================================================================
   Pawgress Service Worker Core (logika murni tanpa ketergantungan DOM/Cache API)
   Dipakai oleh public/sw.js lewat importScripts() dan diuji via node --test.
   ========================================================================== */
(function (root) {
  'use strict';

  var CACHE_PREFIX = 'pawgress-offline-';
  var CACHE_VERSION = 'v1';
  var CACHE_NAME = CACHE_PREFIX + CACHE_VERSION;
  var OFFLINE_URL = '/offline';

  /**
   * Kembalikan daftar nama cache lama/lain yang wajib dihapus saat activate.
   * Hanya mempertahankan satu cache aktif (activeCacheName).
   *
   * @param {string[]} cacheNames
   * @param {string} [activeCacheName]
   * @returns {string[]}
   */
  function getStaleCacheNames(cacheNames, activeCacheName) {
    if (!Array.isArray(cacheNames)) {
      return [];
    }
    var keep = typeof activeCacheName === 'string' && activeCacheName.length > 0
      ? activeCacheName
      : CACHE_NAME;

    var stale = [];
    for (var i = 0; i < cacheNames.length; i += 1) {
      var name = cacheNames[i];
      if (typeof name === 'string' && name.length > 0 && name !== keep) {
        stale.push(name);
      }
    }
    return stale;
  }

  /**
   * Periksa apakah request adalah navigasi halaman GET yang boleh ditangani SW.
   *
   * @param {{ mode?: string, method?: string }|null|undefined} requestLike
   * @returns {boolean}
   */
  function isNavigationGetRequest(requestLike) {
    if (!requestLike || typeof requestLike !== 'object') {
      return false;
    }
    var method = typeof requestLike.method === 'string'
      ? requestLike.method.toUpperCase()
      : 'GET';

    return requestLike.mode === 'navigate' && method === 'GET';
  }

  var api = {
    CACHE_PREFIX: CACHE_PREFIX,
    CACHE_VERSION: CACHE_VERSION,
    CACHE_NAME: CACHE_NAME,
    OFFLINE_URL: OFFLINE_URL,
    getStaleCacheNames: getStaleCacheNames,
    isNavigationGetRequest: isNavigationGetRequest,
  };

  if (root) {
    root.PawgressSwCore = api;
  }

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = api;
  }
})(typeof self !== 'undefined' ? self : globalThis);
