<?php

namespace App\Services;

use App\Events\TaskCompleted;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class TaskService
{
    public const FILTER_ALL = 'all';
    public const FILTER_MINE = 'mine';
    public const FILTER_PARTNER = 'partner';

    /** @var array<int, string> */
    public const FILTERS = [
        self::FILTER_ALL,
        self::FILTER_MINE,
        self::FILTER_PARTNER,
    ];

    /**
     * Retrieve tasks visible to the user, filtered and grouped by Asia/Jakarta deadline date.
     *
     * @return array<string, Collection<int, Task>>
     */
    public function listGrouped(User $user, string $filter = self::FILTER_ALL): array
    {
        $resolvedFilter = in_array($filter, self::FILTERS, true) ? $filter : self::FILTER_ALL;

        $query = Task::query()->with('user:id,name,username,avatar_path');

        match ($resolvedFilter) {
            self::FILTER_MINE => $query->where('user_id', $user->getKey()),
            self::FILTER_PARTNER => $query
                ->where('user_id', '!=', $user->getKey())
                ->where('is_private', false),
            default => $query->visibleTo($user),
        };

        $tasks = $query->get();

        $groups = [
            'overdue' => collect(),
            'today' => collect(),
            'upcoming' => collect(),
            'no_deadline' => collect(),
            'done' => collect(),
        ];

        foreach ($tasks as $task) {
            $groups[$task->deadlineGroup()]->push($task);
        }

        $priorityOrder = [
            Task::PRIORITY_HIGH => 0,
            Task::PRIORITY_MEDIUM => 1,
            Task::PRIORITY_LOW => 2,
        ];

        foreach (['overdue', 'today', 'upcoming', 'no_deadline'] as $key) {
            $groups[$key] = $groups[$key]->sort(function (Task $a, Task $b) use ($priorityOrder): int {
                $aTime = $a->deadline?->getTimestamp() ?? PHP_INT_MAX;
                $bTime = $b->deadline?->getTimestamp() ?? PHP_INT_MAX;
                if ($aTime !== $bTime) {
                    return $aTime <=> $bTime;
                }

                $aPrio = $priorityOrder[$a->priority] ?? 1;
                $bPrio = $priorityOrder[$b->priority] ?? 1;
                if ($aPrio !== $bPrio) {
                    return $aPrio <=> $bPrio;
                }

                return $b->id <=> $a->id;
            })->values();
        }

        $groups['done'] = $groups['done']->sort(function (Task $a, Task $b): int {
            $aDone = $a->completed_at?->getTimestamp() ?? 0;
            $bDone = $b->completed_at?->getTimestamp() ?? 0;
            if ($aDone !== $bDone) {
                return $bDone <=> $aDone;
            }

            return $b->id <=> $a->id;
        })->values();

        return $groups;
    }

    /**
     * Get the user's own active tasks due today or overdue (Asia/Jakarta) for the dashboard.
     *
     * @return array{count: int, items: array<int, array<string, mixed>>}
     */
    public function tasksTodayForDashboard(User $user, int $limit = 6): array
    {
        $priorityOrder = [
            Task::PRIORITY_HIGH => 0,
            Task::PRIORITY_MEDIUM => 1,
            Task::PRIORITY_LOW => 2,
        ];

        $matching = Task::query()
            ->where('user_id', $user->getKey())
            ->where('status', '!=', Task::STATUS_DONE)
            ->whereNotNull('deadline')
            ->get()
            ->filter(fn (Task $task) => in_array($task->deadlineGroup(), ['overdue', 'today'], true))
            ->sort(function (Task $a, Task $b) use ($priorityOrder): int {
                $aGroup = $a->deadlineGroup() === 'overdue' ? 0 : 1;
                $bGroup = $b->deadlineGroup() === 'overdue' ? 0 : 1;
                if ($aGroup !== $bGroup) {
                    return $aGroup <=> $bGroup;
                }

                $aTime = $a->deadline->getTimestamp();
                $bTime = $b->deadline->getTimestamp();
                if ($aTime !== $bTime) {
                    return $aTime <=> $bTime;
                }

                return ($priorityOrder[$a->priority] ?? 1) <=> ($priorityOrder[$b->priority] ?? 1);
            })
            ->values();

        $items = $matching->take($limit)->map(function (Task $task): array {
            $isOverdue = $task->deadlineGroup() === 'overdue';

            return [
                'id' => $task->id,
                'title' => $task->title,
                'is_overdue' => $isOverdue,
                'is_private' => $task->is_private,
                'deadline_label' => jkt($task->deadline)?->locale('id')->translatedFormat('j M, H:i'),
                'priority_label' => $isOverdue ? 'Lewat' : $task->priorityLabel(),
                'badge_variant' => $isOverdue ? 'urgent' : $task->priorityBadgeVariant(),
                'edit_url' => route('tasks.edit', $task),
            ];
        })->all();

        return [
            'count' => $matching->count(),
            'items' => $items,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Task
    {
        $status = $data['status'] ?? Task::STATUS_TODO;
        $isDone = $status === Task::STATUS_DONE;

        $task = Task::create([
            'user_id' => $user->getKey(),
            'title' => trim((string) $data['title']),
            'description' => isset($data['description']) && trim((string) $data['description']) !== ''
                ? trim((string) $data['description'])
                : null,
            'deadline' => $this->parseJakartaDeadlineToUtc($data['deadline'] ?? null),
            'priority' => $data['priority'] ?? Task::PRIORITY_MEDIUM,
            'status' => $status,
            'is_private' => (bool) ($data['is_private'] ?? false),
            'completed_at' => $isDone ? now() : null,
        ]);

        if ($isDone) {
            TaskCompleted::dispatch($task);
        }

        return $task;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{task: Task, dispatched_completed: bool}
     */
    public function update(Task $task, array $data): array
    {
        $wasDone = $task->isDone();
        $nextStatus = $data['status'] ?? $task->status;
        $becomesDone = $nextStatus === Task::STATUS_DONE;

        $attributes = [
            'title' => trim((string) ($data['title'] ?? $task->title)),
            'description' => array_key_exists('description', $data)
                ? (trim((string) $data['description']) !== '' ? trim((string) $data['description']) : null)
                : $task->description,
            'deadline' => array_key_exists('deadline', $data)
                ? $this->parseJakartaDeadlineToUtc($data['deadline'])
                : $task->deadline,
            'priority' => $data['priority'] ?? $task->priority,
            'status' => $nextStatus,
            'is_private' => array_key_exists('is_private', $data)
                ? (bool) $data['is_private']
                : $task->is_private,
        ];

        $shouldDispatchCompleted = false;

        if (! $wasDone && $becomesDone) {
            $shouldDispatchCompleted = $task->completed_at === null && $task->xp_awarded_at === null;
            $attributes['completed_at'] = now();
        } elseif ($wasDone && ! $becomesDone) {
            // Preserve xp_awarded_at so re-completing never grants duplicate XP.
            $attributes['completed_at'] = null;
        }

        $task->update($attributes);

        if ($shouldDispatchCompleted) {
            TaskCompleted::dispatch($task->fresh());
        }

        return [
            'task' => $task->fresh(),
            'dispatched_completed' => $shouldDispatchCompleted,
        ];
    }

    /**
     * Toggle a task between done and todo.
     *
     * @return array{task: Task, is_done: bool, first_completion: bool, group: string, toast: string}
     */
    public function toggleComplete(Task $task): array
    {
        $targetStatus = $task->isDone() ? Task::STATUS_TODO : Task::STATUS_DONE;

        $result = $this->update($task, ['status' => $targetStatus]);
        $updated = $result['task'];
        $isDone = $updated->isDone();

        $toast = $isDone
            ? ($result['dispatched_completed'] ? 'Tugas selesai! +10 XP' : 'Tugas selesai!')
            : 'Tugas dibuka kembali.';

        return [
            'task' => $updated,
            'is_done' => $isDone,
            'first_completion' => $result['dispatched_completed'],
            'group' => $updated->deadlineGroup(),
            'toast' => $toast,
        ];
    }

    public function delete(Task $task): void
    {
        $task->delete();
    }

    private function parseJakartaDeadlineToUtc(mixed $value): ?Carbon
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        return Carbon::parse((string) $value, 'Asia/Jakarta')->utc();
    }
}
