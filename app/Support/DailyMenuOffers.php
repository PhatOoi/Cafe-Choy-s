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
            $seed = config('app.key') . '|daily-offers|' . $today->toDateString();
            $rank = fn (string $value) => hash('sha256', $seed . '|' . $value);

            $stock = Ingredient::where('stock_quantity', '>', 0)
                ->whereDate('expiry_date', '>=', $today->toDateString())
                ->orderBy('expiry_date')
                ->get(['name', 'expiry_date', 'unit', 'stock_quantity']);
            $expiringStock = $stock
                ->filter(fn (Ingredient $lot) => isset($discountByDate[$lot->expiry_date->toDateString()]))
                ->groupBy(fn (Ingredient $lot) => Str::slug($lot->name))
                ->map(fn ($lots) => $discountByDate[$lots->first()->expiry_date->toDateString()]);

            $inStockSnacks = $stock->whereIn('unit', ['cái', 'phần'])
                ->groupBy(fn (Ingredient $lot) => Str::slug($lot->name))
                ->filter(fn ($lots) => $lots->sum('stock_quantity') >= 1);

            $recipes = config('menu-ingredients');
            $products = Product::withoutSmoothies()->where('status', 'available')
                ->where('price', '>', 0)
                ->with('category:id,slug')
                ->orderBy('id')
                ->get(['id', 'name', 'category_id']);
            [$snacks, $drinks] = $products->partition(fn (Product $product) => $product->category?->slug === 'banh-snack');

            $drinkOffers = $drinks
                ->mapWithKeys(fn (Product $product) => [
                    $product->id => $expiringStock->only($recipes[Str::slug($product->name)] ?? [])->max(),
                ])
                ->filter()
                ->sortDesc()
                ->take(3 + hexdec($rank('drink-count')[0]) % 2);

            $snackOffers = $snacks
                ->filter(fn (Product $product) => $inStockSnacks->has(Str::slug($product->name)))
                ->unique(fn (Product $product) => Str::slug($product->name))
                ->sortBy(fn (Product $product) => $rank('snack:' . $product->id))
                ->take(1 + hexdec($rank('snack-count')[0]) % 2)
                ->mapWithKeys(fn (Product $product) => [
                    $product->id => 10 + hexdec(substr($rank('snack-discount:' . $product->id), 0, 4)) % 6,
                ]);

            return $drinkOffers->union($snackOffers)->all();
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
