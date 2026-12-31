<?php

namespace App\Policies;

use App\Models\PushSubscription;
use App\Models\User;

class PushSubscriptionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function view(User $user, PushSubscription $subscription): bool
    {
        return (int) $subscription->user_id === (int) $user->id;
    }

    public function update(User $user, PushSubscription $subscription): bool
    {
        return (int) $subscription->user_id === (int) $user->id;
    }

    public function delete(User $user, PushSubscription $subscription): bool
    {
        return (int) $subscription->user_id === (int) $user->id;
    }
}
