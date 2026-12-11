# PRD Pawgress Fase 3

Versi 1.3 · 10 Desember 2026 · Pemilik produk: Ilyasa · Status: disetujui, siap dikerjakan

Taruh di repo sebagai `docs/prd-fase3.md`. Dokumen ini **melengkapi** `prd.md` (v1.2) dan tidak menggantikannya: semua aturan di dokumen lama tetap berlaku kecuali disebut di sini. Bahasa visual mengikuti `desain.md`, dengan tambahan di `desain-fase3.md`.

## 1. Ringkasan

Pawgress sudah berjalan di `pawgress.my.id`. Fase 3 menambah empat hal:

1. **Mobile dirapikan** (audit lalu perbaikan), karena pemakaian utama di HP.
2. **Agenda berdua**: agenda yang bisa dilihat dan diedit kedua pengguna.
3. **Alert pasangan**: pesan penyemangat atau pengingat yang muncul sebagai overlay satu kali saat web dibuka.
4. **Mini game 3D** (Three.js) untuk selingan di sela belajar. Game pertama: **Tumpuk Wabul**.

Urutan pengerjaan: mobile dulu, supaya fitur baru dibuat di atas tampilan yang sudah rapi.

## 2. Tujuan dan non-tujuan

**Tujuan**

- Seluruh alur utama nyaman dipakai satu tangan di HP.
- Kegiatan berdua bisa dikelola bersama tanpa bolak-balik minta pasangan mengubah.
- Saling menyemangati atau mengingatkan tanpa harus lewat chat.
- Ada selingan singkat yang menyenangkan tanpa merusak metrik produktivitas.

**Non-tujuan (Fase 3)**

- Jadwal rutin bersama dan tugas bersama.
- Push notification atau alert saat web tertutup.
- Game multiplayer realtime atau game selain yang tercantum.
- XP, streak, atau leaderboard belajar dari game.

## 3. Fitur 1: Mobile dulu (Task 13)

- **Perangkat target:** lebar 360-430 px (Android Chrome dan iPhone Safari), plus tablet 768 px.
- **Proses tiga langkah:** (a) audit yang menghasilkan laporan `docs/mobile-audit.md` tanpa mengubah kode; (b) perbaikan berdasarkan laporan, dari akar masalah global lalu per halaman; (c) `docs/mobile-checklist.md` sebagai daftar periksa regresi yang dipakai di setiap task berikutnya.
- **Kriteria selesai:** tidak ada scroll horizontal; tidak ada elemen yang saling menutupi (navigasi bawah, mini-timer, mini-player musik, tombol melayang, toast, keyboard layar); target sentuh minimal 44 px; semua alur utama bisa diselesaikan dengan satu tangan; teks pixel tidak meluber.
- Standar mobile baku ada di `desain-fase3.md` bagian 2 dan berlaku untuk semua UI baru.

## 4. Fitur 2: Agenda berdua (Task 14)

- Form agenda punya toggle **"Agenda berdua"**. Agenda berdua langsung tampil di kedua akun (agenda, beranda, tampilan 3/7 hari) dengan badge dua foto, tanpa duplikat.
- **Hak akses:** pembuat dan pasangan sama-sama bisa melihat, mengedit, dan menghapus. Hanya **pembuat** yang bisa mengembalikannya menjadi agenda pribadi (agenda lalu hilang dari akun pasangan).
- Agenda berdua otomatis non-privat. Saat toggle dinyalakan pada agenda yang tadinya privat, pengguna diberi tahu bahwa pasangan akan bisa melihatnya.
- **Pencegahan saling timpa:** setiap agenda punya nomor versi. Bila disimpan dengan versi usang (pasangan baru mengubahnya), simpan ditolak dengan pesan ramah dan tombol "Muat ulang".
- **Peringatan bentrok:** saat menyimpan agenda berdua, tampil peringatan bila waktunya bertabrakan dengan kegiatan salah satu dari kalian. Bila yang bertabrakan adalah item privat pasangan, pesannya generik ("Pasangan punya kegiatan di jam ini") tanpa judul.
- Menghapus agenda berdua meminta konfirmasi yang menyebut bahwa agenda juga hilang dari pasangan.
- Cakupan: hanya agenda (tabel `events`). Jadwal rutin dan tugas tetap milik masing-masing.

## 5. Fitur 3: Alert pasangan (Task 15)

