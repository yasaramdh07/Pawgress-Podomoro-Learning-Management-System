import test from 'node:test';
import assert from 'node:assert/strict';

import { readJpegExifOrientation, needsExifTransform } from '../../public/assets/js/tools/core/exif.js';
import {
  computeImagePageLayout,
  resolveMarginPt,
  MAX_PDF_PAGE_SIDE_PT,
} from '../../public/assets/js/tools/core/image-pdf-layout.js';
import { defaultName, middleEllipsis } from '../../public/assets/js/tools/core/format.js';
import { loadToolPrefs, saveToolPrefs } from '../../public/assets/js/tools/core/prefs.js';

/**
 * Rakit buffer JPEG sintetis dengan segmen APP1 Exif yang berisi tag Orientation (0x0112).
 */
function buildExifJpeg({
  orientation = 1,
  littleEndian = true,
  fieldType = 3, // 3 = SHORT, 4 = LONG
  includeJfifApp0 = false,
  includeXmpApp1 = false,
} = {}) {
  const chunks = [];

  // SOI
  chunks.push(Uint8Array.from([0xff, 0xd8]));

  if (includeJfifApp0) {
    // APP0 JFIF pendek (panjang 16)
    chunks.push(
      Uint8Array.from([
        0xff, 0xe0, 0x00, 0x10,
        0x4a, 0x46, 0x49, 0x46, 0x00, // "JFIF\0"
        0x01, 0x01, 0x00, 0x00, 0x01, 0x00, 0x01, 0x00, 0x00,
      ])
    );
  }

  if (includeXmpApp1) {
    // APP1 non-Exif (mis. header XMP) yang harus dilewati pembaca EXIF
    const xmpPayload = Buffer.from('http://ns.adobe.com/xap/1.0/\0<x/>', 'ascii');
    const segLen = xmpPayload.length + 2;
    const xmpSeg = new Uint8Array(2 + segLen);
    xmpSeg[0] = 0xff;
    xmpSeg[1] = 0xe1;
    xmpSeg[2] = (segLen >> 8) & 0xff;
    xmpSeg[3] = segLen & 0xff;
    xmpSeg.set(xmpPayload, 4);
    chunks.push(xmpSeg);
  }

  // Bangun blok TIFF: 8 byte header + 2 byte jumlah entri + 2 entri x 12 byte + 4 byte next IFD = 38 byte
  const tiff = new Uint8Array(38);
  const view = new DataView(tiff.buffer);

  // Byte order: "II" (0x4949) atau "MM" (0x4D4D)
  tiff[0] = littleEndian ? 0x49 : 0x4d;
  tiff[1] = littleEndian ? 0x49 : 0x4d;
  view.setUint16(2, 0x002a, littleEndian);
  view.setUint32(4, 8, littleEndian); // IFD0 mulai di offset 8

  // IFD0: 2 entri (tag dummy 0x010F lebih dulu, lalu tag Orientation 0x0112)
  view.setUint16(8, 2, littleEndian);

  // Entri 0 (offset 10): tag 0x010F (Make)
  view.setUint16(10, 0x010f, littleEndian);
  view.setUint16(12, 2, littleEndian);
  view.setUint32(14, 4, littleEndian);
  view.setUint32(18, 0, littleEndian);

  // Entri 1 (offset 22): tag 0x0112 (Orientation)
  view.setUint16(22, 0x0112, littleEndian);
  view.setUint16(24, fieldType, littleEndian);
  view.setUint32(26, 1, littleEndian);
  if (fieldType === 4) {
    view.setUint32(30, orientation, littleEndian);
  } else {
    view.setUint16(30, orientation, littleEndian);
    view.setUint16(32, 0, littleEndian);
  }

  // Next IFD offset = 0
  view.setUint32(34, 0, littleEndian);

  // Bungkus ke APP1: FF E1 + length (2 + 6 + tiff.length) + "Exif\0\0" + tiff
  const app1Len = 2 + 6 + tiff.length;
  const app1 = new Uint8Array(2 + app1Len);
  app1[0] = 0xff;
  app1[1] = 0xe1;
  app1[2] = (app1Len >> 8) & 0xff;
  app1[3] = app1Len & 0xff;
  app1.set([0x45, 0x78, 0x69, 0x66, 0x00, 0x00], 4); // "Exif\0\0"
  app1.set(tiff, 10);
  chunks.push(app1);

  // SOS + byte gambar dummy + EOI
  chunks.push(Uint8Array.from([0xff, 0xda, 0x00, 0x08, 0x01, 0x01, 0x00, 0x00, 0x3f, 0x00, 0xaa, 0xff, 0xd9]));

  const totalLen = chunks.reduce((sum, c) => sum + c.length, 0);
  const out = new Uint8Array(totalLen);
  let pos = 0;
  for (const c of chunks) {
    out.set(c, pos);
    pos += c.length;
  }
  return out;
}

