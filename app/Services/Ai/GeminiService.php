<?php

namespace App\Services\Ai;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GeminiService
{
    public function dailyLimit(): int
    {
        return max(1, (int) config('pawgress.gemini.daily_limit', 25));
    }

    public function dailyCacheKey(User $user): string
    {
        return 'gemini_daily_usage:' . $user->getKey() . ':' . jkt_today()->toDateString();
    }

    public function usedToday(User $user): int
    {
        return (int) Cache::get($this->dailyCacheKey($user), 0);
    }

    public function remainingToday(User $user): int
    {
        return max(0, $this->dailyLimit() - $this->usedToday($user));
    }

    /**
     * @throws GeminiException
     */
    public function assertDailyQuotaAvailable(User $user): void
    {
        $limit = $this->dailyLimit();
        if ($this->usedToday($user) >= $limit) {
            throw GeminiException::quotaExceeded($limit);
        }
    }

    /**
     * Kirim permintaan generateContent ke Gemini REST API dari backend.
     *
     * @param  array<int, array<string, mixed>>  $contents
     * @param  array<string, mixed>  $generationConfig
     *
     * @throws GeminiException
     */
    public function generate(
        User $user,
        array $contents,
        ?string $systemInstruction = null,
        array $generationConfig = [],
    ): string {
        $this->assertDailyQuotaAvailable($user);

        $apiKey = trim((string) config('pawgress.gemini.api_key'));
        $rawModel = trim((string) config('pawgress.gemini.model'));
        $model = preg_replace('#^models/#i', '', $rawModel) ?? '';

        if ($apiKey === '' || $model === '') {
            Log::warning('Permintaan Gemini dibatalkan karena GEMINI_API_KEY atau GEMINI_MODEL belum diatur.', [
                'user_id' => $user->getKey(),
                'has_key' => $apiKey !== '',
                'has_model' => $model !== '',
            ]);

            throw GeminiException::unavailable(
                'Wabul AI belum aktif karena GEMINI_API_KEY atau GEMINI_MODEL belum diatur di .env.'
            );
        }

        $configuredEndpoint = trim((string) config('pawgress.gemini.endpoint'));
        $endpoints = $configuredEndpoint !== ''
            ? [rtrim($configuredEndpoint, '/')]
            : (str_starts_with($apiKey, 'AQ.')
                ? [
                    'https://aiplatform.googleapis.com/v1/publishers/google',
                    'https://generativelanguage.googleapis.com/v1beta',
                ]
                : ['https://generativelanguage.googleapis.com/v1beta']);

        $payload = [
            'contents' => $contents,
            'generationConfig' => array_replace([
                'temperature' => 0.6,
                'maxOutputTokens' => 900,
            ], $generationConfig),
        ];

        if ($systemInstruction !== null && trim($systemInstruction) !== '') {
            $payload['systemInstruction'] = [
                'parts' => [
                    ['text' => $systemInstruction],
                ],
            ];
        }

        $response = null;
        $timeout = (int) config('pawgress.gemini.timeout_seconds', 25);

        foreach ($endpoints as $index => $endpoint) {
            $url = "{$endpoint}/models/" . rawurlencode($model) . ':generateContent';

            try {
                $response = Http::timeout($timeout)
                    ->withHeaders([
                        'x-goog-api-key' => $apiKey,
                        'Accept' => 'application/json',
                    ])
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->asJson()
                    ->post($url, $payload);
            } catch (Throwable $exception) {
                Log::warning('Koneksi ke Gemini API gagal.', [
                    'user_id' => $user->getKey(),
                    'model' => $model,
                    'endpoint' => $endpoint,
                    'error' => $exception->getMessage(),
                ]);

                throw GeminiException::unavailable();
            }

            if ($response->successful()) {
                break;
            }

            $hasNext = $index < count($endpoints) - 1;
            if ($hasNext && in_array($response->status(), [403, 404], true)) {
                continue;
            }

            break;
        }

        if ($response === null || ! $response->successful()) {
            Log::warning('Gemini API mengembalikan status gagal.', [
                'user_id' => $user->getKey(),
                'model' => $model,
                'status' => $response?->status(),
                'detail' => $response ? mb_substr($response->body(), 0, 300) : null,
            ]);

            throw GeminiException::unavailable();
        }

        $parts = data_get($response->json(), 'candidates.0.content.parts', []);
        $text = is_array($parts)
            ? trim(collect($parts)->pluck('text')->filter(fn ($v) => is_string($v))->implode(''))
            : '';

        if ($text === '') {
            Log::warning('Gemini API mengembalikan respons kosong.', [
                'user_id' => $user->getKey(),
                'model' => $model,
            ]);

            throw GeminiException::unavailable(
                'Wabul belum mendapat jawaban yang bisa ditampilkan. Coba ubah pertanyaanmu sedikit ya.'
            );
        }

        $key = $this->dailyCacheKey($user);
        Cache::put($key, $this->usedToday($user) + 1, now()->addHours(48));

        return $text;
    }
}
