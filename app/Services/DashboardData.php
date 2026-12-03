<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;

class DashboardData
{
    public function __construct(
        private readonly WabulMood $wabulMood,
    ) {}

    /**
     * Gather all view data for the "Hari ini" dashboard.
     * Task and schedule items remain empty placeholders until Tasks 3, 4, and 7.
     *
     * @return array<string, mixed>
     */
    public function forUser(User $user): array
    {
        $today = jkt_today();
        $firstName = Str::before(trim($user->name), ' ') ?: $user->name;

        $tasksToday = [];
        $schedulesToday = [];
        $streakCurrent = 0;
        $streakLongest = 0;
        $weeklyMinutes = 0;
        $weeklyTarget = max(1, (int) config('pawgress.weekly_goal_minutes', 300));
        $weeklyPercent = (int) min(100, round(($weeklyMinutes / $weeklyTarget) * 100));

        $mood = $this->wabulMood->moodFor($user);
        $dialogMessage = $this->wabulMood->dialogFor($mood, [
            'tasks_today_count' => count($tasksToday),
            'streak_current' => $streakCurrent,
            'weekly_focus_minutes' => $weeklyMinutes,
        ]);

        $partnerUser = $user->partner();
        $partnerData = $partnerUser ? [
            'name' => $partnerUser->name,
            'username' => $partnerUser->username,
            'avatar_url' => $partnerUser->avatarUrl(),
            'streak' => 0,
            'weekly_minutes' => 0,
        ] : null;

        return [
            'greeting' => [
                'name' => $user->name,
                'first_name' => $firstName,
                'avatar_url' => $user->avatarUrl(),
                'date_label' => $today->copy()->locale('id')->translatedFormat('l, j M Y'),
            ],
            'streak' => [
                'current' => $streakCurrent,
                'longest' => $streakLongest,
            ],
            'wabul' => [
                'mood' => $mood,
                'message' => $dialogMessage,
                'should_type' => true,
            ],
            'tasks_today' => $tasksToday,
            'schedules_today' => $schedulesToday,
            'weekly' => [
                'focus_minutes' => $weeklyMinutes,
                'target_minutes' => $weeklyTarget,
                'progress_percent' => $weeklyPercent,
            ],
            'partner' => $partnerData,
        ];
    }
}
