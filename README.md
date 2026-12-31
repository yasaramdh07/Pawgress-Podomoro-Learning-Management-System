<p align="center">
  <img src="public/assets/brand/logo-pawgress.png" alt="Pawgress" width="320">
</p>

# Pawgress

Pawgress adalah web app produktivitas berdua bertema pixel retro pink-ungu dengan maskot kucing bernama **Wabul**. Aplikasi ini menggabungkan daftar tugas, jadwal & agenda berdua, timer fokus, catatan belajar, celengan tabungan berdua (lengkap dengan diagram SVG murni & ekspor PDF), streak, XP, leaderboard mingguan, pesan bergaya dialog RPG, alert pasangan, musik YouTube, mini game 3D voxel, asisten belajar AI, serta reset data ber-PIN untuk pemilik aplikasi.

## Fitur Utama

- **Autentikasi Berdua & Profil** — Login dua akun tertutup tanpa pendaftaran publik, paksa ganti password bawaan saat masuk pertama kali, serta ganti avatar pixel.
- **Beranda ("Hari Ini")** — Ringkasan tugas hari ini, jadwal hari ini, bar target fokus mingguan, kartu status pasangan, serta sapaan dinamis dari Wabul.
- **Tugas** — Kelompok otomatis (`Lewat deadline`, `Hari ini`, `Mendatang`, `Tanpa deadline`, `Selesai`), filter `Semua / Milikku / Pasangan`, opsi tugas privat, tambah cepat, edit, modal konfirmasi hapus, dan centang selesai instan dengan efek suara koin Web Audio (dapat dimatikan).
- **Jadwal Rutin & Agenda Berdua** — Tab jadwal mingguan Senin–Minggu (`kuliah`, `mengajar`, `belajar`, `lainnya`) dan tab agenda 3/7 hari ke depan yang menggabungkan jadwal, agenda pribadi, **agenda berdua** (pencegahan saling timpa dengan `lock_version` dan peringatan bentrok lintas akun tanpa membocorkan item privat), serta deadline tugas dalam zona waktu `Asia/Jakarta`.
- **Timer Fokus** — Preset `25/5`, `50/10`, dan kustom (`5–120` menit fokus, `1–30` menit jeda), hitung mundur berbasis timestamp server + mini-timer lintas halaman Turbo Drive, jeda panjang otomatis tiap 4 siklus, tombol cepat **Main bentar** saat fase jeda, dan layar ringkasan sesi dengan animasi Wabul.
- **Catatan Belajar** — Catat progres belajar per mata pelajaran (`0–100%`), saran mata pelajaran otomatis, ringkasan menit fokus per mata pelajaran, isi langsung dari akhir sesi timer, serta filter tanggal/mata pelajaran dan penanda privat.
- **Statistik & Gamifikasi** — Perhitungan otomatis XP, level (per 250 XP), streak harian berbasis zona `Asia/Jakarta`, bonus XP harian saat streak `>= 3` hari, papan minggu ini yang suportif, dan perintah artisan `pawgress:recalc-stats`.
- **Pesan Dialog RPG & Alert Pasangan** — Percakapan dua akun dalam kotak dialog RPG (efek ketik untuk pesan belum dibaca, hitung karakter maks 500, hapus pesan pengirim, polling ringan badge pesan setiap 60 detik saat tab aktif) serta **Alert Pasangan** (*Semangati* / *Ingatkan*, tampil sekali sebagai overlay saat pasangan membuka web, otomatis tertahan saat pasangan sedang fokus, tautan tugas non-privat, dan balasan cepat).
- **Tanya Wabul & Wabul Rapihin (Gemini AI)** — Asisten belajar berbasis konteks 14 hari (non-privat) dengan analisis mingguan, serta fitur merapikan/meringkas catatan dengan riwayat 5 versi sebelumnya.
- **Musik YouTube** — Daftar putar YouTube per pengguna (`youtube.com/watch`, `youtu.be`, dan playlist `list`) dengan mini-player YouTube IFrame API lintas halaman Turbo Drive yang hanya mulai dari klik pengguna. *(Batasan perangkat: di HP musik sering berhenti saat layar mati atau tab di-background.)*
- **Game 3D ("Tumpuk Wabul" & "Wabul Run")** — Hub mini game pixel 3D untuk rehat jeda belajar dengan rekor pribadi, rekor tertinggi pasangan, integrasi pengingat akhir jeda timer, serta isolasi penuh dari XP dan streak (detail di bawah).
- **Celengan (Tabungan Berdua)** — Pencatat target menabung bersama (*Hanya mencatat, bukan dompet*) dengan rincian keperluan & porsi penanggung (`Kamu`, `Pasangan`, `Berdua 50:50`, atau persen kustom bulat rupiah), pencatatan setoran lintas akun, evaluasi status otomatis (`Aktif` ↔ `Tercapai`) & toast milestone Wabul, 4 diagram SVG murni tanpa library, sinkronisasi satu arah ke Agenda Berdua, jejak riwayat perubahan dengan soft-delete & tombol **Pulihkan**, serta ekspor laporan PDF A4 on-demand (detail di bawah).
- **Aplikasi Terpasang (PWA) & Notifikasi Web Push** — Dapat dipasang ke layar utama Android/Desktop maupun iPhone/iPad (`<x-px.install-card>`), menyajikan halaman mandiri `/offline` tanpa pernah meng-cache data pengguna, serta mengirim **Web Push (VAPID)** terenkripsi untuk alert pasangan, pesan baru, 3 slot pengingat deadline tugas, tanda fase timer habis saat layar tertutup, dan pengingat agenda 30 menit sebelumnya (detail di bawah).
- **Reset Data (Factory Reset) & Backup** — Khusus akun pemilik (`is_owner`), verifikasi berlapis (PIN ter-hash di `.env`, password akun, ketik `RESET`), pembatasan percobaan 5 kali / 15 menit, serta backup otomatis SQLite (`WAL checkpoint` + rotasi 5 arsip terakhir) sebelum transaksi reset dijalankan.

