<?php

namespace App\Http\Controllers;

use App\Http\Requests\Task\StoreTaskRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request, TaskService $taskService): View|JsonResponse
    {
        Gate::authorize('viewAny', Task::class);

        $filter = (string) $request->query('filter', TaskService::FILTER_ALL);
        if (! in_array($filter, TaskService::FILTERS, true)) {
            $filter = TaskService::FILTER_ALL;
        }

        $groups = $taskService->listGrouped($request->user(), $filter);

        if ($request->expectsJson()) {
            $items = collect($groups)
                ->flatten(1)
                ->map(fn (Task $task) => $this->serializeTask($task))
                ->values();

            return response()->json(['tasks' => $items]);
        }

        return view('pages.tasks.index', [
            'groups' => $groups,
            'filter' => $filter,
            'user' => $request->user(),
        ]);
    }

    public function store(StoreTaskRequest $request, TaskService $taskService): RedirectResponse
    {
        Gate::authorize('create', Task::class);

        $data = $request->validated();
        $data['is_private'] = $request->boolean('is_private');

        $taskService->create($request->user(), $data);

        return redirect()
            ->route('tasks.index', ['filter' => $request->input('filter', TaskService::FILTER_ALL)])
            ->with('status', 'Tugas disimpan.');
    }

    public function show(Request $request, Task $task): View|JsonResponse
    {
        Gate::authorize('view', $task);

        if ($request->expectsJson()) {
            return response()->json(['task' => $this->serializeTask($task)]);
        }

        return view('pages.tasks.show', [
            'task' => $task->load('user:id,name,username,avatar_path'),
            'canEdit' => $request->user()->can('update', $task),
        ]);
    }

    public function edit(Task $task): View
    {
        Gate::authorize('update', $task);

        return view('pages.tasks.edit', [
            'task' => $task,
        ]);
    }

    public function update(UpdateTaskRequest $request, Task $task, TaskService $taskService): RedirectResponse
    {
        Gate::authorize('update', $task);

        $data = $request->validated();
        $data['is_private'] = $request->boolean('is_private');

        $taskService->update($task, $data);

        return redirect()
            ->route('tasks.index')
            ->with('status', 'Tugas diperbarui.');
    }

    public function destroy(Task $task, TaskService $taskService): RedirectResponse
    {
        Gate::authorize('delete', $task);

        $taskService->delete($task);

        return redirect()
            ->route('tasks.index')
            ->with('status', 'Tugas dihapus.');
    }

    public function toggle(Request $request, Task $task, TaskService $taskService): JsonResponse|RedirectResponse
    {
        Gate::authorize('toggle', $task);

        $result = $taskService->toggleComplete($task);

        if ($request->expectsJson()) {
            $newLevel = session()->pull('level_up');

            return response()->json([
                'id' => $result['task']->id,
                'status' => $result['task']->status,
                'is_done' => $result['is_done'],
                'first_completion' => $result['first_completion'],
                'group' => $result['group'],
                'toast' => $result['toast'],
                'leveled_up' => $newLevel !== null,
                'new_level' => $newLevel,
            ]);
        }

        return redirect()->back()->with('status', $result['toast']);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeTask(Task $task): array
    {
        return [
            'id' => $task->id,
            'user_id' => $task->user_id,
            'title' => $task->title,
            'description' => $task->description,
            'deadline' => $task->deadline?->toIso8601String(),
            'priority' => $task->priority,
            'status' => $task->status,
            'is_private' => $task->is_private,
            'completed_at' => $task->completed_at?->toIso8601String(),
        ];
    }
}
