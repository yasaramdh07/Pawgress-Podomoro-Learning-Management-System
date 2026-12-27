import test from 'node:test';
import assert from 'node:assert/strict';

import { LIMITS, clampDimensionsToMaxPixels } from '../../public/assets/js/tools/core/limits.js';
import { ToolError, ERROR_CODES } from '../../public/assets/js/tools/core/errors.js';
import {
  formatBytes,
  sanitizeFilename,
  defaultName,
  parsePageRanges,
} from '../../public/assets/js/tools/core/format.js';
import {
  detectFileTypeFromBytes,
  detectFileType,
  validateFiles,
} from '../../public/assets/js/tools/core/files.js';
import { createProgressTracker } from '../../public/assets/js/tools/core/progress.js';

test('parsePageRanges: mengurai rentang valid dan spasi berlebih dengan tepat', () => {
  const res = parsePageRanges('  1 - 3 ,  5 , 8 - 10  ', 10);
  assert.equal(res.ok, true);
  assert.equal(res.error, null);
  assert.deepEqual(res.pages, [1, 2, 3, 5, 8, 9, 10]);
  assert.deepEqual(
    res.ranges.map((r) => ({ start: r.start, end: r.end, label: r.label })),
    [
      { start: 1, end: 3, label: '1-3' },
      { start: 5, end: 5, label: '5' },
      { start: 8, end: 10, label: '8-10' },
    ]
  );
});

test('parsePageRanges: menolak rentang kosong, tanda koma menggantung, dan bukan angka', () => {
  assert.equal(parsePageRanges('', 10).ok, false);
  assert.equal(parsePageRanges('   ', 10).code, 'EMPTY_RANGE');
  assert.equal(parsePageRanges('1-2, ', 10).code, 'EMPTY_TOKEN');

  for (const bad of ['abc', '1-a', '2.5', '1--3', '1-2-3']) {
    const res = parsePageRanges(bad, 10);
    assert.equal(res.ok, false, `Seharusnya menolak "${bad}"`);
    assert.equal(res.code, 'INVALID_TOKEN');
  }
});

test('parsePageRanges: menolak halaman di luar jangkauan dengan pesan yang menyebut nomor halaman bermasalah', () => {
  const tooHigh = parsePageRanges('1-3, 12', 10);
  assert.equal(tooHigh.ok, false);
  assert.equal(tooHigh.code, 'OUT_OF_RANGE');
  assert.equal(tooHigh.offendingPage, 12);
  assert.equal(tooHigh.error, 'Halaman 12 tidak ada. PDF ini 10 halaman.');

  const zeroPage = parsePageRanges('0-3', 10);
  assert.equal(zeroPage.ok, false);
  assert.equal(zeroPage.code, 'OUT_OF_RANGE');
  assert.equal(zeroPage.offendingPage, 0);
  assert.match(zeroPage.error, /Halaman 0 tidak ada/);

  const negativePage = parsePageRanges('-4', 10);
  assert.equal(negativePage.ok, false);
  assert.equal(negativePage.offendingPage, -4);
});

test('parsePageRanges: menolak urutan terbalik, duplikat, dan rentang tumpang tindih', () => {
  const reversed = parsePageRanges('5-2', 10);
  assert.equal(reversed.ok, false);
  assert.equal(reversed.code, 'REVERSED_RANGE');
  assert.equal(reversed.offendingPage, 5);
  assert.match(reversed.error, /5-2/);

  const duplicate = parsePageRanges('4, 4', 10);
  assert.equal(duplicate.ok, false);
  assert.equal(duplicate.code, 'DUPLICATE_PAGE');
  assert.equal(duplicate.offendingPage, 4);
  assert.match(duplicate.error, /Halaman 4/);

  const overlap = parsePageRanges('1-4, 3-6', 10);
  assert.equal(overlap.ok, false);
  assert.equal(overlap.code, 'OVERLAPPING_RANGE');
  assert.equal(overlap.offendingPage, 3);
  assert.match(overlap.error, /Halaman 3/);
});

test('formatBytes: memformat ukuran berkas dalam Bahasa Indonesia dengan koma desimal', () => {
  assert.equal(formatBytes(0), '0 B');
  assert.equal(formatBytes(512), '512 B');
  assert.equal(formatBytes(1536), '1,5 KB');
  assert.equal(formatBytes(250 * 1024), '250 KB');
  assert.equal(formatBytes(Math.round(2.4 * 1024 * 1024)), '2,4 MB');
  assert.equal(formatBytes(50 * 1024 * 1024), '50 MB');
  assert.equal(formatBytes(Math.round(1.25 * 1024 * 1024 * 1024)), '1,25 GB');
});

