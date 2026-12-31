/* ==========================================================================
   Pawgress Service Worker Core (logika murni tanpa ketergantungan DOM/Cache API)
   Dipakai oleh public/sw.js lewat importScripts() dan diuji via node --test.
   ========================================================================== */
(function (root) {
  'use strict';

  var CACHE_PREFIX = 'pawgress-offline-';
  var CACHE_VERSION = 'v2';
  var CACHE_NAME = CACHE_PREFIX + CACHE_VERSION;
  var OFFLINE_URL = '/offline';
  var NOTIFICATION_ICON = '/assets/brand/icon-192.png';
  var NOTIFICATION_BADGE = '/assets/brand/badge-96.png';
  var GENERIC_PUSH_TITLE = 'Pawgress: ada pembaruan';
  var GENERIC_PUSH_BODY = 'Buka Pawgress untuk melihat pembaruan terbaru.';

  /**
   * Kembalikan daftar nama cache lama/lain yang wajib dihapus saat activate.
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

  /**
   * Validasi tautan notifikasi agar selalu mengarah ke jalur di dalam situs sendiri.
   * Tautan ke situs luar, protocol-relative "//", atau skema berbahaya diganti "/".
   *
   * @param {unknown} rawUrl
   * @param {string} [currentOrigin]
   * @returns {string}
   */
  function safeNotificationUrl(rawUrl, currentOrigin) {
    if (typeof rawUrl !== 'string') {
      return '/';
    }

    var trimmed = rawUrl.trim();
    if (trimmed === '' || /[\x00-\x1F\x7F]/.test(trimmed)) {
      return '/';
    }

    // Tolak protocol-relative URL ("//evil.com") dan backslash ("/\evil.com")
    if (trimmed.indexOf('//') === 0 || trimmed.indexOf('/\\') === 0) {
      return '/';
    }

    var baseOrigin =
      typeof currentOrigin === 'string' && /^https?:\/\//i.test(currentOrigin.trim())
        ? currentOrigin.trim()
        : 'https://pawgress.local';

    // Bila diawali satu "/", pastikan tetap di origin yang sama setelah resolusi URL
    if (trimmed.charAt(0) === '/') {
      try {
        var resolvedRel = new URL(trimmed, baseOrigin);
        var baseUrl = new URL(baseOrigin);
        if (resolvedRel.origin !== baseUrl.origin) {
          return '/';
        }
        return resolvedRel.pathname + resolvedRel.search + resolvedRel.hash;
      } catch (_err) {
        return '/';
      }
    }

    // Bila berupa URL penuh http(s), hanya izinkan bila origin persis sama dengan currentOrigin yang diberikan
    if (/^https?:\/\//i.test(trimmed)) {
      if (typeof currentOrigin !== 'string' || currentOrigin.trim() === '') {
        return '/';
      }
      try {
        var parsedAbs = new URL(trimmed);
        var allowedOrigin = new URL(currentOrigin.trim()).origin;
        if (parsedAbs.origin !== allowedOrigin) {
          return '/';
        }
        var path = parsedAbs.pathname + parsedAbs.search + parsedAbs.hash;
        return path || '/';
      } catch (_err2) {
        return '/';
      }
    }

    // Skema lain (javascript:, data:, vbscript:, mailto:, path tanpa "/") ditolak
    return '/';
  }

  /**
   * Urai payload push dengan aman dan susun argumen showNotification(title, options).
   * Bila payload kosong atau rusak, selalu mengembalikan notifikasi generik.
   *
   * @param {unknown} rawPayload
   * @param {string} [currentOrigin]
   * @returns {{
   *   title: string,
   *   options: {
   *     body: string,
   *     icon: string,
   *     badge: string,
   *     tag: string,
   *     data: { url: string, type: string }
   *   }
   * }}
   */
  function buildNotificationOptions(rawPayload, currentOrigin) {
    var fallback = {
      title: GENERIC_PUSH_TITLE,
      options: {
        body: GENERIC_PUSH_BODY,
        icon: NOTIFICATION_ICON,
        badge: NOTIFICATION_BADGE,
        tag: 'pawgress-generic',
        data: {
          url: '/',
          type: 'generic',
        },
      },
    };

    if (rawPayload === null || rawPayload === undefined || rawPayload === '') {
      return fallback;
    }

    var parsed = null;
    if (typeof rawPayload === 'string') {
      var trimmed = rawPayload.trim();
      if (trimmed === '') {
        return fallback;
      }
      try {
        parsed = JSON.parse(trimmed);
      } catch (_err) {
        return fallback;
      }
    } else if (typeof rawPayload === 'object' && !Array.isArray(rawPayload)) {
      parsed = rawPayload;
    } else {
      return fallback;
    }

    if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
      return fallback;
    }

    var title = typeof parsed.title === 'string' ? parsed.title.trim() : '';
    var body = typeof parsed.body === 'string' ? parsed.body.trim() : '';

    if (title === '' && body === '') {
      return fallback;
    }

    if (title === '') {
      title = 'Pawgress';
    }

    var tag =
      typeof parsed.tag === 'string' && parsed.tag.trim() !== ''
        ? parsed.tag.trim().slice(0, 64)
        : 'pawgress-update';

    var type =
      typeof parsed.type === 'string' && parsed.type.trim() !== ''
        ? parsed.type.trim().slice(0, 40)
        : 'general';

    return {
      title: title.slice(0, 120),
      options: {
        body: body.slice(0, 200),
        icon: NOTIFICATION_ICON,
        badge: NOTIFICATION_BADGE,
        tag: tag,
        data: {
          url: safeNotificationUrl(parsed.url, currentOrigin),
          type: type,
        },
      },
    };
  }

  var api = {
    CACHE_PREFIX: CACHE_PREFIX,
    CACHE_VERSION: CACHE_VERSION,
    CACHE_NAME: CACHE_NAME,
    OFFLINE_URL: OFFLINE_URL,
    NOTIFICATION_ICON: NOTIFICATION_ICON,
    NOTIFICATION_BADGE: NOTIFICATION_BADGE,
    GENERIC_PUSH_TITLE: GENERIC_PUSH_TITLE,
    GENERIC_PUSH_BODY: GENERIC_PUSH_BODY,
    getStaleCacheNames: getStaleCacheNames,
    isNavigationGetRequest: isNavigationGetRequest,
    safeNotificationUrl: safeNotificationUrl,
    buildNotificationOptions: buildNotificationOptions,
  };

  if (root) {
    root.PawgressSwCore = api;
  }

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = api;
  }
})(typeof self !== 'undefined' ? self : globalThis);
