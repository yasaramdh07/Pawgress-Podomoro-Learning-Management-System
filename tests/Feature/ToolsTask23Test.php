<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ToolsTask23Test extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<int, string>
     */
    private function toolPaths(): array
    {
        return [
            '/alat',
            '/alat/gabung-pdf',
            '/alat/gambar-ke-pdf',
            '/alat/pisah-pdf',
            '/alat/atur-halaman',
            '/alat/pdf-ke-gambar',
            '/alat/gambar',
        ];
    }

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

    public function test_all_routes_under_alat_are_strictly_get_only_with_zero_upload_endpoints(): void
    {
        $alatRoutes = [];

        foreach (Route::getRoutes() as $route) {
            $uri = ltrim($route->uri(), '/');
            if ($uri === 'alat' || str_starts_with($uri, 'alat/')) {
                $alatRoutes['/' . $uri] = $route->methods();

                $disallowed = array_diff($route->methods(), ['GET', 'HEAD']);
                $this->assertSame(
                    [],
                    array_values($disallowed),
                    "Route /{$uri} tidak boleh menerima metode selain GET/HEAD (ditemukan: " . implode(', ', $route->methods()) . ').'
                );
            }
        }

        foreach ($this->toolPaths() as $expectedPath) {
            $this->assertArrayHasKey($expectedPath, $alatRoutes, "Route {$expectedPath} belum terdaftar.");
        }
    }

    public function test_all_alat_routes_require_authenticated_workspace_account_and_render_hub_and_pages_cleanly(): void
    {
        [$owner, $partner] = $this->makeCouple();
        $outsider = User::factory()->create([
            'name' => 'Akun Ketiga',
            'username' => 'outsider_alat',
        ]);

        // 1. Tamu diarahkan ke halaman login pada seluruh route /alat*
        foreach ($this->toolPaths() as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }

        // 2. Akun ketiga ditolak (403)
        foreach ($this->toolPaths() as $path) {
            $this->actingAs($outsider)->get($path)->assertForbidden();
        }

        // 3. Kedua akun aplikasi dapat membuka Hub Alat & melihat catatan privasi, kartu alat, dan catatan Office
        $this->actingAs($owner)
            ->get('/alat')
            ->assertOk()
            ->assertSee('Berkas diproses di perangkatmu dan tidak diunggah.')
            ->assertSee('Gabung PDF')
            ->assertSee('Gambar ke PDF')
            ->assertSee('Pisah PDF')
            ->assertSee('Atur halaman')
            ->assertSee('PDF ke Gambar')
            ->assertSee('Gambar')
            ->assertDontSee('px-tool-card--soon', false)
            ->assertSee('Word/Excel ke PDF belum tersedia di sini.');

        // 4. Seluruh 6 halaman alat merender dengan ramah & menyertakan skrip entri klasik
        $expectedEntries = [
            '/alat/gabung-pdf' => ['entry' => 'merge-pdf.entry.js', 'ready' => true, 'step1' => true],
            '/alat/gambar-ke-pdf' => ['entry' => 'image-to-pdf.entry.js', 'ready' => true, 'step1' => true],
            '/alat/pisah-pdf' => ['entry' => 'split-pdf.entry.js', 'ready' => true, 'step1' => true],
            '/alat/atur-halaman' => ['entry' => 'organize-pdf.entry.js', 'ready' => true, 'step1' => true],
            '/alat/pdf-ke-gambar' => ['entry' => 'pdf-to-image.entry.js', 'ready' => true, 'step1' => true],
            '/alat/gambar' => ['entry' => 'image-tools.entry.js', 'ready' => true, 'step1' => true],
        ];

        foreach ($expectedEntries as $path => $meta) {
            $response = $this->actingAs($partner)
                ->get($path)
                ->assertOk()
                ->assertSee('Berkas diproses di perangkatmu dan tidak diunggah.')
                ->assertSee($meta['entry'], false);

            if ($meta['ready']) {
                $response->assertSee('1. Pilih berkas')->assertDontSee('Segera hadir');
            } else {
                $response->assertSee('Segera hadir');
            }
        }
    }

    public function test_tool_blade_components_render_without_errors(): void
    {
        [$owner] = $this->makeCouple();
        $this->actingAs($owner);

        $html = Blade::render(<<<'BLADE'
            <x-px.privacy-note extra="Lokasi dan data kamera ikut terhapus." />
            <x-px.dropzone id="test-dz" label="Pilih berkas gambar" :camera="true" />
            <x-px.file-row name="kuliah-minggu-1.pdf" meta="18 halaman · 2,4 MB" />
            <x-px.slider id="test-q" name="quality" label="Kualitas" :value="80" />
            <x-px.progress-panel label="Memproses halaman 3 dari 12" :value="25" :hidden="false" />
            <x-px.result-card summary="gabungan-20261227.pdf · 12 halaman · 1,8 MB" :hidden="false" />
        BLADE);

        $this->assertStringContainsString('Berkas diproses di perangkatmu dan tidak diunggah.', $html);
        $this->assertStringContainsString('Foto langsung', $html);
        $this->assertStringContainsString('Naikkan kuliah-minggu-1.pdf', $html);
        $this->assertStringContainsString('Lebih kecil', $html);
        $this->assertStringContainsString('Memproses halaman 3 dari 12', $html);
        $this->assertStringContainsString('Berkas hanya ada di perangkatmu.', $html);

        $layoutHtml = Blade::render(<<<'BLADE'
            <x-px.tool-layout title="Gabung PDF" tool-slug="merge-pdf" primary-label="Gabung PDF" :coming-soon="false">
                <x-slot:stepOne>
                    <x-px.dropzone id="step1-dz" label="Pilih berkas PDF" />
                </x-slot:stepOne>
                <x-slot:stepTwo>
                    <x-px.input name="output_name" label="Nama hasil" value="gabungan-20261227" />
                </x-slot:stepTwo>
            </x-px.tool-layout>
        BLADE);

        $this->assertStringContainsString('1. Pilih berkas', $layoutHtml);
        $this->assertStringContainsString('2. Atur', $layoutHtml);
        $this->assertStringContainsString('3. Hasil', $layoutHtml);
        $this->assertStringContainsString('merge-pdf.entry.js', $layoutHtml);
    }
}
