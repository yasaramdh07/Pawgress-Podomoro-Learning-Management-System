(function () {
  'use strict';

  const MAX_DIGITS = 10; // 9.999.999.999

  function extractDigits(raw) {
    const digits = String(raw || '').replace(/\D+/g, '').replace(/^0+(?=\d)/, '');
    return digits.slice(0, MAX_DIGITS);
  }

  function formatPlain(digits) {
    if (!digits) {
      return '';
    }
    return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function formatCompact(digits) {
    if (!digits) {
      return '';
    }
    const amount = parseInt(digits, 10);
    if (!Number.isFinite(amount) || amount < 1000) {
      return '';
    }

    const trimDec = (val) => {
      const text = (Math.round(val * 10) / 10).toFixed(1).replace('.', ',');
      return text.endsWith(',0') ? text.slice(0, -2) : text;
    };

    if (amount >= 1000000000) {
      return '±Rp' + trimDec(amount / 1000000000) + 'mi';
    }
    if (amount >= 1000000) {
      return '±Rp' + trimDec(amount / 1000000) + 'jt';
    }
    return '±Rp' + trimDec(amount / 1000) + 'rb';
  }

  function syncCompactHint(input, digits) {
    const field = input.closest('[data-px-money-field]');
    const hintEl = field ? field.querySelector('[data-px-money-compact]') : null;
    if (!hintEl) {
      return;
    }
    const label = formatCompact(digits);
    hintEl.textContent = label;
    hintEl.hidden = label === '';
  }

  function handleMoneyInput(input) {
    const raw = input.value;
    const caret = input.selectionStart ?? raw.length;
    const digitsBeforeCaret = raw.slice(0, caret).replace(/\D+/g, '').length;

    const digits = extractDigits(raw);
    const formatted = formatPlain(digits);

    if (input.value !== formatted) {
      input.value = formatted;

      let nextPos = 0;
      let seenDigits = 0;
      while (nextPos < formatted.length && seenDigits < digitsBeforeCaret) {
        if (/\d/.test(formatted[nextPos])) {
          seenDigits += 1;
        }
        nextPos += 1;
      }
      try {
        input.setSelectionRange(nextPos, nextPos);
      } catch (_e) {
        // ignore unsupported selection
      }
    }

    syncCompactHint(input, digits);
  }

  function initExistingInputs() {
    document.querySelectorAll('[data-px-money-input]').forEach((input) => {
      const digits = extractDigits(input.value);
      input.value = formatPlain(digits);
      syncCompactHint(input, digits);
    });
  }

  if (!window.__pawgressMoneyInputBound) {
    window.__pawgressMoneyInputBound = true;

    document.addEventListener('input', (event) => {
      const input = event.target;
      if (input && input.matches && input.matches('[data-px-money-input]')) {
        handleMoneyInput(input);
      }
    });

    // Kirim bilangan bulat tanpa titik ke server (desain-fase4.md 3.1)
    document.addEventListener('submit', (event) => {
      const form = event.target;
      if (!form || !form.querySelectorAll) {
        return;
      }
      const moneyInputs = form.querySelectorAll('[data-px-money-input]');
      moneyInputs.forEach((input) => {
        const digits = extractDigits(input.value);
        input.value = digits;
      });
    });

    document.addEventListener('DOMContentLoaded', initExistingInputs);
    document.addEventListener('turbo:load', initExistingInputs);
    document.addEventListener('turbo:render', initExistingInputs);
  }

  window.PawgressMoney = {
    extractDigits,
    formatPlain,
    formatCompact,
    parse(value) {
      const digits = extractDigits(value);
      return digits === '' ? 0 : parseInt(digits, 10);
    },
    formatRp(amount) {
      const safe = Math.max(0, Math.floor(Number(amount) || 0));
      return 'Rp' + formatPlain(String(safe));
    },
  };
})();
