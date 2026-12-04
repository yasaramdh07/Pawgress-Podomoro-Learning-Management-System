<?php

namespace Tests\Feature;

use App\Models\FocusSession;
use App\Models\StudyNote;
use App\Models\Task;
use App\Models\User;
use App\Services\StudyNoteService;
use App\Services\SubjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubjectTimerLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_subjects_for_returns_only_own_subjects_normalized_deduped_and_sorted(): void
    {
        $owner = User::factory()->owner()->create();
        $partner = User::factory()->create();

        // Private + public notes from owner, plus unnormalized session duplicates
        StudyNote::factory()->private()->create([
            'user_id' => $owner->id,
            'subject' => '  Struktur   Data ',
        ]);
        StudyNote::factory()->create([
            'user_id' => $owner->id,
            'subject' => 'algoritma',
        ]);
        StudyNote::factory()->create([
            'user_id' => $owner->id,
            'subject' => 'ALGORITMA  ',
        ]);

        // Focus sessions owned by user: duplicate casing (note wins) + unique new session subject
        FocusSession::factory()->create([
            'user_id' => $owner->id,
            'subject' => 'algoritma',
            'status' => FocusSession::STATUS_COMPLETED,
            'actual_focus_sec' => 1500,
        ]);
        FocusSession::factory()->create([
            'user_id' => $owner->id,
            'subject' => '  Basis   Data ',
            'status' => FocusSession::STATUS_STOPPED,
            'actual_focus_sec' => 600,
        ]);

        // Partner notes & sessions must NEVER leak into owner's dropdown
        StudyNote::factory()->create([
            'user_id' => $partner->id,
            'subject' => 'Kimia Organik',
            'is_private' => false,
        ]);
        FocusSession::factory()->create([
            'user_id' => $partner->id,
            'subject' => 'Sejarah Indonesia',
        ]);

        $subjects = app(SubjectService::class)->subjectsFor($owner);

        // Newest note for algoritma key is "ALGORITMA  " -> normalized to "ALGORITMA"
        $this->assertSame([
            'ALGORITMA',
            'Basis Data',
            'Struktur Data',
        ], $subjects);
        $this->assertNotContains('Kimia Organik', $subjects);
        $this->assertNotContains('Sejarah Indonesia', $subjects);
    }

    public function test_timer_dropdown_shows_help_text_when_empty_and_lists_note_subjects_once_created(): void
    {
        $user = User::factory()->create();
        $partner = User::factory()->create();

        // Partner has a public note, but current user still has no subjects
        StudyNote::factory()->create([
            'user_id' => $partner->id,
            'subject' => 'Biologi',
            'is_private' => false,
        ]);

        $this->actingAs($user)
            ->get(route('timer.index'))
            ->assertOk()
            ->assertSee('Tanpa mata pelajaran')
            ->assertSee('Tambah mata pelajaran baru...')
            ->assertSee('Mata pelajaran muncul di sini setelah kamu membuat catatan.')
            ->assertDontSee('Biologi');

        StudyNote::factory()->create([
            'user_id' => $user->id,
            'subject' => 'Algoritma',
        ]);

        $this->actingAs($user)
            ->get(route('timer.index'))
            ->assertOk()
            ->assertSee('Algoritma')
            ->assertDontSee('Mata pelajaran muncul di sini setelah kamu membuat catatan.');
    }

    public function test_starting_timer_with_new_subject_normalizes_validates_escapes_and_prefills_note(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create([
            'user_id' => $user->id,
            'title' => 'Latihan Tree',
        ]);

        // Reject > 60 chars
        $this->actingAs($user)
            ->from('/timer')
            ->post('/timer/start', [
                'planned_focus_min' => 25,
                'planned_break_min' => 5,
                'subject' => SubjectService::NEW_OPTION_VALUE,
                'custom_subject' => str_repeat('a', 61),
            ])
            ->assertRedirect('/timer')
            ->assertSessionHasErrors('subject');

        // Start session using "__new__" with extra whitespace + independent task_id
        $this->actingAs($user)
            ->post('/timer/start', [
                'planned_focus_min' => 25,
                'planned_break_min' => 5,
                'task_id' => $task->id,
                'subject' => SubjectService::NEW_OPTION_VALUE,
                'custom_subject' => '  Pemrograman   Web  ',
            ])
            ->assertRedirect(route('timer.index'));

        $session = FocusSession::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame('Pemrograman Web', $session->subject);
        $this->assertSame($task->id, $session->task_id);

        // JSON state exposes normalized subject alongside task_title
        $this->actingAs($user)
            ->getJson('/timer/state')
            ->assertOk()
            ->assertJson([
                'active' => true,
                'subject' => 'Pemrograman Web',
                'task_title' => 'Latihan Tree',
                'label' => 'Latihan Tree',
            ]);

        // Active timer screen shows locked task and subject chip (start form hidden)
        $this->actingAs($user)
            ->get(route('timer.index'))
            ->assertOk()
            ->assertSee('data-px-active-subject', false)
            ->assertSee('Pemrograman Web')
            ->assertSee('Latihan Tree')
            ->assertDontSee('data-px-timer-start-form', false);

        // Stop session and check summary chip, history chip, and note prefill
        $this->actingAs($user)->post('/timer/stop');

        $this->actingAs($user)
            ->get(route('timer.index', ['summary' => $session->id]))
            ->assertOk()
            ->assertSee('data-px-summary-subject', false)
            ->assertSee('Pemrograman Web')
            ->assertSee('Riwayat Sesi');

        $this->actingAs($user)
            ->get(route('notes.create', ['session_id' => $session->id]))
            ->assertOk()
            ->assertSee('value="Pemrograman Web"', false);

        // XSS payload escaped on timer screen when saved as subject
        $this->actingAs($user)
            ->post('/timer/start', [
                'planned_focus_min' => 25,
                'planned_break_min' => 5,
                'subject' => '<script>alert(1)</script>',
            ])
            ->assertRedirect(route('timer.index'));

        $this->actingAs($user)
            ->get(route('timer.index'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_note_subject_summaries_combine_case_and_whitespace_variations(): void
    {
        $user = User::factory()->create();

        FocusSession::factory()->create([
            'user_id' => $user->id,
            'subject' => 'algoritma',
            'status' => FocusSession::STATUS_COMPLETED,
            'actual_focus_sec' => 1500, // 25m
        ]);
        FocusSession::factory()->create([
            'user_id' => $user->id,
            'subject' => 'ALGORITMA',
            'status' => FocusSession::STATUS_COMPLETED,
            'actual_focus_sec' => 900, // 15m
        ]);
        FocusSession::factory()->create([
            'user_id' => $user->id,
            'subject' => '  Algoritma   ',
            'status' => FocusSession::STATUS_STOPPED,
            'actual_focus_sec' => 600, // 10m -> total 50m
        ]);

        $note = StudyNote::factory()->create([
            'user_id' => $user->id,
            'subject' => 'Algoritma ',
            'material' => 'Dynamic Programming',
        ]);

        $summaries = app(StudyNoteService::class)->subjectSummaries($user);

        $this->assertCount(1, $summaries);
        $this->assertSame('Algoritma', $summaries->first()['subject']);
        $this->assertSame(50, $summaries->first()['focus_minutes']);
        $this->assertSame($note->id, $summaries->first()['latest_note']->id);

        $this->actingAs($user)
            ->get(route('notes.index'))
            ->assertOk()
            ->assertSee('50m fokus')
            ->assertSee('Dynamic Programming');
    }

    public function test_normalize_subjects_command_supports_dry_run_and_is_idempotent(): void
    {
        $user = User::factory()->create();

        $note = StudyNote::factory()->create([
            'user_id' => $user->id,
            'subject' => '  Algoritma   Dasar ',
        ]);
        $session = FocusSession::factory()->create([
            'user_id' => $user->id,
            'subject' => 'algoritma  dasar',
        ]);

        // Dry run prints changes and keeps DB untouched
        $this->artisan('pawgress:normalize-subjects --dry-run')
            ->expectsOutputToContain('Ditemukan 2 perubahan')
            ->expectsOutputToContain('[Dry Run]')
            ->assertExitCode(0);

        $this->assertSame('  Algoritma   Dasar ', $note->fresh()->subject);
        $this->assertSame('algoritma  dasar', $session->fresh()->subject);

        // Actual run unifies both to canonical "Algoritma Dasar"
        $this->artisan('pawgress:normalize-subjects')
            ->expectsOutputToContain('Normalisasi nama mata pelajaran selesai disimpan.')
            ->assertExitCode(0);

        $this->assertSame('Algoritma Dasar', $note->fresh()->subject);
        $this->assertSame('Algoritma Dasar', $session->fresh()->subject);

        // Second run is a no-op
        $this->artisan('pawgress:normalize-subjects')
            ->expectsOutputToContain('Semua nama mata pelajaran sudah rapi.')
            ->assertExitCode(0);
    }
}
