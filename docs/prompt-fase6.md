# Prompt Pawgress Fase 6 (Notifikasi dan PWA) untuk Antigravity

Versi 1.7 · 31 Desember 2026 · Taruh di repo sebagai `docs/prompt-fase6.md`. Melengkapi prompt fase sebelumnya, tidak menggantikannya.

## Cara pakai

1. Taruh `prd-fase6.md`, `desain-fase6.md`, dan `prompt-fase6.md` di `docs/`, lalu commit dan push.
2. Dari folder paket ini, salin `brand/icon-maskable-512.png` dan `brand/badge-96.png` ke `public/assets/brand/`, perbarui `build_brand_assets.py` di `public/assets/brand/` dengan versi baru, dan taruh `manifest.webmanifest` di `public/` (Task 30 akan memeriksa dan merapikannya).
3. Tambahkan blok **Aturan tambahan Fase 6** (di bawah) ke `AGENTS.md`.
4. Kerjakan berurutan: **30 → 31 → 32 → 33**. Satu task = satu prompt = satu commit yang langsung di-push.
5. **Task 31 dan 32 menambah migrasi dan satu paket Composer.** Jalankan `php artisan pawgress:backup` di server sebelum men-deploy keduanya, dan cek sisa inode sebelum `composer install` di server.
6. Titik uji: Q setelah 30, R setelah 32, S setelah 33. Tag saran `v2.6`, `v2.7`, `v2.8`; sesuaikan dengan tag terakhirmu.
7. Setiap task wajib lulus `docs/mobile-checklist.md`, termasuk dalam mode standalone (aplikasi terpasang).
8. **Siapkan perangkat uji:** satu HP Android dengan Chrome dan, bila ada, satu iPhone dengan iOS 16.4 ke atas. Siapkan juga dua akun yang login di dua perangkat berbeda untuk menguji alert dan pesan. Notifikasi push **tidak bisa diuji dengan benar di emulator atau localhost biasa**; uji di domain HTTPS (hosting atau tunnel HTTPS).

---

## Aturan tambahan Fase 6 (salin ke `AGENTS.md`)

