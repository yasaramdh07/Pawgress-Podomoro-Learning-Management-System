<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavingsItemShare extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'item_id',
        'user_id',
        'percent',
    ];

    protected function casts(): array
    {
        return [
            'percent' => 'integer',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(SavingsItem::class, 'item_id')->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
