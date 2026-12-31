/* ==========================================================================
   Pawgress Service Worker (scope: /)
   Aturan ketat Fase 6:
   - Hanya precache halaman mandiri /offline (TANPA menyimpan halaman pengguna/API).
   - Hapus seluruh cache bernama lain saat activate.
   - Hanya tangani navigasi GET (jaringan dulu, fallback /offline saat gagal).
   ========================================================================== */
'use strict';

importScripts('/assets/js/pwa/sw-core.js');

var SwCore = self.PawgressSwCore;
var CACHE_NAME = SwCore.CACHE_NAME;
var OFFLINE_URL = SwCore.OFFLINE_URL;

self.addEventListener('install', function (event) {
  event.waitUntil(
    (async function () {
      var cache = await caches.open(CACHE_NAME);
      await cache.add(new Request(OFFLINE_URL, { cache: 'reload' }));
      await self.skipWaiting();
    })()
  );
});

self.addEventListener('activate', function (event) {
  event.waitUntil(
    (async function () {
      var keys = await caches.keys();
      var staleKeys = SwCore.getStaleCacheNames(keys, CACHE_NAME);
      await Promise.all(
        staleKeys.map(function (key) {
          return caches.delete(key);
        })
      );
      await self.clients.claim();
    })()
  );
});

self.addEventListener('fetch', function (event) {
  if (!SwCore.isNavigationGetRequest(event.request)) {
    return;
  }

  event.respondWith(
    (async function () {
      try {
        return await fetch(event.request);
      } catch (_error) {
        var cache = await caches.open(CACHE_NAME);
        var cachedOffline = await cache.match(OFFLINE_URL);
        if (cachedOffline) {
          return cachedOffline;
        }

        return new Response(
          '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Kamu lagi offline · Pawgress</title></head><body style="background:#2b1b4a;color:#fff5fb;font-family:monospace;padding:24px;text-align:center;"><h1>Kamu lagi offline</h1><p>Pawgress butuh internet buat memuat data. Cek koneksi lalu coba lagi.</p></body></html>',
          {
            status: 200,
            headers: { 'Content-Type': 'text/html; charset=UTF-8' },
          }
        );
      }
    })()
  );
});
