# BE-DQ · Lê Duy Quốc

**Phiên Stripe, webhook, lịch sử, hoàn tiền và đối soát**  
Backend · Laravel và MySQL · CNM-be · Nhóm 7ae · Giao việc dự kiến ngày 19/12/2026

[Mục lục repo](../README.md) · [Phiếu FE của Lê Duy Quốc](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/le-duy-quoc.md) · [Phân công](../04-phan-cong.md) · [Bảng kiểm](../07-bang-kiem-yeu-cau.md) · [API](../08-hop-dong-api.md)

| Trường theo dõi | Ghi nhận |
| --- | --- |
| Trạng thái | **[Tự kiểm Sandbox 01/01/2027](#tu-kiem-0101)** · Đã chạy lại thu, từ chối, hoàn và hoàn bị đảo. Chờ kiểm chung với Công Huy, Đức Huy, Huỳnh, Châu và người duyệt. |
| Người duyệt đề xuất | Trần Văn Thọ Khang (TK) |
| Tên dùng trên nhánh | `duyquoc` |
| Nhánh BE mẫu | `featurebe/duyquoc-thongbaotien` |
| Commit và tiêu đề PR mẫu | `featurebe/duyquoc-thongbaotien: Ghép sự kiện thu và hoàn tiền với hàng đợi thư` |
| Giờ dự kiến | 28 giờ BE ở mức cơ sở, tổng hai repo 45–59 giờ |
| Phối hợp trong buổi tới | Công Huy đối chiếu trạng thái đơn, Đức Huy xem sổ kho, Huỳnh kiểm doanh thu. Châu xác nhận thư thanh toán, hoàn tiền và đính chính. |
| Mốc cuối | Tự kiểm và cập nhật phiếu trước 05/01/2027, duyệt 06/01, chốt bản nộp 07/01 |

<a id="hien-tai"></a>

## Việc cần làm sau khi ghép develop · 01/01/2027

[FE e0b9385](https://github.com/ThoKhang/CNM/commit/e0b93853d9c9f4d801f4c1e334b291a5affc5b61) · [BE 7abc19e](https://github.com/ThoKhang/CNM-be/commit/7abc19e7396639df264a9ea04dc8730cc0477de1) · [Sáu mã việc BE](#pham-vi) · [Nhật ký và minh chứng](#bao-cao)

**Ước tính chung hai repo · 28/28 mục có luồng chính · 100%.** K09-01 và K09-03 đã xác minh trên máy demo với Stripe Sandbox tối 01/01/2027, xem [kết quả tự kiểm](#tu-kiem-0101). Lần rà soát chung trước đó ghi 26/28 mục, 96,4%. Mức này phản ánh tiến độ kỹ thuật. Chờ người duyệt nghiệm thu.

### Đã hoàn thành và kiểm tra

BE #62 đã giữ yêu cầu hoàn chưa rõ ở `can_kiem_tra`, tránh hoàn trùng và tạo sự kiện đính chính nếu khoản hoàn bị đảo. [HoanTienService](../../api/app/Services/ThanhToan/HoanTienService.php) và các ca kiểm thu, hoàn đã ghép. Biên bản cá nhân 31/12 ghi nhận một khoản thu, hoàn đồng thời nhận 201 và 409, phát lại webhook không đổi số liệu.

Bản BE đã ghép đạt 1.237/1.237 kiểm thử Unit và Feature, cùng 4/4 kiểm thử tích hợp trên MySQL tạm.

### Lỗi hiện tại và việc chưa hoàn thành

**Đã xử lý tối 01/01 · Máy demo thiếu `STRIPE_SECRET` và `STRIPE_WEBHOOK_SECRET` trong lần kiểm chung.** Trên API thử thiếu khóa, tạo đơn 201 rồi mở phiên trả 503, hủy đơn trả 200 và hoàn tồn. Chưa thử lại với dịch vụ ngoài trong đợt kiểm chung. Ca đảo hoàn trên Sandbox ngày 31/12 vẫn ở `succeeded` sau 25 phút nên chưa thể xác nhận thư đính chính ngoài môi trường mô phỏng.

<a id="tu-kiem-0101"></a>

**Tự kiểm tối 01/01/2027 trên máy demo (máy của Quốc)** · BE `c99e5ba` · FE `527da64`. Máy đã có khóa Sandbox và bí mật webhook.

- **K09-01, K09-03 · đạt trên Sandbox.** Hai trình duyệt mở cùng một phiên, thẻ bị từ chối giữ `chua_thanh_toan`, trả lại chỉ ghi một khoản thu.
- **Hoàn bị đảo · đã quan sát được trên Sandbox.** Khoản hoàn #10 của ngày 31/12 chuyển sang `failed` sau 56 phút. Khoản #12 tạo tối 01/01 cũng bị đảo sau khoảng 7 phút. Cả hai giao dịch về `da_thanh_toan`, mỗi giao dịch có đúng một thư đính chính.
- **Múi giờ báo cáo · đã thống nhất giờ Việt Nam (UTC+7).** Huỳnh chốt theo giờ Việt Nam. Trước `6243bab`, `GET /admin/payments` và `GET /admin/payments/summary` chia ngày theo UTC nên lệch với dashboard ở các giao dịch từ 00:00 đến trước 07:00. Nay cả hai tính theo ngày Việt Nam. Từ `a81edbf`, phần dashboard của Huỳnh giữ nguyên như `develop`.
- **Đã sửa một lỗi.** Nút đối soát trước đây bỏ qua yêu cầu hoàn mà Stripe chưa nhận, yêu cầu đứng ở `can_kiem_tra` tới khi lệnh quét chạy. Nay đối soát gửi lại yêu cầu đó với cùng khóa chống lặp.
- **Còn lại.** Gửi thư qua SMTP thật cùng Châu, và ca thu, hoàn khác ngày trên Sandbox.

### Thứ tự xử lý đề xuất

1. **BE-DQ-1 và 2 · 01–02/01.** Theo [hướng dẫn Stripe](../12-thanh-toan-stripe.md), dùng cùng tài khoản Sandbox cho khóa test và webhook. Khi dùng CLI, chuyển tiếp bằng `stripe listen --forward-to http://localhost:8080/api/v1/stripe/webhook`. Đặt hai biến tại `CNM-be/.env`, nạp lại các dịch vụ đọc cấu hình bằng `docker compose up -d --force-recreate api worker scheduler` trên máy thử. Chỉ kiểm biến có giá trị, không đưa khóa vào Git hay báo cáo.
2. **BE-DQ-2, 3 và 5.** Tạo đơn thử, mở hai phiên đồng thời với cùng ý định. Thẻ bị từ chối phải giữ trạng thái chưa thanh toán. Thử lại thành công chỉ ghi một khoản thu. Kiểm phát lại sự kiện đã nhận và xử lý webhook đến trễ cùng Công Huy. Đối chiếu dữ liệu đơn và số tồn.
3. **BE-DQ-4 và 6 · 03–04/01.** Mở hai lệnh hoàn đồng thời cho cùng giao dịch. Xác nhận một yêu cầu được tiếp nhận, yêu cầu kia bị chặn. Mô phỏng `succeeded` rồi `failed` và phát lại sự kiện cũ. Khoản thất bại không còn tính vào tổng hoàn, không đổi tồn, thư đính chính chỉ phát một lần. Cùng Huỳnh kiểm kỳ thu và kỳ hoàn, cùng Châu kiểm thư đến hộp nhận.

### Cách kiểm lại và điều kiện bàn giao

Từ `CNM-be`, chạy nhóm kiểm thử trên MySQL tạm của Compose. Dòng cuối chỉ dừng môi trường thử riêng của phiếu này.

```powershell
docker compose -p kt0101dq -f compose.cart-test.yaml run --rm --build api php artisan test --filter "PhienThanhToanTest|PhienDongThoiTest|WebhookStripeTest|HoanTienTest|DoiSoatSauHoanTest|BoDoiChieuThuHoanTest|ThuThongBaoThanhToanTest"
docker compose -p kt0101dq -f compose.cart-test.yaml down
```

Lệnh trên chỉ dùng cho kiểm thử tự động cách ly. Ghi riêng lần chạy Sandbox với mã đơn thử, trạng thái trước và sau, số lần thu, hoàn, số webhook, tổng tiền và kết quả nhận thư. Không ghi nội dung khóa, chữ ký hay thông tin thẻ.

Trước 05/01, bổ sung vào [nhật ký](#bao-cao) mã việc, SHA hai repo, kết quả thực tế, bằng chứng đã che dữ liệu và việc còn vướng. Khi duyệt ngày 06/01, chạy lại ca trọng tâm trên bản dự kiến chốt 07/01. Đề xuất dành 08–10/01 cho diễn tập và kiểm tra lại lỗi phát sinh.

---

> **Lịch sử đến 31/12/2026.** Các phần bên dưới ghi nhận từng phiên bản cũ. Dùng [việc sau merge ngày 01/01](#hien-tai) để chọn việc tiếp theo hoặc mở [bảng phân công đã cập nhật](#pham-vi).

<a id="kiem-tra-3112"></a>

## Cấu hình Stripe thử và đối chiếu giao dịch sau merge · 31/12/2026

**Kiểm tra chung trên develop** · [FE 91af4a5](https://github.com/ThoKhang/CNM/commit/91af4a59e3d78cc9103d9beb3c3479f73478a52c) · [BE a6e655f](https://github.com/ThoKhang/CNM-be/commit/a6e655f085c46e37d5db46f7a15f3978d36444bd) · [Sáu mã việc BE](#pham-vi) · [Nhật ký](#bao-cao)

**Ước tính chung FE và BE · 96,4%**. Trong 28 yêu cầu có 26 mục đã có luồng chính, 2 mục một phần và 0 mục chưa tích hợp. Mỗi mục một phần tính 0,5 điểm. Đây là kết quả rà soát kỹ thuật, chưa thay thế nghiệm thu.

**Còn một phần** · K09-01, K09-03.

### Đã hoàn thành và kiểm chứng

- [x] [BE #57](https://github.com/ThoKhang/CNM-be/pull/57) củng cố [tạo phiên](../../api/app/Services/ThanhToan/PhienThanhToanService.php) khi gửi đồng thời hoặc mất phản hồi. Kiểm thử phiên, webhook, đối soát, hoàn và thu khác kỳ đạt trên MySQL thử.
- [x] Báo cáo cá nhân có bằng chứng Stripe Sandbox cho thẻ bị từ chối, thu, hoàn, webhook lặp và mất phản hồi. Trong lần kiểm chung, khi thiếu khóa đã nhận đúng 503 và hủy đơn thành công.

### Lỗi và việc chưa hoàn thành

Trên API đang chạy, `STRIPE_SECRET` và `STRIPE_WEBHOOK_SECRET` chưa được thiết lập. K09-01 và K09-03 cần thử lại với cấu hình Sandbox. Chưa có căn cứ kết luận cơ chế thanh toán bị lỗi từ kết quả 503 này.

### Các bước xử lý

1. **BE-DQ-1 và 2.** Làm theo [hướng dẫn Stripe](../12-thanh-toan-stripe.md). Trên máy thử, cấu hình khóa thử và bí mật ký webhook đúng môi trường trong `.env` của Compose. Chuyển webhook thử về `POST /api/v1/stripe/webhook`. Tạo lại các dịch vụ đọc cấu hình, chỉ kiểm có giá trị, không xuất khóa hoặc đưa vào Git.

2. **BE-DQ-2 và 3.** Đặt một đơn thử, mở ở hai tab, mô phỏng mất phản hồi sau tạo phiên. Đối chiếu khóa yêu cầu và số phiên. Thử thẻ bị từ chối, trả lại thành công, nhận webhook lặp, đến muộn và sai chữ ký. Khi kết quả chưa rõ phải giữ tồn đến khi đối soát.

3. **BE-DQ-4 đến 6.** Hoàn toàn phần hai lần đồng thời. So giao dịch, số lần hoàn, cảnh báo, đơn và doanh thu ở kỳ thu, kỳ hoàn, cả hai kỳ. Khi hoàn bị đảo từ thành công sang thất bại, kiểm lại số thu cùng Huỳnh và bàn giao trạng thái mới cho Châu xử lý thư.

### Kiểm tra lại và báo cáo

Báo cáo tách hai cấu hình thiếu khóa và Sandbox. Ghi số lần thu, số lần hoàn, kết quả webhook, biến động tồn và doanh thu đã che định danh. Bộ kiểm thử dưới đây không chứng minh đã giao dịch với dịch vụ ngoài.

Tại `CNM-be`, chạy nhóm kiểm thử trên MySQL tạm riêng. Lệnh `down` cuối chỉ dọn môi trường thử này.

```powershell
docker compose -p velo7dqcheck -f compose.cart-test.yaml run --rm --build -T api php artisan test --filter="PhienDongThoiTest|PhienThanhToanTest|WebhookStripeTest|HoanTienTest|DoiSoatTest|BoDoiChieuThuHoanTest"
docker compose -p velo7dqcheck -f compose.cart-test.yaml down
```

Ghi thêm vào [nhật ký](#bao-cao) mã việc, PR hoặc SHA hai repo, dữ liệu thử, kết quả mong đợi và thực tế, minh chứng đã che thông tin riêng và phần còn vướng. Chỉ tự xác nhận các ca đã chạy.

---

<a id="kiem-tra-3012"></a>

## Lịch sử rà soát develop · 30/12/2026

> Các số liệu và ô việc dưới đây thuộc lần kiểm tra trước. Dùng [kết quả sau khi ghép PR #38](#hien-tai) để xác định việc cần làm tiếp.

**Bản đã kiểm tra** · [FE 77d0f7e](https://github.com/ThoKhang/CNM/commit/77d0f7e91b0fcb96ca27398dfc5bda34e287bf02) · [BE 4dd5d5a](https://github.com/ThoKhang/CNM-be/commit/4dd5d5ab4edd21fd49f76081e5abbb1ff9d9d828) · [Phạm vi](#pham-vi) · [Ghi kết quả](#bao-cao)

**Kết quả đã ghi nhận** · [BE #41](https://github.com/ThoKhang/CNM-be/pull/41) đã có đối soát. [BE #44](https://github.com/ThoKhang/CNM-be/pull/44) đã xử lý nhánh thiếu cấu hình. Trong đợt này API quản trị trả 200 với danh sách trống, đơn chưa mở giao dịch hủy được. Chưa gọi Stripe Sandbox.

**Tiến độ chung của Lê Duy Quốc ở hai repo** · 17/28 mục có luồng chính, 11 mục làm một phần, 0 mục thiếu tích hợp. Ước tính **80,4%** khi mỗi mục một phần tính 0,5 điểm. Đây là số liệu rà soát kỹ thuật, chưa có xác nhận nghiệm thu.

- Đang làm hoặc còn phải kiểm chứng · K09-01 → K09-03, K09-05 → K09-06, K09-08, A11-06 → A11-08, H02-01, H02-08.

### 1. Bảo vệ hợp đồng tạo phiên · H02-01, K09-01 → K09-06

- [ ] Kiểm [PhienThanhToanService](../../api/app/Services/ThanhToan/PhienThanhToanService.php#L115) với đơn còn hạn, chưa trả và môi trường thử không có khóa. Lần kiểm tra ghi nhận `503 STRIPE_CHUA_SAN_SANG` đúng điều kiện. Giao diện đang diễn giải sai. Gửi FE mẫu JSON đã che và xác nhận có hay chưa có yêu cầu đi tới Stripe trong từng nhánh.
- [ ] Thêm hoặc giữ kiểm thử cho thiếu cấu hình, 202 đang xử lý, mất phản hồi sau khi gửi, khóa gửi lặp, hai tab và phiên đã hết hạn. Kiểm tra số bản ghi cùng đơn, số lần gọi cổng và URL trả về. Khi chưa biết kết quả, tra lại trước khi cho tạo phiên khác. Không đổi tất cả lỗi cổng thành lỗi cấu hình.
- [ ] Với Công Huy, kiểm đơn chưa từng mở phiên có thể hủy khi thiếu khóa. Tạo ca khác khi có giao dịch đang mở và Stripe chưa xác định được trạng thái. Chờ đối soát an toàn, không tự trả kho rồi tiếp tục ghi nhận thu. Lựa chọn COD thuộc giao diện và chưa có hợp đồng xử lý trong K09.

### 2. Hoàn tất một vòng giao dịch có bằng chứng · A11-06 → A11-08, H02-08

- [ ] Theo [hướng dẫn Stripe](../12-thanh-toan-stripe.md), dùng môi trường Sandbox, đơn thử và webhook thử. Lấy số tiền từ đơn, đối chiếu mã tham chiếu, tiền tệ và số tiền ở cổng. Thử thành công, từ chối, bỏ trang trả về và quay lại trước webhook.
- [ ] Phát lại cùng sự kiện và thử sự kiện đến muộn. Tại [XuLySuKienStripe](../../api/app/Services/ThanhToan/XuLySuKienStripe.php), kiểm một kết quả thu, không lùi trạng thái đã chốt, không tạo thêm thư hay biến động kho. So sánh với thao tác đối soát ở [DoiSoatService](../../api/app/Services/ThanhToan/DoiSoatService.php).
- [ ] Dùng tài khoản quản trị yêu cầu hoàn toàn phần qua [HoanTienService](../../api/app/Services/ThanhToan/HoanTienService.php). Gửi lặp cùng yêu cầu khi đang chờ, kiểm cả nhánh thất bại và thành công. Đối chiếu số tiền đã hoàn thực tế với dashboard của Huỳnh ở kỳ thu, kỳ hoàn và khoảng bao trùm hai kỳ. Chỉ phát sự kiện cho Châu khi có kết quả xác nhận.

### Kiểm tra và bàn giao BE-DQ

Chạy trong `CNM-be` với Docker. [Cấu hình kiểm thử](../../compose.cart-test.yaml) dùng MySQL tạm riêng. Lưu kết quả trước khi dừng môi trường thử.

```powershell
docker compose -p kiemdq3012 -f compose.cart-test.yaml run --rm --build api php artisan test --filter='PhienThanhToanTest|WebhookStripeTest|BoDoiChieuThuHoanTest|DoiSoatSauHoanTest|DoiSoatTest|HoanTienTest|QuanTriThanhToanTest|ThuThongBaoThanhToanTest'
docker compose -p kiemdq3012 -f compose.cart-test.yaml down
```

Lưu chuỗi thời điểm tạo đơn, mở phiên, webhook, đối soát và hoàn cùng số lần ghi nhận thực tế. Ghi riêng kết quả bộ thử tự động và Sandbox. Không dùng khóa live hoặc dữ liệu thẻ thật.

Ghi thêm một dòng vào [nhật ký](#bao-cao) với mã yêu cầu, PR hoặc SHA hai repo, ca đạt và ca còn lỗi. Che dữ liệu cá nhân, khóa và thông tin phiên. Theo B05, nếu có thêm thư viện hoặc tài sản, ghi nguồn và cập nhật hướng dẫn cài đặt trong PR.

---

> **Lịch sử trước lần kiểm tra này** · Các ghi chú dưới đây phản ánh phiên bản tại thời điểm ghi. Dùng [kết quả mới nhất](#hien-tai) để xác định thứ tự xử lý.

<a id="ra-soat-2912"></a>

## Sau khi ghép BE #44 · 29/12/2026

**Bản develop** · FE [2c1e769](https://github.com/ThoKhang/CNM/commit/2c1e769) · BE [96a3c46](https://github.com/ThoKhang/CNM-be/commit/96a3c46) · [Sáu mã việc](#pham-vi) · [Ca tự kiểm](#tu-kiem) · [Nhật ký](#bao-cao)

| Đã xong chức năng chính | Còn một phần hoặc chờ kiểm chứng | Chưa có bản tích hợp hoặc bằng chứng |
|---|---|---|
| `BE-DQ-1`, `BE-DQ-2`, `BE-DQ-3`, `BE-DQ-4`, `BE-DQ-5` | `BE-DQ-6` | — |

**Đã làm và kiểm chứng.** [BE #41](https://github.com/ThoKhang/CNM-be/pull/41) có tạo phiên, xử lý sự kiện trễ hoặc trùng, đối soát, hoàn và tra cứu quản trị. [BE #44](../12-thanh-toan-stripe.md) chặn tạo lần thu khi thiếu khóa, giữ kết quả chưa rõ để đối soát. Bản thử đã ghi nhận tồn 6 → 5 → 6 sau hai yêu cầu hủy, không có lần thanh toán mới.

**Lỗi và phần chưa hoàn thành.** Lỗi 500 gây kẹt đơn mới khi thiếu khóa đã sửa. Còn thiếu bằng chứng thu và hoàn trên đúng cặp bản merge. Không tính lần thử có thẻ ở nhánh trước thành lần chạy mới. Giao dịch cũ thiếu mã phiên vẫn có thể đã đến Stripe.

### Việc cần làm tiếp

1. **30/12 · Kiểm bản sửa.** Trong môi trường thử không có khóa, tạo đơn hợp lệ và gọi `POST /api/v1/orders/{ma}/checkout-session`. Đối chiếu [PhienThanhToanService.php](../../api/app/Services/ThanhToan/PhienThanhToanService.php) với [CongStripeThatTest.php](../../api/tests/Feature/ThanhToan/CongStripeThatTest.php). Cần 503 đúng mã, không có bản ghi mới. Đơn người khác trả 404, đơn hết hạn trả 409.
2. **30/12 · Kiểm khôi phục.** Dùng [StripeGiaLap.php](../../api/tests/Support/StripeGiaLap.php) mô phỏng mất phản hồi sau tạo. Giữ khóa chống lặp. Khi chưa xác định được kết quả, hủy phải trả `409 THANH_TOAN_CHUA_RO`. Khôi phục đúng môi trường, chạy đối soát và chỉ kết luận theo kết quả cổng. Không xóa bản ghi thiếu mã phiên.
3. **31/12–02/01 · Thử Sandbox.** Làm theo [hướng dẫn Stripe](../12-thanh-toan-stripe.md). Kiểm số VND và mã đơn, mở cùng đơn ở hai tab, thu một lần, phát lại webhook rồi hoàn và phát lại. Kiểm trước và sau bằng [DoiSoatService.php](../../api/app/Services/ThanhToan/DoiSoatService.php), nhật ký hoàn và quản trị webhook.
4. Chuyển cho Huỳnh thời điểm thu và hoàn khác ngày, cho Châu hai mã sự kiện thư. Với tiền đến sau hủy, kiểm giao dịch vào đối soát, đơn không tự mở và kho không bị trừ lần nữa.

### Kiểm tra trước khi báo hoàn thành

93/93 ca của các lớp kiểm thử bên dưới đạt trên MySQL thử. Chạy từ `CNM-be` với Docker. Lệnh dùng MySQL thử riêng.

```powershell
docker compose -p phieudq44 -f compose.cart-test.yaml run --rm -T --build api php artisan test --filter="ThanhToan|CheckoutOrderTest"
docker compose -p phieudq44 -f compose.cart-test.yaml down
```

**Điều kiện đạt.** Một phiên cho một lần thử, một khoản thu chốt, một khoản hoàn thành công. Ghi riêng ca bị từ chối, chưa rõ và khớp. Chỉ đính kèm dữ liệu Sandbox đã che.

Ghi kết quả thực tế vào [nhật ký](#bao-cao) kèm hai mã commit và bằng chứng đã che dữ liệu. Gửi bản thảo cho Châu ngày 31/12, hoàn tất tự kiểm trước 05/01/2027, duyệt chéo 06/01 và chốt nội bộ 07/01.

> **Lịch sử trước BE #44.** Các nhận xét và việc dự kiến trong những lần rà soát bên dưới phản ánh phiên bản khi đó. Dùng [mục hiện tại](#hien-tai) và [sáu mã việc đã cập nhật](#pham-vi) để giao việc tiếp.

## Lịch sử rà soát ngày 29/12/2026 trước BE #44

[Việc được giao](#pham-vi) · [Ca tự kiểm](#tu-kiem) · [Báo cáo và kiểm thử](#bao-cao) · [Cách chạy lại](../04-phan-cong.md#chay-lai)

**Việc dự kiến ở mốc cũ** · Chạy lại Sandbox từ giỏ đến thu và hoàn, chuyển bằng chứng cho Huỳnh và Châu. **Mốc phối hợp dự kiến** · 30/12 · thu và hoàn.

| Phần rà soát | Kết quả |
| --- | --- |
| Đã thực hiện và kiểm tra | Đã truy cập API quản trị thanh toán và webhook bằng phiên quản trị. Có listener đăng ký thư thanh toán và nhóm kiểm thử ThanhToan. Phiếu cũ giữ bằng chứng Sandbox của những lần trước. |
| Lỗi hoặc phần chưa đủ bằng chứng | Chưa ghi nhận lỗi mới ở API đọc trong đợt này. Chưa chạy giao dịch Stripe Sandbox mới trên cặp phiên bản hiện tại. Lỗi nút trên trang đơn thuộc tích hợp FE. |
| Phiên bản kiểm tra | FE [e2af8a5](https://github.com/ThoKhang/CNM/commit/e2af8a54a985834b8c74ed9f3afad81cc92cdab7) · BE [fe99596](https://github.com/ThoKhang/CNM-be/commit/fe9959600ddc2d364440930539d4f5fe98069aac). PR đã ghép trước đợt này [#25](https://github.com/ThoKhang/CNM-be/pull/25). |
| Tự kiểm sau rà soát · nhánh `featurebe/duyquoc-doisoat` | Đã chạy đủ bốn bước bên dưới. Sửa lỗi hai tab mở cùng lúc, mất dấu `lech`, cảnh báo không khép sau hoàn và lỗi 500 khi đối soát. [Kết quả và bằng chứng](#bao-cao). |

### Hướng dẫn sửa và kiểm tra lại

[ThanhToanController.php](../../api/app/Http/Controllers/ThanhToan/ThanhToanController.php) · [QuanTriThanhToanController.php](../../api/app/Http/Controllers/ThanhToan/QuanTriThanhToanController.php) · [QuanTriWebhookController.php](../../api/app/Http/Controllers/ThanhToan/QuanTriWebhookController.php) · [DangKyThuThanhToan.php](../../api/app/Listeners/DangKyThuThanhToan.php)

1. Chạy nhóm `tests/Feature/ThanhToan` trên DB thử. Tạo đơn từ giỏ, gọi `POST /orders/{ma}/checkout-session` hai lần và đối chiếu `GET /orders/{ma}/payments`. Số tiền do BE xác định và phiên còn hiệu lực phải được dùng lại.
2. Thử thu trên Stripe Sandbox, cho khách quay về trước thông báo rồi phát lại cùng sự kiện thử. Đối chiếu thanh_toan, su_kien_webhook, đơn, sổ kho và sự kiện thư. Kết quả thu thành công không được ghi hai lần.
3. Dùng đơn thử khác để mô phỏng tiền đến sau khi hết hạn hoặc đã hủy. Đối soát qua `POST /admin/payments/{id}/reconcile`. Cùng Công Huy xác nhận cách xử lý theo hợp đồng, tránh giữ kho lại ngoài ý muốn.
4. Thử `POST /admin/payments/{id}/refund` trên khoản thu thử và `POST /admin/webhooks/{id}/retry` với sự kiện đủ điều kiện. Gửi lặp và đối chiếu mã hoàn, số lượt, người thao tác, thư và thống kê.

**Điều kiện bàn giao** · Cung cấp hai bộ đối chiếu thu và hoàn. Một giao dịch chỉ có một lần ghi nhận nghiệp vụ, một thông báo cho mỗi sự kiện hợp lệ, không tăng tiền sau khi thử lại. Ghi riêng kết quả mô phỏng và dịch vụ ngoài.

**Kiểm tra chung ngày 29/12** · Pint đạt 268 tệp. PHPUnit đạt 644/644 test với 7.224 lần xác nhận trên MySQL tạm. Đường dẫn API nghiệp vụ dùng tiền tố `/api/v1`.

**Phạm vi [nhật ký](#bao-cao)** · Các ca tích hợp tài khoản, đơn, thư và chat ghi theo lượt sau 9 PR (`aa4b193` và `bc2e99c`). Lượt sau hai bản sửa kiểm tra lại trang chủ, bộ lọc, ảnh và bộ test tự động. Các bước còn thiếu ở trên là hướng dẫn cho lần chạy tiếp theo.

<a id="moc-2812"></a>

<details>
<summary>Lịch sử ngày 28/12 · dùng để so sánh với kết quả mới</summary>

## Cập nhật ngày 28/12/2026

[Việc được giao](#pham-vi) · [Ca tự kiểm](#tu-kiem) · [Báo cáo và kiểm thử](#bao-cao)

**Đã kiểm chứng.** BE #25 thêm thông tin xe và biến thể trên Checkout, [đăng ký sự kiện thư](../../api/app/Listeners/DangKyThuThanhToan.php) sau thu và hoàn. Nhật ký cá nhân ngày 27/12 đã ghi thu thành công và hai yêu cầu hoàn đồng thời trên Sandbox. Các ca thanh toán cục bộ vừa chạy lại có 11 ca phiên, 10 ca webhook, 10 ca hoàn và 7 ca thông báo đạt.

**Hai phụ thuộc còn mở.** Có sự kiện thư trong hàng đợi chưa có nghĩa khách nhận được thư. Bộ gửi của Châu chưa được đăng ký. Lệnh `thanh-toan:quet` đã có trong lịch, máy kiểm tra chưa có container scheduler chạy. Chưa thu tiền hoặc hoàn thêm trong lần rà soát 28/12.

### Thứ tự xử lý đề xuất

1. **29/12 · BE-DQ-1, 2.** Dùng một đơn do Công Huy tạo trên môi trường thử. So tên, biến thể, số lượng, tổng VND và hạn giữa [dịch vụ tạo phiên](../../api/app/Services/ThanhToan/PhienThanhToanService.php), Stripe Sandbox và FE. Thử cùng khóa khi mất phản hồi, xác nhận chỉ một phiên hợp lệ.
2. **30/12 · BE-DQ-3, 6.** T1–T2, T4 phối hợp Công Huy cho sự kiện tới sát, trước và sau hết hạn, phát lại cùng sự kiện và đảo thứ tự. Chỉ chốt một lần, đưa trường hợp lệch vào đối soát. Không mở lại đơn hủy hoặc giữ kho lần hai. Kiểm một thông báo `da_thu` hoặc `hoan_tien_thanh_cong` cho mỗi kết quả.
3. **Trước 02/01 · BE-DQ-4, 5.** Cùng Khang quan sát một chu kỳ quét thật trên dữ liệu thử. T3 thử hoàn đồng thời từ giao diện và so với bằng chứng Sandbox đã có. Đối chiếu số tiền hoàn khác ngày với Huỳnh, giao mã thông báo cho Châu để đối chiếu nhật ký. Chỉ ghi thêm kết quả mới, che mã phiên và dữ liệu riêng.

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
| `BE-DQ-1` · Nền thanh toán | **Một phần** | Có SDK, bảng giao dịch, sự kiện và yêu cầu hoàn tiền. Cần bằng chứng tạo phiên thành công trên Stripe Sandbox. |
| `BE-DQ-2` · Phiên và webhook | **Đã làm** | Có kiểm tra đơn, số tiền, hạn thanh toán, tạo hoặc dùng lại phiên, nhận và xác thực sự kiện Stripe. Đã kiểm thử cục bộ. |
| `BE-DQ-3` · Sự kiện đến trễ | **Đã làm** | Có xử lý sự kiện trùng, đến trễ, sai thứ tự và trường hợp tiền đến sau khi hủy. Có kiểm thử mô phỏng. |
| `BE-DQ-4` · Hoàn tiền | **Đã làm** | Có API quản trị giao dịch, đối soát và hoàn toàn phần. Đã thử gửi lại cùng yêu cầu và xử lý mất phản hồi. |
| `BE-DQ-5` · Quản trị sự kiện | **Đã làm** | Có API webhook quản trị, thử lại, lịch quét và `/admin/payments/summary` cho Huỳnh. Cần kiểm tra lịch thực chạy cùng Khang. |
| `BE-DQ-6` · Khôi phục | **Một phần** | Có kiểm thử phục hồi sự kiện đã lưu khi xử lý bị gián đoạn. Còn kiểm chứng cùng đơn hết hạn và ghép thư thu, hoàn với Châu. |

### Lỗi và phần còn vướng

**Giới hạn đã xác định.** [Tạo phiên](../../api/app/Services/ThanhToan/PhienThanhToanService.php), [xử lý sự kiện](../../api/tests/Feature/ThanhToan/KichBanSuKienTest.php) và [hoàn tiền](../../api/tests/Feature/ThanhToan/HoanTienTest.php) có kiểm thử cục bộ. Chưa có kết quả thu hoặc hoàn qua Stripe Sandbox trên cặp phiên bản này. Chưa ghi nhận lỗi Stripe thực tế.

**Phụ thuộc môi trường.** [Lịch mỗi phút](../../api/routes/console.php) đã có `thanh-toan:quet` nhưng lúc kiểm tra Docker chỉ thấy api và db. Cần xác nhận tiến trình thực chạy với Khang. Trường hợp sự kiện đến đúng lúc đơn hết hạn cần thử chung với Công Huy.

### Việc cần làm tiếp và cách kiểm tra

1. `BE-DQ-1`, `BE-DQ-2` · Theo [hướng dẫn Stripe](../12-thanh-toan-stripe.md), dùng đơn còn hạn ở chế độ Sandbox. Kiểm tra người sở hữu, số tiền VND và dùng lại phiên hợp lệ. Thử sai chữ ký, gửi cùng sự kiện hai lần và hai sự kiện khác ID cho một lần thu. T1 chỉ ghi một lần thu.
2. `BE-DQ-3`, `BE-DQ-6` · Thử T2, T4 khi sự kiện đến trễ, ngược thứ tự, sau hủy hoặc trong lúc chạy `don-hang:het-han`. Đơn đã hủy có tiền đến phải được đối soát. Không tự mở lại đơn, giữ lại tồn hoặc phát hai thông báo.
3. `BE-DQ-4` · Thử T3 bằng hai yêu cầu hoàn toàn phần, trường hợp mất phản hồi và gửi lại cùng khóa. So mã hoàn, số tiền, lịch sử và kết quả cuối ở Laravel với Sandbox. Chỉ một yêu cầu hoàn có hiệu lực.
4. `BE-DQ-5`, `BE-DQ-6` · Thử dừng sau khi đã lưu webhook rồi chạy lại lịch quét. Kiểm quyền xử lý lại, số lần thử và kết quả. Bàn giao Châu sự kiện thu hoặc hoàn khi đã xác nhận. Dùng `GET /admin/payments/summary` đối chiếu một đơn nhiều dòng có ngày thu và hoàn khác nhau với Huỳnh.

Sau khi làm xong, ghi kết quả thực tế vào [báo cáo cá nhân](#bao-cao) theo đúng mã việc và ca đã chạy. Đính kèm lệnh thử, phản hồi và dữ liệu trước, sau trên môi trường thử. Ghi rõ phần còn chờ và che thông tin riêng.

</details>

<a id="sau-pr-18"></a>

<details>
<summary>Lịch sử kiểm tra từ 25/12 đến trước đợt ghép 6 PR · Xem để đối chiếu</summary>

Các hướng dẫn trong phần này gắn với phiên bản cũ. Dùng [kết quả mới nhất](#hien-tai) để chọn việc tiếp theo.

## Phân công tại thời điểm 27/12/2026 · BE `170ac29`

### BE-DQ-3, 4, 6 · Nguồn H01-03 và H01-08

1. Đối chiếu [chốt đã thu](../../api/app/Services/ThanhToan/XuLyKetQuaThanhToan.php), [kết quả hoàn](../../api/app/Services/ThanhToan/HoanTienService.php) và [ThongBaoThanhToan::ghiMotLan](../../api/app/Models/ThongBaoThanhToan.php). Giao Châu thông báo `da_thu` và `hoan_tien_thanh_cong`. Chỉ gửi xác nhận sau khi backend chốt kết quả. Trang quay về từ Stripe và đề nghị hoàn đang chờ đều chưa đủ căn cứ.
2. Chốt một bên đăng ký qua [ThongBaoThanhToanDaGhi](../../api/app/Events/ThongBaoThanhToanDaGhi.php). Dùng mã loại cùng `ma_thong_bao` làm khóa ổn định cho một người nhận. Đọc lại chủ đơn bằng `ma_don_hang`. Payload hoàn hiện không có `ma_nguoi_dung` nên tránh sao chép nguyên ví dụ thu tiền. `ma_yeu_cau_hoan` đang là chuỗi. Kiểm tra và đổi các ID cần thiết sang số nguyên trước khi gọi `register` vì `safeData` loại chuỗi số.
3. Tạo một giao dịch thử và một lần hoàn thành công. Phát lại cùng thông báo hai lần và chạy đối soát. Đối chiếu đúng một thông báo, một sự kiện thư cho mỗi kết quả và đúng số tiền VND. Khi hoàn thất bại hoặc chưa rõ, không gửi thư xác nhận hoàn thành công. Thử gửi thư lỗi và xác nhận không tạo thêm giao dịch, không tự gọi hoàn lần nữa.
4. Chạy nhóm `WebhookStripeTest|DoiSoatTest|HoanTienTest|CheckoutOrderTest` theo [lệnh chung](../04-phan-cong.md#chay-lai). Sửa định dạng [DungDuLieuThanhToan.php](../../api/tests/Support/DungDuLieuThanhToan.php) theo Pint. Lỗi 48 bài tạo người dùng ngày 25/12 đã hết.

**Bàn giao.** Ghi mã thông báo thử, mã đơn đã che, số tiền, số lần xử lý và trạng thái gửi. Đánh dấu riêng lượt mô phỏng và lượt Stripe Sandbox. Đề nghị Châu xác nhận hộp Mailtrap và Huỳnh đối chiếu số liệu.

[Phân công sau PR #18](../04-phan-cong.md#kiem-tra-lai) · [Lệnh kiểm tra và cách ghi bằng chứng](../04-phan-cong.md#chay-lai). Ghi kết quả mới vào nhật ký BE cuối phiếu. Các mốc cũ dùng để đối chiếu.

## Kết quả kiểm tra chung ngày 25/12/2026

[FE `7954182`](https://github.com/ThoKhang/CNM/commit/7954182a56bd5edeb4b97c36b7d2a4c8838088a1) · [BE `7dcdc53`](https://github.com/ThoKhang/CNM-be/commit/7dcdc53fb4e7caf81be3614a5fa9990a85d3c072) · [Việc của tôi ở cả hai repo](../11-cong-viec-tung-thanh-vien.md#dq)

### Phần đã làm và kết quả kiểm thử

`ae00f9d`, `2856974`, `462870f` đã có trong bản chung qua PR #7. Có SDK Stripe, phiên Checkout, webhook, đối soát, hoàn tiền, API quản trị và lệnh quét. Thử đọc giao dịch quản trị nhận 401 khi chưa đăng nhập, 403 với khách đã đăng nhập và 200 với admin.

### Lỗi và giới hạn hiện tại

**2/50 bài thanh toán đạt, 48 lỗi MySQL 1364**. [taoNguoiDung](../../api/tests/Support/DungDuLieuThanhToan.php#L31) chèn thiếu `ten_dang_nhap`. Có 9 lỗi đối soát, 10 hoàn tiền, 5 kịch bản sự kiện, 9 tạo phiên, 7 quản trị và 8 webhook. Sau khi bổ sung dữ liệu ở bản sao, 50/50 bài đạt với Stripe mô phỏng. [Dịch vụ đơn](../../api/app/Providers/ThanhToanServiceProvider.php) còn dùng lớp mặc định. Compose chưa có tiến trình chạy lịch liên tục.

### Việc còn lại theo thứ tự ưu tiên

1. Tạo tên đăng nhập duy nhất cho từng tài khoản thử, gồm cả admin. Chạy `php vendor/bin/phpunit tests/Feature/ThanhToan` trên DB thử và ghi kết quả mới. Giữ các kiểm tra chữ ký, chống lặp và ràng buộc MySQL.
2. Ghép `DonHangThanhToan` với Công Huy. Cùng Khang chạy lịch `thanh-toan:quet`, thử sự kiện trùng, đảo thứ tự, tiền đến sau hủy và khôi phục sự kiện còn chờ. Đối chiếu số lần chốt đơn và thông báo cho Châu.
3. Dùng Stripe sandbox và đơn VND từ API để kiểm T1–T4. Gửi hai yêu cầu hoàn song song, xác minh một lần hoàn hợp lệ. Giao số liệu thu, hoàn theo kỳ cho Huỳnh và ảnh đã che thông tin cho Châu.

Các đường dẫn API nghiệp vụ dùng tiền tố `/api/v1`. Xem [cách kiểm tra trên MySQL riêng](../04-phan-cong.md#kiem-tra-lai).

</details>

## Kết quả chịu trách nhiệm tại CNM-be

Tách sự kiện khỏi thay đổi nghiệp vụ. Xử lý webhook trùng, trễ, sai thứ tự, đối soát các lần thu, kiểm soát hoàn đồng thời và phục hồi sự kiện chờ.

**Điều kiện nghiệm thu chung** — Phát lại sự kiện theo thứ tự khác vẫn có cùng kết quả cuối. Khoản thu muộn vào đối soát, không mở lại đơn hủy.

### Nhánh và commit của Lê Duy Quốc trên CNM-be

Dùng `featurebe/duyquoc-<chucnang>`. Giữ phần `featurebe/duyquoc-` khi đổi việc. Viết liền tên chức năng bằng chữ thường không dấu, ví dụ `webhook`, `doisoat`, `hoantien`.

Mỗi commit bắt đầu bằng đúng tên nhánh, theo sau là `: ` và nội dung đã làm. Ghi mã yêu cầu ở phần báo cáo và mô tả PR. [Xem quy ước Git](../09-quy-uoc-git.md).

Xem trước mẫu tại gốc repo bằng lệnh sau.

```powershell
node tools/nhom-git.mjs mau duyquoc thongbaotien "Ghép sự kiện thu và hoàn tiền với hàng đợi thư"
```

## Đầu vào và người cần phối hợp

CH chốt thứ tự khóa, cách xác nhận thu, hủy và hết hạn. NC nhận sự kiện thu, hoàn. NH cần thời điểm và tiền chốt. Xác minh quyền tài khoản thử và VND trước 22/12.

<a id="pham-vi"></a>

## Việc phải giao tại BE

Ngày cạnh mã là lịch gốc. Phần in đậm ghi [tiến độ ngày 01/01/2027](#hien-tai). Ô đánh dấu dành cho thành viên tự xác nhận sau khi có minh chứng.

- [x] **BE-DQ-1 · 21–22/12** — **Đã có bằng chứng Sandbox trên máy demo.** Thử SDK Stripe, Checkout VND, URL quay về và webhook bằng CLI. Ánh xạ thanh_toan và su_kien_webhook_stripe. Kiểm khóa duy nhất theo phiên, lần mở và lần chốt. Viết migration bổ sung yeu_cau_hoan_tien và chống hoàn trùng.
- [x] **BE-DQ-2 · 25–27/12** — **Đã xử lý tạo phiên đồng thời và lỗi thiếu cấu hình.** Kiểm chủ đơn, thời hạn và tiền BE. Dùng khóa chống lặp tại DB và Stripe. Tái sử dụng phiên còn mở. Xác minh chữ ký raw body, lưu sự kiện trước 2xx. Khớp đơn, tiền, tiền tệ và kết quả trước khi báo CH.
- [x] **BE-DQ-3 · 28–30/12** — **Đã có ca tiền đến muộn và mất phản hồi, còn kiểm thẻ bị từ chối trên bản chung.** Xử lý thất bại, hết hạn, tiền đến muộn, lặp và đảo thứ tự. Không ghi đè trạng thái đã chốt. Đối soát theo mã thật trước khi mở lại hoặc báo CH trả kho. Ghi cảnh báo lệch.
- [x] **BE-DQ-4 · 31/12–02/01** — **Đã có bằng chứng đối soát và hoàn đồng thời trên Sandbox.** API quản trị lịch sử lần thử, lọc và đối soát. Tạo hoàn toàn phần chống lặp, lưu ID, theo dõi trạng thái chờ hoặc lỗi, đồng bộ kết quả và thông báo NC sau commit.
- [x] **BE-DQ-5 · 02/01** — **Đã có API webhook quản trị và phát lại.** Đặt quyền xử lý lại sự kiện đã xác minh, ghi ai yêu cầu và số lần. Quét sự kiện chờ bị bỏ sót. Giao NH dữ liệu tính thu trừ hoàn theo kỳ.
- [x] **BE-DQ-6 · 27/12–02/01** — **Đã có thư đính chính khi hoàn bị đảo trong thử nghiệm mô phỏng. Chờ xác minh với Châu.** Dùng khóa sự kiện và điều kiện nghiệp vụ riêng. Phục hồi sự kiện đã lưu nhưng job chưa chạy. Tách trạng thái đối soát khi chưa biết kết quả. Đồng bộ tiền đến muộn, chuyển CH và NC đúng một lần sau chốt, lưu bằng chứng trước và sau.

## Trách nhiệm đối chiếu với Word

Các mã dưới đây là trách nhiệm tổng thể của Lê Duy Quốc qua cả hai repo. Ghi quy tắc dữ liệu và quyền. Với chức năng thuần hiển thị, dẫn PR giao diện và ghi lý do không cần API mới.

| Nhóm | Dòng nhận chính | Hạn kiểm chung |
| --- | --- | --- |
| K09 · Thanh toán (Stripe) | Toàn bộ 8 dòng | 30/12 |
| A11 · Quản lý thanh toán | Toàn bộ 11 dòng | 02/01 |
| H02 · Xử lý thanh toán Stripe | Toàn bộ 8 dòng | 30/12 |
| H03 · Xử lý đơn hàng và tồn kho | H03-07 | 30/12 |

<a id="tu-kiem"></a>

## Tình huống phải tự kiểm

- [x] **BE-DQ-T1** — Chữ ký sai bị từ chối. Cùng event hai lần và hai event cho cùng lần thu không chốt hai lần.
- [x] **BE-DQ-T2** — Thu đến sau hủy vào đối soát, không tự giao. Chênh số tiền hoặc đơn khác bị chặn.
- [x] **BE-DQ-T3** — Thử lại cùng khóa sau mất mạng không sinh phiên mới. Hai yêu cầu hoàn cùng lúc chỉ có một lần hợp lệ.

- [x] **BE-DQ-T4** — Chạy bộ sự kiện trùng, đảo thứ tự, khác ID nhưng cùng phiên, lỗi giữa tiếp nhận và xử lý. So trạng thái cuối, số lần thông báo và mã đối soát.

**Bằng chứng cần có** — Chứng cứ Checkout thử VND, log ID rút gọn và trạng thái DB trước/sau từng ca, bản đối chiếu số lần thu và hoàn với Stripe sandbox.

**Phần đưa vào báo cáo chung** — Vẽ ba bên trình duyệt, Laravel, Stripe. Minh họa xác minh webhook, chống lặp, luồng hoàn, trạng thái bất thường và giới hạn môi trường thử. Gửi bản đầu cho NC trước 31/12, bổ sung kết quả thực trước 05/01. Phần viết chung giữa hai phiếu chỉ cần gửi một lần.

<a id="bao-cao"></a>

## Báo cáo cá nhân bắt buộc sau mỗi lần hoàn thành

**Kết quả hiện tại** · [Kiểm tra chung ngày 01/01/2027](#hien-tai). Các dòng kiểm tra chung do người rà soát ghi. Thành viên bổ sung kết quả tự kiểm và người duyệt xác nhận riêng.

Dòng **Kiểm tra chung** ghi nhận kết quả sau tích hợp. Các dòng cũ giữ nguyên bối cảnh khi thành viên tự kiểm. Phần xác nhận ở cuối phiếu dành cho người thực hiện và người duyệt.

Cập nhật ngay trong PR của repo này. Ghi mã việc ở trên và mã dòng Word tương ứng. Mỗi lần giao thêm một dòng mới, giữ lại lịch sử cũ. Nếu bị chặn, ghi việc đang chờ, người hỗ trợ và thời điểm kiểm tra lại. Không đưa khóa dịch vụ, dữ liệu riêng hay thông tin thẻ vào minh chứng.

| Ngày và giờ | Mã việc và yêu cầu | Đã làm gì, tệp thay đổi | PR hoặc SHA BE | Phiên bản FE đã ghép | Kết quả, bằng chứng | Còn vướng và hạn |
| --- | --- | --- | --- | --- | --- | --- |
| 01/01/2027 (UTC+7) | Kiểm tra chung · BE-DQ · K09-01, K09-03, H02 | [Rà soát sau merge](#hien-tai) | `7abc19e` | `e0b9385` | Thiếu khóa trên máy demo. API thử báo 503, hủy đơn vẫn trả tồn. | Cấu hình Sandbox và xác nhận ca đảo hoàn. |
| 31/12/2026 (UTC+7) | Kiểm tra chung · BE-DQ | [Sau khi ghép PR #38](#kiem-tra-3112) | `a6e655f` | `91af4a5` | Bộ kiểm thử thanh toán đạt. Máy phát triển thiếu khóa, hủy khi chưa mở phiên thành công. | Thiết lập Sandbox trên máy demo và đối chiếu kết quả lặp, lỗi thẻ và hoàn. |
| 30/12/2026 (UTC+7) | Kiểm tra chung · BE-DQ · K09, A11, H02 | [Đối chiếu sau merge](#kiem-tra-3012) | `4dd5d5a` | `77d0f7e` | Môi trường thiếu cấu hình trả 503 đúng mã. Truy vấn quản trị trả 200, danh sách trống. | Kiểm thu và hoàn Sandbox, webhook đến muộn và đối soát khác kỳ. |
| 21/12/2026 02:17 (UTC+7) | BE-DQ-1 · H02-01, H03-07 | Thêm `stripe/stripe-php` v24, cổng `CongStripe`. Ánh xạ `thanh_toan`, `su_kien_webhook_stripe`. Migration `yeu_cau_hoan_tien` có UNIQUE trên cột sinh chống hoàn trùng, cột phiên và đối soát, `canh_bao_doi_soat`, `thong_bao_thanh_toan` | `ae00f9d` | — | Migration chạy trên MySQL 8.4 (DB dự án và `shop_xe_dap_test`). Kiểm khóa duy nhất theo phiên, lần mở và lần chốt bằng test | Chưa thử SDK với tài khoản thật, Checkout VND và `stripe listen`. Hạn 22/12 |
| 21/12/2026 02:17 (UTC+7) | BE-DQ-2, BE-DQ-3 · K09-01, K09-05, K09-06, H02-02…H02-07 | `PhienThanhToanService` (chủ đơn, hạn, tiền BE, khóa chống lặp DB và Stripe, tái dùng phiên mở). Webhook xác minh chữ ký raw body, lưu trước 2xx. `XuLyKetQuaThanhToan` khớp đơn, tiền, VND, không lùi trạng thái, tiền muộn vào đối soát | `2856974` | — | Test T1, T2 đạt (mô phỏng). curl trên Apache: ký đúng 200, gửi lại 200 không xử lý lần hai, ký sai 400, route khác vẫn 419 khi thiếu CSRF | Ghép `xacNhanDaThu` với module của CH |
| 21/12/2026 02:17 (UTC+7) | BE-DQ-4, BE-DQ-5, BE-DQ-6 · A11-01…A11-11, H02-08, K09-07, K09-08 | API quản trị danh sách, lọc, tìm mã Stripe, chi tiết, đối soát, hoàn toàn phần chống lặp, lịch sử và xử lý lại webhook (ghi người yêu cầu, số lần). Lệnh `thanh-toan:quet` chạy mỗi phút. Outbox thông báo đúng một lần. `GET /admin/payments/summary` cho NH | `2856974`, `462870f` | — | 73/73 test toàn repo đạt (550 assertion), Pint sạch. Chi tiết trong [tài liệu thanh toán](../12-thanh-toan-stripe.md) | Đối chiếu số lần thu và hoàn với Stripe sandbox. Gửi NC bản đầu phần báo cáo chung trước 31/12 |
| 25/12/2026 · **Kiểm tra chung** | BE-DQ-1–6 · K09, H02, A11 | Đối chiếu PR #7 và bộ thử `462870f` | `7dcdc53` | `7954182` | 2/50 đạt. 48 lỗi do dữ liệu dùng chung. Bản sao sửa tạm đạt 50/50 | Sửa dữ liệu và nối dịch vụ đơn |
| 27/12/2026 · **Kiểm tra chung sau 6 PR** | BE-DQ-1 đến BE-DQ-6 · K09, A11, H02, H03-07 | [Đối chiếu xử lý thanh toán cục bộ và lịch quét](#sau-6-pr) | `d6ff801` | `c274890` | Có ca lặp, đảo thứ tự và khôi phục sau gián đoạn. Chưa thử Stripe Sandbox. | Đo kết quả Sandbox, xác minh lịch và thư. |
| 27/12/2026 (UTC+7) | BE-DQ-3, BE-DQ-4, BE-DQ-6 · H01-03, H01-08, K09-07, H02-08 | Listener `DangKyThuThanhToan` nhận `ThongBaoThanhToanDaGhi`, chỉ gửi `da_thu` và `hoan_tien_thanh_cong`. Khóa thư `<loai>:<ma_thong_bao>`, người nhận đọc lại từ `don_hang.ma_nguoi_dung`, ID đổi sang số nguyên trước `register`. `ThongBaoThanhToan::ghiMotLan` bắt lỗi người nhận sau commit để thông báo giữ `cho_phat` cho lệnh quét. Sửa Pint `DungDuLieuThanhToan.php`, giả hàng đợi `SendMailEvent` trong dữ liệu thử thanh toán. Thêm `ThuThongBaoThanhToanTest` | `featurebe/duyquoc-thongbaotien` trên `54400cf` | — | 44/44 nhóm `ThuThongBaoThanhToanTest\|WebhookStripeTest\|DoiSoatTest\|HoanTienTest\|CheckoutOrderTest`. 64/64 `MailEventDispatcherTest\|ThanhToan`. Toàn repo 349/353, 4 lỗi ngoài phạm vi. Pint sạch trên tệp đã sửa | Châu đăng ký `MailEventSender` và xác nhận Mailtrap. Huỳnh đối chiếu số thu, hoàn |
| 27/12/2026 · **Stripe Sandbox** | BE-DQ-1, BE-DQ-2, BE-DQ-4 · K09-01, K09-05, K09-08, H02-02…H02-08 | Chạy Checkout VND thật, webhook qua `stripe listen`, gửi lại sự kiện, lệnh quét, hai yêu cầu hoàn song song. Không đổi mã nguồn | `featurebe/duyquoc-thongbaotien` | — | 1 lần thu và 1 refund trên Stripe khớp DB 6.430.000 VND. Mỗi kết quả 1 thông báo và 1 thư. Chi tiết trong nhật ký kiểm thử | Mailtrap chờ Châu. Chưa thử chữ ký sai trên sandbox (đã có ở mô phỏng và curl ngày 21/12) |
| 29/12/2026 · **Kiểm tra chung** | BE-DQ-1 đến BE-DQ-6 · rà soát | [ThanhToanController.php](../../api/app/Http/Controllers/ThanhToan/ThanhToanController.php) · Có API thanh toán, đối soát và webhook. Cần kiểm tra lại thu, hoàn và phát lại sự kiện trên đơn mới. | [fe99596](https://github.com/ThoKhang/CNM-be/commit/fe9959600ddc2d364440930539d4f5fe98069aac) | [e2af8a5](https://github.com/ThoKhang/CNM/commit/e2af8a54a985834b8c74ed9f3afad81cc92cdab7) | [Kết quả kiểm tra](#hien-tai) · Pint đạt 268 tệp. PHPUnit đạt 644/644 test với 7.224 lần xác nhận trên MySQL tạm. | Chạy lại Sandbox từ giỏ đến thu và hoàn, chuyển bằng chứng cho Huỳnh và Châu. 30/12 · thu và hoàn |
| 29/12/2026 (UTC+7) | BE-DQ-1, BE-DQ-2 · K09-05, H02-01 | Stripe trả 409 khi hai tab dùng chung khóa chống lặp, trước đây bị coi là từ chối và lần thu thành `that_bai`. Nay là chưa rõ kết quả, trả 202. Yêu cầu bị từ chối không đánh hỏng phiên tab kia đã lưu. Bỏ mã `khong_ap_dung` khỏi mô tả phụ kiện trên Stripe. `CongStripeThat`, `PhienThanhToanService` | `featurebe/duyquoc-doisoat` trên `159ab47` | — | `CongStripeThatTest`, `PhienThanhToanTest`. Hai yêu cầu đồng thời trên Sandbox trả 201 và 202, gọi lại 200 cùng lần thu | — |
| 29/12/2026 (UTC+7) | BE-DQ-3, BE-DQ-4, BE-DQ-5 · A11-06, A11-07, A11-09 | Mất mạng lúc đối soát không xóa dấu `lech`. Hoàn đủ khoản thu trùng hoặc đến muộn thì khép cảnh báo, ghi người xử lý và cho hủy đơn. Stripe báo hoàn thất bại thì mở lại. Đối soát bị Stripe từ chối trả 502 thay cho 500. Lệnh quét ưu tiên giao dịch đối soát lâu nhất. `DoiSoatService`, `HoanTienService`, `CanhBaoDoiSoat`, `QuetThanhToan` | `featurebe/duyquoc-doisoat` trên `159ab47` | — | `DoiSoatSauHoanTest`. Toàn repo 672/672 test, 7.617 lần xác nhận, Pint sạch | Công Huy xác nhận cách xử lý tiền đến muộn · 30/12 |
| 29/12/2026 · **Stripe Sandbox** | BE-DQ-1 đến BE-DQ-6 · K09, A11, H02, H03-07 | Hai đơn mới từ giỏ qua API, mỗi đơn 269.000 VND: đơn A thu rồi hoàn, đơn B tiền đến sau khi hủy rồi đối soát và hoàn | `featurebe/duyquoc-doisoat` trên `159ab47` | — | Hai lần thu và hai lần hoàn trên Stripe khớp DB. Chi tiết trong nhật ký kiểm thử | Huỳnh thống nhất công thức `thuc_thu` khi hoàn khoản không chốt. Châu xác nhận thư: 3 sự kiện còn `cho_xu_ly` |
| 29/12/2026 · **Rà soát sau BE #44** | BE-DQ-1 đến BE-DQ-6 | Đã ghép đối soát #41 và bản sửa thiếu khóa #44 của Khang. Cần kiểm lại Sandbox trên cặp bản mới. | [96a3c46](https://github.com/ThoKhang/CNM-be/commit/96a3c46) | [2c1e769](https://github.com/ThoKhang/CNM/commit/2c1e769) | 93/93 ca của các lớp kiểm thử bên dưới đạt trên MySQL thử. [Chi tiết và cách kiểm](#hien-tai) | Quốc kiểm giao dịch cùng Công Huy, gửi số liệu cho Huỳnh và sự kiện thư cho Châu. Khang kiểm cấu hình môi trường. |
| 30/12/2026 (UTC+7) | BE-DQ-2, BE-DQ-3 · H02-01, K09-01, K09-05 | Sửa bốn lỗi khi mở phiên. Mất phản hồi rồi Stripe trả 401, 403 hoặc `idempotency_error` không còn bị ghi `that_bai`, tránh mở phiên thứ hai và trả kho sớm. Stripe từ chối tra phiên cũ trả 202 thay cho 500. Lần thu bị từ chối dứt khoát được gỡ `chua_ro`, đơn hủy được. Hai khách mở phiên cùng lúc không còn khóa chéo gây 500. `PhienThanhToanService`, `CongStripeThat`, `LoiYeuCauStripe` | `featurebe/duyquoc-kiemthugiaodich` trên `ba03978` | — | Nhóm `ThanhToan\|CheckoutOrderTest` 108/108. Toàn repo 1.100/1.106, 6 ca chat và tri thức hỏng giống hệt trên `develop`. Pint sạch. [Bảng 503, 202, 502 cho FE](../12-thanh-toan-stripe.md) | Khang xem 6 ca chat và tri thức. FE dùng đúng ba nhánh lỗi |
| 30/12/2026 · **Stripe Sandbox** | BE-DQ-1 đến BE-DQ-4 · A11-06 → A11-08, H02-08 | Thu, thẻ bị từ chối, bỏ trang, đối soát, hoàn đồng thời, hoàn thất bại, mất phản hồi và phát lại webhook. Mỗi đơn 269.000 VND | `featurebe/duyquoc-kiemthugiaodich` | — | Khớp Stripe, `summary` và dashboard ngày 30/12. Chi tiết trong nhật ký kiểm thử | Chưa thấy khách quay về trước webhook trên Sandbox (webhook tới trước). Kỳ thu và hoàn khác ngày mới kiểm bằng mô phỏng |
| 31/12/2026 (UTC+7) | BE-DQ-4, BE-DQ-6 · A11-07, A11-08, H02-08, H01-08 | Gửi lại yêu cầu hoàn mà Stripe trả 401, 403 hoặc `idempotency_error` thì giữ `can_kiem_tra`, trước đây ghi nhầm `that_bai` dù tiền có thể đã hoàn. Khoản hoàn đã báo thành công rồi bị đảo sang thất bại thì khách nhận một thư `hoan_tien_that_bai`. Không phát muộn thư hoàn thành công khi khoản hoàn đã thất bại. `HoanTienService`, `DangKyThuThanhToan`, `EventNotification` | `featurebe/duyquoc-hoantien` (`95c22d1`, `3a9c84a`) trên `88e56e0` | `featurefe/duyquoc-hoantien` (`d9cd18f`) | Toàn repo 1.137/1.137 trên MySQL tạm. Pint sạch ở thư mục đã sửa. [Quy tắc hoàn và thư](../12-thanh-toan-stripe.md) | Châu duyệt nội dung thư và thử gửi thật. Huỳnh thống nhất múi giờ của `payments/summary` với dashboard |
| 31/12/2026 · **Stripe Sandbox** | BE-DQ-1 đến BE-DQ-4 · K09-01, K09-03, K09-05, H02-01…H02-08 | Máy phát triển đã có khóa thử và bí mật webhook. Ba đơn từ giỏ, mỗi đơn 269.000 VND: thu và hoàn, thẻ thử 5126, mất phản hồi rồi hủy | `featurebe/duyquoc-hoantien` (`3a9c84a`) | — | Hai thu và hai hoàn trên Stripe khớp DB. Chi tiết trong nhật ký kiểm thử | Stripe chưa đảo khoản hoàn thẻ 5126 sau 25 phút nên thư đính chính mới kiểm bằng mô phỏng |
| 01/01/2027 (UTC+7) | BE-DQ-4 · A11-06, A11-07, H02-08 | `POST /admin/payments/{id}/reconcile` xử lý luôn yêu cầu hoàn `can_kiem_tra`: tìm khoản hoàn trên Stripe, nếu chưa có thì gửi lại cùng khóa. Trước đây trả “khớp” trong khi yêu cầu hoàn vẫn treo. `DoiSoatService`, `HoanTienService` | `featurebe/duyquoc-nghiemthusandbox` (`c99e5ba`) trên `6fdb932` | `featurefe/duyquoc-nghiemthusandbox` (`527da64`) | Ba ca mới trong `HoanTienTest`, một ca hỏng trước khi sửa. Toàn repo 1.240/1.240 trên MySQL tạm, tích hợp 4/4 chạy trước khi sửa. Pint sạch ở thư mục đã sửa | `AdminInventoryConcurrencyTest` có thể hỏng khi chạy lại nhiều lượt trên cùng DB tạm, kể cả ở `6fdb932`. Chạy `down` trước mỗi lượt. Đức Huy xem |
| 01/01/2027 (UTC+7) | BE-DQ-4 · A11-01, H02-08 | Bộ lọc ngày của `GET /admin/payments` và `GET /admin/payments/summary` chuyển từ UTC sang giờ Việt Nam. `summary` trả thêm `mui_gio`. Ngày phải đúng dạng `YYYY-MM-DD`. Dữ liệu vẫn lưu UTC, không có migration. `QuanTriThanhToanController` | `featurebe/duyquoc-nghiemthusandbox` (`6243bab`, `a81edbf`) | `featurefe/duyquoc-nghiemthusandbox` (`a74f7e0`) | Hai ca mới trong `QuanTriThanhToanTest`, ca biên ngày hỏng trước khi sửa. Toàn bộ Unit và Feature 1.242/1.242 trên MySQL tạm, chưa chạy lại nhóm tích hợp. Pint sạch | Không sửa phần Huỳnh. `DashboardMailReplayTest` của Huỳnh còn gửi ngày UTC cho `payments/summary`, nên sẽ hỏng nếu chạy từ 00:00 đến 06:59 giờ Việt Nam (đã thử bằng đồng hồ giả lập). Huỳnh tự cập nhật |
| 01/01/2027 · **Stripe Sandbox** | BE-DQ-1 đến BE-DQ-6 · K09-01, K09-03, K09-05, H02-01…H02-08 | Bốn đơn đã thu và hoàn, hai đơn thử thiếu khóa rồi hủy, mỗi đơn 269.000 VND. Phát lại webhook, đối chiếu Stripe, báo cáo và dashboard | `featurebe/duyquoc-nghiemthusandbox` (`c99e5ba`) | `featurefe/duyquoc-nghiemthusandbox` (`527da64`) | Bốn thu và bốn hoàn trên Stripe khớp DB. Sau đó khoản hoàn thẻ 5126 bị đảo, còn ba hoàn thành công. Chi tiết trong nhật ký kiểm thử | Công Huy, Đức Huy, Huỳnh, Châu đối chiếu đơn, kho, doanh thu và thư |

### Nhật ký kiểm thử trên BE

Ghi rõ API, vai trò, DB và trạng thái ban đầu. Chạy lại với dữ liệu thật trong môi trường thử nghiệm sau khi ghép hai repo. Ghi “mô phỏng” nếu còn dùng mock.

| Mã test và ngày | Điều kiện và thao tác hoặc lệnh | Mong đợi | Thực tế | Đạt, lỗi hoặc chưa chạy | Link bằng chứng |
| --- | --- | --- | --- | --- | --- |
| K09-01 · 01/01/2027 | Mở phiên trên API thử thiếu khóa rồi hủy | Báo chưa sẵn sàng, cho hủy | 503 rồi hủy 200, tồn trở về 6 | Đạt dự phòng, chờ Sandbox | [Kiểm tra chung](#hien-tai) |
| H02-01 · 31/12/2026 | Tạo phiên trên Laravel thử không có khóa | Trả 503 có mã, không giữ khách ở trạng thái chờ | STRIPE_CHUA_SAN_SANG, hủy đơn 200 | Đạt nhánh thiếu cấu hình | [Kết quả chung](#kiem-tra-3112) |
| BE-DQ-T1 · 21/12 | `WebhookStripeTest`, MySQL test, khách đã có lần thử mở. Gửi chữ ký sai, payload bị sửa, cùng event hai lần, `completed` và `async_payment_succeeded` cùng phiên | 400 không lưu. Một dòng sự kiện, một lần chốt, một thông báo | Như mong đợi. `so_lan_xu_ly = 1`, sự kiện thứ hai ghi `khong_doi` | Đạt (mô phỏng Stripe, chữ ký thật) | `php artisan test tests/Feature/ThanhToan` |
| BE-DQ-T2 · 21/12 | `DoiSoatTest`. Đơn `da_huy` rồi nhận `completed`. Phiên trả 1.000 đ cho đơn 6.430.000 đ. Metadata trỏ đơn khác. Thu muộn sau khi lần khác đã chốt | Không mở lại đơn, không chốt, cảnh báo đúng loại | `da_thanh_toan`, `la_giao_dich_chot = 0`, `lech`, cảnh báo `tien_den_muon`, `lech_so_tien`, `lech_don_hang`, `thu_trung` | Đạt (mô phỏng) | Như trên |
| BE-DQ-T3 · 21/12 | `PhienThanhToanTest`, `HoanTienTest`. Stripe tạo phiên nhưng mất phản hồi rồi gửi lại cùng khóa. Hai yêu cầu hoàn khác khóa. Chèn thẳng dòng hoàn thứ hai vào DB | Một phiên Stripe. Một yêu cầu hoàn hợp lệ, lần sau 409 | Một phiên, cùng `ma_thanh_toan`. Lần hai `409 DA_CO_YEU_CAU_HOAN`, DB báo vi phạm UNIQUE | Đạt (mô phỏng, tuần tự). Chưa chạy hai tiến trình song song thật | Như trên |
| BE-DQ-T4 · 21/12 | `KichBanSuKienTest`. 24 hoán vị của 4 sự kiện cùng phiên và gửi lại sự kiện đầu. Lỗi DB giữa tiếp nhận và xử lý. Sự kiện đã lưu nhưng job chưa chạy | Mọi thứ tự cùng kết quả cuối, 1 thông báo, đối soát `khop`. Lệnh quét phục hồi đúng một lần | Cả 24 hoán vị: `da_thanh_toan`, chốt, `khop`, đơn `cho_xac_nhan`, 1 thông báo, 1 lịch sử đơn. Sự kiện lỗi `that_bai` rồi `da_xu_ly` sau lệnh quét | Đạt (mô phỏng) | Như trên |
| BE-DQ-T1–T4 · kiểm tra lại · 25/12/2026 | Đối chiếu nhóm `tests/Feature/ThanhToan` trong kết quả PHPUnit trên MySQL 8.4 | Người dùng hợp lệ trước khi kiểm tra Stripe | 48 bài dừng vì thiếu tên đăng nhập, 2 bài đạt | Lỗi ở dữ liệu thử, chưa thử sandbox | [Dữ liệu thanh toán](../../api/tests/Support/DungDuLieuThanhToan.php#L31) |
| BE-DQ-6 · sau 6 PR · 27/12/2026 | Đối chiếu KichBanSuKienTest trong bộ thử MySQL | Phục hồi sự kiện đã lưu, không chốt hai lần | Các ca mô phỏng đạt, chưa kiểm scheduler chạy liên tục | Đạt cục bộ | [Các ca sự kiện](../../api/tests/Feature/ThanhToan/KichBanSuKienTest.php) |
| BE-DQ-T4 · thư · 27/12/2026 | `ThuThongBaoThanhToanTest`, Docker `compose.cart-test.yaml`, MySQL 8.4 tạm, khách và admin tạo mới, hàng đợi `SendMailEvent` giả. Trả 6.430.000 đ qua webhook, gửi lại cùng event, thêm `async_payment_succeeded`, đặt lại `cho_phat` rồi chạy `thanh-toan:quet` và `phat` tay | 1 thông báo `da_thu`, 1 sự kiện thư `da_thu:<ma_thong_bao>` cho chủ đơn, `so_tien = 6430000`, `VND`, 1 job | Như mong đợi. `du_lieu_an_toan` chỉ có `ma_thong_bao`, `ma_don_hang`, `ma_thanh_toan`, `so_tien`, `don_vi_tien_te` | Đạt (mô phỏng Stripe, chữ ký thật) | `phpunit --filter ThuThongBaoThanhToanTest` |
| BE-DQ-4 · thư hoàn · 27/12/2026 | Như trên. Admin hoàn toàn phần, Stripe `pending`, rồi `refund.updated` `succeeded` gửi hai lần cùng ID và một lần khác ID, phát lại thông báo. Ca riêng: `requires_action` rồi `refund.failed` | Hoàn đang chờ, thất bại hoặc chưa rõ không có thư hoàn. Hoàn thành công: 1 thư `hoan_tien_thanh_cong:<ma_thong_bao>`, chủ đọc từ đơn, `ma_yeu_cau_hoan` là số nguyên | Như mong đợi. Payload thông báo hoàn không có `ma_nguoi_dung`, thư vẫn tới đúng chủ đơn. `soLanTaoHoanThat = 1`. Ca thất bại có `hoan_tien_that_bai` trong outbox nhưng 0 thư | Đạt (mô phỏng) | Như trên |
| BE-DQ-6 · lỗi thư · 27/12/2026 | Lần ghi `su_kien_gui_mail` đầu tiên ném lỗi trong webhook. Chạy `thanh-toan:quet` hai lần. Ca riêng: job thư trả `TemporaryFailure`, `Unknown`, `PermanentFailure`, chạy lại job và lệnh quét | Webhook 200, lần thu vẫn chốt. Thông báo giữ `cho_phat`, quét đăng ký đúng một lần. Lỗi gửi thư không tạo lần thu, phiên Stripe hay lần hoàn mới | Như mong đợi. `da_phat` sau quét, 1 job. Số lần thu, phiên và hoàn trên Stripe giữ nguyên, trạng thái cuối `hoan_tien`, không thư nào `thanh_cong` | Đạt (mô phỏng). Chưa thử Mailtrap và Stripe Sandbox | Như trên |
| Toàn repo · 27/12/2026 | `phpunit --order-by=random --random-order-seed=2712` trên Docker thử | Không lỗi mới | 349/353. 4 lỗi `View [mail.verify-email]`, `[mail.reset-password] not found` trong `EmailVerificationTest`, `PasswordManagementTest` vì entrypoint compose không chép `resources/` | Lỗi môi trường thử, ngoài phạm vi phiếu. Báo Minh Huy | [compose.cart-test.yaml](../../compose.cart-test.yaml) |
| BE-DQ-T1, T4 · **Stripe Sandbox** · 27/12/2026 | Docker dev (`localhost:8080`, MySQL 8.4 `shop_xe_dap`), khóa sandbox test giới hạn quyền, `stripe listen` chuyển webhook. Khách và đơn thử `XD-SBX-DQ-…` 6.430.000 đ. Gọi `PhienThanhToanService` tạo Checkout VND `cs_test_a0j8…`, trả bằng thẻ thử 4242. Lấy lại `checkout.session.completed` từ Stripe, ký bằng `whsec` thật và gửi lại hai lần, chạy `thanh-toan:quet` hai lần sau khi đặt thông báo về `cho_phat` | Chốt một lần, đơn `cho_xac_nhan`, 1 thông báo `da_thu`, 1 thư cho chủ đơn đúng 6.430.000 VND | Lần thu `da_thanh_toan`, chốt, `khop`, PI `pi_3UrG…` `amount_received = 6430000 vnd`. Sự kiện `so_lan_xu_ly = 1`. Quét phát lại (`so_lan_phat = 2`) vẫn 1 thư `da_thu:1` `cho_xu_ly`, 1 job | Đạt (Stripe Sandbox) | Truy vấn `su_kien_webhook_stripe`, `thanh_toan`, `thong_bao_thanh_toan`, `su_kien_gui_mail` |
| BE-DQ-T3, BE-DQ-4 · **Stripe Sandbox** · 27/12/2026 | Như trên. Hai tiến trình gọi `HoanTienService::deNghiHoan` cùng lúc với hai khóa khác nhau (admin thử). Webhook `refund.created`, `charge.refunded` qua `stripe listen`, mỗi sự kiện lấy lại từ Stripe và gửi thêm hai lần | Một yêu cầu hợp lệ, một refund trên Stripe. 1 thông báo và 1 thư `hoan_tien_thanh_cong` cho chủ đơn | Khóa A `201 thanh_cong`, khóa B bị chặn “đã có yêu cầu hoàn”. Stripe có 1 refund `re_3UrG…` `succeeded` 6.430.000 vnd. Lần thu `hoan_tien`. Thư `hoan_tien_thanh_cong:2` có `ma_yeu_cau_hoan = 1` (số nguyên), chủ đọc từ đơn. Tổng 10 sự kiện, mỗi sự kiện xử lý 1 lần | Đạt (Stripe Sandbox, hai tiến trình song song thật) | Như trên, `refunds.list` theo PI |
| Ghi chú Sandbox · 27/12/2026 | Phiên thử quyền khóa (không metadata, đã cho hết hạn) | Ghi cảnh báo, không gắn lần thu | 1 cảnh báo `khong_tim_thay_thanh_toan` cho `cs_test_a047…` | Đúng hành vi | — |
| Mailtrap · 27/12/2026 | Cần SMTP Mailtrap trong `.env` và lớp `MailEventSender` của Châu | Thư tới hộp Mailtrap | Hai thư dừng ở `cho_xu_ly` trong hàng đợi, chưa có bộ gửi | Chưa chạy, chờ Châu | — |
| Sau khi gộp `develop` `d6ff801` · 27/12/2026 | Gộp PR #20–#24 vào nhánh (không xung đột). Docker `compose.cart-test.yaml`, chạy nhóm thanh toán và thư, rồi `phpunit --order-by=random --random-order-seed=2712`, `pint --test` | Không lỗi mới | 84/84 nhóm `ThanhToan\|MailEventDispatcherTest\|CheckoutOrderTest`. Toàn repo 489/489 (5.091 assertion), 4 lỗi `View [mail.*]` trước đó đã hết. Pint chỉ báo `routes/api.php` ngoài phạm vi phiếu | Đạt (mô phỏng) | — |
| H01-03, H01-08 · kiểm tra chung · 28/12/2026 | Chạy ThuThongBaoThanhToanTest và DashboardMailReplayTest trong bộ MySQL tạm | Đăng ký đúng sự kiện, phát lại không làm tăng tiền | 7/7 và 2/2 ca đạt. Giữ kết quả Sandbox 27/12 trong nhật ký gốc | Đạt phần kiểm thử cục bộ, chờ gửi thư | [Ca thông báo](../../api/tests/Feature/ThanhToan/ThuThongBaoThanhToanTest.php) |
| Quản trị · 29/12 | Đọc danh sách thanh toán và webhook | Trả dữ liệu theo quyền | Cả hai API trả 200 | **Đạt** | [QuanTriThanhToanController.php](../../api/app/Http/Controllers/ThanhToan/QuanTriThanhToanController.php) · [Mốc kiểm tra](#hien-tai) |
| Thu và hoàn · 29/12 | Dùng đơn vừa tạo trên Stripe Sandbox | Một thu và một hoàn phù hợp | Không có giao dịch ngoài mới trong đợt này | **Chưa chạy** | [ThanhToanController.php](../../api/app/Http/Controllers/ThanhToan/ThanhToanController.php) · [Mốc kiểm tra](#hien-tai) |
| Bộ thu · 29/12/2026 | `BoDoiChieuThuHoanTest`, MySQL 8.4 tạm. Đặt từ giỏ, hai tab hai khóa, khách quay về trước webhook, gửi lại cùng event, thêm event khác ID, đối soát, retry và lệnh quét | Một phiên, một lần chốt, số liệu trước và sau phát lại giống hệt | Một lần thu, tồn 4 → 3, 1 dòng sổ kho, 1 thư `da_thu`, báo cáo kỳ không đổi. Retry sự kiện đã xong trả `409 DA_XU_LY` | **Đạt** (mô phỏng Stripe, chữ ký thật) | [Bộ đối chiếu](../../api/tests/Feature/ThanhToan/BoDoiChieuThuHoanTest.php) |
| Bộ hoàn · 29/12/2026 | Như trên. Đơn hết hạn bị hủy, tiền về sau, đối soát qua API, hoàn lặp cùng khóa và khác khóa, lỗi DB khi xử lý sự kiện hoàn rồi retry | Không mở lại đơn, không giữ kho lại, một lần hoàn | Đơn `da_huy`, tồn 4 → 3 → 4, 2 dòng sổ kho, 1 refund, 1 thư hoàn. Sự kiện xử lý 2 lần, ghi 1 lượt yêu cầu và người thao tác | **Đạt** (mô phỏng) | Như trên |
| Thu và hoàn · **Stripe Sandbox** · 29/12/2026 | Docker dev, khóa test, `stripe listen`. Đơn A từ giỏ 269.000 đ, hai yêu cầu mở phiên đồng thời, trả bằng thẻ thử 4242 trên trang Checkout. Hai yêu cầu hoàn đồng thời khác khóa. Ký lại và gửi thêm hai lần mỗi sự kiện, chạy lệnh quét | Một thu, một hoàn, phát lại không đổi số tiền | Mở phiên 201 và 202, gọi lại 200. `da_chot`, `khop`. Hoàn một 201, một `409 DA_CO_YEU_CAU_HOAN`. Stripe có 1 refund `succeeded` 269.000 vnd. Mỗi sự kiện `so_lan_xu_ly = 1`. 1 thông báo `da_thu`, 1 `hoan_tien_thanh_cong` | **Đạt** (Sandbox) | Truy vấn `thanh_toan`, `yeu_cau_hoan_tien`, `su_kien_webhook_stripe`, đối chiếu API Stripe |
| Tiền đến muộn · **Stripe Sandbox** · 29/12/2026 | Đơn B. Đặt tay lần thu về `het_han` để mô phỏng BE đóng sớm, khách hủy đơn, sau đó trả bằng thẻ thử trên phiên còn mở. Đối soát rồi hoàn qua API quản trị | Vào đối soát, không mở lại đơn, không giữ kho lại | `tien_den_muon`, `lech`, không chốt, không có thư `da_thu`. Đơn giữ `da_huy`, tồn không đổi. Sau hoàn: `khop`, cảnh báo đã xử lý có người thao tác, không còn trong `bat_thuong` | **Đạt** (Sandbox, bước đóng sớm là mô phỏng) | Như trên |
| Thư · 29/12/2026 | Ba sự kiện thư của hai đơn Sandbox | Thư tới hộp thử | Đã đăng ký đúng một sự kiện mỗi kết quả, dừng ở `cho_xu_ly` | **Chưa chạy** phần gửi, cần worker và SMTP | — |
| Mở phiên · 30/12/2026 | `PhienThanhToanTest`, `CongStripeThatTest`, `DoiSoatTest`, `PhienDongThoiTest`. Thiếu khóa, mất phản hồi rồi 401 hoặc trùng khóa, từ chối tham số trước và sau 24 giờ, phiên và đơn cùng hết hạn, hai tiến trình của hai khách | Thiếu khóa không gửi gì tới Stripe. Chưa rõ thì không mở phiên khác, không hủy | 503 với 0 yêu cầu gửi đi. Chưa rõ trả 202, hủy trả `409 THANH_TOAN_CHUA_RO`, khôi phục nhận lại đúng phiên cũ. Hai khách đều 201, trước khi sửa một khách nhận 500 | **Đạt** (mô phỏng Stripe, MySQL thật) | [Mở phiên](../../api/tests/Feature/ThanhToan/PhienThanhToanTest.php) · [Đồng thời](../../api/tests/Feature/ThanhToan/PhienDongThoiTest.php) |
| Hủy và khác kỳ · 30/12/2026 | `BoDoiChieuThuHoanTest`. Hủy khi Stripe không trả lời rồi khách trả tiền. Thu 23:59:50, hoàn 00:00:10 hôm sau giờ Việt Nam, sự kiện thu đến lại sau hoàn | Giữ kho khi chưa rõ. Dashboard đúng ở kỳ thu, kỳ hoàn và cả hai kỳ | Tồn 3, 1 dòng sổ kho, chốt một lần. Thực thu lần lượt +6.430.000, −6.430.000 và 0. Hoàn đang chờ chưa trừ doanh thu, chưa có thư | **Đạt** (mô phỏng) | [Bộ đối chiếu](../../api/tests/Feature/ThanhToan/BoDoiChieuThuHoanTest.php) |
| Vòng giao dịch · **Stripe Sandbox** · 30/12/2026 | Đơn từ giỏ 269.000 đ. Hai tab đồng thời, thẻ thử 0002 bị từ chối, bỏ trang, mở lại, trả bằng 4242, đối soát, hai yêu cầu hoàn đồng thời. Gửi lại mỗi sự kiện hai lần, một lần ký sai, chạy lệnh quét | Một phiên, một thu, một hoàn | Mở phiên 201 và 202, gọi lại 200 cùng phiên. Từ chối giữ `chua_thanh_toan`. `paid` 269.000 vnd, `khop`. Hoàn 201 và `409 DA_CO_YEU_CAU_HOAN`. 8 lần gửi lại 4 sự kiện không đổi số liệu, `so_lan_xu_ly = 1`, 2 thư. Ký sai 400, không lưu | **Đạt** (Sandbox) | Truy vấn DB và API Stripe |
| Hoàn thất bại · **Stripe Sandbox** · 30/12/2026 | Đơn khác, thẻ thử 5126. Stripe báo hoàn `succeeded`, vài phút sau chuyển `failed` | Trở lại đã thu, không trừ doanh thu | `hoan_tien` rồi về `da_thanh_toan`. Kỳ 30/12 thu 538.000, hoàn 269.000, `summary` khớp dashboard. Thư hoàn thành công đã đăng ký ở lần `succeeded` đầu | **Đạt** (Sandbox) | Như trên |
| Mất phản hồi · **Stripe Sandbox** · 30/12/2026 | Bỏ phản hồi sau khi Stripe tạo phiên, gọi lại bằng khóa sai, đổi email để cùng khóa khác tham số, rồi khôi phục. Đơn khác chưa tới Stripe, gửi lại khi hạn phiên còn 5 phút | Không có phiên thứ hai, kho chỉ trả khi đã rõ | 401 và `idempotency_error` thật đều trả 202, hủy 409. Khôi phục nhận đúng phiên gốc, hủy xong phiên `expired`, kho trả một lần. Đơn còn lại bị từ chối 400, `that_bai`, hủy được | **Đạt** (Sandbox, bước mất mạng là mô phỏng) | Như trên |
| Hoàn chưa rõ · 31/12/2026 | `HoanTienTest`. Khoản hoàn đã tạo nhưng mất phản hồi, gửi lại cùng khóa bị từ chối vì khóa Stripe hoặc trùng khóa, rồi khôi phục và đối soát | Không ghi thất bại, không mở lần hoàn thứ hai | `can_kiem_tra`, khóa khác nhận `409 DA_CO_YEU_CAU_HOAN`. Đối soát nhận lại đúng khoản cũ, 1 lần hoàn. Sai khóa ngay lần gửi đầu vẫn là `that_bai` | **Đạt** (mô phỏng) | [Hoàn tiền](../../api/tests/Feature/ThanhToan/HoanTienTest.php) |
| Hoàn bị đảo · 31/12/2026 | `BoDoiChieuThuHoanTest`, `ThuThongBaoThanhToanTest`. Thu ngày A, hoàn ngày B thành công rồi thất bại, bản `succeeded` cũ đến lại, hoàn lại ngày C | Ngày B không còn khoản hoàn, chỉ tính lần hoàn sau. Kho không đổi. Một thư đính chính | Thực thu A +6.430.000, B 0, C −6.430.000, cả kỳ 0. Thư lần lượt `da_thu`, `hoan_tien_thanh_cong`, `hoan_tien_that_bai`, `hoan_tien_thanh_cong` | **Đạt** (mô phỏng) | [Bộ đối chiếu](../../api/tests/Feature/ThanhToan/BoDoiChieuThuHoanTest.php) · [Thư](../../api/tests/Feature/ThanhToan/ThuThongBaoThanhToanTest.php) |
| Vòng giao dịch · **Stripe Sandbox** · 31/12/2026 | Đơn A từ giỏ 269.000 đ. Hai yêu cầu mở phiên đồng thời, thẻ thử 0002 rồi 4242, hai yêu cầu hoàn đồng thời. Gửi lại 8 sự kiện của ba đơn, mỗi sự kiện hai lần đúng chữ ký và một lần sai, chạy lệnh quét | Một phiên, một thu, một hoàn, phát lại không đổi số liệu | Mở phiên 202 và 200, một lần thu. Từ chối giữ `chua_thanh_toan`. `da_chot`, `khop`. Hoàn 201 và `409 DA_CO_YEU_CAU_HOAN`. Ký sai 400. DB, tồn, thư và báo cáo ngày giữ nguyên | **Đạt** (Sandbox) | Truy vấn DB và API Stripe |
| Mất phản hồi · **Stripe Sandbox** · 31/12/2026 | Đơn C. Xóa mã phiên trong DB để mô phỏng mất phản hồi, gọi lại cùng khóa rồi hủy đơn | Nhận lại phiên cũ, hủy đóng phiên và trả kho một lần | 200, cùng lần thu và cùng phiên. Hủy 200, phiên `expired`, 2 dòng sổ kho | **Đạt** (Sandbox, bước mất mạng là mô phỏng) | Như trên |
| Hoàn bị đảo · **Stripe Sandbox** · 31/12/2026 | Đơn B, thẻ thử 5126. Hoàn rồi chờ Stripe chuyển `succeeded` sang `failed` | Về đã thu, có thư đính chính | Sau 25 phút Stripe vẫn báo `succeeded`. Ngày 30/12 đã thấy trạng thái đảo, khi đó chưa có thư đính chính | **Chưa quan sát được** | Như trên |
| Hoàn bị đảo · **Stripe Sandbox** · kiểm lại 01/01/2027 | Cùng đơn B. Đọc DB và API Stripe sau khi nhận `refund.failed` lúc 20:48 ngày 31/12 | Về đã thu, một cảnh báo, một thư đính chính | Yêu cầu #10 `that_bai` (`expired_or_canceled_card`), lần thu `da_thanh_toan`, cảnh báo `hoan_that_bai` đang mở, một thư `hoan_tien_that_bai`. Ngày 31/12 không còn tính khoản hoàn này | **Đạt** (Sandbox) | Truy vấn DB và API Stripe |
| Vòng giao dịch · **Stripe Sandbox** · 01/01/2027 | Đơn `XD-20270101-DKWR…`. Hai trình duyệt mở phiên cùng lúc, thẻ thử 0002 rồi 4242, đối soát, hai quản trị gửi hoàn cùng lúc | Một phiên, một thu, một hoàn | Mở phiên 201 và 200, cùng mã phiên. Từ chối giữ `chua_thanh_toan`. Một lần thu, `khop`. Hoàn 201 và 409, Stripe có một khoản hoàn | **Đạt** (Sandbox) | Như trên |
| Hoàn chưa tới Stripe · **Stripe Sandbox** · 01/01/2027 | Hai đơn đã thu. Giả lập mất kết nối trước khi gửi hoàn, bấm đối soát trước và sau khi sửa | Đối soát chốt được yêu cầu, không hoàn hai lần | Khóa khác nhận `409 DA_CO_YEU_CAU_HOAN`. Trước khi sửa đối soát trả 200 nhưng vẫn `can_kiem_tra`, lệnh quét xử lý sau 70 giây. Sau khi sửa chuyển `thanh_cong` ngay. Mỗi đơn một khoản hoàn trên Stripe | **Đạt** sau khi sửa (Sandbox, bước mất mạng là mô phỏng) | [HoanTienTest](../../api/tests/Feature/ThanhToan/HoanTienTest.php) |
| Phát lại webhook · **Stripe Sandbox** · 01/01/2027 | 20 sự kiện của năm giao dịch, mỗi sự kiện gửi lại hai lần đúng chữ ký và một lần sai, chạy lệnh quét | Số liệu không đổi | 40 lần 200, 20 lần 400. Lần thu, hoàn, đơn, sổ kho, thư và báo cáo giữ nguyên, `so_lan_xu_ly = 1` | **Đạt** (Sandbox) | Như trên |
| Thiếu khóa · 01/01/2027 | API riêng không có khóa Stripe, hai đơn mới, mở phiên rồi hủy | 503, không có lần thu, trả kho một lần | `503 STRIPE_CHUA_SAN_SANG`, 0 lần thu, hủy 200, mỗi đơn 2 dòng sổ kho | **Đạt** (Laravel thật) | Như trên |
| Doanh thu · 01/01/2027 | Gọi `GET /admin/payments/summary` và `GET /admin/dashboard` trên DB máy demo với cùng tham số ngày: 30/12, 31/12, 01/01 và cả ba ngày | Hai API trả số bằng nhau | Trước khi sửa, ngày 31/12 dashboard ra 1.345.000, 807.000, 538.000 còn `summary` ra 807.000, 538.000, 269.000 do chia ngày theo UTC. Sau `a81edbf`, thu, hoàn, thực thu bằng nhau: 538.000, 269.000, 269.000 · 1.345.000, 807.000, 538.000 · 1.076.000, 807.000, 269.000 · cả kỳ 2.959.000, 1.883.000, 1.076.000. Lần ghi trước của dòng này ép cả hai bên về giờ Việt Nam nên chưa phát hiện lệch | **Đạt** sau khi sửa, chờ Huỳnh đối chiếu | `BaoCaoThanhToan`, `AdminDashboard` |
| Thư thu, hoàn và đính chính · 01/01/2027 | Bảy thư của ba giao dịch Sandbox, gửi qua SMTP tới Mailpit trên máy, chạy mỗi job hai lần | Mỗi thư tới một lần, đúng nội dung | Bảy thư đến, `so_lan_thu = 1`. Thư đính chính nêu đúng mã yêu cầu và 269.000 VND | **Đạt** trên hộp thư cục bộ. Chưa gửi qua Mailtrap | Hộp thư Mailpit |

### Chốt bàn giao

- [x] Đã đính kèm kết quả test MySQL, quyền truy cập, ví dụ request/response và migration hoặc cấu hình cần thêm.
- [x] Đã nêu cách chạy lại, lỗi còn tồn tại và phần ngoài phạm vi.
- [ ] Đã liên kết PR của cả hai repo và cập nhật dòng phụ trách trong bảng kiểm chung sau khi được duyệt.
- [ ] Đã gửi phần PDF, chuẩn bị demo và xác nhận không còn dữ liệu nhạy cảm trong bằng chứng.

| Người xác nhận | Ngày | Phiên bản đã kiểm | Nhận xét, yêu cầu sửa hoặc kết luận |
| --- | --- | --- | --- |
| Lê Duy Quốc | 31/12/2026 | BE `ac54362` · FE `89a1396` | Đã tự kiểm trên MySQL tạm và Stripe Sandbox. Còn thư báo hoàn bị đảo chưa quan sát được trên Sandbox và chưa gửi thư thật |
| Trần Văn Thọ Khang | — | — | Chưa duyệt |
