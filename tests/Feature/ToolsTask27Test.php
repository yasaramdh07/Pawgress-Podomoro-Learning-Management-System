<?php

namespace Tests\Feature;

use App\Http\Controllers\ToolController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ToolsTask27Test extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        $owner = User::factory()->owner()->create(['username' => 'yasaramdh']);
        User::factory()->create(['username' => 'wangiputri']);

        return $owner;
    }

    public function test_all_six_tools_are_ready_and_hub_has_no_soon_badge(): void
    {
        $owner = $this->owner();

        $this->assertCount(7, ToolController::TOOLS);
        foreach (ToolController::TOOLS as $slug => $tool) {
            $this->assertTrue($tool['ready'], "Alat {$slug} belum aktif.");
        }

        $html = $this->actingAs($owner)->get('/alat')->assertOk()->getContent();
        $this->assertStringNotContainsString('px-tool-card--soon', $html);
        $this->assertStringNotContainsString('>Segera<', $html);
        $this->assertStringContainsString('Word/Excel ke PDF belum tersedia di sini.', $html);
    }

    public function test_image_tools_page_renders_all_options_and_privacy_notes(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)
            ->get('/alat/gambar')
            ->assertOk()
            ->assertDontSee('Segera hadir')
            ->assertSee('Format keluaran')
            ->assertSee('Asli')
            ->assertSee('JPG')
            ->assertSee('PNG')
            ->assertSee('WebP')
            ->assertSee('Kualitas (JPG dan WebP)')
            ->assertSee('Ubah ukuran')
            ->assertSee('Lebar maks')
            ->assertSee('1280 px')
            ->assertSee('1920 px')
            ->assertSee('2560 px')
            ->assertSee('Persen')
            ->assertSee('Lokasi dan data kamera (EXIF) hilang karena gambar di-encode ulang.')
            ->assertSee('PNG bersifat lossless sehingga hematnya terbatas.')
            ->assertSee('Kompres gambar')
            ->assertSee('image-tools.entry.js', false);
    }

    public function test_no_upload_routes_exist_and_alat_is_get_only(): void
    {
        $alat = 0;
        foreach (Route::getRoutes() as $route) {
            $uri = ltrim($route->uri(), '/');

            if ($uri === 'alat' || str_starts_with($uri, 'alat/')) {
                $alat++;
                $this->assertSame([], array_values(array_diff($route->methods(), ['GET', 'HEAD'])), "/{$uri} harus GET saja.");
            }

            if (in_array('POST', $route->methods(), true) || in_array('PUT', $route->methods(), true)) {
                $this->assertDoesNotMatchRegularExpression(
                    '#(upload|unggah|alat)#i',
                    $uri,
                    "Route {$uri} tidak boleh menerima unggahan untuk fitur Alat."
                );
            }
        }

        $this->assertSame(8, $alat);
    }

    public function test_tool_scripts_do_not_send_files_over_network_or_use_persistent_browser_storage(): void
    {
        $files = array_merge(
            glob(public_path('assets/js/tools/*.js')) ?: [],
            glob(public_path('assets/js/tools/core/*.js')) ?: [],
            glob(public_path('assets/js/tools/pages/*.js')) ?: [],
            glob(public_path('assets/js/tools/entries/*.js')) ?: [],
        );
        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $code = (string) file_get_contents($file);
            $name = basename($file);

            $this->assertDoesNotMatchRegularExpression('/XMLHttpRequest|sendBeacon|new\s+WebSocket|new\s+FormData|indexedDB|sessionStorage|caches\.open/', $code, "{$name} memakai API jaringan/penyimpanan terlarang.");

            if (preg_match_all('/fetch\(([^)]*)\)/', $code, $m)) {
                foreach ($m[1] as $arg) {
                    $this->assertStringNotContainsString('body', $arg, "{$name}: fetch tidak boleh mengirim body.");
                }
            }

            if ($name !== 'prefs.js') {
                $this->assertStringNotContainsString('localStorage', $code, "{$name}: localStorage hanya boleh lewat prefs.js.");
            }
        }
    }
}
