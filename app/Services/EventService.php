<?php

namespace App\Services;

use App\Models\Event;
use App\Models\User;

class EventService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Event
    {
        return Event::create([
            'user_id' => $user->getKey(),
            'title' => trim((string) $data['title']),
            'date' => $data['date'],
            'start_time' => $this->normalizeTime($data['start_time'] ?? null),
            'end_time' => $this->normalizeTime($data['end_time'] ?? null),
            'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                ? trim((string) $data['notes'])
                : null,
            'is_private' => (bool) ($data['is_private'] ?? false),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Event $event, array $data): Event
    {
        $event->update([
            'title' => trim((string) $data['title']),
            'date' => $data['date'],
            'start_time' => $this->normalizeTime($data['start_time'] ?? null),
            'end_time' => $this->normalizeTime($data['end_time'] ?? null),
            'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                ? trim((string) $data['notes'])
                : null,
            'is_private' => (bool) ($data['is_private'] ?? false),
        ]);

        return $event->fresh();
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
