<?php

namespace App\Policies;

use App\Models\FocusSession;
use App\Models\User;

class FocusSessionPolicy
{
    public function view(User $user, FocusSession $session): bool
    {
        return $session->user_id === $user->id;
    }

    public function update(User $user, FocusSession $session): bool
    {
        return $session->user_id === $user->id;
    }
}
