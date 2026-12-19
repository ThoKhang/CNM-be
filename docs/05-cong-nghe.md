# Hướng dẫn công nghệ · Shop xe đạp

[Thư mục tài liệu](README.md) · Nhóm 7ae · Bản kế hoạch ngày 19/12/2026

## 1. Nên học gì trước

Giữ ba lựa chọn của nhóm là **ReactJS, Laravel và MySQL**. Các công nghệ còn lại dưới đây là đề xuất để xử lý vấn đề cụ thể của đồ án. Backend đã có Laravel 13, Sanctum và [composer.lock](../api/composer.lock). Cấu hình Docker dùng PHP 8.4, Apache và MySQL 8.4. Socialite, Stripe và các dịch vụ ngoài thuộc phần triển khai tiếp theo.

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

## 2. Chạy backend và thiết lập frontend

### Laravel và MySQL trong CNM-be

Mở Docker Desktop và chạy các lệnh tại gốc `CNM-be`. Lần đầu, làm theo [README](../README.md) để tạo `.env` riêng rồi chạy `docker compose -f compose.yaml -f compose.dev.yaml up -d --build`. Khi làm xong, dùng `docker compose stop`. Lần sau dùng `docker compose start`. Chế độ development dùng trực tiếp mã trong `api`, có Composer và PHPUnit. Bản đóng gói dùng `docker compose up -d --build`.

Kiểm tra [health](http://localhost:8080/api/v1/health). Compose nạp 23 bảng trên volume mới và chạy migration hạ tầng, hiện có 30 bảng. Dùng các migration bổ sung cho thay đổi tiếp theo. Xem [Cài MySQL và Docker](10-cai-dat-mysql.md) nếu chạy trên macOS, Linux hoặc muốn dùng MySQL đã cài.

### FE do NH khởi tạo trong CNM

```powershell
npm.cmd create vite@latest web -- --template react-ts
Set-Location web
npm.cmd install
npm.cmd install react-router @tanstack/react-query axios
npm.cmd run dev
```

Nếu dùng JavaScript thuần thì chọn template `react` thay vì `react-ts` và thống nhất cách kiểm dữ liệu runtime. Dùng `src/features` cho từng phần, `src/lib/http` cho client, `src/components` cho nút và trạng thái dùng chung. Đề xuất URL FE `http://localhost:5173` và BE `http://localhost:8080`. Đưa `VITE_API_ORIGIN=http://localhost:8080` vào cấu hình công khai. [Biến Vite](https://vite.dev/guide/env-and-mode) đi vào mã phía trình duyệt, không đặt khóa bí mật ở đây.

### Cấu hình tích hợp tiếp theo

Dự án trong [api](../api/README.md) đã có route API, Sanctum, CORS, model `User` và kết nối MySQL theo UTC. Chạy `composer install` khi phát triển bằng PHP cục bộ. Thêm gói Socialite, Stripe khi làm chức năng tương ứng. Kiểm tra tài khoản thử trước khi ghép FE.

Các biến dưới đây là ví dụ khi tích hợp dịch vụ ngoài. Khai báo khóa cấu hình trong `config/services.php` và đọc qua `config()`. Với Docker, khai báo thêm tên biến cần truyền cho service `api` trong Compose. Đặt giá trị thật trong môi trường riêng và giữ bản mẫu trống.

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=shop@example.test
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=http://localhost:8080/oauth/google/callback
FACEBOOK_CLIENT_ID=
FACEBOOK_CLIENT_SECRET=
FACEBOOK_REDIRECT_URI=http://localhost:8080/oauth/facebook/callback
STRIPE_SECRET=
STRIPE_WEBHOOK_SECRET=
OPENAI_API_KEY=
```

## 3. Quy trình phát triển cục bộ

Khi dùng Docker development, lưu PHP rồi gọi lại API hoặc chạy `docker compose exec api php artisan test`. Xem [README](../README.md) khi đổi thư viện hoặc cấu hình. Các bước PHP dưới đây dành cho chế độ chạy trực tiếp, khi đã chọn DB đúng theo [mục 4 của hướng dẫn](10-cai-dat-mysql.md).

1. Trong `CNM/web` chạy `npm.cmd ci` rồi `npm.cmd run dev`. Trước PR chạy `npm.cmd run lint`, `npm.cmd run build` và script test nhóm đã khai báo. Theo dõi `package-lock.json` trên Git.
2. Trong `CNM-be/api` chạy `composer install` theo `composer.lock`. Chỉ khi chưa có `.env` mới sao chép `.env.example`, điền cấu hình và tạo `APP_KEY` bằng `php artisan key:generate`. Không đổi khóa ứng dụng mỗi lần chạy.
3. Kiểm tra lại DB mục tiêu và migration. Trên DB cá nhân đã nạp 01 và 02, chạy `php artisan migrate --seed`. Các lần sau chạy `php artisan migrate` và chỉ seed lại khi seeder hỗ trợ chạy lặp. Chạy `php artisan storage:link` nếu sử dụng ổ public cho ảnh.
4. Mở ba terminal trong `api` cho `php artisan serve --host=localhost --port=8080`, `php artisan queue:work --tries=3` và `php artisan schedule:work`. Kiểm tra `php artisan route:list`, `php artisan schedule:list`. Worker chạy lâu cần khởi động lại khi đổi mã.
5. Cấu hình `api/.env.testing` với `DB_CONNECTION=mysql`, `DB_DATABASE=shop_xe_dap_test` và tài khoản `shop_test`. Bộ test hiện dùng MySQL và cố định tên DB cùng tài khoản thử trong `phpunit.xml`. Khi viết test tích hợp cần chuẩn bị schema thử riêng, nạp 01 rồi 02 và dùng thông tin đăng nhập riêng. Chạy `php artisan config:clear`, `php artisan db:show --env=testing`, xác nhận DB thử rồi mới `php artisan migrate --env=testing --seed` và `php artisan test`. Dùng transaction để cô lập dữ liệu từng ca khi phù hợp. Ca thử hai kết nối cần dữ liệu đã commit trong DB thử. Dữ liệu mẫu theo [hợp đồng](08-hop-dong-api.md).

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
- Trong môi trường thử đã đăng nhập Stripe CLI, chuyển sự kiện bằng `stripe listen --forward-to http://localhost:8080/api/v1/stripe/webhook`. Dùng secret do listener hiện tại cấp. Đọc raw body và `Stripe-Signature` bằng SDK. Chỉ route webhook không dựa vào cookie hay CSRF. Không tắt CSRF toàn hệ thống.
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

Giữ lịch sử tự viết code và trích dẫn thư viện theo yêu cầu trong ảnh. Hai tệp khởi tạo và truy vấn RAG đã được thử trên MySQL 8.0.46. Đã dựng Compose trên máy phát triển với MySQL 8.4.11 và kiểm tra kết nối từ Laravel 13.48.0. Kiểm thử nghiệp vụ sẽ theo từng chức năng.

---

[Quay về mục lục](README.md) · [Chatbot RAG](06-chatbot-rag.md)
