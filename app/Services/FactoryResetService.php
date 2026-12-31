<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Throwable;

class FactoryResetService
{
    public const MAX_ATTEMPTS = 5;
    public const DECAY_SECONDS = 900; // 15 minutes

    /**
     * Activity tables cleared during factory reset (user accounts & avatars remain intact).
     * Future activity tables (e.g. gemini_messages, music_tracks) can be appended here.
     *
     * @var array<int, string>
     */
    public const ACTIVITY_TABLES = [
        'study_note_versions',
        'study_notes',
        'focus_sessions',
        'tasks',
        'schedules',
        'events',
        'messages',
        'gemini_messages',
        'music_tracks',
        'game_scores',
        'savings_activity_logs',
        'savings_contributions',
        'savings_item_shares',
        'savings_items',
        'savings_goals',
        'notification_logs',
        'daily_stats',
        'streaks',
    ];

    public function __construct(
        private readonly BackupService $backupService,
    ) {}

    /**
     * Verify owner credentials + PIN with rate limiting, create backup, and clear activity tables.
     *
     * @throws ValidationException
     */
    public function execute(User $owner, string $pin, string $password, string $confirmation): string
    {
        $rateKey = $this->rateLimitKey($owner);

        if (RateLimiter::tooManyAttempts($rateKey, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'pin' => 'Terlalu banyak percobaan. Coba lagi dalam 15 menit.',
            ]);
        }

        $pinHash = (string) config('pawgress.factory_reset_pin_hash');
        if ($pinHash === '') {
            throw ValidationException::withMessages([
                'pin' => 'FACTORY_RESET_PIN_HASH belum diatur di .env server.',
            ]);
        }

        if (! Hash::check($pin, $pinHash)) {
            $this->recordFailedAttempt($rateKey);

            throw ValidationException::withMessages([
                'pin' => $this->failureMessage($rateKey, 'PIN factory reset salah.'),
            ]);
        }

        if (! Hash::check($password, $owner->password)) {
            $this->recordFailedAttempt($rateKey);

            throw ValidationException::withMessages([
                'password' => $this->failureMessage($rateKey, 'Password akun tidak sesuai.'),
            ]);
        }

        if (trim($confirmation) !== 'RESET') {
            $this->recordFailedAttempt($rateKey);

            throw ValidationException::withMessages([
                'confirmation' => $this->failureMessage($rateKey, 'Ketik kata RESET dengan huruf kapital.'),
            ]);
        }

        RateLimiter::clear($rateKey);

        try {
            $backupPath = $this->backupService->createBackup();
        } catch (Throwable $exception) {
            Log::error('Factory reset dibatalkan karena backup gagal.', [
                'user_id' => $owner->id,
                'error' => $exception->getMessage(),
            ]);

            throw ValidationException::withMessages([
                'pin' => 'Backup gagal dibuat sehingga factory reset dibatalkan.',
            ]);
        }

        DB::transaction(function (): void {
            foreach (self::ACTIVITY_TABLES as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->delete();
                }
            }
        });

        Log::warning('Factory reset berhasil dijalankan oleh owner.', [
            'user_id' => $owner->id,
            'username' => $owner->username,
            'backup_file' => basename($backupPath),
        ]);

        return $backupPath;
    }

    public function rateLimitKey(User $owner): string
    {
        return 'factory-reset:' . $owner->getKey();
    }

    private function recordFailedAttempt(string $rateKey): void
    {
        RateLimiter::hit($rateKey, self::DECAY_SECONDS);
    }

    private function failureMessage(string $rateKey, string $default): string
    {
        if (RateLimiter::tooManyAttempts($rateKey, self::MAX_ATTEMPTS)) {
            return 'Terlalu banyak percobaan. Coba lagi dalam 15 menit.';
        }

        return $default;
    }
}
