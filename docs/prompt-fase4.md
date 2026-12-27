# Prompt Pawgress Fase 4 (Celengan) untuk Antigravity

Versi 1.4 · 24 Desember 2026 · Taruh di repo sebagai `docs/prompt-fase4.md`. Melengkapi `prompt.md` dan `prompt-fase3.md`, tidak menggantikannya.

## Cara pakai

1. Taruh `prd-fase4.md`, `desain-fase4.md`, dan `prompt-fase4.md` di `docs/`, lalu commit dan push.
2. Tambahkan blok **Aturan tambahan Fase 4** (di bawah) ke `AGENTS.md`, di bawah aturan yang sudah ada.
3. Kerjakan berurutan: **18 → 19 → 20 → 21 → 22**. Satu task = satu prompt = satu commit yang langsung di-push.
4. **Task 21 membutuhkan agenda berdua (Task 14 dari Fase 3).** Bila Fase 3 belum selesai, kerjakan 18, 19, 20, dan 22 dulu, lalu 21 setelah Task 14 beres.
5. Aplikasi sudah live dengan data asli: uji di lokal dulu, dan **jalankan `php artisan pawgress:backup` di server sebelum men-deploy task yang berisi migrasi (18, 19, 21)**. Semua migrasi hanya menambah tabel atau kolom.
6. Titik uji: I setelah 19, J setelah 21, K setelah 22. Tag saran `v1.8`, `v1.9`, `v2.0`; sesuaikan dengan tag terakhirmu.
7. Setiap task wajib lulus `docs/mobile-checklist.md` (dibuat di Task 13b) sebelum dianggap selesai. Bila berkas itu belum ada, ikuti `docs/desain-fase3.md` bagian 2.

---

## Aturan tambahan Fase 4 (salin ke `AGENTS.md`)

````text
FASE 4 (CELENGAN): ATURAN TAMBAHAN
- Docs tambahan: docs/prd-fase4.md dan docs/desain-fase4.md. Standar mobile di docs/desain-fase3.md bagian 2 berlaku untuk semua UI.
- UANG: semua nominal adalah bilangan bulat rupiah (unsignedBigInteger), TANPA float atau desimal di mana pun (database, PHP, JS). Batas per isian 9.999.999.999. Parsing dan format nominal hanya lewat satu helper App\Support\Money (parse "1.250.000" menjadi 1250000, format menjadi "Rp1.250.000"). Nominal dari browser selalu divalidasi ulang di server.
- Semua perhitungan (bagian per orang, pembulatan, kewajiban, terkumpul, sisa, perlu setor, status) berada di class murni App\Services\Savings\SavingsCalculator tanpa akses database, supaya bisa diuji unit dengan banyak kasus. Controller dan Blade tidak boleh menghitung sendiri.
- Aturan pembulatan: bagian tiap orang = floor(nominal x persen / 100); sisa rupiah ditambahkan ke pengguna dengan ID terkecil.
- Semua tanggal dan "hari ini" memakai Asia/Jakarta lewat helper jkt() dan jkt_today().
- Data Celengan hanya dapat diakses oleh dua akun aplikasi lewat Policy. Data keuangan TIDAK BOLEH masuk konteks Gemini (chatbot, analisis, Wabul Rapihin).
- Setiap perubahan data Celengan ditulis ke savings_activity_logs. Penghapusan memakai soft delete. Keperluan, setoran, dan target memakai lock_version untuk mencegah saling timpa (pola yang sama dengan Task 14).
- Keuangan tidak memengaruhi XP, level, streak, leaderboard, atau daily_stats.
- Factory reset harus menghapus semua tabel savings_*.
- Diagram digambar dengan SVG murni tanpa library. PDF dibuat on-demand dan TIDAK disimpan di server.
- Migrasi hanya menambah tabel/kolom. Jangan mengubah atau menghapus kolom yang sudah ada.
````

---

## Task 18: Fondasi Celengan, target, dan keperluan

**Commit:** `feat(task-18): fondasi celengan, target, dan keperluan`

````text
Kerjakan Task 18: fondasi fitur Celengan. Baca docs/prd-fase4.md bagian 3 sampai 6 dan docs/desain-fase4.md bagian 2, 3, dan 4.1-4.2. Setelah selesai, ikuti docs/mobile-checklist.md.

