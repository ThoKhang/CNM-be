# 8B.3A đến 8B.3E · Trợ lý chọn xe VELO7

Mở biểu tượng chat trên trang chủ hoặc trang Tư vấn. Nhấn **Xóa bộ nhớ** nếu muốn thử một kịch bản mới. Các tình huống bên dưới xử lý cục bộ bằng Laravel, bộ lọc của phiên và dữ liệu MySQL. Có thể để trống **Cho phép gửi câu hỏi công khai này tới Gemini nếu cần**.

## Thử trọn một cuộc trò chuyện

Trong cùng một phiên, gửi từng câu bên dưới. Kết quả ví dụ dựa trên dữ liệu mẫu và bảng cỡ `co-giant-escape-3` đã duyệt. Giá và tồn thay đổi theo máy.

| Tin nhắn | Điều cần quan sát |
| --- | --- |
| Mình muốn mua một chiếc xe đạp | Bot hỏi mục đích và khoảng chi. |
| Mình là sinh viên, kinh tế hơi hạn chế | Bot ưu tiên tiết kiệm và hỏi mức chi. Bot chưa tự gán đi học hoặc một mức giá. |
| Mỗi ngày mình đạp khoảng 15km, nhà có nhiều dốc | Dòng tiêu chí có 15 km và có dốc. Bot hỏi mặt đường, gợi ý kiểm tra cấp số khi thử xe. |
| Đường nhựa, đi học dưới 7 triệu | Bot dùng mục đích đi học, loại xe từ 7 triệu trở lên. Khi có ít nhất hai xe còn hàng, bấm **Bạn chọn xe nào và vì sao?** |
| Mình cao 1m75 | Nếu chỉ còn mẫu thiếu bảng cỡ, bot tách chúng sang mục tham khảo. |
| Trong mấy chiếc đó bạn thích chiếc nào nhất? | Bot chưa khẳng định mẫu nào vừa 175 cm nếu thiếu bảng cỡ. |
| Nếu tăng lên 10 triệu thì sao? | Mức tối đa mới là 10 triệu. Giữ mục đích, chiều cao và bối cảnh đường đi. Có thể thấy Giant Escape 3 khung M nếu SKU còn hàng và bảng cỡ còn hiệu lực. |
| Bạn chọn xe nào và vì sao? | Bot đối chiếu lại các SKU vừa xem và nêu lý do. Hỏi tiếp “Nó giá bao nhiêu?” để kiểm tra xe vừa chọn. |

## Phân công xử lý trong mã nguồn

| Mốc | Hành vi | Phần triển khai |
| --- | --- | --- |
| 8B.3A | Hỏi thêm thông tin còn thiếu. Khi khách đã cho mục đích, giá tối đa và chiều cao, bot không hỏi lại ba thông tin này trong danh sách kết quả. | [BikeAdvice](../../api/app/Services/Chat/BikeAdvice.php) |
| 8B.3B | Ghi nhận mới tập, cần tiết kiệm, cần xe nhẹ, mặt đường, độ dốc và quãng đường. Ngân sách cụ thể do khách quyết định. Khi có giá mong muốn cụ thể, ưu tiên gần mốc đó trừ khi khách yêu cầu rẻ nhất. | [RidingContext](../../api/app/Services/Chat/RidingContext.php) và [CatalogRanking](../../api/app/Services/Chat/CatalogRanking.php) |
| 8B.3C | Giải thích lựa chọn đầu tiên dựa trên giá, mục đích, bảng cỡ, sở thích khớp và điểm chưa đạt. Phân biệt mục đích do cửa hàng khai báo với suy luận theo dòng xe. | [CatalogSearch](../../api/app/Services/Chat/CatalogSearch.php) và [BikeAdvice](../../api/app/Services/Chat/BikeAdvice.php) |
| 8B.3D | Khi không có xe phù hợp, đề xuất gỡ một điều kiện hoặc xem phương án ngoài mức giá. Khách cần chọn rõ phương án muốn thử. | [ConversationTopics](../../api/app/Services/Chat/ConversationTopics.php) và [BudgetAlternative](../../api/app/Services/Chat/BudgetAlternative.php) |
| 8B.3E | Xếp lại đúng các biến thể trong danh sách của phiên, kiểm giá, tồn và bảng cỡ hiện tại. Giữ số thứ tự ban đầu khi trả lời tiếp. Nếu giá hoặc tồn trong phép so sánh thay đổi, lịch sử bỏ lời khuyên đã cũ. | [BikeShortlist](../../api/app/Services/Chat/BikeShortlist.php) và [ChatReplyReader](../../api/app/Services/Chat/ChatReplyReader.php) |

