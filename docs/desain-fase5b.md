# Desain Pawgress Fase 5b: Kompres Dokumen

Versi 1.6 · 28 Desember 2026 · Taruh di repo sebagai `docs/desain-fase5b.md`.

Dokumen ini **melengkapi** `desain-fase5.md`. Pola halaman alat (pilih berkas → atur → hasil), dropzone, baris berkas, progres, kartu hasil, standar mobile, dan microcopy Fase 5 tetap berlaku. Di sini hanya yang khusus Kompres dokumen.

## 1. Prinsip

1. **Pengguna datang dengan satu tujuan: "muat di bawah batas ukuran".** Target ukuran adalah isian paling menonjol; tingkat manual adalah jalur kedua.
2. **Konsekuensi ditulis sebelum memproses.** Terutama bahwa teks PDF tidak bisa dipilih lagi pada mode "jadikan gambar".
3. **Hasil jujur.** Status "target belum tercapai" dan "sudah optimal" ditampilkan apa adanya dengan saran berikutnya, bukan disamarkan sebagai berhasil.
4. **Tidak menakutkan.** Wabul tidak menegur; nada tetap membantu.

## 2. Komponen khusus

### 2.1 Pemilih target ukuran

```text
Maksimal ukuran
[ 1 MB ] [ 2 MB ] [ 5 MB ] [ 10 MB ] [ Lain ]   <- chip, satu aktif
(bila "Lain") [ 3,5 ] MB
Kosongkan bila ingin memilih tingkat sendiri.
```

Chip memakai gaya desain.md 5.9. "Lain" menampilkan kolom angka (`inputmode="decimal"`, huruf minimal 16px) dengan satuan MB di kanan. Memilih chip yang sama lagi membatalkan target. Bila target diisi, pemilih tingkat (2.2) tampil redup dengan keterangan "Dipilih otomatis".

### 2.2 Pemilih tingkat

Tiga chip besar bertumpuk satu kolom di HP: **Seimbang**, **Hemat**, **Sangat hemat**. Tiap chip memuat nama (Press Start 10px) dan satu baris penjelasan (VT323): "Kualitas masih bagus", "Lebih kecil, sedikit turun", "Paling kecil, bisa agak buram". Aktif = latar `--pink`.

### 2.3 Opsi PDF

Hanya tampil bila ada PDF di daftar:

- **Kotak centang** "Boleh jadikan gambar jika perlu" (bawaan mati) dengan keterangan kecil di bawahnya: "Hasil lebih kecil, tetapi teks PDF tidak bisa dipilih atau dicari lagi."
- Teks bantuan tetap di atasnya: "Cara bawaan hanya mengecilkan gambar di dalam PDF, jadi teks tetap utuh."

Memilih tingkat atau target dengan kotak centang menyala memunculkan banner peringatan (border `--gold`, ikon tanda seru) "Mode jadikan gambar dapat dipakai pada PDF ini. Teks tidak bisa dipilih lagi."

### 2.4 Baris berkas dokumen

Memakai baris berkas Fase 5 (2.2) dengan tambahan: ikon jenis (PDF, slide, dokumen, lembar), keterangan "18 halaman · 8,4 MB" untuk PDF atau "24 gambar · 12,1 MB" untuk Office (dihitung saat berkas dibuka), dan **status** setelah proses (2.5).

### 2.5 Chip status hasil

Selalu ikon dan teks:

| Status | Warna | Ikon | Teks |
|---|---|---|---|
| Berhasil | mint | centang | "Berhasil" |
| Target belum tercapai | gold | tanda seru | "Belum mencapai {target}" |
| Sudah optimal | lavender | info | "Sudah optimal" |
| Dilewati | redup | silang | "Dilewati: {alasan}" |

### 2.6 Kartu hasil per berkas

```text
+--------------------------------+
| laporan-akhir.pdf    [Berhasil]|
| 8,4 MB  >  1,9 MB   hemat 77%  |
| [segmen sebelum ##########]    |
| [segmen sesudah ###.......]    |
| Cara: Hemat gambar, tingkat    |
| Hemat. 14 gambar dikecilkan,   |
| 2 dilewati. Teks tetap utuh.   |
| [ Unduh ]                      |
+--------------------------------+
```

Dua bar segmen (`.px-progress`) menunjukkan ukuran sebelum dan sesudah secara proporsional. Baris "Cara" menyebut strategi, tingkat, jumlah gambar yang dikecilkan dan dilewati, serta apakah teks tetap bisa dipilih. Untuk Office ditambahkan banner kecil: "Buka hasilnya di PowerPoint/Word/Excel dulu sebelum dikirim."

Untuk "Target belum tercapai": tampil hasil terkecil yang dicapai ("Terkecil: 3,4 MB, belum mencapai 2 MB") beserta dua saran sebagai tautan: "Pisah PDF" (menuju alat Pisah PDF) dan "Izinkan jadikan gambar" (menyalakan opsi 2.3 lalu mencoba lagi).

### 2.7 Progres percobaan

Menumpang panel progres Fase 5 (2.7) dengan teks dua tingkat: "Percobaan 2 dari 4: Hemat" dan di bawahnya "Halaman 12 dari 40" atau "Gambar 5 dari 14". Tombol **Batal** tetap terlihat. Setelah dibatalkan: "Proses dibatalkan. Tidak ada berkas yang dibuat." Aksi lain dinonaktifkan selama berjalan.

