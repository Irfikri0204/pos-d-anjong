<?php

namespace App\Enums;

enum DiscountType: string
{
    case Nominal = 'nominal';
    case Percent = 'percent';

    public function label(): string
    {
        return match ($this) {
            self::Nominal => 'Rp',
            self::Percent => '%',
        };
    }

    /**
     * Hitung nominal diskon dari sebuah dasar (tidak pernah melebihi dasar).
     */
    public function amount(float $base, float $value): float
    {
        $value = max(0, $value);

        $amount = match ($this) {
            self::Nominal => $value,
            self::Percent => $base * min($value, 100) / 100,
        };

        return round(min($amount, $base), 2);
    }
}
