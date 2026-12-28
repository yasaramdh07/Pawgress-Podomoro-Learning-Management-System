# Prompt Pawgress Fase 5b (Kompres Dokumen) untuk Antigravity

Versi 1.6 · 28 Desember 2026 · Taruh di repo sebagai `docs/prompt-fase5b.md`. Melengkapi `prompt-fase5.md`, tidak menggantikannya.

## Cara pakai

1. Taruh `prd-fase5b.md`, `desain-fase5b.md`, dan `prompt-fase5b.md` di `docs/`, lalu commit dan push.
2. Tambahkan blok **Aturan tambahan Fase 5b** (di bawah) ke `AGENTS.md`, di bawah aturan Fase 5.
3. Syarat: Fase 5 (Task 23-27) sudah selesai, sehingga modul `public/assets/js/tools/core/`, komponen Blade alat, dan pustaka vendor (pdf-lib, pdf.js, JSZip) sudah ada. **Tidak ada pustaka, tabel, migrasi, atau paket Composer baru.**
4. Kerjakan berurutan: **28 → 29**. Satu task = satu prompt = satu commit yang langsung di-push.
5. Titik uji: O setelah 28, P setelah 29. Tag saran `v2.4` dan `v2.5`; sesuaikan dengan tag terakhirmu.
6. Setiap task wajib lulus `docs/mobile-checklist.md`. Uji di HP asli.
7. **Siapkan berkas uji dari sekarang** (pakai berkas sendiri, jangan masukkan ke repo): PDF hasil scan aplikasi kamera/CamScanner (gambar JPEG), PDF dari Word yang hanya teks, PDF berisi banyak gambar/foto, PDF dengan gambar bertransparansi, PDF scan hitam-putih (JBIG2/CCITT), PDF berpassword, PDF 100+ halaman, PPTX berisi banyak foto, PPTX berisi screenshot PNG, DOCX dengan foto, XLSX dengan gambar, berkas .doc lama, dan satu PPTX berisi video.

---

## Aturan tambahan Fase 5b (salin ke `AGENTS.md`)

````text
FASE 5b (KOMPRES DOKUMEN): ATURAN TAMBAHAN
- Docs tambahan: docs/prd-fase5b.md dan docs/desain-fase5b.md. Semua aturan Fase 5 tetap berlaku (hanya di browser, tanpa unggahan, tanpa penyimpanan nama/isi berkas, route /alat hanya GET, pustaka di-host sendiri dengan checksum, skrip entri klasik dengan turbo:load dan turbo:before-cache, pembersihan memori).
- Tidak menambah pustaka. Gunakan ulang pdf-lib, pdf.js, dan JSZip yang sudah ada di public/assets/vendor/. Periksa API versi yang terpasang di berkas vendor (jangan menebak dari ingatan).
- Berkas asli TIDAK PERNAH diubah atau ditimpa. Hasil selalu berkas baru bernama <nama>-kecil.<ekstensi>. Bila hasil tidak lebih kecil daripada aslinya, buang hasil dan laporkan "Sudah optimal".
- Setiap hasil WAJIB diverifikasi sebelum ditawarkan untuk diunduh. PDF: muat ulang dengan pdf-lib dan render halaman pertama dengan pdf.js tanpa galat dan bukan kanvas kosong. Office: muat ulang dengan JSZip dan pastikan [Content_Types].xml serta bagian utama format masih ada. Bila verifikasi gagal, buang hasil dan beri tahu pengguna.
- Semua parameter tingkat kompres (kualitas, sisi terpanjang, skala raster) berada di SATU modul konfigurasi (core/compress-levels.js) sesuai tabel PRD 3.2, bukan tersebar di kode.
- Logika murni (parameter tingkat, tangga percobaan target ukuran, keputusan ganti gambar, kelayakan gambar PDF dari dictionary berupa objek biasa, kelayakan media Office, hitung dimensi hasil, validasi struktur ZIP Office, ringkasan hasil) berada di modul ES tanpa DOM dengan test node --test di tests/js/.
- Perlindungan zip bomb untuk berkas Office: batas 1.000 entri, total ukuran terdekompresi 500 MB, tolak nama entri yang mengandung path traversal (.. atau diawali /), dan hentikan sebelum mendekompres bila batas terlampaui.
- Proses berurutan (satu gambar/halaman per waktu), progres dua tingkat (percobaan dan item), tombol Batal yang benar-benar menghentikan pekerjaan, maksimal 4 percobaan penuh per berkas, dan pembersihan memori (tutup ImageBitmap, kecilkan kanvas ke 0x0, hancurkan dokumen pdf.js) setelah tiap item.
- Teks UI Indonesia sesuai tabel microcopy docs/desain-fase5b.md bagian 5.
````

