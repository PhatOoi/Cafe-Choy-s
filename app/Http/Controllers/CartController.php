<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\Product;
use App\Models\Size;
use App\Models\Extra;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Support\DailyRevenueSnapshotService;
use App\Support\DailyMenuOffers;
use App\Support\BreakfastCombos;
use App\Support\LoyaltyPoints;
use App\Support\HolidaySurcharge;
use App\Support\SnackInventory;
use App\Support\MenuAvailability;

// Controller xử lý toàn bộ nghiệp vụ giỏ hàng và checkout của khách.
class CartController extends Controller
{
    private const WAIT_FOR_QR = 'Vui lòng đợi nhân viên xác nhận!';

    private function pendingQrOrderId(int $userId): ?int
    {
        return Order::where('user_id', $userId)
            ->whereNotIn('status', ['cancelled', 'failed'])
            ->whereHas('payment', fn ($payment) => $payment->where('method', 'bank_transfer')->where('status', 'pending'))
            ->latest('id')
            ->value('id');
    }

    private function pendingQrCheckoutResponse(int $orderId)
    {
        session()->put('pending_qr_order_id', $orderId);

        return response()->json(['success' => false, 'pending_qr' => true, 'message' => self::WAIT_FOR_QR], 409);
    }

    public function __construct(private DailyMenuOffers $offers, private BreakfastCombos $breakfast, private MenuAvailability $availability)
    {
    }

    // Đồng bộ bảng snapshot doanh thu sau những thay đổi ảnh hưởng tới đơn đã thanh toán.
    private function syncDailyRevenueSnapshots(): void
    {
        app(DailyRevenueSnapshotService::class)->syncLastDays(30);
    }

    // Kiểm tra đơn QR đang treo trong session đã được staff xác nhận hay chưa.
    // Nếu đã thanh toán xong thì dọn giỏ hàng cũ khỏi session.
    private function syncPendingQrOrderCart(): void
    {
        $pendingOrderId = session('pending_qr_order_id');

        // Không có đơn QR theo dõi hoặc chưa đăng nhập thì bỏ qua.
        if (!$pendingOrderId || !auth()->check()) {
            return;
        }

        // Lấy payment của đơn QR đang được theo dõi.
        $payment = Payment::where('order_id', $pendingOrderId)->first();

        // Khi payment đã được staff xác nhận là paid thì session cart không còn cần giữ nữa.
        if ($payment && $payment->status === 'paid') {
            session()->forget(['cart', 'pending_qr_order_id']);
        }
    }

    // Tính tổng tiền giỏ hàng từ giá đã cộng option của từng item.
    private function calculateCartTotal(array $cart): float
    {
        $total = 0;
        foreach ($cart as $item) {
            $total += $item['price'] * $item['qty'];
        }

        return $total;
    }

    // Xác định option nào hợp lệ theo category của sản phẩm.
    private function getProductOptionRules(Product $product): array
    {
        $categorySlug = Str::slug(optional($product->category)->name ?? '');
        $productName = Str::lower((string) $product->name);
        $asciiProductName = Str::lower(Str::ascii((string) $product->name));

        $rules = [
            'size' => true,
            'topping' => true,
            'sugar' => true,
            'ice' => true,
        ];

        if ($categorySlug === 'tra-sua') {
            $rules['sugar'] = false;
        } elseif ($categorySlug === 'da-xay') {
            $rules['topping'] = false;
            $rules['sugar'] = false;
            $rules['ice'] = false;
        } elseif (in_array($categorySlug, ['nuoc-ep', 'nuoc-ep-sinh-to'], true)) {
            $rules['topping'] = false;
            $rules['sugar'] = false;

            if (str_contains($productName, 'sinh tố') || str_contains($asciiProductName, 'sinh to')) {
                $rules['ice'] = false;
            }
        } elseif ($categorySlug === 'ca-phe') {
            $rules['topping'] = false;
        } elseif ($categorySlug === 'tra-va-thuc-uong-theo-mua') {
            $rules['topping'] = false;
            $rules['sugar'] = false;
        } elseif ($categorySlug === 'banh-snack') {
            $rules['size'] = false;
            $rules['topping'] = false;
            $rules['sugar'] = false;
            $rules['ice'] = false;
        }

        return $rules;
    }

