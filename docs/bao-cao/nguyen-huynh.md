# BE-NH · Nguyễn Huỳnh

**API phân loại, tìm SKU và tổng hợp dashboard**  
Backend · Laravel và MySQL · CNM-be · Nhóm 7ae · Giao việc dự kiến ngày 19/12/2026

[Mục lục repo](../README.md) · [Phiếu FE của Nguyễn Huỳnh](https://github.com/ThoKhang/CNM/blob/main/docs/bao-cao/nguyen-huynh.md) · [Phân công](../04-phan-cong.md) · [Bảng kiểm](../07-bang-kiem-yeu-cau.md) · [API](../08-hop-dong-api.md)

| Trường theo dõi | Ghi nhận |
| --- | --- |
| Trạng thái | BE-NH-1 đã triển khai và tự kiểm, chờ Đức Huy xác nhận bàn giao |
| Người duyệt đề xuất | Trương Đức Huy (DH) |
| Tên dùng trên nhánh | `nguyenhuynh` |
| Nhánh BE mẫu | `featurebe/nguyenhuynh-timkiem` |
| Commit và tiêu đề PR mẫu | `featurebe/nguyenhuynh-timkiem: Lọc màu và giá trên cùng một SKU` |
| Giờ dự kiến | 22 giờ BE ở mức cơ sở, tổng hai repo 44–58 giờ |
| Giờ có thể làm ở BE và điều đang chờ | Chưa cập nhật |
| Mốc cuối | Tự kiểm và cập nhật phiếu trước 05/01/2027, duyệt 06/01, chốt bản nộp 07/01 |

## Kết quả chịu trách nhiệm tại CNM-be

Xây bộ lọc SKU chung cho danh sách và chatbot, chuẩn hóa tiếng Việt, kiểm kế hoạch truy vấn và tổng hợp thu, hoàn theo ngày riêng trước khi nối.

**Điều kiện nghiệm thu chung** — Bộ lọc cùng điều kiện trả cùng tập ứng viên ở API và chatbot. Đơn nhiều lần thử chỉ tính một lần thu.

### Nhánh và commit của Nguyễn Huỳnh trên CNM-be

Dùng `featurebe/nguyenhuynh-<chucnang>`. Giữ phần `featurebe/nguyenhuynh-` khi đổi việc. Viết liền tên chức năng bằng chữ thường không dấu, ví dụ `trangchu`, `danhmuc`, `thongke`.

Mỗi commit bắt đầu bằng đúng tên nhánh, theo sau là `: ` và nội dung đã làm. Ghi mã yêu cầu ở phần báo cáo và mô tả PR. [Xem quy ước Git](../09-quy-uoc-git.md).

Xem trước mẫu tại gốc repo bằng lệnh sau.

```powershell
node tools/nhom-git.mjs mau nguyenhuynh timkiem "Lọc màu và giá trên cùng một SKU"
```

## Đầu vào và người cần phối hợp

DH cần ID hãng, danh mục ngày 21/12. Dùng chung điều kiện hiển thị với DH và TK. CH chốt ngày đặt, giao. DQ chốt thời điểm thu và hoàn. DH chốt mức tồn.

## Việc phải giao tại BE

Hạn tháng 12 thuộc năm 2026, tháng 01 thuộc năm 2027. Đánh dấu sau khi có minh chứng trong phần báo cáo bên dưới.

- [ ] **BE-NH-1 · 20–21/12** — Ánh xạ thuong_hieu, danh_muc. Viết migration chặn trùng tên danh mục gốc sau khi kiểm tra dữ liệu. Seed cây hai cấp và hãng có trạng thái hiển thị. Chốt slug, phân trang, thứ tự ổn định với DH.
- [ ] **BE-NH-2 · 22–24/12** — API public và admin CRUD, quyền, logo, chống cha con vòng lặp, trùng tên cùng cha kể cả gốc, từ chối xóa khi có tham chiếu. Quy định ẩn cả nhánh.
- [ ] **BE-NH-3 · 25–27/12** — Gom điều kiện biến thể vào cùng truy vấn tồn tại, tính giá thấp nhất thỏa lọc, giới hạn sort và phân trang, xử lý tìm không dấu. Kiểm tra số truy vấn khi tải danh sách.
- [ ] **BE-NH-4 · 28/12** — /home trả cấu hình banner, nhóm mới, nổi bật theo cờ DH, bán chạy theo số lượng đã giao và theo danh mục. Không đưa SKU tắt vào kết quả.
- [ ] **BE-NH-5 · 31/12–02/01** — /admin/dashboard tổng hợp theo khoảng ngày Việt Nam. Tính thu và hoàn riêng trước khi nối dòng hàng. Trả đủ 13 chỉ số và danh sách A02, nhóm tồn kho chụp tại thời điểm xem.

- [ ] **BE-NH-6 · 25–27/12 và 02/01** — Cung cấp một dịch vụ locBienThe cho API và RAG. Chuẩn hóa truy vấn có/không dấu, giữ phân biệt mã SKU. Dùng `EXPLAIN ANALYZE` (MySQL 8.0.18 trở lên) trên truy vấn SELECT với dữ liệu thử, so số truy vấn và thời gian trước/sau tối ưu. Kiểm case dashboard hoàn tiền khác ngày thu.

## Trách nhiệm đối chiếu với Word

Các mã dưới đây là trách nhiệm tổng thể của Nguyễn Huỳnh qua cả hai repo. Ghi quy tắc dữ liệu và quyền. Với chức năng thuần hiển thị, dẫn PR giao diện và ghi lý do không cần API mới.

| Nhóm | Dòng nhận chính | Hạn kiểm chung |
| --- | --- | --- |
| K04 · Trang chủ | Toàn bộ 7 dòng | 28/12 |
| K05 · Tra cứu sản phẩm | Toàn bộ 14 dòng | 27/12 |
| A02 · Dashboard | Toàn bộ 13 dòng | 02/01 |
| A04 · Quản lý danh mục | Toàn bộ 8 dòng | 24/12 |
| A05 · Quản lý thương hiệu | Toàn bộ 8 dòng | 24/12 |

## Tình huống phải tự kiểm

- [ ] **BE-NH-T1** — Không tạo vòng A → B → A hoặc hai nút gốc cùng tên. Hãng được tham chiếu không thể xóa.
- [ ] **BE-NH-T2** — Hai SKU khác nhau lần lượt thỏa giá và màu không làm mẫu lọt qua bộ lọc kết hợp.
- [ ] **BE-NH-T3** — Đơn hai dòng ba lần thử chỉ được tính một lần thu. Hoàn khác ngày trừ đúng kỳ.

- [ ] **BE-NH-T4** — So tập ID trước phân trang của tìm kiếm và bot ở ít nhất 6 bộ điều kiện, gồm hai SKU chỉ khớp từng phần. Đính kèm kế hoạch truy vấn và kết quả đối chiếu.

**Bằng chứng cần có** — JSON truy vấn lọc trước/sau ẩn, test cây và phân trang. Bảng số liệu tự tính theo từng kỳ so với API và test quyền 403.

**Phần đưa vào báo cáo chung** — Minh họa người dùng lọc cùng lúc nhiều điều kiện và giải thích cách đối chiếu doanh thu với các lần hoàn. Gửi bản đầu cho NC trước 31/12, bổ sung kết quả thực trước 05/01. Phần viết chung giữa hai phiếu chỉ cần gửi một lần.

## Báo cáo cá nhân bắt buộc sau mỗi lần hoàn thành

Cập nhật ngay trong PR của repo này. Ghi mã việc ở trên và mã dòng Word tương ứng. Mỗi lần giao thêm một dòng mới, giữ lại lịch sử cũ. Nếu bị chặn, ghi việc đang chờ, người hỗ trợ và thời điểm kiểm tra lại. Không đưa khóa dịch vụ, dữ liệu riêng hay thông tin thẻ vào minh chứng.

| Ngày và giờ | Mã việc và yêu cầu | Đã làm gì, tệp thay đổi | PR hoặc SHA BE | Phiên bản FE đã ghép | Kết quả, bằng chứng | Còn vướng và hạn |
| --- | --- | --- | --- | --- | --- | --- |
| 20/12/2026 20:03 (UTC+7) | BE-NH-1 · Dữ liệu nền A04 và A05 | Ánh xạ model, thêm ràng buộc tên danh mục gốc và seed cây hai cấp, hãng hiện/ẩn | `1ed5db5`, `dd5400a`, `300ea49` | — | Pint và 23/23 test đạt. Kiểm tra migration và seed trên MySQL 9.6 cục bộ. | Chờ Đức Huy xác nhận ID, slug và thứ tự phân trang trước mốc 21/12. |

### Dữ liệu mẫu bàn giao cho Đức Huy

Chạy các lệnh sau trong `CNM-be/api` khi Laravel đã kết nối tới MySQL dự án.

```powershell
php artisan migrate
php artisan db:seed --class=CatalogTaxonomySeeder
```

Seeder chạy theo yêu cầu. Dùng `duong_dan_tinh` để tra khóa chính trong cơ sở dữ liệu đang dùng. ID tự tăng giữ nguyên khi chạy lại seed trên cùng cơ sở dữ liệu và có thể khác giữa các máy.

| Cây danh mục | Slug | ID đã kiểm tra cục bộ |
| --- | --- | ---: |
| Xe đạp | `xe-dap` | 15 |
| Xe đạp → Đường trường | `duong-truong` | 16 |
| Xe đạp → Địa hình | `dia-hinh` | 17 |
| Xe đạp → Đường phố | `do-thi` | 18 |
| Xe đạp → Gravel | `gravel` | 19 |
| Phụ kiện | `phu-kien` | 20 |
| Phụ kiện → Mũ bảo hiểm | `mu-bao-hiem` | 21 |

| Slug hãng | ID đã kiểm tra cục bộ | Hiển thị |
| --- | ---: | --- |
| `velo7` | 1 | Có |
| `city` | 2 | Có |
| `ridge` | 3 | Có |
| `aero` | 4 | Có |
| `terra` | 5 | Có |
| `velo7-thu-nghiem` | 6 | Không |

Đề xuất để Đức Huy xác nhận theo [hợp đồng API](../08-hop-dong-api.md). Slug viết thường, không dấu, phân cách bằng gạch nối và duy nhất trong từng bảng. Danh sách phân trang dùng `page` từ 1, `per_page` mặc định 12, tối đa 50. Sắp xếp mặc định theo tên tăng dần rồi theo ID tăng dần để giữ thứ tự khi tên trùng.

Kết quả kiểm tra trên MySQL. Migration dừng trước khi sửa schema nếu có tên gốc trùng. Sau khi áp dụng, thêm tên gốc trùng hoặc chuyển danh mục con lên gốc với tên đã có đều bị từ chối. Danh mục con cùng tên được phép nếu khác cha. Đã rollback rồi áp dụng lại migration thành công. Seed hai lần giữ nguyên ID, quan hệ cha–con và trạng thái hiển thị đã chỉnh.

### Nhật ký kiểm thử trên BE

Ghi rõ API, vai trò, DB và trạng thái ban đầu. Chạy lại với dữ liệu thật trong môi trường thử nghiệm sau khi ghép hai repo. Ghi “mô phỏng” nếu còn dùng mock.

| Mã test và ngày | Điều kiện và thao tác hoặc lệnh | Mong đợi | Thực tế | Đạt, lỗi hoặc chưa chạy | Link bằng chứng |
| --- | --- | --- | --- | --- | --- |
| BE-NH-T1 | — | — | — | Chưa chạy | — |
| BE-NH-T2 | — | — | — | Chưa chạy | — |
| BE-NH-T3 | — | — | — | Chưa chạy | — |
| BE-NH-T4 | — | — | — | Chưa chạy | — |

### Chốt bàn giao

- [ ] Đã đính kèm kết quả test MySQL, quyền truy cập, ví dụ request/response và migration hoặc cấu hình cần thêm.
- [ ] Đã nêu cách chạy lại, lỗi còn tồn tại và phần ngoài phạm vi.
- [ ] Đã liên kết PR của cả hai repo và cập nhật dòng phụ trách trong bảng kiểm chung sau khi được duyệt.
- [ ] Đã gửi phần PDF, chuẩn bị demo và xác nhận không còn dữ liệu nhạy cảm trong bằng chứng.

| Người xác nhận | Ngày | Phiên bản đã kiểm | Nhận xét, yêu cầu sửa hoặc kết luận |
| --- | --- | --- | --- |
| Nguyễn Huỳnh | — | — | Chưa tự xác nhận |
| Trương Đức Huy | — | — | Chưa duyệt |
