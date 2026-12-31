# Desain Pawgress

Versi 1.2 · 4 Desember 2026 · Taruh di repo sebagai `docs/desain.md`. Aset logo, favicon, dan maskot ada di `public/assets/brand/` (lihat bagian 12).

Dokumen ini adalah satu-satunya acuan tampilan. Kalau ada keputusan visual yang belum tertulis di sini, ikuti prinsip di bagian 1 dan catat keputusannya di README bagian "Catatan keputusan".

## 1. Konsep dan prinsip

Pawgress adalah ruang belajar berdua yang terasa seperti game 16-bit: ungu malam, pink neon, dan seekor kucing lavender bernama **Wabul** yang menemani. Pengguna: Ilyasa dan pasangannya, dipakai tiap hari, terutama di HP.

Prinsip yang menentukan semua keputusan:

1. **Satu momen paling berani: layar timer.** Timer fokus adalah "layar game" dengan angka besar, bar HP segmen, dan Wabul yang bereaksi. Halaman lain dibuat tenang dan rapi supaya momen itu menonjol.
2. **Pixel di tepi, bersih di isi.** Efek pixel dipakai di border, tombol, ikon, maskot, timer, dan kotak dialog. Area yang banyak teks (catatan, jadwal, daftar tugas) memakai latar polos dan huruf yang nyaman dibaca.
3. **Struktur visual harus bermakna.** Border, bayangan keras, dan warna menunjukkan status (selesai, mendesak, privat), bukan hiasan. Penomoran hanya untuk urutan nyata (tahap timer, langkah form).
4. **Hangat dan suportif.** Teks positif, tidak menyalahkan, tidak ada kata "kalah" di leaderboard.
5. **Hindari tampilan templat:** tidak ada label kapital di atas setiap judul, tidak ada kartu identik dengan bayangan lembut, tidak ada gradasi dekoratif, tidak ada animasi masuk di setiap bagian.

## 2. Token desain

Taruh di `public/assets/css/pawgress.css` bagian atas. Semua warna dan ukuran di komponen harus memakai variabel ini, tidak ada hex yang ditulis ulang.

```css
:root {
  /* warna */
  --bg: #2b1b4a;          /* latar halaman */
  --bg-deep: #1a0f30;     /* outline, bayangan, latar input */
  --panel: #4a2c7a;       /* kartu */
  --panel-2: #3a2262;     /* header kartu, baris selang-seling */
  --pink: #ff6ec7;        /* aksi utama */
  --pink-hi: #ff8bd3;     /* hover aksi utama */
  --lav: #c9a7ff;         /* aksen kedua, bulu Wabul */
  --gold: #ffe66d;        /* streak, XP, fokus keyboard */
  --mint: #7af0c4;        /* selesai, sukses */
  --coral: #ff6b6b;       /* deadline, bahaya */
  --sky: #8be9fd;         /* info, air mata Wabul */
  --text: #fff5fb;
  --text-dim: #cbb8e8;

  /* bentuk */
  --ink: var(--bg-deep);
  --bw: 4px;                              /* tebal border */
  --shadow: 4px 4px 0 var(--ink);         /* bayangan keras */
  --shadow-sm: 2px 2px 0 var(--ink);

  /* ruang: kelipatan 4px */
  --s1: 4px; --s2: 8px; --s3: 12px; --s4: 16px; --s5: 24px; --s6: 32px; --s7: 48px;

  /* huruf */
  --font-display: "Press Start 2P", ui-monospace, monospace;
  --font-body: "VT323", ui-monospace, monospace;
}
```

Mode terang (opsional, setelah semua fitur selesai): latar `#ffd6f0`, kartu `#fff5fb`, teks dan border `#2b1b4a`. Jangan dikerjakan sebelum diminta.

Kontras yang sudah dicek: teks `--text` di atas `--bg` dan `--panel` lulus 4.5:1; teks gelap `--ink` di atas `--pink`, `--lav`, `--gold`, `--mint` lulus. Jangan menaruh teks `--pink` di atas `--panel` untuk teks kecil.

