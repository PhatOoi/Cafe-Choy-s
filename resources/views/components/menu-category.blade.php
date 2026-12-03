<div class="menu-category-block" id="menu-cat-{{ \Illuminate\Support\Str::slug($category->name) }}">
    @if($isOffers ?? false)
        <h2 id="daily-offers-title" class="menu-offers-title">{{ $category->name }}</h2>
    @else
        <h2 class="menu-category-title" style="
                border-bottom: 2px solid #c8b8a8;
                margin-top: 40px;
                margin-bottom: 24px;
                padding-bottom: 8px;
                color: var(--category-title-color, #1a110d);
                text-align: left;
            ">
            {{ $category->name }}
        </h2>
    @endif
    @php
        $categorySlug = \Illuminate\Support\Str::slug($category->name);
        $productGroups = collect([
            [
                'label' => null,
                'products' => $category->products,
            ],
        ]);

        if ($categorySlug === 'tra-va-thuc-uong-theo-mua') {
            $coldNames = ['Peach Tea', 'Trà Dâu', 'Trà Trái Cây Nhiệt Đới'];
            $hotNames = ['Trà Lài', 'Trà Olong thiết quan âm', 'Trà Dưỡng Nhan'];

            $coldProducts = collect($coldNames)
                ->map(fn ($name) => $category->products->firstWhere('name', $name))
                ->filter();

            $hotProducts = collect($hotNames)
                ->map(fn ($name) => $category->products->firstWhere('name', $name))
                ->filter();

            $productGroups = collect([
                ['label' => 'Uống lạnh', 'products' => $coldProducts],
                ['label' => 'Uống nóng', 'products' => $hotProducts],
            ])->filter(fn ($group) => $group['products']->isNotEmpty());
        }
    @endphp

    @foreach($productGroups as $group)
        @if($group['label'])
            <div class="menu-subcategory-label-wrap">
                <h3 class="menu-subcategory-label">{{ $group['label'] }}</h3>
            </div>
        @endif

        <div class="menu-grid">
            @foreach($group['products'] as $product)
                @php
                    $isSnack = $product->category->slug === 'banh-snack';
                    $stock = $isSnack ? $snackStockByName->get(Str::slug($product->name), 0) : null;
                    $isSoldOut = $product->status === 'sold_out' || $product->inventory_sold_out;
                    $isUnavailable = $product->status !== 'available' || $isSoldOut;
                @endphp
                <div class="product-card{{ $isUnavailable ? ' product-card--unavailable' : '' }}">
                    <div class="card-image-wrap">
                        @php
                            // Nếu image_url là URL (bắt đầu bằng http), dùng trực tiếp; nếu không, thêm đường dẫn local
                            $imageUrl = str_starts_with($product->image_url, 'http')
                                ? $product->image_url
                                : asset('images/' . $product->image_url);
                        @endphp
                        <img src="{{ $imageUrl }}"
                            onerror="this.src='https://via.placeholder.com/400x280/c8b8a8/ffffff?text=Coffee'"
                            alt="{{ $product->name }}" class="card-img">
                        <div class="card-shine"></div>
                        @if($isOffers ?? false)
                            <span class="card-badge offer-discount-badge">Giảm {{ $product->offer_percent }}%</span>
                        @elseif($product->is_new ?? false)
                            <span class="card-badge badge-new">Mới</span>
                        @endif
                        @if(!($isOffers ?? false) && ($product->is_hot ?? false))
                            <span class="card-badge badge-hot">Bán chạy</span>
                        @endif
                    </div>
                    <div class="card-body">
                        <h3 class="card-name">{{ $product->name }}</h3>
                        @if($product->description ?? false)
                            <p class="card-desc">{{ Str::limit($product->description, 65) }}</p>
                        @endif
                        @if($isSnack)
                            <p class="snack-stock">Còn {{ number_format($stock, 0, ',', '.') }} phần</p>
                        @endif
                        <div class="card-footer">
                            <span class="card-price">
                                @include('components.menu-price')
                            </span>
                            @auth
                                @php
                                    $buttonImageUrl = str_starts_with($product->image_url, 'http')
                                        ? $product->image_url
                                        : asset('images/' . $product->image_url);
                                @endphp
                                @if($isUnavailable)
                                    <button class="btn-add-cart btn-unavailable" disabled>
                                        <i class="fas fa-lock" style="font-size:12px;"></i>
                                        <span>{{ $isSoldOut ? 'Hết hàng' : 'Đang cập nhật' }}</span>
                                    </button>
                                @else
                                    <button class="btn-add-cart" onclick='openModal(
                                                    {{ $product->id }},
                                                    @json($product->name),
                                                    {{ $product->menu_price }},
                                                    @json($product->category->name),
                                                    @json($buttonImageUrl),
                                                    @json(\Illuminate\Support\Str::slug($product->category->name)),
                                                    @json($product->description ?? "")
                                                )'>
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="9" cy="21" r="1" />
                                            <circle cx="20" cy="21" r="1" />
                                            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6" />
                                        </svg>
                                        <span>Thêm vào giỏ</span>
                                    </button>
                                @endif
                            @else
                                @if($isUnavailable)
                                    <button class="btn-add-cart btn-unavailable" disabled>
                                        <i class="fas fa-lock" style="font-size:12px;"></i>
                                        <span>{{ $isSoldOut ? 'Hết hàng' : 'Đang cập nhật' }}</span>
                                    </button>
                                @else
                                    <button class="btn-add-cart" onclick="redirectLogin()">
                                        <span>Đăng nhập để mua</span>
                                    </button>
                                @endif
                            @endauth
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
</div>
