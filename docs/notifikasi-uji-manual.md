# Panduan Uji Manual PWA & Notifikasi Web Push (Fase 6)

Dokumen ini memandu pengujian manual menyeluruh untuk fitur **Aplikasi Terpasang (PWA)** dan **Notifikasi Web Push (VAPID)** di domain HTTPS (`https://pawgress.my.id` atau tunnel HTTPS).

> **Penting:** Web Push membutuhkan konteks aman (**HTTPS**) dan kunci `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, serta `VAPID_SUBJECT` yang aktif di `.env` server. Siapkan **dua akun** (Owner dan Pasangan) yang login di **dua perangkat berbeda**.

---

## 1. Matriks Perangkat & Dukungan

| Perangkat / Lingkungan | Pasang PWA | Web Push | Perilaku yang Diharapkan |
|---|---|---|---|
| **Android Chrome (di tab browser)** | Ya (tombol *Pasang aplikasi*) | Ya | Chip status bisa *Aktif*, dialog Wabul muncul sebelum izin sistem, badge monokrom Wabul tampil di bilah status Android |
| **Android Chrome (aplikasi terpasang / standalone)** | Sudah terpasang (kartu pasang otomatis hilang) | Ya | Layar penuh tanpa bilah alamat, area aman rapi, ketukan notifikasi membuka langsung jendela aplikasi Pawgress |
| **iPhone / iPad (Safari di tab browser)** | Manual 3 langkah (*Bagikan > Tambah ke Layar Utama*) | Belum sebelum dipasang | Halaman `/notifikasi` menampilkan chip kuning **"Pasang ke Layar Utama dulu"**, menyembunyikan tombol aktifkan, dan menampilkan kartu 3 langkah |
| **iPhone / iPad terpasang (iOS 16.4+ dari Layar Utama)** | Sudah terpasang (kartu pasang hilang) | Ya | Tombol **Aktifkan notifikasi** muncul, izin sistem iOS bisa diminta setelah menekan **Boleh**, push tiba di layar kunci iOS |
| **Laptop Chrome / Edge** | Ya (prompt browser / ikon bilah alamat) | Ya | Chip status *Aktif*, notifikasi tampil di pusat notifikasi Windows/macOS, ketukan memfokuskan tab/jendela Pawgress |
| **Firefox Desktop** | Tidak mendukung prompt pasang (kartu pasang disembunyikan) | Ya | Kartu **Pasang Pawgress** tidak muncul, tetapi langganan Web Push (Mozilla Autopush) dan uji kirim tetap berfungsi |

---

## 2. Skenario Pengujian Lengkap

### A. Pemasangan PWA & Halaman Offline
1. Buka Beranda di Android Chrome: pastikan kartu **Pasang Pawgress** muncul, ketuk **Nanti**, muat ulang Beranda (kartu tetap tersembunyi selama 7 hari), lalu buka **Profil** (kartu tetap tersedia di Profil).
2. Pasang aplikasi ke layar utama, buka ikon **Pawgress** dari layar utama (tanpa bilah browser), dan pastikan kartu pasang sudah hilang baik di Beranda maupun Profil.
3. Tekan lama ikon aplikasi di Android untuk mencoba 3 pintasan cepat (**Timer**, **Tugas**, **Pesan**).
4. Di Chrome DevTools (`Application > Cache Storage`), pastikan hanya ada satu cache `pawgress-offline-v2` yang **hanya berisi `/offline`** (tidak ada halaman `/`, `/tasks`, `/savings`, atau respons JSON).
5. Nyalakan **Mode Pesawat**, ketuk menu lain di aplikasi: pastikan halaman mandiri **"Kamu lagi offline"** dengan Wabul `sleepy` muncul. Matikan Mode Pesawat lalu ketuk **Coba lagi** untuk memastikan halaman kembali normal.

### B. Aktifkan, Uji Kirim, & Nonaktifkan Perangkat
1. Buka `/notifikasi` (lewat Profil atau menu **Lainnya**), ketuk **Aktifkan notifikasi**.
2. Pada dialog penjelasan Wabul (`"Boleh Wabul kirim notifikasi?"`), ketuk **Nanti aja** dulu: pastikan dialog tertutup **tanpa** memicu popup izin sistem browser.
3. Ketuk **Aktifkan notifikasi** lagi -> ketuk **Boleh** -> izinkan pada popup browser:
   - Chip status berubah menjadi hijau **"Aktif di perangkat ini"**.
   - Muncul baris perangkat baru (mis. `Chrome di Android`) di kartu **Perangkat kamu** dengan badge **Perangkat ini**.
4. Ketuk **Kirim notifikasi uji** dua kali (sekali saat Pawgress terbuka, sekali lalu segera kunci layar HP): pastikan notifikasi `"Tes dari Wabul"` / `"Notifikasi berhasil sampai."` tiba dan saat diketuk membuka `/notifikasi`.
5. Ketuk **Nonaktifkan**: pastikan perangkat terhapus dari daftar dan chip kembali ke **"Belum diaktifkan"**. Aktifkan kembali untuk melanjutkan skenario berikutnya.

### C. Alert Pasangan & Pesan Baru (2 Akun, 2 Perangkat)
1. Tutup Pawgress di HP Akun B (penerima).
2. Dari Akun A (pengirim), kirim **Alert Semangat**:
   - Pastikan push muncul **hanya di HP Akun B** (HP Akun A tidak berbunyi) dengan judul `"Alert dari {Nama A}"` dan isi teks alert.
3. Dari Akun A, kirim **Alert Ingetin** yang **menautkan sebuah tugas non-privat milik B**:
   - Pastikan judul push `" {Nama A} ngingetin kamu"` dan isi push **hanya berisi teks alert** (judul tugas yang tertaut **tidak boleh** muncul di teks notifikasi layar kunci).
   - Ketuk notifikasi di HP Akun B: pastikan Pawgress membuka `/alerts` dan **overlay alert Wabul tampil satu kali** (muat ulang halaman untuk memastikan overlay tidak muncul berulang).
4. Dari Akun A, kirim dua **Pesan baru** berturut-turut:
   - Pastikan notifikasi kedua menggantikan notifikasi pertama di bilah notifikasi (tag percakapan sama, tidak menumpuk panjang), dan ketukannya membuka `/messages`.

### D. Tiga Slot Pengingat Deadline Tugas
Pastikan semua tiga kotak centang deadline aktif di `/notifikasi` pada Akun B, dan uji di luar jam tenang:
1. **Slot 2 jam sebelum (`2h`):** Buat tugas belum selesai dengan deadline **1 jam 55 menit dari sekarang** (sehingga `waktu_slot = deadline - 2 jam` baru lewat 5 menit dan masuk jendela 30 menit). Tunggu maks. 1–2 menit putaran cron: pastikan push `"Deadline 2 jam lagi"` tiba dan ketukannya membuka `/tasks#task-{id}`.
2. **Deadline tanpa jam (`00:00` WIB):** Buat tugas dengan jam `00:00` WIB: pastikan **tidak** menerima pengingat `2 jam sebelum`.
3. **Slot malam sebelumnya (`19.00` WIB) & pagi hari-H (`07.30` WIB):** Uji pada pukul `19.00–19.29` WIB untuk tugas berdeadline besok, dan pukul `07.30–07.59` WIB untuk tugas berdeadline hari ini siang/sore (atau uji di lokal/staging lewat `pawgress:notify-due --dry-run`).
4. **Tugas privat:** Buat tugas bertanda **Privat** milik Akun B yang masuk jendela deadline: pastikan pengingat hanya masuk ke perangkat Akun B, tidak pernah ke Akun A.
5. **Ubah deadline:** Ubah jam deadline tugas yang sudah pernah diingatkan ke waktu baru (mis. mundur 10 menit sehingga slot `2h` baru masuk jendela lagi): pastikan pengingat baru tetap terkirim karena kunci anti-dobel berubah.