## 3. Tipografi

Muat lewat Google Fonts dengan fallback monospace, atau simpan lokal di `public/fonts/` bila ingin tanpa pihak ketiga:

```html
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&family=VT323&display=swap" rel="stylesheet">
```

| Peran | Font | Ukuran | Catatan |
|---|---|---|---|
| Judul halaman | Press Start 2P | 16px (mobile), 20px (desktop) | Sentence case, jangan semua kapital |
| Judul kartu | Press Start 2P | 12px | Maksimal 3 kata |
| Angka timer | Press Start 2P | 40px (mobile), 64px (desktop) | `font-variant-numeric: tabular-nums` tidak berlaku di font ini, jadi beri lebar tetap per digit |
| Label tombol, badge | Press Start 2P | 10px | Pendek, 1-2 kata |
| Isi, form, catatan | VT323 | 22px, line-height 1.3 | Panjang baris maksimal 70 karakter |
| Keterangan kecil | VT323 | 18px | Warna `--text-dim` |

Press Start 2P hanya untuk teks pendek. Jangan dipakai untuk paragraf.

## 4. Aturan pixel

- Tidak ada `border-radius`. Sudut selalu siku.
- Border `4px solid var(--ink)`. Bayangan keras `var(--shadow)`, tanpa blur.
- Ikon dan gambar: `image-rendering: pixelated`. Ukuran selalu kelipatan 16px (16, 32, 48, 64, 96) supaya tidak pecah.
- Tidak ada gradasi dan bayangan lembut. Pengecualian: lapisan scanline tipis di layar timer (bagian 9.4).
- Progress bar berbentuk segmen kotak, bukan bar halus.
- Latar polos (`--bg` atau `--panel`) untuk area baca panjang.

## 5. Komponen

Buat sebagai Blade component di `resources/views/components/px/` dengan nama `<x-px.button>`, `<x-px.card>`, dan seterusnya. Semua komponen harus bisa dipakai tanpa JavaScript, kecuali dialog (efek ketik) dan toast.

### 5.1 Tombol

```css
.px-btn {
  font: 10px/1 var(--font-display);
  min-height: 44px; padding: var(--s3) var(--s4);
  color: var(--ink); background: var(--pink);
  border: var(--bw) solid var(--ink); box-shadow: var(--shadow);
  cursor: pointer;
}
.px-btn:hover { background: var(--pink-hi); }
.px-btn:active { transform: translate(4px, 4px); box-shadow: none; }
.px-btn:focus-visible { outline: 4px solid var(--gold); outline-offset: 2px; }
.px-btn[disabled] { opacity: .5; cursor: not-allowed; }
.px-btn--lav { background: var(--lav); }
.px-btn--mint { background: var(--mint); }
.px-btn--danger { background: var(--coral); }
.px-btn--ghost { background: transparent; color: var(--text); box-shadow: none; border-color: var(--lav); }
```     

Satu tombol utama (pink) per layar. Aksi berbahaya selalu `--danger` dan butuh konfirmasi.

### 5.2 Kartu

```css
.px-card { background: var(--panel); border: var(--bw) solid var(--ink); box-shadow: var(--shadow); }
.px-card__head { background: var(--panel-2); padding: var(--s2) var(--s4); border-bottom: var(--bw) solid var(--ink);
                 font: 12px/1.4 var(--font-display); }
.px-card__body { padding: var(--s4); }
```

Tidak semua konten dibungkus kartu. Kartu dipakai untuk kelompok yang berdiri sendiri (tugas hari ini, jadwal, progres). Daftar panjang memakai baris biasa dengan garis pemisah.

### 5.3 Form

```css
.px-input, .px-select, .px-textarea {
  width: 100%; min-height: 44px; padding: var(--s2) var(--s3);
  font: 22px/1.3 var(--font-body); color: var(--text);
  background: var(--bg-deep); border: var(--bw) solid var(--lav);
}
.px-input:focus-visible { outline: 4px solid var(--gold); outline-offset: 2px; }
.px-input[aria-invalid="true"] { border-color: var(--coral); }
```

