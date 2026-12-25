<?php

namespace Tests\Feature;

use App\Models\DailyStat;
use App\Models\SavingsActivityLog;
use App\Models\SavingsContribution;
use App\Models\SavingsGoal;
use App\Models\SavingsItem;
use App\Models\SavingsItemShare;
use App\Models\Streak;
use App\Models\User;
use App\Services\Ai\ContextBuilder;
use App\Services\FactoryResetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SavingsTask18Test extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        foreach (glob(storage_path('backups/pawgress-*.sqlite')) ?: [] as $file) {
            @unlink($file);
        }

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

    public function test_both_accounts_can_create_view_edit_and_archive_goal_with_items_and_exact_shares(): void
    {
        [$owner, $partner] = $this->makeCouple();

        $this->actingAs($owner)
            ->get(route('savings.index'))
            ->assertOk()
            ->assertSee('Celengan hanya mencatat')
            ->assertSee('Target baru');

        $response = $this->actingAs($owner)->post(route('savings.store'), [
            'title' => 'Trip Bandung Akhir Tahun',
            'category' => 'trip',
            'note' => 'Naik kereta pagi dari Gambir',
            'activity_date' => '2027-02-20',
            'deadline' => '2027-02-10',
            'manual_target_amount' => '',
            'items' => [
                [
                    'name' => 'Ongkos kereta',
                    'estimated_amount' => '300.000',
                    'actual_amount' => '',
                    'bearer_mode' => 'me',
                ],
                [
                    'name' => 'Hotel 2 malam',
                    'estimated_amount' => '750.001',
                    'actual_amount' => '',
                    'bearer_mode' => 'even',
                ],
                [
                    'name' => 'Kuliner',
                    'estimated_amount' => '200.003',
                    'actual_amount' => '',
                    'bearer_mode' => 'custom',
                    'shares' => [
                        $owner->id => 60,
                        $partner->id => 40,
                    ],
                ],
                [
                    'name' => 'Oleh-oleh keluarga',
                    'estimated_amount' => '',
                    'actual_amount' => '',
                    'bearer_mode' => 'partner',
                ],
            ],
        ]);

        $goal = SavingsGoal::query()->firstOrFail();
        $response->assertRedirect(route('savings.show', $goal));

        // Periksa penyimpanan share: 1 baris (100) untuk penanggung tunggal, 2 baris (jumlah 100) untuk berdua
        $items = $goal->items()->with('shares')->orderBy('id')->get();
        $this->assertCount(4, $items);

        $this->assertCount(1, $items[0]->shares);
        $this->assertSame(100, $items[0]->shares->first()->percent);
        $this->assertSame($owner->id, $items[0]->shares->first()->user_id);

        $this->assertCount(2, $items[1]->shares);
        $this->assertSame(100, $items[1]->shares->sum('percent'));

        $this->assertCount(2, $items[2]->shares);
        $this->assertSame([$owner->id => 60, $partner->id => 40], $items[2]->sharesMap());

        $this->assertCount(1, $items[3]->shares);
        $this->assertSame([$partner->id => 100], $items[3]->sharesMap());

        // Total target = 300.000 + 750.001 + 200.003 = 1.250.004
        // Kewajiban Ilyasa (ID terkecil): 300.000 + 375.001 + (120.001 + sisa 1 = 120.002) = 795.003
        // Kewajiban Wangi: 0 + 375.000 + 80.001 = 455.001
        $this->actingAs($partner)
            ->get(route('savings.show', $goal))
            ->assertOk()
            ->assertSee('Trip Bandung Akhir Tahun')
            ->assertSeeText('Rp1.250.004')
            ->assertSeeText('Rp795.003')
            ->assertSeeText('Rp455.001')
            ->assertSee('belum ada perkiraan');

        // Pasangan mengubah target & salah satu keperluan
        $this->actingAs($partner)
            ->patch(route('savings.update', $goal), [
                'title' => 'Trip Bandung & Lembang',
                'category' => 'trip',
                'note' => 'Naik kereta pagi dari Gambir',
                'activity_date' => '2027-02-20',
                'deadline' => '2027-02-10',
                'lock_version' => $goal->lock_version,
                'items' => [
                    [
                        'id' => $items[0]->id,
                        'lock_version' => $items[0]->lock_version,
                        'name' => 'Ongkos kereta',
                        'estimated_amount' => '350.000',
                        'actual_amount' => '340.000',
                        'bearer_mode' => 'partner',
                    ],
                    [
                        'id' => $items[1]->id,
                        'lock_version' => $items[1]->lock_version,
                        'name' => 'Hotel 2 malam',
                        'estimated_amount' => '750.001',
                        'actual_amount' => '',
                        'bearer_mode' => 'even',
                    ],
                ],
            ])
            ->assertRedirect(route('savings.show', $goal));

        $goal->refresh();
        $this->assertSame('Trip Bandung & Lembang', $goal->title);
        $this->assertSame(1, $goal->lock_version);
        $this->assertCount(2, $goal->items); // 2 keperluan lain terhapus soft delete

        // Log aktivitas manusiawi tercatat
        $summaries = SavingsActivityLog::query()
            ->where('goal_id', $goal->id)
            ->pluck('summary')
            ->all();

        $this->assertContains('Ilyasa membuat target Trip Bandung Akhir Tahun', $summaries);
        $this->assertContains('Ilyasa menambah keperluan Ongkos kereta (Rp300.000)', $summaries);
        $this->assertContains('Ilyasa menambah keperluan Oleh-oleh keluarga (belum ada perkiraan)', $summaries);
        $this->assertTrue(
            collect($summaries)->contains(fn (string $s): bool => str_contains($s, 'Wangi') && str_contains($s, 'mengubah perkiraan Ongkos kereta dari Rp300.000 menjadi Rp350.000'))
        );

        // Arsipkan & aktifkan kembali
        $this->actingAs($owner)->post(route('savings.archive', $goal))->assertRedirect(route('savings.show', $goal));
        $this->assertSame(SavingsGoal::STATUS_ARCHIVED, $goal->fresh()->status);

        $this->actingAs($owner)
            ->get(route('savings.index', ['status' => 'archived']))
            ->assertOk()
            ->assertSee('Trip Bandung & Lembang');

        $this->actingAs($partner)->post(route('savings.unarchive', $goal))->assertRedirect(route('savings.show', $goal));
        $this->assertSame(SavingsGoal::STATUS_ACTIVE, $goal->fresh()->status);
    }

    public function test_validation_rules_and_non_blocking_warnings(): void
    {
        [$owner, $partner] = $this->makeCouple();

        // Judul kosong, persen != 100, nominal melewati batas, dan tanggal tidak valid ditolak
        $this->actingAs($owner)
            ->post(route('savings.store'), [
                'title' => '',
                'category' => 'trip',
                'deadline' => 'bukan-tanggal',
                'manual_target_amount' => '10.000.000.000',
                'items' => [
                    [
                        'name' => 'Makan',
                        'estimated_amount' => '100.000',
                        'bearer_mode' => 'custom',
                        'shares' => [
                            $owner->id => 70,
                            $partner->id => 20,
                        ],
                    ],
                ],
            ])
            ->assertSessionHasErrors([
                'title',
                'deadline',
                'manual_target_amount',
                'items.0.shares',
            ]);

        // Deadline setelah tanggal kegiatan hanya memberi peringatan non-blokir (tetap tersimpan)
        $this->actingAs($owner)
            ->post(route('savings.store'), [
                'title' => 'Date Night',
                'category' => 'date',
                'activity_date' => '2027-03-01',
                'deadline' => '2027-03-10',
                'manual_target_amount' => '500.000',
            ])
            ->assertRedirect();

        $goal = SavingsGoal::query()->where('title', 'Date Night')->firstOrFail();

        $this->actingAs($owner)
            ->get(route('savings.show', $goal))
            ->assertOk()
            ->assertSee('Deadline setelah tanggal kegiatan. Yakin?');
    }

    public function test_lock_version_conflict_returns_409_with_reload_prompt_without_overwriting(): void
    {
        [$owner, $partner] = $this->makeCouple();

        $this->actingAs($owner)->post(route('savings.store'), [
            'title' => 'Beli Buku Referensi',
            'category' => 'study',
            'items' => [
                [
                    'name' => 'Buku Kalkulus',
                    'estimated_amount' => '180.000',
                    'bearer_mode' => 'even',
                ],
            ],
        ]);

        $goal = SavingsGoal::query()->firstOrFail();
        $item = $goal->items()->firstOrFail();

        // Pasangan memperbarui target lebih dulu -> lock_version naik dari 0 ke 1
        $this->actingAs($partner)->patch(route('savings.update', $goal), [
            'title' => 'Beli Buku Referensi Semester Baru',
            'category' => 'study',
            'lock_version' => 0,
            'items' => [
                [
                    'id' => $item->id,
                    'lock_version' => 0,
                    'name' => 'Buku Kalkulus & Aljabar',
                    'estimated_amount' => '220.000',
                    'bearer_mode' => 'even',
                ],
            ],
        ])->assertRedirect();

        // Owner mengirim form lama (lock_version = 0) -> ditolak 409 dengan pesan Muat ulang & tidak menimpa
        $this->actingAs($owner)
            ->patch(route('savings.update', $goal), [
                'title' => 'Judul Lama Menimpa',
                'category' => 'study',
                'lock_version' => 0,
            ])
            ->assertStatus(409)
            ->assertSee('Muat ulang');

        $this->assertSame('Beli Buku Referensi Semester Baru', $goal->fresh()->title);

        // Konflik lock_version pada endpoint update keperluan langsung juga menghasilkan 409
        $this->actingAs($owner)
            ->patch(route('savings.items.update', [$goal, $item]), [
                'name' => 'Timpa Buku',
                'estimated_amount' => '999.000',
                'lock_version' => 0, // versi di DB sudah 1
                'bearer_mode' => 'me',
            ])
            ->assertStatus(409)
            ->assertSee('Muat ulang');

        $this->assertSame('Buku Kalkulus & Aljabar', $item->fresh()->name);
        $this->assertSame(220_000, $item->fresh()->estimated_amount);
    }

    public function test_soft_delete_and_restore_work_for_goal_and_item_with_undo_toast(): void
    {
        [$owner, $partner] = $this->makeCouple();

        $this->actingAs($owner)->post(route('savings.store'), [
            'title' => 'Tabungan Wisuda',
            'category' => 'other',
            'items' => [
                [
                    'name' => 'Sewa kebaya & jas',
                    'estimated_amount' => '600.000',
                    'bearer_mode' => 'even',
                ],
            ],
        ]);

        $goal = SavingsGoal::query()->firstOrFail();
        $item = $goal->items()->firstOrFail();

        // Soft delete keperluan
        $this->actingAs($partner)
            ->delete(route('savings.items.destroy', [$goal, $item]))
            ->assertRedirect(route('savings.show', $goal))
            ->assertSessionHas('undo_url', route('savings.items.restore', [$goal->id, $item->id]));

        $this->assertSoftDeleted('savings_items', ['id' => $item->id]);

        // Pulihkan keperluan
        $this->actingAs($partner)
            ->post(route('savings.items.restore', [$goal, $item->id]))
            ->assertRedirect(route('savings.show', $goal));

        $this->assertNotSoftDeleted('savings_items', ['id' => $item->id]);

        // Soft delete target
        $this->actingAs($owner)
            ->delete(route('savings.destroy', $goal))
            ->assertRedirect(route('savings.index'))
            ->assertSessionHas('undo_url', route('savings.restore', $goal->id));

        $this->assertSoftDeleted('savings_goals', ['id' => $goal->id]);

        // Pulihkan target
        $this->actingAs($owner)
            ->post(route('savings.restore', $goal->id))
            ->assertRedirect(route('savings.show', $goal));

        $this->assertNotSoftDeleted('savings_goals', ['id' => $goal->id]);
    }

    public function test_third_account_is_forbidden_from_all_savings_routes(): void
    {
        [$owner] = $this->makeCouple();
        $outsider = User::factory()->create([
            'name' => 'Orang Ketiga',
            'username' => 'outsider99',
        ]);

        $this->actingAs($owner)->post(route('savings.store'), [
            'title' => 'Rahasia Berdua',
            'category' => 'date',
            'items' => [
                [
                    'name' => 'Makan malam',
                    'estimated_amount' => '250.000',
                    'bearer_mode' => 'me',
                ],
            ],
        ]);

        $goal = SavingsGoal::query()->firstOrFail();
        $item = $goal->items()->firstOrFail();

        $this->actingAs($outsider)->get(route('savings.index'))->assertForbidden();
        $this->actingAs($outsider)->get(route('savings.create'))->assertForbidden();
        $this->actingAs($outsider)->post(route('savings.store'), [
            'title' => 'Coba Buat',
            'category' => 'other',
        ])->assertForbidden();
        $this->actingAs($outsider)->get(route('savings.show', $goal))->assertForbidden();
        $this->actingAs($outsider)->get(route('savings.edit', $goal))->assertForbidden();
        $this->actingAs($outsider)->patch(route('savings.update', $goal), [
            'title' => 'Bajak',
            'category' => 'other',
            'lock_version' => 0,
        ])->assertForbidden();
        $this->actingAs($outsider)->delete(route('savings.destroy', $goal))->assertForbidden();
        $this->actingAs($outsider)->post(route('savings.items.store', $goal), [
            'name' => 'Bajak item',
            'bearer_mode' => 'me',
        ])->assertForbidden();
        $this->actingAs($outsider)->delete(route('savings.items.destroy', [$goal, $item]))->assertForbidden();
    }

    public function test_savings_data_never_enters_gemini_context_and_never_alters_xp_or_streaks(): void
    {
        [$owner] = $this->makeCouple();

        $this->actingAs($owner)->post(route('savings.store'), [
            'title' => 'CelenganRahasiaJepang2027',
            'category' => 'trip',
            'note' => 'NominalRahasiaSembilanJuta',
            'items' => [
                [
                    'name' => 'TiketShinkansenRahasia',
                    'estimated_amount' => '4.321.987',
                    'bearer_mode' => 'even',
                ],
            ],
        ])->assertRedirect();

        $context = app(ContextBuilder::class)->build($owner);
        $this->assertStringNotContainsString('CelenganRahasiaJepang2027', $context);
        $this->assertStringNotContainsString('NominalRahasiaSembilanJuta', $context);
        $this->assertStringNotContainsString('TiketShinkansenRahasia', $context);
        $this->assertStringNotContainsString('4.321.987', $context);
        $this->assertStringNotContainsString('4321987', $context);

        $this->assertSame(0, DailyStat::query()->count());
        $this->assertSame(0, Streak::query()->count());
    }

    public function test_factory_reset_clears_all_savings_tables(): void
    {
        [$owner, $partner] = $this->makeCouple();

        $this->actingAs($owner)->post(route('savings.store'), [
            'title' => 'Liburan Yogyakarta',
            'category' => 'trip',
            'items' => [
                [
                    'name' => 'Penginapan Malioboro',
                    'estimated_amount' => '800.000',
                    'bearer_mode' => 'even',
                ],
            ],
        ])->assertRedirect();

        $goal = SavingsGoal::query()->firstOrFail();

        SavingsContribution::query()->create([
            'goal_id' => $goal->id,
            'user_id' => $partner->id,
            'created_by' => $owner->id,
            'amount' => 250_000,
            'contributed_on' => '2026-12-25',
            'note' => 'Setoran awal',
            'lock_version' => 0,
        ]);

        $this->assertGreaterThan(0, SavingsGoal::withTrashed()->count());
        $this->assertGreaterThan(0, SavingsItem::withTrashed()->count());
        $this->assertGreaterThan(0, SavingsItemShare::query()->count());
        $this->assertGreaterThan(0, SavingsContribution::withTrashed()->count());
        $this->assertGreaterThan(0, SavingsActivityLog::query()->count());

        config(['pawgress.factory_reset_pin_hash' => Hash::make('776655')]);
        RateLimiter::clear(app(FactoryResetService::class)->rateLimitKey($owner));

        $this->actingAs($owner)
            ->post(route('factory-reset.destroy'), [
                'pin' => '776655',
                'password' => 'ownerpass99',
                'confirmation' => 'RESET',
            ])
            ->assertRedirect(route('home'));

        foreach ([
            'savings_goals',
            'savings_items',
            'savings_item_shares',
            'savings_contributions',
            'savings_activity_logs',
        ] as $table) {
            $this->assertSame(0, DB::table($table)->count(), "Tabel {$table} harus kosong setelah factory reset.");
        }
    }
}
