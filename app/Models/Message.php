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
    'kind',
    'alert_type',
    'task_id',
    'shown_at',
    'reply_code',
])]
class Message extends Model
{
    /** @use HasFactory<MessageFactory> */
    use HasFactory, SoftDeletes;

    public const KIND_MESSAGE = 'message';
    public const KIND_ALERT = 'alert';

    public const ALERT_ENCOURAGE = 'encourage';
    public const ALERT_REMIND = 'remind';

    /** @var array<int, string> */
    public const ALERT_TYPES = [
        self::ALERT_ENCOURAGE,
        self::ALERT_REMIND,
    ];

    /** @var array<string, array<string, string>> */
    public const REPLY_CODES_BY_TYPE = [
        self::ALERT_ENCOURAGE => [
            'thanks' => 'Makasih!',
            'cheer' => 'Semangat juga!',
        ],
        self::ALERT_REMIND => [
            'ok' => 'Siap!',
            'later' => 'Nanti ya',
        ],
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'shown_at' => 'datetime',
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

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function scopeRegularMessages(Builder $query): Builder
    {
        return $query->where('kind', self::KIND_MESSAGE);
    }

    public function scopeAlerts(Builder $query): Builder
    {
        return $query->where('kind', self::KIND_ALERT);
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

    public function isAlert(): bool
    {
        return $this->kind === self::KIND_ALERT;
    }

    public function alertTypeLabel(): string
    {
        return $this->alert_type === self::ALERT_REMIND ? 'Ingetin' : 'Semangat';
    }

    public function replyLabel(): ?string
    {
        if (! $this->reply_code || ! $this->alert_type) {
            return null;
        }

        return self::REPLY_CODES_BY_TYPE[$this->alert_type][$this->reply_code] ?? $this->reply_code;
    }

    public function alertStatusLabel(): string
    {
        if ($this->reply_code !== null) {
            $replyText = $this->replyLabel();

            return $replyText ? "Dibalas: {$replyText}" : 'Dibalas';
        }

        return $this->shown_at !== null ? 'Dilihat' : 'Terkirim';
    }
}
