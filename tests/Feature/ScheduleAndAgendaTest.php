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

class ScheduleAndAgendaTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_agenda_builder_merges_three_sources_sorts_with_untimed_last_and_detects_overlaps(): void
    {
        // Thursday 2026-12-03 08:00 WIB (01:00 UTC)
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 1, 0, 0, 'UTC'));
        $user = User::factory()->create();

        // Untimed event on today
        Event::factory()->create([
            'user_id' => $user->id,
            'title' => 'Bayar listrik',
            'date' => '2026-12-03',
            'start_time' => null,
            'end_time' => null,
        ]);

        // Routine on Thursday (day_of_week = 4) 09:00 - 11:00
        Schedule::factory()->create([
            'user_id' => $user->id,
            'title' => 'Kuliah jaringan',
            'type' => Schedule::TYPE_CLASS,
            'day_of_week' => 4,
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]);

        // Overlapping event 10:00 - 12:00
        Event::factory()->create([
            'user_id' => $user->id,
            'title' => 'Bimbingan',
            'date' => '2026-12-03',
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]);

        // Back-to-back non-overlapping schedule 12:00 - 13:00
        Schedule::factory()->create([
            'user_id' => $user->id,
            'title' => 'Istirahat siang',
            'type' => Schedule::TYPE_OTHER,
            'day_of_week' => 4,
            'start_time' => '12:00',
            'end_time' => '13:00',
        ]);

        // Task deadline today at 15:00 WIB (08:00 UTC)
        Task::factory()->create([
            'user_id' => $user->id,
            'title' => 'Kumpul tugas',
            'deadline' => Carbon::create(2026, 12, 3, 8, 0, 0, 'UTC'),
        ]);

        $days = app(AgendaBuilder::class)->build($user, days: 3);
        $this->assertCount(3, $days);

        $todayItems = $days[0]['items'];
        $this->assertSame([
            'Kuliah jaringan',
            'Bimbingan',
            'Istirahat siang',
            'Kumpul tugas',
            'Bayar listrik',
        ], array_column($todayItems, 'title'));

        $this->assertTrue($todayItems[0]['is_overlapping']);  // 09:00-11:00 overlaps 10:00-12:00
        $this->assertTrue($todayItems[1]['is_overlapping']);  // 10:00-12:00 overlaps 09:00-11:00
        $this->assertFalse($todayItems[2]['is_overlapping']); // 12:00-13:00 touches 12:00, no overlap
        $this->assertFalse($todayItems[3]['is_overlapping']); // 15:00 deadline
        $this->assertFalse($todayItems[4]['is_overlapping']); // untimed
    }

    public function test_agenda_builder_respects_asia_jakarta_day_boundaries(): void
    {
        // 2026-12-03 18:00 UTC == 2026-12-04 01:00 WIB (Friday, day_of_week = 5)
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 18, 0, 0, 'UTC'));
        $user = User::factory()->create();

        // Task deadline at 2026-12-03 17:30 UTC == 2026-12-04 00:30 WIB (today in Jakarta!)
        Task::factory()->create([
            'user_id' => $user->id,
            'title' => 'Deadline tengah malam WIB',
            'deadline' => Carbon::create(2026, 12, 3, 17, 30, 0, 'UTC'),
        ]);

        // Task deadline at 2026-12-03 16:30 UTC == 2026-12-03 23:30 WIB (yesterday in Jakarta!)
        Task::factory()->create([
            'user_id' => $user->id,
            'title' => 'Deadline kemarin WIB',
            'deadline' => Carbon::create(2026, 12, 3, 16, 30, 0, 'UTC'),
        ]);

        $days = app(AgendaBuilder::class)->build($user, days: 7);

        $this->assertSame('2026-12-04', $days[0]['date']);
        $this->assertSame(['Deadline tengah malam WIB'], array_column($days[0]['items'], 'title'));
        $allTitles = collect($days)->flatMap(fn ($d) => array_column($d['items'], 'title'))->all();
        $this->assertNotContains('Deadline kemarin WIB', $allTitles);
    }

    public function test_privacy_and_partner_toggle_on_schedules_and_agenda(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 2, 0, 0, 'UTC')); // Thu 09:00 WIB
        $owner = User::factory()->owner()->create();
        $partner = User::factory()->create();

        $publicSchedule = Schedule::factory()->create([
            'user_id' => $owner->id,
            'title' => 'Kuliah publik',
            'day_of_week' => 4,
            'is_private' => false,
        ]);

        $privateSchedule = Schedule::factory()->private()->create([
            'user_id' => $owner->id,
            'title' => 'Jadwal rahasia',
            'day_of_week' => 4,
        ]);

        $publicEvent = Event::factory()->create([
            'user_id' => $owner->id,
            'title' => 'Acara publik',
            'date' => '2026-12-03',
            'is_private' => false,
        ]);

        $privateEvent = Event::factory()->private()->create([
            'user_id' => $owner->id,
            'title' => 'Acara rahasia',
            'date' => '2026-12-03',
        ]);

        // Without partner toggle -> partner doesn't see owner's items
        $this->actingAs($partner)
            ->get('/schedules?tab=agenda&days=7&partner=0')
            ->assertOk()
            ->assertDontSee('Kuliah publik')
            ->assertDontSee('Acara publik')
            ->assertDontSee('Jadwal rahasia')
            ->assertDontSee('Acara rahasia');

        // With partner=1 -> partner sees non-private items only
        $this->actingAs($partner)
            ->get('/schedules?tab=agenda&days=7&partner=1')
            ->assertOk()
            ->assertSee('Kuliah publik')
            ->assertSee('Acara publik')
            ->assertDontSee('Jadwal rahasia')
            ->assertDontSee('Acara rahasia');

        // Routine tab with partner=1
        $this->actingAs($partner)
            ->get('/schedules?tab=routine&partner=1')
            ->assertOk()
            ->assertSee('Kuliah publik')
            ->assertDontSee('Jadwal rahasia');

        // Partner cannot edit or delete owner's schedules/events
        $this->actingAs($partner)->get("/schedules/{$publicSchedule->id}/edit")->assertForbidden();
        $this->actingAs($partner)->delete("/schedules/{$privateSchedule->id}")->assertForbidden();
        $this->actingAs($partner)->get("/events/{$publicEvent->id}/edit")->assertForbidden();
        $this->actingAs($partner)->delete("/events/{$privateEvent->id}")->assertForbidden();
    }

    public function test_validation_requires_end_time_after_start_time(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/schedules?tab=routine')
            ->post('/schedules', [
                'title' => 'Jadwal salah jam',
                'type' => Schedule::TYPE_STUDY,
                'day_of_week' => 1,
                'start_time' => '14:00',
                'end_time' => '13:00',
            ])
            ->assertRedirect('/schedules?tab=routine')
            ->assertSessionHasErrors('end_time');

        $this->actingAs($user)
            ->from('/schedules?tab=agenda')
            ->post('/events', [
                'title' => 'Agenda salah jam',
                'date' => '2026-12-03',
                'start_time' => '10:00',
                'end_time' => '10:00',
            ])
            ->assertRedirect('/schedules?tab=agenda')
            ->assertSessionHasErrors('end_time');

        $this->actingAs($user)
            ->from('/schedules?tab=agenda')
            ->post('/events', [
                'title' => 'Agenda tanpa jam mulai',
                'date' => '2026-12-03',
                'start_time' => '',
                'end_time' => '11:00',
            ])
            ->assertRedirect('/schedules?tab=agenda')
            ->assertSessionHasErrors('end_time');
    }

    public function test_dashboard_displays_todays_schedule_from_agenda_builder(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 2, 0, 0, 'UTC')); // Thu 09:00 WIB
        $user = User::factory()->create();

        Schedule::factory()->create([
            'user_id' => $user->id,
            'title' => 'Ngajar YABIKA',
            'type' => Schedule::TYPE_TEACHING,
            'day_of_week' => 4,
            'start_time' => '15:00',
            'end_time' => '17:00',
        ]);

        Event::factory()->create([
            'user_id' => $user->id,
            'title' => 'Rapat sore',
            'date' => '2026-12-03',
            'start_time' => '16:00',
            'end_time' => '17:30',
        ]);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Ngajar YABIKA')
            ->assertSee('Rapat sore')
            ->assertSee('Tumpang tindih');
    }

    public function test_all_agendas_mode_shows_far_future_and_past_events_while_respecting_privacy(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 30, 2, 0, 0, 'UTC')); // Wed 09:00 WIB
        $owner = User::factory()->owner()->create();
        $partner = User::factory()->create();

        // Far-future personal event (+45 days)
        Event::factory()->create([
            'user_id' => $owner->id,
            'title' => 'Sidang Skripsi Februari',
            'date' => '2027-02-13',
            'is_private' => false,
        ]);

        // Far-future shared event (+90 days)
        Event::factory()->shared()->create([
            'user_id' => $partner->id,
            'title' => 'Trip Bandung Berdua',
            'date' => '2027-03-30',
        ]);

        // Partner private far-future event (must NEVER leak!)
        Event::factory()->private()->create([
            'user_id' => $partner->id,
            'title' => 'Kejutan Ulang Tahun Rahasia',
            'date' => '2027-02-20',
        ]);

        // Past event (-10 days)
        Event::factory()->create([
            'user_id' => $owner->id,
            'title' => 'Rapat Akhir Semester Lalu',
            'date' => '2026-12-20',
        ]);

        // 7-day mode hides +45d and +90d events
        $this->actingAs($owner)
            ->get('/schedules?tab=agenda&days=7')
            ->assertOk()
            ->assertDontSee('Sidang Skripsi Februari')
            ->assertDontSee('Trip Bandung Berdua');

        // "Semua" (days=all) shows all upcoming & past visible events, without leaking partner private items
        $this->actingAs($owner)
            ->get('/schedules?tab=agenda&days=all&partner=1')
            ->assertOk()
            ->assertSee('Sidang Skripsi Februari')
            ->assertSee('Trip Bandung Berdua')
            ->assertSee('Rapat Akhir Semester Lalu')
            ->assertSee('Agenda yang sudah lewat (1 tanggal)')
            ->assertDontSee('Kejutan Ulang Tahun Rahasia');

        // Creating a far-future event while on 7-day view redirects automatically to days=all so it stays visible
        $this->actingAs($owner)
            ->post(route('events.store'), [
                'title' => 'Liburan Semester Depan',
                'date' => '2027-06-15',
                'days' => '7',
                'partner' => '0',
            ])
            ->assertRedirect(route('schedules.index', [
                'tab' => 'agenda',
                'days' => 'all',
                'partner' => '0',
            ]));
    }
}
