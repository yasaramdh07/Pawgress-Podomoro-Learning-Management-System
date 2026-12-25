(function () {
  'use strict';

  const prefersReducedMotion = () =>
    window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function initDialogs() {
    document.querySelectorAll('[data-px-dialog]').forEach((dialog) => {
      if (dialog.dataset.pxInit === '1') {
        return;
      }
      dialog.dataset.pxInit = '1';

      const textEl = dialog.querySelector('[data-px-dialog-text]');
      const nextEl = dialog.querySelector('[data-px-dialog-next]');
      const shouldType = dialog.dataset.pxType === '1' && !prefersReducedMotion();

      if (!textEl || !shouldType) {
        return;
      }

      const fullText = textEl.textContent.trim();
      textEl.dataset.pxFullText = fullText;
      textEl.textContent = '';
      let index = 0;
      let timer = null;

      const finish = () => {
        if (timer) {
          clearInterval(timer);
          timer = null;
        }
        textEl.textContent = fullText;
        if (nextEl) {
          nextEl.hidden = false;
        }
      };

      if (nextEl) {
        nextEl.hidden = true;
      }

      timer = setInterval(() => {
        index += 1;
        textEl.textContent = fullText.slice(0, index);
        if (index >= fullText.length) {
          finish();
        }
      }, 30);

      dialog._pxFinishTyping = finish;
      dialog.addEventListener('click', finish, { once: true });
    });
  }

  function resetDialogsBeforeCache() {
    document.querySelectorAll('[data-px-dialog]').forEach((dialog) => {
      if (typeof dialog._pxFinishTyping === 'function') {
        dialog._pxFinishTyping();
      }
      delete dialog.dataset.pxInit;
    });

    const moreMenu = document.getElementById('px-more-menu');
    const moreToggle = document.querySelector('[data-px-more-toggle]');
    if (moreMenu) {
      moreMenu.hidden = true;
    }
    if (moreToggle) {
      moreToggle.setAttribute('aria-expanded', 'false');
    }

    document.querySelectorAll('[data-px-modal-backdrop]:not([hidden])').forEach((backdrop) => {
      backdrop.hidden = true;
    });
    document.querySelectorAll('details.px-dots-menu[open]').forEach((menu) => {
      menu.removeAttribute('open');
    });
    document.body.classList.remove('px-kbd-open');
    document.documentElement.style.setProperty('--kbd-inset', '0px');
  }

  function closeModal(backdrop) {
    if (!backdrop) {
      return;
    }
    backdrop.hidden = true;
    const modalDialog = backdrop.querySelector('[data-px-draggable]');
    if (modalDialog && window.PawgressOverlay) {
      window.PawgressOverlay.reset(modalDialog);
    }
    const triggerId = backdrop.dataset.pxReturnFocus;
    if (triggerId) {
      const trigger = document.getElementById(triggerId);
      if (trigger) {
        trigger.focus();
      }
    }
  }

  function openModal(id, triggerEl) {
    const backdrop = document.getElementById(id);
    if (!backdrop) {
      return;
    }
    if (triggerEl && triggerEl.id) {
      backdrop.dataset.pxReturnFocus = triggerEl.id;
    }
    backdrop.hidden = false;
    const focusTarget =
      backdrop.querySelector('[data-px-modal-focus]') ||
      backdrop.querySelector('button, [href], input, select, textarea');
    if (focusTarget) {
      focusTarget.focus();
    }
  }

  function initToasts() {
    document.querySelectorAll('[data-px-toast]').forEach((toast) => {
      if (toast.dataset.pxInit === '1') {
        return;
      }
      toast.dataset.pxInit = '1';

      const duration = parseInt(toast.dataset.pxDuration || '4000', 10);
      let timeoutId = null;

      if (duration > 0) {
        timeoutId = setTimeout(() => {
          toast.remove();
        }, duration);
      }

      const closeBtn = toast.querySelector('[data-px-toast-close]');
      if (closeBtn) {
        closeBtn.addEventListener('click', () => {
          if (timeoutId) {
            clearTimeout(timeoutId);
          }
          toast.remove();
        });
      }
    });
  }

  function initMoreMenu() {
    if (document.documentElement.dataset.pxMoreBound === '1') {
      return;
    }
    document.documentElement.dataset.pxMoreBound = '1';

    const setOpen = (open) => {
      const toggle = document.querySelector('[data-px-more-toggle]');
      const menu = document.getElementById('px-more-menu');
      if (!toggle || !menu) {
        return;
      }
      menu.hidden = !open;
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    document.addEventListener('click', (event) => {
      const toggle = document.querySelector('[data-px-more-toggle]');
      const menu = document.getElementById('px-more-menu');
      if (!toggle || !menu) {
        return;
      }

      if (event.target.closest('[data-px-more-toggle]')) {
        event.stopPropagation();
        setOpen(menu.hidden);
        return;
      }

      if (!menu.hidden && !menu.contains(event.target)) {
        setOpen(false);
      }
    });

    document.addEventListener('keydown', (event) => {
      const toggle = document.querySelector('[data-px-more-toggle]');
      const menu = document.getElementById('px-more-menu');
      if (event.key === 'Escape' && toggle && menu && !menu.hidden) {
        setOpen(false);
        toggle.focus();
      }
    });
  }

  function initGlobalModalDelegation() {
    if (document.documentElement.dataset.pxModalBound === '1') {
      return;
    }
    document.documentElement.dataset.pxModalBound = '1';

    document.addEventListener('click', (event) => {
      const openBtn = event.target.closest('[data-px-modal-open]');
      if (openBtn) {
        event.preventDefault();
        openModal(openBtn.getAttribute('data-px-modal-open'), openBtn);
        return;
      }

      const closeBtn = event.target.closest('[data-px-modal-close]');
      if (closeBtn) {
        closeModal(closeBtn.closest('[data-px-modal-backdrop]'));
        return;
      }

      if (event.target.matches('[data-px-modal-backdrop]')) {
        closeModal(event.target);
      }
    });

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
        document.querySelectorAll('[data-px-modal-backdrop]:not([hidden])').forEach((backdrop) => {
          closeModal(backdrop);
        });
        return;
      }

      if (event.key === 'Tab') {
        const activeModal = document.querySelector('[data-px-modal-backdrop]:not([hidden])');
        if (!activeModal) {
          return;
        }
        const focusables = Array.from(
          activeModal.querySelectorAll(
            'button:not([disabled]), [href], input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
          )
        ).filter((el) => el.getClientRects().length > 0 && getComputedStyle(el).visibility !== 'hidden');

        if (focusables.length === 0) {
          return;
        }

        const first = focusables[0];
        const last = focusables[focusables.length - 1];
        if (event.shiftKey && (document.activeElement === first || !activeModal.contains(document.activeElement))) {
          event.preventDefault();
          last.focus();
        } else if (!event.shiftKey && (document.activeElement === last || !activeModal.contains(document.activeElement))) {
          event.preventDefault();
          first.focus();
        }
      }
    });
  }

  function showToast(message, variant = 'success', options = null) {
    const stack = document.querySelector('.px-toast-stack');
    if (!stack || !message) {
      return;
    }

    const duration = options && Number.isFinite(Number(options.duration))
      ? Math.max(0, Number(options.duration))
      : 4000;

    const toast = document.createElement('div');
    toast.className = 'px-toast' + (variant === 'danger' ? ' px-toast--danger' : variant === 'info' ? ' px-toast--info' : '');
    toast.setAttribute('role', 'status');
    toast.setAttribute('aria-live', 'polite');
    toast.dataset.pxToast = '';
    toast.dataset.pxDuration = String(duration);

    const icon = document.createElement('span');
    icon.className = 'px-toast__icon';
    icon.setAttribute('aria-hidden', 'true');
    icon.textContent = variant === 'danger' ? '!' : '✓';

    const text = document.createElement('span');
    text.className = 'px-toast__text';
    text.textContent = message;

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'px-toast__close';
    closeBtn.setAttribute('aria-label', 'Tutup pemberitahuan');
    closeBtn.dataset.pxToastClose = '';
    closeBtn.textContent = '×';

    if (options && options.actionLabel && options.actionHref) {
      const actionLink = document.createElement('a');
      actionLink.className = 'px-btn px-btn--lav px-toast__action';
      actionLink.href = options.actionHref;
      actionLink.textContent = options.actionLabel;
      toast.append(icon, text, actionLink, closeBtn);
    } else {
      toast.append(icon, text, closeBtn);
    }

    stack.appendChild(toast);
    initToasts();
  }

  window.PawgressToast = { show: showToast };

  function updateTaskGroupCounts() {
    document.querySelectorAll('[data-px-task-group]').forEach((groupEl) => {
      const listEl = groupEl.querySelector('[data-px-task-list]');
      const countEl = groupEl.querySelector('[data-px-task-count]');
      const rows = listEl ? listEl.querySelectorAll('[data-px-task-row]').length : 0;

      if (countEl) {
        countEl.textContent = String(rows);
      }
      if (groupEl.dataset.pxTaskHideWhenEmpty === '1') {
        groupEl.hidden = rows === 0;
      }
    });
  }

  function initGlobalTaskToggleDelegation() {
    if (document.documentElement.dataset.pxTaskBound === '1') {
      return;
    }
    document.documentElement.dataset.pxTaskBound = '1';

    document.addEventListener('click', async (event) => {
      const btn = event.target.closest('[data-px-task-toggle]');
      if (!btn || btn.disabled) {
        return;
      }

      event.preventDefault();
      const url = btn.dataset.pxToggleUrl;
      const row = btn.closest('[data-px-task-row]');
      const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
      if (!url || !row) {
        return;
      }

      btn.disabled = true;

      try {
        const response = await fetch(url, {
          method: 'PATCH',
          headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf,
            'X-Requested-With': 'XMLHttpRequest',
          },
          body: '{}',
        });

        if (!response.ok) {
          throw new Error('Gagal memperbarui status tugas.');
        }

        const data = await response.json();
        const isDone = Boolean(data.is_done);
        row.classList.toggle('is-done', isDone);
        btn.setAttribute('aria-pressed', isDone ? 'true' : 'false');
        btn.setAttribute('aria-label', isDone ? 'Tandai belum selesai' : 'Tandai selesai');

        const checkIcon = btn.querySelector('[data-px-task-check-icon]');
        if (checkIcon) {
          checkIcon.hidden = !isDone;
        }

        const targetGroupKey = isDone ? 'done' : (row.dataset.pxActiveGroup || data.group || 'no_deadline');
        const targetList = document.querySelector(`[data-px-task-group="${targetGroupKey}"] [data-px-task-list]`);
        if (targetList) {
          targetList.prepend(row);
        }
        updateTaskGroupCounts();

        if (isDone && window.PawgressSound) {
          if (data.leveled_up) {
            window.PawgressSound.levelUp();
          } else {
            window.PawgressSound.coin();
          }
        }
        if (data.toast) {
          showToast(data.toast, 'success');
        }
        if (data.leveled_up) {
          showToast('Naik ke Level ' + data.new_level + '!', 'info');
        }
      } catch (_err) {
        showToast('Gagal menyimpan. Cek koneksi lalu coba lagi.', 'danger');
      } finally {
        btn.disabled = false;
      }
    });

    document.addEventListener('click', (event) => {
      const jumpBtn = event.target.closest('[data-px-quick-add-focus]');
      if (!jumpBtn) {
        return;
      }
      const input = document.getElementById('px-input-title');
      if (input) {
        input.scrollIntoView({ behavior: 'auto', block: 'center' });
        input.focus();
      }
    });
  }

  function initSoundPreferenceToggle() {
    const checkbox = document.querySelector('[data-px-sound-pref]');
    if (!checkbox || checkbox.dataset.pxInit === '1') {
      return;
    }
    checkbox.dataset.pxInit = '1';

    if (window.PawgressSound) {
      checkbox.checked = window.PawgressSound.isEnabled();
    }

    checkbox.addEventListener('change', () => {
      if (window.PawgressSound) {
        window.PawgressSound.setEnabled(checkbox.checked);
        if (checkbox.checked) {
          window.PawgressSound.coin();
        }
      }
    });
  }

  function initGlobalPasswordToggleDelegation() {
    if (document.documentElement.dataset.pxPasswordBound === '1') {
      return;
    }
    document.documentElement.dataset.pxPasswordBound = '1';

    document.addEventListener('click', (event) => {
      const toggle = event.target.closest('[data-px-password-toggle]');
      if (!toggle) {
        return;
      }

      const wrap = toggle.closest('[data-px-password-wrap]');
      const input = wrap ? wrap.querySelector('input') : null;
      if (!input) {
        return;
      }

      const showing = input.type === 'text';
      input.type = showing ? 'password' : 'text';

      const showIcon = toggle.querySelector('[data-px-eye-show]');
      const hideIcon = toggle.querySelector('[data-px-eye-hide]');
      if (showIcon) {
        showIcon.hidden = !showing;
      }
      if (hideIcon) {
        hideIcon.hidden = showing;
      }

      toggle.setAttribute('aria-pressed', showing ? 'false' : 'true');
      toggle.setAttribute('aria-label', showing ? 'Tampilkan password' : 'Sembunyikan password');
    });
  }

  function updateUnreadBadges(count) {
    const safeCount = Math.max(0, Number(count || 0));
    document.querySelectorAll('[data-px-unread-badge]').forEach((badge) => {
      badge.textContent = String(safeCount);
      badge.hidden = safeCount <= 0;
    });
  }

  let unreadPollTimer = null;

  async function pollUnreadCount() {
    if (document.visibilityState !== 'visible') {
      return;
    }
    const poller = document.getElementById('px-unread-poller');
    const url = poller?.dataset.pxUnreadUrl;
    if (!url) {
      return;
    }

    try {
      const response = await fetch(url, {
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
      });
      if (!response.ok) {
        return;
      }
      const data = await response.json();
      updateUnreadBadges(data.unread_count);
    } catch (_e) {
      // ignore transient network error
    }
  }

  function initUnreadPolling() {
    const poller = document.getElementById('px-unread-poller');
    if (!poller || unreadPollTimer !== null) {
      return;
    }

    unreadPollTimer = window.setInterval(pollUnreadCount, 60000);
  }

  async function markMessagesReadIfVisible(page) {
    if (!page || page.dataset.pxHasUnread !== '1' || document.visibilityState !== 'visible') {
      return;
    }

    const url = page.dataset.pxMarkReadUrl;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    if (!url || page.dataset.pxMarkingRead === '1') {
      return;
    }

    page.dataset.pxMarkingRead = '1';

    try {
      const response = await fetch(url, {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrf,
          'X-Requested-With': 'XMLHttpRequest',
        },
        body: '{}',
      });
      if (response.ok) {
        page.dataset.pxHasUnread = '0';
        updateUnreadBadges(0);
      }
    } catch (_e) {
      // retry on next visibility change
    } finally {
      delete page.dataset.pxMarkingRead;
    }
  }

  function initMessagesPage() {
    const input = document.querySelector('[data-px-msg-input]');
    const counter = document.querySelector('[data-px-msg-counter]');
    if (input && counter && input.dataset.pxInit !== '1') {
      input.dataset.pxInit = '1';
      const syncCounter = () => {
        counter.textContent = input.value.length + ' / 500';
      };
      syncCounter();
      input.addEventListener('input', syncCounter);
    }

    const page = document.querySelector('[data-px-messages-page]');
    if (!page || page.dataset.pxInit === '1') {
      return;
    }
    page.dataset.pxInit = '1';

    markMessagesReadIfVisible(page);
    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState === 'visible') {
        const activePage = document.querySelector('[data-px-messages-page]');
        if (activePage) {
          markMessagesReadIfVisible(activePage);
        }
      }
    });
  }

  function initFactoryResetForm() {
    const form = document.querySelector('[data-px-reset-form]');
    if (!form || form.dataset.pxInit === '1') {
      return;
    }
    form.dataset.pxInit = '1';

    const pinInput = form.querySelector('[data-px-reset-pin]');
    const passInput = form.querySelector('[data-px-reset-password]');
    const confirmInput = form.querySelector('[data-px-reset-confirm]');
    const submitBtn = form.querySelector('[data-px-reset-submit]');

    if (!pinInput || !passInput || !confirmInput || !submitBtn) {
      return;
    }

    const syncState = () => {
      const ready =
        pinInput.value.trim().length > 0 &&
        passInput.value.length > 0 &&
        confirmInput.value.trim() === 'RESET';
      submitBtn.disabled = !ready;
    };

    syncState();
    [pinInput, passInput, confirmInput].forEach((el) => {
      el.addEventListener('input', syncState);
    });
  }

  function initLevelUpCelebration() {
    const banner = document.querySelector('[data-px-level-up]');
    if (!banner || banner.dataset.pxInit === '1') {
      return;
    }
    banner.dataset.pxInit = '1';

    if (window.PawgressSound) {
      window.PawgressSound.levelUp();
    }
  }

  const OVERLAY_MARGIN = 8;
  let stackObserver = null;

  function isElementVisible(el) {
    if (!el || el.hidden || el.closest('[hidden]')) {
      return false;
    }
    const style = getComputedStyle(el);
    if (style.display === 'none' || style.visibility === 'hidden') {
      return false;
    }
    const rect = el.getBoundingClientRect();
    return rect.width > 0 && rect.height > 0;
  }

  function syncBottomStackHeights() {
    const rootStyle = document.documentElement.style;
    if (window.innerWidth >= 1024) {
      rootStyle.setProperty('--bottom-nav-h', '0px');
      rootStyle.setProperty('--bottom-bar-h', '0px');
      rootStyle.setProperty('--mini-player-h', '0px');
      rootStyle.setProperty('--mini-timer-h', '0px');
      rootStyle.setProperty('--fab-h', '0px');
      return;
    }

    const kbdOpen = document.body.classList.contains('px-kbd-open');
    const nav = document.querySelector('.px-bottom-nav');
    const bottomBar = document.querySelector('[data-px-bottom-bar]');
    const music = document.getElementById('px-music-player');
    const miniTimer = document.getElementById('px-mini-timer');
    const fab = document.querySelector('.px-fab');

    const navH = !kbdOpen && isElementVisible(nav)
      ? Math.max(64, Math.ceil(nav.getBoundingClientRect().height))
      : 0;

    const barH = !kbdOpen && isElementVisible(bottomBar)
      ? Math.ceil(bottomBar.getBoundingClientRect().height)
      : 0;

    function overlayBottomClearance(el) {
      if (!isElementVisible(el)) {
        return 0;
      }
      const rect = el.getBoundingClientRect();
      if (el.dataset.pxDragged !== '1') {
        return Math.ceil(rect.height) + 8;
      }
      // If dragged overlay sits in lower half of mobile viewport, reserve clearance so bottom content can scroll past it
      if (rect.bottom > window.innerHeight * 0.5) {
        return Math.max(0, Math.ceil(window.innerHeight - navH - barH - rect.top) + 8);
      }
      return 0;
    }

    const musicH = overlayBottomClearance(music);
    const miniH = overlayBottomClearance(miniTimer);
    const fabH =
      !kbdOpen && isElementVisible(fab) && !fab.dataset.pxDragged
        ? Math.ceil(fab.getBoundingClientRect().height) + 8
        : 0;

    rootStyle.setProperty('--bottom-nav-h', navH + 'px');
    rootStyle.setProperty('--bottom-bar-h', barH + 'px');
    rootStyle.setProperty('--mini-player-h', musicH + 'px');
    rootStyle.setProperty('--mini-timer-h', miniH + 'px');
    rootStyle.setProperty('--fab-h', fabH + 'px');
  }

  function observeBottomStack() {
    if (typeof ResizeObserver !== 'function') {
      syncBottomStackHeights();
      return;
    }

    if (!stackObserver) {
      stackObserver = new ResizeObserver(() => {
        syncBottomStackHeights();
      });
    } else {
      stackObserver.disconnect();
    }

    [
      document.querySelector('.px-bottom-nav'),
      document.querySelector('[data-px-bottom-bar]'),
      document.getElementById('px-music-player'),
      document.getElementById('px-mini-timer'),
      document.querySelector('.px-fab'),
    ].forEach((el) => {
      if (el) {
        stackObserver.observe(el);
      }
    });

    syncBottomStackHeights();
  }

  function currentViewportMode() {
    return window.innerWidth >= 1024 ? 'desktop' : 'mobile';
  }

  function syncDockButton(el, visible) {
    const dockBtn = el.querySelector('[data-px-overlay-dock]');
    if (dockBtn) {
      dockBtn.hidden = !visible;
    }
  }

  function applyFixedOverlayCoords(el, left, top, persistKey) {
    const mobile = currentViewportMode() === 'mobile';
    if (el.dataset.pxDragWidth) {
      const targetWidth = Math.min(parseFloat(el.dataset.pxDragWidth), Math.max(200, window.innerWidth - OVERLAY_MARGIN * 2));
      if (Number.isFinite(targetWidth) && targetWidth > 0) {
        el.style.width = Math.round(targetWidth) + 'px';
      }
    }

    const headerEl = mobile ? document.querySelector('.px-mobile-header') : null;
    const navEl = mobile ? document.querySelector('.px-bottom-nav') : null;
    const minTop = headerEl ? Math.ceil(headerEl.getBoundingClientRect().bottom) + 4 : OVERLAY_MARGIN;
    const navReserve = navEl && isElementVisible(navEl) ? Math.ceil(navEl.getBoundingClientRect().height) + 4 : OVERLAY_MARGIN;

    const rect = el.getBoundingClientRect();
    const maxLeft = Math.max(OVERLAY_MARGIN, window.innerWidth - rect.width - OVERLAY_MARGIN);
    const maxTop = Math.max(minTop, window.innerHeight - rect.height - navReserve);
    const clampedLeft = Math.round(Math.min(Math.max(OVERLAY_MARGIN, left), maxLeft));
    const clampedTop = Math.round(Math.min(Math.max(minTop, top), maxTop));

    el.style.position = 'fixed';
    el.style.left = clampedLeft + 'px';
    el.style.top = clampedTop + 'px';
    el.style.right = 'auto';
    el.style.bottom = 'auto';
    el.style.margin = '0';
    syncDockButton(el, el.dataset.pxDragged === '1');

    if (persistKey && persistKey !== 'modal') {
      try {
        window.sessionStorage.setItem(
          'px_overlay_pos:' + persistKey,
          JSON.stringify({ left: clampedLeft, top: clampedTop, mode: currentViewportMode() })
        );
      } catch (_e) {
        // ignore storage restrictions
      }
    }
  }

  function clampOverlayToViewport(el) {
    if (!el || el.hidden || !el.dataset.pxDragged) {
      return;
    }
    const left = parseFloat(el.style.left);
    const top = parseFloat(el.style.top);
    if (Number.isFinite(left) && Number.isFinite(top)) {
      applyFixedOverlayCoords(el, left, top, el.dataset.pxDraggable);
    }
  }

  function resetOverlayPosition(el) {
    if (!el) {
      return;
    }
    const key = el.dataset.pxDraggable;
    delete el.dataset.pxDragged;
    delete el.dataset.pxDragWidth;
    el.style.position = '';
    el.style.left = '';
    el.style.top = '';
    el.style.right = '';
    el.style.bottom = '';
    el.style.width = '';
    el.style.margin = '';
    syncDockButton(el, false);
    if (key && key !== 'modal') {
      try {
        window.sessionStorage.removeItem('px_overlay_pos:' + key);
      } catch (_e) {
        // ignore storage restrictions
      }
    }
    syncBottomStackHeights();
  }

  window.PawgressOverlay = {
    clamp: clampOverlayToViewport,
    reset: resetOverlayPosition,
    syncStack: syncBottomStackHeights,
  };

  function initVisualViewportKeyboard() {
    if (document.documentElement.dataset.pxKbdBound === '1') {
      return;
    }
    document.documentElement.dataset.pxKbdBound = '1';

    const syncViewportKeyboard = () => {
      if (window.innerWidth >= 1024) {
        document.body.classList.remove('px-kbd-open');
        document.documentElement.style.setProperty('--kbd-inset', '0px');
        return;
      }

      const vv = window.visualViewport;
      if (!vv) {
        return;
      }

      const kbdInset = Math.max(0, Math.round(window.innerHeight - vv.height - vv.offsetTop));
      const isKeyboardOpen = kbdInset > 120;
      document.body.classList.toggle('px-kbd-open', isKeyboardOpen);
      document.documentElement.style.setProperty('--kbd-inset', (isKeyboardOpen ? kbdInset : 0) + 'px');
      syncBottomStackHeights();

      if (isKeyboardOpen && document.activeElement && document.activeElement.matches('input, textarea, select')) {
        window.setTimeout(() => {
          document.activeElement?.scrollIntoView?.({ block: 'nearest', behavior: 'auto' });
        }, 60);
      }
    };

    if (window.visualViewport) {
      window.visualViewport.addEventListener('resize', syncViewportKeyboard);
      window.visualViewport.addEventListener('scroll', syncViewportKeyboard);
    }

    document.addEventListener('focusin', (event) => {
      if (window.innerWidth >= 1024) {
        return;
      }
      if (event.target && event.target.matches('input, textarea, select')) {
        syncViewportKeyboard();
      }
    });

    document.addEventListener('focusout', () => {
      window.setTimeout(syncViewportKeyboard, 120);
    });
  }

  function initDraggableOverlays() {
    document.querySelectorAll('[data-px-draggable]').forEach((el) => {
      if (el.dataset.pxDragInit === '1') {
        return;
      }
      el.dataset.pxDragInit = '1';

      const key = el.dataset.pxDraggable;
      if (key && key !== 'modal') {
        try {
          const saved = window.sessionStorage.getItem('px_overlay_pos:' + key);
          if (saved) {
            const pos = JSON.parse(saved);
            if (
              typeof pos.left === 'number' &&
              typeof pos.top === 'number' &&
              (!pos.mode || pos.mode === currentViewportMode())
            ) {
              el.dataset.pxDragged = '1';
              el.style.position = 'fixed';
              el.style.left = pos.left + 'px';
              el.style.top = pos.top + 'px';
              el.style.right = 'auto';
              el.style.bottom = 'auto';
              el.style.margin = '0';
              syncDockButton(el, true);
              if (!el.hidden) {
                clampOverlayToViewport(el);
              }
            }
          }
        } catch (_e) {
          // ignore invalid saved state
        }
      }

      const handleSel = el.dataset.pxDragHandle;
      const handle = handleSel ? el.querySelector(handleSel) : el;
      if (!handle) {
        return;
      }

      const allowButtonDrag = el.dataset.pxDragAllowButton === '1';
      let dragging = false;
      let moved = false;
      let pointerId = null;
      let startX = 0;
      let startY = 0;
      let origLeft = 0;
      let origTop = 0;
      let origWidth = 0;

      handle.addEventListener('pointerdown', (event) => {
        if (event.button !== 0 && event.pointerType === 'mouse') {
          return;
        }
        if (!allowButtonDrag && event.target.closest('button, a, input, select, textarea, label')) {
          return;
        }

        const rect = el.getBoundingClientRect();
        if (rect.width === 0 || rect.height === 0) {
          return;
        }

        dragging = true;
        moved = false;
        pointerId = event.pointerId;
        startX = event.clientX;
        startY = event.clientY;
        origLeft = rect.left;
        origTop = rect.top;
        origWidth = rect.width;

        try {
          handle.setPointerCapture(pointerId);
        } catch (_e) {
          // ignore if capture not supported
        }
      });

      handle.addEventListener('pointermove', (event) => {
        if (!dragging || event.pointerId !== pointerId) {
          return;
        }

        const dx = event.clientX - startX;
        const dy = event.clientY - startY;

        if (!moved && Math.hypot(dx, dy) < 6) {
          return;
        }

        if (!moved) {
          moved = true;
          el.dataset.pxDragged = '1';
          if (key === 'music-player' || key === 'mini-timer') {
            el.dataset.pxDragWidth = String(Math.round(origWidth));
          }
          el.classList.add('is-dragging');
          document.body.classList.add('is-dragging-overlay');
          syncBottomStackHeights();
        }

        event.preventDefault();
        applyFixedOverlayCoords(el, origLeft + dx, origTop + dy, key);
      });

      const stopDrag = (event) => {
        if (!dragging || event.pointerId !== pointerId) {
          return;
        }
        dragging = false;
        pointerId = null;
        el.classList.remove('is-dragging');
        document.body.classList.remove('is-dragging-overlay');

        if (moved && allowButtonDrag) {
          const suppressClick = (clickEvent) => {
            clickEvent.preventDefault();
            clickEvent.stopImmediatePropagation();
          };
          el.addEventListener('click', suppressClick, { capture: true, once: true });
          window.setTimeout(() => el.removeEventListener('click', suppressClick, { capture: true }), 120);
        }
      };

      handle.addEventListener('pointerup', stopDrag);
      handle.addEventListener('pointercancel', stopDrag);
    });

    if (document.documentElement.dataset.pxOverlayResizeBound !== '1') {
      document.documentElement.dataset.pxOverlayResizeBound = '1';
      const handleViewportChange = () => {
        document.querySelectorAll('[data-px-draggable][data-px-dragged="1"]').forEach((el) => {
          const key = el.dataset.pxDraggable;
          if (key && key !== 'modal') {
            try {
              const saved = window.sessionStorage.getItem('px_overlay_pos:' + key);
              const parsed = saved ? JSON.parse(saved) : null;
              if (parsed && parsed.mode && parsed.mode !== currentViewportMode()) {
                resetOverlayPosition(el);
                return;
              }
            } catch (_e) {
              // ignore storage errors
            }
          }
          clampOverlayToViewport(el);
        });
        syncBottomStackHeights();
      };
      window.addEventListener('resize', handleViewportChange);
      window.addEventListener('orientationchange', handleViewportChange);
    }
  }

  function initTurboPermanentPreservation() {
    if (document.documentElement.dataset.pxTurboRenderBound === '1') {
      return;
    }
    document.documentElement.dataset.pxTurboRenderBound = '1';

    document.addEventListener('turbo:before-render', (event) => {
      const currentBody = document.body;
      const newBody = event.detail && event.detail.newBody;
      if (!currentBody || !newBody) {
        return;
      }

      const incomingById = new Map();
      Array.from(newBody.children).forEach((child) => {
        if (child.id && child.hasAttribute('data-turbo-permanent')) {
          incomingById.set(child.id, child);
        }
      });

      const preservedElements = [];
      const preservedSet = new Set();
      const preservedIds = new Set();
      const strippedIncoming = [];

      Array.from(currentBody.children).forEach((child) => {
        if (!child.id || !child.hasAttribute('data-turbo-permanent')) {
          return;
        }
        const incoming = incomingById.get(child.id);
        if (!incoming) {
          return;
        }
        preservedElements.push(child);
        preservedSet.add(child);
        preservedIds.add(child.id);
        strippedIncoming.push(incoming);
      });

      if (preservedElements.length === 0) {
        return;
      }

      // Strip data-turbo-permanent temporarily so Turbo Bardo does not detach/re-insert live iframes.
      preservedElements.forEach((el) => el.removeAttribute('data-turbo-permanent'));
      strippedIncoming.forEach((el) => el.removeAttribute('data-turbo-permanent'));

      event.detail.render = (currentEl, newEl) => {
        try {
          Array.from(currentEl.attributes).forEach((attr) => {
            if (!newEl.hasAttribute(attr.name)) {
              currentEl.removeAttribute(attr.name);
            }
          });
          Array.from(newEl.attributes).forEach((attr) => {
            currentEl.setAttribute(attr.name, attr.value);
          });

          let firstPreserved = null;
          Array.from(currentEl.childNodes).forEach((node) => {
            if (preservedSet.has(node)) {
              if (!firstPreserved) {
                firstPreserved = node;
              }
              return;
            }
            currentEl.removeChild(node);
          });

          let seenPreservedInNew = false;
          Array.from(newEl.childNodes).forEach((node) => {
            if (node.nodeType === Node.ELEMENT_NODE && node.id && preservedIds.has(node.id)) {
              seenPreservedInNew = true;
              return;
            }
            if (!seenPreservedInNew && firstPreserved) {
              currentEl.insertBefore(node, firstPreserved);
            } else {
              currentEl.appendChild(node);
            }
          });
        } finally {
          preservedElements.forEach((el) => el.setAttribute('data-turbo-permanent', ''));
          strippedIncoming.forEach((el) => el.setAttribute('data-turbo-permanent', ''));
        }
      };
    });
  }

  function initSharedEventToggle() {
    document.querySelectorAll('[data-px-shared-form]').forEach((form) => {
      if (form.dataset.pxSharedInit === '1') {
        return;
      }
      form.dataset.pxSharedInit = '1';

      const sharedBox = form.querySelector('[data-px-shared-toggle]');
      const privateBox = form.querySelector('[data-px-private-checkbox]');
      const privateDisabledHint = form.querySelector('[data-px-shared-private-hint]');
      const wasPrivateNote = form.querySelector('[data-px-shared-was-private-note]');

      if (!sharedBox) {
        return;
      }

      const syncSharedState = () => {
        const isShared = Boolean(sharedBox.checked);

        if (privateBox) {
          if (isShared) {
            privateBox.dataset.pxPrevChecked = privateBox.checked ? '1' : '0';
            privateBox.checked = false;
            privateBox.disabled = true;
          } else {
            privateBox.disabled = false;
            if (privateBox.dataset.pxPrevChecked === '1') {
              privateBox.checked = true;
            }
            delete privateBox.dataset.pxPrevChecked;
          }
        }

        if (privateDisabledHint) {
          privateDisabledHint.hidden = !isShared;
        }

        if (wasPrivateNote) {
          wasPrivateNote.hidden = !(isShared && form.dataset.pxWasPrivate === '1');
        }
      };

      syncSharedState();
      sharedBox.addEventListener('change', syncSharedState);
    });
  }

  function boot() {
    initTurboPermanentPreservation();
    initVisualViewportKeyboard();
    initDialogs();
    initToasts();
    initMoreMenu();
    initSoundPreferenceToggle();
    initLevelUpCelebration();
    initUnreadPolling();
    initMessagesPage();
    initFactoryResetForm();
    initSharedEventToggle();
    initGlobalModalDelegation();
    initGlobalPasswordToggleDelegation();
    initGlobalTaskToggleDelegation();
    initDraggableOverlays();
    observeBottomStack();
  }

  initTurboPermanentPreservation();
  document.addEventListener('DOMContentLoaded', boot);
  document.addEventListener('turbo:load', boot);
  document.addEventListener('turbo:before-cache', resetDialogsBeforeCache);
})();
