/**
 * Penyimpan preferensi opsi alat yang aman di localStorage.
 * Hanya menyimpan kunci yang terdaftar dalam daftar putih skema (TIDAK PERNAH menyimpan nama/isi berkas).
 */

const STORAGE_PREFIX = 'pawgress_tool_prefs:';

/**
 * @param {string} toolSlug
 * @param {Record<string, string|number|boolean>} defaults
 * @param {Record<string, ReadonlyArray<string|number|boolean>>} allowedValuesMap
 * @returns {Record<string, any>}
 */
export function loadToolPrefs(toolSlug, defaults, allowedValuesMap = {}) {
  const result = { ...defaults };

  if (typeof localStorage === 'undefined') {
    return result;
  }

  try {
    const raw = localStorage.getItem(`${STORAGE_PREFIX}${toolSlug}`);
    if (!raw) {
      return result;
    }
    const parsed = JSON.parse(raw);
    if (!parsed || typeof parsed !== 'object') {
      return result;
    }

    for (const key of Object.keys(defaults)) {
      if (!Object.prototype.hasOwnProperty.call(parsed, key)) {
        continue;
      }
      const val = parsed[key];
      const allowedList = allowedValuesMap[key];
      if (Array.isArray(allowedList)) {
        if (allowedList.includes(val)) {
          result[key] = val;
        }
      } else if (typeof val === typeof defaults[key]) {
        result[key] = val;
      }
    }
  } catch (_err) {
    // abaikan bila localStorage dibatasi browser
  }

  return result;
}

/**
 * @param {string} toolSlug
 * @param {Record<string, any>} values
 * @param {ReadonlyArray<string>} allowedKeys
 */
export function saveToolPrefs(toolSlug, values, allowedKeys) {
  if (typeof localStorage === 'undefined' || !Array.isArray(allowedKeys)) {
    return;
  }

  const clean = {};
  for (const key of allowedKeys) {
    if (key.toLowerCase().includes('name') || key.toLowerCase().includes('file')) {
      continue;
    }
    if (Object.prototype.hasOwnProperty.call(values, key)) {
      clean[key] = values[key];
    }
  }

  try {
    localStorage.setItem(`${STORAGE_PREFIX}${toolSlug}`, JSON.stringify(clean));
  } catch (_err) {
    // abaikan bila storage penuh / mode privat
  }
}
