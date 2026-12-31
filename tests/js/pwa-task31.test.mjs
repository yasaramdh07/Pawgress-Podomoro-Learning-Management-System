import test from 'node:test';
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(import.meta.url);
const SwCore = require('../../public/assets/js/pwa/sw-core.js');
const Platform = require('../../public/assets/js/pwa/platform.js');

const ORIGIN = 'https://pawgress.my.id';

const UA_ANDROID_CHROME =
  'Mozilla/5.0 (Linux; Android 14; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36';
const UA_IPHONE_SAFARI =
  'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Mobile/15E148 Safari/604.1';

test('safeNotificationUrl: mengizinkan jalur relatif dan URL situs sendiri, menolak situs luar & javascript:', () => {
  // Jalur relatif valid
  assert.equal(SwCore.safeNotificationUrl('/alerts', ORIGIN), '/alerts');
  assert.equal(SwCore.safeNotificationUrl('/tasks?filter=mine#task-7', ORIGIN), '/tasks?filter=mine#task-7');
  assert.equal(SwCore.safeNotificationUrl('  /messages  ', ORIGIN), '/messages');

  // URL penuh ke situs sendiri -> dikembalikan sebagai jalur dalam situs
  assert.equal(
    SwCore.safeNotificationUrl('https://pawgress.my.id/notifikasi?from=push', ORIGIN),
    '/notifikasi?from=push'
  );

  // Situs luar & protocol-relative ditolak -> "/"
  assert.equal(SwCore.safeNotificationUrl('https://evil.example.com/phish', ORIGIN), '/');
  assert.equal(SwCore.safeNotificationUrl('https://pawgress.my.id.evil.com/x', ORIGIN), '/');
  assert.equal(SwCore.safeNotificationUrl('//evil.example.com/phish', ORIGIN), '/');
  assert.equal(SwCore.safeNotificationUrl('/\\evil.example.com/phish', ORIGIN), '/');

  // Skema berbahaya & input kosong/rusak ditolak -> "/"
  assert.equal(SwCore.safeNotificationUrl('javascript:alert(1)', ORIGIN), '/');
  assert.equal(SwCore.safeNotificationUrl('data:text/html,<script>alert(1)</script>', ORIGIN), '/');
  assert.equal(SwCore.safeNotificationUrl('vbscript:msgbox(1)', ORIGIN), '/');
  assert.equal(SwCore.safeNotificationUrl('', ORIGIN), '/');
  assert.equal(SwCore.safeNotificationUrl('   ', ORIGIN), '/');
  assert.equal(SwCore.safeNotificationUrl(null, ORIGIN), '/');
  assert.equal(SwCore.safeNotificationUrl(undefined, ORIGIN), '/');
});

test('buildNotificationOptions: mengurai payload lengkap dan memakai teks generik saat kosong atau rusak', () => {
  // Payload JSON lengkap
  const validJson = JSON.stringify({
    title: 'Alert dari Ilyasa',
    body: 'Semangat nugasnya!',
    url: '/alerts',
    tag: 'alert',
    type: 'alert',
  });

  const full = SwCore.buildNotificationOptions(validJson, ORIGIN);
  assert.equal(full.title, 'Alert dari Ilyasa');
  assert.equal(full.options.body, 'Semangat nugasnya!');
  assert.equal(full.options.icon, '/assets/brand/icon-192.png');
  assert.equal(full.options.badge, '/assets/brand/badge-96.png');
  assert.equal(full.options.tag, 'alert');
  assert.equal(full.options.data.url, '/alerts');
  assert.equal(full.options.data.type, 'alert');

  // Tautan jahat di dalam payload otomatis disanitasi menjadi "/"
  const maliciousUrl = SwCore.buildNotificationOptions(
    { title: 'Tes', body: 'Isi', url: 'https://evil.example.com/steal', tag: 'test' },
    ORIGIN
  );
  assert.equal(maliciousUrl.options.data.url, '/');

  // Payload kosong, null, JSON rusak, atau objek kosong menghasilkan notifikasi generik "Pawgress: ada pembaruan"
  for (const broken of [null, undefined, '', '   ', '{broken-json', '[]', '{}', { title: '  ', body: '' }]) {
    const generic = SwCore.buildNotificationOptions(broken, ORIGIN);
    assert.equal(generic.title, 'Pawgress: ada pembaruan');
    assert.equal(generic.options.icon, '/assets/brand/icon-192.png');
    assert.equal(generic.options.badge, '/assets/brand/badge-96.png');
    assert.equal(generic.options.data.url, '/');
  }
});

