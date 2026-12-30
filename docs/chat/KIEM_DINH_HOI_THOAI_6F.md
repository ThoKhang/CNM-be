# 6F · Kiểm định hội thoại nhiều lượt

Ngày 30/12/2026 · Trần Văn Thọ Khang · Backend CNM-be · nhánh `featurebe/thokhang-gemini` · nền `82ae483` cùng thay đổi 6F tại máy.

**Kết luận.** Các ca mới đã đạt trên Laravel và MySQL 8.4. Nhóm có thể bắt đầu ghép API vào React. Hãy giữ bốn trường hợp chưa có nguồn ở trạng thái chờ xác minh. Cần kiểm định độc lập B04 và đo từ trình duyệt với cấu hình triển khai trước khi nghiệm thu.

## 1. Ba lỗi đã tái hiện và sửa

| Tình huống | Trước khi sửa | Kết quả đã kiểm tra |
| --- | --- | --- |
| Khách nói “Đi học dưới 10 triệu cao 170 cm”, chuyển sang phụ kiện rồi “Đổi người lái, chính sách bảo hành thế nào?” | Nhánh xử lý bảo hành trả sớm, vẫn còn nhóm xe tạm và chiều cao cũ | [CatalogAdvisor](../../api/app/Services/Chat/CatalogAdvisor.php) xử lý lệnh đổi người rõ ràng cả khi phải trả sớm. Nhóm đang dùng, nhóm tạm và hạn đều được xóa. “Quay lại xe” cần hỏi nhu cầu mới. “Đừng bắt đầu lại” giữ nhu cầu. |
| Ghi tin bot thất bại sau khi đã thêm tin khách | Mẫu dữ liệu giả trong lỗi SQL xuất hiện trong nhật ký Laravel dù API trả lỗi chung | [Xử lý ngoại lệ](../../api/bootstrap/app.php) trên đường dẫn phiên chat ghi `chat.request_failed`, UUID `request_id` và loại lỗi. Kiểm lại giao dịch đã hoàn tác, bộ nhớ giữ nguyên và không có tin lẻ. |
| Từ chối truy cập trước khi qua hết middleware chat | Có phản hồi 403 thiếu `no-store` | Các phản hồi lỗi của phiên chat dùng `private, no-store`. Giữ `X-Request-Id` của 403 và `Retry-After` của 429. |

Phạm vi kiểm tra nhật ký là lỗi được Laravel báo cáo trên `/api/v1/chat/sessions` và các đường dẫn con. Nhật ký proxy, trình duyệt và công cụ giám sát ngoài ứng dụng cần được kiểm tra riêng ở môi trường triển khai. Chỉ gửi nội dung qua thân JSON. Tránh đặt tin nhắn, thông tin đăng nhập hay số điện thoại vào URL hoặc ảnh báo lỗi.

## 2. Các ca cần giữ khi sửa chatbot

| Bài thử | Cách kiểm và tiêu chí đạt |
| --- | --- |
| [Hội thoại dài](../../api/tests/Feature/ConversationEnduranceTest.php) | Một phiên gồm 4 chu kỳ × 10 lượt, đổi danh sách, so sánh, đổi nhóm, đổi giá rồi chọn lại theo vị trí. Khi giá Marlin giảm xuống dưới Talon, Marlin chuyển từ vị trí 2 lên 1. Thử trả lại giá trước chu kỳ sau. Số truy vấn cho cùng thao tác tra khung và lốp không tăng ở các chu kỳ sau. |
| Lịch sử và thu hồi nguồn | Sau lượt 40, thu hồi nguồn Marlin trong DB thử, tiến đồng hồ đến hạn và dọn bộ nhớ. Đọc đúng thứ tự 80 tin qua 7 trang. Bốn câu so sánh cũ phải mất cả cặp thẻ và trích dẫn. Hỏi tiếp sau khi hết hạn phải yêu cầu làm rõ. |
| Phiên xen kẽ | Cùng tài khoản, hai phiên, dùng lại một UUID. Chỉ phiên đầu chờ chọn mẫu để đọc thông số. Khi một phiên hết hạn, gửi lại UUID cũ không khôi phục bộ nhớ. Phiên còn lại vẫn chọn đúng SKU. |
| [Quyền và nhật ký](../../api/tests/Feature/ConversationPrivacyTest.php) | Chủ khác không thể đọc, ghi hoặc xóa bộ nhớ qua ID đã biết. Kiểm quyền quản trị, token sai kênh, lỗi dữ liệu, xung đột phiên, dữ liệu giả trong lỗi SQL và mã truy vết. |
| [Dịch vụ ngoài](../../api/tests/Feature/GroundedAnswerTest.php) | Mô phỏng HTTP 504 khi sinh câu. Dùng trích dẫn còn hiệu lực, giữ hạn bộ lọc, kiểm nội dung gửi đi và không gọi lại khi gửi trùng UUID. Mô phỏng hết hạn đúng lúc có kết quả. Trả 409, bỏ cả hai tin, giải phóng khóa và cho gửi câu mới sau khi tải lại. |
| [Ghi đồng thời](../../api/tests/Integration/ConversationMemoryConcurrencyTest.php) | Hai tiến trình PHP ghi trên cùng MySQL. Hai UUID khác nhau dùng cùng phiên bản chỉ có một lượt thành công. Gửi trùng UUID chỉ có một cặp tin. |

