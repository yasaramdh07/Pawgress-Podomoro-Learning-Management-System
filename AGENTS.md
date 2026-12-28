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


FASE 5 (ALAT): ATURAN TAMBAHAN
- Docs tambahan: docs/prd-fase5.md dan docs/desain-fase5.md. Standar mobile di docs/desain-fase3.md bagian 2 berlaku untuk semua UI.
- SEMUA pemrosesan berkas terjadi di browser. DILARANG membuat route, controller, atau endpoint yang menerima unggahan berkas untuk fitur Alat, dan DILARANG mengirim isi atau nama berkas ke jaringan mana pun (termasuk analytics dan log). Semua route di bawah /alat hanya GET.
- Tidak ada penyimpanan: jangan menyimpan isi atau nama berkas di database, storage, localStorage, sessionStorage, IndexedDB, atau cache. localStorage hanya boleh untuk preferensi opsi (format, kualitas, ukuran halaman), tanpa nama berkas.
- Pustaka JS (pdf-lib, pdf.js beserta worker-nya, JSZip) di-HOST SENDIRI di public/assets/vendor/<nama>-<versi>/ dengan versi tetap (rilis stabil yang sudah minimal 14 hari). Boleh mengunduh berkas dist resmi sekali (dari paket npm resmi atau jsDelivr) untuk di-commit; tanpa build step dan tanpa npm di server; jangan commit node_modules. Catat nama, versi, sumber, lisensi, dan SHA-256 tiap berkas di docs/vendor.md, sertakan berkas lisensi, dan buat test PHPUnit yang gagal bila checksum berkas berbeda dari docs/vendor.md.
- Dengan Turbo, modul ES hanya dieksekusi sekali per URL. Skrip entri tiap halaman alat harus berupa skrip klasik yang memanggil import() lalu init() pada setiap turbo:load, dan membersihkan semuanya pada turbo:before-cache (hentikan proses, lepas event listener, revoke object URL, kecilkan kanvas ke 0x0, tutup ImageBitmap, hancurkan dokumen pdf.js).
- Logika murni (parser rentang halaman, perhitungan skala dan batas piksel, fit gambar ke halaman, pembersihan nama berkas, format ukuran, deteksi tipe dari magic bytes, pembaca orientasi EXIF JPEG, rencana pemisahan, penerapan susunan halaman) berada di modul ES tanpa akses DOM di public/assets/js/tools/core/, dengan test node --test di tests/js/ (hanya untuk pengembangan lokal; tidak butuh npm install dan tidak dijalankan di server).
- Tipe berkas divalidasi dari isi (magic bytes), bukan hanya ekstensi. Batas: 50 MB per berkas, 200 MB total, 300 halaman PDF, 40 gambar, 16 megapiksel per kanvas.
- Proses berat dikerjakan berurutan (satu berkas/halaman per waktu), memberi kesempatan UI bernapas (await setTimeout 0 secara berkala), menampilkan progres, dan bisa dibatalkan.
- Keuangan, XP, streak, dan Gemini tidak terlibat dalam fitur ini.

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