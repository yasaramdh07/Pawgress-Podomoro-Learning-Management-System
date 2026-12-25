<?php

namespace App\Support;

/**
 * Satu-satunya tempat parsing dan format nominal rupiah.
 * Semua nominal adalah bilangan bulat rupiah (tanpa float/desimal).
 */
final class Money
{
    public const MAX = 9_999_999_999;

    /**
     * Ubah isian pengguna ("1.250.000", "Rp1.250.000", 1250000) menjadi bilangan bulat rupiah.
     * Mengembalikan null bila kosong, tidak valid, negatif, berdesimal, atau melewati batas.
     */
    public static function parse(mixed $value): ?int
    {
        if ($value === null || is_bool($value) || is_float($value) || is_array($value)) {
            return null;
        }

        if (is_int($value)) {
            return self::withinLimit($value) ? $value : null;
        }

        $text = trim((string) $value);
        $text = preg_replace('/^Rp\.?\s*/i', '', $text) ?? $text;
        $text = trim($text);

        if ($text === '') {
            return null;
        }

        if (preg_match('/^\d+$/', $text) === 1) {
            // semua digit
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $text) === 1) {
            $text = str_replace('.', '', $text);
        } else {
            return null;
        }

        $digits = ltrim($text, '0');
        if ($digits === '') {
            return 0;
        }

        if (strlen($digits) > 10) {
            return null;
        }

        $number = (int) $digits;

        return self::withinLimit($number) ? $number : null;
    }

    public static function withinLimit(int $amount): bool
    {
        return $amount >= 0 && $amount <= self::MAX;
    }

    /**
     * "Rp1.250.000"
     */
    public static function format(?int $amount): string
    {
        return 'Rp' . self::plain($amount);
    }

    /**
     * "1.250.000" (tanpa awalan Rp)
     */
    public static function plain(?int $amount): string
    {
        return number_format(max(0, (int) ($amount ?? 0)), 0, ',', '.');
    }

    /**
     * Ringkas untuk label sempit: "Rp900rb", "Rp1,5jt", "Rp2,5mi".
     */
    public static function compact(?int $amount): string
    {
        $amount = max(0, (int) ($amount ?? 0));

        if ($amount >= 1_000_000_000) {
            return 'Rp' . self::trimDecimal($amount / 1_000_000_000) . 'mi';
        }

        if ($amount >= 1_000_000) {
            return 'Rp' . self::trimDecimal($amount / 1_000_000) . 'jt';
        }

        if ($amount >= 1_000) {
            return 'Rp' . self::trimDecimal($amount / 1_000) . 'rb';
        }

        return 'Rp' . $amount;
    }

    private static function trimDecimal(float $number): string
    {
        $rounded = round($number, 1);
        $text = number_format($rounded, 1, ',', '');

        return str_ends_with($text, ',0') ? substr($text, 0, -2) : $text;
    }
}