test('detectPushSupport & urlBase64ToUint8Array: mendeteksi kelima status perangkat secara akurat', () => {
  // 1. Android Chrome aktif
  assert.deepEqual(
    Platform.detectPushSupport({
      userAgent: UA_ANDROID_CHROME,
      isStandalone: false,
      isSecureContext: true,
      hasServiceWorker: true,
      hasPushManager: true,
      hasNotification: true,
      permission: 'granted',
      hasActiveSubscription: true,
    }),
    {
      supported: true,
      needsInstallFirst: false,
      platform: 'android',
      status: 'active',
    }
  );

  // 2. Android Chrome belum diaktifkan
  assert.equal(
    Platform.detectPushSupport({
      userAgent: UA_ANDROID_CHROME,
      isStandalone: false,
      isSecureContext: true,
      hasServiceWorker: true,
      hasPushManager: true,
      hasNotification: true,
      permission: 'default',
      hasActiveSubscription: false,
    }).status,
    'inactive'
  );

  // 3. Izin diblokir di browser
  assert.equal(
    Platform.detectPushSupport({
      userAgent: UA_ANDROID_CHROME,
      isStandalone: true,
      isSecureContext: true,
      hasServiceWorker: true,
      hasPushManager: true,
      hasNotification: true,
      permission: 'denied',
      hasActiveSubscription: false,
    }).status,
    'blocked'
  );

  // 4. iPhone Safari belum dipasang ke Layar Utama -> needs_install (walau PushManager belum diekspos tab Safari)
  assert.deepEqual(
    Platform.detectPushSupport({
      userAgent: UA_IPHONE_SAFARI,
      isStandalone: false,
      isSecureContext: true,
      hasServiceWorker: true,
      hasPushManager: false,
      hasNotification: false,
      permission: 'default',
      hasActiveSubscription: false,
    }),
    {
      supported: false,
      needsInstallFirst: true,
      platform: 'ios',
      status: 'needs_install',
    }
  );

  // 5. iPhone sudah dipasang ke Layar Utama (standalone, iOS 16.4+) -> didukung
  assert.deepEqual(
    Platform.detectPushSupport({
      userAgent: UA_IPHONE_SAFARI,
      isStandalone: true,
      isSecureContext: true,
      hasServiceWorker: true,
      hasPushManager: true,
      hasNotification: true,
      permission: 'default',
      hasActiveSubscription: false,
    }),
    {
      supported: true,
      needsInstallFirst: false,
      platform: 'ios',
      status: 'inactive',
    }
  );

  // 6. Konteks tidak aman (HTTP biasa) atau tanpa PushManager -> unsupported
  assert.equal(
    Platform.detectPushSupport({
      userAgent: UA_ANDROID_CHROME,
      isStandalone: false,
      isSecureContext: false,
      hasServiceWorker: true,
      hasPushManager: true,
      hasNotification: true,
      permission: 'default',
      hasActiveSubscription: false,
    }).status,
    'unsupported'
  );

  // Konversi kunci publik VAPID base64url (65 byte) ke Uint8Array
  const sampleKey = Buffer.concat([Buffer.from([0x04]), Buffer.alloc(64, 0xab)])
    .toString('base64')
    .replace(/\+/g, '-')
    .replace(/\//g, '_')
    .replace(/=+$/, '');
  const decoded = Platform.urlBase64ToUint8Array(sampleKey);
  assert.equal(decoded.length, 65);
  assert.equal(decoded[0], 0x04);
  assert.equal(decoded[64], 0xab);
});
