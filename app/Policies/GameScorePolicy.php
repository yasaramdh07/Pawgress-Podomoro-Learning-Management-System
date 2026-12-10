<?php

namespace App\Policies;

use App\Models\GameScore;
use App\Models\User;

class GameScorePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function view(User $user, GameScore $gameScore): bool
    {
        return $gameScore->user_id === $user->id;
    }
}
