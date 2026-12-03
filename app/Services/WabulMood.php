<?php

namespace App\Services;

use App\Models\User;

class WabulMood
{
    public const MOOD_HAPPY = 'happy';
    public const MOOD_EXCITED = 'excited';
    public const MOOD_FOCUS = 'focus';
    public const MOOD_SLEEPY = 'sleepy';
    public const MOOD_SAD = 'sad';

    /** @var array<int, string> */
    public const MOODS = [
        self::MOOD_HAPPY,
        self::MOOD_EXCITED,
        self::MOOD_FOCUS,
        self::MOOD_SLEEPY,
        self::MOOD_SAD,
    ];

    public function __construct(
        private ?StreakService $streakService = null,
    ) {
        $this->streakService ??= new StreakService();
    }

    /**
     * Determine Wabul's mood from the user's streak and today's activity (Asia/Jakarta).
     */
    public function moodFor(User $user): string
    {
        if (function_exists('session') && app()->bound('session.store') && session()->has('level_up')) {
            return self::MOOD_EXCITED;
        }

        if (! $user->exists) {
            return self::MOOD_SLEEPY;
        }

        $status = $this->streakService->statusFor($user);

        if ($status['is_active_today']) {
            return $status['current'] >= 7 ? self::MOOD_EXCITED : self::MOOD_HAPPY;
        }

        if ($status['is_broken']) {
            return self::MOOD_SAD;
        }

        return self::MOOD_SLEEPY;
    }

    /**
     * Build deterministic Wabul dialog text from real user data.
     *
     * @param  array{
     *     tasks_today_count?: int,
     *     streak_current?: int,
     *     weekly_focus_minutes?: int,
     *     total_xp?: int,
     *     level?: int,
     *     is_almost_broken?: bool
     * }  $context
     */
    public function dialogFor(string $mood, array $context = []): string
    {
        $resolvedMood = in_array($mood, self::MOODS, true) ? $mood : self::MOOD_HAPPY;
        $tasksCount = (int) ($context['tasks_today_count'] ?? 0);
        $streak = (int) ($context['streak_current'] ?? 0);
        $weeklyMinutes = (int) ($context['weekly_focus_minutes'] ?? 0);
        $totalXp = (int) ($context['total_xp'] ?? 0);
        $level = (int) ($context['level'] ?? 1);
        $isAlmostBroken = (bool) ($context['is_almost_broken'] ?? false);

        if ($tasksCount > 0) {
            return "Ada {$tasksCount} tugas hari ini. Mulai dari yang deadline-nya dekat. Streak {$streak} hari · {$totalXp} XP (Level {$level}).";
        }

        if ($resolvedMood === self::MOOD_SAD) {
            return "Streak sempat putus. Yuk mulai sesi fokus pertama hari ini bareng Wabul ({$totalXp} XP · Level {$level}).";
        }

        if ($isAlmostBroken) {
            return "Streak {$streak} hari hampir putus! Satu sesi fokus hari ini cukup buat jaga streak ({$totalXp} XP).";
        }

        if ($resolvedMood === self::MOOD_SLEEPY) {
            return "Belum ada sesi hari ini. Satu sesi cukup buat jaga streak ({$totalXp} XP · Level {$level}).";
        }

        if ($resolvedMood === self::MOOD_EXCITED && $streak >= 7) {
            return "Keren! Streak sudah {$streak} hari · {$totalXp} XP (Level {$level}). Teruskan ritme belajarmu!";
        }

        if ($streak > 0) {
            return "Streak {$streak} hari · {$totalXp} XP (Level {$level}), {$weeklyMinutes}m minggu ini. Ayo lanjut fokus!";
        }

        return "Hari ini masih tenang ({$totalXp} XP · Level {$level}). Tambah tugas atau mulai satu sesi fokus bareng Wabul.";
    }
}
