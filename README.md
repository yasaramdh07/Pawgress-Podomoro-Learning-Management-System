<p align="center">
  <img src="public/assets/brand/logo-pawgress.png" alt="Pawgress" width="340">
</p>

<p align="center">
  <strong> Ruang Produktivitas, Belajar, &amp; Kolaborasi Berdua Bertema Pixel Retro Bersama Wabul </strong>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.3+">
  <img src="https://img.shields.io/badge/SQLite-WAL_Mode-003B57?style=flat-square&logo=sqlite&logoColor=white" alt="SQLite WAL">
  <img src="https://img.shields.io/badge/Frontend-Vanilla_JS_%2B_Turbo_Drive-ff6ec7?style=flat-square" alt="Vanilla JS + Turbo Drive">
  <img src="https://img.shields.io/badge/3D_Game-Three.js_Voxel-c9a7ff?style=flat-square&logo=threedotjs&logoColor=1a0f30" alt="Three.js Voxel">
  <img src="https://img.shields.io/badge/PWA-Web_Push_VAPID-7af0c4?style=flat-square" alt="PWA & Web Push VAPID">
  <img src="https://img.shields.io/badge/Tests-211_PHPUnit_%2B_67_Node-ffe66d?style=flat-square" alt="211 PHPUnit + 67 Node Tests">
</p>

---

**Pawgress** adalah aplikasi web produktivitas tertutup untuk **dua pengguna** (pemilik aplikasi dan pasangannya) dengan antarmuka pixel-art retro ungu-pink dan maskot kucing pixel bernama **Wabul**. Aplikasi ini dirancang tanpa langkah build `npm`/Vite agar ringan dijalankan di shared hosting maupun lokal, dapat dipasang sebagai aplikasi mandiri (**PWA**), serta menjaga batas privasi yang ketat antar kedua akun.

## Daftar Isi

