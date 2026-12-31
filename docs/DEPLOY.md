# Panduan Deploy Pawgress ke cPanel (Git Version Control)

Panduan ini menjelaskan langkah deploy Pawgress ke domain `https://pawgress.my.id` menggunakan **cPanel Git™ Version Control**, tanpa build Node/Vite.

---

## 1. Prasyarat Hosting

Pastikan paket cPanel memenuhi kebutuhan berikut:

- **PHP 8.2+** (direkomendasikan PHP 8.2 atau 8.3)
- **Ekstensi PHP aktif:**
  - `pdo_sqlite` dan `sqlite3` (wajib untuk SQLite WAL)
  - `gd` (wajib untuk proses unggah/validasi avatar serta penyematan logo PNG pada ekspor PDF Celengan)
  - `dom`, `mbstring`, `xml`, `libxml`, `zlib` (wajib untuk pembangkitan PDF `barryvdh/laravel-dompdf` / `dompdf`)
  - `curl`, `openssl` (dengan dukungan kurva EC `prime256v1` dan cipher `aes-128-gcm`), serta `mbstring` (wajib untuk Web Push VAPID `minishlink/web-push`); ekstensi `bcmath` atau `gmp` bersifat opsional namun disarankan untuk mempercepat kriptografi ECDSA
  - `fileinfo`, `tokenizer`, `ctype`, `json`
