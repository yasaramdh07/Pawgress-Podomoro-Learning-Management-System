<?php

namespace App\Models;

use Database\Factories\MessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'sender_id',
    'receiver_id',
    'body',
    'read_at',
])]
class Message extends Model
{
    /** @use HasFactory<MessageFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    public function scopeBetweenUsers(Builder $query, User $a, User $b): Builder
    {
        return $query->where(function (Builder $q) use ($a, $b) {
            $q->where(function (Builder $pair) use ($a, $b) {
                $pair->where('sender_id', $a->getKey())
                    ->where('receiver_id', $b->getKey());
            })->orWhere(function (Builder $pair) use ($a, $b) {
                $pair->where('sender_id', $b->getKey())
                    ->where('receiver_id', $a->getKey());
            });
        });
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }
}
