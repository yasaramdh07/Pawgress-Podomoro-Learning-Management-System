# PRD Pawgress

Versi 1.2 · 4 Desember 2026 · Pemilik produk: Ilyasa · Status: disetujui, siap dikerjakan

Taruh di repo sebagai `docs/prd.md`. Perubahan dari draf awal: maskot bernama **Wabul**, database **SQLite** (tanpa MySQL), factory reset hanya menghapus data aktivitas, domain **pawgress.my.id**, serta Gemini dan musik YouTube dipindah ke Fase 2. Versi 1.2 menambah dropdown mata pelajaran di timer (sumbernya catatan) dan tombol **Wabul Rapihin** di catatan.

## 1. Ringkasan

Pawgress adalah web app produktivitas untuk dua orang (Ilyasa dan pasangannya) yang menggabungkan daftar tugas, jadwal, timer fokus, catatan belajar, streak, dan pesan dalam satu dashboard bertema pixel retro pink-ungu dengan maskot kucing bernama Wabul. Fase 2 menambah chatbot Gemini dan pemutar musik YouTube.

Alur inti: **tugas → masuk jadwal → dikerjakan dengan timer → hasil dicatat → (Fase 2) Gemini menganalisis.** Sesi timer otomatis menjadi log belajar, dan log itulah yang menghasilkan streak, XP, dan leaderboard.

Proyek ini juga menjadi portofolio (kode di GitHub), sehingga kode harus rapi dan aman, serta tidak boleh ada data pribadi atau rahasia di repo.

## 2. Tujuan dan non-tujuan

**Tujuan**

- Membantu dua pengguna merencanakan, mengerjakan, dan mengevaluasi belajar/kerja di satu tempat.
- Saling melihat progres dan kegiatan, dengan motivasi yang ramah lewat streak dan leaderboard.
- Menjadi proyek portofolio: timer, autentikasi, dashboard, integrasi Gemini, dan UI pixel yang khas.

**Non-tujuan**

- Bukan aplikasi multi-user umum: tidak ada pendaftaran publik, hanya 2 akun.
- Tidak ada live chat/WebSocket, notifikasi push, atau aplikasi native.
- Tidak ada pembayaran atau halaman publik berisi data pengguna.

## 3. Pengguna

| Pengguna | Username awal | Peran |
|---|---|---|
| Ilyasa | yasaramdh | Owner; satu-satunya yang boleh factory reset |
| Pasangan Ilyasa | wangiputri | Pengguna biasa |

Keduanya memakai HP dan laptop, jadi tampilan mobile-first. Zona waktu Asia/Jakarta, bahasa Indonesia. Password awal dan PIN factory reset tidak ditulis di dokumen ini; keduanya dibaca dari `.env` (bagian 7). Kedua pengguna dapat mengubah username, password, dan foto profil setelah login.

## 4. Identitas visual

Detail lengkap ada di `desain.md`. Ringkasnya:

- Gaya pixel retro; palet ungu gelap `#2b1b4a`, kartu `#4a2c7a`, pink `#ff6ec7`, lavender `#c9a7ff`, kuning krem `#ffe66d`, mint `#7af0c4`, coral `#ff6b6b`, teks `#fff5fb`.
- Font Press Start 2P (judul pendek, angka timer) dan VT323 (isi teks).
- Maskot kucing lavender bernama **Wabul** dengan 5 ekspresi (happy, excited, focus, sleepy, sad).
- Pixel dipusatkan di border, tombol, timer, ikon, maskot, dan dialog; area teks panjang dibuat bersih.
- Logo: kepala Wabul + tulisan "PAWGRESS"; favicon dan ikon layar utama sudah disediakan di folder `brand/`.

## 5. Stack dan asumsi teknis

- Laravel 11/12 (PHP 8.2+), Blade, Bootstrap 5 (CDN, ditimpa tema pixel), JavaScript vanilla.
- Turbo Drive (CDN, versi tetap) supaya pindah halaman tidak mereset timer dan pemutar musik.
- **SQLite** mode WAL. Tidak memakai MySQL.
- Tanpa langkah build npm; CSS dan JS ditulis biasa di `public/assets/`.
- Gemini dipanggil dari backend (Fase 2); API key dan nama model di `.env`.
- Hosting dan domain baru di cPanel (`pawgress.my.id`); deploy lewat Git Version Control dan `.cpanel.yml`.
- Waktu disimpan UTC dan ditampilkan Asia/Jakarta. "Hari" untuk streak, leaderboard, dan agenda dihitung berdasarkan tanggal Asia/Jakarta.

## 6. Aturan produk

