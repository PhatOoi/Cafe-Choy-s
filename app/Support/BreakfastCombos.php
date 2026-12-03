<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;

class BreakfastCombos
{
    public function __construct(private MenuAvailability $availability)
    {
    }

    public function today(): array
    {
        return once(function () {
            $now = now('Asia/Ho_Chi_Minh');
            if ($now->hour < 8 || $now->hour >= 12) {
                return [];
            }

            $date = $now->toDateString();
            $rank = fn (string $value) => hash('sha256', config('app.key') . '|breakfast|' . $date . '|' . $value);
            $pairs = Cache::remember('breakfast-combos:v2:' . $date, $now->copy()->setTime(12, 0), function () use ($rank) {
                $available = Product::where('status', 'available')->where('price', '>', 0);
                $breads = (clone $available)
                    ->whereHas('category', fn ($query) => $query->where('slug', 'banh-snack'))
                    ->whereIn('name', ['Bánh Mì Bơ Tỏi', 'Bánh Sừng Bò'])
                    ->pluck('id');
                if ($breads->isEmpty()) {
                    return [];
                }

                return $available
                    ->where(function ($query) {
                        $query->whereHas('category', fn ($category) => $category->whereIn('slug', ['ca-phe', 'tra-va-thuc-uong-theo-mua']))
                            ->orWhere(function ($juice) {
                                $juice->whereHas('category', fn ($category) => $category->where('slug', 'nuoc-ep'))
                                    ->where('name', 'like', 'Nước Ép%');
                            });
                    })
                    ->pluck('id')
                    ->sortBy(fn ($id) => $rank('drink:' . $id))
                    ->take(2 + hexdec($rank('count')[0]) % 2)
                    ->values()
                    ->map(fn ($id) => [$id, $breads[hexdec(substr($rank('bread:' . $id), 0, 4)) % $breads->count()]])
                    ->all();
            });

            $products = Product::where('status', 'available')->where('price', '>', 0)
                ->whereIn('id', array_merge(...$pairs))->with('category:id,slug')->get()
                ->reject(fn (Product $product) => $this->availability->soldOut($product->name, $product->category?->slug))
                ->keyBy('id');
            $combos = [];

            foreach ($pairs as $index => [$drinkId, $breadId]) {
                $drink = $products->get($drinkId);
                $bread = $products->get($breadId);
                if (!$drink || !$bread) {
                    continue;
                }

                $originalPrice = (float) $drink->price + (float) $bread->price;
                $price = round($originalPrice * 0.9);
                $drinkPrice = round((float) $drink->price * 0.9);
                $key = 'breakfast-' . $date . '-' . $drinkId . '-' . $breadId;
                $combos[$key] = [
                    'combo_key' => $key,
                    'name' => 'Combo bữa sáng ' . ($index + 1),
                    'note' => $drink->name . ' + ' . $bread->name,
                    'image_url' => $drink->image_url,
                    'bread_image_url' => $bread->image_url,
                    'original_price' => $originalPrice,
                    'price' => $price,
                    'components' => [
                        ['product_id' => $drinkId, 'unit_price' => $drinkPrice],
                        ['product_id' => $breadId, 'unit_price' => $price - $drinkPrice],
                    ],
                ];
            }

            return $combos;
        });
    }
}