Kerjakan:
1. Migrasi tabel baru (semua nominal unsignedBigInteger):
   - savings_goals: id, created_by (FK users), title, category ('trip','date','study','other'), note (nullable), activity_date (date nullable), deadline (date nullable), manual_target_amount (nullable), status ('active','achieved','archived', default 'active'), achieved_at (nullable), lock_version (unsignedInteger default 0), timestamps, softDeletes.
   - savings_items: id, goal_id (FK), name, estimated_amount (nullable), actual_amount (nullable), lock_version, timestamps, softDeletes.
   - savings_item_shares: id, item_id (FK, cascade), user_id (FK), percent (unsignedTinyInteger), unik (item_id, user_id). Untuk satu penanggung ada 1 baris 100; untuk berdua ada 2 baris yang berjumlah 100.
   - savings_contributions: id, goal_id, user_id (penyetor), created_by (pencatat), amount, contributed_on (date), note (nullable), lock_version, timestamps, softDeletes. (Dibuat sekarang, dipakai di Task 19.)
   - savings_activity_logs: id, goal_id, user_id (pelaku), action, subject_type, subject_id, summary (text), changes (json nullable), created_at. Index (goal_id, created_at).
2. Model dan relasi, serta Policy untuk semua model: hanya dua akun aplikasi yang boleh melihat dan mengubah semuanya.
3. App\Support\Money (parse, format "Rp1.250.000", validasi batas) dan komponen Blade <x-px.money> serta <x-px.money-input> sesuai desain-fase4.md 2 dan 3.1 (pemisah ribuan saat mengetik, inputmode numeric, huruf minimal 16px; JS kecil di public/assets/js/money-input.js).
4. App\Services\Savings\SavingsCalculator (murni, tanpa DB): method untuk bagian per orang dari satu keperluan (single, 50:50, persen kustom, dengan aturan pembulatan), kewajiban per orang, target nominal (aturan: jumlah perkiraan bila ada keperluan berbudget; selain itu nominal manual dibagi 50:50; selain itu null), serta struktur data hasil yang mudah dipakai Blade. Belum perlu setoran di task ini, tetapi siapkan method terkumpul/sisa/progres/perlu setor yang menerima array setoran supaya Task 19 tinggal memakainya.
5. App\Services\Savings\ActivityLogger yang menulis savings_activity_logs dengan ringkasan manusiawi (contoh: "menambah keperluan Ongkos kereta (Rp300.000)", "mengubah perkiraan Makan dari Rp100.000 menjadi Rp150.000").
6. Halaman: daftar Celengan (kartu target, filter Aktif/Tercapai/Arsip, kondisi kosong, tombol "Target baru", teks "Celengan hanya mencatat"), form target (judul, kategori, catatan, tanggal kegiatan, deadline, nominal manual, dan repeater keperluan dengan pemilih penanggung) sesuai 4.1-4.2 dan 3.2, serta halaman detail yang untuk sekarang menampilkan kartu angka (Target, Terkumpul 0, Sisa, Perlu setor) dan tab Keperluan (tabel responsif). Peringatan non-blokir sesuai 4.2. Validasi: judul wajib, jumlah persen = 100, nominal di batas, deadline/tanggal berupa tanggal valid.
7. Simpan lewat transaksi database. Update target atau keperluan memeriksa lock_version (409 dengan pesan "Muat ulang" bila tidak cocok). Hapus target dan keperluan memakai soft delete dengan toast "Batalkan" (endpoint restore) dan modal konfirmasi untuk target.
8. Menu "Celengan" (ikon koin) di "Lainnya" (HP) dan sidebar (laptop). Tambahkan ikon yang dibutuhkan ke public/assets/icons/.
9. Tambahkan semua tabel savings_* ke daftar yang dihapus factory reset (Task 9).

Test: unit test SavingsCalculator dengan banyak kasus (satu penanggung, 50:50 dengan angka ganjil, 60:40 dengan sisa pembulatan, tiga keperluan campuran, tanpa keperluan berbudget dengan nominal manual, tanpa keduanya, keperluan tanpa perkiraan); Money (parse/format/batas, input tidak valid); feature test CRUD target dan keperluan, lock_version 409, soft delete dan restore, log tercatat, akses hanya untuk dua akun, factory reset menghapus tabel savings_*.