Label di atas input memakai VT323 20px (bukan Press Start). Pesan galat di bawah input, warna `--coral`, disertai ikon, menjelaskan cara memperbaiki.

### 5.4 Progress segmen

```css
.px-progress { height: 20px; background: var(--bg-deep); border: var(--bw) solid var(--ink); }
.px-progress > i { display: block; height: 100%; width: var(--value, 0%);
  background: repeating-linear-gradient(90deg, var(--pink) 0 12px, transparent 12px 16px); }
.px-progress--mint > i { background: repeating-linear-gradient(90deg, var(--mint) 0 12px, transparent 12px 16px); }
```

Dipakai untuk: sisa waktu timer, progres materi di catatan, XP menuju level berikutnya.

### 5.5 Badge status

Kotak kecil 10px Press Start, border 4px, dengan **ikon dan teks** (jangan hanya warna): selesai (mint, centang), mendesak (coral, tanda seru), privat (lavender, gembok), baru (gold, bintang).

### 5.6 Kotak dialog RPG (untuk pesan dan Wabul)

```css
.px-dialog { position: relative; display: flex; gap: var(--s4); padding: var(--s5) var(--s4) var(--s4);
  background: var(--bg-deep); border: var(--bw) solid var(--lav); box-shadow: 0 0 0 4px var(--ink), var(--shadow); }
.px-dialog__name { position: absolute; top: -16px; left: 16px; padding: 2px var(--s2);
  font: 10px/1.6 var(--font-display); color: var(--ink); background: var(--pink); border: var(--bw) solid var(--ink); }
.px-dialog__text { font: 22px/1.3 var(--font-body); }
.px-dialog__next { align-self: flex-end; animation: px-blink 1s steps(2) infinite; }
@keyframes px-blink { 50% { opacity: 0; } }
```

Isi: avatar 48px di kiri (foto profil pengirim atau Wabul), nama di label atas, teks di kanan. Pesan baru yang belum dibaca tampil dengan efek ketik (30 ms per huruf, ketuk untuk melewati) dan penanda segitiga berkedip. Riwayat lama tampil langsung tanpa efek. Jika `prefers-reduced-motion`, semua tampil langsung.

### 5.7 Modal konfirmasi

Kotak dengan border 4px, latar `--panel`, overlay `rgba(26, 15, 48, .8)`. Judul menyebut aksinya ("Hapus tugas ini?"), tombol memakai kata kerja yang sama ("Hapus tugas" dan "Batal"). Fokus masuk ke modal, `Esc` menutup.

### 5.8 Toast

Muncul di atas navigasi bawah, border 4px, ikon pixel, hilang setelah 4 detik, `role="status"`. Teks mengulang nama aksi ("Tugas disimpan", "Pesan terkirim").

### 5.9 Tab dan chip

Chip pilihan (preset timer, filter): kotak 4px, aktif = latar `--pink` dan teks `--ink`, tidak aktif = latar `--panel`. Tinggi minimal 44px.

## 6. Maskot Wabul

Kucing lavender dengan telinga pink. Dibuat dari grid 16x16. File siap pakai ada di `public/assets/brand/wabul/`. Bentuk dasar (referensi bila perlu digambar ulang):

```text
Legenda: . kosong  K outline #1a0f30  W bulu #c9a7ff  P pink #ff6ec7  G kuning #ffe66d  T air mata #8be9fd

................
..KK........KK..
.KPPK......KPPK.
.KPWWK....KWWPK.
.KWWWWKKKKWWWWK.
.KWWWWWWWWWWWWK.   <- baris 5-7: mata (diatur per ekspresi)
.KWWWWWWWWWWWWK.
.KWWWWWWWWWWWWK.
.KWPPWWWWWWPPWK.   <- pipi
.KWWWWWPPWWWWWK.   <- hidung
.KWWWWWWWWWWWWK.   <- baris 10-11: mulut (diatur per ekspresi)
.KWWWWWWWWWWWWK.
..KWWWWWWWWWWK..
...KKKKKKKKKK...
................
................
```

