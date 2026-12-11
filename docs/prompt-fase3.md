# Prompt Pawgress Fase 3 untuk Antigravity

Versi 1.3 · 10 Desember 2026 · Taruh di repo sebagai `docs/prompt-fase3.md`. Melengkapi `prompt.md`, tidak menggantikannya.

## Cara pakai

1. Taruh `prd-fase3.md`, `desain-fase3.md`, dan `prompt-fase3.md` di `docs/`, lalu commit dan push.
2. Tambahkan blok **Aturan tambahan Fase 3** (di bawah) ke `AGENTS.md`, tepat di bawah aturan yang sudah ada.
3. Kerjakan berurutan: **13a → 13b → 14 → 15 → 16** (17 opsional). Satu task = satu prompt = satu commit yang langsung di-push. Pengecualian: 13b boleh beberapa commit kecil.
4. Aplikasi sudah live dan berisi data asli, jadi: uji di lokal dulu, dan **sebelum men-deploy task yang berisi migrasi (14, 15, 16) jalankan `php artisan pawgress:backup` di server**. Semua migrasi di fase ini hanya menambah kolom atau tabel.
5. Titik uji: E setelah 13b, F setelah 14, G setelah 15, H setelah 16. Tag saran `v1.4` sampai `v1.7`, sesuaikan dengan tag terakhirmu.
6. Setelah 13b, **setiap task** wajib lulus `docs/mobile-checklist.md` sebelum dianggap selesai.

---

## Aturan tambahan Fase 3 (salin ke `AGENTS.md`)

````text
FASE 3: ATURAN TAMBAHAN
- Aplikasi sudah live dengan data asli. Migrasi hanya boleh MENAMBAH kolom/tabel (nullable atau punya default). Jangan menghapus, mengganti nama, atau mengubah tipe kolom yang sudah ada. Jangan menjalankan migrate:fresh atau perintah yang menghapus data di luar environment test/lokal.
- Docs tambahan: docs/prd-fase3.md dan docs/desain-fase3.md. Standar mobile di desain-fase3.md bagian 2 berlaku untuk semua UI, lama maupun baru.
- Mobile-first: setiap perubahan UI diuji di lebar 360, 390, 412, dan 768 px. Tidak boleh ada scroll horizontal atau elemen yang saling menutupi. Setelah Task 13b, ikuti docs/mobile-checklist.md.
- Tanpa npm/Vite. Pustaka JS pihak ketiga hanya dari CDN dengan versi dipasang tetap (bukan "latest"), memilih versi stabil yang sudah dirilis minimal 14 hari, dan hanya dimuat di halaman yang membutuhkannya.
- Game tidak boleh memanggil atau memengaruhi StatsService, StreakService, XP, level, leaderboard, maupun daily_stats.
- Privasi: item privat tidak pernah terlihat oleh pengguna lain. Fitur baru wajib memakai Policy dan punya test privasi.
- Factory reset harus ikut menghapus data tabel baru yang termasuk "data aktivitas".
````

---

## Task 13a: Audit mobile (laporan saja)

**Commit:** `docs(task-13a): laporan audit mobile`

````text
Kerjakan Task 13a: audit tampilan mobile. TUGAS INI HANYA MENGHASILKAN LAPORAN; jangan mengubah kode aplikasi. Baca docs/prd-fase3.md bagian 3, docs/desain-fase3.md bagian 2, dan docs/desain.md bagian 8.

