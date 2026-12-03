<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\DashboardData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_data_provides_placeholder_structure_and_partner(): void
    {
        $owner = User::factory()->owner()->create([
            'name' => 'Ilyasa Ramadhany',
            'username' => 'yasaramdh',
        ]);
        $partner = User::factory()->create([
            'name' => 'Wangi Putri',
            'username' => 'wangiputri',
        ]);

        $data = app(DashboardData::class)->forUser($owner);

        $this->assertSame('Ilyasa', $data['greeting']['first_name']);
        $this->assertSame('sleepy', $data['wabul']['mood']);
        $this->assertTrue($data['wabul']['should_type']);
        $this->assertSame([], $data['tasks_today']);
        $this->assertSame([], $data['schedules_today']);
        $this->assertSame(0, $data['weekly']['focus_minutes']);
        $this->assertSame(1, $data['level']['level']);
        $this->assertSame('Wangi Putri', $data['partner']['name']);
        $this->assertSame($partner->username, $data['partner']['username']);
    }

    public function test_dashboard_renders_all_wireframe_sections_and_floating_wabul(): void
    {
        $owner = User::factory()->owner()->create([
            'name' => 'Ilyasa Ramadhany',
            'username' => 'yasaramdh',
        ]);
        User::factory()->create([
            'name' => 'Wangi Putri',
            'username' => 'wangiputri',
        ]);

        $response = $this->actingAs($owner)->get(route('home'));

        $response->assertOk()
            ->assertSee('Halo, Ilyasa!')
            ->assertSee('Mulai fokus')
            ->assertSee(route('timer.index'), false)
            ->assertSee('px-wabul--float', false)
            ->assertSee('width="96" height="96"', false)
            ->assertSee('data-px-type="1"', false)
            ->assertSee('Tugas hari ini')
            ->assertSee('Jadwal hari ini')
            ->assertSee('Minggu ini')
            ->assertSee('Pasangan')
            ->assertSee('Wangi Putri')
            ->assertSee('Belum ada tugas hari ini.');
    }

    public function test_dashboard_renders_gracefully_without_partner(): void
    {
        $owner = User::factory()->owner()->create(['name' => 'Ilyasa']);

        $this->actingAs($owner)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Belum ada akun pasangan yang terdaftar.');
    }

    public function test_home_blade_contains_no_database_queries(): void
    {
        $blade = file_get_contents(resource_path('views/pages/home.blade.php'));

        $this->assertStringNotContainsString('DB::', $blade);
        $this->assertStringNotContainsString('App\\Models', $blade);
        $this->assertStringNotContainsString('->where(', $blade);
        $this->assertStringNotContainsString('->get(', $blade);
    }
}
