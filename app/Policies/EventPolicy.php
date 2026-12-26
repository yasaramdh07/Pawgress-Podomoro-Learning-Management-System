<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Event $event): bool
    {
        if ($event->user_id === $user->id) {
            return true;
        }

        return ($event->is_shared || ! $event->is_private)
            && $this->isParticipant($user, $event);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Event $event): bool
    {
        if ($event->user_id === $user->id) {
            return true;
        }

        return $event->is_shared && $this->isParticipant($user, $event);
    }

    public function delete(User $user, Event $event): bool
    {
        if ($event->user_id === $user->id) {
            return true;
        }

        return $event->is_shared && $this->isParticipant($user, $event);
    }

    public function unshare(User $user, Event $event): bool
    {
        if ($event->isLinkedToSavings()) {
            return false;
        }

        return $event->user_id === $user->id;
    }

    private function isParticipant(User $user, Event $event): bool
    {
        if ($event->user_id === $user->id) {
            return true;
        }

        $workspaceIds = User::query()
            ->orderBy('id')
            ->limit(2)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return in_array((int) $user->id, $workspaceIds, true)
            && in_array((int) $event->user_id, $workspaceIds, true);
    }
}
