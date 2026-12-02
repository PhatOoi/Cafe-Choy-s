# Bản đồ code Cafe Choy's

Tài liệu này là điểm bắt đầu để đọc dự án. Các sơ đồ dùng cú pháp Mermaid và có thể xem trực tiếp trên GitHub, VS Code (Markdown Preview Mermaid Support) hoặc mermaid.live.

## 1. Nhìn toàn hệ thống trong một sơ đồ

```mermaid
flowchart LR
    Browser[Trình duyệt]
    Routes[routes/web.php]
    MW[Middleware<br/>auth / admin / staff<br/>QR sync / last seen]

    subgraph Controllers[Controller]
        PublicC[Menu, Search, Login,<br/>Register, Profile]
        CartC[Cart + OrderHistory]
        StaffC[StaffController]
        AdminC[AdminController]
        ChatC[ChatController]
        AiC[AiChatController]
    end

    subgraph Domain[Model và nghiệp vụ]
        Catalog[Category / Product<br/>Size / Extra]
        Sales[CartItem / Order<br/>OrderItem / Payment]
        People[User / UserRole<br/>Address]
        Workforce[WorkSchedule / Overtime]
        Finance[DailyRevenue / MonthlyProfit]
        Stock[Ingredient / Withdrawal]
        Chat[ChatMessage]
    end

    subgraph Services[Dịch vụ hỗ trợ]
        Gemini[GeminiService]
        AiSnapshot[AiMenuSnapshotService]
        Revenue[DailyRevenueSnapshotService]
    end

    Views[Blade views]
    DB[(MySQL)]
    External[Gemini API / QR payment]

    Browser --> Routes --> MW --> Controllers
    Controllers --> Domain --> DB
    Controllers --> Services
    Controllers --> Views --> Browser
    Gemini --> External
    AiSnapshot --> DB
    Revenue --> DB
    MW --> External
```

Luồng Laravel chung luôn là:

`URL -> routes/web.php -> middleware -> controller -> model/service -> database -> Blade/JSON -> trình duyệt`

## 2. Phân vùng chức năng

```mermaid
flowchart TB
    App[Cafe Choy's]
    App --> Guest[Khách chưa đăng nhập]
    App --> Customer[Khách hàng đã đăng nhập]
    App --> Staff[Nhân viên]
    App --> Admin[Quản trị viên]
    App --> Background[Tác vụ nền]

    Guest --> G1[Trang chủ / menu / tìm kiếm]
    Guest --> G2[Đăng nhập / đăng ký / quên mật khẩu]
    Guest --> G3[AI widget công khai]

    Customer --> C1[Giỏ hàng / thanh toán]
    Customer --> C2[Lịch sử và hủy đơn]
    Customer --> C3[Hồ sơ / điểm thành viên]
    Customer --> C4[Chat hỗ trợ / AI chat]

    Staff --> S1[Xử lý và tạo đơn tại quán]
    Staff --> S2[Xác nhận thanh toán / hóa đơn]
    Staff --> S3[Ca làm / tăng ca]
    Staff --> S4[Doanh thu / trạng thái món]
    Staff --> S5[Trả lời chat khách]

    Admin --> A1[Dashboard / báo cáo]
    Admin --> A2[Sản phẩm / danh mục]
    Admin --> A3[Người dùng]
    Admin --> A4[Kho nguyên liệu]
    Admin --> A5[Lịch làm / bảng lương]
    Admin --> A6[Chi phí / lợi nhuận]

    Background --> B1[Snapshot menu cho AI]
    Background --> B2[Snapshot doanh thu]
    Background --> B3[Xóa chat và đơn cũ]
```

## 3. Bản đồ route đến code

Dự án hiện đăng ký **122 route**. Nơi tra cứu chính xác nhất là `routes/web.php`; chạy `php artisan route:list` để xem danh sách thực tế.

| Khu vực | Middleware | Controller chính | View chính |
| --- | --- | --- | --- |
| Công khai | `web` | `MenuController`, `SearchController`, controller auth | `home`, `menu`, `login`, `search-result` |
| Khách hàng | `auth` | `CartController`, `OrderHistoryController`, `ProfileController` | `cart`, `payment`, `order-history`, `profile` |
| Staff | `auth`, `staff` | `StaffController`, `ChatController` | `resources/views/staff/*` |
| Admin | `auth`, `admin` | `AdminController` | `resources/views/admin/*` |
| AI | công khai hoặc `auth` tùy route | `AiChatController` | widget hoặc `ai-chat` |

