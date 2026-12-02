@if($product->offer_percent > 0)
    <del class="card-cat">{{ number_format($product->price) }}đ</del>
    <small class="card-cat">-{{ $product->offer_percent }}%</small>
    <br>
@endif
{{ number_format($product->menu_price) }}<span class="price-unit">đ</span>
