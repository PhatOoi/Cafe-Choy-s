<?php

namespace App\Support;

use App\Models\Ingredient;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SnackInventory
{
    private const PORTION_UNITS = ['cái', 'phần'];

    // Lưu cùng lần trừ kho, khi lô nguyên liệu đang được khóa.
    public function transferForSale(Ingredient $lot, float $quantity): void
    {
        if (!in_array($lot->unit, self::PORTION_UNITS, true)) {
            return;
        }

        $name = Str::slug($lot->name);
        $matchesSnack = Product::whereHas('category', fn ($category) => $category->where('slug', 'banh-snack'))
            ->pluck('name')->contains(fn ($productName) => Str::slug($productName) === $name);

        if ($matchesSnack) {
            $lot->sale_quantity += $quantity;
        }
    }

    public function menuStock(): Collection
    {
        return $this->sellableLots()->get(['name', 'sale_quantity'])
            ->groupBy(fn (Ingredient $lot) => Str::slug($lot->name))
            ->map(fn ($lots) => (int) floor(round($lots->sum('sale_quantity'), 2)));
    }

    // Gọi trong cùng transaction tạo đơn hoặc chuyển thanh toán sang paid.
    public function deductSale(Order $order): void
    {
        $snacks = $order->items()->whereHas('product.category', fn ($category) => $category->where('slug', 'banh-snack'))
            ->with('product:id,name')->get()
            ->groupBy(fn ($item) => Str::slug($item->product->name));

        if ($snacks->isEmpty()) {
            return;
        }

        $lotsByName = $this->sellableLots()
            ->where('sale_quantity', '>', 0)
            ->orderBy('expiry_date')->orderBy('id')
            ->lockForUpdate()->get()
            ->groupBy(fn (Ingredient $lot) => Str::slug($lot->name));

        foreach ($snacks as $name => $items) {
            $lots = $lotsByName->get($name, collect());
            $remaining = (int) $items->sum('quantity');

            if (round($lots->sum('sale_quantity'), 2) < $remaining) {
                throw ValidationException::withMessages([
                    'stock' => 'Số lượng đã xuất bán không đủ cho món ' . $items->first()->product->name . '.',
                ]);
            }

            foreach ($lots as $lot) {
                $before = (float) $lot->sale_quantity;
                $quantity = min($before, $remaining);
                $after = round($before - $quantity, 2);
                $lot->sale_quantity = $after;
                $lot->save();

                $remaining = round($remaining - $quantity, 2);
                if ($remaining <= 0) {
                    break;
                }
            }
        }
    }

    private function sellableLots(): Builder
    {
        return Ingredient::whereIn('unit', self::PORTION_UNITS)
            ->whereDate('expiry_date', '>=', now('Asia/Ho_Chi_Minh')->toDateString());
    }
}
