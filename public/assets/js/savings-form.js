(function () {
  'use strict';

  function parseDigits(val) {
    const digits = String(val || '').replace(/\D+/g, '');
    if (!digits) {
      return 0;
    }
    const num = parseInt(digits.slice(0, 10), 10);
    return Number.isFinite(num) ? num : 0;
  }

  function formatPlain(amount) {
    const safe = Math.max(0, Math.floor(Number(amount) || 0));
    return String(safe).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function splitPortions(amount, shares, smallestId) {
    const entries = Object.entries(shares).map(([uid, pct]) => [parseInt(uid, 10), parseInt(pct, 10) || 0]);
    entries.sort((a, b) => a[0] - b[0]);

    const portions = {};
    let assigned = 0;
    entries.forEach(([uid, pct]) => {
      const part = Math.floor((amount * pct) / 100);
      portions[uid] = part;
      assigned += part;
    });

    const rem = amount - assigned;
    if (rem > 0) {
      for (let i = 0; i < entries.length; i += 1) {
        if (entries[i][1] > 0) {
          const targetId = entries[i][0] === smallestId ? smallestId : entries[i][0];
          portions[targetId] = (portions[targetId] || 0) + rem;
          break;
        }
      }
    }
    return portions;
  }

  function initSavingsForm() {
    const form = document.querySelector('[data-px-savings-form]');
    if (!form || form.dataset.pxInit === '1') {
      return;
    }
    form.dataset.pxInit = '1';

    const meId = parseInt(form.dataset.meId || '0', 10);
    const partnerId = parseInt(form.dataset.partnerId || '0', 10);
    const smallestId = partnerId > 0 ? Math.min(meId, partnerId) : meId;
    const todayWib = form.dataset.todayWib || '';

    const categoryInput = form.querySelector('[data-px-category-input]');
    const categoryChips = form.querySelectorAll('[data-px-category-chip]');
    const activityInput = form.querySelector('[data-px-activity-date]');
    const deadlineInput = form.querySelector('[data-px-deadline]');
    const copyDateBtn = form.querySelector('[data-px-copy-activity-date]');
    const warnDeadlineAfter = form.querySelector('[data-px-warn-deadline-after]');
    const warnActivityPast = form.querySelector('[data-px-warn-activity-past]');
    const manualWrap = form.querySelector('[data-px-manual-target-wrap]');
    const manualInput = manualWrap ? manualWrap.querySelector('[data-px-money-input]') : null;
    const manualIgnoredNote = form.querySelector('[data-px-manual-ignored-note]');

    const repeaterList = form.querySelector('[data-px-items-list]');
    const addBtn = form.querySelector('[data-px-add-item]');
    const template = document.getElementById('px-savings-item-template');

    const sumTotalEl = form.querySelector('[data-px-sum-total]');
    const sumMeEl = form.querySelector('[data-px-sum-me]');
    const sumPartnerEl = form.querySelector('[data-px-sum-partner]');

    let nextIndex = repeaterList ? repeaterList.querySelectorAll('[data-px-item-row]').length : 0;

    categoryChips.forEach((chip) => {
      chip.addEventListener('click', () => {
        const val = chip.dataset.pxCategoryChip;
        if (categoryInput) {
          categoryInput.value = val;
        }
        categoryChips.forEach((c) => {
          const active = c === chip;
          c.classList.toggle('is-active', active);
          c.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
      });
    });

    function syncDateWarnings() {
      const actVal = activityInput ? activityInput.value : '';
      const deadVal = deadlineInput ? deadlineInput.value : '';

      if (copyDateBtn) {
        copyDateBtn.hidden = !actVal || actVal === deadVal;
      }
      if (warnDeadlineAfter) {
        warnDeadlineAfter.hidden = !(actVal && deadVal && deadVal > actVal);
      }
      if (warnActivityPast) {
        warnActivityPast.hidden = !(actVal && todayWib && actVal < todayWib);
      }
    }

    if (copyDateBtn && activityInput && deadlineInput) {
      copyDateBtn.addEventListener('click', () => {
        if (activityInput.value) {
          deadlineInput.value = activityInput.value;
          syncDateWarnings();
        }
      });
    }

    activityInput?.addEventListener('change', syncDateWarnings);
    deadlineInput?.addEventListener('change', syncDateWarnings);

    function syncRowBearerUI(row) {
      const modeInput = row.querySelector('[data-px-bearer-mode]');
      const mode = modeInput ? modeInput.value : 'even';
      const customBox = row.querySelector('[data-px-custom-shares]');
      const mePctInput = row.querySelector('[data-px-share-pct="me"]');
      const partnerPctInput = row.querySelector('[data-px-share-pct="partner"]');
      const previewFillMe = row.querySelector('[data-px-share-bar-me]');
      const warnPct = row.querySelector('[data-px-warn-percent]');

      row.querySelectorAll('[data-px-bearer-btn]').forEach((btn) => {
        const active = btn.dataset.pxBearerBtn === mode;
        btn.classList.toggle('is-active', active);
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
      });

      if (mode === 'me') {
        if (mePctInput) mePctInput.value = '100';
        if (partnerPctInput) partnerPctInput.value = '0';
      } else if (mode === 'partner') {
        if (mePctInput) mePctInput.value = '0';
        if (partnerPctInput) partnerPctInput.value = '100';
      } else if (mode === 'even') {
        if (mePctInput) mePctInput.value = partnerId > 0 ? '50' : '100';
        if (partnerPctInput) partnerPctInput.value = partnerId > 0 ? '50' : '0';
      }

      if (customBox) {
        customBox.hidden = mode !== 'custom';
      }

      const mePct = Math.max(0, Math.min(100, parseInt(mePctInput?.value || '0', 10) || 0));
      const partnerPct = partnerId > 0 ? Math.max(0, Math.min(100, parseInt(partnerPctInput?.value || '0', 10) || 0)) : 0;
      const sum = mePct + partnerPct;

      if (previewFillMe) {
        const safePct = sum > 0 ? Math.round((mePct / sum) * 100) : 50;
        previewFillMe.style.width = safePct + '%';
      }

      if (warnPct) {
        warnPct.hidden = sum === 100;
      }
    }

    function bindItemRow(row) {
      if (row.dataset.pxRowInit === '1') {
        return;
      }
      row.dataset.pxRowInit = '1';

      const modeInput = row.querySelector('[data-px-bearer-mode]');
      const mePctInput = row.querySelector('[data-px-share-pct="me"]');
      const partnerPctInput = row.querySelector('[data-px-share-pct="partner"]');
      const removeBtn = row.querySelector('[data-px-remove-item]');

      row.querySelectorAll('[data-px-bearer-btn]').forEach((btn) => {
        btn.addEventListener('click', () => {
          if (modeInput) {
            modeInput.value = btn.dataset.pxBearerBtn;
          }
          syncRowBearerUI(row);
          recalcSummary();
        });
      });

      if (mePctInput && partnerPctInput) {
        mePctInput.addEventListener('input', () => {
          const raw = parseInt(mePctInput.value, 10);
          if (Number.isFinite(raw) && raw >= 0 && raw <= 100) {
            partnerPctInput.value = String(100 - raw);
          }
          syncRowBearerUI(row);
          recalcSummary();
        });

        partnerPctInput.addEventListener('input', () => {
          const raw = parseInt(partnerPctInput.value, 10);
          if (Number.isFinite(raw) && raw >= 0 && raw <= 100) {
            mePctInput.value = String(100 - raw);
          }
          syncRowBearerUI(row);
          recalcSummary();
        });
      }

      removeBtn?.addEventListener('click', () => {
        row.remove();
        recalcSummary();
      });

      syncRowBearerUI(row);
    }

    function recalcSummary() {
      let budgetedTotal = 0;
      let hasBudgeted = false;
      let meTotal = 0;
      let partnerTotal = 0;

      const rows = repeaterList ? repeaterList.querySelectorAll('[data-px-item-row]') : [];
      rows.forEach((row) => {
        const estInput = row.querySelector('[data-px-item-estimate]');
        const est = parseDigits(estInput ? estInput.value : '');
        const mePct = parseInt(row.querySelector('[data-px-share-pct="me"]')?.value || '0', 10) || 0;
        const partnerPct = partnerId > 0
          ? (parseInt(row.querySelector('[data-px-share-pct="partner"]')?.value || '0', 10) || 0)
          : 0;

        if (est > 0) {
          hasBudgeted = true;
          budgetedTotal += est;
          if (mePct + partnerPct === 100) {
            const shares = { [meId]: mePct };
            if (partnerId > 0) {
              shares[partnerId] = partnerPct;
            }
            const split = splitPortions(est, shares, smallestId);
            meTotal += split[meId] || 0;
            if (partnerId > 0) {
              partnerTotal += split[partnerId] || 0;
            }
          }
        }
      });

      if (manualWrap) {
        manualWrap.classList.toggle('px-field--dimmed', hasBudgeted);
      }
      if (manualIgnoredNote) {
        manualIgnoredNote.hidden = !hasBudgeted;
      }

      let displayTotal = budgetedTotal;
      if (!hasBudgeted && manualInput) {
        const manualVal = parseDigits(manualInput.value);
        if (manualVal > 0) {
          displayTotal = manualVal;
          const evenShares = partnerId > 0 ? { [meId]: 50, [partnerId]: 50 } : { [meId]: 100 };
          const split = splitPortions(manualVal, evenShares, smallestId);
          meTotal = split[meId] || 0;
          partnerTotal = partnerId > 0 ? (split[partnerId] || 0) : 0;
        }
      }

      if (sumTotalEl) sumTotalEl.textContent = formatPlain(displayTotal);
      if (sumMeEl) sumMeEl.textContent = formatPlain(meTotal);
      if (sumPartnerEl) sumPartnerEl.textContent = formatPlain(partnerTotal);
    }

    repeaterList?.querySelectorAll('[data-px-item-row]').forEach(bindItemRow);

    addBtn?.addEventListener('click', () => {
      if (!template || !repeaterList) {
        return;
      }
      const html = template.innerHTML.replace(/__INDEX__/g, String(nextIndex));
      nextIndex += 1;
      const wrapper = document.createElement('div');
      wrapper.innerHTML = html.trim();
      const row = wrapper.firstElementChild;
      if (row) {
        repeaterList.appendChild(row);
        bindItemRow(row);
        recalcSummary();
        row.querySelector('input[type="text"]')?.focus();
      }
    });

    form.addEventListener('input', (event) => {
      if (event.target && event.target.matches('[data-px-money-input]')) {
        window.setTimeout(recalcSummary, 0);
      }
    });

    syncDateWarnings();
    recalcSummary();
  }

  if (!window.__pawgressSavingsFormBound) {
    window.__pawgressSavingsFormBound = true;
    document.addEventListener('DOMContentLoaded', initSavingsForm);
    document.addEventListener('turbo:load', initSavingsForm);
    document.addEventListener('turbo:render', initSavingsForm);
  }

  if (document.readyState !== 'loading') {
    initSavingsForm();
  }
})();
