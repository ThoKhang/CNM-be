# Thanh toán Stripe, webhook, hoàn tiền và đối soát · BE-DQ

[Mục lục](README.md) · [Hợp đồng API](08-hop-dong-api.md) · [Phiếu Lê Duy Quốc](bao-cao/le-duy-quoc.md)

Tài liệu cho FE (DQ), CH, NC, NH và người duyệt. Mọi đường dẫn có tiền tố `/api/v1`. ID trả dạng chuỗi, tiền là số nguyên VND, thời gian ISO 8601 UTC.

## 1. Luồng ba bên

```mermaid
sequenceDiagram
    participant B as Trình duyệt (FE)
    participant L as Laravel (CNM-be)
    participant S as Stripe
    B->>L: POST /orders/{ma}/checkout-session {khoa_yeu_cau}
    L->>L: Khóa đơn, đặt chỗ 1 lần thử (commit)
    L->>S: Tạo Checkout Session, Idempotency-Key = phien-thanh-toan-{ma_thanh_toan}
    S-->>L: session id, url, expires_at
    L-->>B: 201 {url}
    B->>S: Khách trả tiền trên trang Stripe
    S-->>B: Quay về success_url (không đổi trạng thái)
    S->>L: POST /stripe/webhook (Stripe-Signature)
    L->>L: Xác minh chữ ký raw body, lưu sự kiện theo ID (UNIQUE)
    L-->>S: 200 received
    L->>L: Sau phản hồi: khóa sự kiện → đơn → thanh toán, kiểm đơn, tiền, VND, chốt 1 lần
    L->>L: Outbox da_thu (1 lần) → event cho NC sau commit
    B->>L: GET /orders/{ma}/payments (polling có giới hạn)
```

Nếu tiến trình dừng sau khi trả 200, lệnh `thanh-toan:quet` xử lý lại sự kiện còn `cho_xu_ly`. Quản trị có thể bấm xử lý lại từng sự kiện.

## 2. API phía khách

### POST /orders/{ma}/checkout-session

Cần đăng nhập. `{ma}` là mã hiển thị của đơn. Body `{"khoa_yeu_cau": "tra-<uuid>"}` (8–100 ký tự `A-Za-z0-9._:-`), hoặc header `Idempotency-Key`. FE sinh khóa mới cho mỗi lần bấm “Thanh toán”, giữ nguyên khóa khi gửi lại sau mất mạng.

| HTTP | Khi nào |
| --- | --- |
| 201 | Tạo lần thử mới và phiên Stripe |
| 200 | Trả lại lần thử cũ theo cùng khóa, hoặc phiên còn mở của đơn |
| 202 | Chưa biết kết quả từ Stripe (`trang_thai_phien: dang_tao`) hoặc thanh toán bất đồng bộ đang chờ (`dang_xu_ly`). Gọi lại với cùng khóa. Tab thứ hai mở cùng lúc cũng nhận 202 khi Stripe đang giữ khóa chống lặp (Stripe trả 409), gọi lại sẽ nhận đúng phiên của tab kia. Lần gửi trước mất phản hồi rồi Stripe từ chối tra lại (401, 403, `idempotency_error`) cũng là 202 |
| 404 `KHONG_TIM_THAY` | Đơn không có hoặc của người khác |
| 409 `SAI_TRANG_THAI`, `DON_HET_HAN`, `HAN_QUA_GAN`, `KHOA_TRUNG_NOI_DUNG_KHAC` | Đơn không còn chờ trả, hết hạn, còn dưới khoảng 34 phút để mở phiên mới, khóa đã dùng cho đơn khác |
| 502 `STRIPE_TU_CHOI` | Stripe từ chối tạo phiên. Lần thử chuyển `that_bai`, có thể bấm lại với khóa mới |
| 503 `STRIPE_CHUA_SAN_SANG` | Chưa thể mở lần thanh toán mới vì thiếu khóa Stripe hoặc khóa có khoảng trắng. BE chưa tạo bản ghi thanh toán và chưa dùng khóa yêu cầu. Có thể thử lại sau khi sửa cấu hình. |

**Yêu cầu đã tới Stripe hay chưa.** FE dựa vào mã HTTP và `code`, không suy ra từ câu thông báo.

| Phản hồi | Đã gửi tới Stripe | Lần thu trong DB | FE nên làm |
| --- | --- | --- | --- |
| 503 `STRIPE_CHUA_SAN_SANG` | Chưa | Không tạo | Báo tạm chưa thanh toán được, cho thử lại hoặc hủy đơn |
| 202 `dang_tao` | Có thể đã tới, chưa rõ kết quả | Giữ `chua_thanh_toan` | Gọi lại với cùng khóa, không báo là thất bại |
| 502 `STRIPE_TU_CHOI` | Đã tới và bị từ chối dứt khoát | `that_bai` | Cho bấm lại với khóa mới |