    // Chuẩn hóa option để các item cũ hoặc request thủ công không giữ dữ liệu thừa.
    private function normalizeCartOptions(Product $product, array $item): array
    {
        $rules = $this->getProductOptionRules($product);

        $normalizeText = static function ($value): ?string {
            $value = trim((string) $value);
            return $value !== '' ? $value : null;
        };

        $toppings = [];
        if ($rules['topping']) {
            $toppings = collect($item['toppings'] ?? [])
                ->filter(fn ($value) => trim((string) $value) !== '')
                ->map(fn ($value) => trim((string) $value))
                ->unique()
                ->values()
                ->all();
        }

        return [
            'size' => $rules['size'] ? $normalizeText($item['size'] ?? null) : null,
            'sugar' => $rules['sugar'] ? $normalizeText($item['sugar'] ?? null) : null,
            'ice' => $rules['ice'] ? $normalizeText($item['ice'] ?? null) : null,
            'toppings' => $toppings,
            'note' => $normalizeText($item['note'] ?? null),
        ];
    }

    // Tạo key từ option đã chuẩn hóa để tránh tách item sai biến thể.
    private function buildCartKey($productId, array $options): string
    {
        return implode('_', [
            $productId,
            $options['size'] ?? '-',
            $options['sugar'] ?? '-',
            $options['ice'] ?? '-',
            implode(',', $options['toppings'] ?? []),
        ]);
    }

    // Tính lại đơn giá sau khi loại các option không hợp lệ.
    private function calculateCartItemPrice(Product $product, array $options): float
    {
        $sizeExtra = 0;
        if (!empty($options['size'])) {
            $size = Size::where('name', $options['size'])->first();
            $sizeExtra = $size ? (float) $size->extra_price : 0;
        }

        $toppingPrice = 0;
        if (!empty($options['toppings'])) {
            $toppingPrice = (float) Extra::whereIn('name', $options['toppings'])->sum('price');
        }

        $discount = $product->status === 'available' ? ($this->offers->discounts()[$product->id] ?? 0) : 0;

        return $this->offers->price($product->price, $discount) + $sizeExtra + $toppingPrice;
    }

    // Làm sạch cart hiện tại để sửa ngay các item đã lưu sai trong session.
    private function normalizeCart(array $cart): array
    {
        if (empty($cart)) {
            return [];
        }

        $productIds = collect($cart)
            ->pluck('product_id')
            ->filter()
            ->unique()
            ->values();

        $products = Product::withoutSmoothies()->with('category')
            ->where('status', '!=', 'sold_out')
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $normalizedCart = [];

        foreach ($cart as $item) {
            if (isset($item['combo_key'])) {
                $key = $item['combo_key'];
                $combo = $this->breakfast->today()[$key] ?? null;
                if ($combo) {
                    $normalizedCart[$key] = $combo + ['qty' => $item['qty']];
                }
                continue;
            }

            $product = $products->get($item['product_id'] ?? null);
            if (!$product || $this->availability->soldOut($product->name, $product->category?->slug)) {
                continue;
            }

            $options = $this->normalizeCartOptions($product, is_array($item) ? $item : []);
            $cartKey = $this->buildCartKey($product->id, $options);
            $qty = max(1, (int) ($item['qty'] ?? 1));

            if (isset($normalizedCart[$cartKey])) {
                $normalizedCart[$cartKey]['qty'] += $qty;

                if (empty($normalizedCart[$cartKey]['note']) && !empty($options['note'])) {
                    $normalizedCart[$cartKey]['note'] = $options['note'];
                }

                continue;
            }

            $normalizedCart[$cartKey] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'price' => $this->calculateCartItemPrice($product, $options),
                'size' => $options['size'],
                'sugar' => $options['sugar'],
                'ice' => $options['ice'],
                'toppings' => $options['toppings'],
                'note' => $options['note'],
                'qty' => $qty,
                'image_url' => $product->image_url,
            ];
        }

