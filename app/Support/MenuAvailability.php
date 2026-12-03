<?php

namespace App\Support;

use App\Models\Ingredient;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class MenuAvailability
{
    public function __construct(private SnackInventory $snacks)
    {
    }

    public function soldOut(string $name, ?string $categorySlug): bool
    {
        $slug = Str::slug($name);
        if ($categorySlug === 'banh-snack') {
            return once(fn () => $this->snacks->menuStock())->get($slug, 0) === 0;
        }

        $lotsByName = $this->lotsByName();
        $today = now('Asia/Ho_Chi_Minh')->toDateString();

        foreach (config('menu-ingredients')[$slug] ?? [$slug] as $ingredient) {
            $lots = $lotsByName->only((array) $ingredient)->collapse();
            $expired = $lots->contains(fn (Ingredient $lot) => $lot->expiry_date !== null
                && $lot->expiry_date->toDateString() < $today);
            $usable = $lots->contains(fn (Ingredient $lot) => $lot->stock_quantity > 0
                && ($lot->expiry_date === null || $lot->expiry_date->toDateString() >= $today));

            if ($expired && !$usable) {
                return true;
            }
        }

        return false;
    }

    private function lotsByName(): Collection
    {
        return once(fn () => Ingredient::get(['name', 'stock_quantity', 'expiry_date'])->toBase()
            ->groupBy(fn (Ingredient $lot) => Str::slug($lot->name)));
    }
}
