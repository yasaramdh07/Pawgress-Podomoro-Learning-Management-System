<?php

namespace App\Http\Controllers;

use App\Http\Requests\Timer\StartTimerRequest;
use App\Models\FocusSession;
use App\Models\Task;
use App\Services\SubjectService;
use App\Services\TimerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TimerController extends Controller
{
    public function index(Request $request, TimerService $timerService, SubjectService $subjectService): View
    {
        $user = $request->user();
        $activeSession = $timerService->activeFor($user);

        if ($activeSession) {
            $activeSession = $timerService->advance($activeSession);
            if (! $activeSession->isActive()) {
                $summarySession = $activeSession;
                $activeSession = null;
            }
        }

        if (! isset($summarySession) && $request->filled('summary')) {
            $candidate = FocusSession::query()
                ->with('task:id,title')
                ->find($request->integer('summary'));

            if ($candidate && $user->can('view', $candidate) && ! $candidate->isActive()) {
                $summarySession = $candidate;
            }
        }

        $tasks = Task::query()
            ->where('user_id', $user->id)
            ->where('status', '!=', Task::STATUS_DONE)
            ->orderBy('title')
            ->get(['id', 'title']);

        return view('pages.timer.index', [
            'activeSession' => $activeSession,
            'summarySession' => $summarySession ?? null,
            'timerState' => $timerService->statePayload($activeSession),
            'tasks' => $tasks,
            'subjects' => $subjectService->subjectsFor($user),
            'history' => $timerService->recentHistory($user),
        ]);
    }

    public function state(Request $request, TimerService $timerService): JsonResponse
    {
        $session = $timerService->activeFor($request->user());

        if ($session) {
            $session = $timerService->advance($session);
        }

        $payload = $timerService->statePayload($session);
        if ($session && ! $session->isActive()) {
            $payload['summary_url'] = route('timer.index', ['summary' => $session->id]);
        }

        return response()->json($payload);
    }

    public function start(StartTimerRequest $request, TimerService $timerService): JsonResponse|RedirectResponse
    {
        $session = $timerService->start($request->user(), $request->validated());

        if ($request->expectsJson()) {
            return response()->json($timerService->statePayload($session), 201);
        }

        return redirect()->route('timer.index');
    }

    public function pause(Request $request, TimerService $timerService): JsonResponse|RedirectResponse
    {
        $session = $timerService->activeFor($request->user());
        if (! $session) {
            return $this->noActiveSessionResponse($request);
        }

        Gate::authorize('update', $session);
        $updated = $timerService->pause($session);

        if ($request->expectsJson()) {
            return response()->json($timerService->statePayload($updated));
        }

        return redirect()->route('timer.index');
    }

    public function resume(Request $request, TimerService $timerService): JsonResponse|RedirectResponse
    {
        $session = $timerService->activeFor($request->user());
        if (! $session) {
            return $this->noActiveSessionResponse($request);
        }

        Gate::authorize('update', $session);
        $updated = $timerService->resume($session);

        if ($request->expectsJson()) {
            return response()->json($timerService->statePayload($updated));
        }

        return redirect()->route('timer.index');
    }

    public function advance(Request $request, TimerService $timerService): JsonResponse|RedirectResponse
    {
        $session = $timerService->activeFor($request->user());
        if (! $session) {
            return $this->noActiveSessionResponse($request);
        }

        Gate::authorize('update', $session);
        $previousPhase = $session->phase;
        $updated = $timerService->advance($session);

        $payload = $timerService->statePayload($updated);
        $payload['phase_changed'] = $previousPhase !== $updated->phase || ! $updated->isActive();
        if (! $updated->isActive()) {
            $payload['summary_url'] = route('timer.index', ['summary' => $updated->id]);
        }

        if ($request->expectsJson()) {
            return response()->json($payload);
        }

        return $updated->isActive()
            ? redirect()->route('timer.index')
            : redirect()->route('timer.index', ['summary' => $updated->id]);
    }

    public function skip(Request $request, TimerService $timerService): JsonResponse|RedirectResponse
    {
        $session = $timerService->activeFor($request->user());
        if (! $session) {
            return $this->noActiveSessionResponse($request);
        }

        Gate::authorize('update', $session);
        $updated = $timerService->skip($session);

        if ($request->expectsJson()) {
            return response()->json($timerService->statePayload($updated));
        }

        return redirect()->route('timer.index');
    }

    public function stop(Request $request, TimerService $timerService): JsonResponse|RedirectResponse
    {
        $session = $timerService->activeFor($request->user());
        if (! $session) {
            return $this->noActiveSessionResponse($request);
        }

        Gate::authorize('update', $session);
        $stopped = $timerService->stop($session);

        if ($request->expectsJson()) {
            $payload = $timerService->statePayload($stopped);
            $payload['summary_url'] = route('timer.index', ['summary' => $stopped->id]);

            return response()->json($payload);
        }

        return redirect()->route('timer.index', ['summary' => $stopped->id]);
    }

    private function noActiveSessionResponse(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['active' => false, 'server_now' => (int) now()->valueOf()]);
        }

        return redirect()->route('timer.index');
    }
}