| Ekspresi | File | Kapan tampil |
|---|---|---|
| happy | `wabul-happy.svg` | Sudah aktif hari ini; tampilan bawaan; halaman login |
| excited | `wabul-excited.svg` | Streak 7 hari atau lebih, naik level, tugas selesai |
| focus | `wabul-focus.svg` | Layar timer saat fase fokus |
| sleepy | `wabul-sleepy.svg` | Belum aktif hari ini; layar timer saat jeda |
| sad | `wabul-sad.svg` | Streak putus; halaman galat; kondisi kosong yang serius |

Aturan pemakaian:

- Ukuran: 32, 48, 64, 96, atau 160 px (kelipatan 16). Dashboard 96, timer 160, dialog 48.
- Komponen `<x-wabul mood="happy" :size="96" />` menyisipkan SVG secara inline (bukan `<img>`) agar bisa dianimasikan dan diberi `role="img"` dengan `aria-label="Wabul sedang senang"`.
- Gerak: hanya di dashboard dan timer, naik-turun 4px dua langkah (`steps(2)`) tiap 1,2 detik. Mati bila `prefers-reduced-motion`.
- Wabul tidak berbicara lewat gelembung bebas. Ia selalu memakai kotak dialog (5.6).

## 7. Logo, favicon, dan ikon

Logo utama: kepala Wabul + tulisan "PAWGRESS" bergaya pixel pink dengan bayangan keras. Aturan:

- Pakai `logo-pawgress.svg` di header desktop (tinggi 32px), halaman login (lebar 280px), dan README.
- Di HP, header hanya menampilkan `logo-icon.svg` (kepala Wabul, 32px).
- Ruang kosong di sekeliling logo minimal setinggi kepala Wabul. Jangan diberi warna lain, diputar, atau diberi efek.
- Latar paling cocok `--bg` atau `--panel`. Di latar terang, pakai versi PNG `logo-pawgress.png` yang punya bayangan gelap sehingga tetap terbaca.

Tag di `<head>` (semua file ada di `public/assets/brand/`):

```html
<link rel="icon" href="/assets/brand/favicon.ico" sizes="48x48">
<link rel="icon" href="/assets/brand/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/brand/apple-touch-icon.png">
<link rel="manifest" href="/manifest.webmanifest">
<meta name="theme-color" content="#2b1b4a">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
```

Ikon antarmuka: set 16x16 dan 24x24 gaya pixel, satu warna per ikon, dibuat sebagai SVG `shape-rendering="crispEdges"` di `public/assets/icons/`. Daftar minimal: api (streak), bintang (XP), hati, koin, cakar, buku, jam, centang, silang, tanda seru, amplop, gembok, piala, rumah, kalender, catatan, pengaturan, plus, hapus. Nama berkas = nama ikon (`flame.svg`, dst.) dan dipanggil lewat `<x-px.icon name="flame" />`.

## 8. Layout dan navigasi

- **Mobile-first.** Titik patah: 480, 768, 1024 px. Target sentuh minimal 44x44 px.
- **HP:** header tipis (logo ikon, judul halaman, avatar) dan **navigasi bawah** dengan 5 item: Beranda, Tugas, Timer, Progres, Pesan. Item lain (Jadwal, Catatan, Profil) ada di menu "Lainnya" yang membuka daftar pixel. Navigasi bawah memakai `padding-bottom: env(safe-area-inset-bottom)`.
- **Laptop:** sidebar kiri 240px berisi logo penuh dan semua menu; konten maksimal 1100px.
- Badge angka kecil di item Pesan untuk pesan belum dibaca.
- Mini-timer melayang (sudut kanan bawah di desktop, di atas navigasi bawah di HP) muncul di semua halaman selama sesi aktif, dan bertahan antar halaman.

## 9. Halaman

Wireframe di bawah adalah tampilan HP. Di laptop, kartu disusun dua kolom.

### 9.1 Masuk

