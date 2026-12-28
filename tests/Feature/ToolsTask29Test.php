<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ToolsTask29Test extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        $owner = User::factory()->owner()->create(['username' => 'yasaramdh']);
        User::factory()->create(['username' => 'wangiputri']);

        return $owner;
    }

    public function test_compress_doc_page_renders_pdf_and_office_support_cleanly(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)
            ->get('/alat/kompres-dokumen')
            ->assertOk()
            ->assertSee('Kecilkan PDF, PPT, Word, dan Excel supaya muat di batas ukuran tugas.')
            ->assertSee('PDF, PPTX, DOCX, atau XLSX')
            ->assertSee('.pptx,.docx,.xlsx', false)
            ->assertSee('Maksimal ukuran')
            ->assertSee('Boleh jadikan gambar jika perlu')
            ->assertSee('Kecilkan berkas');
    }

    public function test_vendor_directory_contains_no_extra_libraries_and_routes_stay_get_only(): void
    {
        $dirs = array_map(
            'basename',
            glob(public_path('assets/vendor/*'), GLOB_ONLYDIR) ?: []
        );
        sort($dirs);

        $this->assertSame(
            ['jszip-3.10.2', 'pdf-lib-1.17.1', 'pdfjs-6.5.438'],
            $dirs,
            'Tidak boleh menambah pustaka vendor baru pada Fase 5b.'
        );

        foreach (Route::getRoutes() as $route) {
            $uri = ltrim($route->uri(), '/');
            if ($uri === 'alat' || str_starts_with($uri, 'alat/')) {
                $this->assertSame([], array_values(array_diff($route->methods(), ['GET', 'HEAD'])));
            }
        }
    }
}