---

## Task 28: Kompres dokumen untuk PDF

**Commit:** `feat(task-28): kompres dokumen pdf dengan target ukuran`

````text
Kerjakan Task 28: alat "Kompres dokumen" untuk PDF. Baca docs/prd-fase5b.md bagian 3.1-3.4, 3.6, dan 4-6 dan docs/desain-fase5b.md bagian 2 dan 3. Gunakan modul dan komponen dari Task 23-27. Setelah selesai, ikuti docs/mobile-checklist.md.

Kerjakan:
1. Halaman /alat/kompres-dokumen (GET saja, wajib login), kartu baru di hub (ikon compress-doc), tautan silang dengan Alat Gambar (desain-fase5b.md 3.1), dan skrip entri klasik sesuai pola Fase 5. Dropzone menerima PDF, PPTX, DOCX, XLSX (maks. 10 berkas); pada task ini hanya PDF yang diproses, sementara jenis Office dikenali tetapi ditandai "Segera" di barisnya dan dilewati.
2. core/compress-levels.js: tiga tingkat (Seimbang, Hemat, Sangat hemat) dengan parameter PRD 3.2 (kualitas JPEG, sisi terpanjang maksimal, skala dan kualitas mode raster), tangga percobaan untuk target ukuran (tingkat dari ringan ke hemat; opsional lanjut ke tangga raster bila diizinkan), dan fungsi murni yang memilih langkah berikutnya berdasarkan ukuran hasil terhadap target (maks. 4 percobaan penuh).
3. UI sesuai desain-fase5b.md: pemilih target ukuran (chip 1/2/5/10 MB dan "Lain" dengan kolom angka), pemilih tingkat (redup bila target diisi), kotak centang "Boleh jadikan gambar jika perlu" (bawaan mati) dengan keterangan dan banner peringatan, baris berkas dengan status, panel progres dua tingkat ("Percobaan i dari n: tingkat" dan "Gambar/Halaman k dari m") dengan Batal, serta kartu hasil per berkas dengan dua bar sebelum-sesudah.
4. Strategi 1 "Hemat gambar" (bawaan) dengan pdf-lib: muat PDF, telusuri semua objek tidak langsung (context.enumerateIndirectObjects), dan untuk setiap stream gambar yang LAYAK ganti isinya. Kelayakan dicek di fungsi murni dari dictionary objek biasa (Subtype /Image; Filter tunggal /DCTDecode; ColorSpace /DeviceRGB; BitsPerComponent 8; tidak ada /Decode, /Mask, atau /ImageMask; bukan SMask itu sendiri). Gambar lain dilewati dan dihitung per alasan (JBIG2, CCITT, JPEG2000, CMYK/berpalet, bertopeng, dll.). Untuk tiap gambar layak: decode byte JPEG mentah lewat createImageBitmap(new Blob([bytes], {type: 'image/jpeg'}), {imageOrientation: 'none'}) (orientasi EXIF diabaikan seperti pembaca PDF), turunkan skala bila sisi terpanjang melebihi batas tingkat (tidak pernah memperbesar, batas 16 megapiksel), encode ulang ke JPEG lewat kanvas, dan GANTI hanya bila hasilnya minimal 10% lebih kecil. Saat mengganti: buat PDFRawStream baru dengan dictionary yang diperbarui (Width, Height, Length, ColorSpace DeviceRGB, BitsPerComponent 8, Filter DCTDecode; hapus DecodeParms) dan pasang ke referensi yang sama. Pertahankan referensi SMask apa adanya. Simpan dengan pdf-lib. Laporkan jumlah gambar dikecilkan dan dilewati beserta alasannya.
5. Strategi 2 "Jadikan gambar" (hanya bila pengguna mencentang opsinya, atau tangga target sudah habis dengan strategi 1 dan opsi dicentang): render tiap halaman dengan pdf.js pada skala tingkat (dibatasi 16 megapiksel; latar putih), encode JPEG sesuai kualitas tingkat, lalu susun PDF baru dengan pdf-lib yang ukuran halamannya sama dengan halaman asli (dalam poin) dan gambar memenuhi halaman. Tampilkan peringatan bahwa teks tidak bisa dipilih lagi sebelum dan sesudah proses.
6. Target ukuran: jalankan tangga bertahap, berhenti begitu ukuran hasil <= target, gunakan estimasi dari beberapa halaman/gambar sampel untuk memilih tingkat awal bila PDF besar, simpan hasil terkecil yang pernah berhasil, dan bila target tidak tercapai tampilkan hasil terkecil dengan status "Belum mencapai {target}" disertai saran "Pisah PDF" (tautan ke /alat/pisah-pdf) dan "Izinkan jadikan gambar".
7. Verifikasi hasil sesuai aturan Fase 5b sebelum menyediakan unduhan. Hasil yang tidak lebih kecil dari asli dibuang dengan status "Sudah optimal". Nama hasil <nama>-kecil.pdf; ZIP bila lebih dari satu berkas berhasil.
8. PDF berpassword ditolak dengan pesan jelas tanpa menggagalkan berkas lain. Galat per berkas tidak menghentikan berkas lain.
9. Simpan hanya preferensi (tingkat terakhir, target terakhir, status kotak centang) di localStorage.