````text
FASE 6 (PWA DAN NOTIFIKASI): ATURAN TAMBAHAN
- Docs tambahan: docs/prd-fase6.md dan docs/desain-fase6.md. Standar mobile di docs/desain-fase3.md bagian 2 berlaku, termasuk dalam mode standalone.
- Migrasi hanya menambah tabel atau kolom. Hanya SATU paket Composer baru yang diizinkan: minishlink/web-push. Periksa dulu kompatibilitasnya dengan versi PHP dan Laravel yang terpasang lewat composer (jangan menebak versi), catat versi dan persyaratan ekstensinya di README dan docs/DEPLOY.md.
- Service worker (public/sw.js, dilayani dari akar situs dengan scope /): TIDAK PERNAH menyimpan halaman, respons API, atau data pengguna di cache. Cache hanya untuk halaman /offline yang mandiri. Nama cache berversi dan cache lama dihapus saat activate. Hanya permintaan navigasi GET yang ditangani (jaringan dulu, halaman offline bila gagal). Setiap push WAJIB menampilkan notifikasi (userVisibleOnly), meskipun payload rusak (gunakan teks generik).
- Tautan di notifikasi hanya jalur dalam situs yang sama dan divalidasi dengan fungsi murni sebelum dibuka; tautan di luar situs diganti "/".
- Kunci VAPID hanya di .env (VAPID_PUBLIC_KEY, VAPID_PRIVATE_KEY, VAPID_SUBJECT). Kunci privat tidak pernah dicetak ke log, halaman, atau respons, dan tidak pernah di-commit. .env.example hanya berisi nama variabel kosong.
- Endpoint langganan divalidasi di server: https, bukan IP atau nama host lokal/privat, host cocok dengan daftar push service yang dikenal di config (akhiran domain Google FCM, Mozilla, Apple, dan Microsoft; bisa ditambah lewat config), kunci p256dh dan auth berupa base64url yang valid, maksimal 10 perangkat per pengguna. Semua endpoint push memakai auth, CSRF, dan rate limit.
- Isi notifikasi TIDAK disimpan di database atau log. Log hanya menyimpan jenis, kunci anti-dobel, status, dan kode galat. Celengan, nominal uang, dan Gemini tidak pernah masuk notifikasi. Teks dari pengguna (judul tugas, isi alert, awal pesan) dipotong (maks. sekitar 120 karakter) dan diperlakukan sebagai teks biasa. Bila hide_preview menyala, gunakan teks generik dari docs/desain-fase6.md bagian 5.
- Pengiriman push melalui antarmuka PushTransport (implementasi nyata membungkus minishlink/web-push; implementasi palsu untuk test). Batas waktu pendek (koneksi 3 detik, total 5 detik). Pengiriman dari alur permintaan (alert, pesan) dijalankan setelah respons dikirim (afterResponse) agar halaman tidak tertahan. Respons 404/410 dari push service menghapus langganan; galat lain dicatat dan tidak diulang (tanpa retry di v1).
- Kunci anti-dobel unik per (user_id, type, dedupe_key). Jam tenang dan pilihan jenis diperiksa di NotificationDispatcher, bukan di pemanggil. Semua jam slot dan jam tenang dihitung dengan Asia/Jakarta; penyimpanan tetap UTC.
- Logika murni (aturan jam tenang, jendela waktu slot pengingat, pembuat kunci anti-dobel, pembuat teks notifikasi, validasi host endpoint, validasi tautan notifikasi, deteksi platform, pemotong teks) dipisah dan diuji dengan test unit. Test memakai Carbon::setTestNow dan PushTransport palsu. Kode JS murni di public/assets/js/pwa/ diuji dengan node --test di tests/js/ (hanya untuk pengembangan lokal).
- Tanpa tombol aksi di notifikasi, tanpa snooze, tanpa lencana angka aplikasi, tanpa penyimpanan data offline pada fase ini.
````

---

## Task 30: Aplikasi terpasang (PWA dasar)

**Commit:** `feat(task-30): pwa dasar, service worker, halaman offline, dan petunjuk pasang`

````text
Kerjakan Task 30: PWA dasar tanpa push. Baca docs/prd-fase6.md bagian 4.1 dan 4.8 dan docs/desain-fase6.md bagian 2.1, 6, dan 7. Setelah selesai, ikuti docs/mobile-checklist.md (juga di mode standalone).

