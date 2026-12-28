<?php

namespace Tests\Feature;

use App\Http\Controllers\ToolController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ToolsTask28Test extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: User}
     */
    private function makeCouple(): array
    {
        $owner = User::factory()->owner()->create(['username' => 'yasaramdh']);
        $partner = User::factory()->create(['username' => 'wangiputri']);

        return [$owner, $partner];
    }

    public function test_hub_includes_compress_doc_card_and_bidirectional_cross_links(): void
    {
        [$owner] = $this->makeCouple();

        $this->assertArrayHasKey('compress-doc', ToolController::TOOLS);
        $this->assertTrue(ToolController::TOOLS['compress-doc']['ready']);

        $this->actingAs($owner)
            ->get('/alat')
            ->assertOk()
            ->assertSee('Kompres dokumen')
            ->assertSee('Kecilkan PDF, PPT, Word, Excel.')
            ->assertSee('Untuk foto, pakai')
            ->assertSee('Alat Gambar')
            ->assertSee('Untuk dokumen, pakai');
    }

    public function test_compress_doc_page_requires_login_and_renders_all_fase_5b_controls(): void
    {
        [$owner, $partner] = $this->makeCouple();
        $outsider = User::factory()->create(['username' => 'outsider_5b']);

        $this->get('/alat/kompres-dokumen')->assertRedirect(route('login'));
        $this->actingAs($outsider)->get('/alat/kompres-dokumen')->assertForbidden();

        $this->actingAs($owner)
            ->get('/alat/kompres-dokumen')
            ->assertOk()
            ->assertSee('Kecilkan PDF, PPT, Word, dan Excel supaya muat di batas ukuran tugas.')
            ->assertSee('Maksimal ukuran')
            ->assertSee('1 MB')
            ->assertSee('2 MB')
            ->assertSee('5 MB')
            ->assertSee('10 MB')
            ->assertSee('Lain')
            ->assertSee('Kosongkan bila ingin memilih tingkat sendiri.')
            ->assertSee('Seimbang')
            ->assertSee('Kualitas masih bagus')
            ->assertSee('Hemat')
            ->assertSee('Lebih kecil, sedikit turun')
            ->assertSee('Sangat hemat')
            ->assertSee('Paling kecil, bisa agak buram')
            ->assertSee('Cara bawaan hanya mengecilkan gambar di dalam PDF, jadi teks tetap utuh.')
            ->assertSee('Boleh jadikan gambar jika perlu')
            ->assertSee('Hasil lebih kecil, tetapi teks PDF tidak bisa dipilih atau dicari lagi.')
            ->assertSee('Kecilkan berkas')
            ->assertSee('compress-doc.entry.js', false);

        $this->actingAs($partner)->get('/alat/kompres-dokumen')->assertOk();
    }

    public function test_all_alat_routes_including_kompres_dokumen_are_strictly_get_only(): void
    {
        $found = false;

        foreach (Route::getRoutes() as $route) {
            $uri = ltrim($route->uri(), '/');
            if ($uri === 'alat' || str_starts_with($uri, 'alat/')) {
                if ($uri === 'alat/kompres-dokumen') {
                    $found = true;
                }
                $this->assertSame([], array_values(array_diff($route->methods(), ['GET', 'HEAD'])));
            }
        }

        $this->assertTrue($found, 'Route /alat/kompres-dokumen belum terdaftar.');
    }
}
