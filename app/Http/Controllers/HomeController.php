<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderReview;
use App\Models\User;
use Illuminate\Http\Request;

// Controller hiển thị trang chủ
class HomeController extends Controller
{
    // Hiển thị trang chủ
    public function index(Request $request)
    {
        if (auth()->user()?->isStaff()) {
            return redirect()->route('staff.dashboard');
        }

        $happyCustomers = Order::whereHas('review', fn ($review) => $review->whereBetween('rating', [4, 5]))
            ->whereHas('user', fn ($user) => $user->where('role_id', 3))
            ->distinct()
            ->count('user_id');
        $staffCount = User::where('role_id', 2)->count();

        $selectedStars = $request->integer('review_stars');
        $selectedStars = $selectedStars >= 1 && $selectedStars <= 5 ? $selectedStars : 0;

        $customerReviews = OrderReview::with(['order.items.product', 'order.payment', 'order.user:id,name,avatar_url'])
            ->whereHas('order.payment', fn ($payment) => $payment->where('status', 'paid'))
            ->whereHas('order', fn ($order) => $order->whereNotIn('status', ['cancelled', 'failed']))
            ->when($selectedStars, fn ($query) => $query->where('rating', $selectedStars))
            ->latest()->orderByDesc('id')->simplePaginate(3, ['*'], 'reviews_page')
            ->appends($selectedStars ? ['review_stars' => $selectedStars] : [])
            ->fragment('home-reviews');

        return view('home', compact('happyCustomers', 'staffCount', 'customerReviews', 'selectedStars'));
    }
}
