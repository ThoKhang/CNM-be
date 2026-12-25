# Yêu cầu UC07 · Quản lý giỏ hàng

Phân hệ Customer do Trần Công Huy phụ trách. Mọi thao tác dùng danh tính từ Sanctum và chỉ tác động đến giỏ của khách hàng đang hoạt động.

| Mã | Kết quả nghiệp vụ |
| --- | --- |
| UC07.01 | Xem giỏ và thông tin sản phẩm, SKU, màu, khung, bánh, ảnh, giá, tồn, tình trạng bán và lựa chọn. Khách chưa thêm hàng nhận danh sách rỗng. |
| UC07.02 | Thêm SKU đang bán, kiểm tồn, gộp cùng SKU, trả xung đột nếu tổng lượng vượt tồn. |
| UC07.03 | Thay số lượng bằng số nguyên dương, kiểm tồn và tính lại thành tiền. |
| UC07.04 | Xóa đúng dòng thuộc giỏ của khách hàng hiện tại và tính lại tổng. |
| UC07.05 | Lưu chọn hoặc bỏ chọn từng dòng. Chỉ cho chọn nếu dòng đủ điều kiện và giá đã được xác nhận. |
| UC07.06 | Lưu chọn tất cả dòng đủ điều kiện hoặc bỏ chọn toàn bộ. Trả lỗi chi tiết cho các dòng bị bỏ qua khi chọn. |
| UC07.07 | Xóa chi tiết giỏ và trả danh sách rỗng cùng các tổng bằng 0. |
| UC07.08 | Tính số dòng, số lượng, thành tiền và tổng cho cả giỏ lẫn phần khách đã chọn từ dữ liệu máy chủ. |
| UC07.09 | Báo giá đổi, hết hàng, thiếu tồn và dừng bán theo từng dòng. Chặn xác thực Checkout nếu thiếu lựa chọn hoặc một dòng đã chọn lỗi. |

Phạm vi kết thúc ở API xác thực trước Checkout. Giữ tồn, tạo đơn và thanh toán thuộc UC08 và các luồng sau. [Hợp đồng API](CART_API_DOCUMENTATION.md) · [Quy tắc nghiệp vụ](CART_BUSINESS_RULES.md)
