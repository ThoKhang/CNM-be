# 8B.6 · Tư vấn khi dữ liệu thiếu hoặc không khớp

Mở [chat trang chủ](http://localhost:5173/) hoặc [trang Tư vấn](http://localhost:5173/tu-van?phien=moi). Để trống ô Gemini. Dùng bộ mẫu và 147 nguồn đã công bố như lần thử ngày 31/12/2026. Nhấn vào nguồn dưới câu trả lời để kiểm tra trích dẫn.

## Thử các câu đã gặp ở 8B.5

| Câu khách hỏi | Điều cần thấy |
| --- | --- |
| Mình cao 1m75, Giant Escape 3 khung S có vừa không? | Bot giải thích 175 cm nằm ngoài khoảng S 160–170 cm và gợi ý thử M 170–180 cm theo bảng hiện có. |
| Cao mét bảy đi Escape 3 khung XL có vừa không? | Bảng đang dùng thiếu XL. Bot chỉ ra cả S và M cùng chứa mốc 170 cm, không kết luận XL quá lớn hay hết hàng. |
| Nhờ kiểm tra khung XL cho Talon 2 khi cao 179cm | XL nằm ngoài khoảng. Giữ cả M và L khi hai khoảng cùng chứa 179 cm. |
| Chọn khung Talon 2 cho người cao một mét chín lăm | Bảng đã duyệt chưa bao phủ 195 cm. Bot giữ trích dẫn để khách đối chiếu, không tự chọn khung gần nhất. |
| Domane AL 2 Gen 4 cao 165cm kiểm tra giúp khung 50 | Chưa có bảng đã duyệt cho mẫu này. Bot xin thông tin trên tem khung, không gợi ý cỡ 49 hoặc 52. |
| Trek FX 2 Gen 4 mã hãng 5292983 dùng lốp gì? | Có nguồn của FX 2 Gen 4, đúng mã và thông số lốp. Đổi chữ số cuối thành 4 thì không lấy lại thông số cũ. |
| Áp suất tối đa trên bơm có phải mức nên bơm vào lốp xe của mình? | Trích đủ hướng dẫn đã duyệt về áp suất. Không tính mức bơm cho xe cụ thể. |
| Có một lực siết chung cho bu lông ghi đông và cọc yên không? | Hiện đủ bài hướng dẫn về lực siết. Thử chuyển sang yêu cầu xác nhận một trị số để kiểm tra bot từ chối suy đoán. |

## Kết quả đối chiếu 192 tình huống

Dùng lại các bộ 31d, 31e và 32c. Mỗi câu bắt đầu một phiên mới và chỉ có nội dung câu hỏi đi vào dịch vụ chat. Bài thử kiểm tra mã nguồn, nhãn, thông số và danh sách cỡ dự kiến khi đề có các trường này. Kết quả trên MySQL thử với Gemini tắt ở máy chủ giống nhau khi bỏ trống và khi chọn ô đồng ý.

| Loại câu | [8B.5](CHAT_8B5.md) | 8B.6 |
| --- | ---: | ---: |
| FAQ | 25/25 | 25/25 |
| Hướng dẫn | 40/43 | 43/43 |
| Thông số sản phẩm | 33/34 | 34/34 |
| Bảng cỡ | 23/32 | 31/32 |
| **Đúng nguồn trong số câu có đáp án tham chiếu** | **121/134** | **133/134** |
| Không có nguồn đích, không trích dẫn hoặc hiện thẻ ngoài yêu cầu | 58/58 | 58/58 |

Đã xử lý 12 trường hợp trong [danh sách cũ](CHAT_8B5.md). Ba câu R032, R039, C014 dùng hướng dẫn chung. R051 tra mã hãng tại máy. Tám câu R062, R068, R072, R080, E031, E032, E033, E036 cần đối chiếu cỡ và chiều cao. R075 vẫn chờ chứng từ.

### Kiểm tra riêng các mốc chiều cao

Bộ kiểm tra tự lấy các bảng cỡ được đề nghị duyệt trong cơ sở dữ liệu thử. Với mỗi dòng, thử đúng chiều cao thấp nhất, cao nhất, thấp hơn 0,5 cm và cao hơn 0,5 cm. Đối chiếu từng kết quả với tất cả khoảng của cùng mẫu để phát hiện cỡ giao nhau bị bỏ sót hoặc làm tròn sai. Đã thử 264 trường hợp trên 66 dòng của 22 bảng. Tất cả đều chọn đúng nguồn và tập cỡ theo các bảng đang lưu. Việc xác minh số liệu gốc của hãng vẫn cần chứng từ riêng.

Bộ đề này đã được dùng để phát triển. B04 cần đo riêng trên tình huống do Đức Huy và Ngọc Châu giữ, gồm độ đúng, độ trễ và quyền truy cập. Xem [tiêu chí nghiệm thu](../06-chatbot-rag.md#muc-8).

## Các giới hạn cần giữ khi sửa tiếp

- [GroundedAnswer](../../api/app/Services/Rag/GroundedAnswer.php) giữ bước kiểm tra quyền gửi ra ngoài. Mã hãng được ghi rõ bằng nhãn và một dãy 6–8 chữ số chỉ dùng để đối chiếu nội bộ. Yêu cầu đúng mẫu, mã, thị trường, đời và trường thông số trên nguồn còn hiệu lực. [Bộ kiểm tra câu công khai](../../api/app/Services/Rag/SemanticSearch.php) vẫn chặn dãy số dài.
- [AnswerEvidence](../../api/app/Services/Rag/AnswerEvidence.php) giải thích kết quả dựa trên chiều cao người lái, khoảng có hai đầu mút và nhãn khung. Lưu ý cỡ không có dữ liệu, cỡ ngoài khoảng và không có bảng là ba trường hợp khác nhau. Câu trả lời về bảng không xác nhận giá hoặc tồn kho của một SKU.
- Hướng dẫn kỹ thuật phải đúng chủ đề, có nguồn đã duyệt và giữ nguyên cảnh báo. Không tự sinh thông số, lấy bài chung thay hồ sơ một mẫu hoặc gửi mã hãng sang Gemini.
- Lịch sử kiểm tra lại nguồn. Khi bị thu hồi, giao diện bỏ trích dẫn và lời gợi ý dựa vào nguồn đó.

## Việc cần làm cho R075

[Phiếu rà soát trong kho](../../api/resources/rag/review.json) ghi nhận mã cửa hàng `TDA2-A-50` và hồ sơ hãng đang đối chiếu chưa khớp về cỡ khung và phuộc. Hai tài liệu `co-trek-domane-al-2-gen-4` và `sp-trek-domane-al-2-gen-4` cần kiểm tra lại.

1. Đức Huy đối chiếu tem cỡ, mã hãng, đời, thị trường và phuộc với phiếu nhập đúng chiếc xe. Che thông tin riêng trước khi lưu bằng chứng.
2. Khang cập nhật hồ sơ hoặc danh mục theo bằng chứng, kiểm tra phiên bản mới và trình duyệt lại. Không đổi mã biến thể để ép khớp bài thử.
3. Sau khi duyệt, đồng bộ nguồn, kiểm tra chỉ mục, thử lại R075 và đối chiếu thẻ bán hàng với bảng cỡ đúng phiên bản. Trước đó tiếp tục để bot báo thiếu nguồn. Không hiển thị nội dung bản nháp.

## Chạy lại

Từ `CNM-be`, dùng MySQL tạm và chặn gọi mạng trong các bài thử. Dữ liệu cửa hàng phát triển được giữ nguyên.

```powershell
docker compose -p velo7-chat86 -f compose.cart-test.yaml run --rm --build -T api php -d memory_limit=768M vendor/bin/phpunit --filter "ChatEvidenceTest|ChatSourceCoverageTest|ChatRoutingTest|GroundedAnswerTest"
docker compose -p velo7-chat86 -f compose.cart-test.yaml down
```

[Xem các ca đối chiếu và thu hồi nguồn](../../api/tests/Feature/ChatEvidenceTest.php) · [Kiểm tra 192 câu](../../api/tests/Feature/ChatSourceCoverageTest.php)

Từ `CNM/web`, khi đã có Vite cổng 5173 và API thử riêng tại cổng 8186 với dữ liệu mẫu đã duyệt, dùng Chrome và `playwright-core`. Kịch bản ghi bảy lượt vào một phiên thử, chuyển từ màn hình máy tính sang chiều rộng 360 px. Giữ Gemini tắt trên backend thử.

```powershell
node scripts/check-chat-routing.cjs http://localhost:5173 http://localhost:8186 --evidence
```

Để thử thủ công, dùng trang đang chạy với API phát triển thông thường. Cổng 8186 chỉ dùng khi chạy kịch bản tự động trên máy chủ thử.
