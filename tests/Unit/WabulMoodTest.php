<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\WabulMood;
use PHPUnit\Framework\TestCase;

class WabulMoodTest extends TestCase
{
    public function test_mood_for_returns_valid_default_happy_mood(): void
    {
        $service = new WabulMood();
        $user = new User(['name' => 'Ilyasa', 'username' => 'yasaramdh']);

        $mood = $service->moodFor($user);

        $this->assertContains($mood, WabulMood::MOODS);
        $this->assertSame(WabulMood::MOOD_HAPPY, $mood);
    }

    public function test_dialog_for_builds_deterministic_sentences_from_data(): void
    {
        $service = new WabulMood();

        $withTasks = $service->dialogFor(WabulMood::MOOD_HAPPY, ['tasks_today_count' => 3]);
        $this->assertSame('Ada 3 tugas hari ini. Mulai dari yang deadline-nya dekat.', $withTasks);
        $this->assertSame($withTasks, $service->dialogFor(WabulMood::MOOD_HAPPY, ['tasks_today_count' => 3]));

        $this->assertSame(
            'Streak sempat putus. Yuk mulai sesi fokus pertama hari ini bareng Wabul.',
            $service->dialogFor(WabulMood::MOOD_SAD, ['tasks_today_count' => 0])
        );

        $this->assertSame(
            'Belum ada sesi hari ini. Satu sesi cukup buat jaga streak.',
            $service->dialogFor(WabulMood::MOOD_SLEEPY, ['tasks_today_count' => 0])
        );

        $this->assertSame(
            'Keren! Streak sudah 7 hari. Teruskan ritme belajarmu hari ini.',
            $service->dialogFor(WabulMood::MOOD_EXCITED, ['tasks_today_count' => 0, 'streak_current' => 7])
        );

        $this->assertSame(
            'Hari ini masih tenang. Tambah tugas atau mulai satu sesi fokus bareng Wabul.',
            $service->dialogFor(WabulMood::MOOD_HAPPY, [])
        );
    }
}
