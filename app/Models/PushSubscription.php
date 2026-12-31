<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'endpoint',
    'endpoint_hash',
    'p256dh',
    'auth',
    'content_encoding',
    'user_agent',
    'label',
    'last_used_at',
    'failed_count',
])]
#[Hidden(['p256dh', 'auth'])]
class PushSubscription extends Model
{
    public const ENCODING_AES128GCM = 'aes128gcm';
    public const ENCODING_AESGCM = 'aesgcm';

    public const ALLOWED_ENCODINGS = [
        self::ENCODING_AES128GCM,
        self::ENCODING_AESGCM,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
            'failed_count' => 'integer',
        ];
    }

    public static function hashEndpoint(string $endpoint): string
    {
        return hash('sha256', trim($endpoint));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function deviceIcon(): string
    {
        $haystack = strtolower($this->label . ' ' . (string) $this->user_agent);

        if (str_contains($haystack, 'android') || str_contains($haystack, 'iphone') || str_contains($haystack, 'ipad') || str_contains($haystack, 'ios') || str_contains($haystack, 'mobile')) {
            return 'phone';
        }

        return 'laptop';
    }
}
