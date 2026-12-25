<?php

namespace Tests\Feature;

use App\Models\SavingsActivityLog;
use App\Models\SavingsContribution;
use App\Models\SavingsGoal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SavingsTask19Test extends TestCase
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

    private function createSampleGoal(User $creator, int $estimated = 1_000_000, ?string $deadline = '2027-02-05'): SavingsGoal
    {
        $this->actingAs($creator)->post(route('savings.store'), [
            'title' => 'Ke Perpusnas Jakarta',
            'category' => 'trip',
            'deadline' => $deadline,
            'items' => [
                [
                    'name' => 'Tiket & Makan',
                    'estimated_amount' => (string) $estimated,
                    'bearer_mode' => 'even',
                ],
            ],
        ])->assertRedirect();

        return SavingsGoal::query()->latest('id')->firstOrFail();
    }

    public function test_both_users_can_record_contributions_for_each_other_with_accurate_created_by_and_validation(): void
    {
        [$owner, $partner] = $this->makeCouple();
        $goal = $this->createSampleGoal($owner, 1_000_000);

        // Validasi: jumlah <= 0, melewati batas, penyetor di luar 2 akun, atau tanggal > 1 tahun ke depan ditolak
        $tooFarDate = jkt_today()->addYear()->addDays(2)->format('Y-m-d');
        $this->actingAs($owner)
            ->post(route('savings.contributions.store', $goal), [
                'user_id' => $owner->id,
                'amount' => '0',
                'contributed_on' => $tooFarDate,
            ])
            ->assertSessionHasErrors(['amount', 'contributed_on']);

        // Ilyasa mencatat setoran untuk Wangi (tanggal dikosongkan -> otomatis hari ini WIB)
        $this->actingAs($owner)
            ->post(route('savings.contributions.store', $goal), [
                'user_id' => $partner->id,
                'amount' => '200.000',
                'contributed_on' => '',
                'note' => 'Titip transfer Wangi',
            ])
            ->assertRedirect(route('savings.show', ['goal' => $goal, 'tab' => 'contributions']));

        $first = SavingsContribution::query()->firstOrFail();
        $this->assertSame($partner->id, $first->user_id);
        $this->assertSame($owner->id, $first->created_by);
        $this->assertSame(200_000, $first->amount);
        $this->assertSame(jkt_today()->format('Y-m-d'), $first->contributed_on->format('Y-m-d'));

        // Wangi mencatat setoran untuk Ilyasa pada batas 1 tahun ke depan
        $oneYearAhead = jkt_today()->addYear()->format('Y-m-d');
        $this->actingAs($partner)
            ->post(route('savings.contributions.store', $goal), [
                'user_id' => $owner->id,
                'amount' => '150.000',
                'contributed_on' => $oneYearAhead,
                'note' => 'Setoran Ilyasa',
            ])
            ->assertRedirect();

        $second = SavingsContribution::query()->latest('id')->firstOrFail();
        $this->assertSame($owner->id, $second->user_id);
        $this->assertSame($partner->id, $second->created_by);

        // Halaman detail menampilkan terkumpul Rp350.000, sisa Rp650.000, dan keterangan "dicatat oleh ..."
        $this->actingAs($owner)
            ->get(route('savings.show', ['goal' => $goal, 'tab' => 'contributions']))
            ->assertOk()
            ->assertSeeText('Rp350.000')
            ->assertSeeText('Rp650.000')
            ->assertSee('dicatat oleh Ilyasa')
            ->assertSee('dicatat oleh Wangi');
    }

    public function test_automatic_status_achieves_drops_back_when_deleted_and_respects_archived_status(): void
    {
        [$owner, $partner] = $this->makeCouple();
        $goal = $this->createSampleGoal($owner, 1_000_000);

        $this->assertSame(SavingsGoal::STATUS_ACTIVE, $goal->status);
        $this->assertNull($goal->achieved_at);

        // Setoran pertama 600.000 -> masih active
        $this->actingAs($owner)->post(route('savings.contributions.store', $goal), [
            'user_id' => $owner->id,
            'amount' => '600.000',
        ])->assertRedirect();

        $this->assertSame(SavingsGoal::STATUS_ACTIVE, $goal->fresh()->status);

        // Setoran kedua 450.000 -> total 1.050.000 (>= 1.000.000) -> otomatis achieved & achieved_at terisi
        $this->actingAs($partner)->post(route('savings.contributions.store', $goal), [
            'user_id' => $partner->id,
            'amount' => '450.000',
        ])->assertRedirect();

        $goal->refresh();
        $this->assertSame(SavingsGoal::STATUS_ACHIEVED, $goal->status);
        $this->assertNotNull($goal->achieved_at);

        // Dialog Wabul excited muncul di halaman detail beserta kelebihan Rp50.000
        $this->actingAs($owner)
            ->get(route('savings.show', $goal))
            ->assertOk()
            ->assertSee('Target tercapai! Selamat, kalian berdua.')
            ->assertSeeText('Rp50.000');

        // Hapus setoran kedua -> terkumpul turun ke 600.000 -> otomatis kembali active & achieved_at null
        $secondContribution = SavingsContribution::query()->latest('id')->firstOrFail();
        $this->actingAs($owner)
            ->delete(route('savings.contributions.destroy', [$goal, $secondContribution]))
            ->assertRedirect()
            ->assertSessionMissing('savings_milestone');

        $goal->refresh();
        $this->assertSame(SavingsGoal::STATUS_ACTIVE, $goal->status);
        $this->assertNull($goal->achieved_at);

        // Bila target diarsipkan, menambah setoran hingga >= target TIDAK mengubah status archived
        $this->actingAs($owner)->post(route('savings.archive', $goal))->assertRedirect();
        $this->assertSame(SavingsGoal::STATUS_ARCHIVED, $goal->fresh()->status);

        $this->actingAs($partner)->post(route('savings.contributions.store', $goal), [
            'user_id' => $partner->id,
            'amount' => '500.000',
        ])->assertRedirect();

        $this->assertSame(SavingsGoal::STATUS_ARCHIVED, $goal->fresh()->status);
    }

    public function test_milestones_only_fire_upward_and_only_return_highest_crossed_threshold(): void
    {
        [$owner, $partner] = $this->makeCouple();
        $goal = $this->createSampleGoal($owner, 1_000_000);

        // 0% -> 20%: belum melewati 25%
        $this->actingAs($owner)
            ->post(route('savings.contributions.store', $goal), [
                'user_id' => $owner->id,
                'amount' => '200.000',
            ])
            ->assertRedirect()
            ->assertSessionMissing('savings_milestone');

        // 20% -> 25%: tepat mencapai 25% -> milestone 25
        $this->actingAs($owner)
            ->post(route('savings.contributions.store', $goal), [
                'user_id' => $owner->id,
                'amount' => '50.000',
            ])
            ->assertRedirect()
            ->assertSessionHas('savings_milestone', 25);

        // 25% -> 30%: tidak melewati ambang baru -> tidak ada milestone
        $this->actingAs($owner)
            ->post(route('savings.contributions.store', $goal), [
                'user_id' => $owner->id,
                'amount' => '50.000',
            ])
            ->assertRedirect()
            ->assertSessionMissing('savings_milestone');

        // 30% -> 80% (lompat melewati 50% dan 75% sekaligus) -> hanya milestone tertinggi (75)
        $this->followingRedirects()
            ->actingAs($partner)
            ->post(route('savings.contributions.store', $goal), [
                'user_id' => $partner->id,
                'amount' => '500.000',
            ])
            ->assertOk()
            ->assertSee('Wah, sudah 75%!');

        $bigContrib = SavingsContribution::query()->latest('id')->firstOrFail();

        // Menghapus setoran (80% -> 30%) TIDAK memicu milestone
        $this->actingAs($partner)
            ->delete(route('savings.contributions.destroy', [$goal, $bigContrib]))
            ->assertRedirect()
            ->assertSessionMissing('savings_milestone');

        // 30% -> 110% (melewati 50%, 75%, 100%) -> milestone tertinggi 100
        $this->actingAs($partner)
            ->post(route('savings.contributions.store', $goal), [
                'user_id' => $partner->id,
                'amount' => '800.000',
            ])
            ->assertRedirect()
            ->assertSessionHas('savings_milestone', 100);

        $milestoneLogs = SavingsActivityLog::query()
            ->where('goal_id', $goal->id)
            ->where('action', 'goal.milestone')
            ->pluck('summary')
            ->all();

        $this->assertCount(3, $milestoneLogs);
        $this->assertTrue(collect($milestoneLogs)->contains(fn (string $s): bool => str_contains($s, 'Wah, sudah 25%!')));
        $this->assertTrue(collect($milestoneLogs)->contains(fn (string $s): bool => str_contains($s, 'Wah, sudah 75%!')));
        $this->assertTrue(collect($milestoneLogs)->contains(fn (string $s): bool => str_contains($s, 'Wah, sudah 100%!')));
    }

    public function test_contribution_lock_version_conflict_returns_409_and_restore_requires_trashed_row_and_logs_summaries(): void
    {
        [$owner, $partner] = $this->makeCouple();
        $goal = $this->createSampleGoal($owner, 1_000_000);

        $this->actingAs($owner)->post(route('savings.contributions.store', $goal), [
            'user_id' => $owner->id,
            'amount' => '200.000',
            'contributed_on' => '2026-12-25',
            'note' => 'Awal',
        ])->assertRedirect();

        $contrib = SavingsContribution::query()->firstOrFail();

        // Pasangan mengubah setoran (lock_version 0 -> 1); created_by asli tetap milik Ilyasa
        $this->actingAs($partner)
            ->patch(route('savings.contributions.update', [$goal, $contrib]), [
                'user_id' => $owner->id,
                'amount' => '350.000',
                'contributed_on' => '2026-12-25',
                'note' => 'Koreksi nominal',
                'lock_version' => 0,
            ])
            ->assertRedirect();

        $contrib->refresh();
        $this->assertSame(350_000, $contrib->amount);
        $this->assertSame(1, $contrib->lock_version);
        $this->assertSame($owner->id, $contrib->created_by);

        // Ilyasa mengirim lock_version usang (0) -> 409 dengan pesan Muat ulang & tidak menimpa
        $this->actingAs($owner)
            ->patch(route('savings.contributions.update', [$goal, $contrib]), [
                'user_id' => $owner->id,
                'amount' => '999.000',
                'contributed_on' => '2026-12-25',
                'lock_version' => 0,
            ])
            ->assertStatus(409)
            ->assertSee('Muat ulang');

        $this->assertSame(350_000, $contrib->fresh()->amount);

        // Endpoint restore menolak baris yang sedang aktif (belum di-soft-delete)
        $this->actingAs($owner)
            ->post(route('savings.contributions.restore', [$goal, $contrib->id]))
            ->assertNotFound();

        // Soft delete setoran -> muncul undo_url & tombol Pulihkan di tab Riwayat
        $this->actingAs($owner)
            ->delete(route('savings.contributions.destroy', [$goal, $contrib]))
            ->assertRedirect()
            ->assertSessionHas('undo_url', route('savings.contributions.restore', [$goal->id, $contrib->id]));

        $this->assertSoftDeleted('savings_contributions', ['id' => $contrib->id]);

        $this->actingAs($partner)
            ->get(route('savings.show', ['goal' => $goal, 'tab' => 'history']))
            ->assertOk()
            ->assertSee('Pulihkan');

        // Pulihkan dari endpoint restore -> aktif kembali & menulis log "memulihkan ..."
        $this->actingAs($partner)
            ->post(route('savings.contributions.restore', [$goal, $contrib->id]), ['tab' => 'history'])
            ->assertRedirect(route('savings.show', ['goal' => $goal, 'tab' => 'history']));

        $this->assertNotSoftDeleted('savings_contributions', ['id' => $contrib->id]);

        $summaries = SavingsActivityLog::query()
            ->where('goal_id', $goal->id)
            ->pluck('summary')
            ->all();

        $this->assertContains('Ilyasa mencatat setoran Rp200.000', $summaries);
        $this->assertTrue(
            collect($summaries)->contains(
                fn (string $s): bool => str_contains($s, 'Wangi')
                    && str_contains($s, 'mengubah setoran dari Rp200.000 menjadi Rp350.000')
            )
        );
        $this->assertContains('Ilyasa menghapus setoran Rp350.000 (Ilyasa)', $summaries);
        $this->assertContains('Wangi memulihkan setoran Rp350.000 (Ilyasa)', $summaries);
    }

    public function test_third_account_cannot_access_contribution_routes(): void
    {
        [$owner] = $this->makeCouple();
        $outsider = User::factory()->create([
            'name' => 'Penyusup',
            'username' => 'outsider77',
        ]);

        $goal = $this->createSampleGoal($owner, 500_000);

        $this->actingAs($owner)->post(route('savings.contributions.store', $goal), [
            'user_id' => $owner->id,
            'amount' => '100.000',
        ])->assertRedirect();

        $contrib = SavingsContribution::query()->firstOrFail();

        $this->actingAs($outsider)->post(route('savings.contributions.store', $goal), [
            'user_id' => $owner->id,
            'amount' => '50.000',
        ])->assertForbidden();

        $this->actingAs($outsider)->patch(route('savings.contributions.update', [$goal, $contrib]), [
            'user_id' => $owner->id,
            'amount' => '90.000',
            'contributed_on' => '2026-12-25',
            'lock_version' => 0,
        ])->assertForbidden();

        $this->actingAs($outsider)->delete(route('savings.contributions.destroy', [$goal, $contrib]))->assertForbidden();

        $contrib->delete();
        $this->actingAs($outsider)->post(route('savings.contributions.restore', [$goal, $contrib->id]))->assertForbidden();
    }
}
