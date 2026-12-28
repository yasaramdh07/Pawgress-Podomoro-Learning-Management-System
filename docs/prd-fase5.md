# PRD Pawgress Fase 5: Alat

Versi 1.5 · 27 Desember 2026 · Pemilik produk: Ilyasa · Status: disetujui, siap dikerjakan

Taruh di repo sebagai `docs/prd-fase5.md`. Dokumen ini **melengkapi** dokumen PRD sebelumnya; aturan lama tetap berlaku kecuali disebut di sini. Tampilan mengikuti `desain.md`, `desain-fase3.md` (standar mobile bagian 2), dan `desain-fase5.md`.

## 1. Ringkasan

**Alat** adalah kumpulan perkakas file di dalam Pawgress sebagai pengganti sebagian kebutuhan iLovePDF: menggabung, memisah, dan menata halaman PDF, mengubah gambar menjadi PDF dan sebaliknya, serta mengompres atau mengubah ukuran dan format gambar.

Semua pemrosesan terjadi **di browser pengguna**. File tidak pernah diunggah ke server, tidak disimpan, dan tidak dicatat. Dengan begitu dokumen kuliah atau pribadi tetap di perangkat, hosting tidak terbebani, dan tidak ada ruang penyimpanan yang terpakai.

## 2. Tujuan dan non-tujuan

**Tujuan**

- Enam alat yang paling sering dipakai, nyaman dipakai di HP maupun laptop.
- Privasi penuh: berkas hanya ada di perangkat.
- Tanpa biaya tambahan dan tanpa beban server.

**Non-tujuan (Fase 5)**

- Konversi Office ke PDF atau sebaliknya (Word, Excel, PowerPoint) dan PDF ke Word/Excel. Untuk ini tetap memakai iLovePDF atau layanan lain.
- OCR, kompres PDF, tanda tangan, memberi atau membuka password, mengedit isi teks PDF, mengisi formulir PDF.
- Pemrosesan di server, antrean tugas, penyimpanan berkas, atau riwayat berkas.
- XP, streak, atau statistik dari pemakaian alat.
- Excel/CSV ke PDF versi sederhana ("Fase B") ditunda dan belum dijadwalkan.

## 3. Prinsip

1. **Tidak ada unggahan.** Tidak ada route, controller, atau permintaan jaringan yang membawa isi berkas.
2. **Tidak ada jejak.** Nama dan isi berkas tidak disimpan di server, database, log, maupun penyimpanan browser. Hanya preferensi opsi (misalnya format dan kualitas terakhir) boleh disimpan per perangkat.
3. **Jujur soal batas.** Batas ukuran dan keterbatasan ditampilkan sebelum pengguna menunggu lama, dengan pesan yang jelas.
4. **Pustaka sendiri.** Semua pustaka JavaScript disimpan di server aplikasi sendiri (bukan CDN) dengan versi tetap, agar worker berjalan di origin yang sama dan tidak ada permintaan ke pihak ketiga saat memproses.

## 4. Daftar alat

### 4.1 Gabung PDF

- Masukan: 2 PDF atau lebih. Pengguna bisa mengurutkan (naik/turun, seret di laptop) dan menghapus berkas dari daftar.
- Opsi: nama berkas hasil (bawaan `gabungan-<tanggal>`).
- Keluaran: 1 PDF berisi semua halaman sesuai urutan.
- Catatan: penanda (bookmark) dan kolom formulir interaktif dari berkas asal tidak ikut terbawa.

### 4.2 Gambar ke PDF

- Masukan: JPG, PNG, atau WebP, maksimal 40 gambar. Di HP ada tombol tambahan **"Foto langsung"** yang membuka kamera.
- Opsi: ukuran halaman (A4, Letter, atau Sesuai gambar), orientasi (otomatis, potret, lanskap), margin (tanpa, kecil, sedang), kualitas (asli atau hemat), dan urutan.
- Keluaran: 1 PDF, satu gambar per halaman, gambar diskalakan agar muat di halaman dan diletakkan di tengah.
- Orientasi foto dari kamera (EXIF) harus dihormati agar foto tidak miring. PNG transparan diberi latar putih bila harus di-encode ulang ke JPG.

