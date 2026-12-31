# PRD Pawgress Fase 6: Notifikasi dan Aplikasi Terpasang (PWA)

Versi 1.7 · 31 Desember 2026 · Pemilik produk: Ilyasa · Status: disetujui, siap dikerjakan

Taruh di repo sebagai `docs/prd-fase6.md`. Dokumen ini **melengkapi** PRD sebelumnya; aturan lama tetap berlaku kecuali disebut di sini. Tampilan mengikuti `desain.md`, `desain-fase3.md` (standar mobile bagian 2), dan `desain-fase6.md`.

## 1. Ringkasan

Sampai sekarang alert pasangan dan pengingat hanya terlihat **saat Pawgress dibuka**. Fase 6 menambah dua hal:

1. **Aplikasi terpasang (PWA):** Pawgress bisa dipasang ke layar utama HP dan terbuka seperti aplikasi, dengan halaman offline yang ramah.
2. **Notifikasi push:** alert pasangan, pesan baru, pengingat deadline tugas, tanda "jeda habis", dan (opsional) pengingat agenda masuk ke HP walau Pawgress sedang tertutup.

Notifikasi **melengkapi**, bukan menggantikan, overlay alert dan inbox yang sudah ada. Semua konten tetap tersedia di dalam aplikasi.

## 2. Tujuan dan non-tujuan

**Tujuan**

- Alert dan pengingat benar-benar sampai tanpa harus membuka web.
- Pengguna mengendalikan penuh jenis notifikasi, jam tenang, dan seberapa banyak isi yang tampil di layar kunci.
- Pawgress terasa seperti aplikasi di HP (ikon, layar penuh, offline ramah).
- Hemat: tidak ada layanan pihak ketiga berbayar dan tidak ada akun Firebase.

**Non-tujuan (Fase 6)**

- Email, SMS, atau WhatsApp.
- Notifikasi untuk Celengan, Gemini, game, atau Alat.
- Mode offline penuh (membaca atau menulis data tanpa internet). Hanya halaman "kamu offline".
- Tombol aksi di dalam notifikasi, snooze, retry otomatis, lencana angka di ikon aplikasi, dan sinkronisasi latar belakang.
- Analitik pemakaian notifikasi.

## 3. Cara kerja

```text
Pawgress (hosting) --pesan terenkripsi + ditandatangani VAPID--> Push service
(Google / Mozilla / Apple / Microsoft) --> HP --> service worker --> notifikasi --> ketuk --> Pawgress terbuka
```

- Setiap perangkat yang diaktifkan memiliki **langganan** (alamat push + kunci enkripsi) yang disimpan di server.
- Server mengirim satu permintaan kecil ke push service milik vendor browser; vendor yang mengantar ke perangkat, termasuk saat browser tertutup.
- Standar **Web Push dengan VAPID**: tanpa Firebase dan tanpa akun pihak ketiga. Isi pesan terenkripsi; push service tidak bisa membacanya.
- Untuk pengingat terjadwal, **cron cPanel** menjalankan scheduler Laravel tiap menit.

## 4. Aturan produk

### 4.1 Aplikasi terpasang

- Manifest di `/manifest.webmanifest` (akar situs) berisi nama, `start_url`, `scope`, `display: standalone`, warna tema, ikon biasa dan ikon **maskable**.
- **Android/laptop (Chrome/Edge):** tombol "Pasang aplikasi" memakai prompt pemasangan bawaan browser.
- **iPhone/iPad:** tidak ada prompt; aplikasi menampilkan petunjuk "Bagikan > Tambah ke Layar Utama".
- Service worker menyajikan halaman **offline** bila jaringan mati saat membuka halaman. Halaman berisi data pengguna **tidak pernah disimpan di cache** service worker.
- Mode standalone harus nyaman: area aman, navigasi balik di dalam aplikasi, tanpa mengandalkan tombol kembali browser.

### 4.2 Izin dan langganan