Kerjakan:
1. Manifest: pindahkan ke public/manifest.webmanifest (akar situs; gunakan berkas dari paket Fase 6 sebagai dasar) berisi id, name, short_name, description, lang id, start_url "/?source=pwa", scope "/", display standalone, orientation any, theme_color dan background_color #2b1b4a, dan ikon 192, 512, serta maskable 512 yang semuanya benar-benar ada di public/assets/brand/. Tambahkan shortcuts (Timer, Tugas, Pesan) dengan URL yang diambil dari route yang ADA di aplikasi (periksa route list, jangan menebak). Perbarui <link rel="manifest"> di layout ke /manifest.webmanifest dan hapus public/assets/brand/site.webmanifest lama beserta referensinya di docs.
2. Meta tambahan di layout: mobile-web-app-capable, apple-mobile-web-app-capable, apple-mobile-web-app-title "Pawgress", dan apple-mobile-web-app-status-bar-style "black"; pertahankan theme-color, apple-touch-icon, dan viewport-fit=cover yang sudah ada.
3. Route GET /offline (publik, tanpa login, bila memungkinkan di luar middleware sesi agar tidak menyetel cookie): halaman mandiri sesuai desain-fase6.md bagian 6 (CSS dan SVG Wabul sleepy inline, tanpa berkas eksternal selain yang di-precache, tanpa data pengguna, tanpa token CSRF), tombol "Coba lagi" yang memuat ulang halaman.
4. public/sw.js: konstanta versi cache (misalnya pawgress-offline-v1); install: precache hanya /offline lalu skipWaiting; activate: hapus semua cache bernama lain dan clients.claim; fetch: hanya untuk request.mode === "navigate" dan metode GET, jaringan dulu lalu respons /offline dari cache bila jaringan gagal; tidak menangani permintaan lain dan tidak pernah cache.put untuk respons navigasi. Muat fungsi murni dari public/assets/js/pwa/sw-core.js lewat importScripts (berkas klasik, juga bisa di-require oleh node --test lewat pengecekan module.exports). Handler push dan klik notifikasi ditambahkan di Task 31.
5. Registrasi: public/assets/js/pwa/register.js (skrip klasik) mendaftarkan /sw.js dengan scope "/" setelah event load, hanya di konteks aman, tanpa memuat ulang halaman otomatis saat ada pembaruan. Muat dari layout app.
6. Pemasangan: public/assets/js/pwa/install.js menangkap beforeinstallprompt (preventDefault, simpan), mendeteksi mode standalone (display-mode: standalone dan navigator.standalone), dan mendengarkan appinstalled. Fungsi murni detectPlatform(userAgent, isStandalone) di modul terpisah yang bisa diuji (hasil: android/desktop/ios, apakah bisa prompt, apakah perlu petunjuk manual, apakah sudah terpasang). Komponen Blade <x-px.install-card> sesuai desain-fase6.md 2.1 (Android: tombol Pasang aplikasi memicu prompt; iPhone/iPad Safari: tiga langkah bernomor dengan ikon; tidak tampil bila sudah standalone atau browser tak mendukung). Tampilkan kartu di Profil, dan di Beranda sekali (bisa ditutup, disembunyikan 7 hari per perangkat lewat localStorage tanpa data pribadi). Ikon baru dibuat sebagai SVG di public/assets/icons/ (install, share-ios, phone, laptop, bell-off, moon, info).
7. public/.htaccess: tambahkan (di dalam blok IfModule yang sesuai, tanpa merusak aturan Laravel) header Cache-Control "no-cache" untuk sw.js dan manifest.webmanifest, serta tipe MIME application/manifest+json untuk .webmanifest.
8. Audit mode standalone: setiap halaman harus punya cara kembali di dalam aplikasi, header dan navigasi bawah menghormati area aman, tambahkan overscroll-behavior-y: contain pada layar timer dan game, dan @media (display-mode: standalone) untuk penyesuaian yang dibutuhkan. Catat temuan dan perbaikannya di README bagian "Catatan keputusan".
9. Jangan menambah paket Composer dan jangan menyentuh push dulu.

Test: PHPUnit: GET /offline berstatus 200 untuk tamu dan tidak memuat data pengguna atau token CSRF; manifest berupa JSON valid dengan kolom wajib (name, start_url, scope, display, icons termasuk satu berpurpose maskable) dan seluruh berkas ikon yang dirujuk ada; public/sw.js ada; layout merender tag manifest dan meta apple; semua shortcut mengarah ke route yang ada. node --test: detectPlatform (Android Chrome, desktop Chrome, iPhone Safari, iPhone sudah standalone, Firefox desktop, UA tidak dikenal) dan fungsi pembersih nama cache bila ada.

Selesai bila: aplikasi lolos kriteria pemasangan di Chrome (Application > Manifest tanpa galat, service worker aktif), bisa dipasang di Android dan dibuka standalone, bisa ditambahkan ke Layar Utama di iPhone, halaman offline tampil saat jaringan mati, dan cache hanya berisi halaman offline.
````

**Uji manual (Titik uji Q):** di Android Chrome pasang lewat tombol, buka dari layar utama (tanpa bilah browser), aktifkan mode pesawat lalu buka sebuah halaman (harus tampil halaman offline), dan cek DevTools (lewat remote debugging) bahwa Cache Storage hanya berisi `/offline`. Di iPhone: Bagikan > Tambah ke Layar Utama, buka, dan periksa tiap halaman punya cara kembali. Beri tag `v2.6`.

