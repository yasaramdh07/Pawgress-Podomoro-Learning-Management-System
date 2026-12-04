<?php

namespace Tests\Feature;

use App\Models\DailyStat;
use App\Models\FocusSession;
use App\Models\Message;
use App\Models\Schedule;
use App\Models\Streak;
use App\Models\StudyNote;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PolishAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_attached_to_responses(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }

    public function test_session_cookie_configuration_is_safe_by_default(): void
    {
        $this->assertTrue((bool) config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));

        $sessionConfig = require config_path('session.php');
        $this->assertArrayHasKey('secure', $sessionConfig);
        $this->assertTrue($sessionConfig['http_only']);
        $this->assertSame('lax', $sessionConfig['same_site']);
    }

    public function test_custom_pixel_error_pages_render_with_wabul_and_indonesian_copy(): void
    {
        $page404 = $this->get('/halaman-tidak-ditemukan-404');
        $page404->assertNotFound();
        $page404->assertSee('Halaman ini tidak ada.');
        $page404->assertSee('Kembali ke beranda');
        $page404->assertSee('Wabul terlihat sedih');

        $partner = User::factory()->create(['is_owner' => false]);
        $page403 = $this->actingAs($partner)->get('/factory-reset');
        $page403->assertForbidden();
        $page403->assertSee('Kamu tidak punya akses ke halaman ini.');
        $page403->assertSee('Kembali ke beranda');
        $page403->assertSee('Wabul terlihat sedih');

        Route::get('/_test-trigger-500', static fn () => abort(500));
        $page500 = $this->get('/_test-trigger-500');
        $page500->assertStatus(500);
        $page500->assertSee('Ada yang rusak di sisi server. Coba lagi sebentar lagi.');
        $page500->assertSee('Kembali ke beranda');
    }

    public function test_demo_command_populates_dummy_data_in_non_production_environment(): void
    {
        $this->artisan('pawgress:demo')
            ->expectsOutputToContain('demo_owner')
            ->expectsOutputToContain('demo_partner')
            ->assertExitCode(0);

        $this->assertSame(2, User::query()->whereIn('username', ['demo_owner', 'demo_partner'])->count());
        $this->assertGreaterThanOrEqual(5, Task::query()->count());
        $this->assertGreaterThanOrEqual(5, Schedule::query()->count());
        $this->assertGreaterThanOrEqual(4, FocusSession::query()->count());
        $this->assertGreaterThanOrEqual(3, StudyNote::query()->count());
        $this->assertGreaterThanOrEqual(2, Message::query()->count());
        $this->assertGreaterThanOrEqual(4, DailyStat::query()->count());
        $this->assertSame(2, Streak::query()->count());

        $owner = User::query()->where('username', 'demo_owner')->firstOrFail();
        $this->assertGreaterThan(0, (int) Streak::query()->where('user_id', $owner->id)->value('current_streak'));
    }

    public function test_demo_command_refuses_to_run_in_production(): void
    {
        $this->app->detectEnvironment(static fn (): string => 'production');

        $this->artisan('pawgress:demo')
            ->expectsOutputToContain('dilarang dijalankan di environment production')
            ->assertExitCode(1);

        $this->assertSame(0, User::query()->count());
    }

    public function test_deployment_files_exist_with_required_production_steps(): void
    {
        $cpanel = file_get_contents(base_path('.cpanel.yml'));
        $this->assertNotFalse($cpanel);
        $this->assertMatchesRegularExpression('/DEPLOYPATH=\/home\/[a-zA-Z0-9_-]+\/pawgress\//', $cpanel);
        $this->assertStringContainsString('composer install --no-dev --optimize-autoloader', $cpanel);
        $this->assertStringContainsString('php artisan migrate --force', $cpanel);
        $this->assertStringContainsString('config:cache', $cpanel);
        $this->assertStringContainsString('route:cache', $cpanel);
        $this->assertStringContainsString('view:cache', $cpanel);
        $this->assertStringContainsString("--exclude='.env'", $cpanel);
        $this->assertStringContainsString("--exclude='database/database.sqlite'", $cpanel);
        $this->assertStringContainsString("--exclude='storage/backups/'", $cpanel);
        $this->assertStringContainsString("--exclude='public/uploads/'", $cpanel);

        $deployDoc = file_get_contents(base_path('docs/DEPLOY.md'));
        $this->assertNotFalse($deployDoc);
        $this->assertStringContainsString('pawgress.my.id', $deployDoc);
        $this->assertStringContainsString('pdo_sqlite', $deployDoc);
        $this->assertStringContainsString('pawgress:make-pin-hash', $deployDoc);
        $this->assertStringContainsString('pawgress:backup', $deployDoc);
    }
}
