@extends('staff.layout')

@section('title', 'Xuất kho nguyên liệu')
@section('page-title', 'Xuất kho nguyên liệu')

@section('content')
    <section class="card">
        <div class="card-body">
            @if(session('withdraw_success'))
                <div class="alert alert-success" role="status">{{ session('withdraw_success') }}</div>
            @endif
            @error('withdraw_quantity')
                <div class="alert alert-danger" role="alert">{{ $message }}</div>
            @enderror

            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Nguyên liệu</th>
                            <th scope="col">Số lô</th>
                            <th scope="col">Hạn sử dụng</th>
                            <th scope="col">Tồn kho</th>
                            <th scope="col">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ingredients as $ingredient)
                            <tr>
                                <th scope="row">{{ $ingredient->name }}</th>
                                <td>{{ $ingredient->lot_number ?: '—' }}</td>
                                <td>{{ $ingredient->expiry_date?->format('d/m/Y') ?? '—' }}</td>
                                <td>{{ rtrim(rtrim(number_format($ingredient->stock_quantity, 2, ',', '.'), '0'), ',') }} {{ $ingredient->unit }}</td>
                                <td>
                                    @if($ingredient->stock_quantity > 0)
                                        <details>
                                            <summary>Xuất kho</summary>
                                            <form method="POST" action="{{ route('staff.ingredient-withdrawals.store', $ingredient) }}" class="mt-2">
                                                @csrf
                                                <label for="withdraw-{{ $ingredient->id }}">Số lượng lấy ({{ $ingredient->unit }})</label>
                                                <input type="number" class="form-control mb-2" id="withdraw-{{ $ingredient->id }}"
                                                       name="withdraw_quantity" min="0.01" step="0.01"
                                                       max="{{ $ingredient->stock_quantity }}" required>
                                                <button type="submit" class="btn-primary-staff">Xác nhận xuất kho</button>
                                            </form>
                                        </details>
                                    @else
                                        Hết hàng
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center">Chưa có nguyên liệu trong kho.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($ingredients->hasPages())
                <div class="mt-3">{{ $ingredients->withQueryString()->links('pagination::bootstrap-4') }}</div>
            @endif
        </div>
    </section>

    <section class="card mt-4" id="withdrawal-history" aria-labelledby="withdrawal-history-title">
        <div class="card-body">
            <h2 class="h5 mb-3" id="withdrawal-history-title">Lịch sử xuất kho</h2>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Thời gian</th>
                            <th scope="col">Nguyên liệu</th>
                            <th scope="col">Số lô</th>
                            <th scope="col">Số lượng xuất</th>
                            <th scope="col">Người xuất kho</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($withdrawals as $withdrawal)
                            <tr>
                                <td>{{ $withdrawal->created_at->copy()->setTimezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y') }}</td>
                                <td>{{ $withdrawal->ingredient_name }}</td>
                                <td>{{ $withdrawal->ingredient?->lot_number ?: '—' }}</td>
                                <td>{{ rtrim(rtrim(number_format($withdrawal->quantity, 2, ',', '.'), '0'), ',') }} {{ $withdrawal->unit }}</td>
                                <td>{{ $withdrawal->creator?->name ?? 'Không có thông tin' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center">Chưa có lịch sử xuất kho.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($withdrawals->hasPages())
                <div class="mt-3">{{ $withdrawals->links('pagination::bootstrap-4') }}</div>
            @endif
        </div>
    </section>
@endsection
