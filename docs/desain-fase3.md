# Desain Pawgress Fase 3

Versi 1.3 · 10 Desember 2026 · Taruh di repo sebagai `docs/desain-fase3.md`.

Dokumen ini **melengkapi** `desain.md` (v1.2). Token, tipografi, aturan pixel, dan komponen dasar di dokumen lama tetap berlaku. Di sini hanya hal baru: standar mobile baku (bagian 2), komponen dan halaman fitur Fase 3, dan aturan visual game 3D.

## 1. Prinsip tambahan

1. **Mobile adalah desain utama.** Layar 360-430 px dirancang dulu; laptop adalah perluasannya.
2. **Overlay dipakai hemat.** Satu-satunya hal yang boleh menyegat layar adalah alert pasangan. Tidak ada pop-up lain.
3. **Game itu tenang.** Gerak dan bunyi hanya di dalam area game; sisa halaman tetap bersih.

## 2. Standar mobile baku

Berlaku untuk semua halaman, lama maupun baru. Audit (Task 13a) memakai daftar ini sebagai tolok ukur.

**Ukuran uji:** 360x800, 390x844, 412x915, 768x1024, dan landscape khusus halaman timer.

**Tata letak**

- Tidak ada scroll horizontal di halaman mana pun. Elemen flex/grid yang berisi teks diberi `min-width: 0`; teks panjang memakai `overflow-wrap: anywhere`.
- Padding sisi halaman 12px (360-389 px) dan 16px (390 px ke atas). Satu kolom di bawah 768 px.
- Tinggi layar penuh memakai `100dvh` (bukan `100vh`). Area aman: `env(safe-area-inset-top/bottom/left/right)` pada header, navigasi bawah, dan elemen melayang.
- Tabel dan grid lebar diubah menjadi kartu bertumpuk di bawah 768 px, atau dibungkus kontainer `overflow-x: auto` bila memang harus tabel (grid jadwal).

**Tumpukan elemen bawah (sering saling menutupi)**

Urutan dari bawah ke atas, memakai variabel CSS agar konten tidak tertutup:

1. Navigasi bawah (`--bottom-nav-h`, 64px + safe area)
2. Mini-player musik (`--mini-player-h`, hanya bila aktif)
3. Mini-timer (`--mini-timer-h`, hanya bila sesi aktif)
4. Tombol melayang (tambah tugas dll.)
5. Toast

Isi halaman diberi `padding-bottom` sebesar jumlah elemen yang sedang aktif ditambah 16px. Elemen di atas navigasi bawah memakai `bottom: calc(var(--bottom-nav-h) + <tinggi elemen di bawahnya> + 8px)`. Z-index memakai skala tetap: konten 0, navigasi 20, mini-player 30, mini-timer 40, tombol melayang 50, toast 60, modal 70, overlay alert 80.

**Sentuh**

- Target sentuh minimal 44x44 px dengan jarak minimal 8px antar target.
- `touch-action: manipulation` pada tombol dan tautan (menghilangkan jeda ketuk ganda). Tidak ada efek `:hover` yang menempel; gaya hover dibungkus `@media (hover: hover)`.
- Aksi utama di layar harus terjangkau ibu jari (setengah bawah layar). Aksi berbahaya jangan menempel dengan aksi utama.

**Teks dan form**

- Press Start 2P: minimal 10px, judul maksimal 2 baris di 360 px; label panjang dipersingkat atau diganti ikon. Isi teks VT323 minimal 20px.
- Semua input, select, dan textarea berukuran huruf minimal 16px agar iOS Safari tidak memperbesar layar saat fokus.
- Keyboard layar tidak boleh menutupi kolom yang sedang diisi (pesan, catatan, chatbot): kolom tulis ditaruh `position: sticky` di bawah dan area gulir menyesuaikan dengan `visualViewport`.
- Modal: tinggi maksimal `calc(100dvh - 32px)` dengan isi yang bisa digulir; tombol aksi selalu terlihat (menempel di bawah modal).

**Gambar dan media:** `max-width: 100%`, ukuran foto profil tetap, tidak ada elemen yang lebih lebar dari layar.

**Gerak dan performa:** animasi hanya pada `transform` dan `opacity`; hormati `prefers-reduced-motion`.

## 3. Alert pasangan

### 3.1 Overlay penerima

```text
+------------------------------------+
| (latar gelap 88%)                  |
|                                    |
|  +------------------------------+  |
|  [Alert dari Pasangan]  (label)  |  |
|  |  [Wabul 96]   [foto 48]      |  |
|  |                              |  |
|  |  "Semangat ya, tinggal dua   |  |
|  |   tugas lagi hari ini!"   v  |  |
|  |                              |  |
|  |  Tugas: Laporan algoritma    |  |
|  |  [Lihat tugas]               |  |
|  |                              |  |
|  |  [ Makasih! ] [ Semangat juga! ]|
|  |  [        Oke, siap!        ]|  |
|  +------------------------------+  |
+------------------------------------+
```

