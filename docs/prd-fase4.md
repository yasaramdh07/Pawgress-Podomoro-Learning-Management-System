# PRD Pawgress Fase 4: Celengan

Versi 1.4 · 24 Desember 2026 · Pemilik produk: Ilyasa · Status: disetujui, siap dikerjakan

Taruh di repo sebagai `docs/prd-fase4.md`. Dokumen ini **melengkapi** `prd.md`, `prd-fase3.md`, dan dokumen sebelumnya; aturan lama tetap berlaku kecuali disebut di sini. Tampilan mengikuti `desain.md`, `desain-fase3.md` (terutama standar mobile bagian 2), dan `desain-fase4.md`.

## 1. Ringkasan

**Celengan** adalah fitur menabung bareng untuk target bersama: jalan-jalan ke perpusnas atau kampus di luar kota, ngedate, kebutuhan belajar, dan sejenisnya. Pengguna mencatat target, daftar keperluan beserta perkiraan biayanya (opsional), siapa yang menanggung tiap keperluan, lalu setoran masing-masing. Aplikasi menghitung total kebutuhan, kewajiban tiap orang, progres, dan berapa yang perlu disetor, menampilkannya dalam diagram dan tabel, dan bisa mengekspornya ke PDF.

Celengan adalah **pencatat**, bukan dompet: tidak ada uang sungguhan yang berpindah lewat aplikasi.

Alur: **target → keperluan (+ perkiraan biaya + penanggung) → setoran dicatat → progres, diagram, PDF.** Bila target punya tanggal kegiatan, agenda berdua dibuat otomatis.

## 2. Tujuan dan non-tujuan

**Tujuan**

- Mencatat target tabungan berdua dengan cepat, termasuk dari HP.
- Jelas siapa menanggung apa dan siapa sudah menyetor berapa.
- Melihat progres lewat angka, diagram, dan tabel; mengekspor ke PDF.
- Keduanya bebas mengedit, dengan jejak perubahan agar tidak ada salah paham.

**Non-tujuan (Fase 4)**

- Pencatatan pemasukan dan pengeluaran harian umum.
- Integrasi rekening, dompet digital, atau pembayaran.
- Banyak mata uang atau desimal (hanya rupiah bulat).
- Pengingat setor otomatis atau alert otomatis (bisa jadi pengembangan lanjutan).
- Ekspor Excel/CSV, ekspor gabungan banyak target.
- XP, streak, atau leaderboard dari keuangan.

## 3. Istilah

| Istilah | Arti |
|---|---|
| Target | Tujuan menabung (contoh: "Ke Perpusnas Jakarta") |
| Keperluan | Komponen biaya sebuah target (ongkos, makan, tiket) |
| Perkiraan | Biaya rencana sebuah keperluan (opsional) |
| Aktual | Biaya sebenarnya setelah dibayar (opsional, hanya informasi) |
| Penanggung | Siapa yang menanggung sebuah keperluan (satu orang atau berdua dengan persentase) |
| Kewajiban | Total bagian seseorang dari seluruh keperluan |
| Setoran | Catatan uang yang sudah disisihkan seseorang untuk target |
| Tanggal kegiatan | Kapan kegiatannya berlangsung (menjadi agenda berdua) |
| Deadline | Batas waktu uang harus terkumpul |

## 4. Aturan produk

### 4.1 Target

- Isian: judul (wajib), kategori (jalan-jalan, ngedate, belajar, lainnya), catatan, tanggal kegiatan (opsional), deadline menabung (opsional), nominal target manual (opsional).
- Status: **Aktif**, **Tercapai** (otomatis), **Arsip** (manual). Hanya judul yang wajib; keperluan dan budget boleh menyusul.
- Peringatan non-blokir bila deadline jatuh setelah tanggal kegiatan, atau bila tanggal kegiatan sudah lewat.
- Bila tanggal kegiatan diisi dan deadline kosong, aplikasi menyarankan deadline sama dengan tanggal kegiatan tanpa memaksa.

### 4.2 Keperluan dan penanggung

- Tiap keperluan: nama (wajib), perkiraan (opsional), aktual (opsional), dan penanggung.
- Penanggung: **satu orang** (100%), **Berdua 50:50**, atau **Berdua dengan persentase sendiri** (jumlah persentase harus 100).
- Bagian tiap orang dihitung dari perkiraan dengan bilangan bulat. Sisa pembulatan rupiah ditambahkan ke pengguna dengan ID terkecil agar total selalu pas.
- Keperluan tanpa perkiraan dihitung 0 dan diberi tanda "belum ada perkiraan".
- Aktual bersifat informasi: tabel menampilkan selisih terhadap perkiraan, tetapi tidak mengubah target.

### 4.3 Target nominal

1. Bila ada keperluan berbudget: target = jumlah perkiraan semua keperluan.
2. Bila tidak ada, dan nominal target manual diisi: target = nominal manual, dibagi 50:50.
3. Bila keduanya kosong: hanya total terkumpul yang tampil, tanpa bar persentase.

