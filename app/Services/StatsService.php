<?php

namespace App\Services;

use App\Models\DailyStat;
use App\Models\FocusSession;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

class StatsService
{
    public function __construct(
        private readonly StreakService $streakService,
    ) {}

    /**
     * Recompute DailyStat for a user on a given Asia/Jakarta date from FocusSession and Task logs.
     */
    public function recompute(User $user, DateTimeInterface|string $date): DailyStat
    {
        $jakartaDay = $date instanceof DateTimeInterface
            ? jkt($date)->startOfDay()
            : Carbon::parse($date, 'Asia/Jakarta')->startOfDay();

        $dateStr = $jakartaDay->toDateString();
        $startUtc = $jakartaDay->copy()->utc();
        $endUtc = $jakartaDay->copy()->endOfDay()->utc();

        $sessions = FocusSession::query()
            ->where('user_id', $user->getKey())
            ->where('status', '!=', FocusSession::STATUS_ACTIVE)
            ->whereNotNull('ended_at')
            ->whereBetween('ended_at', [$startUtc, $endUtc])
            ->get();

        $focusMinutes = (int) $sessions->sum(fn (FocusSession $session) => $session->actualFocusMinutes());
        $sessionsCompleted = $sessions->where('status', FocusSession::STATUS_COMPLETED)->count();

        $tasksCompleted = Task::query()
            ->where('user_id', $user->getKey())
            ->whereNotNull('xp_awarded_at')
            ->whereBetween('xp_awarded_at', [$startUtc, $endUtc])
            ->count();

        $stat = DailyStat::query()->updateOrCreate(
            [
                'user_id' => $user->getKey(),
                'date' => $dateStr,
            ],
            [
                'focus_minutes' => $focusMinutes,
                'sessions_completed' => $sessionsCompleted,
                'tasks_completed' => $tasksCompleted,
            ]
        );

        $this->streakService->recalculateForUser($user);

        $isActiveDay = $this->streakService->isActiveStat($stat);
        $streakOnDate = $isActiveDay ? $this->streakService->streakLengthOn($user, $dateStr) : 0;
        $minBonusDays = (int) config('pawgress.streak_bonus_min_days', 3);
        $bonusAwarded = $isActiveDay && $streakOnDate >= $minBonusDays;

        $xpPerMin = (int) config('pawgress.xp_per_focus_minute', 1);
        $xpPerTask = (int) config('pawgress.xp_per_task_completed', 10);
        $xpBonus = (int) config('pawgress.xp_streak_bonus', 10);

        $stat->bonus_xp_awarded = $bonusAwarded;
        $stat->xp = ($focusMinutes * $xpPerMin) + ($tasksCompleted * $xpPerTask) + ($bonusAwarded ? $xpBonus : 0);
        $stat->save();

        return $stat->fresh();
    }

    /**
     * Recompute all historical DailyStat and Streak rows for one user idempotently.
     */
    public function recalculateAllForUser(User $user): void
    {
        // Backfill xp_awarded_at for any done tasks that have completed_at but no xp_awarded_at yet.
        Task::query()
            ->where('user_id', $user->getKey())
            ->where('status', Task::STATUS_DONE)
            ->whereNotNull('completed_at')
            ->whereNull('xp_awarded_at')
            ->each(function (Task $task): void {
                $task->update(['xp_awarded_at' => $task->completed_at]);
            });

        $sessionDates = FocusSession::query()
            ->where('user_id', $user->getKey())
            ->where('status', '!=', FocusSession::STATUS_ACTIVE)
            ->whereNotNull('ended_at')
            ->pluck('ended_at')
            ->map(fn ($dt) => jkt($dt)->toDateString());

        $taskDates = Task::query()
            ->where('user_id', $user->getKey())
            ->whereNotNull('xp_awarded_at')
            ->pluck('xp_awarded_at')
            ->map(fn ($dt) => jkt($dt)->toDateString());

        $existingDates = DailyStat::query()
            ->where('user_id', $user->getKey())
            ->pluck('date')
            ->map(fn ($d) => Carbon::parse($d)->format('Y-m-d'));

        $allDates = $sessionDates
            ->merge($taskDates)
            ->merge($existingDates)
            ->unique()
            ->sort()
            ->values();

        foreach ($allDates as $dateStr) {
            $this->recompute($user, $dateStr);
        }

        $this->streakService->recalculateForUser($user);
    }

    public function totalXp(User $user): int
    {
        if (! $user->exists) {
            return 0;
        }

        return (int) DailyStat::query()
            ->where('user_id', $user->getKey())
            ->sum('xp');
    }

    public function levelForXp(int $xp): int
    {
        $perLevel = max(1, (int) config('pawgress.xp_per_level', 250));

        return 1 + (int) floor(max(0, $xp) / $perLevel);
    }

    /**
     * @return array{
     *     total_xp: int,
     *     level: int,
     *     xp_per_level: int,
     *     xp_into_level: int,
     *     xp_to_next: int,
     *     progress_percent: int
     * }
     */
    public function levelProgress(User $user): array
    {
        $totalXp = $this->totalXp($user);
        $perLevel = max(1, (int) config('pawgress.xp_per_level', 250));
        $level = $this->levelForXp($totalXp);
        $intoLevel = $totalXp % $perLevel;
        $toNext = $perLevel - $intoLevel;
        $percent = (int) min(100, round(($intoLevel / $perLevel) * 100));

        return [
            'total_xp' => $totalXp,
            'level' => $level,
            'xp_per_level' => $perLevel,
            'xp_into_level' => $intoLevel,
            'xp_to_next' => $toNext,
            'progress_percent' => $percent,
        ];
    }