Test node --test: parameter tingkat (nilai sesuai PRD, urutan ringan ke hemat), pemilih langkah tangga (target tercapai di percobaan 1/2/3, tidak tercapai, batas 4 percobaan, izin raster mati vs hidup), keputusan ganti gambar (hemat 9% tidak diganti, 10% diganti, hasil lebih besar tidak diganti), kelayakan gambar PDF (DCT RGB 8-bit layak; Gray, CMYK, Indexed, JBIG2, CCITT, JPX, Mask, ImageMask, Decode, filter ganda tidak layak), hitung dimensi hasil (tanpa memperbesar, batas 16 MP, gambar sangat panjang), dan ringkasan hasil per status. PHPUnit: halaman merender, route /alat tetap GET saja, hub memuat kartu baru.

Selesai bila: PDF scan 10 MB menjadi di bawah target dengan teks tetap utuh (bila ada), PDF teks saja dilaporkan sudah optimal bukan diperbesar, mode jadikan gambar hanya jalan atas persetujuan, hasil selalu lolos verifikasi atau dibuang, tidak ada permintaan jaringan yang membawa berkas, dan semua test lulus.
````

**Uji manual (Titik uji O):** kecilkan PDF scan ke target 2 MB dan buka hasilnya di HP dan laptop (gambar tidak boleh berwarna aneh atau terbalik); coba PDF teks saja (harus "Sudah optimal"); coba target yang mustahil (harus menampilkan hasil terkecil dan saran); centang "jadikan gambar" lalu pastikan teks memang tidak bisa dipilih dan ukuran turun jauh; coba PDF berpassword; batalkan di tengah percobaan. Pantau tab Network: tidak ada permintaan yang membawa berkas. Beri tag `v2.4`.

---

## Task 29: Dukungan PPTX, DOCX, XLSX dan penutup

**Commit:** `feat(task-29): kompres pptx docx xlsx dan penutup fase 5b`

````text
Kerjakan Task 29: tambahkan dukungan dokumen Office ke alat Kompres dokumen dan tutup Fase 5b. Baca docs/prd-fase5b.md bagian 3.5, 3.6, 4, dan 8 dan docs/desain-fase5b.md. Setelah selesai, ikuti docs/mobile-checklist.md.

