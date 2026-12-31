# 8A · Kiểm tra hội thoại và dữ liệu tư vấn VELO7

Ngày 31/12/2026 · Backend `featurebe/thokhang-toiuuchatbot` · [Phiếu Thọ Khang](../bao-cao/tran-van-tho-khang.md)

> **Cập nhật 8A.1** · Trên MySQL phát triển đã công bố 10 FAQ và lưu 10 vector mới. Kho có 147/147 vector hợp lệ. Xem [biên bản 8A.1 và cách kiểm tra trên máy khác](CHAT_8A1.md).

## Thử trên web

Mở biểu tượng chat ở trang chủ hoặc trang Tư vấn. Có thể để trống ô **Cho phép gửi câu hỏi công khai này tới Gemini nếu cần**. Bật ô này cũng không gửi lời chào, câu hỏi danh tính hay mã xe sang Gemini.

| Tin nhắn gửi lần lượt | Điều cần quan sát |
| --- | --- |
| Xin chào, bạn là ai tôi là ai? | Bot giới thiệu một lần, nói rõ đang ở chế độ khách hoặc đã đăng nhập. Bot không đọc tên, email, số điện thoại hay suy đoán danh tính. |
| Xin chào, mình cần xe đi học dưới 7 triệu | Bot trả lời cả lời chào lẫn nhu cầu, đưa thẻ xe đúng ngân sách nếu còn hàng. Xe minh họa có nhãn riêng. |
| Cảm ơn bạn | Bot đáp ngắn gọn. Bộ lọc, danh sách và giờ hết hạn bộ nhớ giữ nguyên. |
| Xe thứ hai giá bao nhiêu? | Nếu có hai thẻ, bot dùng đúng thẻ thứ hai và đối chiếu giá hiện tại. |
| Mình huỷ đơn rồi thì tiền tự về chưa? | Giải thích cách kiểm tra hoàn tiền, dẫn đúng bài `faq-hoan-tien`. Không xác nhận giao dịch cá nhân. |
| Không có tài khoản thì nhắn tin được chứ? | Nêu cách lưu lịch sử phiên khách và dẫn bài `faq-chat-khach`. |
| DH01-DEN- | Với dữ liệu mẫu, hiện cả cỡ M còn hàng và L hết hàng. Kết quả gồm tối đa ba mã, còn hàng xếp trước. Mã bị ẩn không xuất hiện. |
| DH01-DEN-L-275 | Tra đúng một mã kể cả khi hết hàng. |
| Domane AL 2 Gen 4 cao 165cm kiểm tra giúp khung 50 | Không khẳng định vừa khi thiếu bảng cỡ cho cấu hình đó. |

API trả `che_do=xa_giao` cho lượt xã giao trọn vẹn. Mỗi lượt tăng phiên bản ngữ cảnh để tránh hai tab ghi đè. Khi còn danh sách, máy chủ giữ mốc tham chiếu của lượt tư vấn trước. Gửi lại cùng mã yêu cầu chỉ trả lại một tin bot. Không cần migration hay khóa Gemini để dùng các trường hợp trên.

## Kho đang dùng và kho kiểm thử

Trước đợt 8A.1, trên máy phát triển có 137 nguồn công khai, 137 vector và 18 nháp. [Phiếu rà soát](../../api/resources/rag/review.json) đề nghị duyệt thêm 10 FAQ. Sau khi kiểm tra trên cơ sở dữ liệu thử, 10 FAQ đã được công bố trên máy phát triển. Thay đổi phiếu trong Git không công bố nguồn trên máy đồng đội.

| Đối chiếu | Mã đề nghị duyệt |
| --- | --- |
| Giao dịch Stripe thử, luồng thanh toán và hoàn tiền | `faq-hoan-tien`, `faq-hoan-loi`, `faq-stripe-het-han`, `faq-tru-tien`, `faq-phien-dang-xu-ly`, `faq-thong-tin-the` |
| Phiên khách, đọc lịch sử, tin đã lưu và phiên đóng | `faq-chat-khach`, `faq-chat-dong`, `faq-chat-da-luu` |
| Quyền đánh giá theo từng dòng đã giao | `faq-danh-gia` |

Bot trả nội dung FAQ từ phiên bản công khai đã kiểm tra, có trích dẫn. Bot không tự xác nhận kết quả thanh toán. Khi chưa duyệt, bot không dùng bản nháp. Cảnh báo tránh gửi thông tin thẻ vẫn có hiệu lực. Sau khi thu hồi, tải lại lịch sử phải ẩn câu trả lời cũ dựa trên nguồn đó.

**Giữ lại 8 nguồn** gồm 5 mẫu minh họa và 3 tài liệu dưới đây. Xem [hồ sơ 3.2C](RAG_REVIEW_32C.md).

- `sp-trek-domane-al-2-gen-4` cần xác định đúng phiên bản phuộc.
- `co-trek-domane-al-2-gen-4` thiếu bằng chứng cho khung 50 của `TDA2-A-50`. Đối chiếu tem, phiếu nhập và bảng hãng đúng đời. Giữ nguyên mã cho tới khi xác minh được, tránh gán khung 49 cho khung 50.
- `co-specialized-diverge-e5` cần bổ sung chứng cứ cho cỡ 49.