## 3. Đo thời gian qua HTTP

[Bài đo riêng](../../api/tests/Benchmark/ConversationHttpTest.php) khởi động PHP trong container, kết nối qua `127.0.0.1:8096` nội bộ, dùng cookie thật, XSRF, MySQL và ba hồ sơ sản phẩm đã duyệt trên DB thử. Không mở cổng ra máy chủ. Mỗi phiên có 10 lượt. Bài đo kiểm thứ tự nguồn, SKU đầu tiên, chế độ, phiên bản và đủ 20 tin. Bỏ XSRF phải trả 419, lượt ghi thứ 11 phải trả 429 với thời gian chờ, cookie khác đọc lịch sử phải trả 404.

Một lượt gồm thời gian POST tin và GET lại phiên, tính đến lúc giải mã JSON cho từng phản hồi. Phân vị lấy mẫu ở vị trí làm tròn lên của tỷ lệ nhân số mẫu đã sắp xếp. Các cột POST và GET thống kê riêng. Không cộng hai phân vị để suy ra phân vị của lượt. Không tính tạo phiên, thời gian chờ giữa các vòng hay việc kiểm tra lịch sử.

Hai lần đo, mỗi lần 5 phiên × 10 lượt, đều đạt 50/50 với 582 kiểm tra. Bảng ghi lần thứ hai theo mili giây.

| Nhóm | Số mẫu | p50 | p95 | Cao nhất | Ngưỡng p95 |
| --- | ---: | ---: | ---: | ---: | ---: |
| Tra cứu thẻ, giá, tồn, 3D | 20 | 290,02 | 328,48 | 345,89 | 1.000 |
| Lọc, giải thích và so sánh | 30 | 316,31 | 372,72 | 548,00 | 5.000 |
| POST tin | 50 | 167,05 | 199,47 | 324,77 | — |
| GET chi tiết phiên | 50 | 138,46 | 173,27 | 223,23 | — |

Lần đầu, p95 tương ứng hai nhóm là 329,13 ms và 365,10 ms. Bản dùng để đo lần hai đã có sửa đổi về đổi người lái. Sau khi khởi chạy phép đo, phần xử lý lỗi 403 được chỉnh để duy trì tiêu đề truy vết cũ. [Bài kiểm quyền](../../api/tests/Feature/ConversationPrivacyTest.php) kiểm lại tiêu đề này.

Các lượt chạy tuần tự, có cả lượt đầu tiên. Đây là số đo HTTP nội bộ với dữ liệu mẫu. Chưa gồm React, Internet, Apache ở máy triển khai, Gemini thật hoặc tải nhiều khách cùng lúc. Mức chờ định kỳ 61 giây giữa hai phiên giữ nguyên giới hạn 10 lượt ghi mỗi phút. Độ trễ phụ thuộc cấu hình Docker và tải máy.

## 4. Cách chạy lại

Chạy trong PowerShell từ `D:\DoAnCMN\CNM-be` với Docker Desktop đang hoạt động. Dùng tên dự án Compose riêng cho từng lần chạy. DB dùng bộ nhớ tạm, cổng 3308 và dữ liệu của nhóm không bị thay đổi. Lần đầu có thể cần tải image và các gói trong Dockerfile.

### Chạy riêng bảy bài 6F

