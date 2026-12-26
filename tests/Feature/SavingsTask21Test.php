<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\SavingsGoal;
use App\Models\User;
use App\Services\AgendaBuilder;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SavingsTask21Test extends TestCase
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

    public function test_creating_dated_goal_creates_single_shared_event_visible_and_openable_by_both_accounts_without_duplicates(): void
    {
        Carbon::setTestNow('2026-12-26 09:00:00');
        [$owner, $partner] = $this->makeCouple();

        $this->actingAs($owner)->post(route('savings.store'), [
            'title' => 'Ke Perpusnas Jakarta',
            'category' => 'trip',
            'activity_date' => '2026-12-28',
            'deadline' => '2026-12-27',
            'manual_target_amount' => '600.000',
        ])->assertRedirect();

        $goal = SavingsGoal::query()->firstOrFail();

        $this->assertSame(1, Event::query()->count());
        $event = Event::query()->firstOrFail();

        $this->assertSame($owner->id, $event->user_id);
        $this->assertTrue($event->is_shared);
        $this->assertFalse($event->is_private);
        $this->assertSame('Ke Perpusnas Jakarta', $event->title);
        $this->assertSame('2026-12-28', $event->date->format('Y-m-d'));
        $this->assertNull($event->start_time);
        $this->assertNull($event->end_time);
        $this->assertSame('Dari Celengan', $event->notes);
        $this->assertSame($goal->id, $event->savings_goal_id);
        $this->assertSame(0, $event->lock_version);

        // Tidak ada duplikat di AgendaBuilder pada kedua akun (includePartner false maupun true)
        $agendaBuilder = app(AgendaBuilder::class);
        foreach ([$owner, $partner] as $viewer) {
            foreach ([false, true] as $includePartner) {
                $days = $agendaBuilder->build($viewer, days: 7, includePartner: $includePartner);
                $targetDay = collect($days)->firstWhere('date', '2026-12-28');
                $this->assertNotNull($targetDay);
                $matching = array_values(array_filter(
                    $targetDay['items'],
                    fn (array $it): bool => $it['source'] === 'event' && (int) $it['id'] === (int) $event->id
                ));
                $this->assertCount(1, $matching);
                $this->assertTrue($matching[0]['is_savings']);
            }
        }

        // Halaman agenda menampilkan badge "Celengan" & "Berdua", dan kedua akun bisa membuka form ubah agenda
        $this->actingAs($partner)
            ->get(route('schedules.index', ['tab' => 'agenda', 'days' => 7]))
            ->assertOk()
            ->assertSee('Ke Perpusnas Jakarta')
            ->assertSee('Celengan')
            ->assertSee('Berdua');

        foreach ([$owner, $partner] as $viewer) {
            $this->actingAs($viewer)
                ->get(route('events.edit', $event))
                ->assertOk()
                ->assertSee('Celengan')
                ->assertSee('Ubah di Celengan')
                ->assertSee(route('savings.show', $goal), false);
        }
    }

    public function test_updating_goal_title_or_date_updates_event_and_lock_version_and_clearing_date_deletes_event(): void
    {
        [$owner, $partner] = $this->makeCouple();

        $this->actingAs($owner)->post(route('savings.store'), [
            'title' => 'Jalan Pagi Braga',
            'category' => 'date',
            'activity_date' => '2027-01-10',
        ])->assertRedirect();

        $goal = SavingsGoal::query()->firstOrFail();
        $event = Event::query()->firstOrFail();
        $this->assertSame(0, $event->lock_version);

        // Pasangan mengubah judul dan tanggal kegiatan target
        $this->actingAs($partner)->patch(route('savings.update', $goal), [
            'title' => 'Jalan Sore Braga & Asia Afrika',
            'category' => 'date',
            'activity_date' => '2027-01-17',
            'lock_version' => $goal->lock_version,
        ])->assertRedirect();

        $event->refresh();
        $this->assertSame(1, Event::query()->count());
        $this->assertSame('Jalan Sore Braga & Asia Afrika', $event->title);
        $this->assertSame('2027-01-17', $event->date->format('Y-m-d'));
        $this->assertSame($partner->id, $event->updated_by);
        $this->assertSame(1, $event->lock_version);

        // Mengosongkan tanggal kegiatan menghapus agenda tertaut
        $goal->refresh();
        $this->actingAs($owner)->patch(route('savings.update', $goal), [
            'title' => 'Jalan Sore Braga & Asia Afrika',
            'category' => 'date',
            'activity_date' => '',
            'lock_version' => $goal->lock_version,
        ])->assertRedirect();

        $this->assertSame(0, Event::query()->count());
    }

    public function test_linked_event_rejects_manipulated_title_or_date_and_unshare_but_allows_time_and_notes_updates(): void
    {
        [$owner, $partner] = $this->makeCouple();

        $this->actingAs($owner)->post(route('savings.store'), [
            'title' => 'Belajar Bareng Perpus',
            'category' => 'study',
            'activity_date' => '2027-02-01',
        ])->assertRedirect();

        $event = Event::query()->firstOrFail();

        // 1. Manipulasi judul & tanggal ditolak di server
        $this->actingAs($owner)
            ->patch(route('events.update', $event), [
                'title' => 'Judul Bajakan',
                'date' => '2027-03-09',
                'lock_version' => $event->lock_version,
            ])
            ->assertSessionHasErrors(['title', 'date']);

        $event->refresh();
        $this->assertSame('Belajar Bareng Perpus', $event->title);
        $this->assertSame('2027-02-01', $event->date->format('Y-m-d'));

        // 2. Endpoint unshare ditolak (403) untuk agenda tertaut Celengan
        $this->actingAs($owner)
            ->post(route('events.unshare', $event), ['lock_version' => $event->lock_version])
            ->assertForbidden();

        // 3. Mengubah jam & catatan dari form browser (kolom title & date disabled sehingga tidak terkirim) berhasil
        $this->actingAs($partner)
            ->patch(route('events.update', $event), [
                'start_time' => '09:30',
                'end_time' => '13:00',
                'notes' => 'Dari Celengan · Bawa laptop dan tumbler',
                'lock_version' => $event->lock_version,
            ])
            ->assertRedirect(route('schedules.index', ['tab' => 'agenda']));

        $event->refresh();
        $this->assertSame('Belajar Bareng Perpus', $event->title);
        $this->assertSame('2027-02-01', $event->date->format('Y-m-d'));
        $this->assertSame('09:30', substr((string) $event->start_time, 0, 5));
        $this->assertSame('13:00', substr((string) $event->end_time, 0, 5));
        $this->assertSame('Dari Celengan · Bawa laptop dan tumbler', $event->notes);
        $this->assertTrue($event->is_shared);
        $this->assertFalse($event->is_private);
    }

    public function test_manual_event_deletion_keeps_goal_intact_and_create_agenda_button_recreates_without_duplicates(): void
    {
        [$owner, $partner] = $this->makeCouple();

        $this->actingAs($owner)->post(route('savings.store'), [
            'title' => 'Piknik Kebun Raya',
            'category' => 'trip',
            'activity_date' => '2027-02-20',
        ])->assertRedirect();

        $goal = SavingsGoal::query()->firstOrFail();
        $event = Event::query()->firstOrFail();

        // Hapus agenda dari halaman agenda -> target tetap utuh
        $this->actingAs($partner)
            ->delete(route('events.destroy', $event))
            ->assertRedirect(route('schedules.index', ['tab' => 'agenda']));

        $this->assertSame(0, Event::query()->count());
        $this->assertNotSoftDeleted('savings_goals', ['id' => $goal->id]);

        // Halaman detail target menampilkan "Agenda terkait belum ada." + tombol "Buat agenda"
        $this->actingAs($owner)
            ->get(route('savings.show', $goal))
            ->assertOk()
            ->assertSee('Agenda terkait belum ada.')
            ->assertSee('Buat agenda');

        // Klik "Buat agenda" (bahkan dua kali berturut-turut) -> membuat ulang tepat 1 agenda tanpa duplikat
        $this->actingAs($owner)
            ->post(route('savings.sync-agenda', $goal))
            ->assertRedirect(route('savings.show', $goal));

        $this->actingAs($partner)
            ->post(route('savings.sync-agenda', $goal))
            ->assertRedirect(route('savings.show', $goal));

        $this->assertSame(1, Event::query()->where('savings_goal_id', $goal->id)->count());

        $this->actingAs($owner)
            ->get(route('savings.show', $goal))
            ->assertOk()
            ->assertDontSee('Agenda terkait belum ada.')
            ->assertSee('Lihat agenda');
    }

    public function test_deleting_goal_with_and_without_checkbox_restoring_and_archiving_behave_as_specified(): void
    {
        [$owner, $partner] = $this->makeCouple();

        $this->actingAs($owner)->post(route('savings.store'), [
            'title' => 'Konser Musik Indie',
            'category' => 'date',
            'activity_date' => '2027-04-10',
        ])->assertRedirect();

        $goal = SavingsGoal::query()->firstOrFail();

        // 1. Mengarsipkan target TIDAK menghapus agenda
        $this->actingAs($owner)->post(route('savings.archive', $goal))->assertRedirect();
        $this->assertSame(1, Event::query()->where('savings_goal_id', $goal->id)->count());
        $this->actingAs($owner)->post(route('savings.unarchive', $goal))->assertRedirect();

        // 2. Menghapus target DENGAN kotak centang (bawaan = ikut dihapus) menghapus agenda
        $this->actingAs($owner)
            ->delete(route('savings.destroy', $goal), ['delete_linked_event' => '1'])
            ->assertRedirect(route('savings.index'));

        $this->assertSoftDeleted('savings_goals', ['id' => $goal->id]);
        $this->assertSame(0, Event::query()->count());

        // Memulihkan target membuat ulang agenda karena tanggal kegiatan masih ada
        $this->actingAs($owner)
            ->post(route('savings.restore', $goal->id))
            ->assertRedirect(route('savings.show', $goal));

        $this->assertSame(1, Event::query()->where('savings_goal_id', $goal->id)->count());

        // 3. Menghapus target TANPA kotak centang (delete_linked_event = 0) membiarkan agenda tetap ada
        $this->actingAs($partner)
            ->delete(route('savings.destroy', $goal), ['delete_linked_event' => '0'])
            ->assertRedirect(route('savings.index'));

        $this->assertSoftDeleted('savings_goals', ['id' => $goal->id]);
        $this->assertSame(1, Event::query()->count());

        // Memulihkan target setelahnya tetap memiliki tepat 1 agenda (tanpa duplikat)
        $this->actingAs($partner)
            ->post(route('savings.restore', $goal->id))
            ->assertRedirect(route('savings.show', $goal));

        $this->assertSame(1, Event::query()->count());
    }
}
