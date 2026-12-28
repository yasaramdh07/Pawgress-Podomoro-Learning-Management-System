# Desain Pawgress Fase 5: Alat

Versi 1.5 · 27 Desember 2026 · Taruh di repo sebagai `docs/desain-fase5.md`.

Dokumen ini **melengkapi** `desain.md`, `desain-fase3.md`, dan `desain-fase4.md`. Token, font, aturan pixel, komponen dasar, dan terutama **standar mobile baku** (`desain-fase3.md` bagian 2) tetap berlaku. Di sini hanya hal khusus Alat.

## 1. Prinsip

1. **Cepat dan jelas, bukan dekoratif.** Alat dipakai saat orang sedang buru-buru. Setiap layar punya satu tujuan dan satu tombol utama. Pixel tetap di tepi dan kontrol; isi (daftar berkas, opsi) dibuat bersih.
2. **Pola yang sama di semua alat.** Pilih berkas → atur opsi → unduh. Pengguna yang sudah memakai satu alat langsung paham alat lain.
3. **Privasi terlihat.** Catatan "Berkas diproses di perangkatmu dan tidak diunggah" selalu tampak di tiap alat.
4. **Jujur soal batas.** Batas dan keterbatasan ditulis sebelum pengguna menunggu, bukan setelah gagal.
5. **Satu tangan di HP.** Aksi utama berada di bilah bawah yang terjangkau ibu jari; daftar bisa diatur dengan tombol, tidak hanya dengan seret.

## 2. Komponen khusus

### 2.1 Dropzone

```text
+--------------------------------+
|  [ikon upload 32px]            |
|  Pilih berkas PDF              |
|  atau seret ke sini            |  <- teks "seret" hanya tampil di laptop
|  Maks. 50 MB per berkas        |
+--------------------------------+
```

- Kotak border putus-putus 4px `--lav`, latar `--panel-2`, tinggi minimal 140px, seluruh area bisa diketuk dan dapat difokus keyboard (`role="button"`, Enter/Spasi membuka pemilih berkas).
- Saat berkas diseret di atasnya (laptop): border `--pink`, latar sedikit lebih terang.
- Di HP, Gambar ke PDF punya tombol kedua **"Foto langsung"** (`.px-btn--lav`, ikon kamera) di bawah dropzone.
- Setelah ada berkas, dropzone menyusut menjadi tombol "Tambah berkas".

### 2.2 Baris berkas

Satu baris = thumbnail 48x48 (halaman pertama PDF atau gambar), nama (dipotong satu baris dengan ellipsis di tengah agar ekstensi terlihat), keterangan kecil (`18 halaman · 2,4 MB`), lalu tombol **Naik**, **Turun**, **Hapus** (masing-masing 44x44, ikon dengan `aria-label` seperti "Naikkan {nama}"). Di 360 px, tombol Naik/Turun berada di baris kedua agar nama tidak terpotong habis. Di laptop ada pegangan seret di kiri sebagai tambahan.

### 2.3 Kisi thumbnail halaman

- Kolom: 2 di 360-411 px, 3 di 412-767 px, 4 di 768 px, 6 di laptop lebar.
- Kartu halaman: border 4px, thumbnail rasio halaman, nomor halaman di sudut kiri bawah (VT323), badge centang pink di sudut kanan atas bila dipilih. Terpilih = border `--pink`.
- Halaman yang diputar menampilkan thumbnail terputar (CSS transform) dan ikon putar kecil. Halaman yang dihapus langsung hilang dari kisi (bisa diurungkan).
- Thumbnail dimuat malas (hanya yang mendekati layar) dengan penanda memuat berupa kotak segmen berkedip pelan.

### 2.4 Bilah aksi bawah (sticky)

Menempel di atas navigasi bawah mengikuti aturan tumpukan elemen bawah. Berisi aksi sesuai alat. Contoh Atur halaman: **[Putar kiri] [Putar kanan] [Hapus] [Urungkan]** pada baris atas, dan tombol utama **Simpan susunan** (pink) plus **Ambil terpilih** (lavender) pada baris bawah. Aksi yang butuh pilihan dinonaktifkan sampai ada halaman terpilih.