Selesai bila: target dan keperluan bisa dibuat, diubah, dan dihapus dengan penanggung yang benar, angka kewajiban per orang tepat sampai rupiah, dan semua test lulus.
````

**Uji manual:** buat target dengan 3 keperluan (satu 50:50 dengan nominal ganjil, satu 60:40, satu ditanggung satu orang) dan cek angka bagian masing-masing dengan kalkulator. Coba target tanpa keperluan dengan nominal manual, dan target hanya berjudul. Cek tampilan di 360 px.

---

## Task 19: Setoran, progres, status otomatis, dan riwayat

**Commit:** `feat(task-19): setoran, progres, dan riwayat celengan`

````text
Kerjakan Task 19: setoran dan progres. Baca docs/prd-fase4.md bagian 4.4 sampai 4.8 dan docs/desain-fase4.md bagian 3.3-3.8 dan 4.3-4.4. Setelah selesai, ikuti docs/mobile-checklist.md.

Kerjakan:
1. CRUD setoran (tabel savings_contributions dari Task 18): penyetor (kamu atau pasangan), jumlah (> 0, di batas), tanggal (bawaan hari ini, tidak boleh lebih dari 1 tahun ke depan), catatan. created_by selalu pengguna yang sedang login. Keduanya bisa mencatat untuk siapa pun, serta mengubah dan menghapus (soft delete). lock_version dicek pada ubah (409 dan pesan "Muat ulang").
2. Perluas SavingsCalculator (tetap murni): terkumpul, progres (persen bulat ke bawah, tampilan dibatasi 100 dan kelebihan terpisah), sisa dan lebih per orang, serta "perlu setor" sesuai PRD 4.5: bila ada deadline dan sisa > 0, hitung per minggu (⌈hari tersisa ÷ 7⌉, minimal 1) bila sisa waktu 8 minggu atau kurang, selain itu per bulan (⌈hari tersisa ÷ 30⌉, minimal 1), dibulatkan ke atas; deadline lewat dengan sisa > 0 menghasilkan status "lewat deadline". Tanggal acuan diberikan dari luar (parameter hari ini) agar mudah diuji.
3. Status otomatis di service (bukan di Blade): setelah setoran dibuat/diubah/dihapus atau target/keperluan berubah, evaluasi ulang. Terkumpul ≥ target (target > 0) membuat status 'achieved' dan mengisi achieved_at; bila tidak terpenuhi lagi kembali 'active' (kecuali 'archived'). Catat ke log.
4. Milestone: saat setoran baru membuat persen naik melewati 25, 50, 75, atau 100, kembalikan data milestone tertinggi yang baru terlewati ke pencatat untuk ditampilkan sebagai toast dengan Wabul excited (desain-fase4.md 4.4). Catat juga ke log. Menghapus setoran tidak memicu toast.
5. Halaman detail: lengkapi kartu angka (Target, Terkumpul, Sisa, Perlu setor), bar progres bertumpuk (setoran kamu/pasangan/sisa) beserta legenda (3.3), ringkasan per orang dengan bar, dialog Wabul sesuai kondisi (desain-fase4.md bagian 6), tab Setoran (baris setoran 3.6, terbaru di atas, ringkasan per orang di kepala daftar), dan tab Riwayat (linimasa dari savings_activity_logs dengan tombol "Pulihkan" untuk keperluan dan setoran yang masih ter-soft-delete). Bilah aksi bawah dengan tombol "Catat setoran" (modal penuh di HP, tombol simpan selalu terlihat) mengikuti aturan tumpukan elemen bawah.
6. Toast "Batalkan" 10 detik untuk hapus setoran dan keperluan; endpoint restore memeriksa bahwa baris memang soft-deleted dan menulis log "memulihkan ...".
7. Ringkasan log harus menyebut nama pelaku dan nominal sebelum/sesudah pada perubahan nominal.

