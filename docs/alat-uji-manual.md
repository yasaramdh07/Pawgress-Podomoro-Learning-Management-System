# Uji Manual Fitur Alat (Fase 5)

Semua alat memproses berkas **di browser**. Dokumen ini adalah daftar periksa uji manual sebelum rilis (HP Android, iPhone bila ada, dan laptop). Uji otomatis (`php artisan test` dan `node --test tests/js/*.mjs`) hanya mencakup logika murni dan render halaman; perilaku browser sungguhan hanya bisa dipastikan lewat uji ini.

## A. Daftar berkas uji

| Kode | Berkas | Cara mendapatkan | Dipakai untuk |
|---|---|---|---|
| P1 | PDF 1 halaman | Cetak satu halaman apa saja ke PDF | Semua alat PDF, kasus batas minimum |
| P100 | PDF 100+ halaman (usahakan 120) | Gabungkan beberapa PDF kuliah, atau cetak dokumen panjang | Thumbnail malas, peringatan 150 halaman, memori |
| P300 | PDF 301 halaman | Gabungkan PDF sampai lebih dari 300 halaman | Batas 300 halaman harus ditolak |
| PLOCK | PDF berpassword | Simpan PDF dengan password (Word/LibreOffice > Ekspor PDF > enkripsi) | Penolakan berpassword |
| PSCAN | PDF hasil scan (tanpa teks, tiap halaman berupa gambar, sebagian halaman diputar) | Scan dokumen lewat aplikasi pemindai HP | Atur halaman (atribut Rotate), PDF ke Gambar |
| IEXIF | Foto kamera miring (HP dipegang miring/lanskap, ber-EXIF orientasi 6 atau 8) | Ambil foto dengan kamera HP | Gambar ke PDF dan alat Gambar |
| I48 | Foto 48 MP | Kamera HP mode resolusi tinggi | Batas 16 megapiksel diturunkan otomatis |
| IPNG | PNG transparan | Ekspor logo transparan dari aplikasi desain | Latar putih saat ke JPG, hemat PNG |
| IWEBP | Berkas WebP | Simpan gambar dari web sebagai WebP | Decode WebP, encode WebP |
| IHEIC | Foto HEIC | Foto dari iPhone (format efisien tinggi) | Pesan HEIC bila browser tidak bisa membaca |
| BIG60 | Berkas 60 MB | Gabungkan PDF/ gambar besar, atau `fsutil file createnew besar.pdf 62914560` lalu beri header PDF | Penolakan 50 MB per berkas |
| FAKE | Tipe berkas palsu | Ganti nama `dokumen.txt` menjadi `dokumen.pdf` dan `.exe` menjadi `.jpg` | Validasi magic bytes |
| PCAM | PDF hasil scan kamera/CamScanner (gambar JPEG berwarna) | Scan catatan/tugas beberapa halaman lewat CamScanner/Adobe Scan | Kompres dokumen PDF (Hemat gambar) |
| PTEXT | PDF dari Word yang hanya teks murni | Ekspor dokumen teks tanpa gambar dari Word ke PDF | Kompres dokumen PDF ("Sudah optimal") |
| PPHOTO | PDF berisi banyak foto beresolusi tinggi | Ekspor dokumen/slide bergambar penuh ke PDF | Target ukuran 1/2/5 MB pada PDF |
| PALPHA | PDF dengan gambar bertransparansi (`SMask`) | Ekspor desain dengan PNG bayangan/alfa ke PDF | Kompres PDF tetap menjaga `SMask` |
| PBW | PDF scan hitam-putih (`JBIG2` / `CCITT`) | Scan dokumen mode B&W 1-bit di mesin fotokopi/scanner | Gambar non-JPEG dilewati & dilaporkan "Sudah optimal" |
| PPPTX | PPTX berisi banyak foto kamera | Masukkan 10+ foto HP ke slide PowerPoint lalu simpan `.pptx` | Kompres PPTX ke target 5 MB |
| PPPTXPNG | PPTX berisi screenshot PNG besar | Tempel beberapa tangkapan layar penuh (2560px+) ke slide `.pptx` | Perkecil resolusi PNG sambil menjaga transparansi |
| PDOCX | DOCX dengan foto | Masukkan beberapa foto besar ke laporan Word `.docx` | Kompres DOCX dengan tata letak tetap utuh |
| PXLSX | XLSX dengan gambar | Sisipkan foto/bukti ke lembar kerja Excel `.xlsx` | Kompres XLSX dengan lembar tetap utuh |
| OLDOC | Berkas `.doc` / `.ppt` / `.xls` lama (OLE2) | Simpan dokumen sebagai "Word 97-2003 Document (.doc)" | Penolakan format lama dengan saran simpan ulang |
| MACRO | Berkas bermakro (`.pptm` / `.docm` / `.xlsm`) | Simpan dokumen sebagai Macro-Enabled di Office | Penolakan berkas bermakro |
| PVIDEO | PPTX berisi video tersemat (`.mp4`) | Sisipkan video MP4 10+ MB ke dalam slide `.pptx` | Pesan khusus bahwa ukuran besar berasal dari video/audio |