## Mini Game 3D (Rehat Jeda Belajar)

Menu **Game** (`/game`) menyediakan dua mini game pixel 3D berlatar warna datar Pawgress tanpa aset tekstur/model eksternal:

1. **Tumpuk Wabul (`/game/tumpuk-wabul`)**
   - Susun menara balok setinggi mungkin secara bergantian pada sumbu X dan Z; bagian balok yang tidak menumpuk terpotong dan jatuh.
   - Toleransi sejajar `<= 4%` dihitung sempurna (mengkilat sekilas & menjaga lebar penuh); `3` sempurna beruntun sedikit melebarkan balok kembali (maksimal ukuran awal).
   - Maskot Wabul voxel 16×16 duduk di puncak menara dengan ekspresi `happy`, `excited` (rekor baru), dan `sad` (roboh).
   - **Kontrol:** ketuk area kanvas, tombol jempol **Jatuhkan**, atau keyboard `Spasi` / `Enter` (batas skor `0–500` lantai).
2. **Wabul Run (`/game/wabul-run`)**
   - Wabul voxel berlari otomatis di lintasan tiga jalur; geser kiri/kanan untuk menghindari balok pixel rendah/tinggi dan lompat untuk melewati rintangan pendek atau meraih koin.
   - Generator rintangan & koin memakai PRNG deterministik ber-seed yang selalu menyisakan minimal satu jalur terbuka; kecepatan meningkat bertahap sampai batas.
   - **Kontrol satu jempol & keyboard:** swipe kiri/kanan/atas atau ketuk kanvas, tombol `< Kiri` / `Lompat` / `Kanan >`, serta `Panah` / `A` / `D` / `W` / `Spasi` (skor jarak dalam satuan lantai, batas `0–5000`).

**Aturan Desain & Integrasi Belajar:**
- **Terisolasi dari progres produktivitas:** Bermain maupun menyimpan skor tidak pernah memanggil `StatsService` / `StreakService` dan tidak menambah XP, level, `daily_stats`, `streaks`, maupun leaderboard.
- **Rehat jeda Timer:** Tombol **Main bentar** muncul di layar jeda Timer Fokus; mini-timer tetap aktif di halaman game dan memunculkan toast *"Jeda habis, balik fokus."* + bunyi + tombol **Ke timer** saat jeda berakhir.
- **Ringan & ramah HP:** Three.js (`three@0.180.0`) dimuat dinamis lewat `import()` **hanya** di halaman permainan, memakai kanvas resolusi rendah (`pixelated`, `devicePixelRatio = 1`), batas `60 fps` dengan penurunan kualitas otomatis bila `< 30 fps`, berhenti saat tab tersembunyi, dibersihkan penuh saat navigasi Turbo, dan menghormati `prefers-reduced-motion`.
- **Skor berdua:** Hub menampilkan rekor pribadi serta skor tertinggi pasangan saja, dengan pembatasan rate limit `30/menit/pengguna` dan pemangkasan riwayat otomatis (maks 200 entri terbaru per game, rekor tertinggi selalu dipertahankan).

