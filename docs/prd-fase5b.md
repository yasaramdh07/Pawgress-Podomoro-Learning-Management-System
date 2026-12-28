# PRD Pawgress Fase 5b: Kompres Dokumen

Versi 1.6 · 28 Desember 2026 · Pemilik produk: Ilyasa · Status: disetujui, siap dikerjakan

Taruh di repo sebagai `docs/prd-fase5b.md`. Dokumen ini **melengkapi** `prd-fase5.md` (fitur Alat). Semua prinsip Fase 5 tetap berlaku: pemrosesan hanya di browser, tanpa unggahan, tanpa penyimpanan berkas, pustaka di-host sendiri, dan batas ukuran yang sama. Tampilan mengikuti `desain-fase5.md` dan `desain-fase5b.md`.

## 1. Ringkasan

Pasangan pengguna meminta fitur untuk **mengecilkan ukuran file belajar** agar bisa dikirim ke portal tugas yang punya batas ukuran. Cakupannya **dokumen**: PDF, PowerPoint (.pptx), Word (.docx), dan Excel (.xlsx). Video dan audio tidak termasuk. Kompres gambar sudah ada di Alat Gambar (Task 27).

Satu alat baru: **Kompres dokumen**. Pengguna memilih berkas, memilih seberapa kecil (tiga tingkat) atau mengetik **target ukuran** ("maksimal 2 MB"), lalu aplikasi mencoba bertahap sampai target tercapai atau melaporkan hasil terkecil yang bisa dicapai.

## 2. Tujuan dan non-tujuan

**Tujuan**

- Membuat dokumen tugas muat di bawah batas ukuran portal dengan sesedikit mungkin kehilangan kualitas.
- Jujur soal konsekuensi tiap cara (misalnya teks PDF tidak bisa dipilih lagi pada mode tertentu).
- Tetap sepenuhnya di perangkat: tanpa unggahan dan tanpa beban server.

**Non-tujuan**

- Video, audio, dan format arsip selain dokumen di atas.
- Format lama .doc, .ppt, .xls dan versi bermakro (.docm, .pptm, .xlsm); berkas terenkripsi atau berpassword.
- Kompres di server (Ghostscript atau LibreOffice), OCR, atau penyuntingan isi dokumen.
- Menimpa berkas asli. Hasil selalu berkas baru.

## 3. Aturan produk

### 3.1 Masukan dan batas

- PDF, PPTX, DOCX, XLSX; maksimal 10 berkas per proses, masing-masing diproses dan diunduh sendiri (ZIP bila lebih dari satu).
- Batas sama dengan Fase 5: 50 MB per berkas, 200 MB total, PDF maksimal 300 halaman.
- Tipe divalidasi dari isi berkas. Berkas Office harus berformat ZIP dan memuat bagian khas formatnya (`ppt/`, `word/`, atau `xl/` beserta `[Content_Types].xml`). Format lama (OLE) ditolak dengan saran "Simpan ulang sebagai .docx/.pptx/.xlsx".

### 3.2 Tiga tingkat

Nilai awal berikut boleh disesuaikan setelah uji nyata, selama tetap tersimpan di satu tempat konfigurasi.

| Tingkat | Kualitas JPEG | Sisi terpanjang gambar maks. | Mode "jadikan gambar" (skala, kualitas) |
|---|---|---|---|
| Seimbang | 0,75 | 2000 px | 1,5x (±108 dpi), 0,75 |
| Hemat | 0,60 | 1400 px | 1,25x (±90 dpi), 0,60 |
| Sangat hemat | 0,45 | 1000 px | 1,0x (72 dpi), 0,45; teks bisa tampak buram |

### 3.3 Target ukuran

