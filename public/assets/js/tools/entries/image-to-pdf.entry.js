(function () {
  'use strict';

  var TOOL_SLUG = 'image-to-pdf';
  var MODULE_URL = '/assets/js/tools/pages/image-to-pdf.js';

  window.__pawgressToolEntries = window.__pawgressToolEntries || {};
  if (window.__pawgressToolEntries[TOOL_SLUG]) {
    return;
  }
  window.__pawgressToolEntries[TOOL_SLUG] = true;

  var activeInstance = null;
  var mountToken = 0;

  function teardown() {
    mountToken += 1;
    if (activeInstance && typeof activeInstance.dispose === 'function') {
      activeInstance.dispose();
    }
    activeInstance = null;
  }

  function mount() {
    teardown();
    var rootEl = document.querySelector('[data-px-tool-page="' + TOOL_SLUG + '"]');
    if (!rootEl) {
      return;
    }
    var token = mountToken;
    import(MODULE_URL)
      .then(function (mod) {
        if (token !== mountToken || !document.body.contains(rootEl)) {
          return;
        }
        if (mod && typeof mod.init === 'function') {
          activeInstance = mod.init(rootEl) || null;
        }
      })
      .catch(function () {
        // ditangani per halaman
      });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mount);
  } else {
    mount();
  }

  document.addEventListener('turbo:load', mount);
  document.addEventListener('turbo:before-cache', teardown);
})();