## B. Skenario per alat

Tandai setiap baris: Lulus / Gagal / Tidak berlaku, beserta perangkat dan browsernya.

### B1. Gabung PDF (`/alat/gabung-pdf`)
1. Pilih P1 dan PSCAN: tombol **Gabung PDF** baru aktif setelah 2 berkas. Urutan diubah dengan Naik/Turun lalu hasil mengikuti urutan itu.
2. Pilih PLOCK bersama berkas lain: PLOCK ditolak dengan "PDF ini terkunci password dan belum bisa diproses." dan berkas lain tetap bisa digabung.
3. Pilih FAKE (`.pdf` palsu): ditolak "bukan berkas yang didukung alat ini".
4. Pilih BIG60: ditolak dengan pesan batas 50 MB.
5. Pilih P300: ditolak dengan pesan batas 300 halaman.
6. Tekan **Batal** di tengah proses: pesan dibatalkan dan tidak ada unduhan.
7. Catatan bookmark/formulir terlihat di halaman.

### B2. Gambar ke PDF (`/alat/gambar-ke-pdf`)
1. IEXIF dengan kualitas **Asli** dan **Hemat**: foto di PDF tegak (tidak miring) pada kedua kualitas.
2. IPNG dengan **Hemat**: latar putih, bukan hitam.
3. IWEBP: masuk ke PDF dengan benar.
4. I48: tidak membuat tab mogok, halaman PDF tetap terbentuk.
5. IHEIC: muncul pesan HEIC dan berkas lain tetap bisa diproses.
6. Tambahkan 41 gambar: kelebihannya ditolak.
7. Di HP: tombol **Foto langsung** membuka kamera.
8. Ukuran halaman **Sesuai gambar** dan orientasi **Otomatis**: pratinjau halaman contoh berubah mengikuti opsi.

### B3. Pisah PDF (`/alat/pisah-pdf`)
1. P100 mode **Rentang** `1-3, 5, 8-10`: tiga berkas dalam ZIP, jumlah halaman sesuai pratinjau.
2. Rentang `1-3, 2-4` (tumpang tindih) dan `150` (di luar jangkauan) menampilkan pesan yang menyebut halaman bermasalah.
3. Mode **Setiap N** dengan N=7 pada PDF 20 halaman: 7, 7, 6 halaman. N=0 ditolak.
4. Mode **Satu per halaman**: jumlah berkas sama dengan jumlah halaman.
5. Satu rentang saja: diunduh langsung sebagai `.pdf`, bukan ZIP.
6. PLOCK ditolak.

