/**
 * Pembantu DOM bersama untuk halaman Alat (baris berkas dengan Naik/Turun/Hapus + seret di laptop,
 * pengumuman aria-live, panel progres, kartu hasil, dan pergantian ekspresi Wabul kecil).
 */

import { middleEllipsis } from './core/format.js';

const WABUL_MOOD_PATHS = Object.freeze({
  happy: '/assets/brand/wabul/wabul-happy.svg',
  focus: '/assets/brand/wabul/wabul-focus.svg',
  excited: '/assets/brand/wabul/wabul-excited.svg',
  sad: '/assets/brand/wabul/wabul-sad.svg',
});

const svgCache = new Map();

export async function setHeaderWabulMood(rootEl, mood) {
  const holder = rootEl ? rootEl.querySelector('[data-px-tool-wabul]') : null;
  const path = WABUL_MOOD_PATHS[mood] || WABUL_MOOD_PATHS.happy;
  if (!holder) {
    return;
  }

  try {
    let rawSvg = svgCache.get(path);
    if (!rawSvg) {
      const res = await fetch(path, { credentials: 'same-origin' });
      if (!res.ok) {
        return;
      }
      rawSvg = await res.text();
      svgCache.set(path, rawSvg);
    }
    const sized = rawSvg.replace(
      /<svg\b([^>]*)>/i,
      '<svg width="40" height="40" aria-hidden="true"$1>'
    );
    holder.innerHTML = sized;
  } catch (_err) {
    // abaikan
  }
}

export function announceLive(rootEl, text) {
  const liveEl = rootEl ? rootEl.querySelector('[data-px-tool-live]') : null;
  if (liveEl) {
    liveEl.textContent = '';
    window.setTimeout(() => {
      liveEl.textContent = text;
    }, 20);
  }
}

export function showToolError(rootEl, message) {
  const box = rootEl ? rootEl.querySelector('[data-px-tool-error]') : null;
  const txt = rootEl ? rootEl.querySelector('[data-px-tool-error-text]') : null;
  if (!box || !txt) {
    return;
  }
  if (!message) {
    box.hidden = true;
    txt.textContent = '';
    return;
  }
  txt.textContent = message;
  box.hidden = false;
  setHeaderWabulMood(rootEl, 'sad');
}

export function setStepEnabled(rootEl, stepNumber, enabled) {
  const card = rootEl ? rootEl.querySelector(`[data-px-tool-step="${stepNumber}"]`) : null;
  if (!card) {
    return;
  }
  card.classList.toggle('px-tool-step--disabled', !enabled);
  if (stepNumber === 2) {
    const fieldset = card.querySelector('[data-px-tool-options]');
    if (fieldset) {
      fieldset.disabled = !enabled;
    }
  }
}

export function setProgressVisible(rootEl, visible, percent = 0, message = '') {
  const panel = rootEl ? rootEl.querySelector('[data-px-progress-panel]') : null;
  const placeholder = rootEl ? rootEl.querySelector('[data-px-tool-result-placeholder]') : null;
  if (!panel) {
    return;
  }
  panel.hidden = !visible;
  if (visible && placeholder) {
    placeholder.hidden = true;
  }

  const barWrap = panel.querySelector('[data-px-progress-bar]');
  const fill = barWrap ? barWrap.querySelector('i') : null;
  const textEl = panel.querySelector('[data-px-progress-text]');

  if (barWrap) {
    barWrap.setAttribute('aria-valuenow', String(percent));
  }
  if (fill) {
    fill.style.setProperty('--value', `${percent}%`);
  }
  if (textEl && message) {
    textEl.textContent = message;
  }
}

export function showResultCard(rootEl, { title = 'Selesai!', summary = '', downloadLabel = 'Unduh', onDownload, onOpenTab, onReset }) {
  const card = rootEl ? rootEl.querySelector('[data-px-result-card]') : null;
  const placeholder = rootEl ? rootEl.querySelector('[data-px-tool-result-placeholder]') : null;
  if (!card) {
    return;
  }

  setProgressVisible(rootEl, false);
  setStepEnabled(rootEl, 3, true);
  if (placeholder) {
    placeholder.hidden = true;
  }

  const titleEl = card.querySelector('[data-px-result-title]');
  const sumEl = card.querySelector('[data-px-result-summary]');
  const dlBtn = card.querySelector('[data-px-result-download]');
  const dlLabel = card.querySelector('[data-px-result-download-label]');
  const openTabBtn = card.querySelector('[data-px-result-open-tab]');
  const resetBtn = card.querySelector('[data-px-result-reset]');

  if (titleEl) {
    titleEl.textContent = title;
  }
  if (sumEl) {
    sumEl.textContent = summary;
  }
  if (dlLabel) {
    dlLabel.textContent = downloadLabel;
  }

  if (dlBtn) {
    dlBtn.onclick = typeof onDownload === 'function' ? onDownload : null;
  }
  if (openTabBtn) {
    openTabBtn.hidden = typeof onOpenTab !== 'function';
    openTabBtn.onclick = typeof onOpenTab === 'function' ? onOpenTab : null;
  }
  if (resetBtn) {
    resetBtn.onclick = typeof onReset === 'function' ? onReset : null;
  }

  card.hidden = false;
  setHeaderWabulMood(rootEl, 'excited');
}

