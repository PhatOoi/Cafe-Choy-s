<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductDeletionRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductDeletionController extends Controller
{
    public function store(Request $request, $id)
    {
        DB::transaction(function () use ($request, $id) {
            $product = Product::lockForUpdate()->findOrFail($id);

            ProductDeletionRequest::firstOrCreate([
                'product_id' => $product->id,
                'status' => 'pending',
            ], [
                'requested_by' => $request->user()->id,
            ]);
        });

        return back()->with('success', 'Yêu cầu xóa món đang chờ quản lý duyệt.');
    }

    public function review(Request $request, ProductDeletionRequest $deletionRequest)
    {
        $data = $request->validate(['decision' => 'required|in:approved,rejected']);

        $reviewed = DB::transaction(function () use ($request, $deletionRequest, $data) {
            $product = Product::lockForUpdate()->find($deletionRequest->product_id);
            $pending = ProductDeletionRequest::lockForUpdate()->findOrFail($deletionRequest->id);

            if (!$product || $pending->status !== 'pending') {
                return false;
            }

            if ($data['decision'] === 'approved') {
                $product->delete();
            }

            $pending->update(['status' => $data['decision'], 'reviewed_by' => $request->user()->id]);

            return true;
        });

        if (!$reviewed) {
            return back()->with('error', 'Yêu cầu này đã được xử lý.');
        }

        return back()->with('success', $data['decision'] === 'approved'
            ? 'Đã duyệt và xóa món khỏi menu.'
            : 'Đã từ chối yêu cầu xóa món.');
    }
}