### 2.5 Slider kualitas

Memakai `<input type="range">` bawaan yang diberi gaya: jalur segmen 12px, pegangan kotak 28px dengan border 4px, area sentuh 44px. Label nilai ("Kualitas 80%") di atas slider dan keterangan ujung ("Lebih kecil" / "Lebih tajam"). Bisa digeser dengan keyboard (panah).

### 2.6 Kartu hasil

Muncul setelah proses selesai: Wabul `excited` (kecil), judul "Selesai!", ringkasan (nama berkas, jumlah halaman, ukuran; untuk gambar: sebelum dan sesudah beserta persen hemat), tombol utama **Unduh** (atau **Unduh semua (ZIP)**), tombol **Proses lagi**, dan teks kecil "Berkas hanya ada di perangkatmu." Bila unduhan otomatis tidak berjalan (iPhone), tampil tombol cadangan **Buka di tab baru**.

### 2.7 Progres

`.px-progress` segmen dengan teks di bawahnya ("Memproses halaman 3 dari 12") di dalam `aria-live="polite"` (diumumkan per tahap, bukan per detik), tombol **Batal** di sebelahnya, Wabul `focus` kecil. Layar tidak bisa disentuh di bagian opsi selama proses berjalan (opsi dinonaktifkan).

## 3. Halaman

### 3.1 Hub Alat

```text
+--------------------------------+
| Alat                           |
| Berkas diproses di perangkatmu |
| dan tidak diunggah.            |
+--------------------------------+
| [gabung]      | [gambar>pdf]   |
| Gabung PDF    | Gambar ke PDF  |
+---------------+----------------+
| [pisah]       | [halaman]      |
| Pisah PDF     | Atur halaman   |
+---------------+----------------+
| [pdf>gambar]  | [kompres]      |
| PDF ke Gambar | Gambar         |
+---------------+----------------+
| Belum tersedia: Word/Excel ke  |
| PDF. Pakai iLovePDF untuk itu. |
+--------------------------------+
```

Grid 2 kolom di HP, 3 kolom di laptop. Kartu: ikon pixel 48px, nama (Press Start 10px, maksimal 2 baris), deskripsi satu baris (VT323). Kartu yang belum selesai dikerjakan tampil redup dengan badge "Segera". Catatan di bawah menyatakan konversi Office tidak tersedia (jujur soal batas).

### 3.2 Pola halaman alat

```text
+--------------------------------+
| < Gabung PDF                   |
| Berkas diproses di perangkatmu.|
+--------------------------------+
| 1. Pilih berkas                |
| [ dropzone / daftar berkas ]   |
+--------------------------------+
| 2. Atur                        |
| Nama hasil [gabungan-271226 ]  |
| (opsi khusus alat)             |
+--------------------------------+
| 3. Hasil                       |
| (kosong sampai diproses)       |
+--------------------------------+
|        [ Gabung PDF ]          |  <- bilah aksi bawah
+--------------------------------+
```

Tiga bagian bernomor karena memang urutan nyata. Bagian 2 dan 3 tidak aktif (redup) sampai bagian sebelumnya terpenuhi. Tombol utama bernama sesuai aksinya ("Gabung PDF", "Buat PDF", "Pisah PDF", "Ubah ke gambar", "Kompres gambar").

### 3.3 Spesifikasi per alat

