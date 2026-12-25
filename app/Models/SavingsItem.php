<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SavingsItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'goal_id',
        'name',
        'estimated_amount',
        'actual_amount',
        'lock_version',
    ];

    protected function casts(): array
    {
        return [
            'estimated_amount' => 'integer',
            'actual_amount' => 'integer',
            'lock_version' => 'integer',
        ];
    }

    public function goal(): BelongsTo
    {
        return $this->belongsTo(SavingsGoal::class, 'goal_id')->withTrashed();
    }

    public function shares(): HasMany
    {
        return $this->hasMany(SavingsItemShare::class, 'item_id')->orderBy('user_id');
    }

    /**
     * @return array<int, int> [userId => percent]
     */
    public function sharesMap(): array
    {
        $map = [];
        foreach ($this->shares as $share) {
            $map[(int) $share->user_id] = (int) $share->percent;
        }

        return $map;
    }
}