### E. Timer Fokus (Halaman Terbuka vs Tertutup — Anti-Dobel)
1. **Skenario aplikasi terbuka (tidak boleh dobel):** Mulai sesi fokus kustom (mis. 5 menit) dan **biarkan layar Timer tetap terbuka**. Saat hitung mundur mencapai `00:00`, halaman langsung memutar bunyi Web Audio dan memajukan fase ke Jeda dalam `< 20 detik`. Tunggu 1–2 menit: pastikan **tidak ada** notifikasi push `"Fokus selesai"` yang menyusul.
2. **Skenario aplikasi tertutup:** Saat fase Jeda (mis. 1 menit) sedang berjalan, **tutup aplikasi / kunci layar HP** sebelum waktu habis. Tunggu sekitar 25–80 detik setelah waktu jeda habis: pastikan push `"Jeda habis"` / `"Balik fokus yuk."` masuk ke HP, dan saat diketuk membuka `/timer` (fase baru berpindah ketika aplikasi dibuka).

### F. Pengingat Agenda (30 Menit Sebelum)
1. Nyalakan sakelar **Agenda 30 menit sebelum** di `/notifikasi` pada kedua akun.
2. Buat **Agenda Pribadi** hari ini dengan jam mulai **25 menit dari sekarang**: pastikan hanya pemilik agenda yang menerima push `"30 menit lagi"`.
3. Buat **Agenda Berdua** (`is_shared`) hari ini dengan jam mulai **25 menit dari sekarang**: pastikan **kedua perangkat akun** menerima push (dan bila salah satu akun mematikan sakelar Agenda, hanya akun yang aktif yang menerima).
4. Buat agenda بدون jam mulai (seharian): pastikan tidak ada push yang dikirim.

