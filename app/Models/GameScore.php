<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameScore extends Model
{
    use HasFactory;

    public const GAME_TUMPUK_WABUL = 'tumpuk-wabul';

    public const GAME_WABUL_RUN = 'wabul-run';

    public const ALLOWED_GAMES = [
        self::GAME_TUMPUK_WABUL,
        self::GAME_WABUL_RUN,
    ];

    public const MIN_SCORE = 0;

    public const MAX_SCORE = 500;

    public const MAX_SCORE_WABUL_RUN = 5000;

    public const MAX_HISTORY_PER_USER = 200;

    public static function maxScoreFor(string $game): int
    {
        return $game === self::GAME_WABUL_RUN
            ? self::MAX_SCORE_WABUL_RUN
            : self::MAX_SCORE;
    }

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'game',
        'score',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
