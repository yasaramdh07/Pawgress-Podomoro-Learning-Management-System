<?php

namespace App\Models;

use Database\Factories\ScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'title',
    'type',
    'day_of_week',
    'start_time',
    'end_time',
    'is_private',
])]
class Schedule extends Model
{
    /** @use HasFactory<ScheduleFactory> */
    use HasFactory;

    public const TYPE_CLASS = 'class';
    public const TYPE_TEACHING = 'teaching';
    public const TYPE_STUDY = 'study';
    public const TYPE_OTHER = 'other';

    /** @var array<int, string> */
    public const TYPES = [
        self::TYPE_CLASS,
        self::TYPE_TEACHING,
        self::TYPE_STUDY,
        self::TYPE_OTHER,
    ];

    /** @var array<int, string> */
    public const DAYS = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'is_private' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user) {
            $q->where('user_id', $user->getKey())
                ->orWhere('is_private', false);
        });
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_CLASS => 'Kuliah',
            self::TYPE_TEACHING => 'Ngajar',
            self::TYPE_STUDY => 'Belajar',
            default => 'Lainnya',
        };
    }

    public function dayLabel(): string
    {
        return self::DAYS[$this->day_of_week] ?? 'Senin';
    }
}
