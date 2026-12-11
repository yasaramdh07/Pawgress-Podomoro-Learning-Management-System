<p align="center">
  <img src="public/assets/brand/logo-pawgress.png" alt="Pawgress" width="320">
</p>

# Pawgress

Pawgress adalah web app produktivitas berdua bertema pixel retro pink-ungu dengan maskot kucing bernama **Wabul**. Aplikasi ini menggabungkan daftar tugas, jadwal & agenda, timer fokus, catatan belajar, streak, XP, leaderboard mingguan, pesan bergaya dialog RPG, serta reset data ber-PIN untuk pemilik aplikasi.

## Fitur Utama

- **Autentikasi Berdua & Profil** — Login dua akun tertutup tanpa pendaftaran publik, paksa ganti password bawaan saat masuk pertama kali, serta ganti avatar pixel.
- **Beranda ("Hari Ini")** — Ringkasan tugas hari ini, jadwal hari ini, bar target fokus mingguan, kartu status pasangan, serta sapaan dinamis dari Wabul.
- **Tugas** — Kelompok otomatis (`Lewat deadline`, `Hari ini`, `Mendatang`, `Tanpa deadline`, `Selesai`), filter `Semua / Milikku / Pasangan`, opsi tugas privat, tambah cepat, edit, modal konfirmasi hapus, dan centang selesai instan dengan efek suara koin Web Audio (dapat dimatikan).
- **Jadwal Rutin & Agenda** — Tab jadwal mingguan Senin–Minggu (`kuliah`, `mengajar`, `belajar`, `lainnya`) dan tab agenda 3/7 hari ke depan yang menggabungkan jadwal, agenda sekali jalan, dan deadline tugas dengan deteksi jam tumpang tindih (zona waktu `Asia/Jakarta`).
- **Timer Fokus** — Preset `25/5`, `50/10`, dan kustom (`5–120` menit fokus, `1–30` menit jeda), hitung mundur berbasis timestamp server + mini-timer lintas halaman Turbo Drive, jeda panjang otomatis tiap 4 siklus, dan layar ringkasan sesi dengan animasi Wabul.
- **Catatan Belajar** — Catat progres belajar per mata pelajaran (`0–100%`), saran mata pelajaran otomatis, ringkasan menit fokus per mata pelajaran, isi langsung dari akhir sesi timer, serta filter tanggal/mata pelajaran dan penanda privat.
- **Statistik & Gamifikasi** — Perhitungan otomatis XP, level (per 250 XP), streak harian berbasis zona `Asia/Jakarta`, bonus XP harian saat streak `>= 3` hari, papan minggu ini yang suportif, dan perintah artisan `pawgress:recalc-stats`.
- **Pesan Dialog RPG** — Percakapan dua akun dalam kotak dialog RPG (efek ketik untuk pesan belum dibaca, hitung karakter maks 500, hapus pesan pengirim, polling ringan badge pesan setiap 60 detik saat tab aktif).
- **Tanya Wabul & Wabul Rapihin (Gemini AI)** — Asisten belajar berbasis konteks 14 hari (non-privat) dengan analisis mingguan, serta fitur merapikan/meringkas catatan dengan riwayat 5 versi sebelumnya.
- **Musik YouTube** — Daftar putar YouTube per pengguna (`youtube.com/watch`, `youtu.be`, dan playlist `list`) dengan mini-player YouTube IFrame API lintas halaman Turbo Drive yang hanya mulai dari klik pengguna. *(Batasan perangkat: di HP musik sering berhenti saat layar mati atau tab di-background.)*
- **Game "Tumpuk Wabul" & "Wabul Run"** — Mini game 3D voxel memakai Three.js (`three@0.180.0`) sebagai rehat jeda belajar, lengkap dengan rekor pribadi dan rekor pasangan tanpa memengaruhi XP, level, atau streak.
- **Reset Data (Factory Reset) & Backup** — Khusus akun pemilik (`is_owner`), verifikasi berlapis (PIN ter-hash di `.env`, password akun, ketik `RESET`), pembatasan percobaan 5 kali / 15 menit, serta backup otomatis SQLite (`WAL checkpoint` + rotasi 5 arsip terakhir) sebelum transaksi reset dijalankan.

## Stack Teknis

- Laravel (PHP 8.2+), Blade, SQLite mode WAL
- Bootstrap 5 (grid & utilitas lewat CDN) + tema pixel kustom di `public/assets/css/pawgress.css`
- JavaScript vanilla + Turbo Drive lewat CDN (`@hotwired/turbo@8.0.12`)
- Tanpa langkah build npm/Vite

## Pratinjau Layar (Placeholder Screenshot)

> Tambahkan tangkapan layar aplikasi di folder `docs/screenshots/` setelah QA manual selesai:

- `docs/screenshots/beranda-desktop.png` — Tampilan Beranda desktop (1280px)
- `docs/screenshots/timer-fokus.png` — Layar Timer Fokus dengan Wabul
- `docs/screenshots/pesan-rpg.png` — Percakapan Dialog RPG
- `docs/screenshots/progres-berdua.png` — Papan Progres & Gamifikasi Berdua
- `docs/screenshots/tampilan-mobile.png` — Tampilan HP (375px) dengan navigasi bawah

## Cara Menjalankan Secara Lokal

