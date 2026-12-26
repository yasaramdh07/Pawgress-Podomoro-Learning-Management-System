(function () {
  'use strict';

  function initSavingsDetail() {
    document.querySelectorAll('[data-px-savings-detail]').forEach(function (root) {
      if (root.dataset.pxDetailInit === '1') {
        return;
      }
      root.dataset.pxDetailInit = '1';

      // 1. Tab aksesibel (role="tablist" + navigasi panah kiri/kanan/Home/End)
      var tablist = root.querySelector('[role="tablist"]');
      if (tablist) {
        var tabs = Array.from(tablist.querySelectorAll('[role="tab"]'));

        var activateTab = function (targetTab, moveFocus) {
          var tabKey = targetTab.getAttribute('data-px-tab');
          tabs.forEach(function (tab) {
            var isSelected = tab === targetTab;
            tab.classList.toggle('is-active', isSelected);
            tab.setAttribute('aria-selected', isSelected ? 'true' : 'false');
            tab.setAttribute('tabindex', isSelected ? '0' : '-1');

            var panelId = tab.getAttribute('aria-controls');
            var panel = panelId ? document.getElementById(panelId) : null;
            if (panel) {
              panel.hidden = !isSelected;
            }
          });

          if (moveFocus) {
            targetTab.focus();
          }

          if (tabKey && window.history && typeof window.history.replaceState === 'function') {
            var url = new URL(window.location.href);
            url.searchParams.set('tab', tabKey);
            window.history.replaceState({}, '', url.toString());
          }
        };

        tabs.forEach(function (tab, index) {
          tab.addEventListener('click', function () {
            activateTab(tab, false);
          });

          tab.addEventListener('keydown', function (event) {
            var nextIdx = null;
            if (event.key === 'ArrowRight') {
              nextIdx = (index + 1) % tabs.length;
            } else if (event.key === 'ArrowLeft') {
              nextIdx = (index - 1 + tabs.length) % tabs.length;
            } else if (event.key === 'Home') {
              nextIdx = 0;
            } else if (event.key === 'End') {
              nextIdx = tabs.length - 1;
            }

            if (nextIdx !== null) {
              event.preventDefault();
              activateTab(tabs[nextIdx], true);
            }
          });
        });
      }

      // 2. Pemilih penyetor (chip [Kamu] / [Pasangan]) di dalam form modal setoran
      document.querySelectorAll('[data-px-contrib-form]').forEach(function (form) {
        if (form.dataset.pxContribInit === '1') {
          return;
        }
        form.dataset.pxContribInit = '1';

        var hiddenUser = form.querySelector('[data-px-contrib-user-input]');
        var chips = Array.from(form.querySelectorAll('[data-px-contrib-user-chip]'));

        var selectUser = function (userId) {
          var targetStr = String(userId);
          if (hiddenUser) {
            hiddenUser.value = targetStr;
          }
          chips.forEach(function (chip) {
            var active = chip.getAttribute('data-px-contrib-user-chip') === targetStr;
            chip.classList.toggle('is-active', active);
            chip.setAttribute('aria-pressed', active ? 'true' : 'false');
          });
        };

        chips.forEach(function (chip) {
          chip.addEventListener('click', function () {
            selectUser(chip.getAttribute('data-px-contrib-user-chip'));
          });
        });

        form._pxSelectContribUser = selectUser;
      });

      // 3. Klik baris setoran atau tombol "Ubah" di menu titik tiga -> buka modal Ubah Setoran
      var editModal = document.getElementById('modal-edit-contribution');
      var editForm = document.getElementById('form-edit-contribution');

      root.addEventListener('click', function (event) {
        var trigger = event.target.closest('[data-px-edit-contrib]');
        if (!trigger || !editModal || !editForm) {
          return;
        }

        event.preventDefault();

        // Tutup menu titik tiga yang terbuka
        var openDetails = trigger.closest('details.px-dots-menu');
        if (openDetails) {
          openDetails.removeAttribute('open');
        }

        var updateUrl = trigger.getAttribute('data-update-url') || '';
        var contribId = trigger.getAttribute('data-contrib-id') || '';
        var userId = trigger.getAttribute('data-user-id') || '';
        var amount = trigger.getAttribute('data-amount') || '';
        var date = trigger.getAttribute('data-date') || '';
        var note = trigger.getAttribute('data-note') || '';
        var lockVersion = trigger.getAttribute('data-lock-version') || '0';

        editForm.setAttribute('action', updateUrl);

        var idField = editForm.querySelector('input[name="_contrib_id"]');
        if (idField) {
          idField.value = contribId;
        }

        var lockField = editForm.querySelector('input[name="lock_version"]');
        if (lockField) {
          lockField.value = lockVersion;
        }

        if (typeof editForm._pxSelectContribUser === 'function' && userId) {
          editForm._pxSelectContribUser(userId);
        }

        var amountInput = editForm.querySelector('input[name="amount"]');
        if (amountInput) {
          amountInput.value = window.PawgressMoney ? window.PawgressMoney.formatDigits(amount) : amount;
          amountInput.dispatchEvent(new Event('input', { bubbles: true }));
        }

        var dateInput = editForm.querySelector('input[name="contributed_on"]');
        if (dateInput) {
          dateInput.value = date;
        }

        var noteInput = editForm.querySelector('input[name="note"]');
        if (noteInput) {
          noteInput.value = note;
        }

        if (trigger.id) {
          editModal.dataset.pxReturnFocus = trigger.id;
        }
        editModal.hidden = false;
        if (amountInput) {
          amountInput.focus();
        }
      });

      // 4. Unduh PDF on-demand dengan indikator memuat & penanganan galat via toast
      root.querySelectorAll('[data-px-export-pdf]').forEach(function (exportBtn) {
        if (exportBtn.dataset.pxPdfBound === '1') {
          return;
        }
        exportBtn.dataset.pxPdfBound = '1';

        exportBtn.addEventListener('click', async function (event) {
          if (typeof window.fetch !== 'function' || !window.URL || typeof window.URL.createObjectURL !== 'function') {
            return;
          }

          event.preventDefault();
          if (exportBtn.dataset.pxLoading === '1') {
            return;
          }

          var url = exportBtn.getAttribute('href');
          if (!url) {
            return;
          }

          var labelEl = exportBtn.querySelector('[data-px-export-pdf-label]');
          var originalLabel = labelEl ? labelEl.textContent : 'Ekspor PDF';
          var fallbackFilename = exportBtn.getAttribute('data-filename') || 'celengan.pdf';

          exportBtn.dataset.pxLoading = '1';
          exportBtn.classList.add('is-disabled');
          exportBtn.setAttribute('aria-busy', 'true');
          if (labelEl) {
            labelEl.textContent = 'Menyiapkan...';
          }

          try {
            var response = await window.fetch(url, {
              method: 'GET',
              credentials: 'same-origin',
              headers: {
                'X-Px-Pdf-Fetch': '1',
                'Accept': 'application/pdf, application/json'
              }
            });

            var contentType = (response.headers.get('content-type') || '').toLowerCase();

            if (!response.ok || contentType.indexOf('application/pdf') === -1) {
              var errorMsg = response.status === 429
                ? 'Terlalu sering mengekspor PDF. Coba lagi dalam satu menit.'
                : 'PDF gagal dibuat. Coba lagi sebentar lagi.';

              if (contentType.indexOf('application/json') !== -1) {
                try {
                  var payload = await response.json();
                  if (payload && typeof payload.message === 'string' && payload.message.trim() !== '' && response.status !== 500) {
                    errorMsg = response.status === 429
                      ? 'Terlalu sering mengekspor PDF. Coba lagi dalam satu menit.'
                      : payload.message;
                  }
                } catch (_jsonErr) {
                  // pakai pesan bawaan
                }
              }

              if (window.PawgressToast && typeof window.PawgressToast.show === 'function') {
                window.PawgressToast.show(errorMsg, 'danger');
              }
              return;
            }

            var disposition = response.headers.get('content-disposition') || '';
            var filenameMatch = disposition.match(/filename\*?=(?:UTF-8''|")?([^";\r\n]+)/i);
            var downloadName = filenameMatch && filenameMatch[1]
              ? decodeURIComponent(filenameMatch[1].trim())
              : fallbackFilename;

            var blob = await response.blob();
            var objectUrl = window.URL.createObjectURL(blob);
            var tempLink = document.createElement('a');
            tempLink.href = objectUrl;
            tempLink.download = downloadName;
            tempLink.style.display = 'none';
            document.body.appendChild(tempLink);
            tempLink.click();
            tempLink.remove();
            window.setTimeout(function () {
              window.URL.revokeObjectURL(objectUrl);
            }, 1000);
          } catch (_err) {
            if (window.PawgressToast && typeof window.PawgressToast.show === 'function') {
              window.PawgressToast.show('PDF gagal dibuat. Coba lagi sebentar lagi.', 'danger');
            }
          } finally {
            delete exportBtn.dataset.pxLoading;
            exportBtn.classList.remove('is-disabled');
            exportBtn.removeAttribute('aria-busy');
            if (labelEl) {
              labelEl.textContent = originalLabel;
            }
          }
        });
      });
    });

    // Tutup menu titik tiga saat klik di luar
    if (document.documentElement.dataset.pxDotsBound !== '1') {
      document.documentElement.dataset.pxDotsBound = '1';
      document.addEventListener('click', function (event) {
        document.querySelectorAll('details.px-dots-menu[open]').forEach(function (menu) {
          if (!menu.contains(event.target)) {
            menu.removeAttribute('open');
          }
        });
      });
    }
  }

  document.addEventListener('DOMContentLoaded', initSavingsDetail);
  document.addEventListener('turbo:load', initSavingsDetail);
})();