- Izin notifikasi **hanya diminta setelah pengguna menekan "Aktifkan notifikasi"** dan membaca dialog penjelasan (Wabul). Tidak pernah otomatis saat halaman dibuka.
- Satu pengguna boleh punya beberapa perangkat (maksimal 10). Aktif atau tidaknya notifikasi dikelola **per perangkat**; pilihan jenis dan jam tenang berlaku **per pengguna** (semua perangkatnya).
- Halaman pengaturan menampilkan status perangkat ini: Aktif, Belum diaktifkan, Diblokir di browser, Perlu dipasang dulu (iPhone), atau Tidak didukung. Ada tombol **Kirim notifikasi uji** dan daftar perangkat dengan tombol hapus.
- Langganan yang ditolak push service (kode 404 atau 410) dihapus otomatis.

### 4.3 Jenis notifikasi

| Jenis | Pemicu | Isi (bila pratinjau tampil) | Bawaan | Berlaku (TTL) |
|---|---|---|---|---|
| Alert pasangan | Alert baru dikirim ke kamu (Task 15) | "Alert dari {nama}": teks alert | Aktif | 24 jam |
| Pesan baru | Pesan baru dari pasangan | "Pesan dari {nama}": awal pesan | Aktif | 24 jam |
| Deadline tugas | Tiga waktu pilihan, lihat 4.4 | "Deadline 2 jam lagi: {judul}" | Aktif | 6 jam |
| Timer | Fase fokus atau jeda selesai tanpa ada layar yang melanjutkan | "Fokus selesai. Waktunya jeda." / "Jeda habis, balik fokus." | Aktif | 2 menit |
| Agenda | 30 menit sebelum agenda yang punya jam mulai | "30 menit lagi: {judul}" | **Mati** | 30 menit |

Aturan umum:

- Isi singkat (maksimal sekitar 120 karakter) dan satu ketukan membuka halaman yang relevan.
- Bila **"Sembunyikan isi di layar kunci"** menyala, semua jenis memakai teks generik ("Ada alert baru dari {nama}", "Ada tugas yang segera jatuh tempo") tanpa judul atau isi.
- Alert dan pesan **tidak dikirim** bila pengirimnya sama dengan penerima, dan mengikuti batas alert yang sudah ada (5 per jam).
- Celengan, nominal uang, dan Gemini **tidak pernah** muncul di notifikasi.

### 4.4 Pengingat deadline tugas

- Pilihan (per pengguna): **malam sebelumnya pukul 19.00** (aktif), **2 jam sebelum deadline** (aktif), **pagi hari-H pukul 07.30** (mati).
- Hanya untuk tugas yang belum selesai dan punya deadline. Tugas privat tetap diingatkan ke pemiliknya sendiri.
- Deadline tanpa jam (tersimpan 00:00) tidak mendapat pengingat "2 jam sebelum".
- Pengingat dikirim hanya bila waktu slot sudah lewat **dan belum lebih dari 30 menit** (supaya tidak datang basi bila cron terlambat). Mengubah deadline membuat pengingat baru dikirim.

### 4.5 Notifikasi timer

- Server hanya mengirim bila sebuah fase sudah berakhir **lebih dari 20 detik** yang lalu dan **tidak ada layar yang melanjutkannya** (sesi masih menunjuk fase yang sama), serta sesi tidak sedang dijeda. Jadi bila Pawgress terbuka di layar, bunyi dan tampilan di halaman yang berbicara; push tidak ikut berbunyi dobel.
- Paling lambat sekitar 80 detik setelah fase berakhir bila cron berjalan tiap menit. Notifikasi lebih dari 15 menit setelah fase berakhir tidak dikirim.
- Server **tidak** memajukan fase sendiri; fase berpindah saat pengguna membuka kembali aplikasinya.

### 4.6 Jam tenang

- Opsional, bawaan **22.00 sampai 06.00** (Asia/Jakarta), bisa diubah atau dimatikan.
- Selama jam tenang tidak ada push yang dikirim. Alert dan pesan menunggu di dalam aplikasi (overlay dan inbox) seperti sebelumnya. Pengingat yang jatuh di jam tenang dilewati.