Kerjakan:
1. Periksa SEMUA halaman pada viewport 360x800, 390x844, 412x915, dan 768x1024, serta landscape untuk halaman timer. Daftar halaman: masuk, ganti password, beranda, tugas (daftar dan form), jadwal & agenda (kedua tab dan form), timer (sebelum mulai, fokus, jeda, ringkasan), catatan (daftar, detail, form, modal Wabul Rapihin), progres berdua, pesan, profil, factory reset, chatbot Gemini, musik dan mini-player, menu "Lainnya", halaman galat 403/404/500.
2. Jika kamu bisa menjalankan browser, gunakan emulasi perangkat dan simpan screenshot di docs/mobile-audit/ dengan nama halaman-viewport.png. Jika tidak bisa, lakukan telaah kode Blade/CSS/JS dan tandai temuan yang butuh verifikasi manual dengan label "perlu cek di HP".
3. Periksa terutama: scroll horizontal; teks Press Start 2P yang meluber atau terpotong; navigasi bawah menutupi konten; tumpukan navigasi bawah, mini-timer, mini-player musik, tombol melayang, dan toast saling menutupi; keyboard layar menutupi kolom tulis (pesan, catatan, chatbot); penggunaan 100vh (harus dvh); modal yang melebihi layar atau tidak bisa digulir; target sentuh di bawah 44px; input dengan huruf di bawah 16px (zoom iOS); grid/tabel jadwal yang meluber; area aman (notch dan bar bawah); gambar melebihi lebar; teks panjang tanpa pemenggalan; efek hover yang menempel di layar sentuh; dan elemen yang rusak setelah perpindahan halaman Turbo.
4. Tulis docs/mobile-audit.md: ringkasan eksekutif, lalu tabel temuan dengan kolom halaman, viewport, masalah, tingkat (P1 rusak/tidak bisa dipakai, P2 mengganggu, P3 kosmetik), akar masalah (file dan selector), dan saran perbaikan. Akhiri dengan daftar akar masalah yang berulang (pola) dan urutan perbaikan yang disarankan.

Selesai bila: laporan mencakup semua halaman dan semua ukuran, dan setiap temuan punya tingkat, akar masalah, dan saran. Tidak ada file aplikasi yang berubah selain docs/.
````

**Uji manual:** baca laporannya; coret temuan yang menurutmu tidak relevan dan tambahkan halaman yang menurutmu paling berantakan (screenshot dari HP asli sangat membantu).

---

## Task 13b: Perbaikan mobile dan checklist regresi

**Commit:** `fix(task-13b): perbaikan tampilan mobile` (boleh beberapa commit kecil per kelompok halaman)

````text
Kerjakan Task 13b: perbaikan mobile berdasarkan docs/mobile-audit.md. Baca juga docs/desain-fase3.md bagian 2.

Kerjakan:
1. Perbaiki dulu akar masalah global di public/assets/css/pawgress.css: variabel tumpukan bawah (--bottom-nav-h, --mini-player-h, --mini-timer-h, --safe-bottom), skala z-index tetap (konten 0, navigasi 20, mini-player 30, mini-timer 40, tombol melayang 50, toast 60, modal 70, overlay alert 80), padding-bottom halaman yang menyesuaikan elemen aktif, dvh, area aman, min-width: 0 dan overflow-wrap pada kontainer teks, @media (hover: hover) untuk gaya hover, touch-action: manipulation, ukuran huruf input minimal 16px.
2. Lalu perbaiki per halaman, urut dari temuan P1, lalu P2, lalu P3. Satu commit kecil per kelompok halaman diperbolehkan: fix(task-13b): <halaman>.
3. Perbaiki perilaku keyboard layar pada kolom tulis (pesan, catatan, chatbot) memakai visualViewport atau posisi sticky yang tepat, serta modal yang bisa digulir dengan tombol aksi tetap terlihat.
4. Ubah tabel dan grid lebar menjadi kartu bertumpuk di bawah 768px atau bungkus dengan kontainer gulir horizontal yang jelas (grid jadwal).
5. HANYA ubah tampilan, tata letak, dan interaksi sentuh. Jangan mengubah perilaku fitur, route, atau data.
6. Buat docs/mobile-checklist.md: daftar periksa regresi singkat (maksimal 25 butir) yang bisa dipakai di tiap task berikutnya, berdasarkan standar di desain-fase3.md bagian 2 dan pola masalah yang ditemukan audit.
7. Perbarui docs/mobile-audit.md: tandai tiap temuan selesai atau ditunda beserta alasan tertulis.

