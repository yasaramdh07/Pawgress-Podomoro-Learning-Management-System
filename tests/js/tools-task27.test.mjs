import test from 'node:test';
import assert from 'node:assert/strict';

import {
  OUTPUT_FORMATS,
  RESIZE_MODES,
  buildResultFilename,
  computeOutputDimensions,
  extensionForMime,
  resolveOutputFormat,
  savedPercent,
  shouldKeepOriginal,
} from '../../public/assets/js/tools/core/image-resize.js';

test('computeOutputDimensions: tanpa ubah ukuran, lebar maksimal, dan persen', () => {
  const none = computeOutputDimensions(4000, 3000, { mode: RESIZE_MODES.NONE });
  assert.deepEqual([none.width, none.height, none.resized], [4000, 3000, false]);

  const maxW = computeOutputDimensions(4000, 3000, { mode: RESIZE_MODES.MAX_WIDTH, maxWidth: 1920 });
  assert.equal(maxW.width, 1920);
  assert.equal(maxW.height, 1440);
  assert.equal(maxW.resized, true);

  const half = computeOutputDimensions(4000, 3000, { mode: RESIZE_MODES.PERCENT, percent: 50 });
  assert.deepEqual([half.width, half.height], [2000, 1500]);
});

test('computeOutputDimensions: tidak pernah memperbesar', () => {
  const small = computeOutputDimensions(800, 600, { mode: RESIZE_MODES.MAX_WIDTH, maxWidth: 1920 });
  assert.deepEqual([small.width, small.height, small.resized], [800, 600, false]);

  const percent = computeOutputDimensions(800, 600, { mode: RESIZE_MODES.PERCENT, percent: 200 });
  assert.deepEqual([percent.width, percent.height], [800, 600]);
});

test('computeOutputDimensions: batas 16 megapiksel dan gambar sangat panjang', () => {
  const big = computeOutputDimensions(8000, 6000, { mode: RESIZE_MODES.NONE }); // 48 MP
  assert.ok(big.width * big.height <= 16_000_000);
  assert.equal(big.clamped, true);
  assert.ok(Math.abs(big.width / big.height - 8000 / 6000) < 0.01);

  const tall = computeOutputDimensions(800, 40000, { mode: RESIZE_MODES.NONE }); // 32 MP
  assert.ok(tall.width * tall.height <= 16_000_000);
  assert.ok(tall.height > tall.width);

  const tallResized = computeOutputDimensions(800, 40000, { mode: RESIZE_MODES.MAX_WIDTH, maxWidth: 400 });
  assert.deepEqual([tallResized.width, tallResized.height], [400, 20000]);
  assert.equal(tallResized.clamped, false);
});

test('resolveOutputFormat dan extensionForMime', () => {
  const orig = resolveOutputFormat('jpeg', OUTPUT_FORMATS.ORIGINAL);
  assert.deepEqual([orig.ext, orig.mime, orig.changed, orig.lossy], ['jpg', 'image/jpeg', false, true]);

  const png = resolveOutputFormat('png', OUTPUT_FORMATS.ORIGINAL);
  assert.deepEqual([png.ext, png.mime, png.lossy], ['png', 'image/png', false]);

  const toJpg = resolveOutputFormat('png', OUTPUT_FORMATS.JPG);
  assert.deepEqual([toJpg.ext, toJpg.changed], ['jpg', true]);

  const toWebp = resolveOutputFormat('jpeg', OUTPUT_FORMATS.WEBP, { webpSupported: false });
  assert.equal(toWebp.mime, 'image/webp');
  assert.equal(toWebp.supported, false);

  assert.equal(extensionForMime('image/jpeg'), 'jpg');
  assert.equal(extensionForMime('image/webp'), 'webp');
  assert.equal(extensionForMime('image/png'), 'png');
  assert.equal(extensionForMime('text/plain'), null);
});

test('buildResultFilename: nama asli, ekstensi baru, tanpa tabrakan', () => {
  const used = new Set();
  assert.equal(buildResultFilename('Foto Liburan.JPG', 'webp', used), 'Foto Liburan.webp');
  assert.equal(buildResultFilename('Foto Liburan.png', 'webp', used), 'Foto Liburan-2.webp');
  assert.equal(buildResultFilename('foto liburan.jpeg', 'webp', used), 'foto liburan-3.webp');
  assert.equal(buildResultFilename('Foto Liburan.png', 'png', used), 'Foto Liburan.png');

  const used2 = new Set();
  assert.equal(buildResultFilename('../../etc/pass:wd?.jpg', 'jpg', used2), 'pass wd.jpg');
  assert.equal(buildResultFilename('', 'png', used2), 'gambar.png');
});

test('savedPercent dan shouldKeepOriginal', () => {
  assert.equal(savedPercent(1000, 400), 60);
  assert.equal(savedPercent(1000, 1200), -20);
  assert.equal(savedPercent(0, 10), 0);

  assert.equal(shouldKeepOriginal({ formatChanged: false, resized: false, beforeBytes: 1000, afterBytes: 1200 }), true);
  assert.equal(shouldKeepOriginal({ formatChanged: false, resized: false, beforeBytes: 1000, afterBytes: 800 }), false);
  assert.equal(shouldKeepOriginal({ formatChanged: true, resized: false, beforeBytes: 1000, afterBytes: 1200 }), false);
  assert.equal(shouldKeepOriginal({ formatChanged: false, resized: true, beforeBytes: 1000, afterBytes: 1200 }), false);
});