Mẫu 503 và 202 (đã che mã):

```json
{"message":"Thanh toán qua Stripe tạm thời chưa sẵn sàng. Vui lòng thử lại sau.","code":"STRIPE_CHUA_SAN_SANG"}
```

```json
{"data":{"ma_thanh_toan":"…","so_tien":269000,"don_vi_tien_te":"VND","trang_thai_thanh_toan":"chua_thanh_toan","url":null,"trang_thai_phien":"dang_tao"}}
```

**Hủy và hết hạn khi mất cấu hình.** Nếu lần mở đầu tiên trả 503, đơn vẫn giữ hàng theo hạn ban đầu. Khách có thể hủy ngay hoặc để lệnh `don-hang:het-han` trả kho. Hủy lặp chỉ ghi một lần trả kho và một sự kiện thư.

Nếu đã có lần thanh toán trước đó, thiếu mã phiên có thể do mất phản hồi sau khi Stripe đã nhận yêu cầu. Khi chưa xác minh được kết quả, hủy trả 409 `THANH_TOAN_CHUA_RO` và lệnh hết hạn giữ nguyên tồn. Khôi phục đúng khóa của môi trường ban đầu cho API và scheduler, sau đó để hệ thống đối soát theo khóa chống lặp cũ. Kiểm tra trạng thái thực tế trước khi xử lý đơn. Không xóa giao dịch hoặc cộng tồn thủ công chỉ vì thiếu mã phiên.

Nếu yêu cầu chưa từng tới Stripe và khi gửi lại trong 23 giờ Stripe từ chối tham số (ví dụ `expires_at` còn dưới 30 phút), BE kết luận chưa có phiên, chuyển lần thu sang `that_bai`, gỡ `chua_ro` và cho hủy đơn. Quá 23 giờ thì giữ `chua_ro` vì Stripe có thể đã xóa khóa chống lặp.

```json
{"data":{"ma_thanh_toan":"15","ma_don_hang":"42","so_tien":6430000,"don_vi_tien_te":"VND",
 "trang_thai_thanh_toan":"chua_thanh_toan","la_giao_dich_chot":false,
 "url":"https://checkout.stripe.com/c/pay/cs_test_...","het_han_phien":"2026-12-26T14:58:00+00:00",
 "thoi_gian_thanh_toan":null,"ngay_tao":"2026-12-26T14:01:00+00:00","hoan_tien":null}}
```

Hạn phiên = hạn đơn trừ 120 giây lệch đồng hồ, tối đa 24 giờ. Stripe yêu cầu tối thiểu 30 phút nên đơn còn ít hơn khoảng 34 phút (30 phút cộng hai lần dự phòng) chỉ dùng được phiên đang mở. `success_url` là `FRONTEND_URL/orders/{ma}/payment-result?session_id={CHECKOUT_SESSION_ID}`, `cancel_url` thêm `?cancelled=1`. Hai URL này không đổi trạng thái.

### GET /orders/{ma}/payments

Cần đăng nhập, chỉ chủ đơn. Trả `data[]` các lần thử (mới nhất trước) kèm `hoan_tien[]` và `don_hang{ma_hien_thi_don_hang, trang_thai_don_hang, han_thanh_toan}`. Không trả khóa yêu cầu hay mã Stripe nội bộ.

## 3. Webhook

`POST /stripe/webhook`. Không cookie, không CSRF (chỉ route này được miễn). Sai hoặc thiếu chữ ký trả `400 CHU_KY_KHONG_HOP_LE` và không lưu. Lưu được trả `200 {"received":true}`, kể cả khi gửi lại.

| Sự kiện | Xử lý |
| --- | --- |
| `checkout.session.completed` | `paid` → đã thu; `unpaid` → `dang_xu_ly` (thanh toán bất đồng bộ) |
| `checkout.session.async_payment_succeeded` / `_failed` | đã thu / `that_bai` |
| `checkout.session.expired` | `het_han` |
| `refund.created`, `refund.updated`, `refund.failed`, `charge.refunded` | Đồng bộ yêu cầu hoàn |
| Loại khác | Lưu, đánh dấu `bo_qua_loai_khong_dung` |

Cấu hình endpoint Stripe gồm đúng các loại trên.

## 4. API quản trị (vai trò admin)