## Celengan (Tabungan Berdua) & Ekspor PDF

Menu **Celengan** (`/savings`) membantu kedua pengguna merencanakan dan memantau tabungan tujuan bersama:

- **Perhitungan Rupiah Bulat Murni:** Seluruh nominal disimpan sebagai `unsignedBigInteger` (maks `Rp9.999.999.999`, tanpa float/desimal) melalui `App\Support\Money` dan dihitung di class murni `App\Services\Savings\SavingsCalculator` (`floor(nominal × persen / 100)`, sisa rupiah ke pengguna dengan ID terkecil).
- **Setoran, Milestone, & Jejak Perubahan:** Kedua akun dapat mencatat setoran untuk siapa pun (menyimpan penyetor & pencatat), dilindungi optimistic locking (`lock_version` → HTTP `409` bila konflik), mencatat setiap aksi di `savings_activity_logs`, serta mendukung soft delete dengan toast **Batalkan** 10 detik dan tombol **Pulihkan** di tab Riwayat.
- **Diagram SVG Murni & Sinkronisasi Agenda:** Menampilkan 4 diagram SVG `crispEdges` (`viewBox` lebar `320`, responsif sejak `360 px`) beserta alternatif teks, kartu ringkas di Beranda, dan pembuatan otomatis **Agenda Berdua** saat tanggal kegiatan diisi.
- **Langkah Ekspor PDF:**
  1. Buka halaman detail target di `/savings/{goal}`.
  2. Ketuk tombol lavender **Ekspor PDF** pada bilah aksi bawah (memanggil `GET /celengan/{goal}/export.pdf`, dibatasi `10 permintaan/menit/pengguna`).
  3. Server merender dokumen A4 potret (`DejaVu Sans`, logo data URI, ringkasan, tabel per orang, keperluan, dan setoran) secara on-demand lalu langsung mengunduh berkas `celengan-<slug>-<YYYYmmdd>.pdf` **tanpa menyimpan file PDF di server**.
- **Privasi, Isolasi, & Catatan Hosting:**
  - Data Celengan hanya dapat diakses oleh dua akun aplikasi, **tidak pernah masuk ke konteks Gemini AI** (termasuk agenda tertautnya), tidak memengaruhi XP/level/streak/`daily_stats`, dan ikut dibersihkan oleh Factory Reset.
  - Untuk hosting cPanel: aktifkan ekstensi PHP `dom`, `mbstring`, `gd`, `xml`, `libxml`, dan `zlib`, setel `memory_limit >= 256M`, serta pantau **kuota inode** karena paket `dompdf` menambah banyak berkas kecil di `vendor/` (lihat [`docs/DEPLOY.md`](docs/DEPLOY.md)).

## Alat (PDF, Dokumen Office, & Gambar di Browser)

Menu **Alat** (`/alat`) berisi tujuh perkakas berkas yang **seluruhnya diproses di browser** (tanpa unggahan ke server):

| Alat | Fungsi |
|---|---|
| Gabung PDF | Satukan beberapa PDF sesuai urutan (Naik/Turun/Hapus, seret di laptop) |
| Gambar ke PDF | JPG/PNG/WebP (maks. 40) jadi satu PDF; ukuran A4/Letter/Sesuai gambar, orientasi, margin, kualitas; foto kamera (EXIF) ditegakkan otomatis; tombol **Foto langsung** di HP |
| Pisah PDF | Mode Rentang, Setiap N halaman, atau Satu per halaman; satu hasil diunduh langsung, lebih dari satu dikemas ZIP |
| Atur halaman | Kisi thumbnail: pilih, putar, hapus, geser, urungkan (>= 20 langkah), **Simpan susunan** atau **Ambil terpilih** |
| PDF ke Gambar | Semua halaman, rentang, atau pilih manual menjadi JPG/PNG (ketajaman 1x/2x/3x); banyak halaman dikemas ZIP |
| Gambar | Kompres, ubah ukuran (lebar maksimal atau persen, tidak pernah diperbesar), dan ubah format (JPG/PNG/WebP) |
| Kompres dokumen | Kecilkan PDF, PPTX, DOCX, dan XLSX (maks. 10 berkas) dengan 3 tingkat (**Seimbang / Hemat / Sangat hemat**) atau **target ukuran MB** (tangga otomatis maks. 4 percobaan), menghasilkan `<nama>-kecil.<ekstensi>` yang wajib lolos verifikasi sebelum diunduh |

