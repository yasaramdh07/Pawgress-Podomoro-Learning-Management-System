/* ==========================================================================
   Pawgress PWA Platform & Install Logic (murni, tanpa akses DOM)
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
   * Hitung batas waktu penyembunyian kartu pasang (7 hari ke depan).
   *
   * @param {number} [nowMs]
   * @returns {number}
   */
  function computeDismissUntil(nowMs) {
    var base = typeof nowMs === 'number' && Number.isFinite(nowMs) ? nowMs : Date.now();
    return base + DISMISS_DURATION_MS;
  }

  /**
   * Periksa apakah kartu pasang yang bisa ditutup masih dalam masa sembunyi.
   *
   * @param {string|number|null|undefined} storedValue
   * @param {number} [nowMs]
   * @returns {boolean}
   */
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
