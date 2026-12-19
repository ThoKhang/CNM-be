# BE-DQ · Lê Duy Quốc

**Phiên Stripe, webhook, lịch sử, hoàn tiền và đối soát**  
Backend · Laravel và MySQL · CNM-be · Nhóm 7ae · Giao việc dự kiến ngày 19/12/2026

[Mục lục repo](../README.md) · [Phiếu FE của Lê Duy Quốc](https://github.com/ThoKhang/CNM/blob/main/docs/bao-cao/le-duy-quoc.md) · [Phân công](../04-phan-cong.md) · [Bảng kiểm](../07-bang-kiem-yeu-cau.md) · [API](../08-hop-dong-api.md)

| Trường theo dõi | Ghi nhận |
| --- | --- |
| Trạng thái | Chưa có báo cáo thực hiện |
| Người duyệt đề xuất | Trần Văn Thọ Khang (TK) |
| Tên dùng trên nhánh | `duyquoc` |
| Nhánh BE mẫu | `featurebe/duyquoc-thanhtoan` |
| Commit và tiêu đề PR mẫu | `featurebe/duyquoc-thanhtoan: Đối chiếu khoản thu theo mã phiên Stripe` |
| Giờ dự kiến | 28 giờ BE ở mức cơ sở, tổng hai repo 45–59 giờ |
| Giờ có thể làm ở BE và điều đang chờ | Chưa cập nhật |
| Mốc cuối | Tự kiểm và cập nhật phiếu trước 05/01/2027, duyệt 06/01, chốt bản nộp 07/01 |

## Kết quả chịu trách nhiệm tại CNM-be

Tách sự kiện khỏi thay đổi nghiệp vụ. Xử lý webhook trùng, trễ, sai thứ tự, đối soát các lần thu, kiểm soát hoàn đồng thời và phục hồi sự kiện chờ.

**Điều kiện nghiệm thu chung** — Phát lại sự kiện theo thứ tự khác vẫn có cùng kết quả cuối. Khoản thu muộn vào đối soát, không mở lại đơn hủy.

### Nhánh và commit của Lê Duy Quốc trên CNM-be

Dùng `featurebe/duyquoc-<chucnang>`. Giữ phần `featurebe/duyquoc-` khi đổi việc. Viết liền tên chức năng bằng chữ thường không dấu, ví dụ `webhook`, `doisoat`, `hoantien`.

Mỗi commit bắt đầu bằng đúng tên nhánh, theo sau là `: ` và nội dung đã làm. Ghi mã yêu cầu ở phần báo cáo và mô tả PR. [Xem quy ước Git](../09-quy-uoc-git.md).

Xem trước mẫu tại gốc repo bằng lệnh sau.

```powershell
node tools/nhom-git.mjs mau duyquoc thanhtoan "Đối chiếu khoản thu theo mã phiên Stripe"
```

## Đầu vào và người cần phối hợp

CH chốt thứ tự khóa, cách xác nhận thu, hủy và hết hạn. NC nhận sự kiện thu, hoàn. NH cần thời điểm và tiền chốt. Xác minh quyền tài khoản thử và VND trước 22/12.

## Việc phải giao tại BE

Hạn tháng 12 thuộc năm 2026, tháng 01 thuộc năm 2027. Đánh dấu sau khi có minh chứng trong phần báo cáo bên dưới.

- [ ] **BE-DQ-1 · 21–22/12** — Thử SDK Stripe, Checkout VND, URL quay về và webhook bằng CLI. Ánh xạ thanh_toan và su_kien_webhook_stripe. Kiểm khóa duy nhất theo phiên, lần mở và lần chốt. Viết migration bổ sung yeu_cau_hoan_tien và chống hoàn trùng.
- [ ] **BE-DQ-2 · 25–27/12** — Kiểm chủ đơn, thời hạn và tiền BE. Dùng khóa chống lặp tại DB và Stripe. Tái sử dụng phiên còn mở. Xác minh chữ ký raw body, lưu sự kiện trước 2xx. Khớp đơn, tiền, tiền tệ và kết quả trước khi báo CH.
- [ ] **BE-DQ-3 · 28–30/12** — Xử lý thất bại, hết hạn, tiền đến muộn, lặp và đảo thứ tự. Không ghi đè trạng thái đã chốt. Đối soát theo mã thật trước khi mở lại hoặc báo CH trả kho. Ghi cảnh báo lệch.
- [ ] **BE-DQ-4 · 31/12–02/01** — API quản trị lịch sử lần thử, lọc và đối soát. Tạo hoàn toàn phần chống lặp, lưu ID, theo dõi trạng thái chờ hoặc lỗi, đồng bộ kết quả và thông báo NC sau commit.
- [ ] **BE-DQ-5 · 02/01** — Đặt quyền xử lý lại sự kiện đã xác minh, ghi ai yêu cầu và số lần. Quét sự kiện chờ bị bỏ sót. Giao NH dữ liệu tính thu trừ hoàn theo kỳ.

- [ ] **BE-DQ-6 · 27/12–02/01** — Dùng khóa sự kiện và điều kiện nghiệp vụ riêng. Phục hồi sự kiện đã lưu nhưng job chưa chạy. Tách trạng thái đối soát khi chưa biết kết quả. Đồng bộ tiền đến muộn, chuyển CH và NC đúng một lần sau chốt, lưu bằng chứng trước và sau.

## Trách nhiệm đối chiếu với Word

Các mã dưới đây là trách nhiệm tổng thể của Lê Duy Quốc qua cả hai repo. Ghi quy tắc dữ liệu và quyền. Với chức năng thuần hiển thị, dẫn PR giao diện và ghi lý do không cần API mới.

| Nhóm | Dòng nhận chính | Hạn kiểm chung |
| --- | --- | --- |
| K09 · Thanh toán (Stripe) | Toàn bộ 8 dòng | 30/12 |
| A11 · Quản lý thanh toán | Toàn bộ 11 dòng | 02/01 |
| H02 · Xử lý thanh toán Stripe | Toàn bộ 8 dòng | 30/12 |
| H03 · Xử lý đơn hàng và tồn kho | H03-07 | 30/12 |

## Tình huống phải tự kiểm

- [ ] **BE-DQ-T1** — Chữ ký sai bị từ chối. Cùng event hai lần và hai event cho cùng lần thu không chốt hai lần.
- [ ] **BE-DQ-T2** — Thu đến sau hủy vào đối soát, không tự giao. Chênh số tiền hoặc đơn khác bị chặn.
- [ ] **BE-DQ-T3** — Thử lại cùng khóa sau mất mạng không sinh phiên mới. Hai yêu cầu hoàn cùng lúc chỉ có một lần hợp lệ.

- [ ] **BE-DQ-T4** — Chạy bộ sự kiện trùng, đảo thứ tự, khác ID nhưng cùng phiên, lỗi giữa tiếp nhận và xử lý. So trạng thái cuối, số lần thông báo và mã đối soát.

**Bằng chứng cần có** — Chứng cứ Checkout thử VND, log ID rút gọn và trạng thái DB trước/sau từng ca, bản đối chiếu số lần thu và hoàn với Stripe sandbox.

**Phần đưa vào báo cáo chung** — Vẽ ba bên trình duyệt, Laravel, Stripe. Minh họa xác minh webhook, chống lặp, luồng hoàn, trạng thái bất thường và giới hạn môi trường thử. Gửi bản đầu cho NC trước 31/12, bổ sung kết quả thực trước 05/01. Phần viết chung giữa hai phiếu chỉ cần gửi một lần.

## Báo cáo cá nhân bắt buộc sau mỗi lần hoàn thành

Cập nhật ngay trong PR của repo này. Ghi mã việc ở trên và mã dòng Word tương ứng. Mỗi lần giao thêm một dòng mới, giữ lại lịch sử cũ. Nếu bị chặn, ghi việc đang chờ, người hỗ trợ và thời điểm kiểm tra lại. Không đưa khóa dịch vụ, dữ liệu riêng hay thông tin thẻ vào minh chứng.

| Ngày và giờ | Mã việc và yêu cầu | Đã làm gì, tệp thay đổi | PR hoặc SHA BE | Phiên bản FE đã ghép | Kết quả, bằng chứng | Còn vướng và hạn |
| --- | --- | --- | --- | --- | --- | --- |
| — | — | — | — | — | — | — |

### Nhật ký kiểm thử trên BE

Ghi rõ API, vai trò, DB và trạng thái ban đầu. Chạy lại với dữ liệu thật trong môi trường thử nghiệm sau khi ghép hai repo. Ghi “mô phỏng” nếu còn dùng mock.

| Mã test và ngày | Điều kiện và thao tác hoặc lệnh | Mong đợi | Thực tế | Đạt, lỗi hoặc chưa chạy | Link bằng chứng |
| --- | --- | --- | --- | --- | --- |
| BE-DQ-T1 | — | — | — | Chưa chạy | — |
| BE-DQ-T2 | — | — | — | Chưa chạy | — |
| BE-DQ-T3 | — | — | — | Chưa chạy | — |
| BE-DQ-T4 | — | — | — | Chưa chạy | — |

### Chốt bàn giao

- [ ] Đã đính kèm kết quả test MySQL, quyền truy cập, ví dụ request/response và migration hoặc cấu hình cần thêm.
- [ ] Đã nêu cách chạy lại, lỗi còn tồn tại và phần ngoài phạm vi.
- [ ] Đã liên kết PR của cả hai repo và cập nhật dòng phụ trách trong bảng kiểm chung sau khi được duyệt.
- [ ] Đã gửi phần PDF, chuẩn bị demo và xác nhận không còn dữ liệu nhạy cảm trong bằng chứng.

| Người xác nhận | Ngày | Phiên bản đã kiểm | Nhận xét, yêu cầu sửa hoặc kết luận |
| --- | --- | --- | --- |
| Lê Duy Quốc | — | — | Chưa tự xác nhận |
| Trần Văn Thọ Khang | — | — | Chưa duyệt |