- **Privasi:** Berkas tidak pernah dikirim ke server, tidak disimpan, dan tidak dicatat. Semua route di bawah `/alat` hanya `GET` (diuji otomatis), tidak ada endpoint unggahan, dan `localStorage` hanya menyimpan preferensi opsi (format, kualitas, tingkat, target ukuran) tanpa nama atau isi berkas. Tidak ada XP, streak, maupun Gemini yang terlibat.
- **Pustaka lokal:** `pdf-lib`, `pdf.js` (beserta worker same-origin), dan `JSZip` di-host sendiri di `public/assets/vendor/` dengan versi tetap dan checksum SHA-256 di [`docs/vendor.md`](docs/vendor.md) (diperiksa `VendorChecksumTest`). Tanpa npm/Vite dan tanpa paket Composer tambahan.
- **Batas & perlindungan:** 50 MB per berkas, 200 MB total (peringatan di 100 MB), 300 halaman PDF (peringatan di 150 halaman untuk HP), 40 gambar (10 dokumen pada Kompres dokumen), 16 megapiksel per kanvas (otomatis diturunkan), serta perlindungan zip bomb Office (maks. 1.000 entri, 500 MB terdekompresi, tolak path traversal).
- **Keterbatasan yang diketahui:**
  - Penanda (bookmark), tautan internal, dan formulir interaktif PDF tidak ikut terbawa saat menggabung, memisah, atau menyusun halaman.
  - Pada **Kompres dokumen (PDF)**: strategi bawaan (*Hemat gambar*) hanya mengecilkan stream JPEG RGB 8-bit agar teks tetap utuh (scan hitam-putih JBIG2/CCITT, CMYK, atau berpalet dilewati); mode opsional *Jadikan gambar* hanya berjalan atas persetujuan pengguna dan membuat teks PDF tidak bisa dipilih/dicari lagi.
  - Pada **Kompres dokumen (Office)**: hanya mengecilkan gambar JPEG (EXIF orientasi 1) dan PNG di folder `media/` tanpa mengubah XML/tata letak; berkas Office hasil perlu dibuka dulu di PowerPoint/Word/Excel sebelum dikirim ke portal tugas. Format lama OLE (`.doc/.ppt/.xls`), berkas bermakro (`.docm/.pptm/.xlsm`), dokumen berpassword, serta video/audio tersemat di dalam slide tidak dikompres.
  - Konversi Word/Excel/PowerPoint ke PDF tidak tersedia di sini (pakai layanan lain seperti iLovePDF).
  - Foto HEIC hanya bisa diproses bila browser mampu membacanya; WebP sebagai keluaran dinonaktifkan di browser yang tidak bisa menyimpannya.
  - HP bermemori kecil bisa kewalahan pada PDF/gambar sangat besar; iPhone punya batas memori kanvas lebih ketat dan unduhan ada di panel unduhan Safari (tersedia tombol **Buka di tab baru**).
  - Hasil kompres PNG terbatas karena formatnya lossless.
- **Uji manual:** daftar berkas uji dan skenario lengkap ada di [`docs/alat-uji-manual.md`](docs/alat-uji-manual.md).

## Aplikasi Terpasang (PWA) & Notifikasi Web Push

Pawgress mendukung pemasangan ke layar utama (mode `standalone`) dan pengiriman notifikasi **Web Push standar VAPID** tanpa akun Firebase maupun layanan berbayar pihak ketiga:

- **Pemasangan & Halaman Offline (`/manifest.webmanifest`, `/sw.js`, `/offline`):**
  - Android & laptop (Chrome/Edge) menampilkan tombol **Pasang aplikasi**; iPhone/iPad (Safari) menampilkan 3 langkah **Bagikan > Tambah ke Layar Utama** melalui `<x-px.install-card>`.
  - Service worker hanya mem-precache halaman mandiri `/offline` (tanpa cookie, tanpa sesi, tanpa data pengguna) dan **tidak pernah** menyimpan halaman aplikasi atau respons API di cache.