- **Gabung PDF:** daftar berkas dengan tombol urut; opsi hanya nama hasil. Minimal 2 berkas agar tombol aktif.
- **Gambar ke PDF:** daftar gambar (thumbnail gambar sungguhan); opsi: ukuran halaman (chip A4 / Letter / Sesuai gambar), orientasi (chip Otomatis / Potret / Lanskap), margin (chip Tanpa / Kecil / Sedang), kualitas (chip Asli / Hemat). Pratinjau kecil satu halaman contoh yang berubah mengikuti opsi.
- **Pisah PDF:** satu berkas, mode (chip Rentang / Setiap N / Satu per halaman), kolom rentang atau angka N, dan **daftar hasil** (nama berkas dan jumlah halamannya) yang diperbarui langsung saat mengetik. Galat rentang tampil di bawah kolom ("Halaman 12 tidak ada. PDF ini 10 halaman.").
- **Atur halaman:** kisi thumbnail (2.3) dan bilah aksi (2.4); tidak ada bagian 2 terpisah.
- **PDF ke Gambar:** satu berkas; pilih halaman (chip Semua / Rentang / Pilih manual yang membuka kisi); format (chip JPG / PNG); ketajaman (chip Ringan / Normal / Tajam, dengan perkiraan "±1200 x 1700 px" untuk A4); slider kualitas untuk JPG; perkiraan jumlah berkas hasil.
- **Gambar:** daftar gambar dengan ukuran asli; opsi: format keluaran (chip Asli / JPG / PNG / WebP), slider kualitas, ubah ukuran (chip Tanpa / Lebar maks / Persen, plus kolom angka), catatan privasi "Lokasi dan data kamera ikut terhapus". Setelah proses: tabel/kartu sebelum-sesudah per gambar dengan persen hemat.

### 3.4 Wabul di Alat

| Kondisi | Ekspresi |
|---|---|
| Hub dan menunggu berkas | happy (kecil, di header) |
| Memproses | focus |
| Selesai | excited |
| Galat (berkas tak valid, terkunci password) | sad |

Wabul tampil kecil dan tidak menggeser aksi utama.

## 4. Ikon baru (16x16 dan 24x24; ikon hub 48x48)

`wrench` (menu Alat), `merge`, `split`, `pages`, `image-pdf`, `pdf-image`, `compress`, `upload`, `download`, `rotate-left`, `rotate-right`, `trash`, `arrow-up`, `arrow-down`, `camera`, `lock` (PDF berpassword), `check`.

## 5. Microcopy

| Situasi | Teks |
|---|---|
| Catatan privasi | "Berkas diproses di perangkatmu dan tidak diunggah." |
| Dropzone | "Pilih berkas {jenis}" |
| Batas ukuran | "Berkas ini {x} MB. Batasnya 50 MB per berkas." |
| Batas total | "Total berkas {x} MB. Proses bisa lambat di HP. Lanjutkan?" |
| Terlalu banyak halaman | "PDF ini {n} halaman. Batasnya 300 halaman." |
| PDF terkunci | "PDF ini terkunci password dan belum bisa diproses." |
| Tipe tidak dikenal | "{nama} bukan berkas yang didukung alat ini." |
| Rentang salah | "Halaman {n} tidak ada. PDF ini {total} halaman." |
| Memproses | "Memproses halaman {i} dari {n}" |
| Dibatalkan | "Proses dibatalkan. Tidak ada berkas yang dibuat." |
| Selesai | "Selesai! {n} berkas siap diunduh." |
| Sudah optimal | "Sudah optimal, ukuran asli dipertahankan." |
| Hemat | "Hemat {p}% ({sebelum} jadi {sesudah})" |
| WebP tak didukung | "Browser ini belum bisa menyimpan WebP. Pilih JPG atau PNG." |
| HEIC | "Browser ini belum bisa membaca foto HEIC. Ubah format foto ke JPG di pengaturan kamera." |
| Memori habis | "Berkas terlalu berat untuk perangkat ini. Coba kurangi jumlah halaman atau gambar." |
| Unduhan gagal otomatis | "Unduhan tidak mulai. Buka di tab baru." |
| Catatan Office | "Word/Excel ke PDF belum tersedia di sini." |

## 6. Aksesibilitas

- Dropzone dan semua kontrol bisa dioperasikan keyboard; fokus terlihat (outline 4px `--gold`).
- Tombol urut dan hapus berlabel lengkap dengan nama berkas; perubahan urutan diumumkan lewat `aria-live` ("{nama} dipindah ke posisi 2").
- Thumbnail halaman punya teks alternatif "Halaman {n}"; status terpilih memakai ikon centang dan `aria-pressed`, bukan hanya warna.
- Progres diumumkan per tahap; hasil dan galat diumumkan dengan `role="status"` dan `role="alert"`.
- Tidak ada animasi penting yang diperlukan untuk memahami status; `prefers-reduced-motion` mematikan kedip penanda memuat.
- Semua halaman diuji dengan `docs/mobile-checklist.md`.
