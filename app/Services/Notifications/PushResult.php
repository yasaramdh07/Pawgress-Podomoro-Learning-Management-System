<?php

namespace App\Services\Notifications;

class PushResult
{
    public function __construct(
        public readonly bool $success,
        public readonly ?int $statusCode = null,
        public readonly bool $expired = false,
        public readonly ?string $errorCode = null,
    ) {}

    public static function sent(int $statusCode = 201): self
    {
        return new self(
            success: true,
            statusCode: $statusCode,
            expired: false,
            errorCode: null,
        );
    }

    public static function expired(int $statusCode = 410): self
    {
        return new self(
            success: false,
            statusCode: $statusCode,
            expired: true,
            errorCode: 'http_' . $statusCode,
        );
    }

    public static function failed(?int $statusCode = null, string $errorCode = 'transport_error'): self
    {
        $expired = in_array($statusCode, [404, 410], true);

        return new self(
            success: false,
            statusCode: $statusCode,
            expired: $expired,
            errorCode: $expired && $statusCode !== null ? 'http_' . $statusCode : $errorCode,
        );
    }
}
