<?php

namespace Tests\Feature;

use App\Http\Controllers\ToolController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ToolsTask26Test extends TestCase
{
    use RefreshDatabase;

    public function test_hub_marks_pdf_to_image_active_and_only_image_tools_soon(): void
    {
        $owner = User::factory()->owner()->create(['username' => 'yasaramdh']);
        User::factory()->create(['username' => 'wangiputri']);

        $this->assertTrue(ToolController::TOOLS['pdf-to-image']['ready']);
        $this->assertFalse(ToolController::TOOLS['image-tools']['ready']);

        $html = $this->actingAs($owner)->get('/alat')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'px-tool-card--soon'));
    }

    public function test_pdf_to_image_page_renders_options(): void
    {
        $owner = User::factory()->owner()->create(['username' => 'yasaramdh']);
        User::factory()->create(['username' => 'wangiputri']);

        $this->actingAs($owner)
            ->get('/alat/pdf-ke-gambar')
            ->assertOk()
            ->assertDontSee('Segera hadir')
            ->assertSee('1. Pilih berkas')
            ->assertSee('Semua')
            ->assertSee('Rentang')
            ->assertSee('Pilih manual')
            ->assertSee('JPG')
            ->assertSee('PNG')
            ->assertSee('Ringan (1x)')
            ->assertSee('Normal (2x)')
            ->assertSee('Tajam (3x)')
            ->assertSee('Kualitas JPG')
            ->assertSee('Ubah ke gambar')
            ->assertSee('pdf-to-image.entry.js', false);
    }

    public function test_alat_routes_remain_get_only_after_task_26(): void
    {
        foreach (Route::getRoutes() as $route) {
            $uri = ltrim($route->uri(), '/');
            if ($uri === 'alat' || str_starts_with($uri, 'alat/')) {
                $this->assertSame([], array_values(array_diff($route->methods(), ['GET', 'HEAD'])));
            }
        }
    }
}
