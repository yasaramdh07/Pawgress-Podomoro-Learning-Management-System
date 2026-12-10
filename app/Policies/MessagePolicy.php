<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;

class MessagePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Message $message): bool
    {
        return $message->sender_id === $user->id || $message->receiver_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function delete(User $user, Message $message): bool
    {
        return $message->sender_id === $user->id && $message->kind === Message::KIND_MESSAGE;
    }

    public function reply(User $user, Message $message): bool
    {
        return $message->isAlert() && $message->receiver_id === $user->id;
    }
}
