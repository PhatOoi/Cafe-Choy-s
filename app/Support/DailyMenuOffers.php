<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;

class DailyMenuOffers
{
    public function discounts(): array
    {
        return once(function () {
            $today = now('Asia/Ho_Chi_Minh');
            $date = $today->toDateString();
            $seed = config('app.key') . '|' . $date;

            return Cache::remember('daily-menu-offers:v2:' . $date, $today->copy()->addDay()->startOfDay(), function () use ($seed) {
                $rank = fn (string $value) => hash('sha256', $seed . '|' . $value);
                $count = 3 + hexdec($rank('count')[0]) % 2;

                return Product::withoutSmoothies()->where('status', 'available')
                    ->where('price', '>', 0)
                    ->pluck('id')
                    ->sortBy(fn ($id) => $rank('rank:' . $id))
                    ->take($count)
                    ->mapWithKeys(fn ($id) => [$id => 10 + hexdec(substr($rank('discount:' . $id), 0, 4)) % 6])
                    ->all();
            });
        });
    }

    public function price(float $basePrice, int $discount): float
    {
        return $discount > 0 ? round($basePrice * (100 - $discount) / 100) : $basePrice;
    }

    public function applyToMenuItem(object $product): void
    {
        $product->offer_percent = $product->status === 'available' ? ($this->discounts()[$product->id] ?? 0) : 0;
        $product->menu_price = $this->price($product->price, $product->offer_percent);
    }
}
