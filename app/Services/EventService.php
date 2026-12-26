<?php

namespace App\Services;

use App\Exceptions\EventVersionConflictException;
use App\Models\Event;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class EventService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Event
    {
        $isShared = (bool) ($data['is_shared'] ?? false);
        $isPrivate = $isShared ? false : (bool) ($data['is_private'] ?? false);

        return Event::create([
            'user_id' => $user->getKey(),
            'title' => trim((string) $data['title']),
            'date' => $data['date'],
            'start_time' => $this->normalizeTime($data['start_time'] ?? null),
            'end_time' => $this->normalizeTime($data['end_time'] ?? null),
            'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                ? trim((string) $data['notes'])
                : null,
            'is_private' => $isPrivate,
            'is_shared' => $isShared,
            'updated_by' => $user->getKey(),
            'lock_version' => 0,
        ]);
    }

    /**
     * Update an event atomically using optimistic locking on lock_version.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     * @throws EventVersionConflictException
     */
    public function update(Event $event, User $actor, array $data): Event
    {
        DB::transaction(function () use ($event, $actor, $data): void {
            $isShared = array_key_exists('is_shared', $data)
                ? (bool) $data['is_shared']
                : (bool) $event->is_shared;

            if ($event->is_shared && ! $isShared && (int) $event->user_id !== (int) $actor->getKey()) {
                throw new AuthorizationException('Hanya pembuat yang dapat menjadikan agenda ini pribadi lagi.');
            }

            if ($event->isLinkedToSavings()) {
                $isShared = true;
                $isPrivate = false;
                $resolvedTitle = (string) $event->title;
                $resolvedDate = $event->date?->format('Y-m-d');
            } else {
                $isPrivate = $isShared ? false : (bool) ($data['is_private'] ?? false);
                $resolvedTitle = trim((string) $data['title']);
                $resolvedDate = $data['date'];
            }

            $expectedVersion = array_key_exists('lock_version', $data)
                ? (int) $data['lock_version']
                : (int) $event->lock_version;

            $affected = Event::query()
                ->whereKey($event->getKey())
                ->where('lock_version', $expectedVersion)
                ->update([
                    'title' => $resolvedTitle,
                    'date' => $resolvedDate,
                    'start_time' => $this->normalizeTime($data['start_time'] ?? null),
                    'end_time' => $this->normalizeTime($data['end_time'] ?? null),
                    'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                        ? trim((string) $data['notes'])
                        : null,
                    'is_private' => $isPrivate,
                    'is_shared' => $isShared,
                    'updated_by' => $actor->getKey(),
                    'lock_version' => DB::raw('lock_version + 1'),
                    'updated_at' => now(),
                ]);

            if ($affected === 0) {
                throw new EventVersionConflictException(
                    'Agenda ini baru diubah pasangan. Muat ulang dulu supaya perubahanmu tidak menimpa.'
                );
            }
        });

        return $event->fresh(['user', 'updatedBy']);
    }

    /**
     * Convert a shared event back into a creator-only private/personal event.
     *
     * @throws AuthorizationException
     * @throws EventVersionConflictException
     */
    public function unshare(Event $event, User $actor, ?int $expectedVersion = null): Event
    {
        DB::transaction(function () use ($event, $actor, $expectedVersion): void {
            if ((int) $event->user_id !== (int) $actor->getKey()) {
                throw new AuthorizationException('Hanya pembuat yang dapat menjadikan agenda ini pribadi lagi.');
            }

            $version = $expectedVersion ?? (int) $event->lock_version;

            $affected = Event::query()
                ->whereKey($event->getKey())
                ->where('lock_version', $version)
                ->update([
                    'is_shared' => false,
                    'updated_by' => $actor->getKey(),
                    'lock_version' => DB::raw('lock_version + 1'),
                    'updated_at' => now(),
                ]);

            if ($affected === 0) {
                throw new EventVersionConflictException(
                    'Agenda ini baru diubah pasangan. Muat ulang dulu supaya perubahanmu tidak menimpa.'
                );
            }
        });

        return $event->fresh(['user', 'updatedBy']);
    }

    public function delete(Event $event): void
    {
        $event->delete();
    }

    private function normalizeTime(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed !== '' ? $trimmed : null;
    }
}
