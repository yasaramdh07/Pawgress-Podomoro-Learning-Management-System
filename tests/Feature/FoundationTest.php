<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_app_timezone_is_utc_and_locale_is_id(): void
    {
        $this->assertSame('UTC', config('app.timezone'));
        $this->assertSame('id', config('app.locale'));
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame('WAL', config('database.connections.sqlite.journal_mode'));
        $this->assertSame(5000, config('database.connections.sqlite.busy_timeout'));
    }

    public function test_menu_routes_render_with_pixel_theme_and_no_vite(): void
    {
        $user = User::factory()->create();

        $routes = [
            '/',
            '/tasks',
            '/schedules',
            '/timer',
            '/notes',
            '/progress',
            '/messages',
            '/profile',
        ];

        foreach ($routes as $uri) {
            $response = $this->actingAs($user)->get($uri);
            $response->assertOk();
            $response->assertSee('/assets/css/pawgress.css', false);
            $response->assertSee('@hotwired/turbo@8.0.12', false);
            $response->assertSee('/assets/brand/site.webmanifest', false);
            $response->assertDontSee('@vite', false);
        }
    }

    public function test_styleguide_is_disabled_outside_local_environment(): void
    {
        // APP_ENV is 'testing' in phpunit.xml
        $this->get('/styleguide')->assertNotFound();
    }

    public function test_styleguide_and_guest_views_render_all_components_and_wabul_moods(): void
    {
        $styleguideHtml = view('styleguide')->render();

        foreach (['happy', 'excited', 'focus', 'sleepy', 'sad'] as $mood) {
            $this->assertStringContainsString('role="img"', $styleguideHtml);
            $this->assertStringContainsString('shape-rendering="crispEdges"', $styleguideHtml);
            $moodHtml = Blade::render('<x-px.wabul :mood="$mood" :size="96" />', ['mood' => $mood]);
            $this->assertStringContainsString('width="96" height="96"', $moodHtml);
            $this->assertMatchesRegularExpression('/<rect\b[^>]*\bwidth="\d+"[^>]*\bheight="\d+"/', $moodHtml);
        }

        $this->assertStringContainsString('px-btn', $styleguideHtml);
        $this->assertStringContainsString('px-card', $styleguideHtml);
        $this->assertStringContainsString('px-input', $styleguideHtml);
        $this->assertStringContainsString('px-select', $styleguideHtml);
        $this->assertStringContainsString('px-textarea', $styleguideHtml);
        $this->assertStringContainsString('px-progress', $styleguideHtml);
        $this->assertStringContainsString('px-badge', $styleguideHtml);
        $this->assertStringContainsString('px-dialog', $styleguideHtml);
        $this->assertStringContainsString('px-modal', $styleguideHtml);
        $this->assertStringContainsString('px-toast', $styleguideHtml);
        $this->assertStringContainsString('px-chip', $styleguideHtml);

        $guestHtml = view('styleguide-guest')->render();
        $this->assertStringContainsString('px-guest', $guestHtml);
        $this->assertStringContainsString('/assets/brand/logo-pawgress.svg', $guestHtml);
    }
}
