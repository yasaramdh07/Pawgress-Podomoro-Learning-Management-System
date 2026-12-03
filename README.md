<p align="center">
  <img src="public/assets/brand/logo-pawgress.png" alt="Pawgress" width="320">
</p>

# Pawgress

Pawgress adalah web app produktivitas berdua bertema pixel retro pink-ungu dengan maskot kucing bernama **Wabul**. Aplikasi ini menggabungkan daftar tugas, jadwal & agenda, timer fokus, catatan belajar, streak, XP, leaderboard mingguan, dan pesan bergaya dialog RPG.

## Stack Teknis

- Laravel (PHP 8.2+), Blade, SQLite mode WAL
- Bootstrap 5 (grid & utilitas lewat CDN) + tema pixel kustom di `public/assets/css/pawgress.css`
- JavaScript vanilla + Turbo Drive lewat CDN (`@hotwired/turbo@8.0.12`)
- Tanpa langkah build npm/Vite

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
5. Jalankan server lokal:
   ```bash
   php artisan serve
   ```
6. Buka `http://127.0.0.1:8000` di browser. Saat `APP_ENV=local`, halaman pratinjau komponen dapat dibuka di `/styleguide`.

## Struktur Dokumentasi & Aset Brand

### `docs/`
- `docs/prd.md` — Product Requirements Document (aturan produk, model data, keamanan, tahapan).
- `docs/desain.md` — Acuan sistem desain pixel, warna, tipografi, komponen `<x-px.*>`, maskot Wabul, dan tata letak halaman.
- `docs/prompt.md` — Rencana tahapan dan prompt per task.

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