---

## Task 31: Langganan push dan pengaturan notifikasi

**Commit:** `feat(task-31): langganan push, pengaturan notifikasi, dan dispatcher`

````text
Kerjakan Task 31: langganan push dan pengaturan. Baca docs/prd-fase6.md bagian 3, 4.2, 4.3, 4.6, 4.7, 5, 6, dan 7 dan docs/desain-fase6.md bagian 2, 3, 4, 5, 9, dan 10. Setelah selesai, ikuti docs/mobile-checklist.md (juga di mode standalone).

Kerjakan:
1. Paket: composer require minishlink/web-push setelah memeriksa kompatibilitas dengan PHP dan Laravel terpasang. Catat versi, persyaratan ekstensi (openssl, curl, mbstring, dan apakah gmp atau bcmath diperlukan pada versi itu), dan jumlah berkas vendor sebelum dan sesudah di docs/DEPLOY.md (untuk memantau inode).
2. Konfigurasi di config/pawgress.php bagian push: daftar akhiran host push service yang dikenal, batas perangkat (10), batas waktu koneksi dan total, TTL per jenis (alert 86400, message 86400, task_deadline 21600, timer 120, agenda 1800 detik), urgensi per jenis (alert dan timer "high", lainnya "normal"), dan nilai bawaan pengaturan. Tambahkan VAPID_PUBLIC_KEY, VAPID_PRIVATE_KEY, VAPID_SUBJECT ke .env.example (kosong). Perintah artisan pawgress:make-vapid-keys menghasilkan pasangan kunci dengan pustaka dan HANYA mencetaknya ke konsol (tidak menulis berkas dan tidak ke log) beserta petunjuk menempelkannya ke .env.
3. Migrasi dan model sesuai PRD bagian 5: push_subscriptions (user_id, endpoint, endpoint_hash unik, p256dh, auth, content_encoding, user_agent, label, last_used_at, failed_count, created_at), notification_settings (satu baris per pengguna, dibuat otomatis dengan nilai bawaan PRD saat pertama diakses), dan notification_logs (unik pada user_id, type, dedupe_key).
4. Endpoint (login, CSRF, rate limit; hanya POST/PUT/DELETE untuk perubahan): halaman GET /notifikasi (pengaturan), POST /push/subscriptions (validasi sesuai aturan Fase 6; upsert berdasarkan endpoint_hash; label dari user agent lewat fungsi murni sederhana seperti "Chrome di Android"; bila sudah 10 perangkat tolak dengan pesan "Maksimal 10 perangkat. Hapus salah satu dulu."), DELETE /push/subscriptions/{id} (hanya milik sendiri), POST /push/test (kirim notifikasi uji hanya ke langganan perangkat yang meminta, maksimal 5 per menit), dan PUT /notifikasi/pengaturan (validasi jenis, tiga pilihan deadline, jam tenang HH:MM, hide_preview).
5. Class murni dan layanan: QuietHours::isQuiet(waktu, mulai, selesai, zona) yang menangani rentang melewati tengah malam; NotificationPayload (judul, isi, url, tag, jenis) beserta pembuat teks sesuai tabel contoh di desain-fase6.md bagian 5 (versi pratinjau dan versi generik untuk hide_preview) dan pemotong teks; PushTransport (antarmuka), WebPushTransport (membungkus minishlink/web-push dengan kunci VAPID dari config, TTL, urgensi, batas waktu; mengembalikan PushResult berisi sukses, kode status, dan penanda langganan kedaluwarsa), dan NotificationDispatcher::send(User, jenis, payload, dedupeKey): periksa jenis aktif, jam tenang, lalu catat kunci anti-dobel di notification_logs (tangani tabrakan unik dengan aman), kirim ke setiap langganan pengguna, hapus langganan yang dijawab 404 atau 410, naikkan failed_count dan catat galat lain, perbarui last_used_at saat sukses, dan tulis status akhir (sent, failed, expired, skipped_quiet, skipped_disabled). Jenis "test" melewati jam tenang, pilihan jenis, dan anti-dobel. Isi payload tidak pernah masuk log.
6. Klien: public/assets/js/pwa/push.js (skrip klasik; pola turbo:load dan turbo:before-cache) dengan fungsi dukungan dan status perangkat (didukung, standalone untuk iOS, izin, langganan yang ada, apakah cocok dengan daftar perangkat), aktifkan (dialog penjelasan desain 2.2, lalu Notification.requestPermission hanya setelah "Boleh", lalu pushManager.subscribe dengan userVisibleOnly true dan kunci publik VAPID dari atribut data di halaman, lalu kirim ke server), nonaktifkan (unsubscribe dan hapus di server), dan uji. Halaman pengaturan sesuai desain-fase6.md bagian 3 (status perangkat dengan chip, tombol utama sesuai status, sakelar jenis, tiga pilihan deadline, jam tenang dengan pemilih jam, sembunyikan isi, daftar perangkat dengan penanda "Perangkat ini", catatan keterbatasan, petunjuk membuka blokir) dengan komponen Blade <x-px.switch>, <x-px.device-row>, dan <x-px.status-chip>. Tautan "Notifikasi" di Profil dan menu "Lainnya". Banner ajakan di Beranda sesuai bagian 4.
7. Service worker: tambahkan handler push (urai JSON dengan aman; gunakan buildNotificationOptions dari sw-core.js; bila payload kosong atau rusak tampilkan notifikasi generik "Pawgress: ada pembaruan"; WAJIB showNotification; ikon icon-192.png dan badge badge-96.png; tag dari payload) dan handler notificationclick (tutup notifikasi, validasi tautan dengan safeNotificationUrl, fokuskan jendela milik situs yang sudah terbuka lalu arahkan ke tautan, atau buka jendela baru bila tidak ada). Naikkan versi cache bila perlu.

