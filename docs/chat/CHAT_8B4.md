# 8B.4 · Tư vấn theo nhu cầu và cách khách muốn nghe

Mở biểu tượng chat ở trang chủ VELO7 hoặc trang Tư vấn. Bắt đầu bằng **Xóa bộ nhớ** để thử từ đầu. Các câu dưới đây chạy cục bộ. Không cần bật **Cho phép gửi câu hỏi công khai này tới Gemini nếu cần** hoặc cấu hình thêm khóa Gemini.

## Thử trên web

Ví dụ dưới đây dùng dữ liệu mẫu. Giá, tồn kho, màu và bảng cỡ trên mỗi máy có thể khác. Gửi từng câu trong cùng phiên.

| Lượt | Câu hỏi hoặc nút bấm | Kết quả cần quan sát |
| --- | --- | --- |
| 1 | Đi học dưới 7 triệu | Bot giới thiệu một xe trước, kèm giá, nêu giới hạn của gợi ý theo dòng xe và hỏi chiều cao. Không lấy xe đúng 7 triệu. |
| 2 | Bạn chọn xe nào và vì sao? | Kiểm tra lại các xe vừa xem. Nếu hai xe đầu vẫn có giá 6.400.000 ₫ và 6.490.000 ₫, bot nêu tên xe và mức chênh 90.000 ₫. |
| 3 | Nói ngắn gọn | Giữ xe vừa chọn, số thứ tự, giá hiện tại và cảnh báo cần thiết. |
| 4 | Giải thích kỹ hơn | Giải thích căn cứ, giá so với ngân sách và xe khác nếu có. Nếu khách từng nói thường xuyên lên dốc, câu trả lời có thể nhắc thử cấp số nhẹ nhất. |
| 5 | Tóm tắt nhu cầu của mình | Hiển thị tiêu chí đang áp dụng, gồm đi học và dưới 7 triệu. Câu này không đổi xe đang xem hay kéo dài thời gian nhớ. |
| 6 | Nó giá bao nhiêu? | Tra lại giá của đúng xe trước khi tóm tắt. |
| 7 | Mình cao 1m75 | Khi thiếu bảng cỡ, tách mẫu tham khảo khỏi xe đã kiểm tra. Không khẳng định khung vừa. |
| 8 | Nếu tăng lên 10 triệu thì sao? | Ghi nhận trần giá mới, giữ chiều cao và mục đích. Giant Escape 3 khung M có thể xuất hiện khi bảng cỡ đã duyệt và đúng biến thể còn hàng. |

**Hai nút đổi độ dài** xuất hiện khi câu trả lời mới nhất có đúng một xe còn hàng đã được xếp hạng, đúng phiên và phiên bản. Nếu có nhiều xe, chọn **Bạn chọn xe nào và vì sao?** trước. Sau khi tải lại, thẻ có thể đã bỏ thông tin xếp hạng, khi đó có thể gõ câu hỏi. Độ dài chỉ áp dụng cho lượt vừa yêu cầu.

## Những tình huống dễ nhầm

- **Tóm tắt giúp mình** rút gọn gợi ý xe. **Nhắc lại tiêu chí** hoặc **Bạn còn nhớ mình cần gì không?** đọc các tiêu chí của nhóm đang xem. Chuyển sang phụ kiện rồi thử lại để kiểm tra phần tóm tắt.
- **Chiếc thứ hai** rồi **Vì sao bạn chọn xe đó?** phải giữ vị trí số 2, ngay cả khi đổi giá làm thứ hạng thay đổi. Nếu xe không còn đáp ứng điều kiện, bot yêu cầu xem lại danh sách. Chọn lại xe tốt nhất bằng **Bạn chọn xe nào và vì sao?**.
- **Chỉ lấy màu đen** sau khi đã có danh sách. Bot tập trung vào màu mới, không hỏi lại ngay cùng câu về chiều cao. **Ưu tiên màu đỏ** vẫn cho phép gợi ý màu khác và phải báo rõ nếu chưa đạt sở thích.
- **Xem xe ngoài ngân sách** là xem thử. Câu xin giải thích không nâng mức chi. Hãy xác nhận mức tối đa mới nếu muốn đổi ngân sách.
- **Xóa bộ nhớ** rồi **Tóm tắt nhu cầu** phải báo chưa có tiêu chí. Lịch sử tin nhắn và bộ lọc đang áp dụng là hai phần riêng biệt. Không sử dụng tên tài khoản hoặc toàn văn lịch sử để suy đoán người dùng.

## Mã và cách kiểm tra

- [ShoppingSummary](../../api/app/Services/Chat/ShoppingSummary.php) đọc bộ lọc hợp lệ. [ConversationTopics](../../api/app/Services/Chat/ConversationTopics.php) nhận diện các câu độc lập và giữ nguyên các luồng xử lý khác.
- [BikeAdvice](../../api/app/Services/Chat/BikeAdvice.php) và [BikeShortlist](../../api/app/Services/Chat/BikeShortlist.php) diễn đạt kết quả. [CatalogSearch](../../api/app/Services/Chat/CatalogSearch.php) kiểm tra lại biến thể, giá, tồn và nguồn bảng cỡ.
- [ConversationToneTest](../../api/tests/Feature/ConversationToneTest.php) kiểm tra hội thoại nhiều lượt, đổi giá, hết hàng, thu hồi nguồn, đổi người đi xe, đổi nhóm sản phẩm và hết hạn bộ nhớ.

Trong thư mục `CNM-be`, chạy với MySQL thử riêng.

```powershell
docker compose -p velo7-tone -f compose.cart-test.yaml run --rm -T api php artisan test --filter="ConversationAdviceTest|ChatExperienceTest|ShoppingRankingTest|ShoppingVietnameseTest|ConversationBudgetTest|ConversationSizeGuidanceTest|ConversationToneTest|ProductFollowupTest"
docker compose -p velo7-tone -f compose.cart-test.yaml down
```

Trong thư mục `CNM/web`, chạy `npm test`, `npm run lint` và `npm run build`. Có thể dùng `scripts/check-chat-budget.cjs` để thử 14 lượt trên trang Tư vấn với Chrome và Playwright. Script cần frontend trên localhost cùng một backend kiểm thử riêng, có dữ liệu mẫu và bảng cỡ Giant Escape 3 đã duyệt. Script tạo tin nhắn thật trên backend thử. Ví dụ khi backend thử đã mở ở cổng 8186, chạy `node scripts/check-chat-budget.cjs http://localhost:5173 http://localhost:8186`.

**Kết quả kiểm tra 8B.4 trên máy phát triển** gồm 77/77 ca Laravel thuộc tám lớp trong lệnh trên, 190/190 ca frontend, lint và build đạt. Đã thử cả hai giao diện chat trên Chrome với màn hình thu hẹp tới 360 px. Khi hỏi lại màu hoặc mở thẻ mũ bảo hiểm, không hiển thị mã nội bộ của cỡ khung và bánh xe.

**Giới hạn khi đối chiếu ngày 31/12/2026.** Bộ 31d công khai đạt 40/40 kịch bản tư vấn, 55/55 lượt và 99/100 câu truy hồi. Câu R075 về Trek Domane AL 2 Gen 4 còn thiếu nguồn bảng cỡ công khai. Bản xem trước đạt 100/100 câu truy hồi. Không dựa vào bản xem trước để xác nhận cỡ cho khách. Bộ 31e đạt 60/60 và 32c đạt 32/32. Các số này đo trên dữ liệu kiểm thử, không đại diện cho độ chính xác của mọi câu hỏi tự do.
