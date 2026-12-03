<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public const MAX_ATTEMPTS = 5;
    public const DECAY_SECONDS = 60;

    /**
     * Authenticate a user by username with per-username+IP rate limiting.
     *
     * @throws ValidationException
     */
    public function attemptLogin(string $username, string $password, bool $remember, string $ip): User
    {
        $throttleKey = $this->throttleKey($username, $ip);

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'username' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $authenticated = Auth::attempt([
            'username' => trim($username),
            'password' => $password,
        ], $remember);

        if (! $authenticated) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'username' => 'Username atau password salah.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    /**
     * Update password on first login and clear must_change_password flag.
     */
    public function forceChangePassword(User $user, string $newPassword): void
    {
        $user->update([
            'password' => $newPassword,
            'must_change_password' => false,
        ]);
    }

    public function throttleKey(string $username, string $ip): string
    {
        return Str::transliterate(Str::lower(trim($username)) . '|' . $ip);
    }
}
