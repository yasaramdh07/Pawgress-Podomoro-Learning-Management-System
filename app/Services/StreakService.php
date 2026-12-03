<?php

namespace App\Services;

use App\Models\DailyStat;
use App\Models\Streak;
use App\Models\User;
use Carbon\Carbon;

class StreakService
{
    public function isActiveStat(?DailyStat $stat): bool
    {
        if (! $stat) {
            return false;
        }

        $minMinutes = (int) config('pawgress.streak_active_min_minutes', 25);

        return $stat->sessions_completed >= 1 || $stat->focus_minutes >= $minMinutes;
    }

    /**
     * Recompute a user's Streak record idempotently from DailyStat history (Asia/Jakarta dates).
     */
    public function recalculateForUser(User $user): Streak
    {
        $today = jkt_today()->toDateString();
        $yesterday = jkt_today()->subDay()->toDateString();

        $activeDates = DailyStat::query()
            ->where('user_id', $user->getKey())
            ->where('date', '<=', $today)
            ->orderBy('date')
            ->get()
            ->filter(fn (DailyStat $stat) => $this->isActiveStat($stat))
            ->map(fn (DailyStat $stat) => $stat->date->format('Y-m-d'))
            ->unique()
            ->values()
            ->all();

        $longest = 0;
        $run = 0;
        $prevDate = null;

        foreach ($activeDates as $dateStr) {
            if ($prevDate !== null && Carbon::parse($prevDate, 'Asia/Jakarta')->addDay()->toDateString() === $dateStr) {
                $run += 1;
            } else {
                $run = 1;
            }

            if ($run > $longest) {
                $longest = $run;
            }
            $prevDate = $dateStr;
        }

        $lastActive = $activeDates !== [] ? end($activeDates) : null;
        $current = 0;

        if ($lastActive === $today || $lastActive === $yesterday) {
            $current = $this->consecutiveCountEndingAt($activeDates, $lastActive);
        }

        return Streak::query()->updateOrCreate(
            ['user_id' => $user->getKey()],
            [
                'current_streak' => $current,
                'longest_streak' => $longest,
                'last_active_date' => $lastActive,
            ]
        );
    }

    /**
     * Compute consecutive active days ending on a specific Asia/Jakarta date.
     */
    public function streakLengthOn(User $user, string $dateStr): int
    {
        $activeDates = DailyStat::query()
            ->where('user_id', $user->getKey())
            ->where('date', '<=', $dateStr)
            ->orderBy('date')
            ->get()
            ->filter(fn (DailyStat $stat) => $this->isActiveStat($stat))
            ->map(fn (DailyStat $stat) => $stat->date->format('Y-m-d'))
            ->unique()
            ->values()
            ->all();

        return $this->consecutiveCountEndingAt($activeDates, $dateStr);
    }

    /**
     * Get live streak status evaluated against current Asia/Jakarta date.
     *
     * @return array{
     *     current: int,
     *     longest: int,
     *     last_active_date: ?string,
     *     is_active_today: bool,
     *     is_almost_broken: bool,
     *     is_broken: bool
     * }
     */
    public function statusFor(User $user): array
    {
        if (! $user->exists) {
            return [
                'current' => 0,
                'longest' => 0,
                'last_active_date' => null,
                'is_active_today' => false,
                'is_almost_broken' => false,
                'is_broken' => false,
            ];
        }

        $today = jkt_today()->toDateString();
        $yesterday = jkt_today()->subDay()->toDateString();

        $streak = $user->streak()->first();
        if (! $streak) {
            return [
                'current' => 0,
                'longest' => 0,
                'last_active_date' => null,
                'is_active_today' => false,
                'is_almost_broken' => false,
                'is_broken' => false,
            ];
        }

        $lastActive = $streak->last_active_date?->format('Y-m-d');
        $isActiveToday = $lastActive === $today;
        $isActiveYesterday = $lastActive === $yesterday;

        $effectiveCurrent = ($isActiveToday || $isActiveYesterday)
            ? (int) $streak->current_streak
            : 0;

        $longest = (int) $streak->longest_streak;

        return [
            'current' => $effectiveCurrent,
            'longest' => $longest,
            'last_active_date' => $lastActive,
            'is_active_today' => $isActiveToday,
            'is_almost_broken' => ! $isActiveToday && $isActiveYesterday && $effectiveCurrent > 0,
            'is_broken' => $longest > 0 && $effectiveCurrent === 0 && ! $isActiveToday && ! $isActiveYesterday,
        ];
    }

    /**
     * @param  array<int, string>  $sortedDates
     */
    private function consecutiveCountEndingAt(array $sortedDates, string $targetDate): int
    {
        if (! in_array($targetDate, $sortedDates, true)) {
            return 0;
        }

        $lookup = array_flip($sortedDates);
        $count = 0;
        $cursor = Carbon::parse($targetDate, 'Asia/Jakarta');

        while (isset($lookup[$cursor->toDateString()])) {
            $count += 1;
            $cursor->subDay();
        }

        return $count;
    }
}
