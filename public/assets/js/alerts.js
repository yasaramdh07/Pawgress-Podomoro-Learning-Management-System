(function () {
  'use strict';

  const prefersReducedMotion = () =>
    window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  let queue = [];
  let currentIndex = 0;
  let typingTimer = null;
  let finishTypingFn = null;
  let previousFocus = null;

  function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  }

  function overlayEl() {
    return document.querySelector('[data-px-alert-overlay]');
  }

  function stopTyping() {
    if (typingTimer) {
      clearInterval(typingTimer);
      typingTimer = null;
    }
    finishTypingFn = null;
  }

  function closeOverlay() {
    stopTyping();
    const overlay = overlayEl();
    if (!overlay) {
      return;
    }
    overlay.hidden = true;
    queue = [];
    currentIndex = 0;
    if (previousFocus && typeof previousFocus.focus === 'function' && document.body.contains(previousFocus)) {
      previousFocus.focus();
    }
    previousFocus = null;
  }

  function advanceOrClose() {
    stopTyping();
    if (currentIndex + 1 < queue.length) {
      currentIndex += 1;
      renderCurrent();
      return;
    }
    closeOverlay();
  }

  function renderCurrent() {
    const overlay = overlayEl();
    const alert = queue[currentIndex];
    if (!overlay || !alert) {
      closeOverlay();
      return;
    }

    const card = overlay.querySelector('[data-px-alert-card]');
    const senderEl = overlay.querySelector('[data-px-alert-sender]');
    const typeBadgeEl = overlay.querySelector('[data-px-alert-type-badge]');
    const counterEl = overlay.querySelector('[data-px-alert-counter]');
    const avatarWrap = overlay.querySelector('[data-px-alert-avatar-wrap]');
    const avatarEl = overlay.querySelector('[data-px-alert-avatar]');
    const textEl = overlay.querySelector('[data-px-alert-text]');
    const nextEl = overlay.querySelector('[data-px-alert-next]');
    const taskBox = overlay.querySelector('[data-px-alert-task-box]');
    const taskTitle = overlay.querySelector('[data-px-alert-task-title]');
    const taskDeadline = overlay.querySelector('[data-px-alert-task-deadline]');
    const taskLink = overlay.querySelector('[data-px-alert-task-link]');
    const actionsEl = overlay.querySelector('[data-px-alert-actions]');
    const repliesEl = overlay.querySelector('[data-px-alert-replies]');
    const dismissBtn = overlay.querySelector('[data-px-alert-dismiss]');
    const liveEl = overlay.querySelector('[data-px-alert-live]');

    const isRemind = alert.alert_type === 'remind';
    if (card) {
      card.classList.toggle('px-alert-card--remind', isRemind);
      card.classList.toggle('px-alert-card--encourage', !isRemind);
    }

    if (senderEl) {
      senderEl.textContent = 'Alert dari ' + (alert.sender_name || 'Pasangan');
    }

    if (typeBadgeEl) {
      typeBadgeEl.textContent = isRemind ? '! Pengingat' : '★ Semangat';
      typeBadgeEl.className = 'px-badge ' + (isRemind ? 'px-badge--urgent' : 'px-badge--new');
    }

    if (counterEl) {
      counterEl.hidden = queue.length <= 1;
      counterEl.textContent = (currentIndex + 1) + ' dari ' + queue.length;
    }

    overlay.querySelectorAll('[data-px-alert-wabul]').forEach((wrap) => {
      wrap.hidden = wrap.dataset.pxAlertWabul !== (isRemind ? 'remind' : 'encourage');
    });

    if (avatarEl) {
      const avatarSrc = alert.sender_avatar || '/assets/brand/logo-icon.svg';
      const isDefaultIcon = avatarSrc.endsWith('/logo-icon.svg');
      avatarEl.src = avatarSrc;
      avatarEl.alt = alert.sender_name || 'Pasangan';
      if (avatarWrap) {
        avatarWrap.hidden = isDefaultIcon;
      }
    }

    if (taskBox && taskTitle && taskLink) {
      if (alert.task && alert.task.title) {
        taskTitle.textContent = alert.task.title;
        taskLink.href = alert.task.url || '#';
        if (taskDeadline) {
          taskDeadline.textContent = alert.task.deadline_label || '';
          taskDeadline.hidden = !alert.task.deadline_label;
        }
        taskBox.hidden = false;
      } else {
        taskBox.hidden = true;
      }
    }

    if (repliesEl) {
      repliesEl.textContent = '';
      const replies = Array.isArray(alert.quick_replies) ? alert.quick_replies : [];
      replies.forEach((item) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'px-chip px-alert-reply-btn';
        btn.textContent = item.label;
        btn.addEventListener('click', async () => {
          repliesEl.querySelectorAll('button').forEach((b) => {
            b.disabled = true;
          });
          try {
            const resp = await fetch(alert.reply_url, {
              method: 'POST',
              headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
              },
              body: JSON.stringify({ reply_code: item.code }),
            });
            if (resp.ok && window.PawgressToast) {
              window.PawgressToast.show('Balasan terkirim.', 'success');
            }
          } catch (_err) {
            // proceed cleanly
          }
          advanceOrClose();
        });
        repliesEl.appendChild(btn);
      });
    }

    const fullText = String(alert.body || '');
    if (liveEl) {
      liveEl.textContent = 'Alert dari ' + (alert.sender_name || 'Pasangan') + ': ' + fullText;
    }

    const revealActions = () => {
      stopTyping();
      if (textEl) {
        textEl.textContent = fullText;
      }
      if (nextEl) {
        nextEl.hidden = true;
      }
      if (actionsEl) {
        actionsEl.hidden = false;
      }
      dismissBtn?.focus();
    };

    finishTypingFn = revealActions;

    if (!textEl || prefersReducedMotion()) {
      revealActions();
      return;
    }

    if (actionsEl) {
      actionsEl.hidden = true;
    }
    if (nextEl) {
      nextEl.hidden = false;
    }

    textEl.textContent = '';
    let idx = 0;
    typingTimer = window.setInterval(() => {
      idx += 1;
      textEl.textContent = fullText.slice(0, idx);
      if (idx >= fullText.length) {
        revealActions();
      }
    }, 30);
  }

  function openQueue(items) {
    if (!Array.isArray(items) || items.length === 0) {
      return;
    }
    const overlay = overlayEl();
    if (!overlay) {
      return;
    }

    if (overlay.hidden) {
      previousFocus = document.activeElement;
      queue = items.slice();
      currentIndex = 0;
    } else {
      queue = queue.concat(items);
    }

    overlay.hidden = false;
    renderCurrent();
  }

  async function checkPending() {
    const overlay = overlayEl();
    const pendingUrl = overlay?.dataset.pendingUrl;
    if (!pendingUrl) {
      return;
    }

    try {
      const response = await fetch(pendingUrl, {
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
      });
      if (!response.ok) {
        return;
      }
      const data = await response.json();
      if (Array.isArray(data.alerts) && data.alerts.length > 0) {
        openQueue(data.alerts);
      }
    } catch (_err) {
      // ignore transient network errors
    }
  }

  function bindOverlayEvents() {
    const overlay = overlayEl();
    if (!overlay || overlay.dataset.pxBound === '1') {
      return;
    }
    overlay.dataset.pxBound = '1';

    const skipTapArea = overlay.querySelector('[data-px-alert-tap-skip]');
    if (skipTapArea) {
      skipTapArea.addEventListener('click', () => {
        if (typeof finishTypingFn === 'function' && overlay.querySelector('[data-px-alert-actions]')?.hidden) {
          finishTypingFn();
        }
      });
    }

    const dismissBtn = overlay.querySelector('[data-px-alert-dismiss]');
    if (dismissBtn) {
      dismissBtn.addEventListener('click', advanceOrClose);
    }

    const taskLink = overlay.querySelector('[data-px-alert-task-link]');
    if (taskLink) {
      taskLink.addEventListener('click', () => {
        closeOverlay();
      });
    }

    if (document.documentElement.dataset.pxAlertKeyBound !== '1') {
      document.documentElement.dataset.pxAlertKeyBound = '1';

      document.addEventListener(
        'keydown',
        (event) => {
          const activeOverlay = overlayEl();
          if (!activeOverlay || activeOverlay.hidden) {
            return;
          }

          if (event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            closeOverlay();
            return;
          }

          if (event.key === 'Tab') {
            const focusables = Array.from(
              activeOverlay.querySelectorAll(
                'button:not([disabled]), [href], input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
              )
            ).filter((el) => el.offsetParent !== null);

            if (focusables.length === 0) {
              return;
            }

            const first = focusables[0];
            const last = focusables[focusables.length - 1];
            if (event.shiftKey && (document.activeElement === first || !activeOverlay.contains(document.activeElement))) {
              event.preventDefault();
              event.stopPropagation();
              last.focus();
            } else if (!event.shiftKey && (document.activeElement === last || !activeOverlay.contains(document.activeElement))) {
              event.preventDefault();
              event.stopPropagation();
              first.focus();
            }
          }
        },
        true
      );
    }
  }

  function initSendAlertForm() {
    const form = document.querySelector('[data-px-send-alert-form]');
    if (!form || form.dataset.pxInit === '1') {
      return;
    }
    form.dataset.pxInit = '1';

    const typeInput = form.querySelector('[data-px-alert-type-input]');
    const typeBtns = Array.from(form.querySelectorAll('[data-px-alert-type-btn]'));
    const bodyInput = form.querySelector('[data-px-alert-body-input]');
    const counter = form.querySelector('[data-px-alert-counter]');
    const taskWrap = form.querySelector('[data-px-alert-task-wrap]');
    const taskSelect = form.querySelector('[data-px-alert-task-select]');

    const placeholders = {
      encourage: 'Contoh: Semangat ya, tinggal dua tugas lagi hari ini!',
      remind: 'Contoh: Jangan lupa selesaikan tugas sebelum malam ya!',
    };

    const setType = (type) => {
      const resolved = type === 'remind' ? 'remind' : 'encourage';
      if (typeInput) {
        typeInput.value = resolved;
      }
      typeBtns.forEach((btn) => {
        const active = btn.dataset.pxAlertTypeBtn === resolved;
        btn.classList.toggle('is-active', active);
        btn.setAttribute('aria-checked', active ? 'true' : 'false');
      });
      if (bodyInput) {
        bodyInput.placeholder = placeholders[resolved];
      }
      if (taskWrap) {
        taskWrap.hidden = resolved !== 'remind';
      }
      if (taskSelect && resolved !== 'remind') {
        taskSelect.value = '';
      }
    };

    typeBtns.forEach((btn, idx) => {
      btn.addEventListener('click', () => {
        setType(btn.dataset.pxAlertTypeBtn);
      });

      btn.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
          event.preventDefault();
          const next = typeBtns[(idx + 1) % typeBtns.length];
          if (next) {
            setType(next.dataset.pxAlertTypeBtn);
            next.focus();
          }
        }
      });
    });

    if (bodyInput && counter) {
      const syncCounter = () => {
        counter.textContent = bodyInput.value.length + ' / 200';
      };
      syncCounter();
      bodyInput.addEventListener('input', syncCounter);
    }

    setType(typeInput?.value || 'encourage');
  }

  function bootAlerts() {
    bindOverlayEvents();
    initSendAlertForm();

    const overlay = overlayEl();
    if (!overlay || overlay.dataset.pxConsumed === '1') {
      return;
    }
    overlay.dataset.pxConsumed = '1';

    const raw = overlay.getAttribute('data-px-alert-queue');
    if (!raw) {
      return;
    }

    try {
      const items = JSON.parse(raw);
      if (Array.isArray(items) && items.length > 0) {
        openQueue(items);
      }
    } catch (_err) {
      // ignore invalid queue json
    }
  }

  window.PawgressAlerts = {
    openQueue,
    checkPending,
  };

  document.addEventListener('DOMContentLoaded', bootAlerts);
  document.addEventListener('turbo:load', bootAlerts);
})();
