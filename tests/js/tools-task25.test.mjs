import test from 'node:test';
import assert from 'node:assert/strict';

import {
  SPLIT_MODES,
  buildSplitPartFilename,
  buildSplitPlan,
  extractPdfBaseName,
} from '../../public/assets/js/tools/core/split-plan.js';
import {
  buildExtractSelectedPlan,
  buildSaveArrangementPlan,
  canDeleteSelected,
  clearSelection,
  createOrganizerState,
  deleteSelectedPages,
  movePage,
  moveSelectedPages,
  normalizeRotation,
  rotatePage,
  rotateSelectedPages,
  selectAllPages,
  toggleSelectPage,
  undoOrganizer,
} from '../../public/assets/js/tools/core/page-organizer.js';

test('buildSplitPlan: mode rentang, setiap N dengan sisa halaman, dan satu berkas per halaman', () => {
  // 1. Mode rentang (3 rentang -> ZIP)
  const rangePlan = buildSplitPlan({
    totalPages: 10,
    mode: SPLIT_MODES.RANGES,
    rangeInput: '1-3, 5, 8-10',
    baseName: 'Kuliah Bab 2.pdf',
  });
  assert.equal(rangePlan.ok, true);
  assert.equal(rangePlan.isZip, true);
  assert.equal(rangePlan.zipFilename, 'Kuliah Bab 2-pisah.zip');
  assert.equal(rangePlan.files.length, 3);
  assert.deepEqual(
    rangePlan.files.map((f) => ({
      filename: f.filename,
      pages: f.pages,
      indices: f.pageIndices,
      count: f.pageCount,
    })),
    [
      { filename: 'Kuliah Bab 2-bagian-1.pdf', pages: [1, 2, 3], indices: [0, 1, 2], count: 3 },
      { filename: 'Kuliah Bab 2-bagian-2.pdf', pages: [5], indices: [4], count: 1 },
      { filename: 'Kuliah Bab 2-bagian-3.pdf', pages: [8, 9, 10], indices: [7, 8, 9], count: 3 },
    ]
  );

  // Satu rentang saja -> bukan ZIP (unduh langsung 1 PDF)
  const singleRange = buildSplitPlan({
    totalPages: 10,
    mode: SPLIT_MODES.RANGES,
    rangeInput: '4-6',
    baseName: 'makalah',
  });
  assert.equal(singleRange.ok, true);
  assert.equal(singleRange.isZip, false);
  assert.equal(singleRange.files.length, 1);
  assert.equal(singleRange.files[0].filename, 'makalah-bagian-1.pdf');

  // 2. Mode setiap N halaman dengan sisa halaman (10 halaman, N = 3 -> 3, 3, 3, 1)
  const everyThree = buildSplitPlan({
    totalPages: 10,
    mode: SPLIT_MODES.EVERY_N,
    everyN: 3,
    baseName: 'modul',
  });
  assert.equal(everyThree.ok, true);
  assert.equal(everyThree.isZip, true);
  assert.equal(everyThree.files.length, 4);
  assert.deepEqual(
    everyThree.files.map((f) => f.pages),
    [
      [1, 2, 3],
      [4, 5, 6],
      [7, 8, 9],
      [10],
    ]
  );

  // 3. Mode satu berkas per halaman
  const perPage = buildSplitPlan({
    totalPages: 4,
    mode: SPLIT_MODES.PER_PAGE,
    baseName: 'slide',
  });
  assert.equal(perPage.ok, true);
  assert.equal(perPage.isZip, true);
  assert.equal(perPage.files.length, 4);
  assert.deepEqual(
    perPage.files.map((f) => ({ name: f.filename, pages: f.pages })),
    [
      { name: 'slide-bagian-1.pdf', pages: [1] },
      { name: 'slide-bagian-2.pdf', pages: [2] },
      { name: 'slide-bagian-3.pdf', pages: [3] },
      { name: 'slide-bagian-4.pdf', pages: [4] },
    ]
  );
});

