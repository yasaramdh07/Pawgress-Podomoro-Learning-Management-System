<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\WabulMood;
use PHPUnit\Framework\TestCase;

class WabulMoodTest extends TestCase
{
    public function test_mood_for_returns_sleepy_for_unsaved_inactive_user(): void
    {
        $service = new WabulMood();
        $user = new User(['name' => 'Ilyasa', 'username' => 'yasaramdh']);

        $mood = $service->moodFor($user);

        $this->assertContains($mood, WabulMood::MOODS);
        $this->assertSame(WabulMood::MOOD_SLEEPY, $mood);
    }

    public function test_dialog_for_builds_deterministic_sentences_from_streak_and_xp_data(): void
    {
        $service = new WabulMood();

        $withTasks = $service->dialogFor(WabulMood::MOOD_HAPPY, [
            'tasks_today_count' => 3,
            'streak_current' => 4,
            'total_xp' => 120,
            'level' => 1,
        ]);
        $this->assertStringContainsString('Ada 3 tugas hari ini.', $withTasks);
        $this->assertStringContainsString('Streak 4 hari · 120 XP (Level 1)', $withTasks);

        $this->assertStringContainsString(
            'Streak sempat putus.',
            $service->dialogFor(WabulMood::MOOD_SAD, ['total_xp' => 50, 'level' => 1])
        );

        $this->assertStringContainsString(
            'hampir putus',
            $service->dialogFor(WabulMood::MOOD_SLEEPY, ['streak_current' => 5, 'is_almost_broken' => true, 'total_xp' => 200])
        );

        $this->assertStringContainsString(
            'Streak sudah 7 hari',
            $service->dialogFor(WabulMood::MOOD_EXCITED, ['streak_current' => 7, 'total_xp' => 300, 'level' => 2])
        );
    }
}
