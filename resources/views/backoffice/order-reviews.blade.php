@extends($layout)

@section('title', 'Đánh giá khách hàng')
@section('page-title', 'Đánh giá khách hàng')

@section('content')
    <section class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Khách hàng</th>
                            <th scope="col">Đơn và món đã đặt</th>
                            <th scope="col">Thanh toán lúc</th>
                            <th scope="col">Đánh giá</th>
                            <th scope="col">Góp ý</th>
                            <th scope="col">Thời điểm gửi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($reviews as $review)
                            @php($customer = $review->order->user)
                            <tr>
                                <td>
                                    <strong>{{ $customer?->name ?? 'Khách đã xóa tài khoản' }}</strong>
                                    @if($customer)
                                        <div class="small">SĐT: {{ $customer->phone ?: 'Chưa cập nhật' }}</div>
                                        <div class="small" style="overflow-wrap: anywhere;">Email: {{ $customer->email ?: 'Chưa cập nhật' }}</div>
                                    @endif
                                </td>
                                <td>
                                    <strong>#{{ $review->order_id }}</strong>
                                    <ul class="mb-0 pl-3">
                                        @foreach($review->order->items as $item)
                                            <li>{{ $item->quantity }} × {{ $item->product?->name ?? 'Món đã ngừng bán' }}</li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td>{{ $review->paid_at?->format('H:i d/m/Y') ?? 'Chưa có dữ liệu' }}</td>
                                <td><strong>{{ $review->rating }}/5 sao</strong></td>
                                <td style="max-width: 340px; white-space: pre-wrap; overflow-wrap: anywhere;">{{ $review->feedback ?: 'Không có góp ý' }}</td>
                                <td>{{ $review->created_at->copy()->setTimezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center">Chưa có đánh giá nào.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($reviews->hasPages())
                <div class="mt-3">{{ $reviews->links('pagination::bootstrap-4') }}</div>
            @endif
        </div>
    </section>
@endsection