test('readJpegExifOrientation: membaca seluruh orientasi 1-8 pada format little-endian (II) dan big-endian (MM)', () => {
  for (let orient = 1; orient <= 8; orient += 1) {
    const jpgII = buildExifJpeg({ orientation: orient, littleEndian: true });
    const jpgMM = buildExifJpeg({
      orientation: orient,
      littleEndian: false,
      includeJfifApp0: true,
      includeXmpApp1: true,
    });

    assert.equal(readJpegExifOrientation(jpgII), orient, `II orientasi ${orient}`);
    assert.equal(readJpegExifOrientation(jpgMM.buffer), orient, `MM orientasi ${orient}`);
  }

  // Mendukung tag 0x0112 bertipe LONG (4) baik II maupun MM
  assert.equal(readJpegExifOrientation(buildExifJpeg({ orientation: 6, littleEndian: true, fieldType: 4 })), 6);
  assert.equal(readJpegExifOrientation(buildExifJpeg({ orientation: 8, littleEndian: false, fieldType: 4 })), 8);

  assert.equal(needsExifTransform(1), false);
  for (let orient = 2; orient <= 8; orient += 1) {
    assert.equal(needsExifTransform(orient), true);
  }
});

test('readJpegExifOrientation: mengembalikan 1 untuk JPEG tanpa EXIF, non-JPEG, dan berkas rusak/terpotong', () => {
  // JPEG polos tanpa APP1 Exif
  const plainJpeg = Uint8Array.from([
    0xff, 0xd8,
    0xff, 0xe0, 0x00, 0x10, 0x4a, 0x46, 0x49, 0x46, 0x00, 0x01, 0x01, 0x00, 0x00, 0x01, 0x00, 0x01, 0x00, 0x00,
    0xff, 0xda, 0x00, 0x04, 0x00, 0x00,
    0xff, 0xd9,
  ]);
  assert.equal(readJpegExifOrientation(plainJpeg), 1);

  // Berkas PNG / kosong
  const pngBytes = Uint8Array.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]);
  assert.equal(readJpegExifOrientation(pngBytes), 1);
  assert.equal(readJpegExifOrientation(new Uint8Array(0)), 1);

  // Nilai orientasi di luar 1..8 kembali ke 1
  assert.equal(readJpegExifOrientation(buildExifJpeg({ orientation: 0 })), 1);
  assert.equal(readJpegExifOrientation(buildExifJpeg({ orientation: 99 })), 1);

  // Berkas JPEG EXIF terpotong di tengah header TIFF / IFD tidak melempar galat
  const validExif = buildExifJpeg({ orientation: 6 });
  for (const cut of [2, 5, 10, 15, 22, 31]) {
    assert.equal(readJpegExifOrientation(validExif.slice(0, cut)), 1);
  }

  // Panjang segmen APP1 korup melebihi ukuran berkas
  const badLen = Uint8Array.from([0xff, 0xd8, 0xff, 0xe1, 0xff, 0xff, 0x45, 0x78, 0x69, 0x66]);
  assert.equal(readJpegExifOrientation(badLen), 1);
});

test('computeImagePageLayout: menghitung skala contain, posisi tengah, margin, dan orientasi otomatis', () => {
  assert.equal(resolveMarginPt('none'), 0);
  assert.equal(resolveMarginPt('small'), 20);
  assert.equal(resolveMarginPt('medium'), 40);

  // Foto lanskap 1600x800 (2:1) dengan A4 + orientasi otomatis + margin kecil (20 pt)
  const autoLandscape = computeImagePageLayout(1600, 800, {
    pageSize: 'a4',
    orientation: 'auto',
    margin: 'small',
  });
  assert.equal(autoLandscape.resolvedOrientation, 'landscape');
  assert.equal(autoLandscape.pageWidth, 841.89);
  assert.equal(autoLandscape.pageHeight, 595.28);
  assert.equal(autoLandscape.marginPt, 20);
  // Lebar area tersedia = 841.89 - 40 = 801.89 -> tinggi = 400.95 (muat di 555.28)
  assert.equal(autoLandscape.drawWidth, 801.89);
  assert.equal(autoLandscape.drawHeight, 400.95);
  assert.equal(autoLandscape.x, 20);
  assert.ok(Math.abs(autoLandscape.y - (20 + (555.28 - 400.95) / 2)) < 0.05);

  // Foto lanskap dipaksa halaman Letter Potret + margin sedang (40 pt)
  const forcedPortrait = computeImagePageLayout(1200, 600, {
    pageSize: 'letter',
    orientation: 'portrait',
    margin: 'medium',
  });
  assert.equal(forcedPortrait.resolvedOrientation, 'portrait');
  assert.equal(forcedPortrait.pageWidth, 612);
  assert.equal(forcedPortrait.pageHeight, 792);
  // Area tersedia = 532 x 712 -> gambar 2:1 diskalakan ke 532 x 266 tepat di tengah vertikal
  assert.equal(forcedPortrait.drawWidth, 532);
  assert.equal(forcedPortrait.drawHeight, 266);
  assert.equal(forcedPortrait.x, 40);
  assert.equal(forcedPortrait.y, 40 + (712 - 266) / 2);
});

