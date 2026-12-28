# BE-NC · Trương Ngọc Châu

**API hồ sơ, địa chỉ, đánh giá, queue và Mailtrap**  
Backend · Laravel và MySQL · CNM-be · Nhóm 7ae · Giao việc dự kiến ngày 19/12/2026

[Mục lục repo](../README.md) · [Phiếu FE của Trương Ngọc Châu](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/truong-ngoc-chau.md) · [Phân công](../04-phan-cong.md) · [Bảng kiểm](../07-bang-kiem-yeu-cau.md) · [API](../08-hop-dong-api.md)

| Trường theo dõi | Ghi nhận |
| --- | --- |
| Trạng thái | **29/12** · Địa chỉ đã dùng trong đơn. Còn API hồ sơ, đánh giá và tra cứu từng lần gửi thư. |
| Người duyệt đề xuất | Phạm Minh Huy (MH) |
| Tên dùng trên nhánh | `ngocchau` |
| Nhánh BE mẫu | `featurebe/ngocchau-guimail` |
| Commit và tiêu đề PR mẫu | `featurebe/ngocchau-guimail: Ghép bộ gửi một lượt và ghi lịch sử email` |
| Giờ dự kiến | 17 giờ BE ở mức cơ sở, tổng hai repo 35–46 giờ |
| Phối hợp trong buổi tới | Dùng địa chỉ thật với Công Huy. Nhận mã sự kiện từ Minh Huy, Công Huy và Quốc để kiểm tra nhật ký cùng Khang. |
| Mốc cuối | Tự kiểm và cập nhật phiếu trước 05/01/2027, duyệt 06/01, chốt bản nộp 07/01 |

<a id="hien-tai"></a>

## Cập nhật ngày 29/12/2026

<a id="ra-soat-2912"></a>