    public function weeklyFocusMinutes(User $user, ?Carbon $referenceDate = null): int
    {
        if (! $user->exists) {
            return 0;
        }

        $ref = ($referenceDate ? jkt($referenceDate) : jkt_today())->copy();
        $weekStart = $ref->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
        $weekEnd = $ref->copy()->endOfWeek(Carbon::SUNDAY)->toDateString();

        return (int) DailyStat::query()
            ->where('user_id', $user->getKey())
            ->whereBetween('date', [$weekStart, $weekEnd])
            ->sum('focus_minutes');
    }

    /**
     * Build weekly leaderboard (Mon-Sun Asia/Jakarta) and pair progress data.
     * Only aggregate counts are exposed so private items never leak.
     *
     * @return array<string, mixed>
     */
    public function pairProgress(User $user): array
    {
        $today = jkt_today();
        $weekStart = $today->copy()->startOfWeek(Carbon::MONDAY);
        $weekEnd = $today->copy()->endOfWeek(Carbon::SUNDAY);
        $prevWeekStart = $weekStart->copy()->subWeek();
        $prevWeekEnd = $weekEnd->copy()->subWeek();

        $partner = $user->partner();
        $users = collect([$user, $partner])->filter()->values();

        $cards = $users->map(function (User $u) use ($today, $weekStart, $weekEnd, $prevWeekStart, $prevWeekEnd, $user): array {
            $weekStats = DailyStat::query()
                ->where('user_id', $u->getKey())
                ->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
                ->selectRaw('COALESCE(SUM(focus_minutes), 0) as minutes, COALESCE(SUM(tasks_completed), 0) as tasks, COALESCE(SUM(sessions_completed), 0) as sessions')
                ->first();

            $prevMinutes = (int) DailyStat::query()
                ->where('user_id', $u->getKey())
                ->whereBetween('date', [$prevWeekStart->toDateString(), $prevWeekEnd->toDateString()])
                ->sum('focus_minutes');

            $todayStat = DailyStat::query()
                ->where('user_id', $u->getKey())
                ->whereDate('date', $today->toDateString())
                ->first();

            return [
                'user_id' => $u->id,
                'name' => $u->name,
                'username' => $u->username,
                'avatar_url' => $u->avatarUrl(),
                'is_self' => $u->id === $user->id,
                'level' => $this->levelProgress($u),
                'streak' => $this->streakService->statusFor($u),
                'weekly_minutes' => (int) ($weekStats->minutes ?? 0),
                'weekly_tasks' => (int) ($weekStats->tasks ?? 0),
                'weekly_sessions' => (int) ($weekStats->sessions ?? 0),
                'prev_week_minutes' => $prevMinutes,
                'today_minutes' => (int) ($todayStat?->focus_minutes ?? 0),
                'today_sessions' => (int) ($todayStat?->sessions_completed ?? 0),
                'today_tasks' => (int) ($todayStat?->tasks_completed ?? 0),
            ];
        });

        $leaderboard = $cards
            ->sort(function (array $a, array $b): int {
                if ($a['weekly_minutes'] !== $b['weekly_minutes']) {
                    return $b['weekly_minutes'] <=> $a['weekly_minutes'];
                }

                if ($a['weekly_sessions'] !== $b['weekly_sessions']) {
                    return $b['weekly_sessions'] <=> $a['weekly_sessions'];
                }

                return $a['user_id'] <=> $b['user_id'];
            })
            ->values();

        $maxMinutes = max(1, (int) $leaderboard->max('weekly_minutes'));
        $leaderboard = $leaderboard->map(function (array $entry) use ($maxMinutes): array {
            $entry['bar_percent'] = (int) min(100, round(($entry['weekly_minutes'] / $maxMinutes) * 100));

            return $entry;
        });

        $prevWinnerId = null;
        if ($cards->count() >= 2) {
            $sortedPrev = $cards->sortByDesc('prev_week_minutes')->values();
            if ($sortedPrev[0]['prev_week_minutes'] > 0 && $sortedPrev[0]['prev_week_minutes'] > $sortedPrev[1]['prev_week_minutes']) {
                $prevWinnerId = $sortedPrev[0]['user_id'];
            }
        } elseif ($cards->count() === 1 && $cards[0]['prev_week_minutes'] > 0) {
            $prevWinnerId = $cards[0]['user_id'];
        }

        $combinedMinutes = (int) $cards->sum('weekly_minutes');
        $supportiveMessage = $this->buildSupportiveMessage($combinedMinutes);

        return [
            'week_label' => $weekStart->copy()->locale('id')->translatedFormat('j M') . ' - ' . $weekEnd->copy()->locale('id')->translatedFormat('j M Y'),
            'self' => $cards->firstWhere('is_self', true),
            'partner' => $cards->firstWhere('is_self', false),
            'leaderboard' => $leaderboard->all(),
            'prev_week_winner_id' => $prevWinnerId,
            'combined_minutes' => $combinedMinutes,
            'supportive_message' => $supportiveMessage,
        ];
    }

    private function buildSupportiveMessage(int $combinedMinutes): string
    {
        if ($combinedMinutes <= 0) {
            return 'Minggu ini masih baru. Satu sesi fokus bareng sudah jadi awal yang bagus!';
        }

        $hours = intdiv($combinedMinutes, 60);
        $rem = $combinedMinutes % 60;

        if ($hours > 0 && $rem > 0) {
            return "Kalian berdua sudah {$hours} jam {$rem} menit fokus bareng minggu ini.";
        }

        if ($hours > 0) {
            return "Kalian berdua sudah {$hours} jam fokus bareng minggu ini.";
        }

        return "Kalian berdua sudah {$combinedMinutes} menit fokus bareng minggu ini.";
    }
}
