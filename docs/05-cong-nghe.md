# Hướng dẫn công nghệ · Shop xe đạp

[Thư mục tài liệu](README.md) · Nhóm 7ae · Bản kế hoạch ngày 19/12/2026

## 1. Nên học gì trước

Giữ ba lựa chọn của nhóm là **ReactJS, Laravel và MySQL**. Các công nghệ còn lại dưới đây là đề xuất để xử lý vấn đề cụ thể của đồ án. Mốc phiên bản là cấu hình tham khảo cho dự án mới, cần khóa theo bản chạy được trên máy nhóm. Chưa có `package.json` hay `composer.json` ở hai repo tại lúc viết.

| Công nghệ và tài liệu | Vì sao dùng cho shop | Bài thực hành và người thử |
| --- | --- | --- |
| [React 19](https://react.dev/versions) + [Vite](https://vite.dev/guide/) + TypeScript | ReactJS dựng giao diện. TypeScript tùy chọn giúp kiểm trường tiền, SKU và trạng thái | NH làm trang chi tiết đọc kiểu `BienThe`, DH thử cặp M/L giá khác nhau |
| [React Router](https://reactrouter.com/start/declarative/installation) và [TanStack Query](https://tanstack.com/query/latest/docs/framework/react/guides/query-invalidation) | Lưu bộ lọc trên URL, đồng bộ dữ liệu máy chủ, nạp lại dữ liệu liên quan khi ghi thành công | NH đi từ tìm kiếm sang chi tiết rồi quay lại. CH đổi giỏ và kiểm huy hiệu số lượng |
| [Laravel 13](https://laravel.com/docs/13.x/releases), PHP 8.4 và Composer | Một API cho cả cửa hàng, quản trị và chatbot. Dùng Request để kiểm dữ liệu, Resource để định dạng JSON, Policy kiểm quyền, Service xử lý giao dịch | MH dựng health, phiên và test sai vai trò. Kiểm tra phiên bản các gói khi cài |
| [Sanctum](https://laravel.com/docs/13.x/sanctum), [Socialite](https://laravel.com/docs/13.x/socialite) và [Policy](https://laravel.com/docs/13.x/authorization) | Cookie phiên cho SPA cùng miền chính, đăng nhập Google/Facebook và quyền theo đối tượng | MH thử hai trình duyệt, kiểm khóa tài khoản và gỡ liên kết |
| [MySQL 8.4](https://dev.mysql.com/doc/refman/8.4/en/), InnoDB, [khóa dòng](https://dev.mysql.com/doc/refman/8.4/en/innodb-locking-reads.html) và JSON | Lưu tiền, tồn và đơn có ràng buộc. Thông số từng xe dùng JSON | DH và CH mở hai giao dịch trên DB thử để tranh SKU cuối và chứng minh chỉ một bên giữ được |
| [Laravel Queue](https://laravel.com/docs/13.x/queues), [Scheduler](https://laravel.com/docs/13.x/scheduling), [Mailtrap Email Sandbox](https://docs.mailtrap.io/email-sandbox/setup/sandbox-smtp-integration) | Gửi thư, thử lại, chạy hết hạn theo lịch, quan sát mail thử | NC dừng worker, tạo đơn, chạy lại worker rồi đối chiếu mail và log. CH kiểm lịch |
| [Stripe Checkout](https://docs.stripe.com/checkout/fulfillment?ui=full-page) và [webhook](https://docs.stripe.com/webhooks) | Trang trả tiền do Stripe cung cấp, xử lý kết quả ở BE khi khách rời trang | DQ thanh toán bằng dữ liệu [thử nghiệm](https://docs.stripe.com/testing), đóng tab và xác nhận BE vẫn ghi nhận |
| [FULLTEXT](https://dev.mysql.com/doc/refman/8.4/en/fulltext-natural-language.html), [JSON_TABLE](https://dev.mysql.com/doc/refman/8.4/en/json-table-functions.html) và RAG | MySQL tìm từ khóa, tách vector JSON thành số để tính cosine trong kho demo. Giá, tồn tra trực tiếp theo SKU | TK thử [truy vấn kết hợp](../database/queries/rag.sql), so với chỉ từ khóa, kiểm dữ liệu ngoài phạm vi và đo thời gian |
| [Playwright](https://playwright.dev/docs/intro) và [Laravel HTTP Tests](https://laravel.com/docs/13.x/http-tests) | Tái hiện luồng qua trình duyệt, kiểm phản hồi, quyền và DB | Mỗi người thêm một ca thành công và ít nhất một ca bị từ chối cho phần mình |

**Ưu tiên học** theo trình tự có thể giao hàng. Ngày đầu tập trung Git, HTTP, React, Laravel, migration. Tiếp theo học phiên, transaction, xác thực mạng xã hội và thử kết nối nhà cung cấp. Học queue, webhook và tìm kiếm vector theo phần được giao. Có thể dùng queue và cache bằng DB để giảm hạ tầng. Chưa cần thêm Redis, máy chủ vector độc lập, microservice, huấn luyện mô hình hay WebSocket nếu polling đáp ứng được demo.

## 2. Dựng nền một lần cho hai repo đang có sẵn tài liệu

Các lệnh sau là hướng dẫn dự kiến bằng PowerShell. Chỉ NH và MH khởi tạo lần đầu sau khi nhóm thống nhất. Để giữ nguyên README, SQL và docs hiện có, **đề xuất đặt mã trong hai thư mục con mới** `CNM/web` và `CNM-be/api`. Nếu nhóm chọn đặt mã ở gốc, khởi tạo tại chỗ trống khác rồi nhập có chọn lọc, kiểm diff trước khi commit. Không chọn xóa nội dung thư mục đang có.

### Kiểm tra công cụ

```powershell
git --version
node --version
npm.cmd --version
php --version
php -m
composer --version
docker compose version
```

Chọn Node.js 24 và PHP 8.4 có `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo` cùng các extension Composer yêu cầu. Kiểm tra `php -m | Select-String pdo_mysql`. Cơ sở dữ liệu có thể dựng ngay. Phần tạo ứng dụng bên dưới dành cho người khởi tạo lần đầu.

### Dựng MySQL cho shop xe đạp

Chọn **một** trong hai cách dưới đây. Thực hiện từ `CNM-be`. Bản SQL dùng InnoDB và `utf8mb4`. Dùng MySQL 8.4 cho Docker, hoặc MySQL cài sẵn từ 8.0.16 để có [CHECK](https://dev.mysql.com/doc/refman/8.4/en/create-table-check-constraints.html). Đã thử tệp SQL trên 8.0.46.

> **Có dữ liệu sẵn thì sao lưu trước.** Tệp `CNM/Shop_Xe_Dap_MySQL.sql` tự chọn `shop_xe_dap` và chứa 21 lệnh xóa bảng. Để khởi tạo, dùng [01-shop.sql](../database/mysql/01-shop.sql) và [02-rag.sql](../database/mysql/02-rag.sql) trong BE. Nếu DB đã có đủ 21 bảng đúng cấu trúc gốc, kiểm tra trên bản sao rồi chỉ nạp 02. Nếu đã có đủ 23 bảng, bỏ qua cả hai tệp. Khi lược đồ khác, đối chiếu `SHOW CREATE TABLE` và viết migration cho phần thiếu.

**Cách A · Docker Compose**

1. Tạo `.env` riêng từ [tệp mẫu](../.env.example) ở gốc BE. Giữ nguyên tệp đang dùng nếu đã có.

```powershell
if (-not (Test-Path -LiteralPath .env)) { Copy-Item -LiteralPath .env.example -Destination .env }
```

2. Điền hai mật khẩu khác nhau cho `DB_PASSWORD` và `MYSQL_ROOT_PASSWORD`. Nếu máy đã chạy MySQL trên 3306, đặt `DB_PORT=3307` tại đây và trong `api/.env`. [Compose](../compose.yaml) chỉ mở cổng trên 127.0.0.1. Laravel chạy trên máy dùng cổng đã chọn. Trong mạng Compose tên máy là `db` và cổng nội bộ vẫn là 3306.
3. Kiểm tra cấu hình và khởi động dịch vụ.

```powershell
docker compose config --quiet
docker compose up -d db
docker compose ps
docker compose logs --tail=60 db
docker compose exec db mysql -u shop_app -p shop_xe_dap
```

Lệnh cuối yêu cầu mật khẩu ứng dụng. Nếu đổi tên DB hoặc tài khoản, sửa lệnh cho khớp. [Image MySQL](https://hub.docker.com/_/mysql) chạy 01 rồi 02 trong `/docker-entrypoint-initdb.d` khi khởi tạo vùng dữ liệu trống. Với volume đã có dữ liệu, thay `.env` hoặc khởi động lại sẽ không tạo lại tài khoản hay bảng. Nếu lỗi giữa chừng, xem log và kiểm kê phần đã tạo. Dừng bằng `docker compose stop db`, giữ volume.

**Cách B · MySQL cài sẵn hoặc Workbench**

Kết nối tới máy chủ cục bộ bằng tài khoản quản trị. Ví dụ `mysql -h 127.0.0.1 -P 3306 -u root -p`. Chỉ chạy phần tạo mới nếu tên DB và tài khoản chưa được dùng. Thay chuỗi mật khẩu bằng giá trị riêng trước khi chạy. Đây là tài khoản phát triển cần quyền tạo và sửa bảng trong DB cá nhân.

```sql
CREATE DATABASE shop_xe_dap CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE USER 'shop_app'@'localhost' IDENTIFIED BY '<mat-khau-rieng>';
GRANT ALL PRIVILEGES ON shop_xe_dap.* TO 'shop_app'@'localhost';
```

Kết nối lại bằng `mysql -h 127.0.0.1 -P 3306 -u shop_app -p shop_xe_dap` từ thư mục `CNM-be`. Trong trình khách MySQL, xác nhận đúng schema trống. Chạy lần lượt hai lệnh `SOURCE`, dừng nếu thấy lỗi. Trong Workbench chọn schema mặc định, mở và chạy từng tệp SQL theo đúng thứ tự.

```sql
SELECT DATABASE(), VERSION();
SHOW TABLES;
SOURCE database/mysql/01-shop.sql
SOURCE database/mysql/02-rag.sql
```

**Kiểm tra chung sau khi nạp**

```sql
SELECT DATABASE(), VERSION(), @@session.time_zone;
SELECT ENGINE, TABLE_COLLATION, COUNT(*) AS so_bang
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'
GROUP BY ENGINE, TABLE_COLLATION;
SELECT CONSTRAINT_TYPE, COUNT(*) AS so_luong
FROM information_schema.TABLE_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE()
GROUP BY CONSTRAINT_TYPE;
SHOW INDEX FROM doan_tri_thuc WHERE Key_name = 'ft_doan_tu_khoa';
```

Trước khi thêm migration Laravel, kết quả phải có 23 bảng InnoDB, 23 khóa chính, 31 UNIQUE, 30 khóa ngoại, 114 CHECK và chỉ mục FULLTEXT. Chưa có sản phẩm mẫu sau khi chỉ nạp SQL. Thống nhất dùng UTC cho thời gian ghi, tính ngày báo cáo theo giờ Việt Nam.

**DB kiểm thử độc lập**

Dùng tài khoản quản trị trên máy cá nhân hoặc `docker compose exec db mysql -u root -p`. Tạo DB `shop_xe_dap_test` và tài khoản riêng chỉ có quyền trong DB này. Với Docker, tài khoản truy cập từ máy chủ dùng host `'%'` trong mạng container. Giữ cổng Compose ở 127.0.0.1. Với MySQL cục bộ dùng `'localhost'`.

```sql
CREATE DATABASE shop_xe_dap_test CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE USER 'shop_test'@'localhost' IDENTIFIED BY '<mat-khau-test-rieng>';
GRANT ALL PRIVILEGES ON shop_xe_dap_test.* TO 'shop_test'@'localhost';
```

Trên Docker, thay cả hai `'localhost'` trong ví dụ bằng `'%'`. Chọn `USE shop_xe_dap_test;` rồi chạy `SOURCE /docker-entrypoint-initdb.d/01-shop.sql` và `SOURCE /docker-entrypoint-initdb.d/02-rag.sql` trong mysql. Nếu cài trực tiếp, dùng đường dẫn của cách B. Kiểm lại `SELECT DATABASE();` trước từng lần nạp.

### FE do NH khởi tạo trong CNM

```powershell
npm.cmd create vite@latest web -- --template react-ts
Set-Location web
npm.cmd install
npm.cmd install react-router @tanstack/react-query axios
npm.cmd run dev
```

Nếu dùng JavaScript thuần thì chọn template `react` thay vì `react-ts` và thống nhất cách kiểm dữ liệu runtime. Dùng `src/features` cho từng phần, `src/lib/http` cho client, `src/components` cho nút và trạng thái dùng chung. Đề xuất URL FE `http://localhost:5173` và BE `http://localhost:8000`. Đưa `VITE_API_ORIGIN=http://localhost:8000` vào cấu hình công khai. [Biến Vite](https://vite.dev/guide/env-and-mode) đi vào mã phía trình duyệt, không đặt khóa bí mật ở đây.

### BE do MH khởi tạo trong CNM-be

```powershell
composer create-project laravel/laravel api "13.*" --no-scripts
Set-Location api
if (-not (Test-Path -LiteralPath .env)) { Copy-Item -LiteralPath .env.example -Destination .env }
```

Sửa các dòng `DB_*` trong `api/.env` theo [cấu hình MySQL](../.env.example) và mật khẩu ứng dụng. Bỏ biến `DB_URL` cũ nếu nó ghi đè cấu hình. Chỉ chuyển các biến `DB_*` từ Compose. Không đặt mật khẩu quản trị trong Laravel, FE hoặc Git. Chỉnh `api/.env.example` cho máy mới, để trống mật khẩu. Kiểm tra kết nối `mysql` trong [config/database.php](https://laravel.com/docs/13.x/database), đặt `'timezone' => '+00:00'` cho phiên MySQL và dùng UTC ở ứng dụng.

```powershell
composer dump-autoload
php artisan key:generate
php artisan config:clear
php artisan db:show --database=mysql
php artisan install:api
composer require laravel/socialite stripe/stripe-php
composer check-platform-reqs
```

Nếu công cụ hỏi chạy migration, hoãn đến khi đã kiểm tra bảng mặc định. Dùng model `nguoi_dung` cho xác thực, tránh tạo thêm `users`. Giữ các bảng hạ tầng cần dùng cho session, cache, queue và Sanctum. Không tạo lại 23 bảng đã nạp. Kiểm tra FK trong migration bổ sung, rồi chạy `php artisan migrate --seed` khi đã có seeder. Tránh `migrate:fresh` với cách nạp này vì lệnh có thể xóa các bảng nền mà migration không dựng lại.

Ví dụ các biến cho `api/.env.example`. Thay giá trị rỗng trong `.env` cá nhân. Cấu hình các biến tích hợp trong `config/services.php` và đọc qua `config()` trong dịch vụ. Tên biến dịch vụ bên ngoài là quy ước nhóm.

```dotenv
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:5173
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=shop_xe_dap
DB_USERNAME=shop_app
DB_PASSWORD=
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_0900_ai_ci
SESSION_DRIVER=database
SANCTUM_STATEFUL_DOMAINS=localhost:5173
QUEUE_CONNECTION=database
MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=shop@example.test
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=http://localhost:8000/oauth/google/callback
FACEBOOK_CLIENT_ID=
FACEBOOK_CLIENT_SECRET=
FACEBOOK_REDIRECT_URI=http://localhost:8000/oauth/facebook/callback
STRIPE_SECRET=
STRIPE_WEBHOOK_SECRET=
OPENAI_API_KEY=
```

## 3. Quy trình hằng ngày sau khi đã có mã và lockfile

1. Trong `CNM/web` chạy `npm.cmd ci` rồi `npm.cmd run dev`. Trước PR chạy `npm.cmd run lint`, `npm.cmd run build` và script test nhóm đã khai báo. Theo dõi `package-lock.json` trên Git.
2. Trong `CNM-be/api` chạy `composer install` theo `composer.lock`. Chỉ khi chưa có `.env` mới sao chép `.env.example`, điền cấu hình và tạo `APP_KEY` bằng `php artisan key:generate`. Không đổi khóa ứng dụng mỗi lần chạy.
3. Kiểm tra lại DB mục tiêu và migration. Trên DB cá nhân đã nạp 01 và 02, chạy `php artisan migrate --seed`. Các lần sau chạy `php artisan migrate` và chỉ seed lại khi seeder hỗ trợ chạy lặp. Chạy `php artisan storage:link` nếu sử dụng ổ public cho ảnh.
4. Mở ba terminal trong `api` cho `php artisan serve --host=localhost --port=8000`, `php artisan queue:work --tries=3` và `php artisan schedule:work`. Kiểm tra `php artisan route:list`, `php artisan schedule:list`. Worker chạy lâu cần khởi động lại khi đổi mã.
5. Cấu hình `api/.env.testing` với `DB_CONNECTION=mysql`, `DB_DATABASE=shop_xe_dap_test` và tài khoản `shop_test`. Kiểm tra `phpunit.xml` để bỏ cấu hình SQLite hoặc `:memory:` ghi đè. Chạy `php artisan config:clear`, `php artisan db:show --env=testing`, xác nhận DB thử rồi mới `php artisan migrate --env=testing --seed` và `php artisan test`. Dùng transaction để cô lập dữ liệu từng ca khi phù hợp. Ca thử hai kết nối cần dữ liệu đã commit trong DB thử. Dữ liệu mẫu theo [hợp đồng](08-hop-dong-api.md).

## 4. Các điểm dễ sai khi nối hai repo

### Phiên, OAuth và model tiếng Việt

Bật `statefulApi()` trong `bootstrap/app.php` theo [Sanctum SPA](https://laravel.com/docs/13.x/sanctum#spa-authentication). CORS gồm đường dẫn API và `sanctum/csrf-cookie`, đúng origin FE và hỗ trợ credentials. Dùng nhất quán `localhost` cho hai URL trình duyệt. Ví dụ với Axios trong FE sau khi đã cấu hình server.

```ts
import axios from "axios"
const http = axios.create({
  baseURL: import.meta.env.VITE_API_ORIGIN,
  withCredentials: true,
  withXSRFToken: true,
  headers: { Accept: "application/json" }
})
export async function login(dinh_danh: string, mat_khau: string) {
  await http.get("/sanctum/csrf-cookie")
  await http.post("/api/v1/auth/login", { dinh_danh, mat_khau })
  return (await http.get("/api/v1/me")).data.data
}
```

Khởi tạo CSRF cả trước thao tác ghi của khách như tạo phiên chat. Dùng HTTPS và cookie an toàn khi triển khai. Tạo lại phiên khi đăng nhập, vô hiệu hóa khi đăng xuất, kiểm khóa ở mỗi yêu cầu và xóa cache dữ liệu riêng khi đổi tài khoản. Socialite chạy redirect và callback tại BE có session, kiểm state, khai báo URL trùng với cấu hình bên cung cấp. Xử lý hủy, thiếu email và tài khoản trùng bằng luồng xác minh. Không trả token nhà cung cấp lên URL FE.

Trong [Eloquent](https://laravel.com/docs/13.x/eloquent) cấu hình `$table`, `$primaryKey`, `CREATED_AT`, `UPDATED_AT` hoặc tắt tự cập nhật khi bảng không có hai mốc. Khai báo tên FK rõ ràng, cast tiền, JSON và boolean. Với user ánh xạ tên cột mật khẩu qua `getAuthPasswordName()`, dùng cơ chế [xác thực Laravel](https://laravel.com/docs/13.x/authentication) và hàm băm của framework. Ẩn `mat_khau` khỏi Resource. Kiểm tra cả tính năng đặt lại mật khẩu vì bảng `ma_xac_thuc` trong thiết kế có lược đồ riêng.

### Thanh toán, kho và email

- DQ xác nhận trước khả năng dùng tài khoản Stripe thử và tiền [VND](https://docs.stripe.com/currencies). Gửi `vnd` và số nguyên đồng, ví dụ 6.430.000 gửi `6430000`. Không nhân 100. Kiểm giới hạn của phương thức và tài khoản trước khi tạo Checkout.
- Trong môi trường thử đã đăng nhập Stripe CLI, chuyển sự kiện bằng `stripe listen --forward-to http://localhost:8000/api/v1/stripe/webhook`. Dùng secret do listener hiện tại cấp. Đọc raw body và `Stripe-Signature` bằng SDK. Chỉ route webhook không dựa vào cookie hay CSRF. Không tắt CSRF toàn hệ thống.
- Ghi sự kiện bền vững theo ID duy nhất, phản hồi 2xx sau khi tiếp nhận thành công, nếu chưa lưu được trả lỗi để có thể gửi lại. Job khóa giao dịch, kiểm mã đơn, phiên, tiền tệ, số tiền và `payment_status`. Sự kiện trùng hoặc đến sai thứ tự không được làm lùi kết quả. Quét lại sự kiện chờ nếu worker lỗi. [Dùng khóa chống lặp](https://docs.stripe.com/api/idempotent_requests) cho yêu cầu tạo và [đối soát hoàn](https://docs.stripe.com/refunds) theo trạng thái mới nhất.
- CH chịu trách nhiệm giữ và trả hàng theo đơn, DH ghi sổ và quản lý nhập hoặc điều chỉnh. Hai bên dùng transaction và [lockForUpdate](https://laravel.com/docs/13.x/queries#pessimistic-locking) cho dòng kho và lịch sử. Không gọi dịch vụ ngoài khi đang khóa. NC lấy đúng thông số SMTP từ hộp Sandbox. MH đưa job vào hàng đợi bằng `afterCommit()`, giới hạn thử lại và dùng mã sự kiện để chống lặp. NC ghi log theo lượt, không tự mở thêm vòng thử. Mailtrap Sandbox dùng để xem thư thử, không chứng minh đã gửi tới hộp thư khách hàng thật.

## 5. Khi có lỗi

| Dấu hiệu | Việc kiểm đầu tiên |
| --- | --- |
| 419 hoặc không giữ đăng nhập | Domain và port, CORS credentials, route lấy CSRF, cookie được trình duyệt nhận, stateful middleware, tránh dùng lẫn localhost và 127.0.0.1 ở URL web |
| Báo thiếu driver | So `php --ini` và `php -m` của đúng PHP CLI dùng chạy Artisan, bật `pdo_mysql` |
| Báo thiếu cột id hoặc updated_at | Sửa tên khóa và timestamp theo bảng thật |
| Không nhận mail hoặc hết hạn không chạy | Đúng hộp Sandbox, queue worker, bảng failed_jobs, lịch đã đăng ký, múi giờ |
| Chữ ký Stripe sai | Raw body, secret của đúng endpoint hoặc listener và đúng môi trường thử |
| Tìm kiếm RAG không ra kết quả | Kiểm tra 02-rag.sql, chỉ mục FULLTEXT, quyền công khai, ngày duyệt, mã mẫu, tên model và mảng JSON đủ 1.536 số. Xem [hướng dẫn chatbot](06-chatbot-rag.md) |

Giữ lịch sử tự viết code và trích dẫn thư viện theo yêu cầu trong ảnh. Hai tệp khởi tạo và truy vấn RAG đã được thử trên MySQL 8.0.46. Cấu hình Compose đã qua kiểm tra cú pháp. Nhóm còn cần thử khởi động container 8.4, kết nối ứng dụng và chạy test tích hợp.

---

[Quay về mục lục](README.md) · [Chatbot RAG](06-chatbot-rag.md)
