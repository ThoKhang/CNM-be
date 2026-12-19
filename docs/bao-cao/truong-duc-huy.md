# BE-DH · Trương Đức Huy

**Bảng hàng hóa, dữ liệu SKU, ảnh và dịch vụ xuất nhập kho**  
Backend · Laravel và MySQL · CNM-be · Nhóm 7ae · Giao việc dự kiến ngày 19/12/2026

[Mục lục repo](../README.md) · [Phiếu FE của Trương Đức Huy](https://github.com/ThoKhang/CNM/blob/main/docs/bao-cao/truong-duc-huy.md) · [Phân công](../04-phan-cong.md) · [Bảng kiểm](../07-bang-kiem-yeu-cau.md) · [API](../08-hop-dong-api.md)

| Trường theo dõi | Ghi nhận |
| --- | --- |
| Trạng thái | Chưa có báo cáo thực hiện |
| Người duyệt đề xuất | Trần Công Huy (CH) |
| Tên dùng trên nhánh | `duchuy` |
| Nhánh BE mẫu | `featurebe/duchuy-sanpham` |
| Commit và tiêu đề PR mẫu | `featurebe/duchuy-sanpham: Trả danh sách biến thể của từng mẫu xe` |
| Giờ dự kiến | 17 giờ BE ở mức cơ sở, tổng hai repo 35–46 giờ |
| Giờ có thể làm ở BE và điều đang chờ | Chưa cập nhật |
| Mốc cuối | Tự kiểm và cập nhật phiếu trước 05/01/2027, duyệt 06/01, chốt bản nộp 07/01 |

## Kết quả chịu trách nhiệm tại CNM-be

Lược đồ sản phẩm, ảnh, SKU và sổ kho. Nhập, điều chỉnh, ghi biến động theo dữ liệu trước/sau của CH. Cung cấp dữ liệu thử và bảng cỡ.

**Điều kiện nghiệm thu chung** — Ảnh thuộc đúng mẫu, mỗi phạm vi chỉ có một ảnh chính. Sổ tồn khớp tổng nhập, điều chỉnh, giữ và trả.

### Nhánh và commit của Trương Đức Huy trên CNM-be

Dùng `featurebe/duchuy-<chucnang>`. Giữ phần `featurebe/duchuy-` khi đổi việc. Viết liền tên chức năng bằng chữ thường không dấu, ví dụ `bienthe`, `hinhanh`, `tonkho`.

Mỗi commit bắt đầu bằng đúng tên nhánh, theo sau là `: ` và nội dung đã làm. Ghi mã yêu cầu ở phần báo cáo và mô tả PR. [Xem quy ước Git](../09-quy-uoc-git.md).

Xem trước mẫu tại gốc repo bằng lệnh sau.

```powershell
node tools/nhom-git.mjs mau duchuy sanpham "Trả danh sách biến thể của từng mẫu xe"
```

## Đầu vào và người cần phối hợp

NH cung cấp hãng và danh mục, CH cung cấp FK đơn và transaction đặt. Giao dữ liệu mẫu cho mọi người 21–23/12. Cung cấp tài liệu thông số có phạm vi và bảng cỡ hợp lệ cho TK 25/12.

## Việc phải giao tại BE

Hạn tháng 12 thuộc năm 2026, tháng 01 thuộc năm 2027. Đánh dấu sau khi có minh chứng trong phần báo cáo bên dưới.

- [ ] **BE-DH-1 · 21–23/12** — Ánh xạ san_pham, bien_the_san_pham và hinh_anh_san_pham. Viết migration thêm cờ nổi bật, kiểm cột JSON chứa thông số. Seed mẫu 11, hai SKU 101 và 102, mẫu khác và phụ kiện. API chi tiết và liên quan.
- [ ] **BE-DH-2 · 24–25/12** — CRUD mẫu và biến thể, kiểm mã SKU và tổ hợp duy nhất, giá, kích thước và quan hệ. Tắt bán khi đã có lịch sử. Kiểm quan hệ lich_su_ton_kho với đơn và giao hàm ghi sổ cho CH.
- [ ] **BE-DH-3 · 26–28/12** — Xác thực loại, kích thước ảnh, đường dẫn do server cấp, FK kép, ràng buộc ảnh chính theo mẫu và theo SKU. Kiểm lại chọn cấu hình cho trang khách. Báo TK khi thay thông số.
- [ ] **BE-DH-4 · 29/12** — API kho, lọc, nhập và điều chỉnh có lý do. Khóa dòng, ghi biến động không âm, kiểm dấu thay đổi và số sau. Cấm ghi tồn qua endpoint chỉnh SKU.
- [ ] **BE-DH-5 · 30/12** — Cung cấp SKU thử và đối chiếu sổ kho khi CH kiểm tra hai giao dịch đồng thời. Đảm bảo rollback khi một dòng khác thiếu hàng. Đối chiếu số dư qua lịch sử.

- [ ] **BE-DH-6 · 24–25/12** — Cung cấp hàm ghiBienDong dùng chung transaction với bên gọi, kiểm loại, dấu và số trước/sau. Với giữ/trả do CH thực hiện chỉ ghi sổ một lần. Riêng nhập và điều chỉnh do DH quản lý cả thay đổi số lượng lẫn lịch sử.

## Trách nhiệm đối chiếu với Word

Các mã dưới đây là trách nhiệm tổng thể của Trương Đức Huy qua cả hai repo. Ghi quy tắc dữ liệu và quyền. Với chức năng thuần hiển thị, dẫn PR giao diện và ghi lý do không cần API mới.

| Nhóm | Dòng nhận chính | Hạn kiểm chung |
| --- | --- | --- |
| K06 · Chi tiết sản phẩm | K06-01, K06-02, K06-03, K06-04, K06-05, K06-06, K06-07, K06-08, K06-09, K06-10, K06-11, K06-13 | 28/12 |
| A06 · Quản lý sản phẩm | Toàn bộ 11 dòng | 25/12 |
| A07 · Quản lý biến thể sản phẩm | Toàn bộ 10 dòng | 25/12 |
| A08 · Quản lý hình ảnh sản phẩm | Toàn bộ 6 dòng | 28/12 |
| A09 · Quản lý kho hàng | Toàn bộ 8 dòng | 29/12 |
| H03 · Xử lý đơn hàng và tồn kho | H03-10 | 30/12 |

## Tình huống phải tự kiểm

- [ ] **BE-DH-T1** — Từ chối SKU trùng, ảnh sai sản phẩm và hai ảnh chính cùng phạm vi.
- [ ] **BE-DH-T2** — Hai khách cùng đặt SKU còn 1, đúng một bên thành công. Không có biến động nếu cả đơn rollback.
- [ ] **BE-DH-T3** — Gửi lặp lệnh hủy không hoàn hai lần. Điều chỉnh âm vượt tồn bị chặn.

- [ ] **BE-DH-T4** — Giả lập ghi lịch sử bị lỗi và xác nhận CH rollback cả thay đổi. Xuất dữ liệu mẫu còn 1 chiếc và bảng cỡ đã duyệt cho TK.

**Bằng chứng cần có** — Migration và kiểm ràng buộc, kết quả hai kết nối DB đồng thời, bảng tồn trước/sau và log không chứa dữ liệu riêng.

**Phần đưa vào báo cáo chung** — Vẽ quan hệ mẫu, SKU, ảnh và sổ kho. Chứng minh giữ và trả SKU cuối bằng hai yêu cầu đồng thời. Gửi bản đầu cho NC trước 31/12, bổ sung kết quả thực trước 05/01. Phần viết chung giữa hai phiếu chỉ cần gửi một lần.

## Báo cáo cá nhân bắt buộc sau mỗi lần hoàn thành

Cập nhật ngay trong PR của repo này. Ghi mã việc ở trên và mã dòng Word tương ứng. Mỗi lần giao thêm một dòng mới, giữ lại lịch sử cũ. Nếu bị chặn, ghi việc đang chờ, người hỗ trợ và thời điểm kiểm tra lại. Không đưa khóa dịch vụ, dữ liệu riêng hay thông tin thẻ vào minh chứng.

| Ngày và giờ | Mã việc và yêu cầu | Đã làm gì, tệp thay đổi | PR hoặc SHA BE | Phiên bản FE đã ghép | Kết quả, bằng chứng | Còn vướng và hạn |
| --- | --- | --- | --- | --- | --- | --- |
| — | — | — | — | — | — | — |

### Nhật ký kiểm thử trên BE

Ghi rõ API, vai trò, DB và trạng thái ban đầu. Chạy lại với dữ liệu thật trong môi trường thử nghiệm sau khi ghép hai repo. Ghi “mô phỏng” nếu còn dùng mock.

| Mã test và ngày | Điều kiện và thao tác hoặc lệnh | Mong đợi | Thực tế | Đạt, lỗi hoặc chưa chạy | Link bằng chứng |
| --- | --- | --- | --- | --- | --- |
| BE-DH-T1 | — | — | — | Chưa chạy | — |
| BE-DH-T2 | — | — | — | Chưa chạy | — |
| BE-DH-T3 | — | — | — | Chưa chạy | — |
| BE-DH-T4 | — | — | — | Chưa chạy | — |

### Chốt bàn giao

- [ ] Đã đính kèm kết quả test MySQL, quyền truy cập, ví dụ request/response và migration hoặc cấu hình cần thêm.
- [ ] Đã nêu cách chạy lại, lỗi còn tồn tại và phần ngoài phạm vi.
- [ ] Đã liên kết PR của cả hai repo và cập nhật dòng phụ trách trong bảng kiểm chung sau khi được duyệt.
- [ ] Đã gửi phần PDF, chuẩn bị demo và xác nhận không còn dữ liệu nhạy cảm trong bằng chứng.

| Người xác nhận | Ngày | Phiên bản đã kiểm | Nhận xét, yêu cầu sửa hoặc kết luận |
| --- | --- | --- | --- |
| Trương Đức Huy | — | — | Chưa tự xác nhận |
| Trần Công Huy | — | — | Chưa duyệt |
