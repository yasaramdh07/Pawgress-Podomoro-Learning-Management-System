<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'role', 'content'])]
class GeminiMessage extends Model
{
    public const ROLE_USER = 'user';
    public const ROLE_MODEL = 'model';

    /**
     * Get the user who owns this chat message.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isFromUser(): bool
    {
        return $this->role === self::ROLE_USER;
    }
}