Middleware được gắn alias và gắn toàn cục cho nhóm web tại `bootstrap/app.php`.

## 4. Luồng đặt hàng và thanh toán

```mermaid
sequenceDiagram
    actor KH as Khách hàng
    participant Menu as menu.blade.php
    participant Cart as CartController
    participant DB as MySQL
    participant Pay as Thanh toán
    participant Staff as StaffController

    KH->>Menu: Chọn món, size, extra
    Menu->>Cart: POST /cart/add
    Cart->>DB: Lưu/cập nhật cart item
    KH->>Cart: Mở giỏ và checkout
    alt Tiền mặt
        Cart->>DB: Tạo Order + OrderItem + Payment
        Cart-->>KH: Đơn chờ xác nhận
    else QR
        Cart->>Pay: Tạo/yêu cầu giao dịch QR
        Cart->>DB: Tạo đơn và payment pending
        Pay-->>Cart: Trạng thái thanh toán
        Cart->>DB: Đồng bộ payment/order
    end
    Staff->>DB: Xem và nhận đơn
    Staff->>DB: Cập nhật trạng thái đơn
    KH->>DB: Theo dõi tại lịch sử đơn
```

Trạng thái đơn hợp lệ được quy định trong `app/Models/Order.php`:

```mermaid
stateDiagram-v2
    [*] --> pending
    pending --> confirmed
    pending --> cancelled
    confirmed --> processing
    confirmed --> cancelled
    processing --> ready
    ready --> delivered
    delivering --> delivered
    delivered --> [*]
    cancelled --> [*]
    failed --> [*]
```

Khách chỉ tự hủy khi đơn đang ở `pending` hoặc `confirmed`.

## 5. Quan hệ dữ liệu cốt lõi

```mermaid
erDiagram
    USER_ROLE ||--o{ USER : has
    USER ||--o{ ADDRESS : owns
    USER ||--o{ CART_ITEM : owns
    USER ||--o{ ORDER : places
    USER ||--o{ ORDER : assigned_staff
    USER ||--o{ CHAT_MESSAGE : owns
    USER ||--o{ WORK_SCHEDULE : registers
    USER ||--o{ OVERTIME : requests

    CATEGORY ||--o{ PRODUCT : contains
    PRODUCT ||--o{ CART_ITEM : selected
    PRODUCT ||--o{ ORDER_ITEM : snapshots
    PRODUCT }o--o{ EXTRA : supports

    ORDER ||--|{ ORDER_ITEM : contains
    ORDER ||--o| PAYMENT : has
    ORDER }o--o| ADDRESS : delivers_to
    ORDER_ITEM }o--o{ EXTRA : snapshots

    INGREDIENT ||--o{ INGREDIENT_WITHDRAWAL : withdrawn
```

Lưu ý: `unit_price`, tên và giá extra trong chi tiết đơn là dữ liệu chụp tại lúc đặt, giúp đơn cũ không đổi khi admin sửa giá menu.

## 6. Luồng staff và admin

```mermaid
flowchart LR
    StaffUI[resources/views/staff]
    StaffController --> Orders[(orders / payments)]
    StaffController --> Schedule[(work schedules / overtimes)]
    StaffController --> Revenue[(daily revenues)]
    StaffController --> Products[(products)]
    StaffUI <--> StaffController

    AdminUI[resources/views/admin]
    AdminController --> Orders
    AdminController --> Catalog[(categories / products)]
    AdminController --> Users[(users / roles)]
    AdminController --> Inventory[(ingredients / withdrawals)]
    AdminController --> Schedule
    AdminController --> Profit[(monthly profits / payroll)]
    AdminUI <--> AdminController
```

`AdminController.php` và `StaffController.php` là hai file lớn nhất, chứa nhiều module trong cùng một lớp. Khi tìm một chức năng, nên tìm tên route trước rồi nhảy đến method controller tương ứng.

## 7. AI và chat hỗ trợ là hai hệ thống khác nhau