## Kiểm tra giới hạn

- **Màu bắt buộc.** Thử “Đi học dưới 7 triệu, chỉ lấy màu trắng, không thích đỏ”. Gửi “ừ” không tự gỡ màu. Nút **Bỏ lọc màu** gỡ điều kiện trắng, giữ màu đỏ trong danh sách loại trừ và giữ ngân sách. **Xem xe ngoài ngân sách** chỉ xem thử. Chọn mức tối đa mới để đổi giá trần.
- **Khoảng giá.** “Tăng lên 10 triệu” có mức trần rõ ràng. “Tăng thêm 2 triệu” cần khách xác nhận tổng ngân sách mới. “Dưới 7 triệu” loại đúng 7 triệu. “Tối đa 7 triệu” chấp nhận đúng 7 triệu.
- **Quãng đường.** “15 km/ngày” và “8,5 km” lưu một số km. “10–15 km” cần một con số đại diện. “20 km/h” là tốc độ. Dùng “bỏ quãng đường”, “bỏ mặt đường” hoặc “bỏ điều kiện đi xe” để thay đổi phần ghi nhớ.
- **Khối lượng.** Với “xe nhẹ để mang lên cầu thang”, bot ghi nhận nhu cầu và nói rõ thiếu khối lượng xe hoàn chỉnh. Với yêu cầu cứng “xe dưới 10 kg”, bot hỏi lại. Dữ liệu hiện tại chưa đủ để xếp hạng xe theo cân nặng, sức leo dốc hay mức thoải mái. Bot không suy ra các đặc tính này từ chất liệu khung.
- **Phạm vi bộ nhớ.** `boi_canh_di_xe` chỉ nhận mã có trong danh sách cho phép, `quang_duong_km` chỉ nhận số dương dưới 1.000 với tối đa hai chữ số thập phân. Bộ lọc không lưu tên, địa chỉ hay trường văn bản tự do. Tin nhắn gốc vẫn nằm trong lịch sử theo cơ chế hiện có. Đổi người đi xe hoặc xóa bộ nhớ để bỏ điều kiện người cũ.
- **Giới hạn ngôn ngữ.** Các cụm tiếng Việt được nhận diện theo quy tắc. Khi câu hỏi ngoài những mẫu đã kiểm thử, kiểm tra dòng tiêu chí rồi gửi lại từng yêu cầu. Phần tự chọn cách dùng Gemini thuộc 8B.5.

## Kiểm tra lại

Không cần migration, cập nhật vector hay thêm khóa API. Chạy trong `CNM-be` với MySQL kiểm thử riêng.

```powershell
docker compose -p velo8b3check -f compose.cart-test.yaml run --rm -T api php artisan test --filter="ConversationAdviceTest|ConversationBudgetTest|ConversationSizeGuidanceTest|ShoppingVietnameseTest"
docker compose -p velo8b3check -f compose.cart-test.yaml down
```

Trong `CNM/web` chạy `node --test tests/chat.test.mjs`, `npm run lint` và `npm run build`. Xem [kiểm thử API nhiều lượt](../../api/tests/Feature/ConversationAdviceTest.php), [8B.1 và 8B.2](CHAT_8B.md) và [phiếu Thọ Khang](../bao-cao/tran-van-tho-khang.md).
