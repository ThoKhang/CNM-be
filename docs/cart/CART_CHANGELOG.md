# Thay đổi UC07

## Phiên bản đầu

- Thêm đủ chín endpoint dưới `/api/v1/cart`, dùng quy ước tên trường tiếng Việt không dấu và ID dạng chuỗi.
- Dùng lại SQL nền MySQL, thêm hai cột cho chi tiết giỏ và bảng token chuẩn Sanctum để chạy Postman với quyền `cart`. Migration lên bảo toàn các dòng giỏ cũ.
- Bổ sung kiểm thử HTTP, số học, số truy vấn và gửi đồng thời trên MySQL thử.

| Nhóm | Tệp thay đổi |
| --- | --- |
| Routes và cấu hình | `api/routes/api.php`, `api/bootstrap/app.php` |
| HTTP | `api/app/Http/Controllers/Api/V1/CartController.php`, `api/app/Http/Middleware/EnsureCartCustomer.php`, `api/app/Http/Requests/Cart/{AddCartItem,UpdateCartItem,UpdateItemSelection,UpdateCartSelection}Request.php`, `api/app/Http/Resources/{Cart,CartItem}Resource.php` |
| Model và service | `api/app/Models/{User,Cart,CartItem,Product,ProductVariant,ProductImage}.php`, `api/app/Services/Cart/{CartService,CartTotals,CartException}.php` |
| Migration | `api/database/migrations/2026_12_21_000001_add_selection_and_price_to_cart_items.php`, `api/database/migrations/2026_12_21_000002_create_personal_access_tokens_table.php` |
| Kiểm thử | `compose.cart-test.yaml`, `api/tests/Feature/{CartAccessTest,CartTest,CartConcurrencyTest}.php`, `api/tests/Unit/CartTotalsTest.php`, `api/tests/Support/{CartDatabaseTestCase,cart-request}.php` |
| Bàn giao | `docs/README.md`, `docs/08-hop-dong-api.md`, sáu tài liệu trong `docs/cart/` và `docs/cart/CART.postman_collection.json` |
