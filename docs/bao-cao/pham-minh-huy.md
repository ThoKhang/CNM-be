# BE-MH · Phạm Minh Huy

**Khung API, Sanctum, Socialite, tài khoản và kiểm soát quyền**  
Backend · Laravel và MySQL · CNM-be · Nhóm 7ae · Giao việc dự kiến ngày 19/12/2026

[Mục lục repo](../README.md) · [Phiếu FE của Phạm Minh Huy](https://github.com/ThoKhang/CNM/blob/main/docs/bao-cao/pham-minh-huy.md) · [Phân công](../04-phan-cong.md) · [Bảng kiểm](../07-bang-kiem-yeu-cau.md) · [API](../08-hop-dong-api.md)

| Trường theo dõi | Ghi nhận |
| --- | --- |
| Trạng thái | Chưa có báo cáo thực hiện |
| Người duyệt đề xuất | Trương Ngọc Châu (NC) |
| Tên dùng trên nhánh | `minhhuy` |
| Nhánh BE mẫu | `featurebe/minhhuy-dangnhap` |
| Commit và tiêu đề PR mẫu | `featurebe/minhhuy-dangnhap: Kiểm tra tên đăng nhập và mật khẩu` |
| Giờ dự kiến | 27 giờ BE ở mức cơ sở, tổng hai repo 45–59 giờ |
| Giờ có thể làm ở BE và điều đang chờ | Chưa cập nhật |
| Mốc cuối | Tự kiểm và cập nhật phiếu trước 05/01/2027, duyệt 06/01, chốt bản nộp 07/01 |

## Kết quả chịu trách nhiệm tại CNM-be

Sanctum và OAuth có state, thu hồi phiên, kiểm chính sách từng API, bảo vệ mã dùng một lần. Phụ trách khóa chống gửi trùng và chính sách thử lại thư H01-10.

**Điều kiện nghiệm thu chung** — Đăng xuất ở tab A làm tab B mất dữ liệu riêng. Một sự kiện thư bị phát lại không gửi thêm thư đã thành công.

### Nhánh và commit của Phạm Minh Huy trên CNM-be

Dùng `featurebe/minhhuy-<chucnang>`. Giữ phần `featurebe/minhhuy-` khi đổi việc. Viết liền tên chức năng bằng chữ thường không dấu, ví dụ `dangky`, `phanquyen`, `quenmatkhau`.

Mỗi commit bắt đầu bằng đúng tên nhánh, theo sau là `: ` và nội dung đã làm. Ghi mã yêu cầu ở phần báo cáo và mô tả PR. [Xem quy ước Git](../09-quy-uoc-git.md).

Xem trước mẫu tại gốc repo bằng lệnh sau.

```powershell
node tools/nhom-git.mjs mau minhhuy dangnhap "Kiểm tra tên đăng nhập và mật khẩu"
```

## Đầu vào và người cần phối hợp

NH chốt origin FE, TK giao MySQL và hai tệp SQL khởi tạo, NC nhận sự kiện thư. Chia sẻ cấu trúc /me, mã lỗi và user seed cho tất cả. Xác nhận callback Google/Facebook trước 22/12.

## Việc phải giao tại BE

Hạn tháng 12 thuộc năm 2026, tháng 01 thuộc năm 2027. Đánh dấu sau khi có minh chứng trong phần báo cáo bên dưới.

- [ ] **BE-MH-1 · 20–21/12** — Khởi tạo api, health, Sanctum, config mẫu và DB test. Nạp 23 bảng MySQL theo [hướng dẫn](../05-cong-nghe.md), ánh xạ nguoi_dung, tai_khoan_mang_xa_hoi, ma_xac_thuc. Viết migration bổ sung ten_dang_nhap và các bảng session, cache, queue. Ánh xạ tên khóa tiếng Việt, seed đủ vai trò. Điều phối thứ tự FK.
- [ ] **BE-MH-2 · 22–24/12** — Đăng ký, đăng nhập bằng tên hoặc email chuẩn hóa, băm mật khẩu, tái tạo và hủy phiên. Kiểm hoạt động và quyền admin ở BE. Thử Socialite với từng provider, callback có session và state.
- [ ] **BE-MH-3 · 25–26/12** — Làm xác thực, gửi lại, quên, reset token có hạn dùng một lần và đổi mật khẩu. Gắn provider chỉ khi chứng minh quyền, chặn liên kết trùng và gỡ phương thức cuối. Không lưu token gốc.
- [ ] **BE-MH-4 · 27–28/12** — CRUD theo B02, khóa/mở, không tự nâng quyền, chặn khóa admin cuối. Lấy lịch sử qua dịch vụ CH. Kiểm quy tắc khi tài khoản có đơn.
- [ ] **BE-MH-5 · 02/01** — Rà middleware, policy các phần với từng chủ, rate limit, mã truy vết, ngoại lệ, token quá hạn. Chạy test với bốn kiểu phiên và ghi phần H04.

- [ ] **BE-MH-6 · 24–26/12 và 02/01** — Cấp phiên mới khi đổi danh tính, chặn phiên cũ của tài khoản bị khóa, kiểm lại quyền trước khi liên kết OAuth. Tạo cơ chế H01-10 với khóa sự kiện, chỉ thử lại lỗi tạm thời tối đa 3 lần gửi tính cả lần đầu. Đưa lần gửi không rõ kết quả vào hàng kiểm tra. Giao hợp đồng job cho NC ngày 26/12, đối chiếu đủ thư ngày 02/01.

## Trách nhiệm đối chiếu với Word

Các mã dưới đây là trách nhiệm tổng thể của Phạm Minh Huy qua cả hai repo. Ghi quy tắc dữ liệu và quyền. Với chức năng thuần hiển thị, dẫn PR giao diện và ghi lý do không cần API mới.

| Nhóm | Dòng nhận chính | Hạn kiểm chung |
| --- | --- | --- |
| K01 · Xác thực tài khoản (Authentication) | Toàn bộ 10 dòng | 26/12 |
| K02 · Quản lý tài khoản cá nhân | K02-04, K02-05 | 26/12 |
| A01 · Xác thực quản trị viên | A01-01, A01-02, A01-03, A01-05 | 24/12 |
| A03 · Quản lý người dùng | Toàn bộ 8 dòng | 28/12 |
| H01 · Gửi email qua Mailtrap | H01-10 | 02/01 |
| H04 · Bảo mật hệ thống | Toàn bộ 8 dòng | 02/01 |

## Tình huống phải tự kiểm

- [ ] **BE-MH-T1** — Đăng ký hai username trùng sau chuẩn hóa bị từ chối. Mật khẩu không xuất hiện trong JSON.
- [ ] **BE-MH-T2** — Link đã dùng hoặc quá hạn không thể dùng lần nữa. Không gộp tự động hai tài khoản cùng email từ callback.
- [ ] **BE-MH-T3** — Khách nhận 401, user nhận 403 khi gọi admin. Tài khoản khóa bị chặn cả trên phiên cũ.

- [ ] **BE-MH-T4** — Chạy hai worker cùng sự kiện. Chỉ một worker nhận việc. Mô phỏng lỗi tạm, thành công và lỗi không rõ kết quả, lưu số lần và kết luận theo mã sự kiện.

**Bằng chứng cần có** — Danh sách route và middleware, kết quả test auth/RBAC, mẫu JSON đã ẩn dữ liệu và xác nhận OAuth thật từ hai provider.

**Phần đưa vào báo cáo chung** — Vẽ luồng đăng nhập thường, OAuth và bảng quyền khách, user, admin. Trình bày một lần khóa tài khoản khi đang đăng nhập. Gửi bản đầu cho NC trước 31/12, bổ sung kết quả thực trước 05/01. Phần viết chung giữa hai phiếu chỉ cần gửi một lần.

## Báo cáo cá nhân bắt buộc sau mỗi lần hoàn thành

Cập nhật ngay trong PR của repo này. Ghi mã việc ở trên và mã dòng Word tương ứng. Mỗi lần giao thêm một dòng mới, giữ lại lịch sử cũ. Nếu bị chặn, ghi việc đang chờ, người hỗ trợ và thời điểm kiểm tra lại. Không đưa khóa dịch vụ, dữ liệu riêng hay thông tin thẻ vào minh chứng.

| Ngày và giờ | Mã việc và yêu cầu | Đã làm gì, tệp thay đổi | PR hoặc SHA BE | Phiên bản FE đã ghép | Kết quả, bằng chứng | Còn vướng và hạn |
| --- | --- | --- | --- | --- | --- | --- |
| — | — | — | — | — | — | — |

### Nhật ký kiểm thử trên BE

Ghi rõ API, vai trò, DB và trạng thái ban đầu. Chạy lại với dữ liệu thật trong môi trường thử nghiệm sau khi ghép hai repo. Ghi “mô phỏng” nếu còn dùng mock.

| Mã test và ngày | Điều kiện và thao tác hoặc lệnh | Mong đợi | Thực tế | Đạt, lỗi hoặc chưa chạy | Link bằng chứng |
| --- | --- | --- | --- | --- | --- |
| BE-MH-T1 | — | — | — | Chưa chạy | — |
| BE-MH-T2 | — | — | — | Chưa chạy | — |
| BE-MH-T3 | — | — | — | Chưa chạy | — |
| BE-MH-T4 | — | — | — | Chưa chạy | — |

### Chốt bàn giao

- [ ] Đã đính kèm kết quả test MySQL, quyền truy cập, ví dụ request/response và migration hoặc cấu hình cần thêm.
- [ ] Đã nêu cách chạy lại, lỗi còn tồn tại và phần ngoài phạm vi.
- [ ] Đã liên kết PR của cả hai repo và cập nhật dòng phụ trách trong bảng kiểm chung sau khi được duyệt.
- [ ] Đã gửi phần PDF, chuẩn bị demo và xác nhận không còn dữ liệu nhạy cảm trong bằng chứng.

| Người xác nhận | Ngày | Phiên bản đã kiểm | Nhận xét, yêu cầu sửa hoặc kết luận |
| --- | --- | --- | --- |
| Phạm Minh Huy | — | — | Chưa tự xác nhận |
| Trương Ngọc Châu | — | — | Chưa duyệt |
