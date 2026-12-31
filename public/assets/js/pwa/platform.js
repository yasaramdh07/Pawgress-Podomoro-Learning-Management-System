/* ==========================================================================
   Pawgress PWA Platform, Install & Push Capability Logic (murni, tanpa DOM)
   Dipakai di browser lewat window.PawgressPwaPlatform dan diuji node --test.
   ========================================================================== */
(function (root) {
  'use strict';

  var DISMISS_DAYS = 7;
  var DISMISS_DURATION_MS = DISMISS_DAYS * 24 * 60 * 60 * 1000;

  /**
   * Deteksi platform perangkat dan kemampuan pemasangan PWA dari user-agent.
   *
   * @param {string|null|undefined} userAgent
   * @param {boolean} [isStandalone=false]
   * @param {{ maxTouchPoints?: number }} [options]
   * @returns {{
   *   platform: 'android'|'desktop'|'ios'|'unknown',
   *   canPrompt: boolean,
   *   needsManualInstructions: boolean,
   *   isInstalled: boolean
   * }}
   */
  function detectPlatform(userAgent, isStandalone, options) {
    var ua = typeof userAgent === 'string' ? userAgent.trim() : '';
    var installed = Boolean(isStandalone);
    var maxTouchPoints =
      options && typeof options.maxTouchPoints === 'number' ? options.maxTouchPoints : 0;

    var isIpadDesktopUa = /\bMacintosh\b/i.test(ua) && maxTouchPoints > 1;
    var isIos = /\b(iPhone|iPad|iPod)\b/i.test(ua) || isIpadDesktopUa;
    var isAndroid = !isIos && /\bAndroid\b/i.test(ua);
    var isDesktop =
      !isIos &&
      !isAndroid &&
      /\b(Windows NT|Macintosh|Mac OS X|X11|CrOS|Linux)\b/i.test(ua);

    var platform = 'unknown';
    if (isIos) {
      platform = 'ios';
    } else if (isAndroid) {
      platform = 'android';
    } else if (isDesktop) {
      platform = 'desktop';
    }

    if (installed) {
      return {
        platform: platform,
        canPrompt: false,
        needsManualInstructions: false,
        isInstalled: true,
      };
    }

    if (platform === 'ios') {
      var isIosSafari =
        /\bSafari\b/i.test(ua) &&
        !/\b(CriOS|FxiOS|EdgiOS|OPiOS|DuckDuckGo)\b/i.test(ua);

      return {
        platform: 'ios',
        canPrompt: false,
        needsManualInstructions: isIosSafari,
        isInstalled: false,
      };
    }

    if (platform === 'android' || platform === 'desktop') {
      var isFirefox = /\b(Firefox|FxiOS)\b/i.test(ua);
      var isChromiumFamily =
        !isFirefox &&
        /\b(Chrome|Chromium|Edg|OPR|SamsungBrowser)\//i.test(ua);

      return {
        platform: platform,
        canPrompt: isChromiumFamily,
        needsManualInstructions: false,
        isInstalled: false,
      };
    }

    return {
      platform: 'unknown',
      canPrompt: false,
      needsManualInstructions: false,
      isInstalled: false,
    };
  }

  /**
   * Deteksi dukungan Web Push dan status perangkat ini secara murni.
   *
   * @param {{
   *   userAgent?: string,
   *   isStandalone?: boolean,
   *   maxTouchPoints?: number,
   *   isSecureContext?: boolean,
   *   hasServiceWorker?: boolean,
   *   hasPushManager?: boolean,
   *   hasNotification?: boolean,
   *   permission?: 'default'|'granted'|'denied'|string,
   *   hasActiveSubscription?: boolean
   * }} env
   * @returns {{
   *   supported: boolean,
   *   needsInstallFirst: boolean,
   *   platform: 'android'|'desktop'|'ios'|'unknown',
   *   status: 'active'|'inactive'|'blocked'|'needs_install'|'unsupported'
   * }}
   */
  function detectPushSupport(env) {
    var cfg = env && typeof env === 'object' ? env : {};
    var platformInfo = detectPlatform(cfg.userAgent || '', Boolean(cfg.isStandalone), {
      maxTouchPoints: typeof cfg.maxTouchPoints === 'number' ? cfg.maxTouchPoints : 0,
    });

    // Di iPhone / iPad, Web Push hanya tersedia bila aplikasi dibuka dari Layar Utama (standalone)
    if (platformInfo.platform === 'ios' && !platformInfo.isInstalled) {
      return {
        supported: false,
        needsInstallFirst: true,
        platform: 'ios',
        status: 'needs_install',
      };
    }

    var apiSupported = Boolean(
      cfg.isSecureContext &&
      cfg.hasServiceWorker &&
      cfg.hasPushManager &&
      cfg.hasNotification
    );

    if (!apiSupported) {
      return {
        supported: false,
        needsInstallFirst: false,
        platform: platformInfo.platform,
        status: 'unsupported',
      };
    }

    if (cfg.permission === 'denied') {
      return {
        supported: true,
        needsInstallFirst: false,
        platform: platformInfo.platform,
        status: 'blocked',
      };
    }

    if (cfg.permission === 'granted' && Boolean(cfg.hasActiveSubscription)) {
      return {
        supported: true,
        needsInstallFirst: false,
        platform: platformInfo.platform,
        status: 'active',
      };
    }

    return {
      supported: true,
      needsInstallFirst: false,
      platform: platformInfo.platform,
      status: 'inactive',
    };
  }

  /**
   * Ubah kunci publik VAPID format base64url menjadi Uint8Array untuk pushManager.subscribe().
   *
   * @param {string} base64UrlString
   * @returns {Uint8Array}
   */
  function urlBase64ToUint8Array(base64UrlString) {
    var trimmed = typeof base64UrlString === 'string' ? base64UrlString.trim() : '';
    if (trimmed === '') {
      return new Uint8Array(0);
    }

    var padding = '='.repeat((4 - (trimmed.length % 4)) % 4);
    var base64 = (trimmed + padding).replace(/-/g, '+').replace(/_/g, '/');

    var rawData;
    if (typeof atob === 'function') {
      rawData = atob(base64);
    } else if (typeof Buffer !== 'undefined') {
      rawData = Buffer.from(base64, 'base64').toString('binary');
    } else {
      return new Uint8Array(0);
    }

    var outputArray = new Uint8Array(rawData.length);
    for (var i = 0; i < rawData.length; i += 1) {
      outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
  }

  function computeDismissUntil(nowMs) {
    var base = typeof nowMs === 'number' && Number.isFinite(nowMs) ? nowMs : Date.now();
    return base + DISMISS_DURATION_MS;
  }

  function isDismissalActive(storedValue, nowMs) {
    if (storedValue === null || storedValue === undefined || storedValue === '') {
      return false;
    }
    var until = Number(storedValue);
    if (!Number.isFinite(until) || until <= 0) {
      return false;
    }
    var current = typeof nowMs === 'number' && Number.isFinite(nowMs) ? nowMs : Date.now();
    return current < until;
  }

  var api = {
    DISMISS_DAYS: DISMISS_DAYS,
    DISMISS_DURATION_MS: DISMISS_DURATION_MS,
    detectPlatform: detectPlatform,
    detectPushSupport: detectPushSupport,
    urlBase64ToUint8Array: urlBase64ToUint8Array,
    computeDismissUntil: computeDismissUntil,
    isDismissalActive: isDismissalActive,
  };

  if (root) {
    root.PawgressPwaPlatform = api;
  }

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = api;
  }
})(typeof window !== 'undefined' ? window : globalThis);
