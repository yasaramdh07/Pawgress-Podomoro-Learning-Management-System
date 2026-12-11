<?php

namespace App\Services;

use App\Models\GameScore;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class GameScoreService
{
    public const RATE_LIMIT_MAX = 30;

    public const RATE_LIMIT_DECAY_SECONDS = 60;

    public function rateLimitKey(User $user): string
    {
        return 'game-scores:' . $user->getKey();
    }

    /**
     * Save a validated score, enforce 30/min rate limit, and prune older history
     * while always preserving the user's highest score record.
     * Intentionally isolated from StatsService, StreakService, XP, and daily_stats.
     *
     * @return array{score: int, best: int, is_new_record: bool}
     */
    public function record(User $user, string $game, int $score): array
    {
        $rateKey = $this->rateLimitKey($user);

        if (RateLimiter::tooManyAttempts($rateKey, self::RATE_LIMIT_MAX)) {
            $retryAfter = max(1, RateLimiter::availableIn($rateKey));

            throw new TooManyRequestsHttpException(
                $retryAfter,
                'Terlalu banyak kiriman skor. Tunggu sebentar lalu coba lagi.'
            );
        }

        RateLimiter::hit($rateKey, self::RATE_LIMIT_DECAY_SECONDS);

        return DB::transaction(function () use ($user, $game, $score): array {
            $previousBest = $this->bestScoreFor($user, $game);

            GameScore::query()->create([
                'user_id' => $user->id,
                'game' => $game,
                'score' => $score,
                'created_at' => now(),
            ]);

            $this->pruneHistory($user, $game);

            $best = max($previousBest, $score);
            $isNewRecord = $score > $previousBest;

            return [
                'score' => $score,
                'best' => $best,
                'is_new_record' => $isNewRecord,
            ];
        });
    }

    public function pruneHistory(User $user, string $game): void
    {
        $total = GameScore::query()
            ->where('user_id', $user->id)
            ->where('game', $game)
            ->count();

        if ($total <= GameScore::MAX_HISTORY_PER_USER) {
            return;
        }

        $bestId = GameScore::query()
            ->where('user_id', $user->id)
            ->where('game', $game)
            ->orderByDesc('score')
            ->orderByDesc('id')
            ->value('id');

        $keepIds = GameScore::query()
            ->where('user_id', $user->id)
            ->where('game', $game)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(GameScore::MAX_HISTORY_PER_USER)
            ->pluck('id')
            ->all();

        if ($bestId !== null && ! in_array($bestId, $keepIds, true) && count($keepIds) > 0) {
            $keepIds[count($keepIds) - 1] = $bestId;
        }

        GameScore::query()
            ->where('user_id', $user->id)
            ->where('game', $game)
            ->whereNotIn('id', $keepIds)
            ->delete();
    }

    public function bestScoreFor(?User $user, string $game): int
    {
        if (! $user) {
            return 0;
        }

        return (int) (GameScore::query()
            ->where('user_id', $user->id)
            ->where('game', $game)
            ->max('score') ?? 0);
    }

    public function partnerFor(User $user): ?User
    {
        return User::query()
            ->where('id', '!=', $user->id)
            ->orderBy('id')
            ->first();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function hubData(User $user): array
    {
        $partner = $this->partnerFor($user);

        return [
            [
                'slug' => GameScore::GAME_TUMPUK_WABUL,
                'title' => 'Tumpuk Wabul',
                'description' => 'Jatuhkan balok warna-warni tepat waktu untuk menyusun menara setinggi mungkin bersama Wabul.',
                'route' => 'game.tumpuk-wabul',
                'own_best' => $this->bestScoreFor($user, GameScore::GAME_TUMPUK_WABUL),
                'partner_name' => $partner?->name ?? 'Pasangan',
                'partner_best' => $this->bestScoreFor($partner, GameScore::GAME_TUMPUK_WABUL),
            ],
            [
                'slug' => GameScore::GAME_WABUL_RUN,
                'title' => 'Wabul Run',
                'description' => 'Lari tiga jalur bersama Wabul, hindari balok pixel, dan kumpulkan koin.',
                'route' => 'game.wabul-run',
                'own_best' => $this->bestScoreFor($user, GameScore::GAME_WABUL_RUN),
                'partner_name' => $partner?->name ?? 'Pasangan',
                'partner_best' => $this->bestScoreFor($partner, GameScore::GAME_WABUL_RUN),
            ],
        ];
    }
}