```text
+--------------------------------+
|        [logo-pawgress]         |
|           [Wabul 96]           |
|  +--------------------------+  |
|  | Username  [____________] |  |
|  | Password  [____________] |  |
|  | [ Masuk ]                |  |
|  +--------------------------+  |
+--------------------------------+
```

Tidak ada tautan daftar atau lupa password. Galat login: "Username atau password salah." (tidak menyebut mana yang salah).

### 9.2 Ganti password pertama kali

Kartu tunggal dengan dialog Wabul di atasnya: "Ganti password dulu ya sebelum mulai." Form: password baru, ulangi password. Setelah sukses, masuk ke dashboard.

### 9.3 Beranda (Hari ini)

```text
+--------------------------------+
| [av] Halo, Ilyasa!    [api 7]  |
+--------------------------------+
| [Wabul] "Ada 3 tugas hari ini. |
|          Mulai dari yang       |
|          deadline-nya dekat."  |
+--------------------------------+
| Tugas hari ini            [+]  |
|  [ ] Laporan algoritma  Tinggi |
|  [ ] Baca bab 4         Sedang |
+--------------------------------+
| Jadwal hari ini                |
|  09:00  Kuliah jaringan        |
|  15:00  Ngajar YABIKA          |
+--------------------------------+
| Minggu ini   [#####-----] 240m |
| Pasangan: [av]  api 5   180m   |
+--------------------------------+
```

Dialog Wabul dibuat dari data nyata (jumlah tugas, streak), bukan kalimat acak. Tombol utama pink: "Mulai fokus" (menuju timer).

### 9.4 Timer (momen paling berani)

```text
+--------------------------------+
|  Fokus  [ ] [ ] [ ] [ ]        |  <- 4 siklus (ikon hati terisi)
|                                |
|          [Wabul 160]           |
|                                |
|          24 : 59               |  <- 64px, ada scanline tipis
|   [#########-----------]       |  <- bar sisa waktu
|                                |
|  Tugas:  [Laporan algo      v] |
|  Mapel:  [Algoritma         v] |
|  [ Jeda ]  [ Berhenti ]        |
+--------------------------------+
|  Preset: [25/5] [50/10] [Atur] |  <- hanya tampil sebelum mulai
+--------------------------------+
```

- Latar layar timer `--bg-deep` dengan bingkai ganda ala layar konsol. Scanline: lapisan `repeating-linear-gradient` setinggi 2px dengan opasitas 0.06, mati bila `prefers-reduced-motion`.
- Fase fokus: Wabul `focus`. Fase jeda: Wabul `sleepy`, latar sedikit lebih terang, tulisan "Jeda, minum dulu". Selesai: Wabul `excited`, layar ringkasan "Sesi selesai" dengan menit fokus, XP, dan tombol "Tulis catatan" serta "Sesi lagi".
- Tombol: Mulai, Jeda, Lanjut, Lewati fase, Berhenti. Satu tombol utama pada satu waktu.
- Angka tidak boleh bergeser lebarnya: beri tiap digit kotak lebar tetap.
- Dropdown "Mapel" (mata pelajaran) berisi: "Tanpa mata pelajaran", daftar dari catatan pengguna (urut abjad), dan "Tambah mata pelajaran baru..." yang memunculkan kolom teks. Jika belum ada catatan, tampil teks bantuan "Mata pelajaran muncul di sini setelah kamu membuat catatan." Pilihan terkunci selama sesi berjalan dan tampil sebagai chip kecil di layar timer, mini-timer, dan ringkasan sesi.

### 9.5 Tugas

Daftar dikelompokkan: Lewat deadline (coral), Hari ini, Mendatang, Tanpa deadline, Selesai (diciutkan). Tiap baris: kotak centang besar (44px), judul, badge prioritas, tanggal. Tombol tambah cepat (pink, melayang di HP). Filter chip: Semua, Milikku, Pasangan. Tugas selesai: coretan + bunyi koin + toast "+10 XP".

### 9.6 Jadwal dan agenda

