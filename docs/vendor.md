# Pustaka Vendor Lokal Fitur Alat (Fase 5)

Seluruh pustaka JavaScript untuk fitur **Alat** (`/alat`) di-host sendiri di dalam `public/assets/vendor/<nama>-<versi>/` dengan versi tetap (rilis stabil yang sudah berusia minimal 14 hari) tanpa CDN pihak ketiga saat pemrosesan berkas dan tanpa langkah build `npm`/Vite.

Setiap berkas diunduh utuh tanpa modifikasi dari tarball paket resmi registri npm, disertai berkas lisensinya, dan diverifikasi oleh test PHPUnit (`VendorChecksumTest`) menggunakan daftar SHA-256 di bawah ini.

## Ringkasan Paket

| Pustaka | Paket npm | Versi | Tanggal Rilis | Lisensi | Sumber Tarball Resmi |
|---|---|---|---|---|---|
| pdf-lib | `pdf-lib` | `1.17.1` | `2021-11-06` | `MIT` | https://registry.npmjs.org/pdf-lib/-/pdf-lib-1.17.1.tgz |
| pdf.js (pdfjs-dist legacy build) | `pdfjs-dist` | `6.5.438` | `2026-11-01` | `Apache-2.0` | https://registry.npmjs.org/pdfjs-dist/-/pdfjs-dist-6.5.438.tgz |
| JSZip | `jszip` | `3.10.2` | `2026-09-08` | `(MIT OR GPL-3.0-or-later)` | https://registry.npmjs.org/jszip/-/jszip-3.10.2.tgz |

## Rincian & Catatan Pemilihan Build

- **`pdf-lib-1.17.1` (`pdf-lib@1.17.1`, lisensi `MIT`):** Build UMD minified resmi (`dist/pdf-lib.min.js`) untuk penggabungan, pemisahan, rotasi, dan penyusunan PDF di browser.
- **`pdfjs-6.5.438` (`pdfjs-dist@6.5.438`, lisensi `Apache-2.0`):** Build `legacy` minified resmi (`legacy/build/pdf.min.mjs` dan `legacy/build/pdf.worker.min.mjs`) untuk kompatibilitas browser Android & iOS Safari umum, dengan Web Worker same-origin.
- **`jszip-3.10.2` (`jszip@3.10.2`, lisensi `(MIT OR GPL-3.0-or-later)`):** Build minified resmi (`dist/jszip.min.js`) untuk mengemas banyak berkas hasil (PDF terpisah atau gambar halaman) menjadi satu arsip `.zip` di browser.

## Daftar Berkas & Checksum SHA-256

| Path Berkas | Ukuran (Byte) | SHA-256 |
|---|---:|---|
| `public/assets/vendor/pdf-lib-1.17.1/pdf-lib.min.js` | 525099 | `0f9a5cad07941f0826586c94e089d89b918c46e5c17cf2d5a3c6f666e3bc694f` |
| `public/assets/vendor/pdf-lib-1.17.1/LICENSE.md` | 1070 | `f2c9fc00fdb66eb99ac156ba52d734af66d8d309f65753ae809ad34ee2883bcb` |
| `public/assets/vendor/pdfjs-6.5.438/pdf.min.mjs` | 537769 | `522ad2c83bc8a0010e7f0cc60d0892b77c8d2bf2c9702dc12288311d94270f42` |
| `public/assets/vendor/pdfjs-6.5.438/pdf.worker.min.mjs` | 1327591 | `b4c8353ded0d88d2e2009574a29eb4e0c3ff7e942ecdf51ef5f71566a9667f31` |
| `public/assets/vendor/pdfjs-6.5.438/LICENSE` | 10174 | `0d542e0c8804e39aa7f37eb00da5a762149dc682d7829451287e11b938e94594` |
| `public/assets/vendor/jszip-3.10.2/jszip.min.js` | 97781 | `7f839b2d4688b845c105ebf5d2f9803075f91ea0fe72bdaac176c3a04dd3d2c1` |
| `public/assets/vendor/jszip-3.10.2/LICENSE.markdown` | 33753 | `566c953c6090b1218ca6217dd7359d45dde46581968586dc607d59a78af6a9c4` |

## Pemakaian per Alat

| Alat | pdf-lib | pdf.js | JSZip |
|---|:-:|:-:|:-:|
| Gabung PDF | ya | thumbnail | - |
| Gambar ke PDF | ya | - | - |
| Pisah PDF | ya | thumbnail | ya (bila > 1 hasil) |
| Atur halaman PDF | ya | thumbnail | - |
| PDF ke Gambar | - | render halaman | ya (bila > 1 hasil) |
| Gambar (kompres/ukuran/format) | - | - | ya (bila > 1 hasil) |

Pustaka dimuat hanya di halaman yang membutuhkannya (public/assets/js/tools/core/loader.js). Tidak ada pustaka JavaScript lain yang dipakai fitur Alat; seluruh logika lain adalah kode Pawgress sendiri.

## Ukuran Total

Total berkas vendor sekitar 2,5 MB tidak terkompresi (pdf.worker.min.mjs 1,3 MB, pdf.min.mjs 0,5 MB, pdf-lib 0,5 MB, JSZip 0,1 MB, ditambah berkas lisensi). Berkas ini hanya diunduh browser saat alat yang memerlukannya dibuka. Server menyajikannya sebagai berkas statis tanpa proses PHP.

## Cara Memeriksa atau Memperbarui

1. Periksa checksum: php artisan test --filter=VendorChecksumTest (gagal bila ada berkas berubah atau hilang).
2. Memperbarui versi: unduh tarball resmi dari registri npm (versi stabil minimal 14 hari), salin berkas dist ke public/assets/vendor/<nama>-<versi>/, hitung SHA-256 (Get-FileHash -Algorithm SHA256), perbarui tabel di atas, path di public/assets/js/tools/core/loader.js, dan hapus folder versi lama.
3. Server harus menyajikan .mjs sebagai 	ext/javascript (AddType sudah ada di public/.htaccess).