        return $normalizedCart;
    }

    // Đọc cart từ session theo một chuẩn duy nhất để các API không bị lệch state.
    private function getNormalizedSessionCart(bool $persist = false): array
    {
        $cart = $this->normalizeCart(session()->get('cart', []));

        if ($persist) {
            session()->put('cart', $cart);
        }

        return $cart;
    }

    private function hasUnavailableBreakfastCombo(): bool
    {
        foreach (session()->get('cart', []) as $item) {
            if (isset($item['combo_key']) && !isset($this->breakfast->today()[$item['combo_key']])) {
                return true;
            }
        }

        return false;
    }

    // Tính badge/cart count từ cart đã normalize.
    private function getCartCount(array $cart): int
    {
        return array_sum(array_column($cart, 'qty'));
    }

    // Chuyển toàn bộ session cart thành order thật trong database.
    // Hàm này gom cả order, order item, extra và payment vào chung một transaction.
    private function createOrderFromCart(array $cart, float $total, array $orderData, ?array $paymentData = null): Order
    {
        return DB::transaction(function () use ($cart, $total, $orderData, $paymentData) {
            // Tạo record đơn hàng gốc với mặc định chung cho checkout của khách.
            $order = Order::create(array_merge([
                'user_id' => auth()->id(),
                'assigned_staff_id' => null,
                'voucher_id' => null,
                'status' => 'pending',
                'total_price' => $total,
                'discount_amount' => 0,
                'final_price' => $total,
                'note' => null,
            ], $orderData));

            // Mỗi item trong giỏ trở thành một dòng order item riêng.
            foreach ($cart as $item) {
                if (isset($item['combo_key'])) {
                    foreach ($item['components'] as $component) {
                        $order->items()->create($component + [
                            'quantity' => $item['qty'],
                            'note' => $item['name'],
                        ]);
                    }
                    continue;
                }

                // Gộp option của món vào note để staff/admin xem lại dễ hơn.
                $itemNoteParts = [];

                if (!empty($item['size'])) {
                    $itemNoteParts[] = 'Size: ' . $item['size'];
                }

                if (!empty($item['sugar'])) {
                    $itemNoteParts[] = 'Đường: ' . $item['sugar'];
                }

                if (!empty($item['ice'])) {
                    $itemNoteParts[] = 'Đá: ' . $item['ice'];
                }

                if (!empty($item['note'])) {
                    $itemNoteParts[] = 'Ghi chú: ' . $item['note'];
                }

                $orderItem = OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['qty'],
                    'unit_price' => $item['price'],
                    'note' => !empty($itemNoteParts) ? implode(' | ', $itemNoteParts) : null,
                ]);

                // Tách topping ra để lưu ở bảng order_item_extras.
                $toppings = is_array($item['toppings'] ?? null) ? $item['toppings'] : [];
                if (!empty($toppings)) {
                    $extras = Extra::whereIn('name', $toppings)->get()->keyBy('name');
                    $extraRows = [];

                    foreach ($toppings as $toppingName) {
                        $extra = $extras->get($toppingName);
                        if (!$extra) {
                            continue;
                        }

                        $extraRows[] = [
                            'order_item_id' => $orderItem->id,
                            'extra_id' => $extra->id,
                            'extra_name' => $extra->name,
                            'extra_price' => $extra->price,
                        ];
                    }

                    // Insert hàng loạt để giảm số query.
                    if (!empty($extraRows)) {
                        DB::table('order_item_extras')->insert($extraRows);
                    }
                }
            }

            // Tạo payment nếu flow checkout yêu cầu gắn thanh toán ngay khi tạo đơn.
            if ($paymentData) {
                Payment::create(array_merge([
                    'order_id' => $order->id,
                    'method' => 'bank_transfer',
                    'status' => 'pending',
                    'amount' => $total,
                    'paid_at' => null,
                    'ref_code' => null,
                ], $paymentData));

                if (($paymentData['status'] ?? null) === 'paid') {
                    app(SnackInventory::class)->deductSale($order);
                }
            }

            return $order;
        });
    }

    // Thêm sản phẩm đã chọn option vào session cart.
    public function add(Request $request)
    {
        // Chỉ khách đã đăng nhập mới được thêm món vào giỏ.
        if (!auth()->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        if ($request->boolean('buy_now') && $this->pendingQrOrderId(auth()->id())) {
            return response()->json([
                'success' => false,
                'pending_qr' => true,
                'message' => 'Vui lòng kiểm tra đơn QR đang chờ xác nhận trong giỏ hàng trước khi mua thêm.',
            ], 422);
        }

        // Lấy sản phẩm từ database để chắc chắn id hợp lệ.
        $product = Product::withoutSmoothies()->with('category')->find($request->product_id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found'
            ], 404);
        }

        if ($product->status === 'sold_out' || $this->availability->soldOut($product->name, $product->category?->slug)) {
            return response()->json(['success' => false, 'message' => 'Món này đã hết hàng.'], 422);
        }

        // Chặn thêm vào giỏ nếu sản phẩm đang tạm ngưng.
        if ($product->status !== 'available') {
            return response()->json([
                'success' => false,
                'message' => 'Món này đang tạm ngưng, vui lòng chọn món khác.'
            ], 422);
        }

        $cart = $this->getNormalizedSessionCart(true);
        $options = $this->normalizeCartOptions($product, $request->all());
        $cartKey = $this->buildCartKey($request->product_id, $options);
        $price = $this->calculateCartItemPrice($product, $options);

        // Kiểm tra giới hạn số lượng (tối đa 10 sản phẩm)
        $newQty = $request->qty;
        if (isset($cart[$cartKey])) {
            $newQty += $cart[$cartKey]['qty'];
        }

        if ($newQty > 10) {
            return response()->json([
                'success' => false,
                'message' => 'Số lượng sản phẩm này không được vượt quá 10!',
                'is_limit_exceeded' => true,
                'support_url' => route('support')
            ], 400);
        }

        // Nếu biến thể món đã có trong giỏ thì cộng dồn số lượng.
        if (isset($cart[$cartKey])) {
            $cart[$cartKey]['qty'] += $request->qty;
        } else {
            // Nếu chưa có thì tạo mới một dòng trong session cart.
            $cart[$cartKey] = [
                'product_id' => $request->product_id,
                'name' => $product->name,
                'price' => $price,
                'size' => $options['size'],
                'sugar' => $options['sugar'],
                'ice' => $options['ice'],
                'toppings' => $options['toppings'],
                'note' => $options['note'],
                'qty' => $request->qty,
                'image_url' => $product->image_url,
            ];
        }

        // Ghi cart mới vào session.
        session()->put('cart', $cart);

        // Tính badge số lượng món để update UI.
        $cartCount = $this->getCartCount($cart);

        // Nếu frontend gọi AJAX thì trả JSON để update popup/cart badge mà không reload.
        if ($request->expectsJson() || $request->isJson() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã thêm vào giỏ hàng!',
                'cart_count' => $cartCount,
            ]);
        }

        // Request thường thì chuyển về trang cart.
        return redirect('/cart');
    }

    public function addBreakfastCombo(Request $request)
    {
        $data = $request->validate(['combo_key' => 'required|string']);
        $combo = $this->breakfast->today()[$data['combo_key']] ?? null;
        if (!$combo) {
            return back()->with('breakfast_error', 'Combo này đã hết hoặc nằm ngoài khung giờ bán 08:00–12:00.');
        }

        $cart = $this->getNormalizedSessionCart();
        $key = $combo['combo_key'];
        $quantity = ($cart[$key]['qty'] ?? 0) + 1;

        if ($quantity > 10) {
            return back()->with('breakfast_error', 'Bạn có thể đặt tối đa 10 phần cho mỗi combo.');
        }

        $cart[$key] = $combo + ['qty' => $quantity];
        session()->put('cart', $cart);

        return redirect()->route('cart.index');
    }

    // Hiển thị trang cart hiện tại từ session.
    public function index()
    {
        // Mỗi lần mở cart đều đồng bộ lại trạng thái đơn QR cũ trước.
        $this->syncPendingQrOrderCart();

        $cart = $this->getNormalizedSessionCart(true);
        $cartCount = $this->getCartCount($cart);
        $total = $this->calculateCartTotal($cart);
        $userPoints = auth()->check() ? (int) auth()->user()->loyalty_points : 0;
        $pendingQrOrderId = $this->pendingQrOrderId(auth()->id());
        if ($pendingQrOrderId) {
            session()->put('pending_qr_order_id', $pendingQrOrderId);
        }
        $nextOrderNumber = $pendingQrOrderId ?? (((int) Order::max('id')) + 1);

        $holidaySurchargePercent = HolidaySurcharge::percentToday();

        return view('cart', compact('cart', 'cartCount', 'total', 'userPoints', 'nextOrderNumber', 'holidaySurchargePercent', 'pendingQrOrderId'));
    }

    // Xóa một item khỏi cart theo key biến thể.
    public function remove($id)
    {
        if (!auth()->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        $cart = $this->getNormalizedSessionCart(true);

        if (isset($cart[$id])) {
            unset($cart[$id]);
            session()->put('cart', $cart);
        }

        // Trả cart mới cho frontend nếu đây là request AJAX.
        if (request()->expectsJson() || request()->isJson() || request()->wantsJson()) {
            $cart = $this->getNormalizedSessionCart(true);
            $total = $this->calculateCartTotal($cart);
            $cartCount = $this->getCartCount($cart);

            return response()->json([
                'success' => true,
                'cart' => $cart,
                'total' => $total,
                'cart_count' => $cartCount
            ]);
        }

        return redirect('/cart');
    }

    // Xóa toàn bộ giỏ hàng khi khách chọn chuyển sang trang hỗ trợ.
    public function clearForSupport(Request $request)
    {
        if (!auth()->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        session()->forget(['cart', 'pending_qr_order_id']);

        return response()->json([
            'success' => true,
            'message' => 'Đã làm mới giỏ hàng.',
            'cart_count' => 0,
        ]);
    }

    // Cập nhật số lượng của một item trong giỏ.
    public function update(Request $request, $key)
    {
        if (!auth()->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        $cart = $this->getNormalizedSessionCart(true);

        // Nếu item tồn tại thì cập nhật qty hoặc xóa khi qty <= 0.
        if (isset($cart[$key])) {
            $qty = (int) $request->input('qty', 1);

            // Kiểm tra giới hạn (tối đa 10)
            if ($qty > 10) {
                if ($request->expectsJson() || $request->isJson() || $request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Số lượng sản phẩm này không được vượt quá 10!',
                        'is_limit_exceeded' => true,
                        'support_url' => route('support')
                    ], 400);
                }
                return back()->with('error', 'Số lượng sản phẩm này không được vượt quá 10!');
            }

            if ($qty > 0) {
                $cart[$key]['qty'] = $qty;
                session()->put('cart', $cart);
            } else {
                unset($cart[$key]);
                session()->put('cart', $cart);
            }
        }

        // AJAX sẽ nhận lại cart/tổng tiền mới để render lại ngay.
        if ($request->expectsJson() || $request->isJson() || $request->wantsJson()) {
            $cart = $this->getNormalizedSessionCart(true);
            $total = $this->calculateCartTotal($cart);
            $cartCount = $this->getCartCount($cart);

            return response()->json([
                'success' => true,
                'cart' => $cart,
                'total' => $total,
                'cart_count' => $cartCount
            ]);
        }

        return redirect('/cart');
    }

    // Xác nhận thanh toán tiền mặt tại quầy.
    public function confirmCashPayment(Request $request)
    {
        if (!auth()->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        if ($this->hasUnavailableBreakfastCombo()) {
            return response()->json(['success' => false, 'message' => 'Combo bữa sáng đã hết. Vui lòng tải lại giỏ hàng trước khi đặt đơn.'], 422);
        }

        $cart = $this->getNormalizedSessionCart(true);

        if (empty($cart)) {
            return response()->json([
                'success' => false,
                'message' => 'Giỏ hàng đang trống.'
            ], 422);
        }

        return DB::transaction(function () use ($request, $cart) {
            $user = auth()->user()->newQuery()->lockForUpdate()->findOrFail(auth()->id());
            if ($pendingOrderId = $this->pendingQrOrderId($user->id)) {
                return $this->pendingQrCheckoutResponse($pendingOrderId);
            }
            $subtotal = $this->calculateCartTotal($cart);
            $holidaySurcharge = HolidaySurcharge::amount($subtotal);
            $baseTotal = $subtotal + $holidaySurcharge;
            $usePoints = $request->boolean('use_points');
            $pointsUsed = $usePoints ? LoyaltyPoints::discount($baseTotal, (int) $user->loyalty_points) : 0;
            if ($usePoints && $pointsUsed === 0) {
                return response()->json(['success' => false, 'message' => 'Bạn chưa đủ điểm để giảm 10% giá trị đơn hàng.'], 422);
            }
            $pointsEarned = LoyaltyPoints::earned($baseTotal);
            $finalTotal = max(0, $baseTotal - $pointsUsed);
            if ($request->has('expected_total') && $request->integer('expected_total') !== (int) round($finalTotal)) {
                return response()->json(['success' => false, 'message' => 'Số tiền đã thay đổi. Vui lòng tải lại giỏ hàng để kiểm tra.'], 422);
            }

            // Đơn tiền mặt được xem là đã xác nhận và đã thanh toán ngay.
            $order = $this->createOrderFromCart($cart, $baseTotal, [
                'status' => 'confirmed',
                'discount_amount' => $pointsUsed,
                'holiday_surcharge' => $holidaySurcharge,
                'points_used' => $pointsUsed,
                'points_earned' => $pointsEarned,
                'final_price' => $finalTotal,
                'note' => 'Thanh toán tiền mặt tại quầy - đơn hàng đã được xác nhận',
            ], [
                'method' => 'cash',
                'status' => 'paid',
                'amount' => $finalTotal,
                'paid_at' => now(),
            ]);

            $user->loyalty_points = $user->loyalty_points - $pointsUsed + $pointsEarned;
            $user->save();

            // Đồng bộ báo cáo doanh thu vì đây là đơn đã paid.
            $this->syncDailyRevenueSnapshots();

            // Xóa cart khỏi session sau khi checkout thành công.
            session()->forget(['cart', 'pending_qr_order_id']);

            $msg = 'Thanh toán thành công!';
            if ($pointsUsed > 0) {
                $msg .= ' Đã dùng ' . number_format($pointsUsed, 0, ',', '.') . ' điểm, tiết kiệm ' . number_format($pointsUsed, 0, ',', '.') . 'đ.';
            }

            return response()->json([
                'success' => true,
                'message' => $msg,
                'order_id' => $order->id,
                'cart_count' => 0,
                'redirect_url' => route('orders.review', $order->id)
            ]);
        });
    }

    // Gửi yêu cầu xác nhận thanh toán QR cho staff kiểm tra thủ công.
    public function confirmQrPayment(Request $request)
    {
        if (!auth()->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        if ($this->hasUnavailableBreakfastCombo()) {
            return response()->json(['success' => false, 'message' => 'Combo bữa sáng đã hết. Vui lòng tải lại giỏ hàng trước khi đặt đơn.'], 422);
        }

        $cart = $this->getNormalizedSessionCart(true);

        if (empty($cart)) {
            return response()->json([
                'success' => false,
                'message' => 'Giỏ hàng đang trống.'
            ], 422);
        }

        return DB::transaction(function () use ($request, $cart) {
            $user = auth()->user()->newQuery()->lockForUpdate()->findOrFail(auth()->id());
            if ($pendingOrderId = $this->pendingQrOrderId($user->id)) {
                return $this->pendingQrCheckoutResponse($pendingOrderId);
            }
            $subtotal = $this->calculateCartTotal($cart);
            $holidaySurcharge = HolidaySurcharge::amount($subtotal);
            $baseTotal = $subtotal + $holidaySurcharge;
            $qrNote = trim((string) $request->input('qr_note', ''));
            $usePoints = $request->boolean('use_points');
            $pointsUsed = $usePoints ? LoyaltyPoints::discount($baseTotal, (int) $user->loyalty_points) : 0;
            if ($usePoints && $pointsUsed === 0) {
                return response()->json(['success' => false, 'message' => 'Bạn chưa đủ điểm để giảm 10% giá trị đơn hàng.'], 422);
            }
            $finalTotal = max(0, $baseTotal - $pointsUsed);
            if ($request->has('expected_total') && $request->integer('expected_total') !== (int) round($finalTotal)) {
                return response()->json(['success' => false, 'message' => 'Số tiền đã thay đổi. Nếu bạn đã chuyển khoản, vui lòng liên hệ nhân viên để đối chiếu.'], 422);
            }

            // Đơn QR ban đầu chỉ ở trạng thái pending cho tới khi staff đối chiếu payment thành công.
            $order = $this->createOrderFromCart($cart, $baseTotal, [
                'status' => 'pending',
                'discount_amount' => $pointsUsed,
                'holiday_surcharge' => $holidaySurcharge,
                'points_used' => $pointsUsed,
                'final_price' => $finalTotal,
                'note' => $qrNote !== ''
                    ? 'Khách đã gửi xác nhận chuyển khoản QR. Mã tham chiếu: ' . $qrNote
                    : 'Khách đã gửi xác nhận chuyển khoản QR.',
            ], [
                'method' => 'bank_transfer',
                'status' => 'pending',
                'amount' => $finalTotal,
                'ref_code' => $qrNote !== '' ? $qrNote : null,
            ]);

            // Nếu dùng điểm, trừ ngay khi gửi đơn (trước khi QR được xác nhận) để tránh dùng 2 lần.
            if ($pointsUsed > 0) {
                $user->loyalty_points = max(0, $user->loyalty_points - $pointsUsed);
                $user->save();
            }

            // Lưu id đơn đang chờ để frontend có thể poll trạng thái xác nhận.
            session()->put('pending_qr_order_id', $order->id);

            return response()->json([
                'success' => true,
                'message' => 'Đã gửi yêu cầu xác nhận. Nhân viên sẽ kiểm tra và xác nhận sau khi đối chiếu thanh toán QR của bạn.',
                'order_id' => $order->id,
                'cart_count' => $this->getCartCount($cart),
            ]);
        });
    }

    // Frontend gọi API này theo chu kỳ để biết đơn QR đã được duyệt chưa.
    public function qrPaymentStatus(Request $request)
    {
        if (!auth()->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        $pendingOrderId = $this->pendingQrOrderId(auth()->id()) ?? session('pending_qr_order_id');

        // Không có đơn QR chờ trong session thì frontend dừng trạng thái chờ.
        if (!$pendingOrderId) {
            $cart = $this->getNormalizedSessionCart(true);

            return response()->json([
                'success' => true,
                'has_pending_qr' => false,
                'paid' => false,
                'cart_count' => $this->getCartCount($cart),
            ]);
        }

        $order = Order::where('user_id', auth()->id())->with('payment')->find($pendingOrderId);
        $payment = $order?->payment;

        // Nếu payment không tồn tại nữa thì xóa cờ pending trong session để tránh treo UI.
        if (!$payment || $payment->method !== 'bank_transfer' || !in_array($payment->status, ['pending', 'paid'], true)
            || in_array($order->status, ['cancelled', 'failed'], true)) {
            session()->forget('pending_qr_order_id');
            $cart = $this->getNormalizedSessionCart(true);

            return response()->json([
                'success' => true,
                'has_pending_qr' => false,
                'paid' => false,
                'cart_count' => $this->getCartCount($cart),
            ]);
        }

        // Khi staff xác nhận payment thành paid, frontend được báo để redirect lịch sử đơn.
        if ($payment->status === 'paid') {
            DB::table('carts')->where('user_id', auth()->id())->delete();
            session()->forget(['cart', 'pending_qr_order_id']);

            return response()->json([
                'success' => true,
                'has_pending_qr' => false,
                'paid' => true,
                'cart_count' => 0,
                'redirect_url' => route('orders.review', $pendingOrderId),
                'message' => 'Đơn hàng của bạn đã được nhân viên xác nhận thanh toán.',
            ]);
        }

        // Trường hợp còn pending thì frontend tiếp tục giữ popup/trạng thái chờ xác nhận.
        session()->put('pending_qr_order_id', $pendingOrderId);
        $cart = $this->getNormalizedSessionCart(true);

        return response()->json([
            'success' => true,
            'has_pending_qr' => true,
            'paid' => false,
            'cart_count' => $this->getCartCount($cart),
        ]);
    }
}