Test: unit test perhitungan (terkumpul, sisa, lebih, progres di batas 0/99/100/150 persen, perlu setor mingguan vs bulanan, tepat 8 minggu, deadline hari ini, deadline lewat, tanpa deadline, hari tersisa 1); feature test status otomatis (naik, turun lagi saat setoran dihapus, arsip tidak berubah), milestone (hanya naik dan hanya yang tertinggi), keduanya bisa mencatat untuk satu sama lain dan created_by benar, lock_version 409, restore, log berisi ringkasan yang benar, akses hanya untuk dua akun.

Selesai bila: setoran tercatat dengan penyetor dan pencatat yang benar, progres, sisa, dan "perlu setor" akurat, status berubah otomatis, riwayat dan pemulihan berfungsi.
````

**Uji manual (Titik uji I):** backup database di server dulu. Dari akun A, catat setoran untuk A dan untuk B; dari akun B ubah salah satunya. Lewati ambang 50%, hapus setoran lalu "Batalkan", pulihkan dari Riwayat. Atur deadline 3 minggu ke depan dan cek angka "perlu setor" dengan kalkulator. Beri tag `v1.8`.

---

## Task 20: Diagram, daftar target, dan kartu beranda

**Commit:** `feat(task-20): diagram celengan, kartu beranda, dan perapihan daftar`

````text
Kerjakan Task 20: diagram dan tampilan ringkas. Baca docs/desain-fase4.md bagian 3.3, 4.1, 4.3, 4.5, dan 5. Setelah selesai, ikuti docs/mobile-checklist.md.

Kerjakan:
1. Buat empat diagram dengan SVG murni tanpa library, viewBox lebar 320 dan width 100%, shape-rendering="crispEdges", batang dari <rect>, warna dari token (--me, --partner, --remain, --done): (a) progres total bertumpuk, (b) per orang (setoran terhadap kewajiban, dengan penanda 100%), (c) rincian keperluan (batang proporsional dengan pembagian dua warna sesuai porsi penanggung, nama di atas batang dan nominal di kanan), (d) kumulatif setoran (garis tangga dengan titik per setoran, garis putus-putus untuk target, garis tegak untuk deadline, sumbu minimal tanggal awal/tengah/akhir). Gunakan Blade component per diagram dan data dari SavingsCalculator (tambahkan method penyedia data diagram bila perlu, tetap murni).
2. Setiap diagram dibungkus role="img" dengan aria-label berisi ringkasan angka, plus tabel atau daftar pendamping sebagai alternatif teks. Warna tidak boleh jadi satu-satunya pembeda: sertakan nama atau legenda. Animasi tumbuh 300 ms hanya bila prefers-reduced-motion tidak aktif.
3. Tempatkan diagram di halaman detail sesuai wireframe desain-fase4.md 4.3 (progres total dan per orang di atas tab; rincian keperluan di tab Keperluan; kumulatif di bawah tab). Pastikan semua terbaca di lebar 360 px dengan label yang tidak saling menimpa (potong atau susun ulang label panjang).
4. Rapikan daftar Celengan: kartu dengan bar bertumpuk kecil, info sisa waktu atau badge status (Aktif, Tercapai, Lewat deadline, Arsip), urutan (aktif dengan deadline terdekat dulu), dan kondisi kosong per filter.
5. Kartu "Celengan" di beranda (desain-fase4.md 4.5): target aktif dengan deadline terdekat, atau yang terakhir diubah bila tanpa deadline. Tanpa target aktif tampilkan kartu ajakan. Isi lewat DashboardData, bukan query di Blade.
6. Tambahkan label tampilan "Hanya mencatat" yang konsisten dan ikon kategori (trip, date, study, other).

Test: test unit untuk method penyedia data diagram (kasus kosong, satu setoran, banyak setoran, kelebihan di atas 100 persen, tanpa target nominal, tanpa deadline); feature test halaman detail dan beranda merender tanpa galat pada data kosong, data biasa, dan data tercapai; kartu beranda memilih target yang benar.

Selesai bila: keempat diagram tampil benar dan terbaca di 360 px, punya teks alternatif, dan beranda menampilkan kartu Celengan yang tepat.
````

---

## Task 21: Agenda otomatis dari tanggal kegiatan

**Commit:** `feat(task-21): agenda berdua otomatis dari celengan`

Syarat: Task 14 (agenda berdua) sudah selesai.

