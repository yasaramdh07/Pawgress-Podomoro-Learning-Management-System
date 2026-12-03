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

    /**
     * Determine Wabul's mood for the given user.
     * Full streak and activity rules will be implemented in Task 7.
     */
    public function moodFor(User $user): string
    {
        return self::MOOD_HAPPY;
    }

    /**
     * Build deterministic Wabul dialog text from real user data.
     *
     * @param  array{tasks_today_count?: int, streak_current?: int, weekly_focus_minutes?: int}  $context
     */
    public function dialogFor(string $mood, array $context = []): string
    {
        $resolvedMood = in_array($mood, self::MOODS, true) ? $mood : self::MOOD_HAPPY;
        $tasksCount = (int) ($context['tasks_today_count'] ?? 0);
        $streak = (int) ($context['streak_current'] ?? 0);
        $weeklyMinutes = (int) ($context['weekly_focus_minutes'] ?? 0);

        if ($tasksCount > 0) {
            return "Ada {$tasksCount} tugas hari ini. Mulai dari yang deadline-nya dekat.";
        }

        if ($resolvedMood === self::MOOD_SAD) {
            return 'Streak sempat putus. Yuk mulai sesi fokus pertama hari ini bareng Wabul.';
        }

        if ($resolvedMood === self::MOOD_SLEEPY) {
            return 'Belum ada sesi hari ini. Satu sesi cukup buat jaga streak.';
        }

        if ($resolvedMood === self::MOOD_EXCITED && $streak >= 7) {
            return "Keren! Streak sudah {$streak} hari. Teruskan ritme belajarmu hari ini.";
        }

        if ($streak > 0) {
            return "Streak {$streak} hari dan {$weeklyMinutes} menit minggu ini. Pilih satu tugas atau mulai fokus.";
        }

        return 'Hari ini masih tenang. Tambah tugas atau mulai satu sesi fokus bareng Wabul.';
    }
}