| Đường dẫn | Mô tả |
| --- | --- |
| `GET /admin/payments` | Lọc `q` (mã phiên, payment intent, charge, mã hoàn, mã đơn hiển thị), `trang_thai_thanh_toan`, `trang_thai_doi_soat`, `bat_thuong=1`, `tu_ngay`, `den_ngay`, `page`, `per_page ≤ 50` |
| `GET /admin/payments/{id}` | Kèm `hoan_tien`, `su_kien`, `canh_bao`, `cac_lan_thu_cua_don` |
| `POST /admin/payments/{id}/reconcile` | Đọc Stripe theo mã thật, trả `{truoc, stripe, sau, ket_qua}`. `502 STRIPE_TU_CHOI` khi Stripe từ chối tra cứu (sai khóa, không có phiên) |
| `POST /admin/payments/{id}/refund` | Body `khoa_yeu_cau`, `ly_do`. Hoàn toàn phần. `202` khi Stripe chưa có kết quả cuối, `409 DA_CO_YEU_CAU_HOAN` hoặc `SAI_TRANG_THAI` |
| `GET /admin/payments/summary?tu_ngay=&den_ngay=` | Thu trừ hoàn theo ngày cho NH |
| `GET /admin/webhooks`, `GET /admin/webhooks/{id}` | Lọc `trang_thai_xu_ly`, `loai_su_kien`, `q`, `ma_thanh_toan`. Chi tiết chỉ trả tóm tắt đối tượng, không có email hay địa chỉ |
| `POST /admin/webhooks/{id}/retry` | Xử lý lại sự kiện đã xác minh chưa xong. Ghi người yêu cầu, số lần. `409 DA_XU_LY` nếu đã xong |

Người dùng thường nhận `403 KHONG_CO_QUYEN`, khách chưa đăng nhập nhận `401`.

## 5. Trạng thái và bất biến

| Bảng | Trạng thái | Chuyển hợp lệ |
| --- | --- | --- |
| `thanh_toan.trang_thai_thanh_toan` | `chua_thanh_toan → dang_xu_ly → da_thanh_toan → hoan_tien`, nhánh `that_bai`, `het_han` | Không lùi. `that_bai`/`het_han → da_thanh_toan` chỉ khi Stripe báo tiền thật đến muộn. `hoan_tien → da_thanh_toan` chỉ khi Stripe báo hoàn thất bại |
| `thanh_toan.trang_thai_doi_soat` | `chua_doi_soat`, `khop`, `lech`, `chua_ro` | `chua_ro` khi Stripe không trả lời; lệnh quét thử lại. `lech` không bị ghi đè bởi `chua_ro`, chỉ về `khop` khi hoàn đủ, và trở lại `lech` nếu Stripe báo lần hoàn đó thất bại |
| `yeu_cau_hoan_tien.trang_thai_hoan` | `cho_gui → dang_xu_ly/can_kiem_tra → thanh_cong → that_bai` | Thứ bậc chỉ tăng |
| `su_kien_webhook_stripe.trang_thai_xu_ly` | `cho_xu_ly`, `da_xu_ly`, `that_bai` | `da_xu_ly` là cuối |

- **Chốt một lần**: chỉ chốt khi khớp đơn, số tiền, VND và CH nhận tiền. Cột sinh `ma_don_hang_chot` có UNIQUE.
- **Tiền đến muộn**: đơn đã hủy hoặc đã chốt bằng lần khác thì khoản thu ghi `da_thanh_toan`, `la_giao_dich_chot = 0`, `trang_thai_doi_soat = lech` và cảnh báo `tien_den_muon` hoặc `thu_trung`. Không mở lại đơn, quản trị quyết định hoàn. Hoàn đủ thì cảnh báo được khép (`da_xu_ly = 1`, `ma_nguoi_xu_ly`, `ngay_xu_ly`), giao dịch rời danh sách `bat_thuong` và không còn chặn hủy đơn.
- **Chống hoàn trùng**: khóa yêu cầu UNIQUE, khóa dòng `thanh_toan`, và UNIQUE trên cột sinh `ma_thanh_toan_hieu_luc`. Gọi Stripe bằng `Idempotency-Key = hoan-tien-{ma_yeu_cau_hoan}`.
- **Hoàn chưa rõ**: gửi lại một yêu cầu đã gửi mà Stripe trả 401, 403 hoặc `idempotency_error` thì ghi `can_kiem_tra`, không ghi `that_bai`. Yêu cầu vẫn chiếm chỗ nên không mở được lần hoàn thứ hai cho tới khi đối soát xong. `POST /admin/payments/{id}/reconcile` và lệnh quét tìm khoản hoàn trên Stripe trước, nếu Stripe chưa nhận thì gửi lại yêu cầu cũ với cùng khóa.
- **Hoàn bị đảo**: Stripe báo `succeeded` rồi `failed` thì lần thu về `da_thanh_toan`, khoản hoàn không còn trừ doanh thu ở ngày hoàn, cảnh báo `hoan_that_bai` mở và quản trị tạo được yêu cầu hoàn mới. Kho không đổi.
- **Thông báo đúng một lần**: `thong_bao_thanh_toan` có UNIQUE `(loai_thong_bao, ma_tham_chieu)` ghi cùng transaction, phát event `App\Events\ThongBaoThanhToanDaGhi` sau commit.
- **Thứ tự khóa**: `su_kien_webhook_stripe → don_hang → thanh_toan → yeu_cau_hoan_tien`. Không gọi Stripe khi đang giữ khóa.

