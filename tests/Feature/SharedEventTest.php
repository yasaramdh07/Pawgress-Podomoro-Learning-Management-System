<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\User;
use App\Services\AgendaBuilder;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SharedEventTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_partner_can_view_edit_and_delete_shared_event_while_outsider_is_blocked(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 2, 0, 0, 'UTC')); // Thu 09:00 WIB
        $owner = User::factory()->owner()->create();
        $partner = User::factory()->create();
        $outsider = User::factory()->create();

        $shared = Event::factory()->shared()->create([
            'user_id' => $owner->id,
            'title' => 'Belajar Bareng',
            'date' => '2026-12-10',
            'start_time' => '19:00',
            'end_time' => '21:00',
            'lock_version' => 0,
        ]);

        // Outsider cannot see in AgendaBuilder, visibleTo, or edit/update/delete/unshare
        $this->assertFalse(Event::query()->visibleTo($outsider)->whereKey($shared->id)->exists());
        $this->assertEmpty(app(AgendaBuilder::class)->build($outsider, days: 1)[0]['items']);

        $this->actingAs($outsider)->get(route('events.edit', $shared))->assertForbidden();
        $this->actingAs($outsider)->patch(route('events.update', $shared), [
            'title' => 'Disusupi',
            'date' => '2026-12-10',
            'lock_version' => 0,
        ])->assertForbidden();
        $this->actingAs($outsider)->post(route('events.unshare', $shared), ['lock_version' => 0])->assertForbidden();
        $this->actingAs($outsider)->delete(route('events.destroy', $shared))->assertForbidden();

        // Partner can view edit page and update shared event
        $this->actingAs($partner)
            ->get(route('events.edit', $shared))
            ->assertOk()
            ->assertSee('Belajar Bareng')
            ->assertSee('Berdua')
            ->assertDontSee('Jadikan pribadi lagi');

        $this->actingAs($partner)
            ->patch(route('events.update', $shared), [
                'title' => 'Belajar Bareng (Diubah Pasangan)',
                'date' => '2026-12-10',
                'start_time' => '19:30',
                'end_time' => '21:30',
                'notes' => 'Bawa catatan',
                'is_shared' => '1',
                'lock_version' => 0,
            ])
            ->assertRedirect(route('schedules.index', ['tab' => 'agenda']));

        $fresh = $shared->fresh();
        $this->assertSame('Belajar Bareng (Diubah Pasangan)', $fresh->title);
        $this->assertSame(1, $fresh->lock_version);
        $this->assertSame($partner->id, $fresh->updated_by);
        $this->assertTrue($fresh->is_shared);
        $this->assertFalse($fresh->is_private);

        // Partner can also delete shared event
        $this->actingAs($partner)
            ->delete(route('events.destroy', $fresh))
            ->assertRedirect(route('schedules.index', ['tab' => 'agenda']));

        $this->assertDatabaseMissing('events', ['id' => $shared->id]);
    }

    public function test_only_creator_can_unshare_shared_event(): void
    {
        $owner = User::factory()->owner()->create();
        $partner = User::factory()->create();

        $shared = Event::factory()->shared()->create([
            'user_id' => $owner->id,
            'title' => 'Nonton Bareng',
            'date' => '2026-12-10',
            'lock_version' => 0,
        ]);

        // Partner cannot unshare via POST /unshare or PATCH with is_shared=0
        $this->actingAs($partner)
            ->post(route('events.unshare', $shared), ['lock_version' => 0])
            ->assertForbidden();

        $this->actingAs($partner)
            ->patch(route('events.update', $shared), [
                'title' => 'Nonton Bareng',
                'date' => '2026-12-10',
                'is_shared' => '0',
                'lock_version' => 0,
            ])
            ->assertForbidden();

        $this->assertTrue($shared->fresh()->is_shared);

        // Creator CAN unshare
        $this->actingAs($owner)
            ->get(route('events.edit', $shared))
            ->assertOk()
            ->assertSee('Jadikan pribadi lagi');

        $this->actingAs($owner)
            ->post(route('events.unshare', $shared), ['lock_version' => 0])
            ->assertRedirect(route('schedules.index', ['tab' => 'agenda']));

        $unshared = $shared->fresh();
        $this->assertFalse($unshared->is_shared);
        $this->assertSame(1, $unshared->lock_version);
        $this->assertSame($owner->id, $unshared->updated_by);
    }

    public function test_stale_lock_version_returns_409_and_prevents_overwriting(): void
    {
        $owner = User::factory()->owner()->create();
        $partner = User::factory()->create();

        $shared = Event::factory()->shared()->create([
            'user_id' => $owner->id,
            'title' => 'Versi Awal',
            'date' => '2026-12-10',
            'lock_version' => 0,
        ]);

        // Partner updates first (version moves 0 -> 1)
        $this->actingAs($partner)
            ->patch(route('events.update', $shared), [
                'title' => 'Disimpan Pasangan',
                'date' => '2026-12-10',
                'is_shared' => '1',
                'lock_version' => 0,
            ])
            ->assertRedirect();

        // Owner submits stale lock_version = 0 -> gets 409 and record stays untouched
        $this->actingAs($owner)
            ->patch(route('events.update', $shared), [
                'title' => 'Timpa Punya Pasangan',
                'date' => '2026-12-10',
                'is_shared' => '1',
                'lock_version' => 0,
            ])
            ->assertStatus(409)
            ->assertSee('Agenda ini baru diubah pasangan. Muat ulang dulu supaya perubahanmu tidak menimpa.')
            ->assertSee('Muat ulang');

        $fresh = $shared->fresh();
        $this->assertSame('Disimpan Pasangan', $fresh->title);
        $this->assertSame(1, $fresh->lock_version);
        $this->assertSame($partner->id, $fresh->updated_by);

        // JSON stale lock_version also gets 409
        $this->actingAs($owner)
            ->patchJson(route('events.update', $shared), [
                'title' => 'Timpa JSON',
                'date' => '2026-12-10',
                'is_shared' => true,
                'lock_version' => 0,
            ])
            ->assertStatus(409);

        $this->assertSame('Disimpan Pasangan', $shared->fresh()->title);
    }

    public function test_shared_event_always_forces_is_private_false_on_server(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->post(route('events.store'), [
                'title' => 'Agenda Paksa Privat',
                'date' => '2026-12-10',
                'is_shared' => '1',
                'is_private' => '1',
            ])
            ->assertRedirect();

        $event = Event::query()->where('title', 'Agenda Paksa Privat')->firstOrFail();
        $this->assertTrue($event->is_shared);
        $this->assertFalse($event->is_private);

        // Even converting a private event into shared clears is_private
        $private = Event::factory()->private()->create([
            'user_id' => $owner->id,
            'title' => 'Mulanya Privat',
            'date' => '2026-12-11',
            'lock_version' => 0,
        ]);

        $this->actingAs($owner)
            ->get(route('events.edit', $private))
            ->assertOk()
            ->assertSee('Agenda ini tadinya privat. Pasangan akan bisa melihatnya.');

        $this->actingAs($owner)
            ->patch(route('events.update', $private), [
                'title' => 'Mulanya Privat',
                'date' => '2026-12-11',
                'is_shared' => '1',
                'is_private' => '1',
                'lock_version' => 0,
            ])
            ->assertRedirect();

        $this->assertTrue($private->fresh()->is_shared);
        $this->assertFalse($private->fresh()->is_private);
    }

    public function test_conflict_warning_checks_both_users_without_leaking_partner_private_title(): void
    {
        // Thu 2026-12-10 08:00 WIB (01:00 UTC)
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 1, 0, 0, 'UTC'));
        $owner = User::factory()->owner()->create();
        $partner = User::factory()->create();

        // Owner has a routine 09:00-11:00
        Schedule::factory()->create([
            'user_id' => $owner->id,
            'title' => 'Kuliah Jaringan',
            'type' => Schedule::TYPE_CLASS,
            'day_of_week' => 4,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'is_private' => false,
        ]);

        // Partner has a PRIVATE event 10:00-12:00 whose title must NEVER be leaked
        Event::factory()->private()->create([
            'user_id' => $partner->id,
            'title' => 'Beli Kado Rahasia',
            'date' => '2026-12-10',
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]);

        // Partner also has a non-private task deadline at 10:30 WIB (03:30 UTC)
        Task::factory()->create([
            'user_id' => $partner->id,
            'title' => 'Kumpul Makalah',
            'deadline' => Carbon::create(2026, 12, 10, 3, 30, 0, 'UTC'),
            'is_private' => false,
        ]);

        $response = $this->actingAs($owner)
            ->followingRedirects()
            ->post(route('events.store'), [
                'title' => 'Diskusi Proyek',
                'date' => '2026-12-10',
                'start_time' => '09:30',
                'end_time' => '11:30',
                'is_shared' => '1',
                'days' => 7,
                'partner' => '0',
            ]);

        // Non-blocking: event is saved and page shows both public/own conflict + generic private conflict
        $response->assertOk()
            ->assertSee('Diskusi Proyek')
            ->assertSee('Bentrok dengan: Kuliah Jaringan (09:00 - 11:00)')
            ->assertSee('Bentrok dengan: Kumpul Makalah (Deadline 10:30)')
            ->assertSee('Pasangan punya kegiatan di jam ini.')
            ->assertDontSee('Beli Kado Rahasia');

        $this->assertDatabaseHas('events', [
            'title' => 'Diskusi Proyek',
            'is_shared' => true,
        ]);
    }

    public function test_shared_event_appears_once_on_both_accounts_agenda_and_dashboard_with_badge(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 2, 0, 0, 'UTC')); // Thu 09:00 WIB
        $owner = User::factory()->owner()->create();
        $partner = User::factory()->create();

        Event::factory()->shared()->create([
            'user_id' => $owner->id,
            'title' => 'Belajar Bareng Malam',
            'date' => '2026-12-10',
            'start_time' => '20:00',
            'end_time' => '21:00',
        ]);

        $builder = app(AgendaBuilder::class);

        // Neither includePartner=false nor includePartner=true may duplicate the shared event
        foreach ([false, true] as $includePartner) {
            foreach ([$owner, $partner] as $account) {
                $items = $builder->build($account, days: 1, includePartner: $includePartner)[0]['items'];
                $matching = array_values(array_filter($items, fn (array $i) => $i['title'] === 'Belajar Bareng Malam'));
                $this->assertCount(1, $matching);
                $this->assertTrue($matching[0]['is_shared']);
                $this->assertTrue($matching[0]['can_edit']);
                $this->assertCount(2, $matching[0]['shared_avatars']);
            }
        }

        // Both dashboard and /schedules?tab=agenda render it with the "Berdua" badge
        foreach ([$owner, $partner] as $account) {
            $this->actingAs($account)
                ->get(route('home'))
                ->assertOk()
                ->assertSee('Belajar Bareng Malam')
                ->assertSee('Berdua');

            $this->actingAs($account)
                ->get(route('schedules.index', ['tab' => 'agenda', 'days' => 7, 'partner' => 0]))
                ->assertOk()
                ->assertSee('Belajar Bareng Malam')
                ->assertSee('Berdua');
        }
    }
}
