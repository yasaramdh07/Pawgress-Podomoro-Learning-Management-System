<?php

namespace Tests\Feature;

use App\Http\Controllers\ToolController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ToolsTask24Test extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: User}
     */
    private function makeCouple(): array
    {
        $owner = User::factory()->owner()->create([
            'name' => 'Ilyasa',
            'username' => 'yasaramdh',
            'password' => Hash::make('ownerpass99'),
        ]);

        $partner = User::factory()->create([
            'name' => 'Wangi',
            'username' => 'wangiputri',
            'password' => Hash::make('partnerpass99'),
        ]);

        return [$owner, $partner];
    }

    public function test_hub_marks_merge_pdf_and_image_to_pdf_as_active_tools(): void
    {
        [$owner] = $this->makeCouple();

        $this->assertTrue(ToolController::TOOLS['merge-pdf']['ready']);
        $this->assertTrue(ToolController::TOOLS['image-to-pdf']['ready']);
        $this->assertFalse(ToolController::TOOLS['split-pdf']['ready']);
        $this->assertFalse(ToolController::TOOLS['organize-pdf']['ready']);
        $this->assertFalse(ToolController::TOOLS['pdf-to-image']['ready']);
        $this->assertFalse(ToolController::TOOLS['image-tools']['ready']);

        $response = $this->actingAs($owner)->get('/alat')->assertOk();
        $html = $response->getContent();

        // Hanya 4 kartu yang masih memiliki kelas px-tool-card--soon
        $this->assertSame(4, substr_count($html, 'px-tool-card--soon'));
    }

    public function test_merge_pdf_page_renders_three_steps_and_bookmark_form_limitation_notice(): void
    {
        [$owner] = $this->makeCouple();

        $this->actingAs($owner)
            ->get('/alat/gabung-pdf')
            ->assertOk()
            ->assertDontSee('Segera hadir')
            ->assertSee('1. Pilih berkas')
            ->assertSee('Pilih berkas PDF')
            ->assertSee('2. Atur')
            ->assertSee('Nama berkas hasil')
            ->assertSee('Penanda (bookmark), tautan internal, dan formulir interaktif dari berkas asal tidak ikut terbawa.')
            ->assertSee('3. Hasil')
            ->assertSee('Gabung PDF')
            ->assertSee('merge-pdf.entry.js', false);
    }

    public function test_image_to_pdf_page_renders_camera_capture_all_options_and_sample_preview(): void
    {
        [, $partner] = $this->makeCouple();

        $this->actingAs($partner)
            ->get('/alat/gambar-ke-pdf')
            ->assertOk()
            ->assertDontSee('Segera hadir')
            ->assertSee('1. Pilih berkas')
            ->assertSee('Pilih berkas gambar')
            ->assertSee('Foto langsung')
            ->assertSee('capture="environment"', false)
            ->assertSee('2. Atur')
            ->assertSee('Ukuran halaman')
            ->assertSee('Sesuai gambar')
            ->assertSee('Orientasi')
            ->assertSee('Otomatis')
            ->assertSee('Potret')
            ->assertSee('Lanskap')
            ->assertSee('Margin')
            ->assertSee('Kecil')
            ->assertSee('Sedang')
            ->assertSee('Kualitas')
            ->assertSee('Asli')
            ->assertSee('Hemat')
            ->assertSee('Pratinjau halaman contoh')
            ->assertSee('Buat PDF')
            ->assertSee('image-to-pdf.entry.js', false);
    }

    public function test_alat_routes_remain_strictly_get_only_after_task_24(): void
    {
        foreach (Route::getRoutes() as $route) {
            $uri = ltrim($route->uri(), '/');
            if ($uri === 'alat' || str_starts_with($uri, 'alat/')) {
                $disallowed = array_diff($route->methods(), ['GET', 'HEAD']);
                $this->assertSame([], array_values($disallowed));
            }
        }
    }
}