```powershell
$project = 'chat6f-' + [guid]::NewGuid().ToString('N')
$filter = 'ConversationEnduranceTest|ConversationPrivacyTest|test_expiry_at_the_exact_deadline_while_generating|test_timeout_returns_only_a_verified_quote_once'
try {
    docker compose -p $project -f compose.cart-test.yaml run --build --rm api php vendor/bin/phpunit --filter $filter
    if ($LASTEXITCODE -ne 0) { throw 'Có bài kiểm thử 6F chưa đạt.' }
} finally {
    docker compose -p $project -f compose.cart-test.yaml down
}
```

Để chạy cả Unit và Feature, bỏ `--filter $filter`. Để chạy tích hợp, thay `--filter $filter` bằng `tests/Integration`. Các lần chạy dùng DB riêng.

### Đo HTTP độc lập

```powershell
$project = 'http6f-' + [guid]::NewGuid().ToString('N')
try {
    docker compose -p $project -f compose.cart-test.yaml run --build --rm -e CHAT_HTTP_ROUNDS=5 api php vendor/bin/phpunit tests/Benchmark/ConversationHttpTest.php
    if ($LASTEXITCODE -ne 0) { throw 'Kiểm tra HTTP hoặc ngưỡng p95 chưa đạt.' }
} finally {
    docker compose -p $project -f compose.cart-test.yaml down
}
```

Đổi `CHAT_HTTP_ROUNDS=5` thành `1` để kiểm nhanh 10 lượt. Chấp nhận 1 đến 6 vòng. Năm vòng có bốn lần nghỉ nên cần hơn bốn phút. Chỉ chạy trên DB thử mới vì bài đo tạo dữ liệu thật cho tiến trình HTTP thứ hai. Nếu danh mục hoặc hiệu lực nguồn thay đổi, kiểm lại SKU, thứ tự giá và hồ sơ trước khi sửa kỳ vọng.

### Đối chiếu kho đang công bố

Với API development đang chạy, các lệnh dưới đây đọc kho trên máy. Kết quả phụ thuộc nguồn đã duyệt và danh mục từng máy. Bộ sinh câu chạy cục bộ khi bỏ tùy chọn `--live`.

```powershell
docker compose exec -T api php artisan chat:benchmark --suite=31d
docker compose exec -T api php artisan chat:benchmark --suite=31e
docker compose exec -T api php artisan chat:benchmark --suite=32c
docker compose exec -T api php artisan rag:evaluate-answers
docker compose exec -T api php vendor/bin/pint --test
```

## 5. Kết quả hồi quy và phần còn lại

- Bảy ca mới đạt 7/7 với 477 kiểm tra. Unit và Feature đạt 1.016/1.016 với 20.671 kiểm tra. Tích hợp đạt 4/4 với 671 kiểm tra. Pint đạt 389 tệp.
- Kho development có 137 nguồn, 41 sản phẩm và 126 SKU. Tư vấn 31d đúng 40/40 kịch bản, 55/55 lượt, trong đó 10/10 kịch bản nhiều lượt. Truy hồi 31e đạt 60/60, 32c đạt 32/32. Bộ T cục bộ đạt 24/24.
- **31d trả mã thoát 1** do truy hồi công khai đạt 96/100. Bốn mã `nguon_chua_san_sang` vẫn là R006 (`faq-hoan-loi`), R014 (`faq-chat-khach`), R017 (`faq-thong-tin-the`) và R075 (`co-trek-domane-al-2-gen-4`). Chủ nghiệp vụ cần xác minh nội dung và phạm vi trước khi quản trị duyệt đúng phiên bản. Chạy lại 31d trên kho công bố. Không dùng điểm xem trước để thay kết quả.
- Xóa bộ nhớ chỉ bỏ điều kiện và tham chiếu hiện hành. Tin nhắn gốc và tiêu đề vẫn có thể chứa thông tin đã nhập. Bên React cần hủy yêu cầu cũ khi đổi người, đổi phiên, phân biệt xóa bộ nhớ với xóa lịch sử và xử lý phiên bản cũ theo [hợp đồng API](CHAT_API_DOCUMENTATION.md).
- B04 do người đánh giá độc lập giữ. Các bộ trên phục vụ phát triển. Chưa nghiệm thu chất lượng trên câu hỏi chưa biết trước, dịch vụ thật dưới tải hay luồng nhân viên tiếp quản.
