# Desain Pawgress Fase 6: Notifikasi dan Aplikasi Terpasang

Versi 1.7 · 31 Desember 2026 · Taruh di repo sebagai `docs/desain-fase6.md`.

Dokumen ini **melengkapi** `desain.md`, `desain-fase3.md`, dan dokumen desain lainnya. Token, font, aturan pixel, komponen dasar, dan **standar mobile baku** (`desain-fase3.md` bagian 2) tetap berlaku. Di sini hanya hal khusus pemasangan aplikasi dan notifikasi.

## 1. Prinsip

1. **Minta izin dengan sopan.** Izin sistem hanya diminta setelah pengguna menekan tombol dan membaca penjelasan singkat. Satu penolakan di dialog sistem sulit dibatalkan, jadi dialog penjelasan kita dibuat dulu dan boleh dijawab "Nanti aja" tanpa konsekuensi.
2. **Pengguna yang pegang kendali.** Semua jenis, jam tenang, dan isi di layar kunci bisa diatur dalam satu halaman.
3. **Jujur soal batas.** Keterbatasan iPhone dan ketepatan menit ditulis di tempat yang relevan, bukan disembunyikan.
4. **Hangat dan hemat.** Notifikasi singkat, bernada Wabul, tidak bertubi-tubi.

## 2. Komponen khusus

### 2.1 Kartu "Pasang Pawgress"

Tampil di Profil (selalu, selama belum terpasang) dan di Beranda (sekali, bisa ditutup dan diingat per perangkat). Hilang otomatis bila aplikasi sudah berjalan dalam mode standalone.

- **Android/laptop yang mendukung:** Wabul `happy` kecil, judul "Pasang Pawgress", teks "Buka lebih cepat dari layar utama, tanpa bilah browser.", tombol utama **Pasang aplikasi** (memicu prompt browser).
- **iPhone/iPad (Safari):** judul sama, lalu tiga langkah bernomor (urutan nyata): 1. Ketuk ikon Bagikan di Safari. 2. Pilih "Tambah ke Layar Utama". 3. Buka Pawgress dari layar utama. Dengan ikon pixel pada tiap langkah.
- **Browser tanpa dukungan pemasangan:** kartu tidak ditampilkan.

### 2.2 Dialog penjelasan izin (sebelum izin sistem)

Dialog RPG (desain.md 5.6) dengan Wabul `happy`:

```text
+------------------------------------+
| [Wabul 48]  Boleh Wabul kirim      |
|             notifikasi?            |
|                                    |
|  Kamu akan dapat:                  |
|  - Alert dan pesan dari pasangan   |
|  - Pengingat deadline tugas        |
|  - Tanda saat jeda timer habis     |
|                                    |
|  Semua bisa diatur atau dimatikan  |
|  kapan saja.                       |
|                                    |
|  [ Boleh ]        [ Nanti aja ]    |
+------------------------------------+
```

"Boleh" memunculkan dialog izin sistem. "Nanti aja" menutup dialog tanpa meminta izin dan tidak muncul lagi otomatis (hanya lewat tombol di pengaturan).

### 2.3 Chip status perangkat

Selalu ikon dan teks:

| Status | Warna | Ikon | Teks |
|---|---|---|---|
| Aktif | mint | centang | "Aktif di perangkat ini" |
| Belum diaktifkan | lavender | lonceng | "Belum diaktifkan" |
| Diblokir | coral | gembok | "Diblokir di browser" |
| Perlu dipasang | gold | info | "Pasang ke Layar Utama dulu" |
| Tidak didukung | redup | silang | "Browser ini belum mendukung notifikasi" |

### 2.4 Sakelar (switch) pixel

Kotak 56x28 dengan border 4px; pegangan kotak yang bergeser (tanpa animasi bila `prefers-reduced-motion`). Aktif = latar `--mint` dengan teks kecil "Aktif" di sisi pegangan; mati = latar `--bg-deep` dengan teks "Mati". Label di kiri, area sentuh seluruh baris minimal 44px, memakai `<input type="checkbox" role="switch">` dengan label terhubung.

### 2.5 Baris perangkat

Ikon jenis (ponsel/laptop), label ("Chrome di Android"), keterangan kecil ("Terakhir aktif 2 jam lalu"), penanda **"Perangkat ini"** bila cocok, dan tombol Hapus (modal konfirmasi "Hentikan notifikasi di perangkat ini?").

### 2.6 Pemilih jam

