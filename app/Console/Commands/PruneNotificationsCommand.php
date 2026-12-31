<?php

namespace App\Console\Commands;

use App\Models\NotificationLog;
use Illuminate\Console\Command;

class PruneNotificationsCommand extends Command
{
    protected $signature = 'pawgress:prune-notifications {--days=30 : Hapus notification_logs yang lebih lama dari jumlah hari ini}';

    protected $description = 'Bersihkan baris notification_logs lama (bawaan > 30 hari)';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days);

        $deleted = NotificationLog::query()
            ->where('created_at', '<', $cutoff)
            ->delete();

        $this->info("Berhasil menghapus {$deleted} log notifikasi yang lebih lama dari {$days} hari.");

        return self::SUCCESS;
    }
}
