/**
 * Pengunduh Blob di browser lewat <a download> dengan cadangan buka di tab baru (iOS/Safari)
 * serta pelepasan alamat sementara (revokeObjectURL).
 */

import { sanitizeFilename } from './format.js';

/**
 * Buat tautan objek Blob dan picu unduhan berkas.
 *
 * @param {Blob} blob
 * @param {string} rawFilename
 * @param {{
 *   fallbackName?: string,
 *   extension?: string,
 *   lifecycle?: { trackObjectUrl?: (url: string) => void, revokeObjectUrl?: (url: string) => void },
 *   autoRevokeMs?: number
 * }} [options={}]
 * @returns {{
 *   ok: boolean,
 *   filename: string,
 *   objectUrl: string,
 *   openInNewTab: () => boolean,
 *   revoke: () => void
 * }}
 */
export function triggerBlobDownload(blob, rawFilename, options = {}) {
  const filename = sanitizeFilename(rawFilename, {
    fallback: options.fallbackName || 'hasil',
    extension: options.extension || '',
  });

  const objectUrl = URL.createObjectURL(blob);
  const lifecycle = options.lifecycle || null;

  if (lifecycle && typeof lifecycle.trackObjectUrl === 'function') {
    lifecycle.trackObjectUrl(objectUrl);
  }

  let revoked = false;
  const revoke = () => {
    if (revoked) {
      return;
    }
    revoked = true;
    if (lifecycle && typeof lifecycle.revokeObjectUrl === 'function') {
      lifecycle.revokeObjectUrl(objectUrl);
    } else {
      try {
        URL.revokeObjectURL(objectUrl);
      } catch (_err) {
        // abaikan
      }
    }
  };

  const openInNewTab = () => {
    if (typeof window === 'undefined' || revoked) {
      return false;
    }
    const win = window.open(objectUrl, '_blank', 'noopener');
    return Boolean(win);
  };

  let ok = false;
  if (typeof document !== 'undefined') {
    try {
      const anchor = document.createElement('a');
      anchor.href = objectUrl;
      anchor.download = filename;
      anchor.rel = 'noopener';
      anchor.style.display = 'none';
      document.body.appendChild(anchor);
      anchor.click();
      anchor.remove();
      ok = true;
    } catch (_err) {
      ok = openInNewTab();
    }
  }

  // Bila pemanggil meminta auto-revoke langsung (tanpa menyimpan tombol cadangan kartu hasil)
  if (typeof options.autoRevokeMs === 'number' && options.autoRevokeMs > 0) {
    setTimeout(revoke, options.autoRevokeMs);
  }

  return {
    ok,
    filename,
    objectUrl,
    openInNewTab,
    revoke,
  };
}
