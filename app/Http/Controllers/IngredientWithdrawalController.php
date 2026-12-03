<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\IngredientWithdrawal;
use App\Support\SnackInventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IngredientWithdrawalController extends Controller
{
    public function index()
    {
        $ingredients = Ingredient::orderBy('name')->orderBy('expiry_date')->orderBy('id')->paginate(30);
        $withdrawals = IngredientWithdrawal::with(['creator:id,name', 'ingredient:id,lot_number'])
            ->latest()->orderByDesc('id')
            ->paginate(20, ['*'], 'history_page')
            ->withQueryString()->fragment('withdrawal-history');

        return view('staff.ingredient-withdrawals', compact('ingredients', 'withdrawals'));
    }

    public function store(Request $request, $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $ingredient = Ingredient::lockForUpdate()->findOrFail($id);

            $data = $request->validate([
                'withdraw_quantity' => [
                    'required',
                    'numeric',
                    'min:0.01',
                    'decimal:0,2',
                    function ($attribute, $value, $fail) use ($ingredient) {
                        if ($value > $ingredient->stock_quantity) {
                            $fail('Số lượng lấy ra (' . $value . ') vượt quá tồn kho (' . $ingredient->stock_quantity . ' ' . $ingredient->unit . ').');
                        }
                    },
                ],
            ], [
                'withdraw_quantity.required' => 'Vui lòng nhập số lượng cần lấy.',
                'withdraw_quantity.numeric' => 'Số lượng cần lấy phải là số.',
                'withdraw_quantity.min' => 'Số lượng cần lấy tối thiểu là 0,01.',
                'withdraw_quantity.decimal' => 'Số lượng chỉ được có tối đa hai chữ số thập phân.',
            ]);

            $stockBefore = $ingredient->stock_quantity;
            $newQty = $stockBefore - $data['withdraw_quantity'];
            if ($request->routeIs('staff.ingredient-withdrawals.store')) {
                app(SnackInventory::class)->transferForSale($ingredient, (float) $data['withdraw_quantity']);
            }
            $ingredient->update([
                'stock_quantity' => $newQty,
                'total_amount'   => $newQty * $ingredient->unit_price,
            ]);

            IngredientWithdrawal::create([
                'ingredient_id'   => $ingredient->id,
                'ingredient_name' => $ingredient->name,
                'quantity'        => $data['withdraw_quantity'],
                'unit'            => $ingredient->unit,
                'stock_before'    => $stockBefore,
                'stock_after'     => $newQty,
                'note'            => $request->input('note'),
                'created_by'      => $request->user()->id,
            ]);

            $msg = 'Đã lấy ' . rtrim(rtrim(number_format($data['withdraw_quantity'], 2, ',', '.'), '0'), ',')
                 . ' ' . $ingredient->unit . ' — ' . $ingredient->name
                 . '. Còn lại: ' . rtrim(rtrim(number_format($newQty, 2, ',', '.'), '0'), ',')
                 . ' ' . $ingredient->unit . '.';

            return back()->with('withdraw_success', $msg);
        });
    }
}
