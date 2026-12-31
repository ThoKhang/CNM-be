# BE-CH · Trần Công Huy

**Giỏ, báo giá, giao dịch đặt, chuyển bước và xử lý hết hạn**  
Backend · Laravel và MySQL · CNM-be · Nhóm 7ae · Giao việc dự kiến ngày 19/12/2026

[Mục lục repo](../README.md) · [Phiếu FE của Trần Công Huy](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/tran-cong-huy.md) · [Phân công](../04-phan-cong.md) · [Bảng kiểm](../07-bang-kiem-yeu-cau.md) · [API](../08-hop-dong-api.md)

| Trường theo dõi | Ghi nhận |
| --- | --- |
| Trạng thái | **[Rà soát 01/01/2027](#hien-tai)** · Đã trả trạng thái đánh giá theo dòng. Kiểm lại ca đổi tài khoản và đối chiếu trả tồn với Quốc, Đức Huy. |
| Người duyệt đề xuất | Lê Duy Quốc (DQ) |
| Tên dùng trên nhánh | `conghuy` |
| Nhánh BE mẫu | `featurebe/conghuy-phiendonhang` |
| Commit và tiêu đề PR mẫu | `featurebe/conghuy-phiendonhang: Kết thúc phiên bị khóa trên API đơn hàng` |
| Giờ dự kiến | 29 giờ BE ở mức cơ sở, tổng hai repo 47–61 giờ |
| Phối hợp trong buổi tới | Châu kiểm đánh giá, Quốc kiểm thu và hoàn, Đức Huy đối chiếu sổ kho. Cùng Khang kiểm lại ca chuyển tài khoản. |
| Mốc cuối | Tự kiểm và cập nhật phiếu trước 05/01/2027, duyệt 06/01, chốt bản nộp 07/01 |

<a id="hien-tai"></a>

## Việc cần làm sau khi ghép develop · 01/01/2027

[FE e0b9385](https://github.com/ThoKhang/CNM/commit/e0b93853d9c9f4d801f4c1e334b291a5affc5b61) · [BE 7abc19e](https://github.com/ThoKhang/CNM-be/commit/7abc19e7396639df264a9ea04dc8730cc0477de1) · [Sáu mã việc BE](#pham-vi) · [Nhật ký và minh chứng](#bao-cao)

**Ước tính chung hai repo · 47/47 mục có luồng chính · 100%.** K10-04 và A10-02 đã qua kiểm tra lại. Còn thử liên thông với thanh toán và kho. Mỗi mục hoàn thành một phần được tính 0,5 điểm. Mức này phản ánh tiến độ kỹ thuật. Nhóm vẫn cần nghiệm thu trên bản demo.

### Đã hoàn thành và kiểm tra

Đã có giỏ hàng, báo giá, tạo đơn, giữ và trả tồn, lịch sử và trạng thái giao. BE 88e56e0 bổ sung `da_danh_gia` trong [OrderQueries](../../api/app/Services/Orders/OrderQueries.php). Dòng đã giao đổi từ false thành true sau 201, lần gửi trùng trả 422. Với SKU GES3-A-M, tồn 6 xuống 5 khi tạo đơn rồi về 6 sau hủy. Mở phiên thanh toán 503 khi thiếu cấu hình không cản trở hủy đơn thử.

Bản BE đã ghép đạt 1.237/1.237 kiểm thử Unit và Feature, cùng 4/4 kiểm thử tích hợp trên MySQL tạm.

### Lỗi hiện tại và việc chưa hoàn thành

**Rủi ro chưa tái hiện ở lần chạy mới.** [Biên bản 8D](../chat/CHAT_8D.md#L118) từng ghi một lần tạo đơn trả 500 do ràng buộc `ngay_cap_nhat >= ngay_tao`. [AccountSessionIsolationTest](../../api/tests/Feature/AccountSessionIsolationTest.php) gọi `freezeSecond()` trước khi tạo SKU. Chênh lệch thời điểm PHP và MySQL là giả thuyết cần xác minh. Bộ chung 01/01 đã đạt.

### Thứ tự xử lý đề xuất

1. **BE-CH-1, 2 và 6 · 01–02/01.** Lặp ca đổi khách trên cùng trình duyệt, nhất là thời điểm chuyển giây. So giờ Laravel, giờ MySQL, ngày tạo và ngày cập nhật biến thể. Nếu xác nhận lệch giờ, tạo SKU trước khi đóng băng hoặc cấp cùng mốc cho dữ liệu thử, giải phóng đồng hồ sau ca. Giữ nguyên ràng buộc SQL. Kiểm khách B không thấy đơn hoặc khóa đặt của A.
2. **BE-CH-4.** Thử hai dòng cùng đơn, đánh giá một dòng rồi đọc lại API khách và admin. Kiểm phép nối theo mã chi tiết đơn nếu cờ cả hai dòng cùng đổi. Lặp gửi ở hai tab, chỉ một bản ghi được tạo.
3. **BE-CH-3, 5 và 6 · 03–04/01.** Cùng Quốc thử hủy, hết hạn, sự kiện thu đến muộn và phát lại. Cùng Đức Huy đối chiếu [OrderLifecycle](../../api/app/Services/Orders/OrderLifecycle.php) với [OrderInventory](../../api/app/Services/Orders/OrderInventory.php). Kiểm một đơn chỉ giữ và trả đúng một lần, không tự mở lại đơn đã hủy. Đối soát khoản thu muộn theo luồng thanh toán.

### Cách kiểm lại và điều kiện bàn giao

Từ `CNM-be`, chạy nhóm kiểm thử trên MySQL tạm của Compose. Dòng cuối chỉ dừng môi trường thử riêng của phiếu này.

```powershell
docker compose -p kt0101ch -f compose.cart-test.yaml run --rm --build api php artisan test --filter "AccountSessionIsolationTest|CheckoutOrderTest|CheckoutConcurrencyTest|AdminInventoryOrderTest|ReviewTest"
docker compose -p kt0101ch -f compose.cart-test.yaml down
```

Ghi số lần chạy và số lần tái hiện 500, kết quả đọc đơn khi đổi tài khoản, tồn trước và sau, số biến động và sự kiện đến muộn. Nếu chưa tái hiện, giữ nguyên nhãn theo dõi.

Trước 05/01, bổ sung vào [nhật ký](#bao-cao) mã việc, SHA hai repo, kết quả thực tế, bằng chứng đã che dữ liệu và việc còn vướng. Khi duyệt ngày 06/01, chạy lại ca trọng tâm trên bản dự kiến chốt 07/01. Đề xuất dành 08–10/01 cho diễn tập và kiểm tra lại lỗi phát sinh.

---

> **Lịch sử đến 31/12/2026.** Các phần bên dưới ghi nhận từng phiên bản cũ. Dùng [việc sau merge ngày 01/01](#hien-tai) để chọn việc tiếp theo hoặc mở [bảng phân công đã cập nhật](#pham-vi).

<a id="kiem-tra-3112"></a>

## Bổ sung trạng thái đánh giá cho từng dòng đơn · 31/12/2026

**Kiểm tra chung trên develop** · [FE 91af4a5](https://github.com/ThoKhang/CNM/commit/91af4a59e3d78cc9103d9beb3c3479f73478a52c) · [BE a6e655f](https://github.com/ThoKhang/CNM-be/commit/a6e655f085c46e37d5db46f7a15f3978d36444bd) · [Sáu mã việc BE](#pham-vi) · [Nhật ký](#bao-cao)

**Ước tính chung FE và BE · 97,9%**. Trong 47 yêu cầu có 45 mục đã có luồng chính, 2 mục một phần và 0 mục chưa tích hợp. Mỗi mục một phần tính 0,5 điểm. Đây là kết quả rà soát kỹ thuật, chưa thay thế nghiệm thu.

**Còn một phần** · K10-04, A10-02.

### Đã hoàn thành và kiểm chứng

- [x] [BE #51](https://github.com/ThoKhang/CNM-be/pull/51) ghi `ngay_giao_hang` khi chuyển sang `da_giao`. [OrderLifecycle](../../api/app/Services/Orders/OrderLifecycle.php#L46) và [kiểm thử vòng đời](../../api/tests/Feature/CheckoutOrderTest.php#L319) đã bao phủ giao theo thứ tự, hủy tay, quá hạn và webhook đến muộn.
- [x] Tạo đơn 201, hủy 200 khi Stripe chưa cấu hình và tồn quay về 6. Worker Compose đã chạy. Job hủy ở DB thử ghi đúng sự kiện `da_huy` qua mailer log.

### Lỗi và việc chưa hoàn thành

[OrderQueries::detail](../../api/app/Services/Orders/OrderQueries.php#L83) chưa cung cấp trạng thái đánh giá từng dòng để FE biết khi nào ẩn nút. Châu đã chặn ghi trùng ở API. Cần bổ sung dữ liệu cho chi tiết đơn, không thay đổi điều kiện ghi đánh giá.

### Các bước xử lý

1. **BE-CH-4.** Cùng Châu thống nhất trường boolean `da_danh_gia` trong từng phần tử `dong`. Truy vấn theo `ma_chi_tiet_don_hang` bằng `EXISTS` hoặc một lần truy vấn cho cả đơn. Không ghép theo mã sản phẩm vì cùng mẫu có thể xuất hiện ở nhiều đơn.

2. Kiểm quyền đọc của chủ và admin như hiện có. Không đưa nội dung nhận xét hay thông tin cá nhân khác vào chi tiết đơn. Nếu trả thêm quyền viết, admin luôn bị tắt. Giao ví dụ JSON chưa giao, đã giao và đã đánh giá cho FE.

3. Bổ sung kiểm thử đơn hai dòng, chỉ đánh giá dòng thứ hai rồi đọc lại. Kiểm chủ khác không truy cập được. Giữ các ca quá hạn, hủy lặp, thu muộn, không trả tồn hai lần, không mở lại đơn và không đăng ký thư trùng.

### Kiểm tra lại và báo cáo

So chi tiết trước và sau POST đánh giá, lịch sử chuyển bước và số lần trả kho. Thử GET sau khi tải lại ở hai vai trò. Đối chiếu sự kiện thư với Châu, khoản thu muộn với Quốc.

Tại `CNM-be`, chạy nhóm kiểm thử trên MySQL tạm riêng. Lệnh `down` cuối chỉ dọn môi trường thử này.

```powershell
docker compose -p velo7chcheck -f compose.cart-test.yaml run --rm --build -T api php artisan test --filter="CheckoutOrderTest|CheckoutConcurrencyTest|ReviewTest|AdminInventoryOrderTest"
docker compose -p velo7chcheck -f compose.cart-test.yaml down
```

Ghi thêm vào [nhật ký](#bao-cao) mã việc, PR hoặc SHA hai repo, dữ liệu thử, kết quả mong đợi và thực tế, minh chứng đã che thông tin riêng và phần còn vướng. Chỉ tự xác nhận các ca đã chạy.

---

<a id="kiem-tra-3012"></a>

## Lịch sử rà soát develop · 30/12/2026

> Các số liệu và ô việc dưới đây thuộc lần kiểm tra trước. Dùng [kết quả sau khi ghép PR #38](#hien-tai) để xác định việc cần làm tiếp.

**Bản đã kiểm tra** · [FE 77d0f7e](https://github.com/ThoKhang/CNM/commit/77d0f7e91b0fcb96ca27398dfc5bda34e287bf02) · [BE 4dd5d5a](https://github.com/ThoKhang/CNM-be/commit/4dd5d5ab4edd21fd49f76081e5abbb1ff9d9d828) · [Phạm vi](#pham-vi) · [Ghi kết quả](#bao-cao)

**Kết quả đã ghi nhận** · [BE #42](https://github.com/ThoKhang/CNM-be/pull/42) đã dùng sổ kho chung. Trong lần thử đặt một xe rồi hủy, tồn GES3-A-M đi từ 6 xuống 5 rồi về 6. Đã tạo sự kiện hủy, còn chờ kiểm tra giao thư.

**Tiến độ chung của Trần Công Huy ở hai repo** · 40/47 mục có luồng chính, 7 mục làm một phần, 0 mục thiếu tích hợp. Ước tính **92,6%** khi mỗi mục một phần tính 0,5 điểm. Đây là số liệu rà soát kỹ thuật, chưa có xác nhận nghiệm thu.

- Đang làm hoặc còn phải kiểm chứng · K08-08, K10-04, A10-02, A10-07 → A10-09, H03-02.

### 1. Bảo vệ luồng đặt và đọc đơn · K08-08, K10-04, A10-02

- [ ] Chạy lại giỏ và mua ngay với [CheckoutService](../../api/app/Services/Orders/CheckoutService.php). Ghi `POST /api/v1/checkout/quote` và `POST /api/v1/orders` trên dữ liệu thử. Kiểm lại địa chỉ, giá, phí, cờ bán, tồn và hiệu lực mã báo giá khi chốt. Ca đã đạt với `GES3-A-M` giữ một xe rồi trả lại khi hủy.
- [ ] Mô phỏng mất phản hồi sau khi ghi đơn. Tra qua `POST /api/v1/orders/lookup`, gửi lại cùng khóa và so số đơn, số lần giữ hàng, số dòng giỏ. Kiểm thêm hai khách mua chiếc cuối. Không thêm quy trình COD chỉ để xử lý lựa chọn đang hiển thị sai bên FE.
- [ ] Tại [OrderQueries](../../api/app/Services/Orders/OrderQueries.php), phối hợp Châu bổ sung hoặc thống nhất cách tra trạng thái đã đánh giá của từng `ma_chi_tiet_don_hang`. Nếu thêm trường, tải theo nhóm dòng của đơn đã kiểm quyền. Thử đơn có hai dòng mới đánh giá một dòng, đơn chưa giao, admin và khách khác. BE vẫn phải kiểm quyền khi ghi đánh giá.

### 2. Hủy quá hạn và đối soát · H03-02

- [ ] Xem [ExpireOrders](../../api/app/Console/Commands/ExpireOrders.php) và [OrderLifecycle](../../api/app/Services/Orders/OrderLifecycle.php#L56). Trên MySQL thử, chuẩn bị đơn chưa tới hạn, đơn hết hạn chưa mở phiên Stripe, đơn có phiên đang mở và đơn vừa nhận thu. Chạy `php artisan don-hang:het-han` hai lần trong môi trường thử, xen một lần hủy tay hoặc webhook.
- [ ] Đơn đủ điều kiện chỉ hủy một lần. Nếu có giao dịch mở, đối soát rồi đọc lại đơn và thanh toán dưới khóa. Khi `THANH_TOAN_CHUA_RO`, chờ kiểm lại cùng Quốc. Không trả kho sớm. So [OrderInventory](../../api/app/Services/Orders/OrderInventory.php) và sổ biến động trước, sau từng lượt để phát hiện cộng tồn hai lần.

### 3. Chuyển trạng thái quản trị · A10-07 → A10-09

- [ ] Gọi `POST /api/v1/admin/orders/{ma}/transition` theo thứ tự xác nhận, đang giao, đã giao. Thử lặp trạng thái, nhảy bước và sai quyền. Đối chiếu [OrderHistory](../../api/app/Services/Orders/OrderHistory.php), tác nhân, mốc giờ và sự kiện gửi thư của Châu. Mỗi chuyển đổi hợp lệ chỉ tạo một lần lịch sử và một sự kiện tương ứng.

### Kiểm tra và bàn giao BE-CH

Chạy trong `CNM-be` với Docker. [Cấu hình kiểm thử](../../compose.cart-test.yaml) dùng MySQL tạm riêng. Lưu kết quả trước khi dừng môi trường thử.

```powershell
docker compose -p kiemch3012 -f compose.cart-test.yaml run --rm --build api php artisan test --filter='CartTest|CartConcurrencyTest|CheckoutOrderTest|CheckoutConcurrencyTest|AdminInventoryOrderTest'
docker compose -p kiemch3012 -f compose.cart-test.yaml down
```

Gửi bảng trước và sau từng tình huống gồm trạng thái đơn, giao dịch, tồn, số biến động và số sự kiện thư. Ghi rõ nhánh thử bằng mô phỏng Stripe. Xác nhận riêng ca quá hạn có webhook đến muộn với Quốc.

Ghi thêm một dòng vào [nhật ký](#bao-cao) với mã yêu cầu, PR hoặc SHA hai repo, ca đạt và ca còn lỗi. Che dữ liệu cá nhân, khóa và thông tin phiên. Theo B05, nếu có thêm thư viện hoặc tài sản, ghi nguồn và cập nhật hướng dẫn cài đặt trong PR.

<a id="kiem-thu-danh-gia-don"></a>

### Kết quả thực hiện trên nhánh `featurebe/conghuy-danhgiadonhang`

| Ca kiểm tra | Kết quả trên MySQL 8.4 thử |
| --- | --- |
| Báo giá và đặt đơn · K08-08 | `GES3-A-M` có giá 8.490.000 ₫, phí 30.000 ₫ và tổng 8.520.000 ₫. Đổi địa chỉ, đổi số lượng hoặc dùng báo giá hết hạn trả 409 trước khi giữ kho. Gửi cùng khóa hoặc tra lại sau khi tạo trả đúng mã đơn. Hai khách tranh chiếc cuối chỉ tạo được một đơn. |
| Chi tiết đơn và đánh giá · K10-04, A10-02 | Chi tiết trả `da_danh_gia` theo `ma_chi_tiet_don_hang`. Hai dòng của cùng sản phẩm có thể lần lượt ở trạng thái `true` và `false`. Khách khác đọc đơn trả 404. API chặn đánh giá của Admin và của khách khi đơn chưa giao. |
| Hết hạn và webhook · H03-02 | Đơn chưa tới hạn giữ nguyên. Đơn quá hạn có giao dịch chưa rõ vẫn giữ hàng tới khi đối soát được. Webhook thu đến muộn sau khi hủy giữ đơn ở `da_huy`, không chốt khoản thu cho đơn đó. Sổ ghi một lần giữ và một lần trả, cùng một sự kiện thư hủy. |
| Chuyển bước · A10-07 → A10-09 | Từ xác nhận đến đã giao, mỗi bước ghi đúng người thực hiện và một sự kiện thư. Gửi lặp cùng bước từ Admin thứ hai trả 200 với trạng thái hiện tại. Nhảy bước hoặc gửi lại bước cũ trả 409. Khách gọi API chuyển bước trả 403. |

**45/45 PHPUnit đạt với 878 lượt xác nhận**, chạy các nhóm giỏ, đặt, cạnh tranh SKU, tồn theo đơn, phát lại thanh toán và đánh giá. Pint đạt cả 4 tệp PHP thay đổi. Các tình huống hết hạn, đối soát và webhook dùng Stripe giả lập. [Kiểm thử đơn](../../api/tests/Feature/CheckoutOrderTest.php) · [Kiểm thử đánh giá](../../api/tests/Feature/ReviewTest.php)

---

> **Lịch sử trước lần kiểm tra này** · Các ghi chú dưới đây phản ánh phiên bản tại thời điểm ghi. Dùng [kết quả mới nhất](#hien-tai) để xác định thứ tự xử lý.

<a id="ra-soat-2912"></a>

## Sau khi ghép BE #44 · 29/12/2026

**Bản develop** · FE [2c1e769](https://github.com/ThoKhang/CNM/commit/2c1e769) · BE [96a3c46](https://github.com/ThoKhang/CNM-be/commit/96a3c46) · [Sáu mã việc](#pham-vi) · [Ca tự kiểm](#tu-kiem) · [Nhật ký](#bao-cao)

| Đã xong chức năng chính | Còn một phần hoặc chờ kiểm chứng | Chưa có bản tích hợp hoặc bằng chứng |
|---|---|---|
| `BE-CH-1`, `BE-CH-2`, `BE-CH-3`, `BE-CH-4`, `BE-CH-6` | `BE-CH-5` | — |

**Đã làm và kiểm chứng.** [BE #42](https://github.com/ThoKhang/CNM-be/pull/42) gọi `ghiBienDong` và đăng ký bốn thư trạng thái. Giỏ, báo giá, giữ tồn, tra lại theo khóa, hủy và mua lại hoạt động. Sau #44, hai lần hủy cùng đơn đều trả 200, đúng một lần trả hàng và một sự kiện `da_huy`.

**Lỗi và phần chưa hoàn thành.** Không còn lỗi 500 ở ca tạo lần thu đầu tiên khi thiếu khóa. Hủy nhận 409 khi kết quả thu chưa rõ là hành vi bảo vệ đơn. Cần phân biệt tình huống đó với đơn chưa hề mở giao dịch và kiểm cùng Quốc trên Sandbox.

### Việc cần làm tiếp

1. **30/12 · Tái hiện ba nhánh trong [CheckoutOrderTest.php](../../api/tests/Feature/CheckoutOrderTest.php).** Tạo đơn giữ một xe rồi mở thanh toán thiếu khóa. Thử hủy hai lần với đơn A. Để đơn B quá hạn và chạy `don-hang:het-han` hai lần trên dữ liệu thử. Từng đơn chỉ có một dòng `tra_hang` và một thư hủy.
2. **Kiểm trường hợp chưa rõ.** Mô phỏng Stripe tạo phiên rồi mất phản hồi. Trong [OrderLifecycle.php](../../api/app/Services/Orders/OrderLifecycle.php) đối soát trước khi khóa, đọc lại đơn và giao dịch trong giao dịch DB. Khi chưa rõ, giữ hàng. Khi xác minh đã thu, lệnh hết hạn phải giữ đơn chờ xác nhận.
3. **30–31/12 · Phiên đến muộn.** Cùng Quốc phát lại sự kiện thu sau hủy và trong lúc xử lý hết hạn. Nếu có sai lệch, đối chiếu khóa yêu cầu, mã phiên, lịch sử đơn và [OrderInventory.php](../../api/app/Services/Orders/OrderInventory.php). Dùng một đường ghi sổ chung, không cộng trả thủ công.
4. **02/01 · Chứng cứ thư.** Dùng đơn đi đủ xác nhận → đang giao → đã giao và đơn khác để hủy. Trong [OrderHistory.php](../../api/app/Services/Orders/OrderHistory.php) đối chiếu mỗi dòng chuyển bước với một sự kiện. Giao mã đã che cho Châu kiểm kết quả gửi.

### Kiểm tra trước khi báo hoàn thành

36/36 ca của các lớp kiểm thử bên dưới đạt trên MySQL thử. Chạy từ `CNM-be` với Docker. Lệnh dùng MySQL thử riêng.

```powershell
docker compose -p phieuch44 -f compose.cart-test.yaml run --rm -T --build api php artisan test --filter="CheckoutOrderTest|CheckoutConcurrencyTest|CartTest|CartConcurrencyTest"
docker compose -p phieuch44 -f compose.cart-test.yaml down
```

**Điều kiện đạt.** Nộp bảng đối chiếu mã đơn, bước trước và sau, số tồn, sự kiện thư. Một SKU cuối chỉ cấp cho một khách, thao tác lặp không phát sinh thêm giữ, trả hoặc thư.

Ghi kết quả thực tế vào [nhật ký](#bao-cao) kèm hai mã commit và bằng chứng đã che dữ liệu. Gửi bản thảo cho Châu ngày 31/12, hoàn tất tự kiểm trước 05/01/2027, duyệt chéo 06/01 và chốt nội bộ 07/01.

> **Lịch sử trước BE #44.** Các nhận xét và việc dự kiến trong những lần rà soát bên dưới phản ánh phiên bản khi đó. Dùng [mục hiện tại](#hien-tai) và [sáu mã việc đã cập nhật](#pham-vi) để giao việc tiếp.

## Kết quả triển khai và kiểm thử trước BE #44

| Mã việc | Kết quả trên bản làm việc |
| --- | --- |
| BE-CH-1, BE-CH-2 | Đã kiểm tra đặt từ một phần giỏ, mua ngay, giá đổi, gửi lại cùng khóa, và quyền tra đơn theo chủ. |
| BE-CH-3, BE-CH-4 | Đăng ký thư khi đơn được xác nhận, đang giao, đã giao hoặc hủy. Bản ghi thư cùng giao dịch với lịch sử đơn. Hàng đợi gửi sau khi giao dịch thành công. Gửi lặp chuyển trạng thái chỉ có một bản ghi thư cho bước đó. |
| BE-CH-5, BE-CH-6 | Giữ và trả tồn qua `InventoryMovementService`, cùng giao dịch với đơn. Đã kiểm tra lỗi khi ghi sổ SKU thứ hai, hai khách tranh chiếc cuối, hủy lặp và hai thứ tự xử lý webhook với tác vụ hết hạn bằng Stripe giả lập. |

**Kiểm thử tự động** · 654 bài PHPUnit đạt với 7.498 lượt xác nhận trên MySQL thử nghiệm. Pint đạt cả bốn tệp PHP thay đổi. Cần đối chiếu thu, hoàn và thư trên Stripe Sandbox và Mailtrap trong lượt bàn giao của nhóm.

## Lịch sử rà soát ngày 29/12/2026 trước BE #44

[Việc được giao](#pham-vi) · [Ca tự kiểm](#tu-kiem) · [Báo cáo và kiểm thử](#bao-cao) · [Cách chạy lại](../04-phan-cong.md#chay-lai)

**Việc dự kiến ở mốc cũ** · Nối sổ kho và thư theo trạng thái, sau đó thử hủy lặp và webhook muộn. **Mốc phối hợp dự kiến** · 30/12 · đơn, 02/01 · thư.

| Phần rà soát | Kết quả |
| --- | --- |
| Đã thực hiện và kiểm tra | Giỏ, báo giá, tạo đơn, tra lại và xử lý yêu cầu lặp đã hoạt động trên dữ liệu thử. Hủy thiếu lý do bị từ chối. Hủy hợp lệ hai lần chỉ hoàn một lần. |
| Lỗi hoặc phần chưa đủ bằng chứng | Đơn hủy không phát sinh thêm sự kiện thư trong lần thử. OrderInventory còn tự ghi sổ kho song song với cách ghi của Đức Huy. Chưa có bằng chứng ghi trùng trong ca đã chạy. |
| Phiên bản kiểm tra | FE [e2af8a5](https://github.com/ThoKhang/CNM/commit/e2af8a54a985834b8c74ed9f3afad81cc92cdab7) · BE [fe99596](https://github.com/ThoKhang/CNM-be/commit/fe9959600ddc2d364440930539d4f5fe98069aac). Kiểm tra trên mã đã ghép từ trước, không có PR mới của thành viên ở repo này trong đợt 9 PR. |

### Hướng dẫn sửa và kiểm tra lại

[CheckoutRequest.php](../../api/app/Http/Requests/CheckoutRequest.php) · [OrderInventory.php](../../api/app/Services/Orders/OrderInventory.php) · [InventoryMovementService.php](../../api/app/Services/Inventory/InventoryMovementService.php) · [MailEventDispatcher.php](../../api/app/Services/MailEventDispatcher.php)

1. Trong CheckoutOrderTest, bao phủ cả giỏ chọn một phần và mua ngay. Gửi lại đúng mã ý định sau khi mất phản hồi, kiểm tra một mã đơn, tổng từ báo giá và giỏ chỉ mất các dòng đã mua. B phải tra đơn A ra 404.
2. Trong giao dịch giữ hoặc trả hàng, khóa theo thứ tự SKU ổn định. Cập nhật tồn rồi gọi `ghiBienDong` của Đức Huy một lần. Thay đoạn chèn sổ riêng, giữ liên kết dòng đơn và khóa chống lặp. Thử rollback ở giữa hai SKU.
3. Tại nơi chuyển trạng thái thành công, đăng ký đúng một sự kiện cho từng bước `da_xac_nhan`, `dang_giao`, `da_giao`, `da_huy`. Ghi sự kiện cùng giao dịch và chỉ đẩy job sau commit. Không phát lại khi nhận cùng yêu cầu.
4. Thử `POST /admin/orders/{ma}/transition` theo từng bước với quản trị viên. Chặn nhảy bước và hủy sau giao. Phối hợp Quốc mô phỏng thanh toán đến sau khi đơn hết hạn, đối chiếu tồn, tiền và nhật ký thư.

**Điều kiện bàn giao** · Chụp mã đơn đã che và đối chiếu tồn 4 → 3 → 4, đúng một giu_hang và một tra_hang. Thử cả nhánh giao thành công và nhánh hủy riêng. Yêu cầu lặp không tăng số thư.

**Kiểm tra chung ngày 29/12** · Pint đạt 268 tệp. PHPUnit đạt 644/644 test với 7.224 lần xác nhận trên MySQL tạm. Đường dẫn API nghiệp vụ dùng tiền tố `/api/v1`.

**Phạm vi [nhật ký](#bao-cao)** · Các ca tích hợp tài khoản, đơn, thư và chat ghi theo lượt sau 9 PR (`aa4b193` và `bc2e99c`). Lượt sau hai bản sửa kiểm tra lại trang chủ, bộ lọc, ảnh và bộ test tự động. Các bước còn thiếu ở trên là hướng dẫn cho lần chạy tiếp theo.

<a id="moc-2812"></a>

<details>
<summary>Lịch sử ngày 28/12 · dùng để so sánh với kết quả mới</summary>

## Cập nhật ngày 28/12/2026

[Việc được giao](#pham-vi) · [Ca tự kiểm](#tu-kiem) · [Báo cáo và kiểm thử](#bao-cao)

**Đã kiểm chứng.** [CheckoutService](../../api/app/Services/Orders/CheckoutService.php) đã tạo đơn 15.020.000 đ từ xe 14.990.000 đ và phí 30.000 đ. Gửi lại cùng khóa cho cùng mã đơn. Cả mua ngay và đặt giỏ đều giữ một xe, hủy trả đúng một xe. Đã có kiểm thử chủ đơn, chuyển bước và tranh chiếc cuối.

**Còn hai điểm tích hợp.** [OrderInventory](../../api/app/Services/Orders/OrderInventory.php) ghi lịch sử riêng dù Đức Huy đã có dịch vụ dùng chung. [OrderHistory](../../api/app/Services/Orders/OrderHistory.php) phát `OrderStatusChanged` sau khi giao dịch hoàn tất, chưa thấy lớp nhận sự kiện này đăng ký thư. Trên máy kiểm tra chưa thấy scheduler trong Docker. Lỗi dừng ở trang xác nhận thuộc bước nối FE.

### Thứ tự xử lý đề xuất

1. **28–29/12 · BE-CH-1, 2, 6.** Giao cho FE hai mẫu dữ liệu giỏ và mua ngay, báo giá, mã đơn hiển thị và cách tra theo khóa từ [OrderController](../../api/app/Http/Controllers/Api/V1/OrderController.php). T1–T2 gửi lại cùng nội dung, đổi nội dung cùng khóa, hết tồn một trong hai dòng. Kỳ vọng lần lượt trả đơn cũ, 409 và không ghi dở giỏ, kho, đơn.
2. **29/12 · BE-CH-3, 6.** Gọi dịch vụ sổ kho của Đức Huy ngay trong giao dịch thay đổi tồn, bỏ ghi trùng. Dùng ID lịch sử chuyển bước để đăng ký một sự kiện cho mỗi lần xác nhận, đang giao, đã giao hoặc hủy. Bàn giao chủ đơn và mã cho Châu, tránh phát lại thư thu hoặc hoàn của Quốc.
3. **30/12 · BE-CH-4, 5.** Với T3–T4 chạy hai kết nối MySQL mua chiếc cuối, rồi cho webhook và `don-hang:het-han` đến gần nhau. Khóa và đọc lại trạng thái sau đối soát. Lưu kết quả cả hai thứ tự, kiểm một lần thu, tối đa một lần trả tồn, tài khoản khác không đọc được đơn. Chạy lại khi scheduler đã hoạt động.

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
| `BE-CH-1` · Giỏ hàng | **Đã làm** | Có kiểm tra chủ giỏ, gộp cùng SKU, giới hạn theo tồn, chọn từng dòng hoặc chọn tất cả và tính tổng phần chọn. |
| `BE-CH-2` · Báo giá và tạo đơn | **Đã làm** | Có báo giá, tạo đơn, kiểm giá và tồn, lưu thông tin lúc mua, giữ hàng và chỉ xóa dòng đã mua khỏi giỏ. |
| `BE-CH-3` · Xác nhận thu | **Một phần** | Có `xacNhanDaThu`, quyền truy cập và lịch sử trạng thái. Minh Huy đã sửa hai lỗi phiên liên quan. Còn ghép sự kiện thư sau giao dịch. |
| `BE-CH-4` · Chuyển trạng thái | **Đã làm** | Có đọc đơn, hủy, mua lại, chuyển trạng thái, kiểm tra quá hạn và trả tồn. Có kiểm thử xác nhận, giao và hoàn tất đơn đã thanh toán. |
| `BE-CH-5` · Hết hạn và thanh toán | **Một phần** | Đã thử sự kiện thanh toán đến muộn sau hết hạn. Cần kiểm tra trường hợp sự kiện và lệnh hủy quá hạn chạy đồng thời. |
| `BE-CH-6` · Giữ và trả kho | **Một phần** | Đã có tra đơn theo khóa, giữ và trả kho. Cần thống nhất một nơi ghi biến động với Đức Huy. |

### Lỗi và phần còn vướng

**Hai lỗi phiên đã đóng.** Sau [BE #21](https://github.com/ThoKhang/CNM-be/pull/21), [AuthSessionTest](../../api/tests/Feature/AuthSessionTest.php#L143) đạt 21/21, gồm đơn khách và quản trị. Không cần sửa lại middleware theo hướng dẫn ở mốc `170ac29`. Pint chỉ còn lỗi import trong route chung do Minh Huy phối hợp Đức Huy xử lý.

**Rủi ro tích hợp.** [OrderInventory](../../api/app/Services/Orders/OrderInventory.php) còn ghi lịch sử riêng bên cạnh [dịch vụ kho](../../api/app/Services/Inventory/InventoryMovementService.php). Cần kiểm sau khi hợp nhất. [CheckoutOrderTest](../../api/tests/Feature/CheckoutOrderTest.php) đã có ca sự kiện đến muộn sau hủy, nhưng tình huống webhook đến đúng lúc quét hết hạn còn phải thử đồng thời. Chưa có bằng chứng đơn bị trừ tồn hai lần.

### Việc cần làm tiếp và cách kiểm tra

1. `BE-CH-1`, `BE-CH-2`, `BE-CH-6` · Bàn giao ví dụ `POST /checkout/quote`, `POST /orders` và `POST /orders/lookup` cho FE, giao một đơn còn hạn cho Quốc. T1 gửi lại cùng khóa và nội dung sau khi đã bỏ dòng giỏ vẫn trả đơn cũ. Nội dung khác với cùng khóa phải bị từ chối.
2. `BE-CH-6` · Cùng Đức Huy giữ một đường ghi biến động trong cùng giao dịch với đơn. Chạy T2 và [ca hai khách đặt chiếc cuối](../../api/tests/Feature/CheckoutConcurrencyTest.php). Thử lỗi ghi sổ giữa chừng, toàn bộ đơn, báo giá, giỏ và tồn phải trở về trước giao dịch.
3. `BE-CH-4`, `BE-CH-5` · Chạy T3, T4 với Quốc và Khang trên DB thử. Cho thông báo thu đến khi `don-hang:het-han` đang xử lý. Sau đối soát, khóa và đọc lại đơn, xử lý xung đột bằng 409. Một lần thu chỉ chốt một lần, một lần hủy hợp lệ chỉ trả tồn một lần.
4. `BE-CH-3` · Phát sự kiện xác nhận, đang giao, đã giao và hủy sau khi giao dịch thành công. Cùng Châu kiểm lại lúc hoàn tác và khi xử lý lại. Giao một đơn đã giao có hai dòng cho phần đánh giá.

Sau khi làm xong, ghi kết quả thực tế vào [báo cáo cá nhân](#bao-cao) theo đúng mã việc và ca đã chạy. Đính kèm lệnh thử, phản hồi và dữ liệu trước, sau trên môi trường thử. Ghi rõ phần còn chờ và che thông tin riêng.

</details>

<a id="sau-pr-18"></a>

<details>
<summary>Lịch sử kiểm tra từ 25/12 đến trước đợt ghép 6 PR · Xem để đối chiếu</summary>

Các hướng dẫn trong phần này gắn với phiên bản cũ. Dùng [kết quả mới nhất](#hien-tai) để chọn việc tiếp theo.

## Phân công tại thời điểm 27/12/2026 · BE `170ac29`

### Sửa phiên trước khi ghép email · H04-01, H04-02

1. Trong [AuthSessionTest::protectedRoutes](../../api/tests/Feature/AuthSessionTest.php#L135), thêm hai dòng vào bộ dữ liệu của `test_lock_ends_existing_session_on_next_request`. Chạy lại bộ này trước khi sửa để xác nhận lỗi.

   ```php
   'orders' => ['/api/v1/orders', 'user'],
   'admin.orders' => ['/api/v1/admin/orders', 'admin'],
   ```

2. Sửa **cả hai nhóm** trong [routes/api.php](../../api/routes/api.php#L38). Đặt [EnsureUserIsActive](../../api/app/Http/Middleware/EnsureUserIsActive.php) sau `auth:sanctum`, trước [EnsureOrderAccess](../../api/app/Http/Middleware/EnsureOrderAccess.php). Giữ tham số admin, quyền token, điều kiện chủ đơn và các route thanh toán hiện có.

   ```php
   ['auth:sanctum', EnsureUserIsActive::class, EnsureOrderAccess::class]
   ['auth:sanctum', EnsureUserIsActive::class, EnsureOrderAccess::class.':admin']
   ```

3. Với từng vai trò, đăng nhập bằng tài khoản thử, khóa tài khoản rồi gọi đường dẫn tương ứng. Kiểm tra 403 có `request_id`, mã phiên thay đổi. Mở khóa và dùng cookie cũ gọi `GET /api/v1/me` phải trả 401. Đăng nhập mới phải truy cập lại được. Kiểm riêng khách còn hoạt động gọi API quản trị bị từ chối nhưng phiên khách vẫn hợp lệ.
4. Bản sao trước khi sửa đạt 14/16. Lần thử middleware trước đó đạt 16/16 trên bản sao. Chạy lại trên nhánh thật và ghi SHA. Chạy cùng `CheckoutOrderTest`, `CheckoutConcurrencyTest` và các bài giỏ để xác nhận quyền và tồn kho. Chỉnh định dạng `routes/api.php` và `tests/Support/CartDatabaseTestCase.php` theo Pint.

### BE-CH-3, 4, 6 · Bốn thư trạng thái đơn

- [OrderHistory::record](../../api/app/Services/Orders/OrderHistory.php) lưu `ma_lich_su` rồi phát [OrderStatusChanged](../../api/app/Events/OrderStatusChanged.php) sau commit. Chốt với Châu một điểm đăng ký cho mỗi thay đổi. Ưu tiên ghi ý định gửi cùng giao dịch lưu lịch sử. Nếu dùng listener sau commit, phải có cách đọc lại lịch sử chưa xử lý.
- Ánh xạ `da_xac_nhan`, `dang_giao`, `da_giao`, `da_huy` sang H01-04 đến H01-07. `cho_xac_nhan` sau khi đã thu là bước chờ quản trị xác nhận. Tránh gửi nhầm thư xác nhận đơn ở bước này. Dùng mã lịch sử và chủ đơn làm khóa ổn định. Kiểm kiểu số nguyên trước khi truyền ID cho dispatcher.
- Thử phát lại cùng bản ghi lịch sử và hủy hai lần. Ghi số thư, số dòng giữ/trả, trạng thái cuối và số lượng tồn. Lỗi gửi thư không được làm quy trình tạo đơn chạy lại. Dùng [dịch vụ sổ kho chung với Đức Huy](truong-duc-huy.md#sau-pr-18) để tránh hai nơi cùng ghi.

[Phân công sau PR #18](../04-phan-cong.md#kiem-tra-lai) · [Lệnh kiểm tra và cách ghi bằng chứng](../04-phan-cong.md#chay-lai). Ghi kết quả mới vào nhật ký BE cuối phiếu. Các mốc cũ dùng để đối chiếu.

## Kết quả trên nhánh `featurebe/conghuy-dathang`

- **BE-CH-1, 2, 6** — Sửa dữ liệu test giỏ bị trùng và cấu hình mật khẩu MySQL test. [CheckoutService](../../api/app/Services/Orders/CheckoutService.php) tạo báo giá cho giỏ và mua ngay, lưu bản chụp địa chỉ và giá, xử lý khóa chống lặp và khóa SKU trước khi giữ hàng. Cập nhật tồn, lịch sử kho và các dòng giỏ đã mua trong cùng giao dịch.
- **BE-CH-3, 4, 5** — [API đơn hàng](../../api/routes/api.php) hỗ trợ xem, lọc, tra lại theo khóa đặt, mua lại, hủy và chuyển trạng thái quản trị. [OrderHistory](../../api/app/Services/Orders/OrderHistory.php) thực hiện hợp đồng xác nhận thu với DQ và phát sự kiện trạng thái sau commit. Scheduler đối soát đơn hết hạn. Khi hủy đơn đã thu, backend lưu yêu cầu hoàn để tác vụ thanh toán gửi sang Stripe sau commit.
- [CheckoutOrderTest](../../api/tests/Feature/CheckoutOrderTest.php) kiểm gửi lặp, sai chủ, giá đổi, mua ngay và mua lại, hoàn tác khi ghi sổ lỗi, hoàn tiền khi hủy, webhook đến muộn và các bước quản trị. [CheckoutConcurrencyTest](../../api/tests/Feature/CheckoutConcurrencyTest.php) dùng hai kết nối MySQL để tranh chiếc cuối. Toàn bộ PHPUnit đạt **155 bài, 1.365 assertions**. Docker Compose phát hiện cả lịch hết hạn đơn lẫn lịch đối soát thanh toán.

Luồng đặt hàng để đưa vào báo cáo chung.

```mermaid
flowchart LR
    A[Báo giá] --> B[Kiểm lại giá và khóa SKU]
    B --> C[Lưu đơn, giữ tồn và ghi sổ]
    C --> D[Stripe xác nhận đã thu]
    D --> E[Xác nhận, giao và hoàn tất]
    C --> F[Đối soát khi hủy hoặc hết hạn]
    F --> G[Trả tồn một lần và ghi yêu cầu hoàn nếu đã thu]
```

Lịch sử kho đang ghi trực tiếp theo lược đồ hiện tại. Các ca thanh toán dùng Stripe mô phỏng. Còn chờ tích hợp giao diện, thử Stripe Sandbox và người duyệt xác nhận các dòng nghiệm thu. [Ví dụ request và hướng dẫn kiểm thử](../08-hop-dong-api.md#chạy-và-thử-api-đơn-hàng)

## Kết quả kiểm tra chung ngày 25/12/2026

[FE `7954182`](https://github.com/ThoKhang/CNM/commit/7954182a56bd5edeb4b97c36b7d2a4c8838088a1) · [BE `7dcdc53`](https://github.com/ThoKhang/CNM-be/commit/7dcdc53fb4e7caf81be3614a5fa9990a85d3c072) · [Việc của tôi ở cả hai repo](../11-cong-viec-tung-thanh-vien.md#ch)

### Phần đã làm và kết quả kiểm thử

Từ `d0b21d9` đến `207356d` đã có [dịch vụ giỏ](../../api/app/Services/Cart/CartService.php), chọn dòng, tổng tiền, xác nhận giỏ, kiểm thử đồng thời, [Postman và tài liệu](../cart/). Trên MySQL thử, thêm SKU 101 trả 201, SKU 102 hết hàng trả 409, giỏ của khách khác vẫn trống. `CartTotalsTest` đạt 2/2, `CartAccessTest` 10/10, `CartConcurrencyTest` 2/2 và `CartTest` 17/21.

### Lỗi và giới hạn hiện tại

**4 lỗi MySQL 1062** trong `CartTest`. Mỗi lần gọi `sku()` ở [CartDatabaseTestCase.php](../../api/tests/Support/CartDatabaseTestCase.php#L36) lại tạo danh mục gốc “Xe đạp”. Khi một bài tạo nhiều SKU, MySQL từ chối lần chèn tiếp theo vì tên danh mục gốc phải duy nhất. Một lỗi cấu hình riêng khiến [Compose kiểm thử](../../compose.cart-test.yaml) dừng trước PHPUnit vì truyền `DB_PASSWORD` thay cho `DB_TEST_PASSWORD`.

Khi thử đặt hàng, `POST /checkout/quote`, `POST /orders` và `GET /orders` trả 404. [Danh sách route hiện tại](../../api/routes/api.php) mới có phần giỏ và các thao tác thanh toán cho đơn đã tồn tại.

### Việc còn lại theo thứ tự ưu tiên

1. Tái sử dụng danh mục hoặc thêm `$suffix` vào tên như đã làm với slug. Giữ khóa duy nhất của Huỳnh. Phối hợp Minh Huy và Khang truyền đúng biến mật khẩu thử, chép `.env.testing.example`. Chạy lại nhóm giỏ, mục tiêu 35/35 trên bản hiện tại.
2. Ưu tiên `BE-CH-1, 2, 6`. Bổ sung phần đơn, báo giá và `POST /orders` cùng `/orders/lookup`. Khóa SKU theo thứ tự, ghi sổ với Đức Huy, lưu giá và địa chỉ tại lúc đặt. Cùng khóa và nội dung phải trả lại đơn cũ, nội dung khác trả 409.
3. Giao `DonHangThanhToan` cho Quốc và sự kiện cho Châu. Hoàn thiện lịch sử, hủy, trả tồn, mua lại và xử lý hết hạn. Chạy T1–T4, đặc biệt hai khách mua chiếc cuối, webhook trùng lúc hết hạn và lỗi giữa giao dịch.

Các đường dẫn API nghiệp vụ dùng tiền tố `/api/v1`. Xem [cách kiểm tra trên MySQL riêng](../04-phan-cong.md#kiem-tra-lai).

</details>

## Kết quả chịu trách nhiệm tại CNM-be

Khóa SKU theo thứ tự, giữ và trả kho trong cùng giao dịch với đơn, chặn đặt trùng và âm kho, xử lý khi webhook đến đúng lúc đơn hết hạn. Gọi hàm ghi lịch sử của DH trong cùng giao dịch.

**Điều kiện nghiệm thu chung** — Hai khách mua chiếc cuối chỉ một đơn thành công. Mất phản hồi rồi gửi lại vẫn ra đơn cũ, không trừ thêm tồn.

### Nhánh và commit của Trần Công Huy trên CNM-be

Dùng `featurebe/conghuy-<chucnang>`. Giữ phần `featurebe/conghuy-` khi đổi việc. Viết liền tên chức năng bằng chữ thường không dấu, ví dụ `giohang`, `baogia`, `huydon`.

Mỗi commit bắt đầu bằng đúng tên nhánh, theo sau là `: ` và nội dung đã làm. Ghi mã yêu cầu ở phần báo cáo và mô tả PR. [Xem quy ước Git](../09-quy-uoc-git.md).

Xem trước mẫu tại gốc repo bằng lệnh sau.

```powershell
node tools/nhom-git.mjs mau conghuy phiendonhang "Kết thúc phiên bị khóa trên API đơn hàng"
```

## Đầu vào và người cần phối hợp

MH giao chủ phiên, DH giao hàm ghi sổ, NC giao địa chỉ. DQ và CH chốt cách khóa đơn và thanh toán ngày 21/12. Phát thông báo cho NC và giao hàm tra đơn theo chủ cho TK.

<a id="pham-vi"></a>

## Việc phải giao tại BE

Ngày cạnh mã là lịch gốc. Phần in đậm ghi [tiến độ ngày 01/01/2027](#hien-tai). Ô đánh dấu dành cho thành viên tự xác nhận sau khi có minh chứng.

- [ ] **BE-CH-1 · 21–24/12** — **Đã có giỏ và kiểm quyền chủ.** Ánh xạ gio_hang, chi_tiet_gio_hang, don_hang, chi_tiet_don_hang và lich_su_trang_thai_don_hang. Giỏ duy nhất, gộp cùng SKU, kiểm chủ và số lượng dương. Công bố mã giả cho DQ.
- [ ] **BE-CH-2 · 25–26/12** — **Đã kiểm báo giá, tạo đơn và tra cứu chống trùng.** Tạo quote có hạn cho mua ngay và giỏ. Nhận khóa chống lặp theo chủ và so nội dung. Khóa SKU theo thứ tự, tính lại VND, ghi snapshot, giữ kho và gọi hàm ghi sổ của DH, bỏ dòng được mua và commit. Không gọi Stripe trong transaction.
- [ ] **BE-CH-3 · 27–28/12** — **Đã có xác nhận thu và lịch sử. Đối chiếu cùng Quốc khi chạy Sandbox trên bản chung.** Giao phương thức chốt đã thu và chuyển bước cho DQ. Gắn quyền xem theo user và admin, truy xuất lịch sử, phát sự kiện sau commit. Kiểm nút mua và dữ liệu không đổi khi đổi tên xe.
- [ ] **BE-CH-4 · 29–30/12** — **Đã trả da_danh_gia theo dòng và ghi ngày giao.** Chặn nhảy bước và hủy không lý do. Lọc danh sách, mua lại theo giá hiện tại. Lịch quá hạn đối soát DQ trước khi hủy. Trả tồn đúng một lần, gọi hàm ghi sổ của DH. Nếu đã thu thì tạo đề nghị hoàn.
- [ ] **BE-CH-5 · 30/12** — **Đã kiểm webhook muộn trên đơn hủy và quá hạn.** Kiểm tra đồng thời hết hạn với webhook và đơn nhiều dòng. Trả lỗi 409 có mã thống nhất, không âm kho hoặc mở lại đơn hủy.
- [ ] **BE-CH-6 · 24–30/12** — **Đã kiểm trả tồn 6 → 5 → 6. Cần lặp ca đổi tài khoản khi chuyển giây.** Viết giuHang và traHang, khóa các SKU theo ID tăng dần, kiểm lại giá và lượng, ghi sổ qua DH cùng transaction. Khóa đơn trước khi chuyển trạng thái. Khi đối soát ngoài DB, đọc lại trạng thái dưới khóa trước khi hủy. Cung cấp API tra đơn theo khóa ý định. Không giữ khóa khi gọi Stripe.

## Trách nhiệm đối chiếu với Word

Các mã dưới đây là trách nhiệm tổng thể của Trần Công Huy qua cả hai repo. Ghi quy tắc dữ liệu và quyền. Với chức năng thuần hiển thị, dẫn PR giao diện và ghi lý do không cần API mới.

| Nhóm | Dòng nhận chính | Hạn kiểm chung |
| --- | --- | --- |
| K06 · Chi tiết sản phẩm | K06-14, K06-15 | 28/12 |
| K07 · Quản lý giỏ hàng | Toàn bộ 9 dòng | 24/12 |
| K08 · Đặt hàng (Checkout) | K08-01, K08-02, K08-04, K08-05, K08-06, K08-07, K08-08, K08-09 | 26/12 |
| K10 · Quản lý đơn hàng cá nhân | Toàn bộ 8 dòng | 30/12 |
| A10 · Quản lý đơn hàng | Toàn bộ 12 dòng | 30/12 |
| H03 · Xử lý đơn hàng và tồn kho | H03-01, H03-02, H03-03, H03-04, H03-05, H03-06, H03-08, H03-09 | 30/12 |

<a id="tu-kiem"></a>

## Tình huống phải tự kiểm

- [ ] **BE-CH-T1** — Cùng khóa và body trả đơn cũ kể cả dòng giỏ đã bị bỏ, cùng khóa khác body bị từ chối.
- [ ] **BE-CH-T2** — Đặt hai dòng có một dòng hết hàng thì DB, giỏ và lịch sử nguyên vẹn.
- [ ] **BE-CH-T3** — User B không đọc được đơn A. Chuyển thẳng từ chờ trả sang giao bị chặn. Hủy lặp không trùng lịch sử.

- [ ] **BE-CH-T4** — Dùng hai kết nối MySQL độc lập cho hai khách mua chiếc cuối. Cho callback và lịch hết hạn chạy cùng lúc rồi chạy lại theo thứ tự ngược. Đối chiếu đơn, số dư và các dòng sổ.

**Bằng chứng cần có** — Test API giỏ và đơn, tổng tiền đối chiếu theo dòng, log mốc chuyển, nhật ký lúc webhook đến trùng thời điểm hết hạn và ảnh lịch sử giữ/trả đã ẩn khách.

**Phần đưa vào báo cáo chung** — Vẽ quy trình checkout, lịch sử đơn, cơ chế chống đặt lặp và cách xử lý khi hết hạn trùng lúc Stripe trả kết quả. Gửi bản đầu cho NC trước 31/12, bổ sung kết quả thực trước 05/01. Phần viết chung giữa hai phiếu chỉ cần gửi một lần.

<a id="bao-cao"></a>

## Báo cáo cá nhân bắt buộc sau mỗi lần hoàn thành

**Kết quả hiện tại** · [Kiểm tra chung ngày 01/01/2027](#hien-tai). Các dòng kiểm tra chung do người rà soát ghi. Thành viên bổ sung kết quả tự kiểm và người duyệt xác nhận riêng.

Dòng **Kiểm tra chung** ghi nhận kết quả sau tích hợp. Các dòng cũ giữ nguyên bối cảnh khi thành viên tự kiểm. Phần xác nhận ở cuối phiếu dành cho người thực hiện và người duyệt.

Cập nhật ngay trong PR của repo này. Ghi mã việc ở trên và mã dòng Word tương ứng. Mỗi lần giao thêm một dòng mới, giữ lại lịch sử cũ. Nếu bị chặn, ghi việc đang chờ, người hỗ trợ và thời điểm kiểm tra lại. Không đưa khóa dịch vụ, dữ liệu riêng hay thông tin thẻ vào minh chứng.

| Ngày và giờ | Mã việc và yêu cầu | Đã làm gì, tệp thay đổi | PR hoặc SHA BE | Phiên bản FE đã ghép | Kết quả, bằng chứng | Còn vướng và hạn |
| --- | --- | --- | --- | --- | --- | --- |
| 01/01/2027 (UTC+7) | Kiểm tra chung · BE-CH · K10-04, A10-02, H03 | [Rà soát sau merge](#hien-tai) | `7abc19e` | `e0b9385` | Cờ đánh giá đổi đúng theo dòng, đơn hủy sau 503 trả tồn 6 → 5 → 6. | Lặp ca đồng hồ, thử sự kiện muộn trên Sandbox. |
| 31/12/2026 (UTC+7) | Kiểm tra chung · BE-CH | [Sau khi ghép PR #38](#kiem-tra-3112) | `a6e655f` | `91af4a5` | Đã kiểm hủy khi thiếu khóa, trả tồn, một lần ghi log thư và webhook đến muộn. | Bổ sung trạng thái đánh giá theo từng dòng trong chi tiết đơn. |
| 30/12/2026 (UTC+7) | Kiểm tra chung · BE-CH · K08, K10, A10, H03 | [Đối chiếu sau merge](#kiem-tra-3012) | `4dd5d5a` | `77d0f7e` | Giỏ 201, báo giá 200, đặt 201, hủy 200, mua lại 200. Tồn GES3-A-M từ 6 xuống 5 rồi về 6. | Kiểm tranh chấp và quá hạn. Thống nhất quyền đánh giá theo dòng. |
| 25/12/2026 · **Kiểm tra chung** | BE-CH-1 · K07 | Giỏ `d0b21d9` đến `207356d`. Kiểm tra trên MySQL 8.4 | `7dcdc53` | `7954182` | 31/35 bài giỏ đạt. 4 lỗi 1062 | Sửa dữ liệu giỏ và cấu hình Compose thử |
| 27/12/2026 · **Kiểm tra chung sau 6 PR** | BE-CH-1 đến BE-CH-6 · K07, K08, K10, A10, H03 | [Kiểm tra đơn, quyền và đường ghi sổ](#sau-6-pr) | `d6ff801` | `c274890` | Hai ca phiên đã qua, có kiểm thử giữ tồn và hoàn tác. | Ghép sự kiện, sổ kho và ca thanh toán đồng thời. |
| 28/12/2026 · [Tổng hợp từ mã và kiểm thử](#moc-2812) | BE-CH-1, 2, 6 · K07, K08 | Giỏ, báo giá, lưu giá lúc mua, tạo đơn, tra bằng khóa sau mất phản hồi và giữ hàng. | [#8](https://github.com/ThoKhang/CNM-be/pull/8) · `5280a0f`, [#16](https://github.com/ThoKhang/CNM-be/pull/16) · `bbfc075` | FE `cdebafb` + sửa cục bộ | 35 ca giỏ gồm tính tổng, quyền, thao tác và đồng thời. [Tạo đơn](../../api/tests/Feature/CheckoutOrderTest.php) qua HTTP đạt. | 29/12 bàn giao mẫu cho FE và thống nhất sổ kho. |
| 28/12/2026 · [Tổng hợp từ mã và kiểm thử](#moc-2812) | BE-CH-3, 4, 5 · K10, A10, H03 | Đã có vòng đời đơn, xác nhận thu, hết hạn, hủy và hoàn kho. Đã đối chiếu hai cách mua. | [#16](https://github.com/ThoKhang/CNM-be/pull/16) · `bbfc075`, kiểm tại `7fc40ba` | FE `cdebafb` + sửa cục bộ | 8 ca CheckoutOrderTest và 1 ca CheckoutConcurrencyTest đạt. | 30/12 ghép thư và thử cuộc đua với webhook. |
| 29/12/2026 · **Kiểm tra chung** | BE-CH-1 đến BE-CH-6 · rà soát | [CheckoutRequest.php](../../api/app/Http/Requests/CheckoutRequest.php) · Đã tạo, tra, hủy và mua lại qua API. Cần thống nhất sổ kho và bổ sung thư chuyển trạng thái. | [fe99596](https://github.com/ThoKhang/CNM-be/commit/fe9959600ddc2d364440930539d4f5fe98069aac) | [e2af8a5](https://github.com/ThoKhang/CNM/commit/e2af8a54a985834b8c74ed9f3afad81cc92cdab7) | [Kết quả kiểm tra](#hien-tai) · Pint đạt 268 tệp. PHPUnit đạt 644/644 test với 7.224 lần xác nhận trên MySQL tạm. | Nối sổ kho và thư theo trạng thái, sau đó thử hủy lặp và webhook muộn. 30/12 · đơn, 02/01 · thư |
| 29/12/2026 · **Rà soát sau BE #44** | BE-CH-1 đến BE-CH-6 | Đã dùng chung sổ kho, tạo sự kiện thư và kiểm hủy lặp. Còn đối chiếu thanh toán muộn trên Sandbox. | [96a3c46](https://github.com/ThoKhang/CNM-be/commit/96a3c46) | [2c1e769](https://github.com/ThoKhang/CNM/commit/2c1e769) | 36/36 ca của các lớp kiểm thử bên dưới đạt trên MySQL thử. [Chi tiết và cách kiểm](#hien-tai) | Cùng Quốc rà webhook sát hạn, Đức Huy kiểm sổ kho, Châu nhận mã sự kiện của từng bước giao hàng. |
| 29/12/2026 · **Hoàn thiện BE-CH-5** | BE-CH-3, BE-CH-4, BE-CH-5 · A10-08, A10-09, H01-04..07, H03-02..03 | Sửa [OrderLifecycle.php](../../api/app/Services/Orders/OrderLifecycle.php#L46-L48) (gán `ngay_giao_hang` khi `da_giao`); bổ sung ca webhook thu muộn sau hủy thủ công & kiểm đối chiếu 1-1 `lich_su_trang_thai_don_hang` ↔ `su_kien_gui_mail` tại [CheckoutOrderTest.php](../../api/tests/Feature/CheckoutOrderTest.php); thêm `worker` vào [compose.yaml](../../compose.yaml) & [compose.dev.yaml](../../compose.dev.yaml). | `develop` (chưa commit) | `develop` (chưa commit) | Pint đạt **313/313** tệp; 4 bộ PHPUnit CH đạt **37/37 tests (669 assertions)** trên MySQL 8.4 `tmpfs`. | Còn đối chiếu trực tiếp Stripe Sandbox (cùng Quốc) & 4 thư Mailtrap Sandbox (cùng Châu/MH). |

### Nhật ký kiểm thử trên BE

Ghi rõ API, vai trò, DB và trạng thái ban đầu. Chạy lại với dữ liệu thật trong môi trường thử nghiệm sau khi ghép hai repo. Ghi “mô phỏng” nếu còn dùng mock.

| Mã test và ngày | Điều kiện và thao tác hoặc lệnh | Mong đợi | Thực tế | Đạt, lỗi hoặc chưa chạy | Link bằng chứng |
| --- | --- | --- | --- | --- | --- |
| H03-01, H03-03 · 01/01/2027 | Đặt một GES3-A-M, thử mở Stripe thiếu khóa rồi hủy | Được hủy, trả đúng một chiếc | Tạo 201, phiên 503, hủy 200, tồn trở về 6 | Đạt ca hủy | [Kiểm tra chung](#hien-tai) |
| K08 và H03 · 31/12/2026 | Đặt một GES3-A-M, thử Stripe thiếu khóa rồi hủy | Hủy được khi chưa tạo phiên và hoàn lại tồn | Tạo 201, mở Stripe 503, hủy 200, tồn cuối 6 | Đạt | [Kết quả chung](#kiem-tra-3112) |
| BE-CH-T1 | — | — | — | Chưa chạy | — |
| BE-CH-T2 | — | — | — | Chưa chạy | — |
| BE-CH-T3 | — | — | — | Chưa chạy | — |
| BE-CH-T4 | — | — | — | Chưa chạy | — |
| BE-CH-1 · K07 · 25/12/2026 | Bật `CART_MYSQL_TESTS=1`, lọc nhóm `Cart` trong kết quả PHPUnit | Nhiều SKU không gây trùng tên gốc | Lỗi ở xóa và sửa theo chủ, chọn một dòng, chọn hàng loạt, số truy vấn | 4 lỗi dữ liệu thử | [CartTest](../../api/tests/Feature/CartTest.php) |
| BE-CH-3 · sau 6 PR · 27/12/2026 | Đối chiếu AuthSessionTest sau BE #21 với hai route đơn | Khóa tài khoản làm mất hiệu lực phiên cũ | Cả hai ca đạt trong 21/21 ca phiên | Đã đóng lỗi phiên | [Kiểm thử phiên](../../api/tests/Feature/AuthSessionTest.php#L143) |
| BE-CH-T1 · 28/12/2026 | Tạo đơn, gửi lại cùng khóa rồi tra theo khóa | Một mã đơn, giữ một lần | 201 rồi 200, tra được đúng đơn. Tồn 4 → 3, hủy về 4 | Đạt qua HTTP | [Luồng đặt](../../api/tests/Feature/CheckoutOrderTest.php) |
| BE-CH-T4 · phần tranh tồn · 28/12/2026 | Hai khách có báo giá hợp lệ cho chiếc cuối | Một người mua được | 1/1 ca đồng thời đạt. Chưa thử đồng thời webhook và quá hạn trong ca này | Đạt phần tồn | [Ca đồng thời](../../api/tests/Feature/CheckoutConcurrencyTest.php) |
| Tạo và gửi lại · 29/12 | Tạo đơn rồi gửi lại cùng ý định | Chỉ một đơn | 201 rồi 200, tra lại 200 cùng đơn | **Đạt** | [CheckoutRequest.php](../../api/app/Http/Requests/CheckoutRequest.php) · [Mốc kiểm tra](#hien-tai) |
| Hủy và mua lại · 29/12 | Bỏ lý do, bổ sung lý do rồi hủy lặp và mua lại | Chặn thiếu lý do, trả kho một lần | 422, 200, 200, mua lại 200. Tồn về 4 | **Đạt** | [OrderInventory.php](../../api/app/Services/Orders/OrderInventory.php) · [Mốc kiểm tra](#hien-tai) |
| Thư hủy · 29/12 | Đếm sự kiện trước và sau hủy | Thêm một sự kiện hủy | Không tăng số sự kiện | **Thiếu** | [MailEventDispatcher.php](../../api/app/Services/MailEventDispatcher.php) · [Mốc kiểm tra](#hien-tai) |

### Chốt bàn giao

- [ ] Đã đính kèm kết quả test MySQL, quyền truy cập, ví dụ request/response và migration hoặc cấu hình cần thêm.
- [ ] Đã nêu cách chạy lại, lỗi còn tồn tại và phần ngoài phạm vi.
- [ ] Đã liên kết PR của cả hai repo và cập nhật dòng phụ trách trong bảng kiểm chung sau khi được duyệt.
- [ ] Đã gửi phần PDF, chuẩn bị demo và xác nhận không còn dữ liệu nhạy cảm trong bằng chứng.

| Người xác nhận | Ngày | Phiên bản đã kiểm | Nhận xét, yêu cầu sửa hoặc kết luận |
| --- | --- | --- | --- |
| Trần Công Huy | — | — | Chưa tự xác nhận |
| Lê Duy Quốc | — | — | Chưa duyệt |
