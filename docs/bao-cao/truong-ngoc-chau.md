# BE-NC · Trương Ngọc Châu

**API hồ sơ, địa chỉ, đánh giá, gửi thư thật và lịch sử email**
Backend · Laravel và MySQL · CNM-be · Nhóm 7ae · Giao việc dự kiến ngày 19/12/2026

[Mục lục repo](../README.md) · [Phiếu FE của Trương Ngọc Châu](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/truong-ngoc-chau.md) · [Phân công](../04-phan-cong.md) · [Bảng kiểm](../07-bang-kiem-yeu-cau.md) · [API](../08-hop-dong-api.md)

| Trường theo dõi | Ghi nhận |
| --- | --- |
| Trạng thái | **[Rà soát 01/01/2027](#hien-tai)** · Sửa lọc ngày theo giờ Việt Nam và chứng minh việc nhận đủ tám loại thư. |
| Người duyệt đề xuất | Phạm Minh Huy (MH) |
| Tên dùng trên nhánh | `ngocchau` |
| Nhánh BE mẫu | `featurebe/ngocchau-guimail` |
| Commit và tiêu đề PR mẫu | `featurebe/ngocchau-guimail: Ghép bộ gửi một lượt và ghi lịch sử email` |
| Giờ dự kiến | 17 giờ BE ở mức cơ sở, tổng hai repo 35–46 giờ |
| Phối hợp trong buổi tới | Minh Huy lo Mailtrap và gửi lại. Quốc xử lý giao dịch Stripe. Châu kiểm thư thật, kể cả thanh toán và hoàn tiền, giữ riêng 10 tình huống B04 và phối hợp Khang chốt PDF. |
| Mốc cuối | Tự kiểm và cập nhật phiếu trước 05/01/2027, duyệt 06/01, chốt bản nộp 07/01 |

<a id="hien-tai"></a>

## Việc cần làm sau khi ghép develop · 01/01/2027

[FE e0b9385](https://github.com/ThoKhang/CNM/commit/e0b93853d9c9f4d801f4c1e334b291a5affc5b61) · [BE 7abc19e](https://github.com/ThoKhang/CNM-be/commit/7abc19e7396639df264a9ea04dc8730cc0477de1) · [Sáu mã việc BE](#pham-vi) · [Nhật ký và minh chứng](#bao-cao)

**Ước tính chung hai repo · 26/37 mục có luồng chính, 11 mục một phần · 85,1%.** Còn K11-06, A12-06, A14-01 và H01-01 đến H01-08. Lỗi nút đánh giá trên đơn đã được xử lý. Mỗi mục hoàn thành một phần được tính 0,5 điểm. Mức này phản ánh tiến độ kỹ thuật. Nhóm vẫn cần nghiệm thu trên bản demo.

### Đã hoàn thành và kiểm tra

BE đã có hồ sơ, địa chỉ, tạo và đọc đánh giá, kiểm chủ đơn, quản trị đánh giá và nhật ký thư. Dòng hợp lệ trả 201, gửi trùng trả 422. Worker ghi một lần gửi thư hủy vào log. Danh sách và chi tiết quản trị trả 200. Đợt này chưa thấy nhánh Châu được ghép thêm sau mốc kiểm tra trước.

Bản BE đã ghép đạt 1.237/1.237 kiểm thử Unit và Feature, cùng 4/4 kiểm thử tích hợp trên MySQL tạm.

### Lỗi hiện tại và việc chưa hoàn thành

**Lỗi đã xác nhận.** Với dữ liệu thử lúc 01:07:05 và 01:07:07 ngày 01/01/2027 ở Việt Nam, hai API `/api/v1/admin/reviews` và `/api/v1/admin/mail-logs` cùng trả 0 bản ghi khi lọc riêng 01/01, mỗi API trả 1 khi lọc 31/12. Cả hai đang dùng `whereDate` trực tiếp. Mailer đang là `log`, chưa chứng minh thư đến hộp nhận.

### Thứ tự xử lý đề xuất

1. **BE-NC-3, 4 và 6 · 01–02/01.** Sửa [ReviewController](../../api/app/Http/Controllers/ReviewController.php#L183) và [MailLogController](../../api/app/Http/Controllers/Admin/MailLogController.php#L45). Tạo mốc đầu `tu_ngay` và đầu ngày kế tiếp `den_ngay` theo `Asia/Ho_Chi_Minh`, rồi đổi sang UTC. Dùng `>=` cho đầu, `<` cho cuối, chỉ áp dụng mốc được cung cấp. Với 01/01, khoảng UTC từ 17:00 ngày 31/12 đến trước 17:00 ngày 01/01. Tham khảo [AdminDashboard](../../api/app/Services/AdminDashboard.php).
2. Chuẩn hóa `ngay_tao` và `thoi_gian_gui` từ giờ lưu UTC sang ISO 8601 có múi giờ cho cả danh sách và chi tiết, kể cả đánh giá cá nhân và từng lượt gửi. Thử hai đầu khoảng, một mốc, khoảng đảo, 23:59:59, 00:00:00 và 06:59:59. Bản ghi đúng ngày chỉ xuất hiện một lần. Đối chiếu FE sau khi thống nhất định dạng.
3. **BE-NC-5 · 03–04/01.** Với hộp nhận thử được phép, cấu hình mailer gửi ra ngoài cho API và worker. Tạo sự kiện lần lượt cho xác minh, đặt lại mật khẩu, thanh toán thành công, xác nhận đơn, đang giao, giao thành công, hủy và hoàn tiền. So người nhận, trạng thái, số lần gửi và nội dung. Phối hợp Quốc mô phỏng đảo hoàn để kiểm thư đính chính. Minh Huy phụ trách Mailtrap và cơ chế thử lại. Không công bố token hoặc đường dẫn đặt lại.

### Cách kiểm lại và điều kiện bàn giao

Từ `CNM-be`, chạy nhóm kiểm thử trên MySQL tạm của Compose. Dòng cuối chỉ dừng môi trường thử riêng của phiếu này.

```powershell
docker compose -p kt0101nc -f compose.cart-test.yaml run --rm --build api php artisan test --filter "ReviewTest|AdminMailLogTest|AccountMailEventTest|ThuThongBaoThanhToanTest|MailEventDispatcherTest"
docker compose -p kt0101nc -f compose.cart-test.yaml down
```

Ghi bộ lọc, tổng hai ngày và thời điểm UTC trước và sau sửa. Lập tám dòng H01-01 đến H01-08 với mã sự kiện, kết quả worker, bằng chứng đã che hộp nhận và nhãn “chưa thử” cho ca còn thiếu. Cùng Khang chuẩn bị B06.

Trước 05/01, bổ sung vào [nhật ký](#bao-cao) mã việc, SHA hai repo, kết quả thực tế, bằng chứng đã che dữ liệu và việc còn vướng. Khi duyệt ngày 06/01, chạy lại ca trọng tâm trên bản dự kiến chốt 07/01. Đề xuất dành 08–10/01 cho diễn tập và kiểm tra lại lỗi phát sinh.

---

> **Lịch sử đến 31/12/2026.** Các phần bên dưới ghi nhận từng phiên bản cũ. Dùng [việc sau merge ngày 01/01](#hien-tai) để chọn việc tiếp theo hoặc mở [bảng phân công đã cập nhật](#pham-vi).

<a id="kiem-tra-3112"></a>

## Sửa bộ lọc ngày và xác minh thư đến hộp nhận · 31/12/2026

**Kiểm tra chung trên develop** · [FE 91af4a5](https://github.com/ThoKhang/CNM/commit/91af4a59e3d78cc9103d9beb3c3479f73478a52c) · [BE a6e655f](https://github.com/ThoKhang/CNM-be/commit/a6e655f085c46e37d5db46f7a15f3978d36444bd) · [Sáu mã việc BE](#pham-vi) · [Nhật ký](#bao-cao)

**Ước tính chung FE và BE · 85,1%**. Trong 37 yêu cầu có 26 mục đã có luồng chính, 11 mục một phần và 0 mục chưa tích hợp. Mỗi mục một phần tính 0,5 điểm. Đây là kết quả rà soát kỹ thuật, chưa thay thế nghiệm thu.

**Còn một phần** · K11-06, A12-06, A14-01, H01-01 đến H01-08.

### Đã hoàn thành và kiểm chứng

- [x] [BE #54](https://github.com/ThoKhang/CNM-be/pull/54) đã che tên và loại mã người dùng, đơn, dòng đơn khỏi đánh giá công khai. Đơn đã giao thử trả 201 lần đầu, 422 `DA_DANH_GIA` lần hai. [BE #56](https://github.com/ThoKhang/CNM-be/pull/56) có kiểm thử hồ sơ.
- [x] [BE #55](https://github.com/ThoKhang/CNM-be/pull/55) có API danh sách và chi tiết thư, kiểm quyền và che địa chỉ. Đã chạy worker cho sự kiện `da_huy` trên DB thử, lịch sử có một lần ghi thành công vào log.

### Lỗi và việc chưa hoàn thành

[MailLogController](../../api/app/Http/Controllers/Admin/MailLogController.php#L45) và [ReviewController](../../api/app/Http/Controllers/ReviewController.php#L183) lọc trực tiếp theo ngày UTC và trả chuỗi thiếu múi giờ. Bản ghi khoảng 18:32 UTC ngày 30/12 thuộc ngày 31/12 ở Việt Nam nhưng bộ lọc 31/12 bỏ sót. H01-01 đến H01-08 chưa có bằng chứng nhận đủ thư thật trong lần kiểm này.

### Các bước xử lý

1. **BE-NC-4 và 6.** Giữ dữ liệu lưu UTC. Tính đầu ngày `tu_ngay` và đầu ngày kế sau `den_ngay` ở `Asia/Ho_Chi_Minh`, rồi đổi hai mốc sang UTC. Dùng `>=` đầu khoảng, `<` cuối khoảng. Khi chỉ có một ngày biên, chỉ áp dụng điều kiện tương ứng. Ví dụ 31/12 tương ứng từ 17:00 UTC ngày 30/12 đến trước 17:00 UTC ngày 31/12.

2. Trả `ngay_tao` và `thoi_gian_gui` theo ISO 8601 kèm `Z` hoặc offset đúng ở đánh giá công khai, cá nhân, quản trị và các lần gửi thư. Thêm ca sát 17:00 UTC vào [ReviewTest](../../api/tests/Feature/ReviewTest.php) và [AdminMailLogTest](../../api/tests/Feature/AdminMailLogTest.php).

3. **BE-NC-3.** Cùng Công Huy xác nhận `da_danh_gia` theo mã dòng đã giao. Kiểm đơn của người khác, đơn chưa giao và hai lần gửi đồng thời. Giữ kiểm tra chủ đơn và ràng buộc duy nhất ở DB.

4. **BE-NC-5.** Kiểm từng loại thư đến hộp nhận thử được phép dùng gồm xác minh, đặt lại mật khẩu, thu tiền, xác nhận đơn, đang giao, đã giao, hủy và hoàn. Đối chiếu mã sự kiện với lần thử, kiểm phát lại không gửi trùng. Minh Huy phụ trách Mailtrap và cơ chế thử lại. Quốc cung cấp kết quả Stripe, kể cả hoàn thất bại sau thông báo ban đầu.

### Kiểm tra lại và báo cáo

So lọc 30/12 và 31/12 với từng bản ghi trước, đúng và sau mốc 17:00 UTC. Lưu HTTP, mã sự kiện đã che và xác nhận nhận thư riêng. Không đưa token xác minh, mật khẩu hoặc nội dung riêng vào báo cáo.

Tại `CNM-be`, chạy nhóm kiểm thử trên MySQL tạm riêng. Lệnh `down` cuối chỉ dọn môi trường thử này.

```powershell
docker compose -p velo7nccheck -f compose.cart-test.yaml run --rm --build -T api php artisan test --filter="ProfileTest|ReviewTest|AdminMailLogTest|MailEventDispatcherTest|ThuThongBaoThanhToanTest"
docker compose -p velo7nccheck -f compose.cart-test.yaml down
```

Ghi thêm vào [nhật ký](#bao-cao) mã việc, PR hoặc SHA hai repo, dữ liệu thử, kết quả mong đợi và thực tế, minh chứng đã che thông tin riêng và phần còn vướng. Chỉ tự xác nhận các ca đã chạy.

---

<a id="kiem-tra-3012"></a>

## Lịch sử rà soát develop · 30/12/2026

> Các số liệu và ô việc dưới đây thuộc lần kiểm tra trước. Dùng [kết quả sau khi ghép PR #38](#hien-tai) để xác định việc cần làm tiếp.

**Bản đã kiểm tra** · [FE 77d0f7e](https://github.com/ThoKhang/CNM/commit/77d0f7e91b0fcb96ca27398dfc5bda34e287bf02) · [BE 4dd5d5a](https://github.com/ThoKhang/CNM-be/commit/4dd5d5ab4edd21fd49f76081e5abbb1ff9d9d828) · [Phạm vi](#pham-vi) · [Ghi kết quả](#bao-cao)

**Kết quả đã ghi nhận** · [BE #47](https://github.com/ThoKhang/CNM-be/pull/47) đã cho ghi, đọc, tính điểm và ngăn đánh giá trùng. Ba bài ReviewTest đạt. Gửi lần đầu trả 201, lặp lại trả 422. Cần bổ sung kiểm tra trường dữ liệu ở phản hồi công khai.

**Tiến độ chung của Trương Ngọc Châu ở hai repo** · 13/37 mục có luồng chính, 18 mục làm một phần, 6 mục thiếu tích hợp. Ước tính **59,5%** khi mỗi mục một phần tính 0,5 điểm. Đây là số liệu rà soát kỹ thuật, chưa có xác nhận nghiệm thu.

- Đang làm hoặc còn phải kiểm chứng · K02-02, K06-12, K11-01, K11-04 → K11-06, A12-01 → A12-02, A12-04, H01-01 → H01-09.
- Chưa có luồng thực tế đầy đủ · A01-04, A14-01 → A14-05.

### 1. Thu gọn dữ liệu đánh giá công khai trước khi phát hành · K06-12, K11, A12

- [ ] Trên bản thử, gửi đánh giá cho dòng thứ hai của đơn đã giao. Dùng cửa sổ chưa đăng nhập đọc `GET /api/v1/products/di-hoc-01/reviews` khi xe đã có nhận xét. Phản hồi chứa `ma_don_hang`, `ma_hien_thi_don_hang`, `ma_chi_tiet_don_hang`, `ma_nguoi_dung` và họ tên. Chưa có bằng chứng từ đó người khác đọc được chi tiết đơn.
- [ ] Tách `formatRow` trong [ReviewController](../../api/app/Http/Controllers/ReviewController.php#L258) theo mục đích. Liệt kê rõ các trường được trả công khai như số sao, nội dung, thời gian và tên hiển thị đã rút gọn. Chỉ trả thông tin liên kết đơn cần thiết cho chủ tài khoản ở `/me/reviews` và cho admin đã qua kiểm quyền ở `/admin/reviews`. Kiểm tra cả dữ liệu lồng nhau.
- [ ] Bổ sung vào [ReviewTest](../../api/tests/Feature/ReviewTest.php) các kiểm tra thiếu trường nội bộ, không lộ tên đầy đủ, sản phẩm ẩn, khách khác và admin. Giữ điều kiện sở hữu dòng, đã giao, điểm 1–5, chống gửi trùng. Thử dòng sai, hai lần gửi đồng thời và phân trang kết hợp lọc sản phẩm. Thống nhất với Công Huy cách trả trạng thái đã đánh giá theo dòng cho chủ đơn.

### 2. Hồ sơ khách và admin · K02-02, A01-04

- [ ] [ProfileController](../../api/app/Http/Controllers/ProfileController.php) đã trả `null` khi xóa số. Thêm ca xóa số, chỉ cập nhật tên, đọc lại `/me`. Kiểm tra riêng quyền admin cập nhật hồ sơ của mình và danh sách trường được phép. Gửi hợp đồng cho FE trước khi thay `AdminProfile`.

### 3. Thư gửi thật và lịch sử gửi · H01-01 → H01-09, A14

- [ ] Đối chiếu [EventNotification](../../api/app/Mail/EventNotification.php) và [bộ gửi SMTP](../../api/app/Services/SmtpMailEventSender.php) cho tám loại thư gồm xác thực, đặt lại mật khẩu, thu thành công, xác nhận đơn, đang giao, giao thành công, hủy và hoàn tiền. Xác nhận người nhận, mã đơn, số tiền, thời điểm và liên kết. Chỉ dùng kết quả thu hoặc hoàn đã xác nhận từ Quốc.
- [ ] Kiểm tra `su_kien_gui_mail` và `lich_su_gui_mail` từ lúc tạo đến từng lần thử. Đề xuất thêm danh sách và chi tiết dưới `/api/v1/admin/mail-logs` trong [routes](../../api/routes/api.php) sau khi chốt hợp đồng. Cần phân trang, lọc loại và trạng thái, lý do lỗi đã che, từ chối khách. Không trả token, liên kết đặt lại, nội dung thư nhạy cảm hoặc thông tin đăng nhập SMTP.
- [ ] Nhờ Minh Huy kiểm gửi thử và thử lại H01-10 trên Mailtrap, Khang xác nhận worker chạy. Châu kiểm việc giao thư thật tới hộp nhận của nhóm khi được phép. Tách bằng chứng nhận thư khỏi kết quả giả lập và trạng thái vào hàng đợi.

### Kiểm tra và bàn giao BE-NC

Chạy trong `CNM-be` với Docker. [Cấu hình kiểm thử](../../compose.cart-test.yaml) dùng MySQL tạm riêng. Lưu kết quả trước khi dừng môi trường thử.

```powershell
docker compose -p kiemnc3012 -f compose.cart-test.yaml run --rm --build api php artisan test --filter='ReviewTest|ProfileTest|DiaChiTest|MailEventDispatcherTest|AccountMailEventTest|ThuThongBaoThanhToanTest'
docker compose -p kiemnc3012 -f compose.cart-test.yaml down
```

Lưu JSON đã che của ba vai trò và bảng tám loại thư gồm sự kiện, số lượt gửi, kết quả và bằng chứng nhận. Ghi riêng loại chưa có môi trường thử. Phối hợp Khang xác nhận quyền truy cập bản nộp B06.

Ghi thêm một dòng vào [nhật ký](#bao-cao) với mã yêu cầu, PR hoặc SHA hai repo, ca đạt và ca còn lỗi. Che dữ liệu cá nhân, khóa và thông tin phiên. Theo B05, nếu có thêm thư viện hoặc tài sản, ghi nguồn và cập nhật hướng dẫn cài đặt trong PR.

---

> **Lịch sử trước lần kiểm tra này** · Các ghi chú dưới đây phản ánh phiên bản tại thời điểm ghi. Dùng [kết quả mới nhất](#hien-tai) để xác định thứ tự xử lý.

<a id="ra-soat-2912"></a>

## Sau khi ghép BE #44 · 29/12/2026

**Bản develop** · FE [2c1e769](https://github.com/ThoKhang/CNM/commit/2c1e769) · BE [96a3c46](https://github.com/ThoKhang/CNM-be/commit/96a3c46) · [Sáu mã việc](#pham-vi) · [Ca tự kiểm](#tu-kiem) · [Nhật ký](#bao-cao)

| Đã xong chức năng chính | Còn một phần hoặc chờ kiểm chứng | Chưa có bản tích hợp hoặc bằng chứng |
|---|---|---|
| `BE-NC-2` | `BE-NC-1`, `BE-NC-5`, `BE-NC-6` | `BE-NC-3`, `BE-NC-4` |

**Đã làm và kiểm chứng.** Đã có API địa chỉ, hồ sơ, tải và đọc ảnh. ProfileTest đạt 4/4 và DiaChiTest đạt 7/7. Khi khách xóa số, API đã trả `null`. Hạ tầng gửi đã lưu sự kiện và lịch sử từng lần. Có thư đặt lại được xác nhận qua SMTP cục bộ.

**Lỗi và phần chưa hoàn thành.** Lỗi số quay lại đã xác định ở dữ liệu FE gửi lần kế tiếp. Chưa thấy API đánh giá và nhật ký thư quản trị trong [api.php](../../api/routes/api.php). Chưa có đủ bằng chứng tám thư đến hộp thử. Cần thử hai yêu cầu thay địa chỉ mặc định đồng thời.

### Việc cần làm tiếp

1. **30/12 · Hồ sơ.** Thêm ca cho [ProfileTest.php](../../api/tests/Feature/ProfileTest.php). Ghi số, gửi `null`, chỉ cập nhật tên rồi đọc lại `/me`. Với [DiaChiService.php](../../api/app/Services/DiaChiService.php), thử hai kết nối chọn mặc định cùng lúc và tài khoản B sửa địa chỉ A. Kiểm duy nhất một địa chỉ mặc định khi còn địa chỉ, không lộ dữ liệu chủ khác.
2. **30–31/12 · Đánh giá.** Theo [hợp đồng](../08-hop-dong-api.md#L40), triển khai `POST /reviews`, `GET /me/reviews`, `GET /products/{slug}/reviews` và danh sách, chi tiết `/admin/reviews`. Lấy chủ và sản phẩm từ dòng đơn đã giao. Kiểm sao nguyên từ 1 đến 5 và xử lý hai POST trùng bằng [khóa duy nhất sẵn có](../../database/mysql/01-shop.sql#L305). Trả lỗi nghiệp vụ rõ ràng khi trùng.
3. **Đến 02/01 · Lịch sử thư.** Bổ sung `GET /admin/mail-logs` và chi tiết theo ID, chỉ cho quản trị. Ghép `su_kien_gui_mail` với `lich_su_gui_mail` theo mã sự kiện và lần thử. Phân biệt chưa xử lý, đang thử lại, thành công, dừng và cần kiểm tra. Không trả mã xác thực, nội dung nhạy cảm hoặc thông tin SMTP.
4. Cùng Minh Huy và Khang kiểm worker và hộp Mailtrap. Đối chiếu xác minh, đặt lại mật khẩu, thu tiền, hoàn tiền, xác nhận đơn, đang giao, đã giao và hủy. Dùng các đơn riêng cho nhánh giao và hủy. Với Quốc và Công Huy, kiểm mỗi sự kiện chỉ có một lần thành công. Cùng Đức Huy giữ bộ câu hỏi B04 độc lập đến 04/01.

### Kiểm tra trước khi báo hoàn thành

76/76 ca của các lớp kiểm thử bên dưới đạt trên MySQL thử. Chạy từ `CNM-be` với Docker. Lệnh dùng MySQL thử riêng.

```powershell
docker compose -p phieunc44 -f compose.cart-test.yaml run --rm -T --build api php artisan test --filter="DiaChiTest|DiaChiNguoiDungTest|ProfileTest|AccountMailEventTest|MailEventDispatcherTest|ThuThongBaoThanhToanTest"
docker compose -p phieunc44 -f compose.cart-test.yaml down
```

**Điều kiện đạt.** Thêm test đơn chưa giao, sai chủ, sao 0 hoặc 6, gửi đồng thời, quyền quản trị và lọc thư. Bảng tám dòng cần mã đã che, trạng thái DB, thời điểm và bằng chứng nhận. Ghi rõ loại chưa kiểm.

Ghi kết quả thực tế vào [nhật ký](#bao-cao) kèm hai mã commit và bằng chứng đã che dữ liệu. Gom bản thảo của nhóm ngày 31/12, hoàn tất tự kiểm trước 05/01/2027, duyệt chéo 06/01 và chốt nội bộ 07/01.

> **Lịch sử trước BE #44.** Các nhận xét và việc dự kiến trong những lần rà soát bên dưới phản ánh phiên bản khi đó. Dùng [mục hiện tại](#hien-tai) và [sáu mã việc đã cập nhật](#pham-vi) để giao việc tiếp.

## Lịch sử rà soát ngày 29/12/2026 trước BE #44

[Việc được giao](#pham-vi) · [Ca tự kiểm](#tu-kiem) · [Báo cáo và kiểm thử](#bao-cao) · [Cách chạy lại](../04-phan-cong.md#chay-lai)

<a id="sau-merge-2912"></a>

**Ưu tiên BE-NC-3 và BE-NC-4.** Giữ các API đã ghép, thêm kiểm thử hồi quy rồi làm đánh giá và tra cứu nhật ký. [BE #38](https://github.com/ThoKhang/CNM-be/pull/38) ở `6ad0e00` đã kiểm cùng [FE #29](https://github.com/ThoKhang/CNM/pull/29) trên cặp BE `668fa96` và FE `9e91b50`. Các đường dẫn API dưới đây dùng tiền tố `/api/v1`.

| Mã việc | Đã có | Còn thiếu |
| --- | --- | --- |
| BE-NC-1 · K03 | [API địa chỉ](../../api/app/Http/Controllers/DiaChiController.php) kiểm chủ sở hữu. Checkout đã dùng ID địa chỉ thật. | Thử đổi mặc định đồng thời bằng hai kết nối độc lập. |
| BE-NC-2 · K02, A01-04 | [ProfileController](../../api/app/Http/Controllers/ProfileController.php) đã cập nhật hồ sơ khách và admin, lưu ảnh mới và dọn ảnh cũ. [ProfileTest](../../api/tests/Feature/ProfileTest.php) đạt 4/4 với 55 lần xác nhận trên image có GD. | Kiểm hồi quy cùng FE, nhất là xóa số và form admin. Phần đối soát email của mã này vẫn mở. |
| BE-NC-3, 4 · K11 | [SQL](../../database/mysql/01-shop.sql#L298) đã có bảng, khóa ngoại, khóa duy nhất theo dòng và ràng buộc sao. | Chưa có API ghi đánh giá, lịch sử cá nhân, tổng hợp theo sản phẩm và tra cứu quản trị. |
| BE-NC-3 đến 6 · H01 | Đã có lớp gửi và điều phối của Minh Huy. Đợt trước ghi nhận một sự kiện, một lượt và một dòng lịch sử thành công trên DB thử. | Thiếu API quản trị danh sách và chi tiết, kiểm thử nhiều lượt và bằng chứng nhận đủ tám thư. |

### 1. Tách lỗi giao diện khỏi hợp đồng lưu hồ sơ

- [PATCH /me](../../api/app/Http/Requests/UpdateProfileRequest.php) nhận `ho_ten` và `so_dien_thoai`. Bỏ trường số thì giữ giá trị hiện có. Gửi `null` hoặc chuỗi trắng để xóa. Số hợp lệ có 9–15 chữ số và có thể có dấu cộng đầu chuỗi. Khách chưa đăng nhập nhận 401, tài khoản bị khóa nhận 403. Thử chỉnh vai trò, email, mật khẩu và tên đăng nhập với giá trị khác phải bị từ chối.
- **Lỗi ghi lại số cũ** · F5 khi đã có số, xóa rồi lưu. Đã kiểm tra `GET /me` trả `null`. Lần lưu tên kế tiếp FE gửi lại số cũ. Sửa ở [phiếu FE](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/truong-ngoc-chau.md#hien-tai). Bổ sung ca BE đặt số → gửi `null` → PATCH chỉ có tên → GET vẫn `null`. Kiểm lại với cả hai vai trò. Khi trang quản trị chưa gửi PATCH, FE cần nối form với API đã có.
- [POST /me/avatar](../../api/app/Http/Requests/UploadAvatarRequest.php) dùng multipart với trường `anh_dai_dien`, JPEG, PNG hoặc WebP tối đa 2 MB. Đọc lại URL từ `data.anh_dai_dien`. Tải ảnh A rồi B, yêu cầu GET ảnh B trả 200, A trả 404. Gửi tệp sai hoặc quá dung lượng trả 422, ảnh B còn dùng được. Thử thêm giả lập lưu DB thất bại để xác nhận ảnh cũ còn và ảnh mới được dọn.
- **Lỗi môi trường cần phối hợp Khang** · Image cũ thiếu GD khiến hai ca ProfileTest lỗi khi tạo ảnh giả. PNG thật tải lên avatar vẫn trả 200. Lỗi 500 ở API ảnh **sản phẩm quản trị** xảy ra tại [ProductImageStoreRequest](../../api/app/Http/Requests/Admin/ProductImageStoreRequest.php#L73). Sau khi dựng image có GD, thử lại hai nhóm test ở cuối mục này. Không nới kiểm tra ảnh để bỏ qua lỗi môi trường.

### 2. Làm đánh giá theo đúng dòng đã mua

1. Theo [hợp đồng đánh giá](../08-hop-dong-api.md#L40), khai báo route trong [api.php](../../api/routes/api.php), tách kiểm tra đầu vào, kiểm quyền và dữ liệu trả về. `POST /reviews` nhận `ma_chi_tiet_don_hang`, `so_sao` và `noi_dung_danh_gia`. Lấy chủ đơn từ phiên và sản phẩm từ dòng mua. Chỉ chủ đơn có trạng thái `da_giao` mới được tạo.
2. Kiểm `so_sao` nguyên từ 1 đến 5. Dùng giao dịch để đọc dòng đơn, kiểm trạng thái và ghi đánh giá. Tận dụng `uq_danh_gia_ma_chi_tiet_don_hang` hiện có, xử lý riêng lỗi trùng của khóa này và thống nhất mã lỗi với FE. Hai yêu cầu đồng thời cho cùng dòng chỉ được tạo một bản ghi.
3. Triển khai `GET /me/reviews` cho chính chủ, `GET /products/{slug}/reviews` có trung bình, số lượt, lọc sao và phân trang. Tính trung bình trên tập hợp phù hợp trước khi cắt trang. Bảo vệ `GET /admin/reviews` và `GET /admin/reviews/{id}` bằng quyền quản trị.
4. Tạo đơn thử đã giao có hai dòng cùng sản phẩm. Cho 1 và 5 sao, phải có hai bản ghi và trung bình 3. Thử thêm 0, 6, chủ khác, đơn chưa giao, gửi lặp, gửi song song và sản phẩm chưa có nhận xét. Ghi kết quả vào BE-NC-T2.

### 3. Lịch sử gửi mail và đối chiếu tám thư

1. Tạo `GET /admin/mail-logs` và `GET /admin/mail-logs/{id}` theo [hợp đồng](../08-hop-dong-api.md#L41). Kiểm quyền admin, lọc loại thư, trạng thái, mã đơn và phân trang. Trả danh sách trường cần hiển thị, che địa chỉ nhận. Loại token, liên kết đặt lại, thông tin SMTP và lỗi thô.
2. Ghép `lich_su_gui_mail` với `su_kien_gui_mail` qua `ma_su_kien`. Tách `trang_thai_gui` của từng `lan_thu` khỏi [trạng thái sự kiện](../../api/app/Models/MailEvent.php). Giữ lịch sử cũ nếu mã sự kiện trống. Với `can_kiem_tra`, yêu cầu đối chiếu trước khi xử lý tiếp. Để [bộ điều phối](../../api/app/Services/MailEventDispatcher.php) quyết định thử lại.
3. Phối hợp Minh Huy về xác thực và đặt lại mật khẩu, Quốc về thông báo thu tiền và hoàn tiền, Công Huy về xác nhận đơn, đang giao, đã giao và hủy. Dùng hai đơn riêng để thử giao thành công và hủy. Đối chiếu từng loại giữa sự kiện, job, lịch sử, hộp Mailtrap Sandbox và ảnh đã che. Tách bằng chứng thử cục bộ khỏi bằng chứng nhận thư trong Sandbox.
4. Giả lập lần đầu lỗi tạm thời rồi lần sau thành công. Mong đợi một mã sự kiện, hai lượt riêng và một thư nhận thành công. Phát lại cùng sự kiện không gửi thêm thư. Thử admin đọc được, khách bị từ chối. Chốt bản thảo 31/12, đối chiếu tám thư ngày 02/01 và gửi kết quả cho phần PDF trước 05/01.

### 4. Lệnh và tiêu chí kiểm lại

Từ `CNM-be`, bật Docker Desktop. Dùng Compose thử riêng để giữ nguyên MySQL phát triển. Nếu image thử cũ thiếu GD, dựng lại bằng lệnh đầu.

```powershell
docker compose -p chau-hoso-test -f compose.cart-test.yaml build api
docker compose -p chau-hoso-test -f compose.cart-test.yaml run --rm -T api php artisan test --filter='ProfileTest|AdminProductImageUploadTest'
docker compose -p chau-hoso-test -f compose.cart-test.yaml run --rm -T api php artisan test --filter='DiaChiTest|MailEventDispatcherTest'
docker compose -p chau-hoso-test -f compose.cart-test.yaml run --rm -T api php artisan test
docker compose -p chau-hoso-test -f compose.cart-test.yaml run --rm -T api php vendor/bin/pint --test
docker compose -p chau-hoso-test -f compose.cart-test.yaml down
```

Mốc đối chiếu sau merge trên image có GD là 13/13 ca hồ sơ và ảnh sản phẩm, toàn BE 653/653 ca với 7.460 lần xác nhận, Pint 273 tệp. Thêm ca cho API mới rồi ghi số bài thực tế. Với BE-NC-T1, dùng hai kết nối trên DB thử có dữ liệu đã commit, đổi mặc định hai địa chỉ của cùng chủ cùng lúc. Đọc lại phải có đúng một mặc định khi còn địa chỉ và không ảnh hưởng người khác.

---

> **Lịch sử trước đợt ghép này.** Các mục từ 28/12 trở về trước phản ánh phiên bản cũ. Xem [việc hiện tại](#hien-tai) và [nhật ký sau merge](#bao-cao) khi bắt đầu làm.

<a id="moc-2812"></a>

<details>
<summary>Lịch sử ngày 28/12 · dùng để so sánh với kết quả mới</summary>

## Cập nhật ngày 28/12/2026

[Việc được giao](#pham-vi) · [Ca tự kiểm](#tu-kiem) · [Báo cáo và kiểm thử](#bao-cao)

**Đã kiểm chứng.** Sáu route địa chỉ có [controller](../../api/app/Http/Controllers/DiaChiController.php), kiểm chủ và xử lý mặc định. Đã thử tạo 201, đọc 200 và dùng ID thật để báo giá. 2 ca model và 7 ca API đạt. Hai mẫu xác thực và đặt lại mật khẩu đã có trong ứng dụng.

**Lỗi có thể tái hiện.** [Job gửi](../../api/app/Jobs/SendMailEvent.php) cần [MailEventSender](../../api/app/Contracts/MailEventSender.php). Ứng dụng chưa đăng ký lớp triển khai. Worker dừng trước `claim`, để lại `cho_xu_ly` với 0 lượt. Hai lần chạy trên DB thử tạo hai dòng lỗi. Chưa có luồng ghi từng lượt hoàn chỉnh hoặc API hồ sơ, ảnh, đánh giá và quản trị thư theo phân công.

### Thứ tự xử lý đề xuất

1. **28–29/12 · BE-NC-6.** Viết lớp triển khai `guiMotLan(MailEvent $event): MailSendResult` và đăng ký interface trong [AppServiceProvider](../../api/app/Providers/AppServiceProvider.php). Lấy người nhận, đơn và nội dung từ ID nghiệp vụ. Gửi đúng một lượt đã nhận. Ghi lịch sử theo mã sự kiện và số lượt, không lưu mã xác thực hoặc nội dung nhạy cảm vào log. Trả `Success`, `TemporaryFailure`, `PermanentFailure` hoặc `Unknown`. Minh Huy quyết định lịch thử lại.
2. **29/12 · BE-NC-1, 5, 6.** Thử với hộp Mailtrap do Minh Huy cấu hình và worker do Khang chạy trên DB thử. T3–T4 gồm lỗi tạm rồi thành công, lỗi vĩnh viễn, chưa rõ kết quả và phát lại. Một mã có hai lượt phải có hai kết quả lịch sử đúng thứ tự. Kiểm đủ xác thực, đặt lại mật khẩu, thu tiền, xác nhận đơn, đang giao, giao thành công, hủy, hoàn tiền. Tránh song song gửi trực tiếp và qua hàng đợi cho cùng sự kiện.
3. **29–30/12 · BE-NC-2, 3.** Chốt với FE các trường hồ sơ được sửa và ảnh đại diện. T1 kiểm quyền địa chỉ và đổi mặc định đồng thời. T2 chỉ cho chủ dòng đã giao đánh giá một lần, 1–5 sao. Dùng ràng buộc DB chống gửi đồng thời và thử hai dòng trong một đơn.
4. **Trước 02/01 · BE-NC-4, 5.** Bổ sung quản trị nhận xét và API lịch sử lọc theo mã, loại, kết quả, phân trang và giới hạn quyền. Lưu bảng đối chiếu mỗi loại thư với sự kiện và lần gửi, chỉ xác nhận khi quan sát được ở đích thử. Bàn giao FAQ đã duyệt cho Khang.

**Bản làm việc đã kiểm.** BE `7fc40ba` với bộ nạp 3D cục bộ, ghép FE `cdebafb` kèm sửa build và điều hướng. Trên MySQL 8.4 riêng, PHPUnit đạt 594/594 ca với 6.528 lần xác nhận. Pint đạt 252 tệp. [Cấu hình kiểm thử](../../compose.cart-test.yaml). Phần cục bộ chưa có trong hai mã commit trên.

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
| `BE-NC-1` · Địa chỉ | **Một phần** | Đã hoàn thành 6 API địa chỉ gồm cả đọc chi tiết. Kiểm tra đúng chủ, trả ID và giữ một địa chỉ mặc định khi còn địa chỉ. Chưa kiểm chứng thư qua Mailtrap. |
| `BE-NC-2` · Hồ sơ và ảnh | **Một phần** | Đã có dữ liệu hồ sơ đọc từ phiên và nền tảng mẫu thư dùng chung. Chưa có `PATCH /me` và `POST /me/avatar`. |
| `BE-NC-3` · Đánh giá | **Còn thiếu** | Chưa có API đánh giá theo dòng hàng, điểm trung bình, lọc theo sao và lịch sử đánh giá cá nhân. |
| `BE-NC-4` · Quản trị | **Còn thiếu** | Cần kiểm tra mỗi dòng mua chỉ được đánh giá một lần, làm `/admin/reviews` và `/admin/mail-logs`. |
| `BE-NC-5` · Kiểm tra thư | **Còn thiếu** | Chưa có bằng chứng nhận đủ 8 loại thư trong Mailtrap và đối chiếu với sự kiện nguồn. |
| `BE-NC-6` · Gửi một lượt | **Còn thiếu** | Đã có hợp đồng `MailEventSender` dùng chung. Thiếu lớp gửi một lượt và đăng ký lớp đó với Laravel. |

### Lỗi và phần còn vướng

**Đã tái hiện trên DB thử, ưu tiên trước.** Dùng `MAIL_MAILER=array`, tạo một sự kiện thử rồi chạy `php artisan queue:work database --once --tries=1` trong môi trường cách ly. Laravel báo `BindingResolutionException` cho `App\Contracts\MailEventSender` trước khi `claim` chạy. Một tác vụ vào `failed_jobs`, sự kiện vẫn ở `cho_xu_ly`.

[SendMailEvent](../../api/app/Jobs/SendMailEvent.php#L21) cần một lớp thực thi [MailEventSender](../../api/app/Contracts/MailEventSender.php#L7). [AppServiceProvider](../../api/app/Providers/AppServiceProvider.php) chưa có ánh xạ tương ứng. Đây là phần tích hợp còn thiếu trước đợt 6 PR. Hai luồng thư xác thực và đặt lại mật khẩu gửi trực tiếp cần kiểm riêng.

**Đã làm được.** [Dịch vụ địa chỉ](../../api/app/Services/DiaChiService.php) và [DiaChiTest](../../api/tests/Feature/DiaChiTest.php) đã xử lý kiểm tra chủ sở hữu, đổi mặc định và chọn lại khi xóa. FE dùng 5 thao tác, có thể lấy địa chỉ từ danh sách nếu đã đủ trường.

### Việc cần làm tiếp và cách kiểm tra

1. `BE-NC-6` · Viết lớp triển khai `guiMotLan` trả `MailSendResult` và đăng ký trong Laravel. Ghi kết quả theo mã sự kiện và lượt. Để Minh Huy quyết định thử lại. Chạy T3, T4 với thành công, lỗi tạm, lỗi vĩnh viễn và chưa rõ kết quả. Mỗi lượt có đúng một bản ghi.
2. `BE-NC-1`, `BE-NC-2` · Giao ID địa chỉ thật cho Công Huy. Thử đồng thời hai thao tác đổi mặc định. Làm `PATCH /me` và `POST /me/avatar`, chỉ cho cập nhật trường cá nhân, chặn sửa vai trò, kiểm loại và dung lượng ảnh. Cả khách và quản trị đều phải đọc lại được hồ sơ đã lưu.
3. `BE-NC-3`, `BE-NC-4` · Liên kết đánh giá với dòng đơn đã giao của đúng người mua. Ràng buộc một đánh giá cho mỗi dòng, từ 1 đến 5 sao. T2 từ chối đánh giá hộ, đơn chưa giao và gửi trùng. Trả điểm trung bình, danh sách, lịch sử và bộ lọc quản trị cho FE.
4. `BE-NC-4`, `BE-NC-5` · Nối nhật ký `/admin/mail-logs`, ẩn token và địa chỉ nhạy cảm. Đối chiếu từng sự kiện với Mailtrap cho xác thực, đặt lại mật khẩu, thanh toán, xác nhận đơn, đang giao, đã giao, hủy và hoàn tiền. Giữ riêng 10 câu kiểm định RAG cho Khang, rà sơ đồ dữ liệu trong PDF.

Sau khi làm xong, ghi kết quả thực tế vào [báo cáo cá nhân](#bao-cao) theo đúng mã việc và ca đã chạy. Đính kèm lệnh thử, phản hồi và dữ liệu trước, sau trên môi trường thử. Ghi rõ phần còn chờ và che thông tin riêng.

</details>

<a id="sau-pr-18"></a>

<details>
<summary>Lịch sử kiểm tra từ 25/12 đến trước đợt ghép 6 PR · Xem để đối chiếu</summary>

Các hướng dẫn trong phần này gắn với phiên bản cũ. Dùng [kết quả mới nhất](#hien-tai) để chọn việc tiếp theo.

## Phân công tại thời điểm 27/12/2026 · BE `170ac29`

### BE-NC-6 · Gửi đúng một lần cho mỗi lượt đã được cấp

**Đã tái hiện.** Chạy worker trên hàng đợi MySQL thử khi chưa có lớp triển khai làm một job vào `failed_jobs`. Sự kiện còn `cho_xu_ly`, số lượt 0. Laravel phải tạo được đối tượng người gửi trước khi vào [SendMailEvent::handle](../../api/app/Jobs/SendMailEvent.php#L21).

1. Viết lớp thực thi [MailEventSender](../../api/app/Contracts/MailEventSender.php), ví dụ `LaravelMailEventSender`. Trong `register()` của [AppServiceProvider](../../api/app/Providers/AppServiceProvider.php), nhập đúng namespace rồi đăng ký `$this->app->bind(MailEventSender::class, LaravelMailEventSender::class);`. Đây là tên lớp đề xuất. Thêm bài test resolve qua Laravel và chạy job thật trên DB thử, không dùng mock để che lỗi đăng ký lớp.
2. `guiMotLan` nhận sự kiện đã được Minh Huy cấp lượt. Kiểm tra đúng người nhận và dữ liệu theo loại, dùng mẫu thư cho phép, gọi mailer một lần ngoài giao dịch giữ khóa. Dùng `so_lan_thu` làm `lan_thu`. Job chỉ truyền mã sự kiện và số lượt. Không tự tạo job thử lại hoặc gọi `claim` lần nữa.
3. Phân loại bằng [MailSendResult](../../api/app/Contracts/MailSendResult.php). Gửi thành công trả `Success`. Lỗi tạm thời có bằng chứng thư chưa được nhận trả `TemporaryFailure`. Lỗi vĩnh viễn trả `PermanentFailure`. Khi mất phản hồi sau khi chuyển thư, trả `Unknown` để đối soát. Không lưu nguyên văn lỗi SMTP.
4. Kiểm tra [lược đồ lịch sử](../../database/mysql/01-shop.sql#L389) và [migration mới](../../api/database/migrations/2026_12_27_000001_create_su_kien_gui_mail_table.php). Cặp `ma_su_kien`, `lan_thu` phải duy nhất cho các lần gửi mới. `trang_thai_gui` hiện chỉ cho phép `thanh_cong` và `that_bai`. Với kết quả chưa rõ, thống nhất với Minh Huy cách biểu diễn trong lịch sử trước khi ghép. Đề xuất thêm trạng thái riêng bằng migration tương thích dữ liệu cũ. Trên sự kiện đã có `can_kiem_tra`. Tránh kết luận thư chưa đến khi mất phản hồi.
5. Thử tình huống nhà cung cấp nhận thư nhưng ghi lịch sử lỗi. Chuyển sang kiểm tra thủ công và đối chiếu mã sự kiện. Không gửi thêm thư chỉ để tạo lại bản ghi.

### BE-NC-4, 5 · Mailtrap và màn quản trị

| Mã | Nguồn đối chiếu | Kiểm tra |
| --- | --- | --- |
| H01-01, 02 | Minh Huy, ID lần cấp mã xác minh và đặt lại | Thử từng liên kết một lần trong hộp thử, kiểm tra hết hạn và cấp lại. Hai thư hiện vẫn gửi trực tiếp |
| H01-03, 08 | Quốc, thông báo thu thành công và hoàn thành công | Đúng chủ đơn, số tiền VND và loại thư. Phát lại cùng thông báo chỉ nhận một thư |
| H01-04 đến 07 | Công Huy, lịch sử xác nhận, đang giao, đã giao và hủy | Một đơn đi đến đã giao và một đơn khác bị hủy. Mỗi thay đổi hợp lệ có một thư đúng trạng thái |
| H01-09, A14 | Bảng lịch sử và trang quản trị email | Lọc theo loại và kết quả, không trùng lượt, khách không đọc được nhật ký, nội dung nhạy cảm được che |

Chạy các ca mô phỏng trước. Khi ghép SMTP, kiểm tra `MAIL_MAILER=smtp` và máy chủ thực sự là hộp thử Mailtrap của nhóm trong cấu hình riêng. [Lệnh test SMTP](../../api/app/Console/Commands/TestMailtrap.php) chỉ kiểm kết nối. Mailer `log` hoặc lệnh trả thành công chưa chứng minh hộp thư đã nhận. Ghi ảnh đã che thông tin, loại thư, mã thử, giờ nhận và số thư quan sát cho từng dòng H01. Tách kết quả gửi trực tiếp khỏi kết quả qua worker.

[Phân công sau PR #18](../04-phan-cong.md#kiem-tra-lai) · [Lệnh kiểm tra và cách ghi bằng chứng](../04-phan-cong.md#chay-lai). Ghi kết quả mới vào nhật ký BE cuối phiếu. Các mốc cũ dùng để đối chiếu.

## Kết quả kiểm tra chung ngày 25/12/2026

[FE `7954182`](https://github.com/ThoKhang/CNM/commit/7954182a56bd5edeb4b97c36b7d2a4c8838088a1) · [BE `7dcdc53`](https://github.com/ThoKhang/CNM-be/commit/7dcdc53fb4e7caf81be3614a5fa9990a85d3c072) · [Việc của tôi ở cả hai repo](../11-cong-viec-tung-thanh-vien.md#nc)

### Phần đã làm và kết quả kiểm thử

`483a3c2` bổ sung [dịch vụ địa chỉ](../../api/app/Services/DiaChiService.php), kiểm tra chủ sở hữu, đặt mặc định trong giao dịch và lệnh `mail:test-smtp`. Trên DB riêng, khách chưa đăng nhập nhận 401, A tạo địa chỉ đầu tiên nhận 201 và đọc lại được, B đọc địa chỉ của A nhận 404. `DiaChiNguoiDungTest` đạt 2/2.

### Lỗi và giới hạn hiện tại

[DiaChiTest::createUser](../../api/tests/Feature/DiaChiTest.php#L70) tạo người dùng thiếu `ten_dang_nhap`. Trên bản chung, **1/7 đạt, 6 lỗi MySQL 1364** trước khi kiểm tra nghiệp vụ. Có thêm lỗi quyền độc lập với dữ liệu thử. Dùng token cấp trước khi khóa vẫn đọc được địa chỉ (200). Lệnh gửi thư có thể dùng mailer `log`, chưa có bằng chứng SMTP từ hộp thư thử.

### Việc còn lại theo thứ tự ưu tiên

1. Thêm tên đăng nhập hợp lệ, duy nhất cho từng người dùng thử. Chạy `php vendor/bin/phpunit --filter DiaChi` trên DB kiểm thử, cần đạt 9/9 bài hiện có. Giữ ràng buộc của migration tài khoản.
2. Phối hợp Minh Huy chặn phiên và token cũ sau khi khóa. Chạy lại T1 với hai kết nối cùng đổi mặc định, kiểm đúng một địa chỉ mặc định. Thử sửa vai trò qua API hồ sơ khi hoàn thành `BE-NC-2`.
3. Hoàn thiện hồ sơ, ảnh, đánh giá sau giao và API nhật ký. Ghép `guiMotLan` với cơ chế thử lại của Minh Huy, nhận sự kiện từ Công Huy và Quốc. T2–T4 cần dữ liệu đúng chủ và bằng chứng thư đến Mailtrap. Giao FAQ cho Khang.

Các đường dẫn API nghiệp vụ dùng tiền tố `/api/v1`. Xem [cách kiểm tra trên MySQL riêng](../04-phan-cong.md#kiem-tra-lai).

</details>

## Kết quả chịu trách nhiệm tại CNM-be

API hồ sơ, sổ địa chỉ, đánh giá, tám mẫu thư và ghi log từng lần. Cung cấp tác vụ gửi một lần cho cơ chế thử lại của MH. Biên tập PDF.

**Điều kiện nghiệm thu chung** — Địa chỉ mặc định duy nhất, chỉ chủ dòng đã giao được đánh giá. Đối chiếu đủ tám mẫu trong Mailtrap.

### Nhánh và commit của Trương Ngọc Châu trên CNM-be

Dùng `featurebe/ngocchau-<chucnang>`. Giữ phần `featurebe/ngocchau-` khi đổi việc. Viết liền tên chức năng bằng chữ thường không dấu, ví dụ `hoso`, `danhgia`, `email`.

Mỗi commit bắt đầu bằng đúng tên nhánh, theo sau là `: ` và nội dung đã làm. Ghi mã yêu cầu ở phần báo cáo và mô tả PR. [Xem quy ước Git](../09-quy-uoc-git.md).

Xem trước mẫu tại gốc repo bằng lệnh sau.

```powershell
node tools/nhom-git.mjs mau ngocchau guimail "Ghép bộ gửi một lượt và ghi lịch sử email"
```

## Đầu vào và người cần phối hợp

MH giao giao diện xác thực và loại mã. CH giao đơn, dòng và sự kiện trạng thái. DQ giao thu và hoàn. Giao dữ liệu nhận xét cho DH. Thống nhất khóa sự kiện trước khi viết job.

<a id="pham-vi"></a>

## Việc phải giao tại BE

Ngày cạnh mã là lịch gốc. Phần in đậm ghi [tiến độ ngày 01/01/2027](#hien-tai). Ô đánh dấu dành cho thành viên tự xác nhận sau khi có minh chứng.

- [ ] **BE-NC-1 · 20–23/12** — **Đã có CRUD địa chỉ và kiểm tạo địa chỉ tại checkout.** Ánh xạ dia_chi_nguoi_dung, kiểm khóa duy nhất cho địa chỉ mặc định, policy theo chủ, đổi mặc định trong transaction. Phối hợp Minh Huy kiểm đường dẫn qua hộp thử. Địa chỉ trả ID dùng được ngay khi checkout.
- [ ] **BE-NC-2 · 24–26/12** — **Đã xác nhận xóa số rồi đổi tên, hồ sơ admin lưu được.** Giữ kiểm soát trường và quyền, thêm ca xóa số rồi chỉ sửa tên, kiểm tệp và quyền admin. Đối chiếu lịch sử gửi xác thực, đặt lại mật khẩu cùng MH, bảo vệ dữ liệu trong queue và log. [Hướng dẫn](#sau-merge-2912).
- [ ] **BE-NC-3 · 27–29/12** — **Gửi thành công 201, gửi lại 422. Cần trả thời gian có múi giờ.** Ánh xạ danh_gia và kiểm FK đến chi_tiet_don_hang. Nối đúng chủ, sản phẩm và trạng thái da_giao. API trung bình, lọc và lịch sử. API nhật ký thư chỉ admin, ghi loại, kết quả và lỗi an toàn.
- [ ] **BE-NC-4 · 30/12** — **Đã có quản trị đánh giá, cần sửa lọc ngày Việt Nam.** Kiểm 1–5 sao và unique theo dòng, lọc admin. Chốt sự kiện thư với CH, DQ, dùng mã sự kiện của MH, ghi nhận lỗi tạm thời hoặc mất phản hồi SMTP để MH kiểm soát retry.
- [ ] **BE-NC-5 · 31/12–02/01** — **Worker ghi thư hủy vào log. Chưa xác nhận 8 loại thư tới hộp nhận.** Kiểm đủ xác thực, reset, trả tiền, xác nhận đơn, đang giao, đã giao, hủy, hoàn. Đối chiếu nguồn phát, job, log và hộp thư. Kiểm chương DB trong PDF theo migration thật.
- [ ] **BE-NC-6 · 25–29/12** — **Tái hiện lọc nhầm ngày tại API nhật ký. Cần sửa cả thời điểm từng lần gửi.** Dùng lại `SmtpMailEventSender` đã ghép. Kiểm tra mỗi lượt có một kết quả và bộ điều phối nhận đúng loại lỗi để quyết định thử lại. Không tạo thêm vòng thử lại riêng. Đối chiếu log với Mailtrap và cung cấp FAQ đã kiểm cho TK.

## Trách nhiệm đối chiếu với Word

Các mã dưới đây là trách nhiệm tổng thể của Trương Ngọc Châu qua cả hai repo. Ghi quy tắc dữ liệu và quyền. Với chức năng thuần hiển thị, dẫn PR giao diện và ghi lý do không cần API mới.

| Nhóm | Dòng nhận chính | Hạn kiểm chung |
| --- | --- | --- |
| K02 · Quản lý tài khoản cá nhân | K02-01, K02-02, K02-03 | 26/12 |
| K03 · Quản lý địa chỉ giao hàng | Toàn bộ 5 dòng | 23/12 |
| K06 · Chi tiết sản phẩm | K06-12 | 28/12 |
| K08 · Đặt hàng (Checkout) | K08-03 | 26/12 |
| K11 · Đánh giá sản phẩm | Toàn bộ 6 dòng | 30/12 |
| A01 · Xác thực quản trị viên | A01-04 | 24/12 |
| A12 · Quản lý đánh giá | Toàn bộ 6 dòng | 30/12 |
| A14 · Quản lý email | Toàn bộ 5 dòng | 29/12 |
| H01 · Gửi email qua Mailtrap | H01-01, H01-02, H01-03, H01-04, H01-05, H01-06, H01-07, H01-08, H01-09 | 02/01 |

<a id="tu-kiem"></a>

## Tình huống phải tự kiểm

- [ ] **BE-NC-2 · Hồi quy hồ sơ** — Sau khi xóa số, PATCH chỉ có tên vẫn giữ số là `null`. Ảnh cũ chỉ mất sau khi thay thành công. Ghi riêng kết quả API của khách, quản trị và kết quả form FE.

- [ ] **BE-NC-T1** — Đổi mặc định đồng thời không tạo hai địa chỉ mặc định. User không cập nhật vai trò bằng form hồ sơ.
- [ ] **BE-NC-T2** — Không thể đánh giá dòng người khác, chưa giao hoặc đánh giá lại. Trung bình tính đúng.
- [ ] **BE-NC-T3** — Sự kiện lặp không tạo thêm job gửi đã hoàn tất. SMTP lỗi có lịch sử và dừng retry đúng mức.

- [ ] **BE-NC-T4** — Dùng một sự kiện có hai lần thử, đối chiếu số bản ghi với MH và kiểm tra thư thực nhận trong hộp Sandbox.

**Bằng chứng cần có** — Bảng tám mẫu email với mã sự kiện, thời điểm và kết quả đã che dữ liệu. Kết quả test quyền địa chỉ, đánh giá, log, mail lỗi và lần thử lại.

**Phần đưa vào báo cáo chung** — Viết phần hồ sơ, đánh giá và email. Biên tập mục lục, thống nhất hình minh họa, kiểm ERD, phiên bản, liên kết và xuất PDF đã kiểm tra cùng TK. Tổng hợp bản đầu từ cả nhóm ngày 31/12, bổ sung kết quả thực trước 05/01. Phần viết chung giữa hai phiếu chỉ cần gửi một lần.

<a id="bao-cao"></a>

## Báo cáo cá nhân bắt buộc sau mỗi lần hoàn thành

**Kết quả hiện tại** · [Kiểm tra chung ngày 01/01/2027](#hien-tai). Các dòng kiểm tra chung do người rà soát ghi. Thành viên bổ sung kết quả tự kiểm và người duyệt xác nhận riêng.

Đã khôi phục hai dòng tự báo cáo và kiểm thử của Châu từ [f3b3909](https://github.com/ThoKhang/CNM-be/commit/f3b39095ef02717ead0cb29c46a29ceeb1fa30e1). Các ghi chú chờ PR hoặc chờ kiểm tra ở hai dòng đó thuộc thời điểm trước merge. Phần ký xác nhận cuối phiếu dành cho thành viên và người duyệt.

Cập nhật ngay trong PR của repo này. Ghi mã việc ở trên và mã dòng Word tương ứng. Mỗi lần giao thêm một dòng mới, giữ lại lịch sử cũ. Nếu bị chặn, ghi việc đang chờ, người hỗ trợ và thời điểm kiểm tra lại. Không đưa khóa dịch vụ, dữ liệu riêng hay thông tin thẻ vào minh chứng.

| Ngày và giờ | Mã việc và yêu cầu | Đã làm gì, tệp thay đổi | PR hoặc SHA BE | Phiên bản FE đã ghép | Kết quả, bằng chứng | Còn vướng và hạn |
| --- | --- | --- | --- | --- | --- | --- |
| 01/01/2027 (UTC+7) | Kiểm tra chung · BE-NC · K11-06, A12-06, A14-01 | [Rà soát sau merge](#hien-tai) | `7abc19e` | `e0b9385` | Cả hai API lọc sai ngày. Thư hủy được ghi vào log. | Sửa mốc UTC và xác nhận H01-01 đến H01-08. |
| 31/12/2026 (UTC+7) | Kiểm tra chung · BE-NC | [Sau khi ghép PR #38](#kiem-tra-3112) | `a6e655f` | `91af4a5` | Đã che thông tin đánh giá, API lịch sử 200, job da_huy ghi một lần qua log. | Chuyển lọc ngày sang giờ Việt Nam và kiểm đủ tám loại thư. |
| 30/12/2026 (UTC+7) | Kiểm tra chung · BE-NC · K02, K11, A01, A12, H01, A14 | [Đối chiếu sau merge](#kiem-tra-3012) | `4dd5d5a` | `77d0f7e` | ReviewTest đạt 3/3. GET công khai vẫn trả mã nội bộ. Có sự kiện hủy chờ xử lý. | Tách dữ liệu theo người xem, thêm kiểm thử và API lịch sử thư. |
| 20/12/2026 | `FE-NC-1` · `K03-01..05`, `K08-03` | Hoàn thiện `web/src` (`demo.ts`, `addressModel.ts`, `addressApi.ts`, `AddressBook.tsx`, `Account.tsx`, `Shopping.tsx`, `account.css`, `tests/addresses.test.mjs`): đủ thêm, sửa, xóa, đặt mặc định, chọn địa chỉ mới ngay khi checkout, bỏ ô nhập quận/huyện trên UI theo bộ máy 2 cấp (truyền `quan_huyen: null` theo hợp đồng API), hiển thị lỗi từng trường (validation + `422`), trạng thái chưa có địa chỉ ở cả trang địa chỉ và checkout, đồng bộ địa chỉ mặc định khi mở lại checkout (`FE-NC-T1`), fallback xem trước khi nhận `401`/offline. | Chưa commit (đang nằm trong `CNM-be/web` trên `featurebe/ngocchau-diachi`) | Đã nối API `/api/v1/me/addresses*` (fallback xem trước khi `401`) | Trong container `node:24-alpine`: `oxlint` **0 cảnh báo, 0 lỗi**; `node --test` **11/11 đạt** (gồm 4 test `FE-NC-1`/`FE-NC-T1`); `tsc -b && vite build` **thành công**. | Chưa tách/đồng bộ sang repo `CNM` nhánh `featurefe/ngocchau-diachi` và chưa test E2E cùng phiên đăng nhập MH thật. |
| 20/12/2026 | `BE-NC-1` · `K03-01..05`, `K08-03` | Nhánh `featurebe/ngocchau-diachi`: thêm model `DiaChiNguoiDung`, quan hệ `User::diaChis()`, `DiaChiNguoiDungPolicy` (đăng ký trong `AppServiceProvider`), `StoreDiaChiRequest`, `UpdateDiaChiRequest`, `DiaChiNguoiDungResource`, `DiaChiService` (transaction + `lockForUpdate()` trên dòng `nguoi_dung`, bỏ mặc định cũ trước khi bật mới), `DiaChiController`, 6 route `/api/v1/me/addresses*` bảo vệ bởi `auth:sanctum`, lệnh `mail:test-smtp`, test `DiaChiNguoiDungTest` và `DiaChiTest`. | Chưa commit (working tree `featurebe/ngocchau-diachi`) | Đã ghép `FE-NC-1` cục bộ | Docker `db` (MySQL 8.4) + `api` đều **healthy** (`GET /api/v1/health` = 200, `GET /api/v1/me/addresses` chưa đăng nhập = 401). PHPUnit SQLite: **13/13 đạt (84 assertions)**. `DiaChiTest` trên **MySQL 8.4 thật (`shop_xe_dap`)**: **7/7 đạt (46 assertions)**, rollback sạch (0 dòng còn lại). Laravel Pint: **passed**. | Còn cần thử **SMTP Mailtrap** (hạn 22/12) và test cạnh tranh 2 phiên đồng thời + ghép phiên đăng nhập MH thật (hạn 23/12). |
| 25/12/2026 · **Kiểm tra chung** | BE-NC-1 · K03, H04 | Đối chiếu `483a3c2`, policy và dữ liệu thử | `7dcdc53` | `7954182` | 3/9 bài địa chỉ đạt. 6 lỗi 1364. Token cũ vẫn đọc được địa chỉ | Sửa createUser và phối hợp MH chặn tài khoản khóa |
| 27/12/2026 · **Kiểm tra chung sau 6 PR** | BE-NC-1 đến BE-NC-6 · K03, K11, A14, H01-01 đến H01-09 | [Đối chiếu địa chỉ và thử worker trên DB cách ly](#sau-6-pr) | `d6ff801` | `c274890` | 6 API địa chỉ đã có. Worker thiếu lớp gửi, sự kiện vẫn chờ. | Đăng ký bộ gửi, ghép nhật ký và kiểm chứng 8 loại thư. |
| 28/12/2026 · [Tổng hợp từ mã và kiểm thử](#moc-2812) | BE-NC-1 · K03, K08-03 | Đối chiếu phần địa chỉ đã ghép sau báo cáo cũ. Tạo địa chỉ và sử dụng trong báo giá thử. | [#5](https://github.com/ThoKhang/CNM-be/pull/5) · `367fa8c` | FE `cdebafb` + sửa cục bộ | [DiaChiTest](../../api/tests/Feature/DiaChiTest.php) 7/7 và 2/2 ca model. API tạo và đọc được địa chỉ. | 29/12 cùng Công Huy kiểm trên FE. |
| 28/12/2026 · [Tổng hợp từ mã và kiểm thử](#moc-2812) | BE-NC-5, 6 · H01-01 đến H01-09 | Khoanh vùng điểm dừng trước khi gửi. Xác nhận lớp cần kết nối và trách nhiệm bàn giao. | `7fc40ba` | FE `cdebafb` + sửa cục bộ | [Hợp đồng gửi](../../api/app/Contracts/MailEventSender.php) chưa có binding. Chưa xác nhận thư đã gửi. | Ưu tiên bộ gửi và lịch sử ngày 29/12, đủ tám loại trước 02/01. |
| 29/12/2026 · **Kiểm tra chung** | BE-NC-1 đến BE-NC-6 · rà soát | [DiaChiController.php](../../api/app/Http/Controllers/DiaChiController.php) · Địa chỉ đã dùng trong đơn. Còn API hồ sơ, đánh giá và tra cứu từng lần gửi thư. | [fe99596](https://github.com/ThoKhang/CNM-be/commit/fe9959600ddc2d364440930539d4f5fe98069aac) | [e2af8a5](https://github.com/ThoKhang/CNM/commit/e2af8a54a985834b8c74ed9f3afad81cc92cdab7) | [Kết quả kiểm tra](#kiem-tra-3112) · Pint đạt 268 tệp. PHPUnit đạt 644/644 test với 7.224 lần xác nhận trên MySQL tạm. | Bàn giao hợp đồng hồ sơ, đánh giá và nhật ký, đối chiếu tám loại thư. 31/12 · bản thảo, 02/01 · thư |
| 29/12/2026 | `BE-NC-2` · `K02-01..03`, `A01-04` | Nhánh `featurebe/ngocchau-hoso`: thêm `ProfileController`, `UpdateProfileRequest`, `UploadAvatarRequest`, route `PATCH /api/v1/me`, `POST /api/v1/me/avatar`, `GET /api/v1/avatars/{name}` và `ProfileTest`. Allowlist `ho_ten`, `so_dien_thoai`, chặn `vai_tro` và các trường nhạy cảm; validate ảnh `jpg/jpeg/png/webp` ≤ 2MB, xóa ảnh cũ khi thay thế. | `8455186` (`featurebe/ngocchau-hoso`) | `featurefe/ngocchau-hoso` | Trong `compose.cart-test.yaml` (MySQL 8.4 `shop_xe_dap_test`): `ProfileTest` **4/4 đạt (55 assertions)**; Laravel Pint **5/5 tệp đạt**. | Chờ tạo và duyệt PR vào `develop`. |
| 29/12/2026 · **Sau merge** | BE-NC-2 · K02, A01-04 | Đã ghép ba route hồ sơ và ảnh. Kiểm thử Chrome với MySQL riêng, kiểm lại ảnh trên hai image. | [#38](https://github.com/ThoKhang/CNM-be/pull/38) · `6ad0e00`, kiểm ở `668fa96` | [#29](https://github.com/ThoKhang/CNM/pull/29) · `9e91b50` | ProfileTest 4/4, toàn BE 653/653 và Pint 273 tệp trên image có GD. | [Phối hợp FE, làm đánh giá và nhật ký](#sau-merge-2912). |
| 29/12/2026 · **Rà soát sau BE #44** | BE-NC-1 đến BE-NC-6 | Đã có hồ sơ và địa chỉ. Còn API đánh giá, lịch sử thư quản trị và đối chiếu tám loại thư. | [96a3c46](https://github.com/ThoKhang/CNM-be/commit/96a3c46) | [2c1e769](https://github.com/ThoKhang/CNM/commit/2c1e769) | 76/76 ca của các lớp kiểm thử bên dưới đạt trên MySQL thử. [Chi tiết và cách kiểm](#hien-tai) | Châu phụ trách đánh giá và kết quả gửi thư thực tế, gồm thư thu và hoàn. Minh Huy hỗ trợ Mailtrap, Quốc xử lý Stripe, Công Huy cung cấp sự kiện đơn. |
| 29/12/2026 | `BE-NC-3, 4` · `K06-12`, `K11`, `A12` | Nhánh `featurebe/ngocchau-danhgia`: thêm model `DanhGia`, `StoreReviewRequest`, `ReviewController` (`GET /products/{slug}/reviews`, `POST /reviews`, `GET /me/reviews`, `GET /admin/reviews`, `GET /admin/reviews/{id}`), transaction kiểm chủ đơn, trạng thái `da_giao`, sao `1..5`, bắt `UniqueConstraintViolationException` và viết `ReviewTest`. | Nhánh `featurebe/ngocchau-danhgia` | `featurefe/ngocchau-danhgia` | Trong `compose.cart-test.yaml` (MySQL 8.4 `shop_xe_dap_test`): `ReviewTest` **3/3 đạt (37 assertions)**; Laravel Pint **5/5 tệp đạt**. | Tạo và duyệt PR vào `develop`. |
| 30/12/2026 | `BE-NC-3, 4` · `K06-12`, `K11`, `A12` | Nhánh `featurebe/ngocchau-danhgia`: tách `formatPublicRow`, `formatOwnerRow`, `formatAdminRow` trong `ReviewController`; ẩn `ma_don_hang`, `ma_hien_thi_don_hang`, `ma_chi_tiet_don_hang`, `ma_nguoi_dung` và rút gọn tên hiển thị trên `/products/{slug}/reviews`; trả 404 với sản phẩm ngừng bán; bổ sung `ReviewTest`. | Nhánh `featurebe/ngocchau-danhgia` (`443b481`) | `featurefe/ngocchau-danhgia` | Chưa chạy lại `ReviewTest`/Pint (Docker Desktop đang tắt). | Bật Docker chạy `ReviewTest` + Pint và tạo PR. |
| 30/12/2026 | `BE-NC-4, 6` · `A14-01..05`, `H01-09` | Nhánh `featurebe/ngocchau-lichsumail`: thêm `Admin\MailLogController` (`GET /api/v1/admin/mail-logs`, `GET /api/v1/admin/mail-logs/{id}`), lọc theo `ma_su_kien`, `loai_mau_mail`, `trang_thai_gui`, `trang_thai_su_kien`, `ma_don_hang`, `tu_ngay`, `den_ngay`; `leftJoin` `su_kien_gui_mail` giữ bản ghi cũ; che email và lọc token/liên kết trong `thong_bao_loi`; viết `AdminMailLogTest`. | Nhánh `featurebe/ngocchau-lichsumail` (`f9a5b88`) | Chờ nối `MailLog` trên FE | Chưa chạy `AdminMailLogTest`/Pint (Docker Desktop đang tắt). | Bật Docker chạy `AdminMailLogTest` + Pint và tạo PR. |
| 30/12/2026 | `BE-NC-2` · `K02-02`, `A01-04` | Nhánh `featurebe/ngocchau-hoso`: bổ sung vào `ProfileTest` ca xóa số (`null`) rồi đổi `ho_ten` vẫn giữ `so_dien_thoai = null` khi đọc `/me` cho cả `user` và `admin`, cùng ca chặn `admin` sửa `vai_tro` qua `/me`. | Nhánh `featurebe/ngocchau-hoso` (`f4bc396`) | Đã ghép `FE #29` | Chưa chạy lại `ProfileTest`/Pint (Docker Desktop đang tắt). | Bật Docker chạy `ProfileTest` + Pint và tạo PR. |

### Nhật ký kiểm thử trên BE

Ghi rõ API, vai trò, DB và trạng thái ban đầu. Chạy lại với dữ liệu thật trong môi trường thử nghiệm sau khi ghép hai repo. Ghi “mô phỏng” nếu còn dùng mock.

| Mã test và ngày | Điều kiện và thao tác hoặc lệnh | Mong đợi | Thực tế | Đạt, lỗi hoặc chưa chạy | Link bằng chứng |
| --- | --- | --- | --- | --- | --- |
| A12-06, A14-01 · 01/01/2027 | Lọc từng ngày 31/12 và 01/01 cho dữ liệu sau nửa đêm | Mỗi API có 0 rồi 1 bản ghi | Mỗi API có 1 rồi 0 | Lỗi lọc ngày | [Kiểm tra chung](#hien-tai) |
| A12-06 và A14-01 · 31/12/2026 | Lọc thư và đánh giá tạo lúc 01:32–01:33 ngày 31/12 | Ngày 31 có một bản ghi mỗi loại | Ngày 31 trả 0, ngày 30 trả 1 ở cả hai API | Lỗi bộ lọc | [Kết quả chung](#kiem-tra-3112) |
| BE-NC-T1 · 20/12/2026 | Chạy `DiaChiTest` trên MySQL 8.4 `shop_xe_dap` (`lockForUpdate` khi đổi mặc định + chèn trùng `la_dia_chi_mac_dinh = 1`) | Chỉ tối đa 1 địa chỉ mặc định mỗi người dùng; ràng buộc `UNIQUE(ma_nguoi_dung_mac_dinh)` chặn chèn trùng | `DiaChiTest` đạt 7/7 (46 assertions), rollback sạch. Chưa test 2 phiên song song và chưa có `BE-NC-2` (chặn sửa vai trò hồ sơ) | Đạt một phần (chạy xong phần địa chỉ; chờ `BE-NC-2` & test 2 phiên) | [DiaChiTest.php](../../api/tests/Feature/DiaChiTest.php) |
| BE-NC-T2 | — | — | — | Chưa chạy | — |
| BE-NC-T3 | — | — | — | Chưa chạy | — |
| BE-NC-T4 | — | — | — | Chưa chạy | — |
| BE-NC-1 · kiểm tra lại · 25/12/2026 | Đối chiếu `DiaChiTest` trên MySQL đã có cột tên đăng nhập | Tạo đủ người dùng để thử địa chỉ | Thiếu ten_dang_nhap khi lưu người dùng | 6 lỗi dữ liệu thử | [Hàm tạo người dùng](../../api/tests/Feature/DiaChiTest.php#L70) |
| BE-NC-6 · sau 6 PR · 27/12/2026 | Mailer array, một sự kiện thử và worker --once | Laravel khởi tạo được bộ gửi và ghi nhận lượt | BindingResolutionException trước claim, 1 failed_jobs | Đã tái hiện | [Tác vụ gửi](../../api/app/Jobs/SendMailEvent.php#L21) |
| BE-NC-T3 · kiểm tra tích hợp · 28/12/2026 | Tạo sự kiện thử, gọi worker, khôi phục rồi gọi lại | Nhận lượt và ghi kết quả | Laravel báo `Target [App\Contracts\MailEventSender] is not instantiable`. Số lượt vẫn 0 | Lỗi trước bước SMTP | [Điểm gọi](../../api/app/Jobs/SendMailEvent.php#L21) |
| Địa chỉ · 29/12 | Tạo và đọc lại địa chỉ của khách | Có ID dùng cho đơn | 201 và 200, đơn tạo được | **Đạt** | [DiaChiController.php](../../api/app/Http/Controllers/DiaChiController.php) · [Mốc kiểm tra](#hien-tai) |
| Dữ liệu thư · 29/12 | Đối chiếu lần gửi SMTP cục bộ | Một lịch sử ứng với một lượt | Một sự kiện thành công, một lần thử, một lịch sử | **Đạt cục bộ** | [MailEventDispatcher.php](../../api/app/Services/MailEventDispatcher.php) · [Mốc kiểm tra](#hien-tai) |
| Tám thư · 29/12 | Kiểm tra từng nghiệp vụ trên Mailtrap | Đủ nội dung và đúng số lượt | Chưa có bộ chứng cứ tám loại | **Chưa xác nhận** | [SmtpMailEventSender.php](../../api/app/Services/SmtpMailEventSender.php) · [Mốc kiểm tra](#hien-tai) |
| BE-NC-T1 · phần hồ sơ · 29/12/2026 | Chạy `php artisan test --filter ProfileTest` trên MySQL 8.4 (`compose.cart-test.yaml`) | Allowlist `ho_ten`/`so_dien_thoai`, chặn sửa `vai_tro`/`email`/`mat_khau`, validate & thay thế ảnh đại diện | `ProfileTest` **4/4 đạt (55 assertions)**; Laravel Pint **5/5 tệp đạt** | Đạt | [ProfileTest.php](../../api/tests/Feature/ProfileTest.php) |
| BE-NC-T1 · Sau merge 29/12 | PATCH tên và số, xóa số, GET rồi sửa riêng tên từ giao diện | Số đã xóa tiếp tục trống | GET trả `null` sau xóa. Lần sau FE gửi lại số cũ. | API xóa đạt, FE còn lỗi | [Request](../../api/app/Http/Requests/UpdateProfileRequest.php) |
| BE-NC-2 · Sau merge 29/12 | Tải PNG rồi WebP, thử sai loại và quá 2 MB | Chỉ ảnh mới hợp lệ được giữ | 200, ảnh cũ 404, hai tệp lỗi 422. | Đạt | [Controller](../../api/app/Http/Controllers/ProfileController.php) |
| BE-NC-2 · Sau merge 29/12 | So cùng PNG trên hai image riêng | Avatar 200, ảnh sản phẩm 201 | Image cũ 200 và 500. Image có GD 200 và 201. Hai lớp test đạt 13/13 trên image có GD. | Cần dựng lại image phát triển | [Dockerfile](../../Dockerfile#L8) |
| BE-NC-T2 · 29/12/2026 | Chạy `ReviewTest` trên MySQL 8.4 (`compose.cart-test.yaml`): sai chủ (403), chưa giao (422), sao 0/6 (422), 2 dòng cùng sản phẩm (1 & 5 sao → TB 3), trùng dòng (422), quyền admin (403/200) | Tất cả ca `ReviewTest` đạt và Pint sạch | `ReviewTest` **3/3 đạt (37 assertions)**; Laravel Pint **5/5 tệp đạt** | Đạt | [ReviewTest.php](../../api/tests/Feature/ReviewTest.php) |
| BE-NC-T2 · bổ sung 30/12/2026 | Bổ sung kiểm tra `GET /products/{slug}/reviews` không trả `ma_don_hang`, `ma_hien_thi_don_hang`, `ma_chi_tiet_don_hang`, `ma_nguoi_dung`, rút gọn tên và trả 404 khi sản phẩm ẩn | Không lộ mã nội bộ/họ tên đầy đủ, sản phẩm ẩn trả 404 | Đã cập nhật `ReviewController.php` và `ReviewTest.php`; chưa chạy lại do Docker Desktop đang tắt | Chưa chạy | [ReviewTest.php](../../api/tests/Feature/ReviewTest.php) |
| BE-NC-T3, T4 · 30/12/2026 | Viết `AdminMailLogTest` kiểm tra guest (401), khách (403), lọc sự kiện/trạng thái, `cac_lan_thu` nhiều lượt, giữ bản ghi cũ và che email/token | Tất cả ca `AdminMailLogTest` đạt và Pint sạch | Đã hoàn thiện mã và bộ test; chưa chạy thực thi do Docker Desktop đang tắt | Chưa chạy | [AdminMailLogTest.php](../../api/tests/Feature/AdminMailLogTest.php) |
| BE-NC-T1 · bổ sung 30/12/2026 | Thêm ca `ProfileTest`: xóa số (`null`) → chỉ PATCH `ho_ten` → `GET /me` cho `user` và `admin`; chặn `admin` sửa `vai_tro` | `so_dien_thoai` vẫn là `null`, `vai_tro` giữ nguyên | Đã bổ sung test trong `ProfileTest.php`; chưa chạy lại do Docker Desktop đang tắt | Chưa chạy | [ProfileTest.php](../../api/tests/Feature/ProfileTest.php) |

### Chốt bàn giao

- [ ] Đã đính kèm kết quả test MySQL, quyền truy cập, ví dụ request/response và migration hoặc cấu hình cần thêm.
- [ ] Đã nêu cách chạy lại, lỗi còn tồn tại và phần ngoài phạm vi.
- [ ] Đã liên kết PR của cả hai repo và cập nhật dòng phụ trách trong bảng kiểm chung sau khi được duyệt.
- [ ] Đã gửi phần PDF, chuẩn bị demo và xác nhận không còn dữ liệu nhạy cảm trong bằng chứng.

| Người xác nhận | Ngày | Phiên bản đã kiểm | Nhận xét, yêu cầu sửa hoặc kết luận |
| --- | --- | --- | --- |
| Trương Ngọc Châu | — | — | Chưa tự xác nhận |
| Phạm Minh Huy | — | — | Chưa duyệt |
