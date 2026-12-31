import test from 'node:test';
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(import.meta.url);
const Platform = require('../../public/assets/js/pwa/platform.js');
const SwCore = require('../../public/assets/js/pwa/sw-core.js');

const UA_ANDROID_CHROME =
  'Mozilla/5.0 (Linux; Android 14; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36';
const UA_DESKTOP_CHROME =
  'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';
const UA_DESKTOP_EDGE =
  'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0';
const UA_IPHONE_SAFARI =
  'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Mobile/15E148 Safari/604.1';
const UA_IPHONE_CHROME =
  'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/131.0.6778.73 Mobile/15E148 Safari/604.1';
const UA_IPAD_DESKTOP_MODE =
  'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Safari/605.1.15';
const UA_FIREFOX_DESKTOP =
  'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:133.0) Gecko/20100101 Firefox/133.0';

test('detectPlatform: Android Chrome mendukung prompt pemasangan', () => {
  const res = Platform.detectPlatform(UA_ANDROID_CHROME, false);
  assert.deepEqual(res, {
    platform: 'android',
    canPrompt: true,
    needsManualInstructions: false,
    isInstalled: false,
  });
});

test('detectPlatform: Desktop Chrome dan Edge mendukung prompt pemasangan', () => {
  assert.deepEqual(Platform.detectPlatform(UA_DESKTOP_CHROME, false), {
    platform: 'desktop',
    canPrompt: true,
    needsManualInstructions: false,
    isInstalled: false,
  });

  assert.deepEqual(Platform.detectPlatform(UA_DESKTOP_EDGE, false), {
    platform: 'desktop',
    canPrompt: true,
    needsManualInstructions: false,
    isInstalled: false,
  });
});

test('detectPlatform: iPhone Safari membutuhkan petunjuk manual 3 langkah', () => {
  const res = Platform.detectPlatform(UA_IPHONE_SAFARI, false);
  assert.deepEqual(res, {
    platform: 'ios',
    canPrompt: false,
    needsManualInstructions: true,
    isInstalled: false,
  });
});

test('detectPlatform: iPadOS Safari mode desktop dengan touch points dikenali sebagai iOS', () => {
  const res = Platform.detectPlatform(UA_IPAD_DESKTOP_MODE, false, { maxTouchPoints: 5 });
  assert.deepEqual(res, {
    platform: 'ios',
    canPrompt: false,
    needsManualInstructions: true,
    isInstalled: false,
  });
});

test('detectPlatform: iPhone sudah standalone ditandai terpasang tanpa prompt/petunjuk', () => {
  const res = Platform.detectPlatform(UA_IPHONE_SAFARI, true);
  assert.deepEqual(res, {
    platform: 'ios',
    canPrompt: false,
    needsManualInstructions: false,
    isInstalled: true,
  });
});

test('detectPlatform: iPhone non-Safari (Chrome iOS) tidak menampilkan prompt browser', () => {
  const res = Platform.detectPlatform(UA_IPHONE_CHROME, false);
  assert.deepEqual(res, {
    platform: 'ios',
    canPrompt: false,
    needsManualInstructions: false,
    isInstalled: false,
  });
});

test('detectPlatform: Firefox desktop tidak mendukung prompt pemasangan PWA', () => {
  const res = Platform.detectPlatform(UA_FIREFOX_DESKTOP, false);
  assert.deepEqual(res, {
    platform: 'desktop',
    canPrompt: false,
    needsManualInstructions: false,
    isInstalled: false,
  });
});

test('detectPlatform: User-Agent tidak dikenal atau kosong aman dan tidak mendukung prompt', () => {
  assert.deepEqual(Platform.detectPlatform('', false), {
    platform: 'unknown',
    canPrompt: false,
    needsManualInstructions: false,
    isInstalled: false,
  });

  assert.deepEqual(Platform.detectPlatform('CustomScanner/1.0', false), {
    platform: 'unknown',
    canPrompt: false,
    needsManualInstructions: false,
    isInstalled: false,
  });

  assert.deepEqual(Platform.detectPlatform(null, true), {
    platform: 'unknown',
    canPrompt: false,
    needsManualInstructions: false,
    isInstalled: true,
  });
});

test('computeDismissUntil & isDismissalActive: masa sembunyi 7 hari dihitung murni', () => {
  const now = 1_700_000_000_000;
  const until = Platform.computeDismissUntil(now);
  assert.equal(until - now, 7 * 24 * 60 * 60 * 1000);

  assert.equal(Platform.isDismissalActive(String(until), now + 1000), true);
  assert.equal(Platform.isDismissalActive(String(until), until), false);
  assert.equal(Platform.isDismissalActive(String(until), until + 1), false);
  assert.equal(Platform.isDismissalActive(null, now), false);
  assert.equal(Platform.isDismissalActive('bukan-angka', now), false);
});

test('sw-core getStaleCacheNames: menghapus semua cache selain versi aktif', () => {
  assert.equal(SwCore.CACHE_NAME, 'pawgress-offline-v2');
  assert.equal(SwCore.OFFLINE_URL, '/offline');

  const keys = [
    'pawgress-offline-v0',
    'pawgress-offline-v1',
    'pawgress-offline-v2',
    'old-runtime-cache',
    'workbox-precache-v2',
  ];

  assert.deepEqual(SwCore.getStaleCacheNames(keys), [
    'pawgress-offline-v0',
    'pawgress-offline-v1',
    'old-runtime-cache',
    'workbox-precache-v2',
  ]);

  assert.deepEqual(SwCore.getStaleCacheNames(['pawgress-offline-v2']), []);
  assert.deepEqual(SwCore.getStaleCacheNames([]), []);
  assert.deepEqual(SwCore.getStaleCacheNames(null), []);
});

test('sw-core isNavigationGetRequest: hanya mengizinkan navigasi halaman dengan metode GET', () => {
  assert.equal(SwCore.isNavigationGetRequest({ mode: 'navigate', method: 'GET' }), true);
  assert.equal(SwCore.isNavigationGetRequest({ mode: 'navigate', method: 'get' }), true);
  assert.equal(SwCore.isNavigationGetRequest({ mode: 'navigate', method: 'POST' }), false);
  assert.equal(SwCore.isNavigationGetRequest({ mode: 'cors', method: 'GET' }), false);
  assert.equal(SwCore.isNavigationGetRequest({ mode: 'same-origin', method: 'GET' }), false);
  assert.equal(SwCore.isNavigationGetRequest(null), false);
});
