<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderReview;
use App\Models\User;

// Controller hiển thị trang chủ
class HomeController extends Controller
{
    // Hiển thị trang chủ
    public function index()
    {
        if (auth()->user()?->isStaff()) {
            return redirect()->route('staff.dashboard');
        }

        $happyCustomers = Order::whereHas('review', fn ($review) => $review->whereBetween('rating', [4, 5]))
            ->whereHas('user', fn ($user) => $user->where('role_id', 3))
            ->distinct()
            ->count('user_id');
        $staffCount = User::where('role_id', 2)->count();

        $customerReviews = OrderReview::with(['order.items.product', 'order.payment'])
            ->whereHas('order.payment', fn ($payment) => $payment->where('status', 'paid'))
            ->whereHas('order', fn ($order) => $order->whereNotIn('status', ['cancelled', 'failed']))
            ->latest()->orderByDesc('id')->limit(6)->get();

        return view('home', compact('happyCustomers', 'staffCount', 'customerReviews'));
    }
}
