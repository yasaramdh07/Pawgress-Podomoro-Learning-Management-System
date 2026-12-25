<?php

namespace App\Services\Savings;

use App\Models\User;

/**
 * Ruang kerja berdua: dua akun dengan ID terkecil.
 */
class SavingsWorkspace
{
    /**
     * @return array<int, int>
     */
    public function userIds(): array
    {
        return User::query()
            ->orderBy('id')
            ->limit(2)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    public function isMember(?User $user): bool
    {
        return $user !== null && in_array((int) $user->getKey(), $this->userIds(), true);
    }

    public function partnerOf(User $user): ?User
    {
        $partnerId = collect($this->userIds())
            ->first(fn (int $id): bool => $id !== (int) $user->getKey());

        return $partnerId === null ? null : User::query()->find($partnerId);
    }

    /**
     * @return array<int, string> [userId => name]
     */
    public function names(): array
    {
        return User::query()
            ->whereIn('id', $this->userIds())
            ->orderBy('id')
            ->pluck('name', 'id')
            ->mapWithKeys(fn ($name, $id): array => [(int) $id => (string) $name])
            ->all();
    }
}
