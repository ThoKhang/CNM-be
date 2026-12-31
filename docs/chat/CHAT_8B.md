# 8B.1 và 8B.2 · Hiểu tiếng Việt khi tư vấn xe

Ngày 31/12/2026 · [Phiếu Thọ Khang](../bao-cao/tran-van-tho-khang.md) · [Mốc 8A.1](CHAT_8A1.md)

## Thử trên web

Mở chat ở trang chủ hoặc trang Tư vấn. Chọn **Xóa bộ nhớ** trước khi thử một kịch bản mới. Có thể để trống ô **Cho phép gửi câu hỏi công khai này tới Gemini nếu cần**. Những lượt tư vấn bên dưới chạy trong Laravel và MySQL, kể cả khi bật ô Gemini.

| Gửi lần lượt trong một phiên | Cần thấy |
| --- | --- |
| Helo shop, b là ai, mik là ai? | VELO7 giới thiệu một lần. Khi dùng phiên khách, bot giải thích rằng chưa biết tên bạn. |
| Mik là sv, cao m75, mún mua xe đy hc tầm 7tr, nhìn thể thao xíu | Đi học, đến 7 triệu, 175 cm và thích dáng thể thao. Không tự gán mục đích tập thể thao. |
| Xe đi học và nón bh 8tr | Hỏi chọn món nào trước và ngân sách riêng. Bộ lọc cũ giữ nguyên. |
| Bỏ chiều cao, thêm đy lm, tầm 6tr5 nhưng tối đa 7tr, ưng đen, k thik đỏ | Đi học và đi làm. Ưu tiên gần 6,5 triệu và màu đen, loại màu đỏ. Không vượt 7 triệu. |
| Bỏ kiểu dáng | Chỉ bỏ sở thích dáng xe. Các điều kiện khác giữ nguyên. |
| Bắt đầu lại | Xóa tiêu chí và gợi ý đang nhớ. |
| Đy hc dưới 6tr, à nhầm 7tr | Dưới 7 triệu, không gồm đúng 7 triệu. |

Giá, màu, tồn và mẫu còn hiển thị tùy dữ liệu của từng máy. Khi thiếu bảng cỡ đã duyệt, xe có thể xuất hiện trong phần **mẫu tham khảo**. Không dùng phần đó để kết luận một cỡ khung vừa người cao 175 cm.

## Bot xử lý như thế nào

**8B.1** · [VietnameseInput](../../api/app/Services/Chat/VietnameseInput.php) chuẩn hóa một bản đọc cục bộ để định tuyến và phân tích. Tin nhắn lưu trong lịch sử vẫn là lời khách gửi. Khi lọc sản phẩm, bot tách mã SKU trước khi thay cụm viết tắt. Các cách viết được hỗ trợ có giới hạn, chẳng hạn `đy hc`, `đi hco`, `đy lm`, `nón bh`, `thik`, `k thik`, `cao m75` và `max7tr5`. Cần giữ dấu ở các từ dễ nhầm như “hồng” và “hông”.

**8B.2** · [ShoppingClauses](../../api/app/Services/Chat/ShoppingClauses.php) phân biệt các vế trong câu. [ShoppingNeeds](../../api/app/Services/Chat/ShoppingNeeds.php) ghép điều kiện với phiên hiện tại. [ShoppingBudget](../../api/app/Services/Chat/ShoppingBudget.php) đọc tiền theo đồng và giữ biên giá. [ShoppingFilters](../../api/app/Services/Chat/ShoppingFilters.php) kiểm tra dữ liệu được phép nhớ.