### 4.3 Pisah PDF

- Masukan: 1 PDF.
- Mode: **Rentang** (misalnya `1-3, 5, 8-10`, satu berkas per rentang), **Setiap N halaman**, atau **Satu berkas per halaman**.
- Pratinjau daftar berkas hasil beserta jumlah halamannya sebelum diproses.
- Keluaran: 1 berkas bila hasilnya satu; bila lebih dari satu, dikemas dalam ZIP.

### 4.4 Atur halaman PDF

- Masukan: 1 PDF, maksimal 300 halaman. Halaman tampil sebagai kisi thumbnail.
- Aksi: pilih halaman, putar kiri/kanan, hapus, geser ke kiri/kanan (seret di laptop), pilih semua/kosongkan, urungkan (minimal 20 langkah).
- Keluaran: **Simpan susunan** (seluruh dokumen sesuai perubahan) atau **Ambil halaman terpilih** (PDF baru berisi halaman terpilih saja).

### 4.5 PDF ke Gambar

- Masukan: 1 PDF. Pilih halaman: semua, rentang, atau pilihan lewat thumbnail.
- Opsi: format (JPG atau PNG), ketajaman **Ringan / Normal / Tajam** (skala 1x, 2x, 3x), dan kualitas JPG.
- Keluaran: 1 gambar bila satu halaman, selain itu ZIP. Nama berkas `<nama>-halaman-001.jpg` dan seterusnya.
- Resolusi per halaman otomatis diturunkan bila melebihi batas piksel (bagian 5).

### 4.6 Gambar (kompres, ubah ukuran, ubah format)

- Masukan: JPG, PNG, atau WebP, maksimal 40 gambar sekaligus.
- Opsi: format keluaran (asli, JPG, PNG, WebP), kualitas (untuk JPG/WebP), ubah ukuran (tanpa, lebar maksimal, atau persentase; tidak pernah diperbesar).
- Menampilkan ukuran sebelum dan sesudah serta persen hemat per gambar. Bila hasil lebih besar dari aslinya, gambar asli dipertahankan dan ditandai "sudah optimal".
- Metadata (lokasi, kamera, EXIF) otomatis hilang karena gambar di-encode ulang; ini ditampilkan sebagai catatan privasi.
- Keluaran: satu berkas bila satu gambar, selain itu ZIP.
- PNG bersifat lossless sehingga hemat ukurannya terbatas; aplikasi menyarankan JPG atau WebP untuk foto.

## 5. Batas dan penanganan galat

| Hal | Batas | Perilaku |
|---|---|---|
| Ukuran satu berkas | 50 MB | Ditolak dengan pesan jelas |
| Total berkas sekali proses | 200 MB (peringatan di 100 MB) | Peringatan lalu boleh lanjut atau batal |
| Halaman PDF | 300 | Ditolak; peringatan di 150 halaman untuk HP |
| Jumlah gambar | 40 | Ditolak kelebihannya |
| Piksel gambar hasil decode | 16 megapiksel | Otomatis diturunkan agar muat |
| PDF berpassword | tidak didukung | "PDF ini terkunci password dan belum bisa diproses." |
| Tipe berkas | dicek dari isi berkas (magic bytes), bukan hanya ekstensi | Tipe tak dikenal ditolak |
| Format HEIC | tergantung browser | Bila browser tak bisa membacanya, tampil pesan dan saran mengubah format di pengaturan kamera |
| WebP di Safari | encode WebP tak selalu didukung | Opsi WebP dinonaktifkan dengan keterangan bila tidak didukung |

Proses panjang menampilkan progres per berkas/halaman dan tombol **Batal**. Navigasi ke halaman lain menghentikan proses dan membersihkan memori.

## 6. Keamanan dan privasi

