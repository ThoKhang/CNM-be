# Cài MySQL cho shop xe đạp và kết nối Laravel

[Mục lục](README.md) · [Cấu hình Docker](../compose.yaml) · [Laravel](../api/README.md)

Xem [README của backend](../README.md) để lấy mã từ Git hoặc bản ZIP. Mở terminal trong thư mục `CNM-be` chứa `compose.yaml` và `Dockerfile`.

| Trường hợp | Làm theo |
| --- | --- |
| Thành viên mới hoặc máy đã chạy trước đây | Mục 1. Khi API trả về `ok` là đã xong |
| Muốn xem hoặc sửa dữ liệu bằng Workbench | Mục 2, tùy chọn. Kết nối đúng cổng 3308 |
| Đã cài MySQL Server trên Windows và muốn tự nhập file | Mục 3 rồi 4 |
| Đã có dữ liệu từ file SQL cũ | Đọc mục 5 trước khi chạy bất kỳ file nào |
| Dựng máy chủ hoặc cập nhật bản chạy | Mục 6 và 7 |

## 1. Dựng bằng Docker Compose

Cài [Docker Desktop](https://docs.docker.com/desktop/setup/install/windows-install/) trên Windows và mở ứng dụng ở chế độ Linux containers. Máy chủ Linux dùng Docker Engine cùng Compose. Chạy `docker version` để kiểm tra cả Client lẫn Server, sau đó `docker compose version`. Cách này không yêu cầu PHP, Composer hoặc MySQL trên máy cá nhân.

### Lần đầu · Tạo cấu hình riêng

Mở Docker Desktop và chờ Docker Engine sẵn sàng. Nếu đã có `CNM-be/.env` với khóa và mật khẩu hợp lệ, bỏ qua bước tạo cấu hình. Nếu chưa có, chọn **một** lệnh theo hệ điều hành.

**Windows PowerShell**

```powershell
docker run --rm --mount "type=bind,source=$($PWD.Path),target=/work" -w /work php:8.4-apache php tools/tao-env.php
```

**Linux hoặc macOS**

```bash
docker run --rm --user "$(id -u):$(id -g)" -v "$PWD:/work" -w /work php:8.4-apache php tools/tao-env.php
```

[Tiện ích tạo môi trường](../tools/tao-env.php) đọc [.env.example](../.env.example) và sinh `APP_KEY` cùng hai mật khẩu riêng trong `CNM-be/.env`. Máy đã có PHP CLI cũng có thể dùng `php tools/tao-env.php` thay cho lệnh Docker ở trên. Chạy lại tiện ích sẽ giữ nguyên tệp cũ. Không gửi `.env` cho thành viên khác hoặc đưa lên Git.

Nếu đã có `.env` từ bản chỉ chạy MySQL, giữ mật khẩu cũ và bổ sung các biến còn thiếu theo mẫu. Chỉ khi chưa có `APP_KEY`, có thể tạo giá trị cho khóa này bằng `docker run --rm php:8.4-apache php -r "echo 'base64:'.base64_encode(random_bytes(32)), PHP_EOL;"`. Giữ khóa ổn định về sau.

### Lần đầu · Dựng và chạy backend

Cần Internet để tải image và các gói PHP. Sau khi có `.env`, chạy chế độ development để lập trình và chạy kiểm thử Laravel. [Hướng dẫn backend](../README.md) cũng mô tả cách chuyển sang bản đóng gói.

```powershell
docker compose -f compose.yaml -f compose.dev.yaml up -d --build
docker compose ps
```

Đợi `api` và `db` đều báo `healthy`. Nếu còn `starting`, chờ một chút rồi chạy lại `docker compose ps`. Mở [http://localhost:8080/api/v1/health](http://localhost:8080/api/v1/health). Kết quả mong đợi là `{"status":"ok"}`. Khi API trả về `ok`, bạn đã chạy xong backend. Các mục 2–4 chỉ dùng khi cần xem dữ liệu hoặc cài trực tiếp trên máy.

### Các lần tiếp theo

| Khi nào | Lệnh trong thư mục `CNM-be` |
| --- | --- |
| Dừng khi làm xong, giữ dữ liệu | `docker compose stop` |
| Mở lại sau khi đã dùng `stop` | `docker compose start` |
| Đang phát triển và vừa sửa PHP | Lưu tệp rồi gọi lại API hoặc chạy lại test |
| Đổi `.env` hoặc đã dùng `down` | `docker compose -f compose.yaml -f compose.dev.yaml up -d` |
| Cập nhật Dockerfile hoặc `composer.lock` | `docker compose -f compose.yaml -f compose.dev.yaml up -d --build` |
| Kiểm tra trạng thái | `docker compose ps -a` |

Mỗi máy có DB riêng. Git không đồng bộ các bản ghi MySQL. Bạn chỉ cần tạo cấu hình một lần và giữ nguyên volume của dự án.

**Muốn có dữ liệu mẫu giống các thành viên khác**, chạy trong môi trường development sau khi API đã sẵn sàng.

```powershell
docker compose exec api php artisan migrate
docker compose exec api php artisan db:seed --class=ShopCatalogSeeder
```

Xem [danh mục 36 mẫu và cách kiểm tra](13-du-lieu-mau.md#nap). Để khôi phục DB lỗi, dùng [hướng dẫn nhập bản SQL vào schema mới](13-du-lieu-mau.md#khoi-phuc). Tệp khôi phục đã chứa cấu trúc cả hai SQL nền và các migration tại thời điểm xuất.

### Kiểm tra thêm nếu cần

Các lệnh sau kiểm tra cấu hình, migration và bảng trong MySQL.

```sh
docker compose config --quiet
docker compose exec api php artisan migrate:status
docker compose exec api php artisan db:show --database=mysql
```

Route `/up` kiểm tra Laravel, còn `/api/v1/health` kiểm tra thêm khả năng truy cập các bảng đại diện của hai file SQL.

**Thứ tự tự động**

1. [Image MySQL 8.4](https://hub.docker.com/_/mysql) tạo DB và user trên volume mới. Thư mục `database/mysql` được gắn chỉ đọc vào `/docker-entrypoint-initdb.d`. [01-shop.sql](../database/mysql/01-shop.sql) tạo 21 bảng, tiếp theo [02-rag.sql](../database/mysql/02-rag.sql) thêm `nguon_tri_thuc` và `doan_tri_thuc`.
2. [Compose chờ MySQL sẵn sàng](https://docs.docker.com/compose/how-tos/startup-order/). Laravel chạy `php artisan migrate --force` với các migration chưa thực hiện rồi Apache phục vụ API từ thư mục `public`. Dữ liệu ở volume `mysql_data`, file ứng dụng lưu dưới `storage/app` ở volume `uploads`.
3. [rag.sql](../database/queries/rag.sql) là truy vấn tham số dùng lúc chatbot hoạt động. Không nhập tệp này vào Workbench để tạo bảng. Các file khởi tạo không tự tạo tài khoản, sản phẩm hoặc tài liệu mẫu.

## 2. Kết nối Workbench và kiểm tra

Trong Workbench chọn **MySQL Connections → + → Standard (TCP/IP)**. Dùng thông tin dưới đây cho cấu hình Docker mặc định.

| Trường | Giá trị |
| --- | --- |
| Connection Name | Shop Xe Dap Docker |
| Hostname | `127.0.0.1` |
| Port | `3308`, tương ứng `DB_PORT` trong `CNM-be/.env` |
| Username | `shop_app`, tương ứng `DB_USERNAME` |
| Password | Lấy `DB_PASSWORD` trong `CNM-be/.env` trên máy đang chạy |
| Default Schema | `shop_xe_dap` |

Chọn **Test Connection → OK**, mở kết nối và làm mới **Schemas**. Nếu dùng terminal, chạy `docker compose exec db mysql -u shop_app -p shop_xe_dap` rồi nhập mật khẩu khi được hỏi. Nếu đã đổi user hoặc tên DB, sửa lệnh tương ứng.

```sql
SELECT DATABASE(), VERSION(), CURRENT_USER();
SELECT ENGINE, TABLE_COLLATION, COUNT(*) AS so_bang
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'
GROUP BY ENGINE, TABLE_COLLATION;
SHOW INDEX FROM doan_tri_thuc WHERE Key_name = 'ft_doan_tu_khoa';
SHOW TABLES;
```

| Thời điểm trong bản khởi tạo | Kết quả |
| --- | --- |
| Sau 01 | 21 bảng với 27 khóa ngoại |
| Sau 01 và 02 | 23 bảng với 30 khóa ngoại. `ft_doan_tu_khoa` thuộc loại FULLTEXT |
| Sau ba migration đầu tiên | 30 bảng, gồm 23 bảng gốc và `migrations`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` |

Các migration nghiệp vụ sau này có thể làm tăng số bảng. Xem `docker compose exec api php artisan migrate:status` để so sánh với mã đang chạy. Model [User](../api/app/Models/User.php) dùng `nguoi_dung.ma_nguoi_dung`, không tạo bảng `users` thứ hai.

## 3. Tự nhập file trên MySQL Server có sẵn

Chỉ làm phần này khi muốn dùng MySQL cài trực tiếp. Workbench là phần mềm kết nối, cần có MySQL Server đang chạy. Chọn MySQL 8.4 hoặc bản 8.0 từ 8.0.16 để thực thi [ràng buộc CHECK](https://dev.mysql.com/doc/refman/8.4/en/create-table-check-constraints.html). Cổng của MySQL cài trên Windows thường là `3306`.

### Bước 1. Tạo schema và tài khoản phát triển

Kết nối bằng tài khoản quản trị trên máy cá nhân, kiểm tra `SHOW DATABASES;`. Nếu đã có schema của shop, sang mục 5. Thay mật khẩu mẫu bằng mật khẩu riêng trước khi chạy. Nếu tài khoản đã tồn tại, kiểm tra quyền hiện có trước khi cấp thêm.

```sql
CREATE DATABASE shop_xe_dap CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE USER 'shop_app'@'localhost' IDENTIFIED BY '<mat-khau-rieng>';
GRANT ALL PRIVILEGES ON shop_xe_dap.* TO 'shop_app'@'localhost';
```

Quyền trên dành cho tài khoản phát triển cần chạy migration trên DB riêng. Kết nối lại bằng `shop_app` và chọn schema vừa tạo.

### Bước 2. Nạp theo thứ tự 01 → 02

**Trong Workbench**

1. Nhấp đúp `shop_xe_dap` ở cột **Schemas** để tên hiện đậm. Chạy `SELECT DATABASE();` và `SHOW TABLES;`. Kiểm tra schema chính xác và trống.
2. Dùng **File → Open SQL Script** mở `CNM-be/database/mysql/01-shop.sql`. Kiểm tra đúng kết nối và schema trong tab mới. Để trống vùng chọn, bấm biểu tượng tia sét chạy toàn bộ. Kiểm tra **Action Output**. Nếu có lỗi, dừng để xử lý.
3. Làm mới **Schemas**, kiểm 21 bảng rồi lặp lại với `CNM-be/database/mysql/02-rag.sql` trên cùng schema. Chạy truy vấn mục 2 để xác nhận 23 bảng.

**Hoặc dùng dòng lệnh**

Mở terminal tại `CNM-be`. Nếu `mysql` chưa có trong PATH, dùng đường dẫn thật tới `mysql.exe`. Ví dụ PowerShell cho MySQL 8.0 trên Windows.

```powershell
& "C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe" --default-character-set=utf8mb4 -h 127.0.0.1 -P 3306 -u shop_app -p shop_xe_dap
```

Sau khi đăng nhập, tại dấu nhắc `mysql>`, chạy từng lệnh và kiểm tra kết quả trước khi tiếp tục. `SOURCE` là lệnh của trình khách mysql. Dùng dấu `/` trong đường dẫn.

```sql
SELECT DATABASE();
SHOW TABLES;
SOURCE database/mysql/01-shop.sql
SOURCE database/mysql/02-rag.sql
SHOW TABLES;
```

## 4. Chạy Laravel trực tiếp trên máy

Dùng khi muốn sửa PHP và thấy kết quả ngay. Cần PHP 8.4, Composer 2, `pdo_mysql` và `intl`. Khi dùng DB Docker, chỉ cần `docker compose up -d db` từ gốc BE. Nếu API Docker đã chạy, dừng riêng bằng `docker compose stop api` để nhường cổng 8080.

```powershell
Set-Location api
php --ini
php -m | Select-String "pdo_mysql|intl"
composer install
if (-not (Test-Path -LiteralPath .env)) { Copy-Item -LiteralPath .env.example -Destination .env }
```

Nếu thiếu driver, tìm đúng `php.ini` từ `php --ini`, bật `extension=pdo_mysql` và `extension=intl` và mở lại terminal. Trong `api/.env` cấu hình theo [mẫu Laravel](../api/.env.example). Giữ `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, tên DB, user và mật khẩu ứng dụng đúng với máy chủ. Nếu `APP_KEY` đang trống, chạy `php artisan key:generate` một lần. Không sao chép mật khẩu root vào Laravel.

| Nơi chạy PHP | MySQL đích | Host và cổng của kết nối PHP |
| --- | --- | --- |
| Container API | Cùng Compose | `db:3306`, Compose tự cấu hình |
| Máy cá nhân | Container MySQL | `127.0.0.1:3308` hoặc cổng đã đặt ở gốc BE |
| Máy cá nhân | MySQL cài trực tiếp | `127.0.0.1:3306` hoặc cổng thực tế |

```powershell
php artisan config:clear
php artisan db:show --database=mysql
php artisan migrate
php artisan serve --host=localhost --port=8080
```

Kiểm tra tên DB trong kết quả `db:show` trước khi migrate. Trên máy dùng Docker cho cả API lẫn MySQL, `api/.env` không được đóng gói vào image. Compose truyền các biến từ `CNM-be/.env`. React chỉ cần `VITE_API_ORIGIN=http://localhost:8080`.

### DB riêng cho kiểm thử có dữ liệu

Các bài kiểm thử ban đầu không cần DB thử. Khi thêm test ghi dữ liệu, tạo DB mới trên máy phát triển. Với Docker, mở `docker compose exec db mysql -u root -p` từ gốc BE. Dùng mật khẩu quản trị trong `CNM-be/.env`. Ví dụ bên dưới dành cho mạng nội bộ Compose và cổng chỉ mở trên loopback. Khi dùng MySQL cài trực tiếp, thay cả hai `'%'` bằng `'localhost'`.

```sql
CREATE DATABASE shop_xe_dap_test CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE USER 'shop_test'@'%' IDENTIFIED BY '<mat-khau-test-rieng>';
GRANT ALL PRIVILEGES ON shop_xe_dap_test.* TO 'shop_test'@'%';
USE shop_xe_dap_test;
SELECT DATABASE();
```

Sau khi xác nhận đúng DB thử trống, trong mysql của Docker chạy lần lượt hai dòng dưới đây. Với MySQL cài trực tiếp, dùng đường dẫn ở mục 3.

```sql
SOURCE /docker-entrypoint-initdb.d/01-shop.sql
SOURCE /docker-entrypoint-initdb.d/02-rag.sql
```

Tại `CNM-be/api`, sao chép [`.env.testing.example`](../api/.env.testing.example) thành `.env.testing` nếu chưa có. Giữ `APP_ENV=testing`, `DB_CONNECTION=mysql`, `DB_DATABASE=shop_xe_dap_test`, `DB_USERNAME=shop_test` và để trống `DB_URL`. Điền mật khẩu riêng của `shop_test` vào `DB_TEST_PASSWORD` vì Compose đã đặt `DB_PASSWORD` cho ứng dụng phát triển.

Khi chạy PHP trực tiếp, chỉnh host và port theo bảng trên. Tạo khóa một lần với `php artisan key:generate --env=testing`. Kiểm tra `php artisan db:show --env=testing`, sau đó mới chạy `php artisan migrate --env=testing`. Ưu tiên giao dịch hoàn tác cho từng test khi phù hợp. Giữ 23 bảng nền cho các lần chạy sau.

Trong Docker development, chạy `docker compose exec api php artisan test` từ gốc BE. PHPUnit cố định DB và tài khoản thử, còn Compose cung cấp `db:3306`. Lệnh Artisan khác dùng `--env=testing` có thể vẫn nhận biến phát triển từ Compose. Laravel sẽ dừng nếu cấu hình thực tế không đúng môi trường, DB hoặc tài khoản thử.

## 5. Khi DB đã có dữ liệu

> **Cảnh báo mất dữ liệu.** File `CNM/Shop_Xe_Dap_MySQL.sql` tự chọn `shop_xe_dap` và có 21 lệnh `DROP TABLE`. Không chạy file đó trên DB đang dùng. Tránh `migrate:fresh`, `db:wipe` và `docker compose down -v` vì các lệnh này có thể làm mất bảng hoặc volume.

1. Sao lưu và thử khôi phục vào schema khác. Với Workbench dùng **Server → Data Export**, chọn đúng schema, chọn xuất cấu trúc và dữ liệu vào file riêng. Dùng **Data Import/Restore** trên máy thử. Không đưa bản sao có dữ liệu cá nhân lên Git.
2. Nếu đúng 21 bảng gốc, đối chiếu `SHOW CREATE TABLE` với file 01. Chỉ nạp **02** trên bản sao trước. Nếu đủ 23 bảng hoặc đã chạy Laravel, kiểm tra lịch sử migration rồi chỉ chạy phần mới.
3. Nếu nhập dở, tìm câu lỗi đầu tiên. MySQL có thể giữ các bảng đã tạo trước khi lỗi. Không chạy lại cả file một cách tự động. Đối chiếu cấu trúc và bổ sung phần thiếu trên bản sao hoặc thử từ đầu ở một schema trống riêng.
4. Thay file SQL trong repo không tự cập nhật volume cũ. Các thay đổi sau mốc 23 bảng cần migration trong `api/database/migrations`. Giữ nguyên `.env`, tên dự án Compose và volume khi cập nhật.

## 6. Chạy lại và xử lý lỗi

Dùng các lệnh chạy lại ở mục 1. Xem log bằng `docker compose logs --tail=100 db api`. Che thông tin riêng trước khi chia sẻ.

| Dấu hiệu | Cách kiểm tra |
| --- | --- |
| Không kết nối được Docker | Mở Docker Desktop, xác nhận Server trong `docker version` và dùng Linux containers |
| Không tìm thấy `compose.yaml` hoặc `Dockerfile` | Kiểm tra đang ở gốc `CNM-be`, cùng cấp với `compose.yaml`. Nếu thiếu cả `api/artisan`, lấy lại bản có Laravel theo [README](../README.md) |
| Thiếu `APP_KEY` hoặc mật khẩu | Nếu là bản mới, chưa có dữ liệu và chỉ có tệp mẫu chưa điền, đổi tên tệp `.env` thành `.env.backup` rồi chạy lại bước tạo cấu hình ở mục 1. Nếu đã có volume, giữ khóa và mật khẩu cũ, đối chiếu `.env.example` và khôi phục cấu hình của chính máy đó |
| Cổng đã có ứng dụng dùng | Đổi `APP_PORT` và `APP_URL` cùng nhau, hoặc đổi `DB_PORT` ở gốc BE rồi chạy lại theo mục 1. Cập nhật FE, Workbench và PHP ngoài Docker theo cổng mới |
| `Access denied` hoặc lỗi 1045 | Kiểm tra đúng máy, user, mật khẩu và volume. Sửa biến trong `.env` không đổi mật khẩu tài khoản đã tạo trên volume cũ |
| `No database selected` hoặc lỗi 1046 | Chọn đúng schema trong tab Workbench hiện tại, kiểm tra `SELECT DATABASE();` |
| `Table already exists` hoặc lỗi 1050 | Dừng, kiểm tra mục 5. Không xóa bảng để bỏ qua lỗi |
| `db` báo unhealthy hoặc API trả 503 | Xem log, kiểm tra tên DB, quyền và bảng `nguoi_dung`, `san_pham`, `doan_tri_thuc`. Xác nhận 01 và 02 đã nạp đủ trước khi khởi động lại API |
| `could not find driver` | PHP trên máy cần `pdo_mysql`. Image Docker đã tích hợp driver |
| Không thấy dữ liệu sau khi đổi thư mục | Kiểm tra `docker compose ls` và `docker volume ls`. Đổi tên thư mục có thể làm Compose chọn tên dự án và volume khác |

## 7. Đưa lên máy chủ

1. Chuẩn bị VPS có Docker Engine và Compose. Chép repo BE, gồm Dockerfile, thư mục docker, api và database. Tạo `.env` riêng trên máy chủ theo mục 1. Đặt `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://api.ten-mien-cua-ban.vn`, `FRONTEND_URL=https://ten-mien-cua-ban.vn`, `SANCTUM_STATEFUL_DOMAINS=ten-mien-cua-ban.vn` và `SESSION_SECURE_COOKIE=true`. Dùng cùng miền chính cho SPA và API khi dùng cookie.
2. Sao lưu MySQL, thư mục tệp tải lên và khóa cấu hình. Rà soát migration trước mỗi bản phát hành vì container API chạy `migrate --force` khi khởi động. Cấu hình hiện tại dành cho một instance API. Nếu triển khai nhiều bản sao, chuyển migration thành bước triển khai riêng chạy một lần.
3. Chạy `docker compose up -d --build --wait`. Reverse proxy trên cùng máy chuyển HTTPS đến `127.0.0.1:8080` và chuyển tiếp Host, giao thức gốc. Đặt `TRUSTED_PROXIES` trong `.env` bằng địa chỉ IP proxy mà container nhìn thấy, phân tách bằng dấu phẩy nếu có nhiều proxy. Để trống khi truy cập trực tiếp. Cổng MySQL chỉ gắn loopback. Không mở 3308 ra Internet. Giới hạn quyền DB trên máy chủ và tách quyền chạy migration khi triển khai tài khoản chỉ phục vụ API.
4. Thử `/api/v1/health` từ tên miền thật. Khi triển khai xác thực SPA trên các subdomain, đặt `SESSION_DOMAIN=.ten-mien-cua-ban.vn` trong `.env` khi kiểm soát các subdomain đó và thử CSRF, đăng nhập, đăng xuất trên trình duyệt. Khi có công việc nền, cấu hình thêm worker và scheduler. Hiện Compose chỉ chạy API và MySQL.

Tham khảo [triển khai Laravel](https://laravel.com/php/docs/13.x/deployment), [Sanctum cho SPA](https://laravel.com/docs/13.x/sanctum#spa-authentication) và [cấu hình Compose](https://docs.docker.com/compose/how-tos/startup-order/).
