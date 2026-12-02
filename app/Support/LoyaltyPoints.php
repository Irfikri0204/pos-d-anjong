<?php

namespace App\Support;

/**
 * Aturan poin member: 1 poin per kelipatan "points_per_amount" (default Rp 10.000) dari total belanja.
 */
class LoyaltyPoints
{
    public static function for(float $amount): int
    {
        $per = (int) setting('points_per_amount');

        if (! setting('points_enabled') || $per <= 0 || $amount <= 0) {
            return 0;
        }

        return (int) floor($amount / $per);
    }
}