Test: PHPUnit: validasi langganan (https wajib, host di luar daftar ditolak, IP privat dan localhost ditolak, kunci tidak valid ditolak, batas 10 perangkat, upsert endpoint yang sama, pengguna lain tidak bisa menghapus langganan orang lain), pengaturan (nilai bawaan, validasi jam), QuietHours (rentang biasa, melewati tengah malam, batas tepat pada mulai dan selesai, dimatikan), NotificationDispatcher dengan transport palsu (jenis mati dilewati, jam tenang dilewati, anti-dobel pada pemanggilan kedua, beberapa perangkat, 404 dan 410 menghapus langganan, kegagalan lain menaikkan failed_count, jenis test melewati aturan, log tidak berisi isi pesan), pembuat teks (pratinjau, generik, pemotongan), semua route baru membutuhkan login dan CSRF, perintah pawgress:make-vapid-keys tidak menulis berkas. node --test: safeNotificationUrl (jalur relatif, URL situs sendiri, situs luar, skema javascript:, kosong), buildNotificationOptions (payload lengkap, kosong, rusak), dan deteksi dukungan.

Selesai bila: di Android (browser dan terpasang) dan iPhone (terpasang) tombol aktifkan menghasilkan langganan tersimpan, tombol uji membuat notifikasi tiba dan diketuk membuka Pawgress, langganan mati terhapus otomatis, kunci privat VAPID tidak muncul di mana pun, dan semua test lulus.
````

**Uji manual:** buat kunci VAPID di lokal lalu isi `.env` server (jangan commit), uji di domain HTTPS: aktifkan dari dialog (coba juga "Nanti aja"), kirim notifikasi uji dengan aplikasi terbuka dan tertutup, tolak izin lalu cek petunjuk membuka blokir, tambah dua perangkat dan hapus salah satu, aktifkan "Sembunyikan isi", dan ubah jam tenang.