export function hideResultCard(rootEl) {
  const card = rootEl ? rootEl.querySelector('[data-px-result-card]') : null;
  const placeholder = rootEl ? rootEl.querySelector('[data-px-tool-result-placeholder]') : null;
  if (card) {
    card.hidden = true;
  }
  if (placeholder) {
    placeholder.hidden = false;
  }
}

/**
 * Render daftar baris berkas yang mendukung tombol Naik / Turun / Hapus + seret urutan di laptop.
 *
 * @param {HTMLElement} listEl
 * @param {Array<{ id: string, name: string, meta: string, thumbUrl?: string|null }>} items
 * @param {{
 *   onMove: (fromIdx: number, toIdx: number) => void,
 *   onRemove: (idx: number) => void
 * }} handlers
 */
export function renderSortableFileRows(listEl, items, handlers) {
  if (!listEl) {
    return;
  }

  listEl.innerHTML = '';
  let dragFromIndex = null;

  items.forEach((item, index) => {
    const row = document.createElement('div');
    row.className = 'px-file-row';
    row.dataset.pxFileRow = '';
    row.draggable = items.length > 1;

    const lead = document.createElement('div');
    lead.className = 'px-file-row__lead';

    const grip = document.createElement('span');
    grip.className = 'px-file-row__grip';
    grip.setAttribute('aria-hidden', 'true');
    grip.title = 'Seret untuk mengurutkan';
    grip.textContent = '::';

    const thumb = document.createElement('div');
    thumb.className = 'px-file-row__thumb';
    if (item.thumbUrl) {
      const img = document.createElement('img');
      img.src = item.thumbUrl;
      img.alt = item.thumbAlt || '';
      img.width = 48;
      img.height = 48;
      thumb.appendChild(img);
    } else {
      thumb.textContent = item.badgeText || 'PDF';
    }

    const info = document.createElement('div');
    info.className = 'px-file-row__info';

    const nameEl = document.createElement('strong');
    nameEl.className = 'px-file-row__name';
    nameEl.title = item.name;
    nameEl.textContent = middleEllipsis(item.name, 32);

    const metaEl = document.createElement('span');
    metaEl.className = 'px-caption';
    metaEl.textContent = item.meta;

    info.append(nameEl, metaEl);
    lead.append(grip, thumb, info);

    const controls = document.createElement('div');
    controls.className = 'px-file-row__controls';

    const upBtn = document.createElement('button');
    upBtn.type = 'button';
    upBtn.className = 'px-file-row__btn';
    upBtn.disabled = index === 0;
    upBtn.setAttribute('aria-label', `Naikkan ${item.name}`);
    upBtn.innerHTML = '<svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" shape-rendering="crispEdges"><rect x="7" y="2" width="2" height="12"/><rect x="5" y="4" width="6" height="2"/><rect x="3" y="6" width="2" height="2"/><rect x="11" y="6" width="2" height="2"/></svg>';
    upBtn.addEventListener('click', () => handlers.onMove(index, index - 1));

    const downBtn = document.createElement('button');
    downBtn.type = 'button';
    downBtn.className = 'px-file-row__btn';
    downBtn.disabled = index === items.length - 1;
    downBtn.setAttribute('aria-label', `Turunkan ${item.name}`);
    downBtn.innerHTML = '<svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" shape-rendering="crispEdges"><rect x="7" y="2" width="2" height="12"/><rect x="5" y="10" width="6" height="2"/><rect x="3" y="8" width="2" height="2"/><rect x="11" y="8" width="2" height="2"/></svg>';
    downBtn.addEventListener('click', () => handlers.onMove(index, index + 1));

    const delBtn = document.createElement('button');
    delBtn.type = 'button';
    delBtn.className = 'px-file-row__btn px-file-row__btn--danger';
    delBtn.setAttribute('aria-label', `Hapus ${item.name}`);
    delBtn.innerHTML = '<svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" shape-rendering="crispEdges"><rect x="5" y="1" width="6" height="2"/><rect x="2" y="3" width="12" height="2"/><rect x="3" y="5" width="2" height="10"/><rect x="11" y="5" width="2" height="10"/><rect x="7" y="6" width="2" height="7"/><rect x="4" y="13" width="8" height="2"/></svg>';
    delBtn.addEventListener('click', () => handlers.onRemove(index));

    controls.append(upBtn, downBtn, delBtn);
    row.append(lead, controls);

    // Dukungan seret urutan di laptop
    row.addEventListener('dragstart', (event) => {
      dragFromIndex = index;
      row.classList.add('is-dragging-row');
      if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', String(index));
      }
    });

    row.addEventListener('dragend', () => {
      dragFromIndex = null;
      row.classList.remove('is-dragging-row');
    });

    row.addEventListener('dragover', (event) => {
      if (dragFromIndex === null || dragFromIndex === index) {
        return;
      }
      event.preventDefault();
      row.classList.add('is-drag-target');
    });

    row.addEventListener('dragleave', () => {
      row.classList.remove('is-drag-target');
    });

    row.addEventListener('drop', (event) => {
      event.preventDefault();
      row.classList.remove('is-drag-target');
      if (dragFromIndex !== null && dragFromIndex !== index) {
        handlers.onMove(dragFromIndex, index);
      }
      dragFromIndex = null;
    });

    listEl.appendChild(row);
  });
}
