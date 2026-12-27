# Desain Pawgress Fase 4: Celengan

Versi 1.4 · 24 Desember 2026 · Taruh di repo sebagai `docs/desain-fase4.md`.

Dokumen ini **melengkapi** `desain.md` dan `desain-fase3.md`. Token, font, aturan pixel, komponen dasar, dan terutama **standar mobile baku** (`desain-fase3.md` bagian 2) tetap berlaku. Di sini hanya hal khusus Celengan.

## 1. Prinsip

1. **Angka adalah bintangnya.** Nominal rupiah harus langsung terbaca dan rapi sejajar. Dekorasi pixel tetap di tepi, bukan di dalam angka.
2. **Warna peran konsisten.** Dari sudut pandang pengguna yang sedang membuka: **kamu = pink**, **pasangan = lavender**. Sisa/kosong = gelap. Di PDF (statis) pakai nama dan warna tetap menurut urutan ID.
3. **Tenang soal uang.** Tidak ada warna merah untuk "kurang setor". Coral hanya untuk deadline yang lewat. Teks bersifat mendukung, bukan menagih.
4. **Mencatat, bukan membayar.** Halaman utama selalu menyebutkan bahwa Celengan hanya mencatat.

## 2. Token dan gaya khusus

```css
:root {
  --me: var(--pink);          /* bagian/setoran kamu */
  --partner: var(--lav);      /* bagian/setoran pasangan */
  --remain: var(--bg-deep);   /* sisa yang belum terkumpul */
  --done: var(--mint);        /* tercapai */
  --late: var(--coral);       /* lewat deadline */
}
.px-money {                    /* semua nominal rupiah */
  font: 26px/1.1 var(--font-body);   /* VT323: monospaced, digit sejajar */
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}
.px-money--lg { font-size: 36px; }
.px-money--sm { font-size: 20px; }
.px-money__rp { font-size: .7em; color: var(--text-dim); margin-right: 2px; }
```

- Nominal selalu **VT323** (bukan Press Start 2P yang terlalu lebar untuk angka panjang di 360 px). Format `Rp1.250.000` dengan "Rp" kecil dan pemisah titik.
- Nominal rata kanan di tabel dan kartu angka. Nilai negatif tidak dipakai; kelebihan ditulis "lebih Rp...".

## 3. Komponen

### 3.1 Input rupiah

Kolom dengan awalan "Rp" tetap di kiri, `inputmode="numeric"`, huruf minimal 16px (aturan mobile), dan pemisah ribuan otomatis saat mengetik. Nilai kirim ke server dalam angka bulat tanpa titik. Di bawah kolom: terbilang singkat opsional ("±1,2 juta") dalam teks kecil `--text-dim`.

### 3.2 Pemilih penanggung

Empat chip dalam satu baris yang bisa membungkus: **[Kamu] [Nama pasangan] [Berdua 50:50] [Atur persen]**. Aktif = latar `--pink`, teks `--ink`. Memilih "Atur persen" membuka dua kolom persen yang saling melengkapi (mengetik 60 di satu kolom mengisi 40 di kolom lain) dengan batang segmen kecil sebagai pratinjau.

### 3.3 Bar progres bertumpuk

Memakai gaya `.px-progress` (desain.md 5.4) dengan tiga segmen berurutan: setoran kamu (`--me`), setoran pasangan (`--partner`), sisa (`--remain`). Di bawahnya legenda dua baris berisi swatch, nama, dan nominal. Kelebihan di atas 100% ditulis sebagai "lebih Rp..." di samping bar, bar tetap penuh.

### 3.4 Kartu angka (stat tile)

Grid 2x2 di HP, 4 kolom di laptop. Isi: label kecil (VT323 18px, `--text-dim`), nominal besar. Empat kartu: **Target**, **Terkumpul**, **Sisa**, **Perlu setor** (per minggu atau per bulan). Bila tidak ada deadline, kartu keempat diganti "Deadline: belum diatur" dengan tautan "Atur".

### 3.5 Badge status

Aktif (lavender, ikon target), Tercapai (mint, ikon centang), Lewat deadline (coral, ikon tanda seru), Arsip (redup, ikon kotak). Selalu ikon dan teks.

### 3.6 Baris setoran