- **Jenis Notifikasi & Kendali Privasi (`/notifikasi`):**
  - **Alert pasangan** (*Semangat* / *Ingetin*, urgensi tinggi, dikirim `afterResponse`, tanpa pernah membocorkan judul tugas yang tertaut) dan **Pesan baru** (tag per percakapan, dikirim `afterResponse`).
  - **Pengingat deadline tugas** (pilihan per pengguna: malam sebelumnya `19.00`, `2 jam sebelum` khusus deadline berjam, dan pagi hari-H `07.30` WIB dalam jendela 30 menit; tugas privat hanya diingatkan ke pemiliknya sendiri).
  - **Timer Fokus** (`Fokus selesai` / `Jeda habis`: hanya dikirim bila fase berakhir `> 20 detik` dan `< 15 menit` tanpa ada layar terbuka yang melanjutkannya, sehingga tidak berbunyi ganda saat aplikasi sedang dibuka; server tidak memajukan fase sendiri).
  - **Agenda** (opsional, bawaan mati: 30 menit sebelum agenda berjam mulai; agenda berdua dikirim ke kedua akun sesuai pengaturan masing-masing).
  - **Jam tenang** (bawaan `22.00–06.00` WIB; selama jam tenang tidak ada push yang dikirim dan alert/pesan tetap menunggu di aplikasi) serta opsi **Sembunyikan isi di layar kunci** (`hide_preview`).
  - **Privasi ketat:** Isi notifikasi tidak pernah disimpan di `notification_logs`. Data **Celengan, nominal uang, dan Gemini AI** tidak pernah masuk ke notifikasi.
