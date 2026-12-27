# BE-CH · Trần Công Huy

**Giỏ, báo giá, giao dịch đặt, chuyển bước và xử lý hết hạn**  
Backend · Laravel và MySQL · CNM-be · Nhóm 7ae · Giao việc dự kiến ngày 19/12/2026

[Mục lục repo](../README.md) · [Phiếu FE của Trần Công Huy](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/tran-cong-huy.md) · [Phân công](../04-phan-cong.md) · [Bảng kiểm](../07-bang-kiem-yeu-cau.md) · [API](../08-hop-dong-api.md)

| Trường theo dõi | Ghi nhận |
| --- | --- |
| Trạng thái | Giỏ, báo giá, tạo đơn, tra cứu, hủy và hết hạn đã vào develop. Hai nhóm API đơn hàng còn giữ phiên cũ sau khi mở khóa. |
| Người duyệt đề xuất | Lê Duy Quốc (DQ) |
| Tên dùng trên nhánh | `conghuy` |
| Nhánh BE mẫu | `featurebe/conghuy-phiendonhang` |
| Commit và tiêu đề PR mẫu | `featurebe/conghuy-phiendonhang: Kết thúc phiên bị khóa trên API đơn hàng` |
| Giờ dự kiến | 29 giờ BE ở mức cơ sở, tổng hai repo 47–61 giờ |
| Phối hợp trong buổi tới | Sửa route và bài kiểm tra phiên với Minh Huy. Giao mã lịch sử cho Châu, đối chiếu tồn với Đức Huy, trạng thái thu và hoàn với Quốc. |
| Mốc cuối | Tự kiểm và cập nhật phiếu trước 05/01/2027, duyệt 06/01, chốt bản nộp 07/01 |

<a id="sau-pr-18"></a>

## Việc tiếp theo ngày 27/12/2026 · BE `170ac29`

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

## Việc phải giao tại BE

Các mốc dưới đây là kế hoạch gốc. Trạng thái in đậm ghi nhận đến 25/12/2026. Chỉ đánh dấu khi đủ minh chứng cho toàn bộ đầu việc.

- [ ] **BE-CH-1 · 21–24/12** — **Đã có giỏ và đơn. Còn ghép giao diện đặt hàng.** Ánh xạ gio_hang, chi_tiet_gio_hang, don_hang, chi_tiet_don_hang và lich_su_trang_thai_don_hang. Giỏ duy nhất, gộp cùng SKU, kiểm chủ và số lượng dương. Công bố mã giả cho DQ.
- [ ] **BE-CH-2 · 25–26/12** — **API đã có, cần đối chiếu báo giá và sổ kho.** Tạo quote có hạn cho mua ngay và giỏ. Nhận khóa chống lặp theo chủ và so nội dung. Khóa SKU theo thứ tự, tính lại VND, ghi snapshot, giữ kho và gọi hàm ghi sổ của DH, bỏ dòng được mua và commit. Không gọi Stripe trong transaction.
- [ ] **BE-CH-3 · 27–28/12** — **Đã có xác nhận thu và lịch sử. Còn kiểm phiên và ghép thư.** Giao phương thức chốt đã thu và chuyển bước cho DQ. Gắn quyền xem theo user và admin, truy xuất lịch sử, phát sự kiện sau commit. Kiểm nút mua và dữ liệu không đổi khi đổi tên xe.
- [ ] **BE-CH-4 · 29–30/12** — **Đã có luồng đơn, cần thử liên thông và kiểm sổ kho.** Chặn nhảy bước và hủy không lý do. Lọc danh sách, mua lại theo giá hiện tại. Lịch quá hạn đối soát DQ trước khi hủy. Trả tồn đúng một lần, gọi hàm ghi sổ của DH. Nếu đã thu thì tạo đề nghị hoàn.
- [ ] **BE-CH-5 · 30/12** — **Chưa thử đồng thời với Stripe.** Kiểm tra đồng thời hết hạn với webhook và đơn nhiều dòng. Trả lỗi 409 có mã thống nhất, không âm kho hoặc mở lại đơn hủy.

- [ ] **BE-CH-6 · 24–30/12** — **Đã giữ, trả kho và tra khóa. Cần thống nhất dịch vụ ghi sổ.** Viết giuHang và traHang, khóa các SKU theo ID tăng dần, kiểm lại giá và lượng, ghi sổ qua DH cùng transaction. Khóa đơn trước khi chuyển trạng thái. Khi đối soát ngoài DB, đọc lại trạng thái dưới khóa trước khi hủy. Cung cấp API tra đơn theo khóa ý định. Không giữ khóa khi gọi Stripe.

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

## Tình huống phải tự kiểm