[Việc được giao](#pham-vi) · [Ca tự kiểm](#tu-kiem) · [Báo cáo và kiểm thử](#bao-cao) · [Cách chạy lại](../04-phan-cong.md#chay-lai)

**Việc tiếp theo** · Bàn giao hợp đồng hồ sơ, đánh giá và nhật ký, đối chiếu tám loại thư. **Mốc phối hợp dự kiến** · 31/12 · bản thảo, 02/01 · thư.

| Phần rà soát | Kết quả |
| --- | --- |
| Đã thực hiện và kiểm tra | Đã có API địa chỉ. Phần gửi SMTP và điều phối của Minh Huy đã ghi được một sự kiện thành công cùng một dòng lịch sử trên DB thử. Có thể dùng làm dữ liệu đối chiếu cho quản trị. |
| Lỗi hoặc phần chưa đủ bằng chứng | Chưa đủ API để màn hình hồ sơ, đánh giá và nhật ký đọc ghi thật. Chưa chạy đủ tám loại thư trên Mailtrap. Cần phân biệt kết quả của mỗi lần gửi với trạng thái cuối của sự kiện. |
| Phiên bản kiểm tra | FE [e2af8a5](https://github.com/ThoKhang/CNM/commit/e2af8a54a985834b8c74ed9f3afad81cc92cdab7) · BE [fe99596](https://github.com/ThoKhang/CNM-be/commit/fe9959600ddc2d364440930539d4f5fe98069aac). Kiểm tra trên mã đã ghép từ trước, không có PR mới của thành viên ở repo này trong đợt 9 PR. |

### Hướng dẫn sửa và kiểm tra lại

[DiaChiController.php](../../api/app/Http/Controllers/DiaChiController.php) · [MailEventDispatcher.php](../../api/app/Services/MailEventDispatcher.php) · [SmtpMailEventSender.php](../../api/app/Services/SmtpMailEventSender.php) · [api.php](../../api/routes/api.php)

1. Thử hai địa chỉ của một chủ và một địa chỉ của khách khác. Sau đổi mặc định hoặc xóa, kiểm tra mỗi chủ còn địa chỉ thì có đúng một mặc định. Bổ sung `PATCH /me` theo danh sách trường cho phép và `POST /me/avatar` có kiểm tra tệp.
2. Gắn đánh giá với ID chi tiết đơn hàng. Kiểm tra chủ, trạng thái `da_giao` và sản phẩm từ dòng đơn. Ràng buộc duy nhất theo dòng. Thử 0, 1, 5, 6 sao và hai yêu cầu cùng lúc cho một dòng.
3. Theo hợp đồng, triển khai `POST /reviews`, `GET /me/reviews`, `GET /products/{slug}/reviews` cùng danh sách và chi tiết `/admin/reviews`. Kiểm tra trung bình và phân trang với hai dòng cùng sản phẩm.
4. Dùng lại kết quả gửi của Minh Huy. Tạo `GET /admin/mail-logs` và `GET /admin/mail-logs/{id}` đọc theo sự kiện và số lần thử. Phân quyền quản trị, lọc theo loại, trạng thái, mã đơn và chỉ trả trường được phép.
5. Lập bảng tám dòng trên Mailtrap gồm xác minh, đặt lại mật khẩu, đã thu tiền, xác nhận đơn, đang giao, đã giao, hủy và hoàn tiền. Đối chiếu hộp thư với từng nguồn phát. Tách nhánh hủy khỏi đơn đã giao và kiểm tra gửi lặp.

**Điều kiện bàn giao** · Hai dòng đơn hợp lệ có thể có hai đánh giá, mỗi dòng tối đa một. Chụp dữ liệu đã che của một lần lỗi rồi thành công. Mỗi loại thư cần có người phụ trách, chứng cứ nhận và kết quả gửi lặp.

**Kiểm tra chung ngày 29/12** · Pint đạt 268 tệp. PHPUnit đạt 644/644 test với 7.224 lần xác nhận trên MySQL tạm. Đường dẫn API nghiệp vụ dùng tiền tố `/api/v1`.

**Phạm vi [nhật ký](#bao-cao)** · Các ca tích hợp tài khoản, đơn, thư và chat ghi theo lượt sau 9 PR (`aa4b193` và `bc2e99c`). Lượt sau hai bản sửa kiểm tra lại trang chủ, bộ lọc, ảnh và bộ test tự động. Các bước còn thiếu ở trên là hướng dẫn cho lần chạy tiếp theo.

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

Các hướng dẫn trong phần này gắn với phiên bản cũ. Dùng [cập nhật ngày 29/12/2026](#hien-tai) để chọn việc tiếp theo.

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

Ngày cạnh từng mã là mốc kế hoạch gốc. Đọc [cập nhật 29/12](#hien-tai) để biết thứ tự xử lý. Dấu tự kiểm do thành viên xác nhận sau khi có đủ minh chứng.

- [ ] **BE-NC-1 · 20–23/12** — **Địa chỉ tạo và đọc được, cần thử đổi mặc định đồng thời.** Ánh xạ dia_chi_nguoi_dung, kiểm khóa duy nhất cho địa chỉ mặc định, policy theo chủ, đổi mặc định trong transaction. Thử SMTP Mailtrap trước 22/12. Địa chỉ trả ID dùng được ngay khi checkout.
- [ ] **BE-NC-2 · 24–26/12** — **Thiếu cập nhật hồ sơ và avatar hoàn chỉnh.** Cập nhật hồ sơ allowlist, cấm sửa vai trò. Xác thực ảnh, lưu an toàn. Mở rộng lich_su_gui_mail chống gửi lặp, tạo mẫu xác thực, reset với MH. Bảo vệ bí mật trong payload queue và log.
- [ ] **BE-NC-3 · 27–29/12** — **Chưa ghép đánh giá với dòng đã giao.** Ánh xạ danh_gia và kiểm FK đến chi_tiet_don_hang. Nối đúng chủ, sản phẩm và trạng thái da_giao. API trung bình, lọc và lịch sử. API nhật ký thư chỉ admin, ghi loại, kết quả và lỗi an toàn.
- [ ] **BE-NC-4 · 30/12** — **Thiếu kiểm tra sao và danh sách quản trị.** Kiểm 1–5 sao và unique theo dòng, lọc admin. Chốt sự kiện thư với CH, DQ, dùng mã sự kiện của MH, ghi nhận lỗi tạm thời hoặc mất phản hồi SMTP để MH kiểm soát retry.
- [ ] **BE-NC-5 · 31/12–02/01** — **Đã có thư thử cục bộ, còn tám loại trên Mailtrap.** Kiểm đủ xác thực, reset, trả tiền, xác nhận đơn, đang giao, đã giao, hủy, hoàn. Đối chiếu nguồn phát, job, log và hộp thư. Kiểm chương DB trong PDF theo migration thật.
- [ ] **BE-NC-6 · 25–29/12** — **Đã có lớp gửi thư của Minh Huy, còn tra cứu và đối soát lịch sử.** Dùng lại `SmtpMailEventSender` đã ghép. Kiểm tra mỗi lượt có một kết quả và bộ điều phối nhận đúng loại lỗi để quyết định thử lại. Không tạo thêm vòng thử lại riêng. Đối chiếu log với Mailtrap và cung cấp FAQ đã kiểm cho TK.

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

- [ ] **BE-NC-T1** — Đổi mặc định đồng thời không tạo hai địa chỉ mặc định. User không cập nhật vai trò bằng form hồ sơ.
- [ ] **BE-NC-T2** — Không thể đánh giá dòng người khác, chưa giao hoặc đánh giá lại. Trung bình tính đúng.
- [ ] **BE-NC-T3** — Sự kiện lặp không tạo thêm job gửi đã hoàn tất. SMTP lỗi có lịch sử và dừng retry đúng mức.

- [ ] **BE-NC-T4** — Dùng một sự kiện có hai lần thử, đối chiếu số bản ghi với MH và kiểm tra thư thực nhận trong hộp Sandbox.

**Bằng chứng cần có** — Bảng tám mẫu email với mã sự kiện, thời điểm và kết quả đã che dữ liệu. Kết quả test quyền địa chỉ, đánh giá, log, mail lỗi và lần thử lại.

**Phần đưa vào báo cáo chung** — Viết phần hồ sơ, đánh giá và email. Biên tập mục lục, thống nhất hình minh họa, kiểm ERD, phiên bản, liên kết và xuất PDF đã kiểm tra cùng TK. Tổng hợp bản đầu từ cả nhóm ngày 31/12, bổ sung kết quả thực trước 05/01. Phần viết chung giữa hai phiếu chỉ cần gửi một lần.

<a id="bao-cao"></a>

## Báo cáo cá nhân bắt buộc sau mỗi lần hoàn thành

**Đọc báo cáo ngày 29/12.** Xem [kết quả và hướng dẫn hiện tại](#hien-tai). Các dòng kiểm tra chung do người rà soát ghi. Thành viên bổ sung kết quả tự kiểm và PR sau khi hoàn thành.

Dòng **Kiểm tra chung** ghi nhận kết quả sau tích hợp. Các dòng cũ giữ nguyên bối cảnh khi thành viên tự kiểm. Phần xác nhận ở cuối phiếu dành cho người thực hiện và người duyệt.

Cập nhật ngay trong PR của repo này. Ghi mã việc ở trên và mã dòng Word tương ứng. Mỗi lần giao thêm một dòng mới, giữ lại lịch sử cũ. Nếu bị chặn, ghi việc đang chờ, người hỗ trợ và thời điểm kiểm tra lại. Không đưa khóa dịch vụ, dữ liệu riêng hay thông tin thẻ vào minh chứng.

| Ngày và giờ | Mã việc và yêu cầu | Đã làm gì, tệp thay đổi | PR hoặc SHA BE | Phiên bản FE đã ghép | Kết quả, bằng chứng | Còn vướng và hạn |
| --- | --- | --- | --- | --- | --- | --- |
| 20/12/2026 | `FE-NC-1` · `K03-01..05`, `K08-03` | Hoàn thiện `web/src` (`demo.ts`, `addressModel.ts`, `addressApi.ts`, `AddressBook.tsx`, `Account.tsx`, `Shopping.tsx`, `account.css`, `tests/addresses.test.mjs`): đủ thêm, sửa, xóa, đặt mặc định, chọn địa chỉ mới ngay khi checkout, bỏ ô nhập quận/huyện trên UI theo bộ máy 2 cấp (truyền `quan_huyen: null` theo hợp đồng API), hiển thị lỗi từng trường (validation + `422`), trạng thái chưa có địa chỉ ở cả trang địa chỉ và checkout, đồng bộ địa chỉ mặc định khi mở lại checkout (`FE-NC-T1`), fallback xem trước khi nhận `401`/offline. | Chưa commit (đang nằm trong `CNM-be/web` trên `featurebe/ngocchau-diachi`) | Đã nối API `/api/v1/me/addresses*` (fallback xem trước khi `401`) | Trong container `node:24-alpine`: `oxlint` **0 cảnh báo, 0 lỗi**; `node --test` **11/11 đạt** (gồm 4 test `FE-NC-1`/`FE-NC-T1`); `tsc -b && vite build` **thành công**. | Chưa tách/đồng bộ sang repo `CNM` nhánh `featurefe/ngocchau-diachi` và chưa test E2E cùng phiên đăng nhập MH thật. |
| 20/12/2026 | `BE-NC-1` · `K03-01..05`, `K08-03` | Nhánh `featurebe/ngocchau-diachi`: thêm model `DiaChiNguoiDung`, quan hệ `User::diaChis()`, `DiaChiNguoiDungPolicy` (đăng ký trong `AppServiceProvider`), `StoreDiaChiRequest`, `UpdateDiaChiRequest`, `DiaChiNguoiDungResource`, `DiaChiService` (transaction + `lockForUpdate()` trên dòng `nguoi_dung`, bỏ mặc định cũ trước khi bật mới), `DiaChiController`, 6 route `/api/v1/me/addresses*` bảo vệ bởi `auth:sanctum`, lệnh `mail:test-smtp`, test `DiaChiNguoiDungTest` và `DiaChiTest`. | Chưa commit (working tree `featurebe/ngocchau-diachi`) | Đã ghép `FE-NC-1` cục bộ | Docker `db` (MySQL 8.4) + `api` đều **healthy** (`GET /api/v1/health` = 200, `GET /api/v1/me/addresses` chưa đăng nhập = 401). PHPUnit SQLite: **13/13 đạt (84 assertions)**. `DiaChiTest` trên **MySQL 8.4 thật (`shop_xe_dap`)**: **7/7 đạt (46 assertions)**, rollback sạch (0 dòng còn lại). Laravel Pint: **passed**. | Còn cần thử **SMTP Mailtrap** (hạn 22/12) và test cạnh tranh 2 phiên đồng thời + ghép phiên đăng nhập MH thật (hạn 23/12). |
| 25/12/2026 · **Kiểm tra chung** | BE-NC-1 · K03, H04 | Đối chiếu `483a3c2`, policy và dữ liệu thử | `7dcdc53` | `7954182` | 3/9 bài địa chỉ đạt. 6 lỗi 1364. Token cũ vẫn đọc được địa chỉ | Sửa createUser và phối hợp MH chặn tài khoản khóa |
| 27/12/2026 · **Kiểm tra chung sau 6 PR** | BE-NC-1 đến BE-NC-6 · K03, K11, A14, H01-01 đến H01-09 | [Đối chiếu địa chỉ và thử worker trên DB cách ly](#sau-6-pr) | `d6ff801` | `c274890` | 6 API địa chỉ đã có. Worker thiếu lớp gửi, sự kiện vẫn chờ. | Đăng ký bộ gửi, ghép nhật ký và kiểm chứng 8 loại thư. |
| 28/12/2026 · [Tổng hợp từ mã và kiểm thử](#moc-2812) | BE-NC-1 · K03, K08-03 | Đối chiếu phần địa chỉ đã ghép sau báo cáo cũ. Tạo địa chỉ và sử dụng trong báo giá thử. | [#5](https://github.com/ThoKhang/CNM-be/pull/5) · `367fa8c` | FE `cdebafb` + sửa cục bộ | [DiaChiTest](../../api/tests/Feature/DiaChiTest.php) 7/7 và 2/2 ca model. API tạo và đọc được địa chỉ. | 29/12 cùng Công Huy kiểm trên FE. |
| 28/12/2026 · [Tổng hợp từ mã và kiểm thử](#moc-2812) | BE-NC-5, 6 · H01-01 đến H01-09 | Khoanh vùng điểm dừng trước khi gửi. Xác nhận lớp cần kết nối và trách nhiệm bàn giao. | `7fc40ba` | FE `cdebafb` + sửa cục bộ | [Hợp đồng gửi](../../api/app/Contracts/MailEventSender.php) chưa có binding. Chưa xác nhận thư đã gửi. | Ưu tiên bộ gửi và lịch sử ngày 29/12, đủ tám loại trước 02/01. |
| 29/12/2026 · **Kiểm tra chung** | BE-NC-1 đến BE-NC-6 · rà soát | [DiaChiController.php](../../api/app/Http/Controllers/DiaChiController.php) · Địa chỉ đã dùng trong đơn. Còn API hồ sơ, đánh giá và tra cứu từng lần gửi thư. | [fe99596](https://github.com/ThoKhang/CNM-be/commit/fe9959600ddc2d364440930539d4f5fe98069aac) | [e2af8a5](https://github.com/ThoKhang/CNM/commit/e2af8a54a985834b8c74ed9f3afad81cc92cdab7) | [Kết quả kiểm tra](#hien-tai) · Pint đạt 268 tệp. PHPUnit đạt 644/644 test với 7.224 lần xác nhận trên MySQL tạm. | Bàn giao hợp đồng hồ sơ, đánh giá và nhật ký, đối chiếu tám loại thư. 31/12 · bản thảo, 02/01 · thư |

### Nhật ký kiểm thử trên BE

Ghi rõ API, vai trò, DB và trạng thái ban đầu. Chạy lại với dữ liệu thật trong môi trường thử nghiệm sau khi ghép hai repo. Ghi “mô phỏng” nếu còn dùng mock.

| Mã test và ngày | Điều kiện và thao tác hoặc lệnh | Mong đợi | Thực tế | Đạt, lỗi hoặc chưa chạy | Link bằng chứng |
| --- | --- | --- | --- | --- | --- |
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

### Chốt bàn giao

- [ ] Đã đính kèm kết quả test MySQL, quyền truy cập, ví dụ request/response và migration hoặc cấu hình cần thêm.
- [ ] Đã nêu cách chạy lại, lỗi còn tồn tại và phần ngoài phạm vi.
- [ ] Đã liên kết PR của cả hai repo và cập nhật dòng phụ trách trong bảng kiểm chung sau khi được duyệt.
- [ ] Đã gửi phần PDF, chuẩn bị demo và xác nhận không còn dữ liệu nhạy cảm trong bằng chứng.

| Người xác nhận | Ngày | Phiên bản đã kiểm | Nhận xét, yêu cầu sửa hoặc kết luận |
| --- | --- | --- | --- |
| Trương Ngọc Châu | — | — | Chưa tự xác nhận |
| Phạm Minh Huy | — | — | Chưa duyệt |
