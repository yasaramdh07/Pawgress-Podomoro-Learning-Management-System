<?php

namespace Tests\Feature;

use App\Models\DailyStat;
use App\Models\Event;
use App\Models\FocusSession;
use App\Models\Message;
use App\Models\Schedule;
use App\Models\Streak;
use App\Models\StudyNote;
use App\Models\Task;
use App\Models\User;
use App\Services\BackupService;
use App\Services\FactoryResetService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Tests\TestCase;

class FactoryResetTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, string> */
    private array $tempDirs = [];

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        foreach (glob(storage_path('backups/pawgress-*.sqlite')) ?: [] as $file) {
            @unlink($file);
        }

        foreach ($this->tempDirs as $dir) {
            foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($dir);
        }

        parent::tearDown();
    }

    public function test_non_owner_cannot_see_danger_zone_and_receives_403(): void
    {
        $owner = User::factory()->owner()->create();
        $partner = User::factory()->create();

        $this->actingAs($partner)
            ->get(route('profile.index'))
            ->assertOk()
            ->assertDontSee('Zona bahaya')
            ->assertDontSee(route('factory-reset.edit'), false);

        $this->actingAs($partner)->get(route('factory-reset.edit'))->assertForbidden();
        $this->actingAs($partner)->post(route('factory-reset.destroy'), [
            'pin' => '123456',
            'password' => 'password123',
            'confirmation' => 'RESET',
        ])->assertForbidden();

        $this->actingAs($owner)
            ->get(route('profile.index'))
            ->assertOk()
            ->assertSee('Zona bahaya')
            ->assertSee(route('factory-reset.edit'), false);

        $this->actingAs($owner)
            ->get(route('factory-reset.edit'))
            ->assertOk()
            ->assertSee('Zona bahaya')
            ->assertSee('Yang dihapus')
            ->assertSee('Yang tetap dipertahankan');
    }

    public function test_wrong_pin_increments_attempts_and_locks_out_after_five_failures(): void
    {
        $owner = User::factory()->owner()->create([
            'password' => Hash::make('ownerpass99'),
        ]);

        config(['pawgress.factory_reset_pin_hash' => Hash::make('998877')]);
        RateLimiter::clear(app(FactoryResetService::class)->rateLimitKey($owner));

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($owner)
                ->from(route('factory-reset.edit'))
                ->post(route('factory-reset.destroy'), [
                    'pin' => '000000',
                    'password' => 'ownerpass99',
                    'confirmation' => 'RESET',
                ])
                ->assertRedirect(route('factory-reset.edit'))
                ->assertSessionHasErrors('pin');
        }

        // 6th attempt is locked out even with valid credentials
        $this->actingAs($owner)
            ->from(route('factory-reset.edit'))
            ->post(route('factory-reset.destroy'), [
                'pin' => '998877',
                'password' => 'ownerpass99',
                'confirmation' => 'RESET',
            ])
            ->assertRedirect(route('factory-reset.edit'))
            ->assertSessionHasErrors([
                'pin' => 'Terlalu banyak percobaan. Coba lagi dalam 15 menit.',
            ]);
    }

    public function test_backup_command_runs_successfully(): void
    {
        $this->artisan('pawgress:backup')->assertSuccessful();
        $defaultBackups = glob(storage_path('backups/pawgress-*.sqlite')) ?: [];
        $this->assertNotEmpty($defaultBackups);
    }

    public function test_factory_reset_aborts_if_backup_fails(): void
    {
        $owner = User::factory()->owner()->create([
            'password' => Hash::make('ownerpass99'),
        ]);
        Task::factory()->create(['user_id' => $owner->id, 'title' => 'Tetap aman']);

        config(['pawgress.factory_reset_pin_hash' => Hash::make('998877')]);
        RateLimiter::clear(app(FactoryResetService::class)->rateLimitKey($owner));

        $mockBackup = $this->mock(BackupService::class);
        $mockBackup->shouldReceive('createBackup')->once()->andThrow(new RuntimeException('Disk penuh'));

        $this->actingAs($owner)
            ->from(route('factory-reset.edit'))
            ->post(route('factory-reset.destroy'), [
                'pin' => '998877',
                'password' => 'ownerpass99',
                'confirmation' => 'RESET',
            ])
            ->assertRedirect(route('factory-reset.edit'))
            ->assertSessionHasErrors('pin');

        $this->assertDatabaseHas('tasks', ['title' => 'Tetap aman']);
    }

    public function test_factory_reset_creates_backup_and_clears_only_activity_tables(): void
    {
        $owner = User::factory()->owner()->create([
            'username' => 'yasaramdh',
            'password' => Hash::make('ownerpass99'),
            'avatar_path' => 'uploads/avatars/owner.webp',
        ]);
        $partner = User::factory()->create([
            'username' => 'wangiputri',
            'password' => Hash::make('partnerpass99'),
            'avatar_path' => 'uploads/avatars/partner.webp',
        ]);

        // Populate all activity tables for both users
        Task::factory()->create(['user_id' => $owner->id]);
        Task::factory()->create(['user_id' => $partner->id]);
        Schedule::factory()->create(['user_id' => $owner->id]);
        Event::factory()->create(['user_id' => $partner->id]);
        $session = FocusSession::factory()->create(['user_id' => $owner->id, 'status' => FocusSession::STATUS_COMPLETED]);
        StudyNote::factory()->create(['user_id' => $owner->id, 'session_id' => $session->id]);
        Message::factory()->create(['sender_id' => $owner->id, 'receiver_id' => $partner->id]);
        DailyStat::create(['user_id' => $owner->id, 'date' => '2026-12-03', 'focus_minutes' => 25, 'sessions_completed' => 1, 'tasks_completed' => 1, 'xp' => 35, 'bonus_xp_awarded' => false]);
        Streak::create(['user_id' => $owner->id, 'current_streak' => 3, 'longest_streak' => 3, 'last_active_date' => '2026-12-03']);

        config(['pawgress.factory_reset_pin_hash' => Hash::make('776655')]);
        RateLimiter::clear(app(FactoryResetService::class)->rateLimitKey($owner));

        Log::spy();

        $this->actingAs($owner)
            ->post(route('factory-reset.destroy'), [
                'pin' => '776655',
                'password' => 'ownerpass99',
                'confirmation' => 'RESET',
            ])
            ->assertRedirect(route('home'));

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                $serialized = json_encode($context);

                return str_contains($message, 'Factory reset')
                    && ! str_contains((string) $serialized, '776655');
            });

        // Backup created before deletion
        $backups = glob(storage_path('backups/pawgress-*.sqlite')) ?: [];
        $this->assertCount(1, $backups);

        // Activity tables are empty
        foreach (FactoryResetService::ACTIVITY_TABLES as $table) {
            $this->assertSame(0, \Illuminate\Support\Facades\DB::table($table)->count(), "Table {$table} should be empty");
        }

        // User accounts & avatars remain intact
        $this->assertSame(2, User::count());
        $this->assertDatabaseHas('users', [
            'id' => $owner->id,
            'username' => 'yasaramdh',
            'avatar_path' => 'uploads/avatars/owner.webp',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $partner->id,
            'username' => 'wangiputri',
            'avatar_path' => 'uploads/avatars/partner.webp',
        ]);
    }

    public function test_make_pin_hash_command_hashes_secret_pin_without_printing_plain_pin(): void
    {
        $this->artisan('pawgress:make-pin-hash')
            ->expectsQuestion('Masukkan PIN factory reset (minimal 6 karakter)', '654321')
            ->expectsQuestion('Ulangi PIN factory reset', '654321')
            ->doesntExpectOutputToContain('654321')
            ->expectsOutputToContain('FACTORY_RESET_PIN_HASH=')
            ->assertSuccessful();
    }
}
