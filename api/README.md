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

## Tài khoản mẫu

Sau khi chạy migration, dùng `php artisan db:seed` trong môi trường `local` hoặc `testing`. Seeder nhận diện tài khoản theo email và khôi phục thông tin đăng nhập, vai trò, trạng thái hoạt động và xác thực email khi chạy lại. Các mật khẩu dưới đây chỉ dùng để phát triển và kiểm thử.

| Vai trò | Tên đăng nhập | Email | Mật khẩu dev |
|---|---|---|---|
| Quản trị viên | `admin` | `admin@shop.test` | `XeDapDev!2026` |
| Khách hàng | `khach01` | `khach01@shop.test` | `XeDapDev!2026` |
| Khách hàng | `khach02` | `khach02@shop.test` | `XeDapDev!2026` |

Migration cấp tên `user_<ma_nguoi_dung>` cho tài khoản cũ. Tên đăng nhập dài từ 1 đến 50 ký tự, không chứa khoảng trắng hay `@` và phải duy nhất theo collation `utf8mb4_0900_ai_ci`.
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

Các test HTTP mô phỏng truy vấn MySQL của health, dùng session và cache trong bộ nhớ. Test SPA gửi origin của FE và kiểm tra CORS, cookie phiên và `XSRF-TOKEN`. PHPUnit dùng [mẫu testing](.env.testing.example) nếu chưa có `.env.testing`.

### Kiểm thử model tài khoản

Bộ test đầy đủ cần MySQL thật cho [AccountModelsTest](tests/Feature/AccountModelsTest.php). Trên máy mới, tạo DB `shop_xe_dap_test`, cấp quyền riêng cho `shop_test` và nạp 01 rồi 02 theo [hướng dẫn MySQL](../docs/10-cai-dat-mysql.md). Sao chép mẫu thành `api/.env.testing` và điền `DB_TEST_PASSWORD`. Trong Docker, PHPUnit dùng `db:3306` do Compose cung cấp.

Khi MySQL đã chạy, áp dụng migration và seed vào **DB thử** từ gốc `CNM-be`. Lệnh chỉ định rõ môi trường, DB và tài khoản để tránh các giá trị phát triển mà Compose truyền vào container.

```sh
docker compose -f compose.yaml -f compose.dev.yaml run --rm -T --no-deps -e APP_ENV=testing -e DB_DATABASE=shop_xe_dap_test -e DB_USERNAME=shop_test -e DB_URL= api php artisan migrate --seed --env=testing
```

Chạy riêng từng nhóm test khi container API development đang chạy.

```sh
docker compose exec api php artisan test --filter=UserTest
docker compose exec api php artisan test --filter=AccountModelsTest
docker compose exec api php artisan test --filter=UsernameTest
```

`UserTest` kiểm tra ánh xạ và các trường được bảo vệ trong bộ nhớ. `AccountModelsTest` kiểm tra quan hệ Eloquent. `UsernameTest` kiểm tra ràng buộc tên đăng nhập và chạy seeder hai lần. Hai nhóm test MySQL dùng `DatabaseTransactions` để hoàn tác từng ca.
