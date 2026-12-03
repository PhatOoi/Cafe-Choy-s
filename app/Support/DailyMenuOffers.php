<?php

namespace App\Support;

use App\Models\Ingredient;
use App\Models\Product;
use Illuminate\Support\Str;

class DailyMenuOffers
{
    public function discounts(): array
    {
        return once(function () {
            $today = now('Asia/Ho_Chi_Minh')->startOfDay();
            $discountByDate = [];
            foreach ([15, 14, 12, 10] as $daysLeft => $percent) {
                $discountByDate[$today->copy()->addDays($daysLeft)->toDateString()] = $percent;
            }

            $expiringStock = Ingredient::where('stock_quantity', '>', 0)
                ->whereBetween('expiry_date', [array_key_first($discountByDate), array_key_last($discountByDate)])
                ->orderBy('expiry_date')
                ->get(['name', 'expiry_date'])
                ->groupBy(fn (Ingredient $lot) => Str::slug($lot->name))
                ->map(fn ($lots) => $discountByDate[$lots->first()->expiry_date->toDateString()]);

            if ($expiringStock->isEmpty()) {
                return [];
            }

            $recipes = config('menu-ingredients');

            return Product::withoutSmoothies()->where('status', 'available')
                ->where('price', '>', 0)
                ->orderBy('id')
                ->pluck('name', 'id')
                ->map(fn ($name) => $expiringStock->only($recipes[Str::slug($name)] ?? [])->max() ?? 0)
                ->filter()
                ->sortDesc()
                ->take(4)
                ->all();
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
