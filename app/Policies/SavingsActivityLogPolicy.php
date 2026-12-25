<?php

namespace App\Policies;

class SavingsActivityLogPolicy extends SavingsPolicy
{
    public function create(\App\Models\User $user): bool
    {
        return false;
    }

    public function update(\App\Models\User $user, mixed $model = null): bool
    {
        return false;
    }

    public function delete(\App\Models\User $user, mixed $model = null): bool
    {
        return false;
    }
}
