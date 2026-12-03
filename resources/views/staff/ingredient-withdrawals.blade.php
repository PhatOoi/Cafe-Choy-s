@extends('staff.layout')

@section('title', 'Xuất kho nguyên liệu')
@section('page-title', 'Xuất kho nguyên liệu')

@section('styles')
    <style>
        .withdrawal-page { display: grid; gap: 20px; min-width: 0; }
        .withdrawal-page .card { min-width: 0; scroll-margin-top: 80px; }
        .withdrawal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            padding: 18px 20px;
        }
        .withdrawal-header h2 { margin: 0; font-size: 18px; font-weight: 700; }
        .withdrawal-count { margin: 4px 0 0; color: #536174; font-size: 13px; }
        .withdrawal-table { min-width: 620px; color: #233044; }
        .withdrawal-table thead th { color: #465468; letter-spacing: 0; text-transform: none; font-size: 13px; }
        .withdrawal-table tbody th {
            padding: 12px 16px;
            border-bottom: 1px solid #f3f4f8;
            background: transparent;
            color: #233044;
            font-size: 14px;
            letter-spacing: 0;
            text-transform: none;
        }
        .withdrawal-table tbody td { padding-block: 8px; }
        .withdrawal-table tbody tr:hover { background: #fafbfc; }
        .withdrawal-number { white-space: nowrap; font-variant-numeric: tabular-nums; }
        .withdrawal-lot { font: 13px ui-monospace, monospace; }
        .withdrawal-footer { padding: 14px 20px; border-top: 1px solid #eef0f4; }
        .withdrawal-footer .pagination { margin-bottom: 0; }
        .withdrawal-footer .page-link { color: #7f421e; }
        .withdrawal-footer .page-item.active .page-link { background: #8c4a24; border-color: #8c4a24; color: #fff; }
        .withdrawal-action {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-height: 44px;
            padding: 7px 12px;
            border: 1px solid #ebd0bc;
            border-radius: 8px;
            background: #fff7ef;
            color: #7f421e;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background-color .15s;
        }
        .withdrawal-action:hover { background: #fbe8d8; color: #623114; text-decoration: none; }
        .withdrawal-action:focus-visible { outline: 2px solid #8c4a24; outline-offset: 2px; }
        .withdrawal-action::-webkit-details-marker { display: none; }
        .withdrawal-details { min-width: 170px; }
        .withdrawal-details[open] .withdrawal-chevron { transform: rotate(180deg); }
        .withdrawal-form { max-width: 210px; padding-top: 10px; }
        .withdrawal-form label { font-size: 13px; font-weight: 600; }
        .withdrawal-form .btn-primary-staff { background: #8c4a24; min-height: 44px; }
        .withdrawal-form .btn-primary-staff:hover { background: #713918; }
        .withdrawal-empty-stock { color: #536174; font-size: 13px; }
        @media (max-width: 768px) {
            .staff-main { min-width: 0; }
            .staff-topbar, .staff-content { padding-inline: 14px; }
            .withdrawal-table { min-width: 0; }
            .withdrawal-table thead {
                position: absolute;
                width: 1px;
                height: 1px;
                overflow: hidden;
                clip-path: inset(50%);
            }
            .withdrawal-table tbody tr {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 8px 12px;
                padding: 12px 16px;
                border-top: 1px solid #eef0f4;
            }
            .withdrawal-table tbody th, .withdrawal-table tbody td { padding: 0; border: 0; }
            .withdrawal-table tbody th, .withdrawal-table td:last-child { grid-column: 1 / -1; }
            .withdrawal-table td[data-label]::before {
                display: block;
                content: attr(data-label);
                color: #536174;
                font: 12px/1.4 system-ui, sans-serif;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .withdrawal-action { transition: none; }
        }
    </style>
@endsection

@section('content')
    <div class="withdrawal-page">
        <section class="card" id="withdrawal-stock" aria-labelledby="withdrawal-stock-title">
            <header class="withdrawal-header">
                <div>
                    <h2 id="withdrawal-stock-title">Tồn kho theo lô</h2>
                    <p class="withdrawal-count">{{ number_format($ingredients->total(), 0, ',', '.') }} lô nguyên liệu</p>
                </div>
                <a href="#withdrawal-history" class="withdrawal-action">
                    <i class="fas fa-clock" aria-hidden="true"></i> Xem lịch sử
                </a>
            </header>
            @if(session('withdraw_success') || $errors->has('withdraw_quantity'))
            <div class="px-3">
                @if(session('withdraw_success'))
                    <div class="alert alert-success" role="status">{{ session('withdraw_success') }}</div>
                @endif
                @error('withdraw_quantity')
                    <div class="alert alert-danger" role="alert">{{ $message }}</div>
                @enderror
            </div>
            @endif

                <div class="table-responsive">
                    <table class="staff-table withdrawal-table">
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
                                    <td class="withdrawal-lot" data-label="Số lô">{{ $ingredient->lot_number ?: '—' }}</td>
                                    <td class="withdrawal-number" data-label="Hạn sử dụng">{{ $ingredient->expiry_date?->format('d/m/Y') ?? '—' }}</td>
                                    <td class="withdrawal-number" data-label="Tồn kho"><strong>{{ rtrim(rtrim(number_format($ingredient->stock_quantity, 2, ',', '.'), '0'), ',') }}</strong> {{ $ingredient->unit }}</td>
                                    <td>
                                        @if($ingredient->stock_quantity > 0)
                                            <details class="withdrawal-details">
                                                <summary class="withdrawal-action">
                                                    Xuất kho <i class="fas fa-chevron-down withdrawal-chevron" aria-hidden="true"></i>
                                                </summary>
                                                <form method="POST" action="{{ route('staff.ingredient-withdrawals.store', $ingredient) }}" class="withdrawal-form">
                                                    @csrf
                                                    <label for="withdraw-{{ $ingredient->id }}">Số lượng lấy ({{ $ingredient->unit }})</label>
                                                    <input type="number" class="form-control mb-2" id="withdraw-{{ $ingredient->id }}"
                                                           name="withdraw_quantity" min="0.01" step="0.01"
                                                           max="{{ $ingredient->stock_quantity }}" required>
                                                    <button type="submit" class="btn-primary-staff">Xác nhận xuất kho</button>
                                                </form>
                                            </details>
                                        @else
                                            <span class="withdrawal-empty-stock">Hết hàng</span>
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
                    <div class="withdrawal-footer">{{ $ingredients->withQueryString()->fragment('withdrawal-stock')->links('pagination::bootstrap-4') }}</div>
                @endif
        </section>

        <section class="card" id="withdrawal-history" aria-labelledby="withdrawal-history-title">
            <header class="withdrawal-header">
                <div>
                    <h2 id="withdrawal-history-title">Lịch sử xuất kho</h2>
                    <p class="withdrawal-count">{{ number_format($withdrawals->total(), 0, ',', '.') }} lượt xuất</p>
                </div>
                <a href="#withdrawal-stock" class="withdrawal-action">
                    <i class="fas fa-arrow-up" aria-hidden="true"></i> Về tồn kho
                </a>
            </header>
                <div class="table-responsive">
                    <table class="staff-table withdrawal-table">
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
                                    <td class="withdrawal-number" data-label="Thời gian">{{ $withdrawal->created_at->copy()->setTimezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y') }}</td>
                                    <td data-label="Nguyên liệu">{{ $withdrawal->ingredient_name }}</td>
                                    <td class="withdrawal-lot" data-label="Số lô">{{ $withdrawal->ingredient?->lot_number ?: '—' }}</td>
                                    <td class="withdrawal-number" data-label="Số lượng xuất"><strong>{{ rtrim(rtrim(number_format($withdrawal->quantity, 2, ',', '.'), '0'), ',') }}</strong> {{ $withdrawal->unit }}</td>
                                    <td data-label="Người xuất kho"><strong>{{ $withdrawal->creator?->name ?? 'Không có thông tin' }}</strong></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center">Chưa có lịch sử xuất kho.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($withdrawals->hasPages())
                    <div class="withdrawal-footer">{{ $withdrawals->links('pagination::bootstrap-4') }}</div>
                @endif
        </section>
    </div>
@endsection
