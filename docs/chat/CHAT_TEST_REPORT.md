# Kết quả kiểm thử phiên chat

## 6F · 30/12/2026

[Hướng dẫn tái hiện và số liệu](KIEM_DINH_HOI_THOAI_6F.md) · Đã kiểm tra chuỗi 40 lượt, tách phiên, thu hồi nguồn và xử lý lỗi. Hai lần đo HTTP cục bộ đều đạt 50/50 lượt. Lần hai có p95 tra cứu 328,48 ms, tư vấn 372,72 ms, gồm gửi tin và đọc lại phiên. Gemini dùng phản hồi mô phỏng trong các ca kiểm thử nhà cung cấp. Bộ 31d còn thiếu nguồn tại R006, R014, R017 và R075. B04 độc lập chưa chạy.

## 3.1E · 29/12/2026

Trên nhánh `featurebe/thokhang-rag`, nền `a97b766` kèm thay đổi cục bộ, MySQL 8.4 riêng đạt **720/720 bài BE, 12.670 lần xác nhận**. Pint đạt 304 tệp. [Sáu bài mới](../../api/tests/Feature/KnowledgeLanguageTest.php) kiểm câu trùng, chọn bộ đề, nhận số đo, phân biệt thuộc tính và nội dung sai chủ đề. [Bài thử duyệt một phần](../../api/tests/Feature/KnowledgeCurationTest.php) kiểm thêm 160 câu. Đã sửa cách xuất JSON để điểm MRR bằng `1.0` giữ đúng kiểu số thực.

[Xem bảng so sánh 3.1E](CHAT_RETRIEVAL_31E.md). Xem trước đạt 40/40 kịch bản, 55/55 lượt. Không có nguồn công khai thì 36/40 kịch bản đạt, S018, S019, S020 và S039 lượt 1 còn thiếu bảng cỡ. Chưa đo hội thoại với Gemini hay đề riêng B04.

## 3.1D · 29/12/2026

Nhánh `featurebe/thokhang-rag`, nền `a97b766` cùng thay đổi cục bộ. MySQL 8.4 riêng theo `compose.cart-test.yaml`. **714/714 bài BE đạt với 12.390 lần xác nhận**, Pint đạt 303 tệp. [8 bài mới](../../api/tests/Feature/ChatBenchmarkTest.php) gồm 128 lần xác nhận về đề, stdin, tính điểm, so SQL, trích dẫn và hội thoại. Kiểm tra không tạo tin hoặc phiên, không duyệt nguồn và không gọi dịch vụ HTTP.

[Báo cáo 3.1D](CHAT_BENCHMARK.md) đo riêng chất lượng nghiệp vụ. Lần đầu đạt 38/40 kịch bản. Sau sửa đạt 40/40 trên kho nháp, gồm 55/55 lượt. Chưa có bảng cỡ công khai thì đạt 36/40, bốn ca dừng đúng ở `thieu_nguon`. Truy hồi nháp còn lệch 28/100 câu. B04 và luồng sinh câu trả lời còn chờ.

## 29/12/2026 · 3.1C

Trên nhánh `featurebe/thokhang-rag` với nền `a97b766`, bộ BE tách riêng bằng `compose.cart-test.yaml` đạt 706/706 bài BE, 12.262 lần xác nhận. Pint đạt 296 tệp. [Kịch bản mới](../../api/tests/Feature/KnowledgeCurationTest.php) kiểm nhập bài, duyệt từng mã, thu hồi, chặn nhầm thị trường và truy hồi khi chỉ có một phần kho công khai. [Kết quả 400 câu](RAG_KNOWLEDGE_TEST_REPORT.md) phân tách môi trường phát triển với MySQL tạm.

Tại máy phát triển, `Giant Escape 3 cao 170cm` trả `thieu_nguon` vì chưa duyệt. Với `--preview` nhận `GES3-A-M` và hai cỡ S, M. Câu kèm “bản Anh” trả `hoi_lai`. `Trek Domane AL 2 Gen 4 cao 168cm khung 50` trả `thieu_nguon` cả khi xem trước. [Bài thử xếp hạng](../../api/tests/Feature/ShoppingRankingTest.php) kiểm mục đích rỗng, sai kiểu hoặc lặp không được tự suy từ nhóm.

## 29/12/2026 · 3.1A và 3.1B

Nhánh `featurebe/thokhang-rag` trên nền `3984c04`, gồm cả các thay đổi giai đoạn 3 chưa commit. [Hướng dẫn và cách tính điểm](SHOPPING_ADVICE.md) · [ShoppingRankingTest](../../api/tests/Feature/ShoppingRankingTest.php).

