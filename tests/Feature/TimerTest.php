<?php

namespace Tests\Feature;

use App\Events\FocusSessionFinished;
use App\Models\FocusSession;
use App\Models\Task;
use App\Models\User;
use App\Services\TimerService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TimerTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_user_cannot_start_two_active_sessions(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $service = app(TimerService::class);

        $first = $service->start($user, [
            'planned_focus_min' => 25,
            'planned_break_min' => 5,
        ]);
        $this->assertTrue($first->isActive());

        // Different user can still start their own session
        $otherSession = $service->start($other, [
            'planned_focus_min' => 25,
            'planned_break_min' => 5,
        ]);
        $this->assertTrue($otherSession->isActive());

        // Same user cannot start a second active session
        $this->expectException(ValidationException::class);
        $service->start($user, [
            'planned_focus_min' => 50,
            'planned_break_min' => 10,
        ]);
    }

    public function test_advance_is_idempotent_and_uses_timestamps_without_overshoot(): void
    {
        $start = Carbon::create(2026, 12, 3, 10, 0, 0, 'UTC');
        Carbon::setTestNow($start);

        $user = User::factory()->create();
        $service = app(TimerService::class);

        $session = $service->start($user, [
            'planned_focus_min' => 25,
            'planned_break_min' => 5,
            'cycles_target' => 4,
        ]);

        // Before phase_ends_at -> advance does nothing
        Carbon::setTestNow($start->copy()->addMinutes(10));
        $unchanged = $service->advance($session);
        $this->assertSame(FocusSession::PHASE_FOCUS, $unchanged->phase);
        $this->assertSame(0, $unchanged->cycles_done);
        $this->assertSame(0, $unchanged->actual_focus_sec);

        // Tab was in background 10 minutes past phase_ends_at -> credits only 25m (1500s), not 35m!
        Carbon::setTestNow($start->copy()->addMinutes(35));
        $advanced = $service->advance($session);
        $this->assertSame(FocusSession::PHASE_BREAK, $advanced->phase);
        $this->assertSame(1, $advanced->cycles_done);
        $this->assertSame(1500, $advanced->actual_focus_sec);
        $this->assertSame($start->copy()->addMinutes(40)->timestamp, $advanced->phase_ends_at->timestamp);

        // Calling advance again immediately is strictly idempotent
        $repeated = $service->advance($advanced);
        $this->assertSame(FocusSession::PHASE_BREAK, $repeated->phase);
        $this->assertSame(1, $repeated->cycles_done);
        $this->assertSame(1500, $repeated->actual_focus_sec);
    }

    public function test_actual_focus_sec_is_accurate_after_pause_resume_and_stop(): void
    {
        Event::fake([FocusSessionFinished::class]);

        $t0 = Carbon::create(2026, 12, 3, 9, 0, 0, 'UTC');
        Carbon::setTestNow($t0);

        $user = User::factory()->create();
        $service = app(TimerService::class);

        $session = $service->start($user, [
            'planned_focus_min' => 25,
            'planned_break_min' => 5,
            'subject' => 'Algoritma',
        ]);

        // Focus for 10 minutes (600s), then pause
        Carbon::setTestNow($t0->copy()->addMinutes(10));
        $paused = $service->pause($session);
        $this->assertTrue($paused->isPaused());
        $this->assertSame(900, $paused->paused_remaining_sec);
        $this->assertSame(600, $paused->actual_focus_sec);
        $this->assertNull($paused->phase_ends_at);

        // Stay paused for 15 minutes (must NOT count toward actual_focus_sec)
        Carbon::setTestNow($t0->copy()->addMinutes(25));
        $resumed = $service->resume($paused);
        $this->assertFalse($resumed->isPaused());
        $this->assertNull($resumed->paused_remaining_sec);
        $this->assertSame(
            $t0->copy()->addMinutes(25)->addSeconds(900)->timestamp,
            $resumed->phase_ends_at->timestamp
        );

        // Focus 5 more minutes (300s), then stop -> total 900s = 15 minutes
        Carbon::setTestNow($t0->copy()->addMinutes(30));
        $stopped = $service->stop($resumed);
        $this->assertSame(FocusSession::STATUS_STOPPED, $stopped->status);
        $this->assertSame(900, $stopped->actual_focus_sec);
        $this->assertSame(15, $stopped->actualFocusMinutes());
        $this->assertSame(15, $stopped->xp_earned);
        $this->assertNotNull($stopped->ended_at);

        Event::assertDispatched(FocusSessionFinished::class, fn ($e) => $e->session->id === $stopped->id);
    }

    public function test_long_break_triggers_after_n_cycles_and_completes_at_target(): void
    {
        Event::fake([FocusSessionFinished::class]);
        config(['pawgress.long_break_every' => 2]);

        $t = Carbon::create(2026, 12, 3, 8, 0, 0, 'UTC');
        Carbon::setTestNow($t);

        $user = User::factory()->create();
        $service = app(TimerService::class);

        $session = $service->start($user, [
            'planned_focus_min' => 25,
            'planned_break_min' => 5,
            'long_break_min' => 15,
            'cycles_target' => 3,
        ]);

        // Cycle 1 focus ends -> normal break (5m)
        $t = $t->copy()->addMinutes(25);
        Carbon::setTestNow($t);
        $session = $service->advance($session);
        $this->assertSame(1, $session->cycles_done);
        $this->assertSame(FocusSession::PHASE_BREAK, $session->phase);

        // Break 1 ends -> focus 2
        $t = $t->copy()->addMinutes(5);
        Carbon::setTestNow($t);
        $session = $service->advance($session);
        $this->assertSame(FocusSession::PHASE_FOCUS, $session->phase);

        // Cycle 2 focus ends -> long_break (15m) because cycles_done % 2 === 0
        $t = $t->copy()->addMinutes(25);
        Carbon::setTestNow($t);
        $session = $service->advance($session);
        $this->assertSame(2, $session->cycles_done);
        $this->assertSame(FocusSession::PHASE_LONG_BREAK, $session->phase);
        $this->assertSame($t->copy()->addMinutes(15)->timestamp, $session->phase_ends_at->timestamp);

        // Long break ends -> focus 3
        $t = $t->copy()->addMinutes(15);
        Carbon::setTestNow($t);
        $session = $service->advance($session);
        $this->assertSame(FocusSession::PHASE_FOCUS, $session->phase);

        // Cycle 3 focus ends -> session completed (75m = 4500s, 75 provisional XP)
        $t = $t->copy()->addMinutes(25);
        Carbon::setTestNow($t);
        $session = $service->advance($session);
        $this->assertSame(FocusSession::STATUS_COMPLETED, $session->status);
        $this->assertSame(3, $session->cycles_done);
        $this->assertSame(4500, $session->actual_focus_sec);
        $this->assertSame(75, $session->xp_earned);

        Event::assertDispatched(FocusSessionFinished::class);
    }

    public function test_timer_endpoints_validation_state_json_and_mini_timer_render(): void
    {
        $now = Carbon::create(2026, 12, 3, 12, 0, 0, 'UTC');
        Carbon::setTestNow($now);

        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id, 'title' => 'Latihan soal']);

        // Reject out-of-range custom durations
        $this->actingAs($user)
            ->from('/timer')
            ->post('/timer/start', [
                'planned_focus_min' => 2,
                'planned_break_min' => 45,
            ])
            ->assertRedirect('/timer')
            ->assertSessionHasErrors(['planned_focus_min', 'planned_break_min']);

        // Start valid session linked to task
        $this->actingAs($user)
            ->post('/timer/start', [
                'planned_focus_min' => 25,
                'planned_break_min' => 5,
                'task_id' => $task->id,
            ])
            ->assertRedirect(route('timer.index'));

        // JSON state endpoint returns phase, phase_ends_at (ms), server_now (ms)
        $this->actingAs($user)
            ->getJson('/timer/state')
            ->assertOk()
            ->assertJson([
                'active' => true,
                'phase' => FocusSession::PHASE_FOCUS,
                'paused' => false,
                'phase_ends_at' => $now->copy()->addMinutes(25)->valueOf(),
                'server_now' => $now->valueOf(),
                'label' => 'Latihan soal',
            ]);

        // Global Turbo permanent mini-timer markup is present on all app pages
        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('id="px-mini-timer"', false)
            ->assertSee('data-turbo-permanent', false);

        // Stop via HTTP and inspect summary & history
        Carbon::setTestNow($now->copy()->addMinutes(5));
        $session = FocusSession::where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)
            ->post('/timer/stop')
            ->assertRedirect(route('timer.index', ['summary' => $session->id]));

        $this->actingAs($user)
            ->get(route('timer.index', ['summary' => $session->id]))
            ->assertOk()
            ->assertSee('Sesi dihentikan')
            ->assertSee('5 menit fokus tercatat')
            ->assertSee('Tulis catatan')
            ->assertSee('Riwayat Sesi')
            ->assertSee('Latihan soal');
    }
}
