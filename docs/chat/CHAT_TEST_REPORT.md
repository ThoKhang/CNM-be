# Kết quả kiểm thử phiên chat · 27/12/2026

Nhánh `featurebe/thokhang-phienchat`, nền BE `c64a506`, thay đổi trong thư mục làm việc chưa có commit riêng. FE `035a7f0` chưa nối API. Dùng Docker Compose, PHP 8.4, PHPUnit 12.5.50, MySQL 8.4 riêng. Không gọi dịch vụ AI.

| Kiểm tra | Kết quả thực tế |
| --- | --- |
| [ChatSessionTest](../../api/tests/Feature/ChatSessionTest.php) | 13/13 ca, 223 lần xác nhận |
| Toàn bộ PHPUnit, thứ tự ngẫu nhiên với seed 2712 | 495/495 ca, 5.245 lần xác nhận |
| Laravel Pint | 214 tệp đạt |
| Migration | Tạo từ DB mới thành công. Hoàn tác riêng migration chat rồi chạy lên, lặp hai vòng thành công |
| [Postman Collection](Chat.postman_collection.json) qua Newman 6.2.3 | 10 yêu cầu, 20 lần xác nhận, 0 lỗi |
| HTTP với cookie độc lập | Thiếu CSRF nhận 419. Khách B không thể đọc phiên khách A. Đăng nhập không nhận lại phiên vãng lai. Tài khoản thứ hai không thể đọc và ghi phiên của tài khoản thứ nhất. Sau đăng xuất, phiên tài khoản không còn truy cập được |
| Hai lần gửi đồng thời qua HTTP | Cùng mã và nội dung trả 201 và 200, cùng ID tin. Đọc lại có đúng một tin |
| Local | Trước nâng cấp, cả hai bảng chat trống. Chạy riêng migration chat, kiểm tra không còn migration chờ. GET danh sách từ phiên mới trả mảng rỗng và thông tin phân trang |

## Trường hợp đã kiểm

- Tạo, mở lại, tự đặt tiêu đề khi lưu tin đầu và giữ tiêu đề do khách đặt. Danh sách phân trang ổn định khi trùng thời gian. Tải sau ID cuối không lặp dữ liệu.
- Hai tài khoản và hai cookie độc lập. Chặn giả chủ, vai trò, trạng thái và mã quản trị. Kiểm tra giới hạn quyền của quản trị, tài khoản bị khóa và Bearer token.
- Gửi lại cùng nội dung sau chuẩn hóa xuống dòng, đổi nội dung với cùng mã trả 409. Thử khóa duy nhất trực tiếp trên MySQL và cùng UUID ở phiên khác.
- Phiên đóng hoặc hết hạn chỉ cho đọc và truy hồi tin đã lưu. Tin mới trả 409. Kiểm độ dài 1.000 ký tự, phân trang, con trỏ sai, hạn mức HTTP 429 và `Retry-After`.
- Nguồn nháp và hết hạn không xuất hiện trong truy vấn đã duyệt. Kiểm quan hệ nguồn với đoạn và ẩn vector khi chuyển sang JSON.

## Các vấn đề đã xử lý khi thử

1. MySQL 1553 khi bỏ chỉ mục ghép đang phục vụ khóa ngoại. Bước hoàn tác khôi phục chỉ mục đơn nếu MySQL đã bỏ nó.
2. Hai ca dùng `UserFactory` từng lỗi MySQL 3819 vì xác thực email sớm hơn lúc tạo tài khoản thử một giây. Đã dùng cùng một mốc cho hai trường của dữ liệu thử, giữ nguyên ràng buộc MySQL.
3. Lượt chạy Newman đầu bị 419 và trùng tên biến trong script. Collection đã lấy XSRF mới từ phản hồi và thay tên biến. Môi trường HTTP thử đăng xuất phải dùng `SANCTUM_STATEFUL_DOMAINS=localhost:5173` như Compose development.

## Chạy lại bằng PowerShell

Từ `CNM-be`, dùng project Compose riêng với MySQL tạm. Đoạn cuối chỉ dọn project thử vừa tạo.

```powershell
$project = 'cnm-chat-test-' + [guid]::NewGuid().ToString('N').Substring(0, 8)
$testCompose = @('-p', $project, '-f', 'compose.cart-test.yaml')
try {
    docker compose @testCompose run --rm -T api php vendor/bin/phpunit --filter ChatSessionTest
    if ($LASTEXITCODE) { throw 'ChatSessionTest failed' }
    docker compose @testCompose run --rm -T api php vendor/bin/phpunit --order-by=random --random-order-seed=2712
    if ($LASTEXITCODE) { throw 'PHPUnit failed' }
    docker compose @testCompose run --rm -T api php vendor/bin/pint --test
    if ($LASTEXITCODE) { throw 'Pint failed' }
} finally {
    docker compose @testCompose down
}
```

Để thử qua HTTP, dùng [hướng dẫn API](CHAT_API_DOCUMENTATION.md) trên môi trường thử có cookie Laravel và MySQL. Lệnh sau tạo một phiên và một tin trên máy đích. Thay `base_url` nếu cổng khác 8080.

```powershell
npm.cmd exec --yes --package=newman@6 -- newman run docs/chat/Chat.postman_collection.json --env-var "base_url=http://localhost:8080"
```

Để kiểm hai người dùng, dùng hai trình duyệt tách cookie với hai tài khoản khách thử. Người thứ nhất tạo phiên rồi gửi tin. Người thứ hai thử cùng URL với tin hợp lệ, cả GET và POST phải trả 404. Để kiểm gửi lặp đồng thời, gửi hai POST cùng lúc với cùng cookie, UUID và nội dung từ tài khoản đầu tiên rồi so ID trả về và số dòng lịch sử.

**Chưa kiểm chứng** · React với API mới, tải đồng thời quy mô lớn, tự động xóa dữ liệu hết hạn, nhân viên tiếp quản, truy xuất và sinh câu trả lời AI. Chưa chấm B04.
