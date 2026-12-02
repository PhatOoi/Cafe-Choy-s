@php
    // Khung cắt theo phần trăm ảnh gốc: trái, trên, rộng, cao.
    $productCrops = [
        'cafe_den.jpg' => [28, 16, 44, 77],
        'cafe_sua.jpg' => [29, 16, 44, 77],
        'bacxiu.jpg' => [29, 14, 46, 81],
        'cappuccino.jpg' => [24, 37, 55, 55],
        'latte.jpg' => [24, 37, 55, 55],
        'cafemuoi.jpg' => [31, 17, 39, 78],
        'epcam.jpg' => [42, 24, 29, 71],
        'eptao.jpg' => [47, 18, 35, 75],
        'epduahau.jpg' => [47, 17, 38, 78],
        'tra_dao_cam_sa.jpg' => [37, 11, 29, 64],
        'tra_vai_hoa_hong.jpg' => [34, 38, 35, 39],
        'tra_oolong_nhan.jpg' => [31, 38, 35, 40],
        'tradau.jpg' => [35, 14, 31, 60],
        'tradn.jpg' => [32, 37, 36, 40],
        'tratraicaynhietdoi.jpg' => [37, 11, 32, 64],
        'croissant.jpg' => [17, 31, 59, 46],
        'banhmi.jpg' => [21, 31, 48, 47],
    ];
@endphp

<div class="breakfast-combos">
    <h3 class="menu-offers-title">Combo bữa sáng</h3>
    <p class="menu-offers-title" style="font-size: 1rem;">08:00–12:00</p>
    <div class="menu-grid">
        @foreach($breakfastCombos as $combo)
            <article class="product-card">
                <div class="card-image-wrap breakfast-combo-images">
                    @foreach([$combo['image_url'], $combo['bread_image_url']] as $image)
                        @php
                            $imageUrl = Str::startsWith((string) $image, ['http://', 'https://']) ? $image : asset('images/' . $image);
                            $crop = $productCrops[$image] ?? null;
                        @endphp
                        @if($crop)
                            @php
                                [$left, $top, $width, $height] = $crop;
                                $photoHeight = str_starts_with($image, 'ep') ? 66.7 : (str_starts_with($image, 'tra') ? 75 : 73.3);
                                $top *= $photoHeight / 100;
                                $height *= $photoHeight / 100;
                                $side = max($width, $height);
                                $left = max(0, min(100 - $side, $left + ($width - $side) / 2));
                                $top = max(0, min($photoHeight - $side, $top + ($height - $side) / 2));
                            @endphp
                            <svg class="card-img" viewBox="{{ $left }} {{ $top }} {{ $side }} {{ $side }}" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
                                <image href="{{ $imageUrl }}" width="100" height="{{ $photoHeight }}" preserveAspectRatio="none" />
                            </svg>
                        @else
                            <img class="card-img" src="{{ $imageUrl }}" alt="">
                        @endif
                    @endforeach
                    <span class="card-badge offer-discount-badge">Giảm 10%</span>
                </div>
                <div class="card-body">
                    <h4 class="card-name">{{ $combo['name'] }}</h4>
                    <p class="card-desc">{{ $combo['note'] }}</p>
                    <div class="card-footer">
                        <span class="card-price">
                            <del class="card-cat">{{ number_format($combo['original_price']) }}đ</del><br>
                            {{ number_format($combo['price']) }}<span class="price-unit">đ</span>
                        </span>
                        @auth
                            <form action="{{ route('cart.breakfast-combo') }}" method="POST">
                                @csrf
                                <input type="hidden" name="combo_key" value="{{ $combo['combo_key'] }}">
                                <button type="submit" class="btn-add-cart">Thêm vào giỏ</button>
                            </form>
                        @else
                            <a class="btn-add-cart" href="{{ route('login') }}">Đăng nhập để đặt</a>
                        @endauth
                    </div>
                </div>
            </article>
        @endforeach
    </div>
</div>