## Kết quả có thể tái hiện

| Phạm vi | Kết quả |
| --- | --- |
| Kho 137 nguồn trước đợt 8A | 31d đạt 96/100 truy hồi |
| Kho thử 8A và kho phát triển 8A.1 cùng có 147 nguồn | 31d đạt 99/100 truy hồi, 40/40 kịch bản, 55/55 lượt. 31e đạt 60/60, 32c đạt 32/32 |
| Xem trước 155 nguồn gồm nháp | 31d đạt 100/100 truy hồi. Kết quả này chỉ dùng kiểm tra đường tìm kiếm |
| Câu chưa đủ nguồn công khai | R075 còn thiếu căn cứ cỡ Trek. R006, R014, R017 đã truy hồi đúng ở kho thử |

Đây là điểm truy hồi trên bộ câu hỏi cố định và kiểm tra nghiệp vụ cục bộ. Chưa đo chất lượng câu văn do Gemini sinh trong đợt này.

### Kiểm thử ngày 31/12/2026

- Laravel trên MySQL thử mới đạt 1.136/1.136 ca với 23.232 điểm kiểm tra, gồm 7 ca trong [ChatExperienceTest](../../api/tests/Feature/ChatExperienceTest.php). Bộ tích hợp MySQL riêng đạt 4/4 với 708 điểm kiểm tra. Pint đạt 420 tệp.
- Chrome đạt ba bộ 7A, 7A.1 và 7B. Trên trang chủ, sau khi hỏi xe đi học dưới 7 triệu rồi nói cảm ơn, câu “Xe thứ hai giá bao nhiêu?” vẫn trỏ tới City S1 Classic. Đã thử câu chào ghép và xem trích dẫn FAQ ở chiều rộng 375 px.
- Khi tái sử dụng MySQL thử có mã biến thể 5 chữ số, hai ca `AdminInventoryConcurrencyTest` từng không nhận ra khóa vì `SHOW PROCESSLIST` cắt cuối câu truy vấn. Đối chiếu bằng `SHOW FULL PROCESSLIST` trong môi trường thử thấy đủ hai lệnh `FOR UPDATE`. Cả hai ca đạt khi chạy bộ đầy đủ trên MySQL thử mới. Chưa sửa bài kiểm thử kho hàng.

## Cách đối chiếu và triển khai

Từ thư mục `CNM-be` khi Docker đang chạy, có thể kiểm tra bằng các lệnh chỉ đọc sau.

```powershell
docker compose exec -T api php artisan rag:index --catalog --dry-run
docker compose exec -T api php artisan rag:audit --review --json
docker compose exec -T api php artisan rag:embeddings
docker compose exec -T api php artisan rag:embedding-evaluate --suite=8a
docker compose exec -T api php artisan chat:benchmark --suite=31d
docker compose exec -T api php artisan chat:benchmark --suite=31e
docker compose exec -T api php artisan chat:benchmark --suite=32c
```

1. Scheduler chạy `rag:index --catalog` mỗi 5 phút khi dịch vụ đang hoạt động. Xe mới có dữ liệu hợp lệ sẽ có bản nháp. Giá và tồn kho lấy trực tiếp từ MySQL. Chỉ đổi giá hoặc tồn không cần tạo lại vector. Với thay đổi tệp FAQ, dùng `rag:index --dry-run` trước khi chạy `rag:index` nếu máy thiếu bản nháp.
2. Quản trị viên đối chiếu nội dung và đúng mã của 10 FAQ trên máy đích. Theo [quy trình duyệt](RAG_RELEASE_32.md#hợp-đồng-api), gửi `POST /api/v1/admin/knowledge/release` với danh sách `nguon` gồm `id`, `ma_nguon`, `phien_ban`, `dau_noi_dung` và `dau_ra_soat` lấy từ chi tiết từng nguồn. Không lấy ID của máy khác. Kiểm lại bằng `docker compose exec -T api php artisan rag:audit --released`.
3. Xem trước phần thiếu bằng `docker compose exec -T api php artisan rag:embedding-batch --scope=faq --limit=10`. Chỉ khi đã kiểm mã, hạn mức và muốn gọi Gemini mới thêm `--live`. Chạy lại `rag:embeddings` và các bộ đo sau khi hoàn tất.
4. Bộ `4c4` và `4c5` giữ nguyên câu hỏi cũ. Khi có FAQ đầu tiên của đợt này được công bố, cả hai yêu cầu đủ 147 vector hợp lệ. Bộ [8a](../../api/resources/evaluation/8a.json) luôn yêu cầu đủ 147 và có 10 câu F001–F010 riêng. Trạng thái `incomplete_corpus` ở 137/147 nghĩa là chưa đủ tập mới. Chạy xem trước không gọi Gemini.
5. Kiểm thử hồi quy trên MySQL tách riêng bằng `docker compose -p velo8atest -f compose.cart-test.yaml run --rm -T api php artisan test --filter=ChatExperienceTest`. Kết thúc bằng `docker compose -p velo8atest -f compose.cart-test.yaml down`. Không chạy bộ kiểm thử trên dữ liệu phát triển.
