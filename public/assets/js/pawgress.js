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
  }

  function closeModal(backdrop) {
    if (!backdrop) {
      return;
    }
    backdrop.hidden = true;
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
    const toggle = document.querySelector('[data-px-more-toggle]');
    const menu = document.getElementById('px-more-menu');
    if (!toggle || !menu || toggle.dataset.pxInit === '1') {
      return;
    }
    toggle.dataset.pxInit = '1';

    const setOpen = (open) => {
      menu.hidden = !open;
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    toggle.addEventListener('click', (event) => {
      event.stopPropagation();
      setOpen(menu.hidden);
    });

    document.addEventListener('click', (event) => {
      if (!menu.hidden && !menu.contains(event.target) && !toggle.contains(event.target)) {
        setOpen(false);
      }
    });

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && !menu.hidden) {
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

  function boot() {
    initDialogs();
    initToasts();
    initMoreMenu();
    initGlobalModalDelegation();
    initGlobalPasswordToggleDelegation();
  }

  document.addEventListener('DOMContentLoaded', boot);
  document.addEventListener('turbo:load', boot);
  document.addEventListener('turbo:before-cache', resetDialogsBeforeCache);
})();
