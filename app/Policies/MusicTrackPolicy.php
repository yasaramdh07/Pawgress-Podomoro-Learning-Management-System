<?php

namespace App\Policies;

use App\Models\MusicTrack;
use App\Models\User;

class MusicTrackPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function view(User $user, MusicTrack $track): bool
    {
        return $track->user_id === $user->id;
    }

    public function update(User $user, MusicTrack $track): bool
    {
        return $track->user_id === $user->id;
    }

    public function delete(User $user, MusicTrack $track): bool
    {
        return $track->user_id === $user->id;
    }
}