- **Mengirim:** tombol "Kirim alert" di kartu pasangan (beranda dan progres) dan di halaman Pesan. Isi: jenis (**Semangat** atau **Ingetin**), teks maksimal 200 karakter, dan untuk jenis Ingetin boleh menautkan satu tugas pasangan (hanya tugas non-privat yang belum selesai).
- **Menampilkan:** overlay dialog RPG satu kali saat penerima membuka web atau berpindah halaman. Isi: foto pengirim, Wabul (excited untuk Semangat, focus untuk Ingetin), teks, tautan "Lihat tugas" bila ada, tombol "Oke, siap!", dan balasan cepat (Semangat: "Makasih!" atau "Semangat juga!"; Ingetin: "Siap!" atau "Nanti ya").
- **Aturan "sekali":** alert ditandai sudah ditampilkan saat overlay dirender. Alert tidak muncul lagi walau halaman dimuat ulang. Bila ada beberapa alert belum tampil, ditampilkan berurutan (maksimal 3 terbaru; sisanya hanya ada di riwayat).
- **Tidak mengganggu fokus:** selama fase fokus timer aktif, overlay ditahan dan baru tampil saat jeda, sesi selesai, atau sesi dihentikan.
- **Riwayat:** halaman Alert (ikon lonceng di header) dengan tab Diterima dan Terkirim, status terkirim/dilihat/dibalas dan balasan cepatnya.
- **Batas:** 5 alert per jam per pengirim.
- **Keterbatasan yang diketahui:** tanpa realtime dan tanpa push. Alert baru tampil saat penerima membuka web atau berpindah halaman.
- Alert tersimpan di tabel pesan dengan jenis `alert`. Alert tidak muncul di percakapan Pesan biasa dan tidak dihitung di badge pesan.

## 6. Fitur 4: Mini game (Task 16-17)

- **Halaman Game** berisi kartu tiap game dengan rekor sendiri dan rekor pasangan. Jalan pintas "Main bentar" muncul di layar **jeda** timer. Mini-timer tetap tampil di halaman game, dan saat jeda habis ada toast dan bunyi "Jeda habis, balik fokus".
- **Game tidak memengaruhi XP, level, streak, leaderboard belajar, maupun statistik harian.** Ini aturan keras dan diuji.
- **Tumpuk Wabul (game 1):**
  - Balok bergerak bolak-balik di atas menara, bergantian sumbu X dan Z. Ketuk (atau tekan Spasi/Enter) untuk menjatuhkannya.
  - Bagian yang tumpang tindih menjadi lantai baru; sisanya jatuh. Tidak ada tumpang tindih berarti menara roboh dan permainan selesai.
  - Selisih ≤ 4% lebar dianggap sempurna: balok tetap utuh dan posisinya dirapatkan. Tiga sempurna beruntun membuat balok melebar sedikit (maksimal ukuran awal).
  - Skor = jumlah lantai. Kecepatan naik pelan sampai batas.
  - Wabul versi voxel (dibentuk dari grid 16x16 yang sama dengan maskot) duduk di puncak menara.
  - Satu ronde sekitar 1-3 menit, bisa dimainkan satu jempol.
- **Gaya 3D "pixel":** kamera ortografik, warna datar dari palet Pawgress, tanpa tekstur atau model eksternal, dirender di resolusi rendah lalu diperbesar tajam. Tanpa WebGL, tampil pesan ramah.
- **Wabul Run (Task 17, opsional):** game lari tiga jalur, hanya dikerjakan bila Tumpuk Wabul sudah mantap.
- **Skor:** dikirim dari browser sehingga mudah dipalsukan. Untuk aplikasi berdua ini cukup dengan batas wajar dan rate limit; skor bukan batas keamanan.

## 7. Perubahan model data

Semua migrasi bersifat **menambah** (aman untuk database yang sudah berisi data).

| Tabel | Perubahan |
|---|---|
| events | + `is_shared` (boolean, default false), `updated_by` (nullable), `lock_version` (integer, default 0) |
| messages | + `kind` ('message' atau 'alert', default 'message'), `alert_type` ('encourage' atau 'remind', nullable), `task_id` (nullable), `shown_at` (nullable), `reply_code` ('thanks', 'cheer', 'ok', 'later'; nullable) |
| game_scores (baru) | `user_id`, `game`, `score`, `created_at` |

