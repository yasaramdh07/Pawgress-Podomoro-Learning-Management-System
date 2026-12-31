<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class PwaTask30Test extends TestCase
{
    use RefreshDatabase;

    public function test_offline_page_is_public_self_contained_and_sets_no_session_or_csrf(): void
    {
        $user = User::factory()->create([
            'name' => 'Rahasia Pengguna',
            'username' => 'rahasiapengguna',
        ]);

        // Pengunjung tamu (tanpa login)
        $guestResponse = $this->get('/offline');
        $guestResponse->assertOk();
        $guestResponse->assertSee('Kamu lagi offline');
        $guestResponse->assertSee('Pawgress butuh internet buat memuat data. Cek koneksi lalu coba lagi.');
        $guestResponse->assertSee('Coba lagi');
        $guestResponse->assertSee('<svg', false);
        $guestResponse->assertSee('shape-rendering="crispEdges"', false);

        // Tidak boleh menyetel cookie sesi atau XSRF, tidak memuat token CSRF atau berkas eksternal
        $this->assertSame([], $guestResponse->headers->getCookies());
        $guestResponse->assertDontSee('csrf-token', false);
        $guestResponse->assertDontSee('_token', false);
        $guestResponse->assertDontSee('<link rel="stylesheet"', false);
        $guestResponse->assertDontSee('<script src=', false);
        $guestResponse->assertDontSee('Rahasia Pengguna');
        $guestResponse->assertDontSee('rahasiapengguna');

        // Bahkan bila dipanggil saat sesi login ada di browser, halaman tetap tidak memuat data pengguna/CSRF
        $authResponse = $this->actingAs($user)->get('/offline');
        $authResponse->assertOk();
        $this->assertSame([], $authResponse->headers->getCookies());
        $authResponse->assertDontSee('csrf-token', false);
        $authResponse->assertDontSee('_token', false);
        $authResponse->assertDontSee('Rahasia Pengguna');
        $authResponse->assertDontSee('rahasiapengguna');
    }

    public function test_manifest_is_valid_json_with_required_fields_icons_and_existing_shortcut_routes(): void
    {
        $manifestPath = public_path('manifest.webmanifest');
        $this->assertFileExists($manifestPath);
        $this->assertFileDoesNotExist(public_path('assets/brand/site.webmanifest'));

        $raw = file_get_contents($manifestPath);
        $this->assertNotFalse($raw);

        $manifest = json_decode($raw, true);
        $this->assertIsArray($manifest, 'manifest.webmanifest harus berupa JSON yang valid.');

        $this->assertSame('/', $manifest['id'] ?? null);
        $this->assertSame('Pawgress', $manifest['name'] ?? null);
        $this->assertSame('Pawgress', $manifest['short_name'] ?? null);
        $this->assertNotEmpty($manifest['description'] ?? null);
        $this->assertSame('id', $manifest['lang'] ?? null);
        $this->assertSame('/?source=pwa', $manifest['start_url'] ?? null);
        $this->assertSame('/', $manifest['scope'] ?? null);
        $this->assertSame('standalone', $manifest['display'] ?? null);
        $this->assertSame('any', $manifest['orientation'] ?? null);
        $this->assertSame('#2b1b4a', $manifest['theme_color'] ?? null);
        $this->assertSame('#2b1b4a', $manifest['background_color'] ?? null);

        $icons = $manifest['icons'] ?? [];
        $this->assertIsArray($icons);
        $this->assertGreaterThanOrEqual(3, count($icons));

        $has192 = false;
        $has512 = false;
        $hasMaskable = false;

        foreach ($icons as $icon) {
            $this->assertNotEmpty($icon['src'] ?? null);
            $iconFile = public_path(ltrim((string) $icon['src'], '/'));
            $this->assertFileExists($iconFile, "Berkas ikon manifest tidak ditemukan: {$icon['src']}");

            if (($icon['sizes'] ?? '') === '192x192') {
                $has192 = true;
            }
            if (($icon['sizes'] ?? '') === '512x512' && ($icon['purpose'] ?? 'any') === 'any') {
                $has512 = true;
            }
            if (str_contains((string) ($icon['purpose'] ?? ''), 'maskable')) {
                $hasMaskable = true;
            }
        }

        $this->assertTrue($has192, 'Manifest harus memuat ikon 192x192.');
        $this->assertTrue($has512, 'Manifest harus memuat ikon 512x512.');
        $this->assertTrue($hasMaskable, 'Manifest harus memuat minimal satu ikon maskable.');

        // Validasi seluruh shortcut mengarah ke route GET yang benar-benar terdaftar di aplikasi
        $shortcuts = $manifest['shortcuts'] ?? [];
        $this->assertIsArray($shortcuts);
        $this->assertCount(3, $shortcuts);

        $routes = app('router')->getRoutes();
        $shortcutNames = [];

        foreach ($shortcuts as $shortcut) {
            $this->assertNotEmpty($shortcut['name'] ?? null);
            $this->assertNotEmpty($shortcut['url'] ?? null);
            $shortcutNames[] = $shortcut['name'];

            $request = Request::create((string) $shortcut['url'], 'GET');
            $matchedRoute = $routes->match($request);
            $this->assertNotNull($matchedRoute);

            foreach ($shortcut['icons'] ?? [] as $shortcutIcon) {
                $shortcutIconFile = public_path(ltrim((string) ($shortcutIcon['src'] ?? ''), '/'));
                $this->assertFileExists($shortcutIconFile);
            }
        }

        $this->assertSame(['Timer', 'Tugas', 'Pesan'], $shortcutNames);
    }

    public function test_service_worker_pwa_scripts_htaccess_and_new_icons_exist(): void
    {
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('assets/js/pwa/sw-core.js'));
        $this->assertFileExists(public_path('assets/js/pwa/register.js'));
        $this->assertFileExists(public_path('assets/js/pwa/platform.js'));
        $this->assertFileExists(public_path('assets/js/pwa/install.js'));

        $swContent = (string) file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString("importScripts('/assets/js/pwa/sw-core.js')", $swContent);
        $this->assertStringNotContainsString('cache.put', $swContent);

        $htaccess = (string) file_get_contents(public_path('.htaccess'));
        $this->assertStringContainsString('AddType application/manifest+json .webmanifest', $htaccess);
        $this->assertStringContainsString('Header set Cache-Control "no-cache"', $htaccess);
        $this->assertStringContainsString('sw\.js|manifest\.webmanifest', $htaccess);

        foreach (['install', 'share-ios', 'phone', 'laptop', 'bell-off', 'moon', 'info'] as $icon) {
            $this->assertFileExists(public_path("assets/icons/{$icon}.svg"));
        }
    }

    public function test_layouts_render_manifest_apple_meta_pwa_scripts_and_install_cards(): void
    {
        // Guest layout (/login)
        $loginResponse = $this->get('/login');
        $loginResponse->assertOk();
        $loginResponse->assertSee('<link rel="manifest" href="/manifest.webmanifest">', false);
        $loginResponse->assertSee('<meta name="mobile-web-app-capable" content="yes">', false);
        $loginResponse->assertSee('<meta name="apple-mobile-web-app-capable" content="yes">', false);
        $loginResponse->assertSee('<meta name="apple-mobile-web-app-title" content="Pawgress">', false);
        $loginResponse->assertSee('<meta name="apple-mobile-web-app-status-bar-style" content="black">', false);
        $loginResponse->assertSee('<meta name="theme-color" content="#2b1b4a">', false);
        $loginResponse->assertSee('<link rel="apple-touch-icon" href="/assets/brand/apple-touch-icon.png">', false);
        $loginResponse->assertSee('viewport-fit=cover', false);

        // App layout (Beranda & Profil)
        $user = User::factory()->create();

        $homeResponse = $this->actingAs($user)->get('/');
        $homeResponse->assertOk();
        $homeResponse->assertSee('<link rel="manifest" href="/manifest.webmanifest">', false);
        $homeResponse->assertSee('assets/js/pwa/register.js', false);
        $homeResponse->assertSee('assets/js/pwa/platform.js', false);
        $homeResponse->assertSee('assets/js/pwa/install.js', false);
        $homeResponse->assertSee('data-px-install-card', false);
        $homeResponse->assertSee('data-px-install-dismissible="1"', false);
        $homeResponse->assertSee('Pasang Pawgress');
        $homeResponse->assertSee('Pasang aplikasi');
        $homeResponse->assertSee('Tambah ke Layar Utama');

        $profileResponse = $this->actingAs($user)->get('/profile');
        $profileResponse->assertOk();
        $profileResponse->assertSee('data-px-install-card', false);
        $profileResponse->assertSee('data-px-install-dismissible="0"', false);
    }
}