test('buildSplitPlan: menolak rentang tumpang tindih, halaman di luar jangkauan, dan N = 0', () => {
  // Rentang tumpang tindih
  const overlap = buildSplitPlan({
    totalPages: 10,
    mode: SPLIT_MODES.RANGES,
    rangeInput: '1-4, 3-6',
  });
  assert.equal(overlap.ok, false);
  assert.equal(overlap.code, 'OVERLAPPING_RANGE');
  assert.equal(overlap.offendingPage, 3);
  assert.match(overlap.error, /Halaman 3/);

  // Halaman di luar jangkauan
  const outOfRange = buildSplitPlan({
    totalPages: 10,
    mode: SPLIT_MODES.RANGES,
    rangeInput: '1-3, 12',
  });
  assert.equal(outOfRange.ok, false);
  assert.equal(outOfRange.code, 'OUT_OF_RANGE');
  assert.equal(outOfRange.offendingPage, 12);
  assert.equal(outOfRange.error, 'Halaman 12 tidak ada. PDF ini 10 halaman.');

  // N = 0, negatif, pecahan, atau kosong
  for (const badN of [0, '0', -3, '2.5', 'abc', '']) {
    const invalidN = buildSplitPlan({
      totalPages: 10,
      mode: SPLIT_MODES.EVERY_N,
      everyN: badN,
    });
    assert.equal(invalidN.ok, false, `N=${badN} seharusnya ditolak`);
    assert.equal(invalidN.code, 'INVALID_STEP');
  }
});

test('penamaan berkas hasil pemisahan & susunan membersihkan path traversal dan karakter terlarang', () => {
  assert.equal(extractPdfBaseName('../../Rahasia/Laporan: Akhir?.pdf'), 'Laporan Akhir');
  assert.equal(buildSplitPartFilename('../../Laporan: Akhir?.pdf', 2), 'Laporan Akhir-bagian-2.pdf');
  assert.equal(buildSplitPartFilename('   ', 1), 'dokumen-bagian-1.pdf');
});

test('page-organizer: hapus semua kecuali satu dan cegah dokumen 0 halaman', () => {
  let state = createOrganizerState(5);

  // Pilih seluruh 5 halaman -> penghapusan harus ditolak agar tidak menghasilkan PDF kosong
  state = selectAllPages(state);
  assert.equal(canDeleteSelected(state), false);
  const blockedDelete = deleteSelectedPages(state);
  assert.equal(blockedDelete.pages.length, 5);
  assert.equal(blockedDelete.undoStack.length, 0);

  // Lepas pilihan halaman ke-3 sehingga 4 halaman terpilih -> hapus menyisakan tepat 1 halaman
  state = toggleSelectPage(state, 'page-3');
  assert.equal(canDeleteSelected(state), true);
  state = deleteSelectedPages(state);
  assert.equal(state.pages.length, 1);
  assert.equal(state.pages[0].originalPageNumber, 3);
  assert.deepEqual(state.selectedIds, []);

  // Halaman terakhir tidak bisa dihapus
  state = selectAllPages(state);
  assert.equal(canDeleteSelected(state), false);
  assert.equal(deleteSelectedPages(state).pages.length, 1);
});

test('page-organizer: putar berkali-kali kembali ke 0 dan menghormati atribut Rotate asli halaman', () => {
  assert.equal(normalizeRotation(-90), 270);
  assert.equal(normalizeRotation(360), 0);
  assert.equal(normalizeRotation(450), 90);

  let state = createOrganizerState([
    { baseRotation: 0 },
    { baseRotation: 270 }, // halaman hasil scan yang sudah memiliki /Rotate 270
  ]);

  state = selectAllPages(state);

  // Putar kanan (+90) 4 kali berturut-turut
  state = rotateSelectedPages(state, 90);
  assert.equal(state.pages[0].deltaRotation, 90);
  assert.equal(state.pages[0].effectiveRotation, 90);
  assert.equal(state.pages[1].deltaRotation, 90);
  assert.equal(state.pages[1].effectiveRotation, 0); // 270 + 90 = 360 -> 0

  state = rotateSelectedPages(state, 90);
  assert.equal(state.pages[0].deltaRotation, 180);
  assert.equal(state.pages[1].effectiveRotation, 90);

  state = rotateSelectedPages(state, 90);
  assert.equal(state.pages[0].deltaRotation, 270);
  assert.equal(state.pages[1].effectiveRotation, 180);

  state = rotateSelectedPages(state, 90);
  assert.equal(state.pages[0].deltaRotation, 0);
  assert.equal(state.pages[0].effectiveRotation, 0);
  assert.equal(state.pages[1].deltaRotation, 0);
  assert.equal(state.pages[1].effectiveRotation, 270); // kembali ke Rotate asli halaman!

  // Putar kiri (-90) 4 kali juga kembali ke 0
  for (let i = 0; i < 4; i += 1) {
    state = rotateSelectedPages(state, -90);
  }
  assert.equal(state.pages[0].deltaRotation, 0);
  assert.equal(state.pages[1].deltaRotation, 0);
  assert.equal(state.pages[1].effectiveRotation, 270);
});

