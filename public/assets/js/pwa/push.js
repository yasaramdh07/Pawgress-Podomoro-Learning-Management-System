/* ==========================================================================
   Pawgress Web Push Client & Settings Page Controller
   Mengelola izin notifikasi (hanya setelah dialog penjelasan Wabul),
   langganan PushManager, uji kirim, pencocokan "Perangkat ini", auto-save
   pengaturan notifikasi, dan banner ajakan di Beranda.
   ========================================================================== */
(function () {
  'use strict';

  var Platform = window.PawgressPwaPlatform;
  if (!Platform) {
    return;
  }

  var BANNER_DISMISS_KEY = 'pawgress_push_banner_dismissed_until';

  var STATUS_META = {
    active: { className: 'px-status-chip--mint', text: 'Aktif di perangkat ini' },
    inactive: { className: 'px-status-chip--lav', text: 'Belum diaktifkan' },
    blocked: { className: 'px-status-chip--coral', text: 'Diblokir di browser' },
    needs_install: { className: 'px-status-chip--gold', text: 'Pasang ke Layar Utama dulu' },
    unsupported: { className: 'px-status-chip--dim', text: 'Browser ini belum mendukung notifikasi' },
  };

  var settingsAutoSaveTimer = null;
  var activeContext = null;

  function csrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
  }

  function isStandaloneMode() {
    var mediaStandalone = Boolean(
      window.matchMedia && window.matchMedia('(display-mode: standalone)').matches
    );
    var iosStandalone = Boolean(
      window.navigator && window.navigator.standalone === true
    );
    return mediaStandalone || iosStandalone;
  }

  async function sha256Hex(text) {
    if (!window.crypto || !window.crypto.subtle || typeof TextEncoder === 'undefined') {
      return '';
    }
    var bytes = new TextEncoder().encode(String(text).trim());
    var digest = await window.crypto.subtle.digest('SHA-256', bytes);
    var arr = Array.from(new Uint8Array(digest));
    return arr
      .map(function (b) {
        return b.toString(16).padStart(2, '0');
      })
      .join('');
  }

  async function getServiceWorkerRegistration() {
    if (!window.isSecureContext || !('serviceWorker' in navigator)) {
      return null;
    }
    try {
      var existing = await navigator.serviceWorker.getRegistration('/');
      if (existing) {
        return existing;
      }
      await navigator.serviceWorker.register('/sw.js', { scope: '/' });
      return await navigator.serviceWorker.ready;
    } catch (_err) {
      return null;
    }
  }

  async function getCurrentBrowserSubscription() {
    var reg = await getServiceWorkerRegistration();
    if (!reg || !reg.pushManager) {
      return null;
    }
    try {
      return await reg.pushManager.getSubscription();
    } catch (_err) {
      return null;
    }
  }

  function showToast(message, variant) {
    var stack = document.querySelector('.px-toast-stack');
    if (!stack || !message) {
      return;
    }

    var el = document.createElement('div');
    el.className = 'px-toast' + (variant === 'danger' ? ' px-toast--danger' : '');
    el.setAttribute('role', 'status');

    var body = document.createElement('div');
    body.className = 'px-toast__body';
    body.textContent = message;

    var closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'px-toast__close';
    closeBtn.setAttribute('aria-label', 'Tutup pemberitahuan');
    closeBtn.textContent = '×';
    closeBtn.addEventListener('click', function () {
      el.remove();
    });

    el.appendChild(body);
    el.appendChild(closeBtn);
    stack.appendChild(el);

    window.setTimeout(function () {
      if (el.parentNode) {
        el.remove();
      }
    }, 4000);
  }

  function openExplainModal(triggerEl) {
    var modal = document.getElementById('px-push-explain-modal');
    if (!modal) {
      return;
    }
    if (triggerEl && triggerEl.id) {
      modal.dataset.pxReturnFocus = triggerEl.id;
    }
    modal.hidden = false;
    var focusBtn = modal.querySelector('[data-px-push-confirm]') || modal.querySelector('button');
    if (focusBtn) {
      focusBtn.focus();
    }
  }

  function closeExplainModal() {
    var modal = document.getElementById('px-push-explain-modal');
    if (!modal) {
      return;
    }
    modal.hidden = true;
  }

  function updateStatusChip(root, status) {
    var chip = root.querySelector('[data-px-status-chip]');
    var meta = STATUS_META[status] || STATUS_META.inactive;
    if (chip) {
      chip.dataset.pxStatus = status;
      Object.keys(STATUS_META).forEach(function (key) {
        chip.classList.remove(STATUS_META[key].className);
      });
      chip.classList.add(meta.className);

      var textEl = chip.querySelector('[data-px-status-text]');
      if (textEl) {
        textEl.textContent = meta.text;
      }

      chip.querySelectorAll('[data-px-status-icon]').forEach(function (iconWrap) {
        iconWrap.hidden = iconWrap.getAttribute('data-px-status-icon') !== status;
      });
    }

    root.querySelectorAll('[data-px-push-actions]').forEach(function (panel) {
      panel.hidden = panel.getAttribute('data-px-push-actions') !== status;
    });
  }

  function setFeedback(root, message, isError) {
    if (!root) {
      return;
    }
    var box = root.querySelector('[data-px-push-feedback]');
    if (!box) {
      return;
    }
    if (!message) {
      box.hidden = true;
      box.textContent = '';
      box.classList.remove('is-error');
      return;
    }
    box.textContent = message;
    box.classList.toggle('is-error', Boolean(isError));
    box.hidden = false;
  }

  function parseDevicesList(root) {
    if (!root || !root.dataset.devices) {
      return [];
    }
    try {
      var parsed = JSON.parse(root.dataset.devices);
      return Array.isArray(parsed) ? parsed : [];
    } catch (_err) {
      return [];
    }
  }

  function highlightCurrentDeviceRow(root, endpointHash) {
    if (!root) {
      return null;
    }
    var matchedDevice = null;
    var devices = parseDevicesList(root);
    devices.forEach(function (dev) {
      if (endpointHash && dev.endpoint_hash === endpointHash) {
        matchedDevice = dev;
      }
    });

    root.querySelectorAll('[data-px-device-row]').forEach(function (row) {
      var badge = row.querySelector('[data-px-current-device-badge]');
      var isMatch = Boolean(endpointHash && row.dataset.endpointHash === endpointHash);
      if (badge) {
        badge.hidden = !isMatch;
      }
    });

    return matchedDevice;
  }

  function computeCurrentSupport(hasActiveSubscription) {
    return Platform.detectPushSupport({
      userAgent: window.navigator ? window.navigator.userAgent : '',
      isStandalone: isStandaloneMode(),
      maxTouchPoints:
        window.navigator && typeof window.navigator.maxTouchPoints === 'number'
          ? window.navigator.maxTouchPoints
          : 0,
      isSecureContext: Boolean(window.isSecureContext),
      hasServiceWorker: 'serviceWorker' in navigator,
      hasPushManager: 'PushManager' in window,
      hasNotification: 'Notification' in window,
      permission: 'Notification' in window ? Notification.permission : 'default',
      hasActiveSubscription: Boolean(hasActiveSubscription),
    });
  }

  async function refreshSettingsState(root) {
    var devices = parseDevicesList(root);
    var browserSub = await getCurrentBrowserSubscription();
    var endpointHash = browserSub ? await sha256Hex(browserSub.endpoint) : '';
    var matchedServerDevice = highlightCurrentDeviceRow(root, endpointHash);

    // Dianggap aktif hanya bila langganan browser masih terdaftar di daftar perangkat server
    var isActiveOnServer = Boolean(
      browserSub && (devices.length === 0 ? false : matchedServerDevice !== null)
    );

    var support = computeCurrentSupport(isActiveOnServer);
    updateStatusChip(root, support.status);

    return {
      browserSub: browserSub,
      endpointHash: endpointHash,
      matchedServerDevice: matchedServerDevice,
      support: support,
    };
  }

  async function performSubscribeFlow(config) {
    var vapidPublicKey = (config.vapidPublicKey || '').trim();
    var subscribeUrl = config.subscribeUrl || '';
    var feedbackRoot = config.feedbackRoot || null;

    if (!vapidPublicKey || !subscribeUrl) {
      var missingMsg = 'Kunci VAPID belum diisi di server.';
      setFeedback(feedbackRoot, missingMsg, true);
      showToast(missingMsg, 'danger');
      return false;
    }

    if (!('Notification' in window)) {
      return false;
    }

    var permission = await Notification.requestPermission();
    if (permission !== 'granted') {
      if (feedbackRoot) {
        await refreshSettingsState(feedbackRoot);
      }
      syncHomeBanner();
      return false;
    }

    var reg = await getServiceWorkerRegistration();
    if (!reg || !reg.pushManager) {
      var swMsg = 'Service worker belum siap di browser ini. Muat ulang halaman lalu coba lagi.';
      setFeedback(feedbackRoot, swMsg, true);
      showToast(swMsg, 'danger');
      return false;
    }

    var sub = null;
    try {
      sub = await reg.pushManager.getSubscription();
      if (!sub) {
        sub = await reg.pushManager.subscribe({
          userVisibleOnly: true,
          applicationServerKey: Platform.urlBase64ToUint8Array(vapidPublicKey),
        });
      }
    } catch (_err) {
      var subErrMsg = 'Gagal membuat langganan push di browser ini.';
      setFeedback(feedbackRoot, subErrMsg, true);
      showToast(subErrMsg, 'danger');
      return false;
    }

    var subJson = sub.toJSON();
    var encoding =
      window.PushManager &&
      Array.isArray(window.PushManager.supportedContentEncodings) &&
      window.PushManager.supportedContentEncodings.length > 0
        ? window.PushManager.supportedContentEncodings[0]
        : 'aes128gcm';

    try {
      var response = await fetch(subscribeUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': csrfToken(),
        },
        credentials: 'same-origin',
        body: JSON.stringify({
          endpoint: sub.endpoint,
          keys: subJson.keys || {},
          content_encoding: encoding,
        }),
      });

      var data = await response.json().catch(function () {
        return {};
      });

      if (!response.ok) {
        // Batalkan langganan lokal bila ditolak server (mis. batas 10 perangkat)
        try {
          await sub.unsubscribe();
        } catch (_uErr) {
          // Abaikan.
        }
        var errMsg = data.message || 'Gagal menyimpan langganan perangkat.';
        setFeedback(feedbackRoot, errMsg, true);
        showToast(errMsg, 'danger');
        return false;
      }

      var okMsg = data.message || 'Notifikasi aktif di perangkat ini.';
      showToast(okMsg, 'success');
      setFeedback(feedbackRoot, okMsg, false);
      syncHomeBanner();

      if (feedbackRoot) {
        if (window.Turbo && typeof window.Turbo.visit === 'function') {
          window.Turbo.visit(window.location.href, { action: 'replace' });
        } else {
          window.location.reload();
        }
      }

      return true;
    } catch (_netErr) {
      var netMsg = 'Koneksi terputus saat mengaktifkan notifikasi. Coba lagi.';
      setFeedback(feedbackRoot, netMsg, true);
      showToast(netMsg, 'danger');
      return false;
    }
  }

  async function performUnsubscribeFlow(root) {
    var state = await refreshSettingsState(root);
    var deleteUrl = state.matchedServerDevice ? state.matchedServerDevice.delete_url : null;

    if (deleteUrl) {
      try {
        await fetch(deleteUrl, {
          method: 'DELETE',
          headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
          },
          credentials: 'same-origin',
        });
      } catch (_err) {
        // Tetap lanjutkan unsubscribe lokal agar browser bersih.
      }
    }

    if (state.browserSub) {
      try {
        await state.browserSub.unsubscribe();
      } catch (_err2) {
        // Abaikan.
      }
    }

    showToast('Notifikasi dimatikan di perangkat ini.', 'success');

    if (window.Turbo && typeof window.Turbo.visit === 'function') {
      window.Turbo.visit(window.location.href, { action: 'replace' });
    } else {
      window.location.reload();
    }
  }

  async function performTestPush(root) {
    var testUrl = root.dataset.testUrl || '';
    var browserSub = await getCurrentBrowserSubscription();

    if (!testUrl || !browserSub) {
      var noSubMsg = 'Notifikasi uji gagal dikirim. Coba aktifkan ulang di perangkat ini.';
      setFeedback(root, noSubMsg, true);
      showToast(noSubMsg, 'danger');
      await refreshSettingsState(root);
      return;
    }

    try {
      var response = await fetch(testUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': csrfToken(),
        },
        credentials: 'same-origin',
        body: JSON.stringify({
          endpoint: browserSub.endpoint,
        }),
      });

      var data = await response.json().catch(function () {
        return {};
      });

      if (!response.ok) {
        if (data.expired) {
          try {
            await browserSub.unsubscribe();
          } catch (_err) {
            // Abaikan.
          }
          await refreshSettingsState(root);
        }
        var failMsg = data.message || 'Notifikasi uji gagal dikirim. Coba aktifkan ulang di perangkat ini.';
        setFeedback(root, failMsg, true);
        showToast(failMsg, 'danger');
        return;
      }

      var sentMsg = data.message || 'Notifikasi uji dikirim. Cek HP kamu.';
      setFeedback(root, sentMsg, false);
      showToast(sentMsg, 'success');
    } catch (_err2) {
      var netFail = 'Notifikasi uji gagal dikirim. Cek koneksi lalu coba lagi.';
      setFeedback(root, netFail, true);
      showToast(netFail, 'danger');
    }
  }

  function bindSettingsAutoSave(root) {
    var form = root.querySelector('[data-px-settings-form]');
    if (!form || form.dataset.pxBound === '1') {
      return;
    }
    form.dataset.pxBound = '1';

    var statusLabel = form.querySelector('[data-px-settings-save-status]');
    var deadlineSuboptions = form.querySelector('[data-px-deadline-suboptions]');
    var quietTimes = form.querySelector('[data-px-quiet-times]');

    function syncVisualDependents() {
      form.querySelectorAll('[data-px-switch-input]').forEach(function (sw) {
        sw.setAttribute('aria-checked', sw.checked ? 'true' : 'false');
      });

      var deadlineInput = form.querySelector('input[name="task_deadline"]');
      if (deadlineSuboptions && deadlineInput) {
        deadlineSuboptions.classList.toggle('is-dimmed', !deadlineInput.checked);
      }

      var quietInput = form.querySelector('input[name="quiet_enabled"]');
      if (quietTimes && quietInput) {
        quietTimes.classList.toggle('is-dimmed', !quietInput.checked);
      }
    }

    async function saveNow() {
      var settingsUrl = root.dataset.settingsUrl || form.getAttribute('action');
      if (!settingsUrl) {
        return;
      }

      var payload = {
        alert: Boolean(form.querySelector('input[name="alert"]')?.checked),
        message: Boolean(form.querySelector('input[name="message"]')?.checked),
        task_deadline: Boolean(form.querySelector('input[name="task_deadline"]')?.checked),
        timer: Boolean(form.querySelector('input[name="timer"]')?.checked),
        agenda: Boolean(form.querySelector('input[name="agenda"]')?.checked),
        deadline_evening: Boolean(form.querySelector('input[name="deadline_evening"]')?.checked),
        deadline_2h: Boolean(form.querySelector('input[name="deadline_2h"]')?.checked),
        deadline_morning: Boolean(form.querySelector('input[name="deadline_morning"]')?.checked),
        quiet_enabled: Boolean(form.querySelector('input[name="quiet_enabled"]')?.checked),
        quiet_start: form.querySelector('input[name="quiet_start"]')?.value || '22:00',
        quiet_end: form.querySelector('input[name="quiet_end"]')?.value || '06:00',
        hide_preview: Boolean(form.querySelector('input[name="hide_preview"]')?.checked),
      };

      if (statusLabel) {
        statusLabel.textContent = 'Menyimpan pengaturan...';
      }

      try {
        var res = await fetch(settingsUrl, {
          method: 'PUT',
          headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
          },
          credentials: 'same-origin',
          body: JSON.stringify(payload),
        });

        var data = await res.json().catch(function () {
          return {};
        });

        if (!res.ok) {
          var errMsg = data.message || 'Gagal menyimpan pengaturan.';
          if (statusLabel) {
            statusLabel.textContent = errMsg;
          }
          showToast(errMsg, 'danger');
          return;
        }

        var okMsg = data.message || 'Pengaturan disimpan.';
        if (statusLabel) {
          statusLabel.textContent = okMsg;
        }
        showToast(okMsg, 'success');
      } catch (_err) {
        if (statusLabel) {
          statusLabel.textContent = 'Gagal menyimpan pengaturan. Cek koneksi.';
        }
      }
    }

    form.addEventListener('change', function () {
      syncVisualDependents();
      if (settingsAutoSaveTimer) {
        window.clearTimeout(settingsAutoSaveTimer);
      }
      settingsAutoSaveTimer = window.setTimeout(saveNow, 250);
    });

    syncVisualDependents();
  }

  function initSettingsPage() {
    var root = document.querySelector('[data-px-push-settings]');
    if (!root || root.dataset.pxInit === '1') {
      return;
    }
    root.dataset.pxInit = '1';

    refreshSettingsState(root);
    bindSettingsAutoSave(root);

    var openBtn = root.querySelector('[data-px-push-open-explain]');
    if (openBtn) {
      openBtn.addEventListener('click', function () {
        activeContext = {
          vapidPublicKey: root.dataset.vapidPublicKey || '',
          subscribeUrl: root.dataset.subscribeUrl || '',
          feedbackRoot: root,
        };
        openExplainModal(openBtn);
      });
    }

    var disableBtn = root.querySelector('[data-px-push-disable]');
    if (disableBtn) {
      disableBtn.addEventListener('click', function () {
        disableBtn.disabled = true;
        performUnsubscribeFlow(root).finally(function () {
          disableBtn.disabled = false;
        });
      });
    }

    var testBtn = root.querySelector('[data-px-push-test]');
    if (testBtn) {
      testBtn.addEventListener('click', function () {
        testBtn.disabled = true;
        performTestPush(root).finally(function () {
          testBtn.disabled = false;
        });
      });
    }

    root.querySelectorAll('[data-px-device-delete-form]').forEach(function (delForm) {
      delForm.addEventListener('submit', function () {
        var targetHash = delForm.dataset.endpointHash || '';
        getCurrentBrowserSubscription().then(function (sub) {
          if (!sub) {
            return;
          }
          sha256Hex(sub.endpoint).then(function (currentHash) {
            if (currentHash && currentHash === targetHash) {
              sub.unsubscribe().catch(function () {});
            }
          });
        });
      });
    });
  }

  function readBannerDismissUntil() {
    try {
      return window.localStorage.getItem(BANNER_DISMISS_KEY);
    } catch (_err) {
      return null;
    }
  }

  function saveBannerDismissUntil() {
    try {
      var until = Platform.computeDismissUntil(Date.now());
      window.localStorage.setItem(BANNER_DISMISS_KEY, String(until));
    } catch (_err) {
      // Abaikan bila localStorage tidak tersedia.
    }
  }

  async function syncHomeBanner() {
    var banner = document.querySelector('[data-px-push-banner]');
    if (!banner) {
      return;
    }

    var vapidKey = (banner.dataset.vapidPublicKey || '').trim();
    if (!vapidKey) {
      banner.hidden = true;
      return;
    }

    if (Platform.isDismissalActive(readBannerDismissUntil(), Date.now())) {
      banner.hidden = true;
      return;
    }

    var support = computeCurrentSupport(false);
    if (!support.supported || !('Notification' in window) || Notification.permission !== 'default') {
      banner.hidden = true;
      return;
    }

    var existingSub = await getCurrentBrowserSubscription();
    if (existingSub) {
      banner.hidden = true;
      return;
    }

    banner.hidden = false;
  }

  function initHomeBanner() {
    var banner = document.querySelector('[data-px-push-banner]');
    if (!banner || banner.dataset.pxBound === '1') {
      return;
    }
    banner.dataset.pxBound = '1';

    var enableBtn = banner.querySelector('[data-px-push-banner-enable]');
    if (enableBtn) {
      enableBtn.addEventListener('click', function () {
        activeContext = {
          vapidPublicKey: banner.dataset.vapidPublicKey || '',
          subscribeUrl: banner.dataset.subscribeUrl || '',
          feedbackRoot: null,
        };
        openExplainModal(enableBtn);
      });
    }

    var dismissBtn = banner.querySelector('[data-px-push-banner-dismiss]');
    if (dismissBtn) {
      dismissBtn.addEventListener('click', function () {
        saveBannerDismissUntil();
        banner.hidden = true;
      });
    }

    syncHomeBanner();
  }

  function initExplainModal() {
    var modal = document.getElementById('px-push-explain-modal');
    if (!modal || modal.dataset.pxPushModalBound === '1') {
      return;
    }
    modal.dataset.pxPushModalBound = '1';

    var confirmBtn = modal.querySelector('[data-px-push-confirm]');
    if (confirmBtn) {
      confirmBtn.addEventListener('click', function () {
        var ctx = activeContext;
        closeExplainModal();
        if (!ctx) {
          return;
        }
        confirmBtn.disabled = true;
        performSubscribeFlow(ctx).finally(function () {
          confirmBtn.disabled = false;
        });
      });
    }
  }

  function handlePageLoad() {
    initSettingsPage();
    initHomeBanner();
    initExplainModal();
  }

  function handleBeforeCache() {
    if (settingsAutoSaveTimer) {
      window.clearTimeout(settingsAutoSaveTimer);
      settingsAutoSaveTimer = null;
    }
    activeContext = null;

    var banner = document.querySelector('[data-px-push-banner]');
    if (banner) {
      banner.hidden = true;
      delete banner.dataset.pxBound;
    }

    var root = document.querySelector('[data-px-push-settings]');
    if (root) {
      delete root.dataset.pxInit;
      var form = root.querySelector('[data-px-settings-form]');
      if (form) {
        delete form.dataset.pxBound;
      }
    }

    var modal = document.getElementById('px-push-explain-modal');
    if (modal) {
      modal.hidden = true;
      delete modal.dataset.pxPushModalBound;
    }
  }

  document.addEventListener('turbo:load', handlePageLoad);
  document.addEventListener('turbo:before-cache', handleBeforeCache);

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', handlePageLoad, { once: true });
  } else {
    handlePageLoad();
  }
})();
