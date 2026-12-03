<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Size;
use App\Models\Extra;
use App\Models\Category;
use App\Models\Ingredient;
use App\Support\DailyMenuOffers;
use App\Support\BreakfastCombos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Controller hiển thị menu sản phẩm cho khách hàng.
class MenuController extends Controller
{
    // Nạp toàn bộ dữ liệu cần thiết cho trang menu và modal tùy chỉnh món.
    public function index(DailyMenuOffers $offers, BreakfastCombos $breakfast)
    {
        // Staff không thao tác bằng giao diện menu khách nên điều hướng về dashboard staff.
        if (auth()->check() && auth()->user()->isStaff()) {
            return redirect()->route('staff.dashboard')->with('error', 'Nhân viên không có quyền truy cập trang menu.');
        }

        // Lấy tất cả category có sản phẩm (kể cả unavailable) để hiển thị xám + "Đang cập nhật".
        $categories = Category::whereHas('products', fn ($products) => $products->withoutSmoothies())->with(['products' => function ($q) {
            // Lấy tất cả sản phẩm (available + unavailable), sắp xếp theo tên.
            $q->withoutSmoothies()->orderBy('name');
        }])->orderBy('sort_order')->get();

        $snackStockByName = Ingredient::whereIn('unit', ['cái', 'phần'])
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '>=', now('Asia/Ho_Chi_Minh')->toDateString())
            ->get(['name', 'unit', 'stock_quantity'])
            ->groupBy(fn (Ingredient $lot) => Str::slug($lot->name))
            ->map(fn ($lots) => [
                'count' => (int) floor($lots->sum('stock_quantity')),
                'unit' => $lots->pluck('unit')->unique()->count() === 1 ? $lots->first()->unit : 'sản phẩm',
            ]);

        // Lấy các nhóm option dùng trong modal chọn topping/đường/đá/kích cỡ.
        $toppings = Extra::topping()->get();
        $sugars = Extra::sugar()->get();
        $ices = Extra::ice()->get();
        $sizes = Size::all();

        // Lấy 6 món bestseller theo đúng logic top của admin: chỉ tính đơn đã thanh toán.
        $topProducts = DB::table('order_items')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('payments', 'payments.order_id', '=', 'orders.id')
            ->where('payments.status', 'paid')
            ->whereIn('products.id', Product::withoutSmoothies()->select('products.id'))
            ->selectRaw('products.id, products.name, products.description, products.price, products.image_url, products.status, categories.name as category_name, SUM(order_items.quantity) as total_sold')
            ->groupBy(
                'products.id',
                'products.name',
                'products.description',
                'products.price',
                'products.image_url',
                'products.status',
                'categories.name'
            )
            ->orderByDesc('total_sold')
            ->limit(6)
            ->get();

        $offerProducts = $categories->flatMap(function ($category) use ($offers) {
            foreach ($category->products as $product) {
                $product->setRelation('category', $category);
                $offers->applyToMenuItem($product);
            }

            return $category->products->filter(fn ($product) => $product->offer_percent > 0);
        })->values();

        if ($offerProducts->isNotEmpty()) {
            $categories->prepend((object) ['name' => 'Ưu đãi hôm nay', 'products' => $offerProducts]);
        }

        foreach ($topProducts as $product) {
            $offers->applyToMenuItem($product);
        }

        // Trả dữ liệu sang view menu để render danh mục và modal đặt món.
        $breakfastCombos = $breakfast->today();

        return view('menu', compact('categories', 'toppings', 'sugars', 'ices', 'sizes', 'topProducts', 'breakfastCombos', 'snackStockByName'));
    }
}
