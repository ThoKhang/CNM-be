# Hướng dẫn công nghệ · Shop xe đạp

[Thư mục tài liệu](README.md) · Nhóm 7ae · Bản kế hoạch ngày 19/12/2026

## 1. Nên học gì trước

Giữ ba lựa chọn của nhóm là **ReactJS, Laravel và PostgreSQL**. Các công nghệ còn lại dưới đây là đề xuất để xử lý vấn đề cụ thể của đồ án. Mốc phiên bản là cấu hình tham khảo cho dự án mới, cần khóa theo bản chạy được trên máy nhóm. Chưa có `package.json` hay `composer.json` ở hai repo tại lúc viết.

| Công nghệ và tài liệu | Vì sao dùng cho shop | Bài thực hành và người thử |
| --- | --- | --- |
| [React 19](https://react.dev/versions) + [Vite](https://vite.dev/guide/) + TypeScript | ReactJS dựng giao diện. TypeScript tùy chọn giúp kiểm trường tiền, SKU và trạng thái | NH làm trang chi tiết đọc kiểu `BienThe`, DH thử cặp M/L giá khác nhau |
| [React Router](https://reactrouter.com/start/declarative/installation) và [TanStack Query](https://tanstack.com/query/latest/docs/framework/react/guides/query-invalidation) | Lưu bộ lọc trên URL, đồng bộ dữ liệu máy chủ, nạp lại dữ liệu liên quan khi ghi thành công | NH đi từ tìm kiếm sang chi tiết rồi quay lại. CH đổi giỏ và kiểm huy hiệu số lượng |
| [Laravel 13](https://laravel.com/docs/13.x/releases), PHP 8.4 và Composer | Một API cho cả cửa hàng, quản trị và chatbot. Dùng Request để kiểm dữ liệu, Resource để định dạng JSON, Policy kiểm quyền, Service xử lý giao dịch | MH dựng health, phiên và test sai vai trò. Kiểm tra phiên bản các gói khi cài |
| [Sanctum](https://laravel.com/docs/13.x/sanctum), [Socialite](https://laravel.com/docs/13.x/socialite) và [Policy](https://laravel.com/docs/13.x/authorization) | Cookie phiên cho SPA cùng miền chính, đăng nhập Google/Facebook và quyền theo đối tượng | MH thử hai trình duyệt, kiểm khóa tài khoản và gỡ liên kết |
| [PostgreSQL 17](https://www.postgresql.org/docs/17/), [khóa dòng](https://www.postgresql.org/docs/17/explicit-locking.html), JSONB và chỉ mục có điều kiện | Tiền và tồn có ràng buộc chặt. JSONB chứa thông số thay đổi theo xe | DH và CH mở hai giao dịch trên DB thử tranh SKU cuối và chứng minh chỉ một bên giữ được |
| [Laravel Queue](https://laravel.com/docs/13.x/queues), [Scheduler](https://laravel.com/docs/13.x/scheduling), [Mailtrap Email Sandbox](https://docs.mailtrap.io/email-sandbox/setup/sandbox-smtp-integration) | Gửi thư, thử lại, chạy hết hạn theo lịch, quan sát mail thử | NC dừng worker, tạo đơn, chạy lại worker rồi đối chiếu mail và log. CH kiểm lịch |
| [Stripe Checkout](https://docs.stripe.com/checkout/fulfillment?ui=full-page) và [webhook](https://docs.stripe.com/webhooks) | Trang trả tiền do Stripe cung cấp, xử lý kết quả ở BE khi khách rời trang | DQ thanh toán bằng dữ liệu [thử nghiệm](https://docs.stripe.com/testing), đóng tab và xác nhận BE vẫn ghi nhận |
| [pgvector](https://github.com/pgvector/pgvector) + [tìm toàn văn](https://www.postgresql.org/docs/17/textsearch-controls.html) + RAG | Tìm câu gần nghĩa và từ khóa kỹ thuật cùng trong PostgreSQL. Kết hợp thông tin SKU đang bán | TK so sánh “xe đi làm” với “xe di chuyển hằng ngày” và một SKU chính xác |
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

Chọn Node.js 24, PHP 8.4 có `pdo_pgsql`, `mbstring`, `openssl`, `curl`, `fileinfo` và các extension Composer yêu cầu. Có thể dùng PostgreSQL cài trực tiếp với pgvector tương thích hoặc Docker. Nhóm ghi phiên bản thật vào README sau khi thử. Không coi việc tìm thấy lệnh là đã kết nối được DB.

### Cơ sở dữ liệu phát triển

TK đề xuất tạo `CNM-be/compose.yaml` sau khi thống nhất. Ví dụ dành cho máy cá nhân. Biến mật khẩu quản trị của Docker nằm ở tệp môi trường riêng của Compose ngoài Git. Laravel dùng tài khoản ứng dụng riêng.

```yaml
services:
  db:
    image: pgvector/pgvector:pg17
    environment:
      POSTGRES_DB: shop_xe_dap
      POSTGRES_PASSWORD: ${POSTGRES_PASSWORD:?Can dat mat khau cho DB cuc bo}
    ports:
      - "127.0.0.1:5432:5432"
    volumes:
      - pgdata:/var/lib/postgresql/data
volumes:
  pgdata:
```

Từ `CNM-be` chạy `docker compose up -d db` rồi `docker compose exec db psql -U postgres -d shop_xe_dap`. Trong psql, quản trị viên khởi tạo DB thử riêng và vai trò phát triển. Chỉ tạo lần đầu, đặt mật khẩu qua lời nhắc `\password`.

```sql
CREATE ROLE shop_app LOGIN;
\password shop_app
CREATE EXTENSION IF NOT EXISTS vector;
GRANT USAGE, CREATE ON SCHEMA public TO shop_app;
SELECT extversion FROM pg_extension WHERE extname = 'vector';
```

Tạo DB thử độc lập, ví dụ `shop_xe_dap_test`, cấp quyền tương tự và bật extension trong **từng DB** dùng RAG. Không trỏ test xóa dữ liệu vào DB phát triển hay DB dùng chung. Nếu cổng 5432 bận, đổi cổng bên trái và `DB_PORT` trên máy chủ. Khóa phiên bản image cụ thể sau khi nhóm chạy ổn.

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
composer create-project laravel/laravel api "13.*"
Set-Location api
php artisan install:api
composer require laravel/socialite stripe/stripe-php
```

Kiểm tra migration mặc định trước khi áp dụng lên PostgreSQL. Nếu công cụ đề nghị migrate ngay khi chưa chốt DB, để sau. Thống nhất một mô hình xác thực `nguoi_dung`, loại bỏ việc tạo hai bộ bảng nghiệp vụ song song ngay trong thiết kế migration ban đầu. Giữ bảng hạ tầng cần thiết cho session, cache và queue. Cài xong chạy `composer check-platform-reqs`.

Ví dụ các biến cho `api/.env.example`. Thay giá trị rỗng trong `.env` cá nhân. Cấu hình các biến tích hợp trong `config/services.php` và đọc qua `config()` trong dịch vụ. Tên biến dịch vụ bên ngoài là quy ước nhóm.

```dotenv
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:5173
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=shop_xe_dap
DB_USERNAME=shop_app
DB_PASSWORD=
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
3. Kiểm tra lại DB mục tiêu và migration. Trên DB cá nhân mới chạy `php artisan migrate --seed`. Các lần sau chạy `php artisan migrate` và chỉ seed lại khi seeder hỗ trợ chạy lặp. Chạy `php artisan storage:link` nếu sử dụng ổ public cho ảnh.
4. Mở ba terminal trong `api` cho `php artisan serve --host=localhost --port=8000`, `php artisan queue:work --tries=3` và `php artisan schedule:work`. Kiểm tra `php artisan route:list`, `php artisan schedule:list`. Worker chạy lâu cần khởi động lại khi đổi mã.
5. Tạo cấu hình test riêng dùng PostgreSQL thử. Xác nhận tên DB test trước `php artisan test`. Không chỉ thử SQLite cho khóa dòng, jsonb, chỉ mục có điều kiện và vector. Tạo dữ liệu seed đã mô tả trong [hợp đồng](08-hop-dong-api.md).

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
| Báo thiếu driver | So `php --ini` và `php -m` của đúng PHP CLI dùng chạy Artisan, bật `pdo_pgsql` |
| Báo thiếu cột id hoặc updated_at | Sửa tên khóa và timestamp theo bảng thật |
| Không nhận mail hoặc hết hạn không chạy | Đúng hộp Sandbox, queue worker, bảng failed_jobs, lịch đã đăng ký, múi giờ |
| Chữ ký Stripe sai | Raw body, secret của đúng endpoint hoặc listener và đúng môi trường thử |
| Báo không tồn tại vector | Máy chủ có cài extension, đúng DB đã bật, đúng độ dài embedding. Xem [hướng dẫn chatbot](06-chatbot-rag.md) |

Giữ lịch sử tự viết code và trích dẫn thư viện theo yêu cầu trong ảnh. Các ví dụ là hướng dẫn để nhóm triển khai và kiểm chứng. Chưa có thao tác cài đặt hoặc chạy ứng dụng nào trong bộ tài liệu này.

---

[Quay về mục lục](README.md) · [Chatbot RAG](06-chatbot-rag.md)