### 4.7 Tidak dobel

Setiap notifikasi punya kunci unik per pengguna (misalnya `message:123`, `task:45:evening:<waktu deadline>`, `timer:<sesi>:<fase>:<waktu>`) yang dicatat di log. Kunci yang sama tidak dikirim dua kali walau cron berjalan berulang.

### 4.8 Offline

Halaman `/offline` (mandiri, tanpa data pengguna) tampil saat membuka halaman tanpa jaringan: Wabul `sleepy`, teks "Kamu lagi offline", dan tombol "Coba lagi". Tidak ada penyimpanan atau antrean data offline.

## 5. Perubahan model data

Semua migrasi **menambah** (aman untuk data yang sudah ada).

| Tabel | Kolom utama |
|---|---|
| push_subscriptions | user_id, endpoint, endpoint_hash (unik), p256dh, auth, content_encoding, user_agent, label, last_used_at, failed_count, created_at |
| notification_settings | user_id (unik), alert, message, task_deadline, timer, agenda (boolean), deadline_evening, deadline_2h, deadline_morning (boolean), quiet_enabled, quiet_start, quiet_end, hide_preview |
| notification_logs | user_id, type, dedupe_key, subscription_id (null), status (sent, failed, expired, skipped_quiet, skipped_disabled), error_code (null), created_at; unik (user_id, type, dedupe_key) |

Catatan privasi data: **isi notifikasi tidak disimpan** di database atau log. Log hanya menyimpan jenis, kunci, dan status. Factory reset menghapus `notification_logs`; langganan perangkat dan pengaturan dipertahankan (seperti akun).

## 6. Keamanan dan privasi

- Kunci VAPID dibuat lewat perintah artisan dan hanya disimpan di `.env`. Kunci privat tidak pernah masuk repo, log, atau halaman.
- Endpoint langganan yang diterima server divalidasi: harus `https`, bukan alamat lokal atau privat, dan host-nya harus ada di **daftar push service yang dikenal** (Google, Mozilla, Apple, Microsoft; bisa ditambah lewat konfigurasi). Ini mencegah server dipakai mengirim permintaan ke alamat sembarang (SSRF).
- Endpoint subscribe, unsubscribe, dan uji hanya untuk pengguna yang login, memakai CSRF, dan dibatasi laju.
- Isi pesan dienkripsi untuk perangkat tujuan; push service hanya melihat data terenkripsi.
- Tautan di notifikasi hanya berupa jalur dalam situs yang sama dan divalidasi di service worker sebelum dibuka.
- Service worker tidak menyimpan halaman atau respons API yang berisi data pengguna.
- Teks notifikasi dari input pengguna (judul tugas, isi alert) dipotong dan diperlakukan sebagai teks biasa.

## 7. Hosting dan ketergantungan

- **HTTPS wajib** (sudah dipakai di pawgress.my.id).
- **Paket Composer baru:** `minishlink/web-push` beserta turunannya (menambah ratusan berkas di `vendor`, jadi cek sisa inode). Cek persyaratan ekstensi pada versi yang terpasang (umumnya `openssl`, `curl`, `mbstring`; sebagian versi menyarankan `gmp` atau `bcmath`).
- **Permintaan keluar** dari server ke domain push service harus diizinkan (biasanya aman di cPanel).
- **Cron:** tugas cPanel `* * * * *` menjalankan `php artisan schedule:run`. Bila hosting hanya mengizinkan interval 5 menit atau lebih, pengingat deadline dan agenda tetap berjalan tetapi **notifikasi timer akan terlambat** (hingga sekitar 5 menit dan kemungkinan tidak lagi berguna); alert dan pesan tidak terpengaruh karena dikirim seketika.
- **Header:** berkas `sw.js` tidak boleh di-cache lama (aturan `.htaccess`).
- Tanpa antrean latar: pengiriman alert dan pesan memakai `afterResponse` dengan batas waktu pendek, sehingga tidak menahan halaman.