- **Cara Mengisi Kunci VAPID & Cron:**
  1. Jalankan `php artisan pawgress:make-vapid-keys` satu kali, lalu tempel `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, dan `VAPID_SUBJECT` ke `.env` (jangan pernah di-commit; mengganti kunci mengharuskan semua perangkat mengaktifkan ulang notifikasi).
  2. Pasang cron setiap menit untuk menjalankan scheduler Laravel (`pawgress:notify-due` tiap menit + `pawgress:prune-notifications` harian):
     ```cron
     * * * * * cd /path/ke/pawgress && /path/ke/php artisan schedule:run >> /dev/null 2>&1
     ```
     Periksa jadwal dengan `php artisan schedule:list` dan uji kering dengan `php artisan pawgress:notify-due --dry-run`.
- **Catatan iPhone & Keterbatasan yang Diketahui:**
  - **iPhone / iPad:** Web Push hanya tersedia di **iOS 16.4 ke atas** dan **wajib dipasang ke Layar Utama** terlebih dahulu lewat Safari, lalu izin diminta dari dalam aplikasi yang dibuka dari Layar Utama.
  - **Ketepatan & perangkat:** Pengingat terjadwal bergantung pada cron sehingga ketepatannya dalam hitungan menit (bila hosting membatasi cron `>= 5` menit, notifikasi timer akan terlambat, sedangkan alert dan pesan tetap instan). Mode hemat daya HP, perangkat mati/offline lama, atau pembatasan latar vendor HP dapat menunda atau menggugurkan pengiriman.
  - Tanpa tombol aksi di notifikasi, tanpa snooze, tanpa retry otomatis, tanpa lencana angka di ikon aplikasi, dan tanpa penyimpanan data offline.
  - Panduan skenario pengujian lintas perangkat tersedia di [`docs/notifikasi-uji-manual.md`](docs/notifikasi-uji-manual.md).

## Stack Teknis

- Laravel (PHP 8.2+), Blade, SQLite mode WAL
- Bootstrap 5 (grid & utilitas lewat CDN) + tema pixel kustom di `public/assets/css/pawgress.css`
- JavaScript vanilla + Turbo Drive lewat CDN (`@hotwired/turbo@8.0.12`)
- Three.js ESM lewat CDN (`three@0.180.0`, dimuat dinamis khusus di halaman game)
- `barryvdh/laravel-dompdf` (`^3.1.2`) untuk pembangkitan laporan PDF A4 Celengan secara on-demand di server
- `minishlink/web-push` (`^11.0`, terpasang `v11.0.1`) untuk pengiriman Web Push terenkripsi (RFC 8291 / VAPID; wajib ekstensi PHP `openssl`, `curl`, `mbstring`, sedangkan `bcmath`/`gmp` opsional untuk akselerasi)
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

- Jalankan seluruh suite pengujian Laravel/PHPUnit:
  ```bash
  php artisan test
  ```
- Jalankan unit test JavaScript murni (aturan permainan, Alat, dan PWA/Service Worker):
  ```bash
  node --test tests/js/*.test.mjs tests/Unit/tumpuk-wabul-rules.test.cjs tests/Unit/wabul-run-rules.test.cjs
  ```
- Panduan lengkap deploy ke cPanel melalui Git Version Control tersedia di [`docs/DEPLOY.md`](docs/DEPLOY.md).

## Struktur Dokumentasi & Aset Brand

### `docs/`
- `docs/prd.md` — Product Requirements Document (aturan produk, model data, keamanan, tahapan).
- `docs/desain.md` — Acuan sistem desain pixel, warna, tipografi, komponen `<x-px.*>`, maskot Wabul, dan tata letak halaman.
- `docs/mobile-audit.md` — Hasil audit tampilan mobile pada viewport 360/390/412/768 px beserta status perbaikannya.
- `docs/mobile-checklist.md` — Daftar periksa regresi mobile untuk setiap perubahan UI.
- `docs/prompt.md` — Rencana tahapan dan prompt per task.
- `docs/DEPLOY.md` — Panduan deploy ke cPanel (Git Version Control, `.env`, perizinan folder, cron backup, restore).

### `public/assets/brand/`
- `logo-pawgress.svg` — Logo utama transparan (kepala Wabul + tulisan PAWGRESS).
- `logo-pawgress.png`, `logo-pawgress-on-dark.png` — Versi bitmap logo untuk README dan pratinjau.
- `logo-icon.svg` — Ikon kepala Wabul untuk header HP dan avatar bawaan.
- `favicon.svg`, `favicon.ico`, `favicon-16.png`, `favicon-32.png` — Favicon browser.
- `apple-touch-icon.png`, `icon-192.png`, `icon-512.png`, `icon-maskable-512.png`, `badge-96.png` — Ikon layar utama, ikon PWA maskable, dan badge monokrom notifikasi (manifest utama berada di `public/manifest.webmanifest` dan service worker di `public/sw.js`).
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
- **Paket Composer `barryvdh/laravel-dompdf` (`^3.1.2`):** Ditambahkan khusus pada Fase 4 (Task 22) agar ekspor laporan Celengan ke PDF A4 (`DejaVu Sans`, tabel multi-halaman, nomor halaman) dapat dibuat murni di sisi server tanpa headless browser dan tanpa menyimpan berkas PDF di disk (`isRemoteEnabled=false`, cache font di `storage/fonts`).
- **Password data demo portofolio:** `DemoDataSeeder` tidak menyimpan password literal di kode; setiap eksekusi `pawgress:demo` menghasilkan password sementara acak untuk akun contoh dan menampilkannya sekali di terminal, serta menolak berjalan di `production`.
- **Audit mode standalone PWA (Task 30):**
  1. *Manifest & ruang lingkup akar:* `public/assets/brand/site.webmanifest` dihapus dan dipindahkan ke `public/manifest.webmanifest` (`scope: "/"`, `start_url: "/?source=pwa"`, `display: "standalone"`) dengan `Cache-Control: no-cache` di `public/.htaccess` untuk `sw.js` dan `manifest.webmanifest`.
  2. *Halaman `/offline` bebas sesi:* Route `GET /offline` dijalankan di luar middleware cookie, sesi, dan CSRF sehingga respons yang di-precache service worker tidak pernah membawa header `Set-Cookie` atau token pengguna.
  3. *Navigasi kembali di dalam aplikasi:* Seluruh halaman dalam (`tasks/show`, `tasks/edit`, `schedules/edit`, `events/edit`, `notes/create`, `notes/show`, `notes/edit`, `savings/form`, `savings/show`, `alat/*`, `game/*`, `factory-reset`) diverifikasi memiliki tombol kembali eksplisit dengan ikon panah kiri (`arrow-left`), sementara halaman tingkat atas selalu memiliki header dan bilah navigasi bawah.
  4. *Area aman tablet/lanskap & pencegahan pull-to-refresh:* Pada lebar `>= 1024px` (termasuk iPad lanskap dalam mode standalone), `.px-sidebar` dan `.px-main` diperbarui agar menghormati `env(safe-area-inset-top/right/bottom/left)`. Layar Timer Fokus dan Game 3D diberi `overscroll-behavior-y: contain` (termasuk pada `html`/`body` saat layar tersebut aktif) agar sapuan jari ke bawah tidak memicu muat ulang halaman secara tidak sengaja, serta tautan eksternal otomatis dibuka di browser luar (`target="_blank"`).