- Latar `rgba(26, 15, 48, .88)`. Kartu memakai gaya `.px-dialog` (desain.md 5.6), lebar maksimal 420px, margin 16px, bisa digulir bila lebih tinggi dari layar.
- Warna aksen border: **Semangat** = `--gold` dengan Wabul `excited`; **Ingetin** = `--pink` dengan Wabul `focus`. Label nama di atas: "Alert dari {nama}".
- Teks tampil dengan efek ketik (ketuk untuk melewati); balasan cepat dan tombol muncul setelah teks selesai (atau setelah dilewati).
- Bila ada tautan tugas: kotak kecil berisi judul tugas, deadline, dan tombol "Lihat tugas" (`.px-btn--lav`) yang menutup overlay lalu membuka tugasnya.
- Tombol utama "Oke, siap!" (pink) menutup overlay. Chip balasan cepat mengirim balasan lalu menutup overlay.
- Beberapa alert: indikator "1 dari 3" di pojok; berikutnya muncul setelah yang sekarang ditutup.
- `role="alertdialog"`, `aria-modal="true"`, fokus masuk ke tombol utama dan terjebak di dalam overlay, `Esc` menutup, fokus dikembalikan ke elemen sebelumnya. Dengan `prefers-reduced-motion`, teks tampil langsung.
- Elemen overlay ditandai `data-turbo-temporary` agar tidak ikut tersimpan di cache halaman.

### 3.2 Mengirim alert

Tombol "Kirim alert" (`.px-btn--lav`, ikon lonceng) di kartu pasangan. Membuka modal:

- Dua chip jenis besar: **Semangat** dan **Ingetin**, masing-masing dengan Wabul kecil sesuai ekspresinya.
- Kolom teks dengan penghitung karakter (maks. 200) dan contoh isi di placeholder.
- Untuk Ingetin: dropdown "Tautkan tugas" (opsional) berisi tugas pasangan yang non-privat dan belum selesai. Bila kosong: "Pasangan belum punya tugas yang bisa ditautkan."
- Tombol "Kirim alert" (pink). Setelah terkirim: toast "Alert terkirim ke {nama}".
- Batas tercapai: "Kamu sudah kirim 5 alert dalam sejam. Coba lagi nanti."

### 3.3 Riwayat alert

Ikon lonceng di header (HP: di sebelah avatar; laptop: di sidebar) membuka halaman Alert. Dua tab: **Diterima** dan **Terkirim**. Tiap baris: ikon jenis (bintang untuk Semangat, tanda seru untuk Ingetin), nama, teks, waktu, tautan tugas (bila ada), dan status (Terkirim, Dilihat, atau "Dibalas: Siap!"). Kondisi kosong: Wabul + "Belum ada alert."

## 4. Agenda berdua

- Form agenda: kotak centang pixel **"Agenda berdua"** dengan teks bantuan "Pasangan bisa melihat dan mengedit agenda ini." Saat dinyalakan, opsi privat dinonaktifkan dan diberi keterangan. Bila agenda tadinya privat: catatan lavender "Agenda ini tadinya privat. Pasangan akan bisa melihatnya."
- **Badge "Berdua":** dua foto kecil (24px) bertumpuk + teks "Berdua", border lavender. Tampil di daftar agenda, tampilan 3/7 hari, dan beranda.
- **Banner konflik versi** (di atas form): border coral, ikon tanda seru, "Agenda ini baru diubah pasangan. Muat ulang dulu supaya perubahanmu tidak menimpa." + tombol "Muat ulang".
- **Peringatan bentrok** (di bawah kolom jam, border `--gold`): "Bentrok dengan: Kuliah jaringan (09:00-10:40)". Untuk item privat pasangan: "Pasangan punya kegiatan di jam ini."
- Tautan "Jadikan pribadi lagi" hanya tampil untuk pembuat agenda dan memakai modal konfirmasi.
- Hapus: modal "Hapus agenda ini? Agenda juga akan hilang dari agenda pasangan."

## 5. Halaman Game

### 5.1 Hub

```text
+--------------------------------+
| Game                           |
+--------------------------------+
| [thumbnail Tumpuk Wabul]       |
| Tumpuk Wabul                   |
| Rekormu: 18   Pasangan: 22     |
| [ Main ]                       |
+--------------------------------+
| (Wabul Run: segera)  (opsional)|
+--------------------------------+
| Catatan: game tidak menambah   |
| XP atau streak.                |
+--------------------------------+
```

Setiap game satu kartu dengan thumbnail pixel 96x96. Teks kecil di bawah menegaskan bahwa game tidak memengaruhi XP dan streak.

### 5.2 Layar game (HP)

