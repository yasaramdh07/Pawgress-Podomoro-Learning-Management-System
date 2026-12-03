<?php

namespace App\Policies;

use App\Models\StudyNote;
use App\Models\User;

class StudyNotePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, StudyNote $note): bool
    {
        return $note->user_id === $user->id || ! $note->is_private;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, StudyNote $note): bool
    {
        return $note->user_id === $user->id;
    }

    public function delete(User $user, StudyNote $note): bool
    {
        return $note->user_id === $user->id;
    }
}
