<?php

namespace App\Services\Ai;

use RuntimeException;

class GeminiException extends RuntimeException
{
    public static function quotaExceeded(int $limit): self
    {
        return new self("Batas pemakaian Wabul AI hari ini ({$limit} permintaan) sudah tercapai. Coba lagi besok ya!");
    }

    public static function unavailable(
        string $message = 'Wabul belum bisa terhubung ke layanan AI saat ini. Coba lagi sebentar lagi ya.'
    ): self {
        return new self($message);
    }
}
