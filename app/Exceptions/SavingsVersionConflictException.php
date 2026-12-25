<?php

namespace App\Exceptions;

use RuntimeException;

class SavingsVersionConflictException extends RuntimeException
{
    public function __construct(string $message = 'Data ini baru diubah pasangan. Muat ulang dulu supaya perubahanmu tidak menimpa.')
    {
        parent::__construct($message);
    }
}
