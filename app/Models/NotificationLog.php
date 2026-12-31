<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'type',
    'dedupe_key',
    'subscription_id',
    'status',
    'error_code',
    'created_at',
])]
class NotificationLog extends Model
{
    public const UPDATED_AT = null;

    public const TYPE_ALERT = 'alert';
    public const TYPE_MESSAGE = 'message';
    public const TYPE_TASK_DEADLINE = 'task_deadline';
    public const TYPE_TIMER = 'timer';
    public const TYPE_AGENDA = 'agenda';
    public const TYPE_TEST = 'test';

    public const STATUS_PENDING = 'pending';
    public const STATUS_SENT = 'sent';
    public const STATUS_FAILED = 'failed';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_SKIPPED_QUIET = 'skipped_quiet';
    public const STATUS_SKIPPED_DISABLED = 'skipped_disabled';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(PushSubscription::class, 'subscription_id');
    }
}
