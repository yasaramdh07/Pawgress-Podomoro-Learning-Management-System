/* ==========================================================================
   Pawgress PWA Install Card & Standalone Mode Helper
   Menangkap beforeinstallprompt, mendeteksi mode standalone, mengelola kartu
   "Pasang Pawgress" di Beranda (bisa ditutup 7 hari) & Profil, serta menjaga
   tautan luar situs agar terbuka di browser saat mode standalone.
   ========================================================================== */
(function () {
  'use strict';

  var Platform = window.PawgressPwaPlatform;
  if (!Platform) {
    return;
  }

  var DISMISS_KEY = 'pawgress_install_dismissed_until';
  var deferredPrompt = null;
  var installedInSession = false;

  function isStandaloneMode() {
    var mediaStandalone = Boolean(
      window.matchMedia && window.matchMedia('(display-mode: standalone)').matches
    );
    var iosStandalone = Boolean(
      window.navigator && window.navigator.standalone === true
    );
    return mediaStandalone || iosStandalone;
  }

  function readDismissedUntil() {
    try {
      return window.localStorage.getItem(DISMISS_KEY);
    } catch (_err) {
      return null;
    }
  }

  function saveDismissedUntil() {
    try {
      var until = Platform.computeDismissUntil(Date.now());
      window.localStorage.setItem(DISMISS_KEY, String(until));
    } catch (_err) {
      // Abaikan bila localStorage diblokir mode privat browser.
    }
  }

  function syncStandaloneClass() {
    var standalone = installedInSession || isStandaloneMode();
    document.documentElement.classList.toggle('is-standalone', standalone);
    return standalone;
  }

  function syncInstallCards() {
    var standalone = syncStandaloneClass();
    var info = Platform.detectPlatform(
      window.navigator ? window.navigator.userAgent : '',
      standalone,
      {
        maxTouchPoints:
          window.navigator && typeof window.navigator.maxTouchPoints === 'number'
            ? window.navigator.maxTouchPoints
            : 0,
      }
    );

    var dismissedActive = Platform.isDismissalActive(readDismissedUntil(), Date.now());
    var cards = document.querySelectorAll('[data-px-install-card]');

    cards.forEach(function (card) {
      var isDismissible = card.dataset.pxInstallDismissible === '1';
      var promptView = card.querySelector('[data-px-install-prompt-view]');
      var iosView = card.querySelector('[data-px-install-ios-view]');

      if (info.isInstalled || (isDismissible && dismissedActive)) {
        card.hidden = true;
        return;
      }

      if (info.needsManualInstructions) {
        if (promptView) {
          promptView.hidden = true;
        }
        if (iosView) {
          iosView.hidden = false;
        }
        card.hidden = false;
        return;
      }

      if (info.canPrompt && deferredPrompt !== null) {
        if (iosView) {
          iosView.hidden = true;
        }
        if (promptView) {
          promptView.hidden = false;
        }
        card.hidden = false;
        return;
      }

      card.hidden = true;
    });
  }

  function bindInstallCards() {
    document.querySelectorAll('[data-px-install-card]').forEach(function (card) {
      if (card.dataset.pxInstallBound === '1') {
        return;
      }
      card.dataset.pxInstallBound = '1';

      var triggerBtn = card.querySelector('[data-px-install-trigger]');
      if (triggerBtn) {
        triggerBtn.addEventListener('click', function () {
          if (!deferredPrompt) {
            syncInstallCards();
            return;
          }

          var promptEvent = deferredPrompt;
          deferredPrompt = null;
          triggerBtn.disabled = true;

          Promise.resolve(promptEvent.prompt())
            .then(function () {
              return promptEvent.userChoice ? promptEvent.userChoice : null;
            })
            .then(function (choice) {
              if (choice && choice.outcome === 'accepted') {
                installedInSession = true;
              }
            })
            .catch(function () {
              // Abaikan pembatalan dialog pemasangan oleh pengguna.
            })
            .finally(function () {
              triggerBtn.disabled = false;
              syncInstallCards();
            });
        });
      }

      card.querySelectorAll('[data-px-install-dismiss]').forEach(function (dismissBtn) {
        dismissBtn.addEventListener('click', function () {
          saveDismissedUntil();
          syncInstallCards();
        });
      });
    });
  }

  function guardStandaloneExternalLinks() {
    if (!isStandaloneMode()) {
      return;
    }

    document.querySelectorAll('a[href^="http://"], a[href^="https://"]').forEach(function (anchor) {
      try {
        var url = new URL(anchor.href, window.location.origin);
        if (url.origin !== window.location.origin) {
          anchor.setAttribute('target', '_blank');
          anchor.setAttribute('rel', 'noopener noreferrer');
          anchor.setAttribute('data-turbo', 'false');
        }
      } catch (_err) {
        // Abaikan URL tidak valid.
      }
    });
  }

  function handlePageInit() {
    bindInstallCards();
    syncInstallCards();
    guardStandaloneExternalLinks();
  }

  function handleBeforeCache() {
    document.querySelectorAll('[data-px-install-card]').forEach(function (card) {
      card.hidden = true;
      delete card.dataset.pxInstallBound;
    });
  }

  window.addEventListener('beforeinstallprompt', function (event) {
    event.preventDefault();
    deferredPrompt = event;
    syncInstallCards();
  });

  window.addEventListener('appinstalled', function () {
    deferredPrompt = null;
    installedInSession = true;
    syncInstallCards();
  });

  if (window.matchMedia) {
    var mql = window.matchMedia('(display-mode: standalone)');
    if (typeof mql.addEventListener === 'function') {
      mql.addEventListener('change', syncInstallCards);
    }
  }

  document.addEventListener('turbo:load', handlePageInit);
  document.addEventListener('turbo:before-cache', handleBeforeCache);

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', handlePageInit, { once: true });
  } else {
    handlePageInit();
  }
})();