## 3. Halaman

### 3.1 Hub

Satu kartu baru **"Kompres dokumen"** dengan ikon `compress-doc` (deskripsi satu baris: "Kecilkan PDF, PPT, Word, Excel"). Catatan di bawah kartu: "Untuk foto, pakai Alat Gambar." Kartu Alat Gambar di hub dilengkapi tautan balik "Untuk dokumen, pakai Kompres dokumen."

### 3.2 Halaman Kompres dokumen

```text
+--------------------------------+
| < Kompres dokumen              |
| Berkas diproses di perangkatmu.|
+--------------------------------+
| 1. Pilih berkas                |
| [ dropzone: PDF, PPTX, DOCX,   |
|   XLSX · maks. 50 MB ]         |
| (daftar baris berkas)          |
+--------------------------------+
| 2. Atur                        |
| Maksimal ukuran                |
| [1 MB][2 MB][5 MB][10 MB][Lain]|
| atau pilih tingkat:            |
| ( ) Seimbang  ( ) Hemat        |
| ( ) Sangat hemat               |
| [x] Boleh jadikan gambar jika  |
|     perlu (khusus PDF)         |
+--------------------------------+
| 3. Hasil                       |
| (kartu hasil per berkas)       |
+--------------------------------+
|     [ Kecilkan berkas ]        |  <- bilah aksi bawah
+--------------------------------+
```

- Tombol utama: **Kecilkan berkas**. Aktif bila ada minimal satu berkas valid dan (target atau tingkat) terpilih.
- Berkas dengan jenis tidak didukung (misalnya .doc, .mp4) ditolak di baris dengan pesan, tanpa menggagalkan berkas lain.
- Setelah selesai: tombol **Unduh** per berkas dan **Unduh semua (ZIP)** bila lebih dari satu berhasil.

### 3.3 Wabul

| Kondisi | Ekspresi |
|---|---|
| Menunggu berkas | happy (kecil) |
| Memproses | focus |
| Semua berhasil | excited |
| Ada yang belum mencapai target | focus, dengan teks "Hampir. Ini hasil terkecilnya." |
| Galat berkas | sad |

## 4. Ikon baru

`compress-doc` (hub), `doc`, `slides`, `sheet`, `target-size`, `info`.

## 5. Microcopy

| Situasi | Teks |
|---|---|
| Penjelasan alat | "Kecilkan PDF, PPT, Word, dan Excel supaya muat di batas ukuran tugas." |
| Target | "Maksimal ukuran" |
| Tanpa target | "Kosongkan bila ingin memilih tingkat sendiri." |
| Tingkat Seimbang | "Kualitas masih bagus" |
| Tingkat Hemat | "Lebih kecil, sedikit turun" |
| Tingkat Sangat hemat | "Paling kecil, bisa agak buram" |
| Opsi jadikan gambar | "Boleh jadikan gambar jika perlu" |
| Peringatan jadikan gambar | "Hasil lebih kecil, tetapi teks PDF tidak bisa dipilih atau dicari lagi." |
| Cara bawaan PDF | "Cara bawaan hanya mengecilkan gambar di dalam PDF, jadi teks tetap utuh." |
| Percobaan | "Percobaan {i} dari {n}: {tingkat}" |
| Berhasil | "Berhasil. Hemat {p}% ({sebelum} jadi {sesudah})." |
| Target belum tercapai | "Belum mencapai {target}. Hasil terkecil: {ukuran}." |
| Saran pisah | "Coba pisah PDF jadi beberapa bagian lewat Pisah PDF." |
| Sudah optimal | "Sudah optimal. Berkas ini tidak bisa dikecilkan lagi dengan cara ini." |
| Dilewati: format lama | "Format lama (.doc/.ppt/.xls). Simpan ulang sebagai .docx/.pptx/.xlsx." |
| Dilewati: terkunci | "Berkas ini terkunci password dan belum bisa diproses." |
| Dilewati: macro | "Berkas dengan makro belum didukung." |
| Dilewati: tipe | "{nama} bukan dokumen yang didukung alat ini." |
| Gambar dilewati | "{n} gambar dilewati (formatnya tidak aman untuk diubah)." |
| Video/audio besar | "Berkas ini besar karena video/audio di dalamnya, yang tidak bisa dikompres di sini." |
| Banner Office | "Buka hasilnya di PowerPoint/Word/Excel dulu sebelum dikirim." |
| Hasil gagal verifikasi | "Hasil kompres tidak lolos pemeriksaan, jadi dibuang. Coba tingkat lain." |
| ZIP mencurigakan | "Struktur berkas ini tidak wajar, jadi tidak diproses." |

## 6. Aksesibilitas

- Chip target dan tingkat memakai `role="radiogroup"` dengan panah keyboard dan `aria-checked`; kotak centang punya label dan keterangan terhubung `aria-describedby`.
- Status hasil memakai ikon dan teks; progres diumumkan per percobaan lewat `aria-live="polite"`, hasil dengan `role="status"`, galat dengan `role="alert"`.
- Dua bar sebelum-sesudah punya teks alternatif berisi angka ukuran.
- Seluruh halaman diuji dengan `docs/mobile-checklist.md` di 360, 390, 412, dan 768 px.