- Tidak ada endpoint yang menerima unggahan berkas untuk fitur Alat; diuji dengan memeriksa daftar route.
- Pustaka (pdf-lib, pdf.js, JSZip) disimpan di `public/assets/vendor/` dengan versi tetap (rilis stabil minimal 14 hari), lisensi disertakan, dan **checksum SHA-256** dicatat di `docs/vendor.md` serta diperiksa oleh test.
- Nama berkas hasil dibersihkan (tanpa path atau karakter terlarang). Berkas hasil dibuat sebagai Blob dan alamat sementaranya dilepas setelah dipakai.
- Tidak ada `eval` atau pemuatan skrip dari luar domain saat memproses.
- Hanya dua akun Pawgress yang bisa membuka halaman Alat (wajib login).

## 7. Performa dan hosting

- **Penyimpanan hosting:** aset pustaka dan kode sekitar 3-4 MB total, sekali saja. Tanpa tabel database, tanpa berkas unggahan, tanpa PDF yang tersimpan.
- **Server:** tidak ada beban CPU maupun memori tambahan; semua kerja di perangkat pengguna. Tidak ada paket Composer baru, jadi inode tidak bertambah.
- **Deploy:** fase ini tidak punya migrasi database. Cukup deploy biasa.
- **Perangkat:** HP dengan memori kecil bisa kewalahan untuk PDF yang sangat besar; karena itu ada batas dan peringatan, pemrosesan berurutan (satu per satu), dan pembersihan memori setelah tiap berkas.

## 8. Keterbatasan yang diketahui

- Penanda (bookmark), tautan internal, dan formulir interaktif PDF tidak dipertahankan saat menggabung atau memisah.
- Rendering halaman PDF yang sangat kompleks bisa lambat di HP lama.
- iPhone memiliki batas memori kanvas yang lebih ketat dan menangani unduhan berkas dengan cara berbeda (berkas muncul di panel unduhan Safari). Alat menyediakan cadangan "buka di tab baru".
- Hasil kompres PNG terbatas karena formatnya lossless.

## 9. Rencana tahapan

Detail prompt ada di `prompt-fase5.md`. Satu task = satu commit yang langsung di-push. Fase ini tidak menyentuh database, jadi tidak perlu backup khusus sebelum deploy (backup rutin tetap jalan).

| Task | Isi | Titik uji (tag saran) |
|---|---|---|
| 23 | Fondasi Alat: menu, hub, pustaka lokal, modul bersama | |
| 24 | Gabung PDF dan Gambar ke PDF | **L** (`v2.1`) |
| 25 | Pisah PDF dan Atur halaman PDF | |
| 26 | PDF ke Gambar | **M** (`v2.2`) |
| 27 | Alat Gambar (kompres/ukuran/format) dan penutup | **N** (`v2.3`) |

Nomor tag menyesuaikan tag terakhir yang kamu pakai.

## 10. Risiko dan catatan

| Risiko | Penanganan |
|---|---|
| Tab HP kehabisan memori | Batas ukuran/halaman, proses berurutan, bersihkan kanvas dan Blob, tombol Batal |
| Pustaka berubah atau disusupi | Versi tetap, sumber resmi, checksum dicatat dan diuji |
| Worker pdf.js gagal karena beda origin | Pustaka di-host sendiri (origin sama) |
| Modul JS hanya berjalan sekali dengan Turbo | Skrip halaman klasik yang memanggil `import()` dan `init()` tiap `turbo:load` |
| Foto kamera miring | Baca orientasi EXIF dan terapkan saat memasukkan ke PDF |
| Harapan terlalu tinggi (setara iLovePDF) | Daftar non-tujuan dan keterbatasan ditulis jelas di halaman hub |

## 11. Keputusan

1. Hanya alat berbasis browser (Fase A); konversi Office ditunda dan tetap memakai layanan lain.
2. Tanpa unggahan, tanpa penyimpanan, tanpa riwayat berkas.
3. Pustaka di-host sendiri dengan versi tetap dan checksum.
4. Tanpa XP atau statistik.
5. Nama fitur: **Alat** (ikon kunci inggris); maskot tetap Wabul.
