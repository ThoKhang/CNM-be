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

Chạy riêng hai nhóm test từ gốc `CNM-be`.

```sh
docker compose exec api php artisan test --filter=UserTest
docker compose exec api php artisan test --filter=AccountModelsTest
```

`UserTest` kiểm tra ánh xạ và các trường được bảo vệ trong bộ nhớ. `AccountModelsTest` kiểm tra DB và tài khoản MySQL thực tế trước khi ghi, dùng `DatabaseTransactions` để hoàn tác từng ca. Không cần xóa bảng hoặc chạy lại migration.
