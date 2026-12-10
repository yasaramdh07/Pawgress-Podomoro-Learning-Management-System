(function () {
  'use strict';

  let tickInterval = null;
  let state = null;
  let serverOffsetMs = 0;
  let advancing = false;
  let lastKnownPhase = null;
  let lastKnownActive = false;

  function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  }

  function formatMMSS(totalSec) {
    const safe = Math.max(0, Math.ceil(totalSec));
    const mins = Math.floor(safe / 60);
    const secs = safe % 60;
    return String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
  }

  function getServerNowMs() {
    return Date.now() + serverOffsetMs;
  }

  function remainingSeconds() {
    if (!state || !state.active) {
      return 0;
    }
    if (state.paused) {
      return Math.max(0, Number(state.paused_remaining_sec || 0));
    }
    if (!state.phase_ends_at) {
      return 0;
    }
    return Math.max(0, (Number(state.phase_ends_at) - getServerNowMs()) / 1000);
  }

  function renderDigits(mmss) {
    const chars = mmss.replace(':', '').split('');
    document.querySelectorAll('[data-px-timer-digits]').forEach((container) => {
      const cells = container.querySelectorAll('[data-px-digit]');
      if (cells.length === 4 && chars.length >= 4) {
        const padded = mmss.split(':')[0].padStart(2, '0') + mmss.split(':')[1].padStart(2, '0');
        const offset = padded.length - 4;
        cells[0].textContent = padded.slice(0, 1 + offset);
        cells[1].textContent = padded.slice(1 + offset, 2 + offset);
        cells[2].textContent = padded.slice(2 + offset, 3 + offset);
        cells[3].textContent = padded.slice(3 + offset, 4 + offset);
      }
    });
  }

  function renderProgress(remSec) {
    const duration = state && state.phase_duration_sec ? Number(state.phase_duration_sec) : 0;
    const pct = duration > 0 ? Math.max(0, Math.min(100, (remSec / duration) * 100)) : 0;
    document.querySelectorAll('[data-px-timer-progress] > i').forEach((bar) => {
      bar.style.setProperty('--value', pct.toFixed(2) + '%');
    });
  }

  function renderMiniTimer(mmss) {
    const mini = document.getElementById('px-mini-timer');
    if (!mini) {
      return;
    }

    const onTimerPage = window.location.pathname === '/timer';
    if (!state || !state.active || onTimerPage) {
      mini.hidden = true;
      window.PawgressOverlay?.syncStack?.();
      return;
    }

    mini.hidden = false;
    if (window.PawgressOverlay) {
      window.PawgressOverlay.clamp(mini);
      window.PawgressOverlay.syncStack?.();
    }
    const phaseEl = mini.querySelector('[data-px-mini-phase]');
    const timeEl = mini.querySelector('[data-px-mini-time]');
    const labelEl = mini.querySelector('[data-px-mini-label]');
    const subjectWrap = mini.querySelector('[data-px-mini-subject]');
    const subjectText = mini.querySelector('[data-px-mini-subject-text]');

    if (phaseEl) {
      phaseEl.textContent = (state.phase_label || 'Fokus') + (state.paused ? ' (Jeda)' : '');
    }
    if (timeEl) {
      timeEl.textContent = mmss;
    }
    if (labelEl) {
      const displayLabel = state.task_title || (!state.subject ? state.label : '');
      labelEl.textContent = displayLabel || '';
      labelEl.hidden = !displayLabel;
    }
    if (subjectWrap && subjectText) {
      subjectText.textContent = state.subject || '';
      subjectWrap.hidden = !state.subject;
    }
  }

  function announcePhaseChange(text) {
    const region = document.querySelector('[data-px-timer-announce]');
    if (region) {
      region.textContent = text;
    }

    if (typeof Notification !== 'undefined' && Notification.permission === 'granted') {
      try {
        new Notification('Pawgress Timer', {
          body: text,
          icon: '/assets/brand/icon-192.png',
        });
      } catch (_e) {
        // ignore notification errors on unsupported contexts
      }
    }
  }

  function applyState(payload, options = {}) {
    const wasInFocus = lastKnownActive && lastKnownPhase === 'focus';
    const wasInBreak = lastKnownActive && (lastKnownPhase === 'break' || lastKnownPhase === 'long_break');
    const nowInFocus = Boolean(payload && payload.active && payload.phase === 'focus');

    state = payload;
    lastKnownActive = Boolean(payload && payload.active);
    lastKnownPhase = payload ? payload.phase : null;

    if (payload && typeof payload.server_now === 'number') {
      serverOffsetMs = payload.server_now - Date.now();
    }
    tick();

    if (wasInFocus && !nowInFocus && window.location.pathname !== '/timer') {
      window.PawgressAlerts?.checkPending?.();
    }

    if (wasInBreak && nowInFocus && window.location.pathname.startsWith('/game')) {
      const mini = document.getElementById('px-mini-timer');
      const timerUrl = mini?.dataset.timerUrl || '/timer';
      if (!options.skipSound && window.PawgressSound) {
        window.PawgressSound.phase();
      }
      window.PawgressToast?.show?.('Jeda habis, balik fokus.', 'info', {
        actionLabel: 'Ke timer',
        actionHref: timerUrl,
        duration: 8000,
      });
    }
  }

  async function callAdvance() {
    const mini = document.getElementById('px-mini-timer');
    const advanceUrl = mini?.dataset.advanceUrl;
    if (!advanceUrl || advancing) {
      return;
    }
    advancing = true;

    try {
      const response = await fetch(advanceUrl, {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrfToken(),
          'X-Requested-With': 'XMLHttpRequest',
        },
        body: '{}',
      });

      if (!response.ok) {
        return;
      }

      const data = await response.json();
      const prevPhase = state?.phase;
      applyState(data, { skipSound: true });

      if (data.phase_changed || (data.active && data.phase !== prevPhase)) {
        if (window.PawgressSound) {
          if (!data.active && data.status === 'completed') {
            window.PawgressSound.levelUp();
          } else {
            window.PawgressSound.phase();
          }
        }

        const msg = data.active
          ? `Fase berganti: ${data.phase_label}`
          : 'Sesi fokus selesai!';
        announcePhaseChange(msg);

        if (window.location.pathname === '/timer') {
          const targetUrl = !data.active && data.summary_url ? data.summary_url : '/timer';
          if (window.Turbo) {
            window.Turbo.visit(targetUrl);
          } else {
            window.location.assign(targetUrl);
          }
        }
      }
    } catch (_e) {
      // retry naturally on next sync/tick
    } finally {
      advancing = false;
    }
  }

  function tick() {
    if (!state || !state.active) {
      renderMiniTimer('00:00');
      return;
    }

    const remSec = remainingSeconds();
    const mmss = formatMMSS(remSec);
    renderDigits(mmss);
    renderProgress(remSec);
    renderMiniTimer(mmss);

    if (!state.paused && remSec <= 0 && !advancing) {
      callAdvance();
    }
  }

  async function syncStateFromServer() {
    const mini = document.getElementById('px-mini-timer');
    if (!mini || mini.dataset.authenticated !== '1') {
      return;
    }

    const stateUrl = mini.dataset.stateUrl;
    if (!stateUrl) {
      return;
    }

    try {
      const response = await fetch(stateUrl, {
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
      });
      if (!response.ok) {
        return;
      }
      const payload = await response.json();
      applyState(payload);
    } catch (_e) {
      // keep existing state if offline
    }
  }

  function initTimerScreenControls() {
    const screen = document.querySelector('[data-px-timer-screen]');
    if (!screen || screen.dataset.pxInit === '1') {
      return;
    }
    screen.dataset.pxInit = '1';

    const initialJson = screen.dataset.pxInitialState;
    if (initialJson) {
      try {
        applyState(JSON.parse(initialJson));
      } catch (_e) {
        // ignore invalid json
      }
    }

    const presetButtons = screen.querySelectorAll('[data-px-preset]');
    const focusInput = document.getElementById('px-input-planned_focus_min');
    const breakInput = document.getElementById('px-input-planned_break_min');
    const customPanel = screen.querySelector('[data-px-custom-panel]');

    presetButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        presetButtons.forEach((other) => {
          other.classList.remove('is-active');
          other.setAttribute('aria-pressed', 'false');
        });
        btn.classList.add('is-active');
        btn.setAttribute('aria-pressed', 'true');

        const preset = btn.dataset.pxPreset;
        if (preset === 'custom') {
          if (customPanel) {
            customPanel.hidden = false;
          }
          return;
        }

        if (customPanel) {
          customPanel.hidden = true;
        }
        const [focusVal, breakVal] = preset.split('/');
        if (focusInput && focusVal) {
          focusInput.value = focusVal;
        }
        if (breakInput && breakVal) {
          breakInput.value = breakVal;
        }
      });
    });

    const startForm = screen.querySelector('[data-px-timer-start-form]');
    if (startForm) {
      startForm.addEventListener('submit', () => {
        if (window.PawgressSound) {
          window.PawgressSound.start();
        }
      });
    }

    const subjectSelect = screen.querySelector('[data-px-subject-select]');
    const subjectCustomWrap = screen.querySelector('[data-px-subject-custom-wrap]');
    const subjectCustomInput = screen.querySelector('[data-px-subject-custom-input]');
    if (subjectSelect && subjectCustomWrap && subjectCustomInput) {
      const syncSubjectInput = (shouldFocus) => {
        const isCustom = subjectSelect.value === '__new__';
        subjectCustomWrap.hidden = !isCustom;
        subjectCustomInput.disabled = !isCustom;
        if (isCustom && shouldFocus) {
          subjectCustomInput.focus();
        } else if (!isCustom) {
          subjectCustomInput.value = '';
        }
      };

      syncSubjectInput(false);
      subjectSelect.addEventListener('change', () => syncSubjectInput(true));
    }

    const notifyBtn = screen.querySelector('[data-px-notify-btn]');
    if (notifyBtn) {
      if (typeof Notification === 'undefined' || Notification.permission === 'granted' || Notification.permission === 'denied') {
        notifyBtn.hidden = true;
      } else {
        notifyBtn.hidden = false;
        notifyBtn.addEventListener('click', async () => {
          try {
            const perm = await Notification.requestPermission();
            if (perm === 'granted') {
              notifyBtn.hidden = true;
              if (window.PawgressToast) {
                window.PawgressToast.show('Notifikasi timer diaktifkan.', 'success');
              }
            }
          } catch (_e) {
            // ignore
          }
        });
      }
    }
  }

  function ensureTickerRunning() {
    if (tickInterval !== null) {
      return;
    }
    tickInterval = window.setInterval(tick, 250);
  }

  function bootTimer() {
    initTimerScreenControls();
    ensureTickerRunning();
    syncStateFromServer();
  }

  document.addEventListener('DOMContentLoaded', bootTimer);
  document.addEventListener('turbo:load', bootTimer);
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) {
      syncStateFromServer();
    }
  });
})();