Bila keperluan berbudget ada, nominal manual diabaikan (dan ditandai di form).

### 4.4 Setoran

- Isian: siapa yang menyetor (kamu atau pasangan), jumlah (rupiah bulat, lebih dari 0), tanggal (bawaan hari ini), catatan.
- **Keduanya bisa mencatat setoran untuk siapa pun.** Setiap setoran menyimpan "disetor oleh" dan "dicatat oleh".
- Setoran boleh melebihi kewajiban; kelebihannya ditampilkan sebagai "lebih".
- Setoran bisa diubah dan dihapus oleh keduanya.

### 4.5 Perhitungan

- **Terkumpul** = jumlah semua setoran. **Progres** = terkumpul ÷ target (tampilan dibatasi 100%, kelebihan ditulis terpisah).
- **Kewajiban** tiap orang = jumlah bagiannya dari semua keperluan. **Sisa** orang = kewajiban − setorannya (minimal 0; lebihnya ditulis "lebih").
- **Perlu setor** (hanya bila ada deadline dan sisa > 0): sisa ÷ jumlah minggu tersisa, atau ÷ jumlah bulan tersisa (minggu = ⌈hari tersisa ÷ 7⌉, bulan = ⌈hari tersisa ÷ 30⌉, minimal 1), dibulatkan ke atas. Ditampilkan per minggu bila sisa waktu 8 minggu atau kurang, selain itu per bulan. Deadline lewat dengan sisa > 0 tampil sebagai "Lewat deadline, sisa Rp...".
- Semua perhitungan memakai tanggal Asia/Jakarta.

### 4.6 Status otomatis dan milestone

- Target menjadi **Tercapai** saat terkumpul ≥ target (target > 0) dan kembali **Aktif** bila setoran dihapus atau target naik sehingga belum terpenuhi.
- Saat sebuah setoran baru melewati ambang 25%, 50%, 75%, atau 100%, pencatat melihat toast dengan Wabul excited. Ambang juga dicatat di riwayat.

### 4.7 Agenda otomatis

- Bila tanggal kegiatan diisi, dibuat **agenda berdua** (fitur Task 14) dengan judul target, tanggal tersebut, dan catatan "Dari Celengan".
- Mengubah tanggal di target memperbarui agenda; mengosongkan tanggal menghapus agenda.
- Agenda yang tertaut tidak bisa diubah judul dan tanggalnya dari halaman agenda (tertulis "Ubah di Celengan"); jam dan catatannya boleh diubah.
- Menghapus agenda dari halaman agenda tidak menghapus target; target menampilkan petunjuk dan tombol "Buat agenda".
- Menghapus target menanyakan apakah agendanya ikut dihapus (bawaan: ikut).

### 4.8 Edit bebas dengan jejak

- Keduanya bisa menambah, mengubah, dan menghapus semua data Celengan.
- Setiap perubahan dicatat di **riwayat**: siapa, kapan, dan ringkasan perubahan (misalnya "mengubah setoran Rp100.000 menjadi Rp150.000").
- Penghapusan adalah **soft delete** dengan tombol "Batalkan" di toast, dan entri yang dihapus bisa dipulihkan dari tab Riwayat.
- Target, keperluan, dan setoran memakai nomor versi (`lock_version`): menyimpan data yang sudah diubah pasangan ditolak dengan pesan "Muat ulang".

### 4.9 Diagram dan tabel

Dibuat sendiri dengan SVG dan bar segmen pixel, tanpa library:

1. Progres total: bar bertumpuk (setoran kamu, setoran pasangan, sisa).
2. Per orang: setoran terhadap kewajiban masing-masing.
3. Rincian keperluan: batang per keperluan dengan penanggung.
4. Perkembangan setoran dari waktu ke waktu (garis kumulatif, dengan penanda target dan deadline).

Setiap diagram punya tabel pendamping dan teks alternatif.

### 4.10 Ekspor PDF

- Per target, dibuat di server saat diminta (tidak disimpan), nama berkas `celengan-<judul>-<tanggal>.pdf`.
- Isi: kop (logo dan judul), ringkasan target, ringkasan per orang, tabel keperluan (perkiraan, aktual, selisih, penanggung dan bagian masing-masing), tabel setoran, diagram batang sederhana, tanggal cetak, dan nomor halaman.
- Tampilan bersih untuk cetak, bukan bergaya pixel berat.

### 4.11 Beranda dan navigasi

Menu "Celengan" (ikon koin) ada di "Lainnya" (HP) dan sidebar (laptop). Beranda menampilkan satu kartu ringkas target aktif (deadline terdekat, atau yang terakhir diubah).

## 5. Perubahan model data

Semua migrasi bersifat **menambah**. Nominal disimpan sebagai bilangan bulat rupiah (`unsignedBigInteger`), tanpa desimal; batas per isian 9.999.999.999.

