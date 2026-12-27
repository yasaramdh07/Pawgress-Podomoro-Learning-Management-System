<?php

namespace Tests\Unit;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class VendorChecksumTest extends TestCase
{
    public function test_all_self_hosted_vendor_files_match_sha256_checksums_in_docs_vendor_md(): void
    {
        $docPath = base_path('docs/vendor.md');
        $this->assertFileExists($docPath, 'Berkas docs/vendor.md wajib tersedia.');

        $markdown = (string) file_get_contents($docPath);

        preg_match_all(
            '/^\|\s*`(public\/assets\/vendor\/[^`]+)`\s*\|\s*(\d+)\s*\|\s*`([a-f0-9]{64})`\s*\|\s*$/m',
            $markdown,
            $matches,
            PREG_SET_ORDER
        );

        $this->assertNotEmpty($matches, 'Tabel checksum SHA-256 di docs/vendor.md tidak boleh kosong.');

        $documentedPaths = [];

        foreach ($matches as $row) {
            [, $relPath, $expectedSizeStr, $expectedSha256] = $row;
            $fullPath = base_path($relPath);

            $this->assertFileExists($fullPath, "Berkas vendor {$relPath} tidak ditemukan.");
            $this->assertSame(
                (int) $expectedSizeStr,
                filesize($fullPath),
                "Ukuran byte {$relPath} berbeda dari docs/vendor.md."
            );
            $this->assertSame(
                strtolower($expectedSha256),
                strtolower((string) hash_file('sha256', $fullPath)),
                "Checksum SHA-256 {$relPath} tidak cocok dengan docs/vendor.md!"
            );

            $documentedPaths[$relPath] = true;
        }

        // Pastikan ketiga pustaka utama & berkas lisensinya tercatat
        $hasPdfLib = false;
        $hasPdfJs = false;
        $hasPdfWorker = false;
        $hasJsZip = false;
        $licenseCount = 0;

        foreach (array_keys($documentedPaths) as $relPath) {
            if (str_ends_with($relPath, '/pdf-lib.min.js')) {
                $hasPdfLib = true;
            } elseif (str_ends_with($relPath, '/pdf.min.mjs')) {
                $hasPdfJs = true;
            } elseif (str_ends_with($relPath, '/pdf.worker.min.mjs')) {
                $hasPdfWorker = true;
            } elseif (str_ends_with($relPath, '/jszip.min.js')) {
                $hasJsZip = true;
            }

            if (stripos(basename($relPath), 'LICENSE') !== false) {
                $licenseCount++;
            }
        }

        $this->assertTrue($hasPdfLib, 'pdf-lib.min.js harus tercatat di docs/vendor.md.');
        $this->assertTrue($hasPdfJs, 'pdf.min.mjs harus tercatat di docs/vendor.md.');
        $this->assertTrue($hasPdfWorker, 'pdf.worker.min.mjs harus tercatat di docs/vendor.md.');
        $this->assertTrue($hasJsZip, 'jszip.min.js harus tercatat di docs/vendor.md.');
        $this->assertGreaterThanOrEqual(3, $licenseCount, 'Setiap pustaka vendor wajib menyertakan berkas lisensi.');

        // Pastikan tidak ada berkas tak tercatat di dalam public/assets/vendor/
        $vendorDir = public_path('assets/vendor');
        $this->assertDirectoryExists($vendorDir);

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($vendorDir, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $fileInfo) {
            if (! $fileInfo->isFile()) {
                continue;
            }
            $rel = str_replace('\\', '/', substr($fileInfo->getPathname(), strlen(base_path()) + 1));
            $this->assertArrayHasKey(
                $rel,
                $documentedPaths,
                "Berkas {$rel} ada di public/assets/vendor/ tetapi belum dicatat checksum-nya di docs/vendor.md."
            );
        }
    }
}
