# BE-MH · Phạm Minh Huy

**Khung API, Sanctum, Socialite, tài khoản và kiểm soát quyền**  
Backend · Laravel và MySQL · CNM-be · Nhóm 7ae · Giao việc dự kiến ngày 19/12/2026

[Mục lục repo](../README.md) · [Phiếu FE của Phạm Minh Huy](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/pham-minh-huy.md) · [Phân công](../04-phan-cong.md) · [Bảng kiểm](../07-bang-kiem-yeu-cau.md) · [API](../08-hop-dong-api.md)

| Trường theo dõi | Ghi nhận |
| --- | --- |
| Trạng thái | Đã có nền tảng tài khoản và Sanctum. Cần xử lý quyền tài khoản bị khóa và bàn giao API phiên. |
| Người duyệt đề xuất | Trương Ngọc Châu (NC) |
| Tên dùng trên nhánh | `minhhuy` |
| Nhánh BE mẫu | `featurebe/minhhuy-dangnhap` |
| Commit và tiêu đề PR mẫu | `featurebe/minhhuy-dangnhap: Kiểm tra tên đăng nhập và mật khẩu` |
| Giờ dự kiến | 27 giờ BE ở mức cơ sở, tổng hai repo 45–59 giờ |
| Phối hợp trong buổi tới | Cùng Châu kiểm lại token cũ sau khi khóa tài khoản. Giao quy tắc tạo tên đăng nhập cho Châu và Quốc. |
| Mốc cuối | Tự kiểm và cập nhật phiếu trước 05/01/2027, duyệt 06/01, chốt bản nộp 07/01 |

## Kết quả kiểm tra chung ngày 25/12/2026

