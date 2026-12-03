<?php

namespace App\Models;

use Database\Factories\FocusSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'task_id',
    'subject',
    'planned_focus_min',
    'planned_break_min',
    'long_break_min',
    'cycles_target',
    'cycles_done',
    'status',
    'phase',
    'phase_started_at',
    'phase_ends_at',
    'paused_remaining_sec',
    'actual_focus_sec',
    'started_at',
    'ended_at',
    'xp_earned',
])]
class FocusSession extends Model
{
    /** @use HasFactory<FocusSessionFactory> */
    use HasFactory;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_STOPPED = 'stopped';

    /** @var array<int, string> */
    public const STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_COMPLETED,
        self::STATUS_STOPPED,
    ];

    public const PHASE_FOCUS = 'focus';
    public const PHASE_BREAK = 'break';
    public const PHASE_LONG_BREAK = 'long_break';

    /** @var array<int, string> */
    public const PHASES = [
        self::PHASE_FOCUS,
        self::PHASE_BREAK,
        self::PHASE_LONG_BREAK,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'planned_focus_min' => 'integer',
            'planned_break_min' => 'integer',
            'long_break_min' => 'integer',
            'cycles_target' => 'integer',
            'cycles_done' => 'integer',
            'paused_remaining_sec' => 'integer',
            'actual_focus_sec' => 'integer',
            'xp_earned' => 'integer',
            'phase_started_at' => 'datetime',
            'phase_ends_at' => 'datetime',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function studyNotes(): HasMany
    {
        return $this->hasMany(StudyNote::class, 'session_id');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isPaused(): bool
    {
        return $this->isActive() && $this->paused_remaining_sec !== null;
    }

    public function phaseDurationSeconds(): int
    {
        return match ($this->phase) {
            self::PHASE_BREAK => $this->planned_break_min * 60,
            self::PHASE_LONG_BREAK => $this->long_break_min * 60,
            default => $this->planned_focus_min * 60,
        };
    }

    public function actualFocusMinutes(): int
    {
        return (int) floor($this->actual_focus_sec / 60);
    }

    public function phaseLabel(): string
    {
        return match ($this->phase) {
            self::PHASE_BREAK => 'Jeda',
            self::PHASE_LONG_BREAK => 'Jeda panjang',
            default => 'Fokus',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_STOPPED => 'Dihentikan',
            default => 'Aktif',
        };
    }
}