Tab "Jadwal rutin" (grid hari Senin-Minggu) dan "Agenda" (daftar 3 atau 7 hari, chip pengalih). Entri tumpang tindih diberi garis coral di sisi kiri dengan ikon tanda seru. Item pasangan tampil dengan warna lavender dan foto kecil.

### 9.7 Catatan belajar

Daftar kartu ringkas (mata pelajaran, tanggal, progres segmen, dua baris cuplikan). Detail: area baca bersih memakai latar `--panel` polos, tanpa dekorasi. Form: mata pelajaran (saran dari yang pernah dipakai), materi, progres, isi, penanda privat.

**Tombol Wabul Rapihin** ada di halaman detail dan form catatan: tombol lavender dengan ikon kepala Wabul (16px) dan label "Wabul Rapihin". Bukan tombol utama, jadi tidak memakai pink.

Alur modal: (1) dialog Wabul "Mau Wabul rapihin atau ringkas catatan ini?" dengan dua chip pilihan *Rapihin* dan *Ringkas*; (2) saat memproses, Wabul `focus` dan teks "Wabul lagi baca catatanmu..."; (3) hasil tampil dalam dua tab "Asli" dan "Hasil Wabul" (di laptop berdampingan) di area baca yang bersih, tanpa efek ketik; (4) tombol "Pakai hasil" (utama), "Simpan sebagai catatan baru", "Coba lagi", dan "Batal". Di bawah catatan yang pernah dirapikan muncul tautan kecil "Kembalikan versi sebelumnya". Di dalam modal ada keterangan kecil "Isi catatan ini dikirim ke Gemini untuk diolah."

### 9.8 Progres berdua

Dua kolom kartu setara (kiri kamu, kanan pasangan): foto, level + bar XP, streak, menit minggu ini, tugas selesai. Di bawahnya "Papan minggu ini" berisi dua batang segmen yang dibandingkan dan kalimat suportif ("Kalian berdua sudah 7 jam fokus bareng minggu ini"). Tidak ada ikon piala di sisi yang kurang; piala hanya untuk penanda minggu lalu.

### 9.9 Pesan

Halaman percakapan berisi deretan kotak dialog RPG (bagian 5.6): pesan pasangan di kiri dengan fotonya, pesan sendiri di kanan. Di bawah: kolom tulis (maks. 500 karakter, penghitung karakter) dan tombol "Kirim". Status kecil di pesan sendiri: terkirim atau dibaca.

### 9.10 Profil

Foto (unggah), nama, username, ganti password, pengaturan bunyi (aktif/mati). Khusus owner: bagian "Zona bahaya" dengan bingkai coral berisi tautan ke factory reset.

### 9.11 Factory reset (khusus owner)

Bingkai coral 4px, Wabul `sad`. Menjelaskan apa yang dihapus (data aktivitas) dan apa yang tetap (akun, foto). Isian: PIN, password, ketik RESET; tombol "Hapus semua data aktivitas" (danger) aktif hanya bila ketiganya terisi benar. Setelah sukses: toast dan kembali ke dashboard kosong.

### 9.12 Halaman galat dan kondisi kosong

- 404: Wabul `sad`, "Halaman ini tidak ada." + tombol "Kembali ke beranda".
- 403: "Kamu tidak punya akses ke halaman ini."
- 500: "Ada yang rusak di sisi server. Coba lagi sebentar lagi."
- Kondisi kosong: Wabul + satu kalimat + satu tombol aksi (contoh: "Belum ada tugas. Tambah satu biar Wabul ada kerjaan." + tombol "Tambah tugas").

## 10. Gerak dan bunyi

Gerak hanya untuk: tombol ditekan, efek ketik dialog, naik-turun Wabul di dashboard dan timer, kedip penanda dialog, dan scanline timer. Tidak ada animasi masuk per bagian, tidak ada transisi hover di kartu. Semuanya dimatikan dengan `@media (prefers-reduced-motion: reduce)`.

Bunyi dibuat dengan Web Audio (gelombang kotak, volume rendah ±0.05), tanpa file audio:

| Peristiwa | Nada |
|---|---|
| Mulai fokus | 660 Hz, 80 ms |
| Fase berganti | 880, 660, 880 Hz, masing-masing 90 ms |
| Tugas selesai (koin) | 988 Hz lalu 1319 Hz, masing-masing 70 ms |
| Naik level | 523, 659, 784, 1047 Hz, masing-masing 80 ms |

Bunyi dapat dimatikan di Profil (disimpan per perangkat) dan baru berbunyi setelah ada interaksi pengguna.

## 11. Aksesibilitas

- Fokus keyboard selalu terlihat: outline 4px `--gold`.
- Status tidak hanya dengan warna: selalu ada ikon dan teks.
- Timer: `aria-live="polite"` hanya saat fase berganti, bukan tiap detik.
- Ikon dekoratif `aria-hidden="true"`; Wabul `role="img"` dengan keterangan.
- Semua form punya label terhubung dan pesan galat terhubung lewat `aria-describedby`.
- Efek ketik dan gerak mengikuti `prefers-reduced-motion`.
- Ukuran huruf isi minimal 20px dan bisa diperbesar tanpa merusak layout sampai 200%.

## 12. Microcopy

Bahasa Indonesia santai, kalimat kapital biasa, kata kerja aktif. Nama aksi sama di seluruh alur (tombol "Simpan tugas" menghasilkan toast "Tugas disimpan").

| Situasi | Teks |
|---|---|
| Tugas selesai | "Tugas selesai! +10 XP" |
| Sesi selesai | "Sesi selesai. 25 menit fokus, +25 XP." |
| Streak naik | "Streak jadi 8 hari." |
| Streak hampir putus | "Belum ada sesi hari ini. Satu sesi cukup buat jaga streak." |
| Streak putus | "Streak kembali ke 0. Mulai lagi hari ini." |
| Gagal simpan | "Gagal menyimpan. Cek koneksi lalu coba lagi." |
| Terlalu banyak percobaan | "Terlalu banyak percobaan. Coba lagi dalam 15 menit." |
| Konfirmasi hapus | "Hapus tugas ini? Tugas yang dihapus tidak bisa dikembalikan." |
| Wabul Rapihin: awal | "Mau Wabul rapihin atau ringkas catatan ini?" |
| Wabul Rapihin: memproses | "Wabul lagi baca catatanmu..." |
| Wabul Rapihin: hasil siap | "Ini hasilnya. Cek dulu, pakai kalau sudah cocok." |
| Wabul Rapihin: terlalu panjang | "Catatan terlalu panjang. Bagi jadi beberapa bagian dulu (maks. 8.000 karakter)." |
| Wabul Rapihin: gagal | "Wabul belum bisa membaca catatan ini. Coba lagi sebentar lagi." |
| Versi dikembalikan | "Versi sebelumnya sudah dikembalikan." |
| Mapel kosong di timer | "Mata pelajaran muncul di sini setelah kamu membuat catatan." |

## 13. Daftar aset brand (`public/assets/brand/`)

| File | Fungsi |
|---|---|
| `logo-pawgress.svg` | Logo utama (kepala Wabul + tulisan), transparan |
| `logo-pawgress.png`, `logo-pawgress-on-dark.png` | Versi bitmap untuk README dan pratinjau |
| `logo-icon.svg` | Kepala Wabul saja (header HP, avatar bawaan) |
| `favicon.svg`, `favicon.ico`, `favicon-16.png`, `favicon-32.png` | Favicon |
| `apple-touch-icon.png`, `icon-192.png`, `icon-512.png`, `icon-maskable-512.png`, `badge-96.png` | Ikon layar utama, PWA maskable, dan badge notifikasi (manifest di `/manifest.webmanifest`) |
| `wabul/wabul-{happy,excited,focus,sleepy,sad}.svg` | Ekspresi maskot |
| `wabul-moods.png` | Pratinjau semua ekspresi |
| `build_brand_assets.py` | Skrip pembuat ulang semua aset dari grid pixel |