[FE `7954182`](https://github.com/ThoKhang/CNM/commit/7954182a56bd5edeb4b97c36b7d2a4c8838088a1) · [BE `7dcdc53`](https://github.com/ThoKhang/CNM-be/commit/7dcdc53fb4e7caf81be3614a5fa9990a85d3c072) · [Việc của tôi ở cả hai repo](../11-cong-viec-tung-thanh-vien.md#mh)

### Phần đã làm và kết quả kiểm thử

`06aa79b`, `5d9a536`, `3001c41` bổ sung cấu hình Sanctum, model tài khoản, mã xác thực, tài khoản xã hội, tên đăng nhập và ba tài khoản mẫu. Trên MySQL thử, `UserTest` đạt 2/2, `AccountModelsTest` 12/12, `UsernameTest` 9/9 và `CsrfCookieTest` 1/1. Lấy cookie CSRF trả 204.

### Lỗi và giới hạn hiện tại

Dùng lại token của khách sau khi khóa, `GET /cart` trả 403 nhưng `GET /me/addresses` vẫn trả **200**. `POST /auth/login`, `GET /me` và `GET /admin/users` trả 404. Pint báo [User.php](../../api/app/Models/User.php), [bootstrap/app.php](../../api/bootstrap/app.php) và [routes/api.php](../../api/routes/api.php). Các bài địa chỉ và thanh toán tạo người dùng thiếu `ten_dang_nhap` sau migration. Châu và Quốc sửa dữ liệu thử, giữ nguyên ràng buộc của cột.

### Việc còn lại theo thứ tự ưu tiên

1. Phối hợp Công Huy và Khang kiểm tra [cấu hình MySQL thử](../../api/config/database.php) và biến `DB_TEST_PASSWORD`. Bàn giao mẫu người dùng có tên đăng nhập duy nhất cho Châu và Quốc. Sửa định dạng ba tệp trên, chạy lại Pint.
2. Ưu tiên `BE-MH-2, 5, 6`. Kiểm tra tài khoản hoạt động sau Sanctum ở các API riêng tư và thu hồi phiên, token khi khóa. Thử T3 với khách, người dùng, quản trị và tài khoản khóa. Phiên cũ phải bị từ chối ở cả địa chỉ, giỏ và thanh toán.
3. Giao đăng ký, đăng nhập, đăng xuất và `/me` cho FE. Tiếp tục OAuth, mã dùng một lần, quản trị người dùng và cơ chế thử lại thư với Châu. Chạy T1, T2, T4, ghi số lần gửi của cùng một sự kiện.

Các đường dẫn API nghiệp vụ dùng tiền tố `/api/v1`. Xem [cách kiểm tra trên MySQL riêng](../04-phan-cong.md#kiem-tra-lai).

## Kết quả chịu trách nhiệm tại CNM-be

Sanctum và OAuth có state, thu hồi phiên, kiểm chính sách từng API, bảo vệ mã dùng một lần. Phụ trách khóa chống gửi trùng và chính sách thử lại thư H01-10.

**Điều kiện nghiệm thu chung** — Đăng xuất ở tab A làm tab B mất dữ liệu riêng. Một sự kiện thư bị phát lại không gửi thêm thư đã thành công.

### Nhánh và commit của Phạm Minh Huy trên CNM-be

Dùng `featurebe/minhhuy-<chucnang>`. Giữ phần `featurebe/minhhuy-` khi đổi việc. Viết liền tên chức năng bằng chữ thường không dấu, ví dụ `dangky`, `phanquyen`, `quenmatkhau`.

Mỗi commit bắt đầu bằng đúng tên nhánh, theo sau là `: ` và nội dung đã làm. Ghi mã yêu cầu ở phần báo cáo và mô tả PR. [Xem quy ước Git](../09-quy-uoc-git.md).

Xem trước mẫu tại gốc repo bằng lệnh sau.

```powershell
node tools/nhom-git.mjs mau minhhuy dangnhap "Kiểm tra tên đăng nhập và mật khẩu"
```

## Đầu vào và người cần phối hợp

NH chốt origin FE, TK giao MySQL và hai tệp SQL khởi tạo, NC nhận sự kiện thư. Chia sẻ cấu trúc /me, mã lỗi và user seed cho tất cả. Xác nhận callback Google/Facebook trước 22/12.

## Việc phải giao tại BE

Các mốc dưới đây là kế hoạch gốc. Trạng thái in đậm ghi nhận đến 25/12/2026. Chỉ đánh dấu khi đủ minh chứng cho toàn bộ đầu việc.

- [ ] **BE-MH-1 · 20–21/12** — **Đã có nền, còn cấu hình thử.** Dựng lại API từ bản sao mới, kiểm health, Sanctum, session, cache, queue và DB test theo [hướng dẫn](../10-cai-dat-mysql.md). Kiểm model nguoi_dung, ánh xạ tai_khoan_mang_xa_hoi và ma_xac_thuc. Viết migration bổ sung ten_dang_nhap. Ánh xạ tên khóa tiếng Việt, seed đủ vai trò. Điều phối thứ tự FK.
- [ ] **BE-MH-2 · 22–24/12** — **Chưa có API phiên.** Đăng ký, đăng nhập bằng tên hoặc email chuẩn hóa, băm mật khẩu, tái tạo và hủy phiên. Kiểm hoạt động và quyền admin ở BE. Thử Socialite với từng provider, callback có session và state.
- [ ] **BE-MH-3 · 25–26/12** — **Chưa có API.** Làm xác thực, gửi lại, quên, reset token có hạn dùng một lần và đổi mật khẩu. Gắn provider chỉ khi chứng minh quyền, chặn liên kết trùng và gỡ phương thức cuối. Không lưu token gốc.
- [ ] **BE-MH-4 · 27–28/12** — **Chưa có API.** CRUD theo B02, khóa/mở, không tự nâng quyền, chặn khóa admin cuối. Lấy lịch sử qua dịch vụ CH. Kiểm quy tắc khi tài khoản có đơn.
- [ ] **BE-MH-5 · 02/01** — **Còn lỗi quyền.** Rà middleware, policy các phần với từng chủ, rate limit, mã truy vết, ngoại lệ, token quá hạn. Chạy test với bốn kiểu phiên và ghi phần H04.

- [ ] **BE-MH-6 · 24–26/12 và 02/01** — **Chưa hoàn tất.** Cấp phiên mới khi đổi danh tính, chặn phiên cũ của tài khoản bị khóa, kiểm lại quyền trước khi liên kết OAuth. Tạo cơ chế H01-10 với khóa sự kiện, chỉ thử lại lỗi tạm thời tối đa 3 lần gửi tính cả lần đầu. Đưa lần gửi không rõ kết quả vào hàng kiểm tra. Giao hợp đồng job cho NC ngày 26/12, đối chiếu đủ thư ngày 02/01.

## Trách nhiệm đối chiếu với Word

Các mã dưới đây là trách nhiệm tổng thể của Phạm Minh Huy qua cả hai repo. Ghi quy tắc dữ liệu và quyền. Với chức năng thuần hiển thị, dẫn PR giao diện và ghi lý do không cần API mới.

| Nhóm | Dòng nhận chính | Hạn kiểm chung |
| --- | --- | --- |
| K01 · Xác thực tài khoản (Authentication) | Toàn bộ 10 dòng | 26/12 |
| K02 · Quản lý tài khoản cá nhân | K02-04, K02-05 | 26/12 |
| A01 · Xác thực quản trị viên | A01-01, A01-02, A01-03, A01-05 | 24/12 |
| A03 · Quản lý người dùng | Toàn bộ 8 dòng | 28/12 |
| H01 · Gửi email qua Mailtrap | H01-10 | 02/01 |
| H04 · Bảo mật hệ thống | Toàn bộ 8 dòng | 02/01 |

## Tình huống phải tự kiểm

- [ ] **BE-MH-T1** — Đăng ký hai username trùng sau chuẩn hóa bị từ chối. Mật khẩu không xuất hiện trong JSON.
- [ ] **BE-MH-T2** — Link đã dùng hoặc quá hạn không thể dùng lần nữa. Không gộp tự động hai tài khoản cùng email từ callback.
- [ ] **BE-MH-T3** — Khách nhận 401, user nhận 403 khi gọi admin. Tài khoản khóa bị chặn cả trên phiên cũ.

- [ ] **BE-MH-T4** — Chạy hai worker cùng sự kiện. Chỉ một worker nhận việc. Mô phỏng lỗi tạm, thành công và lỗi không rõ kết quả, lưu số lần và kết luận theo mã sự kiện.

**Bằng chứng cần có** — Danh sách route và middleware, kết quả test auth/RBAC, mẫu JSON đã ẩn dữ liệu và xác nhận OAuth thật từ hai provider.

**Phần đưa vào báo cáo chung** — Vẽ luồng đăng nhập thường, OAuth và bảng quyền khách, user, admin. Trình bày một lần khóa tài khoản khi đang đăng nhập. Gửi bản đầu cho NC trước 31/12, bổ sung kết quả thực trước 05/01. Phần viết chung giữa hai phiếu chỉ cần gửi một lần.

## Báo cáo cá nhân bắt buộc sau mỗi lần hoàn thành

Dòng **Kiểm tra chung** ghi nhận kết quả sau tích hợp. Các dòng cũ giữ nguyên bối cảnh khi thành viên tự kiểm. Phần xác nhận ở cuối phiếu dành cho người thực hiện và người duyệt.

Cập nhật ngay trong PR của repo này. Ghi mã việc ở trên và mã dòng Word tương ứng. Mỗi lần giao thêm một dòng mới, giữ lại lịch sử cũ. Nếu bị chặn, ghi việc đang chờ, người hỗ trợ và thời điểm kiểm tra lại. Không đưa khóa dịch vụ, dữ liệu riêng hay thông tin thẻ vào minh chứng.

| Ngày và giờ | Mã việc và yêu cầu | Đã làm gì, tệp thay đổi | PR hoặc SHA BE | Phiên bản FE đã ghép | Kết quả, bằng chứng | Còn vướng và hạn |
| --- | --- | --- | --- | --- | --- | --- |
| 25/12/2026 · **Kiểm tra chung** | BE-MH-1, 2, 5, 6 · K01, H04 | Nền tài khoản `06aa79b`, `5d9a536`, `3001c41` | `7dcdc53` | `7954182` | 24/24 bài về model, tên đăng nhập và CSRF đạt. T3 còn lỗi | Kiểm quyền chung và mở API phiên |

### Nhật ký kiểm thử trên BE

Ghi rõ API, vai trò, DB và trạng thái ban đầu. Chạy lại với dữ liệu thật trong môi trường thử nghiệm sau khi ghép hai repo. Ghi “mô phỏng” nếu còn dùng mock.

| Mã test và ngày | Điều kiện và thao tác hoặc lệnh | Mong đợi | Thực tế | Đạt, lỗi hoặc chưa chạy | Link bằng chứng |
| --- | --- | --- | --- | --- | --- |
| BE-MH-T1 | — | — | — | Chưa chạy | — |
| BE-MH-T2 · phần email · 26/12/2026 | Khách đăng ký, xác thực và gửi lại trên `shop_xe_dap_test`, mô phỏng mail bằng `Mail::fake()`. Chạy `docker compose exec -T api php vendor/bin/phpunit --filter EmailVerificationTest` | Mã dùng một lần, đúng mục đích, hạn 60 phút, gửi lại cách nhau ít nhất 60 giây | Đạt 7/7 ca, 97 kiểm tra. Mã cũ, đã dùng, hết hạn hoặc sai mục đích trả 422. Gửi quá nhanh trả 429 kèm `Retry-After` | Đạt phần BE-MH-3 cho K01-06, K01-07. Chưa đánh giá ghép tài khoản OAuth trong nhóm test này | [EmailVerificationTest](../../api/tests/Feature/EmailVerificationTest.php) · [Hợp đồng API](../08-hop-dong-api.md) |
| BE-MH-T3 · 25/12/2026 | Thử API quản trị và khóa tài khoản | Theo T3 ở trên | 401 và 403 đúng ở quản trị thanh toán, token cũ vẫn đọc được địa chỉ | Còn lỗi | Xem kết quả chung |
| BE-MH-T4 | — | — | — | Chưa chạy | — |
| BE-MH-T3 · một phần · 25/12/2026 | Dùng token đã cấp rồi khóa tài khoản thử | Không trả dữ liệu cá nhân | Giỏ 403, địa chỉ 200 | Lỗi quyền | [Các route](../../api/routes/api.php) |

### Bước 3.2 · 26/12/2026

Đã triển khai `POST /auth/forgot-password`, `POST /auth/reset-password` và `PATCH /me/password` cho K01-08, K01-09, K01-10, A01-05. Dùng chung VerificationTokenService, mã đặt lại có hạn 15 phút và cooldown 60 giây. Quên mật khẩu vẫn trả 200 chung trong cooldown. Đổi mật khẩu thu hồi personal access token, mã reset chưa dùng và xoay phiên hiện tại. Đặt lại mật khẩu hủy phiên gửi request nếu có session.

`PasswordManagementTest` có 15 ca cho băm token, thay mã, cooldown, hết hạn, sai mục đích, dùng lại, tài khoản khóa, đăng nhập bằng mật khẩu mới, user/admin, OAuth, Bearer token và session. Mail được mô phỏng bằng `Mail::fake()`, chưa thử SMTP thật. Chạy cùng EmailVerificationTest, AuthSessionTest, RegisterTest, SocialAuthTest và AccountModelsTest trên `shop_xe_dap_test` đạt 84/84 ca, 789 assertions. Pint đạt trên 6 tệp PHP thay đổi. Hai SQL khởi tạo giữ nguyên.

```powershell
docker compose exec -T api php vendor/bin/phpunit --filter 'PasswordManagementTest|EmailVerificationTest|AuthSessionTest|RegisterTest|SocialAuthTest|AccountModelsTest'
```

BE-MH-T2 phần mã đặt lại đã được kiểm thử. Chưa đánh dấu hoàn tất BE-MH-3 tổng thể vì phần liên kết và gỡ provider còn ngoài phạm vi bước này. Phiên ở trình duyệt khác chưa được thu hồi. [Hợp đồng request và response](../08-hop-dong-api.md) đã cập nhật.

### Bước 3.3 · 26/12/2026

Đã triển khai K02-04, K02-05 với `POST /me/social/{provider}/link` và `DELETE /me/social/{provider}`. API mở ý định kiểm mật khẩu hiện tại nếu có mật khẩu cục bộ, dùng phiên trình duyệt cho tài khoản social-only, lưu ý định 10 phút. Callback Socialite giữ kiểm tra state, tiêu thụ ý định một lần, đối chiếu user/provider/hạn dùng và trạng thái hoạt động. Danh tính đã thuộc user khác bị từ chối, không chuyển phiên sang chủ khác. Liên kết thành công xoay ID phiên và CSRF.

API gỡ khóa dòng user trong transaction, kiểm tra còn mật khẩu hoặc provider khác trước khi xóa và trả UserResource mới. Phương thức cuối nhận `409 KHONG_THE_GO_PHUONG_THUC_CUOI`. Hai SQL khởi tạo giữ nguyên.

`SocialLinkManagementTest` gồm 19 ca trên `shop_xe_dap_test`. Google/Facebook dùng HTTP giả lập, vẫn chạy kiểm tra state thật của Socialite. Nhóm hồi quy cùng SocialAuthTest, PasswordManagementTest, AuthSessionTest và AccountModelsTest đạt 72/72 ca, 735 assertions. Route đã kiểm tra middleware auth, trạng thái hoạt động và session/CSRF của API mở liên kết. Chưa kiểm tra ứng dụng Google/Facebook thật.

```powershell
docker compose exec -T api php vendor/bin/phpunit --filter 'SocialLinkManagementTest|SocialAuthTest|PasswordManagementTest|AuthSessionTest|AccountModelsTest'
```

BE-MH-3 phần liên kết/gỡ và BE-MH-6 phần chứng minh quyền liên kết đã có triển khai cùng kiểm thử. BE-MH-6 về chống gửi lặp email và thử lại vẫn ngoài phạm vi bước này. [Hợp đồng và ví dụ Postman](../08-hop-dong-api.md) đã cập nhật, bao gồm yêu cầu giữ cùng cookie phiên từ lúc mở ý định đến callback.

### Chốt bàn giao

- [ ] Đã đính kèm kết quả test MySQL, quyền truy cập, ví dụ request/response và migration hoặc cấu hình cần thêm.
- [ ] Đã nêu cách chạy lại, lỗi còn tồn tại và phần ngoài phạm vi.
- [ ] Đã liên kết PR của cả hai repo và cập nhật dòng phụ trách trong bảng kiểm chung sau khi được duyệt.
- [ ] Đã gửi phần PDF, chuẩn bị demo và xác nhận không còn dữ liệu nhạy cảm trong bằng chứng.

| Người xác nhận | Ngày | Phiên bản đã kiểm | Nhận xét, yêu cầu sửa hoặc kết luận |
| --- | --- | --- | --- |
| Phạm Minh Huy | — | — | Chưa tự xác nhận |
| Trương Ngọc Châu | — | — | Chưa duyệt |