Dua kolom berdampingan (di 360 px tetap muat) berisi `<input type="time">` bergaya px, huruf minimal 16px, label "Mulai" dan "Selesai". Teks bantuan: "Selama jam tenang tidak ada notifikasi; alert dan pesan menunggu di aplikasi."

## 3. Halaman Pengaturan Notifikasi

Alamat di bawah Profil (tautan "Notifikasi" di halaman Profil dan di menu "Lainnya").

```text
+--------------------------------+
| < Notifikasi                   |
+--------------------------------+
| Perangkat ini                  |
| [Aktif di perangkat ini]       |
| [ Nonaktifkan ] [ Kirim uji ]  |
+--------------------------------+
| (kartu Pasang Pawgress, bila   |
|  belum terpasang)              |
+--------------------------------+
| Jenis notifikasi               |
| Alert pasangan          [Aktif]|
| Pesan baru              [Aktif]|
| Deadline tugas          [Aktif]|
|   [x] Malam sebelumnya 19.00   |
|   [x] 2 jam sebelum            |
|   [ ] Pagi hari-H 07.30        |
| Timer (jeda habis)      [Aktif]|
| Agenda 30 menit sebelum [ Mati]|
+--------------------------------+
| Jam tenang              [Aktif]|
| Mulai [22:00]  Selesai [06:00] |
+--------------------------------+
| Sembunyikan isi di layar kunci |
|                         [ Mati]|
+--------------------------------+
| Perangkat kamu                 |
| (daftar baris perangkat)       |
+--------------------------------+
| Catatan                        |
| iPhone: hanya bila dipasang... |
| Ketepatan: dalam hitungan menit|
+--------------------------------+
```

- Perubahan jenis dan jam tenang tersimpan otomatis dengan toast "Pengaturan disimpan" (tanpa tombol simpan), atau tombol "Simpan" bila lebih jelas untuk jam tenang; pilih satu pola dan konsisten.
- Tombol utama (pink) adalah **Aktifkan notifikasi** bila perangkat belum aktif; bila sudah aktif, tombol utama berganti menjadi **Kirim notifikasi uji** dan "Nonaktifkan" menjadi tombol sekunder.
- Bila status "Diblokir": tombol diganti petunjuk bertahap: Android/Chrome "Ketuk ikon gembok di bilah alamat > Izin > Notifikasi > Izinkan"; iPhone "Pengaturan > Notifikasi > Pawgress > Izinkan Notifikasi".
- Bila status "Perlu dipasang" (iPhone di Safari): sembunyikan tombol aktifkan, tampilkan kartu Pasang (2.1) dan teks "Notifikasi di iPhone hanya jalan setelah Pawgress dipasang ke Layar Utama."
- Bagian **Catatan** di bawah menyebut keterbatasan: ketepatan dalam hitungan menit, pengiriman tidak dijamin saat perangkat mati, dan mode hemat daya bisa menunda.

## 4. Banner ajakan di Beranda

Muncul satu kali bila: perangkat mendukung, izin belum pernah ditanya, dan belum ditutup. Kartu kecil dengan Wabul `happy`, "Aktifkan notifikasi biar alert dan pengingat sampai ke HP.", tombol **Aktifkan** (membuka dialog 2.2) dan **Nanti** (menyembunyikannya selama 7 hari per perangkat, disimpan di localStorage tanpa data pribadi).

## 5. Tampilan notifikasi di sistem

| Elemen | Isi |
|---|---|
| Ikon | `icon-192.png` (kepala Wabul) |
| Badge (Android, ikon monokrom di bilah status) | `badge-96.png` (siluet putih Wabul) |
| Judul | Singkat, menyebut sumber ("Alert dari {nama}") |
| Isi | Maksimal sekitar 120 karakter, bahasa santai |
| `tag` | Kunci jenis dan objek, supaya notifikasi yang sama mengganti, bukan menumpuk |
| Tautan | Jalur dalam situs; dibuka saat diketuk |

Contoh teks:

