<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use Illuminate\Support\Str;
use App\Models\Size;
use App\Models\Extra;
use App\Models\Category;
use App\Support\DailyMenuOffers;
use App\Support\MenuAvailability;

class SearchController extends Controller
{
    public function index(Request $request, DailyMenuOffers $offers, MenuAvailability $availability)
    {
        // Từ khóa tìm kiếm lấy từ query string trên thanh search.
        $q = $request->q;

        // Chỉ lấy các category có ít nhất một sản phẩm khớp từ khóa và đang bán.
        $categories = Category::whereHas('products', function ($query) use ($q) {
            $query->withoutSmoothies()->where('name', 'like', '%' . $q . '%')
                  ->where('status', 'available');
        })
            ->with(['products' => function ($query) use ($q) {
                // Trong mỗi category chỉ giữ các sản phẩm khớp từ khóa, đang bán, đồng thời sắp xếp theo tên.
                $query->withoutSmoothies()->where('name', 'like', '%' . $q . '%')
                    ->where('status', 'available')
                    ->orderBy('name');
            }])
            ->orderBy('sort_order')
            ->get();

        foreach ($categories as $category) {
            foreach ($category->products as $product) {
                $product->inventory_sold_out = $availability->soldOut($product->name, $category->slug);
                $offers->applyToMenuItem($product);
            }
        }

        // Vẫn nạp đủ option giống trang menu để modal tùy chỉnh món trên trang search dùng lại được.
        $toppings = Extra::topping()->get();
        $sugars = Extra::sugar()->get();
        $ices = Extra::ice()->get();
        $sizes = Size::all();

        // Badge giỏ hàng ở navbar của trang search-result.
        $cartCount = collect(session('cart', []))->sum('qty');

        return view('search-result', compact(
            'categories',
            'toppings',
            'sugars',
            'ices',
            'sizes',
            'cartCount',
            'q'
        ));
    }
}
