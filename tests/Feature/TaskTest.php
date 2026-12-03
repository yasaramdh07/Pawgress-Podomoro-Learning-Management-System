<?php

namespace Tests\Feature;

use App\Events\TaskCompleted;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_user_can_create_update_and_delete_task_with_jakarta_deadline(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/tasks', [
                'title' => 'Laporan algoritma',
                'deadline' => '2026-12-04T01:00',
                'priority' => Task::PRIORITY_HIGH,
                'is_private' => '1',
            ])
            ->assertRedirect(route('tasks.index', ['filter' => 'all']));

        $task = Task::where('title', 'Laporan algoritma')->firstOrFail();
        $this->assertSame($user->id, $task->user_id);
        $this->assertTrue($task->is_private);
        $this->assertSame(Task::PRIORITY_HIGH, $task->priority);
        // 2026-12-04 01:00 WIB == 2026-12-03 18:00 UTC
        $this->assertSame('2026-12-03 18:00:00', $task->deadline->utc()->format('Y-m-d H:i:s'));

        $this->actingAs($user)
            ->patch("/tasks/{$task->id}", [
                'title' => 'Laporan algoritma final',
                'description' => 'Bab 1 sampai 3',
                'deadline' => '2026-12-05T10:30',
                'priority' => Task::PRIORITY_LOW,
                'status' => Task::STATUS_DOING,
            ])
            ->assertRedirect(route('tasks.index'));

        $fresh = $task->fresh();
        $this->assertSame('Laporan algoritma final', $fresh->title);
        $this->assertSame('Bab 1 sampai 3', $fresh->description);
        $this->assertFalse($fresh->is_private);
        $this->assertSame(Task::STATUS_DOING, $fresh->status);

        $this->actingAs($user)
            ->delete("/tasks/{$task->id}")
            ->assertRedirect(route('tasks.index'));

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_private_tasks_are_hidden_from_partner_across_list_urls_and_json(): void
    {
        $owner = User::factory()->owner()->create();
        $partner = User::factory()->create();

        $privateTask = Task::factory()->private()->create([
            'user_id' => $owner->id,
            'title' => 'Hadiah rahasia',
        ]);

        $sharedTask = Task::factory()->create([
            'user_id' => $owner->id,
            'title' => 'Belajar bareng',
            'is_private' => false,
        ]);

        // List HTML (all, mine, partner)
        $this->actingAs($partner)->get('/tasks?filter=all')
            ->assertOk()
            ->assertSee('Belajar bareng')
            ->assertDontSee('Hadiah rahasia');

        $this->actingAs($partner)->get('/tasks?filter=partner')
            ->assertOk()
            ->assertSee('Belajar bareng')
            ->assertDontSee('Hadiah rahasia');

        $this->actingAs($partner)->get('/tasks?filter=mine')
            ->assertOk()
            ->assertDontSee('Belajar bareng')
            ->assertDontSee('Hadiah rahasia');

        // JSON list must never leak private tasks
        $this->actingAs($partner)->getJson('/tasks')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Belajar bareng'])
            ->assertJsonMissing(['title' => 'Hadiah rahasia']);

        // Direct URL & JSON show for private task -> 403
        $this->actingAs($partner)->get("/tasks/{$privateTask->id}")->assertForbidden();
        $this->actingAs($partner)->getJson("/tasks/{$privateTask->id}")->assertForbidden();

        // Direct URL show for shared task -> 200
        $this->actingAs($partner)->get("/tasks/{$sharedTask->id}")
            ->assertOk()
            ->assertSee('Belajar bareng');
    }

    public function test_partner_cannot_edit_update_toggle_or_delete_other_users_tasks(): void
    {
        $owner = User::factory()->owner()->create();
        $partner = User::factory()->create();

        $sharedTask = Task::factory()->create([
            'user_id' => $owner->id,
            'title' => 'Tugas publik milik owner',
            'is_private' => false,
        ]);

        $this->actingAs($partner)->get("/tasks/{$sharedTask->id}/edit")->assertForbidden();
        $this->actingAs($partner)->patch("/tasks/{$sharedTask->id}", [
            'title' => 'Dibajak',
            'priority' => Task::PRIORITY_HIGH,
            'status' => Task::STATUS_DONE,
        ])->assertForbidden();
        $this->actingAs($partner)->patchJson("/tasks/{$sharedTask->id}/toggle")->assertForbidden();
        $this->actingAs($partner)->delete("/tasks/{$sharedTask->id}")->assertForbidden();

        $this->assertDatabaseHas('tasks', [
            'id' => $sharedTask->id,
            'title' => 'Tugas publik milik owner',
            'status' => Task::STATUS_TODO,
        ]);
    }

    public function test_deadline_grouping_uses_asia_jakarta_calendar_date(): void
    {
        // 2026-12-03 18:00:00 UTC == 2026-12-04 01:00:00 WIB
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 18, 0, 0, 'UTC'));

        $user = User::factory()->create();

        // 2026-12-03 23:59 WIB -> yesterday in Jakarta -> overdue
        $overdue = Task::factory()->create([
            'user_id' => $user->id,
            'title' => 'Lewat WIB',
            'deadline' => Carbon::create(2026, 12, 3, 16, 59, 0, 'UTC'),
        ]);

        // 2026-12-04 00:30 WIB -> today in Jakarta (even though UTC date is still Dec 3)
        $today = Task::factory()->create([
            'user_id' => $user->id,
            'title' => 'Hari ini WIB',
            'deadline' => Carbon::create(2026, 12, 3, 17, 30, 0, 'UTC'),
        ]);

        // 2026-12-05 00:00 WIB -> upcoming in Jakarta
        $upcoming = Task::factory()->create([
            'user_id' => $user->id,
            'title' => 'Besok WIB',
            'deadline' => Carbon::create(2026, 12, 4, 17, 0, 0, 'UTC'),
        ]);

        $noDeadline = Task::factory()->create([
            'user_id' => $user->id,
            'title' => 'Santai',
            'deadline' => null,
        ]);

        $done = Task::factory()->done()->create([
            'user_id' => $user->id,
            'title' => 'Sudah beres',
        ]);

        $groups = app(TaskService::class)->listGrouped($user, TaskService::FILTER_MINE);

        $this->assertSame([$overdue->id], $groups['overdue']->pluck('id')->all());
        $this->assertSame([$today->id], $groups['today']->pluck('id')->all());
        $this->assertSame([$upcoming->id], $groups['upcoming']->pluck('id')->all());
        $this->assertSame([$noDeadline->id], $groups['no_deadline']->pluck('id')->all());
        $this->assertSame([$done->id], $groups['done']->pluck('id')->all());
    }

    public function test_toggling_completion_sets_completed_at_dispatches_event_and_preserves_xp_awarded_at(): void
    {
        Event::fake([TaskCompleted::class]);

        $user = User::factory()->create();
        $task = Task::factory()->create([
            'user_id' => $user->id,
            'status' => Task::STATUS_TODO,
        ]);

        $this->actingAs($user)
            ->patchJson("/tasks/{$task->id}/toggle")
            ->assertOk()
            ->assertJson([
                'id' => $task->id,
                'status' => Task::STATUS_DONE,
                'is_done' => true,
                'first_completion' => true,
            ]);

        $fresh = $task->fresh();
        $this->assertNotNull($fresh->completed_at);
        Event::assertDispatched(TaskCompleted::class, fn (TaskCompleted $event) => $event->task->id === $task->id);

        // Simulate Task 7 XP award timestamp
        $awardedAt = now()->subMinute();
        $fresh->update(['xp_awarded_at' => $awardedAt]);

        // Unchecking must NOT erase xp_awarded_at
        $this->actingAs($user)
            ->patchJson("/tasks/{$task->id}/toggle")
            ->assertOk()
            ->assertJson([
                'status' => Task::STATUS_TODO,
                'is_done' => false,
                'first_completion' => false,
            ]);

        $reopened = $task->fresh();
        $this->assertNull($reopened->completed_at);
        $this->assertNotNull($reopened->xp_awarded_at);
        $this->assertSame($awardedAt->timestamp, $reopened->xp_awarded_at->timestamp);

        // Re-completing after XP already awarded should not dispatch duplicate TaskCompleted
        $this->actingAs($user)
            ->patchJson("/tasks/{$task->id}/toggle")
            ->assertOk()
            ->assertJson([
                'status' => Task::STATUS_DONE,
                'is_done' => true,
                'first_completion' => false,
            ]);

        Event::assertDispatchedTimes(TaskCompleted::class, 1);
    }

    public function test_dashboard_displays_users_today_and_overdue_tasks_without_leaking_partners(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 6, 0, 0, 'UTC')); // 13:00 WIB

        $owner = User::factory()->owner()->create();
        $partner = User::factory()->create();

        Task::factory()->create([
            'user_id' => $owner->id,
            'title' => 'Baca bab 4',
            'deadline' => Carbon::create(2026, 12, 3, 12, 0, 0, 'UTC'), // 19:00 WIB today
        ]);

        Task::factory()->private()->create([
            'user_id' => $partner->id,
            'title' => 'Tugas rahasia pasangan',
            'deadline' => Carbon::create(2026, 12, 3, 12, 0, 0, 'UTC'),
        ]);

        $this->actingAs($owner)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Baca bab 4')
            ->assertSee('Ada 1 tugas hari ini.')
            ->assertDontSee('Tugas rahasia pasangan');
    }
}