| Jenis | Pratinjau tampil | Isi disembunyikan |
|---|---|---|
| Alert semangat | "Alert dari {nama}" / "{teks alert}" | "Alert dari {nama}" / "Ada alert baru buat kamu." |
| Alert ingetin | "{nama} ngingetin kamu" / "{teks alert}" | "Alert dari {nama}" / "Ada alert baru buat kamu." |
| Pesan | "Pesan dari {nama}" / "{awal pesan}" | "Pesan dari {nama}" / "Ada pesan baru." |
| Deadline (malam sebelum) | "Besok ada deadline" / "{judul tugas}" | "Besok ada deadline" / "Ada tugas yang jatuh tempo besok." |
| Deadline (2 jam) | "Deadline 2 jam lagi" / "{judul tugas}" | "Deadline 2 jam lagi" / "Ada tugas yang segera jatuh tempo." |
| Deadline (pagi) | "Deadline hari ini" / "{judul tugas}" | "Deadline hari ini" / "Ada tugas yang jatuh tempo hari ini." |
| Timer (fokus selesai) | "Fokus selesai" / "Waktunya jeda, minum dulu." | sama |
| Timer (jeda habis) | "Jeda habis" / "Balik fokus yuk." | sama |
| Agenda | "30 menit lagi" / "{judul agenda}" | "30 menit lagi" / "Ada agenda sebentar lagi." |
| Uji | "Tes dari Wabul" / "Notifikasi berhasil sampai." | sama |

Judul tugas, isi alert, dan awal pesan dipotong dengan "..." dan diperlakukan sebagai teks biasa.

## 6. Halaman offline

Halaman mandiri (CSS dan gambar inline, tanpa data pengguna): latar `--bg`, Wabul `sleepy` 96px, judul "Kamu lagi offline", teks "Pawgress butuh internet buat memuat data. Cek koneksi lalu coba lagi.", dan tombol utama **Coba lagi** (memuat ulang). Tampilan tetap rapi di 360 px.

## 7. Mode standalone (aplikasi terpasang)

- Tidak ada bilah browser, jadi tiap halaman wajib punya cara kembali di dalam aplikasi (panah kembali di header halaman dalam, atau navigasi bawah). Audit semua halaman.
- Header dan navigasi bawah menghormati area aman; `theme-color` dan `background_color` `#2b1b4a` agar bilah status menyatu dengan aplikasi.
- Cegah tarik-untuk-muat-ulang yang tidak disengaja pada layar timer dan game dengan `overscroll-behavior-y: contain`.
- Tautan keluar situs (jarang ada) dibuka di browser, bukan di dalam jendela aplikasi.
- Ikon maskable memakai padding aman (kepala Wabul sekitar 56% sisi); layar pembuka mengikuti `background_color` dan ikon.

## 8. Ikon baru (16x16 dan 24x24)

`bell` (sudah ada dari Fase 3; pakai ulang), `bell-off`, `install` (pasang), `share-ios` (ikon bagikan), `moon` (jam tenang), `phone`, `laptop`, `info`, `check`, `lock`.

## 9. Microcopy

| Situasi | Teks |
|---|---|
| Judul dialog izin | "Boleh Wabul kirim notifikasi?" |
| Penjelasan izin | "Semua bisa diatur atau dimatikan kapan saja." |
| Tombol izin | "Boleh" / "Nanti aja" |
| Aktif | "Notifikasi aktif di perangkat ini." |
| Diuji berhasil | "Notifikasi uji dikirim. Cek HP kamu." |
| Diuji gagal | "Notifikasi uji gagal dikirim. Coba aktifkan ulang di perangkat ini." |
| Dinonaktifkan | "Notifikasi dimatikan di perangkat ini." |
| Diblokir | "Notifikasi diblokir di browser. Buka pengaturan situs untuk mengizinkannya." |
| iPhone belum dipasang | "Notifikasi di iPhone hanya jalan setelah Pawgress dipasang ke Layar Utama." |
| Tidak didukung | "Browser ini belum mendukung notifikasi." |
| Perangkat dihapus | "Notifikasi di perangkat itu dihentikan." |
| Pengaturan tersimpan | "Pengaturan disimpan." |
| Jam tenang | "Selama jam tenang tidak ada notifikasi. Alert dan pesan menunggu di aplikasi." |
| Ketepatan | "Pengingat dikirim dalam hitungan menit, bukan detik." |
| Batas perangkat | "Maksimal 10 perangkat. Hapus salah satu dulu." |
| Offline | "Kamu lagi offline" |
| Pasang (Android) | "Pasang aplikasi" |
| Pasang (iPhone) | "Tambah ke Layar Utama" |

## 10. Aksesibilitas

- Sakelar memakai `role="switch"` dengan keadaan `aria-checked` dan teks Aktif/Mati; label terhubung ke input.
- Dialog izin dan konfirmasi menjebak fokus, bisa ditutup dengan `Esc`, dan mengembalikan fokus.
- Status perangkat memakai ikon dan teks, tidak hanya warna, dan diumumkan lewat `role="status"` saat berubah.
- Hasil uji dan galat diumumkan lewat `aria-live`.
- Semua halaman baru lulus `docs/mobile-checklist.md` di 360, 390, 412, dan 768 px, juga dalam mode standalone.
