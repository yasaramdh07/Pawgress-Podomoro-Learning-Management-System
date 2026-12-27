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


FASE 3: ATURAN TAMBAHAN
- Aplikasi sudah live dengan data asli. Migrasi hanya boleh MENAMBAH kolom/tabel (nullable atau punya default). Jangan menghapus, mengganti nama, atau mengubah tipe kolom yang sudah ada. Jangan menjalankan migrate:fresh atau perintah yang menghapus data di luar environment test/lokal.
- Docs tambahan: docs/prd-fase3.md dan docs/desain-fase3.md. Standar mobile di desain-fase3.md bagian 2 berlaku untuk semua UI, lama maupun baru.
- Mobile-first: setiap perubahan UI diuji di lebar 360, 390, 412, dan 768 px. Tidak boleh ada scroll horizontal atau elemen yang saling menutupi. Setelah Task 13b, ikuti docs/mobile-checklist.md.
- Tanpa npm/Vite. Pustaka JS pihak ketiga hanya dari CDN dengan versi dipasang tetap (bukan "latest"), memilih versi stabil yang sudah dirilis minimal 14 hari, dan hanya dimuat di halaman yang membutuhkannya.
- Game tidak boleh memanggil atau memengaruhi StatsService, StreakService, XP, level, leaderboard, maupun daily_stats.
- Privasi: item privat tidak pernah terlihat oleh pengguna lain. Fitur baru wajib memakai Policy dan punya test privasi.
- Factory reset harus ikut menghapus data tabel baru yang termasuk "data aktivitas".


FASE 4 (CELENGAN): ATURAN TAMBAHAN
- Docs tambahan: docs/prd-fase4.md dan docs/desain-fase4.md. Standar mobile di docs/desain-fase3.md bagian 2 berlaku untuk semua UI.
- UANG: semua nominal adalah bilangan bulat rupiah (unsignedBigInteger), TANPA float atau desimal di mana pun (database, PHP, JS). Batas per isian 9.999.999.999. Parsing dan format nominal hanya lewat satu helper App\Support\Money (parse "1.250.000" menjadi 1250000, format menjadi "Rp1.250.000"). Nominal dari browser selalu divalidasi ulang di server.
- Semua perhitungan (bagian per orang, pembulatan, kewajiban, terkumpul, sisa, perlu setor, status) berada di class murni App\Services\Savings\SavingsCalculator tanpa akses database, supaya bisa diuji unit dengan banyak kasus. Controller dan Blade tidak boleh menghitung sendiri.
- Aturan pembulatan: bagian tiap orang = floor(nominal x persen / 100); sisa rupiah ditambahkan ke pengguna dengan ID terkecil.
- Semua tanggal dan "hari ini" memakai Asia/Jakarta lewat helper jkt() dan jkt_today().
- Data Celengan hanya dapat diakses oleh dua akun aplikasi lewat Policy. Data keuangan TIDAK BOLEH masuk konteks Gemini (chatbot, analisis, Wabul Rapihin).
- Setiap perubahan data Celengan ditulis ke savings_activity_logs. Penghapusan memakai soft delete. Keperluan, setoran, dan target memakai lock_version untuk mencegah saling timpa (pola yang sama dengan Task 14).
- Keuangan tidak memengaruhi XP, level, streak, leaderboard, atau daily_stats.
- Factory reset harus menghapus semua tabel savings_*.
- Diagram digambar dengan SVG murni tanpa library. PDF dibuat on-demand dan TIDAK disimpan di server.
- Migrasi hanya menambah tabel/kolom. Jangan mengubah atau menghapus kolom yang sudah ada.