1. Pasang dependensi PHP:
   ```bash
   composer install
   ```
2. Salin berkas environment:
   ```bash
   cp .env.example .env
   ```
   *(Di Windows PowerShell: `Copy-Item .env.example .env`)*
3. Buat application key:
   ```bash
   php artisan key:generate
   ```
4. Buat file database SQLite kosong bila belum ada, lalu jalankan migrasi:
   ```bash
   php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
   php artisan migrate
   ```
5. Isi akun awal lewat variabel `SEED_*` di `.env`, lalu jalankan:
   ```bash
   php artisan db:seed
   ```
6. Buat hash PIN untuk fitur Factory Reset bila perlu mengujinya:
   ```bash
   php artisan pawgress:make-pin-hash
   ```
7. Jalankan server lokal:
   ```bash
   php artisan serve
   ```
8. Buka `http://127.0.0.1:8000` di browser. Saat `APP_ENV=local`, halaman pratinjau komponen dapat dibuka di `/styleguide`.

## Data Demo Portofolio (Hanya Non-Production)

Untuk mengisi aplikasi dengan data contoh dua akun dummy (`demo_owner` dan `demo_partner`, lengkap dengan tugas, jadwal, sesi fokus, catatan, statistik, dan pesan) tanpa menyentuh data pribadi:

```bash
php artisan pawgress:demo
```

Atau reset bersih terlebih dahulu di lingkungan lokal:

```bash
php artisan pawgress:demo --fresh
```

Username dan password sementara akan ditampilkan satu kali di terminal saat perintah dijalankan. Perintah ini **otomatis ditolak bila `APP_ENV=production`**.

## Pengujian & Deploy

- Jalankan seluruh suite pengujian otomatis:
  ```bash
  php artisan test
  ```
- Panduan lengkap deploy ke cPanel melalui Git Version Control tersedia di [`docs/DEPLOY.md`](docs/DEPLOY.md).

## Struktur Dokumentasi & Aset Brand

### `docs/`
- `docs/prd.md` — Product Requirements Document (aturan produk, model data, keamanan, tahapan).
- `docs/desain.md` — Acuan sistem desain pixel, warna, tipografi, komponen `<x-px.*>`, maskot Wabul, dan tata letak halaman.
- `docs/prompt.md` — Rencana tahapan dan prompt per task.
- `docs/DEPLOY.md` — Panduan deploy ke cPanel (Git Version Control, `.env`, perizinan folder, cron backup, restore).

### `public/assets/brand/`
- `logo-pawgress.svg` — Logo utama transparan (kepala Wabul + tulisan PAWGRESS).
- `logo-pawgress.png`, `logo-pawgress-on-dark.png` — Versi bitmap logo untuk README dan pratinjau.
- `logo-icon.svg` — Ikon kepala Wabul untuk header HP dan avatar bawaan.
- `favicon.svg`, `favicon.ico`, `favicon-16.png`, `favicon-32.png` — Favicon browser.
- `apple-touch-icon.png`, `icon-192.png`, `icon-512.png`, `site.webmanifest` — Ikon layar utama & manifest.
- `wabul/wabul-{happy,excited,focus,sleepy,sad}.svg` — Lima ekspresi maskot Wabul (SVG 16x16 crispEdges).
- `wabul-moods.png` — Pratinjau semua ekspresi Wabul.
- `build_brand_assets.py` — Skrip pembangkit ulang seluruh aset brand.

## Catatan Keputusan

- **Penamaan folder dokumentasi:** Folder awal `pawgress-docs/` dipindahkan ke `docs/` agar selaras dengan acuan pada `AGENTS.md`, `docs/prd.md`, dan `docs/desain.md`.
- **Komponen Wabul (`<x-px.wabul>`):** Di `docs/desain.md` bagian 6 sempat tertulis `<x-wabul>`, namun sesuai konvensi `AGENTS.md` (`<x-px.*>`) dan instruksi Task 0, komponen ditempatkan di `resources/views/components/px/wabul.blade.php` sebagai `<x-px.wabul>`.
- **Bootstrap 5 CDN:** Hanya memuat `bootstrap-grid.min.css` dan `bootstrap-utilities.min.css` versi `5.3.3` agar aturan pixel (`pawgress.css`) bersih tanpa menimpa komponen UI bawaan Bootstrap.
- **Konfigurasi SQLite WAL & `busy_timeout`:** Diaktifkan melalui opsi koneksi `sqlite` pada `config/database.php` (`journal_mode=WAL`, `busy_timeout=5000`, `synchronous=NORMAL`).
- **Turbo Drive CDN:** Dipasang versi tetap `@hotwired/turbo@8.0.12` (bukan `@latest`) untuk menjaga konsistensi lintas halaman.
- **Three.js CDN (hanya halaman game):** Memakai `https://cdn.jsdelivr.net/npm/three@0.180.0/build/three.module.min.js` (versi tetap, dimuat dinamis lewat `import()` hanya di `/game/tumpuk-wabul` dan `/game/wabul-run` tanpa import map dan tanpa npm/Vite).
- **Password data demo portofolio:** `DemoDataSeeder` tidak menyimpan password literal di kode; setiap eksekusi `pawgress:demo` menghasilkan password sementara acak untuk akun contoh dan menampilkannya sekali di terminal, serta menolak berjalan di `production`.
