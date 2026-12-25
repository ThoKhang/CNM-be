# Báo cáo kiểm thử UC07

Môi trường Docker dùng PHP 8.4.29, MySQL 8.4.13 và PHPUnit 12.5.50. MySQL khởi tạo từ hai tệp SQL nền và chạy các migration Laravel trên `shop_xe_dap_test`. Các bài thử nghiệp vụ chỉ ghi vào DB test.

| Kiểm tra | Kết quả |
| --- | --- |
| PHPUnit toàn backend | 58 bài đạt, 460 assertions. Có 35 bài hoặc trường hợp dữ liệu kiểm thử UC07. |
| Laravel Pint | 58 tệp PHP đạt kiểm tra định dạng. |
| HTTP qua `artisan serve` | Đọc chín request từ Postman Collection và gọi bằng Bearer token `cart`. Request thêm mới trả 201, tám request còn lại trong luồng thành công trả 200. |
| Nâng cấp giỏ cũ | Tạo dòng số lượng 2 trên MySQL test từ SQL nền trước khi chạy migration. Sau migration, dòng giữ nguyên số lượng, cờ chọn có giá trị `false` và giá đã xác nhận là `null`. |
| Hai yêu cầu gửi đồng thời | Hai tiến trình dùng hai kết nối MySQL và tranh cùng khóa khách hàng. Với tồn 4, hai lượt thêm 2 tạo một dòng số lượng 4. Với tồn 3, một lượt trả 409 và giữ một dòng số lượng 2. Tồn SKU giữ nguyên ở cả hai ca. |
| Truy vấn | `GET /cart` dùng 6 truy vấn khi giỏ có 1 và 3 dòng trong bài thử đã xác thực. `GET /cart/summary` dùng 3 truy vấn. |
| Phân quyền và lỗi | Kiểm tra 401 trên cả chín endpoint, Bearer token hết hạn hoặc thiếu quyền, khách bị khóa, quản trị viên, 404 trên dòng của người khác và cấu trúc 500 có mã truy vết khớp log máy chủ. |

Feature Test đọc và đối chiếu dữ liệu trong MySQL sau các thao tác thêm, gộp, sửa, chọn, bỏ chọn và xóa. Các bài thử còn kiểm tra số lượng thập phân, số 0, số âm, SKU không tồn tại, SKU hết hàng, dừng kinh doanh, giá đổi và lượng tồn thay đổi. Unit Test kiểm tra tổng đã chọn và số tiền vượt ngưỡng an toàn của JavaScript.

## Chạy lại từ `CNM-be`

```powershell
docker compose -f compose.cart-test.yaml run --build --rm api php vendor/bin/phpunit
docker compose -f compose.cart-test.yaml run --rm api php vendor/bin/pint --test
docker compose -f compose.cart-test.yaml down
```

Compose test dùng mạng riêng và MySQL lưu trong bộ nhớ tạm. Để chạy thủ công qua cổng 8081, làm theo [hướng dẫn Postman](CART_API_DOCUMENTATION.md#chạy-backend-và-postman).

Frontend hiện dùng giỏ mẫu. Kiểm thử xuyên suốt React, đăng nhập và tạo đơn thuộc giai đoạn tích hợp tiếp theo. Các số truy vấn trong báo cáo đến từ bài thử tính số lượt truy vấn, chưa có kết quả đo tải với dữ liệu lớn.
