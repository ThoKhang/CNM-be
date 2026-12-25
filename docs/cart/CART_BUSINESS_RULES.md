# Quy tắc nghiệp vụ UC07

## Sở hữu và ghi dữ liệu

- `gio_hang.ma_nguoi_dung` là duy nhất. Tạo giỏ khi khách thêm dòng hợp lệ lần đầu. Khi xóa hết, giữ bản ghi giỏ để các lần thêm sau dùng lại.
- `chi_tiet_gio_hang` giữ một dòng cho mỗi cặp giỏ và SKU. `POST` cộng thêm số lượng, còn `PATCH` thay số lượng tuyệt đối. Đặt số lượng bằng 0 qua thao tác xóa dòng.
- Laravel lấy người dùng từ Sanctum. Kiểm tra vai trò `user`, cờ hoạt động và quyền `cart` với Bearer token. Trả 404 giống nhau cho dòng không tồn tại và dòng của khách hàng khác.
- Mọi thay đổi giỏ chạy trong transaction. Khóa bản ghi khách hàng trước khi tìm giỏ để tuần tự hóa cả hai lần thêm khi chưa có giỏ. Ràng buộc duy nhất trong MySQL giữ tính toàn vẹn dữ liệu. Các thao tác xác nhận tồn, giá và trạng thái dùng khóa đọc trên SKU và sản phẩm. UC07 chỉ đọc `so_luong_ton` để xác định kho khả dụng.

## Ảnh, giá và tổng tiền

- Ưu tiên ảnh của SKU, sau đó ảnh chung của sản phẩm. Trong mỗi nhóm ưu tiên ảnh chính, thứ tự hiển thị nhỏ hơn rồi mã ảnh nhỏ hơn.
- Giá hiện tại lấy từ `bien_the_san_pham.gia_ban`. Lần thêm đầu ghi giá này vào `gia_luc_xac_nhan`. Việc cộng dồn, sửa số lượng hoặc bỏ chọn giữ giá đã xác nhận. Dòng trước migration có giá đã xác nhận `null` và chưa được chọn.
- Để xác nhận giá đổi hoặc giá của dòng cũ, gửi `da_chon: true` cùng `gia_da_xem` bằng giá vừa hiển thị. Backend so giá này với giá hiện tại dưới khóa, lưu giá từ cơ sở dữ liệu khi trùng và dòng đủ điều kiện. Khi giá lại đổi, API báo `GIA_DA_DOI`.
- Tính thành tiền bằng giá hiện tại nhân số lượng, tính tổng giỏ từ mọi dòng và tổng đã chọn từ các dòng có `da_chon: true`. Khi một dòng đang chọn trở thành không hợp lệ, tổng vẫn theo lựa chọn đã lưu và API xác thực sẽ chặn Checkout.
- Đơn vị tiền là VND. Giữ số học nguyên chính xác. Số tiền vượt số nguyên an toàn của JavaScript được trả bằng chuỗi thập phân.

## Checkout

- Một dòng đủ điều kiện nếu sản phẩm và SKU đều đang bán, lượng trong giỏ nằm trong tồn và giá đã xác nhận khớp giá hiện tại. Chọn tất cả sẽ bỏ chọn dòng không đủ điều kiện và trả nguyên nhân. Bỏ chọn luôn được phép với dòng thuộc giỏ của khách hàng.
- `POST /cart/validate` kiểm tra mọi dòng và chỉ dùng lỗi ở các dòng đã chọn để quyết định chặn Checkout. Cần tối thiểu một dòng đã chọn. Kết quả phản ánh thời điểm đọc và UC08 phải kiểm lại giá, tồn và lựa chọn trong transaction tạo đơn.
