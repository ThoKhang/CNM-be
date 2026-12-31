# 8B.5 · Trợ lý VELO7 tự chọn nguồn trả lời

> [Cập nhật 8B.6](CHAT_8B6.md) đã xử lý 12 trong 13 câu thiếu nguồn dưới đây. R075 cần đối chiếu xe thực tế. Số liệu ở trang này được giữ để so sánh.

Khách có thể hỏi ngay ở [trang chủ](http://localhost:5173/) hoặc [trang Tư vấn](http://localhost:5173/tu-van?phien=moi). **Để trống ô Gemini vẫn tra được tài liệu đã duyệt.** Khách chỉ cần tích ô khi đồng ý cho phép gửi câu hỏi công khai hiện tại tới Gemini nếu cần. Hãy giữ thông tin liên hệ, mật khẩu, mã xác nhận và thông tin thẻ ở ngoài khung chat.

## Thử một cuộc trò chuyện

Bắt đầu phiên mới. Các ví dụ dưới đây dùng danh mục mẫu và tài liệu đã công bố trên máy thử. Giá, tồn kho và nguồn đọc trên máy khác có thể thay đổi.

| Gửi lần lượt | Điều cần quan sát |
| --- | --- |
| Đi học dưới 7 triệu | Nhãn **Danh mục VELO7**, thẻ xe phù hợp với giá hiện tại. |
| Xe road là gì? | Nhãn **Tài liệu VELO7**, bài về dòng xe đường trường. Bấm nguồn để đọc trích dẫn. |
| Xem lại danh sách | Quay về danh mục đi học, giữ mốc dưới 7 triệu. |
| Nếu tăng lên 10 triệu thì sao? | Tìm xe theo mức mới. |
| Mình cao 1m75 | Khi có xe và bảng cỡ tương ứng, xem **Danh mục và tài liệu VELO7**. Nếu thiếu bảng phù hợp, bot không được xác nhận cỡ. |
| Giant Escape 3 dùng phanh gì và giá bao nhiêu? | Bot hỏi muốn tra giá hay thông số trước. Gửi riêng từng câu kèm tên xe. |
| Chọn xe gravel cho đường hỗn hợp | Khi có nguồn phù hợp, vẫn xem được hướng dẫn nội bộ dù ô Gemini để trống. |
| Xem mô hình 3D có được giảm giá khi mua xe không? | Bot báo chưa xác minh điều kiện mua hàng. Không tự hứa giảm giá hay đưa thẻ xe thay cho câu trả lời. |

Thử lại câu hướng dẫn gravel có tích ô trên môi trường đã cho phép Gemini nếu cần kiểm tra kết nối thật. Lượt tiếp theo ô trở về tắt. Bật ô chỉ cấp quyền. Máy chủ vẫn có thể chọn câu trả lời nội bộ.

## Máy chủ chọn và kiểm tra câu trả lời

1. [ChatRoute](../../api/app/Services/Chat/ChatRoute.php) xét nội dung của lượt hiện tại. Gửi tin chỉ để lưu, thiếu phiên bản bộ lọc, vẫn đi theo luồng lưu cũ. Lời chào, yêu cầu theo phiên, lựa chọn xe trước đó, SKU, giá, tồn, ngân sách và đơn hàng dùng các dịch vụ nội bộ. Tra đơn vẫn kiểm tra quyền của tài khoản.
2. Các câu hỏi chung về cửa hàng có thể dùng [ShopFaq](../../api/app/Services/Chat/ShopFaq.php). Câu hỏi kỹ thuật tra đúng hồ sơ mẫu, phiên bản và cấu hình. Chiều cao đối chiếu bảng cỡ. Câu hỏi ngắn về một dòng xe phải khớp bài của dòng đó. Câu so sánh hai dòng cần bằng chứng về cả hai.
3. [GroundedAnswer](../../api/app/Services/Rag/GroundedAnswer.php) có thể dùng truy hồi nội bộ mà không gọi mạng. Với câu hướng dẫn công khai phù hợp, quyền của khách và cấu hình máy chủ cho phép truy hồi kết hợp và dùng Gemini chọn nội dung từ nguồn. Máy chủ đối chiếu lại câu trả lời với nguồn. Lịch sử phiên, bộ lọc, danh sách xe đã xem và mã đơn không được ghép vào yêu cầu Gemini.
4. Khi dịch vụ sinh câu trả lời bị giới hạn 429 và đã có trích dẫn hợp lệ, bot dùng trích dẫn đã kiểm tra. Nếu không xác minh được, bot hỏi lại hoặc báo thiếu nguồn. Không tự bổ sung giá, số đo, điều kiện khuyến mãi hoặc thông số kỹ thuật còn thiếu.
5. [ChatMessageService](../../api/app/Services/Chat/ChatMessageService.php) kiểm tra phiên trước và sau truy hồi, không giữ khóa SQL khi gọi mạng. Gửi lại cùng mã yêu cầu phải giữ nội dung và quyền của lượt cũ. Nếu thay đổi lựa chọn, gửi lượt mới. Lịch sử kiểm tra lại thẻ và nguồn khi đọc.

Không cần migration, khóa mới hay thay đổi cấu hình để thử nội bộ. Quyền từng lượt nằm trong JSON hiện có. Muốn sử dụng Gemini thật cần có khóa máy chủ, cấu hình mô hình phù hợp, hạn mức, nguồn đã lập chỉ mục và các cờ `RAG_ENABLED`, `RAG_GENERATE_ENABLED`, `RAG_CHAT_ENABLED`. Tắt riêng `RAG_CHAT_ENABLED` khi chỉ thử nội bộ. Không đặt khóa trong React.

## Đọc API

Xem [hợp đồng tin nhắn](CHAT_API_DOCUMENTATION.md). Bỏ trường `xac_nhan_cong_khai` khi chưa đồng ý. Chỉ gửi giá trị JSON `true` sau khi người dùng chọn. Quyền này áp dụng riêng cho một lượt.

| `kenh_tra_loi` | Căn cứ còn hiển thị |
| --- | --- |
| `mysql` | Thẻ xe hoặc mẫu tham khảo đọc từ danh mục |
| `rag` | Trích dẫn còn hiệu lực, gồm cả FAQ |
| `mysql_rag` | Thẻ và tài liệu đi kèm |
| `gemini` | Nội dung được Gemini chọn, máy chủ kiểm chứng và còn nguồn |
| `noi_bo` | Câu trả lời không có thẻ hoặc nguồn hiển thị, ví dụ lời chào, tra đơn, hỏi lại |

Nhãn mô tả căn cứ của câu trả lời khi xem. Muốn kiểm tra số lượt API, dùng số liệu theo dõi nhà cung cấp. Khi nguồn bị thu hồi, không tiếp tục hiển thị nhãn hoặc trích dẫn cũ.

## Kiểm định có thể chạy lại

Tại thư mục `CNM-be`, dùng MySQL kiểm thử riêng. Hai lệnh dưới đây không thay đổi dữ liệu cửa hàng đang chạy.

```powershell
docker compose -p velo7-routing-test -f compose.cart-test.yaml run --rm --build -T api php -d memory_limit=768M vendor/bin/phpunit --filter "ChatRoutingTest|ChatSourceCoverageTest|GroundedAnswerTest"
docker compose -p velo7-routing-test -f compose.cart-test.yaml down
```

- [ChatRoutingTest](../../api/tests/Feature/ChatRoutingTest.php) thử hội thoại, thông số, FAQ, quyền riêng tư, câu hỏi nhiều ý, nguồn bị thu hồi và trường hợp không đủ dữ liệu.
- [GroundedAnswerTest](../../api/tests/Feature/GroundedAnswerTest.php) mô phỏng Gemini thành công, 429, gửi lại cùng UUID, đổi phiên, mất quyền và mất nguồn. Không dùng khóa thật.
- [ChatSourceCoverageTest](../../api/tests/Feature/ChatSourceCoverageTest.php) nạp các nguồn đề nghị duyệt trong giao dịch thử. Mỗi câu mở một phiên sạch, chỉ đưa nội dung câu hỏi cho dịch vụ. Bộ đề khóa sẵn gồm 31d, 31e và 32c. Không đưa mã nguồn, loại bài hoặc slug trong đề cho bot.
- Trên FE, chạy `npm.cmd test` trong `CNM/web`. Kịch bản `scripts/check-chat-routing.cjs` cần API thử riêng như hướng dẫn trong README của web.

### Đối chiếu ngày 31/12/2026

| Nhóm | Đạt | Tiêu chí |
| --- | ---: | --- |
| FAQ | 25/25 | Đúng mã nguồn |
| Hướng dẫn | 40/43 | Đúng mã nguồn |
| Sản phẩm | 33/34 | Đúng mã nguồn |
| Bảng cỡ | 23/32 | Đúng mã nguồn |
| Câu không có nguồn đích | 58/58 | Không trích tài liệu và không gợi ý sản phẩm ngoài yêu cầu |

Trên 147 nguồn thử, **121/134 câu có nguồn đích** nhận đúng trích dẫn. Không thấy trường hợp trích nhầm mã. **13 câu còn lại** nhận yêu cầu làm rõ hoặc thông báo thiếu nguồn. Đây là phép thử chọn nguồn của một lượt, chưa đo chất lượng diễn đạt, độ đúng của mọi chi tiết hoặc khả năng duy trì hội thoại dài. Kết quả khác `chat:benchmark` vì đường đi của tin nhắn có thêm bước xác định ý định và kiểm tra điều kiện trả lời.

| Mã cần rà thêm | Hướng xử lý |
| --- | --- |
| R032, R039, C014 | Phân biệt câu hỏi về cách tra cứu với yêu cầu xác nhận trị số áp suất hoặc lực siết. Giữ giới hạn an toàn khi chưa có hướng dẫn đúng linh kiện. |
| R051 | Chỉ đối chiếu mã hãng khi có trường dữ liệu chính thức. Không nới quy tắc bảo vệ dãy số của khách. |
| R062, R068, R072, R080, E031, E032, E033, E036 | Phân biệt cỡ nằm ngoài khoảng và cỡ chưa có căn cứ. Chỉ nêu cỡ thay thế khi đã khớp mẫu, đời và bảng đang có hiệu lực. |
| R075 | Cần xác minh bảng cỡ Trek Domane AL 2 Gen 4 khung 50 trước khi công bố. |
