<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\StatsService;
use Illuminate\Console\Command;

class RecalcStatsCommand extends Command
{
    protected $signature = 'pawgress:recalc-stats {--user= : ID pengguna tertentu}';

    protected $description = 'Hitung ulang seluruh DailyStat dan Streak dari log sesi dan tugas secara idempoten';

    public function handle(StatsService $statsService): int
    {
        $query = User::query()->orderBy('id');

        if ($this->option('user')) {
            $query->whereKey((int) $this->option('user'));
        }

        $users = $query->get();

        foreach ($users as $user) {
            $statsService->recalculateAllForUser($user);
            $this->info("Statistik diperbarui untuk {$user->username}.");
        }

        return self::SUCCESS;
    }
}
