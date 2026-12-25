<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SavingsContribution extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'goal_id',
        'user_id',
        'created_by',
        'amount',
        'contributed_on',
        'note',
        'lock_version',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'contributed_on' => 'date:Y-m-d',
            'lock_version' => 'integer',
        ];
    }

    public function goal(): BelongsTo
    {
        return $this->belongsTo(SavingsGoal::class, 'goal_id')->withTrashed();
    }

    public function contributor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