---

## Task 32: Push untuk alert dan pesan

**Commit:** `feat(task-32): push untuk alert pasangan dan pesan baru`

````text
Kerjakan Task 32: kirim push untuk alert dan pesan. Baca docs/prd-fase6.md bagian 4.3, 4.6, dan 4.7 dan docs/desain-fase6.md bagian 5. Syarat: Task 15 (alert), Task 8 (pesan), dan Task 31 sudah selesai. Setelah selesai, ikuti docs/mobile-checklist.md.

Kerjakan:
1. Class App\Services\Notifications\PushNotifier dengan method alertCreated(Message $alert) dan messageCreated(Message $message). Panggil dari AlertService::send dan dari alur pengiriman pesan (Task 8) SETELAH data tersimpan, dijalankan afterResponse. Penerima selalu pasangan pengirim; pengirim tidak pernah diberi notifikasi atas pesan atau alertnya sendiri.
2. Alert: jenis "alert", kunci anti-dobel "message:{id}", tag "alert", urgensi tinggi, tautan ke halaman Alert (gunakan route yang ada). Judul dan isi sesuai varian Semangat atau Ingetin (desain-fase6.md bagian 5), versi generik bila hide_preview menyala. Isi push TIDAK memuat judul tugas yang tertaut maupun data lain di luar teks alert. Pesan: jenis "message", kunci "message:{id}", tag per percakapan, tautan ke halaman Pesan.
3. Sebelum mengirim, muat ulang pesan dari database dan lewati bila sudah dihapus (soft delete) atau bukan lagi untuk penerima tersebut. Aturan jam tenang, jenis aktif, dan anti-dobel ditangani oleh NotificationDispatcher (jangan diduplikasi di sini). Selama jam tenang, alert dan pesan tetap menunggu di aplikasi seperti sebelumnya (overlay saat dibuka dan inbox), tidak ada perubahan perilaku overlay.
4. Pastikan membuka alert lewat ketukan notifikasi menampilkan overlay secara normal (claimPending dipanggil saat halaman dirender) dan tidak menandai alert sebagai sudah tampil sebelum dirender. Tidak ada parameter URL yang memicu overlay.
5. Tidak ada retry; kegagalan push tidak boleh menggagalkan pengiriman alert atau pesan, dan galat push tidak boleh menjadi galat bagi pengirim.

Test (dengan PushTransport palsu): alert dikirim hanya ke perangkat pasangan dan bukan ke pengirim; pesan sama; jenis alert atau message dimatikan melewati pengiriman; jam tenang melewati pengiriman tanpa mengubah status alert di aplikasi (masih menunggu overlay); hide_preview memakai teks generik dan tidak memuat isi; isi push untuk alert bertautan tugas tidak memuat judul tugas; pesan yang dihapus sebelum push dilewati; anti-dobel (panggilan dua kali hanya satu kiriman); beberapa perangkat penerima menerima semuanya; kegagalan transport tidak melempar galat ke pemanggil; alert yang melewati batas 5 per jam (yang ditolak AlertService) tidak memicu push; log tidak berisi isi.

Selesai bila: alert dan pesan dari akun A muncul sebagai notifikasi di perangkat akun B saat Pawgress tertutup, ketukannya membuka halaman yang tepat dan overlay alert tampil sekali, tidak ada notifikasi untuk pengirim, dan semua test lulus.
````

**Uji manual (Titik uji R):** backup server dulu. Dengan dua akun di dua perangkat: kirim Semangat dan Ingetin (dengan tautan tugas), kirim pesan, ketuk notifikasi, aktifkan jam tenang di penerima dan kirim lagi (tidak ada notifikasi, tetapi overlay dan inbox tetap bekerja), dan nyalakan "Sembunyikan isi". Beri tag `v2.7`.

---

## Task 33: Pengingat terjadwal dan penutup

