# BE-CH · Trần Công Huy

**Giỏ, báo giá, giao dịch đặt, chuyển bước và xử lý hết hạn**  
Backend · Laravel và PostgreSQL · CNM-be · Nhóm 7ae · Giao việc dự kiến ngày 19/12/2026

[Mục lục repo](../README.md) · [Phiếu FE của Trần Công Huy](https://github.com/ThoKhang/CNM/blob/main/docs/bao-cao/tran-cong-huy.md) · [Phân công](../04-phan-cong.md) · [Bảng kiểm](../07-bang-kiem-yeu-cau.md) · [API](../08-hop-dong-api.md)

| Trường theo dõi | Ghi nhận |
| --- | --- |
| Trạng thái | Chưa có báo cáo thực hiện |
| Người duyệt đề xuất | Lê Duy Quốc (DQ) |
| Tên dùng trên nhánh | `conghuy` |
| Nhánh BE mẫu | `featurebe/conghuy-dathang` |
| Commit và tiêu đề PR mẫu | `featurebe/conghuy-dathang: Giữ tồn kho khi tạo đơn` |
| Giờ dự kiến | 29 giờ BE ở mức cơ sở, tổng hai repo 47–61 giờ |
| Giờ có thể làm ở BE và điều đang chờ | Chưa cập nhật |
| Mốc cuối | Tự kiểm và cập nhật phiếu trước 05/01/2027, duyệt 06/01, chốt bản nộp 07/01 |

## Kết quả chịu trách nhiệm tại CNM-be

Khóa SKU theo thứ tự, giữ và trả kho trong cùng giao dịch với đơn, chặn đặt trùng và âm kho, xử lý khi webhook đến đúng lúc đơn hết hạn. Gọi hàm ghi lịch sử của DH trong cùng giao dịch.

**Điều kiện nghiệm thu chung** — Hai khách mua chiếc cuối chỉ một đơn thành công. Mất phản hồi rồi gửi lại vẫn ra đơn cũ, không trừ thêm tồn.

### Nhánh và commit của Trần Công Huy trên CNM-be

Dùng `featurebe/conghuy-<chucnang>`. Giữ phần `featurebe/conghuy-` khi đổi việc. Viết liền tên chức năng bằng chữ thường không dấu, ví dụ `giohang`, `baogia`, `huydon`.

Mỗi commit bắt đầu bằng đúng tên nhánh, theo sau là `: ` và nội dung đã làm. Ghi mã yêu cầu ở phần báo cáo và mô tả PR. [Xem quy ước Git](../09-quy-uoc-git.md).

Xem trước mẫu tại gốc repo bằng lệnh sau.

```powershell
node tools/nhom-git.mjs mau conghuy dathang "Giữ tồn kho khi tạo đơn"
```

## Đầu vào và người cần phối hợp

MH giao chủ phiên, DH giao hàm ghi sổ, NC giao địa chỉ. DQ và CH chốt cách khóa đơn và thanh toán ngày 21/12. Phát thông báo cho NC và giao hàm tra đơn theo chủ cho TK.

## Việc phải giao tại BE

Hạn tháng 12 thuộc năm 2026, tháng 01 thuộc năm 2027. Đánh dấu sau khi có minh chứng trong phần báo cáo bên dưới.

- [ ] **BE-CH-1 · 21–24/12** — Tạo gio_hang, chi_tiet_gio_hang, don_hang, chi_tiet_don_hang và lich_su_trang_thai_don_hang. Giỏ duy nhất, gộp cùng SKU, kiểm chủ và số lượng dương. Công bố mã giả cho DQ.
- [ ] **BE-CH-2 · 25–26/12** — Tạo quote có hạn cho mua ngay và giỏ. Nhận khóa chống lặp theo chủ và so nội dung. Khóa SKU theo thứ tự, tính lại VND, ghi snapshot, giữ kho và gọi hàm ghi sổ của DH, bỏ dòng được mua và commit. Không gọi Stripe trong transaction.
- [ ] **BE-CH-3 · 27–28/12** — Giao phương thức chốt đã thu và chuyển bước cho DQ. Gắn quyền xem theo user và admin, truy xuất lịch sử, phát sự kiện sau commit. Kiểm nút mua và dữ liệu không đổi khi đổi tên xe.
- [ ] **BE-CH-4 · 29–30/12** — Chặn nhảy bước và hủy không lý do. Lọc danh sách, mua lại theo giá hiện tại. Lịch quá hạn đối soát DQ trước khi hủy. Trả tồn đúng một lần, gọi hàm ghi sổ của DH. Nếu đã thu thì tạo đề nghị hoàn.
- [ ] **BE-CH-5 · 30/12** — Kiểm tra đồng thời hết hạn với webhook và đơn nhiều dòng. Trả lỗi 409 có mã thống nhất, không âm kho hoặc mở lại đơn hủy.

- [ ] **BE-CH-6 · 24–30/12** — Viết giuHang và traHang, khóa các SKU theo ID tăng dần, kiểm lại giá và lượng, ghi sổ qua DH cùng transaction. Khóa đơn trước khi chuyển trạng thái. Khi đối soát ngoài DB, đọc lại trạng thái dưới khóa trước khi hủy. Cung cấp API tra đơn theo khóa ý định. Không giữ khóa khi gọi Stripe.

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

- [ ] **BE-CH-T4** — Dùng hai kết nối PostgreSQL độc lập cho hai khách mua chiếc cuối. Cho callback và lịch hết hạn chạy cùng lúc rồi chạy lại theo thứ tự ngược. Đối chiếu đơn, số dư và các dòng sổ.

**Bằng chứng cần có** — Test API giỏ và đơn, tổng tiền đối chiếu theo dòng, log mốc chuyển, nhật ký lúc webhook đến trùng thời điểm hết hạn và ảnh lịch sử giữ/trả đã ẩn khách.

**Phần đưa vào báo cáo chung** — Vẽ quy trình checkout, lịch sử đơn, cơ chế chống đặt lặp và cách xử lý khi hết hạn trùng lúc Stripe trả kết quả. Gửi bản đầu cho NC trước 31/12, bổ sung kết quả thực trước 05/01. Phần viết chung giữa hai phiếu chỉ cần gửi một lần.

## Báo cáo cá nhân bắt buộc sau mỗi lần hoàn thành

Cập nhật ngay trong PR của repo này. Ghi mã việc ở trên và mã dòng Word tương ứng. Mỗi lần giao thêm một dòng mới, giữ lại lịch sử cũ. Nếu bị chặn, ghi việc đang chờ, người hỗ trợ và thời điểm kiểm tra lại. Không đưa khóa dịch vụ, dữ liệu riêng hay thông tin thẻ vào minh chứng.

| Ngày và giờ | Mã việc và yêu cầu | Đã làm gì, tệp thay đổi | PR hoặc SHA BE | Phiên bản FE đã ghép | Kết quả, bằng chứng | Còn vướng và hạn |
| --- | --- | --- | --- | --- | --- | --- |
| — | — | — | — | — | — | — |

### Nhật ký kiểm thử trên BE

Ghi rõ API, vai trò, DB và trạng thái ban đầu. Chạy lại với dữ liệu thật trong môi trường thử nghiệm sau khi ghép hai repo. Ghi “mô phỏng” nếu còn dùng mock.

| Mã test và ngày | Điều kiện và thao tác hoặc lệnh | Mong đợi | Thực tế | Đạt, lỗi hoặc chưa chạy | Link bằng chứng |
| --- | --- | --- | --- | --- | --- |
| BE-CH-T1 | — | — | — | Chưa chạy | — |
| BE-CH-T2 | — | — | — | Chưa chạy | — |
| BE-CH-T3 | — | — | — | Chưa chạy | — |
| BE-CH-T4 | — | — | — | Chưa chạy | — |

### Chốt bàn giao

- [ ] Đã đính kèm kết quả test PostgreSQL, quyền truy cập, ví dụ request/response và migration hoặc cấu hình cần thêm.
- [ ] Đã nêu cách chạy lại, lỗi còn tồn tại và phần ngoài phạm vi.
- [ ] Đã liên kết PR của cả hai repo và cập nhật dòng phụ trách trong bảng kiểm chung sau khi được duyệt.
- [ ] Đã gửi phần PDF, chuẩn bị demo và xác nhận không còn dữ liệu nhạy cảm trong bằng chứng.

| Người xác nhận | Ngày | Phiên bản đã kiểm | Nhận xét, yêu cầu sửa hoặc kết luận |
| --- | --- | --- | --- |
| Trần Công Huy | — | — | Chưa tự xác nhận |
| Lê Duy Quốc | — | — | Chưa duyệt |
