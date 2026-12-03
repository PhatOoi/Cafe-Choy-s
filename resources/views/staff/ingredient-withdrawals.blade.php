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
                <div class="mt-3">{{ $ingredients->links('pagination::bootstrap-4') }}</div>
            @endif
        </div>
    </section>
@endsection