1. [Filosofi & Ringkasan Kemampuan](#1-filosofi--ringkasan-kemampuan)
2. [Galeri Tangkapan Layar (Akun Demo)](#2-galeri-tangkapan-layar-akun-demo)
3. [Diagram Arsitektur & Alur Aplikasi](#3-diagram-arsitektur--alur-aplikasi)
   - [3.1 Arsitektur Sistem End-to-End](#31-arsitektur-sistem-end-to-end)
   - [3.2 Alur Produktivitas, Timer Fokus, Gamifikasi, & Isolasi Skor](#32-alur-produktivitas-timer-fokus-gamifikasi--isolasi-skor)
   - [3.3 Alur Notifikasi Web Push (VAPID) & Scheduler Cron](#33-alur-notifikasi-web-push-vapid--scheduler-cron)
   - [3.4 Skema Relasi Basis Data (ERD)](#34-skema-relasi-basis-data-erd)
4. [Rincian Modul per Fase (Fase 1 – Fase 6)](#4-rincian-modul-per-fase-fase-1--fase-6)
5. [Keamanan, Privasi, & Ketahanan Data](#5-keamanan-privasi--ketahanan-data)
6. [Stack Teknis & Struktur Direktori](#6-stack-teknis--struktur-direktori)
7. [Instalasi Lokal & Akun Demo Portofolio](#7-instalasi-lokal--akun-demo-portofolio)
8. [Referensi Perintah Artisan](#8-referensi-perintah-artisan)
9. [Pengujian Otomatis & Deploy Produksi](#9-pengujian-otomatis--deploy-produksi)
10. [Aset Brand & Dokumentasi Teknis](#10-aset-brand--dokumentasi-teknis)
11. [Catatan Keputusan Arsitektur](#11-catatan-keputusan-arsitektur)

---

## 1. Filosofi & Ringkasan Kemampuan

- **Ruang Tertutup Dua Akun:** Tanpa halaman pendaftaran publik. Akun dibuat lewat seeder terkonfigurasi `.env`, dilengkapi paksa ganti password saat login pertama, sesi aman, dan `Policy` eksplisit di setiap model.
- **Privasi Personal di Ruang Bersama:** Tugas, jadwal, agenda, dan catatan belajar yang ditandai **Privat** dijamin tidak pernah muncul di layar pasangan, peringatan bentrok jadwal pasangan, konteks otomatis Gemini AI, maupun isi notifikasi layar kunci.
- **Zero-Build & Mobile-First:** Seluruh UI dibangun dengan komponen Blade `<x-px.*>`, CSS pixel kustom (`pawgress.css`), JavaScript vanilla, dan `@hotwired/turbo@8.0.12`. Diuji bebas scroll horizontal pada lebar `360px`, `390px`, `412px`, dan `768px`, lengkap dengan dukungan *standalone PWA* dan area aman (*safe-area insets*).
- **Zona Waktu Konsisten:** Basis data menyimpan seluruh timestamp dalam `UTC`, sedangkan seluruh tampilan, perhitungan pergantian hari, streak, agenda, dan jam tenang memakai zona waktu `Asia/Jakarta` (`WIB`) melalui helper `jkt()` dan `jkt_today()`.

| Ranah | Modul di Pawgress |
|---|---|
| **Produktivitas Inti** | Beranda (*Hari Ini*), Tugas berprioritas & privat, Jadwal Rutin Mingguan, Agenda Pribadi & **Agenda Berdua** (`lock_version`), Timer Fokus Pomodoro lintas halaman, Catatan Belajar |
| **Gamifikasi & Sosial** | Streak harian WIB, XP & Level (tiap `250 XP`), Papan Progres Berdua mingguan yang suportif, Pesan bergaya kotak dialog RPG, **Alert Pasangan** (*Semangat* / *Ingetin*) |
| **AI & Hiburan Jeda** | **Tanya Wabul** (asisten belajar Gemini AI berbasis konteks 14 hari non-privat), **Wabul Rapihin** (perapi/peringkas catatan dengan riwayat 5 versi), Mini-player **Musik YouTube** permanen, 2 **Mini Game 3D Voxel** (*Tumpuk Wabul* & *Wabul Run*) |
| **Perencanaan Bersama** | **Celengan** (pencatat target tabungan berdua dalam bilangan bulat rupiah, porsi penanggung kustom, 4 diagram SVG murni, riwayat soft-delete + *Pulihkan*, sinkronisasi ke Agenda Berdua, ekspor PDF A4 on-demand) |
| **Utilitas Berkas Lokal** | **Alat** (`/alat`): 7 perkakas PDF, gambar, dan dokumen Office (`.pptx/.docx/.xlsx`) yang **100% diproses di memori browser** tanpa pernah mengunggah berkas ke server |
| **PWA & Pengingat** | Manifest & Service Worker mandiri (`/offline` bebas sesi), kartu pemasangan Android/iOS, serta **Web Push (VAPID)** terenkripsi untuk alert, pesan, 3 slot deadline, timer fokus, dan agenda dengan pengaturan jam tenang |

---

## 2. Galeri Tangkapan Layar (Akun Demo)

> Seluruh tangkapan layar di bawah diambil langsung dari aplikasi menggunakan data akun dummy `php artisan pawgress:demo` (**Raka Pratama** `@demo_owner` & **Dina Lestari** `@demo_partner`) tanpa data pribadi.

### Beranda Desktop (`1280px`)
Ringkasan tugas hari ini, jadwal kuliah & agenda, progres fokus mingguan, kartu ringkas Celengan aktif, status pasangan, dan sapaan kontekstual Wabul.

<p align="center">
  <img src="docs/screenshots/01-beranda-desktop.png" alt="Beranda Pawgress Desktop" width="100%">
</p>

### Tampilan Mobile-First & Pengaturan PWA / Web Push (`390px`)

| Beranda Mobile (`390×844`) | Pengaturan Notifikasi & PWA (`390×960`) |
| :---: | :---: |
| <img src="docs/screenshots/02-beranda-mobile.png" alt="Beranda Mobile" width="320"> | <img src="docs/screenshots/11-notifikasi-pwa-mobile.png" alt="Notifikasi dan PWA Mobile" width="320"> |
| Navigasi bawah 6 menu dengan pengelolaan tumpukan tinggi elemen bawah (`--bottom-nav-h`, `--mini-timer-h`, `--mini-player-h`). | Aktivasi Web Push VAPID per perangkat, sakelar jenis pengingat, dan pemilihan 3 slot pengingat deadline tugas. |

### Jadwal & Agenda Berdua serta Konsol Timer Fokus

| Jadwal & Agenda Berdua (`lock_version`) | Timer Fokus Pomodoro Lintas Halaman |
| :---: | :---: |
| <img src="docs/screenshots/03-jadwal-agenda-berdua.png" alt="Jadwal dan Agenda Berdua" width="100%"> | <img src="docs/screenshots/04-timer-fokus.png" alt="Timer Fokus Aktif" width="100%"> |
| Menggabungkan jadwal kuliah rutin, deadline tugas, agenda pribadi, dan **Agenda Berdua** dalam rentang 3 hari, 7 hari, atau semua agenda mendatang. | Hitung mundur berbasis timestamp server, indikator siklus hati pixel, jeda panjang tiap 4 siklus, dan mini-timer permanen saat berpindah halaman. |

### Papan Progres Berdua, Pesan Dialog RPG, & Asisten AI Wabul

| Papan Progres & Gamifikasi Berdua | Pesan Bergaya Kotak Dialog RPG |
| :---: | :---: |
| <img src="docs/screenshots/05-progres-berdua.png" alt="Progres Berdua" width="100%"> | <img src="docs/screenshots/06-pesan-dialog-rpg.png" alt="Pesan Dialog RPG" width="100%"> |
| Perbandingan fokus mingguan, streak harian WIB, progres XP menuju level berikutnya, serta pintasan kirim **Alert Pasangan**. | Percakapan dua arah bergaya RPG retro dengan efek ketik pada pesan baru, penanda waktu baca, dan tombol kirim alert cepat. |

<p align="center">
  <img src="docs/screenshots/07-tanya-wabul-ai.png" alt="Tanya Wabul Gemini AI" width="88%">
</p>
<p align="center">
  <em><strong>Tanya Wabul (Gemini AI):</strong> Asisten belajar dengan kuota harian transparan, tombol analisis mingguan, dan konteks 14 hari terakhir yang otomatis mengecualikan seluruh item privat serta data Celengan.</em>
</p>

### Celengan (Diagram SVG Murni), Alat Dokumen di Browser, & Mini Game 3D

| Detail Celengan & Diagram SVG `crispEdges` | Hub 7 Alat Dokumen & Gambar (100% di Browser) |
| :---: | :---: |
| <img src="docs/screenshots/08-celengan-diagram-svg.png" alt="Celengan dan Diagram SVG" width="100%"> | <img src="docs/screenshots/09-alat-berkas-browser.png" alt="Alat Dokumen di Browser" width="100%"> |
| Target tabungan bulat rupiah, perhitungan porsi & setoran mingguan otomatis, diagram SVG responsif, dan tombol ekspor laporan PDF A4. | Gabung/Pisah/Atur PDF, Gambar ke PDF (koreksi EXIF kamera), PDF ke Gambar, Kompres Gambar, dan Kompres Dokumen PDF/Office tanpa unggahan server. |

<p align="center">
  <img src="docs/screenshots/10-mini-game-3d.png" alt="Hub Mini Game 3D Voxel" width="88%">
</p>
<p align="center">
  <em><strong>Hub Mini Game 3D Voxel:</strong> Tumpuk Wabul dan Wabul Run menggunakan Three.js ortografik beresolusi pixel untuk rehat jeda belajar, menampilkan rekor pribadi dan rekor pasangan tanpa memengaruhi XP maupun streak.</em>
</p>

---

## 3. Diagram Arsitektur & Alur Aplikasi

### 3.1 Arsitektur Sistem End-to-End

```mermaid
flowchart TB
    subgraph Client["Perangkat Pengguna (Browser & Standalone PWA)"]
        UI["Blade <x-px.*> + CSS Pixel + Turbo Drive 8.0.12"]
        Perm["Elemen Permanen Turbo (Mini-Timer & YouTube IFrame Player)"]
        Tools["Mesin /alat di Browser (pdf-lib, pdf.js + Worker, JSZip)"]
        Game3D["Mesin Game 3D Voxel (Three.js 0.180.0 Dynamic Import)"]
        SW["Service Worker /sw.js (Precache /offline + Handler Push)"]
    end

    subgraph Server["Backend Laravel 13 (PHP 8.3+)"]
        MW["Middleware (Auth, ForcePassword, Owner, SecurityHeaders, RateLimiter)"]
        Ctrl["Controllers + FormRequests (Validasi Ketat & Sanitasi)"]
        Pol["Policies (Isolasi 2 Akun, Kepemilikan, & Aturan is_private)"]
        Svc["Lapisan Service Domain"]
        Sched["Laravel Scheduler (pawgress:notify-due & prune-notifications)"]
    end

    subgraph Services["Kelompok Service Utama"]
        ProdSvc["TimerService + StatsService + StreakService + AgendaBuilder"]
        CollabSvc["MessageService + AlertService + SavingsGoalService + SavingsCalculator"]
        AiSvc["GeminiService + ContextBuilder + NoteTidyService"]
        PushSvc["PushNotifier + DueReminderService + NotificationDispatcher"]
        AdminSvc["BackupService + FactoryResetService + SavingsPdfController"]
    end

    subgraph StorageExt["Penyimpanan & Layanan Eksternal"]
        DB[("SQLite (WAL Mode, busy_timeout 5000ms)")]
        Backups[("Arsip Backup SQLite (storage/backups, Rotasi 5 File)")]
        Gemini["Google Gemini API (HTTPS Backend-Only)"]
        PushEP["Layanan Web Push Browser (FCM, Mozilla, Apple, WNS)"]
    end

    UI <-->|"HTML / JSON + CSRF"| MW
    Perm <-->|"Sinkronisasi State Sesi"| MW
    Tools -.->|"100% Lokal di Memori Perangkat (Tanpa Jaringan)"| Tools
    Game3D -->|"POST /game/scores"| MW
    SW <-->|"Fallback Navigasi GET /offline"| MW

    MW --> Ctrl --> Pol --> Svc
    Sched -->|"Setiap Menit"| PushSvc
    Svc --> ProdSvc & CollabSvc & AiSvc & PushSvc & AdminSvc

    ProdSvc & CollabSvc & AdminSvc --> DB
    AdminSvc -->|"WAL Checkpoint + Salin"| Backups
    AiSvc -->|"Konteks Non-Privat & Tanpa Celengan"| Gemini
    PushSvc -->|"Payload Terenkripsi VAPID (RFC 8291)"| PushEP
    PushEP -->|"Event push"| SW
```

### 3.2 Alur Produktivitas, Timer Fokus, Gamifikasi, & Isolasi Skor

```mermaid
flowchart LR
    Plan["Rencana Harian (Tugas, Jadwal Rutin, Agenda Berdua)"] --> Focus["Mulai Sesi Timer Fokus (25/5, 50/10, atau Kustom)"]
    Focus --> Phase{"Fase Selesai?"}

    Phase -->|"Fase Fokus Selesai"| Calc["StatsService & StreakService (Zona Asia/Jakarta)"]
    Phase -->|"Masuk Fase Jeda"| BreakAct["Rehat Jeda: Main Bentar (Game 3D) atau Musik YouTube"]
    BreakAct -->|"Toast: Jeda habis, balik fokus"| Focus

    Calc --> XP["Tambah Menit Fokus + Hitung XP & Level (250 XP/Level)"]
    Calc --> Streak["Evaluasi Streak Harian WIB (Bonus XP saat Streak >= 3 Hari)"]
    TaskDone["Centang Tugas Selesai (Efek Koin Web Audio)"] --> Calc

    XP & Streak --> Board["Papan Progres Berdua & Ringkasan Beranda"]
    Focus -->|"Akhir Sesi"| Note["Simpan Catatan Belajar per Mata Pelajaran"]
    Note -->|"Aksi Eksplisit Pemilik"| Tidy["Wabul Rapihin / Ringkas (Simpan Maks. 5 Versi di study_note_versions)"]

    subgraph Isolated["Terisolasi Penuh dari XP, Level, & Streak"]
        GScore["Skor Tumpuk Wabul & Wabul Run"]
        SaveGoal["Setoran & Target Celengan"]
        DocTool["Pemrosesan Berkas /alat"]
    end
```

### 3.3 Alur Notifikasi Web Push (VAPID) & Scheduler Cron

```mermaid
sequenceDiagram
    autonumber
    actor Partner as Akun Pasangan
    participant Cron as Cron 1 Menit (notify-due)
    participant App as AlertService / MessageService / DueReminderService
    participant Disp as NotificationDispatcher
    participant DB as SQLite (settings, subscriptions, logs)
    participant WebPush as WebPushTransport (VAPID)
    participant SW as Service Worker (/sw.js)
    actor User as Perangkat Penerima

    alt Pemicu Instan (Alert atau Pesan Baru)
        Partner->>App: Kirim Alert / Pesan
        App->>DB: Simpan baris messages
        App-->>Partner: Respons HTTP cepat (tanpa menunggu push)
        App->>Disp: Jalankan afterResponse (PushNotifier)
    else Pemicu Terjadwal (Deadline, Timer Tertinggal, Agenda)
        Cron->>App: Evaluasi jendela waktu WIB (DueReminderService)
        App->>Disp: Kirim kandidat jatuh tempo + dedupe_key
    end

    Disp->>DB: Cek sakelar jenis, QuietHours WIB, & hide_preview
    alt Jenis Mati atau Sedang Jam Tenang
        Disp->>DB: Catat status skipped_disabled / skipped_quiet (tanpa isi pesan)
    else Diizinkan & Belum Pernah Dikirim
        Disp->>DB: Kunci unik (user_id, type, dedupe_key) di notification_logs
        Disp->>DB: Ambil maks. 10 push_subscriptions milik penerima
        loop Setiap perangkat terdaftar
            Disp->>WebPush: Enkripsi payload (teks dipotong <= 120 kar atau generik)
            WebPush-->>Disp: PushResult (201 Sent / 404-410 Expired / Error)
            alt Respons 404 atau 410
                Disp->>DB: Hapus langganan kedaluwarsa otomatis
            end
        end
        WebPush->>SW: Push terenkripsi tiba di browser/OS
        SW->>User: Wajib showNotification (ikon Wabul + badge monokrom)
        User->>SW: Ketuk notifikasi
        SW->>User: Validasi safeNotificationUrl (hanya jalur internal) & buka/fokus tab
    end
```

### 3.4 Skema Relasi Basis Data (ERD)

```mermaid
erDiagram
    USERS ||--o{ TASKS : owns
    USERS ||--o{ SCHEDULES : owns
    USERS ||--o{ EVENTS : creates
    USERS ||--o{ FOCUS_SESSIONS : runs
    USERS ||--o{ STUDY_NOTES : writes
    USERS ||--o{ DAILY_STATS : accumulates
    USERS ||--|| STREAKS : maintains
    USERS ||--o{ MESSAGES : "sends / receives"
    USERS ||--o{ GEMINI_MESSAGES : chats
    USERS ||--o{ MUSIC_TRACKS : curates
    USERS ||--o{ GAME_SCORES : records
    USERS ||--o{ SAVINGS_GOALS : creates
    USERS ||--o{ PUSH_SUBSCRIPTIONS : registers
    USERS ||--|| NOTIFICATION_SETTINGS : configures
    USERS ||--o{ NOTIFICATION_LOGS : tracks

    TASKS ||--o{ FOCUS_SESSIONS : "linked (optional)"
    TASKS ||--o{ MESSAGES : "alert task_id (optional)"
    STUDY_NOTES ||--o{ STUDY_NOTE_VERSIONS : "keeps last 5"

    SAVINGS_GOALS ||--o{ SAVINGS_ITEMS : contains
    SAVINGS_GOALS ||--o{ SAVINGS_CONTRIBUTIONS : collects
    SAVINGS_GOALS ||--o{ SAVINGS_ACTIVITY_LOGS : audits
    SAVINGS_GOALS ||--o| EVENTS : "syncs shared agenda"
    SAVINGS_ITEMS ||--|{ SAVINGS_ITEM_SHARES : "splits 100%"
    USERS ||--o{ SAVINGS_ITEM_SHARES : bears
    USERS ||--o{ SAVINGS_CONTRIBUTIONS : "contributes / records"

    USERS {
        int id PK
        string name
        string username UK
        boolean is_owner
        boolean must_change_password
        boolean sound_enabled
        string avatar_path
    }
    EVENTS {
        int id PK
        int user_id FK
        int savings_goal_id FK
        string title
        date date
        boolean is_shared
        boolean is_private
        int lock_version
    }
    MESSAGES {
        int id PK
        int sender_id FK
        int receiver_id FK
        string kind "message | alert"
        string alert_type "encourage | remind"
        timestamp shown_at
        string reply_code
    }
    SAVINGS_GOALS {
        int id PK
        int created_by FK
        string title
        string category
        bigint manual_target_amount
        string status "active | achieved | archived"
        int lock_version
    }
    NOTIFICATION_LOGS {
        int id PK
        int user_id FK
        string type
        string dedupe_key
        string status
    }
```

---

## 4. Rincian Modul per Fase (Fase 1 – Fase 6)

### Fase 1 & 2 — Fondasi Produktivitas, AI, Musik, & Reset Data
- **Autentikasi, Profil, & Avatar (`/login`, `/profile`):** Login menggunakan `username` + password dengan pembatas percobaan login, alur wajib ganti password pertama kali (`/change-password`), pengaturan bunyi efek Web Audio, dan unggah foto avatar yang divalidasi ukuran/tipenya.
- **Manajemen Tugas (`/tasks`):** Pengelompokan otomatis (`Lewat deadline`, `Hari ini`, `Mendatang`, `Tanpa deadline`, `Selesai`), prioritas (`Rendah`, `Normal`, `Tinggi`), filter pemilik (`Semua`, `Milikku`, `Pasangan`), centang selesai instan tanpa muat ulang penuh, dan opsi `Privat`.
- **Jadwal Mingguan & Agenda (`/schedules`):** Tab jadwal rutin Senin–Minggu (`kuliah`, `mengajar`, `belajar`, `lainnya`) dan tab agenda gabungan (`3 hari`, `7 hari`, atau `Semua` agenda mendatang) yang menyatukan jadwal harian, agenda bertanggal, dan deadline tugas dalam zona `Asia/Jakarta`.
- **Timer Fokus (`/timer`):** Preset `25/5`, `50/10`, atau durasi kustom (`5–120` menit fokus, `1–30` menit jeda). Sesi dikalkulasi dari selisih waktu server (`phase_ends_at`) sehingga akurat walau tab sempat tertutup, dilengkapi mini-timer mengambang yang bisa digeser (*draggable*) di seluruh halaman.
- **Catatan Belajar & Wabul Rapihin (`/notes`):** Pencatatan materi per mata pelajaran dengan bilah penguasaan `0–100%`, filter mata pelajaran, serta modal **Wabul Rapihin** (`Rapihin` atau `Ringkas` maks. `8.000` karakter, perbandingan tab *Asli* vs *Hasil Wabul*, simpan maks. 5 versi terakhir di `study_note_versions`, dan tombol *Kembalikan versi sebelumnya*).
- **Tanya Wabul (`/wabul`):** Chatbot belajar berbasis Google Gemini API dari backend (kunci API tidak pernah dikirim ke browser), memakai ringkasan aktivitas non-privat 14 hari terakhir, tombol **Analisis mingguan**, dan batas pemakaian harian bersama.
- **Musik YouTube (`/music`):** Daftar lagu/playlist YouTube pribadi (`youtube.com/watch`, `youtu.be`, parameter `list`) dengan mini-player YouTube IFrame API permanen (`data-turbo-permanent`) yang dapat digeser/dilipat dan tidak terputus saat berpindah menu. *(Batasan perangkat: di HP musik sering berhenti saat layar mati atau tab di-background.)*
- **Factory Reset & Backup (`/factory-reset`):** Khusus akun `is_owner`, memerlukan PIN reset (dicocokkan terhadap `OWNER_RESET_PIN_HASH`), password akun pemilik, dan kata konfirmasi `RESET`, didahului backup otomatis SQLite (`PRAGMA wal_checkpoint(TRUNCATE)`).

### Fase 3 — Standar Mobile, Agenda Berdua, Alert Pasangan, & Mini Game 3D
- **Agenda Berdua (`events.is_shared`):** Dapat dilihat dan diedit oleh kedua akun, otomatis non-privat, memakai optimistic locking `lock_version` (menolak simpan tumpang tindih dengan HTTP `409` dan tombol *Muat ulang*), serta memeriksa bentrok jadwal pada kedua akun tanpa pernah membocorkan judul item privat pasangan.
- **Alert Pasangan (`/alerts`):** Pesan perhatian khusus (*Semangat* atau *Ingetin* dengan tautan opsional ke tugas non-privat milik pasangan, dibatasi `5/jam`). Ditampilkan satu kali sebagai dialog overlay berfokus penuh saat pasangan membuka aplikasi, **ditahan otomatis bila pasangan sedang berada di fase fokus timer** (baru muncul saat masuk fase jeda atau sesi selesai), mendukung balasan cepat satu klik, dan terpisah penuh dari percakapan Pesan biasa.
- **Mini Game 3D Voxel (`/game`):**
  1. **Tumpuk Wabul (`/game/tumpuk-wabul`):** Permainan menumpuk balok isometrik bergantian sumbu X/Z; selisih `<= 4%` dihitung sempurna, `3` sempurna beruntun melebarkan balok kembali, dengan maskot Wabul voxel 16×16 di puncak menara (`0–500` lantai).
  2. **Wabul Run (`/game/wabul-run`):** Endless runner tiga jalur dengan generator rintangan & koin PRNG ber-seed yang selalu menyisakan jalur aman, kontrol satu jempol (*swipe*/tombol) maupun keyboard (`0–5000` lantai).
  - *Isolasi penuh:* Keduanya memuat `three@0.180.0` secara dinamis hanya di halaman game, membersihkan seluruh resource WebGL pada `turbo:before-cache`, terintegrasi dengan pengingat akhir jeda timer, dan **tidak pernah mengubah XP, level, streak, maupun `daily_stats`**.

### Fase 4 — Celengan (Tabungan Berdua) & Laporan PDF
- **Bilangan Bulat Rupiah Murni:** Semua nominal disimpan sebagai `unsignedBigInteger` (`0` s/d `9.999.999.999`, tanpa `float`/desimal di DB, PHP, maupun JS) melalui helper `App\Support\Money` dan komponen `<x-px.money-input>`.
- **Mesin Hitung Murni (`SavingsCalculator`):** Menghitung porsi penanggung (`Kamu`, `Pasangan`, `Berdua 50:50`, atau persen kustom dengan aturan `floor(nominal × persen / 100)` dan sisa rupiah diberikan ke ID pengguna terkecil), target otomatis dari rincian keperluan atau target manual, progres, kelebihan, serta saran **Perlu setor** mingguan (`<= 8` minggu) atau bulanan (`> 8` minggu).
- **Setoran, Status Otomatis, & Milestone:** Kedua pengguna dapat mencatat setoran untuk siapa saja (merekam penyetor sekaligus pencatat), memicu perubahan status otomatis `Aktif` ↔ `Tercapai`, menampilkan toast milestone Wabul saat melewati `25%`, `50%`, `75%`, atau `100%`, serta merekam seluruh perubahan sebelum/sesudah di `savings_activity_logs` dengan dukungan soft-delete & tombol **Pulihkan**.
- **4 Diagram SVG Murni & Sinkronisasi Agenda:** Diagram progres total bertumpuk, progres per orang, rincian porsi keperluan, dan grafik tangga kumulatif setoran digambar dengan SVG `crispEdges` (`viewBox` lebar `320`) disertai alternatif teks aksesibel. Pengisian tanggal kegiatan target otomatis menyinkronkan satu **Agenda Berdua** berlabel `Celengan`.
- **Ekspor PDF On-Demand (`GET /celengan/{goal}/export.pdf`):** Merender laporan A4 potret rapi melalui `barryvdh/laravel-dompdf` (`isRemoteEnabled=false`, font `DejaVu Sans`, dibatasi `10/menit/pengguna`) dan langsung mengalirkannya sebagai unduhan tanpa meninggalkan file PDF di server.

### Fase 5 & 5b — Alat Dokumen & Gambar 100% di Browser (`/alat`)
Tujuh perkakas berkas yang berjalan sepenuhnya di sisi klien menggunakan pustaka vendor lokal (`pdf-lib`, `pdf.js` + worker same-origin, dan `JSZip`) dengan verifikasi checksum SHA-256 otomatis:

| Alat | Kemampuan Utama |
|---|---|
| **Gabung PDF** (`/alat/gabung-pdf`) | Menggabungkan banyak PDF sesuai urutan (tombol Naik/Turun/Hapus & *drag-and-drop* di desktop), melewati PDF berpassword tanpa menggagalkan berkas lain. |
| **Gambar ke PDF** (`/alat/gambar-ke-pdf`) | Mengubah hingga 40 gambar (`JPG/PNG/WebP`) atau tangkapan kamera langsung menjadi PDF (`A4`, `Letter`, atau `Sesuai gambar`), lengkap dengan pembaca orientasi EXIF JPEG murni agar foto kamera HP tidak miring. |
| **Pisah PDF** (`/alat/pisah-pdf`) | Memecah PDF per rentang halaman (`1-3, 5, 8-10`), setiap `N` halaman, atau satu berkas per halaman dengan pratinjau langsung; hasil jamak dikemas ke ZIP (`STORE`). |
| **Atur Halaman** (`/alat/atur-halaman`) | Kisi thumbnail `pdf.js` hemat memori (*lazy IntersectionObserver*, maks. 2 render serentak): pilih, putar `90°`, hapus, geser urutan, *undo* `>= 20` langkah, lalu simpan seluruhnya atau ekstrak halaman terpilih. |
| **PDF ke Gambar** (`/alat/pdf-ke-gambar`) | Merender semua halaman, rentang, atau pilihan manual ke `JPG`/`PNG` pada ketajaman `1x`/`2x`/`3x` dengan penurunan skala otomatis bila kanvas melebihi `16 MP`. |
| **Alat Gambar** (`/alat/gambar`) | Kompres kualitas, kecilkan dimensi (preset lebar maksimal atau persentase, tidak pernah memperbesar), dan konversi format `JPG/PNG/WebP` sekaligus menghapus metadata EXIF lokasi/kamera. |
| **Kompres Dokumen** (`/alat/kompres-dokumen`) | Mengecilkan `PDF`, `PPTX`, `DOCX`, dan `XLSX` (maks. 10 berkas) memakai 3 tingkat (**Seimbang**, **Hemat**, **Sangat hemat**) atau **Target Ukuran MB** (tangga otomatis maks. 4 percobaan). Menyediakan mode bawaan *Hemat gambar* (teks PDF tetap utuh) dan mode opsional *Jadikan gambar*, proteksi *zip bomb* Office (`<= 1.000` entri, `<= 500 MB`, anti-*path traversal*), serta **verifikasi wajib** sebelum hasil `<nama>-kecil.<ekstensi>` boleh diunduh. |

> **Keterbatasan `/alat`:** Penanda (*bookmark*), tautan internal, dan formulir PDF tidak ikut terbawa saat menyusun ulang halaman; konversi Word/Excel/PowerPoint ke PDF tidak tersedia di browser; format Office lawas berbasis OLE (`.doc/.ppt/.xls`), berkas bermakro (`.docm/.pptm/.xlsm`), dokumen terenkripsi, serta video/audio di dalam slide ditolak atau dilewati dengan pesan jelas.

### Fase 6 — Aplikasi Terpasang (PWA) & Notifikasi Web Push
- **PWA Mandiri & Halaman `/offline`:** Manifest di `/manifest.webmanifest` (ikon `192`, `512`, `maskable 512`, dan *shortcuts* langsung ke Timer, Tugas, dan Pesan), deteksi platform untuk `<x-px.install-card>` (prompt native di Android/Desktop, panduan 3 langkah Safari di iOS), serta `/sw.js` yang hanya mem-precache `/offline` dan tidak pernah meng-cache halaman berdata pengguna.
- **Pengiriman Web Push VAPID (`/notifikasi`):**
  - **Alert Pasangan & Pesan Baru:** Dikirim `afterResponse` agar respons pengirim tetap cepat; isi push alert tidak pernah memuat judul tugas yang tertaut.
  - **Pengingat Deadline Tugas:** Tiga slot opsional dalam jendela 30 menit WIB — malam sebelumnya (`19.00`), `2 jam sebelum` (khusus deadline berjam), dan pagi hari-H (`07.30`), dengan kunci anti-dobel berbasis epoch deadline sehingga pengubahan deadline otomatis menjadwalkan pengingat baru.
  - **Timer Fokus:** Mengirim `Fokus selesai` atau `Jeda habis` hanya bila `phase_ends_at` telah lewat antara `20 detik` s/d `15 menit` tanpa dilanjutkan oleh tab terbuka (mencegah bunyi ganda saat pengguna sedang menatap layar timer).
  - **Agenda:** Opsional `30 menit` sebelum agenda berjam dimulai (agenda berdua dikirim ke kedua pengguna sesuai preferensi masing-masing; agenda tertaut Celengan dikecualikan).
  - **Jam Tenang & Layar Kunci:** Rentang jam tenang WIB (mendukung lintas tengah malam, bawaan `22.00–06.00`) menahan pengiriman push tanpa mengganggu antrean inbox/overlay di aplikasi; opsi `hide_preview` mengganti seluruh isi notifikasi dengan teks generik aman.
  - **Pemantau Kesehatan Cron:** Halaman `/notifikasi` menampilkan waktu terakhir `pawgress:notify-due` berjalan dan memunculkan peringatan otomatis bila cron berhenti lebih dari `10 menit`.

---

## 5. Keamanan, Privasi, & Ketahanan Data

| Lapisan | Implementasi di Pawgress |
|---|---|
| **Autentikasi & Sesi** | Tanpa registrasi publik; cookie sesi `HttpOnly` + `SameSite=Lax`; regenerasi ID sesi saat login; rate limit pada login, aksi AI, pengiriman alert, pembuatan PDF, langganan push, dan Factory Reset. |
| **Header Keamanan HTTP** | `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, dan `Permissions-Policy: camera=(), microphone=(), geolocation=()`. |
| **Otorisasi & `is_private`** | Seluruh model dilindungi Laravel `Policy` dan query scope `visibleTo()`. Item privat pengguna A tidak dapat dilihat, diedit, ditautkan ke alert, atau dibocorkan lewat cek bentrok agenda oleh pengguna B. |
| **Pencegahan Saling Timpa** | Agenda berdua, target Celengan, keperluan, dan setoran memakai `lock_version` dalam transaksi database; konflik pembaruan serentak mengembalikan HTTP `409` tanpa menimpa perubahan pasangan. |
| **Isolasi AI & Keuangan** | Kunci `GEMINI_API_KEY` dan `VAPID_PRIVATE_KEY` hanya dibaca di server dari `.env`. Data **Celengan (`savings_*`)** dijamin oleh test otomatis tidak pernah masuk ke `ContextBuilder` Gemini maupun payload Web Push. |
| **Zero-Upload pada `/alat`** | Seluruh route `/alat*` diverifikasi oleh PHPUnit hanya menerima metode `GET`. Validasi berkas memakai *magic bytes* asli (bukan sekadar ekstensi), tanpa pengiriman nama atau isi berkas ke jaringan maupun penyimpanan browser. |
| **Anti-SSRF Web Push** | Endpoint langganan push wajib `https://`, menolak IP lokal/privat dan `localhost`, wajib cocok dengan daftar akhiran domain push service resmi di `config/pawgress.php`, memvalidasi kunci `p256dh`/`auth` base64url, dan dibatasi maks. `10` perangkat per akun. |
| **Log Tanpa Konten Sensitif** | Tabel `notification_logs` hanya mencatat jenis, `dedupe_key`, status pengiriman, dan kode galat — tidak pernah menyimpan judul tugas, isi pesan, maupun isi alert. |

---

## 6. Stack Teknis & Struktur Direktori

### Stack Teknis
- **Backend:** PHP `8.3+`, Laravel `13.x`, Eloquent ORM, FormRequest, Policy, Service Layer
- **Database:** SQLite dengan `journal_mode=WAL`, `busy_timeout=5000`, `synchronous=NORMAL`
- **Frontend:** Laravel Blade (`<x-px.*>`), Bootstrap `5.3.3` CDN (*grid & utilities only*), Vanilla CSS & JS, `@hotwired/turbo@8.0.12` CDN, Google Fonts (`Press Start 2P` & `VT323`)
- **Pustaka Khusus:**
  - `barryvdh/laravel-dompdf` (`^3.1.2`) — ekspor PDF A4 Celengan di server secara on-demand
  - `minishlink/web-push` (`^11.0`, terpasang `v11.0.1`) — enkripsi payload Web Push RFC 8291 & VAPID
  - `three@0.180.0` ESM CDN — hanya dimuat dinamis pada halaman `/game/*`
  - `pdf-lib@1.17.1`, `pdfjs-dist@3.11.174`, `jszip@3.10.1` — di-host lokal di `public/assets/vendor/` dengan verifikasi SHA-256

### Peta Direktori Utama
```text
pawgress/
├── app/
│   ├── Console/Commands/        # Perintah CLI (demo, backup, recalc-stats, vapid, notify-due, prune)
│   ├── Http/
│   │   ├── Controllers/         # Controller tipis per modul (Dashboard, Task, Timer, Savings, Push, dll.)
│   │   ├── Middleware/          # EnsureOwner, EnsurePasswordChanged, SecurityHeaders
│   │   └── Requests/            # FormRequest validasi input per aksi
│   ├── Models/                  # Model Eloquent Fase 1–6
│   ├── Policies/                # Aturan akses dua akun & perlindungan item privat
│   ├── Services/
│   │   ├── Ai/                  # GeminiService, ContextBuilder, NoteTidyService, NoteTidyPrompts
│   │   ├── Notifications/       # NotificationDispatcher, PushNotifier, DueReminderService, QuietHours, dll.
│   │   ├── Savings/             # SavingsCalculator (murni), SavingsGoalService, GoalAgendaSync, ActivityLogger
│   │   └── ...                  # TimerService, StatsService, StreakService, AgendaBuilder, AlertService, dll.
│   └── Support/                 # Helper waktu jkt() & parser/formatter rupiah bulat App\Support\Money
├── config/
│   └── pawgress.php             # Konfigurasi kuota AI, daftar game, batas Celengan, & host/TTL Web Push
├── database/
│   ├── migrations/              # Migrasi inkremental Fase 1–6 (kompatibel data live)
│   └── seeders/                 # InitialUsersSeeder & DemoDataSeeder (data portofolio lengkap)
├── docs/                        # PRD, panduan desain Fase 1–6, DEPLOY.md, audit mobile, checksum vendor, & screenshot
├── public/
│   ├── assets/
│   │   ├── brand/               # Logo SVG/PNG, favicon, ikon PWA maskable, badge notifikasi, 5 ekspresi Wabul
│   │   ├── css/pawgress.css     # Seluruh aturan tema pixel, variabel tumpukan bawah, & responsivitas mobile
│   │   ├── icons/               # Ikon pixel SVG kustom
│   │   ├── js/
│   │   │   ├── games/           # Aturan murni & renderer Three.js untuk Tumpuk Wabul dan Wabul Run
│   │   │   ├── pwa/             # register.js, platform.js, install.js, push.js, & sw-core.js
│   │   │   └── tools/           # Mesin pemroses PDF/Gambar/Office di browser (core/ murni + UI halaman)
│   │   └── vendor/              # Dist resmi pdf-lib, pdf.js (+ worker), & JSZip beserta berkas lisensi
│   ├── manifest.webmanifest     # Web App Manifest PWA di akar situs
│   └── sw.js                    # Service Worker (offline fallback navigasi + Web Push & notificationclick)
├── resources/views/
│   ├── components/px/           # Sistem komponen UI pixel (<x-px.card>, <x-px.wabul>, <x-px.money-input>, dll.)
│   ├── layouts/                 # Layout utama, guest, navigasi bawah/sidebar, mini-timer, mini-player, overlay alert
│   ├── pages/                   # Tampilan halaman seluruh modul + halaman /offline mandiri
│   └── pdf/                     # Template laporan A4 Celengan untuk Dompdf
└── tests/
    ├── Feature/                 # Pengujian fitur end-to-end Laravel (privasi, timer, celengan, alat, PWA/push)
    ├── Unit/                    # Unit test PHP murni (Money, SavingsCalculator, QuietHours, aturan game, dll.)
    └── js/                      # Unit test Node.js (node --test) untuk modul core /alat dan logika PWA/SW
```

---

## 7. Instalasi Lokal & Akun Demo Portofolio

### Prasyarat Lokal
- **PHP `8.3+`** dengan ekstensi `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `curl`, `gd`, `dom`, `xml`, `fileinfo`
- **Composer `2.x`**
- *(Opsional, hanya untuk menjalankan test unit JS lokal)* **Node.js `20+`** — tidak dibutuhkan untuk build maupun di server produksi

### Langkah Menjalankan dari Nol

1. **Pasang dependensi Composer:**
   ```bash
   composer install
   ```
2. **Salin konfigurasi environment & buat kunci aplikasi:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   *(Di Windows PowerShell: `Copy-Item .env.example .env`)*
3. **Siapkan berkas SQLite dan jalankan migrasi:**
   ```bash
   php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
   php artisan migrate
   ```
4. **Pilih cara mengisi akun:**
   - **Opsi A — Data Demo Portofolio Lengkap (Disarankan untuk mencoba semua fitur):**
     Mengisi dua akun contoh (`demo_owner` / *Raka Pratama* dan `demo_partner` / *Dina Lestari*) lengkap dengan tugas, jadwal, agenda berdua, riwayat fokus, catatan belajar, percakapan RPG, riwayat Tanya Wabul, daftar musik, skor game 3D, target Celengan Yogyakarta, dan perangkat contoh:
     ```bash
     php artisan pawgress:demo --fresh
     ```
     *Catat password acak sementara yang dicetak satu kali di terminal (perintah ini otomatis menolak berjalan bila `APP_ENV=production`).*
   - **Opsi B — Akun Pribadi Awal:**
     Isi variabel `SEED_OWNER_*` dan `SEED_PARTNER_*` di `.env`, lalu jalankan:
     ```bash
     php artisan db:seed
     ```
5. **(Opsional) Aktifkan PIN Factory Reset, Gemini AI, & Web Push VAPID di `.env`:**
   ```bash
   # Buat hash PIN untuk fitur Factory Reset lalu tempel ke OWNER_RESET_PIN_HASH
   php artisan pawgress:make-pin-hash

   # Buat pasangan kunci VAPID untuk Web Push lalu tempel VAPID_PUBLIC_KEY, VAPID_PRIVATE_KEY, & VAPID_SUBJECT ke .env
   php artisan pawgress:make-vapid-keys
   ```
   Untuk fitur **Tanya Wabul** & **Wabul Rapihin**, isi `GEMINI_API_KEY` dan `GEMINI_MODEL` (misalnya `gemini-2.5-flash`) di `.env`.
6. **Jalankan server lokal:**
   ```bash
   php artisan serve
   ```
   Buka `http://127.0.0.1:8000` di browser. Saat `APP_ENV=local`, katalog komponen UI pixel juga dapat ditinjau di `/styleguide`.

---

## 8. Referensi Perintah Artisan

| Perintah | Kegunaan |
|---|---|
| `php artisan pawgress:demo [--fresh]` | Mengisi dua akun demo beserta data contoh lintas Fase 1–6 (otomatis diblokir di `production`). |
| `php artisan pawgress:make-pin-hash` | Membaca PIN secara interaktif lalu mencetak hash bcrypt untuk variabel `OWNER_RESET_PIN_HASH` di `.env`. |
| `php artisan pawgress:make-vapid-keys` | Menghasilkan pasangan kunci publik/privat VAPID di konsol tanpa menulis berkas maupun log. |
| `php artisan pawgress:notify-due [--dry-run]` | Memeriksa pengingat jatuh tempo (deadline tugas, timer tertinggal, agenda 30 menit sebelumnya). Dijadwalkan tiap menit lewat cron. |
| `php artisan pawgress:prune-notifications` | Menghapus baris `notification_logs` yang berusia lebih dari 30 hari (dijadwalkan harian). |
| `php artisan pawgress:recalc-stats` | Menghitung ulang `daily_stats`, XP, level, dan `streaks` dari riwayat sesi fokus & penyelesaian tugas. |
| `php artisan pawgress:backup` | Melakukan `wal_checkpoint` SQLite lalu menyalin arsip cadangan ke `storage/backups/` (rotasi 5 arsip terbaru). |

---

## 9. Pengujian Otomatis & Deploy Produksi

### Menjalankan Suite Pengujian
Pawgress memiliki **211 test PHPUnit** (`2.970+` assertions) dan **67 test unit JavaScript murni** yang memverifikasi aturan privasi, timer, streak, perhitungan rupiah bulat Celengan, checksum vendor, keamanan route `/alat`, aturan permainan 3D, serta logika Web Push & Service Worker:

```bash
# 1. Jalankan seluruh Feature & Unit Test Laravel/PHPUnit
php artisan test

# 2. Jalankan seluruh Unit Test JavaScript murni (tanpa npm install)
node --test tests/js/*.test.mjs tests/Unit/tumpuk-wabul-rules.test.cjs tests/Unit/wabul-run-rules.test.cjs
```

### Ringkasan Deploy ke cPanel (`pawgress.my.id`)
- Panduan produksi langkah demi langkah (struktur folder di luar `public_html`, konfigurasi `.env`, `MultiPHP` PHP 8.3, syarat ekstensi Dompdf & Web Push, pemantauan kuota **inode**, pembuatan kunci VAPID, serta pemasangan cron `* * * * *`) didokumentasikan lengkap di [`docs/DEPLOY.md`](docs/DEPLOY.md).
- Untuk notifikasi terjadwal dan backup database di cPanel, daftarkan cron scheduler Laravel setiap menit:
  ```cron
  * * * * * cd /path/ke/pawgress && /path/ke/php artisan schedule:run >> /dev/null 2>&1
  ```
  *(Catatan: Mengganti kunci VAPID di `.env` akan mengharuskan seluruh perangkat mengaktifkan ulang notifikasi. Di iPhone/iPad, Web Push membutuhkan iOS `16.4+` dan aplikasi wajib ditambahkan ke Layar Utama lewat Safari terlebih dahulu.)*

---

## 10. Aset Brand & Dokumentasi Teknis

### Indeks Dokumentasi di `docs/`
- [`docs/prd.md`](docs/prd.md), [`docs/prd-fase3.md`](docs/prd-fase3.md), [`docs/prd-fase4.md`](docs/prd-fase4.md), [`docs/prd-fase5.md`](docs/prd-fase5.md), [`docs/prd-fase5b.md`](docs/prd-fase5b.md), [`docs/prd-fase6.md`](docs/prd-fase6.md) — Spesifikasi kebutuhan produk tiap fase.
- [`docs/desain.md`](docs/desain.md), [`docs/desain-fase3.md`](docs/desain-fase3.md), [`docs/desain-fase4.md`](docs/desain-fase4.md), [`docs/desain-fase5.md`](docs/desain-fase5.md), [`docs/desain-fase5b.md`](docs/desain-fase5b.md), [`docs/desain-fase6.md`](docs/desain-fase6.md) — Sistem desain pixel, token warna, komponen `<x-px.*>`, wireframe, dan tabel microcopy Indonesia.
- [`docs/mobile-audit.md`](docs/mobile-audit.md) & [`docs/mobile-checklist.md`](docs/mobile-checklist.md) — Laporan audit responsivitas mobile (`360/390/412/768 px`) dan daftar periksa anti-regresi UI.
- [`docs/vendor.md`](docs/vendor.md) — Daftar versi, sumber, lisensi, dan checksum SHA-256 pustaka lokal `/alat`.
- [`docs/alat-uji-manual.md`](docs/alat-uji-manual.md) & [`docs/notifikasi-uji-manual.md`](docs/notifikasi-uji-manual.md) — Matriks skenario pengujian manual lintas perangkat.
- [`docs/DEPLOY.md`](docs/DEPLOY.md) — SOP deployment, rotasi backup SQLite, kunci VAPID, dan cron cPanel.

### Aset Brand di `public/assets/brand/`
- `logo-pawgress.svg`, `logo-pawgress.png`, `logo-pawgress-on-dark.png` — Logo utama (kepala Wabul + tipografi pixel PAWGRESS).
- `logo-icon.svg` — Ikon kepala Wabul untuk header mobile dan avatar bawaan.
- `favicon.svg`, `favicon.ico`, `favicon-16.png`, `favicon-32.png` — Favicon multi-resolusi.
- `apple-touch-icon.png`, `icon-192.png`, `icon-512.png`, `icon-maskable-512.png`, `badge-96.png` — Ikon layar utama, ikon PWA maskable, dan badge monokrom notifikasi Web Push.
- `wabul/wabul-{happy,excited,focus,sleepy,sad}.svg` & `wabul-moods.png` — Lima ekspresi maskot Wabul dalam grid pixel `16×16` (`shape-rendering="crispEdges"`).
- `build_brand_assets.py` — Skrip pembangkit ulang seluruh aset bitmap/SVG brand secara deterministik.

---

## 11. Catatan Keputusan Arsitektur

- **Penamaan folder dokumentasi:** Folder awal `pawgress-docs/` dipindahkan ke `docs/` agar selaras dengan acuan pada `AGENTS.md`, `docs/prd.md`, dan `docs/desain.md`.
- **Komponen Wabul (`<x-px.wabul>`):** Di `docs/desain.md` bagian 6 sempat tertulis `<x-wabul>`, namun sesuai konvensi `AGENTS.md` (`<x-px.*>`) dan instruksi Task 0, komponen ditempatkan di `resources/views/components/px/wabul.blade.php` sebagai `<x-px.wabul>`.
- **Bootstrap 5 CDN & Atribut `[hidden]`:** Hanya memuat `bootstrap-grid.min.css` dan `bootstrap-utilities.min.css` versi `5.3.3` agar aturan pixel (`pawgress.css`) bersih tanpa menimpa komponen UI bawaan Bootstrap; ditambahkan aturan eksplisit `[hidden] { display: none !important; }` di `pawgress.css` agar utilitas `.d-flex` Bootstrap tidak pernah menimpa elemen berstatus `hidden`.
- **Konfigurasi SQLite WAL & `busy_timeout`:** Diaktifkan melalui opsi koneksi `sqlite` pada `config/database.php` (`journal_mode=WAL`, `busy_timeout=5000`, `synchronous=NORMAL`).
- **Turbo Drive CDN:** Dipasang versi tetap `@hotwired/turbo@8.0.12` (bukan `@latest`) untuk menjaga konsistensi siklus hidup skrip lintas halaman.
- **Three.js CDN (khusus halaman game):** Memakai `https://cdn.jsdelivr.net/npm/three@0.180.0/build/three.module.min.js` (versi tetap, dimuat dinamis lewat `import()` hanya di `/game/tumpuk-wabul` dan `/game/wabul-run` tanpa import map dan tanpa npm/Vite).
- **Paket Composer `barryvdh/laravel-dompdf` (`^3.1.2`):** Ditambahkan pada Fase 4 (Task 22) untuk merender laporan Celengan ke PDF A4 (`DejaVu Sans`, tabel multi-halaman, nomor halaman) secara on-demand di sisi server tanpa headless browser dan tanpa menyimpan berkas PDF di disk (`isRemoteEnabled=false`, cache font di `storage/fonts`).
- **Paket Composer `minishlink/web-push` (`^11.0`, terpasang `v11.0.1`):** Satu-satunya paket Composer tambahan pada Fase 6 (Task 31) untuk enkripsi payload Web Push standar RFC 8291 dan autentikasi VAPID tanpa ketergantungan layanan berbayar pihak ketiga (membutuhkan ekstensi PHP `openssl`, `curl`, `mbstring`; `bcmath`/`gmp` opsional).
- **Password data demo portofolio:** `DemoDataSeeder` tidak menyimpan password literal di kode; setiap eksekusi `pawgress:demo` menghasilkan password sementara acak untuk kedua akun contoh, menampilkannya sekali di terminal, dan menolak berjalan di `production`.
- **Audit mode standalone PWA (Task 30):**
  1. *Manifest & ruang lingkup akar:* `public/assets/brand/site.webmanifest` dihapus dan dipindahkan ke `public/manifest.webmanifest` (`scope: "/"`, `start_url: "/?source=pwa"`, `display: "standalone"`) dengan `Cache-Control: no-cache` di `public/.htaccess` untuk `sw.js` dan `manifest.webmanifest`.
  2. *Halaman `/offline` bebas sesi:* Route `GET /offline` dijalankan di luar middleware cookie, sesi, dan CSRF sehingga respons yang di-precache service worker tidak pernah membawa header `Set-Cookie` atau token pengguna.
  3. *Navigasi kembali di dalam aplikasi:* Seluruh halaman dalam (`tasks/show`, `tasks/edit`, `schedules/edit`, `events/edit`, `notes/create`, `notes/show`, `notes/edit`, `savings/form`, `savings/show`, `alat/*`, `game/*`, `notifikasi`, `factory-reset`) memiliki tombol kembali eksplisit dengan ikon panah kiri (`arrow-left`), sementara halaman tingkat atas selalu memiliki header dan bilah navigasi bawah.
  4. *Area aman tablet/lanskap & pencegahan pull-to-refresh:* Pada lebar `>= 1024px` (termasuk iPad lanskap dalam mode standalone), `.px-sidebar` dan `.px-main` menghormati `env(safe-area-inset-top/right/bottom/left)`. Layar Timer Fokus dan Game 3D diberi `overscroll-behavior-y: contain` agar sapuan jari ke bawah tidak memicu muat ulang halaman secara tidak sengaja, serta tautan eksternal otomatis dibuka di browser luar (`target="_blank"`).