Factory reset (Task 9) ikut menghapus `game_scores`. Tabel `events` dan `messages` sudah termasuk.

## 8. Keamanan dan privasi

- Agenda berdua dilindungi Policy: akses hanya pembuat dan pasangan; pengguna lain tidak ada.
- Tautan tugas di alert hanya mengizinkan tugas non-privat milik penerima alert (pasangan pengirim), dan divalidasi di server.
- Teks alert dan agenda di-escape saat tampil; tidak ada HTML dari pengguna.
- Alert dan skor game dibatasi rate limit. Overlay tidak boleh bisa dipicu dengan parameter URL.
- Tidak ada data tambahan yang dikirim ke pihak ketiga selain memuat pustaka Three.js dari CDN (hanya di halaman game).

## 9. Performa dan hosting

Kekhawatiran soal penyimpanan di hosting: **aman**, kira-kira begini.

- **Pustaka Three.js:** sekitar 0,6-0,7 MB (±150-180 KB setelah kompresi, tergantung versi). Dimuat dari CDN, jadi **tidak memakan ruang hosting sama sekali**, dan hanya diunduh saat membuka halaman game (lalu di-cache browser).
- **Aset game:** tidak ada. Menara, balok, dan Wabul dibentuk dari kode; bunyi dari Web Audio. Tidak ada tekstur, model 3D, atau file audio untuk disimpan.
- **Database:** satu skor hanya beberapa puluh byte. Sepuluh ribu kali main kira-kira 1 MB. Penyimpanan tetap dibatasi dengan memangkas ke 200 skor terbaru per pengguna per game (rekor selalu aman).
- **CPU server:** nol, karena game berjalan sepenuhnya di browser. Bebannya ada di HP, sehingga game dirancang ringan (resolusi render rendah, 60 fps dengan penurunan otomatis, berhenti saat tab tidak terlihat).
- **Kuota bandwidth:** unduhan pertama halaman game sekitar 200 KB; setelahnya hampir nol.

## 10. Rencana tahapan

Detail prompt ada di `prompt-fase3.md`. Satu task = satu commit yang langsung di-push (Task 13b boleh beberapa commit kecil). Sebelum men-deploy task yang berisi migrasi (14, 15, 16), jalankan `php artisan pawgress:backup` di server.

| Task | Isi | Titik uji (tag saran) |
|---|---|---|
| 13a | Audit mobile (laporan saja) | |
| 13b | Perbaikan mobile + checklist regresi | **E** (`v1.4`) |
| 14 | Agenda berdua | **F** (`v1.5`) |
| 15 | Alert pasangan | **G** (`v1.6`) |
| 16 | Halaman Game + Tumpuk Wabul | **H** (`v1.7`) |
| 17 | Wabul Run (opsional) | |

Nomor tag menyesuaikan tag terakhir yang sudah kamu pakai.

## 11. Risiko dan catatan

| Risiko | Penanganan |
|---|---|
| Game 3D berat di HP murah | Render resolusi rendah, DPR 1, penurunan kualitas otomatis, berhenti saat tab tersembunyi |
| Pustaka Three.js gagal dimuat (CDN/jaringan) | Pesan ramah dan tombol coba lagi; fitur lain tak terpengaruh |
| Overlay muncul ulang karena cache Turbo | Elemen overlay ditandai sementara agar tidak ikut tersimpan di cache halaman |
| Alert terasa mengganggu | Batas 5 per jam, penahanan saat fokus, dan satu kali tampil |
| Dua orang mengedit agenda bersamaan | Nomor versi dan pesan "Muat ulang" |
| Migrasi gagal di server | Backup sebelum deploy; semua migrasi hanya menambah kolom/tabel |
| Skor game dipalsukan | Diterima sebagai risiko; batas wajar dan rate limit |

## 12. Keputusan

1. Urutan: mobile → agenda berdua → alert → game.
2. Game tidak memberi XP dan tidak memengaruhi streak.
3. Agenda berdua: keduanya bisa edit dan hapus; hanya pembuat yang bisa mengembalikannya menjadi pribadi.
4. Jadwal rutin dan tugas bersama ditunda.
5. Alert memakai tabel pesan dan hanya tampil saat web dibuka; push notification ditunda.
6. Game pertama: Tumpuk Wabul. Wabul Run bersifat opsional.