| Tabel | Kolom utama |
|---|---|
| savings_goals | created_by, title, category, note, activity_date (null), deadline (null), manual_target_amount (null), status (active/achieved/archived), achieved_at (null), lock_version, soft deletes |
| savings_items | goal_id, name, estimated_amount (null), actual_amount (null), lock_version, soft deletes |
| savings_item_shares | item_id, user_id, percent (jumlah per keperluan = 100) |
| savings_contributions | goal_id, user_id (penyetor), created_by (pencatat), amount, contributed_on, note, lock_version, soft deletes |
| savings_activity_logs | goal_id, user_id (pelaku), action, subject_type, subject_id, summary, changes (json null), created_at |
| events (tambahan, Task 21) | + `savings_goal_id` (nullable, index) |

## 6. Keamanan dan privasi

- Seluruh data Celengan hanya terlihat dan bisa diubah oleh dua akun Pawgress; tidak ada pengaturan privat per item.
- Data keuangan **tidak pernah masuk konteks Gemini** (chatbot, analisis mingguan, Wabul Rapihin) dan diuji.
- Factory reset menghapus seluruh tabel `savings_*` beserta agenda tertaut. Backup yang ada otomatis mencakupnya.
- PDF: gambar jarak jauh dimatikan, semua teks di-escape, nama berkas dibersihkan, ekspor dibatasi 10 per menit per pengguna, dan tidak ada PDF yang disimpan di server.
- Nominal dihitung dengan bilangan bulat di server; angka dari browser selalu divalidasi ulang.

## 7. Performa dan hosting

- **Penyimpanan:** data berupa teks dan angka. Satu target, keperluan, atau setoran hanya beberapa ratus byte; setahun penuh setoran berdua masih jauh di bawah 1 MB. Riwayat perubahan pun kecil.
- **PDF:** dibuat saat diminta dan tidak disimpan. Library dompdf menambah beberapa MB sampai belasan MB di `vendor` dan **ribuan file kecil**, jadi cek sisa kuota inode di cPanel dan `memory_limit` PHP (disarankan minimal 256M untuk ekspor).
- **Backup:** salinan database bertambah seiring ukuran database (5 salinan). Kurangi jumlah salinan bila kuota mepet.
- **Server:** tanpa proses latar atau cron baru. Diagram digambar di browser dari data yang sudah ada.

## 8. Rencana tahapan

Detail prompt ada di `prompt-fase4.md`. Satu task = satu commit yang langsung di-push. Jalankan `php artisan pawgress:backup` di server sebelum men-deploy task yang berisi migrasi (18, 19, 21).

| Task | Isi | Titik uji (tag saran) |
|---|---|---|
| 18 | Fondasi Celengan: data, perhitungan, target dan keperluan | |
| 19 | Setoran, progres, status otomatis, riwayat | **I** (`v1.8`) |
| 20 | Diagram, daftar target, kartu beranda | |
| 21 | Agenda otomatis dari tanggal kegiatan | **J** (`v1.9`) |
| 22 | Ekspor PDF dan penutup | **K** (`v2.0`) |

Catatan: Task 21 membutuhkan agenda berdua (Task 14). Task 18-20 dan 22 bisa dikerjakan lebih dulu bila Fase 3 belum selesai. Nomor tag menyesuaikan tag terakhirmu.

## 9. Risiko dan catatan

| Risiko | Penanganan |
|---|---|
| Salah hitung pembagian dan pembulatan | Logika dipisah dalam class murni dengan unit test banyak kasus |
| Salah catat atau edit tidak sengaja | Riwayat perubahan, undo, pulihkan dari riwayat |
| Dua orang mengedit bersamaan | `lock_version` dan pesan "Muat ulang" |
| dompdf gagal di hosting (memori, ekstensi, inode) | Cek dulu syaratnya; dokumentasi di DEPLOY.md; fitur lain tidak terpengaruh |
| Tabel lebar tidak muat di HP | Tabel berubah menjadi kartu di bawah 768 px |
| Agenda dan target tidak sinkron | Satu arah: target adalah sumber kebenaran untuk judul dan tanggal |
| Salah paham bahwa app memegang uang | Teks penjelas "Celengan hanya mencatat" di halaman utama |

## 10. Keputusan

1. Cakupan v1: target → keperluan → setoran. Tanpa pencatatan harian umum.
2. Tanggal kegiatan (agenda) dan deadline (batas menabung) adalah dua isian terpisah, keduanya opsional.
3. Penanggung per keperluan: satu orang, berdua 50:50, atau berdua dengan persentase.
4. Keduanya bebas edit dan hapus, dengan riwayat, undo, dan pulihkan.
5. Biaya aktual hanya informasi dan tidak mengubah target.
6. Tanpa XP, streak, dan tanpa Gemini untuk data keuangan.
7. Nama fitur: **Celengan**.