**Commit:** `feat(task-33): pengingat terjadwal, cron, dan penutup fase 6`

````text
Kerjakan Task 33: pengingat deadline, timer, dan agenda lewat scheduler, plus penutup Fase 6. Baca docs/prd-fase6.md bagian 4.3 sampai 4.7, 7, dan 8. Syarat: Task 31 dan 32 selesai. Setelah selesai, ikuti docs/mobile-checklist.md.

Kerjakan:
1. Perintah pawgress:notify-due (opsi --dry-run yang hanya mencetak apa yang akan dikirim tanpa mengirim atau mencatat log) dan pawgress:prune-notifications (hapus notification_logs lebih dari 30 hari). Daftarkan di scheduler sesuai versi Laravel yang terpasang (routes/console.php atau Kernel): notify-due tiap menit dengan withoutOverlapping, prune harian. Setiap putaran notify-due menyimpan waktu terakhir berjalan (di cache atau tabel kecil) untuk ditampilkan di halaman Notifikasi ("Pemeriksa pengingat terakhir berjalan: 2 menit lalu"; bila lebih dari 10 menit tampilkan peringatan "Cron mungkin tidak berjalan").
2. Kelas layanan DueReminderService (logika waktu murni dipisah dari kueri) dengan tiga sumber:
   - Deadline tugas (jenis task_deadline): untuk pengguna yang mengaktifkannya, tugas belum selesai dengan deadline di masa depan. Slot: malam sebelumnya pukul 19.00, 2 jam sebelum deadline (dilewati bila deadline tanpa jam, yaitu tersimpan 00:00), dan pagi hari-H pukul 07.30, sesuai pilihan pengguna. Slot dikirim bila waktu slot <= sekarang < waktu slot + 30 menit dan slot lebih awal dari deadline. Kunci anti-dobel "task:{id}:{slot}:{epoch deadline}" sehingga mengubah deadline menghasilkan pengingat baru. Tugas privat hanya diingatkan ke pemiliknya. Tautan ke halaman tugas dengan jangkar tugas.
   - Timer (jenis timer): sesi aktif, tidak dijeda, phase_ends_at lebih dari 20 detik dan kurang dari 15 menit yang lalu (artinya belum ada layar yang melanjutkannya). Teks sesuai fase yang berakhir ("Fokus selesai" untuk fase fokus; "Jeda habis" untuk jeda dan jeda panjang). Kunci "timer:{sesi}:{fase}:{epoch phase_ends_at}". Server TIDAK memajukan fase sendiri dan tidak mengubah data sesi.
   - Agenda (jenis agenda): agenda hari ini (Asia/Jakarta) yang punya jam mulai, slot 30 menit sebelum jam mulai dengan jendela 30 menit. Penerima: pemilik; bila is_shared, kedua pengguna sesuai pengaturan masing-masing. Kunci "event:{id}:{tanggal}:{jam}".
   Semua pengiriman lewat NotificationDispatcher (jam tenang, jenis aktif, hide_preview, dan anti-dobel ditangani di sana). Menjalankan perintah berkali-kali tidak boleh menghasilkan kiriman ganda.
