<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class SavingsGoal extends Model
{
    use SoftDeletes;

    public const CATEGORY_TRIP = 'trip';
    public const CATEGORY_DATE = 'date';
    public const CATEGORY_STUDY = 'study';
    public const CATEGORY_OTHER = 'other';

    public const CATEGORIES = [
        self::CATEGORY_TRIP => 'Jalan-jalan',
        self::CATEGORY_DATE => 'Ngedate',
        self::CATEGORY_STUDY => 'Belajar',
        self::CATEGORY_OTHER => 'Lainnya',
    ];

    public const CATEGORY_ICONS = [
        self::CATEGORY_TRIP => 'map',
        self::CATEGORY_DATE => 'heart',
        self::CATEGORY_STUDY => 'book',
        self::CATEGORY_OTHER => 'piggy',
    ];

    public const STATUS_ACTIVE = 'active';
    public const STATUS_ACHIEVED = 'achieved';
    public const STATUS_ARCHIVED = 'archived';

    public const STATUSES = [
        self::STATUS_ACTIVE => 'Aktif',
        self::STATUS_ACHIEVED => 'Tercapai',
        self::STATUS_ARCHIVED => 'Arsip',
    ];

    protected $fillable = [
        'created_by',
        'title',
        'category',
        'note',
        'activity_date',
        'deadline',
        'manual_target_amount',
        'status',
        'achieved_at',
        'lock_version',
    ];

    protected function casts(): array
    {
        return [
            'activity_date' => 'date:Y-m-d',
            'deadline' => 'date:Y-m-d',
            'manual_target_amount' => 'integer',
            'achieved_at' => 'datetime',
            'lock_version' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SavingsItem::class, 'goal_id')->orderBy('id');
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(SavingsContribution::class, 'goal_id')->orderByDesc('contributed_on')->orderByDesc('id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(SavingsActivityLog::class, 'goal_id')->orderByDesc('created_at')->orderByDesc('id');
    }

    public function linkedEvent(): HasOne
    {
        return $this->hasOne(Event::class, 'savings_goal_id')->orderBy('id');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? self::CATEGORIES[self::CATEGORY_OTHER];
    }

    public function categoryIcon(): string
    {
        return self::CATEGORY_ICONS[$this->category] ?? 'piggy';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? self::STATUSES[self::STATUS_ACTIVE];
    }
}