## 8. Keterbatasan yang diketahui

- **iPhone:** push hanya jalan di iOS 16.4 ke atas dan **hanya bila Pawgress dipasang ke Layar Utama**, serta izin diminta dari dalam aplikasi terpasang.
- Pengiriman tidak dijamin: perangkat mati atau offline menunda pesan sampai masa berlakunya habis, lalu dibuang.
- Notifikasi timer dan pengingat bergantung pada cron; ketepatannya sekitar menit, bukan detik.
- Mode hemat daya Android dan pembatasan aplikasi latar dari vendor HP tertentu bisa menunda notifikasi.
- Izin yang diblokir hanya bisa dibuka lewat pengaturan situs/aplikasi di HP.
- Tampilan layar kunci tidak sepenuhnya bisa dikendalikan aplikasi; karena itu ada opsi menyembunyikan isi.

## 9. Rencana tahapan

Detail prompt ada di `prompt-fase6.md`. Satu task = satu commit yang langsung di-push. **Jalankan `php artisan pawgress:backup` di server sebelum men-deploy Task 31 dan 32** (ada migrasi).

| Task | Isi | Titik uji (tag saran) |
|---|---|---|
| 30 | Aplikasi terpasang: manifest, ikon, service worker dasar, halaman offline, tombol/petunjuk pasang, audit mode standalone | **Q** (`v2.6`) |
| 31 | Langganan push dan pengaturan notifikasi: VAPID, tabel, dispatcher, notifikasi uji | |
| 32 | Push untuk alert dan pesan | **R** (`v2.7`) |
| 33 | Pengingat terjadwal (deadline, timer, agenda), cron, dan penutup | **S** (`v2.8`) |

Nomor tag menyesuaikan tag terakhir yang kamu pakai. Siapkan juga satu HP Android dan, bila ada, satu iPhone (iOS 16.4+) untuk menguji.

## 10. Risiko

| Risiko | Penanganan |
|---|---|
| Notifikasi menjadi spam | Bawaan hemat, batas alert, jam tenang, kunci anti-dobel, semua bisa dimatikan |
| Isi pribadi terbaca di layar kunci | Opsi sembunyikan isi, Celengan dan Gemini tidak pernah dikirim |
| Server dipakai menembak alamat sembarang (SSRF) | Validasi endpoint: https, bukan IP privat, host ada di daftar push service |
| Service worker menyimpan data pribadi | Tidak menyimpan halaman atau API; hanya halaman offline dan ikon |
| Service worker lama menempel | Nama cache berversi, `sw.js` tanpa cache lama, hapus cache lama saat activate |
| Cron mati atau terlambat | Jendela waktu 30 menit, log, dokumentasi cek cron; alert dan pesan tidak bergantung cron |
| Kunci VAPID bocor atau hilang | Hanya di `.env`; bila diganti, semua langganan harus diaktifkan ulang (dijelaskan di dokumentasi) |
| Hosting tidak mendukung ekstensi yang dibutuhkan | Cek persyaratan sebelum Task 31; pesan galat yang jelas |
| Dialog izin terlanjur ditolak | Dialog penjelasan sebelum izin sistem, dan petunjuk membuka blokir |

## 11. Keputusan

1. Web Push (VAPID) dengan pustaka PHP, tanpa Firebase.
2. Jenis: alert, pesan, deadline tugas, timer (bawaan aktif); agenda (bawaan mati).
3. Pengingat deadline: malam sebelum 19.00 dan 2 jam sebelum (bawaan), pagi 07.30 (opsional).
4. Jam tenang bawaan 22.00-06.00; selama itu tidak ada push dan konten menunggu di aplikasi.
5. Timer hanya dikirim bila tidak ada layar yang melanjutkannya; server tidak memajukan fase sendiri.
6. Celengan, nominal, dan Gemini tidak pernah masuk notifikasi.
7. Tanpa retry, tanpa tombol aksi, tanpa lencana angka, dan tanpa mode offline penuh pada fase ini.
