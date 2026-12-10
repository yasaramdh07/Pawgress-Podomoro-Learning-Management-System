(function () {
  'use strict';

  const prefersReducedMotion = () =>
    window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  }

  function playIntroTyping(modal) {
    const textEl = modal.querySelector('[data-px-tidy-intro-wrap] [data-px-dialog-text]');
    if (!textEl) {
      return;
    }

    const fullText = textEl.dataset.pxOriginalIntro || textEl.textContent.trim();
    textEl.dataset.pxOriginalIntro = fullText;

    if (modal._pxIntroTimer) {
      clearInterval(modal._pxIntroTimer);
      modal._pxIntroTimer = null;
    }

    if (prefersReducedMotion()) {
      textEl.textContent = fullText;
      return;
    }

    textEl.textContent = '';
    let idx = 0;
    modal._pxIntroTimer = setInterval(() => {
      idx += 1;
      textEl.textContent = fullText.slice(0, idx);
      if (idx >= fullText.length) {
        clearInterval(modal._pxIntroTimer);
        modal._pxIntroTimer = null;
      }
    }, 24);
  }

  function showStep(modal, stepName) {
    modal.querySelectorAll('[data-px-tidy-step]').forEach((el) => {
      el.hidden = el.dataset.pxTidyStep !== stepName;
    });
    modal.querySelectorAll('[data-px-tidy-step-foot]').forEach((el) => {
      el.hidden = el.dataset.pxTidyStepFoot !== stepName;
    });
  }

  function announce(modal, message) {
    const liveEl = modal.querySelector('[data-px-tidy-live]');
    if (!liveEl) {
      return;
    }
    liveEl.textContent = '';
    window.setTimeout(() => {
      liveEl.textContent = message;
    }, 20);
  }

  function switchTab(modal, target) {
    modal.querySelectorAll('[data-px-tidy-tab]').forEach((tab) => {
      const active = tab.dataset.pxTidyTab === target;
      tab.classList.toggle('is-active', active);
      tab.setAttribute('aria-selected', active ? 'true' : 'false');
    });

    modal.querySelectorAll('[data-px-tidy-pane]').forEach((pane) => {
      const active = pane.dataset.pxTidyPane === target;
      pane.classList.toggle('is-hidden-mobile', !active);
    });
  }

  function setMode(modal, mode) {
    modal.dataset.pxSelectedMode = mode;
    modal.querySelectorAll('[data-px-tidy-mode]').forEach((btn) => {
      const selected = btn.dataset.pxTidyMode === mode;
      btn.classList.toggle('is-active', selected);
      btn.setAttribute('aria-checked', selected ? 'true' : 'false');
    });
  }

  function initNoteTidy() {
    const modal = document.querySelector('[data-px-tidy-modal]');
    if (!modal || modal.dataset.pxInit === '1') {
      return;
    }
    modal.dataset.pxInit = '1';

    let selectedMode = 'tidy';
    let lastResult = '';

    const openTrigger = document.querySelector('[data-px-modal-open="wabul-tidy-modal"]');
    if (openTrigger) {
      openTrigger.addEventListener('click', () => {
        showStep(modal, 'choose');
        setMode(modal, selectedMode);
        playIntroTyping(modal);
      });
    }

    const modeButtons = Array.from(modal.querySelectorAll('[data-px-tidy-mode]'));
    modeButtons.forEach((btn, idx) => {
      btn.addEventListener('click', () => {
        selectedMode = btn.dataset.pxTidyMode || 'tidy';
        setMode(modal, selectedMode);
      });

      btn.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
          event.preventDefault();
          const next = modeButtons[(idx + 1) % modeButtons.length];
          if (next) {
            selectedMode = next.dataset.pxTidyMode || 'tidy';
            setMode(modal, selectedMode);
            next.focus();
          }
        }
      });
    });

    const tabs = Array.from(modal.querySelectorAll('[data-px-tidy-tab]'));
    tabs.forEach((tab, idx) => {
      tab.addEventListener('click', () => {
        switchTab(modal, tab.dataset.pxTidyTab || 'result');
      });

      tab.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
          event.preventDefault();
          const next = tabs[(idx + 1) % tabs.length];
          if (next) {
            switchTab(modal, next.dataset.pxTidyTab || 'result');
            next.focus();
          }
        }
      });
    });

    modal.querySelectorAll('[data-px-tidy-retry]').forEach((btn) => {
      btn.addEventListener('click', () => {
        showStep(modal, 'choose');
        const focusBtn = modal.querySelector('[data-px-tidy-mode].is-active') || modeButtons[0];
        focusBtn?.focus();
      });
    });

    const runBtn = modal.querySelector('[data-px-tidy-run]');
    if (runBtn) {
      runBtn.addEventListener('click', async () => {
        const url = modal.dataset.pxTidyUrl;
        const context = modal.dataset.pxTidyContext;
        if (!url) {
          return;
        }

        const payload = { mode: selectedMode };
        if (context === 'form') {
          const contentField = document.getElementById('px-textarea-content');
          payload.content = contentField ? contentField.value : '';
        }

        showStep(modal, 'loading');
        announce(modal, 'Wabul lagi baca catatanmu...');

        try {
          const response = await fetch(url, {
            method: 'POST',
            headers: {
              Accept: 'application/json',
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': csrfToken(),
              'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(payload),
          });

          const data = await response.json().catch(() => ({}));
          if (!response.ok || typeof data.result !== 'string') {
            const errEl = modal.querySelector('[data-px-tidy-error-text]');
            const errMsg = data.message || 'Wabul belum bisa membaca catatan ini. Coba lagi sebentar lagi.';
            if (errEl) {
              errEl.textContent = errMsg;
            }
            showStep(modal, 'error');
            announce(modal, errMsg);
            return;
          }

          lastResult = data.result;
          const origEl = modal.querySelector('[data-px-tidy-original]');
          const resEl = modal.querySelector('[data-px-tidy-result]');
          if (origEl) {
            origEl.textContent = typeof data.original === 'string' ? data.original : '';
          }
          if (resEl) {
            resEl.textContent = lastResult;
          }

          modal.querySelectorAll('[data-px-tidy-hidden-content]').forEach((el) => {
            el.value = lastResult;
          });
          modal.querySelectorAll('[data-px-tidy-hidden-mode]').forEach((el) => {
            el.value = selectedMode;
          });

          showStep(modal, 'result');
          switchTab(modal, 'result');
          announce(modal, 'Hasil Wabul siap dibandingkan.');

          const focusTarget = modal.querySelector('[data-px-tidy-apply-draft], [data-px-tidy-apply-form] button');
          focusTarget?.focus();
        } catch (_err) {
          const errEl = modal.querySelector('[data-px-tidy-error-text]');
          const errMsg = 'Wabul belum bisa membaca catatan ini. Coba lagi sebentar lagi.';
          if (errEl) {
            errEl.textContent = errMsg;
          }
          showStep(modal, 'error');
          announce(modal, errMsg);
        }
      });
    }

    const applyDraftBtn = modal.querySelector('[data-px-tidy-apply-draft]');
    if (applyDraftBtn) {
      applyDraftBtn.addEventListener('click', () => {
        const contentField = document.getElementById('px-textarea-content');
        if (contentField && lastResult !== '') {
          contentField.value = lastResult;
        }

        const sourceInput = document.querySelector('[data-px-tidy-source]');
        if (sourceInput) {
          sourceInput.value = selectedMode === 'summary' ? 'ai_summary' : 'ai_tidy';
        }

        modal.hidden = true;
        if (window.PawgressToast) {
          window.PawgressToast.show('Hasil Wabul dimasukkan ke formulir. Klik Simpan untuk menyimpan.', 'info');
        }
        contentField?.focus();
      });
    }
  }

  document.addEventListener('DOMContentLoaded', initNoteTidy);
  document.addEventListener('turbo:load', initNoteTidy);
})();
