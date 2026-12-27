/**
 * Pengikat interaksi dasar komponen UI Alat (dropzone keyboard/seret & slider nilai langsung)
 * yang terhubung ke instance createLifecycle() halaman aktif.
 */

export function bindToolUiControls(rootEl, lifecycle, callbacks = {}) {
  if (!rootEl || !lifecycle) {
    return;
  }

  // 1. Dropzone: klik, Enter/Spasi keyboard, seret berkas, dan tombol "Tambah berkas" / "Foto langsung"
  rootEl.querySelectorAll('[data-px-dropzone]').forEach((zone) => {
    const fileInput = zone.querySelector('[data-px-dropzone-input]');
    const box = zone.querySelector('[data-px-dropzone-box]');
    const addMoreBtn = zone.querySelector('[data-px-dropzone-add]');
    const cameraBtn = zone.querySelector('[data-px-dropzone-camera]');
    const cameraInput = zone.querySelector('[data-px-dropzone-camera-input]');

    const openPicker = () => {
      if (fileInput && !fileInput.disabled) {
        fileInput.value = '';
        fileInput.click();
      }
    };

    if (box) {
      lifecycle.listen(box, 'click', (event) => {
        if (event.target.closest('button, input, a')) {
          return;
        }
        openPicker();
      });

      lifecycle.listen(box, 'keydown', (event) => {
        if (event.key === 'Enter' || event.key === ' ') {
          event.preventDefault();
          openPicker();
        }
      });

      lifecycle.listen(box, 'dragenter', (event) => {
        event.preventDefault();
        box.classList.add('is-dragover');
      });

      lifecycle.listen(box, 'dragover', (event) => {
        event.preventDefault();
        box.classList.add('is-dragover');
      });

      lifecycle.listen(box, 'dragleave', (event) => {
        if (!box.contains(event.relatedTarget)) {
          box.classList.remove('is-dragover');
        }
      });

      lifecycle.listen(box, 'drop', (event) => {
        event.preventDefault();
        box.classList.remove('is-dragover');
        const files = event.dataTransfer ? Array.from(event.dataTransfer.files || []) : [];
        if (files.length > 0 && typeof callbacks.onFilesSelected === 'function') {
          callbacks.onFilesSelected(files, zone);
        }
      });
    }

    if (addMoreBtn) {
      lifecycle.listen(addMoreBtn, 'click', () => {
        openPicker();
      });
    }

    if (fileInput) {
      lifecycle.listen(fileInput, 'change', () => {
        const files = Array.from(fileInput.files || []);
        if (files.length > 0 && typeof callbacks.onFilesSelected === 'function') {
          callbacks.onFilesSelected(files, zone);
        }
      });
    }

    if (cameraBtn && cameraInput) {
      lifecycle.listen(cameraBtn, 'click', () => {
        if (!cameraInput.disabled) {
          cameraInput.value = '';
          cameraInput.click();
        }
      });

      lifecycle.listen(cameraInput, 'change', () => {
        const files = Array.from(cameraInput.files || []);
        if (files.length > 0 && typeof callbacks.onFilesSelected === 'function') {
          callbacks.onFilesSelected(files, zone);
        }
      });
    }
  });

  // 2. Slider kualitas: perbarui teks nilai langsung saat digeser / panah keyboard
  rootEl.querySelectorAll('[data-px-slider]').forEach((wrap) => {
    const input = wrap.querySelector('[data-px-slider-input]');
    const output = wrap.querySelector('[data-px-slider-value]');
    const prefix = wrap.dataset.pxSliderPrefix || '';
    const suffix = wrap.dataset.pxSliderSuffix || '';

    if (!input || !output) {
      return;
    }

    const syncLabel = () => {
      output.textContent = `${prefix}${input.value}${suffix}`;
    };

    syncLabel();
    lifecycle.listen(input, 'input', syncLabel);
  });
}
