<?php

namespace App\Console\Commands;

use App\Services\Notifications\DueReminderService;
use Illuminate\Console\Command;

class NotifyDueCommand extends Command
{
    protected $signature = 'pawgress:notify-due {--dry-run : Cetak pengingat yang akan dikirim tanpa mengirim push atau mencatat log}';

    protected $description = 'Periksa dan kirim pengingat Web Push untuk deadline tugas, timer, dan agenda yang jatuh tempo';

    public function handle(DueReminderService $service): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $result = $service->process(now(), $dryRun);

        if ($dryRun) {
            if ($result['candidates'] === []) {
                $this->info('[DRY-RUN] Tidak ada pengingat yang jatuh tempo saat ini.');

                return self::SUCCESS;
            }

            $this->info('[DRY-RUN] Pengingat yang akan dikirim (' . count($result['candidates']) . '):');
            foreach ($result['candidates'] as $item) {
                $this->line(sprintf(
                    ' - [%s] key=%s (%s)',
                    $item['type'],
                    $item['dedupe_key'],
                    $item['description']
                ));
            }

            return self::SUCCESS;
        }

        $this->info(sprintf(
            'Pemeriksaan pengingat selesai: %d terkirim, %d dilewati.',
            $result['sent'],
            $result['skipped']
        ));

        return self::SUCCESS;
    }
}