### 6.1 Tugas

Judul, deskripsi, deadline, prioritas (rendah/sedang/tinggi), status (belum, dikerjakan, selesai), dan opsi privat. Tugas bisa dikaitkan ke sesi timer. Tugas lewat deadline ditandai coral. Menyelesaikan tugas memberi XP satu kali.

### 6.2 Jadwal dan agenda

- Jadwal rutin mingguan: judul, jenis (kuliah, ngajar, belajar, lainnya), hari, jam mulai dan selesai.
- Agenda sekali jalan: judul, tanggal, jam, catatan.
- Tampilan agenda 3 dan 7 hari yang menggabungkan jadwal rutin, agenda, dan tugas dengan deadline dekat; entri yang jamnya tumpang tindih ditandai.
- Setiap item punya opsi privat.

### 6.3 Timer fokus

- Preset 25/5 dan 50/10 menit, serta durasi kustom. Setelah beberapa siklus fokus, jeda panjang (bawaan 15 menit).
- Alur: pilih tugas (opsional) dan mata pelajaran (opsional) → fokus → jeda → lanjut → selesai.
- Dropdown mata pelajaran berisi daftar yang diambil dari catatan milik pengguna sendiri (ditambah mata pelajaran yang pernah dipakai di sesi sebelumnya), dengan opsi "Tanpa mata pelajaran" dan "Tambah mata pelajaran baru". Mata pelajaran tersimpan di sesi dan dipakai untuk menghitung menit fokus per mata pelajaran.
- Status timer disimpan di server (waktu mulai, fase, waktu akhir fase) dan dihitung dari timestamp, sehingga akurat saat tab di-background atau halaman di-refresh.
- Mini-timer melayang di semua halaman. Saat fase berganti ada bunyi pixel dan notifikasi browser (izin diminta sekali).
- Satu sesi aktif per pengguna. Sesi yang dihentikan sebelum selesai tetap mencatat menit aktualnya dengan status "dihentikan".
- Layar ringkasan di akhir sesi: menit fokus, XP, dan jalan pintas menulis catatan.

### 6.4 Catatan belajar

Mata pelajaran/topik, materi, progres (0-100%), isi catatan, dan opsi privat. Bisa dikaitkan ke sesi timer. Riwayat dengan filter tanggal dan mata pelajaran. Daftar mata pelajaran dari catatan menjadi sumber dropdown di timer. Nama dicocokkan tanpa membedakan huruf besar/kecil dan spasi berlebih ("algoritma", "Algoritma ", dan "ALGORITMA" dianggap sama).

### 6.5 Streak

- Sebuah hari dihitung aktif bila ada minimal 1 sesi fokus selesai penuh, atau total menit fokus hari itu minimal 25.
- Streak naik saat syarat hari itu terpenuhi dan kembali ke 0 jika satu hari penuh lewat tanpa aktivitas.
- Tersimpan: streak saat ini dan streak terpanjang. Bila hari ini belum aktif, dashboard menampilkan peringatan lembut.

### 6.6 XP dan level

1 XP per menit fokus, +10 XP per tugas selesai, +10 XP bonus harian bila streak 3 hari atau lebih. Level naik setiap 250 XP (nilai di konfigurasi).

### 6.7 Leaderboard dan progres berdua

- Peringkat berdasarkan total menit fokus per minggu (Senin-Minggu, Asia/Jakarta), bukan jumlah tugas.
- Halaman progres berdua menampilkan streak, level, menit minggu ini, tugas selesai, dan kegiatan hari ini masing-masing (kecuali yang privat).
- Teks positif dan suportif; tidak ada kata "kalah".

### 6.8 Privasi

Tugas, jadwal, agenda, dan catatan saling terlihat secara default. Item bertanda privat tidak tampil ke pengguna lain dan tidak pernah dimasukkan ke konteks otomatis Gemini (chatbot dan analisis mingguan, Fase 2), termasuk milik sendiri. Satu-satunya pengecualian: pemilik menekan sendiri tombol Wabul Rapihin pada catatannya (bagian 6.13).

### 6.9 Pesan

- Pesan teks maksimal 500 karakter antara dua pengguna, tanpa realtime.
- Tampil sebagai kotak dialog ala RPG: avatar, nama, efek mengetik.
- Status terkirim dan dibaca, badge pesan baru di navigasi (diperbarui saat pindah halaman dan polling ringan 60 detik).
- Pengirim bisa menghapus pesan miliknya (soft delete).

### 6.10 Factory reset (khusus owner)

