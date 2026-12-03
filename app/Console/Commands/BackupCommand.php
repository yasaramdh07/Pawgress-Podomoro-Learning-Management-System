<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;
use Throwable;

class BackupCommand extends Command
{
    protected $signature = 'pawgress:backup';

    protected $description = 'Buat backup SQLite ke storage/backups dan simpan 5 backup terakhir';

    public function handle(BackupService $backupService): int
    {
        try {
            $path = $backupService->createBackup();
        } catch (Throwable $exception) {
            $this->error('Backup gagal: ' . $exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Backup berhasil disimpan: ' . basename($path));

        return self::SUCCESS;
    }
}