### B4. Atur halaman (`/alat/atur-halaman`)
1. P100: thumbnail muncul bertahap saat digulir, HP tidak lag, tidak ada lonjakan memori.
2. PSCAN: halaman yang sudah punya Rotate tampil tegak; putar kanan 4 kali kembali ke posisi awal.
3. Pilih beberapa halaman, hapus, urungkan beberapa langkah (minimal 20 langkah tersimpan).
4. Menghapus semua halaman tidak diizinkan (minimal 1 tersisa).
5. **Ambil terpilih** mengikuti urutan susunan saat ini; **Simpan susunan** menyimpan seluruh dokumen.
6. Geser dengan tombol panah (HP) dan dengan seret (laptop).
7. Tombol bilah bawah tidak menutupi kartu terbawah di 360 px.

### B5. PDF ke Gambar (`/alat/pdf-ke-gambar`)
1. PDF 5 halaman, mode **Semua**: ZIP berisi `-halaman-001` sampai `-005` dengan isi benar.
2. Satu halaman (mode Rentang `2`): gambar diunduh langsung, bukan ZIP.
3. Mode **Pilih manual**: kisi thumbnail dapat digulir dan pilihan tercatat.
4. Ketajaman **Tajam** pada halaman besar: catatan "diturunkan resolusinya" muncul di hasil.
5. PDF 40 halaman di HP: konfirmasi muncul, tab tidak tertutup, ulangi 3 kali tanpa memori menumpuk.
6. PLOCK ditolak.

### B6. Gambar (`/alat/gambar`)
1. IEXIF → JPG: hasil tegak, data lokasi/kamera hilang (periksa dengan penampil EXIF).
2. IPNG → JPG: latar putih. IPNG → PNG: hemat terbatas, saran JPG/WebP tampil.
3. I48: hasil ≤ 16 megapiksel, tanpa crash.
4. Lebar maks 1280 pada foto 4000 px: lebar 1280, rasio terjaga; pada gambar 800 px: ukuran tidak berubah.
5. Persen 50: dimensi separuh.
6. Dua berkas bernama sama (mis. `foto.jpg` dari dua folder): nama hasil `foto.jpg` dan `foto-2.jpg`.
7. JPG kecil sudah optimal dengan format Asli tanpa resize: muncul "Sudah optimal, ukuran asli dipertahankan."
8. WebP dinonaktifkan dengan keterangan bila browser tidak bisa menyimpan WebP (mis. Safari lama).
9. Satu gambar: unduhan langsung; banyak gambar: ZIP.

### B7. Kompres dokumen (`/alat/kompres-dokumen` — Fase 5b)
1. **PDF scan / foto (PCAM & PPHOTO) dengan target `1 MB`, `2 MB`, dan `5 MB`:** tangga percobaan berjalan bertahap (maks. 4 percobaan), berhenti begitu ukuran `<= target`, teks PDF (bila ada) tetap bisa dipilih/dicari, dan berkas `<nama>-kecil.pdf` terbuka normal di HP & laptop tanpa warna aneh atau gambar terbalik.
2. **PDF khusus teks (PTEXT) & scan hitam-putih (PBW):** hasil tidak membesar; berkas dilaporkan **"Sudah optimal"** dan berkas asli dipertahankan.
3. **PDF bertransparansi (PALPHA):** gambar dengan `SMask` tetap punya transparansi halus tanpa latar hitam rusak.
4. **Target mustahil (mis. target `0,2 MB` pada PDF 15 MB tanpa mencentang jadikan gambar):** status **"Belum mencapai ..."** tampil jujur dengan hasil terkecil yang dicapai serta tombol saran **Pisah PDF** dan **Izinkan jadikan gambar**.
5. **Mode "Boleh jadikan gambar jika perlu":** banner peringatan emas tampil sebelum & sesudah proses; ukuran PDF turun jauh dan teks memang tidak bisa dipilih lagi. Saat daftar hanya berisi berkas Office, kotak centang ini otomatis disembunyikan.
6. **PPTX banyak foto (PPPTX) & screenshot PNG (PPPTXPNG) ke target `5 MB`:** hasil `<nama>-kecil.pptx` jauh lebih kecil (minimal hemat >= 5%), muncul banner *"Buka hasilnya di PowerPoint/Word/Excel dulu sebelum dikirim."*, dan saat dibuka di PowerPoint / WPS / LibreOffice tiap slide memiliki posisi, ukuran, serta potongan gambar yang sama persis dengan aslinya.
7. **DOCX bergambar (PDOCX) & XLSX bergambar (PXLSX):** ukuran turun, tata letak halaman/sel tidak bergeser, dan berkas terbuka tanpa peringatan korup.
8. **PPTX berisi video (PVIDEO):** tampil pesan khusus *"Berkas ini besar karena video/audio di dalamnya, yang tidak bisa dikompres di sini."*
9. **Penolakan per baris tanpa menggagalkan berkas lain:** masukkan OLDOC (`.doc` lama), MACRO (`.pptm`/`.docm`), dan PLOCK (berpassword) bersama PDF/PPTX valid — ketiganya ditandai `Dilewati` dengan pesan microcopy yang tepat sementara PDF/PPTX valid tetap selesai diproses.
10. **Tombol Batal di tengah percobaan (mis. pada P100 atau PPPTX besar):** proses berhenti seketika, muncul *"Proses dibatalkan. Tidak ada berkas yang dibuat."*, dan tidak ada berkas setengah jadi yang terunduh.
11. **Uji kirim akhir:** unggah satu hasil `<nama>-kecil.pdf` atau `<nama>-kecil.pptx` yang sudah diperiksa ke portal pengumpulan tugas sungguhan.