````text
Kerjakan Task 21: sinkronisasi target dengan agenda berdua. Syarat: Task 14 selesai (kolom events.is_shared, updated_by, lock_version dan EventPolicy agenda berdua sudah ada). Baca docs/prd-fase4.md bagian 4.7 dan docs/desain-fase4.md bagian 4.3 dan 4.6. Setelah selesai, ikuti docs/mobile-checklist.md.

Kerjakan:
1. Migrasi tambahan (hanya menambah): events.savings_goal_id unsignedBigInteger nullable dengan index (tanpa cascade delete; penghapusan ditangani service).
2. App\Services\Savings\GoalAgendaSync dipanggil dari service target (bukan dari controller):
   - Tanggal kegiatan diisi: buat atau perbarui agenda dengan user_id = created_by target, is_shared = true, is_private = false, judul = judul target, tanggal = tanggal kegiatan, tanpa jam (seharian), catatan "Dari Celengan", savings_goal_id = id target. Pembaruan menaikkan lock_version dan mengisi updated_by.
   - Tanggal dikosongkan: hapus agenda tertaut.
   - Judul atau tanggal target berubah: perbarui agenda.
   - Hapus target: form menanyakan "Hapus agenda terkait juga?" (kotak centang, bawaan tercentang). Arsipkan target: agenda dibiarkan.
   - Target dipulihkan (restore): buat ulang agenda bila tanggal kegiatan masih ada.
3. Agenda tertaut di halaman agenda: badge "Celengan" (ikon koin) selain "Berdua". Di form ubah agenda tertaut, kolom judul dan tanggal dinonaktifkan dengan teks "Ubah di Celengan" yang menautkan ke target; jam dan catatan tetap bisa diubah (server menolak perubahan judul/tanggal untuk agenda tertaut walau permintaan dimanipulasi).
4. Hapus agenda tertaut dari halaman agenda diperbolehkan (modal menyebut bahwa target tidak ikut terhapus). Setelahnya target tetap utuh dan halaman detail menampilkan kotak "Agenda terkait belum ada." dengan tombol "Buat agenda" yang memanggil GoalAgendaSync.
5. Pastikan AgendaBuilder dan DashboardData menampilkan agenda tertaut seperti agenda berdua biasa tanpa duplikat.
6. Tambahkan peringatan non-blokir di form target bila deadline jatuh setelah tanggal kegiatan (sudah dari Task 18; pastikan teksnya sesuai desain-fase4.md bagian 9).

Test: membuat target bertanggal membuat satu agenda berdua yang terlihat dan bisa dibuka oleh kedua akun; ubah tanggal/judul memperbarui agenda dan lock_version; kosongkan tanggal menghapus agenda; hapus target dengan dan tanpa kotak centang; agenda tertaut menolak perubahan judul/tanggal dari endpoint agenda; hapus agenda manual tidak menghapus target; tombol "Buat agenda" membuat ulang tanpa duplikat; arsip tidak menghapus agenda; tidak ada duplikat di AgendaBuilder.

Selesai bila: tanggal kegiatan target otomatis muncul sebagai agenda berdua di kedua akun, tetap sinkron saat target berubah, dan semua test lulus.
````

**Uji manual (Titik uji J):** backup database di server dulu. Buat target bertanggal, cek agendanya muncul di dua akun, ubah tanggal dari target, coba ubah tanggal dari halaman agenda (harus tertahan), hapus agendanya lalu "Buat agenda" dari target. Beri tag `v1.9`.

---

## Task 22: Ekspor PDF dan penutup

**Commit:** `feat(task-22): ekspor pdf celengan dan penutup fase 4`

````text
Kerjakan Task 22: ekspor PDF dan penutup Fase 4. Baca docs/prd-fase4.md bagian 4.10, 6, dan 7 dan docs/desain-fase4.md bagian 7 dan 9. Setelah selesai, ikuti docs/mobile-checklist.md.

