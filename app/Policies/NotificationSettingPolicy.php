<?php

namespace App\Policies;

use App\Models\NotificationSetting;
use App\Models\User;

class NotificationSettingPolicy
{
    public function view(User $user, NotificationSetting $setting): bool
    {
        return (int) $setting->user_id === (int) $user->id;
    }

    public function update(User $user, NotificationSetting $setting): bool
    {
        return (int) $setting->user_id === (int) $user->id;
    }
}
