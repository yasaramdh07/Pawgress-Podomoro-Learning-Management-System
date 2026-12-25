<?php

namespace App\Rules;

use App\Support\Money;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class Rupiah implements ValidationRule
{
    public function __construct(private readonly int $min = 0) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return;
        }

        $amount = Money::parse($value);

        if ($amount === null) {
            $fail('Nominal harus berupa angka rupiah bulat, maksimal Rp' . Money::plain(Money::MAX) . '.');

            return;
        }

        if ($amount < $this->min) {
            $fail('Nominal minimal Rp' . Money::plain($this->min) . '.');
        }
    }
}