Satu baris = foto penyetor (24px), nominal (`.px-money`), tanggal, catatan (dipotong satu baris), dan teks kecil "dicatat oleh {nama}" bila pencatat berbeda dari penyetor. Ketuk baris membuka form ubah. Aksi hapus di menu titik tiga dengan toast "Setoran dihapus. [Batalkan]".

### 3.7 Tabel responsif

Di bawah 768 px, tabel keperluan dan setoran menjadi **kartu bertumpuk** (label di kiri, nilai di kanan), bukan tabel yang digulir. Di 768 px ke atas menjadi tabel biasa dengan kepala kolom dan nominal rata kanan.

### 3.8 Toast dengan "Batalkan"

Toast (desain.md 5.8) dengan tombol tautan "Batalkan" dan bertahan 10 detik untuk aksi hapus. Mengikuti skala z-index dan tumpukan bawah di desain-fase3.md bagian 2.

## 4. Halaman

### 4.1 Daftar Celengan

```text
+--------------------------------+
| Celengan                       |
| Hanya mencatat, bukan dompet.  |
+--------------------------------+
| [Aktif] [Tercapai] [Arsip]     |  <- chip filter
+--------------------------------+
| [koin] Ke Perpusnas Jakarta    |
| Jalan-jalan · 14 Feb 2027      |
| [####|###|------]   63%        |
| Rp1.890.000 / Rp3.000.000      |
| Sisa 7 minggu                  |
+--------------------------------+
| [buku] Beli buku referensi     |
| ...                            |
+--------------------------------+
|                    [ + Target ]|  <- tombol melayang (di atas nav bawah)
+--------------------------------+
```

Kartu target: ikon kategori, judul, tanggal kegiatan (bila ada), bar bertumpuk, nominal terkumpul dan target, serta info sisa waktu atau badge status. Kondisi kosong: Wabul + "Belum ada target. Mulai dari satu tujuan." + tombol "Target baru".

### 4.2 Form target

Satu kolom di HP, berurutan: judul, kategori (chip), catatan, **Tanggal kegiatan** (dengan keterangan "Otomatis jadi agenda berdua"), **Deadline menabung** (dengan saran "Samakan dengan tanggal kegiatan"), lalu bagian **Keperluan**.

Keperluan memakai pengulang (repeater): tiap keperluan berupa kartu kecil berisi nama, perkiraan (input rupiah), penanggung (3.2), dan tombol hapus. Tombol "Tambah keperluan" di bawah daftar. Ringkasan di bawah repeater selalu terlihat (menempel di atas tombol simpan): **Total** dan **bagian masing-masing**. Nominal target manual hanya tampil bila belum ada keperluan berbudget; bila ada, kolomnya redup dengan teks "Diabaikan karena sudah ada keperluan berbudget."

Peringatan non-blokir (border `--gold`, ikon tanda seru): deadline setelah tanggal kegiatan; tanggal kegiatan sudah lewat; persentase belum 100.

### 4.3 Detail target

```text
+--------------------------------+
| < Ke Perpusnas Jakarta  [Aktif]|
| Jalan-jalan · 14 Feb 2027      |
+--------------------------------+
| [Target ] [Terkumpul]          |
| [Sisa   ] [Perlu setor]        |
+--------------------------------+
| [bar bertumpuk + legenda]      |
+--------------------------------+
| Per orang                      |
|  Kamu     Rp900rb / Rp1,5jt    |
|  [######----]                  |
|  Pasangan Rp990rb / Rp1,5jt    |
|  [#######---]                  |
+--------------------------------+
| [Keperluan] [Setoran] [Riwayat]|  <- tab
|  ...isi tab...                 |
+--------------------------------+
| (grafik kumulatif)             |
+--------------------------------+
|  [ Catat setoran ]  [Ekspor PDF]|  <- bilah aksi bawah
+--------------------------------+
```

