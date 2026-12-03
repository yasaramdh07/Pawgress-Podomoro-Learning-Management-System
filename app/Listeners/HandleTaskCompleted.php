<?php

namespace App\Listeners;

use App\Events\TaskCompleted;
use App\Models\Task;
use App\Services\StatsService;
use Illuminate\Support\Facades\DB;

class HandleTaskCompleted
{
    public function __construct(
        private readonly StatsService $statsService,
    ) {}

    public function handle(TaskCompleted $event): void
    {
        $task = DB::transaction(function () use ($event): ?Task {
            $locked = Task::query()->with('user')->whereKey($event->task->id)->lockForUpdate()->first();
            if (! $locked || $locked->xp_awarded_at !== null) {
                return null;
            }

            $locked->xp_awarded_at = $locked->completed_at ?? now();
            $locked->save();

            return $locked;
        });

        if (! $task || ! $task->user) {
            return;
        }

        $beforeLevel = $this->statsService->levelProgress($task->user)['level'];
        $this->statsService->recompute($task->user, jkt($task->xp_awarded_at));
        $afterLevel = $this->statsService->levelProgress($task->user)['level'];

        if ($afterLevel > $beforeLevel && app()->bound('session.store')) {
            session()->flash('level_up', $afterLevel);
        }
    }
}
