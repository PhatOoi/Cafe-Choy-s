<?php

namespace App\Support;

class LoyaltyPoints
{
    public static function earned(float $total): int
    {
        return (int) floor(max(0, $total) / 10);
    }

    public static function discount(float $total, int $balance): int
    {
        $required = self::earned($total);

        return $balance >= $required ? $required : 0;
    }
}