- Kolom opsional "Maksimal ukuran (MB)" dengan pilihan cepat 1, 2, 5, 10 MB dan isian sendiri.
- Bila diisi, aplikasi mencoba tingkat dari yang paling ringan ke yang paling hemat, berhenti begitu hasilnya di bawah target, maksimal **4 percobaan penuh** per berkas. Pemilihan tingkat awal boleh dibantu estimasi dari beberapa halaman/gambar sampel agar tidak membuang waktu di HP.
- Bila tidak tercapai, tampilkan hasil terkecil yang berhasil dibuat beserta saran ("Belum mencapai 2 MB. Coba pisah PDF jadi beberapa bagian lewat Pisah PDF.").
- Tanpa target, pengguna memilih satu tingkat secara manual.

### 3.4 PDF: dua strategi

1. **Hemat gambar (bawaan).** Gambar JPEG di dalam PDF dikompres ulang (kualitas dan sisi terpanjang sesuai tingkat), sedangkan teks dan grafik vektor tidak disentuh sehingga teks tetap bisa dipilih dan dicari. Hanya gambar yang aman diganti: JPEG (DCTDecode) dengan ruang warna DeviceRGB, 8 bit, tanpa `Decode`, `Mask`, atau `ImageMask`. Gambar lain (JBIG2, CCITT, JPEG2000, CMYK, berpalet, bertopeng) dilewati dan dilaporkan. Sebuah gambar hanya diganti bila hasilnya minimal 10% lebih kecil. Gambar bertopeng alfa lewat `SMask` boleh diganti karena resolusi `SMask` terpisah dari gambar dasarnya.
2. **Jadikan gambar (opsional, perlu persetujuan).** Tiap halaman dirender (pdf.js) lalu disusun menjadi PDF baru dari gambar JPEG berukuran halaman asli. Hasil paling kecil dan berlaku untuk semua PDF, **tetapi teks tidak bisa lagi dipilih atau dicari**, dan PDF yang isinya hanya teks bisa menjadi lebih besar. Hanya dipakai bila pengguna mencentang "Boleh jadikan gambar jika perlu" (bawaan mati) dan strategi 1 tidak mencapai target, atau bila pengguna memilihnya langsung.

Setelah selesai, hasil diverifikasi: dimuat ulang dengan pdf-lib dan halaman pertama dirender dengan pdf.js. Bila gagal atau kosong, hasil dibuang dan pengguna diberi tahu.

### 3.5 Office (PPTX, DOCX, XLSX)

- Berkas dibuka sebagai ZIP (JSZip). Hanya gambar di folder media (`ppt/media/`, `word/media/`, `xl/media/`) yang diproses; bagian lain disalin apa adanya lalu dikemas ulang dengan kompresi DEFLATE.
- **JPEG:** dikecilkan (sisi terpanjang dan kualitas sesuai tingkat), tetap berformat JPEG. JPEG yang membawa tag orientasi EXIF selain 1 dilewati agar tampilan tidak berubah.
- **PNG:** hanya diperkecil resolusinya bila sisi terpanjang melebihi batas, tetap berformat PNG (transparansi terjaga); diganti hanya bila hasilnya lebih kecil. Mengubah PNG menjadi JPEG tidak dilakukan karena memerlukan perubahan relasi dan tipe konten di dalam dokumen.
- Format lain di folder media (GIF, EMF, WMF, SVG, TIFF, BMP, video, audio) tidak disentuh. Ukuran tampil gambar di dokumen tidak berubah karena ditentukan oleh XML, bukan oleh jumlah piksel.
- Dilaporkan: berapa gambar dikecilkan dan berapa dilewati. Bila ukuran besar berasal dari video/audio tersemat, ditulis "Berkas ini besar karena video/audio di dalamnya, yang tidak bisa dikompres di sini."
- Berkas Office hasil tidak bisa divalidasi penuh di browser. Sebelum dikirim, pengguna disarankan membukanya di Word/PowerPoint/Excel; banner pengingat tampil di kartu hasil.

### 3.6 Hasil

- Per berkas: ukuran sebelum dan sesudah, persen hemat, tingkat atau strategi yang dipakai, dan status: **Berhasil**, **Target belum tercapai**, **Sudah optimal** (hasil tidak lebih kecil sehingga asli dipertahankan), atau **Dilewati** (dengan alasan).
- Nama hasil `<nama>-kecil.<ekstensi>`; berkas asli tidak pernah berubah.
- Peringatan konsekuensi ditulis jelas sebelum memproses (teks tidak bisa dipilih pada mode "jadikan gambar").

