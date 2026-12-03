<?php

namespace App\Support;

use App\Models\Ingredient;
use App\Models\IngredientWithdrawal;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SnackInventory
{
    public function menuStock(): Collection
    {
        return $this->sellableLots()->get(['name', 'unit', 'stock_quantity'])
            ->groupBy(fn (Ingredient $lot) => Str::slug($lot->name))
            ->map(fn ($lots) => [
                'count' => (int) floor($lots->sum('stock_quantity')),
                'unit' => $lots->pluck('unit')->unique()->count() === 1 ? $lots->first()->unit : 'sản phẩm',
            ]);
    }

    // Gọi trong cùng transaction tạo đơn hoặc chuyển thanh toán sang paid.
    public function deductSale(Order $order, ?int $staffId = null): void
    {
        $snacks = $order->items()->whereHas('product.category', fn ($category) => $category->where('slug', 'banh-snack'))
            ->with('product:id,name')->get()
            ->groupBy(fn ($item) => Str::slug($item->product->name));

        if ($snacks->isEmpty()) {
            return;
        }

        $lotsByName = $this->sellableLots()
            ->where('stock_quantity', '>', 0)
            ->orderBy('expiry_date')->orderBy('id')
            ->lockForUpdate()->get()
            ->groupBy(fn (Ingredient $lot) => Str::slug($lot->name));

        foreach ($snacks as $name => $items) {
            $lots = $lotsByName->get($name, collect());
            $remaining = (int) $items->sum('quantity');

            if ($lots->sum('stock_quantity') < $remaining) {
                throw ValidationException::withMessages([
                    'stock' => 'Kho không đủ số lượng cho món ' . $items->first()->product->name . '.',
                ]);
            }

            foreach ($lots as $lot) {
                $before = (float) $lot->stock_quantity;
                $quantity = min($before, $remaining);
                $after = round($before - $quantity, 2);
                $lot->update(['stock_quantity' => $after, 'total_amount' => $after * $lot->unit_price]);
                IngredientWithdrawal::create([
                    'ingredient_id' => $lot->id,
                    'ingredient_name' => $lot->name,
                    'quantity' => $quantity,
                    'unit' => $lot->unit,
                    'stock_before' => $before,
                    'stock_after' => $after,
                    'note' => 'Bán theo đơn #' . $order->id,
                    'created_by' => $staffId,
                ]);

                $remaining = round($remaining - $quantity, 2);
                if ($remaining <= 0) {
                    break;
                }
            }
        }
    }

    private function sellableLots(): Builder
    {
        return Ingredient::whereIn('unit', ['cái', 'phần'])
            ->whereDate('expiry_date', '>=', now('Asia/Ho_Chi_Minh')->toDateString());
    }
}
