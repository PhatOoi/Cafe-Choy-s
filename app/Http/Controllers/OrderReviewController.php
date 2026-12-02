<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class OrderReviewController extends Controller
{
    public function show(Request $request, string $id)
    {
        $order = $this->paidOrder($request, $id);

        return view('order-review', ['order' => $order, 'review' => $order->review]);
    }

    public function store(Request $request, string $id)
    {
        $order = $this->paidOrder($request, $id);
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ], [
            'rating.required' => 'Vui lòng chọn số sao.',
            'rating.integer' => 'Vui lòng chọn từ 1 đến 5 sao.',
            'rating.between' => 'Vui lòng chọn từ 1 đến 5 sao.',
            'feedback.max' => 'Góp ý không được dài quá 2.000 ký tự.',
        ]);

        $review = $order->review()->firstOrCreate([], $data);

        return redirect()->route('orders.review', $order->id)
            ->with('review_submitted', $review->wasRecentlyCreated);
    }

    private function paidOrder(Request $request, string $id): Order
    {
        return Order::where('user_id', $request->user()->id)
            ->whereNotIn('status', ['cancelled', 'failed'])
            ->whereHas('payment', fn ($payment) => $payment->where('status', 'paid'))
            ->findOrFail($id);
    }
}
