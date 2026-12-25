# API Laravel của shop xe đạp

[Chạy bằng Docker hoặc PHP cục bộ](../docs/10-cai-dat-mysql.md) · [Hợp đồng API](../docs/08-hop-dong-api.md)

Laravel 13 dùng MySQL và Sanctum với phiên đăng nhập của SPA. Đặt route trong [routes/api.php](routes/api.php). Tiền tố `/api/v1` được gắn ở [bootstrap/app.php](bootstrap/app.php). Giao diện React nằm ở repo CNM.

| Route GET | Kết quả |
| --- | --- |
| `/` | Tên API và đường dẫn kiểm tra |
| `/up` | Laravel khởi động được |
| `/api/v1/health` | HTTP 200 nếu truy cập được bảng đại diện cho shop và RAG, HTTP 503 khi truy vấn gặp lỗi |
| `/sanctum/csrf-cookie` | HTTP 204 và cookie CSRF cho SPA |

Đã có [EmbeddingService](app/Services/Rag/EmbeddingService.php) và lệnh [rag:embed](../docs/06-chatbot-rag.md#thu-embedding). Các API đăng ký, đăng nhập, bán hàng và chat còn trong kế hoạch. Model [User](app/Models/User.php) ánh xạ bảng `nguoi_dung` và ẩn `mat_khau`. Bảng nghiệp vụ và bảng RAG được tạo từ hai file trong [database/mysql](../database/mysql). Migration trong thư mục này quản lý các thay đổi tiếp theo.

## Gọi API bằng Swagger UI

Khi backend chạy với `APP_ENV=local`, mở [Swagger UI](http://localhost:8080/api/documentation). Mở `GET /health` rồi chọn **Try it out** và **Execute**. Với các API giỏ hàng, chọn **Authorize** và dán token Sanctum của khách hàng có quyền `cart`. Xem [cách tạo token cho tài khoản kiểm thử](../docs/cart/CART_API_DOCUMENTATION.md#chạy-backend-và-postman).

## Kiểm tra khi phát triển

**Dùng Docker** theo [hướng dẫn development](../README.md). Chạy `docker compose exec api php artisan test` từ `CNM-be`. Container dùng cấu hình của `CNM-be/.env`.

**Dùng PHP cục bộ** từ thư mục `CNM-be/api` với PHP 8.4 đã bật `pdo_mysql` và `intl`. Chạy các lệnh sau.

```sh
composer install
php artisan route:list
php vendor/bin/phpunit
php vendor/bin/pint --test
```

Bốn bài kiểm thử ban đầu kiểm tra model, CORS và phản hồi health khi truy vấn thành công hoặc lỗi. Bài kiểm tra HTTP mô phỏng truy vấn MySQL. Để kiểm tra DB thực, khởi động Compose từ `CNM-be`, gọi [health](http://localhost:8080/api/v1/health) và chạy `docker compose exec api php artisan db:show --database=mysql`.

Khi viết test có dữ liệu, tạo DB `shop_xe_dap_test` và user `shop_test` riêng theo [hướng dẫn MySQL](../docs/10-cai-dat-mysql.md). Không dùng quy trình tự xóa bảng vì migration Laravel chỉ tạo phần bổ sung sau SQL nền.