Test: php artisan test tetap lulus. Tambahkan test ringan untuk logika yang berubah bila ada (misalnya komponen Blade yang dirender tanpa galat).

Selesai bila: semua temuan P1 dan P2 selesai atau ditunda dengan alasan, tidak ada scroll horizontal di semua halaman pada 360/390/412/768 px, tidak ada elemen yang saling menutupi, dan docs/mobile-checklist.md tersedia.
````

**Uji manual (Titik uji E):** buka semua halaman di HP asli (Android dan, kalau ada, iPhone). Coba ketik di Pesan dengan keyboard terbuka, jalankan timer lalu pindah halaman, buka mini-player musik. Beri tag `v1.4`.

---

## Task 14: Agenda berdua

**Commit:** `feat(task-14): agenda berdua`

````text
Kerjakan Task 14: agenda berdua. Baca docs/prd-fase3.md bagian 4 dan 7 dan docs/desain-fase3.md bagian 4. Setelah selesai, ikuti docs/mobile-checklist.md.

Kerjakan:
1. Migrasi tambahan pada tabel events (hanya menambah): is_shared boolean default false, updated_by nullable foreign key ke users, lock_version unsignedInteger default 0.
2. EventPolicy: lihat = pemilik, atau is_shared, atau (non-privat milik pasangan seperti aturan lama); ubah dan hapus = pemilik atau (is_shared dan pengguna adalah salah satu dari dua akun); ubah is_shared dari true ke false hanya oleh pemilik. Scope visibleTo harus menyertakan agenda berdua. Agenda berdua selalu is_private=false (paksa di server).
3. Form agenda: kotak centang "Agenda berdua" dengan teks bantuan dan catatan bila agenda tadinya privat (desain-fase3.md bagian 4). Badge "Berdua" (dua foto kecil + teks) di daftar agenda, tampilan 3/7 hari, dan beranda.
4. Pencegahan saling timpa: form membawa lock_version; saat update bandingkan dengan nilai di database dalam satu transaksi (update ... where lock_version = ?). Jika tidak cocok, tolak dengan status 409 dan tampilkan banner "Agenda ini baru diubah pasangan..." dengan tombol "Muat ulang". Setiap update berhasil menaikkan lock_version dan mengisi updated_by.
5. Peringatan bentrok saat menyimpan agenda berdua: gunakan AgendaBuilder (Task 4) untuk memeriksa tumpang tindih dengan kegiatan KEDUA pengguna. Bila yang bertabrakan adalah item privat pasangan, tampilkan pesan generik tanpa judul. Peringatan tidak memblokir penyimpanan.
6. Hapus agenda berdua memakai modal konfirmasi dengan teks bahwa agenda juga hilang dari pasangan. Tautan "Jadikan pribadi lagi" hanya untuk pembuat.
7. Perbarui AgendaBuilder dan DashboardData agar agenda berdua muncul sekali (tanpa duplikat) di kedua akun.
8. Jadwal rutin dan tugas TIDAK berubah.

Test: pasangan bisa melihat dan mengedit agenda berdua; pengguna non-peserta (simulasikan) tidak bisa; hanya pembuat yang bisa membatalkan berbagi; konflik lock_version menghasilkan 409 dan tidak menimpa; agenda berdua tidak pernah privat; peringatan bentrok tidak membocorkan judul item privat; tidak ada duplikat di AgendaBuilder; agenda pribadi lama tetap bekerja.

Selesai bila: agenda berdua muncul di kedua akun, bisa diedit keduanya tanpa saling menimpa, dan seluruh test lulus.
````

**Uji manual (Titik uji F):** backup database di server dulu. Buat agenda berdua dari akun A, edit dari akun B, lalu buka form yang sama di dua browser dan simpan bergantian (harus muncul banner konflik). Coba "Jadikan pribadi lagi". Beri tag `v1.5`.

---

## Task 15: Alert pasangan

**Commit:** `feat(task-15): alert pasangan dengan overlay`

````text
Kerjakan Task 15: alert pasangan. Baca docs/prd-fase3.md bagian 5 dan 7 dan docs/desain-fase3.md bagian 3. Setelah selesai, ikuti docs/mobile-checklist.md.