```text
+--------------------------------+
| [<]  Tumpuk Wabul   Rekor: 18  |  <- HUD (DOM)
+--------------------------------+
|             Skor 7             |
|                                |
|        (kanvas 3D, penuh)      |
|          [Wabul voxel]         |
|          ┌──────┐              |
|        ┌─┴──────┴─┐            |
|        └──────────┘            |
|                                |
+--------------------------------+
| [        Jatuhkan        ]     |  <- tombol besar 56px, area ibu jari
+--------------------------------+
| (mini-timer jika sesi aktif)   |
```

- Kanvas memenuhi area antara HUD dan tombol; mengetuk di mana saja di kanvas juga menjatuhkan balok.
- HUD dan tombol memakai komponen px biasa (DOM), bukan digambar di WebGL, sehingga tajam dan mudah diakses.
- **Game over:** dialog Wabul di atas kanvas. Rekor baru: Wabul `excited`, "Rekor baru! {n} lantai." Bukan rekor: Wabul `sad`, "Menara roboh di {n} lantai." Tombol: "Main lagi" (utama) dan "Balik ke belajar" (menuju timer).
- Tanpa WebGL: kartu dengan Wabul `sad`, "Perangkat ini belum mendukung game 3D." dan tombol kembali.
- Bila sesi timer sedang jeda, toast "Jeda habis, balik fokus" muncul di atas tombol, disertai bunyi, dengan tombol "Ke timer".

### 5.3 Aturan visual 3D

- **Kamera ortografik** dengan sudut isometrik (miring ±35° dan diputar 45°), mengikuti tinggi menara dengan gerak halus (tanpa getar kamera bila `prefers-reduced-motion`).
- **Warna datar** dari palet Pawgress: latar `--bg`, balok bergilir `--pink`, `--lav`, `--mint`, `--gold`; sisi gelap dihitung dari warna dasar. Tidak ada tekstur, bayangan lembut, atau gradasi. Satu lampu terarah + cahaya ambien.
- **Resolusi rendah:** kanvas dirender dengan lebar internal sekitar 270-360 px, diperbesar dengan `image-rendering: pixelated`, `devicePixelRatio` dibatasi 1. Hasilnya terlihat seperti pixel art 3D.
- **Wabul voxel:** tiap sel bukan-kosong di grid 16x16 (desain.md bagian 6) menjadi kubus kecil (kedalaman 3 kubus); warna mengikuti legenda grid. Duduk di puncak menara dan ikut naik. Ekspresi mengikuti `happy` (bermain), `excited` (rekor baru), `sad` (roboh).
- Balok yang terpotong jatuh dan memudar dalam 600 ms. Balok sempurna berkilat putih sekilas (tanpa kilat bila reduced-motion).
- Bunyi (Web Audio): jatuh = thud pendek; sempurna = nada naik tiap beruntun; game over = nada turun. Mengikuti pengaturan bunyi di Profil.

## 6. Ikon baru (16x16 dan 24x24)

`bell` (lonceng alert), `gamepad`, `users` (berdua), `warning` (bentrok), `reply` (balasan cepat), `tower` (tanda game). Nama berkas sama dengan nama ikon, dipanggil lewat `<x-px.icon name="bell" />`.

## 7. Microcopy tambahan

| Situasi | Teks |
|---|---|
| Alert terkirim | "Alert terkirim ke {nama}." |
| Batas alert | "Kamu sudah kirim 5 alert dalam sejam. Coba lagi nanti." |
| Tidak ada tugas untuk ditautkan | "Pasangan belum punya tugas yang bisa ditautkan." |
| Riwayat alert kosong | "Belum ada alert." |
| Agenda berdua dibuat | "Agenda berdua disimpan. {nama} bisa melihatnya." |
| Konflik versi | "Agenda ini baru diubah pasangan. Muat ulang dulu supaya perubahanmu tidak menimpa." |
| Bentrok (privat) | "Pasangan punya kegiatan di jam ini." |
| Hapus agenda berdua | "Hapus agenda ini? Agenda juga akan hilang dari agenda pasangan." |
| Rekor baru | "Rekor baru! {n} lantai." |
| Menara roboh | "Menara roboh di {n} lantai." |
| Tanpa WebGL | "Perangkat ini belum mendukung game 3D." |
| Game gagal dimuat | "Game gagal dimuat. Cek koneksi lalu coba lagi." |
| Jeda habis di game | "Jeda habis, balik fokus." |

## 8. Aksesibilitas tambahan

- Overlay alert: `role="alertdialog"`, jebakan fokus, `Esc`, dan pengumuman via `aria-live`.
- Game: tombol "Jatuhkan" bisa dioperasikan dengan keyboard (Spasi/Enter); HUD punya teks, bukan hanya gambar; skor diumumkan saat game over lewat `aria-live`.
- Status agenda berdua dan jenis alert selalu disertai ikon dan teks, bukan hanya warna.
