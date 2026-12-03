# Pawgress: aturan proyek (baca sebelum mengerjakan task apa pun)

Proyek: Pawgress, web app produktivitas untuk 2 pengguna (Ilyasa sebagai owner dan pasangannya).
Domain produksi: https://pawgress.my.id. Maskot: kucing pixel bernama Wabul.
Acuan di repo: docs/prd.md (apa yang dibangun), docs/desain.md (bagaimana tampilannya), aset brand di public/assets/brand/.
Bila prompt task bertentangan dengan dokumen, ikuti prompt task dan catat selisihnya di README bagian "Catatan keputusan".

STACK (jangan diganti)
- Laravel 11/12, PHP 8.2+, Blade, SQLite mode WAL (tanpa MySQL), Bootstrap 5 lewat CDN (hanya grid dan utilitas; komponen ditimpa tema pixel), JavaScript vanilla, Turbo Drive lewat CDN dengan versi dipasang tetap.
- Tidak ada langkah build npm: jangan pakai Vite atau Node. CSS dan JS ditulis biasa di public/assets/css dan public/assets/js.
- Bahasa: teks antarmuka Indonesia; kode, nama tabel/kolom/route/class dalam Inggris.
- Waktu: simpan UTC (bawaan Laravel). Tampilan dan "hari" (streak, leaderboard, agenda) memakai Asia/Jakarta lewat helper jkt() yang dibuat di Task 0.

KEAMANAN
- .env tidak pernah di-commit. Tidak ada password, PIN, atau API key di kode. .env.example hanya berisi nama variabel dengan nilai kosong.
- Tidak ada halaman pendaftaran. Semua data dilindungi Policy. Item bertanda privat tidak boleh terlihat oleh pengguna lain.
- Gunakan FormRequest untuk validasi, CSRF aktif, output di-escape, rate limit untuk login dan aksi sensitif.

KUALITAS KODE
- Eloquent, FormRequest, Policy. Logika bisnis di class Service, bukan di controller.
- Blade component bernama <x-px.*> untuk elemen UI sesuai docs/desain.md. Mobile-first.
- Tulis test (PHPUnit atau Pest) untuk aturan penting: privasi, timer, streak, factory reset.
- Jangan menambah paket Composer atau library JS tanpa alasan; bila perlu, catat alasannya di README.
- Jangan memakai WebSocket. Jangan menyimpan data penting di localStorage.

ALUR KERJA
- Satu task = satu commit (Conventional Commits, contoh: feat(task-3): tugas dengan opsi privat).
- Jangan mengerjakan hal di luar task. Tambah migrasi baru per task, jangan mengedit migrasi task lama kecuali memperbaiki bug.
- Sebelum commit: jalankan php artisan test dan php artisan migrate:fresh --seed tanpa galat.
- Setelah selesai, laporkan singkat: file utama yang dibuat/diubah, perintah menjalankan, dan hal yang perlu diuji manual.