## 6. Hợp đồng nội bộ

| Hướng | Điểm nối | Ghi chú |
| --- | --- | --- |
| DQ → CH | `App\Contracts\DonHangThanhToan::xacNhanDaThu()` | Gọi trong transaction của DQ, đơn đã bị khóa. Trả `false` nếu đơn không còn nhận tiền. Bản mặc định chuyển `cho_thanh_toan → cho_xac_nhan` và ghi lịch sử. CH bind lớp của mình trong provider |
| CH → DQ | `DoiSoatService::doiSoatTruocHuy($maDonHang)` | Đóng phiên còn mở trên Stripe. Trả `co_the_huy`, `da_thu[]`, `chua_ro[]`. Chỉ trả kho khi `co_the_huy = true` |
| CH → DQ | `HoanTienService::deNghiHoan($maThanhToan, $khoa, $lyDo, 'huy_don')` | Dùng khóa ổn định, ví dụ `huy-don-{ma_don_hang}` |
| DQ → NC | Event `ThongBaoThanhToanDaGhi` với `loai_thong_bao` `da_thu`, `hoan_tien_thanh_cong`, `hoan_tien_that_bai` | Chống lặp theo `ma_thong_bao`. Thư `hoan_tien_that_bai` chỉ đăng ký khi thư `hoan_tien_thanh_cong` của cùng yêu cầu đã đăng ký trước đó. Hoàn thất bại ngay từ đầu không gửi thư cho khách. Thư hoàn thành công chưa kịp đăng ký mà khoản hoàn đã thất bại thì bỏ qua |
| DQ → NH | `BaoCaoThanhToan::theoKy()` hoặc `GET /admin/payments/summary` | Thu = lần chốt theo `thoi_gian_thanh_toan`. Hoàn = yêu cầu thành công theo `ngay_hoan_tat`. Khoản thu không chốt tách riêng ở `thu_chua_chot` |

## 7. Chạy và kiểm thử

```powershell
# Trong CNM-be/.env đặt STRIPE_SECRET=sk_test_... (không commit)
stripe listen --forward-to http://localhost:8080/api/v1/stripe/webhook
# Chép whsec_... mà listener in ra vào STRIPE_WEBHOOK_SECRET rồi tạo lại container
docker compose -f compose.yaml -f compose.dev.yaml up -d
# Phục hồi sự kiện chờ, đối soát định kỳ (chạy nền trong lúc demo)
docker compose exec api php artisan schedule:work
# Hoặc chạy một lần
docker compose exec api php artisan thanh-toan:quet
```

Bộ test chạy trên MySQL `shop_xe_dap_test` đã nạp `01-shop.sql`, `02-rag.sql` và migration (xem [mục DB kiểm thử](10-cai-dat-mysql.md)). Stripe được mô phỏng bằng `tests/Support/StripeGiaLap.php`. Chữ ký webhook vẫn được xác minh bằng SDK thật.

```powershell
docker compose exec api php artisan test tests/Feature/ThanhToan
```

## 8. Giới hạn hiện tại

- Đã chạy Checkout VND, webhook và hoàn tiền trên Stripe Sandbox ngày 27/12, 29/12, 30/12 và 31/12. Bằng chứng ở [phiếu Lê Duy Quốc](bao-cao/le-duy-quoc.md#bao-cao).
- Ca tiền đến sau khi hủy trên Sandbox phải đặt tay lần thu về `het_han` trước khi hủy, vì luồng hủy bình thường đã đóng phiên trên Stripe.
- `thuc_thu` trong `GET /admin/payments/summary` trừ cả khoản hoàn của tiền không chốt, trong khi `tong_thu` không gồm khoản đó (nằm ở `thu_chua_chot`). Kỳ có tiền đến muộn đã hoàn sẽ thấp hơn thực tế đúng bằng khoản hoàn. Chờ thống nhất với Huỳnh trước khi đổi công thức.
- `GET /admin/payments/summary` chia ngày theo UTC, còn dashboard chia theo giờ Việt Nam. Cùng tham số ngày, giao dịch từ 00:00 đến 07:00 giờ Việt Nam nằm ở hai ngày khác nhau. Khi đối chiếu với dashboard cần tính theo cùng múi giờ.
- Nếu thư hoàn thành công phải gửi lại do lỗi SMTP tạm thời, thư này có thể tới sau thư báo hoàn chưa thành công. Hai thư có cùng mã yêu cầu hoàn để đối chiếu.
- `compose.yaml` đã có dịch vụ `scheduler` chạy `thanh-toan:quet` mỗi phút. Khi không dùng Compose cần `schedule:work` hoặc cron.