- Hanya akun owner yang melihat dan bisa memakai fitur ini.
- Syarat: PIN (disimpan sebagai hash di `.env`), password akun, dan mengetik kata konfirmasi RESET.
- Batas percobaan: 5 kali salah lalu terkunci 15 menit.
- Sebelum menghapus, sistem membuat backup file SQLite otomatis ke folder di luar `public` (5 backup terakhir disimpan); bila backup gagal, reset dibatalkan.
- **Yang dihapus:** semua data aktivitas kedua akun (tugas, jadwal, agenda, sesi, catatan, pesan, statistik harian, streak, XP; serta musik dan riwayat Gemini setelah Fase 2). **Yang tetap:** akun, username, password, dan foto profil.

### 6.11 Gemini (Fase 2)

- Chatbot per pengguna dengan riwayat tersimpan; konteks dibatasi data 14 hari terakhir (tugas aktif, jadwal, log sesi, catatan milik pemanggil, plus progres agregat pasangan). Item privat tidak dikirim.
- Tombol "Analisis mingguan": total menit belajar, mata pelajaran terbanyak, tugas paling mendesak, dan saran jadwal.
- Gaya jawaban ramah dan santai, tampil sebagai dialog Wabul. Ada batas pemakaian harian; bila API gagal, fitur lain tetap berjalan. Jawaban AI bisa keliru.

### 6.12 Musik YouTube (Fase 2)

- Pengguna menyimpan judul dan link YouTube (video atau playlist); ID divalidasi di server.
- Pemutar memakai YouTube IFrame API dengan kontrol sendiri (putar, jeda, berikutnya, volume, ulang), dimulai dari klik pengguna, dan tidak terputus saat pindah halaman.
- Batasan: di HP musik sering berhenti saat layar mati atau tab di-background. Pedoman embed YouTube kemungkinan tidak memperbolehkan pemutar disembunyikan total, jadi default-nya mini-player kecil yang bisa dilipat.

### 6.13 Wabul Rapihin (catatan, Fase 2)

- Tombol di halaman catatan untuk **merapikan** (perbaiki ejaan, susun struktur dan poin-poin) atau **meringkas** catatan yang masih berantakan, memakai Gemini.
- Hasil tampil sebagai pratinjau yang bisa dibandingkan dengan aslinya. Catatan hanya berubah setelah pengguna menekan "Pakai hasil"; hasil juga bisa disimpan sebagai catatan baru. Versi sebelumnya disimpan (5 terakhir) dan bisa dikembalikan.
- Aturan AI: tidak menambah fakta, mempertahankan rumus, kode, nama, dan angka, menandai bagian yang tidak jelas, dan memperlakukan isi catatan sebagai data (bukan instruksi).
- Privasi: aksi ini mengirim isi satu catatan ke Gemini atas klik eksplisit pemiliknya, termasuk catatan privat milik sendiri, dengan pemberitahuan di layar. Batas 8.000 karakter per catatan dan 10 permintaan per jam per pengguna.
- Catatan: ketentuan data Gemini API berbeda antara tier gratis dan berbayar (sejauh yang diketahui, konten di tier gratis dapat dipakai Google untuk perbaikan produk). Cek ketentuan terbaru sebelum dipakai untuk catatan pribadi.

## 7. Keamanan

- Tidak ada halaman pendaftaran. Login memakai session Laravel dengan password ber-hash dan batas percobaan login.
- Seeder membaca username dan password awal dari `.env`; repo hanya berisi `.env.example` dengan nilai kosong. Di production, seeder menolak password lemah atau default.
- Akun dipaksa mengganti password pada login pertama.
- Foto profil: JPG/PNG/WebP, maksimal 2 MB, diubah ukurannya di server (256x256), nama file diacak.
- API key, kredensial, dan hash PIN hanya ada di `.env` (masuk `.gitignore`).
- Akses data dibatasi lewat Policy Laravel; CSRF aktif; input divalidasi dan output di-escape; header keamanan dan cookie sesi aman di production.
- File database dan backup berada di luar folder `public`.
- Data demo untuk pengunjung portofolio memakai data dummy, bukan data asli.

## 8. Model data (garis besar)

