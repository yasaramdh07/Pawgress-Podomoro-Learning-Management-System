import test from 'node:test';
import assert from 'node:assert/strict';

import { MB } from '../../public/assets/js/tools/core/limits.js';
import { RESULT_STATUS, buildCompressedFilename } from '../../public/assets/js/tools/core/pdf-compress-logic.js';
import {
  DOC_COMPRESS_MICROCOPY,
  detectDocumentContainerFromBytes,
  inspectOfficeZipEntries,
} from '../../public/assets/js/tools/core/doc-type-detector.js';
import {
  checkOfficeMediaEligibility,
  evaluateOfficeCompressionOutcome,
  isOfficeArchiveSmallerEnough,
  shouldReplaceOfficeMedia,
} from '../../public/assets/js/tools/core/office-compress-logic.js';

/**
 * Buat byte JPEG sintetis dengan tag EXIF Orientation (0x0112).
 */
function buildExifJpegBytes(orientation = 1) {
  const tiff = new Uint8Array(26);
  const view = new DataView(tiff.buffer);
  tiff[0] = 0x49; // 'I'
  tiff[1] = 0x49; // 'I'
  view.setUint16(2, 0x002a, true);
  view.setUint32(4, 8, true);
  view.setUint16(8, 1, true); // 1 entri IFD0
  view.setUint16(10, 0x0112, true);
  view.setUint16(12, 3, true); // SHORT
  view.setUint32(14, 1, true);
  view.setUint16(18, orientation, true);
  view.setUint32(22, 0, true);

  const app1Len = 2 + 6 + tiff.length;
  const out = new Uint8Array(2 + 2 + app1Len + 2);
  out[0] = 0xff;
  out[1] = 0xd8;
  out[2] = 0xff;
  out[3] = 0xe1;
  out[4] = (app1Len >> 8) & 0xff;
  out[5] = app1Len & 0xff;
  out.set([0x45, 0x78, 0x69, 0x66, 0x00, 0x00], 6);
  out.set(tiff, 12);
  out[out.length - 2] = 0xff;
  out[out.length - 1] = 0xd9;
  return out;
}

const PNG_MAGIC = Uint8Array.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a, 0, 0, 0, 0]);