Kerjakan:
1. Migrasi tambahan pada tabel messages (hanya menambah): kind string default 'message' ('message' atau 'alert'), alert_type nullable ('encourage' atau 'remind'), task_id nullable foreign key ke tasks (nullOnDelete), shown_at nullable timestamp, reply_code nullable ('thanks', 'cheer', 'ok', 'later'). Tambahkan index pada (receiver_id, kind, shown_at).
2. PERBARUI semua query Pesan (Task 8): percakapan dan badge pesan belum dibaca hanya menghitung kind='message'. Alert tidak boleh muncul di percakapan Pesan biasa maupun badge pesan. Tambahkan test regresi untuk ini.
3. Class App\Services\AlertService: send(User $from, array $data) memvalidasi teks (maks. 200), jenis, dan tugas (hanya tugas non-privat milik pasangan yang belum selesai, hanya untuk jenis remind; pengirim tidak boleh menautkan tugas miliknya sendiri), dengan rate limit 5 alert per jam per pengirim. claimPending(User $to): int limit 3) mengambil alert kind='alert' milik penerima dengan shown_at null, mengurutkan dari terlama, MENANDAI shown_at saat diambil (agar tidak tampil lagi), dan mengembalikan daftar. claimPending mengembalikan array kosong bila penerima punya sesi timer aktif pada fase fokus (termasuk dijeda), dan alert tetap menunggu. Sisa alert melebihi 3 ditandai shown_at juga dan hanya ada di riwayat.
4. Overlay: view composer untuk layout app memanggil claimPending dan merender partial overlay sesuai desain-fase3.md bagian 3.1 (aksen berbeda per jenis, efek ketik, tautan tugas, balasan cepat, tombol "Oke, siap!", indikator "1 dari N", jebakan fokus dan Esc, role=alertdialog). Elemen overlay diberi data-turbo-temporary agar tidak ikut cache Turbo. Overlay tidak boleh bisa dipicu lewat parameter URL.
5. Setelah fase timer berpindah ke jeda atau sesi selesai/dihentikan, JS memanggil endpoint GET /alerts/pending (memakai AlertService::claimPending) dan menampilkan overlay dari hasilnya tanpa memuat ulang halaman.
6. Balasan cepat: POST /alerts/{id}/reply dengan reply_code yang valid untuk jenis alert tersebut (encourage: thanks/cheer; remind: ok/later); hanya penerima, hanya sekali.
7. Mengirim alert: tombol "Kirim alert" di kartu pasangan (beranda dan progres) dan halaman Pesan, dengan modal sesuai bagian 3.2.
8. Halaman Alert (ikon lonceng di header/sidebar) dengan tab Diterima dan Terkirim serta status Terkirim/Dilihat/Dibalas (bagian 3.3). Ikon lonceng tidak menampilkan badge angka; cukup titik kecil bila ada balasan baru yang belum dilihat pengirim (opsional, boleh dilewati bila rumit).
9. Alert ikut terhapus oleh factory reset (tabel messages sudah termasuk; tambahkan test).

Test: kirim alert valid dan tidak valid, tautan tugas privat/selesai/milik sendiri ditolak, rate limit 5 per jam, claimPending hanya sekali per alert, ditahan saat fase fokus aktif dan tersedia setelah jeda, maksimal 3 per pemanggilan, balasan cepat hanya valid sesuai jenis dan hanya sekali, alert tidak muncul di Pesan dan badge pesan, penerima lain tidak bisa mengakses alert.

Selesai bila: alert dari satu akun muncul sebagai overlay satu kali di akun pasangan saat web dibuka, tidak muncul lagi setelah muat ulang, ditahan saat fokus, dan semua test lulus.
````

**Uji manual (Titik uji G):** backup database di server dulu. Pakai dua browser: kirim alert Semangat dan Ingetin (dengan tautan tugas) dari A, buka halaman di B (overlay muncul sekali, refresh tidak memunculkannya lagi). Jalankan timer di B lalu kirim alert dari A; overlay baru muncul saat B masuk jeda. Beri tag `v1.6`.

