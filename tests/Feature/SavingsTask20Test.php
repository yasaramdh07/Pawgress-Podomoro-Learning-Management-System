<?php

namespace Tests\Feature;

use App\Models\SavingsGoal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SavingsTask20Test extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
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

    public function test_detail_index_and_home_render_cleanly_on_empty_regular_and_achieved_data(): void
    {
        [$owner, $partner] = $this->makeCouple();

        // 1. Beranda & daftar Celengan saat belum ada target sama sekali
        $this->actingAs($owner)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Celengan')
            ->assertSee('Hanya mencatat')
            ->assertSee('Belum ada target. Mulai satu?');

        $this->actingAs($owner)
            ->get(route('savings.index', ['status' => 'active']))
            ->assertOk()
            ->assertSee('Hanya mencatat')
            ->assertSee('Belum ada target. Mulai dari satu tujuan.');

        $this->actingAs($owner)
            ->get(route('savings.index', ['status' => 'achieved']))
            ->assertOk()
            ->assertSee('Belum ada target yang tercapai.');

        $this->actingAs($owner)
            ->get(route('savings.index', ['status' => 'archived']))
            ->assertOk()
            ->assertSee('Belum ada target yang diarsipkan.');

        // 2. Target kosong (tanpa keperluan berbudget, tanpa nominal manual, tanpa deadline, tanpa setoran)
        $this->actingAs($owner)->post(route('savings.store'), [
            'title' => 'Rencana Awal Tanpa Angka',
            'category' => 'other',
        ])->assertRedirect();

        $emptyGoal = SavingsGoal::query()->latest('id')->firstOrFail();

        $this->actingAs($owner)
            ->get(route('savings.show', $emptyGoal))
            ->assertOk()
            ->assertSee('Hanya mencatat')
            ->assertSee('Target nominal belum diatur')
            ->assertSee('Belum ada keperluan dengan perkiraan biaya untuk digambar.')
            ->assertSee('Belum ada setoran');

        // 3. Target biasa dengan keperluan berbudget, deadline, dan setoran kedua pengguna
        $this->actingAs($owner)->post(route('savings.store'), [
            'title' => 'Ngedate Museum Macan',
            'category' => 'date',
            'activity_date' => '2027-02-14',
            'deadline' => '2027-02-07',
            'items' => [
                [
                    'name' => 'Tiket masuk berdua',
                    'estimated_amount' => '300.000',
                    'bearer_mode' => 'even',
                ],
                [
                    'name' => 'Makan malam sesudah pameran',
                    'estimated_amount' => '500.000',
                    'bearer_mode' => 'me',
                ],
            ],
        ])->assertRedirect();

        $regularGoal = SavingsGoal::query()->latest('id')->firstOrFail();

        $this->actingAs($owner)->post(route('savings.contributions.store', $regularGoal), [
            'user_id' => $owner->id,
            'amount' => '250.000',
            'contributed_on' => '2026-12-26',
        ])->assertRedirect();

        $this->actingAs($partner)->post(route('savings.contributions.store', $regularGoal), [
            'user_id' => $partner->id,
            'amount' => '150.000',
            'contributed_on' => '2026-12-28',
        ])->assertRedirect();

        $detailRegular = $this->actingAs($owner)->get(route('savings.show', $regularGoal));
        $detailRegular
            ->assertOk()
            ->assertSee('viewBox="0 0 320 32"', false)
            ->assertSee('shape-rendering="crispEdges"', false)
            ->assertSee('Diagram progres total 50 persen', false)
            ->assertSee('Diagram setoran per orang:', false)
            ->assertSee('Diagram rincian 2 keperluan berbudget', false)
            ->assertSee('Grafik kumulatif 2 setoran', false)
            ->assertSee('Tabel angka kumulatif (2 setoran)');

        // 4. Target tercapai (setoran melebihi 100%)
        $this->actingAs($owner)->post(route('savings.contributions.store', $regularGoal), [
            'user_id' => $owner->id,
            'amount' => '500.000',
            'contributed_on' => '2027-01-05',
        ])->assertRedirect();

        $this->assertSame(SavingsGoal::STATUS_ACHIEVED, $regularGoal->fresh()->status);

        $this->actingAs($partner)
            ->get(route('savings.show', $regularGoal))
            ->assertOk()
            ->assertSee('Target tercapai! Selamat, kalian berdua.')
            ->assertSee('Diagram progres total 100 persen', false)
            ->assertSeeText('Rp100.000');

        $this->actingAs($partner)
            ->get(route('savings.index', ['status' => 'achieved']))
            ->assertOk()
            ->assertSee('Ngedate Museum Macan');
    }

    public function test_home_dashboard_card_picks_nearest_deadline_active_goal_or_latest_updated_when_no_deadline(): void
    {
        [$owner, $partner] = $this->makeCouple();

        // Buat target tercapai & arsip dengan deadline sangat dekat (harus diabaikan oleh kartu Beranda!)
        $achieved = SavingsGoal::query()->create([
            'created_by' => $owner->id,
            'title' => 'Target Sudah Tercapai',
            'category' => 'study',
            'deadline' => '2027-01-02',
            'manual_target_amount' => 200_000,
            'status' => SavingsGoal::STATUS_ACHIEVED,
            'achieved_at' => now(),
            'lock_version' => 0,
        ]);

        $archived = SavingsGoal::query()->create([
            'created_by' => $owner->id,
            'title' => 'Target Sudah Diarsipkan',
            'category' => 'other',
            'deadline' => '2027-01-01',
            'manual_target_amount' => 200_000,
            'status' => SavingsGoal::STATUS_ARCHIVED,
            'lock_version' => 0,
        ]);

        // Tanpa target aktif -> Beranda tetap menampilkan kartu ajakan
        $this->actingAs($owner)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee($achieved->title)
            ->assertDontSee($archived->title)
            ->assertSee('Belum ada target. Mulai satu?');

        // Buat dua target aktif TANPA deadline dengan updated_at berbeda -> pilih yang terakhir diubah
        Carbon::setTestNow('2026-12-26 08:00:00');
        $olderNoDeadline = SavingsGoal::query()->create([
            'created_by' => $owner->id,
            'title' => 'Tanpa Deadline Lama',
            'category' => 'study',
            'deadline' => null,
            'manual_target_amount' => 400_000,
            'status' => SavingsGoal::STATUS_ACTIVE,
            'lock_version' => 0,
        ]);

        Carbon::setTestNow('2026-12-26 09:00:00');
        $newerNoDeadline = SavingsGoal::query()->create([
            'created_by' => $partner->id,
            'title' => 'Tanpa Deadline Terbaru',
            'category' => 'trip',
            'deadline' => null,
            'manual_target_amount' => 600_000,
            'status' => SavingsGoal::STATUS_ACTIVE,
            'lock_version' => 0,
        ]);

        $this->actingAs($owner)
            ->get(route('home'))
            ->assertOk()
            ->assertSee($newerNoDeadline->title)
            ->assertDontSee($olderNoDeadline->title);

        // Tambahkan dua target aktif DENGAN deadline -> pilih yang deadline-nya paling dekat
        SavingsGoal::query()->create([
            'created_by' => $owner->id,
            'title' => 'Deadline Jauh Maret',
            'category' => 'trip',
            'deadline' => '2027-03-20',
            'manual_target_amount' => 1_200_000,
            'status' => SavingsGoal::STATUS_ACTIVE,
            'lock_version' => 0,
        ]);

        $nearestActive = SavingsGoal::query()->create([
            'created_by' => $partner->id,
            'title' => 'Deadline Terdekat Januari',
            'category' => 'date',
            'deadline' => '2027-01-15',
            'manual_target_amount' => 800_000,
            'status' => SavingsGoal::STATUS_ACTIVE,
            'lock_version' => 0,
        ]);

        $this->actingAs($owner)
            ->get(route('home'))
            ->assertOk()
            ->assertSee($nearestActive->title)
            ->assertSee(route('savings.show', $nearestActive), false)
            ->assertDontSee('Deadline Jauh Maret')
            ->assertDontSee($newerNoDeadline->title);
    }
}
