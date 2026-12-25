# Kế hoạch triển khai UC07

## Hiện trạng

- `CNM-be` chạy Laravel 13, Sanctum và MySQL 8.4. Compose, cấu hình Laravel, ERD và SQL nền đều dùng MySQL. Giữ MySQL cho UC07 để dùng chung dữ liệu với danh mục và kho.
- `gio_hang` có khóa duy nhất theo `ma_nguoi_dung`. `chi_tiet_gio_hang` có khóa duy nhất theo giỏ và biến thể, hai khóa ngoại và `CHECK (so_luong > 0)`.
- `san_pham` và `bien_the_san_pham` có cờ kinh doanh riêng. Kho khả dụng là `bien_the_san_pham.so_luong_ton`. Giá SKU lưu dưới dạng `DECIMAL(14,0)` VND. Ảnh có thể gắn với SKU hoặc dùng chung cho sản phẩm.
- `routes/api.php` chỉ có health. Sanctum đã bật xác thực phiên cho SPA. `User` ánh xạ `nguoi_dung`. Repo chưa có đăng nhập, model danh mục, bảng token hoặc quy trình Checkout.

## Các bước

1. Thêm migration cho cờ chọn và giá đã xác nhận trên chi tiết giỏ. Dùng migration chuẩn Sanctum để Postman có thể dùng token thẩm quyền `cart`.
2. Ánh xạ các quan hệ giỏ, SKU, sản phẩm và ảnh. Khi ghi, khóa tài khoản trước khi tìm giỏ và đọc SKU trong transaction để hai yêu cầu cùng khách hàng cộng dồn đúng.
3. Thêm chín route Sanctum, Form Request, Resource và Service. Giới hạn truy vấn theo chủ giỏ và dùng cấu trúc lỗi trong hợp đồng API.
4. Kiểm tra số tiền, phân quyền, dữ liệu lưu, truy vấn ảnh và thao tác đồng thời trên MySQL thử riêng. Chạy lại các bài kiểm tra backend hiện có.
5. Bàn giao hợp đồng, quy tắc, báo cáo thử và Postman. UC08 sẽ dùng lại kết quả kiểm tra lựa chọn và kiểm lại trong transaction đặt hàng.