```mermaid
flowchart TB
    User[Người dùng]

    User --> Widget[AI widget / AI chat]
    Widget --> AiController[AiChatController]
    AiController --> Gemini[GeminiService]
    Gemini --> Snapshot[JSON snapshot menu và dữ liệu quán]
    Gemini --> Api[Gemini API]

    User --> HumanChat[Chat hỗ trợ]
    HumanChat --> ChatController
    ChatController --> Messages[(chat_messages)]
    Staff[Nhân viên] --> ChatController

    Observer[AiMenuSnapshotObserver] --> SnapshotService[AiMenuSnapshotService]
    SnapshotService --> Snapshot
```

- AI chat trả lời tự động bằng Gemini và dữ liệu snapshot.
- Chat hỗ trợ lưu tin nhắn giữa khách và nhân viên trong `chat_messages`.

## 8. Tác vụ tự động

```mermaid
flowchart LR
    Scheduler[Laravel Scheduler]
    Scheduler --> PruneChat[Xóa chat cũ]
    Scheduler --> Commands[Artisan commands]
    Commands --> PruneOrders[PruneOldOrders]
    Commands --> RefreshAI[RefreshAiDbJson]
    RefreshAI --> AiSnapshot[AiMenuSnapshotService]
```

Điểm vào nằm ở `routes/console.php`, `app/Console/Commands/` và `app/Console/Kernel.php`.

## 9. Thứ tự đọc code nhanh nhất

1. `routes/web.php`: biết hệ thống có những màn hình và API nào.
2. `bootstrap/app.php`: biết middleware nào chạy trước controller.
3. Controller của chức năng cần tìm: lần theo method được route gọi.
4. Model được controller dùng: hiểu quan hệ và quy tắc nghiệp vụ.
5. Blade tương ứng: hiểu dữ liệu được hiển thị/gửi lên thế nào.
6. Migration tương ứng: hiểu cấu trúc bảng thật.
7. Service, observer và command: hiểu phần tự động hoặc dùng lại nhiều nơi.

Ví dụ muốn hiểu “khách đặt món”:

`routes/web.php` -> `CartController.php` -> `CartItem.php`, `Order.php`, `OrderItem.php`, `Payment.php` -> `cart.blade.php` -> các migration `carts`, `orders`, `order_items`, `payments`.

## 10. Cây thư mục nên nhớ

```text
app/
├── AI/                    # Tích hợp Gemini
├── Console/Commands/      # Lệnh và tác vụ định kỳ
├── Http/
│   ├── Controllers/       # Nhận request, điều phối nghiệp vụ
│   └── Middleware/        # Xác thực, phân quyền, đồng bộ
├── Models/                # Entity và quan hệ Eloquent
├── Observers/             # Phản ứng khi dữ liệu model thay đổi
├── Providers/             # Đăng ký observer/service khi app khởi động
└── Support/               # Dịch vụ nghiệp vụ dùng lại
database/
├── migrations/            # Lịch sử cấu trúc database
└── seeders/               # Dữ liệu mẫu
resources/views/
├── admin/                 # Giao diện admin
├── staff/                 # Giao diện nhân viên
└── *.blade.php            # Giao diện khách hàng/công khai
routes/                    # Bảng ánh xạ URL -> code
public/                    # CSS, JS, ảnh và audio phục vụ trực tiếp
tests/                     # Test tự động
```

## 11. Các điểm dễ nhầm khi đọc

- Route `/cart`, `/profile` và `/test-db` xuất hiện lặp ở các đoạn khác nhau trong `routes/web.php`; `php artisan route:list` mới là kết quả đăng ký cuối cùng cần tin cậy.
- Các route `/revenue`, `/revenue/day`, `/revenue/month`, `/revenue/year` nằm ngoài nhóm middleware admin trong file route hiện tại.
- `AdminController` và `StaffController` gom nhiều trách nhiệm, nên không nên đọc tuần tự từ đầu đến cuối; hãy đi từ route đến đúng method.
- `public/css` và `public/js` chứa cả code dự án lẫn thư viện/theme bên thứ ba. Logic backend chính không nằm ở đó.
- File `docs/PROJECT_FILE_MAP.md` là danh mục file cũ; tài liệu này ưu tiên mô tả quan hệ và luồng chạy hiện tại.

## 12. Lệnh tra cứu hữu ích

```powershell
# Xem toàn bộ URL và controller tương ứng
php artisan route:list

# Tìm route theo khu vực
php artisan route:list --path=admin
php artisan route:list --path=staff

# Tìm nơi một model hoặc method được dùng
rg "Order::|function updateStatus" app routes resources

# Xem migration đã chạy
php artisan migrate:status

# Chạy test
php artisan test
```