- Bilah aksi bawah memakai aturan tumpukan bawah (di atas navigasi bawah). "Catat setoran" adalah tombol utama (pink); "Ekspor PDF" tombol lavender. Menu titik tiga di header: Ubah, Arsipkan, Hapus.
- Tercapai: Wabul `excited` dalam kotak dialog "Target tercapai! Selamat, kalian berdua."; Lewat deadline dan belum tercapai: Wabul `focus` dengan "Deadline sudah lewat. Yuk kejar sisanya."; selain itu Wabul `happy`.
- Tab **Keperluan**: tabel responsif dengan kolom nama, perkiraan, aktual, selisih, penanggung dan bagian (Rp) masing-masing. Total di baris akhir. Keperluan tanpa perkiraan memakai badge "belum ada perkiraan".
- Tab **Setoran**: daftar baris setoran (3.6) terbaru di atas, ringkasan per orang di kepala daftar.
- Tab **Riwayat**: linimasa perubahan (siapa, kapan, ringkasan). Entri hapus yang masih bisa dipulihkan punya tombol "Pulihkan".
- Bila agenda terkait tidak ada: kotak kecil "Agenda terkait belum ada." + tombol "Buat agenda".

### 4.4 Form setoran (modal penuh di HP)

Pilihan penyetor (chip **[Kamu] [Nama pasangan]**, bawaan kamu), jumlah (input rupiah, fokus otomatis), tanggal (bawaan hari ini), catatan. Tombol "Simpan setoran" selalu terlihat (menempel di bawah modal). Setelah tersimpan: toast "Setoran dicatat." atau, bila melewati ambang, toast milestone dengan Wabul excited: "Wah, sudah 50%!".

### 4.5 Kartu di beranda

Satu kartu "Celengan": judul target aktif, bar bertumpuk kecil, "Rp... / Rp...", dan sisa waktu. Ketuk membuka detail. Tanpa target aktif: kartu ajakan "Belum ada target. Mulai satu?".

### 4.6 Agenda tertaut

Di daftar agenda dan tampilan 3/7 hari, agenda dari Celengan memakai badge "Celengan" (ikon koin) di samping badge "Berdua". Di form ubah agenda tertaut, kolom judul dan tanggal nonaktif dengan teks "Ubah di Celengan" yang berupa tautan ke target.

## 5. Spesifikasi diagram (SVG)

Semua digambar tanpa library dengan SVG murni (`shape-rendering="crispEdges"`, batang dari `<rect>`), `viewBox` lebar 320 supaya pas di 360 px, dan `width: 100%`. Warna dari token di bagian 2. Tidak ada animasi kecuali bila `prefers-reduced-motion` tidak aktif (batang tumbuh 300 ms).

1. **Progres total:** bar bertumpuk (3.3).
2. **Per orang:** dua bar horizontal. Tiap bar: latar `--remain`, isi warna peran sebesar setoran ÷ kewajiban, garis tipis penanda 100%.
3. **Rincian keperluan:** satu batang horizontal per keperluan, panjang proporsional terhadap perkiraan terbesar; di dalam batang dipecah dua warna sesuai porsi penanggung. Label nama di atas batang, nominal di kanan.
4. **Kumulatif:** garis tangga (step) setoran dari waktu ke waktu, titik per setoran, garis putus-putus datar untuk target, dan garis tegak untuk deadline. Sumbu minimal (tanggal awal, tengah, akhir).

Setiap diagram dibungkus `role="img"` dengan `aria-label` berisi ringkasan angka, dan tabel di bawah/di tab sebagai alternatif teks. Warna tidak menjadi satu-satunya pembeda: ada nama atau legenda di sebelah setiap warna.

## 6. Wabul di Celengan

| Kondisi | Ekspresi | Teks dialog |
|---|---|---|
| Daftar kosong | happy | "Belum ada target. Mulai dari satu tujuan." |
| Target berjalan | happy | "Pelan-pelan juga sampai." |
| Melewati ambang | excited | "Wah, sudah {n}%!" |
| Tercapai | excited | "Target tercapai! Selamat, kalian berdua." |
| Lewat deadline | focus | "Deadline sudah lewat. Yuk kejar sisanya." |

Wabul tidak pernah dipakai untuk menegur siapa pun yang belum setor.

## 7. Desain PDF

A4 potret, margin 18 mm, huruf **DejaVu Sans** (bawaan dompdf, mendukung "Rp" dan aksara Indonesia). Tampilan bersih untuk cetak, memakai warna merek seperlunya.