---

## Task 16: Halaman Game dan Tumpuk Wabul

**Commit:** `feat(task-16): halaman game dan tumpuk wabul (three.js)`

````text
Kerjakan Task 16: halaman Game dan game pertama "Tumpuk Wabul". Baca docs/prd-fase3.md bagian 6, 7, dan 9, dan docs/desain-fase3.md bagian 5. Setelah selesai, ikuti docs/mobile-checklist.md.

Kerjakan:
1. Migrasi tabel baru game_scores: id, user_id, game (string), score (unsignedInteger), created_at; index (user_id, game, score). Tambahkan game_scores ke daftar tabel yang dihapus oleh factory reset.
2. Route: GET /game (hub), GET /game/tumpuk-wabul, POST /game/scores. Hub menampilkan kartu game dengan rekor sendiri dan rekor pasangan (angka tertinggi), tombol "Main", dan catatan bahwa game tidak memengaruhi XP dan streak. Tambahkan menu "Game" (ikon gamepad) di navigasi. Tombol "Main bentar" di layar jeda timer menuju halaman game; mini-timer tetap tampil di halaman game.
3. POST /game/scores: validasi game (daftar putih), score integer 0-500, rate limit 30 per menit per pengguna; simpan, pangkas hanya 200 skor terbaru per pengguna per game (rekor tertinggi selalu dipertahankan), kembalikan JSON berisi best pribadi dan apakah rekor baru. Game TIDAK BOLEH memanggil StatsService, StreakService, atau mengubah XP, level, daily_stats, dan leaderboard.
4. Three.js: dimuat HANYA di halaman game dengan dynamic import() dari URL CDN lengkap berversi tetap (pilih versi stabil terbaru yang sudah dirilis minimal 14 hari; periksa registri/dokumentasi resmi untuk versi dan path file modul). Jangan pakai import map dan jangan pakai addons (EffectComposer dll.) karena import map tidak bisa ditambahkan setelah navigasi Turbo. Bila gagal dimuat tampilkan "Game gagal dimuat. Cek koneksi lalu coba lagi." dengan tombol coba lagi. Bila WebGL tidak tersedia tampilkan pesan "Perangkat ini belum mendukung game 3D."
5. Rendering sesuai desain-fase3.md bagian 5.3: kamera ortografik isometrik, warna datar dari palet (material tanpa tekstur), satu lampu terarah + ambien, tanpa model atau tekstur eksternal, kanvas resolusi rendah (lebar internal sekitar 270-360 px) dengan image-rendering: pixelated dan devicePixelRatio 1, batas 60 fps dengan penurunan kualitas otomatis bila di bawah 30 fps, berhenti saat visibilitychange tersembunyi. Bersihkan di turbo:before-cache dan sebelum navigasi (cancelAnimationFrame, renderer.dispose, dispose geometri dan material, lepas event listener). Hormati prefers-reduced-motion (tanpa getar kamera dan kilat).
6. Wabul voxel: bangun dari grid 16x16 pada docs/desain.md bagian 6 menggunakan InstancedMesh (tiap sel non-kosong menjadi kubus kecil, kedalaman 3 kubus, warna sesuai legenda). Wabul duduk di puncak menara dan ikut naik; ekspresi happy saat bermain, excited saat rekor baru, sad saat roboh (ganti sel mata dan mulut sesuai tabel ekspresi).
7. Aturan permainan: balok bergerak bolak-balik di atas menara, bergantian sumbu X dan Z; ketuk kanvas, tombol "Jatuhkan", atau Spasi/Enter menjatuhkan balok; bagian tumpang tindih menjadi lantai baru dan sisanya jatuh dan memudar; tidak ada tumpang tindih berarti game over; selisih ≤ 4% lebar dianggap sempurna (ukuran tetap penuh dan posisi dirapatkan); tiga sempurna beruntun melebarkan balok sedikit (maksimal ukuran awal); skor = jumlah lantai; kecepatan naik pelan sampai batas; warna balok bergilir. Pisahkan logika aturan (fungsi murni yang bisa diuji) dari kode rendering.
8. HUD dan tombol "Jatuhkan" memakai komponen px (DOM), bukan digambar di WebGL. Game over: dialog Wabul dengan "Main lagi" dan "Balik ke belajar" sesuai bagian 5.2. Bunyi memakai Web Audio helper yang sudah ada dan mengikuti pengaturan bunyi di Profil.
9. Bila sesi timer berpindah dari jeda ke fokus saat bermain, tampilkan toast "Jeda habis, balik fokus." disertai bunyi dan tombol "Ke timer" (gunakan mekanisme event timer yang sudah ada).

