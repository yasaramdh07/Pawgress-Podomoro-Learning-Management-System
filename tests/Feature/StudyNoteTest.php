<?php

namespace Tests\Feature;

use App\Models\FocusSession;
use App\Models\StudyNote;
use App\Models\User;
use App\Services\StudyNoteService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudyNoteTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_user_can_create_read_update_delete_note_with_escaped_output(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/notes', [
                'subject' => 'Basis Data',
                'material' => 'Normalisasi 3NF',
                'progress_percent' => 75,
                'content' => "Baris satu\n<script>alert('xss')</script>\nBaris tiga",
                'is_private' => '1',
            ])
            ->assertRedirect();

        $note = StudyNote::where('material', 'Normalisasi 3NF')->firstOrFail();
        $this->assertTrue($note->is_private);
        $this->assertSame(75, $note->progress_percent);

        $this->actingAs($user)
            ->get(route('notes.show', $note))
            ->assertOk()
            ->assertSee('Baris satu')
            ->assertDontSee('<script>alert', false)
            ->assertSee('&lt;script&gt;', false);

        $this->actingAs($user)
            ->patch(route('notes.update', $note), [
                'subject' => 'Basis Data',
                'material' => 'Normalisasi BCNF',
                'progress_percent' => 100,
                'content' => 'Sudah paham penuh.',
            ])
            ->assertRedirect(route('notes.show', $note));

        $fresh = $note->fresh();
        $this->assertSame('Normalisasi BCNF', $fresh->material);
        $this->assertSame(100, $fresh->progress_percent);
        $this->assertFalse($fresh->is_private);

        $this->actingAs($user)
            ->delete(route('notes.destroy', $note))
            ->assertRedirect(route('notes.index'));

        $this->assertDatabaseMissing('study_notes', ['id' => $note->id]);
    }

    public function test_private_notes_do_not_leak_and_shared_notes_are_read_only_for_partner(): void
    {
        $owner = User::factory()->owner()->create();
        $partner = User::factory()->create();

        $privateNote = StudyNote::factory()->private()->create([
            'user_id' => $owner->id,
            'subject' => 'Jurnal',
            'material' => 'Catatan pribadi',
            'content' => 'Rahasia banget',
        ]);

        $sharedNote = StudyNote::factory()->create([
            'user_id' => $owner->id,
            'subject' => 'Algoritma',
            'material' => 'Graf BFS',
            'content' => 'Ringkasan graf publik',
            'is_private' => false,
        ]);

        // List page (all & partner)
        $this->actingAs($partner)->get('/notes?filter=all')
            ->assertOk()
            ->assertSee('Graf BFS')
            ->assertDontSee('Catatan pribadi');

        $this->actingAs($partner)->get('/notes?filter=partner')
            ->assertOk()
            ->assertSee('Graf BFS')
            ->assertDontSee('Catatan pribadi');

        // Direct show -> 403 on private, 200 on shared
        $this->actingAs($partner)->get(route('notes.show', $privateNote))->assertForbidden();
        $this->actingAs($partner)->get(route('notes.show', $sharedNote))
            ->assertOk()
            ->assertSee('Ringkasan graf publik')
            ->assertDontSee('Edit');

        // Partner cannot edit, update, or delete shared note
        $this->actingAs($partner)->get(route('notes.edit', $sharedNote))->assertForbidden();
        $this->actingAs($partner)->patch(route('notes.update', $sharedNote), [
            'subject' => 'Algoritma',
            'material' => 'Dibajak',
            'progress_percent' => 10,
            'content' => 'x',
        ])->assertForbidden();
        $this->actingAs($partner)->delete(route('notes.destroy', $sharedNote))->assertForbidden();
    }

    public function test_timer_summary_links_to_note_form_with_session_prefill_and_blocks_other_users_session(): void
    {
        $owner = User::factory()->owner()->create();
        $partner = User::factory()->create();

        $session = FocusSession::factory()->create([
            'user_id' => $owner->id,
            'subject' => 'Kalkulus',
            'status' => FocusSession::STATUS_COMPLETED,
            'actual_focus_sec' => 1500, // 25m
            'ended_at' => now(),
            'xp_earned' => 25,
        ]);

        $this->actingAs($owner)
            ->get(route('timer.index', ['summary' => $session->id]))
            ->assertOk()
            ->assertSee(route('notes.create', ['session_id' => $session->id]), false);

        $this->actingAs($owner)
            ->get(route('notes.create', ['session_id' => $session->id]))
            ->assertOk()
            ->assertSee('value="' . $session->id . '"', false)
            ->assertSee('value="Kalkulus"', false)
            ->assertSee('25 menit');

        $this->actingAs($owner)
            ->post('/notes', [
                'session_id' => $session->id,
                'subject' => 'Kalkulus',
                'material' => 'Integral tentu',
                'progress_percent' => 60,
                'content' => 'Latihan 5 soal.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('study_notes', [
            'user_id' => $owner->id,
            'session_id' => $session->id,
            'subject' => 'Kalkulus',
            'material' => 'Integral tentu',
        ]);

        // Partner cannot prefill or attach owner's session_id
        $this->actingAs($partner)
            ->get(route('notes.create', ['session_id' => $session->id]))
            ->assertForbidden();

        $this->actingAs($partner)
            ->from('/notes/create')
            ->post('/notes', [
                'session_id' => $session->id,
                'subject' => 'Kalkulus',
                'material' => 'Nyolong sesi',
                'progress_percent' => 50,
                'content' => 'test',
            ])
            ->assertRedirect('/notes/create')
            ->assertSessionHasErrors('session_id');
    }

    public function test_progress_percent_must_be_between_0_and_100(): void
    {
        $user = User::factory()->create();

        foreach ([-1, 101] as $invalid) {
            $this->actingAs($user)
                ->from('/notes/create')
                ->post('/notes', [
                    'subject' => 'Fisika',
                    'material' => 'Kinematika',
                    'progress_percent' => $invalid,
                    'content' => 'Catatan',
                ])
                ->assertRedirect('/notes/create')
                ->assertSessionHasErrors('progress_percent');
        }
    }

    public function test_filters_and_subject_summary_aggregate_focus_minutes_and_latest_note(): void
    {
        // 2026-12-03 18:00 UTC == 2026-12-04 01:00 WIB
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 18, 0, 0, 'UTC'));
        $user = User::factory()->create();

        FocusSession::factory()->create([
            'user_id' => $user->id,
            'subject' => 'Algoritma',
            'status' => FocusSession::STATUS_COMPLETED,
            'actual_focus_sec' => 1500, // 25m
        ]);
        FocusSession::factory()->create([
            'user_id' => $user->id,
            'subject' => 'Algoritma',
            'status' => FocusSession::STATUS_STOPPED,
            'actual_focus_sec' => 900, // 15m -> total 40m
        ]);

        StudyNote::factory()->create([
            'user_id' => $user->id,
            'subject' => 'Algoritma',
            'material' => 'Materi lama',
            'created_at' => Carbon::create(2026, 12, 3, 10, 0, 0, 'UTC'), // Dec 3 WIB
        ]);

        $latest = StudyNote::factory()->create([
            'user_id' => $user->id,
            'subject' => 'Algoritma',
            'material' => 'Materi baru WIB',
            'created_at' => Carbon::create(2026, 12, 3, 18, 0, 0, 'UTC'), // Dec 4 WIB
        ]);

        $summaries = app(StudyNoteService::class)->subjectSummaries($user);
        $algoSummary = $summaries->firstWhere('subject', 'Algoritma');

        $this->assertNotNull($algoSummary);
        $this->assertSame(40, $algoSummary['focus_minutes']);
        $this->assertSame($latest->id, $algoSummary['latest_note']->id);

        // Date filter in Jakarta date 2026-12-04 finds only the Dec 4 WIB note
        $this->actingAs($user)
            ->get('/notes?subject=Algoritma&date=2026-12-04')
            ->assertOk()
            ->assertSee('Materi baru WIB')
            ->assertDontSee('Materi lama');
    }
}