Kerjakan:
1. Deteksi dan validasi berkas Office dari isi: tanda tangan ZIP (PK\x03\x04) dan struktur format (PPTX harus memuat [Content_Types].xml dan ppt/presentation.xml; DOCX memuat word/document.xml; XLSX memuat xl/workbook.xml). Tolak dengan pesan sesuai microcopy: format lama berbasis OLE (tanda tangan D0CF11E0), berkas bermakro (.pptm/.docm/.xlsm), berkas terenkripsi, dan tipe lain. Fungsi validasi struktur berupa fungsi murni yang menerima daftar nama entri ZIP dan mengembalikan jenis dokumen atau alasan penolakan.
2. Perlindungan zip bomb: sebelum mendekompres, periksa jumlah entri dan total ukuran terdekompresi dari metadata JSZip terhadap batas (1.000 entri dan 500 MB), tolak nama entri dengan path traversal, dan hentikan bila terlampaui dengan pesan "Struktur berkas ini tidak wajar, jadi tidak diproses."
3. Pemrosesan dengan JSZip: iterasi hanya entri di ppt/media/, word/media/, atau xl/media/. JPEG (.jpg/.jpeg): decode dengan createImageBitmap (imageOrientation 'none'), LEWATI bila memiliki tag orientasi EXIF selain 1 (gunakan pembaca orientasi EXIF dari Task 24), turunkan skala bila sisi terpanjang melebihi batas tingkat (tanpa memperbesar, batas 16 megapiksel), encode ulang JPEG sesuai kualitas tingkat, dan ganti hanya bila hasil minimal 10% lebih kecil. PNG: hanya perkecil resolusi bila sisi terpanjang melebihi batas tingkat, encode tetap sebagai PNG (transparansi terjaga), ganti hanya bila hasilnya lebih kecil. Semua format lain (GIF, EMF, WMF, SVG, TIFF, BMP, video, audio) tidak disentuh. Nama entri, format, dan seluruh bagian XML tetap sama; JANGAN mengubah relasi atau tipe konten.
4. Kemas ulang dengan JSZip (compression DEFLATE level 9, urutan entri sama dengan aslinya, [Content_Types].xml tetap entri pertama). Hasil harus lolos verifikasi Fase 5b (muat ulang, bagian utama masih ada). Hasil yang tidak minimal 5% lebih kecil dari aslinya dibuang dengan status "Sudah optimal". Bila ukuran besar berasal dari video/audio di folder media, tampilkan pesan khusus.
5. Target ukuran dan tiga tingkat bekerja sama seperti PDF (tangga percobaan, maksimal 4 percobaan, hasil terkecil dilaporkan bila target tidak tercapai). Opsi "jadikan gambar" tidak berlaku untuk Office dan disembunyikan bila hanya ada berkas Office.
6. Kartu hasil Office menampilkan jumlah gambar dikecilkan dan dilewati serta banner "Buka hasilnya di PowerPoint/Word/Excel dulu sebelum dikirim." Baris berkas Office menampilkan jumlah gambar dan ukuran.
7. Penutup Fase 5b: tinjau halaman di 360, 390, 412, dan 768 px dengan docs/mobile-checklist.md; periksa aksesibilitas (desain-fase5b.md bagian 6); pastikan tidak ada permintaan jaringan yang membawa berkas atau nama berkas; perbarui docs/alat-uji-manual.md dengan skenario kompres (daftar berkas uji pada bagian "Cara pakai" prompt ini, target 1/2/5 MB, target mustahil, Batal, berkas lama .doc, PPTX berisi video); perbarui README (fitur Kompres dokumen, keterbatasan) dan pastikan docs/vendor.md tidak berubah (tidak ada pustaka baru).

Test node --test: validasi struktur ZIP Office (PPTX/DOCX/XLSX valid, ZIP biasa bukan Office, entri hilang, nama entri berbahaya, jumlah entri melebihi batas), kelayakan media Office (jpg, jpeg, png layak; gif, emf, wmf, svg, mp4, tidak layak; JPEG berorientasi EXIF 6 dilewati), keputusan ganti (JPEG hemat 9% dan 10%, PNG hasil lebih besar), dan ringkasan hasil Office (dikecilkan, dilewati, sudah optimal, video besar). PHPUnit: halaman merender, route /alat tetap GET saja, checksum vendor tidak berubah.

Selesai bila: PPTX berisi foto menjadi jauh lebih kecil dan tetap terbuka normal di PowerPoint/WPS/LibreOffice dengan tata letak yang sama, DOCX dan XLSX bergambar juga, berkas lama dan bermakro ditolak dengan pesan jelas, tidak ada permintaan jaringan yang membawa berkas, dan semua test lulus.
````

**Uji manual (Titik uji P):** kecilkan PPTX berisi foto ke target 5 MB lalu buka di PowerPoint (atau WPS/LibreOffice) dan periksa tiap slide: posisi, potongan gambar, dan ukuran gambar harus sama dengan aslinya; ulangi untuk DOCX dan XLSX; coba PPTX berisi video (harus ada pesan khusus); coba berkas .doc lama (ditolak). Kirim hasilnya ke portal tugas yang sebenarnya satu kali sebagai uji akhir. Beri tag `v2.5`.

---

## Catatan

- Jika agent terlalu banyak mengerjakan sekaligus, minta dia memecah pekerjaan task itu jadi langkah dalam satu commit, bukan menambah scope.
- Jika hasil PDF berwarna aneh atau gambar tampak terbalik, minta agent menambah berkas uji yang sama sebagai kasus test dan memperketat kelayakan gambar (lebih baik melewati gambar daripada merusaknya).
- Jangan menaruh dokumen tugas asli ke repo, termasuk sebagai berkas uji.
