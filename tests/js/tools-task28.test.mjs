import test from 'node:test';
import assert from 'node:assert/strict';

import { MB } from '../../public/assets/js/tools/core/limits.js';
import {
  COMPRESS_LEVEL_KEYS,
  COMPRESS_LEVELS,
  COMPRESS_STRATEGIES,
  LEVEL_ORDER,
  MAX_COMPRESS_ATTEMPTS,
  buildCompressionLadder,
  chooseInitialLadderIndex,
  chooseNextLadderStep,
  parseTargetMegabytes,
} from '../../public/assets/js/tools/core/compress-levels.js';
import {
  RESULT_STATUS,
  buildCompressedFilename,
  checkPdfImageEligibility,
  computeCompressedImageDimensions,
  computeRasterPageDimensions,
  evaluateCompressionOutcome,
  shouldReplaceCompressedImage,
} from '../../public/assets/js/tools/core/pdf-compress-logic.js';
import {
  detectDocumentContainerFromBytes,
  inspectOfficeZipEntries,
  isSafeZipEntryPath,
} from '../../public/assets/js/tools/core/doc-type-detector.js';

test('compress-levels: nilai parameter sesuai PRD 3.2 dan berurutan dari ringan ke hemat', () => {
  assert.deepEqual(LEVEL_ORDER, ['balanced', 'compact', 'extreme']);

  assert.equal(COMPRESS_LEVELS.balanced.jpegQuality, 0.75);
  assert.equal(COMPRESS_LEVELS.balanced.maxDimensionPx, 2000);
  assert.equal(COMPRESS_LEVELS.balanced.rasterScale, 1.5);
  assert.equal(COMPRESS_LEVELS.balanced.rasterQuality, 0.75);

  assert.equal(COMPRESS_LEVELS.compact.jpegQuality, 0.60);
  assert.equal(COMPRESS_LEVELS.compact.maxDimensionPx, 1400);
  assert.equal(COMPRESS_LEVELS.compact.rasterScale, 1.25);
  assert.equal(COMPRESS_LEVELS.compact.rasterQuality, 0.60);

  assert.equal(COMPRESS_LEVELS.extreme.jpegQuality, 0.45);
  assert.equal(COMPRESS_LEVELS.extreme.maxDimensionPx, 1000);
  assert.equal(COMPRESS_LEVELS.extreme.rasterScale, 1.0);
  assert.equal(COMPRESS_LEVELS.extreme.rasterQuality, 0.45);

  // Pastikan urutan monoton turun dari ringan ke hemat
  for (let i = 0; i < LEVEL_ORDER.length - 1; i += 1) {
    const cur = COMPRESS_LEVELS[LEVEL_ORDER[i]];
    const nxt = COMPRESS_LEVELS[LEVEL_ORDER[i + 1]];
    assert.ok(cur.jpegQuality > nxt.jpegQuality);
    assert.ok(cur.maxDimensionPx > nxt.maxDimensionPx);
    assert.ok(cur.rasterScale > nxt.rasterScale);
    assert.ok(cur.rasterQuality > nxt.rasterQuality);
  }

  // Parsing target MB dengan koma/titik
  const parsed = parseTargetMegabytes('3,5');
  assert.equal(parsed.ok, true);
  assert.equal(parsed.bytes, Math.round(3.5 * MB));
  assert.equal(parseTargetMegabytes('abc').ok, false);
});

