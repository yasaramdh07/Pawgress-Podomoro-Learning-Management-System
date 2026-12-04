<?php

namespace App\Services;

use App\Events\FocusSessionFinished;
use App\Models\FocusSession;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TimerService
{
    public function __construct(private readonly SubjectService $subjectService)
    {
    }
    public function activeFor(User $user): ?FocusSession
    {
        return FocusSession::query()
            ->with('task:id,title')
            ->where('user_id', $user->getKey())
            ->where('status', FocusSession::STATUS_ACTIVE)
            ->latest('id')
            ->first();
    }

    /**
     * @return Collection<int, FocusSession>
     */
    public function recentHistory(User $user, int $limit = 10): Collection
    {
        return FocusSession::query()
            ->with('task:id,title')
            ->where('user_id', $user->getKey())
            ->where('status', '!=', FocusSession::STATUS_ACTIVE)
            ->latest('ended_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return array<int, string>
     */
    public function recentSubjects(User $user): array
    {
        return $this->subjectService->subjectsFor($user);
    }

    /**
     * Start a new focus session (only one active session allowed per user).
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function start(User $user, array $data): FocusSession
    {
        return DB::transaction(function () use ($user, $data): FocusSession {
            $hasActive = FocusSession::query()
                ->where('user_id', $user->getKey())
                ->where('status', FocusSession::STATUS_ACTIVE)
                ->lockForUpdate()
                ->exists();

            if ($hasActive) {
                throw ValidationException::withMessages([
                    'timer' => 'Masih ada sesi fokus yang aktif. Selesaikan atau hentikan dulu.',
                ]);
            }

            $taskId = null;
            if (! empty($data['task_id'])) {
                $task = Task::query()->visibleTo($user)->find($data['task_id']);
                $taskId = $task?->id;
            }

            $normalizedSubject = isset($data['subject'])
                ? $this->subjectService->normalize((string) $data['subject'])
                : '';
            $subject = $normalizedSubject !== '' ? $normalizedSubject : null;

            $focusMin = (int) $data['planned_focus_min'];
            $breakMin = (int) $data['planned_break_min'];
            $longBreakMin = (int) ($data['long_break_min'] ?? 15);
            $cyclesTarget = (int) ($data['cycles_target'] ?? 4);
            $now = now();

            $session = FocusSession::create([
                'user_id' => $user->getKey(),
                'task_id' => $taskId,
                'subject' => $subject,
                'planned_focus_min' => $focusMin,
                'planned_break_min' => $breakMin,
                'long_break_min' => $longBreakMin,
                'cycles_target' => $cyclesTarget,
                'cycles_done' => 0,
                'status' => FocusSession::STATUS_ACTIVE,
                'phase' => FocusSession::PHASE_FOCUS,
                'phase_started_at' => $now,
                'phase_ends_at' => $now->copy()->addMinutes($focusMin),
                'paused_remaining_sec' => null,
                'actual_focus_sec' => 0,
                'started_at' => $now,
                'ended_at' => null,
                'xp_earned' => 0,
            ]);

            return $session->load('task:id,title');
        });
    }

    public function pause(FocusSession $session): FocusSession
    {
        return DB::transaction(function () use ($session): FocusSession {
            $locked = FocusSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isActive() || $locked->isPaused()) {
                return $locked->load('task:id,title');
            }

            $now = now();
            $this->bankRunningFocusSeconds($locked, $now);

            $remaining = $locked->phase_ends_at
                ? max(0, $locked->phase_ends_at->getTimestamp() - $now->getTimestamp())
                : 0;

            $locked->paused_remaining_sec = $remaining;
            $locked->phase_started_at = null;
            $locked->phase_ends_at = null;
            $locked->save();

            return $locked->load('task:id,title');
        });
    }

    public function resume(FocusSession $session): FocusSession
    {
        return DB::transaction(function () use ($session): FocusSession {
            $locked = FocusSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isActive() || ! $locked->isPaused()) {
                return $locked->load('task:id,title');
            }

            $now = now();
            $remaining = max(0, (int) $locked->paused_remaining_sec);

            $locked->phase_started_at = $now;
            $locked->phase_ends_at = $now->copy()->addSeconds($remaining);
            $locked->paused_remaining_sec = null;
            $locked->save();

            return $locked->load('task:id,title');
        });
    }

    /**
     * Advance to the next phase if current phase deadline has passed. Idempotent.
     */
    public function advance(FocusSession $session): FocusSession
    {
        return DB::transaction(function () use ($session): FocusSession {
            $locked = FocusSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isActive() || $locked->isPaused() || $locked->phase_ends_at === null) {
                return $locked->load('task:id,title');
            }

            $now = now();
            if ($now->lt($locked->phase_ends_at)) {
                return $locked->load('task:id,title');
            }

            if ($locked->phase === FocusSession::PHASE_FOCUS) {
                // Only credit up to phase_ends_at (never inflate from background overshoot).
                $elapsed = $locked->phase_started_at
                    ? max(0, $locked->phase_ends_at->getTimestamp() - $locked->phase_started_at->getTimestamp())
                    : 0;
                $locked->actual_focus_sec += $elapsed;
                $locked->cycles_done += 1;

                if ($locked->cycles_done >= $locked->cycles_target) {
                    $this->finishSession($locked, FocusSession::STATUS_COMPLETED, $now);

                    return $locked->load('task:id,title');
                }

                $longBreakEvery = max(1, (int) config('pawgress.long_break_every', 4));
                $nextPhase = ($locked->cycles_done % $longBreakEvery === 0)
                    ? FocusSession::PHASE_LONG_BREAK
                    : FocusSession::PHASE_BREAK;
                $breakMin = $nextPhase === FocusSession::PHASE_LONG_BREAK
                    ? $locked->long_break_min
                    : $locked->planned_break_min;

                $locked->phase = $nextPhase;
                $locked->phase_started_at = $now;
                $locked->phase_ends_at = $now->copy()->addMinutes($breakMin);
                $locked->paused_remaining_sec = null;
                $locked->save();

                return $locked->load('task:id,title');
            }

            $locked->phase = FocusSession::PHASE_FOCUS;
            $locked->phase_started_at = $now;
            $locked->phase_ends_at = $now->copy()->addMinutes($locked->planned_focus_min);
            $locked->paused_remaining_sec = null;
            $locked->save();

            return $locked->load('task:id,title');
        });
    }

    public function skip(FocusSession $session): FocusSession
    {
        return DB::transaction(function () use ($session): FocusSession {
            $locked = FocusSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isActive()) {
                return $locked->load('task:id,title');
            }

            $now = now();

            if ($locked->phase === FocusSession::PHASE_FOCUS) {
                if (! $locked->isPaused()) {
                    $this->bankRunningFocusSeconds($locked, $now);
                }

                $locked->phase = FocusSession::PHASE_BREAK;
                $locked->phase_started_at = $now;
                $locked->phase_ends_at = $now->copy()->addMinutes($locked->planned_break_min);
                $locked->paused_remaining_sec = null;
                $locked->save();

                return $locked->load('task:id,title');
            }

            $locked->phase = FocusSession::PHASE_FOCUS;
            $locked->phase_started_at = $now;
            $locked->phase_ends_at = $now->copy()->addMinutes($locked->planned_focus_min);
            $locked->paused_remaining_sec = null;
            $locked->save();

            return $locked->load('task:id,title');
        });
    }

    public function stop(FocusSession $session): FocusSession
    {
        return DB::transaction(function () use ($session): FocusSession {
            $locked = FocusSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isActive()) {
                return $locked->load('task:id,title');
            }

            $now = now();
            if (! $locked->isPaused()) {
                $this->bankRunningFocusSeconds($locked, $now);
            }

            $this->finishSession($locked, FocusSession::STATUS_STOPPED, $now);

            return $locked->load('task:id,title');
        });
    }

    /**
     * Serialize active or finished session state for client countdown sync.
     *
     * @return array<string, mixed>
     */
    public function statePayload(?FocusSession $session): array
    {
        $serverNowMs = (int) now()->valueOf();

        if (! $session || ! $session->isActive()) {
            return [
                'active' => false,
                'session_id' => $session?->id,
                'status' => $session?->status,
                'phase' => $session?->phase,
                'phase_label' => $session?->phaseLabel(),
                'paused' => false,
                'paused_remaining_sec' => null,
                'phase_ends_at' => null,
                'server_now' => $serverNowMs,
                'phase_duration_sec' => null,
                'cycles_done' => $session?->cycles_done ?? 0,
                'cycles_target' => $session?->cycles_target ?? 0,
                'actual_focus_sec' => $session?->actual_focus_sec ?? 0,
                'actual_focus_min' => $session?->actualFocusMinutes() ?? 0,
                'xp_earned' => $session?->xp_earned ?? 0,
                'label' => null,
                'subject' => null,
                'task_title' => null,
            ];
        }

        $label = $session->task?->title ?? $session->subject;

        return [
            'active' => true,
            'session_id' => $session->id,
            'status' => $session->status,
            'phase' => $session->phase,
            'phase_label' => $session->phaseLabel(),
            'paused' => $session->isPaused(),
            'paused_remaining_sec' => $session->paused_remaining_sec,
            'phase_ends_at' => $session->phase_ends_at ? (int) $session->phase_ends_at->valueOf() : null,
            'server_now' => $serverNowMs,
            'phase_duration_sec' => $session->phaseDurationSeconds(),
            'cycles_done' => $session->cycles_done,
            'cycles_target' => $session->cycles_target,
            'actual_focus_sec' => $session->actual_focus_sec,
            'actual_focus_min' => $session->actualFocusMinutes(),
            'xp_earned' => $session->xp_earned,
            'label' => $label,
            'subject' => $session->subject,
            'task_title' => $session->task?->title,
        ];
    }

    private function bankRunningFocusSeconds(FocusSession $session, Carbon $now): void
    {
        if ($session->phase !== FocusSession::PHASE_FOCUS || $session->phase_started_at === null) {
            return;
        }

        $effectiveEnd = ($session->phase_ends_at !== null && $now->gt($session->phase_ends_at))
            ? $session->phase_ends_at
            : $now;

        $elapsed = max(0, $effectiveEnd->getTimestamp() - $session->phase_started_at->getTimestamp());
        $session->actual_focus_sec += $elapsed;
    }

    private function finishSession(FocusSession $session, string $status, Carbon $now): void
    {
        $session->status = $status;
        $session->ended_at = $now;
        $session->phase_started_at = null;
        $session->phase_ends_at = null;
        $session->paused_remaining_sec = null;
        $session->xp_earned = (int) floor($session->actual_focus_sec / 60);
        $session->save();

        FocusSessionFinished::dispatch($session);
    }
}