## C. Pemeriksaan lintas alat

### C1. Privasi jaringan
1. Buka DevTools > Network, centang **Preserve log**, bersihkan log.
2. Jalankan setiap alat sampai selesai dengan berkas uji.
3. Pastikan **tidak ada** permintaan `POST`/`PUT` dan tidak ada permintaan yang URL, header, atau body-nya memuat nama atau isi berkas. Permintaan yang wajar: halaman `/alat*`, aset `/assets/...` (termasuk `/assets/vendor/...`), dan SVG Wabul.
4. Pastikan tidak ada permintaan ke domain lain saat memproses (pustaka di-host sendiri).

### C2. Penyimpanan
1. DevTools > Application: **Local Storage** hanya boleh berisi kunci `pawgress_tool_prefs:<alat>` berisi opsi (format, kualitas, dsb.), tanpa nama berkas.
2. **Session Storage**, **IndexedDB**, dan **Cache Storage** tidak boleh berisi berkas atau nama berkas dari Alat.

### C3. Memori dan Turbo
1. Buka alat, pilih berkas, pindah ke menu lain lewat navigasi (Turbo), kembali dengan tombol Back: halaman bersih, tidak ada proses yang tetap berjalan, tidak ada gambar lama.
2. Jalankan proses yang sama 5 kali berturut-turut pada HP: memori tab (Task Manager browser) tidak terus naik.

### C4. Mobile (docs/mobile-checklist.md)
Periksa hub dan keenam alat di 360, 390, 412, dan 768 px (potret) plus satu landscape:
- tidak ada scroll horizontal
- bilah aksi bawah tidak menutupi konten terbawah, dan tidak bertabrakan dengan navigasi bawah, mini-player, atau toast
- target sentuh minimal 44 px (tombol Naik/Turun/Hapus, chip, slider)
- input ≥ 16 px (tidak zoom di iOS)
- modal/kotak peringatan tidak melebihi layar

### C5. Aksesibilitas (desain-fase5.md bagian 6)
1. Seluruh alat bisa dioperasikan dengan keyboard: Tab, Enter/Spasi pada dropzone, fokus terlihat (outline emas).
2. Pembaca layar (TalkBack/NVDA): tombol Naik/Turun/Hapus memakai nama berkas; perubahan urutan diumumkan ("... dipindah ke posisi 2"); progres diumumkan per tahap; hasil dan galat diumumkan.
3. Kartu halaman memakai `aria-pressed` dan ikon centang, bukan warna saja.
4. `prefers-reduced-motion` mematikan kedip penanda memuat.

## D. Catatan hasil uji

| Tanggal | Perangkat / browser | Skenario | Hasil | Catatan |
|---|---|---|---|---|
| | | | | |
