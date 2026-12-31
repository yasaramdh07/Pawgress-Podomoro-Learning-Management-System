<?php

namespace App\Services;

use App\Models\FocusSession;
use App\Models\Message;
use App\Models\Task;
use App\Models\User;
use App\Services\Notifications\PushNotifier;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AlertService
{
    public const MAX_PER_HOUR = 5;
    public const RATE_DECAY_SECONDS = 3600;
    public const MAX_CLAIM_LIMIT = 3;

    public function workspacePartner(User $user): ?User
    {
        if (! $user->exists) {
            return null;
        }

        $workspaceIds = User::query()
            ->orderBy('id')
            ->limit(2)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $userId = (int) $user->getKey();
        if (! in_array($userId, $workspaceIds, true)) {
            return null;
        }

        $partnerId = collect($workspaceIds)->first(fn (int $id) => $id !== $userId);

        return $partnerId ? User::query()->find($partnerId) : null;
    }

    /**
     * Partner's incomplete, non-private tasks eligible to be linked in an "Ingetin" alert.
     *
     * @return Collection<int, Task>
     */
    public function linkableTasksFor(User $sender): Collection
    {
        $partner = $this->workspacePartner($sender);
        if (! $partner) {
            return collect();
        }

        return Task::query()
            ->where('user_id', $partner->getKey())
            ->where('is_private', false)
            ->where('status', '!=', Task::STATUS_DONE)
            ->orderByRaw('CASE WHEN deadline IS NULL THEN 1 ELSE 0 END')
            ->orderBy('deadline')
            ->orderBy('id')
            ->get(['id', 'title', 'deadline']);
    }

    /**
     * Send an encouragement or reminder alert to the partner (max 5/hour per sender).
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function send(User $from, array $data): Message
    {
        $partner = $this->workspacePartner($from);
        if (! $partner) {
            throw ValidationException::withMessages([
                'body' => 'Belum ada akun pasangan untuk dikirimi alert.',
            ]);
        }

        $type = (string) ($data['alert_type'] ?? '');
        if (! in_array($type, Message::ALERT_TYPES, true)) {
            throw ValidationException::withMessages([
                'alert_type' => 'Pilih jenis alert Semangat atau Ingetin.',
            ]);
        }

        $body = trim((string) ($data['body'] ?? ''));
        if ($body === '' || mb_strlen($body) > 200) {
            throw ValidationException::withMessages([
                'body' => 'Pesan alert harus diisi (maksimal 200 karakter).',
            ]);
        }

        $resolvedTaskId = null;
        $rawTaskId = $data['task_id'] ?? null;
        if ($rawTaskId !== null && $rawTaskId !== '') {
            if ($type !== Message::ALERT_REMIND) {
                throw ValidationException::withMessages([
                    'task_id' => 'Tautan tugas hanya tersedia untuk alert jenis Ingetin.',
                ]);
            }

            $task = Task::query()->find((int) $rawTaskId);
            if (
                ! $task
                || (int) $task->user_id !== (int) $partner->getKey()
                || $task->is_private
                || $task->isDone()
            ) {
                throw ValidationException::withMessages([
                    'task_id' => 'Tugas yang ditautkan harus tugas non-privat milik pasangan yang belum selesai.',
                ]);
            }

            $resolvedTaskId = (int) $task->getKey();
        }

        $rateKey = $this->rateLimitKey($from);
        if (RateLimiter::tooManyAttempts($rateKey, self::MAX_PER_HOUR)) {
            throw ValidationException::withMessages([
                'body' => 'Kamu sudah kirim 5 alert dalam sejam. Coba lagi nanti.',
            ]);
        }

        RateLimiter::hit($rateKey, self::RATE_DECAY_SECONDS);

        $alert = Message::create([
            'sender_id' => $from->getKey(),
            'receiver_id' => $partner->getKey(),
            'body' => $body,
            'kind' => Message::KIND_ALERT,
            'alert_type' => $type,
            'task_id' => $resolvedTaskId,
            'shown_at' => null,
            'reply_code' => null,
            'read_at' => null,
        ]);

        app(PushNotifier::class)->dispatchAlertAfterResponse($alert);

        return $alert;
    }

    public function isInFocusPhase(User $user): bool
    {
        if (! $user->exists) {
            return false;
        }

        return FocusSession::query()
            ->where('user_id', $user->getKey())
            ->where('status', FocusSession::STATUS_ACTIVE)
            ->where('phase', FocusSession::PHASE_FOCUS)
            ->exists();
    }

    /**
     * Claim unseen alerts for the receiver (up to $limit newest shown in overlay),
     * marking shown_at on all unclaimed alerts so none ever repeat.
     * Held back completely while the receiver is in an active focus phase.
     *
     * @return array<int, array<string, mixed>>
     */
    public function claimPending(User $to, int $limit = self::MAX_CLAIM_LIMIT): array
    {
        if (! $to->exists || $this->workspacePartner($to) === null) {
            return [];
        }

        if ($this->isInFocusPhase($to)) {
            return [];
        }

        $effectiveLimit = max(1, min(self::MAX_CLAIM_LIMIT, $limit));

        return DB::transaction(function () use ($to, $effectiveLimit): array {
            $unclaimed = Message::query()
                ->alerts()
                ->with([
                    'sender:id,name,username,avatar_path',
                    'task:id,user_id,title,deadline,status,is_private',
                ])
                ->where('receiver_id', $to->getKey())
                ->whereNull('shown_at')
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            if ($unclaimed->isEmpty()) {
                return [];
            }

            $now = now();
            Message::query()
                ->alerts()
                ->whereIn('id', $unclaimed->pluck('id')->all())
                ->whereNull('shown_at')
                ->update(['shown_at' => $now]);

            // Keep at most 3 newest alerts for the overlay (oldest-to-newest display order)
            $selected = $unclaimed->slice(-$effectiveLimit)->values();

            return $selected
                ->map(fn (Message $alert): array => $this->serializeForOverlay($alert, $to))
                ->all();
        });
    }

    /**
     * Record a one-time quick reply for an alert, restricted to the receiver and valid type codes.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function reply(User $receiver, Message $alert, string $replyCode): Message
    {
        if (! $alert->isAlert() || (int) $alert->receiver_id !== (int) $receiver->getKey()) {
            throw new AuthorizationException('Kamu tidak berhak membalas alert ini.');
        }

        $allowed = Message::REPLY_CODES_BY_TYPE[$alert->alert_type ?? ''] ?? [];
        if (! array_key_exists($replyCode, $allowed)) {
            throw ValidationException::withMessages([
                'reply_code' => 'Pilihan balasan tidak valid untuk jenis alert ini.',
            ]);
        }

        $affected = Message::query()
            ->alerts()
            ->whereKey($alert->getKey())
            ->where('receiver_id', $receiver->getKey())
            ->whereNull('reply_code')
            ->update([
                'reply_code' => $replyCode,
                'shown_at' => $alert->shown_at ?? now(),
                'read_at' => null,
                'updated_at' => now(),
            ]);

        if ($affected === 0) {
            throw ValidationException::withMessages([
                'reply_code' => 'Alert ini sudah pernah dibalas.',
            ]);
        }

        return $alert->fresh(['sender', 'receiver', 'task']);
    }

    /**
     * Load alert history for the Diterima or Terkirim tabs.
     *
     * @return Collection<int, Message>
     */
    public function historyFor(User $user, string $tab = 'received'): Collection
    {
        $query = Message::query()
            ->alerts()
            ->with([
                'sender:id,name,username,avatar_path',
                'receiver:id,name,username,avatar_path',
                'task:id,user_id,title,deadline,status,is_private',
            ]);

        if ($tab === 'sent') {
            $items = $query
                ->where('sender_id', $user->getKey())
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(50)
                ->get();

            // Clear unseen-reply bell dot once the sender opens the Terkirim history tab
            Message::query()
                ->alerts()
                ->where('sender_id', $user->getKey())
                ->whereNotNull('reply_code')
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            return $items;
        }

        return $query
            ->where('receiver_id', $user->getKey())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get();
    }

    public function hasUnseenReplies(User $sender): bool
    {
        if (! $sender->exists) {
            return false;
        }

        return Message::query()
            ->alerts()
            ->where('sender_id', $sender->getKey())
            ->whereNotNull('reply_code')
            ->whereNull('read_at')
            ->exists();
    }

    public function rateLimitKey(User $sender): string
    {
        return 'alerts:send:' . $sender->getKey();
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeForOverlay(Message $alert, User $receiver): array
    {
        $type = $alert->alert_type === Message::ALERT_REMIND
            ? Message::ALERT_REMIND
            : Message::ALERT_ENCOURAGE;

        $replies = [];
        foreach (Message::REPLY_CODES_BY_TYPE[$type] as $code => $label) {
            $replies[] = [
                'code' => $code,
                'label' => $label,
            ];
        }

        $taskData = null;
        $task = $alert->task;
        if (
            $task
            && ! $task->is_private
            && (int) $task->user_id === (int) $receiver->getKey()
        ) {
            $taskData = [
                'id' => $task->id,
                'title' => $task->title,
                'deadline_label' => $task->deadline
                    ? jkt($task->deadline)->locale('id')->translatedFormat('j M Y, H:i') . ' WIB'
                    : null,
                'url' => route('tasks.show', $task),
            ];
        }

        return [
            'id' => $alert->id,
            'alert_type' => $type,
            'sender_name' => $alert->sender?->name ?? 'Pasangan',
            'sender_avatar' => $alert->sender?->avatarUrl() ?? '/assets/brand/logo-icon.svg',
            'body' => $alert->body,
            'reply_url' => route('alerts.reply', $alert),
            'quick_replies' => $replies,
            'task' => $taskData,
        ];
    }
}
