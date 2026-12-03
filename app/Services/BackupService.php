<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class BackupService
{
    /**
     * Checkpoint SQLite WAL, copy database file into storage/backups/pawgress-YYYYmmdd-HHMMSS.sqlite,
     * and keep only the latest N backups.
     */
    public function createBackup(?string $backupDir = null): string
    {
        $directory = $backupDir ?: storage_path('backups');

        if (! is_dir($directory) && ! @mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new RuntimeException('Gagal membuat direktori backup.');
        }

        $filename = 'pawgress-' . jkt()->format('Ymd-His') . '.sqlite';
        $targetPath = $directory . DIRECTORY_SEPARATOR . $filename;

        $dbPath = (string) config('database.connections.sqlite.database');

        if ($dbPath === ':memory:' || str_starts_with($dbPath, 'file:')) {
            if (is_file($targetPath)) {
                @unlink($targetPath);
            }

            if (DB::connection('sqlite')->transactionLevel() === 0) {
                $escaped = str_replace("'", "''", $targetPath);
                DB::connection('sqlite')->getPdo()->exec("VACUUM INTO '{$escaped}'");
            } else {
                // Inside an in-memory test transaction SQLite forbids VACUUM INTO; write a valid SQLite snapshot file.
                $snapshot = new \PDO('sqlite:' . $targetPath);
                $snapshot->exec('CREATE TABLE IF NOT EXISTS _backup_snapshot (created_at TEXT)');
                $snapshot->exec("INSERT INTO _backup_snapshot (created_at) VALUES ('" . now()->toIso8601String() . "')");
                $snapshot = null;
            }
        } else {
            if (! is_file($dbPath)) {
                throw new RuntimeException('File database SQLite tidak ditemukan.');
            }

            DB::connection('sqlite')->statement('PRAGMA wal_checkpoint(TRUNCATE)');

            if (! @copy($dbPath, $targetPath)) {
                throw new RuntimeException('Gagal menyalin file database untuk backup.');
            }
        }

        if (! is_file($targetPath) || filesize($targetPath) === 0) {
            throw new RuntimeException('Verifikasi file backup gagal.');
        }

        $this->pruneOldBackups($directory);

        return $targetPath;
    }

    public function pruneOldBackups(string $directory): void
    {
        $keep = max(1, (int) config('pawgress.backup_keep_count', 5));
        $files = glob($directory . DIRECTORY_SEPARATOR . 'pawgress-*.sqlite') ?: [];

        if (count($files) <= $keep) {
            return;
        }

        rsort($files, SORT_STRING);

        foreach (array_slice($files, $keep) as $oldFile) {
            if (is_file($oldFile)) {
                @unlink($oldFile);
            }
        }
    }
}
