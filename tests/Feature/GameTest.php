<?php

namespace Tests\Feature;

use App\Models\DailyStat;
use App\Models\FocusSession;
use App\Models\GameScore;
use App\Models\Streak;
use App\Models\User;
use App\Services\FactoryResetService;
use App\Services\GameScoreService;
use App\Services\StatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class GameTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $partner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create([
            'name' => 'Ilyasa',
            'username' => 'ilyasa',
            'is_owner' => true,
        ]);

        $this->partner = User::factory()->create([
            'name' => 'Pasangan',
            'username' => 'pasangan',
            'is_owner' => false,
        ]);

        RateLimiter::clear(app(GameScoreService::class)->rateLimitKey($this->owner));
        RateLimiter::clear(app(GameScoreService::class)->rateLimitKey($this->partner));
    }

    public function test_hub_and_game_pages_render_with_isolated_threejs_loading_and_timer_break_link(): void
    {
        GameScore::query()->create([
            'user_id' => $this->owner->id,
            'game' => GameScore::GAME_TUMPUK_WABUL,
            'score' => 19,
            'created_at' => now()->subDay(),
        ]);

        GameScore::query()->create([
            'user_id' => $this->partner->id,
            'game' => GameScore::GAME_TUMPUK_WABUL,
            'score' => 42,
            'created_at' => now()->subHours(2),
        ]);

        GameScore::query()->create([
            'user_id' => $this->partner->id,
            'game' => GameScore::GAME_TUMPUK_WABUL,
            'score' => 15,
            'created_at' => now()->subHour(),
        ]);

        GameScore::query()->create([
            'user_id' => $this->owner->id,
            'game' => GameScore::GAME_WABUL_RUN,
            'score' => 125,
            'created_at' => now()->subHours(3),
        ]);

        GameScore::query()->create([
            'user_id' => $this->partner->id,
            'game' => GameScore::GAME_WABUL_RUN,
            'score' => 340,
            'created_at' => now()->subHour(),
        ]);

        $hubRes = $this->actingAs($this->owner)->get(route('game.index'));
        $hubRes->assertOk();
        $hubRes->assertSee('Tumpuk Wabul');
        $hubRes->assertSee('Rekormu: 19');
        $hubRes->assertSee('Rekor Pasangan: 42');
        $hubRes->assertSee('Wabul Run');
        $hubRes->assertSee('Rekormu: 125');
        $hubRes->assertSee('Rekor Pasangan: 340');
        $hubRes->assertSee('tidak menambah XP atau streak', false);
        $hubRes->assertDontSee('tumpuk-wabul.js');
        $hubRes->assertDontSee('wabul-run.js');
        $hubRes->assertDontSee('game-3d-shared.js');

        $gameRes = $this->actingAs($this->owner)->get(route('game.tumpuk-wabul'));
        $gameRes->assertOk();
        $gameRes->assertSee('Jatuhkan');
        $gameRes->assertSee('Balik ke belajar');
        $gameRes->assertSee('game-3d-shared.js');
        $gameRes->assertSee('tumpuk-wabul-rules.js');
        $gameRes->assertSee('tumpuk-wabul.js');

        $runRes = $this->actingAs($this->owner)->get(route('game.wabul-run'));
        $runRes->assertOk();
        $runRes->assertSee('Wabul Run');
        $runRes->assertSee('Kiri');
        $runRes->assertSee('Lompat');
        $runRes->assertSee('Kanan');
        $runRes->assertSee('game-3d-shared.js');
        $runRes->assertSee('wabul-run-rules.js');
        $runRes->assertSee('wabul-run.js');

        FocusSession::query()->create([
            'user_id' => $this->owner->id,
            'phase' => FocusSession::PHASE_BREAK,
            'status' => FocusSession::STATUS_ACTIVE,
            'planned_focus_min' => 25,
            'planned_break_min' => 5,
            'long_break_min' => 15,
            'cycles_target' => 4,
            'cycles_done' => 1,
            'started_at' => now()->subMinutes(26),
            'phase_started_at' => now()->subMinute(),
            'phase_ends_at' => now()->addMinutes(4),
        ]);

        $timerBreakRes = $this->actingAs($this->owner)->get(route('timer.index'));
        $timerBreakRes->assertOk();
        $timerBreakRes->assertSee('Main bentar');
        $timerBreakRes->assertSee(route('game.index'), false);
    }

    public function test_store_score_validates_whitelist_and_bounds(): void
    {
        $this->actingAs($this->owner)
            ->postJson(route('game.scores.store'), [
                'game' => 'snake-unknown',
                'score' => 10,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['game']);

        $this->actingAs($this->owner)
            ->postJson(route('game.scores.store'), [
                'game' => GameScore::GAME_TUMPUK_WABUL,
                'score' => -1,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['score']);

        $this->actingAs($this->owner)
            ->postJson(route('game.scores.store'), [
                'game' => GameScore::GAME_TUMPUK_WABUL,
                'score' => 501,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['score']);

        $this->actingAs($this->owner)
            ->postJson(route('game.scores.store'), [
                'game' => GameScore::GAME_TUMPUK_WABUL,
                'score' => 27,
            ])
            ->assertCreated()
            ->assertJson([
                'score' => 27,
                'best' => 27,
                'is_new_record' => true,
            ]);

        $this->actingAs($this->owner)
            ->postJson(route('game.scores.store'), [
                'game' => GameScore::GAME_WABUL_RUN,
                'score' => 5001,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['score']);

        $this->actingAs($this->owner)
            ->postJson(route('game.scores.store'), [
                'game' => GameScore::GAME_WABUL_RUN,
                'score' => 1250,
            ])
            ->assertCreated()
            ->assertJson([
                'score' => 1250,
                'best' => 1250,
                'is_new_record' => true,
            ]);
    }

    public function test_store_score_enforces_rate_limit_30_per_minute_per_user(): void
    {
        for ($i = 1; $i <= 30; $i++) {
            $this->actingAs($this->owner)
                ->postJson(route('game.scores.store'), [
                    'game' => GameScore::GAME_TUMPUK_WABUL,
                    'score' => $i,
                ])
                ->assertCreated();
        }

        $this->actingAs($this->owner)
            ->postJson(route('game.scores.store'), [
                'game' => GameScore::GAME_TUMPUK_WABUL,
                'score' => 31,
            ])
            ->assertStatus(429);

        // Partner has an independent limit
        $this->actingAs($this->partner)
            ->postJson(route('game.scores.store'), [
                'game' => GameScore::GAME_TUMPUK_WABUL,
                'score' => 12,
            ])
            ->assertCreated();
    }

    public function test_pruning_keeps_at_most_200_rows_while_preserving_highest_record(): void
    {
        $highest = GameScore::query()->create([
            'user_id' => $this->owner->id,
            'game' => GameScore::GAME_TUMPUK_WABUL,
            'score' => 420,
            'created_at' => now()->subDays(10),
        ]);

        $rows = [];
        for ($i = 1; $i <= 205; $i++) {
            $rows[] = [
                'user_id' => $this->owner->id,
                'game' => GameScore::GAME_TUMPUK_WABUL,
                'score' => 10,
                'created_at' => now()->subMinutes(210 - $i),
            ];
        }
        GameScore::query()->insert($rows);

        $response = $this->actingAs($this->owner)->postJson(route('game.scores.store'), [
            'game' => GameScore::GAME_TUMPUK_WABUL,
            'score' => 55,
        ]);

        $response->assertCreated()->assertJson([
            'score' => 55,
            'best' => 420,
            'is_new_record' => false,
        ]);

        $count = GameScore::query()
            ->where('user_id', $this->owner->id)
            ->where('game', GameScore::GAME_TUMPUK_WABUL)
            ->count();

        $this->assertSame(GameScore::MAX_HISTORY_PER_USER, $count);
        $this->assertDatabaseHas('game_scores', ['id' => $highest->id, 'score' => 420]);
    }

    public function test_partner_sees_only_highest_record_and_policy_protects_rows(): void
    {
        $partnerScore = GameScore::query()->create([
            'user_id' => $this->partner->id,
            'game' => GameScore::GAME_TUMPUK_WABUL,
            'score' => 77,
            'created_at' => now(),
        ]);

        GameScore::query()->create([
            'user_id' => $this->partner->id,
            'game' => GameScore::GAME_TUMPUK_WABUL,
            'score' => 111,
            'created_at' => now()->subMinutes(5),
        ]);

        $this->assertFalse($this->owner->can('view', $partnerScore));
        $this->assertTrue($this->partner->can('view', $partnerScore));

        $hub = app(GameScoreService::class)->hubData($this->owner);
        $this->assertSame(111, $hub[0]['partner_best']);
        $this->assertArrayNotHasKey('history', $hub[0]);
    }

    public function test_game_never_modifies_daily_stats_streaks_or_xp(): void
    {
        $today = jkt()->toDateString();

        DailyStat::query()->create([
            'user_id' => $this->owner->id,
            'date' => $today,
            'focus_minutes' => 50,
            'sessions_completed' => 2,
            'tasks_completed' => 2,
            'xp' => 95,
            'bonus_xp_awarded' => false,
        ]);

        Streak::query()->create([
            'user_id' => $this->owner->id,
            'current_streak' => 3,
            'longest_streak' => 5,
            'last_active_date' => $today,
        ]);

        $beforeProgress = app(StatsService::class)->levelProgress($this->owner);

        $this->actingAs($this->owner)
            ->postJson(route('game.scores.store'), [
                'game' => GameScore::GAME_TUMPUK_WABUL,
                'score' => 150,
            ])
            ->assertCreated();

        $this->actingAs($this->owner)
            ->postJson(route('game.scores.store'), [
                'game' => GameScore::GAME_WABUL_RUN,
                'score' => 980,
            ])
            ->assertCreated();

        $afterProgress = app(StatsService::class)->levelProgress($this->owner);
        $stat = DailyStat::query()->where('user_id', $this->owner->id)->firstOrFail();
        $streak = Streak::query()->where('user_id', $this->owner->id)->firstOrFail();

        $this->assertSame($beforeProgress, $afterProgress);
        $this->assertSame(95, $stat->xp);
        $this->assertSame(50, $stat->focus_minutes);
        $this->assertSame(2, $stat->tasks_completed);
        $this->assertSame(3, $streak->current_streak);
        $this->assertSame(1, DailyStat::query()->count());
        $this->assertSame(1, Streak::query()->count());
    }

    public function test_factory_reset_clears_game_scores(): void
    {
        config(['pawgress.factory_reset_pin_hash' => Hash::make('123456')]);

        GameScore::query()->create([
            'user_id' => $this->owner->id,
            'game' => GameScore::GAME_TUMPUK_WABUL,
            'score' => 64,
            'created_at' => now(),
        ]);

        GameScore::query()->create([
            'user_id' => $this->partner->id,
            'game' => GameScore::GAME_TUMPUK_WABUL,
            'score' => 88,
            'created_at' => now(),
        ]);

        $this->assertSame(2, GameScore::query()->count());

        $backupPath = app(FactoryResetService::class)->execute($this->owner, '123456', 'password123', 'RESET');
        if (is_file($backupPath)) {
            @unlink($backupPath);
        }

        $this->assertSame(0, GameScore::query()->count());
    }
}