| Tabel | Kolom utama |
|---|---|
| users | name, username, password, avatar_path, is_owner, must_change_password |
| tasks | user_id, title, description, deadline, priority, status, is_private, completed_at, xp_awarded_at |
| schedules | user_id, title, type, day_of_week, start_time, end_time, is_private |
| events | user_id, title, date, start_time, end_time, notes, is_private |
| focus_sessions | user_id, task_id, subject, durasi rencana, siklus, status, phase, phase_ends_at, actual_focus_sec, started_at, ended_at, xp_earned |
| study_notes | user_id, session_id, subject, material, progress_percent, content, is_private |
| study_note_versions (Fase 2) | study_note_id, content, source (manual/ai_tidy/ai_summary), created_at |
| messages | sender_id, receiver_id, body, read_at, deleted_at |
| daily_stats | user_id, date, focus_minutes, sessions_completed, tasks_completed, xp |
| streaks | user_id, current_streak, longest_streak, last_active_date |
| gemini_messages (Fase 2) | user_id, role, content |
| music_tracks (Fase 2) | user_id, title, youtube_url, youtube_id, kind, position |

## 9. Rencana tahapan

Satu task = satu prompt = satu commit yang langsung di-push. Rincian prompt ada di `prompt.md`.

| Task | Isi | Titik uji |
|---|---|---|
| 0 | Fondasi proyek, tema pixel, layout, komponen | |
| 1 | Akun, login, ganti password, foto profil | |
| 2 | Beranda "Hari ini" dan maskot Wabul | **A** (v0.1) |
| 3 | Tugas (opsi privat) | |
| 4 | Jadwal rutin dan agenda | |
| 5 | Timer fokus dan log sesi | **B** (v0.2) |
| 6 | Catatan belajar | |
| 6b | Dropdown mata pelajaran di timer (sumber: catatan) | |
| 7 | Streak, XP, leaderboard, progres berdua | |
| 8 | Pesan ala dialog RPG | **C** (v0.3) |
| 9 | Factory reset (owner) | |
| 10 | Poles, QA, persiapan deploy | **D** (v1.0) |
| 11 | Integrasi Gemini | Fase 2 |
| 11b | Wabul Rapihin di catatan | Fase 2 |
| 12 | Musik YouTube | Fase 2 |

Task 11 dan 12 dikerjakan setelah v1.0 berjalan stabil di hosting.

## 10. Alur Git, pengujian, dan deploy

- Pesan commit memakai format `feat(task-3): tugas dengan opsi privat`. Di tiap titik uji diberi git tag (`v0.1`, `v0.2`, `v0.3`, `v1.0`).
- Pengujian manual oleh Ilyasa di tiap titik uji, memakai daftar "Selesai bila" dan "Uji manual" di `prompt.md`.
- Deploy: cPanel Git Version Control mengambil repo; `.cpanel.yml` menjalankan `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, lalu cache config, route, dan view. File `.env` dibuat manual di server dengan password dan PIN asli.
- Syarat hosting: PHP 8.2+, Git Version Control, akses Terminal/Composer, ekstensi `pdo_sqlite` dan `gd`, serta document root yang bisa diarahkan ke folder `public`.

## 11. Risiko dan catatan

| Risiko | Penanganan |
|---|---|
| Kehilangan data (file SQLite tunggal) | Backup berkala (cron `pawgress:backup`) dan backup otomatis sebelum factory reset |
| Kebocoran rahasia di repo publik | Semua rahasia hanya di `.env`; periksa sebelum push pertama |
| Musik berhenti di HP saat layar mati | Dicatat sebagai batasan yang diketahui |
| Pemutar YouTube tersembunyi | Gunakan mini-player kecil yang terlihat dan bisa dilipat |
| Batas gratis atau biaya API Gemini | Pembatasan harian dan konteks 14 hari |
| Gaya pixel mengganggu keterbacaan | Pixel hanya di elemen dekoratif dan kontrol |
| Hosting tidak mendukung syarat teknis | Cek daftar syarat di bagian 10 sebelum membeli |

## 12. Keputusan yang sudah diambil

1. Nama aplikasi: **Pawgress**; maskot: **Wabul**; domain: **pawgress.my.id**.
2. Database: **SQLite** dengan Laravel (tanpa MySQL).
3. Factory reset: hanya menghapus data aktivitas; akun tetap.
4. Gemini dan musik YouTube dikerjakan di Fase 2, setelah v1.0 stabil.
5. Item privat tidak pernah dimasukkan ke konteks otomatis Gemini (chatbot dan analisis). Pengecualian: pemilik menekan sendiri Wabul Rapihin pada catatannya.
6. Dropdown mata pelajaran di timer bersumber dari catatan pengguna sendiri, disimpan sebagai teks yang dinormalisasi (tanpa tabel mata pelajaran terpisah).
7. Wabul Rapihin tidak pernah menimpa catatan tanpa persetujuan, dan versi sebelumnya selalu bisa dikembalikan.

Belum diputuskan: apakah repo dan demo dimasukkan ke portofolio publik (bisa diputuskan setelah v1.0).