test('chooseNextLadderStep: berhenti di percobaan 1/2/3 saat target tercapai, batas 4 percobaan, izin raster mati vs hidup', () => {
  const target2Mb = 2 * MB;
  const orig10Mb = 10 * MB;

  // 1. Izin raster MATI -> hanya 3 langkah strategi 1 (image_recompress)
  const ladderNoRaster = buildCompressionLadder({
    hasTarget: true,
    allowRaster: false,
    docKind: 'pdf',
  });
  assert.equal(ladderNoRaster.length, 3);
  assert.ok(ladderNoRaster.every((s) => s.strategy === COMPRESS_STRATEGIES.IMAGE_RECOMPRESS));

  // Tercapai di percobaan 1
  const met1 = chooseNextLadderStep({
    ladder: ladderNoRaster,
    currentIndex: 0,
    attemptsUsed: 1,
    targetBytes: target2Mb,
    originalBytes: orig10Mb,
    lastResultBytes: Math.round(1.8 * MB),
    eligibleImages: 10,
  });
  assert.equal(met1.done, true);
  assert.equal(met1.reason, 'target_met');

  // Belum tercapai di percobaan 1 -> lanjut ke percobaan 2 (compact), lalu tercapai di percobaan 2
  const stepTo2 = chooseNextLadderStep({
    ladder: ladderNoRaster,
    currentIndex: 0,
    attemptsUsed: 1,
    targetBytes: target2Mb,
    originalBytes: orig10Mb,
    lastResultBytes: 4 * MB,
    eligibleImages: 10,
  });
  assert.equal(stepTo2.done, false);
  assert.equal(stepTo2.nextIndex, 1);
  assert.equal(stepTo2.nextStep.levelKey, COMPRESS_LEVEL_KEYS.COMPACT);

  const met2 = chooseNextLadderStep({
    ladder: ladderNoRaster,
    currentIndex: 1,
    attemptsUsed: 2,
    targetBytes: target2Mb,
    originalBytes: orig10Mb,
    lastResultBytes: Math.round(1.95 * MB),
    eligibleImages: 10,
  });
  assert.equal(met2.done, true);
  assert.equal(met2.reason, 'target_met');

  // Belum tercapai di percobaan 2 -> lanjut ke percobaan 3 (extreme), lalu tercapai di percobaan 3
  const stepTo3 = chooseNextLadderStep({
    ladder: ladderNoRaster,
    currentIndex: 1,
    attemptsUsed: 2,
    targetBytes: target2Mb,
    originalBytes: orig10Mb,
    lastResultBytes: 3 * MB,
    eligibleImages: 10,
  });
  assert.equal(stepTo3.done, false);
  assert.equal(stepTo3.nextIndex, 2);

  const met3 = chooseNextLadderStep({
    ladder: ladderNoRaster,
    currentIndex: 2,
    attemptsUsed: 3,
    targetBytes: target2Mb,
    originalBytes: orig10Mb,
    lastResultBytes: Math.round(1.5 * MB),
    eligibleImages: 10,
  });
  assert.equal(met3.done, true);
  assert.equal(met3.reason, 'target_met');

  // Tidak tercapai di percobaan 3 dengan raster mati -> selesai (ladder_exhausted), tidak masuk ke raster
  const exhaustedNoRaster = chooseNextLadderStep({
    ladder: ladderNoRaster,
    currentIndex: 2,
    attemptsUsed: 3,
    targetBytes: target2Mb,
    originalBytes: orig10Mb,
    lastResultBytes: Math.round(2.6 * MB),
    eligibleImages: 10,
  });
  assert.equal(exhaustedNoRaster.done, true);
  assert.equal(exhaustedNoRaster.reason, 'ladder_exhausted');

  // 2. Izin raster HIDUP -> setelah strategi 1 habis di percobaan 3, percobaan ke-4 memakai rasterize lalu berhenti di batas 4 percobaan
  const ladderWithRaster = buildCompressionLadder({
    hasTarget: true,
    allowRaster: true,
    docKind: 'pdf',
  });
  assert.equal(ladderWithRaster.length, 6);

  const stepTo4Raster = chooseNextLadderStep({
    ladder: ladderWithRaster,
    currentIndex: 2,
    attemptsUsed: 3,
    maxAttempts: MAX_COMPRESS_ATTEMPTS,
    targetBytes: target2Mb,
    originalBytes: orig10Mb,
    lastResultBytes: 4 * MB,
    eligibleImages: 10,
  });
  assert.equal(stepTo4Raster.done, false);
  assert.equal(stepTo4Raster.nextStep.strategy, COMPRESS_STRATEGIES.RASTERIZE);

  const stopAt4 = chooseNextLadderStep({
    ladder: ladderWithRaster,
    currentIndex: stepTo4Raster.nextIndex,
    attemptsUsed: 4,
    maxAttempts: MAX_COMPRESS_ATTEMPTS,
    targetBytes: target2Mb,
    originalBytes: orig10Mb,
    lastResultBytes: Math.round(2.3 * MB),
    eligibleImages: null,
  });
  assert.equal(stopAt4.done, true);
  assert.equal(stopAt4.reason, 'max_attempts_reached');

  // Estimasi sampel memilih tingkat awal lebih tinggi bila proyeksi balanced terlalu besar
  const initIdx = chooseInitialLadderIndex({
    ladder: ladderWithRaster,
    estimatedBalancedBytes: 6 * MB,
    estimatedCompactBytes: Math.round(2.1 * MB),
    targetBytes: target2Mb,
    eligibleImages: 12,
  });
  assert.equal(initIdx, 1); // langsung mulai dari Hemat (compact)
});