| Cách nói | Cách xử lý |
| --- | --- |
| Đi học và đi làm | Một xe phải đáp ứng cả hai mục đích theo dữ liệu danh mục. |
| Đi học hay đi làm | Hỏi khách chọn ưu tiên. |
| Dáng thể thao | Lưu `phong_cach = the_thao` để nhắc lại. Chưa có thuộc tính xác minh dáng xe nên chưa dùng để chấm điểm hoặc loại SKU. |
| Để tập thể thao | Dùng `muc_dich` để lọc. Có thể kết hợp mục đích khác. |
| Thích đen, không thích đỏ | Ưu tiên đen, loại đỏ. Nếu bắt buộc màu đen, nói “chỉ lấy màu đen”. |
| Tầm 6,5 triệu nhưng tối đa 7 triệu | Dùng 6,5 triệu để tính điểm theo khoảng cách giá, giữ 7 triệu làm trần. Không tự đặt giá sàn. Nếu chỉ nói “tầm 6,5 triệu”, mặc định cũng lấy mức này làm trần. |
| Cao 1m70, ghi nhầm 175 cm | Nhận chiều cao sau đính chính nếu hai vế đều là số đo. Tương tự với hai số tiền có đơn vị rõ ràng. |
| 7 hay 8 triệu, 1m70 hoặc 1m80, thích và loại cùng một màu | Hỏi lại và giữ điều kiện cũ. |
| Đổi sang phụ kiện, quay lại xe, mua cho người khác | Tách tiêu chí xe khỏi phụ kiện. Có thể khôi phục phiên xe còn hạn. Khi đổi người đi xe, bỏ tiêu chí của người cũ. |

Bot dùng các quy tắc tiếng Việt có kiểm thử. Cụm từ ngoài danh sách có thể chưa nhận diện được. Đối chiếu dòng tóm tắt điều kiện trước khi chọn xe. Lời tự giới thiệu “sinh viên” không tự tạo mục đích đi học hay hồ sơ cá nhân trong bộ lọc. Phần phân tích này dùng bộ nhớ JSON hiện có, không yêu cầu migration, tạo lại vector hay khóa Gemini.

## Kết quả trên máy phát triển

- Trên 147 nguồn đã công bố, bộ 31d đạt 40/40 kịch bản tư vấn, 55/55 lượt và 99/100 câu truy hồi. R075 còn thiếu bảng cỡ đã xác minh cho Trek khung 50. Bản xem trước gồm cả nháp đạt 100/100. Bộ 31e đạt 60/60 và 32c đạt 32/32.
- Đã thử thêm 216 cách viết của cùng một nhu cầu. Cả 216 đều vào nhánh tư vấn cục bộ và cho cùng bộ lọc. Đây là phép thử tổ hợp có chủ đích, chưa đo độ chính xác trên câu hỏi thật của khách.
- Trên Chrome, kiểm tra khung chat ở trang chủ với chiều rộng 1.366 px và 375 px. Dòng tiêu chí phân biệt hai mục đích, giá mong muốn, giá trần, kiểu dáng, màu thích và màu loại. Ba kịch bản giao diện 7A, 7A.1 và 7B đều đạt.

Để thử lại 216 cách viết, ghép lần lượt từng lựa chọn vào câu “Tui mún mua 1 chiếc xe {mục đích}, {chiều cao}, {giá}, {màu}, {kiểu dáng}”.

| Vị trí | Lựa chọn |
| --- | --- |
| Mục đích | đi học / đy hc / đi hco |
| Chiều cao | cao 175 / cao 1m75 / cao 1,75 / cao m75 |
| Giá | tầm 7 triệu / tam 7tr / khoảng 7 củ |
| Màu | k thik đỏ / không thích đỏ / hông thik đỏ |
| Kiểu dáng | nhìn thể thao một chút / dáng thể thao |

## Kiểm tra lại sau khi sửa

Chạy trong `CNM-be` với Docker Desktop. Lệnh đầu dùng MySQL kiểm thử riêng. Các lệnh tư vấn dùng danh mục phát triển hiện có.

```powershell
docker compose -p velo8bcheck -f compose.cart-test.yaml run --rm -T api php artisan test --filter="ShoppingVietnameseTest|ChatExperienceTest"
docker compose -p velo8bcheck -f compose.cart-test.yaml down
docker compose exec -T api php artisan chat:advise "Mình là sinh viên, cao 1m75, có khoảng 7 triệu, muốn mua xe đi học mà nhìn thể thao một chút"
docker compose exec -T api php artisan chat:advise "Đy hc vs lm, tầm 6tr5 nhưng tối đa 7tr, ưng đen, k thik đỏ"
```

Kiểm thử [câu đơn và câu ghép](../../api/tests/Feature/ShoppingVietnameseTest.php) đối chiếu cả bộ lọc và danh sách SKU. Kiểm thử [API hội thoại](../../api/tests/Feature/ChatExperienceTest.php) kiểm tra quyền riêng tư, gửi lại cùng yêu cầu, lịch sử và đổi chủ đề. Trong `CNM/web`, chạy `node --test tests/chat.test.mjs` để kiểm tra dòng tiêu chí ở cả hai khung chat.
