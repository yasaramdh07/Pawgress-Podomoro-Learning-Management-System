<?php

namespace Tests\Feature;

use App\Http\Controllers\ToolController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ToolsTask25Test extends TestCase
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

    public function test_hub_marks_split_pdf_and_organize_pdf_as_active_tools(): void
    {
        [$owner] = $this->makeCouple();

        $this->assertTrue(ToolController::TOOLS['split-pdf']['ready']);
        $this->assertTrue(ToolController::TOOLS['organize-pdf']['ready']);
        $this->assertFalse(ToolController::TOOLS['pdf-to-image']['ready']);
        $this->assertFalse(ToolController::TOOLS['image-tools']['ready']);

        $response = $this->actingAs($owner)->get('/alat')->assertOk();
        $this->assertSame(2, substr_count($response->getContent(), 'px-tool-card--soon'));
    }

    public function test_split_pdf_page_renders_three_modes_live_preview_and_bookmark_notice(): void
    {
        [$owner] = $this->makeCouple();

        $this->actingAs($owner)
            ->get('/alat/pisah-pdf')
            ->assertOk()
            ->assertDontSee('Segera hadir')
            ->assertSee('1. Pilih berkas')
            ->assertSee('Cara memisah')
            ->assertSee('Rentang')
            ->assertSee('Setiap N')
            ->assertSee('Satu per halaman')
            ->assertSee('Pratinjau berkas hasil')
            ->assertSee('Penanda (bookmark), tautan internal, dan formulir interaktif dari berkas asal tidak ikut terbawa.')
            ->assertSee('Pisah PDF')
            ->assertSee('split-pdf.entry.js', false);
    }

    public function test_organize_pdf_page_renders_grid_workspace_and_two_row_sticky_action_bar(): void
    {
        [, $partner] = $this->makeCouple();

        $this->actingAs($partner)
            ->get('/alat/atur-halaman')
            ->assertOk()
            ->assertDontSee('Segera hadir')
            ->assertDontSee('2. Atur')
            ->assertSee('1. Pilih berkas')
            ->assertSee('2. Hasil')
            ->assertSee('Pilih semua')
            ->assertSee('Kosongkan')
            ->assertSee('Putar kiri')
            ->assertSee('Putar kanan')
            ->assertSee('Hapus')
            ->assertSee('Urungkan')
            ->assertSee('Simpan susunan')
            ->assertSee('Ambil terpilih')
            ->assertSee('organize-pdf.entry.js', false);
    }

    public function test_alat_routes_remain_strictly_get_only_after_task_25(): void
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