test('shouldReplaceCompressedImage: hemat 9% tidak diganti, 10% diganti, hasil lebih besar tidak diganti', () => {
  // Hemat 9% (1000 -> 910) -> TIDAK diganti
  const ninePct = shouldReplaceCompressedImage(1000, 910);
  assert.equal(ninePct.replace, false);

  // Hemat tepat 10% (1000 -> 900) -> DIGANTI
  const tenPct = shouldReplaceCompressedImage(1000, 900);
  assert.equal(tenPct.replace, true);
  assert.equal(tenPct.savedBytes, 100);

  // Hemat 40% (1000 -> 600) -> DIGANTI
  assert.equal(shouldReplaceCompressedImage(1000, 600).replace, true);

  // Ukuran sama atau lebih besar -> TIDAK diganti
  assert.equal(shouldReplaceCompressedImage(1000, 1000).replace, false);
  assert.equal(shouldReplaceCompressedImage(1000, 1250).replace, false);
});

test('checkPdfImageEligibility: hanya DCTDecode DeviceRGB 8-bit tanpa Mask/ImageMask/Decode/SMask-target yang layak', () => {
  const validBase = {
    subtype: '/Image',
    filter: '/DCTDecode',
    colorSpace: '/DeviceRGB',
    bitsPerComponent: 8,
    hasDecode: false,
    hasMask: false,
    imageMask: false,
    isSmaskTarget: false,
  };

  assert.deepEqual(checkPdfImageEligibility(validBase), { eligible: true, reason: null });
  // Filter array tunggal [/DCTDecode] tetap layak
  assert.equal(checkPdfImageEligibility({ ...validBase, filter: ['/DCTDecode'] }).eligible, true);

  // Semua kasus tidak layak sesuai PRD 3.4
  assert.deepEqual(checkPdfImageEligibility({ ...validBase, colorSpace: 'DeviceGray' }), {
    eligible: false,
    reason: 'grayscale',
  });
  assert.deepEqual(checkPdfImageEligibility({ ...validBase, colorSpace: '/DeviceCMYK' }), {
    eligible: false,
    reason: 'cmyk',
  });
  assert.deepEqual(checkPdfImageEligibility({ ...validBase, colorSpace: ['/Indexed', '/DeviceRGB', 255] }), {
    eligible: false,
    reason: 'indexed',
  });
  assert.deepEqual(checkPdfImageEligibility({ ...validBase, filter: 'JBIG2Decode' }), {
    eligible: false,
    reason: 'jbig2',
  });
  assert.deepEqual(checkPdfImageEligibility({ ...validBase, filter: 'CCITTFaxDecode' }), {
    eligible: false,
    reason: 'ccitt',
  });
  assert.deepEqual(checkPdfImageEligibility({ ...validBase, filter: 'JPXDecode' }), {
    eligible: false,
    reason: 'jpx',
  });
  assert.deepEqual(checkPdfImageEligibility({ ...validBase, hasMask: true }), {
    eligible: false,
    reason: 'masked',
  });
  assert.deepEqual(checkPdfImageEligibility({ ...validBase, imageMask: true }), {
    eligible: false,
    reason: 'masked',
  });
  assert.deepEqual(checkPdfImageEligibility({ ...validBase, hasDecode: true }), {
    eligible: false,
    reason: 'custom_decode',
  });
  assert.deepEqual(checkPdfImageEligibility({ ...validBase, isSmaskTarget: true }), {
    eligible: false,
    reason: 'smask',
  });
  assert.deepEqual(checkPdfImageEligibility({ ...validBase, filters: ['FlateDecode', 'DCTDecode'] }), {
    eligible: false,
    reason: 'multi_filter',
  });
  assert.deepEqual(checkPdfImageEligibility({ ...validBase, bitsPerComponent: 4 }), {
    eligible: false,
    reason: 'bits_per_component',
  });
});

test('computeCompressedImageDimensions & computeRasterPageDimensions: tanpa memperbesar, batas 16 MP, gambar sangat panjang', () => {
  // Gambar kecil 800x600 pada batas 2000 px tidak diperbesar
  const small = computeCompressedImageDimensions(800, 600, 2000);
  assert.deepEqual([small.width, small.height, small.resized], [800, 600, false]);

  // Gambar 4000x3000 pada tingkat Hemat (1400 px) -> 1400x1050
  const shrunk = computeCompressedImageDimensions(4000, 3000, 1400);
  assert.deepEqual([shrunk.width, shrunk.height, shrunk.resized], [1400, 1050, true]);

  // Batas 16 megapiksel tetap ditegakkan walau batas sisi besar
  const huge = computeCompressedImageDimensions(8000, 6000, 10000);
  assert.ok(huge.width * huge.height <= 16_000_000);
  assert.equal(huge.clampedPixels, true);

  // Gambar sangat panjang (800 x 40000 = 32 MP) tetap proporsional dan <= 16 MP
  const veryTall = computeCompressedImageDimensions(800, 40000, 50000);
  assert.ok(veryTall.width >= 1 && veryTall.height >= 1);
  assert.ok(veryTall.width * veryTall.height <= 16_000_000);
  assert.ok(veryTall.height > veryTall.width * 40);

  // Dimensi halaman raster dibatasi 16 MP pada halaman raksasa
  const giantPage = computeRasterPageDimensions(5000, 5000, 1.5);
  assert.ok(giantPage.width * giantPage.height <= 16_000_000);
  assert.equal(giantPage.clamped, true);
});

