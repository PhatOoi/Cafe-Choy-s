<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đánh giá dịch vụ | Choy’s Cafe</title>
    @if($review)
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600&display=swap">
    @endif
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f5f0eb; color: #2e211a; font: 1rem/1.55 "Segoe UI", Arial, sans-serif; }
        main { width: min(100% - 32px, 560px); margin: clamp(24px, 10vh, 88px) auto; padding: clamp(20px, 6vw, 40px); background: #fff; border: 1px solid #ded0c3; border-radius: 14px; }
        h1 { margin: 0 0 12px; line-height: 1.2; }
        .review-face { display: block; margin-bottom: 12px; font-size: 2.75rem; line-height: 1; }
        .review-result h1,
        .review-result p {
            font-family: "Playfair Display", "Times New Roman", serif;
        }
        .review-result h1 {
            font-size: clamp(1.85rem, 5vw, 2.45rem);
            font-weight: 600;
            line-height: 1.25;
        }
        .review-result p {
            color: #604a3b;
            font-size: 1.125rem;
            line-height: 1.65;
        }
        p { margin: 0 0 20px; }
        fieldset { border: 0; padding: 0; margin: 0 0 20px; }
        legend, label[for="feedback"] { font-weight: 650; }
        .stars { display: flex; flex-direction: row-reverse; justify-content: flex-end; flex-wrap: wrap; }
        .stars input { position: absolute; width: 1px; height: 1px; opacity: 0; }
        .stars label { display: grid; place-items: center; width: 44px; height: 48px; cursor: pointer; color: #817368; font-size: 1.9rem; }
        .stars input:checked ~ label, .stars label:hover, .stars label:hover ~ label { color: #9c521c; }
        .stars input:focus-visible + label { outline: 2px solid #633719; outline-offset: -2px; border-radius: 5px; }
        textarea { display: block; width: 100%; min-height: 112px; margin: 8px 0 12px; padding: 10px; border: 1px solid #a49487; border-radius: 8px; resize: vertical; font: inherit; }
        .error { color: #9a2720; margin: 0 0 12px; }
        .actions { display: flex; align-items: center; flex-wrap: wrap; gap: 12px; margin-top: 22px; }
        .action { display: inline-flex; align-items: center; min-height: 44px; padding: 9px 16px; border: 1px solid #693a21; border-radius: 8px; background: #693a21; color: #fff; text-decoration: none; font: inherit; cursor: pointer; }
        .action-secondary { background: #fff; color: #693a21; }
        .action:focus-visible, textarea:focus-visible { outline: 2px solid #633719; outline-offset: 3px; }
        canvas { position: fixed; inset: 0; width: 100%; height: 100%; pointer-events: none; }
    </style>
    @include('components.customer-theme')
</head>
<body class="customer-page-order-review">
    <main @class(['review-result' => $review !== null])>
        @if($review)
            @if($review->rating >= 4)
                <span class="review-face" aria-hidden="true">😊</span>
                <h1>Cảm ơn quý khách!</h1>
                <p>Cảm ơn quý khách đã sử dụng dịch vụ Choy’s Cafe!</p>
            @else
                <span class="review-face" aria-hidden="true">😔</span>
                <h1>Choy’s Cafe xin lỗi quý khách</h1>
                <p>Xin lỗi quý khách vì sự bất tiện này. Choy’s Cafe sẽ lắng nghe và hoàn thiện dịch vụ tốt hơn. Xin cảm ơn!</p>
            @endif
            <a class="action" href="{{ route('orders.history') }}">Về lịch sử đơn hàng</a>
        @else
            <h1>Đánh giá dịch vụ</h1>
            <p>Đơn #{{ $order->id }} đã thanh toán. Quý khách thấy dịch vụ của Choy’s Cafe thế nào?</p>
            <form method="POST" action="{{ route('orders.review.store', $order->id) }}">
                @csrf
                <fieldset>
                    <legend>Chọn từ 1 đến 5 sao</legend>
                    <div class="stars">
                        @for($rating = 5; $rating >= 1; $rating--)
                            <input type="radio" name="rating" id="rating-{{ $rating }}" value="{{ $rating }}" @checked((int) old('rating') === $rating) required>
                            <label for="rating-{{ $rating }}" aria-label="{{ $rating }} sao">★</label>
                        @endfor
                    </div>
                    @error('rating')
                        <p class="error" role="alert">{{ $message }}</p>
                    @enderror
                </fieldset>
                <label for="feedback">Đóng góp ý kiến (không bắt buộc)</label>
                <textarea id="feedback" name="feedback" maxlength="2000" rows="4">{{ old('feedback') }}</textarea>
                @error('feedback')
                    <p class="error" role="alert">{{ $message }}</p>
                @enderror
                <label>
                    <input type="checkbox" name="share_feedback" value="1" @checked(old('share_feedback'))>
                    Cho phép hiển thị góp ý của tôi trên Trang chủ.
                </label>
                <label style="display: block; margin-top: 8px;">
                    <input type="hidden" name="anonymous" value="0">
                    <input type="checkbox" name="anonymous" value="1" @checked(old('anonymous'))>
                    Đánh giá ẩn danh
                </label>
                <small>Chọn ẩn danh nếu bạn muốn ẩn tên và ảnh đại diện trên Trang chủ.</small>
                <div class="actions">
                    <button class="action" type="submit">Gửi ngay</button>
                    <a class="action action-secondary" href="{{ route('orders.history') }}">Để sau</a>
                </div>
            </form>
        @endif
    </main>
    @if($review && $review->rating >= 4 && session('review_submitted'))
        <canvas id="review-fireworks" aria-hidden="true"></canvas>
        <script>
            (() => {
                const canvas = document.getElementById('review-fireworks');
                const context = canvas.getContext('2d');
                if (!context || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    canvas.remove();
                    return;
                }

                const width = canvas.width = window.innerWidth;
                const height = canvas.height = window.innerHeight;
                const colors = ['#c06a24', '#f2b544', '#dd546a', '#319b89', '#4d78c2', '#e07d43'];
                const bursts = [0.2, 0.8, 0.5].map((position, index) => ({
                    x: width * position,
                    y: height * (index === 2 ? 0.18 : 0.36),
                    delay: index * 0.24,
                    pieces: Array.from({ length: 46 }, (_, piece) => ({
                        angle: piece * Math.PI * 2 / 46,
                        speed: 65 + Math.random() * Math.min(width * 0.36, 250),
                        width: 6 + Math.random() * 9,
                        height: 10 + Math.random() * 13,
                        spin: (Math.random() - 0.5) * 12,
                        phase: Math.random() * Math.PI * 2,
                        color: colors[piece % colors.length],
                    })),
                }));
                const start = performance.now();

                function draw(time) {
                    context.clearRect(0, 0, width, height);
                    const elapsed = (time - start) / 1000;
                    for (const burst of bursts) {
                        const age = elapsed - burst.delay;
                        if (age < 0 || age >= 2.65) continue;
                        if (age < 0.35) {
                            context.globalAlpha = 1;
                            context.fillStyle = colors[1];
                            const y = height + (burst.y - height) * age / 0.35;
                            context.fillRect(burst.x, y, 3, 18);
                            continue;
                        }
                        const flight = age - 0.35;
                        const spread = (1 - Math.exp(-1.8 * flight)) / 1.8;
                        context.globalAlpha = Math.min(1, (2.3 - flight) / 0.62);
                        for (const piece of burst.pieces) {
                            const x = burst.x + Math.cos(piece.angle) * piece.speed * spread + Math.sin(flight * 5 + piece.phase) * 12 * flight;
                            const y = burst.y + Math.sin(piece.angle) * piece.speed * spread + 83 * flight ** 2;
                            context.save();
                            context.translate(x, y);
                            context.rotate(piece.phase + piece.spin * flight);
                            context.scale(0.25 + 0.75 * Math.abs(Math.cos(piece.phase + flight * 8)), 1);
                            context.fillStyle = piece.color;
                            context.fillRect(-piece.width / 2, -piece.height / 2, piece.width, piece.height);
                            context.restore();
                        }
                    }
                    if (elapsed < 3.15) requestAnimationFrame(draw);
                    else canvas.remove();
                }

                requestAnimationFrame(draw);
            })();
        </script>
    @endif
</body>
</html>
