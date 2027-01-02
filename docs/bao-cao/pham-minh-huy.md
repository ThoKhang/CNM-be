# BE-MH · Phạm Minh Huy

**Khung API, Sanctum, Socialite, tài khoản và kiểm soát quyền**  
Backend · Laravel và MySQL · CNM-be · Nhóm 7ae · Giao việc dự kiến ngày 19/12/2026

[Mục lục repo](../README.md) · [Phiếu FE của Phạm Minh Huy](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/pham-minh-huy.md) · [Phân công](../04-phan-cong.md) · [Bảng kiểm](../07-bang-kiem-yeu-cau.md) · [API](../08-hop-dong-api.md)

| Trường theo dõi | Ghi nhận |
| --- | --- |
| Trạng thái | **[Rà soát 01/01/2027](#hien-tai)** · Kiểm OAuth và Mailtrap trên môi trường thử, đối chiếu mã lỗi phiên với FE. |
| Người duyệt đề xuất | Trương Ngọc Châu (NC) |
| Tên dùng trên nhánh | `minhhuy` |
| Nhánh BE mẫu | `featurebe/minhhuy-khoiphucmail` |
| Commit và tiêu đề PR mẫu | `featurebe/minhhuy-khoiphucmail: Khôi phục lượt gửi bị mất khi hàng đợi gián đoạn` |
| Giờ dự kiến | 27 giờ BE ở mức cơ sở, tổng hai repo 45–59 giờ |
| Phối hợp trong buổi tới | Châu kiểm nội dung và việc nhận thư thật. Minh Huy kiểm OAuth, Mailtrap và cơ chế gửi lại. Công Huy đối chiếu lịch sử đơn. |
| Mốc cuối | Tự kiểm và cập nhật phiếu trước 05/01/2027, duyệt 06/01, chốt bản nộp 07/01 |

<a id="hien-tai"></a>

## Việc cần làm sau khi ghép develop · 01/01/2027

[FE e0b9385](https://github.com/ThoKhang/CNM/commit/e0b93853d9c9f4d801f4c1e334b291a5affc5b61) · [BE 7abc19e](https://github.com/ThoKhang/CNM-be/commit/7abc19e7396639df264a9ea04dc8730cc0477de1) · [Sáu mã việc BE](#pham-vi) · [Nhật ký và minh chứng](#bao-cao)

**Ước tính chung hai repo · 24/33 mục có luồng chính, 9 mục một phần · 86,4%.** K01-04 đến K01-09, K02-04, K02-05 và H01-10 còn một phần. A03-08 đã có phân trang. Mỗi mục hoàn thành một phần được tính 0,5 điểm. Mức này phản ánh tiến độ kỹ thuật. Nhóm vẫn cần nghiệm thu trên bản demo.

### Đã hoàn thành và kiểm tra

BE #61 đã có phân trang A03-08, xử lý lỗi phiên, bảo vệ phương thức đăng nhập cuối và kiểm token cũ. Khách vào API quản trị nhận 403. `GET /api/v1/admin/users/{id}/orders?per_page=1&page=1` trả 200, tổng 2 đơn và 2 trang trên bộ dữ liệu ban đầu. Worker hoạt động. Đã có kiểm thử mô phỏng SMTP và OAuth.

Bản BE đã ghép đạt 1.237/1.237 kiểm thử Unit và Feature, cùng 4/4 kiểm thử tích hợp trên MySQL tạm.

### Lỗi hiện tại và việc chưa hoàn thành

**Thiếu xác minh dịch vụ ngoài.** API kiểm tra dùng mailer `log` và chưa cấu hình client Google, Facebook. Chưa chứng minh liên kết thật mở đúng máy, thư vào Mailtrap hay gửi lại qua SMTP. Lỗi chờ chuyển trang của FE chưa phải bằng chứng API khóa nhầm tài khoản.

### Thứ tự xử lý đề xuất

1. **BE-MH-1, 4 và 5 · 01–02/01.** Kiểm `/api/v1/me` với khách, người đã đăng nhập, bị khóa rồi mở lại. So sánh 401 hết phiên, 403 `KHONG_CO_QUYEN`, 403 `TAI_KHOAN_BI_KHOA` và 409 `KHONG_THE_GO_PHUONG_THUC_CUOI`. Ghi mã tra cứu, bảo đảm token cũ không dùng lại sau mở khóa. Kiểm lịch sử chỉ trả đơn của ID yêu cầu, phân trang ổn định và từ chối người thiếu quyền.
2. **BE-MH-2 và 3.** Đối chiếu callback trong [mẫu cấu hình](../../.env.example) với dịch vụ thử. Kiểm đăng nhập, hủy cấp quyền, liên kết bị trùng và gỡ phương thức cuối. Đăng ký tài khoản thử, xác minh email, gửi lại, đặt lại mật khẩu đúng một lần và kiểm liên kết cũ.
3. **BE-MH-6 · 03–04/01.** Trên máy thử đặt SMTP của cùng hộp Mailtrap cho API và worker, cập nhật cấu hình cả hai tiến trình. Theo [MailEventDispatcher](../../api/app/Services/MailEventDispatcher.php), thử lỗi tạm bằng bộ gửi mô phỏng, kiểm thời gian chờ, số lần thử và quét lại không tạo hai job. Xác nhận thư tài khoản trong hộp thử. Châu phụ trách gửi thư thật.

### Cách kiểm lại và điều kiện bàn giao

Từ `CNM-be`, chạy nhóm kiểm thử trên MySQL tạm của Compose. Dòng cuối chỉ dừng môi trường thử riêng của phiếu này.

```powershell
docker compose -p kt0101mh -f compose.cart-test.yaml run --rm --build api php artisan test --filter "AuthSessionTest|SocialAuthTest|SocialLinkManagementTest|AdminUserReadTest|AdminUserWriteTest|MailEventDispatcherTest|AccountMailEventTest"
docker compose -p kt0101mh -f compose.cart-test.yaml down
```

Lưu bảng mã HTTP, kết quả phiên trước và sau mở khóa, số job và ID thư đã che thông tin. Ghi riêng các ca OAuth, SMTP mô phỏng và ca thực hiện qua dịch vụ thử.

Trước 05/01, bổ sung vào [nhật ký](#bao-cao) mã việc, SHA hai repo, kết quả thực tế, bằng chứng đã che dữ liệu và việc còn vướng. Khi duyệt ngày 06/01, chạy lại ca trọng tâm trên bản dự kiến chốt 07/01. Đề xuất dành 08–10/01 cho diễn tập và kiểm tra lại lỗi phát sinh.

---

> **Lịch sử đến 31/12/2026.** Các phần bên dưới ghi nhận từng phiên bản cũ. Dùng [việc sau merge ngày 01/01](#hien-tai) để chọn việc tiếp theo hoặc mở [bảng phân công đã cập nhật](#pham-vi).

<a id="kiem-tra-3112"></a>

## Chốt hợp đồng phiên, kiểm Mailtrap và OAuth · 31/12/2026

> **Cập nhật trên nhánh cá nhân** · Xem [bản thảo cho Châu và minh chứng cuối năm](#minh-chung-3112). Phần rà soát develop bên dưới giữ nguyên số liệu và việc còn mở ở thời điểm sau khi ghép nhánh.

**Kiểm tra chung trên develop** · [FE 91af4a5](https://github.com/ThoKhang/CNM/commit/91af4a59e3d78cc9103d9beb3c3479f73478a52c) · [BE a6e655f](https://github.com/ThoKhang/CNM-be/commit/a6e655f085c46e37d5db46f7a15f3978d36444bd) · [Sáu mã việc BE](#pham-vi) · [Nhật ký](#bao-cao)

**Ước tính chung FE và BE · 84,8%**. Trong 33 yêu cầu có 23 mục đã có luồng chính, 10 mục một phần và 0 mục chưa tích hợp. Mỗi mục một phần tính 0,5 điểm. Đây là kết quả rà soát kỹ thuật, chưa thay thế nghiệm thu.

**Còn một phần** · K01-04 đến K01-09, K02-04, K02-05, A03-08, H01-10.

### Đã hoàn thành và kiểm chứng

- [x] [BE #43](https://github.com/ThoKhang/CNM-be/pull/43) đã ghép thư xác thực và đặt lại mật khẩu vào luồng sự kiện. Laravel nhận đăng nhập và đọc phiên cho khách, admin. Các nhóm `AuthSessionTest`, `SocialLinkManagementTest` và `MailEventDispatcherTest` đạt trong bộ MySQL thử.
- [x] Worker đã khởi chạy cùng API và scheduler. Một job thư hủy đơn trên DB thử ghi lịch sử thành công với `log`. Ca này chỉ xác nhận đường đi của job.

### Lỗi và việc chưa hoàn thành

Frontend đang dùng một số phản hồi 403 giả không đúng ý nghĩa. API trên máy kiểm tra chưa có client Google và Facebook. [UserController](../../api/app/Http/Controllers/Admin/UserController.php#L66) cắt ở 5 đơn gần nhất nên cần đường xem toàn bộ lịch sử A03-08.

### Các bước xử lý

1. **BE-MH-2 và 5.** Lập bảng phản hồi thực tế cho 401, 403 sai quyền, 403 bị khóa và lỗi gỡ liên kết cuối. Ghi HTTP, mã nghiệp vụ, `request_id` và kết quả `/me`. Kiểm tra một token cũ sau khóa rồi mở khóa. Phối hợp FE sửa mock theo đúng hợp đồng.

2. **BE-MH-3 và 6.** Trên môi trường thử, cấu hình SMTP của hộp Mailtrap cho cả API và worker, nạp lại cấu hình khi đổi biến môi trường. Đăng ký, gửi lại xác minh, quên mật khẩu. Mỗi liên kết phải đúng người, hết hạn và chỉ dùng được theo quy tắc của hệ thống. Giả lập lỗi tạm rồi thành công, kiểm số lần thử cùng mã sự kiện và không phát trùng.

3. **BE-MH-2 và 4.** Thử callback Google/Facebook, hủy yêu cầu và xung đột liên kết. Gắn màn xem thêm vào danh sách đơn quản trị theo `ma_nguoi_dung`, phân trang và kiểm quyền admin. Giữ giới hạn 5 ở phần tóm tắt nếu có đường sang danh sách đầy đủ.

### Kiểm tra lại và báo cáo

Kiểm hai tài khoản, tài khoản bị khóa và admin. Xem thư trong Mailtrap, che địa chỉ, URL chứa token và bí mật. Chuyển kết quả cho Châu kiểm luồng gửi thật. Không dùng trạng thái queue trống để kết luận đã nhận thư.

Tại `CNM-be`, chạy nhóm kiểm thử trên MySQL tạm riêng. Lệnh `down` cuối chỉ dọn môi trường thử này.

```powershell
docker compose -p velo7mhcheck -f compose.cart-test.yaml run --rm --build -T api php artisan test --filter="AuthSessionTest|SocialAuthTest|SocialLinkManagementTest|AccountMailEventTest|MailEventDispatcherTest|AdminUserReadTest"
docker compose -p velo7mhcheck -f compose.cart-test.yaml down
```

Ghi thêm vào [nhật ký](#bao-cao) mã việc, PR hoặc SHA hai repo, dữ liệu thử, kết quả mong đợi và thực tế, minh chứng đã che thông tin riêng và phần còn vướng. Chỉ tự xác nhận các ca đã chạy.

---

<a id="kiem-tra-3012"></a>

## Lịch sử rà soát develop · 30/12/2026

> Các số liệu và ô việc dưới đây thuộc lần kiểm tra trước. Dùng [kết quả sau khi ghép PR #38](#hien-tai) để xác định việc cần làm tiếp.

**Bản đã kiểm tra** · [FE 77d0f7e](https://github.com/ThoKhang/CNM/commit/77d0f7e91b0fcb96ca27398dfc5bda34e287bf02) · [BE 4dd5d5a](https://github.com/ThoKhang/CNM-be/commit/4dd5d5ab4edd21fd49f76081e5abbb1ff9d9d828) · [Phạm vi](#pham-vi) · [Ghi kết quả](#bao-cao)

**Kết quả đã ghi nhận** · [BE #43](https://github.com/ThoKhang/CNM-be/pull/43) đã đưa thư xác thực và đặt lại mật khẩu vào cơ chế sự kiện. Đăng nhập và đọc phiên thành công với Laravel. Đợt này chưa gửi thư qua Mailtrap hay chạy OAuth với nhà cung cấp.

**Tiến độ chung của Phạm Minh Huy ở hai repo** · 23/33 mục có luồng chính, 10 mục làm một phần, 0 mục thiếu tích hợp. Ước tính **84,8%** khi mỗi mục một phần tính 0,5 điểm. Đây là số liệu rà soát kỹ thuật, chưa có xác nhận nghiệm thu.

- Đang làm hoặc còn phải kiểm chứng · K01-04 → K01-09, K02-04 → K02-05, A03-08, H01-10.

### 1. Làm rõ hợp đồng phiên và liên kết tài khoản · K01, K02, B02

- [ ] Trên môi trường thử dùng đúng origin React. Đợt kiểm tra chạy với `SANCTUM_STATEFUL_DOMAINS=localhost:5173`, `FRONTEND_URL=http://localhost:5173` và phiên database. Xác nhận khách chưa đăng nhập gọi `GET /api/v1/me` nhận 401. Đăng nhập bằng username và mật khẩu với hai vai trò rồi đọc lại `/me` phải được 200.
- [ ] Ghi mã lỗi có cấu trúc cho thiếu quyền và khóa tài khoản. Thử khách truy cập quản trị, khóa khi còn hai phiên, mở khóa rồi dùng lại phiên cũ. Kiểm [AccountSessionIsolationTest](../../api/tests/Feature/AccountSessionIsolationTest.php) và [AuthSessionTest](../../api/tests/Feature/AuthSessionTest.php). Gửi FE phản hồi đã che cho 401, 403 khóa và 403 thiếu quyền. Ca trình duyệt đang chờ sai hướng chuyển trang, chưa có bằng chứng đăng nhập Laravel bị hỏng.
- [ ] Kiểm callback Google, Facebook trên ứng dụng thử, sai trạng thái, người dùng từ chối, xung đột định danh và gỡ phương thức đăng nhập cuối. Với [UserController](../../api/app/Http/Controllers/Admin/UserController.php#L65), `don_hang_gan_day` chỉ lấy 5 đơn. Chốt nhu cầu A03-08 với Công Huy, bổ sung đường đọc phân trang theo người dùng nếu cần lịch sử đầy đủ. Duyệt cùng Châu phản hồi đánh giá công khai đã bỏ mã nội bộ.

### 2. Mailtrap, hàng đợi và gửi lại · H01-10

- [ ] Đợt kiểm tra quan sát `queue.default=database` và `mail.default=log`. Sau hủy đơn có một sự kiện chờ và một job. [Lịch chạy](../../api/routes/console.php#L24) có `mail:recover-stuck`. Cùng Khang xác nhận tiến trình `queue:work` xử lý đúng hàng đợi trên máy thử, cấu hình gửi vào Mailtrap Sandbox và khởi động lại worker sau khi đổi cấu hình.
- [ ] Tạo thư xác thực và đặt lại mật khẩu bằng tài khoản thử. Theo dõi sự kiện, job, lần gửi và thư nhận trong Mailtrap. Kiểm liên kết dùng một lần và hết hạn. Mô phỏng lỗi tạm trong [MailEventDispatcher](../../api/app/Services/MailEventDispatcher.php) và [SendMailEvent](../../api/app/Jobs/SendMailEvent.php). Giữ khoảng chờ 60 giây, tối đa 3 lượt. Ca đang gửi quá 180 giây phải chuyển sang kiểm tra, tránh gửi trùng khi kết quả đến muộn.
- [ ] Chạy hai lượt phục hồi đồng thời, so số job và nhật ký. Bàn giao cho Châu cấu trúc trạng thái và lý do lỗi đã che. Châu xác nhận gửi thật, gồm thư thanh toán và hoàn tiền. Quốc phụ trách giao dịch Stripe.

### Kiểm tra và bàn giao BE-MH

Chạy trong `CNM-be` với Docker. [Cấu hình kiểm thử](../../compose.cart-test.yaml) dùng MySQL tạm riêng. Lưu kết quả trước khi dừng môi trường thử.

```powershell
docker compose -p kiemmh3012 -f compose.cart-test.yaml run --rm --build api php artisan test --filter='AuthSessionTest|AccountSessionIsolationTest|AdminUserReadTest|AdminUserWriteTest|SocialAuthTest|SocialLinkManagementTest|PasswordManagementTest|EmailVerificationTest|AccountMailEventTest|MailEventDispatcherTest'
docker compose -p kiemmh3012 -f compose.cart-test.yaml down
```

Ghi bảng trạng thái phiên và số lượt gửi trên Mailtrap, gồm cả ca thất bại. Với B03, cùng Khang thử MySQL trống bằng hai tệp SQL, xác nhận 23 bảng trước migration bổ sung, sau đó kiểm migration, seed, ràng buộc, FULLTEXT và cosine trên DB thử.

Ghi thêm một dòng vào [nhật ký](#bao-cao) với mã yêu cầu, PR hoặc SHA hai repo, ca đạt và ca còn lỗi. Che dữ liệu cá nhân, khóa và thông tin phiên. Theo B05, nếu có thêm thư viện hoặc tài sản, ghi nguồn và cập nhật hướng dẫn cài đặt trong PR.

---

> **Lịch sử trước lần kiểm tra này** · Các ghi chú dưới đây phản ánh phiên bản tại thời điểm ghi. Dùng [kết quả mới nhất](#hien-tai) để xác định thứ tự xử lý.

<a id="ra-soat-2912"></a>

## Sau khi ghép BE #44 · 29/12/2026

**Bản develop** · FE [2c1e769](https://github.com/ThoKhang/CNM/commit/2c1e769) · BE [96a3c46](https://github.com/ThoKhang/CNM-be/commit/96a3c46) · [Sáu mã việc](#pham-vi) · [Ca tự kiểm](#tu-kiem) · [Nhật ký](#bao-cao)

| Đã xong chức năng chính | Còn một phần hoặc chờ kiểm chứng | Chưa có bản tích hợp hoặc bằng chứng |
|---|---|---|
| `BE-MH-1`, `BE-MH-2`, `BE-MH-3`, `BE-MH-4`, `BE-MH-6` | `BE-MH-5` | — |

**Đã làm và kiểm chứng.** Đã có Sanctum, đăng ký, xác thực, quên và đổi mật khẩu, liên kết xã hội, phân quyền quản trị, khóa và thu hồi phiên. [BE #43](https://github.com/ThoKhang/CNM-be/pull/43) đã ghi sự kiện thư tài khoản. Lượt kiểm thử chung có 25/25 ca AccountMailEvent và 31/31 ca MailEventDispatcher đạt.

**Lỗi và phần chưa hoàn thành.** Máy phát triển dùng `queue=database` và `mail=log`, chưa có worker thường trực trong Compose. Thư tài khoản bị chặn với bộ gửi log để bảo vệ mã. Yêu cầu quên mật khẩu trả 200 chưa chứng minh thư đến. Một thư đã được máy nhận SMTP cục bộ nhận trong lần thử trước, còn thiếu Mailtrap trên bản chung.

### Việc cần làm tiếp

1. **30/12 · Chuẩn bị hộp thử.** Kiểm [SmtpMailEventSender.php](../../api/app/Services/SmtpMailEventSender.php#L100) và cấu hình Laravel mà API và worker thực sự đọc. Dùng SMTP của Mailtrap Sandbox, bỏ biến `MAIL_URL` rỗng hoặc ghi đè sai. Sau khi thay biến môi trường, tạo lại dịch vụ liên quan. Không ghi khóa vào Git.
2. Cùng Khang chạy worker trên DB thử. Đăng ký, yêu cầu gửi lại, quên mật khẩu. Theo dõi `su_kien_gui_mail` → `jobs` → `lich_su_gui_mail` → hộp Mailtrap. Nếu job đứng, kiểm cùng DB và tên hàng đợi. Nếu lịch sử báo cấu hình không phù hợp, kiểm transport SMTP và cấu hình cache. Chỉ thử lại khi đã rõ kết quả lần gửi trước.
3. **Đến 02/01 · Thử quyền và mã.** Mã mới dùng được một lần. Mã cũ, hết hạn, dùng lại và sai người phải bị từ chối. Sau đặt lại, thử phiên cũ trên hai tab. Kiểm 401, 403 thiếu quyền và 403 tài khoản khóa, kèm mã truy vết. Google và Facebook cần kiểm riêng khi có client thử.

### Kiểm tra trước khi báo hoàn thành

156/156 ca của các lớp kiểm thử bên dưới đạt trên MySQL thử. Chạy từ `CNM-be` với Docker. Lệnh dùng MySQL thử riêng.

```powershell
docker compose -p phieumh44 -f compose.cart-test.yaml run --rm -T --build api php artisan test --filter="AccountMailEventTest|MailEventDispatcherTest|AccountSessionIsolationTest|AuthSessionTest|EmailVerificationTest|PasswordManagementTest|AdminUser"
docker compose -p phieumh44 -f compose.cart-test.yaml down
```

**Điều kiện đạt.** Hai mẫu xác thực và đặt lại có thư thực nhận trong Mailtrap, một lần thành công mỗi sự kiện. Bàn giao cho Châu thời điểm, loại và kết quả đã che. Không chụp URL chứa mã.

Ghi kết quả thực tế vào [nhật ký](#bao-cao) kèm hai mã commit và bằng chứng đã che dữ liệu. Gửi bản thảo cho Châu ngày 31/12, hoàn tất tự kiểm trước 05/01/2027, duyệt chéo 06/01 và chốt nội bộ 07/01.

> **Lịch sử trước BE #44.** Các nhận xét và việc dự kiến trong những lần rà soát bên dưới phản ánh phiên bản khi đó. Dùng [mục hiện tại](#hien-tai) và [sáu mã việc đã cập nhật](#pham-vi) để giao việc tiếp.

## Lịch sử rà soát ngày 29/12/2026 trước BE #44

[Việc được giao](#pham-vi) · [Ca tự kiểm](#tu-kiem) · [Báo cáo và kiểm thử](#bao-cao) · [Cách chạy lại](../04-phan-cong.md#chay-lai)

**Việc dự kiến ở mốc cũ** · Cùng Khang và Châu chốt cấu hình worker, thử lại lỗi gửi và Mailtrap. **Mốc phối hợp dự kiến** · 30/12 · phiên, 02/01 · thư.

| Phần rà soát | Kết quả |
| --- | --- |
| Đã thực hiện và kiểm tra | Đã có SmtpMailEventSender, đăng ký dịch vụ và job SendMailEvent. Đăng ký lại cùng sự kiện hai lần chỉ đưa một job vào hàng đợi. SMTP cục bộ đã nhận thư. |
| Lỗi hoặc phần chưa đủ bằng chứng | Compose phát triển còn thiếu tiến trình xử lý hàng đợi thường trực. Đã kiểm chứng khi chạy worker riêng. Thư cục bộ chưa xác nhận đủ tám loại thư, các liên kết và mẫu nội dung trên Mailtrap. |
| Phiên bản kiểm tra | FE [e2af8a5](https://github.com/ThoKhang/CNM/commit/e2af8a54a985834b8c74ed9f3afad81cc92cdab7) · BE [fe99596](https://github.com/ThoKhang/CNM-be/commit/fe9959600ddc2d364440930539d4f5fe98069aac). PR trong đợt này [#34](https://github.com/ThoKhang/CNM-be/pull/34). |

### Hướng dẫn sửa và kiểm tra lại

[SmtpMailEventSender.php](../../api/app/Services/SmtpMailEventSender.php) · [AppServiceProvider.php](../../api/app/Providers/AppServiceProvider.php) · [MailEventDispatcher.php](../../api/app/Services/MailEventDispatcher.php) · [SendMailEvent.php](../../api/app/Jobs/SendMailEvent.php) · [UserController.php](../../api/app/Http/Controllers/Admin/UserController.php)

1. Giữ kiểm tra quyền cho các API đơn và quản trị. Dùng khách thử /admin, khóa bằng `PATCH /admin/users/{id}/status` rồi đọc /me và /orders ở phiên cũ. Mở khóa và thử lại với phiên mới.
2. Cùng Khang cấu hình worker dùng cùng kết nối database với API trên môi trường thử. Cùng Châu chuyển SMTP sang Mailtrap Sandbox, làm mới cấu hình và khởi động lại worker. Giữ thông tin kết nối ngoài Git.
3. Chạy MailEventDispatcherTest. Mô phỏng lỗi tạm thời, lỗi vĩnh viễn và trường hợp chưa rõ thư đã đến hay chưa. Giới hạn ba lần tính cả lần đầu cho lỗi tạm, dừng khi lỗi vĩnh viễn và đối soát trước khi gửi lại trường hợp chưa rõ.
4. Thử `mail:recover-stuck` trên dữ liệu giả lập bị kẹt. Ghi mã sự kiện cho Châu tra từng lần gửi. Với xác minh và đặt lại mật khẩu, kiểm tra nơi đang gọi gửi trực tiếp để tránh kích hoạt thêm luồng thứ hai.

**Điều kiện bàn giao** · Đối chiếu su_kien_gui_mail, lich_su_gui_mail và failed_jobs. Gửi lặp cùng nghiệp vụ chỉ có một thư thành công. Ghi riêng kết quả từng loại lỗi và biên nhận đã che thông tin.

**Kiểm tra chung ngày 29/12** · Pint đạt 268 tệp. PHPUnit đạt 644/644 test với 7.224 lần xác nhận trên MySQL tạm. Đường dẫn API nghiệp vụ dùng tiền tố `/api/v1`.

**Phạm vi [nhật ký](#bao-cao)** · Các ca tích hợp tài khoản, đơn, thư và chat ghi theo lượt sau 9 PR (`aa4b193` và `bc2e99c`). Lượt sau hai bản sửa kiểm tra lại trang chủ, bộ lọc, ảnh và bộ test tự động. Các bước còn thiếu ở trên là hướng dẫn cho lần chạy tiếp theo.

<a id="moc-2812"></a>

<details>
<summary>Lịch sử ngày 28/12 · dùng để so sánh với kết quả mới</summary>

## Cập nhật ngày 28/12/2026

[Việc được giao](#pham-vi) · [Ca tự kiểm](#tu-kiem) · [Báo cáo và kiểm thử](#bao-cao)

**Đã kiểm chứng.** Các API phiên và quản trị đã qua 21 ca phiên, 23 ca đọc và 31 ca ghi tài khoản. Đã thử tạo, sửa, khóa, mở khóa và vô hiệu hóa tài khoản qua HTTP. BE #29 đã ngăn thêm job trùng khi worker dừng, khôi phục job bị mất và sửa thứ tự import. 22 ca ban đầu của nhóm [điều phối thư](../../api/tests/Feature/MailEventDispatcherTest.php) đạt.

**BE-MH-6 · H01-10 · Đã xử lý lỗi worker dừng trước khi nhận lượt.** Trước khi sửa, hai lần chạy đều lỗi khởi tạo `MailEventSender`, sự kiện vẫn `cho_xu_ly` với 0 lượt. Trên nhánh `featurebe/minhhuy-smtpmail`, [AppServiceProvider](../../api/app/Providers/AppServiceProvider.php) đã đăng ký `MailEventSender` với [SmtpMailEventSender](../../api/app/Services/SmtpMailEventSender.php). [SendMailEvent](../../api/app/Jobs/SendMailEvent.php) gọi `claim`, gửi một lần ngoài giao dịch rồi gọi `finish`. Chỉ bộ điều phối cấp lượt tiếp theo.

**Kiểm thử tích hợp.** Với queue MySQL, binding ứng dụng và `Mail::fake()`, ba lần quét ở giây 61, 122 và 183 giữ nguyên một job. Chạy `queue:work database --once` gửi đúng một thư, ghi một dòng `lich_su_gui_mail` ở lượt 1 và chốt `thanh_cong`. Khi transport báo lỗi kết nối, lượt 1 ghi `that_bai`, sự kiện chuyển `cho_thu_lai` và lượt 2 thành công sau 60 giây. Người nhận bị xóa hoặc địa chỉ sai dừng ở lượt 1 với `that_bai_vinh_vien`.

**H04-08 · Lịch sử gửi.** Khóa duy nhất `(ma_su_kien, lan_thu)` chặn gửi trùng. Khi thiếu email hợp lệ, lịch sử dùng `khong-xac-dinh@example.invalid` để đáp ứng ràng buộc MySQL. Bộ gửi chỉ lưu thông báo lỗi cố định. Mất phản hồi sau khi gửi dữ liệu đưa sự kiện vào `can_kiem_tra`. Lịch sử chỉ có hai trạng thái nên ghi `that_bai` kèm yêu cầu đối soát, chưa thể kết luận thư có đến hay không. Hai luồng cấp liên kết xác thực và đặt lại mật khẩu vẫn gửi trực tiếp, không đưa mã gốc vào hàng đợi.

### Thứ tự xử lý đề xuất

1. **28–29/12 · BE-MH-6.** Cùng Châu và Khang đối chiếu số thư đến Mailtrap Sandbox với mã sự kiện, số lượt và lịch sử trên DB thử. Che thông tin nhạy cảm khi lưu bằng chứng.
2. **29–30/12 · BE-MH-2, 3.** Rà xác thực và đặt lại mật khẩu đang gửi trực tiếp. Trước khi chuyển đường gửi, chốt với Châu định danh sự kiện và cách lấy nội dung. Kiểm một lần cấp mã chỉ gửi một thư, mã cũ hết hiệu lực. Chỉ điều phối thử lại lỗi tạm thời, tối đa ba lượt kể cả lần đầu. Kết quả chưa rõ chuyển kiểm tra.
3. **Trước 02/01 · BE-MH-1, 4, 5.** Chạy lại T1–T4 trên MySQL riêng. Ghi phản hồi đã che dữ liệu cho khách vãng lai, khách thường, admin và tài khoản đã khóa ở đơn, thanh toán, chat. Xác nhận phiên cũ không hoạt động trở lại sau mở khóa và quản trị viên cuối được bảo vệ. Gửi kết quả H04 cho nhóm.

**Kết quả trên nhánh SMTP.** [Compose kiểm thử](../../compose.cart-test.yaml) chạy MySQL 8.4 với `shop_xe_dap_test` và `shop_test`. Pint đạt 254/254 tệp. [MailEventDispatcherTest](../../api/tests/Feature/MailEventDispatcherTest.php) đạt 31/31 ca, 358 lần xác nhận, gồm 22 ca cũ và 9 ca mới. Toàn bộ PHPUnit đạt 603/603 ca, 6.633 lần xác nhận. Thử thêm qua SMTP cục bộ trong container, máy chủ trả 250 thì sự kiện `thanh_cong`, ngắt kết nối sau khi nhận nội dung thì `can_kiem_tra`. Chưa xác minh thư đến Mailtrap Sandbox.

**Lần kiểm tra trước khi bổ sung bộ gửi.** BE `7fc40ba` với bộ nạp 3D cục bộ, ghép FE `cdebafb` kèm sửa build và điều hướng. Trên MySQL 8.4 riêng, PHPUnit đạt 594/594 ca với 6.528 lần xác nhận. Pint đạt 252 tệp. [Cấu hình kiểm thử](../../compose.cart-test.yaml). Phần cục bộ chưa có trong hai mã commit trên.

</details>

<details>
<summary>Lịch sử kiểm tra ngày 27/12 sau 6 PR · giữ để đối chiếu</summary>

<a id="sau-6-pr"></a>

## Tiến độ sau 6 PR · 27/12/2026

Bản `develop` ghép FE `c274890` với BE `d6ff801`. Lần kiểm tra chung trên MySQL riêng đạt 482/482 ca BE. Pint còn lỗi thứ tự import ở [routes/api.php](../../api/routes/api.php#L4). Kết quả dưới đây chỉ tính phần đã ghép. [Phạm vi gốc](#pham-vi) · [Ca tự kiểm T1–T4](#tu-kiem) · [Nhật ký bàn giao](#bao-cao)

### Kết quả từng nhiệm vụ

**Đã làm** ghi nhận phần đã có trên `develop`. Ô tự kiểm và chữ ký duyệt ở cuối phiếu do thành viên và người duyệt xác nhận.

| Mã việc | Trạng thái | Kết quả và giới hạn |
| --- | --- | --- |
| `BE-MH-1` · Nền tảng | **Đã làm** | Có Laravel, Sanctum, MySQL, migration tài khoản, tên đăng nhập duy nhất và tài khoản thử theo vai trò. |
| `BE-MH-2` · Xác thực | **Đã làm** | Đăng ký, đăng nhập theo tên hoặc email, đăng xuất, đọc hồ sơ và kiểm trạng thái tài khoản. |
| `BE-MH-3` · Mã và liên kết | **Đã làm** | Có kiểm tra thời hạn và việc sử dụng lại mã, xác nhận liên kết và điều kiện gỡ phương thức đăng nhập. |
| `BE-MH-4` · Quản trị người dùng | **Đã làm** | PR #23 có 6 API tìm, lọc, xem hồ sơ kèm 5 đơn gần nhất, tạo, sửa, khóa, mở khóa và vô hiệu hóa. 23 ca đọc và 31 ca ghi đạt. |
| `BE-MH-5` · Quyền và phiên | **Đã làm** | PR #21 kiểm tra tài khoản còn hoạt động ở cả đơn khách và quản trị. Đã sửa hai lỗi phiên cũ, 21/21 ca đạt. |
| `BE-MH-6` · Điều phối thư | **Đã kiểm thử khôi phục trên nhánh, chờ ghép bộ gửi** | PR #20 bổ sung quét thư bị kẹt, giới hạn lượt thử và phục hồi khi xếp hàng thất bại. Đã sửa cấu hình thư mục `resources` của bộ thử Docker. Bản sửa sau ghép kiểm tra đúng mã sự kiện và số lượt trong queue MySQL. Đạt 22/22 ca với bộ gửi mô phỏng. |

### Lỗi và phần còn vướng

**Cập nhật trên nhánh `featurebe/minhhuy-khoiphucmail`.** Các ghi nhận bên dưới mô tả bản ghép `d6ff801`. Bản sửa đã qua kiểm thử cục bộ trên MySQL tách biệt. Vẫn cần phối hợp với Châu và Khang để kiểm tra gửi SMTP thật và ghi lịch sử từng lượt.

**Đã tái hiện trên MySQL thử.** Dùng hàng đợi database, dừng worker và tạo một sự kiện. Sau mỗi lần hết khoảng chờ một phút, chạy `php artisan mail:recover-stuck`. Số tác vụ chờ tăng **1 → 2 → 3** cho cùng một lượt. [Điều kiện quét](../../api/app/Services/MailEventDispatcher.php#L125) dựa vào thời gian, rồi [xếp hàng lại](../../api/app/Services/MailEventDispatcher.php#L167) khi tác vụ cũ vẫn có thể đang chờ. Chưa có bằng chứng khách nhận thư trùng.

**Đã đóng ở bản ghép.** [AuthSessionTest](../../api/tests/Feature/AuthSessionTest.php#L143) đạt 21/21 gồm cả hai nhóm đơn. [MailEventDispatcherTest](../../api/tests/Feature/MailEventDispatcherTest.php#L242) đạt 19/19, gồm hai ca mất lượt khi ghi hàng đợi thất bại. Ca lặp qua nhiều chu kỳ cần bài thử riêng. [Đọc](../../api/tests/Feature/AdminUserReadTest.php) và [ghi](../../api/tests/Feature/AdminUserWriteTest.php) người dùng đạt 23 và 31 ca.

**Định dạng sau ghép.** Pint còn báo `ordered_imports` ở [routes/api.php](../../api/routes/api.php#L4) do hai dòng import từ các nhánh khác nhau. Các tệp từng lỗi định dạng khác đã qua lần kiểm tra mới.

### Việc cần làm tiếp và cách kiểm tra

1. `BE-MH-6` · Thêm ca dừng worker qua ít nhất ba chu kỳ. Phân biệt tác vụ đã xếp thành công với tác vụ bị mất theo mã sự kiện và số lượt. Chỉ cấp lại khi cần phục hồi. Trước khi bật worker, mỗi lượt chỉ có một tác vụ chờ. Sau khi bật, `guiMotLan` chỉ được gọi một lần cho lượt đó. Giữ hai ca phục hồi khi ghi thất bại.
2. `BE-MH-3`, `BE-MH-6` · Cùng Châu và Khang chạy thử từ lúc cấp lượt đến lúc ghi kết quả gửi. Mỗi lỗi tạm được thử tối đa 3 lượt tính cả lần đầu. Kết quả chưa rõ chuyển đối soát. Rà hai luồng xác minh và đặt lại mật khẩu đang gửi trực tiếp, tránh để một sự kiện đi qua cả hai đường.
3. `BE-MH-4`, `BE-MH-5` · Giao FE ví dụ trả về tìm kiếm, chi tiết có đơn, khóa, mở, vô hiệu hóa và từ chối khóa quản trị cuối. Kiểm lại T3 ở cả đơn khách và quản trị, yêu cầu khi khóa trả 403, dùng phiên cũ sau mở khóa trả 401.
4. `BE-MH-1`, `BE-MH-2`, `BE-MH-5` · Chạy Pint trên riêng `routes/api.php` rồi kiểm lại với `php vendor/bin/pint --test routes/api.php` trong thư mục API. Giữ nguyên thứ tự middleware. Cùng Khang chốt B03 trên MySQL mới, bổ sung kết quả OAuth ngoài môi trường mô phỏng.

Sau khi làm xong, ghi kết quả thực tế vào [báo cáo cá nhân](#bao-cao) theo đúng mã việc và ca đã chạy. Đính kèm lệnh thử, phản hồi và dữ liệu trước, sau trên môi trường thử. Ghi rõ phần còn chờ và che thông tin riêng.

</details>

<a id="sau-pr-18"></a>

<details>
<summary>Lịch sử kiểm tra từ 25/12 đến trước đợt ghép 6 PR · Xem để đối chiếu</summary>

Các hướng dẫn trong phần này gắn với phiên bản cũ. Dùng [kết quả mới nhất](#hien-tai) để chọn việc tiếp theo.

## Phân công tại thời điểm 27/12/2026 · BE `170ac29`

### BE-MH-6 và BE-MH-T4 · Khôi phục lượt gửi bị mất

[MailEventDispatcher](../../api/app/Services/MailEventDispatcher.php) dùng khóa sự kiện và khóa dòng khi cấp lượt. [SendMailEvent](../../api/app/Jobs/SendMailEvent.php) chỉ gọi bộ gửi một lần. [Bảy ca có sẵn](../../api/tests/Feature/MailEventDispatcherTest.php) đã đạt 71 lần xác nhận. Giữ các kiểm tra trùng, rollback, giới hạn lượt và tranh khóa khi sửa.

**Đã kiểm chứng trên MySQL thử.** Hai bài tích hợp dùng queue `database` trên `shop_xe_dap_test` và bộ gửi mô phỏng. Mỗi bài dùng tên hàng đợi riêng, tạm trỏ kết nối tới bảng không tồn tại và xác nhận MySQL trả lỗi 1146 khi ghi job sau commit. Khối `finally` khôi phục cấu hình bảng `jobs`. Sau khi dịch đồng hồ kiểm thử qua hạn, gọi `recoverStuckEvents()` hai lần liên tiếp rồi chạy `queue:work database --once` trên hàng đợi riêng. Mỗi ca chỉ tạo một job phục hồi.

| Tình huống | Đã tái hiện | Kết quả sau khôi phục |
| --- | --- | --- |
| `register()` lưu sự kiện, đẩy job đầu thất bại | `cho_xu_ly`, số lượt 0, đăng ký lại cùng mã trả `false`, không có job | Sau 61 giây, worker gọi bộ gửi đúng một lần cho cùng mã. Kết thúc ở `thanh_cong`, số lượt 1 |
| Bộ gửi trả `TemporaryFailure`, `finish()` đẩy lượt 2 thất bại | `cho_thu_lai`, số lượt 1, không có job | Giây 59 chưa phục hồi. Sau `thu_lai_luc`, worker gọi bộ gửi đúng một lần cho lượt 2 cùng mã. Kết thúc ở `thanh_cong`, số lượt 2 |

**Cách triển khai đề xuất**

1. Trong giao dịch tạo sự kiện tại `register` và giao dịch đổi trạng thái tại `finish`, lưu bền vững ý định phát từng lượt. Có thể dùng bảng outbox với khóa duy nhất `(ma_su_kien, lan_thu)`, thời điểm đến hạn và trạng thái chuyển vào queue. Khi giao dịch quay lui, cả sự kiện lẫn ý định phát phải quay lui.
2. Cho một lệnh định kỳ lấy các lượt đến hạn theo lô. Nhận quyền xử lý trong giao dịch ngắn, đặt hạn giữ quyền để tiến trình khác có thể phục hồi nếu tiến trình đầu dừng. Chỉ ghi nhận chuyển thành công sau khi queue chấp nhận. Khang cần tên lệnh, lịch chạy và cách kiểm tra số lượt còn tồn. Giữ `afterCommit` làm đường chạy nhanh nếu cần.
3. Nếu queue đã nhận nhưng cập nhật kết quả bị gián đoạn, job có thể xuất hiện hai lần. Giữ `lockForUpdate` và điều kiện số lượt trong `claim`. Chỉ một job được gọi `guiMotLan`. Lỗi đưa vào queue không được tính là lần gửi SMTP. Giữ tối đa 3 lần gửi tính cả lần đầu.
4. Lập danh sách sự kiện cũ bị kẹt trước khi bật phục hồi. Đối chiếu `jobs`, `failed_jobs` và lịch sử theo mã, số lượt. Chỉ cấp lại lượt chưa bắt đầu. Khi `dang_gui` quá lâu hoặc `can_kiem_tra`, cảnh báo và đối soát với Châu trước khi xử lý. Tự gửi lại ở đây có thể làm khách nhận hai thư.
5. Kiểm thử hai tiến trình cùng khôi phục, job đến muộn sau thành công, người nhận đã bị xóa và hết lượt. Ghi bảng trạng thái trước và sau, số lần gọi bộ gửi, số dòng lịch sử và số thư trong hộp thử.

### BE-MH-3 và BE-MH-5 · Tài khoản và phiên

- [VerificationTokenService](../../api/app/Services/VerificationTokenService.php) đang gửi trực tiếp sau commit. Bảng `ma_xac_thuc` chỉ giữ giá trị băm. Dùng `ma_ban_ghi` để định danh lần cấp, phối hợp Châu chốt cách tạo và giao liên kết dùng một lần trước khi chuyển luồng. Không thể dựng lại mã gốc chỉ từ ID. Giữ đường gửi hiện tại cho tới khi thử được luồng thay thế. Tránh để hai nơi gửi cùng thư. Không đưa mã gốc, URL có mã hoặc bí mật SMTP vào payload hay log.
- Kiểm tra mã đã dùng, mã cũ sau khi cấp lại, hạn xác minh 60 phút, đặt lại mật khẩu 15 phút và thời gian chờ cấp lại 60 giây. Xác nhận yêu cầu quên mật khẩu vẫn trả phản hồi trung tính.
- Khi Công Huy gửi PR, chạy lại [hai ca kiểm tra phiên đơn hàng](tran-cong-huy.md#sau-pr-18) trên nhánh đã sửa. Xác nhận lỗi 403 khi bị khóa và 401 với phiên cũ sau mở khóa. Chưa đánh dấu H04 chỉ dựa vào các ca tài khoản đã có.
- Sửa định dạng [bootstrap/app.php](../../api/bootstrap/app.php) bằng Pint. Trong thư mục `api` có đủ thư viện, chạy `php vendor/bin/pint bootstrap/app.php`, xem `git diff -- bootstrap/app.php` rồi kiểm lại bằng `php vendor/bin/pint --test bootstrap/app.php`. Giữ nguyên thứ tự middleware khi sửa định dạng. Công Huy phụ trách `routes/api.php`.

[Phân công sau PR #18](../04-phan-cong.md#kiem-tra-lai) · [Lệnh kiểm tra và cách ghi bằng chứng](../04-phan-cong.md#chay-lai). Ghi kết quả mới vào nhật ký BE cuối phiếu. Các mốc cũ dùng để đối chiếu.

<a id="kiem-tra-2712"></a>
## Lịch sử kiểm tra ngày 27/12/2026 trước PR #18

> Các nhận xét dưới đây ứng với SHA cũ. Đọc [việc hiện tại](#sau-pr-18) trước khi nhận việc.

**Kiểm tra khi ghép ngày 27/12/2026** · Trên `featurebe/minhhuy-socialite` (`dc781d0`) ghép với `origin/develop` (`7023988`), API đổi mật khẩu và liên kết tài khoản đã có ở bước 3.2 và 3.3. Middleware hủy phiên bị khóa trước khi kiểm quyền quản trị. Phản hồi 403 có `errors` và `request_id`. `docker compose exec -T api php artisan test` đạt 307 ca, bỏ qua 23 ca giỏ hàng cần môi trường riêng, không có ca lỗi. Kết quả sau đây ghi lại bản trước PR #18.

**Bản kiểm tra** · [FE `41d2179`](https://github.com/ThoKhang/CNM/commit/41d217984ede3adeb88d3c124bf98012543bb015) · [BE `14af319`](https://github.com/ThoKhang/CNM-be/commit/14af3197607dfa4ca42cd5ce4d33a0259df11320) · Báo cáo chung ở thư mục DoAnCMN, tệp `KIEM-TRA-DEVELOP-27-12-2026.md`.

[PR BE #12](https://github.com/ThoKhang/CNM-be/pull/12) · [PR BE #14](https://github.com/ThoKhang/CNM-be/pull/14) · [PR FE #14](https://github.com/ThoKhang/CNM/pull/14). Đã kiểm được đăng ký 201, đăng nhập bằng tên hoặc email, đọc hồ sơ và đăng xuất. `RegisterTest` đạt 24/24, `UsernameTest` 10/10, `SocialAuthTest` 12/12 với nhà cung cấp mô phỏng, `AuthSessionTest` 12/14. Chưa xác minh đăng nhập Google hoặc Facebook bằng tài khoản thật.

**Trạng thái của develop là 284/286 bài đạt.** Trên MySQL thử trống, sau khi nạp mẫu và khi đảo thứ tự test đều còn hai lỗi dưới đây. 58 lỗi ở bản `e1605db` đã hết trong các lượt chạy này.

### Làm trước · BE-MH-2, BE-MH-5, BE-MH-6 · Hủy phiên bị khóa và chuẩn hóa lỗi 403

| Cách tái hiện trên tài khoản thử | Kết quả hiện tại | Kết quả cần đạt |
| --- | --- | --- |
| Đăng nhập admin, khóa tài khoản, gọi `GET /api/v1/admin/payments`, mở khóa rồi gọi `GET /api/v1/me` bằng cùng phiên | Lần đầu 403 thiếu `request_id`. Phiên cũ vẫn trả **200** sau mở khóa | 403 có mã truy vết, phiên bị hủy. Lần sau 401 dù đã mở khóa |
| Khách hàng đang hoạt động gọi `GET /api/v1/admin/payments` | 403 chỉ có `message` và `code` | 403 `KHONG_CO_QUYEN`, đủ `message`, `code`, `errors`, `request_id`. Gọi `/me` vẫn được 200 |

Hai bài dừng tại [AuthSessionTest.php dòng 152](../../api/tests/Feature/AuthSessionTest.php#L152) với bộ dữ liệu `admin` và [dòng 182](../../api/tests/Feature/AuthSessionTest.php#L182). Chỉ bổ sung trường vào JSON sẽ bỏ sót lỗi vòng đời phiên.

**Các bước sửa do Minh Huy phụ trách**

1. Trong môi trường API, chạy `php artisan route:list -vv --path=api/v1/admin/payments` và lặp lại với `api/v1/admin/products`. Thứ tự hiện tại là `Authenticate → ChiQuanTri → SubstituteBindings → EnsureUserIsActive`. [ChiQuanTri](../../api/app/Http/Middleware/ChiQuanTri.php#L15) trả về sớm nên [EnsureUserIsActive](../../api/app/Http/Middleware/EnsureUserIsActive.php) chưa gọi [EndSession](../../api/app/Services/EndSession.php).
2. Trong [bootstrap/app.php](../../api/bootstrap/app.php#L29), import `App\Http\Middleware\EnsureUserIsActive`. Giữ dòng đặt `ChiQuanTri` trước `SubstituteBindings` và thêm dòng thứ hai ngay sau nó. Đích là `Authenticate → EnsureUserIsActive → ChiQuanTri → SubstituteBindings`.

```php
$middleware->prependToPriorityList(SubstituteBindings::class, ChiQuanTri::class);
$middleware->prependToPriorityList(ChiQuanTri::class, EnsureUserIsActive::class);
```

3. Trong `ChiQuanTri::handle`, giữ điều kiện kiểm quyền. Khi bị từ chối, dùng `abort(403)` để đi qua trình xử lý ngoại lệ chung. Bỏ nhánh trả JSON hai trường trực tiếp. Giữ [AdminProductError](../../api/app/Http/Responses/AdminProductError.php) cho lỗi sản phẩm. Không hủy phiên của khách hàng đang hoạt động chỉ vì họ thiếu quyền admin.
4. Giữ kiểm tra `request_id` ở cả hai bài lỗi. Thêm xác nhận cho phiên cũ **sau khi mở khóa**, kiểm mã 401 và 403 ở cả thanh toán lẫn sản phẩm. Thử lại địa chỉ, giỏ hàng và đăng xuất. Gửi SHA cho [Đức Huy](truong-duc-huy.md#kiem-tra-2712) để sửa dữ liệu thử theo từng yêu cầu.
5. Chạy Pint cho `bootstrap/app.php` và `routes/api.php` trên nhánh sửa rồi xem diff. Đây là hai tệp bị báo định dạng. Kiểm lại bằng `php vendor/bin/pint --test bootstrap/app.php routes/api.php`.

**Đối chiếu bản thử riêng.** Sửa thứ tự và phản hồi lỗi đưa kết quả lên 285/286. Ca `AdminProductTest` dùng lại phiên đã bị hủy nên lần tiếp theo nhận 401. Khi mỗi ca 403 dùng một phiên thử độc lập, bản thử đạt **286/286**. Hai thay đổi này chưa có trên `develop` tại mốc kiểm tra.

### Tiếp theo · BE-MH-3 · Đồng bộ chức năng tài khoản với FE

- [routes/api.php](../../api/routes/api.php) chưa có `PATCH /api/v1/me/password`. Đề xuất đặt route trong nhóm `auth:sanctum` và `EnsureUserIsActive`. Đối chiếu [payload FE](https://github.com/ThoKhang/CNM/blob/41d217984ede3adeb88d3c124bf98012543bb015/web/src/features/auth/api.ts#L43) với `mat_khau_hien_tai`, `mat_khau_moi` và `mat_khau_moi_confirmation`. Bảo toàn khoảng trắng khi kiểm mật khẩu. Thống nhất quy tắc đặt mật khẩu lần đầu cho tài khoản xã hội và trường `co_mat_khau` với FE.
- Kiểm mật khẩu hiện tại khi tài khoản đã có mật khẩu, kiểm xác nhận mới, lưu theo cơ chế băm của [User](../../api/app/Models/User.php). Viết test phiên khách, tài khoản khóa, sai mật khẩu, xác nhận sai và đổi thành công. Kiểm mật khẩu cũ hết hiệu lực và phản hồi không chứa bí mật. Chốt hành vi giữ hoặc kết thúc phiên với FE rồi ghi vào [hợp đồng API](../08-hop-dong-api.md).
- Giữ `POST /api/v1/auth/register` đã trả 201. Bàn giao ví dụ 201 và 422 cho FE. Các luồng xác thực email, gửi lại, quên và đặt lại mật khẩu còn phải tích hợp riêng. Không đánh dấu hoàn tất từ kết quả kiểm thử đăng ký.

<a id="thu-mysql-2712"></a>
### Chạy lại trên MySQL tách biệt

Mở PowerShell tại `CNM-be` với Docker Desktop đang chạy. Các lệnh dưới đây dùng bản sao code trong container. Sửa mã nguồn ở repo rồi tạo lại container bằng lệnh `run --rm` để kiểm tra phiên bản mới. Dùng tên dự án thử riêng cho từng người. Ví dụ dưới đây dùng `shop_xe_dap_test` với `shop_test` và dữ liệu tạm. Dừng nếu bước xác minh DB trả sai tên hoặc sai tài khoản.

```powershell
$c = @('-p', 'mh-kiemtra-2712', '-f', 'compose.cart-test.yaml')
docker compose @c up -d --wait db
docker compose @c build api
'SELECT DATABASE(), CURRENT_USER();' | docker compose @c exec -T db sh -c 'MYSQL_PWD=$MYSQL_PASSWORD mysql -u$MYSQL_USER $MYSQL_DATABASE'
```

Khi đã thấy `shop_xe_dap_test` và `shop_test@%`, chạy tiếp trong cùng cửa sổ. Lệnh dùng mật khẩu thử từ Compose. Không in giá trị vào phiếu.

```powershell
$env:DB_TEST_PASSWORD = (docker compose @c config --format json | ConvertFrom-Json).services.db.environment.MYSQL_PASSWORD
docker compose @c run --rm -T --no-deps -e DB_TEST_PASSWORD api sh -ec 'cp /source/.env.testing.example .env.testing; php artisan test --filter=AuthSessionTest'
docker compose @c run --rm -T --no-deps -e DB_TEST_PASSWORD api sh -ec 'cp /source/.env.testing.example .env.testing; php artisan test'
```

Ghi kết quả riêng từng lượt, đính kèm thứ tự middleware, JSON đã che dữ liệu, mã HTTP và SHA của cả hai nhánh. Sau khi lưu bằng chứng, dùng `docker compose @c down` để dừng đúng dự án thử. Dữ liệu tạm sẽ mất khi dừng.

<details>
<summary>Lịch sử ngày 25/12/2026 · Xem tình trạng và kế hoạch trước khi ghép</summary>

## Kết quả kiểm tra chung ngày 25/12/2026

[FE `7954182`](https://github.com/ThoKhang/CNM/commit/7954182a56bd5edeb4b97c36b7d2a4c8838088a1) · [BE `7dcdc53`](https://github.com/ThoKhang/CNM-be/commit/7dcdc53fb4e7caf81be3614a5fa9990a85d3c072) · [Việc của tôi ở cả hai repo](../11-cong-viec-tung-thanh-vien.md#mh)

### Phần đã làm và kết quả kiểm thử

`06aa79b`, `5d9a536`, `3001c41` bổ sung cấu hình Sanctum, model tài khoản, mã xác thực, tài khoản xã hội, tên đăng nhập và ba tài khoản mẫu. Trên MySQL thử, `UserTest` đạt 2/2, `AccountModelsTest` 12/12, `UsernameTest` 9/9 và `CsrfCookieTest` 1/1. Lấy cookie CSRF trả 204.

### Lỗi và giới hạn ghi nhận ngày 25/12

Dùng lại token của khách sau khi khóa, `GET /cart` trả 403 nhưng `GET /me/addresses` vẫn trả **200**. `POST /auth/login`, `GET /me` và `GET /admin/users` trả 404. Pint báo [User.php](../../api/app/Models/User.php), [bootstrap/app.php](../../api/bootstrap/app.php) và [routes/api.php](../../api/routes/api.php). Các bài địa chỉ và thanh toán tạo người dùng thiếu `ten_dang_nhap` sau migration. Châu và Quốc sửa dữ liệu thử, giữ nguyên ràng buộc của cột.

### Kế hoạch tại ngày 25/12

1. Phối hợp Công Huy và Khang kiểm tra [cấu hình MySQL thử](../../api/config/database.php) và biến `DB_TEST_PASSWORD`. Bàn giao mẫu người dùng có tên đăng nhập duy nhất cho Châu và Quốc. Sửa định dạng ba tệp trên, chạy lại Pint.
2. Ưu tiên `BE-MH-2, 5, 6`. Kiểm tra tài khoản hoạt động sau Sanctum ở các API riêng tư và thu hồi phiên, token khi khóa. Thử T3 với khách, người dùng, quản trị và tài khoản khóa. Phiên cũ phải bị từ chối ở cả địa chỉ, giỏ và thanh toán.
3. Giao đăng ký, đăng nhập, đăng xuất và `/me` cho FE. Tiếp tục OAuth, mã dùng một lần, quản trị người dùng và cơ chế thử lại thư với Châu. Chạy T1, T2, T4, ghi số lần gửi của cùng một sự kiện.

Các đường dẫn API nghiệp vụ dùng tiền tố `/api/v1`. Xem [cách kiểm tra trên MySQL riêng](../04-phan-cong.md#kiem-tra-lai).

</details>

</details>

## Kết quả chịu trách nhiệm tại CNM-be

Sanctum và OAuth có state, thu hồi phiên, kiểm chính sách từng API, bảo vệ mã dùng một lần. Phụ trách khóa chống gửi trùng và chính sách thử lại thư H01-10.

**Điều kiện nghiệm thu chung** — Đăng xuất ở tab A làm tab B mất dữ liệu riêng. Một sự kiện thư bị phát lại không gửi thêm thư đã thành công.

### Nhánh và commit của Phạm Minh Huy trên CNM-be

Dùng `featurebe/minhhuy-<chucnang>`. Giữ phần `featurebe/minhhuy-` khi đổi việc. Viết liền tên chức năng bằng chữ thường không dấu, ví dụ `dangky`, `phanquyen`, `quenmatkhau`.

Mỗi commit bắt đầu bằng đúng tên nhánh, theo sau là `: ` và nội dung đã làm. Ghi mã yêu cầu ở phần báo cáo và mô tả PR. [Xem quy ước Git](../09-quy-uoc-git.md).

Xem trước mẫu tại gốc repo bằng lệnh sau.

```powershell
node tools/nhom-git.mjs mau minhhuy khoiphucmail "Khôi phục lượt gửi bị mất khi hàng đợi gián đoạn"
```

## Đầu vào và người cần phối hợp

NH chốt origin FE, TK giao MySQL và hai tệp SQL khởi tạo, NC nhận sự kiện thư. Chia sẻ cấu trúc /me, mã lỗi và user seed cho tất cả. Xác nhận callback Google/Facebook trước 22/12.

<a id="pham-vi"></a>

## Việc phải giao tại BE

Ngày cạnh mã là lịch gốc. Phần in đậm ghi [tiến độ ngày 01/01/2027](#hien-tai). Ô đánh dấu dành cho thành viên tự xác nhận sau khi có minh chứng.

- [ ] **BE-MH-1 · 20–21/12** — **Đã dựng MySQL thử và xác thực Sanctum.** Dựng lại API từ bản sao mới, kiểm health, Sanctum, session, cache, queue và DB test theo [hướng dẫn](../10-cai-dat-mysql.md). Kiểm model nguoi_dung, ánh xạ tai_khoan_mang_xa_hoi và ma_xac_thuc. Viết migration bổ sung ten_dang_nhap. Ánh xạ tên khóa tiếng Việt, seed đủ vai trò. Điều phối thứ tự FK.
- [ ] **BE-MH-2 · 22–24/12** — **Đăng nhập mật khẩu đạt. Đã thử callback, hủy và xung đột bằng mô phỏng cho cả Google và Facebook. Còn kiểm với nhà cung cấp thật.** Đăng ký, đăng nhập bằng tên hoặc email chuẩn hóa, băm mật khẩu, tái tạo và hủy phiên. Kiểm hoạt động và quyền admin ở BE. Thử Socialite với từng provider, callback có session và state.
- [ ] **BE-MH-3 · 25–26/12** — **Đã có cơ chế xác minh và đặt lại mật khẩu, cần kiểm hộp Mailtrap.** Làm xác thực, gửi lại, quên, reset token có hạn dùng một lần và đổi mật khẩu. Gắn provider chỉ khi chứng minh quyền, chặn liên kết trùng và gỡ phương thức cuối. Không lưu token gốc.
- [x] **BE-MH-4 · 27–28/12** — **A03-08 đã phân trang, kiểm được tổng và trang cuối với FE.** CRUD theo B02, chống tự nâng quyền và khóa quản trị viên cuối, thu hồi phiên và token. Dùng dữ liệu đơn của Công Huy, giữ lịch sử đơn và thanh toán khi vô hiệu hóa. Xem bằng chứng ở bước 2.
- [ ] **BE-MH-5 · 02/01** — **Đã chuẩn hóa 401 và 403. Phối hợp sửa ca mô phỏng trên FE.** Rà middleware, policy các phần với từng chủ, rate limit, mã truy vết, ngoại lệ, token quá hạn. Chạy test với bốn kiểu phiên và ghi phần H04.
- [ ] **BE-MH-6 · 24–26/12 và 02/01** — **Worker đã chạy. Chưa xác nhận thư trong Mailtrap và gửi lại qua dịch vụ.** Cấp phiên mới khi đổi danh tính, chặn phiên cũ của tài khoản bị khóa, kiểm lại quyền trước khi liên kết OAuth. Hàng đợi khóa theo sự kiện, chỉ thử lại lỗi tạm thời, tối đa 3 lượt tính cả lần đầu. Mỗi phút, `mail:recover-stuck` gọi `recoverStuckEvents()` trên bảng `su_kien_gui_mail` để phục hồi tác vụ chờ bị mất. Thư chưa rõ kết quả hoặc ở `dang_gui` đủ 180 giây chuyển sang `can_kiem_tra` để đối soát. Đã ghi [hợp đồng job cho NC](../08-hop-dong-api.md#loi-gui-mail) theo mốc bàn giao 26/12. Còn đối chiếu đủ tám loại thư trong Mailtrap ngày 02/01.

## Trách nhiệm đối chiếu với Word

Các mã dưới đây là trách nhiệm tổng thể của Phạm Minh Huy qua cả hai repo. Ghi quy tắc dữ liệu và quyền. Với chức năng thuần hiển thị, dẫn PR giao diện và ghi lý do không cần API mới.

| Nhóm | Dòng nhận chính | Hạn kiểm chung |
| --- | --- | --- |
| K01 · Xác thực tài khoản (Authentication) | Toàn bộ 10 dòng | 26/12 |
| K02 · Quản lý tài khoản cá nhân | K02-04, K02-05 | 26/12 |
| A01 · Xác thực quản trị viên | A01-01, A01-02, A01-03, A01-05 | 24/12 |
| A03 · Quản lý người dùng | A03-01 đến A03-08, đối chiếu CRUD theo B02 | 28/12 |
| H01 · Gửi email qua Mailtrap | H01-10 | 02/01 |
| H04 · Bảo mật hệ thống | Toàn bộ 8 dòng | 02/01 |

<a id="tu-kiem"></a>

## Tình huống phải tự kiểm

- [x] **BE-MH-T1** — [RegisterTest](../../api/tests/Feature/RegisterTest.php) kiểm tra từ chối tên đăng nhập trùng sau chuẩn hóa và ẩn mật khẩu trong JSON.
- [x] **BE-MH-T2** — [Kiểm thử tự động](#thu-3112) xác nhận mã đã dùng hoặc quá hạn bị từ chối. Callback Socialite mô phỏng không gộp tài khoản cùng email.
- [x] **BE-MH-T3** — Khách nhận 401, user nhận 403 khi gọi admin và vẫn đọc được hồ sơ. Tài khoản bị khóa mất phiên ngay khi gọi API, cookie cũ vẫn nhận 401 sau mở khóa.

- [x] **BE-MH-T4** — Hai tiến trình MySQL tranh cùng một sự kiện, chỉ một tiến trình nhận lượt hoặc đẩy lại job trong cùng khoảng chờ. Đã kiểm tra kết quả thành công, lỗi tạm, lỗi chưa rõ, mất job, dừng giữa lượt và kết quả đến muộn bằng bộ gửi mô phỏng.

**Bằng chứng cần có** — Danh sách route và middleware, kết quả test auth/RBAC, mẫu JSON đã ẩn dữ liệu và xác nhận OAuth thật từ hai provider.

**Phần đưa vào báo cáo chung** — Vẽ luồng đăng nhập thường, OAuth và bảng quyền khách, user, admin. Trình bày một lần khóa tài khoản khi đang đăng nhập. Gửi bản đầu cho NC trước 31/12, bổ sung kết quả thực trước 05/01. Phần viết chung giữa hai phiếu chỉ cần gửi một lần.

<a id="bao-cao"></a>

## Báo cáo cá nhân bắt buộc sau mỗi lần hoàn thành

**Kết quả hiện tại** · [Tự kiểm cuối năm](#minh-chung-3112) · [Kiểm tra chung ngày 01/01/2027](#hien-tai). Các dòng kiểm tra chung do người rà soát ghi. Thành viên bổ sung kết quả tự kiểm và người duyệt xác nhận riêng.

Dòng **Kiểm tra chung** ghi nhận kết quả sau tích hợp. Các dòng cũ giữ nguyên bối cảnh khi thành viên tự kiểm. Phần xác nhận ở cuối phiếu dành cho người thực hiện và người duyệt.

Cập nhật ngay trong PR của repo này. Ghi mã việc ở trên và mã dòng Word tương ứng. Mỗi lần giao thêm một dòng mới, giữ lại lịch sử cũ. Nếu bị chặn, ghi việc đang chờ, người hỗ trợ và thời điểm kiểm tra lại. Không đưa khóa dịch vụ, dữ liệu riêng hay thông tin thẻ vào minh chứng.

| Ngày và giờ | Mã việc và yêu cầu | Đã làm gì, tệp thay đổi | PR hoặc SHA BE | Phiên bản FE đã ghép | Kết quả, bằng chứng | Còn vướng và hạn |
| --- | --- | --- | --- | --- | --- | --- |
| 02/01/2027 · 10h31 (UTC+7) | Rà soát bảo mật giai đoạn 1 · BE-MH-1 đến BE-MH-6 · H04-01, H04-02, H04-06, A03-08 | Chuẩn hóa lỗi xác thực và phân quyền. Chat khách giữ cookie riêng, từ chối Bearer. Kiểm tra khách, user, admin, tài khoản bị khóa và token hết hạn. Xử lý an toàn cấu hình SMTP/OAuth thiếu hoặc sai. Đồng bộ [hợp đồng A03-08](../08-hop-dong-api.md) và [OpenAPI](../../api/resources/openapi.yaml). | `featurebe/minhhuy-baomat` · A1 `46a55dd`, B1 `e018012`, A2 `60d707b`, A3 cục bộ | Chưa chạy ghép FE đợt này | [Kiểm thử BE](#nhật-ký-kiểm-thử-trên-be) · A3 đạt 117/117 ca. SMTP và OAuth đã kiểm bằng mô phỏng ở A2. | Còn chuỗi H04, Mailtrap, client Google/Facebook thật và nút “Xem tất cả” trên FE. |
| 01/01/2027 (UTC+7) | Kiểm tra chung · BE-MH · A03-08, H01-10 | [Rà soát sau merge](#hien-tai) | `7abc19e` | `e0b9385` | API phân trang đúng, khách vào quản trị bị chặn 403. Worker đang chạy. | Chờ cấu hình OAuth và kiểm Mailtrap. |
| 31/12/2026 · 10h30 (UTC+7) | BE-MH-2 đến BE-MH-6 · K01, K02, A03-08, H01-10, H04 | Phân trang đơn, đối chiếu phiên, rà cấu hình SMTP, kiểm job thư và callback OAuth | `13322fb`, `db904ce` và thay đổi cục bộ | `010ad56` chỉ để tham chiếu, chưa chạy ghép | [Minh chứng cuối năm](#minh-chung-3112) · Pint 418 tệp, PHPUnit 1.164/1.164 ca, 23.975 lần xác nhận | Chờ Mailtrap 8 loại thư và H04 ngày 02/01, client OAuth thật và kiểm FE |
| 31/12/2026 (UTC+7) | Kiểm tra chung · BE-MH | [Sau khi ghép PR #38](#kiem-tra-3112) | `a6e655f` | `91af4a5` | Sanctum hoạt động, có worker. Chưa cấu hình hai nhà cung cấp OAuth trên máy kiểm tra. | Đối chiếu 403, lịch sử đơn, thư và gửi lại qua Mailtrap. |
| 30/12/2026 (UTC+7) | Kiểm tra chung · BE-MH · K01, K02, A03, H01-10, B02, B03 | [Đối chiếu sau merge](#kiem-tra-3012) | `4dd5d5a` | `77d0f7e` | Phiên khách và admin trả 200. Quan sát hàng đợi database, mailer log và chưa thấy worker thường trực. | Kiểm Mailtrap, thử lại có giới hạn, quyền và OAuth. |
| 25/12/2026 · **Kiểm tra chung** | BE-MH-1, 2, 5, 6 · K01, H04 | Nền tài khoản `06aa79b`, `5d9a536`, `3001c41` | `7dcdc53` | `7954182` | 24/24 bài về model, tên đăng nhập và CSRF đạt. T3 còn lỗi | Kiểm quyền chung và mở API phiên |
| 27/12/2026 · **Kiểm tra chung** | BE-MH-2, 3, 5, 6 · K01, H04 | Đối chiếu cookie phiên, khóa admin, phản hồi 403 và đổi mật khẩu | #12 · `14af319` | #14 · `41d2179` | 284/286 trên develop. Bản thử riêng đạt 286/286 sau hai thay đổi | Sửa phiên cùng Đức Huy, bổ sung PATCH đổi mật khẩu |
| 27/12/2026 · **Kiểm tra chung sau 6 PR** | BE-MH-1 đến BE-MH-6 · K01, A03, H01-10, H04 | [BE #20, #21, #23 và quét thư theo chu kỳ](#sau-6-pr) | `d6ff801` | `c274890` | 21 ca phiên, 19 ca điều phối, 54 ca người dùng đạt. Số tác vụ chờ tăng 1 → 2 → 3. | Chặn lặp, ghép bộ gửi và sửa Pint. |
| 28/12/2026 · [Tổng hợp từ mã và kiểm thử](#moc-2812) | BE-MH-1, 2, 3, 5 · K01, H04 | Nền Laravel, cookie phiên, đăng nhập, xác thực, khôi phục mật khẩu, liên kết xã hội và quyền trên route đơn. | [#12](https://github.com/ThoKhang/CNM-be/pull/12) · `14af319`, [#17](https://github.com/ThoKhang/CNM-be/pull/17) · `868e460`, [#21](https://github.com/ThoKhang/CNM-be/pull/21) · `d71f758` | FE `cdebafb` + sửa cục bộ | [Kiểm thử phiên](../../api/tests/Feature/AuthSessionTest.php) 21/21. Hai ca lỗi phiên đơn cũ đã qua. | 02/01 kiểm quyền các API mới và OAuth khi có cấu hình. |
| 28/12/2026 · [Tổng hợp từ mã và kiểm thử](#moc-2812) | BE-MH-4 · A03, B02 | Sáu API quản lý tài khoản, điều kiện bảo vệ và đơn gần nhất. Đã ghép FE #24. | [#23](https://github.com/ThoKhang/CNM-be/pull/23) · `e69e2bf` | FE `cdebafb` + sửa cục bộ | 54/54 ca quản trị đạt. HTTP tạo 201, sửa và đổi trạng thái 200. | Thử thêm khóa giữa hai tab với FE. |
| 28/12/2026 · [Tổng hợp từ mã và kiểm thử](#moc-2812) | BE-MH-6 · H01-10 | [Điều phối](../../api/app/Services/MailEventDispatcher.php) cấp lượt, xử lý thư bị kẹt và ngăn thêm job đang chờ hoặc đang được giữ. | [#18](https://github.com/ThoKhang/CNM-be/pull/18), [#20](https://github.com/ThoKhang/CNM-be/pull/20), [#29](https://github.com/ThoKhang/CNM-be/pull/29) · `a8c8b29` | FE `cdebafb` + sửa cục bộ | 22/22 ca điều phối và Pint đạt. Worker thật dừng trước claim khi chưa có binding. | 29/12 phối hợp Châu và Khang thử Mailtrap. |
| 28/12/2026 · 14h08 | BE-MH-6 · H01-10, H04-08 | [Bộ gửi SMTP](../../api/app/Services/SmtpMailEventSender.php), [binding](../../api/app/Providers/AppServiceProvider.php), [mẫu thư](../../api/app/Mail/EventNotification.php) và lịch sử từng lượt | `featurebe/minhhuy-smtpmail` trên nền `1d4da6f` | Kiểm thử riêng BE | 31/31 ca điều phối, 603/603 ca toàn bộ, Pint 254/254 tệp. [Kết quả tích hợp](#moc-2812) | Đối chiếu Mailtrap với Châu và Khang ngày 29/12. |
| 29/12/2026 · **Kiểm tra chung** | BE-MH-1 đến BE-MH-6 · rà soát | [SmtpMailEventSender.php](../../api/app/Services/SmtpMailEventSender.php) · Đã có phân quyền, thu hồi phiên và lớp gửi SMTP. Cần kiểm tra hàng đợi liên tục cùng Mailtrap. | [fe99596](https://github.com/ThoKhang/CNM-be/commit/fe9959600ddc2d364440930539d4f5fe98069aac) | [e2af8a5](https://github.com/ThoKhang/CNM/commit/e2af8a54a985834b8c74ed9f3afad81cc92cdab7) | [Kết quả kiểm tra](#hien-tai) · Pint đạt 268 tệp. PHPUnit đạt 644/644 test với 7.224 lần xác nhận trên MySQL tạm. | Cùng Khang và Châu chốt cấu hình worker, thử lại lỗi gửi và Mailtrap. 30/12 · phiên, 02/01 · thư |
| 29/12/2026 · 16h44 | BE-MH-2, BE-MH-3, BE-MH-6 · K01-01, K01-06, K01-07, K01-08, H01-10 | Chuyển thư xác thực và đặt lại mật khẩu sang hàng đợi. Bổ sung [kiểm thử thư tài khoản](../../api/tests/Feature/AccountMailEventTest.php) với worker và hàng đợi MySQL. | `featurebe/minhhuy-thutaikhoan` trên nền `e011ac1` | Kiểm thử riêng BE | Pint đạt 274/274 tệp. Bốn nhóm đạt 80/80 ca với 1.071 lần xác nhận. Toàn bộ đạt 678/678 ca với 7.923 lần xác nhận. | Chờ chốt worker thường trực với Khang và đối chiếu 8 loại thư trên Mailtrap Sandbox với Châu ngày 02/01/2027. |
| 29/12/2026 · 17h13 | BE-MH-2, BE-MH-3, BE-MH-6 · K01-01, K01-06, K01-07, K01-08, H01-10 | Chạy lại trên MySQL thử tách biệt bằng `compose.cart-test.yaml`. Ghi [minh chứng thư](#thu-2912) vào báo cáo cá nhân. | `featurebe/minhhuy-thutaikhoan` · `e011ac1`, `68e70a9`, `0379ce2` | Kiểm thử riêng BE | Pint đạt 275/275 tệp. Nhóm lọc đạt 57/57 ca với 886 lần xác nhận. Toàn bộ đạt 679/679 ca với 7.988 lần xác nhận. [AccountSessionIsolationTest](../../api/tests/Feature/AccountSessionIsolationTest.php) đạt ở cả hai lượt chạy. | Chờ phối hợp với Công Huy ngày 30/12. Chờ chốt worker thường trực với Khang và đối chiếu 8 loại thư trên Mailtrap Sandbox với Châu ngày 02/01/2027. |
| 29/12/2026 · **Rà soát sau BE #44** | BE-MH-1 đến BE-MH-6 | #43 đã chuyển thư xác thực và đặt lại mật khẩu sang hàng đợi. Cần kiểm Mailtrap và thu hồi phiên trên môi trường chung. | [96a3c46](https://github.com/ThoKhang/CNM-be/commit/96a3c46) | [2c1e769](https://github.com/ThoKhang/CNM/commit/2c1e769) | 156/156 ca của các lớp kiểm thử bên dưới đạt trên MySQL thử. [Chi tiết và cách kiểm](#hien-tai) | Minh Huy phụ trách phiên và Mailtrap. Khang vận hành worker, Châu tổng hợp kết quả thư, Quốc xử lý giao dịch Stripe. |

### Nhật ký kiểm thử trên BE

Ghi rõ API, vai trò, DB và trạng thái ban đầu. Chạy lại với dữ liệu thật trong môi trường thử nghiệm sau khi ghép hai repo. Ghi “mô phỏng” nếu còn dùng mock.

| Mã test và ngày | Điều kiện và thao tác hoặc lệnh | Mong đợi | Thực tế | Đạt, lỗi hoặc chưa chạy | Link bằng chứng |
| --- | --- | --- | --- | --- | --- |
| BE-MH-4 · A03-08, BE-MH-T3 · 02/01/2027 | MySQL 8.4 tạm `shop_xe_dap_test`. Admin đọc `GET /api/v1/admin/users/{id}` rồi theo `don_hang_url` với `per_page=3`. Tài khoản có 7 đơn, query trỏ sang chủ khác có 1 đơn. | Tóm tắt 5 đơn, lịch sử đúng chủ, ẩn khóa đặt hàng và địa chỉ giao hàng. Kiểm tra quyền Bearer trước khi tìm tài khoản. | Tổng 7, trang cuối 3. Các trang 1–4 trả 3, 3, 1, 0 đơn kể cả khi tài khoản đích bị vô hiệu hóa. Thiếu `orders:admin` nhận 403, đủ quyền nhưng ID sai hoặc không tồn tại nhận 404. 10 phản hồi khớp OpenAPI. | **Đạt** · `php artisan test --filter="AdminUser\|SecuritySessionAccessTest"` đạt 117/117 ca, 3.044 lần xác nhận. `php vendor/bin/pint --test` đạt 441/441 tệp. | [Đọc tài khoản](../../api/tests/Feature/AdminUserReadTest.php) · [Phiên và quyền](../../api/tests/Feature/SecuritySessionAccessTest.php) · [OpenAPI](../../api/resources/openapi.yaml) |
| A03-08 · 01/01/2027 | Gọi danh sách đơn của tài khoản có 2 đơn với `per_page=1` | Một đơn mỗi trang, 2 trang | 200, tổng 2, trang cuối 2 | Đạt | [Kiểm tra chung](#hien-tai) |
| BE-MH-T1 đến T4 · 31/12/2026 | `mh-3112-check` · MySQL 8.4 tạm, worker database, SMTP và OAuth mô phỏng | Tách lỗi phiên, không khôi phục token cũ, không gửi trùng, dừng sau 3 lượt | Phiên thiếu quyền còn hiệu lực, token cũ nhận 401. SMTP 451 thử lại sau 60 giây, mất phản hồi sau DATA chuyển đối soát | **Đạt tự động** · 107/107 ca thư và OAuth. Toàn bộ 1.164/1.164 ca | [Phiên](#phien-3112) · [Thư và OAuth](#thu-3112) |
| Phiên Laravel · 31/12/2026 | Đăng nhập từng vai trò rồi đọc `/me` | Phản hồi đúng tài khoản | Hai vai trò đăng nhập và đọc phiên thành công | Đạt với mật khẩu | [Kết quả chung](#kiem-tra-3112) |
| BE-MH-T1 · 27/12/2026 | Kiểm tra đăng ký và chuẩn hóa định danh | Chặn tên trùng, không lộ mật khẩu | RegisterTest đạt 24/24 trên MySQL thử | Đạt trong bộ test chung | [RegisterTest](../../api/tests/Feature/RegisterTest.php) |
| BE-MH-T2 · phần email · 26/12/2026 | Khách đăng ký, xác thực và gửi lại trên `shop_xe_dap_test`, mô phỏng mail bằng `Mail::fake()`. Chạy `docker compose exec -T api php vendor/bin/phpunit --filter EmailVerificationTest` | Mã dùng một lần, đúng mục đích, hạn 60 phút, gửi lại cách nhau ít nhất 60 giây | Đạt 7/7 ca, 97 kiểm tra. Mã cũ, đã dùng, hết hạn hoặc sai mục đích trả 422. Gửi quá nhanh trả 429 kèm `Retry-After` | Đạt phần BE-MH-3 cho K01-06, K01-07. Chưa đánh giá ghép tài khoản OAuth trong nhóm test này | [EmailVerificationTest](../../api/tests/Feature/EmailVerificationTest.php) · [Hợp đồng API](../08-hop-dong-api.md) |
| BE-MH-T3 · 25/12/2026 | Thử API quản trị và khóa tài khoản | Theo T3 ở trên | 401 và 403 đúng ở quản trị thanh toán, token cũ vẫn đọc được địa chỉ | Còn lỗi | Xem kết quả chung |
| BE-MH-T4 · Mailtrap bước 1 · 27/12/2026 | Hai tiến trình PHP tranh một sự kiện trên MySQL `shop_xe_dap_test`. Mô phỏng `guiMotLan` | Chỉ một lượt được cấp, thư thành công không phát lại, dữ liệu nhạy cảm không vào job hoặc log | 7/7 ca, 71 kiểm tra. Chỉ thử lại lỗi tạm thời, tối đa 3 lượt. Mất phản hồi chuyển sang `can_kiem_tra` | Đạt phần điều phối. Chưa ghép bộ gửi của NC hoặc gửi SMTP thật | [MailEventDispatcherTest](../../api/tests/Feature/MailEventDispatcherTest.php) · [Hợp đồng nội bộ](../08-hop-dong-api.md) |
| BE-MH-T4 · H01-10 · Khôi phục · 27/12/2026 | Chạy migration, rollback riêng migration khôi phục và áp dụng lại trên `shop_xe_dap_test`. Chạy `php artisan test --filter=MailEventDispatcherTest` và chạy toàn bộ kiểm thử với `compose.cart-test.yaml` | Quét trùng chỉ đẩy một job sau commit, tôn trọng mốc 60 giây và giới hạn 3 lượt. Thư đang gửi đủ 180 giây chuyển sang `can_kiem_tra` kể cả lượt 3, bỏ qua kết quả đến muộn | 17/17 ca mail, 165 kiểm tra. Toàn bộ 356/356 ca, 3.460 kiểm tra. Pint đạt | Đạt trên MySQL với hai tiến trình PHP, mô phỏng hàng đợi và bộ gửi. Chưa gửi SMTP thật | [Lệnh khôi phục](../../api/app/Console/Commands/RecoverStuckMailEvents.php) · [Điều phối](../../api/app/Services/MailEventDispatcher.php) · [Kiểm thử](../../api/tests/Feature/MailEventDispatcherTest.php) |
| BE-MH-T4 · H01-10 · Queue MySQL · 27/12/2026 | `php artisan test --filter=MailEventDispatcherTest` và `php vendor/bin/pint --test` trên `shop_xe_dap_test` | Phục hồi lượt 1 sau lỗi ghi ở `register()` và lượt 2 sau lỗi ghi ở `finish()`. Giữ đúng số lượt, không để lại job thử | 19/19 ca, 210 kiểm tra, gồm 2 ca với queue `database` thật. Cả hai sự kiện đạt `thanh_cong`. Không còn job thử trong `jobs` hoặc `failed_jobs`. Pint đạt 183 tệp | Đạt với bộ gửi mô phỏng, chưa gửi SMTP thật | [MailEventDispatcherTest](../../api/tests/Feature/MailEventDispatcherTest.php) |
| BE-MH-T3 · một phần · 25/12/2026 | Dùng token đã cấp rồi khóa tài khoản thử | Không trả dữ liệu cá nhân | Giỏ 403, địa chỉ 200 | Lỗi quyền | [Các route](../../api/routes/api.php) |
| BE-MH-T3 · 27/12/2026 | Khóa admin, gọi quản trị thanh toán rồi mở khóa và đọc `/me` với phiên cũ | 403 có mã truy vết, sau đó 401 | 403 thiếu `request_id`, sau mở khóa trả 200 | Lỗi | [Ca quản trị](../../api/tests/Feature/AuthSessionTest.php#L152) |
| BE-MH-T3 · 27/12/2026 | Khách hàng gọi quản trị thanh toán | 403 đủ cấu trúc | Thiếu `errors` và `request_id` | Lỗi | [Ca khách hàng](../../api/tests/Feature/AuthSessionTest.php#L182) |
| BE-MH-T3 · BE-MH-2, BE-MH-5, BE-MH-6 · 27/12/2026 | Nhánh `featurebe/minhhuy-phanquyen`, MySQL `shop_xe_dap_test`. Đăng nhập, khóa admin, gọi từng API `/api/v1/admin/payments`, `/api/v1/admin/products`, `/api/v1/admin/orders` rồi mở khóa và dùng lại cookie cũ. Thử riêng với khách và khách hàng đang hoạt động | Khách nhận 401. Cả hai trường hợp 403 trả `KHONG_CO_QUYEN`, đủ `message`, `code`, `errors`, `request_id` khớp header `X-Request-Id` | Hệ thống hủy ngay phiên của tài khoản bị khóa. Cookie cũ gọi `/api/v1/me` nhận 401 sau mở khóa. Khách hàng thiếu quyền giữ nguyên cookie và đọc đúng hồ sơ với 200. Admin hoạt động nhận 200 | Đạt 21/21 ca AuthSessionTest, 371 kiểm tra, gồm cả đăng xuất | [Kiểm thử phiên](../../api/tests/Feature/AuthSessionTest.php) · [Xử lý lỗi](../../api/bootstrap/app.php) |
| BE-MH-T3 · Hồi quy · 27/12/2026 | Kiểm tra `php artisan route:list -vv --path=api/v1/admin`. Chạy PHPUnit trong `compose.cart-test.yaml` với `CART_MYSQL_TESTS=1`, chép thêm `/source/resources` vào container thử | `Authenticate → EnsureUserIsActive → ChiQuanTri → SubstituteBindings` trên mọi route quản trị. Giữ kiểm tra quyền token đơn hàng | 16/16 route đúng thứ tự. Nhóm phiên, sản phẩm quản trị, địa chỉ, giỏ hàng và đặt hàng đạt 120/120 ca, 1.676 kiểm tra. Toàn bộ đạt 353/353 ca, 3.569 kiểm tra | Đạt. `php vendor/bin/pint --test bootstrap/app.php routes/api.php` đạt cả hai tệp | [Route API](../../api/routes/api.php) · [AdminProductTest](../../api/tests/Feature/AdminProductTest.php) |
| BE-MH-6 · sau 6 PR · 27/12/2026 | Dừng worker trên DB thử, quét lại khi hết hai khoảng chờ | Một tác vụ đang chờ cho mỗi lượt | 1 → 2 → 3 tác vụ. Chưa gửi thư thật. | Đã tái hiện ngoài ca T4 cũ | [Quét và xếp lại](../../api/app/Services/MailEventDispatcher.php#L125) |
| BE-MH-1, BE-MH-2, BE-MH-5 · 27/12/2026 | Chạy `php vendor/bin/pint --test`, `php vendor/bin/pint` và kiểm lại. So sánh `php artisan route:list --json -vv` trước và sau | Sửa `ordered_imports` tại `routes/api.php`, giữ nguyên middleware | Pint đạt 198/198 tệp. Cả 73 route giữ nguyên thứ tự middleware, gồm 27 route quản trị | Đạt cục bộ | [Route API](../../api/routes/api.php) |
| BE-MH-6 · BE-MH-T4 · H01-10 · 27/12/2026 | MySQL `shop_xe_dap_test`, queue `database` thật. Tạo một sự kiện, dừng worker, chạy `mail:recover-stuck` ở giây 61, 122, 183 rồi `queue:work database --once` trên hàng đợi thử | Chặn lỗi 1 → 2 → 3, vẫn phục hồi khi ghi queue thất bại ở `register()` và `finish()` | Sau ba lần quét vẫn 1 → 1 → 1 job cùng ID, `so_lan_thu = 0`. Worker gọi `guiMotLan` đúng một lần, sự kiện `thanh_cong` ở lượt 1. Cả hai ca lỗi MySQL 1146 đều đạt | `php artisan test --filter=MailEventDispatcherTest` đạt 22/22 ca, 253 kiểm tra. `php artisan test` đạt 485/485 ca, 5.065 kiểm tra. Bộ gửi mô phỏng | [Điều phối](../../api/app/Services/MailEventDispatcher.php) · [Kiểm thử](../../api/tests/Feature/MailEventDispatcherTest.php) |
| BE-MH-T4 · điều phối · 28/12/2026 | Chạy MailEventDispatcherTest trên MySQL 8.4 | Không tạo hai lượt khi quét lại | 22/22, gồm worker dừng và job bị mất | Đạt phần điều phối | [Ca quét](../../api/tests/Feature/MailEventDispatcherTest.php#L292) |
| H01-10 · tích hợp · 28/12/2026 | Một sự kiện thử, chạy worker, khôi phục rồi chạy lại | Có một lượt được nhận và ghi kết quả | Hai lần lỗi khởi tạo MailEventSender, số lượt vẫn 0 | Chờ BE-NC-6 | [Job](../../api/app/Jobs/SendMailEvent.php#L21) |
| BE-MH-T4 · H01-10, H04-08 · 28/12/2026 | `php artisan test --filter=MailEventDispatcherTest` trên MySQL riêng với binding ứng dụng | Một job sau ba lần quét, mỗi lượt một dòng, chỉ thử lại khi lỗi tạm | Lượt 1 thành công hoặc dừng ngay nếu người nhận bị xóa. Lỗi kết nối hẹn lượt 2 sau 60 giây. SMTP 451 cho thử lại, 550 và 553 dừng, mất phản hồi sau DATA cần đối soát. Không lưu chuỗi bí mật trong lỗi | Đạt 31/31 ca, 358 lần xác nhận | [Kiểm thử tích hợp](../../api/tests/Feature/MailEventDispatcherTest.php) |
| Quyền · 29/12 | Khách đọc thống kê, khóa và mở khóa tài khoản thử | Cấm khách, thu hồi phiên cũ | 403, khóa 200, /me và /orders 401, mở khóa 200 | **Đạt** | [UserController.php](../../api/app/Http/Controllers/Admin/UserController.php) · [Mốc kiểm tra](#hien-tai) |
| Gửi thư · 29/12 | Đăng ký lặp một sự kiện rồi chạy worker riêng | Chỉ một thư thành công | SMTP nhận 1, so_lan_thu 1, lịch sử 1, failed_jobs 0 | **Đạt cục bộ** | [SmtpMailEventSender.php](../../api/app/Services/SmtpMailEventSender.php) · [Mốc kiểm tra](#hien-tai) |
| 29/12/2026 · BE-MH-2, BE-MH-3, BE-MH-6 · K01-01, K01-06, K01-07, K01-08, H01-10 | `featurebe/minhhuy-thutaikhoan` trên nền `e011ac1`. Trong container `api` với MySQL 8.4 tạm, chạy `php vendor/bin/pint --test`, `php artisan test --filter="AccountMailEventTest\|EmailVerificationTest\|PasswordManagementTest\|MailEventDispatcherTest"` và `php artisan test`. | Khách đăng ký, gửi lại xác minh hoặc quên mật khẩu. Mỗi lần cấp tạo một sự kiện, phát lại job không gửi trùng. Mã cũ dừng ở lượt 1. | SMTP mô phỏng. Mỗi lần gửi thành công có một thư và một dòng lịch sử. Không lộ mã hay liên kết trong sự kiện, lịch sử, `jobs` và `failed_jobs`. Lỗi 451 dừng sau 3 lượt. Mất phản hồi sau DATA chuyển `can_kiem_tra`. | **Đạt** · Pint 274/274 tệp. Nhóm lọc 80/80 ca, 1.071 lần xác nhận. Toàn bộ 678/678 ca, 7.923 lần xác nhận. | [AccountMailEventTest](../../api/tests/Feature/AccountMailEventTest.php) · [MailEventDispatcherTest](../../api/tests/Feature/MailEventDispatcherTest.php) |
| 29/12/2026 · BE-MH-2, BE-MH-3, BE-MH-6 · K01-01, K01-06, K01-07, K01-08, H01-10 | `featurebe/minhhuy-thutaikhoan` · `e011ac1`, `68e70a9`, `0379ce2`. Dự án `mh-2912-check` dùng `compose.cart-test.yaml`. Đã xác minh CSDL `shop_xe_dap_test` và tài khoản `shop_test`. Trong `api` chạy lần lượt `php vendor/bin/pint --test`, `php artisan test --filter="AccountSessionIsolationTest\|AccountMailEventTest\|MailEventDispatcherTest"` và `php artisan test`. | Worker xử lý đúng từng lượt gửi. Khi đổi phiên A → B → A, B không xem được đơn của A. | `AccountSessionIsolationTest` đạt trên MySQL thử, không bị bỏ qua. B nhận 404 khi xem chi tiết và tra cứu đơn của A. A đăng nhập lại vẫn có đúng một đơn, tồn kho giữ nguyên sau khi đặt. Đã chạy `docker compose down` cho dự án thử. | **Đạt** · Pint đạt 275/275 tệp. Nhóm lọc đạt 57/57 ca với 886 lần xác nhận. Toàn bộ đạt 679/679 ca với 7.988 lần xác nhận. | [Kiểm thử phiên](../../api/tests/Feature/AccountSessionIsolationTest.php) · [Minh chứng thư](#thu-2912) |

<a id="thu-2912"></a>

### Minh chứng gửi thư ngày 29/12/2026

[AccountMailEventTest](../../api/tests/Feature/AccountMailEventTest.php) đạt 25/25 ca và [MailEventDispatcherTest](../../api/tests/Feature/MailEventDispatcherTest.php) đạt 31/31 ca. Các ca tích hợp chạy worker với hàng đợi MySQL thử. Các ca gửi thư dùng `Mail::fake()`, bộ gửi giả lập hoặc SMTP mô phỏng. Việc đối chiếu 8 loại thư trên Mailtrap Sandbox với Châu vẫn chờ ngày 02/01/2027.

| Tình huống | Kết quả đã kiểm chứng |
|---|---|
| Đăng ký và gửi lại mã xác thực | Mỗi lần cấp tạo đúng 1 sự kiện `xac_thuc_email` và 1 job. Dữ liệu sự kiện chỉ chứa `ma_ban_ghi`. |
| Quên mật khẩu | Mỗi lần cấp tạo đúng 1 sự kiện `dat_lai_mat_khau` với `ma_ban_ghi` và 1 job. Không gửi trực tiếp. |
| Thành công lượt 1 và phát lại job | Cả ba luồng đều giữ trạng thái `thanh_cong`, đúng 1 thư và 1 dòng lịch sử cho mỗi lần cấp. |
| SMTP 451 tạm thời | Chờ 60 giây trước khi thử lại. Nếu lỗi liên tục, ghi 3 lượt thất bại tính cả lần đầu rồi chuyển `that_bai_vinh_vien`. Không có lượt 4. |
| Mã đã dùng, hết hạn hoặc bị thay thế | Sự kiện cũ chuyển `that_bai_vinh_vien` ngay lượt 1. Không gửi liên kết cũ và không tạo job thử lại. |
| Mất phản hồi SMTP sau DATA | Chuyển `can_kiem_tra` sau lượt 1, chờ đối soát vì chưa rõ kết quả gửi. Không tự gửi lại. |
| Khôi phục job bị mất | Bộ điều phối khôi phục đúng 1 job cho lượt đầu hoặc lượt thử lại bị mất. Quét tiếp không tạo bản sao. Khi worker dừng, 3 lần quét vẫn chỉ có 1 job chờ. |
| Kiểm tra dữ liệu nhạy cảm | Phát hiện 0 trường hợp lộ token gốc, URL chứa mã, mật khẩu hoặc giá trị băm mật khẩu trong các bản ghi đã kiểm tra ở `su_kien_gui_mail`, `lich_su_gui_mail`, `jobs` và `failed_jobs`, gồm cả nội dung lỗi của job thất bại. |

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

### BE-MH-4 · Bước 1 · 27/12/2026

Đã triển khai hai API GET quản trị người dùng cho A03-01 đến A03-05. Danh sách tìm theo tên, tên đăng nhập hoặc email, lọc vai trò và trạng thái, phân trang ổn định. Chi tiết dùng `OrderQueries` của CH để lấy tối đa 5 đơn gần nhất của đúng tài khoản. Tạo, sửa và khóa/mở tài khoản thuộc bước tiếp theo.

[AdminUserReadTest](../../api/tests/Feature/AdminUserReadTest.php) đạt 23/23 ca với 244 kiểm tra. Trên MySQL riêng của `compose.cart-test.yaml`, `php artisan test` đạt 369/369 ca với 3.610 kiểm tra. `php vendor/bin/pint --test` đạt 184 tệp. Xem [hợp đồng API](../08-hop-dong-api.md).

### BE-MH-4 · Bước 2 · 27/12/2026

| Mã | Kết quả kiểm thử backend |
| --- | --- |
| A03-01, A03-02 | Admin hoạt động xem danh sách và hồ sơ. Khách nhận 401, khách hàng và admin bị khóa nhận 403. |
| A03-03, A03-04, A03-05 | Tìm theo họ tên, tên đăng nhập, email. Kết hợp bộ lọc vai trò và trạng thái, giữ thứ tự khi phân trang. |
| A03-06 | Khóa qua `PATCH /admin/users/{id}/status` hoặc cập nhật hồ sơ. Cookie phiên MySQL và token Sanctum cũ bị từ chối ngay ở yêu cầu tiếp theo. |
| A03-07 | Mở khóa trả 200. Phiên cũ vẫn bị từ chối, đăng nhập mới thành công. |
| A03-08 | Xem 5 đơn gần nhất qua `OrderQueries` và lịch sử qua `GET /admin/orders?ma_nguoi_dung={id}`. Sau khi vô hiệu hóa vẫn truy vấn được đơn và bản ghi thanh toán còn nguyên. |
| B02 | Tạo user hoặc admin trả 201, đăng nhập bằng tên và mật khẩu. Sửa từng trường, đặt lại mật khẩu, hạ quyền và vô hiệu hóa logic. Trùng định danh, tự đổi quyền, tự khóa hoặc làm mất admin hoạt động cuối cùng trả 422. |

[AdminUserService](../../api/app/Services/AdminUserService.php) khóa dòng người thao tác và tài khoản đích theo thứ tự khóa chính, kiểm lại quyền trong transaction và kiểm tra admin còn hoạt động trước khi hạ quyền hoặc khóa. Đổi mật khẩu, hạ quyền và vô hiệu hóa đều thu hồi phiên DB cùng token Sanctum. Lý do khóa chỉ được kiểm tra định dạng. Không thay đổi hai tệp SQL khởi tạo.

Trên MySQL tách biệt của `compose.cart-test.yaml`, [AdminUserWriteTest](../../api/tests/Feature/AdminUserWriteTest.php) đạt 31/31 ca, 323 kiểm tra. [AdminUserReadTest](../../api/tests/Feature/AdminUserReadTest.php) và toàn bộ nhóm hồi quy đều đạt. `php artisan test` đạt 400/400 ca với 3.933 kiểm tra, không bỏ qua ca nào. `php vendor/bin/pint --test` đạt 187 tệp. Kiểm thử lịch sử thanh toán dùng Stripe mô phỏng. Xem [hợp đồng API](../08-hop-dong-api.md).

<a id="minh-chung-3112"></a>

### Minh chứng cuối năm · 31/12/2026 · Bản thảo bàn giao cho Châu

**Phạm vi tự kiểm BE** · Nhánh `featurebe/minhhuy-chot3112` gồm [`13322fb`](https://github.com/ThoKhang/CNM-be/commit/13322fb244a007ddb4c1b35ba4d7f6319514ab90) về lịch sử đơn và [`db904ce`](https://github.com/ThoKhang/CNM-be/commit/db904ceec2cb0e72e6db7d808e140fd08507e4d6) về lỗi phiên. Lượt chạy gồm cả thay đổi SMTP và test cục bộ trên nền hai commit này. FE [`010ad56`](https://github.com/ThoKhang/CNM/commit/010ad56ec70298b3cc1d9d06be43afcae00f7e94) là mốc tham chiếu của bản làm việc bên cạnh. Chưa chạy ghép trình duyệt ở lượt này.

**Môi trường và kết quả** · Dùng [compose.cart-test.yaml](../../compose.cart-test.yaml) với dự án riêng `mh-3112-check`. Trước khi chạy, `SELECT DATABASE(), CURRENT_USER()` xác nhận đúng `shop_xe_dap_test` và `shop_test` trên MySQL 8.4 tạm.

| Kiểm tra trong container `api` | Kết quả thực tế |
| --- | --- |
| `php vendor/bin/pint --test` | 418/418 tệp đạt |
| `php artisan test` | 1.164/1.164 ca đạt, 23.975 lần xác nhận, 178,55 giây |
| Chạy riêng bốn lớp thư và OAuth | 107/107 ca đạt, 1.470 lần xác nhận. AccountMailEventTest 40, MailEventDispatcherTest 31, SocialAuthTest 13, SocialLinkManagementTest 23. Các ca này đã nằm trong bộ đầy đủ |

Đã chạy `docker compose -p mh-3112-check -f compose.cart-test.yaml down` để dọn MySQL tạm và mạng thử.

**A03-08** · [AdminUserReadTest](../../api/tests/Feature/AdminUserReadTest.php) tạo 7 đơn cùng một tài khoản và đơn của người khác. Chi tiết trả `so_don_hang = 7`, 5 đơn mới nhất và `don_hang_url`. Admin đọc `GET /api/v1/admin/users/{id}/orders?per_page=3` qua 3 trang được lần lượt 3, 3 và 1 đơn, đúng thứ tự và đúng chủ kể cả khi truyền mã người khác trong query. Không trả khóa đặt hàng hoặc địa chỉ giao hàng. ID không tồn tại trả 404. Cần đối chiếu nút xem thêm với FE.

<a id="phien-3112"></a>

#### Đối chiếu phản hồi thực tế cho FE · BE-MH-2, BE-MH-5

[AuthSessionTest](../../api/tests/Feature/AuthSessionTest.php) và [AdminUserWriteTest](../../api/tests/Feature/AdminUserWriteTest.php) dùng tiền tố `/api/v1`. Với các lỗi bên dưới, JSON có `message`, `code`, `errors` dạng đối tượng rỗng và `request_id` là UUID trùng header `X-Request-Id`. Cột cuối ghi lần gọi tiếp theo bằng thông tin đăng nhập đang kiểm tra.

| Tình huống | Endpoint | HTTP | Mã nghiệp vụ | Có `request_id` | Kết quả `/me` |
| --- | --- | --- | --- | --- | --- |
| Khách chưa đăng nhập | `GET /orders` | 401 | `CHUA_DANG_NHAP` | Có | 401 |
| Khách hàng hoạt động gọi quản trị | `GET /admin/users`, `GET /admin/orders` | 403 | `KHONG_CO_QUYEN` | Có | 200, đúng tài khoản và giữ phiên |
| Admin vừa khóa, Sanctum còn nhận diện được phiên lưu ngoài DB trong test | `GET /orders` | 403 | `TAI_KHOAN_BI_KHOA` | Có | 401, phiên đã hủy |
| Đăng nhập đúng mật khẩu khi bị khóa | `POST /auth/login` | 403 | `TAI_KHOAN_BI_KHOA` | Có | 401 |
| Chưa có mật khẩu, chỉ còn Google | `DELETE /me/social/google`, `DELETE /me/social-accounts/google` | 409 | `KHONG_THE_GO_PHUONG_THUC_CUOI` | Có | 200, vẫn liên kết Google |
| Token máy tính bảng đã bị thu hồi lúc khóa | `GET /me` | 401 | `CHUA_DANG_NHAP` | Có | 401 |
| Token điện thoại cũ sau khi mở khóa | `GET /orders`, `GET /me` | 401 | `CHUA_DANG_NHAP` | Có | 401 |

Admin gọi `PATCH /admin/users/{id}/status` để khóa rồi mở, cả hai lần trả 200. Khi khóa, [AdminUserService](../../api/app/Services/AdminUserService.php) xóa ngay token và phiên DB của tài khoản. Nếu thông tin đăng nhập đã bị xóa, yêu cầu tiếp theo nhận 401 ngay. Chỉ khi Sanctum còn nhận diện được chủ phiên thì [EnsureUserIsActive](../../api/app/Http/Middleware/EnsureUserIsActive.php) mới có thể trả 403 do bị khóa. FE giữ phiên khi chỉ thiếu quyền.

<a id="thu-3112"></a>

#### Thư tài khoản và OAuth · BE-MH-2, BE-MH-3, BE-MH-6

[AccountMailEventTest](../../api/tests/Feature/AccountMailEventTest.php) chạy `queue:work database --once` trên hàng đợi MySQL riêng của từng ca. [MailEventDispatcherTest](../../api/tests/Feature/MailEventDispatcherTest.php) kiểm khóa dòng, thử lại và khôi phục. Dùng bộ gửi giả, `Mail::fake()` hoặc transport mô phỏng. Các mã dưới đây chỉ nêu loại sự kiện, đã bỏ ID, địa chỉ, thông tin kết nối và liên kết cá nhân.

| Tình huống | `su_kien_gui_mail` | `jobs` và worker | `lich_su_gui_mail` và kết quả |
| --- | --- | --- | --- |
| Đăng ký, HTTP 201 | 1 `xac_thuc_email` | 1 job sau commit, phát lại lượt 1 | 1 dòng thành công, đúng 1 thư cho người đăng ký |
| Gửi lại xác minh, HTTP 200 | 1 `xac_thuc_email` cho lần cấp mới | 1 job, kiểm mã hiện hành | 1 dòng thành công cho lần cấp mới. Mã cũ bị thay thế không gửi được |
| Quên mật khẩu, HTTP 200 | 1 `dat_lai_mat_khau` | 1 job, phát lại lượt 1 | 1 dòng thành công, 1 thư đúng người nhận |
| SMTP 451 rồi thành công | Cùng sự kiện, `cho_thu_lai` → `thanh_cong` | Chờ 60 giây, phát lại job lượt 2 | 2 dòng, 1 thất bại và 1 thành công. Chỉ 1 thư, giữ nguyên mã và hạn |
| SMTP 451 liên tục | `that_bai_vinh_vien` sau lượt 3 | Chưa đủ 60 giây không chạy. Không có lượt 4 | 3 dòng thất bại, không còn job chờ |
| Thiếu hoặc sai cấu hình SMTP, mailer ghi log hoặc chuyển dự phòng | `that_bai_vinh_vien` | Dừng trước khi gửi, không thử lại | 1 dòng lỗi cấu hình cố định, không chép ngoại lệ SMTP |
| Mã hết hạn, sai chủ, đã dùng hoặc đã bị thay thế | `that_bai_vinh_vien` | Dừng ở lượt 1 | 1 dòng thất bại, không gửi liên kết cũ |
| Mất phản hồi sau SMTP DATA | `can_kiem_tra` | Dừng ở lượt 1, chờ đối soát | 1 dòng ghi cần đối soát, chưa khẳng định thư đã đến |

**Cấu hình và dữ liệu** · [Cấu hình mail](../../api/config/mail.php) đổi `MAIL_URL` rỗng hoặc chỉ có khoảng trắng thành `null` để giữ cấu hình SMTP theo từng trường. [Bộ gửi](../../api/app/Services/SmtpMailEventSender.php) kiểm tra transport Laravel đã tạo trước khi dựng mã. Dữ liệu sự kiện tài khoản chỉ chứa `ma_ban_ghi`. Không phát hiện bí mật thử trong các sự kiện, payload job và lịch sử đã kiểm. Kiểm riêng `failed_jobs` khi worker lỗi trước lúc nhận lượt và log ứng dụng khi cấu hình sai hoặc SMTP trả 451.

**Hạn dùng** · [EmailVerificationTest](../../api/tests/Feature/EmailVerificationTest.php) và [PasswordManagementTest](../../api/tests/Feature/PasswordManagementTest.php) xác nhận mã xác thực có hạn 60 phút, mã đặt lại có hạn 15 phút. Dùng lại, dùng sai mục đích hoặc quá hạn đều nhận 422.

**Google và Facebook** · [SocialAuthTest](../../api/tests/Feature/SocialAuthTest.php) và [SocialLinkManagementTest](../../api/tests/Feature/SocialLinkManagementTest.php) mô phỏng phản hồi HTTP cho Socialite. Đã kiểm callback hợp lệ, sai trạng thái, hủy cấp quyền, phát lại callback và danh tính đã thuộc người khác. Hủy liên kết đang chờ không đổi chủ phiên. Chưa kiểm với ứng dụng OAuth thật.

**Việc còn mở** · Chờ cấu hình SMTP Mailtrap Sandbox trên API và worker cùng môi trường, cùng hàng đợi và khóa ứng dụng. Dùng [biến mẫu](../../api/.env.example), bỏ `MAIL_URL` khi cấu hình theo từng trường, nạp lại cấu hình và khởi động lại worker. Ngày 02/01/2027, cùng Khang và Châu đối chiếu đủ 8 loại thư với hộp nhận, số lượt và lịch sử. Còn chờ client Google/Facebook thật và kiểm quyền H04 toàn hệ thống. Bản thảo này chờ gửi cho Châu và duyệt chéo.

### Chốt bàn giao

- [ ] Đã đính kèm kết quả test MySQL, quyền truy cập, ví dụ request/response và migration hoặc cấu hình cần thêm.
- [ ] Đã nêu cách chạy lại, lỗi còn tồn tại và phần ngoài phạm vi.
- [ ] Đã liên kết PR của cả hai repo và cập nhật dòng phụ trách trong bảng kiểm chung sau khi được duyệt.
- [ ] Đã gửi phần PDF, chuẩn bị demo và xác nhận không còn dữ liệu nhạy cảm trong bằng chứng.

| Người xác nhận | Ngày | Phiên bản đã kiểm | Nhận xét, yêu cầu sửa hoặc kết luận |
| --- | --- | --- | --- |
| Phạm Minh Huy | — | — | Chưa tự xác nhận |
| Trương Ngọc Châu | — | — | Chưa duyệt |
