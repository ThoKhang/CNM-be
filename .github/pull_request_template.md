<!-- Tiêu đề gợi ý: featurebe/thokhang-tichhop: Tích hợp API sản phẩm, địa chỉ, giỏ hàng và thanh toán Stripe -->
<!-- Dành cho develop → main ngày 25/12/2026. Cập nhật phạm vi, phiên bản và kết quả nếu dùng cho PR khác. -->

## VELO7 · Backend · `develop` → `main`

**Đề nghị xử lý trước khi merge.** Laravel và MySQL chạy được trên Docker. Bộ kiểm thử còn **58 lỗi** và tài khoản đã khóa vẫn đọc được sổ địa chỉ bằng token cấp trước khi khóa.

Đã kiểm tra ngày 25/12/2026 trên `d3b8154` so với `main` tại `a0333b6`. Frontend đối chiếu là [CNM tại a68cc9b](https://github.com/ThoKhang/CNM/tree/a68cc9b6f2af8539231dd456454a6521898aefe7).

### Thay đổi so với main

| Phần việc | Thay đổi | Người thực hiện |
| --- | --- | --- |
| Tài khoản · K01 | Cấu hình Sanctum, thêm tên đăng nhập, mô hình tài khoản và dữ liệu mẫu. | Phạm Minh Huy |
| Danh mục và hãng · A04, A05 | Thêm mô hình, dữ liệu mẫu và ràng buộc tên danh mục gốc duy nhất. | Nguyễn Huỳnh |
| Chi tiết xe · K06 | Thêm API chi tiết, xe liên quan, ảnh, biến thể và dữ liệu xe mẫu. | Trương Đức Huy |
| Giỏ hàng · K07 | Thêm, sửa, xóa và chọn sản phẩm. Tính tổng, kiểm tra giá và tồn kho. | Trần Công Huy |
| Địa chỉ · K03 | Quản lý địa chỉ theo chủ sở hữu và đặt địa chỉ mặc định. | Trương Ngọc Châu |
| Thanh toán · K09, A11, H02 | Tạo phiên Stripe cho đơn đã có, xử lý webhook, đối soát và hoàn tiền. | Lê Duy Quốc |
| Docker và RAG · K12 | Thêm môi trường phát triển, cấu hình RAG và `EmbeddingService`. | Trần Văn Thọ Khang |

### Kết quả kiểm tra trên MySQL riêng

| Kiểm tra | Kết quả |
| --- | --- |
| Docker, migration và dữ liệu mẫu | API và DB đều báo `healthy`. Chạy được 11 migration, trong đó 8 migration mới so với `main`. |
| API dưới `/api/v1` | Health, chi tiết xe và xe liên quan trả 200 sau khi nạp mẫu. Thêm SKU hết hàng trả 409. Đọc địa chỉ của khách khác trả 404. |
| Tài khoản đã khóa, dùng lại token cũ | `GET /cart` trả 403 nhưng `GET /me/addresses` vẫn trả 200. |
| PHPUnit với `CART_MYSQL_TESTS=1` sau khi bổ sung cấu hình môi trường thử | **88/146 đạt, 58 lỗi**. Có 4 lỗi giỏ hàng do trùng tên danh mục gốc, 6 lỗi địa chỉ và 48 lỗi thanh toán do dữ liệu thử thiếu `ten_dang_nhap`. |
| Composer và Pint | Composer xác nhận cấu hình hợp lệ. Pint báo lỗi định dạng ở `User.php`, `bootstrap/app.php` và `routes/api.php`. |

Kết quả **146/146 đạt** chỉ xuất hiện khi sửa tạm dữ liệu kiểm thử trong container riêng. Nhánh `develop` tại `d3b8154` chưa có các sửa đổi đó.

### Việc cần kiểm tra trước khi duyệt

- [ ] Sửa `compose.cart-test.yaml` để truyền `DB_TEST_PASSWORD` và chép `.env.testing.example` vào thư mục chạy PHPUnit. Cấu hình hiện tại dừng ở bước migration.
- [ ] Sửa dữ liệu thử ở `CartDatabaseTestCase.php`, `DiaChiTest.php` và `DungDuLieuThanhToan.php`. Chạy lại toàn bộ PHPUnit trên MySQL thử và `php vendor/bin/pint --test`.
- [ ] Chặn token của tài khoản đã khóa và kiểm tra lại cả API địa chỉ lẫn giỏ hàng.

### Ảnh hưởng đến frontend và dữ liệu

FE có thể gọi API sản phẩm và địa chỉ. Đăng nhập, tạo đơn và hội thoại RAG chưa có API hoàn chỉnh. Stripe và dịch vụ tạo embedding mới được kiểm thử bằng mô phỏng.

Sao lưu MySQL trước khi chạy migration. Nếu cần quay lại `a0333b6`, kiểm tra tính tương thích của cấu trúc bảng và dữ liệu mới trước khi khôi phục bản sao lưu.

[Các API hiện có](https://github.com/ThoKhang/CNM-be/blob/d3b8154790f1d55392a048b48fb193230b180758/api/routes/api.php) · [Hướng dẫn MySQL](https://github.com/ThoKhang/CNM-be/blob/d3b8154790f1d55392a048b48fb193230b180758/docs/10-cai-dat-mysql.md) · [Phiếu công việc BE](https://github.com/ThoKhang/CNM-be/tree/d3b8154790f1d55392a048b48fb193230b180758/docs/bao-cao)
