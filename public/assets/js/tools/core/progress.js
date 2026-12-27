/**
 * Pelacak progres dan pembatalan bergaya AbortController dengan jeda UI (setTimeout 0).
 * Modul ES murni tanpa akses DOM.
 */

import { ToolError } from './errors.js';

/**
 * @param {{ onUpdate?: (state: { current: number, total: number, percent: number, message: string }) => void }} [options={}]
 */
export function createProgressTracker(options = {}) {
  const abortController = new AbortController();
  const onUpdate = typeof options.onUpdate === 'function' ? options.onUpdate : null;

  let state = {
    current: 0,
    total: 0,
    percent: 0,
    message: '',
  };

  function throwIfAborted() {
    if (abortController.signal.aborted) {
      throw ToolError.cancelled();
    }
  }

  function update(current, total, message = '') {
    throwIfAborted();
    const safeTotal = Math.max(0, Math.floor(Number(total) || 0));
    const safeCurrent = Math.max(0, Math.min(safeTotal || current, Math.floor(Number(current) || 0)));
    const percent = safeTotal > 0 ? Math.min(100, Math.floor((safeCurrent * 100) / safeTotal)) : 0;

    state = {
      current: safeCurrent,
      total: safeTotal,
      percent,
      message: String(message || ''),
    };

    if (onUpdate) {
      onUpdate({ ...state });
    }

    return state;
  }

  async function breathe() {
    throwIfAborted();
    await new Promise((resolve) => setTimeout(resolve, 0));
    throwIfAborted();
  }

  function cancel() {
    if (!abortController.signal.aborted) {
      abortController.abort();
    }
  }

  return {
    get signal() {
      return abortController.signal;
    },
    get aborted() {
      return abortController.signal.aborted;
    },
    get state() {
      return { ...state };
    },
    update,
    breathe,
    cancel,
    throwIfAborted,
  };
}
