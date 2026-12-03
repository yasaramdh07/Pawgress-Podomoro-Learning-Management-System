<?php

namespace App\Models;

use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'title',
    'description',
    'deadline',
    'priority',
    'status',
    'is_private',
    'completed_at',
    'xp_awarded_at',
])]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    public const PRIORITY_LOW = 'low';
    public const PRIORITY_MEDIUM = 'medium';
    public const PRIORITY_HIGH = 'high';

    /** @var array<int, string> */
    public const PRIORITIES = [
        self::PRIORITY_LOW,
        self::PRIORITY_MEDIUM,
        self::PRIORITY_HIGH,
    ];

    public const STATUS_TODO = 'todo';
    public const STATUS_DOING = 'doing';
    public const STATUS_DONE = 'done';

    /** @var array<int, string> */
    public const STATUSES = [
        self::STATUS_TODO,
        self::STATUS_DOING,
        self::STATUS_DONE,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'deadline' => 'datetime',
            'is_private' => 'boolean',
            'completed_at' => 'datetime',
            'xp_awarded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope tasks visible to the given user (own tasks + partner's non-private tasks).
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user) {
            $q->where('user_id', $user->getKey())
                ->orWhere('is_private', false);
        });
    }

    public function isDone(): bool
    {
        return $this->status === self::STATUS_DONE;
    }

    /**
     * Determine group key based on Asia/Jakarta calendar date.
     */
    public function deadlineGroup(): string
    {
        if ($this->isDone()) {
            return 'done';
        }

        if ($this->deadline === null) {
            return 'no_deadline';
        }

        $deadlineDate = jkt($this->deadline)->toDateString();
        $todayDate = jkt_today()->toDateString();

        if ($deadlineDate < $todayDate) {
            return 'overdue';
        }

        if ($deadlineDate === $todayDate) {
            return 'today';
        }

        return 'upcoming';
    }

    public function priorityLabel(): string
    {
        return match ($this->priority) {
            self::PRIORITY_HIGH => 'Tinggi',
            self::PRIORITY_LOW => 'Rendah',
            default => 'Sedang',
        };
    }

    public function priorityBadgeVariant(): string
    {
        return match ($this->priority) {
            self::PRIORITY_HIGH => 'urgent',
            self::PRIORITY_LOW => 'info',
            default => 'new',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_DOING => 'Dikerjakan',
            self::STATUS_DONE => 'Selesai',
            default => 'Belum',
        };
    }
}
