<?php

namespace App\Services;

use App\Models\User;
use App\Services\Savings\SavingsGoalService;
use Illuminate\Support\Str;

class DashboardData
{
    public function __construct(
        private readonly WabulMood $wabulMood,
        private readonly TaskService $taskService,
        private readonly AgendaBuilder $agendaBuilder,
        private readonly StreakService $streakService,
        private readonly StatsService $statsService,
        private readonly SavingsGoalService $savingsGoalService,
    ) {}

    /**
     * Gather all view data for the "Hari ini" dashboard.
     *
     * @return array<string, mixed>
     */
    public function forUser(User $user): array
    {
        $today = jkt_today();
        $firstName = Str::before(trim($user->name), ' ') ?: $user->name;

        $tasksSummary = $this->taskService->tasksTodayForDashboard($user);
        $tasksToday = $tasksSummary['items'];
        $schedulesToday = $this->agendaBuilder->todayForDashboard($user);

        $streakStatus = $this->streakService->statusFor($user);
        $levelProgress = $this->statsService->levelProgress($user);
        $weeklyMinutes = $this->statsService->weeklyFocusMinutes($user, $today);
        $weeklyTarget = max(1, (int) config('pawgress.weekly_goal_minutes', 300));
        $weeklyPercent = (int) min(100, round(($weeklyMinutes / $weeklyTarget) * 100));

        $mood = $this->wabulMood->moodFor($user);
        $dialogMessage = $this->wabulMood->dialogFor($mood, [
            'tasks_today_count' => $tasksSummary['count'],
            'streak_current' => $streakStatus['current'],
            'weekly_focus_minutes' => $weeklyMinutes,
            'total_xp' => $levelProgress['total_xp'],
            'level' => $levelProgress['level'],
            'is_almost_broken' => $streakStatus['is_almost_broken'],
        ]);

        $partnerUser = $user->partner();
        $partnerData = null;
        if ($partnerUser) {
            $partnerStreak = $this->streakService->statusFor($partnerUser);
            $partnerLevel = $this->statsService->levelProgress($partnerUser);
            $partnerData = [
                'name' => $partnerUser->name,
                'username' => $partnerUser->username,
                'avatar_url' => $partnerUser->avatarUrl(),
                'streak' => $partnerStreak['current'],
                'level' => $partnerLevel['level'],
                'weekly_minutes' => $this->statsService->weeklyFocusMinutes($partnerUser, $today),
            ];
        }

        return [
            'greeting' => [
                'name' => $user->name,
                'first_name' => $firstName,
                'avatar_url' => $user->avatarUrl(),
                'date_label' => $today->copy()->locale('id')->translatedFormat('l, j M Y'),
            ],
            'streak' => $streakStatus,
            'level' => $levelProgress,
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
            'savings' => $this->savingsGoalService->featuredGoalForDashboard($user),
        ];
    }
}