test('sanitizeFilename & defaultName: menangkal path traversal, karakter terlarang, nama panjang, dan nama kosong', () => {
  assert.equal(sanitizeFilename('../../etc/passwd', { extension: 'pdf' }), 'passwd.pdf');
  assert.equal(sanitizeFilename('..\\..\\rahasia\\catatan kuliah.pdf'), 'catatan kuliah.pdf');
  assert.equal(sanitizeFilename('../../..', { fallback: 'gabungan', extension: 'pdf' }), 'gabungan.pdf');

  const dirty = sanitizeFilename('tugas<script>:"/\\|?*\x00akhir.pdf');
  assert.equal(dirty.includes('<'), false);
  assert.equal(dirty.includes('>'), false);
  assert.equal(dirty.includes('/'), false);
  assert.equal(dirty.includes('\\'), false);
  assert.ok(dirty.endsWith('.pdf'));

  const veryLong = 'a'.repeat(200) + '.pdf';
  const clipped = sanitizeFilename(veryLong, { maxLength: 50 });
  assert.ok(clipped.length <= 50);
  assert.ok(clipped.endsWith('.pdf'));

  assert.equal(sanitizeFilename('   ...   ', { fallback: 'dokumen', extension: '.pdf' }), 'dokumen.pdf');
  assert.equal(sanitizeFilename('CON.pdf', { fallback: 'aman' }), 'aman.pdf');
  assert.equal(defaultName('gabungan', new Date(2026, 11, 27), 'pdf'), 'gabungan-20261227.pdf');
});

test('detectFileTypeFromBytes & validateFiles: mengenali PDF/JPEG/PNG/WebP asli dan menolak berkas palsu', async () => {
  const pdfBytes = new Uint8Array([0x25, 0x50, 0x44, 0x46, 0x2d, 0x31, 0x2e, 0x37]); // %PDF-1.7
  const jpgBytes = new Uint8Array([0xff, 0xd8, 0xff, 0xe0, 0x00, 0x10, 0x4a, 0x46]);
  const pngBytes = new Uint8Array([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a, 0x00]);
  const webpBytes = new Uint8Array([
    0x52, 0x49, 0x46, 0x46, // RIFF
    0x24, 0x00, 0x00, 0x00,
    0x57, 0x45, 0x42, 0x50, // WEBP
  ]);
  const heicBytes = new Uint8Array([
    0x00, 0x00, 0x00, 0x18,
    0x66, 0x74, 0x79, 0x70, // ftyp
    0x68, 0x65, 0x69, 0x63, // heic
  ]);
  const fakeExeRenamedToPdf = new Uint8Array([0x4d, 0x5a, 0x90, 0x00, 0x03, 0x00, 0x00, 0x00]); // MZ...

  assert.equal(detectFileTypeFromBytes(pdfBytes)?.kind, 'pdf');
  assert.equal(detectFileTypeFromBytes(jpgBytes)?.kind, 'jpeg');
  assert.equal(detectFileTypeFromBytes(pngBytes)?.kind, 'png');
  assert.equal(detectFileTypeFromBytes(webpBytes)?.kind, 'webp');
  assert.equal(detectFileTypeFromBytes(heicBytes)?.kind, 'heic');
  assert.equal(detectFileTypeFromBytes(fakeExeRenamedToPdf), null);

  const fakeBlob = new Blob([fakeExeRenamedToPdf], { type: 'application/pdf' });
  Object.defineProperty(fakeBlob, 'name', { value: 'malware.pdf' });

  const realPdfBlob = new Blob([pdfBytes], { type: 'application/octet-stream' });
  Object.defineProperty(realPdfBlob, 'name', { value: 'asli.pdf' });

  const validation = await validateFiles([fakeBlob, realPdfBlob], {
    allowedKinds: ['pdf'],
  });

  assert.equal(validation.accepted.length, 1);
  assert.equal(validation.accepted[0].name, 'asli.pdf');
  assert.equal(validation.errors.length, 1);
  assert.equal(validation.errors[0].code, ERROR_CODES.UNSUPPORTED_TYPE);
  assert.equal(validation.errors[0].message, 'malware.pdf bukan berkas yang didukung alat ini.');
});

test('limits & progress: pembatasan 16 megapiksel dan pembatalan proses', async () => {
  const okDim = clampDimensionsToMaxPixels(3000, 4000);
  assert.equal(okDim.clamped, false);
  assert.equal(okDim.width, 3000);

  const bigDim = clampDimensionsToMaxPixels(6000, 4000); // 24 MP > 16 MP
  assert.equal(bigDim.clamped, true);
  assert.ok(bigDim.width * bigDim.height <= LIMITS.MAX_CANVAS_PIXELS);

  const tracker = createProgressTracker();
  tracker.update(2, 8, 'Memproses halaman 2 dari 8');
  assert.equal(tracker.state.percent, 25);
  tracker.cancel();
  assert.throws(() => tracker.throwIfAborted(), (err) => err instanceof ToolError && err.code === ERROR_CODES.CANCELLED);
});