Kerjakan:
1. Pasang library PDF: periksa kompatibilitas barryvdh/laravel-dompdf dengan versi Laravel dan PHP yang terpasang (lewat composer, jangan menebak versi), lalu pasang dengan batasan versi yang sesuai. Konfigurasi: isRemoteEnabled=false, defaultFont "DejaVu Sans", ukuran A4 potret, folder font dan cache di bawah storage (di luar public). Catat paket dan alasannya di README.
2. Endpoint GET /celengan/{goal}/export.pdf (Policy: hanya dua akun) yang membuat PDF saat diminta dan langsung mengirimnya sebagai unduhan tanpa menyimpan berkas di server. Nama berkas celengan-<slug-judul>-<YYYYmmdd>.pdf dengan slug yang dibersihkan. Rate limit 10 per menit per pengguna. Bila gagal, kembalikan ke halaman detail dengan pesan "PDF gagal dibuat. Coba lagi sebentar lagi." dan catat galat ke log tanpa membocorkan data.
3. Template Blade khusus PDF sesuai desain-fase4.md bagian 7: band atas ungu #2b1b4a dengan logo (public/assets/brand/logo-pawgress.png disematkan sebagai data URI) dan judul; blok info (kategori, tanggal kegiatan, deadline, tanggal cetak Asia/Jakarta); ringkasan (target, terkumpul, sisa, progres) dengan bar dari div bersarang; tabel per orang (kewajiban, setoran, sisa atau lebih, perlu setor); tabel keperluan (perkiraan, aktual, selisih, penanggung dan bagian Rp masing-masing, total di baris akhir); tabel setoran (tanggal, penyetor, jumlah, catatan, dicatat oleh); kepala tabel diulang di halaman berikutnya, baris tidak terbelah, nomor halaman dan teks "Dibuat dengan Pawgress". Semua teks di-escape, pemenggalan kata untuk teks panjang, nominal rata kanan, memakai data dari SavingsCalculator (tanpa menghitung ulang di template).
4. Tombol "Ekspor PDF" di halaman detail (tombol lavender di bilah aksi bawah) yang memicu unduhan; tampilkan keadaan memuat dan tangani galat dengan toast.
5. Tambahkan bagian Celengan ke docs/DEPLOY.md: syarat PHP (ekstensi mbstring, gd, dom, dan lainnya yang diminta paket), memory_limit disarankan minimal 256M untuk ekspor, peringatan kuota inode cPanel karena library menambah banyak berkas, cara memeriksa sisa inode, dan cara kerja backup (jumlah salinan bisa dikurangi bila kuota mepet).
6. Pastikan ContextBuilder Gemini (Task 11 dan 11b) tidak pernah menyertakan data savings_*; tambahkan test yang gagal bila ada kebocoran.
7. Pastikan factory reset menghapus semua tabel savings_* dan agenda tertaut; tambahkan test.
8. Perbarui README (fitur Celengan, langkah ekspor, catatan hosting) dan ikuti docs/mobile-checklist.md untuk seluruh halaman Celengan (daftar, form, detail, modal setoran) di 360, 390, 412, dan 768 px.

Test: ekspor mengembalikan respons PDF dengan header yang benar dan nama berkas bersih; akses ditolak untuk yang tidak berhak; rate limit; PDF tidak tersimpan di storage setelah permintaan; judul yang berisi karakter HTML/skrip tampil ter-escape; data kosong (tanpa keperluan, tanpa setoran) tidak membuat galat; konteks Gemini tidak berisi data Celengan; factory reset menghapus savings_* dan agenda tertaut.

Selesai bila: PDF terunduh dan terbaca rapi (isi, angka, dan tabel sesuai halaman detail), tidak ada berkas PDF tersisa di server, dan seluruh test lulus.
````

**Uji manual (Titik uji K):** pastikan `memory_limit` dan inode di hosting sudah dicek sebelum deploy. Ekspor PDF dari target yang lengkap (banyak keperluan dan setoran, supaya lewat satu halaman) dan dari target kosong. Bandingkan angka PDF dengan halaman detail, cetak satu halaman untuk melihat keterbacaan, dan buka PDF di HP. Lalu jalankan checklist mobile penuh di HP asli. Beri tag `v2.0`.

---

## Catatan

- Jika agent terlalu banyak mengerjakan sekaligus, minta dia memecah pekerjaan task itu jadi langkah dalam satu commit, bukan menambah scope.
- Jika angka di layar berbeda dengan hitungan manual, minta agent menambah test unit untuk kasus tersebut di `SavingsCalculator` sebelum memperbaiki.
- Jangan menempel data keuangan asli, password, PIN, atau API key ke prompt atau repo.