- **Batas memori PHP (`memory_limit`):** disarankan minimal **`256M`** agar ekspor PDF Celengan multi-halaman berjalan lancar tanpa kehabisan memori.
- **Akses Terminal / SSH** di cPanel
- **Composer** tersedia di PATH (atau `$HOME/bin/composer`)
- **SSL / HTTPS aktif** (AutoSSL / Let's Encrypt) untuk `pawgress.my.id`

---

## 2. Mengarahkan Domain ke Folder `public/`

Pawgress adalah aplikasi Laravel, sehingga **Document Root domain `pawgress.my.id` wajib mengarah ke folder `public/`**, bukan root proyek.

1. Di cPanel, buka **Domains**.
2. Edit atau tambahkan `pawgress.my.id`.
3. Atur **Document Root** menjadi:
   ```text
   /home/CPANEL_USER/pawgress/public
   ```
   *(Ganti `CPANEL_USER` dengan username akun cPanel kamu.)*

> Jika `pawgress.my.id` adalah domain utama yang Document Root-nya terkunci di `public_html`, buat symlink setelah deploy pertama:
> ```bash
> mv ~/public_html ~/public_html_backup
> ln -s /home/CPANEL_USER/pawgress/public ~/public_html
> ```

---

## 3. Setup Awal Repository & `.cpanel.yml`

1. Di repository lokal, sesuaikan nilai `DEPLOYPATH` pada [`.cpanel.yml`](../.cpanel.yml) dengan path asli server cPanel:
   ```yaml
   - export DEPLOYPATH=/home/CPANEL_USER/pawgress/
   ```
   `.cpanel.yml` akan:
   - menyalin kode aplikasi ke `DEPLOYPATH` sambil **mempertahankan** `.env`, `database/database.sqlite*`, `storage/backups/`, `storage/logs/`, `storage/framework/sessions/`, `public/uploads/`, dan `vendor/`
   - menjalankan `composer install --no-dev --optimize-autoloader`
   - menjalankan `php artisan migrate --force`
   - membuat cache konfigurasi, route, dan view (`config:cache`, `route:cache`, `view:cache`)
2. Di cPanel, buka **Git™ Version Control** -> **Create**:
   - **Clone URL:** URL repository GitHub/Git remote kamu
   - **Repository Path:** `/home/CPANEL_USER/repositories/pawgress`
   - **Repository Name:** `pawgress`
3. Jalankan deploy pertama dari tab **Manage -> Pull or Deploy -> Deploy HEAD Commit**.

---

## 4. Membuat `.env` Produksi & Data Awal di Server

File `.env` **tidak pernah disimpan di Git**. Buat langsung di server via cPanel **Terminal**:

```bash
cd /home/CPANEL_USER/pawgress
cp .env.example .env
php artisan key:generate --force
```

Buat file database SQLite kosong bila belum ada:

```bash
touch database/database.sqlite
```

Buat hash PIN 6 digit untuk fitur **Reset Data (Factory Reset)** tanpa meninggalkan PIN di shell history atau kode:

```bash
php artisan pawgress:make-pin-hash
```

Salin hasil `$2y$...` ke `.env` (dibungkus tanda kutip tunggal `'...'` agar karakter `$` tidak dianggap variabel).

Buka `.env` dan isi nilai produksi berikut:

```env
APP_NAME=Pawgress
APP_ENV=production
APP_KEY=base64:...   # otomatis dari php artisan key:generate
APP_DEBUG=false
APP_URL=https://pawgress.my.id

APP_LOCALE=id
APP_FALLBACK_LOCALE=id
APP_FAKER_LOCALE=id_ID
APP_TIMEZONE=UTC

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=sqlite
DB_DATABASE=/home/CPANEL_USER/pawgress/database/database.sqlite

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true

FACTORY_RESET_PIN_HASH='$2y$12$...'

# Isi akun owner & pasangan sebelum menjalankan db:seed pertama kali
# Password produksi wajib >= 10 karakter dan bukan kata sandi umum
SEED_OWNER_USERNAME=owner_username
SEED_OWNER_NAME="Nama Owner"
SEED_OWNER_PASSWORD="ganti-dengan-password-kuat-owner"

SEED_PARTNER_USERNAME=partner_username
SEED_PARTNER_NAME="Nama Pasangan"
SEED_PARTNER_PASSWORD="ganti-dengan-password-kuat-pasangan"
```

Lalu jalankan migrasi, seeder akun awal, dan optimasi cache:

```bash
php artisan migrate --force
php artisan db:seed --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

> Setelah `db:seed` selesai dan kedua akun sudah bisa login + mengganti password pertama kali, kamu boleh mengosongkan `SEED_*_PASSWORD` di `.env` agar tidak tersimpan lebih lama.

---

## 5. Perizinan Folder & Keamanan File

Pastikan PHP-FPM / web server memiliki izin baca-tulis pada folder runtime dan SQLite:

```bash
cd /home/CPANEL_USER/pawgress
chmod -R 775 storage bootstrap/cache database public/uploads
chmod 664 database/database.sqlite
chmod 600 .env
```

Pastikan juga `.htaccess` di `public/` dan root project aktif serta akses file tersembunyi (`.env`, `database.sqlite`) tidak terekspos lewat HTTP. Karena Document Root diarahkan ke `public/`, folder `database/`, `storage/`, dan `.env` berada di luar web root.

---

## 6. Alur Pembaruan (Deploy Commit Baru)

Setiap ada perubahan baru yang sudah di-push ke `main`:

1. Buka cPanel -> **Git™ Version Control** -> **Manage** pada `pawgress`.
2. Klik **Update from Remote** (atau **Pull**).
3. Buka tab **Pull or Deploy** -> klik **Deploy HEAD Commit** untuk mengeksekusi `.cpanel.yml` (sudah otomatis membuat backup `pawgress:backup` sebelum `migrate --force` dan menyegarkan cache config/route/view).

### Catatan Deploy Fase 3 (Task 13a–17)
- **Variabel `.env`:** Tidak ada variabel `.env` baru yang perlu ditambahkan di produksi setelah Fase 2 (`GEMINI_API_KEY`, `GEMINI_MODEL`, dan `FACTORY_RESET_PIN_HASH` tetap sama).
- **Migrasi aman untuk data live:** Seluruh migrasi Fase 3 bersifat menambah kolom/tabel (`events` untuk agenda berdua, `messages` untuk alert pasangan, dan tabel `game_scores`). `.cpanel.yml` tetap mengecualikan `database/database.sqlite*` dan menjalankan `php artisan pawgress:backup` sebelum migrasi.
- **Verifikasi cepat pasca-deploy:**
  1. Cek halaman Beranda & Agenda Berdua (badge `Berdua` dan bentrok tampil normal).
  2. Kirim 1 alert antar akun untuk memastikan overlay alert, balasan cepat, dan halaman `/alerts` berjalan mulus.
  3. Buka `/game`, mainkan **Tumpuk Wabul** & **Wabul Run**, pastikan skor tersimpan di `game_scores` dan tidak mengubah XP/streak.
  4. Putar musik di `/music` di HP lalu coba geser/lipat overlay dan buka halaman Game untuk memastikan scroll tetap lancar.

Jika terjadi perubahan struktur `.env` atau perlu menghapus cache lama:

```bash
cd /home/CPANEL_USER/pawgress
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

> **Catatan:** Jangan jalankan `php artisan pawgress:demo` di server produksi. Perintah tersebut otomatis menolak berjalan ketika `APP_ENV=production`.

### Catatan Deploy Fase 4 — Celengan & Ekspor PDF (Task 18–22)

1. **Syarat PHP & `memory_limit`:**
   - Paket `barryvdh/laravel-dompdf` (`^3.1.2`, membungkus `dompdf/dompdf` `^3.1.6`) membutuhkan ekstensi PHP **`dom`**, **`mbstring`**, **`gd`**, **`xml`**, **`libxml`**, dan **`zlib`**.
   - Atur **`memory_limit = 256M`** (atau lebih tinggi) melalui menu cPanel **MultiPHP INI Editor** pada domain `pawgress.my.id`.
   - Pastikan folder runtime PDF di luar `public/` dapat ditulis oleh proses PHP:
     ```bash
     mkdir -p /home/CPANEL_USER/pawgress/storage/fonts /home/CPANEL_USER/pawgress/storage/framework/cache/dompdf
     chmod -R 775 /home/CPANEL_USER/pawgress/storage/fonts /home/CPANEL_USER/pawgress/storage/framework/cache
     ```
   - Ekspor PDF dibuat **on-demand di memori** (`GET /celengan/{goal}/export.pdf`, dibatasi `10/menit/pengguna`, `isRemoteEnabled=false`) dan **tidak pernah menyimpan berkas `.pdf` di server**.

2. **Peringatan Kuota Inode cPanel:**
   - Menambahkan `dompdf` beserta pustaka pendukungnya (`php-font-lib`, `php-svg-lib`, `php-css-parser`, `masterminds/html5`, dan berkas font DejaVu) menambah ratusan hingga ribuan berkas kecil di dalam `vendor/`, ditambah berkas cache metrik font di `storage/fonts/`.
   - Sebelum dan sesudah deploy, periksa pemakaian inode di cPanel:
     - **Lewat Dashboard cPanel:** lihat panel kanan **Statistics -> File Usage** (mis. `45,000 / 150,000`).
     - **Lewat Terminal cPanel:**
       ```bash
       quota -s
       find ~/pawgress | wc -l
       ```
   - Selalu jalankan `composer install --no-dev --optimize-autoloader` di server produksi agar paket dev (`phpunit`, `faker`, `pint`, dll.) tidak ikut memakan kuota inode.

3. **Backup sebelum Migrasi & Pengelolaan Ruang Backup:**
   - Sebelum men-deploy task yang menambah migrasi (`savings_*` dan `events.savings_goal_id`), jalankan `php artisan pawgress:backup` (sudah otomatis dijalankan oleh `.cpanel.yml`).
   - Seluruh data Celengan berada di file `database/database.sqlite` yang sama sehingga otomatis tercakup oleh `pawgress:backup`.
   - Secara bawaan `pawgress:backup` menyimpan **5 salinan terakhir** di `storage/backups/`. Bila sisa ruang disk atau kuota akun cPanel mulai mepet, ukuran total backup mengikuti ukuran database dikali jumlah salinan—kamu dapat menghapus arsip lama secara manual di `storage/backups/` atau menurunkan batas retensi salinan pada `BackupService`.

---

### Catatan Deploy Fase 5 & 5b — Alat & Kompres Dokumen (Task 23–29)

1. **Tanpa migrasi dan tanpa perubahan konfigurasi server.** Fase 5 & 5b tidak menambah tabel, kolom, paket Composer, maupun variabel `.env`. Deploy seperti biasa (`.cpanel.yml` tetap menjalankan `pawgress:backup`, `migrate --force`, dan cache). Backup khusus tidak diperlukan karena database tidak disentuh.
2. **Aset vendor sekitar 3–4 MB (sekali saja).** Folder `public/assets/vendor/` berisi `pdf-lib-1.17.1`, `pdfjs-6.5.438` (pustaka + worker), dan `jszip-3.10.2` (total sekitar 2,5 MB, ditambah lisensi dan kode Alat + Kompres Dokumen sekitar 0,6 MB). Hanya puluhan berkas, jadi dampak ke kuota inode sangat kecil. Tidak ada `node_modules` di server.
3. **Server hanya menyajikan berkas statis.** Seluruh pemrosesan PDF, gambar, serta dokumen Office (`.pptx`, `.docx`, `.xlsx`) terjadi di browser; tidak ada beban CPU/memori tambahan di hosting dan tidak ada berkas unggahan yang tersimpan.
4. **Pastikan `.htaccess` ikut ter-deploy.** `public/.htaccess` memuat `AddType text/javascript .mjs` agar worker `pdf.js` (`.mjs`) dimuat browser. Bila `.htaccess` lama di `public_html` masih dipakai terpisah, pastikan baris itu ikut ada.
5. **Verifikasi pascadeploy (2 menit):**
   - Buka `https://pawgress.my.id/alat` dan pastikan **ketujuh kartu** (termasuk **Kompres dokumen**) aktif tanpa badge "Segera".
   - Buka `/alat/pisah-pdf` atau `/alat/kompres-dokumen`, pilih PDF kecil: thumbnail / kompresi berjalan lancar (membuktikan worker `.mjs` termuat).
   - Tab Network: tidak ada permintaan `POST` saat memproses berkas.
   - Bila gagal memuat pustaka, lakukan hard refresh (`Ctrl + Shift + R`) dan periksa `AddType text/javascript .mjs` di `.htaccess`.

---

### Catatan Deploy Fase 6 — PWA & Notifikasi Web Push (Task 30–31)

1. **Paket Composer Baru & Persyaratan Ekstensi PHP:**
   - Paket yang ditambahkan: **`minishlink/web-push` `^11.0`** (terkunci pada **`v11.0.1`**, mendukung PHP `>= 8.2`, teruji pada PHP `8.3` dan Laravel `13`).
   - **Ekstensi PHP wajib:** **`openssl`** (mendukung kurva `prime256v1` dan cipher `aes-128-gcm`), **`curl`**, dan **`mbstring`**.
   - **Apakah `gmp` atau `bcmath` wajib pada `v11.0.1`?** **Tidak wajib** (hanya *suggested* / opsional). Pustaka kriptografi turunannya (`web-token/jwt-library` `4.4.0` & `spomky-labs/pki-framework` `1.7.0` melalui `brick/math`) otomatis memakai kalkulator PHP murni bila `gmp` dan `bcmath` sama-sama tidak tersedia, namun mengaktifkan salah satu dari **`bcmath`** atau **`gmp`** di cPanel *Select PHP Version / MultiPHP* sangat disarankan agar penandatanganan VAPID jauh lebih cepat.

2. **Pengukuran Jumlah Berkas `vendor/` (Pemantauan Inode cPanel):**
   - Jumlah berkas `vendor/` **sebelum** `minishlink/web-push`: **`9.280` berkas** (lingkungan lengkap termasuk paket dev).
   - Jumlah berkas `vendor/` **sesudah** `minishlink/web-push` (`v11.0.1` + 8 paket turunan `php-http/*`, `spomky-labs/*`, `web-token/*`): **`9.961` berkas** (bertambah **`+681` berkas**).
   - Di server produksi cPanel, selalu jalankan `composer install --no-dev --optimize-autoloader` dan periksa sisa inode terlebih dahulu (`find ~/pawgress | wc -l` atau panel **File Usage** di cPanel).

3. **Backup Database, Migrasi, & Kunci VAPID di `.env`:**
   - **Wajib backup sebelum deploy Task 31:** jalankan `php artisan pawgress:backup` sebelum `php artisan migrate --force` (migrasi menambah tabel `push_subscriptions`, `notification_settings`, dan `notification_logs`).
   - Buat pasangan kunci VAPID satu kali lewat terminal:
     ```bash
     php artisan pawgress:make-vapid-keys
     ```
     Perintah ini hanya mencetak kunci ke layar (tidak menulis berkas atau log). Tempelkan `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, dan `VAPID_SUBJECT` (mis. `mailto:admin@pawgress.my.id`) ke `.env` server, lalu segarkan cache konfigurasi (`php artisan config:cache`).
   - **Penting:** Jangan pernah meng-commit kunci privat VAPID. Mengganti pasangan kunci VAPID di kemudian hari akan membuat seluruh langganan perangkat lama tidak berlaku sehingga pengguna harus mengaktifkan ulang notifikasi di tiap perangkat.
   - Pastikan `public/.htaccess` tetap menyertakan aturan `Cache-Control "no-cache"` untuk `sw.js` dan `manifest.webmanifest` serta handler PHP 8.3 bawaan MultiPHP cPanel di bagian paling bawah berkas.

---

## 7. Cron Backup Harian & Prosedur Restore SQLite

### Jadwal Cron cPanel

Buka cPanel -> **Cron Jobs** dan tambahkan cron harian (misal pukul `02:15` WIB / `19:15` UTC tergantung zona waktu server):

```bash
15 2 * * * /usr/local/bin/php /home/CPANEL_USER/pawgress/artisan pawgress:backup >> /home/CPANEL_USER/pawgress/storage/logs/backup.log 2>&1
```

*(Sesuaikan path biner PHP jika server memakai `/opt/alt/php82/usr/bin/php` atau `ea-php82`.)*

Perintah `pawgress:backup`:
- menjalankan `PRAGMA wal_checkpoint(TRUNCATE)` agar seluruh perubahan WAL masuk ke file utama SQLite,
- menyalin database ke `storage/backups/pawgress-YYYYmmdd-HHMMSS.sqlite`,
- otomatis mempertahankan **5 backup terbaru**.

### Prosedur Restore Database

Jika perlu mengembalikan database dari backup:

1. Aktifkan mode pemeliharaan agar tidak ada penulisan baru saat restore:
   ```bash
   cd /home/CPANEL_USER/pawgress
   php artisan down
   ```
2. Periksa daftar file backup di `storage/backups/`:
   ```bash
   ls -lh storage/backups/
   ```
3. Cadangkan file database saat ini lalu timpa dengan file backup pilihan, dan hapus file `-wal` / `-shm` lama jika ada:
   ```bash
   cp database/database.sqlite storage/backups/before-restore-$(date +%Y%m%d-%H%M%S).sqlite
   rm -f database/database.sqlite-wal database/database.sqlite-shm
   cp storage/backups/pawgress-YYYYmmdd-HHMMSS.sqlite database/database.sqlite
   chmod 664 database/database.sqlite
   ```
4. Recalc statistik bila perlu dan hidupkan kembali aplikasi:
   ```bash
   php artisan migrate --force
   php artisan pawgress:recalc-stats
   php artisan up
   ```
