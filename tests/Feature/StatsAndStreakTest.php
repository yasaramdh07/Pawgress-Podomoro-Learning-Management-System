<?php

namespace Tests\Feature;

use App\Events\FocusSessionFinished;
use App\Models\DailyStat;
use App\Models\FocusSession;
use App\Models\Task;
use App\Models\User;
use App\Services\StatsService;
use App\Services\StreakService;
use App\Services\WabulMood;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatsAndStreakTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_streak_increments_and_breaks_at_asia_jakarta_midnight(): void
    {
        $user = User::factory()->create();
        $streakService = app(StreakService::class);
        $wabulMood = app(WabulMood::class);

        // Dec 3, 23:30 WIB (16:30 UTC): complete 1 session -> streak 1, Wabul happy
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 16, 30, 0, 'UTC'));
        $s1 = FocusSession::factory()->create([
            'user_id' => $user->id,
            'status' => FocusSession::STATUS_COMPLETED,
            'actual_focus_sec' => 1500,
            'ended_at' => now(),
        ]);
        FocusSessionFinished::dispatch($s1);

        $status1 = $streakService->statusFor($user);
        $this->assertSame(1, $status1['current']);
        $this->assertTrue($status1['is_active_today']);
        $this->assertSame(WabulMood::MOOD_HAPPY, $wabulMood->moodFor($user));

        // Cross 00:00 WIB -> Dec 4, 00:01 WIB (Dec 3 17:01 UTC): almost broken, Wabul sleepy
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 17, 1, 0, 'UTC'));
        $statusMidnight = $streakService->statusFor($user);
        $this->assertSame(1, $statusMidnight['current']);
        $this->assertFalse($statusMidnight['is_active_today']);
        $this->assertTrue($statusMidnight['is_almost_broken']);
        $this->assertSame(WabulMood::MOOD_SLEEPY, $wabulMood->moodFor($user));

        // Complete 25m stopped session on Dec 4, 01:00 WIB (Dec 3 18:00 UTC) -> streak 2
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 18, 0, 0, 'UTC'));
        $s2 = FocusSession::factory()->create([
            'user_id' => $user->id,
            'status' => FocusSession::STATUS_STOPPED,
            'actual_focus_sec' => 1500, // 25m meets threshold even when stopped
            'ended_at' => now(),
        ]);
        FocusSessionFinished::dispatch($s2);

        $status2 = $streakService->statusFor($user);
        $this->assertSame(2, $status2['current']);
        $this->assertSame(2, $status2['longest']);

        // Skip entire Dec 5 WIB -> check at Dec 6, 00:01 WIB (Dec 5 17:01 UTC) -> broken, Wabul sad
        Carbon::setTestNow(Carbon::create(2026, 12, 5, 17, 1, 0, 'UTC'));
        $statusBroken = $streakService->statusFor($user);
        $this->assertSame(0, $statusBroken['current']);
        $this->assertSame(2, $statusBroken['longest']);
        $this->assertTrue($statusBroken['is_broken']);
        $this->assertSame(WabulMood::MOOD_SAD, $wabulMood->moodFor($user));
    }

    public function test_task_xp_is_awarded_only_once_even_after_uncheck_and_recheck(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 5, 0, 0, 'UTC')); // 12:00 WIB
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->patchJson("/tasks/{$task->id}/toggle")->assertOk();

        $statsService = app(StatsService::class);
        $this->assertSame(10, $statsService->totalXp($user));

        // Uncheck then re-check next day -> still only 10 XP total
        Carbon::setTestNow(Carbon::create(2026, 12, 4, 5, 0, 0, 'UTC'));
        $this->actingAs($user)->patchJson("/tasks/{$task->id}/toggle")->assertOk();
        $this->actingAs($user)->patchJson("/tasks/{$task->id}/toggle")->assertOk();

        $this->assertSame(10, $statsService->totalXp($user));
    }

    public function test_daily_streak_bonus_awarded_once_per_day_from_streak_three(): void
    {
        $user = User::factory()->create();
        $statsService = app(StatsService::class);
        $wabulMood = app(WabulMood::class);

        // Build 7 consecutive active days (Dec 1 .. Dec 7 WIB)
        for ($day = 1; $day <= 7; $day++) {
            Carbon::setTestNow(Carbon::create(2026, 12, $day, 3, 0, 0, 'UTC')); // 10:00 WIB
            $session = FocusSession::factory()->create([
                'user_id' => $user->id,
                'status' => FocusSession::STATUS_COMPLETED,
                'actual_focus_sec' => 1500, // 25m
                'ended_at' => now(),
            ]);
            FocusSessionFinished::dispatch($session);
        }

        // Day 2: no bonus (25 XP). Day 3: +10 bonus once (35 XP).
        $day2 = DailyStat::where('user_id', $user->id)->whereDate('date', '2026-12-02')->firstOrFail();
        $day3 = DailyStat::where('user_id', $user->id)->whereDate('date', '2026-12-03')->firstOrFail();
        $this->assertFalse($day2->bonus_xp_awarded);
        $this->assertSame(25, $day2->xp);
        $this->assertTrue($day3->bonus_xp_awarded);
        $this->assertSame(35, $day3->xp);

        // Complete another session + task on Day 7 -> bonus_xp_awarded still only +10 once for Day 7!
        $extra = FocusSession::factory()->create([
            'user_id' => $user->id,
            'status' => FocusSession::STATUS_COMPLETED,
            'actual_focus_sec' => 600, // 10m -> total 35m on day 7
            'ended_at' => now(),
        ]);
        FocusSessionFinished::dispatch($extra);

        $day7 = DailyStat::where('user_id', $user->id)->whereDate('date', '2026-12-07')->firstOrFail();
        $this->assertTrue($day7->bonus_xp_awarded);
        $this->assertSame(45, $day7->xp); // 35 focus + 10 bonus

        // At 7-day streak & active today -> Wabul is excited
        $this->assertSame(WabulMood::MOOD_EXCITED, $wabulMood->moodFor($user));

        // 25+25+35+35+35+35+45 = 235 XP (Level 1), completing 2 tasks (+20 XP) crosses 250 -> Level 2!
        $t1 = Task::factory()->create(['user_id' => $user->id]);
        $t2 = Task::factory()->create(['user_id' => $user->id]);
        $this->actingAs($user)->patchJson("/tasks/{$t1->id}/toggle")->assertOk();
        $this->actingAs($user)->patchJson("/tasks/{$t2->id}/toggle")
            ->assertOk()
            ->assertJson([
                'leveled_up' => true,
                'new_level' => 2,
            ]);

        $this->assertSame(255, $statsService->totalXp($user));
        $this->assertSame(2, $statsService->levelProgress($user)['level']);
    }

    public function test_weekly_leaderboard_uses_monday_to_sunday_jakarta_and_protects_privacy(): void
    {
        // Monday 2026-12-07 10:00 WIB
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 3, 0, 0, 'UTC'));
        $owner = User::factory()->owner()->create(['name' => 'Ilyasa']);
        $partner = User::factory()->create(['name' => 'Wangi']);

        // Previous week (Sun Dec 6 23:30 WIB == Dec 6 16:30 UTC): owner 50m, partner 20m
        DailyStat::create([
            'user_id' => $owner->id,
            'date' => '2026-12-06',
            'focus_minutes' => 50,
            'sessions_completed' => 2,
            'tasks_completed' => 0,
            'xp' => 50,
            'bonus_xp_awarded' => false,
        ]);
        DailyStat::create([
            'user_id' => $partner->id,
            'date' => '2026-12-06',
            'focus_minutes' => 20,
            'sessions_completed' => 1,
            'tasks_completed' => 0,
            'xp' => 20,
            'bonus_xp_awarded' => false,
        ]);

        // Current week (Mon Dec 7): partner 60m, owner 30m
        DailyStat::create([
            'user_id' => $partner->id,
            'date' => '2026-12-07',
            'focus_minutes' => 60,
            'sessions_completed' => 2,
            'tasks_completed' => 1,
            'xp' => 70,
            'bonus_xp_awarded' => false,
        ]);
        DailyStat::create([
            'user_id' => $owner->id,
            'date' => '2026-12-07',
            'focus_minutes' => 30,
            'sessions_completed' => 1,
            'tasks_completed' => 0,
            'xp' => 30,
            'bonus_xp_awarded' => false,
        ]);

        // Partner has a private task completed this week; title must NEVER appear on /progress
        Task::factory()->private()->done()->create([
            'user_id' => $partner->id,
            'title' => 'Hadiah rahasia pasangan',
            'xp_awarded_at' => now(),
        ]);

        $pair = app(StatsService::class)->pairProgress($owner);
        $this->assertSame([$partner->id, $owner->id], array_column($pair['leaderboard'], 'user_id'));
        $this->assertSame($owner->id, $pair['prev_week_winner_id']);
        $this->assertSame(90, $pair['combined_minutes']);

        $response = $this->actingAs($owner)->get(route('progress.index'));
        $response->assertOk()
            ->assertSee('60 menit')
            ->assertSee('30 menit')
            ->assertSee('Kalian berdua sudah 1 jam 30 menit fokus bareng minggu ini.')
            ->assertDontSee('Hadiah rahasia pasangan')
            ->assertDontSee('kalah', false);
    }

    public function test_recalc_stats_command_is_idempotent(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 5, 0, 0, 'UTC'));
        $user = User::factory()->create();

        FocusSession::factory()->create([
            'user_id' => $user->id,
            'status' => FocusSession::STATUS_COMPLETED,
            'actual_focus_sec' => 1500, // 25m
            'ended_at' => now(),
        ]);

        Task::factory()->done()->create([
            'user_id' => $user->id,
            'completed_at' => now(),
            'xp_awarded_at' => now(),
        ]);

        $this->artisan('pawgress:recalc-stats')->assertSuccessful();
        $firstSnapshot = DailyStat::where('user_id', $user->id)->firstOrFail()->toArray();

        // Run a second time -> identical stats, no duplicate rows or XP
        $this->artisan('pawgress:recalc-stats')->assertSuccessful();
        $secondSnapshot = DailyStat::where('user_id', $user->id)->firstOrFail()->toArray();

        $this->assertSame(1, DailyStat::where('user_id', $user->id)->count());
        $this->assertSame($firstSnapshot['xp'], $secondSnapshot['xp']);
        $this->assertSame(35, $secondSnapshot['xp']);
    }
}
