<?php

namespace App\Listeners;

use App\Events\FocusSessionFinished;
use App\Services\StatsService;

class HandleFocusSessionFinished
{
    public function __construct(
        private readonly StatsService $statsService,
    ) {}

    public function handle(FocusSessionFinished $event): void
    {
        $session = $event->session->loadMissing('user');
        if (! $session->user) {
            return;
        }

        $beforeLevel = $this->statsService->levelProgress($session->user)['level'];
        $targetDate = jkt($session->ended_at ?? now());
        $this->statsService->recompute($session->user, $targetDate);
        $afterLevel = $this->statsService->levelProgress($session->user)['level'];

        if ($afterLevel > $beforeLevel && app()->bound('session.store')) {
            session()->flash('level_up', $afterLevel);
        }
    }
}