test('inspectOfficeZipEntries: PPTX/DOCX/XLSX valid, ZIP biasa, entri hilang, path berbahaya, makro, dan batas >1000 entri', () => {
  // 1. Menerima daftar nama entri murni (string[]) untuk PPTX, DOCX, XLSX
  const pptx = inspectOfficeZipEntries([
    '[Content_Types].xml',
    '_rels/.rels',
    'ppt/presentation.xml',
    'ppt/media/image1.jpg',
    'ppt/media/image2.png',
    'ppt/media/clip1.mp4',
  ]);
  assert.equal(pptx.ok, true);
  assert.equal(pptx.kind, 'pptx');
  assert.equal(pptx.mediaImageCount, 2);
  assert.equal(pptx.mediaAvCount, 1);

  const docx = inspectOfficeZipEntries([
    '[Content_Types].xml',
    'word/document.xml',
    'word/media/image1.jpeg',
  ]);
  assert.equal(docx.ok, true);
  assert.equal(docx.kind, 'docx');
  assert.equal(docx.mediaImageCount, 1);

  const xlsx = inspectOfficeZipEntries([
    '[Content_Types].xml',
    'xl/workbook.xml',
    'xl/media/image1.png',
  ]);
  assert.equal(xlsx.ok, true);
  assert.equal(xlsx.kind, 'xlsx');
  assert.equal(xlsx.mediaImageCount, 1);

  // 2. ZIP biasa bukan Office
  const plainZip = inspectOfficeZipEntries(['README.txt', 'src/index.js'], { fileName: 'arsip.zip' });
  assert.equal(plainZip.ok, false);
  assert.equal(plainZip.reason, 'not_office');
  assert.equal(plainZip.message, 'arsip.zip bukan dokumen yang didukung alat ini.');

  // 3. Entri utama hilang (ada [Content_Types].xml tetapi tanpa ppt/presentation.xml)
  const missingMain = inspectOfficeZipEntries(['[Content_Types].xml', 'ppt/slides/slide1.xml']);
  assert.equal(missingMain.ok, false);
  assert.equal(missingMain.reason, 'not_office');

  // Tanpa [Content_Types].xml
  const missingCt = inspectOfficeZipEntries(['word/document.xml']);
  assert.equal(missingCt.ok, false);
  assert.equal(missingCt.reason, 'not_office');

  // 4. Nama entri berbahaya (path traversal .. atau diawali /)
  for (const dangerous of ['../evil.xml', 'ppt/../../etc/passwd', '/ppt/presentation.xml', '\\word\\document.xml']) {
    const res = inspectOfficeZipEntries(['[Content_Types].xml', 'ppt/presentation.xml', dangerous]);
    assert.equal(res.ok, false, `Path ${dangerous} wajib ditolak`);
    assert.equal(res.reason, 'suspicious_zip');
    assert.equal(res.message, DOC_COMPRESS_MICROCOPY.SUSPICIOUS_ZIP);
  }

  // 5. Jumlah entri melebihi batas (> 1.000 entri)
  const tooManyEntries = ['[Content_Types].xml', 'word/document.xml'];
  for (let i = 0; i < 1000; i += 1) {
    tooManyEntries.push(`word/slides/item-${i}.xml`);
  }
  const overCount = inspectOfficeZipEntries(tooManyEntries);
  assert.equal(overCount.ok, false);
  assert.equal(overCount.reason, 'suspicious_zip');

  // Ukuran terdekompresi melebihi 500 MB
  const overSize = inspectOfficeZipEntries([
    { name: '[Content_Types].xml', uncompressedSize: 1024 },
    { name: 'ppt/presentation.xml', uncompressedSize: 501 * MB },
  ]);
  assert.equal(overSize.ok, false);
  assert.equal(overSize.reason, 'suspicious_zip');

  // 6. Dokumen bermakro (.pptm / vbaProject.bin / content-type macroEnabled)
  const macroByFile = inspectOfficeZipEntries(['[Content_Types].xml', 'ppt/presentation.xml', 'ppt/vbaProject.bin']);
  assert.equal(macroByFile.ok, false);
  assert.equal(macroByFile.reason, 'macro');
  assert.equal(macroByFile.message, DOC_COMPRESS_MICROCOPY.MACRO);

  const macroByXml = inspectOfficeZipEntries(['[Content_Types].xml', 'word/document.xml'], {
    contentTypesXml: '<Override ContentType="application/vnd.ms-word.document.macroEnabled.main+xml"/>',
  });
  assert.equal(macroByXml.ok, false);
  assert.equal(macroByXml.reason, 'macro');

  // 7. Kontainer OLE2 lama vs OLE2 terenkripsi (EncryptedPackage)
  const olePlain = Uint8Array.from([0xd0, 0xcf, 0x11, 0xe0, 0xa1, 0xb1, 0x1a, 0xe1, 0, 0, 0, 0]);
  assert.equal(detectDocumentContainerFromBytes(olePlain), 'ole_legacy');

  const encMarker = Buffer.from('EncryptedPackage', 'utf16le');
  const oleEncrypted = new Uint8Array(8 + encMarker.length);
  oleEncrypted.set([0xd0, 0xcf, 0x11, 0xe0, 0xa1, 0xb1, 0x1a, 0xe1], 0);
  oleEncrypted.set(encMarker, 8);
  assert.equal(detectDocumentContainerFromBytes(oleEncrypted), 'ole_encrypted');
});

test('checkOfficeMediaEligibility: jpg/jpeg/png layak; gif/emf/wmf/svg/mp4 tidak layak; JPEG EXIF 6 dilewati', () => {
  const jpegOrient1 = buildExifJpegBytes(1);
  const jpegOrient6 = buildExifJpegBytes(6);

  // Layak: .jpg, .jpeg (EXIF 1), dan .png di folder media
  assert.equal(checkOfficeMediaEligibility('ppt/media/image1.jpg', jpegOrient1, 'ppt/media/').eligible, true);
  assert.equal(checkOfficeMediaEligibility('word/media/foto.jpeg', jpegOrient1, 'word/media/').eligible, true);
  assert.equal(checkOfficeMediaEligibility('xl/media/bagan.png', PNG_MAGIC, 'xl/media/').eligible, true);

  // JPEG dengan orientasi EXIF 6 WAJIB dilewati agar rotasi di slide tidak rusak
  const exif6Res = checkOfficeMediaEligibility('ppt/media/kamera.jpg', jpegOrient6, 'ppt/media/');
  assert.equal(exif6Res.eligible, false);
  assert.equal(exif6Res.reason, 'exif_orientation');
  assert.equal(exif6Res.exifOrientation, 6);

  // Format lain di folder media tidak layak
  for (const ext of ['gif', 'emf', 'wmf', 'svg', 'bmp', 'tiff']) {
    const res = checkOfficeMediaEligibility(`ppt/media/item.${ext}`, null, 'ppt/media/');
    assert.equal(res.inMediaFolder, true);
    assert.equal(res.eligible, false, `${ext} seharusnya tidak diubah`);
    assert.equal(res.reason, 'unsupported_media_format');
  }

  // Video/audio dikenali khusus
  const mp4Res = checkOfficeMediaEligibility('ppt/media/media1.mp4', null, 'ppt/media/');
  assert.equal(mp4Res.inMediaFolder, true);
  assert.equal(mp4Res.eligible, false);
  assert.equal(mp4Res.mediaType, 'video_audio');
  assert.equal(mp4Res.reason, 'video_audio');

  // Berkas di luar folder media (mis. docProps/thumbnail.jpeg) tidak disentuh
  const outside = checkOfficeMediaEligibility('docProps/thumbnail.jpeg', jpegOrient1, 'ppt/media/');
  assert.equal(outside.inMediaFolder, false);
  assert.equal(outside.eligible, false);
});

