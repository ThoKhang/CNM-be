# BE-NC · Trương Ngọc Châu

**API hồ sơ, địa chỉ, đánh giá, queue và Mailtrap**  
Backend · Laravel và MySQL · CNM-be · Nhóm 7ae · Giao việc dự kiến ngày 19/12/2026

[Mục lục repo](../README.md) · [Phiếu FE của Trương Ngọc Châu](https://github.com/ThoKhang/CNM/blob/main/docs/bao-cao/truong-ngoc-chau.md) · [Phân công](../04-phan-cong.md) · [Bảng kiểm](../07-bang-kiem-yeu-cau.md) · [API](../08-hop-dong-api.md)

| Trường theo dõi | Ghi nhận |
| --- | --- |
| Trạng thái | Đang thực hiện (`BE-NC-1` và `FE-NC-1` đã hoàn thiện mã nguồn + test cục bộ; chờ thử Mailtrap & ghép phiên đăng nhập MH) |
| Người duyệt đề xuất | Phạm Minh Huy (MH) |
| Tên dùng trên nhánh | `ngocchau` |
| Nhánh BE mẫu | `featurebe/ngocchau-diachi` |
| Commit và tiêu đề PR mẫu | `featurebe/ngocchau-diachi: Kiểm tra quyền sửa địa chỉ giao hàng` |
| Giờ dự kiến | 17 giờ BE ở mức cơ sở, tổng hai repo 35–46 giờ |
| Giờ có thể làm ở BE và điều đang chờ | Chưa cập nhật |
| Mốc cuối | Tự kiểm và cập nhật phiếu trước 05/01/2027, duyệt 06/01, chốt bản nộp 07/01 |

## Kết quả chịu trách nhiệm tại CNM-be

API hồ sơ, sổ địa chỉ, đánh giá, tám mẫu thư và ghi log từng lần. Cung cấp tác vụ gửi một lần cho cơ chế thử lại của MH. Biên tập PDF.

**Điều kiện nghiệm thu chung** — Địa chỉ mặc định duy nhất, chỉ chủ dòng đã giao được đánh giá. Đối chiếu đủ tám mẫu trong Mailtrap.

### Nhánh và commit của Trương Ngọc Châu trên CNM-be

Dùng `featurebe/ngocchau-<chucnang>`. Giữ phần `featurebe/ngocchau-` khi đổi việc. Viết liền tên chức năng bằng chữ thường không dấu, ví dụ `hoso`, `danhgia`, `email`.

Mỗi commit bắt đầu bằng đúng tên nhánh, theo sau là `: ` và nội dung đã làm. Ghi mã yêu cầu ở phần báo cáo và mô tả PR. [Xem quy ước Git](../09-quy-uoc-git.md).

Xem trước mẫu tại gốc repo bằng lệnh sau.

```powershell
node tools/nhom-git.mjs mau ngocchau diachi "Kiểm tra quyền sửa địa chỉ giao hàng"
```

## Đầu vào và người cần phối hợp

MH giao giao diện xác thực và loại mã. CH giao đơn, dòng và sự kiện trạng thái. DQ giao thu và hoàn. Giao dữ liệu nhận xét cho DH. Thống nhất khóa sự kiện trước khi viết job.

## Việc phải giao tại BE

Hạn tháng 12 thuộc năm 2026, tháng 01 thuộc năm 2027. Đánh dấu sau khi có minh chứng trong phần báo cáo bên dưới.

- [ ] **BE-NC-1 · 20–23/12** — Ánh xạ dia_chi_nguoi_dung, kiểm khóa duy nhất cho địa chỉ mặc định, policy theo chủ, đổi mặc định trong transaction. Thử SMTP Mailtrap trước 22/12. Địa chỉ trả ID dùng được ngay khi checkout.
- [ ] **BE-NC-2 · 24–26/12** — Cập nhật hồ sơ allowlist, cấm sửa vai trò. Xác thực ảnh, lưu an toàn. Mở rộng lich_su_gui_mail chống gửi lặp, tạo mẫu xác thực, reset với MH. Bảo vệ bí mật trong payload queue và log.
- [ ] **BE-NC-3 · 27–29/12** — Ánh xạ danh_gia và kiểm FK đến chi_tiet_don_hang. Nối đúng chủ, sản phẩm và trạng thái da_giao. API trung bình, lọc và lịch sử. API nhật ký thư chỉ admin, ghi loại, kết quả và lỗi an toàn.
- [ ] **BE-NC-4 · 30/12** — Kiểm 1–5 sao và unique theo dòng, lọc admin. Chốt sự kiện thư với CH, DQ, dùng mã sự kiện của MH, ghi nhận lỗi tạm thời hoặc mất phản hồi SMTP để MH kiểm soát retry.
- [ ] **BE-NC-5 · 31/12–02/01** — Kiểm đủ xác thực, reset, trả tiền, xác nhận đơn, đang giao, đã giao, hủy, hoàn. Đối chiếu nguồn phát, job, log và hộp thư. Kiểm chương DB trong PDF theo migration thật.

- [ ] **BE-NC-6 · 25–29/12** — Viết guiMotLan nhận sự kiện đã được MH cấp lượt. Ghi một kết quả cho mỗi lần, trả mã loại lỗi để MH quyết định thử lại. Không tạo thêm vòng thử lại riêng. Đối chiếu log với Mailtrap và cung cấp FAQ đã kiểm cho TK.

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

## Tình huống phải tự kiểm

- [ ] **BE-NC-T1** — Đổi mặc định đồng thời không tạo hai địa chỉ mặc định. User không cập nhật vai trò bằng form hồ sơ.
- [ ] **BE-NC-T2** — Không thể đánh giá dòng người khác, chưa giao hoặc đánh giá lại. Trung bình tính đúng.
- [ ] **BE-NC-T3** — Sự kiện lặp không tạo thêm job gửi đã hoàn tất. SMTP lỗi có lịch sử và dừng retry đúng mức.

- [ ] **BE-NC-T4** — Dùng một sự kiện có hai lần thử, đối chiếu số bản ghi với MH và kiểm tra thư thực nhận trong hộp Sandbox.

**Bằng chứng cần có** — Bảng tám mẫu email với mã sự kiện, thời điểm và kết quả đã che dữ liệu. Kết quả test quyền địa chỉ, đánh giá, log, mail lỗi và lần thử lại.

**Phần đưa vào báo cáo chung** — Viết phần hồ sơ, đánh giá và email. Biên tập mục lục, thống nhất hình minh họa, kiểm ERD, phiên bản, liên kết và xuất PDF đã kiểm tra cùng TK. Tổng hợp bản đầu từ cả nhóm ngày 31/12, bổ sung kết quả thực trước 05/01. Phần viết chung giữa hai phiếu chỉ cần gửi một lần.

## Báo cáo cá nhân bắt buộc sau mỗi lần hoàn thành

Cập nhật ngay trong PR của repo này. Ghi mã việc ở trên và mã dòng Word tương ứng. Mỗi lần giao thêm một dòng mới, giữ lại lịch sử cũ. Nếu bị chặn, ghi việc đang chờ, người hỗ trợ và thời điểm kiểm tra lại. Không đưa khóa dịch vụ, dữ liệu riêng hay thông tin thẻ vào minh chứng.

| Ngày và giờ | Mã việc và yêu cầu | Đã làm gì, tệp thay đổi | PR hoặc SHA BE | Phiên bản FE đã ghép | Kết quả, bằng chứng | Còn vướng và hạn |
| --- | --- | --- | --- | --- | --- | --- |
| 20/12/2026 | `FE-NC-1` · `K03-01..05`, `K08-03` | Hoàn thiện `web/src` (`demo.ts`, `addressModel.ts`, `addressApi.ts`, `AddressBook.tsx`, `Account.tsx`, `Shopping.tsx`, `account.css`, `tests/addresses.test.mjs`): đủ thêm, sửa, xóa, đặt mặc định, chọn địa chỉ mới ngay khi checkout, bỏ ô nhập quận/huyện trên UI theo bộ máy 2 cấp (truyền `quan_huyen: null` theo hợp đồng API), hiển thị lỗi từng trường (validation + `422`), trạng thái chưa có địa chỉ ở cả trang địa chỉ và checkout, đồng bộ địa chỉ mặc định khi mở lại checkout (`FE-NC-T1`), fallback xem trước khi nhận `401`/offline. | Chưa commit (đang nằm trong `CNM-be/web` trên `featurebe/ngocchau-diachi`) | Đã nối API `/api/v1/me/addresses*` (fallback xem trước khi `401`) | Trong container `node:24-alpine`: `oxlint` **0 cảnh báo, 0 lỗi**; `node --test` **11/11 đạt** (gồm 4 test `FE-NC-1`/`FE-NC-T1`); `tsc -b && vite build` **thành công**. | Chưa tách/đồng bộ sang repo `CNM` nhánh `featurefe/ngocchau-diachi` và chưa test E2E cùng phiên đăng nhập MH thật. |
| 20/12/2026 | `BE-NC-1` · `K03-01..05`, `K08-03` | Nhánh `featurebe/ngocchau-diachi`: thêm model `DiaChiNguoiDung`, quan hệ `User::diaChis()`, `DiaChiNguoiDungPolicy` (đăng ký trong `AppServiceProvider`), `StoreDiaChiRequest`, `UpdateDiaChiRequest`, `DiaChiNguoiDungResource`, `DiaChiService` (transaction + `lockForUpdate()` trên dòng `nguoi_dung`, bỏ mặc định cũ trước khi bật mới), `DiaChiController`, 6 route `/api/v1/me/addresses*` bảo vệ bởi `auth:sanctum`, lệnh `mail:test-smtp`, test `DiaChiNguoiDungTest` và `DiaChiTest`. | Chưa commit (working tree `featurebe/ngocchau-diachi`) | Đã ghép `FE-NC-1` cục bộ | Docker `db` (MySQL 8.4) + `api` đều **healthy** (`GET /api/v1/health` = 200, `GET /api/v1/me/addresses` chưa đăng nhập = 401). PHPUnit SQLite: **13/13 đạt (84 assertions)**. `DiaChiTest` trên **MySQL 8.4 thật (`shop_xe_dap`)**: **7/7 đạt (46 assertions)**, rollback sạch (0 dòng còn lại). Laravel Pint: **passed**. | Còn cần thử **SMTP Mailtrap** (hạn 22/12) và test cạnh tranh 2 phiên đồng thời + ghép phiên đăng nhập MH thật (hạn 23/12). |

### Nhật ký kiểm thử trên BE

Ghi rõ API, vai trò, DB và trạng thái ban đầu. Chạy lại với dữ liệu thật trong môi trường thử nghiệm sau khi ghép hai repo. Ghi “mô phỏng” nếu còn dùng mock.

| Mã test và ngày | Điều kiện và thao tác hoặc lệnh | Mong đợi | Thực tế | Đạt, lỗi hoặc chưa chạy | Link bằng chứng |
| --- | --- | --- | --- | --- | --- |
| BE-NC-T1 · 20/12/2026 | Chạy `DiaChiTest` trên MySQL 8.4 `shop_xe_dap` (`lockForUpdate` khi đổi mặc định + chèn trùng `la_dia_chi_mac_dinh = 1`) | Chỉ tối đa 1 địa chỉ mặc định mỗi người dùng; ràng buộc `UNIQUE(ma_nguoi_dung_mac_dinh)` chặn chèn trùng | `DiaChiTest` đạt 7/7 (46 assertions), rollback sạch. Chưa test 2 phiên song song và chưa có `BE-NC-2` (chặn sửa vai trò hồ sơ) | Đạt một phần (chạy xong phần địa chỉ; chờ `BE-NC-2` & test 2 phiên) | [DiaChiTest.php](../../api/tests/Feature/DiaChiTest.php) |
| BE-NC-T2 | — | — | — | Chưa chạy | — |
| BE-NC-T3 | — | — | — | Chưa chạy | — |
| BE-NC-T4 | — | — | — | Chưa chạy | — |

### Chốt bàn giao

- [ ] Đã đính kèm kết quả test MySQL, quyền truy cập, ví dụ request/response và migration hoặc cấu hình cần thêm.
- [ ] Đã nêu cách chạy lại, lỗi còn tồn tại và phần ngoài phạm vi.
- [ ] Đã liên kết PR của cả hai repo và cập nhật dòng phụ trách trong bảng kiểm chung sau khi được duyệt.
- [ ] Đã gửi phần PDF, chuẩn bị demo và xác nhận không còn dữ liệu nhạy cảm trong bằng chứng.

| Người xác nhận | Ngày | Phiên bản đã kiểm | Nhận xét, yêu cầu sửa hoặc kết luận |
| --- | --- | --- | --- |
| Trương Ngọc Châu | — | — | Chưa tự xác nhận |
| Phạm Minh Huy | — | — | Chưa duyệt |