test('page-organizer: geser di tepi aman dan ekstraksi mengikuti urutan susunan saat ini', () => {
  let state = createOrganizerState([{ baseRotation: 0 }, { baseRotation: 90 }, { baseRotation: 0 }, { baseRotation: 0 }]);

  // Geser keluar batas kiri (index 0 -> -1) dan kanan (index 3 -> 4) adalah no-op
  const unchangedLeft = movePage(state, 0, -1);
  const unchangedRight = movePage(state, 3, 4);
  assert.equal(unchangedLeft, state);
  assert.equal(unchangedRight, state);
  assert.equal(state.undoStack.length, 0);

  // moveSelectedPages di tepi kiri untuk halaman pertama juga no-op
  const edgeSel = toggleSelectPage(state, 'page-1');
  assert.equal(moveSelectedPages(edgeSel, -1), edgeSel);

  // Susun ulang: pindahkan halaman 4 ke posisi pertama -> [4, 1, 2, 3]
  state = movePage(state, 3, 0);
  assert.deepEqual(
    state.pages.map((p) => p.originalPageNumber),
    [4, 1, 2, 3]
  );

  // Putar halaman 2 (+90 di atas baseRotation 90 -> effectiveRotation 180)
  state = rotatePage(state, 'page-2', 90);

  // Pilih halaman 2 dulu, lalu halaman 4 -> ekstraksi harus mengikuti urutan susunan [4, 2]
  state = clearSelection(state);
  state = toggleSelectPage(state, 'page-2');
  state = toggleSelectPage(state, 'page-4');

  const extractPlan = buildExtractSelectedPlan(state, '../Catatan Kuliah.pdf');
  assert.equal(extractPlan.ok, true);
  assert.equal(extractPlan.filename, 'Catatan Kuliah-pilihan.pdf');
  assert.equal(extractPlan.pageCount, 2);
  assert.deepEqual(
    extractPlan.operations.map((op) => ({
      orig: op.originalPageNumber,
      sourceIndex: op.sourceIndex,
      rot: op.effectiveRotation,
    })),
    [
      { orig: 4, sourceIndex: 3, rot: 0 },
      { orig: 2, sourceIndex: 1, rot: 180 },
    ]
  );

  const saveAllPlan = buildSaveArrangementPlan(state, '../Catatan Kuliah.pdf');
  assert.equal(saveAllPlan.ok, true);
  assert.equal(saveAllPlan.filename, 'Catatan Kuliah-tersusun.pdf');
  assert.deepEqual(
    saveAllPlan.operations.map((op) => op.originalPageNumber),
    [4, 1, 2, 3]
  );
});

test('page-organizer: urungkan (undo) berurutan menyimpan dan memulihkan minimal 20 langkah', () => {
  let state = createOrganizerState(6, { maxUndo: 25 });
  const historyCheckpoints = [];

  // Lakukan 22 langkah perubahan campuran (putar, geser, hapus)
  for (let step = 0; step < 20; step += 1) {
    historyCheckpoints.push(state.pages.map((p) => `${p.originalPageNumber}:${p.deltaRotation}`));
    if (step % 2 === 0) {
      state = rotatePage(state, 'page-1', 90);
    } else {
      state = movePage(state, 0, state.pages.length - 1);
    }
  }

  // Langkah ke-21 & ke-22: hapus halaman
  historyCheckpoints.push(state.pages.map((p) => `${p.originalPageNumber}:${p.deltaRotation}`));
  state = toggleSelectPage(clearSelection(state), state.pages[0].id);
  state = deleteSelectedPages(state);

  historyCheckpoints.push(state.pages.map((p) => `${p.originalPageNumber}:${p.deltaRotation}`));
  state = toggleSelectPage(clearSelection(state), state.pages[0].id);
  state = deleteSelectedPages(state);

  assert.equal(state.undoStack.length, 22);
  assert.equal(state.pages.length, 4);

  // Urungkan seluruh 22 langkah secara berurutan dan cocokkan tiap state sebelumnya
  for (let step = 21; step >= 0; step -= 1) {
    state = undoOrganizer(state);
    assert.deepEqual(
      state.pages.map((p) => `${p.originalPageNumber}:${p.deltaRotation}`),
      historyCheckpoints[step],
      `Undo langkah ke-${step + 1} harus sama persis`
    );
  }

  assert.equal(state.undoStack.length, 0);
  assert.equal(state.pages.length, 6);
});