3. Perbarui factory reset (Task 9) agar menghapus notification_logs (langganan dan pengaturan dipertahankan) dan tambahkan test.
4. docs/DEPLOY.md: bagian lengkap notifikasi: membuat kunci VAPID dan mengisi .env (dan konsekuensi: mengganti kunci mengharuskan semua perangkat mengaktifkan ulang), pemeriksaan ekstensi PHP, pemeriksaan permintaan keluar, aturan .htaccess sw.js, pengukuran inode setelah composer install, dan **pengaturan cron cPanel**: `* * * * * cd /path/ke/aplikasi && /path/php artisan schedule:run >> /dev/null 2>&1` dengan petunjuk mencari path PHP yang benar di cPanel (MultiPHP) dan memeriksa interval minimum yang diizinkan hosting; jelaskan bahwa interval lebih dari 1 menit membuat notifikasi timer terlambat (bisa tidak berguna) sedangkan alert dan pesan tidak terpengaruh; tambahkan cara memeriksa dengan php artisan schedule:list dan notify-due --dry-run.
5. Penutup: tulis docs/notifikasi-uji-manual.md berisi matriks perangkat (Android Chrome di browser, Android Chrome terpasang, iPhone terpasang, laptop Chrome/Edge, Firefox) dan skenario (aktifkan/nonaktifkan, uji, alert, pesan, tiap slot deadline dengan membuat tugas berdeadline dekat, timer dengan halaman terbuka lalu tertutup untuk memastikan tidak dobel, jam tenang, hide_preview, penolakan izin dan pemulihannya, beberapa perangkat, hapus perangkat, langganan kedaluwarsa, cron dimatikan sehingga peringatan muncul); tinjau privasi layar kunci (tidak ada Celengan, nominal, atau Gemini di notifikasi); lulus docs/mobile-checklist.md untuk halaman Notifikasi dan kartu Pasang (juga standalone); perbarui README (fitur Notifikasi, cara mengisi VAPID, cron, catatan iPhone, keterbatasan).

Test (Carbon::setTestNow dan transport palsu): deadline: slot malam, 2 jam, dan pagi masing-masing dikirim di dalam jendela 30 menit dan tidak di luar (29 menit ya, 31 menit tidak), tugas selesai dilewati, deadline tanpa jam tidak mendapat slot 2 jam, slot yang jatuh setelah deadline dilewati, mengubah deadline menghasilkan kunci baru, tugas privat hanya ke pemilik, pilihan slot per pengguna dihormati, jam tenang melewati; timer: 19 detik tidak, 21 detik ya, 16 menit tidak, sesi dijeda tidak, fase fokus dan jeda memakai teks yang benar, tidak mengubah data sesi, dua kali jalan satu kiriman; agenda: slot 30 menit sebelum jam mulai, agenda tanpa jam dilewati, agenda berdua ke kedua pengguna sesuai pengaturan, agenda pribadi hanya ke pemilik; --dry-run tidak mengirim dan tidak mencatat log; prune menghapus log lama; status "pemeriksa terakhir berjalan" dan peringatan lebih dari 10 menit; factory reset menghapus log dan mempertahankan langganan dan pengaturan.

Selesai bila: pengingat deadline, timer, dan agenda sampai ke HP sesuai jendela waktunya tanpa dobel, notifikasi timer tidak berbunyi ganda saat Pawgress terbuka, halaman Notifikasi menampilkan status cron dengan benar, dokumentasi deploy bisa diikuti dari awal sampai akhir, dan semua test lulus.
````

**Uji manual (Titik uji S):** pasang cron di server dan cek `schedule:list`. Buat tugas dengan deadline 2 jam lagi (dan versi besok pagi) lalu tunggu slotnya. Jalankan timer 1 menit dan tutup aplikasi (notifikasi harus datang sekitar 1 menit setelah fase berakhir), lalu ulangi dengan aplikasi terbuka (tidak boleh ada notifikasi ganda). Buat agenda berdua 40 menit lagi dan cek kedua perangkat. Matikan cron sebentar dan lihat peringatan di halaman Notifikasi. Beri tag `v2.8`.

---

## Catatan

- Jika agent terlalu banyak mengerjakan sekaligus, minta dia memecah pekerjaan task itu menjadi langkah dalam satu commit, bukan menambah scope.
- Jika notifikasi tidak tiba, periksa berurutan: izin di pengaturan perangkat, langganan di halaman Notifikasi, kunci VAPID di `.env` (publik di halaman sama dengan yang dipakai server), ekstensi PHP, permintaan keluar dari server, lalu log aplikasi. Jangan mencetak kunci privat saat memeriksa.
- Jangan menempel kunci VAPID privat, password, atau PIN ke prompt atau repo.