test('computeImagePageLayout: mode "Sesuai gambar" memakai piksel x 0,75 pt dan membatasi sisi terpanjang 14400 pt', () => {
  const normalFit = computeImagePageLayout(1000, 800, {
    pageSize: 'fit',
    orientation: 'portrait', // diabaikan pada mode fit karena ukuran mengikuti gambar
    margin: 'none',
  });
  assert.equal(normalFit.pageWidth, 750);
  assert.equal(normalFit.pageHeight, 600);
  assert.equal(normalFit.drawWidth, 750);
  assert.equal(normalFit.drawHeight, 600);
  assert.equal(normalFit.x, 0);
  assert.equal(normalFit.y, 0);

  const fitWithMargin = computeImagePageLayout(1000, 800, {
    pageSize: 'fit',
    margin: 'small', // +20 pt tiap sisi
  });
  assert.equal(fitWithMargin.pageWidth, 790);
  assert.equal(fitWithMargin.pageHeight, 640);
  assert.equal(fitWithMargin.x, 20);
  assert.equal(fitWithMargin.y, 20);

  // Gambar raksasa 24000 x 12000 px -> 18000 x 9000 pt -> dipangkas proporsional ke 14400 x 7200 pt
  const cappedFit = computeImagePageLayout(24000, 12000, {
    pageSize: 'fit',
    margin: 'none',
  });
  assert.equal(cappedFit.pageWidth, MAX_PDF_PAGE_SIDE_PT);
  assert.equal(cappedFit.pageHeight, 7200);
  assert.equal(cappedFit.drawWidth, 14400);
  assert.equal(cappedFit.drawHeight, 7200);
});

test('defaultName, middleEllipsis, dan penyimpanan preferensi opsi tanpa nama berkas', () => {
  const fixedDate = new Date(2026, 11, 27);
  assert.equal(defaultName('gabungan', fixedDate), 'gabungan-20261227');
  assert.equal(defaultName('gabungan', fixedDate, '.pdf'), 'gabungan-20261227.pdf');
  assert.equal(defaultName('gambar', fixedDate, '.pdf'), 'gambar-20261227.pdf');

  const shortened = middleEllipsis('catatan-kuliah-kalkulus-semester-ganjil-final-revisi.pdf', 26);
  assert.ok(shortened.length <= 26);
  assert.ok(shortened.endsWith('.pdf'));
  assert.ok(shortened.includes('…'));

  // Simulasi localStorage untuk memastikan hanya kunci opsi yang diizinkan yang disimpan
  const store = new Map();
  const prevStorage = globalThis.localStorage;
  globalThis.localStorage = {
    getItem: (k) => (store.has(k) ? store.get(k) : null),
    setItem: (k, v) => store.set(k, String(v)),
  };

  try {
    saveToolPrefs(
      'image-to-pdf',
      {
        pageSize: 'letter',
        orientation: 'landscape',
        margin: 'medium',
        quality: 'compact',
        outputFilename: 'rahasia.pdf',
        selectedFile: 'foto-ktp.jpg',
      },
      ['pageSize', 'orientation', 'margin', 'quality', 'outputFilename', 'selectedFile']
    );

    const rawSaved = store.get('pawgress_tool_prefs:image-to-pdf');
    assert.ok(rawSaved);
    assert.ok(!rawSaved.includes('rahasia.pdf'));
    assert.ok(!rawSaved.includes('foto-ktp.jpg'));

    const loaded = loadToolPrefs(
      'image-to-pdf',
      { pageSize: 'a4', orientation: 'auto', margin: 'small', quality: 'original' },
      {
        pageSize: ['a4', 'letter', 'fit'],
        orientation: ['auto', 'portrait', 'landscape'],
        margin: ['none', 'small', 'medium'],
        quality: ['original', 'compact'],
      }
    );

    assert.deepEqual(loaded, {
      pageSize: 'letter',
      orientation: 'landscape',
      margin: 'medium',
      quality: 'compact',
    });
  } finally {
    globalThis.localStorage = prevStorage;
  }
});
