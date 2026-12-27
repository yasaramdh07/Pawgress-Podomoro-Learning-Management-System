import test from 'node:test';
import assert from 'node:assert/strict';

import {
  PAGE_SELECT_MODES,
  buildImageOutputPlan,
  buildPageImageFilename,
  computeRenderScale,
  pagePadWidth,
  selectPagesToRender,
} from '../../public/assets/js/tools/core/pdf-render-plan.js';

test('computeRenderScale: A4 pada skala 1/2/3 dan perkiraan piksel', () => {
  const s1 = computeRenderScale(595.28, 841.89, 1);
  assert.equal(s1.reduced, false);
  assert.equal(s1.width, 595);
  assert.equal(s1.height, 842);

  const s2 = computeRenderScale(595.28, 841.89, 2);
  assert.equal(s2.width, 1191);
  assert.equal(s2.height, 1684);
  assert.equal(s2.reduced, false);

  const s3 = computeRenderScale(595.28, 841.89, 3);
  assert.equal(s3.width, 1786);
  assert.equal(s3.height, 2526);
  assert.equal(s3.reduced, false);
  assert.ok(s3.pixels < 16_000_000);
});

test('computeRenderScale: halaman sangat besar diturunkan otomatis agar <= 16 megapiksel', () => {
  // 3000 x 2000 pt pada 3x = 9000 x 6000 = 54 MP -> harus turun
  const big = computeRenderScale(3000, 2000, 3);
  assert.equal(big.reduced, true);
  assert.ok(big.pixels <= 16_000_000);
  assert.ok(big.scale < 3);
  assert.ok(big.pixels > 14_000_000);
  // rasio dipertahankan
  assert.ok(Math.abs(big.width / big.height - 1.5) < 0.01);

  // Halaman raksasa ekstrem tetap valid (minimal 1x1)
  const huge = computeRenderScale(14400, 14400, 3);
  assert.ok(huge.pixels <= 16_000_000);
  assert.ok(huge.width >= 1 && huge.height >= 1);
  assert.equal(huge.reduced, true);

  // Tepat pada batas tidak diturunkan
  const exact = computeRenderScale(4000, 4000, 1);
  assert.equal(exact.reduced, false);
  assert.equal(exact.pixels, 16_000_000);
});

test('penamaan berpadding: 9, 10, 100, dan 1000 halaman', () => {
  assert.equal(pagePadWidth(9), 3);
  assert.equal(pagePadWidth(10), 3);
  assert.equal(pagePadWidth(100), 3);
  assert.equal(pagePadWidth(999), 3);
  assert.equal(pagePadWidth(1000), 4);

  assert.equal(buildPageImageFilename('Laporan', 1, 9, 'jpg'), 'Laporan-halaman-001.jpg');
  assert.equal(buildPageImageFilename('Laporan', 10, 10, 'jpg'), 'Laporan-halaman-010.jpg');
  assert.equal(buildPageImageFilename('Laporan', 100, 100, 'png'), 'Laporan-halaman-100.png');
  assert.equal(buildPageImageFilename('Laporan', 7, 1000, 'jpg'), 'Laporan-halaman-0007.jpg');
  assert.equal(buildPageImageFilename('../../Rahasia: x?.pdf', 2, 5, 'jpg'), 'Rahasia x-halaman-002.jpg');
});

test('selectPagesToRender: semua, rentang, dan manual', () => {
  const all = selectPagesToRender({ mode: PAGE_SELECT_MODES.ALL, totalPages: 5 });
  assert.deepEqual(all.pages, [1, 2, 3, 4, 5]);

  const range = selectPagesToRender({ mode: PAGE_SELECT_MODES.RANGE, totalPages: 10, rangeInput: '1-3, 5, 8-10' });
  assert.equal(range.ok, true);
  assert.deepEqual(range.pages, [1, 2, 3, 5, 8, 9, 10]);

  const outOfRange = selectPagesToRender({ mode: PAGE_SELECT_MODES.RANGE, totalPages: 10, rangeInput: '1-3, 12' });
  assert.equal(outOfRange.ok, false);
  assert.equal(outOfRange.error, 'Halaman 12 tidak ada. PDF ini 10 halaman.');

  const empty = selectPagesToRender({ mode: PAGE_SELECT_MODES.RANGE, totalPages: 10, rangeInput: '' });
  assert.equal(empty.ok, false);

  const manual = selectPagesToRender({ mode: PAGE_SELECT_MODES.MANUAL, totalPages: 6, manualPages: [5, 2, 2, 4] });
  assert.deepEqual(manual.pages, [2, 4, 5]);

  assert.equal(selectPagesToRender({ mode: PAGE_SELECT_MODES.MANUAL, totalPages: 6, manualPages: [] }).ok, false);
  assert.equal(selectPagesToRender({ mode: PAGE_SELECT_MODES.MANUAL, totalPages: 6, manualPages: [9] }).ok, false);
});

test('buildImageOutputPlan: satu halaman tanpa ZIP, banyak halaman ZIP', () => {
  const one = buildImageOutputPlan({ pages: [3], totalPages: 5, baseName: 'Slide.pdf', format: 'jpg' });
  assert.equal(one.isZip, false);
  assert.equal(one.files[0].filename, 'Slide-halaman-003.jpg');
  assert.equal(one.mime, 'image/jpeg');

  const five = buildImageOutputPlan({ pages: [1, 2, 3, 4, 5], totalPages: 5, baseName: 'Slide.pdf', format: 'png' });
  assert.equal(five.isZip, true);
  assert.equal(five.zipFilename, 'Slide-gambar.zip');
  assert.deepEqual(
    five.files.map((f) => f.filename),
    ['Slide-halaman-001.png', 'Slide-halaman-002.png', 'Slide-halaman-003.png', 'Slide-halaman-004.png', 'Slide-halaman-005.png']
  );
  assert.equal(five.mime, 'image/png');
});