### G. Jam Tenang & Sembunyikan Isi (`hide_preview`)
1. **Jam tenang:** Atur **Jam tenang** di Akun B agar mencakup jam sekarang (mis. `00:00` sampai `23:59`). Kirim alert dan pesan dari Akun A: pastikan **tidak ada push** yang tiba di HP Akun B, tetapi saat Akun B membuka aplikasi, overlay alert dan pesan belum dibaca tetap tampil normal. Kembalikan jam tenang ke `22:00–06:00`.
2. **Sembunyikan isi di layar kunci:** Nyalakan **Sembunyikan isi di layar kunci** di Akun B. Kirim alert, pesan, dan picu deadline/agenda: pastikan layar kunci hanya menampilkan teks generik (`"Ada alert baru buat kamu."`, `"Ada pesan baru."`, `"Ada tugas yang segera jatuh tempo."`, `"Ada agenda sebentar lagi."`) tanpa satu kata pun dari isi asli.

### H. Penolakan Izin, Multi-Perangkat, Langganan Kedaluwarsa, & Status Cron
1. **Penolakan izin & pemulihan:** Di profil browser bersih (atau setelah mereset izin situs menjadi *Block*), buka `/notifikasi`: pastikan chip berwarna merah **"Diblokir di browser"** beserta langkah membuka blokir untuk Android/Chrome dan iPhone tampil jelas. Izinkan kembali dari pengaturan situs browser lalu muat ulang untuk memastikan chip pulih.
2. **Beberapa perangkat & hapus perangkat:** Login akun yang sama di HP dan laptop, aktifkan notifikasi di keduanya. Buka `/notifikasi`: pastikan kedua perangkat tampil, hanya perangkat yang sedang dipakai yang berlabel **Perangkat ini**, lalu hapus perangkat yang lain lewat tombol **Hapus** -> modal konfirmasi **Hentikan**.
3. **Langganan kedaluwarsa (`404/410`):** Reset izin notifikasi dari pengaturan browser di salah satu perangkat *tanpa* menekan Nonaktifkan di Pawgress, lalu kirim pesan/alert ke akun tersebut: push service akan mengembalikan `404/410` dan server otomatis membersihkan baris perangkat mati tersebut dari daftar **Perangkat kamu**.
4. **Peringatan cron mati:** Matikan sementara cron `schedule:run` di cPanel selama `> 11 menit`, lalu buka `/notifikasi`: pastikan bagian **Catatan** menampilkan waktu terakhir berjalan beserta peringatan merah **`"Cron mungkin tidak berjalan."`**. Hidupkan kembali cron dan tunggu 1 menit: peringatan hilang dan status berubah menjadi `"baru saja"` / `"1 menit lalu"`.

---

## 3. Tinjauan Privasi Layar Kunci & Mobile Checklist

- **Audit privasi konten:**
  - Tidak ada event, target, setoran, atau nominal rupiah **Celengan** yang pernah memicu notifikasi push (termasuk agenda berdua yang tertaut ke `savings_goal_id`).
  - Tidak ada riwayat atau hasil **Gemini AI** (*Tanya Wabul* / *Wabul Rapihin*) yang pernah masuk ke notifikasi.
  - Tabel `notification_logs` tidak memiliki kolom judul/isi dan hanya menyimpan `user_id`, `type`, `dedupe_key`, `subscription_id`, `status`, serta `error_code`.
- **Audit tampilan mobile (`docs/mobile-checklist.md`):**
  - Periksa `/notifikasi`, banner ajakan di Beranda, modal `"Boleh Wabul kirim notifikasi?"`, modal hapus perangkat, kartu `<x-px.install-card>`, dan `/offline` pada lebar **`360 px`**, **`390 px`**, **`412 px`**, dan **`768 px`** (baik di tab browser maupun mode standalone):
    - Tanpa scroll horizontal; dua kolom input jam tenang (`Mulai` / `Selesai`) tetap muat berdampingan di `360 px` dengan ukuran huruf `>= 16 px`.
    - Seluruh sakelar `role="switch"` (`aria-checked`), tombol, dan baris perangkat memiliki area sentuh `>= 44x44 px` dan navigasi bawah tidak menutupi tombol terbawah.
