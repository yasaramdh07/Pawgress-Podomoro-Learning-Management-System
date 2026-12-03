<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'date',
    'focus_minutes',
    'sessions_completed',
    'tasks_completed',
    'xp',
    'bonus_xp_awarded',
])]
class DailyStat extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'focus_minutes' => 'integer',
            'sessions_completed' => 'integer',
            'tasks_completed' => 'integer',
            'xp' => 'integer',
            'bonus_xp_awarded' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