test('shouldReplaceOfficeMedia & isOfficeArchiveSmallerEnough: JPEG 9% vs 10%, PNG lebih besar, dan ambang arsip 5%', () => {
  // JPEG hemat 9% tidak diganti; hemat 10% diganti
  assert.equal(
    shouldReplaceOfficeMedia({ mediaType: 'jpeg', originalBytes: 1000, candidateBytes: 910 }).replace,
    false
  );
  assert.equal(
    shouldReplaceOfficeMedia({ mediaType: 'jpeg', originalBytes: 1000, candidateBytes: 900 }).replace,
    true
  );

  // PNG: hanya diganti bila resolusi diperkecil DAN hasil lebih kecil
  assert.equal(
    shouldReplaceOfficeMedia({ mediaType: 'png', originalBytes: 1000, candidateBytes: 850, wasResized: true }).replace,
    true
  );
  assert.equal(
    shouldReplaceOfficeMedia({ mediaType: 'png', originalBytes: 1000, candidateBytes: 1050, wasResized: true }).replace,
    false
  );
  assert.equal(
    shouldReplaceOfficeMedia({ mediaType: 'png', originalBytes: 1000, candidateBytes: 700, wasResized: false }).replace,
    false
  );

  // Arsip Office: hemat 4% dibuang ("Sudah optimal"), hemat >= 5% diterima
  assert.equal(isOfficeArchiveSmallerEnough(1000, 960), false);
  assert.equal(isOfficeArchiveSmallerEnough(1000, 950), true);
});

test('evaluateOfficeCompressionOutcome: dikecilkan + dilewati + banner Office, sudah optimal, dan pesan video besar', () => {
  // 1. Berhasil dikecilkan dengan gambar dilewati -> memuat banner pemeriksaan Office
  const okPptx = evaluateOfficeCompressionOutcome({
    kind: 'pptx',
    originalBytes: 12 * MB,
    candidateBytes: 3 * MB,
    targetBytes: 5 * MB,
    targetLabel: '5 MB',
    levelLabel: 'Hemat',
    replacedImages: 18,
    skippedImages: 2,
    skippedReasons: { exif_orientation: 1, unsupported_media_format: 1 },
    avBytes: 0,
    avCount: 0,
  });
  assert.equal(okPptx.status, RESULT_STATUS.SUCCESS);
  assert.equal(okPptx.useCandidate, true);
  assert.equal(okPptx.officeCheckBanner, DOC_COMPRESS_MICROCOPY.OFFICE_CHECK_BANNER);
  assert.match(okPptx.methodSummary, /18 gambar dikecilkan/);
  assert.match(okPptx.methodSummary, /2 dilewati/);

  // 2. Sudah optimal (hemat < 5%) -> hasil dibuang
  const optimalDocx = evaluateOfficeCompressionOutcome({
    kind: 'docx',
    originalBytes: 1_000_000,
    candidateBytes: 970_000, // hanya 3%
    replacedImages: 1,
    skippedImages: 0,
  });
  assert.equal(optimalDocx.status, RESULT_STATUS.OPTIMAL);
  assert.equal(optimalDocx.useCandidate, false);
  assert.equal(optimalDocx.finalBytes, 1_000_000);
  assert.equal(optimalDocx.officeCheckBanner, null);

  // 3. PPTX besar karena video/audio tersemat
  const videoPptx = evaluateOfficeCompressionOutcome({
    kind: 'pptx',
    originalBytes: 25 * MB,
    candidateBytes: 22 * MB,
    targetBytes: 5 * MB,
    targetLabel: '5 MB',
    levelLabel: 'Sangat hemat',
    replacedImages: 4,
    skippedImages: 0,
    avBytes: 20 * MB,
    avCount: 1,
  });
  assert.equal(videoPptx.status, RESULT_STATUS.TARGET_UNMET);
  assert.equal(videoPptx.avNotice, DOC_COMPRESS_MICROCOPY.HEAVY_AV_MEDIA);
  assert.equal(videoPptx.officeCheckBanner, DOC_COMPRESS_MICROCOPY.OFFICE_CHECK_BANNER);

  // Nama hasil Office mempertahankan ekstensi asli (.pptx / .docx / .xlsx)
  const used = new Set();
  assert.equal(buildCompressedFilename('Presentasi Kelompok.pptx', 'pptx', used), 'Presentasi Kelompok-kecil.pptx');
  assert.equal(buildCompressedFilename('Laporan Praktikum.docx', 'docx', used), 'Laporan Praktikum-kecil.docx');
  assert.equal(buildCompressedFilename('Data Survei.xlsx', 'xlsx', used), 'Data Survei-kecil.xlsx');
});
