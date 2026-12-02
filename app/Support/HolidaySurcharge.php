<?php

namespace App\Support;

class HolidaySurcharge
{
    public static function percentToday(): int
    {
        $today = now('Asia/Ho_Chi_Minh');
        $date = $today->toDateString();

        if (in_array($today->format('m-d'), config('holiday-surcharge.annual'), true)) {
            return (int) config('holiday-surcharge.percent');
        }

        foreach (config('holiday-surcharge.periods') as [$start, $end]) {
            if ($date >= $start && $date <= $end) {
                return (int) config('holiday-surcharge.percent');
            }
        }

        return 0;
    }

    public static function amount(float $subtotal): int
    {
        return (int) round($subtotal * self::percentToday() / 100);
    }
}