```text
+------------------------------------------+
| [band ungu #2b1b4a: logo Pawgress]       |
| Celengan: Ke Perpusnas Jakarta           |
+------------------------------------------+
| Kategori   Jalan-jalan                   |
| Kegiatan   14 Feb 2027   Deadline 7 Feb  |
| Dicetak    24 Des 2026                   |
+------------------------------------------+
| RINGKASAN                                |
| Target  Rp3.000.000  Terkumpul Rp1.890.000|
| Sisa    Rp1.110.000  Progres 63%         |
| [========pink====lavender=====.......]   |
+------------------------------------------+
| PER ORANG                                |
| Nama | Kewajiban | Setoran | Sisa | Perlu |
+------------------------------------------+
| KEPERLUAN                                |
| Nama | Perkiraan | Aktual | Selisih | Penanggung/bagian |
+------------------------------------------+
| SETORAN                                  |
| Tanggal | Penyetor | Jumlah | Catatan | Dicatat oleh |
+------------------------------------------+
| Halaman 1/2   Dibuat dengan Pawgress     |
+------------------------------------------+
```

- Band atas ungu `#2b1b4a` dengan logo (PNG dari `brand/`, disematkan sebagai data URI) dan judul putih; sisa halaman latar putih, teks `#1a0f30`.
- Judul bagian dalam huruf tebal ukuran 11 pt; isi 9-10 pt; nominal rata kanan; baris tabel selang-seling `#f6f0ff`; garis tabel `#d9cdf0`.
- Bar progres dan bar per orang dibuat dari `div` bersarang berwarna (pink `#ff6ec7`, lavender `#c9a7ff`, jalur `#ece6f7`), bukan gambar. Nama orang tercantum di samping tiap warna.
- Tabel yang melewati halaman mengulang kepala kolom; baris tidak terbelah.
- Warna per orang statis: pengguna dengan ID terkecil pink, satunya lavender.

## 8. Ikon baru

`coin`, `piggy` (celengan), `target`, `calendar-plus`, `file-pdf`, `undo`, `chart`, `dots` (menu titik tiga), `book` (kategori belajar), `heart` (kategori ngedate), `map` (kategori jalan-jalan). Gaya 16x16 dan 24x24 seperti ikon lain.

## 9. Microcopy

| Situasi | Teks |
|---|---|
| Penjelasan halaman | "Celengan hanya mencatat. Uangnya tetap kalian simpan sendiri." |
| Setoran dicatat | "Setoran dicatat." |
| Milestone | "Wah, sudah {n}%!" |
| Tercapai | "Target tercapai! Selamat, kalian berdua." |
| Setoran dihapus | "Setoran dihapus. Batalkan" |
| Perlu setor (mingguan) | "Perlu setor sekitar Rp{x} per minggu." |
| Perlu setor (bulanan) | "Perlu setor sekitar Rp{x} per bulan." |
| Lewat deadline | "Lewat deadline, sisa Rp{x}." |
| Tanpa deadline | "Deadline belum diatur." |
| Keperluan tanpa perkiraan | "belum ada perkiraan" |
| Persen tidak 100 | "Jumlah persentase harus 100." |
| Deadline setelah kegiatan | "Deadline setelah tanggal kegiatan. Yakin?" |
| Konflik versi | "Data ini baru diubah pasangan. Muat ulang dulu supaya perubahanmu tidak menimpa." |
| Hapus target | "Hapus target ini? Setoran dan keperluannya ikut hilang. Agenda terkait juga dihapus." |
| Agenda terhapus manual | "Agenda terkait belum ada." |
| Ekspor gagal | "PDF gagal dibuat. Coba lagi sebentar lagi." |
| Kondisi kosong | "Belum ada target. Mulai dari satu tujuan." |

## 10. Aksesibilitas

- Diagram punya teks alternatif dan tabel pendamping; warna tidak jadi satu-satunya penanda.
- Input rupiah: label jelas, `inputmode="numeric"`, pesan galat terhubung `aria-describedby`.
- Toast "Batalkan" dapat dijangkau keyboard dan diumumkan lewat `aria-live="polite"`.
- Tab (Keperluan/Setoran/Riwayat) memakai pola `role="tablist"` dengan navigasi panah.
- Semua tampilan diuji dengan `docs/mobile-checklist.md`.