Test: validasi POST skor (game tidak dikenal, skor di luar batas, rate limit), pemangkasan menyimpan rekor, rekor pasangan hanya angka tertinggi, memainkan game tidak mengubah daily_stats, streaks, maupun XP, factory reset menghapus game_scores, dan test unit untuk fungsi aturan permainan (tumpang tindih, sempurna, pelebaran, game over).

Selesai bila: game bisa dimainkan lancar di HP, skor tersimpan, rekor berdua tampil di hub, game tidak memengaruhi XP/streak, dan tidak ada kebocoran (animasi berhenti dan resource dibersihkan saat pindah halaman).
````

**Uji manual (Titik uji H):** backup database di server dulu. Mainkan beberapa ronde di HP (cek lancar, bunyi, rekor), jalankan timer sampai jeda lalu masuk game, pindah-pindah halaman lalu kembali (tidak boleh lag bertambah), dan cek XP/streak tidak berubah setelah bermain. Beri tag `v1.7`.

---

## Task 17 (opsional): Wabul Run

**Commit:** `feat(task-17): wabul run`

Kerjakan hanya bila Tumpuk Wabul sudah mantap di HP.

````text
Kerjakan Task 17: game kedua "Wabul Run". Baca docs/prd-fase3.md bagian 6 dan docs/desain-fase3.md bagian 5. Gunakan ulang infrastruktur Task 16 (hub, game_scores, endpoint skor, pemuatan Three.js, aturan render, pembersihan resource). Setelah selesai, ikuti docs/mobile-checklist.md.

Kerjakan:
1. Tambahkan "wabul-run" ke daftar putih game dan kartu baru di hub (rekor sendiri dan pasangan).
2. Gameplay: Wabul voxel berlari otomatis di jalan tiga jalur; geser kiri/kanan (swipe atau tombol panah di layar) untuk pindah jalur, ketuk untuk melompat; rintangan balok pixel dan koin kecil muncul acak (generator deterministik dengan seed agar bisa diuji); kecepatan naik pelan; menabrak rintangan = game over. Skor = jarak tempuh dalam satuan lantai (batas wajar skor diperbarui di validasi).
3. Gaya visual dan performa sama seperti Task 16 (ortografik, warna datar dari palet, resolusi rendah, tanpa aset eksternal). Pisahkan logika permainan (fungsi murni) dari rendering. Game tetap tidak memengaruhi XP, streak, atau statistik.
4. Kontrol dapat dioperasikan satu jempol dan dengan keyboard (panah dan Spasi).

Test: logika tabrakan dan perpindahan jalur, generator rintangan dengan seed, validasi skor, dan regresi bahwa game tidak memengaruhi statistik.

Selesai bila: Wabul Run bisa dimainkan lancar di HP dan skornya tersimpan bersama rekor pasangan.
````

---

## Catatan

- Jika agent terlalu banyak mengerjakan sekaligus, minta dia memecah pekerjaan task itu menjadi langkah dalam satu commit, bukan menambah scope.
- Jika hasil melenceng dari desain, tempel potongan bagian `desain-fase3.md` yang relevan ke prompt perbaikan.
- Jangan menempel password, PIN, atau API key ke prompt atau repo. Semuanya hanya di `.env`.