## 4. Keamanan dan privasi

Sama dengan Fase 5: tidak ada route atau permintaan jaringan yang membawa berkas, tidak ada penyimpanan nama atau isi berkas, semua route di bawah `/alat` hanya GET, pustaka yang sudah ada (pdf-lib, pdf.js, JSZip) dipakai ulang tanpa menambah pustaka baru, dan nama berkas hasil dibersihkan. Pembukaan berkas ZIP Office harus memeriksa jumlah entri dan total ukuran terdekompresi (batas wajar, misalnya 1.000 entri dan 500 MB) untuk mencegah "zip bomb", serta menolak nama entri dengan path traversal.

## 5. Performa dan hosting

- Tidak ada beban server, tabel baru, migrasi, atau paket baru; hanya kode JS dan satu halaman tambahan (beberapa puluh KB).
- Di HP, kompres PDF yang sangat besar atau banyak percobaan bisa lama. Ada progres per percobaan ("Percobaan 2 dari 4: Hemat"), tombol Batal, estimasi sampel, pemrosesan berurutan, dan pembersihan memori setelah tiap gambar atau halaman.

## 6. Keterbatasan yang diketahui

- Hasil tidak setara kompresor khusus: gambar non-JPEG di dalam PDF tidak dikecilkan pada strategi 1.
- PDF scan hitam-putih (JBIG2/CCITT) sudah sangat kecil dan akan dilaporkan "sudah optimal".
- Pada mode "jadikan gambar" teks tidak bisa dipilih lagi dan tanda tangan digital atau formulir hilang.
- Berkas Office hasil kompres tidak dapat diuji di browser; ada kecil kemungkinan aplikasi tertentu mengeluhkan struktur berkas.

## 7. Rencana tahapan

Detail prompt ada di `prompt-fase5b.md`. Satu task = satu commit yang langsung di-push. Tanpa migrasi, jadi tidak perlu backup khusus.

| Task | Isi | Titik uji (tag saran) |
|---|---|---|
| 28 | Alat "Kompres dokumen" untuk PDF (dua strategi, tiga tingkat, target ukuran) | **O** (`v2.4`) |
| 29 | Tambah dukungan PPTX, DOCX, XLSX ke alat yang sama dan penutup | **P** (`v2.5`) |

Syarat: Fase 5 (Task 23-27) sudah selesai. Nomor tag menyesuaikan tag terakhir yang kamu pakai.

## 8. Risiko

| Risiko | Penanganan |
|---|---|
| PDF hasil rusak atau kosong | Verifikasi pdf-lib dan render halaman pertama pdf.js; hasil dibuang bila gagal |
| Gambar PDF berwarna salah (CMYK, berpalet, bertopeng) | Daftar putih jenis gambar yang diganti; sisanya dilewati |
| Office hasil gagal dibuka | Hanya media yang diubah, format tidak berubah, banner "cek hasil sebelum dikirim", berkas asli tak tersentuh |
| Memori HP habis | Proses berurutan, batas ukuran/halaman, maksimal 4 percobaan, Batal |
| Pengguna kaget teks PDF tak bisa dipilih | Mode "jadikan gambar" bawaan mati, peringatan jelas |
| Zip bomb pada berkas Office | Batas entri dan ukuran terdekompresi, tolak path traversal |

## 9. Keputusan

1. Cakupan: PDF, PPTX, DOCX, XLSX. Tanpa video dan audio.
2. Satu alat "Kompres dokumen" dengan tiga tingkat dan target ukuran.
3. Strategi PDF bawaan "hemat gambar" (teks tetap); "jadikan gambar" hanya atas persetujuan pengguna.
4. Office: hanya mengecilkan gambar JPEG/PNG di folder media, format tidak diubah.
5. Hasil selalu berkas baru dengan verifikasi; berkas asli tidak pernah ditimpa.