- Toàn BE chạy trong Docker với MySQL thử riêng, đạt 698/698 bài, 11.407 lần xác nhận trong 75,93 giây. Pint đạt 293 tệp. Trong đó có 12 bài tư vấn giai đoạn 3 và 12 bài mở rộng 3.1. Không gọi Gemini hoặc sửa dữ liệu sản phẩm trên máy phát triển.
- Một bài đối chiếu 240 tổ hợp bằng phép lọc độc lập trên các biến thể đã seed. Có 4 nhóm xe × 5 mức giá × 2 kiểu biên × 3 cách yêu cầu màu × 2 lựa chọn khung. Kết quả trùng ở cả thứ tự và mã của 320 thẻ, gồm các câu không có kết quả. Những tổ hợp này chỉ kiểm thuật toán trên dữ liệu mẫu, chưa thay thế đánh giá độc lập của nhóm.
- Đã phát hiện và sửa lỗi nhận “Giant Escape 4 dưới 20 triệu” thành khoảng 4–20 triệu của Escape 3. Kiểm tra người được tặng xe, loại nhiều màu, giá nói bằng chữ, mâu thuẫn, đổi giá, hết hàng, ẩn thẻ và thu hồi nguồn. Kiểm hãng, chất liệu, mô hình 3D, ưu tiên giá thấp và cùng điểm. Điều kiện bắt buộc luôn giữ hiệu lực.
- Thử HTTP có cookie trong môi trường thử. “Đi học dưới 18 triệu ưu tiên Trek và thích màu đỏ” trả `TF24-A-S` đầu tiên với 58/65 điểm. “Có con nào rẻ hơn con vừa rồi không?” nhận `hoi_lai`. Chọn “chiếc thứ nhất” chỉ nhận giá dưới 16.290.000 ₫. Sau ba lượt có sáu tin, phiên bản lọc 2. Kiểm tra thêm hai yêu cầu đồng thời cùng mã nhận cùng ID, hai thay đổi khác nhau cùng phiên bản nhận 200 và 409.
- Docker local có 155 nguồn lưu, 0 công khai hợp lệ, 0 lỗi và một cảnh báo khung 50 của Trek Domane AL 2 Gen 4. API từ chối xác nhận chiều cao khi chưa có nguồn. Chưa duyệt nguồn, chưa thử UI React.

### Đo thời gian xử lý 3.1

Đo `CatalogAdvisor::advise` trong cùng tiến trình PHP bằng `hrtime`. Mỗi câu làm nóng một lượt rồi chạy 20 lượt liên tiếp. Lấy giá trị thứ 10 và 19 sau khi sắp tăng dần. Chưa tính HTTP, ghi phiên, trình duyệt, tải đồng thời hoặc AI.

| Câu | Dữ liệu | p50 (ms) | p95 (ms) |
| --- | --- | ---: | ---: |
| Đi học dưới 18 triệu ưu tiên Trek và thích màu đỏ | Công khai | 11,20 | 12,63 |
| Không thích đen đi học 7 củ đổ lại | Công khai | 9,17 | 10,40 |
| Đi học mà cuối tuần đi phượt | Công khai | 10,51 | 11,08 |
| Đi học cao mét bảy dưới 10tr thích khung nhôm | Công khai, thiếu nguồn | 8,34 | 9,48 |
| Cùng câu chiều cao | Xem trước | 19,61 | 22,34 |
| GES3-A-S | Công khai | 3,05 | 3,64 |

## 29/12/2026 · Giai đoạn 3

Trần Văn Thọ Khang · `featurebe/thokhang-rag` trên nền `3984c04` cùng thay đổi cục bộ. [Cách chạy và kết quả kỳ vọng](SHOPPING_ADVICE.md). MySQL thử riêng, không gửi dữ liệu ra ngoài.

- [ShoppingAdviceTest](../../api/tests/Feature/ShoppingAdviceTest.php) có 12 bài. Đã kiểm tên của 41 sản phẩm và giá, trạng thái của cả 126 SKU. Giant Revolt X Advanced Pro 2 có bốn SKU hết hàng, không trả thẻ gợi ý mua.
- Toàn bộ BE đạt 686/686 bài với 10.621 lần xác nhận trong 72,96 giây. Laravel Pint đạt 288 tệp. Đã thử lên, xuống, lên lại migration trên DB thử. DB Docker local chỉ áp dụng chiều lên cho cột mới, không seed lại.
- Thử HTTP qua máy chủ PHP trong container thử với cookie phiên khách. Tạo phiên trả 201. Gửi câu đầu và gửi lại cùng mã đều trả 200 với Đi Học 01. Gửi câu khác với phiên bản 0 nhận 409. Đổi sang phiên bản 1, hỏi màu xanh nhạt trả City S1 Classic. Lịch sử có bốn tin, phiên bản cuối là 2. Thử thêm hai yêu cầu HTTP đồng thời bằng Guzzle và máy chủ PHP nhiều tiến trình trên cùng phiên khách. Hai lần gửi cùng mã nhận cùng ID tin bot. Hai lần đổi màu khác nhau dùng cùng phiên bản nhận một 200 và một 409. Sau hai cặp, DB chỉ có bốn tin và phiên bản 2. Chưa kiểm tra trên trình duyệt.
- Tách bạch hai chế độ với chiều cao 170 cm. Phía khách nhận `thieu_nguon` khi chưa có bảng công khai. CLI xem trước trả Giant Escape 3 khung M. Bài tự động duyệt rồi thu hồi bảng trên DB thử và xác nhận lịch sử ngừng trả thẻ cần nguồn đó.

### Thời gian xử lý cục bộ

Mỗi câu chạy một lượt làm nóng rồi 20 lượt liên tiếp trong cùng tiến trình PHP, 155 bản nháp. Đo riêng `CatalogAdvisor::advise` bằng `hrtime`. Sắp tăng dần và lấy số thứ 10, 19. Chưa tính HTTP, khóa và ghi phiên, giao diện hoặc dịch vụ AI. Kết quả này chưa dùng để nghiệm thu B04 hay cam kết tốc độ trên máy khác.

| Câu hỏi | Chế độ | p50 (ms) | p95 (ms) |
| --- | --- | ---: | ---: |
| xe đi học dưới 7tr màu đen | Công khai | 8,84 | 11,30 |
| GES3-A-S | Công khai | 3,15 | 3,68 |
| so sánh Trek FX 2 với Giant Escape 3 | Công khai | 8,73 | 9,76 |
| xe đạp 3D | Công khai | 7,71 | 8,65 |
| xe cao 1m70 10 triệu | Công khai, thiếu nguồn | 6,60 | 7,00 |
| xe cao 1m70 10 triệu | Xem trước | 16,15 | 17,16 |

## 27/12/2026 · Phiên và tin nhắn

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
