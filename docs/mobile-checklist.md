# Checklist Regresi Mobile Pawgress

Acuan: [`docs/desain-fase3.md`](desain-fase3.md) bagian 2 dan [`docs/mobile-audit.md`](mobile-audit.md).  
Wajib diperiksa pada setiap task setelah Task 13b (minimal di lebar **360 px**, **390 px**, **412 px**, **768 px**, plus **landscape** untuk halaman layar penuh seperti Timer atau Game).

1. **Tanpa scroll horizontal:** Tidak ada scrollbar mendatar di halaman mana pun pada `360`, `390`, `412`, dan `768 px`.
2. **Flex & teks dinamis aman:** Setiap elemen `flex`/`grid` berisi teks dinamis memakai `min-width: 0` dan `overflow-wrap: anywhere` (termasuk `.px-card__head` dan `.px-dash-row`).
3. **Padding sisi & satu kolom:** Padding sisi halaman `12px` pada `360–389 px` dan `16px` pada `>= 390 px`; tata letak satu kolom di bawah `768 px`.
4. **Grid form di `768 px`:** Tidak memakai `col-md-2` atau `col-sm-3` untuk input tanggal/jam, dropdown, atau tombol berlabel teks pixel agar tidak meluber di tablet `768 px`.
5. **Tabel/grid lebar ramah HP:** Tidak ada `<table>` lebar mentah; daftar jadwal/data bertumpuk sebagai kartu di bawah `768 px` atau terbungkus kontainer `overflow-x: auto`.
6. **Pakai `dvh` bukan `vh`:** Tinggi layar penuh dan modal memakai `dvh` (`100dvh`), tidak pernah `100vh`.
7. **Area aman notch & bar bawah:** Header, navigasi bawah, toast, modal, dan overlay melayang menghormati `env(safe-area-inset-top/bottom/left/right)`.
8. **Variabel tumpukan bawah:** Elemen bawah memakai `--bottom-nav-h`, `--mini-player-h`, `--mini-timer-h`, dan `--fab-h`; isi halaman mendapat `padding-bottom` dinamis agar konten terbawah tidak tertutup.
9. **Skala z-index baku:** Selalu mengikuti `konten 0`, `navigasi 20`, `mini-player 30`, `mini-timer 40`, `tombol melayang 50`, `toast 60`, `modal 70`, `overlay alert 80`.
10. **Overlay tidak bertumpuk & tidak raksasa:** Mini-player musik, mini-timer, FAB, dan toast tidak saling menimpa; lebar mini-player musik dibatasi (`<= 360px` di tablet `480–1023 px`).
11. **Target sentuh >= 44x44 px:** Seluruh tombol, chip, summary akordeon, slider volume, dan tautan item punya area ketuk minimal `44x44 px` dan jarak antar target minimal `8 px`.
12. **Bebas efek hover menempel & jeda ketuk:** Semua `:hover` dibungkus `@media (hover: hover)` dan elemen interaktif memakai `touch-action: manipulation`.
13. **Pemisahan aksi berbahaya:** Tombol `--danger` (`Hapus`, `Berhenti`) tidak menempel di sebelah tombol utama (pakai `.px-actions-split` + `.px-action-danger` atau jarak jelas).
14. **Aksi utama terjangkau ibu jari:** Tombol aksi utama nyaman dijangkau satu tangan di setengah bawah layar atau penuh lebar di `360 px` bila perlu.
15. **Teks pixel `Press Start 2P` aman:** Ukuran minimal `10 px`, judul halaman maksimal 2 baris di `360 px`, badge/tombol/nama dialog tidak meluber keluar kartu.
16. **Isi teks terbaca:** Teks isi VT323 minimal `20 px` (`22 px` default) dan tidak terpotong.
17. **Input >= 16 px (bebas zoom iOS):** Seluruh `input`, `select`, dan `textarea` berukuran huruf minimal `16 px` serta `max-width: 100%; min-width: 0;`.
18. **Keyboard layar tidak menutup kolom tulis:** Kolom tulis chat/form panjang memakai `.px-composer` / `.px-form-sticky-bar` dan dukungan `visualViewport` (`body.px-kbd-open`).
19. **Modal bisa digulir & tombol menempel:** Modal memakai `max-height: calc(100dvh - 32px - ...)` dengan `.px-modal__body` scrollable dan tombol aksi selalu terlihat di `.px-modal__foot`.
20. **Gambar & media terkendali:** Semua gambar/SVG memakai `max-width: 100%` tanpa meluber dan foto profil tetap proporsional.
21. **Orientasi landscape layar pendek:** Layar konsol penuh (Timer, Game) tetap bisa melihat maskot, informasi utama, dan tombol aksi tanpa terpotong pada tinggi `360–412 px`.
22. **Stabil setelah pindah halaman Turbo Drive:** Menu "Lainnya" & modal tertutup bersih saat `turbo:before-cache`, tanpa listener duplikat, dan `#px-music-player` tetap stabil tanpa reload.