test('evaluateCompressionOutcome, buildCompressedFilename, dan validasi ZIP Office anti zip-bomb', () => {
  // 1. Berhasil mencapai target
  const okOut = evaluateCompressionOutcome({
    originalBytes: 8 * MB,
    candidateBytes: Math.round(1.6 * MB),
    targetBytes: 2 * MB,
    targetLabel: '2 MB',
    strategyUsed: 'image_recompress',
    levelLabel: 'Hemat',
    replacedImages: 14,
    skippedImages: 2,
    skippedReasons: { jbig2: 2 },
  });
  assert.equal(okOut.status, RESULT_STATUS.SUCCESS);
  assert.equal(okOut.useCandidate, true);
  assert.equal(okOut.badgeText, 'Berhasil');
  assert.match(okOut.headline, /Berhasil\. Hemat 80%/);
  assert.match(okOut.methodSummary, /14 gambar dikecilkan/);
  assert.match(okOut.methodSummary, /Teks tetap utuh\./);

  // 2. Lebih kecil dari asli tetapi belum mencapai target
  const unmetOut = evaluateCompressionOutcome({
    originalBytes: 10 * MB,
    candidateBytes: Math.round(3.4 * MB),
    targetBytes: 2 * MB,
    targetLabel: '2 MB',
    strategyUsed: 'image_recompress',
    levelLabel: 'Sangat hemat',
    replacedImages: 8,
  });
  assert.equal(unmetOut.status, RESULT_STATUS.TARGET_UNMET);
  assert.equal(unmetOut.useCandidate, true);
  assert.equal(unmetOut.badgeText, 'Belum mencapai 2 MB');
  assert.match(unmetOut.headline, /Belum mencapai 2 MB\. Hasil terkecil:/);

  // 3. Hasil tidak lebih kecil dari aslinya -> dibuang & dilaporkan "Sudah optimal"
  const optimalOut = evaluateCompressionOutcome({
    originalBytes: 500_000,
    candidateBytes: 520_000,
    targetBytes: null,
  });
  assert.equal(optimalOut.status, RESULT_STATUS.OPTIMAL);
  assert.equal(optimalOut.useCandidate, false);
  assert.equal(optimalOut.finalBytes, 500_000);
  assert.equal(optimalOut.badgeText, 'Sudah optimal');

  // 4. Nama hasil <nama>-kecil.pdf tanpa tabrakan
  const used = new Set();
  assert.equal(buildCompressedFilename('Laporan Akhir.pdf', 'pdf', used), 'Laporan Akhir-kecil.pdf');
  assert.equal(buildCompressedFilename('Laporan Akhir.PDF', 'pdf', used), 'Laporan Akhir-kecil-2.pdf');

  // 5. Perlindungan zip bomb & deteksi kontainer dokumen
  assert.equal(detectDocumentContainerFromBytes(Buffer.from('%PDF-1.7\n', 'ascii')), 'pdf');
  assert.equal(
    detectDocumentContainerFromBytes(Uint8Array.from([0xd0, 0xcf, 0x11, 0xe0, 0xa1, 0xb1, 0x1a, 0xe1, 0, 0])),
    'ole_legacy'
  );
  assert.equal(isSafeZipEntryPath('ppt/media/image1.jpeg'), true);
  assert.equal(isSafeZipEntryPath('../evil.xml'), false);
  assert.equal(isSafeZipEntryPath('/abs/path.xml'), false);

  const validPptx = inspectOfficeZipEntries([
    { name: '[Content_Types].xml', uncompressedSize: 1200 },
    { name: 'ppt/presentation.xml', uncompressedSize: 4500 },
    { name: 'ppt/media/image1.jpg', uncompressedSize: 250_000 },
    { name: 'ppt/media/image2.png', uncompressedSize: 120_000 },
  ]);
  assert.equal(validPptx.ok, true);
  assert.equal(validPptx.kind, 'pptx');
  assert.equal(validPptx.mediaImageCount, 2);

  // Zip bomb (> 500 MB) ditolak sebelum dekompresi
  const bombZip = inspectOfficeZipEntries([
    { name: '[Content_Types].xml', uncompressedSize: 1000 },
    { name: 'word/document.xml', uncompressedSize: 600 * MB },
  ]);
  assert.equal(bombZip.ok, false);
  assert.equal(bombZip.reason, 'suspicious_zip');
});
