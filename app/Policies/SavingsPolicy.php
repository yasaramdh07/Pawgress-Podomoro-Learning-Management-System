<?php

namespace App\Policies;

use App\Models\User;
use App\Services\Savings\SavingsWorkspace;

/**
 * Seluruh data Celengan hanya boleh dilihat dan diubah oleh dua akun aplikasi.
 */
abstract class SavingsPolicy
{
    protected function member(User $user): bool
    {
        return app(SavingsWorkspace::class)->isMember($user);
    }

    public function viewAny(User $user): bool
    {
        return $this->member($user);
    }

    public function view(User $user, mixed $model = null): bool
    {
        return $this->member($user);
    }

    public function create(User $user): bool
    {
        return $this->member($user);
    }

    public function update(User $user, mixed $model = null): bool
    {
        return $this->member($user);
    }

    public function delete(User $user, mixed $model = null): bool
    {
        return $this->member($user);
    }

    public function restore(User $user, mixed $model = null): bool
    {
        return $this->member($user);
    }

    public function forceDelete(User $user, mixed $model = null): bool
    {
        return false;
    }
}