- [ ] **BE-CH-T1** — Cùng khóa và body trả đơn cũ kể cả dòng giỏ đã bị bỏ, cùng khóa khác body bị từ chối.
- [ ] **BE-CH-T2** — Đặt hai dòng có một dòng hết hàng thì DB, giỏ và lịch sử nguyên vẹn.
- [ ] **BE-CH-T3** — User B không đọc được đơn A. Chuyển thẳng từ chờ trả sang giao bị chặn. Hủy lặp không trùng lịch sử.

- [ ] **BE-CH-T4** — Dùng hai kết nối MySQL độc lập cho hai khách mua chiếc cuối. Cho callback và lịch hết hạn chạy cùng lúc rồi chạy lại theo thứ tự ngược. Đối chiếu đơn, số dư và các dòng sổ.

**Bằng chứng cần có** — Test API giỏ và đơn, tổng tiền đối chiếu theo dòng, log mốc chuyển, nhật ký lúc webhook đến trùng thời điểm hết hạn và ảnh lịch sử giữ/trả đã ẩn khách.

**Phần đưa vào báo cáo chung** — Vẽ quy trình checkout, lịch sử đơn, cơ chế chống đặt lặp và cách xử lý khi hết hạn trùng lúc Stripe trả kết quả. Gửi bản đầu cho NC trước 31/12, bổ sung kết quả thực trước 05/01. Phần viết chung giữa hai phiếu chỉ cần gửi một lần.

## Báo cáo cá nhân bắt buộc sau mỗi lần hoàn thành

Dòng **Kiểm tra chung** ghi nhận kết quả sau tích hợp. Các dòng cũ giữ nguyên bối cảnh khi thành viên tự kiểm. Phần xác nhận ở cuối phiếu dành cho người thực hiện và người duyệt.

Cập nhật ngay trong PR của repo này. Ghi mã việc ở trên và mã dòng Word tương ứng. Mỗi lần giao thêm một dòng mới, giữ lại lịch sử cũ. Nếu bị chặn, ghi việc đang chờ, người hỗ trợ và thời điểm kiểm tra lại. Không đưa khóa dịch vụ, dữ liệu riêng hay thông tin thẻ vào minh chứng.

| Ngày và giờ | Mã việc và yêu cầu | Đã làm gì, tệp thay đổi | PR hoặc SHA BE | Phiên bản FE đã ghép | Kết quả, bằng chứng | Còn vướng và hạn |
| --- | --- | --- | --- | --- | --- | --- |
| 25/12/2026 · **Kiểm tra chung** | BE-CH-1 · K07 | Giỏ `d0b21d9` đến `207356d`. Kiểm tra trên MySQL 8.4 | `7dcdc53` | `7954182` | 31/35 bài giỏ đạt. 4 lỗi 1062 | Sửa dữ liệu giỏ và cấu hình Compose thử |

### Nhật ký kiểm thử trên BE

Ghi rõ API, vai trò, DB và trạng thái ban đầu. Chạy lại với dữ liệu thật trong môi trường thử nghiệm sau khi ghép hai repo. Ghi “mô phỏng” nếu còn dùng mock.

| Mã test và ngày | Điều kiện và thao tác hoặc lệnh | Mong đợi | Thực tế | Đạt, lỗi hoặc chưa chạy | Link bằng chứng |
| --- | --- | --- | --- | --- | --- |
| BE-CH-T1 | — | — | — | Chưa chạy | — |
| BE-CH-T2 | — | — | — | Chưa chạy | — |
| BE-CH-T3 | — | — | — | Chưa chạy | — |
| BE-CH-T4 | — | — | — | Chưa chạy | — |
| BE-CH-1 · K07 · 25/12/2026 | Bật `CART_MYSQL_TESTS=1`, lọc nhóm `Cart` trong kết quả PHPUnit | Nhiều SKU không gây trùng tên gốc | Lỗi ở xóa và sửa theo chủ, chọn một dòng, chọn hàng loạt, số truy vấn | 4 lỗi dữ liệu thử | [CartTest](../../api/tests/Feature/CartTest.php) |

### Chốt bàn giao

- [ ] Đã đính kèm kết quả test MySQL, quyền truy cập, ví dụ request/response và migration hoặc cấu hình cần thêm.
- [ ] Đã nêu cách chạy lại, lỗi còn tồn tại và phần ngoài phạm vi.
- [ ] Đã liên kết PR của cả hai repo và cập nhật dòng phụ trách trong bảng kiểm chung sau khi được duyệt.
- [ ] Đã gửi phần PDF, chuẩn bị demo và xác nhận không còn dữ liệu nhạy cảm trong bằng chứng.

| Người xác nhận | Ngày | Phiên bản đã kiểm | Nhận xét, yêu cầu sửa hoặc kết luận |
| --- | --- | --- | --- |
| Trần Công Huy | — | — | Chưa tự xác nhận |
| Lê Duy Quốc | — | — | Chưa duyệt |
