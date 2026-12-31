# BE-TK · Trần Văn Thọ Khang

**MySQL, truy hồi RAG, tin nhắn và đánh giá chất lượng**

Backend · Laravel và MySQL · CNM-be · Nhóm 7ae · Giao việc dự kiến ngày 19/12/2026

[Mục lục repo](../README.md) · [Phiếu FE của Trần Văn Thọ Khang](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/tran-van-tho-khang.md) · [Phân công](../04-phan-cong.md) · [Bảng kiểm](../07-bang-kiem-yeu-cau.md) · [API](../08-hop-dong-api.md) · [RAG](../06-chatbot-rag.md)

| Trường theo dõi | Ghi nhận |
| --- | --- |
| Trạng thái | **[Rà soát 01/01/2027](#hien-tai)** · Xác minh R075, đo lại độ trễ SKU và chấm B04 trên bộ câu hỏi giữ riêng. |
| Người duyệt đề xuất | Nguyễn Huỳnh (NH) |
| Tên dùng trên nhánh | `thokhang` |
| Nhánh BE mẫu | `featurebe/thokhang-gemini` |
| Commit và tiêu đề PR mẫu | `featurebe/thokhang-gemini: Kiểm định hội thoại nhiều lượt và sửa lỗi bộ nhớ, nhật ký chat` |
| Giờ dự kiến | 30 giờ BE ở mức cơ sở, tổng hai repo 47–62 giờ |
| Phối hợp trong buổi tới | Đức Huy kiểm SKU và bảng cỡ. Đức Huy và Châu mỗi người giữ 10 tình huống B04 riêng. Cùng Châu rà PDF và bản dựng B06. |
| Mốc cuối | Tự kiểm và cập nhật phiếu trước 05/01/2027, duyệt 06/01, chốt bản nộp 07/01 |

<a id="hien-tai"></a>

## Việc cần làm sau khi ghép develop · 01/01/2027

[FE e0b9385](https://github.com/ThoKhang/CNM/commit/e0b93853d9c9f4d801f4c1e334b291a5affc5b61) · [BE 7abc19e](https://github.com/ThoKhang/CNM-be/commit/7abc19e7396639df264a9ea04dc8730cc0477de1) · [Sáu mã việc BE](#pham-vi) · [Nhật ký và minh chứng](#bao-cao)

**Tiến độ chatbot tự động trên cả hai repo · 9/10 điểm (90%).** K12-01 đến K12-10 có 8 mục đạt luồng chính, K12-04 và K12-05 còn một phần. Tính đủ 16 mục gốc được 56,3% vì K12-11 và A13-01 đến A13-05 đang hoãn. Chưa giao triển khai tiếp nhận chat cho nhân viên. Mỗi mục hoàn thành một phần được tính 0,5 điểm. Mức này phản ánh tiến độ kỹ thuật. Nhóm vẫn cần nghiệm thu trên bản demo.

### Đã hoàn thành và kiểm tra

BE #59 đã cải thiện chào hỏi, phân tích nhu cầu và đổi từ xe sang phụ kiện. Câu hỏi bình nước rẻ nhất trả CP24-A, 239.000 ₫, khớp DB thử. Kho có 155 nguồn, 147 nguồn công khai hợp lệ, 8 nháp, 50 FAQ, 40 hướng dẫn và 147/147 vector sẵn sàng. Chạy lại 31d đạt 99/100, 31e đạt 60/60, 32c đạt 32/32. Tư vấn đạt 40/40 tình huống, 55/55 lượt, gồm 10/10 hội thoại nhiều lượt. R006, R014 và R017 đã qua.

Bản BE đã ghép đạt 1.237/1.237 kiểm thử Unit và Feature, cùng 4/4 kiểm thử tích hợp trên MySQL tạm.

### Lỗi hiện tại và việc chưa hoàn thành

**Còn hai điểm cần xử lý.** R075 trả `nguon_chua_san_sang` do chưa xác nhận được cỡ 50 của Trek Domane AL 2 Gen 4. Bộ 31d vẫn trả mã thoát 1. [Lần đo 8D trước](../chat/CHAT_8D.md#L92) ghi 350/355 lượt đúng nếu tính cả lượt chạy lại, ba lần 429, hai lần hết giờ chờ và p95 truy vấn SKU 2.533 ms. Đợt 01/01 chưa đo lại đủ tải hoặc gọi Gemini thật. Bộ phát triển chưa thay cho đề B04 độc lập.

### Thứ tự xử lý đề xuất

1. **BE-TK-2 và 3 · 01–02/01.** Cùng Đức Huy đối chiếu TDA2-A-50 với tem, phiếu nhập, mã hãng, đời xe và [hồ sơ nguồn](../chat/RAG_MANUFACTURER_REVIEW.md). Nếu sai SKU, sửa danh mục và kiểm nguồn liên quan. Nếu SKU đúng, bổ sung bảng cỡ có căn cứ, duyệt phiên bản rồi cập nhật vector bị ảnh hưởng. Khi chưa đủ chứng từ, giữ câu trả lời chưa xác minh. Không tự đổi cỡ hoặc hạ điều kiện bài kiểm tra.
2. **BE-TK-1, 4 và 6.** Trong `CNM-be` chạy `docker compose exec -T api php artisan rag:audit` và `docker compose exec -T api php artisan rag:embeddings`. Đo từng bộ bằng `docker compose exec -T api php artisan chat:benchmark --suite=31d --json`, thay `31d` lần lượt bằng `31e` và `32c`. So nguồn trượt, kết quả SKU và thời gian đầu phiên. Kiểm giới hạn gửi và thời gian chờ theo từng bước với FE. Giữ nguyên các lượt lỗi, không xóa bộ đếm. Kiểm lại ca đổi tài khoản với Công Huy.
3. **BE-TK-5 · trước 04/01.** Khóa cặp commit, phiên bản dữ liệu và cấu hình trước khi mở 20 tình huống do Đức Huy và Châu giữ riêng. Theo [cách chấm B04](../chat/CHAT_8D.md#L136), đo Hit@4, độ đúng, căn cứ, quyền, thẻ, p95, dự phòng và chi phí. Mục tiêu lần lượt cho ba chỉ số nội dung là 90%, 90% và 95%, không có lỗi chặn. Đo lại bảy vòng liên tục, mục tiêu p95 SKU tối đa 1.000 ms. Ghi rõ phần nào chạy cục bộ, mô phỏng hoặc Gemini thật.

### Cách kiểm lại và điều kiện bàn giao

Từ `CNM-be`, chạy nhóm kiểm thử trên MySQL tạm của Compose. Dòng cuối chỉ dừng môi trường thử riêng của phiếu này.

```powershell
docker compose -p kt0101tk -f compose.cart-test.yaml run --rm --build api php artisan test --filter "ChatAcceptanceTest|ChatRoutingTest|ChatBenchmarkTest|KnowledgeReleaseTest|AccountSessionIsolationTest"
docker compose -p kt0101tk -f compose.cart-test.yaml down
```

Ghi trạng thái R075 và chứng từ nếu có, bảng kết quả ba bộ phát triển, kết quả B04 độc lập, phần trăm lượt lỗi và p95 từng luồng. Với B06, cùng Châu chốt SHA, thử dựng trên máy khác, mở PDF và thử quyền tải trước 07/01. Chưa thực hiện phần chuyển nhân viên.

Trước 05/01, bổ sung vào [nhật ký](#bao-cao) mã việc, SHA hai repo, kết quả thực tế, bằng chứng đã che dữ liệu và việc còn vướng. Khi duyệt ngày 06/01, chạy lại ca trọng tâm trên bản dự kiến chốt 07/01. Đề xuất dành 08–10/01 cho diễn tập và kiểm tra lại lỗi phát sinh.

---

> **Lịch sử đến 31/12/2026.** Các phần bên dưới ghi nhận từng phiên bản cũ. Dùng [việc sau merge ngày 01/01](#hien-tai) để chọn việc tiếp theo hoặc mở [bảng phân công đã cập nhật](#pham-vi).

<a id="kiem-tra-3112"></a>

## 8D · Kết quả kiểm định nội bộ

- [x] Đo 191/192 ca truy hồi. Hit@4 đạt 133/134 câu có nguồn đích, 58 câu không cần nguồn đúng hành vi. 40/40 tình huống tư vấn đạt, gồm 10 tình huống nhiều lượt.
- [x] Phân biệt công dụng với giá và tồn của cùng SKU. Đối chiếu lại nguồn khi mở lịch sử. Chặn thay đổi ngân sách do câu ngoài chủ đề và sửa nhầm lẫn giữa hướng dẫn đặt hàng và tên đăng nhập.
- [x] Chạy riêng kiểm tra ghi đồng thời và bổ sung công cụ [tổng hợp điểm ẩn danh](../../tools/cham-chat.mjs).
- [x] Kiểm tra tốc độ và nội dung với năm người dùng thử đồng thời. Sau tối ưu FE, 50/50 tin đúng nhưng năm lượt mở phiên vẫn vượt một giây. Đợt dài bị gián đoạn sau 300 lượt đúng, ba HTTP 429 và hai lượt hết thời gian chờ. Đã bổ sung kiểm tra đồng hồ máy chủ vào công cụ đo.
- [x] Sau khi điều chỉnh công cụ, riêng vòng 7 đạt 50/50. Tính cả 5 lượt lỗi cũ, 350/355 đúng. Tra SKU có p95 2.533 ms, vượt mục tiêu 1.000 ms. Trong phiên đã mở, 90 lượt SKU có p95 603 ms.
- [ ] Điều tra thời gian mở phiên, sau đó đo lại đủ bảy vòng liên tục trước khi chốt B04. Phối hợp Đức Huy, Châu giữ đề độc lập. R075 cần chứng từ. Báo nhóm phụ trách đặt hàng về lỗi đồng hồ trong AccountSessionIsolationTest xuất hiện ở lần chạy chung.

[Biên bản và hướng dẫn 8D](../chat/CHAT_8D.md) · [Kiểm thử hồi quy](../../api/tests/Feature/ChatAcceptanceTest.php)

## 8C · Kiểm tra Gemini thật qua web

- [x] Bật riêng ở máy phát triển. Cho phép kiểm tra công tắc chat, cấu hình khóa và mô hình bằng `rag:answer --json` mà không gửi câu hỏi. Giữ cấu hình mẫu của nhóm ở trạng thái tắt.
- [x] Xác minh 2 lượt qua Gemini với `hd-gravel` và `hd-road-gravel`. Dùng 2 lượt embedding và 2 lượt sinh. Kiểm tra tra cứu theo ngân sách, chiều cao và đơn hàng không tăng bộ đếm dù có cấp quyền.
- [x] Gửi lại cùng mã nhận đúng tin cũ. Đổi quyền trên mã cũ bị từ chối với HTTP 409. Tải lại lịch sử vẫn đọc được nguồn mà không gọi thêm.
- [ ] Kiểm định riêng với B04 và đo thời gian trên mẫu lớn hơn. Giữ R075 chờ chứng từ như mục 8B.6.

[Hướng dẫn và số liệu 8C](../chat/CHAT_8C.md) · [Kiểm tra cấu hình và lỗi dịch vụ](../../api/tests/Feature/GroundedAnswerTest.php)

## 8B.6 · Đối chiếu dữ liệu thiếu hoặc mâu thuẫn

- [x] Xử lý 12/13 câu đã ghi nhận. Tách cỡ ngoài khoảng, cỡ chưa có dữ liệu và bảng chưa duyệt. Thử hai khoảng giao nhau, số lẻ, hai người lái, sai đời và nguồn bị thu hồi.
- [x] Đối chiếu 264 trường hợp trên 22 bảng cỡ tại hai đầu mút của từng khoảng và lệch 0,5 cm. Đủ các cỡ giao nhau và không gợi ý cỡ ngoài bảng.
- [x] Đối chiếu mã hãng trong hồ sơ đúng mẫu, giữ kiểm tra chuỗi số riêng tư. Chỉ dùng hướng dẫn kỹ thuật đã duyệt cho câu hỏi chung.
- [x] Kiểm tra 192 câu trên MySQL thử. 133/134 câu khớp nguồn, 58/58 câu không có nguồn đích không hiện tài liệu hoặc thẻ xe. Chạy với cả hai lựa chọn đồng ý khi máy chủ tắt Gemini.
- [ ] Đức Huy và Khang kiểm tra tem, phiếu nhập, phuộc và bảng cỡ của SKU `TDA2-A-50`. Giữ R075 ở trạng thái thiếu nguồn tới khi có bằng chứng. Không dùng bộ phát triển này để công bố kết quả B04.

[Hướng dẫn 8B.6](../chat/CHAT_8B6.md) · [Ca kiểm thử bổ sung](../../api/tests/Feature/ChatEvidenceTest.php)

## 8B.5 · Tự chọn nguồn theo câu hỏi

- [x] Tách câu hỏi danh mục, tra cứu đơn của tài khoản, FAQ, hồ sơ sản phẩm và hướng dẫn công khai. Khách có thể xem tài liệu đã duyệt khi để trống ô Gemini.
- [x] Giữ quyền riêng từng lượt và kiểm lại nguồn khi đọc lịch sử. Thử gửi lại cùng mã, phản hồi đến muộn, nguồn bị thu hồi và Gemini trả 429 bằng mô phỏng.
- [x] Đối chiếu 192 câu qua dịch vụ chat trong MySQL thử. Trích đúng nguồn ở 121/134 câu có đáp án và không hiện thẻ hoặc tài liệu ở 58/58 câu không có nguồn đích. Không gửi dữ liệu đến Gemini thật trong lần thử này.
- [x] Rà 13 câu còn hỏi lại hoặc thiếu nguồn. Xem kết quả tại [8B.6](../chat/CHAT_8B6.md).

[Hướng dẫn 8B.5 và mã từng câu](../chat/CHAT_8B5.md) · [Kiểm thử chọn nguồn](../../api/tests/Feature/ChatRoutingTest.php) · [Kiểm tra độ bao phủ](../../api/tests/Feature/ChatSourceCoverageTest.php)

## 8B.4 · Cá nhân hóa và diễn đạt câu trả lời

- [x] Dựa vào mục đích, ngân sách, màu, chiều cao và đường đi của phiên để chọn thông tin cần nói. Tóm tắt đúng nhóm đang xem, giữ vị trí xe và hạn bộ nhớ.
- [x] Thử hai nút **Nói ngắn gọn** và **Giải thích kỹ hơn**. Kiểm tra lại đúng biến thể, giá, tồn và bảng cỡ. Giữ cảnh báo về xe minh họa, sở thích chưa đạt và nguồn thiếu.
- [x] Đã thử trên Chrome ở kích thước máy tính và điện thoại, cùng các ca đổi giá, hết hàng, thu hồi bảng cỡ và đổi người đi xe trong MySQL kiểm thử.
- [ ] Tiếp tục đối chiếu nguồn bảng cỡ Trek Domane AL 2 Gen 4 của R075. Bộ 31d công khai hiện đạt 99/100 câu truy hồi và 40/40 kịch bản tư vấn.

[Kịch bản thử 8B.4](../chat/CHAT_8B4.md) · [Kiểm thử hội thoại](../../api/tests/Feature/ConversationToneTest.php)

## 8B.3A đến 8B.3E · Tư vấn chọn xe nhiều lượt

- [x] 8B.3A và 8B.3B. Hỏi thêm thông tin còn thiếu, ghi nhận quãng đường, mặt đường, độ dốc, người mới tập, nhu cầu tiết kiệm và mang xe.
- [x] 8B.3C và 8B.3D. Giải thích lý do chọn xe, ghi rõ giới hạn dữ liệu và đề xuất thay đổi điều kiện có sự đồng ý của khách.
- [x] 8B.3E. Xếp lại đúng các SKU vừa xem, kiểm tra tồn, giá và bảng cỡ, giữ thứ tự gốc. Đã thử nút chọn xe trong React.
- [ ] Chưa đủ dữ liệu khối lượng xe hoàn chỉnh để xếp hạng theo trọng lượng. Vẫn giữ cảnh báo thiếu bảng cỡ đối với các cấu hình chưa xác minh.

[Kịch bản và giới hạn](../chat/CHAT_8B3.md) · [Bộ kiểm thử](../../api/tests/Feature/ConversationAdviceTest.php)

## 8B.1 và 8B.2 · Hiểu tiếng Việt và ghép điều kiện tư vấn

- [x] Chuẩn hóa tiếng Việt viết tắt và lỗi gõ thường gặp trên bản đọc cục bộ. Kiểm tra câu phủ định, đơn vị giá và chiều cao, mã SKU, nội dung lưu và gửi lại cùng tin.
- [x] Tách dáng xe khỏi mục đích sử dụng, giá mong muốn khỏi giá trần, màu ưu tiên khỏi màu loại trừ. Hỏi lại khi có mâu thuẫn hoặc chưa rõ ngân sách từng món. Kiểm tra chuyển nhóm sản phẩm, quay lại xe và đổi người đi.
- [x] Kiểm tra trên khung chat trang chủ và hiển thị tiêu chí ở React. Xem [kịch bản và cách chạy](../chat/CHAT_8B.md) cùng [kiểm thử phân tích tiếng Việt](../../api/tests/Feature/ShoppingVietnameseTest.php).

## 8A và 8A.1 · Trải nghiệm trò chuyện và độ tin cậy của dữ liệu

Nhánh `featurebe/thokhang-toiuuchatbot` · [Kịch bản thử, kết quả và cách triển khai](../chat/CHAT_8A.md) · [Kiểm thử API](../../api/tests/Feature/ChatExperienceTest.php)

- [x] Xử lý lời chào, giới thiệu trợ lý VELO7, phân biệt khách và người đăng nhập, trả lời cảm ơn và tạm biệt. Không gửi các câu này ra ngoài. Hỏi tiếp theo số thứ tự sau khi chào vẫn dùng đúng danh sách và hạn nhớ cũ.
- [x] Tìm mã đầy đủ trước, hỗ trợ tiền tố như `DH01-DEN-`, tách rõ từng cỡ còn hàng và hết hàng. Kiểm tra giá và tồn trực tiếp khi thêm xe, đổi giá, ẩn xe và tải lại lịch sử.
- [x] Đối chiếu 18 nháp. Đề nghị duyệt thêm 10 FAQ. Kho thử 147 nguồn đạt 99/100 câu truy hồi 31d, đủ R006, R014 và R017. Giữ lại R075 vì chưa có chứng cứ cho cỡ 50. Kiểm lại 31e đạt 60/60 và 32c đạt 32/32.
- [x] [8A.1 · Công bố và kiểm định trên máy phát triển](../chat/CHAT_8A1.md). Đã kiểm phiên bản và công bố đúng 10 FAQ qua API quản trị. Gemini Embedding 2 tạo 10 vector mới, 137 vector cũ giữ nguyên. Kho 147 nguồn đạt 99/100 truy hồi 31d. Tìm kiếm ngữ nghĩa đạt 32/32 và tìm kiếm kết hợp bộ H đạt 34/34. Đã mở rộng cách nhận diện câu hỏi đời thường và kiểm trích dẫn khi bật hoặc tắt tra cứu.
- [ ] Cùng Đức Huy kiểm tem hoặc phiếu nhập của `TDA2-A-50`, phiên bản phuộc Domane và tài liệu cỡ 49 của Diverge E5. Chưa tự đổi mã hay khẳng định cỡ phù hợp. Thực hiện B04 bằng câu hỏi độc lập. Phần nhận chat của nhân viên để sau.

## Mốc trước 8A · Kiểm tra sau merge ngày 31/12/2026

**Kiểm tra chung trên develop** · [FE 91af4a5](https://github.com/ThoKhang/CNM/commit/91af4a59e3d78cc9103d9beb3c3479f73478a52c) · [BE a6e655f](https://github.com/ThoKhang/CNM-be/commit/a6e655f085c46e37d5db46f7a15f3978d36444bd) · [Sáu mã việc BE](#pham-vi) · [Nhật ký](#bao-cao)

**Ước tính chung FE và BE · 53,1%**. Trong 16 yêu cầu có 7 mục đã có luồng chính, 3 mục một phần và 6 mục chưa tích hợp. Mỗi mục một phần tính 0,5 điểm. Đây là kết quả rà soát kỹ thuật, chưa thay thế nghiệm thu.

**Còn một phần** · K12-04, K12-05, K12-07. **Chưa tích hợp** · K12-11 và A13-01 đến A13-05.

### Đã hoàn thành và kiểm chứng

- [x] [BE #58](https://github.com/ThoKhang/CNM-be/pull/58) đã sửa 6 ca cũ trong `ChatBenchmarkTest`, `KnowledgeLanguageTest` và `KnowledgeReleaseTest`. Bộ Laravel chung đạt 1.129/1.129, tích hợp MySQL 4/4, Pint 417 tệp. Worker và scheduler đều chạy, hai hàng đợi trống khi kiểm.
- [x] Kho có 155 mã, 137 công khai hợp lệ, 18 nháp, 137/137 vector sẵn sàng. `31d` công khai đạt 96/100 truy hồi, 40/40 kịch bản và 55/55 lượt tư vấn. Xem trước cả nháp đạt 100/100. `31e` đạt 60/60, `32c` đạt 32/32.

### Lỗi và việc chưa hoàn thành

Bốn câu còn báo `nguon_chua_san_sang` khác với sáu lỗi đã sửa. `rag:audit` còn một cảnh báo khung Trek 50. [CatalogSearch](../../api/app/Services/Chat/CatalogSearch.php) tra đúng mã nên bỏ sót tiền tố. `RAG_CHAT_ENABLED` tắt khi kiểm. Chưa có API tiếp nhận chat của nhân viên và chưa nghiệm thu B04.

### Các bước xử lý

1. **BE-TK-2 và 3.** Rà R006 `faq-hoan-loi`, R017 `faq-thong-tin-the` với Quốc. Xác minh R014 `faq-chat-khach` qua luồng khách, tải lại và lịch sử phiên. Với R075 `co-trek-domane-al-2-gen-4`, cùng Đức Huy đối chiếu tem hoặc phiếu nhập của `TDA2-A-50`. Không đổi 50 thành 49 khi chưa có căn cứ.

2. Đối chiếu [phiếu duyệt](../chat/RAG_REVIEW_32C.md#L56) và [quy trình công bố](../chat/RAG_KNOWLEDGE_BASE.md). Chỉ duyệt từng phiên bản đủ nguồn, kiểm lại dấu nội dung, trạng thái công khai và vector sau khi cập nhật. `rag:index` chỉ tạo nháp trên máy mới. Chạy lại cả chế độ công khai lẫn xem trước, ghi lý do nếu vẫn cần giữ nháp.

3. Kiểm `DH01-DEN-` cạnh `DH01-DEN-M-275` còn hàng và `DH01-DEN-L-275` hết hàng. Ưu tiên khớp chính xác, nếu là tiền tố thì tìm giới hạn trong SKU công khai, trả các lựa chọn hoặc hỏi cỡ. Không tự chọn thay khách.

4. **BE-TK-4.** Bổ sung yêu cầu hỗ trợ, danh sách, tìm theo người dùng, lịch sử, nhận, trả lời và đóng phiên. Dùng [ChatSessionService](../../api/app/Services/Chat/ChatSessionService.php) để kiểm chủ và quyền. Khóa phiên khi nhận, chỉ một admin nhận thành công. Trước khi [ChatMessageService](../../api/app/Services/Chat/ChatMessageService.php) lưu câu bot, kiểm lại chế độ. Chặn gửi lặp, ghi khi đã đóng và đọc chéo.

5. **BE-TK-5 và 6.** Giữ riêng bộ 20 câu với Đức Huy và Châu, chốt cấu hình trước khi đo B04 theo [mục 8](../06-chatbot-rag.md#muc-8). Đo Hit@4, căn cứ, quyền, thẻ xe, p95, dự phòng và chi phí. Tách số đo cục bộ, mô phỏng và Gemini. Ghi chưa đo nếu chưa chạy dịch vụ thật.

Trên máy có kho dữ liệu, chạy các lệnh chỉ đọc sau từ `CNM-be`.

```powershell
docker compose exec -T api php artisan rag:audit --json
docker compose exec -T api php artisan rag:embeddings --json
docker compose exec -T api php artisan chat:benchmark --suite=31d --json
docker compose exec -T api php artisan chat:benchmark --suite=31d --preview --json
docker compose exec -T api php artisan chat:benchmark --suite=31e --json
docker compose exec -T api php artisan chat:benchmark --suite=32c --json
```

### Kiểm tra lại và báo cáo

Kiểm hồi quy 6 ca đã sửa. Bổ sung ca tranh nhận giữa hai admin, khách khác chủ, bot trả muộn, gửi lại cùng mã và đóng phiên. Ghi mã nguồn còn chờ cùng nguyên nhân, không hạ điều kiện duyệt để đạt điểm.

Tại `CNM-be`, chạy nhóm kiểm thử trên MySQL tạm riêng. Lệnh `down` cuối chỉ dọn môi trường thử này.

```powershell
docker compose -p velo7tkcheck -f compose.cart-test.yaml run --rm --build -T api php artisan test --filter="ChatBenchmarkTest|KnowledgeLanguageTest|KnowledgeReleaseTest|ShoppingCatalogColorTest|ChatSessionTest"
docker compose -p velo7tkcheck -f compose.cart-test.yaml down
```

Ghi thêm vào [nhật ký](#bao-cao) mã việc, PR hoặc SHA hai repo, dữ liệu thử, kết quả mong đợi và thực tế, minh chứng đã che thông tin riêng và phần còn vướng. Chỉ tự xác nhận các ca đã chạy.

---

<a id="ket-qua-58"></a>

## Lịch sử sửa 6 ca RAG trước khi ghép PR #58 · 31/12/2026

> Các số liệu và ô việc dưới đây thuộc lần kiểm tra trước. Dùng [kết quả sau khi ghép PR #38](#hien-tai) để xác định việc cần làm tiếp.

Đã tái hiện 6 lỗi ban đầu. Sau sửa, 31 bài thuộc ChatBenchmarkTest, KnowledgeLanguageTest, KnowledgeReleaseTest và [ShoppingCatalogColorTest](../../api/tests/Feature/ShoppingCatalogColorTest.php) đều đạt. [Cách chọn bộ đề và kết quả đối chứng](../chat/CHAT_BENCHMARK.md) ghi rõ phạm vi đo.

Toàn bộ backend trên MySQL thử mới đạt 1.096/1.096 bài, 21.943 phép kiểm tra. Kiểm thử tích hợp đạt 4/4 và Pint đạt 412 tệp. Trên DB thử đã nạp nhiều lần, [hai ca đồng thời của kho](../../api/tests/Feature/AdminInventoryConcurrencyTest.php#L43) trượt khi ID biến thể dài khiến `SHOW PROCESSLIST` cắt mất phần cuối `FOR UPDATE`. Bản sao thử dùng `SHOW FULL PROCESSLIST` đạt 2/2. Nhánh này giữ nguyên mã kho.

- [x] Giữ bộ `31d-v1` của danh mục cũ. Đối chiếu lại 17 kịch bản theo SKU, màu, tồn và giá sau #49. Giữ đủ 100 câu truy hồi và 55 lượt tư vấn.
- [x] Kiểm màu có dấu và không dấu, phân biệt ngừng bán với hết hàng, giữ ngân sách khi đổi màu và giữ cỡ khi hỏi xen phụ kiện. Trên máy phát triển, `31d --preview` đạt 100/100 và 55/55 lượt.
- [ ] Kiểm tra R006, R014, R017 và R075 với người duyệt. Khi chỉ dùng 137 nguồn công khai, `31d` còn 96/100 truy hồi và đã đạt 40/40 tư vấn. Chưa công bố thêm nguồn. Tiếp tục các mục tra tiền tố SKU, B04 và A13 bên dưới.

<a id="kiem-tra-3012"></a>

## Mốc đối chiếu trước khi sửa · 30/12/2026

**Bản đã kiểm tra** · [FE 77d0f7e](https://github.com/ThoKhang/CNM/commit/77d0f7e91b0fcb96ca27398dfc5bda34e287bf02) · [BE 4dd5d5a](https://github.com/ThoKhang/CNM-be/commit/4dd5d5ab4edd21fd49f76081e5abbb1ff9d9d828) · [Phạm vi](#pham-vi) · [Ghi kết quả](#bao-cao)

**Kết quả đã ghi nhận** · [BE #45](https://github.com/ThoKhang/CNM-be/pull/45) và [BE #50](https://github.com/ThoKhang/CNM-be/pull/50) đã ghép kho tri thức, truy hồi và hội thoại. Laravel đạt 1.085/1.091 bài Unit và Feature, nhóm tích hợp đạt 4/4 với mô hình giả lập. Sáu ca còn lỗi ở ba lớp dưới đây.

**Tiến độ chung của Trần Văn Thọ Khang ở hai repo** · 7/16 mục có luồng chính, 3 mục làm một phần, 6 mục thiếu tích hợp. Ước tính **53,1%** khi mỗi mục một phần tính 0,5 điểm. Đây là số liệu rà soát kỹ thuật, chưa có xác nhận nghiệm thu.

- Đang làm hoặc còn phải kiểm chứng · K12-04 → K12-05, K12-07.
- Chưa có luồng thực tế đầy đủ · K12-11, A13-01 → A13-05.

### 1. Ưu tiên sáu bài trượt trên danh mục mới · K12-04, K12-05

| Ca cần tái hiện trên MySQL thử | Quan sát ngày 30/12 | Kiểm tra đầu tiên |
| --- | --- | --- |
| [ChatBenchmarkTest ở bản cũ](https://github.com/ThoKhang/CNM-be/blob/4dd5d5ab4edd21fd49f76081e5abbb1ff9d9d828/api/tests/Feature/ChatBenchmarkTest.php#L141) dòng 141, 202, 214 | Đạt 34/55 lượt. Ca đảo thứ tự sai cả `che_do` và `sku`. Ca bộ nhớ đạt 1/3. | Xem lượt sai đầu tiên, bộ lọc, SKU hợp lệ và thứ tự trước khi đánh giá lượt hỏi tiếp. |
| [KnowledgeLanguageTest](../../api/tests/Feature/KnowledgeLanguageTest.php#L72) dòng 72 | Lệch các ca S003, S004, S005, S008 và một số ca khác. | So điều kiện trong đề với màu, cờ bán và tồn của từng SKU mới. |
| [KnowledgeReleaseTest](../../api/tests/Feature/KnowledgeReleaseTest.php#L234) dòng 234, 292 | Trước duyệt bảng cỡ đạt 21 thay vì 36. Sau công bố đạt 23/40. | Tách sai do danh mục khỏi sai do trạng thái công bố và bảng cỡ. |

- [ ] **Đối chứng** · Giữ code hiện tại, chỉ thay [catalog.php](../../api/database/seeders/data/catalog.php) trong container thử bằng bản `043c962` từng cho 8/8 và 18/18 ca đạt. Với danh mục mới, riêng ChatBenchmarkTest còn trượt 3/8. Lưu từng bộ dữ liệu và kết quả riêng. Không phục hồi danh mục cũ lên máy chung.
- [ ] Cùng Đức Huy duyệt từng ca trong [31d.json](../../api/resources/evaluation/31d.json). Ví dụ S003 chờ xe đen `GES3-A-M`, nay xe xanh đậm. Giữ ca hỏi đen để kiểm không khớp, thêm ca xanh đậm đúng 8.490.000 ₫. Ghi đáp án dựa trên dữ liệu trước khi chạy bot. Giữ bản đề cũ để đối chứng, gắn phiên bản mới tại [BenchmarkSet](../../api/app/Services/Chat/Evaluation/BenchmarkSet.php) và kiểm [AdviceBenchmark](../../api/app/Services/Chat/Evaluation/AdviceBenchmark.php). Không hạ ngưỡng hoặc lấy đầu ra bot làm đáp án.
- [ ] Với ca vẫn sai khi đáp án hợp lệ, lần lượt kiểm [CatalogSearch](../../api/app/Services/Chat/CatalogSearch.php), [CatalogAdvisor](../../api/app/Services/Chat/CatalogAdvisor.php) và bộ nhớ. Tái hiện `DH01-DEN-`, mã đầy đủ khung M còn hàng và L hết hàng. Cùng Huỳnh thống nhất tra tiền tố và hỏi lại khi có nhiều mã. Giữ phân biệt tra tồn với đề nghị mua.

### 2. Đóng các vấn đề của kho tri thức · K12-07, B04

- [ ] Trên máy phát triển đã đo `rag:audit --json` báo `san_sang=false`, 155 nguồn gồm 137 công khai hợp lệ, 18 nháp, 137 bản ghi embedding. So phiên bản, mã nguồn, nội dung và vector trước khi lập chỉ mục lại. `rag.chat_enabled` đang tắt lúc kiểm. Chưa có kết quả Gemini trực tiếp.
- [ ] Chạy `php artisan chat:benchmark --suite=31d --json` trong container API có dữ liệu. Máy cũ đạt 96/100, Hit@4 76/80, tư vấn 40/40 và 55/55 lượt. Tra R006 `faq-hoan-loi`, R014 `faq-chat-khach`, R017 `faq-thong-tin-the` và R075 `co-trek-domane-al-2-gen-4`. Kiểm nội dung, phiên bản, phạm vi công khai và thứ hạng. Không suy diễn cỡ khung 50 khi thiếu tài liệu hãng. Chỉ công bố sau duyệt.
- [ ] Chạy lại `31d`, `31e` và `32c` trên cùng bộ dữ liệu. Mốc cũ của hai bộ sau là 60/60 và 32/32. Đánh giá tiếp bằng bộ độc lập theo [mục 8](../06-chatbot-rag.md#muc-8), ghi Hit@4, tỷ lệ có căn cứ, dự phòng, quyền, thẻ và p95. Đo riêng tra SKU và tư vấn tổng hợp, ghi rõ lần nào dùng mô phỏng.

### 3. Chuyển nhân viên và vận hành · K12-11, A13, B03

- [ ] Bổ sung API yêu cầu hỗ trợ, liệt kê, tìm theo người dùng, đọc lịch sử, nhận phiên, trả lời và đóng trong [routes](../../api/routes/api.php). Dùng [ChatSessionService](../../api/app/Services/Chat/ChatSessionService.php) kiểm chủ phiên và quyền nhân viên. Khóa bản ghi khi nhận để chỉ một admin thắng. Kiểm lại trạng thái trước khi [ChatMessageService](../../api/app/Services/Chat/ChatMessageService.php) lưu phản hồi bot đang chạy. Chặn ghi phiên đã đóng, gửi lặp và đọc chéo tài khoản.
- [ ] Cùng Minh Huy kiểm dựng MySQL trống và bổ sung tiến trình xử lý hàng đợi trong [Compose](../../compose.yaml) và [cấu hình development](../../compose.dev.yaml). Kiểm cấu hình cùng DB, hàng đợi và máy gửi thử. Theo dõi một job đến khi có kết quả và thử khởi động lại worker. Scheduler hiện có chỉ chạy lệnh theo lịch.

### Kiểm tra và bàn giao BE-TK

Chạy trong `CNM-be` với Docker. [Cấu hình kiểm thử](../../compose.cart-test.yaml) dùng MySQL tạm riêng. Lưu kết quả trước khi dừng môi trường thử.

```powershell
docker compose -p kiemtk3012 -f compose.cart-test.yaml run --rm --build api php artisan test --filter='ChatBenchmarkTest|KnowledgeLanguageTest|KnowledgeReleaseTest|ShoppingCatalogColorTest|ChatSessionTest'
docker compose -p kiemtk3012 -f compose.cart-test.yaml down
```

Khi nhóm ca trên đạt, thay phần `php artisan test --filter=…` của lệnh đầu bằng `php artisan test` rồi `php artisan test tests/Integration` trong hai lượt riêng. Lưu SHA, bộ seed, phiên bản đề, từng mã còn sai và kết quả đầy đủ. Theo B01 và B06, chốt đầu mối nộp và cùng Châu thử dựng trên máy thứ hai.

Ghi thêm một dòng vào [nhật ký](#bao-cao) với mã yêu cầu, PR hoặc SHA hai repo, ca đạt và ca còn lỗi. Che dữ liệu cá nhân, khóa và thông tin phiên. Theo B05, nếu có thêm thư viện hoặc tài sản, ghi nguồn và cập nhật hướng dẫn cài đặt trong PR.

---

> **Lịch sử trước lần kiểm tra này** · Các ghi chú dưới đây phản ánh phiên bản tại thời điểm ghi. Dùng [kết quả mới nhất](#hien-tai) để xác định thứ tự xử lý.


## 7A.1 · Tư vấn khi thiếu cỡ hoặc vượt ngân sách · 30/12/2026

- Bản cục bộ dựa trên BE `9ec15bc` và FE `bc951fc`. Đã tách thẻ xe cần thử khỏi kết quả có bảng cỡ. Hỗ trợ hỏi tiếp theo vị trí, xem giá chênh lệch theo yêu cầu, giữ hoặc đổi mức tối đa. [Cách thử](../chat/SHOPPING_ADVICE.md#7a1--kiểm-tra-ngân-sách-và-phương-án-thay-thế).
- Lần kiểm tra đầu phát hiện xe có bảng cỡ vừa bị thu hồi vẫn được dùng để hỏi tiếp khi quay lại từ phụ kiện. Đã chặn trường hợp này và thêm [kiểm thử](../../api/tests/Feature/ConversationBudgetTest.php). Sau khi sửa, 186/186 bài liên quan đạt với 7.678 kiểm tra trên MySQL riêng. Pint đạt trên 10 tệp PHP.
- Dữ liệu chiều cao giữ nguyên. Chưa có căn cứ để kết luận Đi Học 01 và City S1 Classic vừa người cao 175 cm. Luồng này chạy nội bộ, không gọi Gemini.

## Sau 7A · Hỏi tiếp khi xe thiếu bảng cỡ · 30/12/2026

- [Đã sửa trên nhánh BE](../chat/SHOPPING_ADVICE.md#hỏi-tiếp-về-chiều-cao-và-màu-xe-khi-thiếu-bảng-cỡ) · Giữ chiều cao và giới hạn giá. Dùng màu thật của SKU để hỏi tiếp về sở thích. Chỉ xác nhận cỡ khi có nguồn phù hợp. Lịch sử hiển thị giá và tồn hiện tại trên thẻ, bỏ mô tả cũ khi biến thể đã đổi.
- [Kiểm thử](../../api/tests/Feature/ConversationSizeGuidanceTest.php) · Nhóm bài liên quan đạt 175/175 với 7.278 kiểm tra, gồm ba ca mới. Đã thử Chrome qua năm lượt, tải lại sau lượt thứ ba, chọn màu đen rồi tăng mức tối đa lên 9 triệu. Dùng MySQL thử tách riêng, không gọi Gemini.
- **Giới hạn** · Đi Học 01 và City S1 Classic là mẫu minh họa. Chưa có bảng cỡ được duyệt cho hai xe này. Chưa kiểm định khả năng đánh giá kiểu dáng từ ảnh.

## Giai đoạn 6F · Kiểm định hội thoại · 30/12/2026

- **Đã sửa** · Khi đổi người lái kèm hỏi bảo hành hoặc yêu cầu xóa kèm thao tác tài khoản, bỏ cả bộ lọc đang dùng và nhóm tạm. Chặn ghi nội dung SQL vào nhật ký lỗi phiên chat. Áp dụng `no-store` cho lỗi cả khi từ chối sớm. Giữ mã truy vết của 403 và thời gian chờ của 429.
- **Đã kiểm tra** · Một phiên 40 lượt, 80 tin trên 7 trang. Kiểm tra lại giá và thứ tự, thu hồi nguồn, hai phiên dùng chung UUID, hết hạn ngay lúc chờ phản hồi, lỗi HTTP 504 mô phỏng và hoàn tác khi ghi tin thất bại. Bảy ca mới đạt 7/7 với 477 kiểm tra. Laravel 1.016/1.016 với 20.671 kiểm tra. Tích hợp 4/4 với 671 kiểm tra. Pint đạt 389 tệp.
- **Thời gian phản hồi** · [Hai lần đo HTTP và lệnh tái hiện](../chat/KIEM_DINH_HOI_THOAI_6F.md) đều đạt 50/50 lượt. Lần hai có p95 tra cứu 328,48 ms và tư vấn 372,72 ms, gồm gửi tin và đọc lại phiên. Đây là phép đo cục bộ, chưa gồm giao diện hoặc Gemini thật.
- **Còn lại** · 31d đạt 96/100, còn thiếu nguồn cho R006, R014, R017, R075. Tư vấn 40/40 kịch bản và 55/55 lượt. 31e đạt 60/60, 32c đạt 32/32, bộ T cục bộ đạt 24/24. Đối chiếu các nguồn còn thiếu với người phụ trách trước khi duyệt. Tiếp theo ghép 6 API vào React, xử lý đổi người và xung đột phiên, kiểm định B04 độc lập, đo toàn luồng và bổ sung tiếp quản cho nhân viên.

## Giai đoạn 6E · Truy hồi theo ngữ cảnh · 30/12/2026

- **Đã làm** · [Hướng dẫn và cách chạy thử](../chat/TRUY_HOI_THEO_NGU_CANH_6E.md). Hiểu câu hỏi thiếu tên xe, tiếp tục cùng yêu cầu với mẫu khác, so sánh tối đa hai mẫu và ba thông số mỗi mẫu, đối chiếu mục đích, tra bảng cỡ và bài hướng dẫn đúng dòng. Câu hỏi dựa trên bộ nhớ được xử lý cục bộ. Câu độc lập giữ cách xác nhận công khai từng lượt.
- **Đã sửa khi thử** · Tách liên từ trong “so sánh khung và lốp xe thứ hai với xe đầu tiên”. Phân biệt “còn xe đầu tiên thì sao?” với câu chọn thẻ. Sửa nhận diện “còn đầu bơm”, “còn độ sáng” và số đo viết thành chữ khi chờ chiều cao. Hỏi giả định về đường mòn không làm mất mục đích đi học.
- **Đã kiểm chứng** · [20 ca hội thoại 6E](../../api/tests/Feature/ConversationKnowledgeTest.php) và [một ca kiểm tra quyền gửi dữ liệu](../../api/tests/Feature/GroundedAnswerTest.php) đạt 21/21 với 674 kiểm tra. Chạy chín lượt HTTP vãng lai qua cookie và XSRF, đã dọn phiên thử. Thử sáu phiên trên máy phát triển đạt 66/66 lượt đúng chế độ và mã nguồn. Phân vị 95 trong hàm lưu lượt là 59,92 ms, chưa tính mạng hoặc Gemini thật.
- **Đối chiếu kho** · Kiểm 198 giá trị thuộc 27 nhóm thông số trên tập 35 hồ sơ sản phẩm công bố. Tất cả khớp dữ liệu trong kho. Đây là đối chiếu nội bộ. Khi thay đổi đời xe hoặc thị trường vẫn cần kiểm chứng lại bằng tài liệu hãng.
- **Hồi quy** · Laravel 1.009/1.009 ca với 20.194 kiểm tra. Tích hợp 4/4 ca, 671 kiểm tra. Pint đạt 386 tệp. Tư vấn 31d đạt 40/40 kịch bản, 55/55 lượt, trong đó 10/10 kịch bản nhiều lượt. Truy hồi công khai 31d đạt 96/100, 31e đạt 60/60, 32c đạt 32/32. Câu trả lời cục bộ đạt 24/24. Kiểm thử Gemini dùng phản hồi HTTP mô phỏng.
- **Phần còn lại** · Chưa có đủ nguồn công bố cho R006, R014, R017 và R075 của 31d. Đối chiếu bằng chứng và phạm vi duyệt nêu ở mục 6D bên dưới trước khi phát hành. Cần đo toàn luồng, kiểm tra riêng tư, đánh giá độc lập B04 và ghép React. Các cách diễn đạt ngoài phạm vi đã nhận diện vẫn có thể phải hỏi lại.

## Giai đoạn 6D · Chuyển chủ đề trong cùng phiên · 30/12/2026

- **Đã làm** · [Quy tắc và hướng dẫn thử 6D](../chat/CHUYEN_CHU_DE_6D.md). Lưu tạm tối đa một nhóm mua sắm, có hạn riêng. Tìm lại theo giá, tồn, điều kiện bán và bảng cỡ hiện hành. Tách câu đổi mẫu khỏi đổi người lái. Đổi người hoặc bắt đầu lại bỏ cả hai bộ lọc và tham chiếu cũ.
- **Đã sửa khi kiểm tra** · Giữ màu khi đổi sang bơm theo S034. Không lấy giá phụ kiện cho câu “xe thứ hai”. Không tra bảng cỡ xe cho phụ kiện. Nếu khách mua chiếc thứ hai cho người khác, bỏ nhu cầu cũ và yêu cầu xác nhận lại. Giữ nguyên điều kiện mua với tin chứa email hoặc OTP.
- **Đã kiểm chứng** · [20 ca 6D](../../api/tests/Feature/ConversationTopicTest.php) với 583 kiểm tra. Thêm 12/12 kịch bản chuyển nhóm với 84 lượt trong giao dịch đã hoàn tác. Chín lượt HTTP vãng lai qua cookie và XSRF trên máy phát triển, đã dọn phiên thử. Khi đổi mẫu dưới 16 triệu, kết quả loại mẫu đang chọn. Sau khi xem mũ và quay lại, bot tìm lại đúng nhóm xe địa hình và giá trần. Đổi người đi xe bỏ khả năng khôi phục nhóm phụ kiện cũ.
- **Kết quả** · Laravel đạt 988/988 ca với 19.520 kiểm tra. Bộ tích hợp riêng đạt 4/4 ca với 671 kiểm tra. Pint đạt 382 tệp. Không gọi Gemini thật. Tư vấn 31d đạt 40/40 kịch bản, 55/55 lượt và 10/10 kịch bản nhiều lượt. Truy hồi công khai 31d đạt 96/100, 31e đạt 60/60, 32c đạt 32/32. Kiểm tra câu trả lời cục bộ đạt 24/24.
- **Còn thiếu** · 31d vẫn báo `nguon_chua_san_sang` cho R006 (`faq-hoan-loi`), R014 (`faq-chat-khach`), R017 (`faq-thong-tin-the`) và R075 (`co-trek-domane-al-2-gen-4`). Cần rà đúng bằng chứng, phiên bản và quyền công bố trước khi duyệt rồi chạy lại `chat:benchmark --suite=31d`. Giữ kết quả thiếu nguồn nếu chưa thể xác minh. Chưa đo B04 độc lập, chưa ghép React và chưa chuyển bộ nhớ nhiều lượt sang truy hồi RAG.

## Giai đoạn 6C · Hỏi tiếp về xe đã gợi ý · 30/12/2026

- **Đã làm** · [Xác định vị trí và đại từ](../chat/THAM_CHIEU_SAN_PHAM_6C.md), giữ thứ tự gốc khi thẻ bị ẩn, hỏi lại khi chưa biết khách chỉ xe nào. Tra giá, tồn, 3D, màu và cỡ. Đối chiếu thông số và bảng cỡ theo đúng mẫu. So sánh hai xe theo thứ tự khách hỏi. Dùng lại các cột ở 6A.
- **Đã sửa trong lúc thử** · Phân biệt “xe từ 6 triệu”, “xe đô thị” và số thứ tự. Không dùng màu của một SKU để khẳng định còn hàng ở cỡ khác. Sau khi so sánh hai mẫu, yêu cầu chọn lại xe khi khách hỏi “nó giá bao nhiêu?”. Nếu thu hồi một trong hai nguồn, ẩn cả phép so sánh kỹ thuật khi đọc lại.
- **Đã kiểm chứng** · [20 ca 6C](../../api/tests/Feature/ProductFollowupTest.php), trong đó có 110 tổ hợp câu chỉ vị trí và đại từ. Qua API thực tế với cookie và XSRF, kiểm 9 lượt, 18 tin, đúng SKU ở vị trí 2, đúng nguồn phanh và bảng cỡ của Trek. Đã dọn phiên thử. Không gọi Gemini thật trong đợt này.
- **Kết quả bản cuối** · Laravel đạt 968/968 ca với 18.937 kiểm tra. Bộ tích hợp riêng đạt 4/4 ca với 671 kiểm tra. Pint đạt 380 tệp. Bộ tập trung vào 6C, xếp hạng và bộ nhớ đạt 49/49 ca.
- **Phần còn lại** · Đổi chủ đề 6D, ghép ngữ cảnh nhiều lượt vào truy hồi, ghép giao diện React và đo độc lập trên B04. Phạm vi hiện tại xử lý các cách nói đã nhận diện. Còn 4 câu 31d chưa đủ nguồn như lần trước.

## Giai đoạn 6A và 6B · Bộ nhớ và nhu cầu mua xe · 30/12/2026

- **Đã làm** · [Bộ nhớ theo phiên](../chat/BO_NHO_HOI_THOAI_6AB.md) dùng lại bộ lọc và tin bot. Thêm ba cột vào `phien_chat`, giới hạn nhớ mặc định 30 phút, dọn mỗi 5 phút. Có API xóa ngữ cảnh và giữ lịch sử. Kiểm quyền chủ phiên, gửi lặp UUID, phiên bản bộ lọc và phiên bản ngữ cảnh.
- **Đã kiểm tra** · Dùng cookie và XSRF qua HTTP với 4 lượt trên backend phát triển. Khi nâng trần lên 12 triệu, bot giữ mức sàn 6 triệu, đi học, cao 172 cm và sở thích màu đen. Xóa bộ nhớ vẫn đọc được 8 tin. Xóa lần nữa với phiên bản cũ nhận 409. Đã dọn các phiên thử riêng. Kiểm tra migration xuống và lên trên MySQL thử với 2 bộ lọc cũ, giữ thời gian cập nhật.
- **Đã sửa khi kiểm thử** · Câu “tăng 2tr” từng bị hiểu thành ngân sách mới. Bot hiện hỏi lại tổng tiền. Tách cân nặng trước khi đọc thay đổi ngân sách để “nặng 58 kg” vẫn dùng được cùng chiều cao. Hỗ trợ đổi mục đích, thêm nhu cầu, gỡ tiêu chí và chuyển người lái.
- **Kiểm thử tự động** · [16 ca bộ nhớ](../../api/tests/Feature/ConversationMemoryTest.php) gồm 120 tổ hợp sửa điều kiện. [Hai tiến trình MySQL](../../api/tests/Integration/ConversationMemoryConcurrencyTest.php) kiểm tra hai tab cùng phiên bản và hai lần gửi cùng UUID. [Câu trả lời đang chờ](../../api/tests/Feature/GroundedAnswerTest.php) bị loại khi chủ phiên xóa ngữ cảnh. Không gọi Gemini thật trong đợt 6A và 6B.
- **Kết quả bản cuối** · Laravel đạt 948/948 ca với 18.223 kiểm tra. Bộ tích hợp chạy riêng đạt 4/4 ca với 671 kiểm tra. Pint đạt 376 tệp. Kiểm tra qua HTTP tại máy đạt 200 ở đường dẫn sức khỏe. Trong bộ 31d, 95% lượt tư vấn cục bộ hoàn tất trong khoảng 77,3 ms hoặc nhanh hơn. Số đo này không gồm trình duyệt hoặc thời gian gọi Gemini.
- **Theo dõi sau 6A và 6B** · Đã bổ sung câu chỉ vị trí và đại từ ở [6C](../chat/THAM_CHIEU_SAN_PHAM_6C.md). Còn kiểm định độc lập B04, giao diện React và chuyển nhân viên. Truy hồi 31d còn 4 câu thiếu nguồn R006, R014, R017, R075. Lịch sử tin gốc vẫn có thể chứa thông tin người dùng sau khi xóa bộ nhớ.

## Giai đoạn 5 · Sinh câu trả lời có nguồn · 30/12/2026

- **Đã làm** · [Dịch vụ trả lời](../../api/app/Services/Rag/GroundedAnswer.php) ghép tìm kiếm kết hợp, Gemini 3.1 Flash-Lite và kiểm tra từng câu. Số đo được xử lý tại máy. Thông số và bảng cỡ giữ đúng phiên bản. Nguồn hết hiệu lực bị ẩn khi đọc lại. Thêm CLI, API thử quản trị và tùy chọn từng tin cho phiên khách. Dùng bộ đếm riêng trong bảng hạn mức hiện có.
- **Lỗi đã sửa** · Cách đọc “một mét bảy mốt”, chọn nhầm bài xóa giỏ khi hỏi giữ hàng, mất điều kiện so sánh, thiếu bài rửa xe và nhầm cỡ bánh với khung. Đã kiểm tra gửi lại UUID, thu hồi lúc chờ, tin xen vào, mất kết nối và HTTP 429.
- **Kiểm chứng** · [Cục bộ](../chat/answers-local-5.json), [lần có Gemini](../chat/answers-live-5.json) và [đo lại](../chat/answers-recheck-5.json) đều đạt 24/24 câu T. Mỗi lần trực tuyến có 4 câu do Gemini soạn, 12 câu do máy chủ dựng, 2 câu hỏi lại và 6 câu thiếu căn cứ. P95 lần cuối 2.058,31 ms ở dịch vụ. Không suy rộng từ bộ đã biết sang câu hỏi bất kỳ.
- **Còn thiếu** · Bộ 31d còn R006, R014, R017, R075 chưa đủ nguồn. Chưa có B04 độc lập, bộ nhớ ngữ cảnh Gemini, giao diện xác nhận từng lượt hoặc chuyển nhân viên thật. Đọc [hướng dẫn và giới hạn](../chat/SINH_CAU_TRA_LOI_5.md) trước khi bật luồng khách.

## 4E.1 · Độ ổn định khi truy hồi · 30/12/2026

[Báo cáo và cách chạy](../chat/ON_DINH_4E1.md) · [T lần đầu](../chat/holdout-4e1.json) · [T sau sửa](../chat/recheck-4e1.json) · [H](../chat/full-h-4e1.json) · [A](../chat/full-a-4e1.json) · [Tải MySQL](../chat/load-4e1.json)

- **Đã làm** · Tính hạn mức từ nửa đêm theo giờ Thái Bình Dương. Giữ giới hạn phút và thời gian chờ qua ngày. Thay tên biến bằng `RAG_EMBED_RPD`. Bảo toàn bộ đếm khi đổi cấu hình. Chờ embedding tối đa 1.800 ms. Bổ sung mã lỗi timeout và kiểm lại thời gian sau khi lấy khóa.
- **Lỗi phát hiện và đã sửa** · T009 ban đầu lấy dư trường vật liệu xe cho câu hỏi phuộc. Sau khi xử lý từ nối còn lại khi tách tên xe, hệ thống chỉ lấy trường phuộc. Giữ nguyên đề và dữ liệu ban đầu. Tất cả 70 câu ở ba bộ cuối đều đạt. P95 là 1.521 ms trên 57 truy vấn cần Gemini.
- **Khi mất kết nối** · Đã thử dự phòng trên MySQL riêng với 6 tiến trình cùng gửi HTTP mô phỏng. Khi chỉ còn 3 lượt thì chỉ 3 yêu cầu ra mạng mô phỏng. Đợt 6 lỗi 429 và 503 cùng lúc giữ thời gian chờ 120 giây. Đo riêng 40 lượt Laravel và MySQL cục bộ trên 137 đoạn, không tính thời gian dịch vụ ngoài.
- **Còn lại** · Bộ T do người triển khai soạn. Giữ B04 cho người khác chấm độc lập. Đo tải thực của dịch vụ ngoài và cả luồng chat khi ghép bước sinh. Bốn câu 31d vẫn chờ duyệt nguồn. Không suy diễn giá hoặc tồn từ văn bản.

## Kiểm định 4E · 30/12/2026

[Báo cáo, từng câu và lệnh chạy](../chat/KIEM_DINH_4E.md) · [Kết quả bộ A](../chat/audit-4e.json) · [Đối chiếu bộ H](../chat/replay-4e.json) · [Đo trực tiếp đủ bộ H](../chat/verified-4e.json)

- **Đã sửa** · Chặn nhầm hãng và thị trường đã phát hiện, đối chiếu từng nhãn cỡ với chiều cao, phân biệt hai cỡ với hai mẫu xe. Không dùng mô tả chung để xác nhận GPS hoặc tình trạng còn hàng.
- **Đã kiểm tra** · Bộ A chọn đúng 6 nguồn và đúng các trường, dừng 5 câu, hỏi lại 1 câu. Đã dùng 8 lượt Gemini, trung vị 945 ms và P95 1.195 ms cho các lượt này. Đối chiếu riêng bộ H bằng thứ hạng ngữ nghĩa đã lưu cho thấy 20/20 nguồn đúng ở hạng 1. H021–H028 đã được đo lại trực tiếp và cả 8 đều dừng đúng.
- **Sửa khi kiểm định trọn bộ** · H012 và H014 từng chọn đúng mẫu nhưng lấy dư trường chất liệu chung. Đã sửa bộ phân tích và bổ sung tiêu chí chấm đúng trường lẫn hành động. Kết quả cuối chọn đúng 20/20, dừng 12/12 và hỏi lại 2/2. Xem [dữ liệu sau sửa](../chat/verified-4e.json).
- **Ghi nhận trước 4E.1** · Hai lần chạy với thời gian chờ embedding 900 ms gián đoạn ở H005 và H008, mỗi lần chờ 30 giây. Lượt cuối hoàn tất ở 1.800 ms. Đo tỷ lệ lỗi ở cả hai cấu hình trên cùng điều kiện tải, thử câu độc lập và xác nhận cách xử lý dự phòng trước khi ghép vào chat khách. Xem [hướng dẫn chạy lại](../chat/KIEM_DINH_4E.md).

## 4E · Hybrid Search · 30/12/2026

[Hướng dẫn thử, kiến trúc và 34 câu](../chat/HYBRID_SEARCH_4E.md) · [Lần đầu](../chat/benchmark-4e.json) · [Đo lại sau sửa](../chat/recheck-4e.json)

- **Đã làm** · Tính FULLTEXT và cosine trên cùng phạm vi nguồn, gộp bằng RRF, kiểm phiếu theo lô và đọc lại trước khi cấp trích dẫn. Có API quản trị dùng chung hạn mức với 4D, lệnh xem trước, thử một câu và đo theo nhóm mã. Mỗi câu dùng tối đa một lượt Gemini.
- **Lỗi khi chạy thử** · H008 nhầm ngữ cảnh giỏ hàng với phiếu báo giá, nguồn đúng ở hạng 2 bị dừng. Đã chuẩn hóa cụm thông báo giá trong giỏ, cải thiện khớp cụm trong tiêu đề và giữ nguyên ngưỡng bằng chứng. Kiểm tra lại H004, H008, H012, H024 đều đạt. H024 phải dừng vì sai năm mẫu.
- **Tự kiểm** · Từ `CNM-be`, chạy `docker compose exec -T api php artisan rag:hybrid-evaluate` để xem trước. Khi có đủ ngân sách, thêm `--live` để đo cả bộ. So `summary`, `retrieval`, `hybrid_ms` và dấu kho với kết quả cũ. Tách số đo toàn bộ và đo lại theo mã.
- **Cần làm tiếp** · Nhờ thành viên khác soạn câu độc lập, kiểm câu nhiều mẫu, khả năng từ chối, độ trễ dưới tải và so với 4D trên cùng câu. 31d vẫn chờ R006, R014, R017, R075. Chưa có phản hồi sinh tự động từ 4E trên web.

## 4D · Semantic Search · 30/12/2026

[Hướng dẫn thử và đối chiếu từng câu](../chat/SEMANTIC_SEARCH_4D.md) · [Kết quả gốc](../chat/benchmark-4d.json) · [Kiểm thử](../../api/tests/Feature/SemanticSearchTest.php)

- **Đã làm** · Tìm theo cosine trên vector Gemini của nguồn công khai. Kiểm tra đúng mẫu, trường dữ liệu, cỡ, phiên bản và hạn trước khi trích dẫn. Có quyết định chọn nguồn, hỏi lại hoặc dừng. Khi Gemini gián đoạn, có thể tra cục bộ nếu còn thời gian.
- **Tự thử** · Chạy `docker compose exec -T api php artisan rag:semantic --json` trong `CNM-be` để xem ngân sách. Đọc hướng dẫn trước khi thêm câu công khai và `--live`. API thử chỉ dành cho quản trị có quyền duyệt tri thức.
- **Đã đo** · 137 vector, 28 lượt Gemini, 4 câu dừng trước mạng. Chọn đúng 20 nguồn và dừng đúng 12 câu. Trung vị 687 ms, P95 786 ms trong dịch vụ đối với 28 lượt có gọi Gemini. Chưa đủ để kết luận độ chính xác của chatbot khi phục vụ khách.
- **Còn vướng** · 31d vẫn thiếu ba FAQ và một bảng cỡ cho R006, R014, R017, R075. Cần chủ nội dung đối chiếu và duyệt trước khi chạy lại. Chưa có tìm kiếm kết hợp, sinh câu trả lời hoặc tích hợp 4D vào cửa sổ chat.

## 4C.5 · Kiểm tra bằng chứng và đánh giá trước 4D · 30/12/2026

[Báo cáo và lệnh kiểm tra](../chat/GEMINI_EVIDENCE_4C5.md) · [300 câu](../chat/CA_THU_4C5.md) · [Kết quả lần đầu](../chat/evidence-4c5-first.json)

- **Hoàn thành** · Dùng lại ba nguồn đứng đầu mỗi câu cũ. Đối chiếu mẫu, đời xe, thị trường, bảng cỡ, thông số, thao tác và trường hợp thiếu căn cứ. Đã ngăn dùng bài lực siết chung cho E144. Có thể phát lại bằng `rag:embedding-assess`. Chưa ghép vào API khách.
- **Đo thực tế** · Thêm 150 câu, 150 lượt Gemini thật ở 900 ms, không cần thử lại. Không tạo lại vector tài liệu. Gemini Top 1 đạt 97/100, Top 3 đạt 100/100. Ngưỡng cũ giữ sai 22/50 câu âm của bộ mới. Kiểm tra bằng chứng lần đầu dừng đúng 50/50, chọn đúng 97/100, dừng nhầm ba câu. P95 ước tính cho tạo vector câu hỏi, xếp hạng và xét bằng chứng sau sửa là 568,834 ms.
- **Sửa và kiểm lại** · V009 phân biệt chuẩn bị số đo với thử hai cỡ. V024 tách tra dầu khỏi vệ sinh. V063 tách năm mẫu khỏi mã thị trường. Sau sửa, phát lại chọn đúng 237/237 và dừng đúng 63/63 trên hai bộ đã xem. Chưa chứng minh được mốc 98% trên tập độc lập mới.
- **Còn thiếu** · Không sửa đáp án hoặc tự duyệt nguồn. Truy hồi công khai 31d còn 4 câu do thiếu nguồn, gồm R014 của Khang cần thử chat khách trên giao diện. R006, R017 và R075 chờ đối chiếu nghiệp vụ hoặc SKU. 31e, 32c và tư vấn 31d đã đạt như trước.

## 4C.4 · Lập chỉ mục và đánh giá toàn kho · 30/12/2026

[Báo cáo và cách kiểm tra](../chat/GEMINI_CORPUS_4C4.md) · [150 câu đối chiếu](../chat/CA_THU_4C4.md) · [Kết quả JSON](../chat/benchmark-4c4.json) · [13 lô lập chỉ mục](../chat/batch-4c4.json)

- **Đã làm** · Tạo 121 vector còn thiếu trên máy thử. Giữ 16 vector cũ, xác nhận 137 nguồn công khai có đủ 137 vector khác nhau, mỗi vector 1.536 chiều. Giới hạn cục bộ 30 lượt/phút, 500 lượt/24 giờ và 10 đoạn/lô. Tắt tự động. Đã sửa bộ lọc nhầm ký hiệu 3D với đơn vị tiền.
- **Đã đo** · 121 lượt lập chỉ mục và 150 lượt thử Gemini đều thành công. Đúng Top 1 ở 134/137 câu, Top 3 ở 137/137 câu. P95 tạo vector câu hỏi và xếp hạng trong bộ nhớ là 594,361 ms. Chưa đo sinh câu trả lời.
- **Chưa đạt** · Ngưỡng thử dừng đúng 12/13 câu thiếu căn cứ, giữ nhầm hướng dẫn chung ở E144 và dừng 10 câu có đáp án. Phải kiểm đúng mã linh kiện và nguồn trước khi nêu thông số. Không áp ngưỡng thử lên chat. Còn 13 bản nháp chờ xác minh và 5 mẫu minh họa. Chưa tích hợp FE.
- **Đã kiểm** · Backend 866/866, tích hợp MySQL riêng 2/2, Pint 339 tệp đạt. Truy hồi công khai 31d đạt 96/100 như mốc 3.2C. R006, R014, R017, R075 chờ nguồn. Các bộ 31e, 32c và tư vấn 31d lần lượt đạt 60/60, 32/32 và 40/40.

## 4C.3 · Quản lý và mở rộng lập chỉ mục · 30/12/2026

[Quy trình và giới hạn](../chat/GEMINI_BATCH_4C3.md) · [5 hướng dẫn](../chat/batch-4c3.json) · [3 FAQ](../chat/batch-4c3-faq.json) · [Kiểm thử](../../api/tests/Feature/EmbeddingBatchTest.php)

- **Đã làm** · Lệnh `rag:embedding-batch` chọn bài đã duyệt, đối chiếu lại nguồn và bỏ qua vector còn dùng được. Tạo bảng `han_muc_embedding` cho các lệnh Gemini trên cùng MySQL. Lịch nền tùy chọn đang tắt. Đã thử rollback và migrate lại trên DB thử riêng.
- **Thực tế** · 8/8 lượt Gemini thành công. Trung bình 586,066 ms mỗi hướng dẫn và 690,677 ms mỗi FAQ. MySQL local tăng từ 8 lên 16 vector. Còn 27 hướng dẫn, 37 FAQ, 35 sản phẩm và 22 bảng cỡ. Hạn mức nội bộ không tính các lượt trước khi thêm bảng hoặc từ máy khác.
- **Kiểm thử** · Toàn bộ backend đạt 861/861 ca với 15.025 lần kiểm tra, gồm 97 ca embedding đạt 1.084 lần kiểm tra. Pint đạt 334 tệp. Mô phỏng riêng trên MySQL thử với HTTP giả đạt 137 đoạn qua 14 lô, 2 lần chờ hạn mức, 18 bản nháp giữ nguyên. Không gửi dữ liệu khách hàng.
- **Còn làm** · Theo dõi hạn mức trước từng đợt. Xác minh nguồn ngoài mẫu, đối chiếu câu cần từ chối, đánh giá khi có nhiều bài gần nghĩa. Tìm kiếm kết hợp và sinh câu trả lời cho khách chưa triển khai. Trang tư vấn FE đang dùng dữ liệu mẫu.

## 4C.2 · Thử truy hồi bằng Gemini thật · 30/12/2026

[Cách chạy, kết quả và giới hạn](../chat/GEMINI_PILOT_4C2.md) · [Kết quả từng câu](../chat/benchmark-4c2.json) · [Bộ đề](../../api/resources/evaluation/4c2.json)

- **Đã làm** · Kiểm tra một câu bằng `rag:embed`, sau đó chỉ lập chỉ mục 8 bài hướng dẫn công khai đã duyệt. Đã thêm lệnh xem trước số lượt gọi, giới hạn mẫu theo phiên bản và chạy tiếp từ câu bị gián đoạn. MySQL trên máy thử còn 129 đoạn chưa có vector Gemini.
- **Chất lượng** · 24/24 câu trong mẫu có bài đích đứng đầu, gồm cả 3 câu hỏi lên dốc. Đối chứng từ vựng trên cùng 8 bài đúng 18/24. P95 tạo vector cho câu hỏi thành công là 618,884 ms. Hai lần gián đoạn ở P26 và P27 không có mã HTTP, đã chạy tiếp đủ 28 câu. Tổng 38 lượt thử.
- **Rủi ro** · Cả 4 câu ngoài mẫu vẫn có bài đứng đầu khi chỉ sắp theo cosine. P28 hỏi lực siết nhưng nhận bài phanh yếu. Chưa dùng thứ hạng để tự trả lời. Không đổi chat, FE, lịch nền hay cấu hình mặc định.
- **Kiểm thử** · 83/83 ca embedding với HTTP mô phỏng. Toàn bộ BE trên MySQL thử đạt 847/847 ca, 14.600 lần kiểm tra. Pint đạt 328 tệp. Kho local có 137 nguồn công khai đúng phiếu, 18 bản nháp, còn cảnh báo cỡ 50 của Trek Domane AL 2 Gen 4.


<a id="ra-soat-2912"></a>

## Sau khi ghép BE #44 · 29/12/2026

### 4A và 4B · Gemini Embedding và bảng lưu vector

[Hướng dẫn kiểm tra và điều kiện sang 4C](../chat/GEMINI_EMBEDDING_4AB.md) · [Hợp đồng dịch vụ](../../api/app/Contracts/EmbeddingProvider.php) · [Bảng MySQL](../../api/database/migrations/2026_12_29_000002_create_embedding_tri_thuc_table.php)

- **Đã làm** · Chọn nhà cung cấp, tách câu hỏi và tài liệu, kiểm dữ liệu, hạn thời gian, lỗi mạng, hạn mức và dạng vector. Lưu riêng theo đoạn, nhà cung cấp, mô hình, số chiều và quy ước định dạng. Kiểm tra lại bài sau khi chờ, loại kết quả lỗi thời.
- **Đã xử lý** · Bộ lọc câu hỏi riêng từng chặn nhầm `faq-dia-chi-don-cu`. Đã tách điều kiện cho truy vấn và tài liệu. 137 đoạn đủ điều kiện qua HTTP giả lập, 18 nguồn nháp bị loại. Vector local và nội dung đã duyệt giữ nguyên.
- **Kết quả** · 76 ca embedding, 453 lần kiểm tra. Toàn bộ backend đạt 840/840 ca với 14.394 lần kiểm tra trên MySQL thử. Pint đạt 324 tệp. Máy phát triển báo `bat_api=false`, 137 đoạn chờ, 0 vector Gemini. Còn cảnh báo khung 50 như trước.
- **Chưa làm tại mốc 4A và 4B** · API Gemini thật, lập chỉ mục hàng loạt qua queue, truy hồi ngữ nghĩa, xếp hạng kết hợp và sinh câu trả lời. Không dùng số liệu 3.2C làm điểm chất lượng Gemini.

**Mốc 3.2C trên nhánh RAG.** [Căn cứ, giới hạn và cách chạy](../chat/RAG_REVIEW_32C.md) · [Báo cáo từng bộ](../chat/benchmark-32c.json). Đã đối chiếu 20 mã, mở 16 bài hướng dẫn chung và cấu hình Diverge E5 Claris US 2023. Đã kiểm 17 URL mới trả 200 và 18 URL nháp trả 404. Xử lý trường hợp nhầm bài vệ sinh xích với nhiễm dầu phanh, chặn xác nhận trị số ngoài tài liệu và tách thông số xe khỏi tư vấn cỡ. Mốc rà lại 16 bài là 29/03/2027 lúc 00 giờ UTC. Chưa kiểm tra xe vật lý hay nghiệm thu với kỹ thuật viên.

| Kiểm chứng trên máy Khang | Kết quả 3.2C |
| --- | --- |
| Phạm vi duyệt | Đúng 137 mã theo phiếu. Toàn kho còn 1 cảnh báo khung 50. Chưa mở 13 mã thiếu bằng chứng và 5 mã minh họa. |
| Truy hồi công khai | 31d đạt 96/100, 31e đạt 60/60, 32c đạt 32/32. R006, R014, R017, R075 thiếu nguồn, không trích bài thay thế. Bộ phát triển đạt 376/400. |
| Tư vấn | 40/40 kịch bản, 55/55 lượt. Chưa đo Gemini, chưa chốt B04. |

**Mốc trước đó trên nhánh RAG.** [Hướng dẫn 3.2](../chat/RAG_RELEASE_32.md) · [Kết quả từng bộ](../chat/benchmark-32.json). Đã kiểm 155 mã, đối chiếu thêm 39 mã và duyệt 120 phiên bản qua tài khoản admin thử trên Docker local. Bản trước khi ghép nhánh chưa có thay đổi này. Git không chuyển quyết định của MySQL sang máy khác.

| Kết quả 3.2B trên máy Khang | Kết quả kiểm lại |
|---|---|
| 120 nguồn hợp lệ, 35 bản nháp | Đúng phạm vi duyệt. Tất cả 35 URL nháp trả 404, 8 URL công khai lấy mẫu trả 200. Chưa đạt điều kiện toàn kho. |
| 3.1D đạt 85/100, 3.1E đạt 58/60 | 99/116 câu cần nguồn đúng hạng đầu, 17 câu thiếu trả rỗng. 44/44 câu yêu cầu từ chối đạt. |
| Tư vấn 40/40, 55/55 lượt | Chưa nghiệm thu B04, chưa tích hợp Gemini hoặc ghép chat thật trên React. |

**Bản develop** · FE [2c1e769](https://github.com/ThoKhang/CNM/commit/2c1e769) · BE [96a3c46](https://github.com/ThoKhang/CNM-be/commit/96a3c46) · [Sáu mã việc](#pham-vi) · [Ca tự kiểm](#tu-kiem) · [Nhật ký](#bao-cao)

| Đã xong chức năng chính | Còn một phần hoặc chờ kiểm chứng | Chưa có bản tích hợp hoặc bằng chứng |
|---|---|---|
| `BE-TK-2` | `BE-TK-1`, `BE-TK-3`, `BE-TK-4`, `BE-TK-5`, `BE-TK-6` | — |

**Đã làm và kiểm chứng.** [BE #40](https://github.com/ThoKhang/CNM-be/pull/40) đã có API phiên, chống gửi trùng, giữ tiêu chí, xếp hạng SKU, thẻ giá và tra trạng thái đơn theo đúng chủ. [BE #44](https://github.com/ThoKhang/CNM-be/pull/44) đã sửa thiếu khóa Stripe. Các ca hủy, quá hạn, khôi phục sau mất phản hồi và bảo vệ đơn đã trả đều đạt.

### Bản sửa trên `featurebe/thokhang-rag` · nền BE `ae63998`

**Đã xử lý tại máy.** Lượt develop trước đạt 769/770. Khi PHP cố định ngày 29/12 còn MySQL tạo dữ liệu bằng giờ thực, ngày cập nhật có thể sớm hơn ngày tạo. MySQL chặn ghi với lỗi 3819 trên sản phẩm hoặc biến thể. Khi mô phỏng MySQL ở ngày 09/01/2027, mã cũ lỗi tại [ShoppingAdviceTest dòng 141 và 229](https://github.com/ThoKhang/CNM-be/blob/96a3c46/api/tests/Feature/ShoppingAdviceTest.php#L141) cùng [ShoppingRankingTest dòng 280 và 311](https://github.com/ThoKhang/CNM-be/blob/96a3c46/api/tests/Feature/ShoppingRankingTest.php#L280).

Hai lớp nay dùng [ShoppingTestCase](../../api/tests/Support/ShoppingTestCase.php). Lúc nạp dữ liệu thử, PHP và kết nối MySQL dùng cùng mốc 12 giờ UTC ngày 29/12/2026. Khối `finally` trả đồng hồ MySQL về mặc định ngay sau khi nạp. [Ca kiểm tra mới](../../api/tests/Feature/ShoppingAdviceTest.php#L41) xác nhận ngày tạo, rồi kiểm tra ngày cập nhật sau một phút trên cả xe và SKU. Giữ nguyên ràng buộc MySQL và mã phục vụ khách.

**Mốc trước khi duyệt 3.2B.** Cả 155 nguồn từng là nháp, có 81 mã đề nghị duyệt, 69 mã cần xác minh và 5 minh họa. Thử hai bảng cỡ trên MySQL riêng trước khi quyết định trên local.

| Phạm vi phép thử 3.1D trên MySQL riêng | Kịch bản đạt | Lượt đạt | Ca còn thiếu nguồn |
| --- | --- | --- | --- |
| Chưa duyệt nguồn | 36/40 | 51/55 | S018, S019, S020, S039 lượt đầu |
| Chỉ duyệt thử `co-giant-escape-3` | 39/40 | 54/55 | S018 |
| Duyệt thử thêm `co-trek-marlin-5-gen-3` | 40/40 | 55/55 | Không còn trong bộ tư vấn này |

Giao dịch thử đã được hoàn tác. Sau đó đã xác nhận riêng hai bảng trên máy phát triển, rồi 118 mã còn lại theo phiếu 3.2A.

### Việc cần làm tiếp

**Sau 6F** · Ghép React theo [hợp đồng API](../chat/CHAT_API_DOCUMENTATION.md), xử lý tải lại khi nhận 409 và bỏ phản hồi của phiên cũ. Phối hợp Nguyễn Huỳnh rà soát, giữ đề B04 riêng cho người đánh giá độc lập. Đo độ trễ từ thao tác gửi đến khi hiển thị câu trả lời với dịch vụ thật.

1. **Kiểm môi trường nhóm.** [Dùng công cụ local](../../tools/duyet-rag-local.ps1) để xem trước, đọc nội dung và xác nhận đúng đợt trên từng máy. Chạy `rag:audit --released` sau duyệt. Không dùng `--preview` cho khách.
2. **Đối chiếu kho.** [13 mã chờ xác minh](../chat/RAG_REVIEW_32C.md) gồm 10 FAQ, 2 bảng cỡ và 1 hồ sơ. Kiểm nhãn SKU `TDA2-A-50`, đối chiếu phuộc Domane AL và SL, tìm bảng cỡ Diverge E5 xác nhận chiều cao cho cỡ 49. Giữ riêng 5 xe minh họa.
3. **30–31/12 · Vận hành.** Thêm worker Laravel thường trực dùng cùng mã, biến môi trường và DB của API trong [Compose](../../compose.yaml) và [cấu hình dev](../../compose.dev.yaml). Scheduler đã có lịch phục hồi thư, vẫn cần tiến trình xử lý job. Thử khởi động lại, tạo thư với Minh Huy và kiểm một lần thành công mỗi sự kiện.
4. **31/12–02/01 · Đo lại trước khi tích hợp tìm kiếm ngữ nghĩa.** Chạy `php artisan rag:audit --review --json`, rồi `php artisan chat:benchmark --suite=31d`, thay lần lượt bằng `31e` và `32c` trong container API, mỗi bộ chạy cả có và không có `--preview`. Ghi số câu tìm đúng nguồn, câu thiếu nguồn và câu cần trả rỗng. Dùng cùng dữ liệu đã duyệt để so sánh tìm kiếm từ khóa với Gemini Embedding kết hợp tìm kiếm từ khóa ở giai đoạn 4.
5. **Đến 04/01 · Ghép chat.** Bàn giao cấu trúc tin và phiên bản bộ lọc cho FE. Hoàn thiện yêu cầu hỗ trợ, danh sách quản trị, nhận phiên, trả lời, đóng và phân quyền theo [hợp đồng](../08-hop-dong-api.md#L52). Kiểm chặn hai nhân viên nhận cùng phiên. Tách thử nghiệm Gemini khỏi bài kiểm cục bộ, chưa tuyên bố đạt B04 trước khi chạy bộ độc lập.

### Kiểm tra trước khi báo hoàn thành

Hai lượt độc lập trên MySQL 8.4 riêng đều đạt **771/771** với 13.476 lần kiểm tra mỗi lượt, gồm 47/47 ca của bốn lớp dưới đây. Pint đạt 310 tệp. Để chạy lại từ `CNM-be`, dùng lệnh sau. Bỏ phần `--filter` để chạy toàn bộ và dùng tên dự án Compose riêng cho mỗi lượt. Không chạy PHPUnit trên DB làm việc.

```powershell
docker compose -p phieutk44 -f compose.cart-test.yaml run --rm -T --build api php artisan test --filter="ShoppingAdviceTest|ShoppingRankingTest|ChatSessionTest|ChatBenchmarkTest"
docker compose -p phieutk44 -f compose.cart-test.yaml down
```

**So sánh trước và sau duyệt.** Khi chưa duyệt, 3.1D đạt 20/100 truy hồi, 36/40 tư vấn và 3.1E đạt 24/60. Hai bộ xem trước đạt 100/100 và 60/60. Dùng [kết quả sau duyệt](../chat/RAG_RELEASE_32.md) làm mốc khi thử tìm kiếm kết hợp.

Ghi kết quả thực tế vào [nhật ký](#bao-cao) kèm hai mã commit và bằng chứng đã che dữ liệu. Gửi bản thảo cho Châu ngày 31/12, hoàn tất tự kiểm trước 05/01/2027, duyệt chéo 06/01 và chốt nội bộ 07/01.

> **Lịch sử trước BE #44.** Các nhận xét và việc dự kiến trong những lần rà soát bên dưới phản ánh phiên bản khi đó. Dùng [mục hiện tại](#hien-tai) và [sáu mã việc đã cập nhật](#pham-vi) để giao việc tiếp.

## Lịch sử rà soát ngày 29/12/2026 trước BE #44

[Việc được giao](#pham-vi) · [Ca tự kiểm](#tu-kiem) · [Báo cáo và kiểm thử](#bao-cao) · [Cách chạy lại](../04-phan-cong.md#chay-lai)

<a id="sau-merge-2912"></a>

**Mốc trên nhánh trước khi ghép** · [3.1E](../chat/CHAT_RETRIEVAL_31E.md) trên `featurebe/thokhang-rag`, nền `a97b766` kèm thay đổi cục bộ. [Kiểm thử](../chat/CHAT_TEST_REPORT.md) đạt 720/720 bài BE, 12.670 lần xác nhận. Pint đạt 304 tệp. Không thêm bảng hoặc cột. Chưa ghép Gemini và giao diện chat React.

**Việc dự kiến ở mốc cũ** · Cùng Đức Huy đối chiếu Domane 50, Diverge 49 và bảng FX 2 Gen 4. Cùng Huỳnh xác nhận mục đích theo mẫu. Kiểm 47 FAQ và 17 bài kỹ thuật. Admin duyệt từng bản đủ căn cứ. Chạy `docker compose exec -T api php artisan chat:benchmark` và chạy thêm với `--suite=31e` để đo công khai. Giữ B04 riêng cho Châu và Đức Huy. Chuẩn bị đo đối chiếu Gemini Embedding và Hybrid Search ở giai đoạn 4.

| Mã việc | Kết quả cục bộ sau sửa | Phần còn thiếu |
| --- | --- | --- |
| BE-TK-1 · Nền tảng | API, MySQL và scheduler hoạt động. Có lịch đồng bộ danh mục mỗi 5 phút. | Đã thấy GD trên API hiện chạy. Chưa có worker thường trực trong Compose. |
| BE-TK-2 · Phiên, kho | Đã có năm [API phiên và tin](../chat/CHAT_API_DOCUMENTATION.md). [3.1C](../chat/RAG_CURATION.md) rà 155 mã, thêm liên kết cho 6 bài, sửa nguồn Shimano, nạp lại lần hai không tạo thêm bản. | 23/24 bảng đủ nhãn khung trong kho. Đề nghị duyệt 21 bảng, giữ 3 bảng để kiểm tiếp. Chưa có nguồn công khai thật. |
| BE-TK-3, 6 · Truy hồi | [Tư vấn SKU](../chat/SHOPPING_ADVICE.md) giải thích điểm, kiểm mục đích và hỏi lại khi thiếu căn cứ thị trường. Giảm truy hồi nhầm sang bài khác khi thiếu nguồn. | Cả 24 mẫu xe thật vẫn suy mục đích theo nhóm. Cần đối chiếu và đánh giá với câu hỏi mới. |
| BE-TK-4 · K12, A13 | [ChatMessageService](../../api/app/Services/Chat/ChatMessageService.php) lưu cặp tin, chống gửi lặp, kiểm phiên bản và đọc lại giá, tồn. | Chưa ghép FE hoặc chuyển nhân viên. Gửi phiên bản để nhận phản hồi tư vấn qua API. |
| BE-TK-5 · Đánh giá | [400 câu phát triển](../chat/RAG_KNOWLEDGE_TEST_REPORT.md) đúng 289/289 hạng đầu và 111/111 ca âm khi xem trước. [3.1E](../chat/CHAT_RETRIEVAL_31E.md) nâng Hit@4 bộ 3.1D từ 53/80 lên 80/80. Bộ 60 câu đạt 36/36 ca có nguồn, 24/24 ca âm. | Chỉ 36/40 kịch bản đạt khi chưa có bảng cỡ công khai. Chưa nghiệm thu B04. |

[Đối chiếu dữ liệu hãng](../chat/RAG_MANUFACTURER_REVIEW.md) gồm 24 xe và 12 phụ kiện. Có 20 xe có năm tham khảo, 4 xe Trek và 12 phụ kiện dùng mã trang hoặc mã sản phẩm để nhận diện. Năm xe 3D minh họa tách riêng khỏi 36 sản phẩm này. Tài liệu đối chiếu chưa phải xác nhận cấu hình SKU tại cửa hàng.

### 1. BE-TK-3 · Chặn kết quả trái với câu hỏi

Trước khi sửa, đã tái hiện các ca dưới đây sau merge, kể cả sai năm và thị trường khi duyệt thử hai nguồn Escape 3 trong giao dịch MySQL riêng. Đã rollback và xác nhận DB thử còn 0 nguồn công khai. Vấn đề nằm ở khâu lấy tài liệu, chưa có câu trả lời Gemini gửi cho khách.

| Mẫu đang chọn và câu hỏi | Trước khi sửa | Điều kiện đã kiểm ở tầng truy hồi |
| --- | --- | --- |
| Escape 3 · “Giant Escape 3 đời 2025 dùng phanh gì?” | Trả bản US 2024. Đoạn cũng thiếu thông số phanh. | Không dùng bản 2024 trả lời đời 2025. Với đúng đời nhưng thiếu phanh, trả rỗng. |
| Escape 3 · “Giant Escape 3 bản VN 2024” | Trả tài liệu US 2024. | Trả rỗng để lớp hội thoại có thể hỏi lại phiên bản. |
| Revolt 2 · “Giant Revolt Advanced 2 dùng khung gì?” | Lấy khung nhôm của Revolt 2. Chọn đúng Advanced 2 thì lấy cấu hình carbon. | Nếu tên khác mẫu đã chọn, trả rỗng ở cả hai chiều. |
| Escape 3 · hỏi cỡ đời 2025 khi không ghi chiều cao | Có thể trả bảng US 2024. Thêm 1m70 thì từ chối đúng. | Kiểm phiên bản nhất quán khi có và khi thiếu số đo. |

**Đã sửa và kiểm hồi quy**

1. [ProductQuestion](../../api/app/Services/Rag/ProductQuestion.php) đối chiếu mẫu, năm và thị trường. [KnowledgeSearch](../../api/app/Services/Rag/KnowledgeSearch.php) kiểm cả đường truy vấn có cấu trúc và kết quả từ khóa. Hỏi thông số thì cần đủ trường và giá trị trong đoạn khớp nguồn hiện hành.
2. [KnowledgeReader](../../api/app/Services/Rag/KnowledgeReader.php) kiểm hạn, phiên bản, dữ liệu danh mục, quyền đọc và dấu nguồn trước khi trích. [Các ca hồi quy](../../api/tests/Feature/KnowledgeProductQuestionTest.php) đối chiếu 576 cặp tên và sản phẩm gồm 24 cặp đúng, 552 cặp khác mẫu.
3. Khi triển khai lớp hội thoại, nếu truy hồi rỗng thì hỏi lại đúng phiên bản hoặc nêu phần thiếu. Không tự gán mẫu khác, giá, tồn hay cấu hình hãng cho SKU.

### 2. BE-TK-3, 6 · Nhận chiều cao và cỡ hỏi trực tiếp

- [RiderSize](../../api/app/Services/Rag/RiderSize.php) đọc `1m7`, `1,7 m`, `1.7 m`, `1m70` và `170 cm` thành 170 cm. Giữ `1m07` là 107 cm. Từ chối số âm, nhiều chiều cao và số đo khung xe. Cân nặng kèm kg không quyết định cỡ.
- Với Escape 3, cao 170 cm hỏi size M trả cả S và M, ghi M trong khoảng. 170,5 cm chỉ còn M. 195 cm có bảng nhưng ngoài mọi khoảng. Với Contend 3 ở 182 cm không ép sang L. Đã thử 142 lượt ở hai đầu 71 khoảng trên 24 bảng cỡ. [Cách đọc các trường trả về](../chat/RAG_KNOWLEDGE_BASE.md).

### 3. BE-TK-5 · Đánh giá và kiểm lại

1. [EvaluateKnowledge](../../api/app/Console/Commands/EvaluateKnowledge.php) kiểm cả nội dung hạng 1 trong [bộ phát triển](../../api/resources/rag/development.json). Đạt 64/64 câu thông số, 52/52 tập cỡ, 17/17 kết luận về cỡ được hỏi. Các chỉ số này là tập con của 129 câu cần nguồn. Đã thử chủ động đưa đáp án sai và kiểm lệnh báo lỗi.
2. Duyệt thử 73 mã trên MySQL riêng trong giao dịch, đạt cùng kết quả trên đường công khai. Đã rollback và xác nhận DB thử còn 0 mã công khai. Giữ riêng 20 câu B04 do Đức Huy và Châu quản lý đến khi khóa cấu hình. Sau khi ghép lớp phân tích ý định, cần thử cả câu chưa xác định sản phẩm.
3. Từ `CNM-be`, sau khi API chạy, dùng các lệnh sau để tái hiện. `--preview` chỉ dùng kiểm nội bộ. Hai lệnh kiểm công khai và nghiêm ngặt chưa đạt khi kho chưa được duyệt.

```powershell
docker compose exec api php artisan rag:audit --json
docker compose exec api php artisan rag:search "Giant Escape 3 đời 2025 dùng phanh gì?" --product=giant-escape-3 --type=san_pham --preview
docker compose exec api php artisan rag:search "Giant Revolt Advanced 2 dùng khung gì?" --product=giant-revolt-2 --preview
docker compose exec api php artisan rag:search "Mình cao 1m7 chọn khung nào?" --product=giant-escape-3 --type=bang_co --preview
docker compose exec api php artisan rag:evaluate --preview
docker compose exec api php artisan rag:evaluate
docker compose exec api php artisan rag:audit --strict
```

Chạy kiểm thử có ghi dữ liệu trên MySQL riêng. Lượt mới nhất đạt 674/674 ca, 9.796 lần xác nhận và Pint 280 tệp. Mốc sau ghép trước khi sửa gồm 50/50 ca của năm lớp Knowledge, toàn BE 653/653 với 7.460 lần xác nhận và Pint 273 tệp. Đây là kết quả sau cả #38 và #39. [Mốc 649 ca](../chat/RAG_KNOWLEDGE_TEST_REPORT.md) thuộc nhánh trước khi ghép.

```powershell
docker compose -p khang-rag-test -f compose.cart-test.yaml run --rm -T api php artisan test --filter=Knowledge
docker compose -p khang-rag-test -f compose.cart-test.yaml run --rm -T api php artisan test
docker compose -p khang-rag-test -f compose.cart-test.yaml run --rm -T api php vendor/bin/pint --test
docker compose -p khang-rag-test -f compose.cart-test.yaml down
```

### 4. BE-TK-1 · Môi trường và việc còn lại

**Máy hiện tại đã có GD.** Hướng dẫn sau dành cho máy còn thiếu GD. Trên image cũ, PNG thật 12 × 12 trả 200 khi tải avatar nhưng 500 khi tải ảnh sản phẩm vì thiếu `imagecreatefromstring()` ở [dòng 73](../../api/app/Http/Requests/Admin/ProductImageStoreRequest.php#L73). [Dockerfile](../../Dockerfile#L8) đã cài GD. Từ `CNM-be`, khi có thể khởi động lại dịch vụ, dựng lại theo [README](../../README.md#L25). Giữ volume MySQL.

```powershell
docker compose -f compose.yaml -f compose.dev.yaml up -d --build
docker compose exec api php -m | Select-String '^gd$'
docker compose ps
```

Phải thấy `gd` và API, DB healthy. Cùng Đức Huy thử ảnh sản phẩm trên dữ liệu thử, kỳ vọng 201. Cùng Châu kiểm avatar 200. Hai lớp ProfileTest và AdminProductImageUploadTest từng lỗi 11/13 trên image cũ và đạt 13/13 với GD.

1. **Hàng đợi** · Thêm dịch vụ `queue:work` dùng chung phiên bản ứng dụng, DB và cấu hình hàng đợi trong [Compose](../../compose.yaml) và [chế độ development](../../compose.dev.yaml). Giữ scheduler cho tác vụ định kỳ. Dừng worker thử, tạo một sự kiện, bật lại rồi đối chiếu một lượt gửi với Minh Huy. Kiểm `queue:failed` và lịch sử. Thử bằng môi trường cô lập.
2. **Dữ liệu** · Đối chiếu cấu hình bán thực với Đức Huy, FAQ với Châu. Theo [quy trình duyệt](../chat/RAG_KNOWLEDGE_BASE.md), kiểm dấu và hạn từng bản, nạp nháp, duyệt từng nguồn đủ căn cứ. Chạy lại tìm kiếm công khai và thử thu hồi. Tránh duyệt hàng loạt để tăng điểm.
3. **BE-TK-3, 6** · Tra đơn riêng bằng phiên đã đăng nhập, xác minh chủ và không gửi dữ liệu đơn đến model. Dùng [candidateVariants](../../api/app/Services/ProductCatalog.php#L51) với ngân sách, cỡ, màu, `con_hang` cùng một SKU. Kiểm giá và tồn lần cuối. Giữ tiêu chí theo phiên, thử đổi riêng ngân sách. Sau khi kiểm soát nguồn, tiếp tục tìm kiếm kết hợp và sinh phản hồi có trích dẫn.
4. **BE-TK-4** · Xử lý phản hồi một lần cho mỗi cặp phiên và UUID. Theo [hợp đồng chat](../08-hop-dong-api.md#L52), triển khai handoff, nhận, trả lời và đóng phiên. Kiểm hai nhân viên nhận cùng lúc, ngừng bot khi đã có nhân viên và chặn đọc chéo chủ. Bàn giao trạng thái thực tế cho FE vào mốc tích hợp 31/12.
5. **BE-TK-5** · Ngày 04/01 báo cáo B04 riêng. Mục tiêu Hit@4 và đúng mục đích ≥ 90%, nhận định có căn cứ ≥ 95%, dữ kiện quan trọng và quyền đạt 100%. p95 tra trực tiếp ≤ 1 giây, tư vấn ≤ 5 giây. Đo toàn lượt, chi phí và trường hợp rút gọn. Gửi Châu bằng chứng trước 05/01 và lưu cặp SHA dùng khi demo.

---

> **Lịch sử trước đợt ghép này.** Các mục từ 28/12 trở về trước phản ánh phiên bản cũ. Xem [việc hiện tại](#hien-tai) và [nhật ký sau merge](#bao-cao) khi bắt đầu làm.

<a id="moc-2812"></a>

<details>
<summary>Lịch sử ngày 28/12 · dùng để so sánh với kết quả mới</summary>

## Cập nhật ngày 28/12/2026

[Việc được giao](#pham-vi) · [Ca tự kiểm](#tu-kiem) · [Báo cáo và kiểm thử](#bao-cao)

**Đã kiểm chứng.** BE #26 đã ghép [phiên và tin](../chat/CHAT_API_DOCUMENTATION.md) với [kho tri thức](../chat/RAG_KNOWLEDGE_BASE.md). Gửi lặp một UUID chỉ lưu một tin. Duyệt và thu hồi FAQ thử cho chuỗi 404 → 200 → 404. Trước khi nạp xe 3D, `rag:evaluate --preview` tìm đúng nguồn đầu 16/16 và trả rỗng đúng 4/4. p95 6,99 ms chỉ đo truy hồi một lượt trên tập phát triển.

**Cập nhật sau giai đoạn 2.1A.** Máy phát triển có 41 sản phẩm, 5 GLB và 55 nguồn nháp đã có metadata. Scheduler chạy mỗi 5 phút, đã thêm đủ 5 xe minh họa. [Kiểm tra kho](../chat/RAG_KNOWLEDGE_TEST_REPORT.md) ghi nhận 0 lỗi đồng bộ, 24 cảnh báo thiếu bảng cỡ, 36 sản phẩm chờ đối chiếu hãng và 0 nguồn công khai. Chưa có chuỗi trả lời có căn cứ, tra đơn qua bot hay tiếp quản. Compose chưa có worker gửi thư. Cần kiểm GD khi dựng lại API.

### Thứ tự xử lý đề xuất

1. **28–29/12 · BE-TK-1.** [Scheduler](../../api/routes/console.php) đã chạy các lệnh quét thanh toán, hết hạn đơn, khôi phục mail và đồng bộ kho. Cần thử bằng dữ liệu nghiệp vụ trong môi trường riêng. Kiểm GD, cấu hình worker sau khi Châu đăng ký bộ gửi và kiểm một job qua Mailtrap với Minh Huy trước khi bật xử lý liên tục.
2. **29/12 · BE-TK-2.** Chạy `php artisan rag:audit --json`, đối chiếu đúng đời xe, thị trường và thông số với tài liệu hãng. Cùng Đức Huy kiểm 24 mẫu xe, 12 phụ kiện và bảng cỡ. Nhập [tham chiếu đã kiểm](../chat/RAG_KNOWLEDGE_BASE.md), rà lại dấu và phiên bản trước khi duyệt. Giữ 5 xe showroom ở nhóm minh họa. Châu đối chiếu FAQ. T1 thu hồi nguồn và đổi giá khi đang tư vấn.
3. **29–30/12 · BE-TK-3, 6.** Tách tra đơn theo chủ và giá, tồn theo SKU thành truy vấn trực tiếp. Dùng `ProductCatalog::candidateVariants` với sáu bộ lọc của Huỳnh. Giữ tiêu chí qua nhiều lượt và kiểm lại giới hạn giá, trạng thái bán, nguồn sau khi sinh. T2 đơn riêng không gọi mô hình. Chưa cần khóa Gemini cho bước này.
4. **31/12–02/01 · BE-TK-4.** Ghép trả lời bằng nguồn được duyệt và đường dự phòng khi thiếu dữ kiện hoặc hết thời gian. Chốt API nhân viên nhận, trả lời và đóng phiên. Khóa chuyển quyền, bỏ câu trả lời đến muộn. T3 kiểm nguồn không phù hợp và mất dịch vụ.
5. **04–07/01 · BE-TK-5, 6.** T4 chạy 20 câu kiểm định độc lập theo [B04](../06-chatbot-rag.md). Đo p95 tra trực tiếp ≤ 1 giây, tư vấn ≤ 5 giây, Hit@4 và đúng mục đích ≥ 90%, nhận định có căn cứ ≥ 95%, dữ kiện quan trọng và quyền đạt 100%. Ghi cả lỗi, tỷ lệ dự phòng và chi phí. Kiểm bộ bàn giao với Châu.

**Bản làm việc đã kiểm.** Trên nền BE `8b38dc1` kèm sửa đổi rà soát 2.1A lần hai, PHPUnit đạt 627/627 ca với 6.808 lần xác nhận. Pint đạt 261 tệp. [Cấu hình kiểm thử](../../compose.cart-test.yaml). Chạy `php artisan rag:audit --strict` để kiểm mức sẵn sàng của toàn bộ danh sách trước khi công bố. Kết quả hiện là chưa đạt do thiếu xác minh, bảng cỡ và phê duyệt. Giữ `faq-danh-gia` ở trạng thái nháp cho đến khi Châu đối chiếu được với chức năng thực tế. Không thay đổi hoặc kiểm thử lại FE trong đợt này.

</details>

<details>
<summary>Lịch sử kiểm tra ngày 27/12 sau 6 PR · giữ để đối chiếu</summary>

<a id="sau-6-pr"></a>

## Tiến độ sau 6 PR, phiên chat và kho tri thức · 27/12/2026

**Giai đoạn 2** · Nền BE `8a0195c`. [31 ca mới và 526 ca toàn bộ đã đạt](../chat/RAG_KNOWLEDGE_TEST_REPORT.md). Nhờ Châu, Công Huy và Quốc kiểm FAQ, Đức Huy kiểm thông số và chuẩn bị bảng cỡ, Huỳnh đối chiếu điều kiện hiển thị. Quản trị viên đọc bản nháp và duyệt từng nguồn trước khi đưa vào luồng hỏi đáp.

**Mới trên nhánh cá nhân** · BE `featurebe/thokhang-phienchat` được tách từ `c64a506`. Đã kiểm thử 5 API phiên và tin nhắn, chưa ghép vào `develop`. [Gọi API](../chat/CHAT_API_DOCUMENTATION.md) · [Postman](../chat/Chat.postman_collection.json) · [Kết quả thử](../chat/CHAT_TEST_REPORT.md)

**Mốc trước** · Bộ thử sau 6 PR tại FE `c274890` và BE `d6ff801` đạt 482/482 ca, còn sai thứ tự import. Trên nhánh mới đã sửa định dạng trong [routes/api.php](../../api/routes/api.php), đạt 495/495 ca BE và Pint đạt 214 tệp. [Phạm vi gốc](#pham-vi) · [Ca tự kiểm T1–T4](#tu-kiem) · [Nhật ký bàn giao](#bao-cao)

### Kết quả từng nhiệm vụ

Bảng ghi riêng kết quả trên nhánh cá nhân và phần đã có trên `develop`. Thành viên và người duyệt xác nhận khi toàn bộ yêu cầu của từng mã việc đã được kiểm tra.

| Mã việc | Trạng thái | Kết quả và giới hạn |
| --- | --- | --- |
| `BE-TK-1` · Nền tảng | **Một phần** | Có Docker, MySQL, bảng RAG, `EmbeddingService` và kiểm thử đầu vào, cấu hình, vector, thời gian chờ. Cần lưu kết quả truy hồi trên MySQL mới. |
| `BE-TK-2` · Phiên và nguồn | **Đã triển khai trên nhánh** | Đã có phiên, tin nhắn, nhập nguồn, chia đoạn, lập chỉ mục, duyệt, thay bản và thu hồi. Còn duyệt nội dung thực tế và rà lại với người phụ trách. |
| `BE-TK-3` · Truy xuất | **Một phần** | Có truy hồi cục bộ, kiểm nguồn, tra đơn đúng chủ, giá và tồn. Còn tích hợp truy hồi ngữ nghĩa và sinh câu. |
| `BE-TK-4` · Tiếp quản | **Một phần trên nhánh** | Có 5 API khách, kiểm tra quyền, chống gửi lặp và giới hạn yêu cầu. Còn chuyển nhân viên, nhận, trả lời và đóng phiên ở kênh quản trị. |
| `BE-TK-5` · Đánh giá | **Còn thiếu** | Chưa có báo cáo B04 về độ đúng, nguồn, tốc độ và chi phí trên bộ câu hỏi giữ riêng. |
| `BE-TK-6` · Tư vấn nhiều lượt | **Một phần** | Đã xử lý tiêu chí, vị trí, đổi chủ đề, đổi người và truy hồi theo ngữ cảnh 6A–6E. Còn đo toàn luồng, rà dữ liệu riêng và kiểm định độc lập. |

### Lỗi và phần còn vướng

**Đã đóng hai vấn đề môi trường cũ.** [Compose thử](../../compose.cart-test.yaml) đã có thư mục `resources` sau BE #20, bộ MySQL riêng đạt 482/482 mà không cần chép tay. Máy kiểm tra đã chạy migration thư ở đợt 6, có `thu_lai_luc` và `dispatch_lai_sau`. Lỗi 1054 đã hết trên máy này. [Bản SQL](../../database/snapshots/shop-xe-dap.sql) được xuất trước migration mới.

**Đã bàn giao dữ liệu.** [BE #22](https://github.com/ThoKhang/CNM-be/pull/22) có [ShopCatalogSeeder](../../api/database/seeders/ShopCatalogSeeder.php), sổ kho, bảng lưu mô hình GLB, công cụ sao lưu và SQL dùng lại. [3 ca kiểm thử](../../api/tests/Feature/ShopCatalogSeederTest.php) đạt. Thử phục hồi trên DB riêng có 36 sản phẩm, 120 SKU và 720 đơn vị tồn. Chưa có luồng nạp mô hình thật cho từng SKU.

**Tiến trình nền còn thiếu.** Khi kiểm tra `docker compose ps -a` chỉ có api và db. [Compose](../../compose.yaml#L90) khai báo scheduler nhưng chưa có worker. [Ba lệnh mỗi phút](../../api/routes/console.php) chưa được xác nhận tự chạy trên máy nhóm. Kiểm tra thêm nếu có tiến trình ngoài Docker.

**Chatbot.** Tin người dùng được lưu ở trạng thái `da_luu`. Chưa sinh câu trả lời hoặc ghi tin bot. [EmbeddingService](../../api/app/Services/Rag/EmbeddingService.php) đang được kiểm thử riêng. Giao diện FE `035a7f0` còn dùng ví dụ cục bộ. Chưa có điểm B04.

### Việc cần làm tiếp và cách kiểm tra

1. `BE-TK-1` · Sửa [hướng dẫn nạp dữ liệu](../../HUONG-DAN-NAP-DU-LIEU.md#L5) theo develop. Phân biệt máy trống và máy có dữ liệu. Sau khi phục hồi SQL vào DB thử, chạy `docker compose exec api php artisan migrate` rồi kiểm `migrate:status`. Đối chiếu số mẫu, thử FULLTEXT và cosine cùng Minh Huy cho B03.
2. `BE-TK-1` · Thêm worker dùng cùng mã nguồn, hàng đợi và MySQL với API. Trên môi trường thử, khởi tạo scheduler và worker. Sau khi Châu đăng ký bộ gửi và Minh Huy chặn lặp, kiểm tra một sự kiện qua nhiều chu kỳ, chỉ gửi một lần. Lưu log `mail:recover-stuck`, `thanh-toan:quet` và `don-hang:het-han` sau khởi động lại.
3. `BE-TK-2`, `BE-TK-4` · Rà và duyệt các nguồn đủ căn cứ theo [hướng dẫn](../chat/RAG_KNOWLEDGE_BASE.md). Ghép FE vào API phiên và tin nhắn đã có. Sau đó làm chuyển nhân viên, `/admin/chat/sessions`, nhận và đóng phiên. Kiểm tra thu hồi nguồn và bot dừng khi nhân viên nhận.
4. `BE-TK-3`, `BE-TK-6` · Tra giá, tồn và đơn đúng chủ trực tiếp từ MySQL. Với tư vấn, ghép `locBienThe` của Huỳnh với tìm từ khóa, vector và nguồn đã duyệt. Giữ tiêu chí nhiều lượt và kiểm lại SKU trước khi trả. Chạy T1–T3 với nguồn bị thu hồi, đơn khác chủ, dịch vụ lỗi và thiếu nguồn.
5. `BE-TK-5` · Chốt B01, dùng 20 câu phát triển, khóa cấu hình rồi mở 20 câu do Đức Huy và Châu giữ riêng. Ngày 04/01 ghi [B04](../06-chatbot-rag.md) gồm Hit@4, căn cứ, quyền, chi phí và p95. Mục tiêu tối đa 1 giây cho tra cứu, 5 giây cho tư vấn tổng hợp. Chưa có số đo. Cùng Châu kiểm bản dựng mới, nguồn tài sản, PDF và hai SHA cho B05–B06.

Sau khi làm xong, ghi kết quả thực tế vào [báo cáo cá nhân](#bao-cao) theo đúng mã việc và ca đã chạy. Đính kèm lệnh thử, phản hồi và dữ liệu trước, sau trên môi trường thử. Ghi rõ phần còn chờ và che thông tin riêng.

</details>

<a id="sau-pr-18"></a>

<details>
<summary>Lịch sử kiểm tra từ 25/12 đến trước đợt ghép 6 PR · Xem để đối chiếu</summary>

Các hướng dẫn trong phần này gắn với phiên bản cũ. Dùng [kết quả mới nhất](#hien-tai) để chọn việc tiếp theo.

## Phân công tại thời điểm 27/12/2026 · BE `170ac29`

### BE-TK-1 · Sửa môi trường kiểm thử trước

1. Tại [compose.cart-test.yaml](../../compose.cart-test.yaml#L46), thêm `/source/resources` vào lệnh sao chép mã cho service `api`. Giữ `DB_TEST_PASSWORD`, `.env.testing.example` và MySQL riêng. Dòng dự kiến sau khi sửa như sau.

   ```sh
   cp -r /source/app /source/config /source/database /source/public /source/resources /source/routes /source/tests .
   ```

2. Xác nhận hai file `resources/views/mail/verify-email.blade.php` và `resources/views/mail/reset-password.blade.php` nằm trong container mới. Chạy [hai lớp test email rồi toàn bộ PHPUnit](../04-phan-cong.md#chay-lai). Kết quả trước sửa 342/346. Chép tay đã đạt 346/346, 3.366 lần xác nhận. Chỉ chốt khi bản sạch tự đạt, không cần chép tay.
3. Nhờ Huỳnh chạy độc lập. Phân biệt 4 lỗi thiếu view với 4 tệp Pint. Minh Huy kiểm `bootstrap/app.php`, Công Huy kiểm `routes/api.php` và `tests/Support/CartDatabaseTestCase.php`, Quốc kiểm `tests/Support/DungDuLieuThanhToan.php`. Chỉ định dạng tệp thuộc nhánh đang xử lý.

### Tích hợp H01 · Chạy và giám sát công việc nền

- **Trước khi bật.** Kiểm tra `migrate:status` trên đúng môi trường, gồm bảng `jobs`, `failed_jobs` và [migration sự kiện](../../api/database/migrations/2026_12_27_000001_create_su_kien_gui_mail_table.php). Trên máy được kiểm tra ngày 27/12, migration sự kiện còn chờ. Dùng DB thử cho kiểm chứng. Chỉ triển khai migration lên DB dùng chung theo kế hoạch của nhóm.
- **Cấu hình đề xuất.** Thêm dịch vụ `worker` vào [compose.yaml](../../compose.yaml) dùng cùng phiên bản mã, biến môi trường API, kết nối MySQL và cấu hình mail. Chờ API khỏe sau migration, không mở cổng HTTP mới. Trong [compose.dev.yaml](../../compose.dev.yaml), dùng target development, volume mã nguồn và vendor giống API. Đồng bộ `QUEUE_CONNECTION=database`, tên queue và môi trường của bên tạo job và bên nhận. Trước khi chạy lâu dài, thử `php artisan queue:work database --once --tries=1` với đúng một job mẫu ở DB cô lập đã có bộ gửi. Đặt thời gian chờ SMTP ngắn hơn giới hạn worker và giới hạn worker nhỏ hơn `retry_after`. Đảm bảo image có hỗ trợ giới hạn thời gian nếu dựa vào tùy chọn này.
- **Lịch và worker.** Giữ `schedule:work` cho [các lệnh định kỳ](../../api/routes/console.php). Thêm lịch phục hồi sau khi có lệnh của Minh Huy. Dùng `queue:work` riêng để xử lý job gửi. Chạy lại worker sau thay đổi code hoặc thông số kết nối. Kiểm tra hai tiến trình sử dụng cùng bản phát hành.

Từ `CNM-be`, kiểm tra cấu hình trước. Các lệnh dùng service `worker` bên dưới chỉ áp dụng **sau khi thêm service**, với cấu hình phát triển và dữ liệu thử đã chuẩn bị. Lệnh khởi động API có thể chạy migration.

```powershell
$dev = @('-f', 'compose.yaml', '-f', 'compose.dev.yaml')
docker compose @dev config --services
docker compose @dev up -d --build
docker compose @dev ps
docker compose @dev exec -T api php artisan migrate:status
docker compose @dev exec -T api php artisan schedule:list
docker compose @dev exec -T api php artisan queue:failed
docker compose @dev logs --tail 30 worker scheduler
```

**Nghiệm thu.** Đưa một thư thử vào hàng đợi khi worker dừng, khởi động lại và kiểm đúng một lượt. Mô phỏng mất quyền ghi queue theo [phiếu Minh Huy](pham-minh-huy.md#sau-pr-18) để kiểm riêng tình huống chưa tạo được job. Xem log qua ít nhất một chu kỳ. Kiểm hai lịch cũ và lịch phục hồi mới, số sự kiện còn chờ, `failed_jobs` và hộp thử. Chỉ chia sẻ log đã che thông tin. Nếu gửi trùng, dừng riêng worker thử, giữ lịch sử và đối chiếu từng mã trước khi chạy lại.

[Phân công sau PR #18](../04-phan-cong.md#kiem-tra-lai) · [Lệnh kiểm tra và cách ghi bằng chứng](../04-phan-cong.md#chay-lai). Ghi kết quả mới vào nhật ký BE cuối phiếu. Các mốc cũ dùng để đối chiếu.

## Kết quả kiểm tra chung ngày 25/12/2026

[FE `7954182`](https://github.com/ThoKhang/CNM/commit/7954182a56bd5edeb4b97c36b7d2a4c8838088a1) · [BE `7dcdc53`](https://github.com/ThoKhang/CNM-be/commit/7dcdc53fb4e7caf81be3614a5fa9990a85d3c072) · [Việc của tôi ở cả hai repo](../11-cong-viec-tung-thanh-vien.md#tk)

### Phần đã làm và kết quả kiểm thử

`714a440` đã đưa Docker development, cấu hình RAG và `rag:embed` vào bản chung. [19/19 bài embedding](../../api/tests/Feature/EmbeddingServiceTest.php) đạt với HTTP mô phỏng, `HealthTest` đạt 3/3. MySQL thử có 23 bảng nền, sau 11 migration có 34 bảng. [Truy vấn RAG](../../database/queries/rag.sql) chạy riêng với từ khóa, vector giả 1.536 chiều và kết hợp, loại được nguồn riêng tư và hết hạn.

### Lỗi và giới hạn hiện tại

`GET /chat/sessions` trả 404. Chưa có luồng từ tài liệu đã duyệt đến câu trả lời có nguồn. Chưa đo tốc độ, độ chính xác hay chi phí dịch vụ thật. Khi chạy [Compose kiểm thử](../../compose.cart-test.yaml) nguyên bản, MySQL báo 1045 trước khi chạy test. Bổ sung cấu hình trong môi trường tạm cho kết quả 88/146 đạt. Chỉ bản sao sửa thêm ba chỗ tạo dữ liệu mới đạt 146/146.

### Việc còn lại theo thứ tự ưu tiên

1. Cùng Minh Huy và Công Huy thống nhất biến mật khẩu, tệp môi trường và cách chạy trên MySQL thử. Sau khi Công Huy, Châu và Quốc sửa dữ liệu, chạy lại toàn bộ PHPUnit và Pint từ bản sạch. Ghi phiên bản và số bài bỏ qua.
2. Xác nhận B01, chốt 20 câu phát triển. Để Đức Huy và Châu giữ riêng 20 câu kiểm định. Làm `BE-TK-2` với phiên, chủ sở hữu, duyệt và nạp nguồn không lặp. Bàn giao API một lượt hỏi có trích dẫn cho FE.
3. Ghép `locBienThe` của Huỳnh, kiểm lại giá và tồn, tách tra đơn có kiểm quyền khỏi lời gọi AI. Kiểm T1–T4, lỗi nhà cung cấp và tiếp quản. Nộp kết quả B04 ngày 04/01, cùng Châu đối chiếu B05–B06 trước 07/01/2027.

Các đường dẫn API nghiệp vụ dùng tiền tố `/api/v1`. Xem [cách kiểm tra trên MySQL riêng](../04-phan-cong.md#kiem-tra-lai).

</details>

## Kết quả chịu trách nhiệm tại CNM-be

Định tuyến cục bộ, bộ nhớ tiêu chí, RAG kết hợp, ngưỡng từ chối, giới hạn thời gian, đo chất lượng và đóng gói bản nộp.

**Điều kiện nghiệm thu chung** — B04 có bộ đo độc lập, Hit@4, độ đúng, p95, tỷ lệ dự phòng. Đơn riêng không phát sinh cuộc gọi AI.

### Nhánh và commit của Trần Văn Thọ Khang trên CNM-be

Dùng `featurebe/thokhang-<chucnang>`. Giữ phần `featurebe/thokhang-` khi đổi việc. Viết liền tên chức năng bằng chữ thường không dấu, ví dụ `truyhoi`, `tuvan`, `hotro`.

Mỗi commit bắt đầu bằng đúng tên nhánh, theo sau là `: ` và nội dung đã làm. Ghi mã yêu cầu ở phần báo cáo và mô tả PR. [Xem quy ước Git](../09-quy-uoc-git.md).

Xem trước mẫu tại gốc repo bằng lệnh sau.

```powershell
node tools/nhom-git.mjs mau thokhang phienchat "Thêm API phiên chat và lưu tin nhắn theo chủ phiên"
```

## Đầu vào và người cần phối hợp

MH cấp chính sách phiên. NH và DH giao phạm vi hiển thị, thông số, cỡ. NC duyệt FAQ. CH giao hàm tra đơn theo chủ. Điều phối xác nhận giờ nộp và tài khoản thử.

<a id="pham-vi"></a>

## Việc phải giao tại BE

Ngày cạnh mã là lịch gốc. Phần in đậm ghi [tiến độ ngày 01/01/2027](#hien-tai). Ô đánh dấu dành cho thành viên tự xác nhận sau khi có minh chứng.

- [ ] **BE-TK-1 · 19–22/12** — **Đã có API, MySQL, scheduler và worker. Cần xác nhận lại B03 khi dựng máy mới.** Đối chiếu B01 và B03 khi dựng máy mới. Dựng MySQL riêng theo [hướng dẫn](../10-cai-dat-mysql.md), cùng MH kiểm tra 23 bảng nền và các migration, kiểm FULLTEXT và truy vấn cosine trên JSON. Thử một lượt tạo vector và sinh bằng dữ liệu giả, kiểm hạn mức và cờ tắt.
- [ ] **BE-TK-2 · 23–26/12** — **Đã có 147 nguồn công khai hợp lệ, 8 nháp và 1 cảnh báo cỡ khung.** Đối chiếu SKU với [hồ sơ hãng](../chat/RAG_MANUFACTURER_REVIEW.md), xử lý cảnh báo khung 50 và duyệt từng bản đủ căn cứ.
- [ ] **BE-TK-3 · 27–30/12** — **BE #59 đã sửa luồng phụ kiện, 191/192 ca truy hồi đạt. Còn R075.** [Xem kết quả](#hien-tai). Tiếp tục tra đơn riêng, lọc SQL cùng SKU, tìm từ khóa và ngữ nghĩa, kiểm lại nguồn và giá.
- [ ] **BE-TK-4 · 31/12–02/01** — **Đã có phiên và lịch sử. Tạm hoãn K12-11 cùng nhóm A13.** Khóa lượt trùng, giới hạn tốc độ, xử lý khi nhà cung cấp lỗi. Khi mở lại phạm vi nhân viên, kiểm phân quyền quản trị phiên và tiếp quản.
- [ ] **BE-TK-5 · 25/12–07/01** — **Còn nghiệm thu độc lập B04 và chốt bản trình diễn B06.** Giữ riêng 20 câu độc lập do Đức Huy và Châu quản lý. Khóa cấu hình, đo và gửi kết quả 04/01. Kiểm cặp commit, PDF, cách dựng, nguồn gốc và trạng thái nộp B05–06 cùng Châu.
- [ ] **BE-TK-6 · 25/12–04/01** — **Đạt 40/40 kịch bản tư vấn. Cần đo lại p95 của truy vấn SKU.** Tách tra cứu cục bộ và RAG, giữ bộ lọc nhiều lượt, gọi `ProductCatalog::candidateVariants` của Huỳnh, kết hợp tìm kiếm, xác minh nguồn và SKU, đặt giới hạn từng bước. Khóa dữ liệu đo trước điều chỉnh, ghi phiên bản, chi phí và tỷ lệ rút gọn. Làm theo tài liệu 06.

## Trách nhiệm đối chiếu với Word

Các mã dưới đây là trách nhiệm tổng thể của Trần Văn Thọ Khang qua cả hai repo. Ghi quy tắc dữ liệu và quyền. Với chức năng thuần hiển thị, dẫn PR giao diện và ghi lý do không cần API mới.

| Nhóm | Dòng nhận chính | Hạn kiểm chung |
| --- | --- | --- |
| K12 · Chatbot tư vấn | Toàn bộ 11 dòng | 02/01 |
| A13 · Quản lý chatbot | Toàn bộ 5 dòng | 02/01 |

<a id="tu-kiem"></a>

## Tình huống phải tự kiểm

- [x] **BE-TK-3, 5 · Hồi quy sau #39** — Thử ngược hai mẫu Revolt, sai năm và thị trường Escape 3 ở cả hai nhánh truy hồi. Kiểm 1m7, 1m70, 170,5 cm, nhãn M, cỡ giao nhau, không có khung và nguồn hết hạn. Ghi riêng kết quả nháp, công khai và khung trả về.

- [ ] **BE-TK-T1** — Thu hồi nguồn hoặc đổi giá lúc trả lời, không trích bản cũ hay đề xuất xe vượt trần.
- [ ] **BE-TK-T2** — Khách A không xem được đơn B, kiểm số cuộc gọi đến model bằng 0 cho luồng đơn riêng.
- [ ] **BE-TK-T3** — Nguồn có chỉ thị lạ bị chặn, thiếu nguồn được nêu rõ và lỗi API không làm mất lịch sử.

- [ ] **BE-TK-T4** — Chạy B04 trên tập độc lập, không đưa đơn riêng ra dịch vụ AI, thử nguồn thu hồi, hết hàng và quá thời gian. Đính kèm số mẫu và số lỗi từng chỉ tiêu.

**Bằng chứng cần có** — Biên bản thử MySQL, FULLTEXT, cosine và chế độ chỉ từ khóa và phiên bản dữ liệu, test policy, bảng so sánh Hit@4, căn cứ, p95 và chi phí, log đã làm sạch, cặp SHA nộp và tình trạng bàn giao.

**Phần đưa vào báo cáo chung** — Mô tả kho nguồn, chọn đoạn, cơ chế ngăn lộ đơn, kết quả đánh giá và giới hạn. Tổng hợp cặp commit, cách dựng lại và biên bản bàn giao với NC. Gửi bản đầu cho NC trước 31/12, bổ sung kết quả thực trước 05/01. Phần viết chung giữa hai phiếu chỉ cần gửi một lần.

<a id="bao-cao"></a>

## Báo cáo cá nhân bắt buộc sau mỗi lần hoàn thành

**Kết quả hiện tại** · [Kiểm tra chung ngày 01/01/2027](#hien-tai). Các dòng kiểm tra chung do người rà soát ghi. Thành viên bổ sung kết quả tự kiểm và người duyệt xác nhận riêng.

Dòng **Kiểm tra chung** ghi nhận kết quả sau tích hợp. Các dòng cũ giữ nguyên bối cảnh khi thành viên tự kiểm. Phần xác nhận ở cuối phiếu dành cho người thực hiện và người duyệt.

Cập nhật ngay trong PR của repo này. Ghi mã việc ở trên và mã dòng Word tương ứng. Mỗi lần giao thêm một dòng mới, giữ lại lịch sử cũ. Nếu bị chặn, ghi việc đang chờ, người hỗ trợ và thời điểm kiểm tra lại. Không đưa khóa dịch vụ, dữ liệu riêng hay thông tin thẻ vào minh chứng.

| Ngày và giờ | Mã việc và yêu cầu | Đã làm gì, tệp thay đổi | PR hoặc SHA BE | Phiên bản FE đã ghép | Kết quả, bằng chứng | Còn vướng và hạn |
| --- | --- | --- | --- | --- | --- | --- |
| 01/01/2027 (UTC+7) | Kiểm tra chung · BE-TK · K12-04, K12-05, K12-07, B04 | [Rà soát sau merge](#hien-tai) | `7abc19e` | `e0b9385` | Truy hồi 191/192, tư vấn 40/40, vector 147/147. Đổi sang phụ kiện đúng. | R075, đo tải và chấm độc lập trước 04/01. |
| 31/12/2026 (UTC+7) | Kiểm tra chung · BE-TK | [Sau khi ghép PR #38](#kiem-tra-3112) | `a6e655f` | `91af4a5` | Đã sửa 6 ca, 137 vector sẵn sàng. 31d công khai đạt 96/100, tư vấn 55/55 lượt. | Xác minh 4 nguồn, tra tiền tố, làm API nhân viên và B04. |
| 31/12/2026 (UTC+7) | BE-TK · K12-04, K12-05, K12-07 | Sửa nhận diện màu và cập nhật bộ chấm theo danh mục #49. [Kết quả](#ket-qua-58) | `featurebe/thokhang-fixbugrag` trên nền `ba03978`, chưa commit | Không đổi FE | Đã sửa 6/6 ca. Xem trước đạt 100/100 câu và 55/55 lượt. Kiểm thử tích hợp đạt 4/4, dùng mô phỏng. | Còn 4 câu thiếu nguồn công khai. Chưa đo Gemini trực tiếp. |
| 30/12/2026 (UTC+7) | Kiểm tra chung · BE-TK · K12, A13, B03, B04 | [Đối chiếu sau merge](#kiem-tra-3012) | `4dd5d5a` | `77d0f7e` | Laravel đạt 1.085/1.091. Sáu ca trượt khi dùng danh mục mới. Trên máy cũ 31d đạt 96/100 câu truy hồi. | Lập bộ đề theo phiên bản và chạy lại. Chưa có luồng nhân viên thật. |
| 19/12/2026 14:50 | BE-TK-1 · Nền tảng cho K12-02 đến K12-07 | Thêm [Docker development](../../compose.dev.yaml), [cấu hình RAG](../../api/config/rag.php), [EmbeddingService](../../api/app/Services/Rag/EmbeddingService.php) và lệnh `rag:embed`. Tách cấu hình PHPUnit | Chưa commit, nhánh `featurebe/thokhang-chatbot` | Chưa ghép FE, thử qua CLI | 23 test đạt, 72 lần kiểm tra. Pint đạt 34 tệp. API và MySQL báo healthy | Trước 22/12 cần thử dịch vụ thật với dữ liệu giả, kiểm hạn mức, truy hồi và sinh câu. Chưa nghiệm thu K12 |
| 25/12/2026 · **Kiểm tra chung** | BE-TK-1, 3, 5 · B03, K12 | Nền Docker và embedding `714a440`. Kiểm tra lại bộ thử chung | `7dcdc53` | `7954182` | 19/19 bài embedding mô phỏng, 3/3 health đạt. Chat trả 404 | Sửa môi trường thử, nạp nguồn và mở phiên |
| 27/12/2026 · **Kiểm tra chung sau 6 PR** | BE-TK-1 đến BE-TK-6 · K12, A13, B01, B03–B06 | [BE #22, kiểm tra phục hồi, migration và tiến trình nền](#sau-6-pr) | `d6ff801` | `c274890` | 3 ca dữ liệu đạt. 36 sản phẩm và 120 SKU, migration thư đã chạy. | Chạy worker và scheduler, ghép chat và đo B04. |
| 27/12/2026 · Kiểm tra nhánh | BE-TK-2, BE-TK-4 · K12-09, K12-10, một phần K12-01 | [Phiên, tin nhắn và model nguồn](../chat/CHAT_IMPLEMENTATION_PLAN.md) | `featurebe/thokhang-phienchat` trên nền `c64a506`, chưa commit riêng | FE `035a7f0` chưa ghép | PHPUnit 495/495, Pint đạt, [Newman 20/20](../chat/CHAT_TEST_REPORT.md) | Nối FE, hoàn thiện nhập tri thức, RAG và A13 trước khi duyệt. |
| 27/12/2026 · Giai đoạn 2 | BE-TK-2, một phần BE-TK-3 và BE-TK-5 | [Kho tri thức](../chat/RAG_KNOWLEDGE_BASE.md), nhập có phiên bản, duyệt, thu hồi, tìm kiếm và đo trên tập phát triển | `featurebe/thokhang-khotrithuc` từ `8a0195c`, chưa commit | Chưa nối FE | [526/526 ca BE, 16/16 câu đúng nguồn và 4/4 trả rỗng](../chat/RAG_KNOWLEDGE_TEST_REPORT.md) | Cần duyệt bản nháp, bổ sung bảng cỡ chính thức, ghép SKU và đánh giá độc lập. |
| 28/12/2026 · [Tổng hợp từ mã và kiểm thử](#moc-2812) | BE-TK-2, 4, 5 · K12, B04 | Ghi nhận mã ghép chính thức cho hai phần đã báo cáo ngày 27/12. Kiểm lại API và thử duyệt, thu hồi FAQ. | [#26](https://github.com/ThoKhang/CNM-be/pull/26) · `7fc40ba` | FE `cdebafb` + sửa cục bộ | 13 ca phiên, 19 ca văn bản và 12 ca kho đạt. Tập phát triển chưa thay cho kiểm định. | 29–30/12 nối SKU, nguồn và tra đơn. |
| 28/12/2026 · [Tổng hợp từ mã và kiểm thử](#moc-2812) | BE-TK-1, 2 · dữ liệu showroom | Thêm [ShowroomBikeSeeder](../../api/database/seeders/ShowroomBikeSeeder.php), ảnh, năm GLB và sáu SKU. Giữ giá, tồn và trạng thái khi nạp lại. | `7fc40ba` + thay đổi cục bộ | FE `cdebafb` + sửa cục bộ | 41 sản phẩm, 126 SKU, 735 đơn vị tại lần nạp. 5/5 GLB đọc được qua HTTP. | Chia sẻ seeder cùng các tệp, nạp nháp và kiểm 5 nguồn còn thiếu. |
| 28/12/2026 · Giai đoạn 2.1A | BE-TK-1, 2, 5 · K12 | Bổ sung metadata theo phiên bản, đối chiếu hồ sơ hãng, chặn bảng cỡ thiếu tài liệu, [kiểm tra kho](../../api/app/Console/Commands/AuditKnowledge.php) và lịch nhập nháp từ danh mục. | `featurebe/thokhang-khotrithuc` trên nền `1d4da6f`, chưa commit | Chưa nối FE | [41/41 bài kho, 604/604 bài BE](../chat/RAG_KNOWLEDGE_TEST_REPORT.md). Đã khắc phục thiếu 5 nguồn 3D. 55/55 nguồn có metadata và đều ở v1. | 29–30/12 kiểm thông số và cỡ xe, duyệt từng nguồn đủ căn cứ. |
| 28/12/2026 · Rà soát 2.1A | BE-TK-2, 5 · K12 | Sửa đồng bộ khi lỗi FAQ, mã nguồn dài, tra cỡ sau đổi slug, kiểm tra khung và mã trích dẫn. Thêm `--strict` và `--redraft`. | Nền `7ea3510` kèm sửa đổi cục bộ | Không đổi FE | [51/51 bài RAG, 614/614 bài backend](../chat/RAG_KNOWLEDGE_TEST_REPORT.md). Không đổi cấu trúc DB. | 29–30/12 kiểm tài liệu hãng, rà lại từng phiên bản trước khi duyệt. |
| 28/12/2026 · Rà soát 2.1A lần hai | BE-TK-2, 5 · K12 | Kiểm lại nguồn khi đọc và duyệt, loại nháp lệch, chặn trường JSON trùng, kiểm đáp án trước khi đo, cải thiện truy hồi khi nhiều đoạn bị lặp. | Nền `8b38dc1` kèm sửa đổi cục bộ | Không đổi FE | [64/64 ca RAG, 627/627 ca backend](../chat/RAG_KNOWLEDGE_TEST_REPORT.md). Hai kết nối MySQL xác nhận bỏ nội dung cũ khi xe vừa ẩn. | 29–30/12 đối chiếu nguồn hãng, phối hợp Châu kiểm các FAQ trước khi duyệt. |
| 29/12/2026 · **Kiểm tra chung** | BE-TK-1 đến BE-TK-6 · rà soát | [ChatMessageService.php](../../api/app/Services/Chat/ChatMessageService.php) · Đã lưu được tin khách và lập chỉ mục nháp. Chưa có nguồn công khai, câu trả lời thật, tiếp quản và worker thường trực. | [fe99596](https://github.com/ThoKhang/CNM-be/commit/fe9959600ddc2d364440930539d4f5fe98069aac) | [e2af8a5](https://github.com/ThoKhang/CNM/commit/e2af8a54a985834b8c74ed9f3afad81cc92cdab7) | [Kết quả kiểm tra](#kiem-tra-3112) · Pint đạt 268 tệp. PHPUnit đạt 644/644 test với 7.224 lần xác nhận trên MySQL tạm. | Bổ sung worker, duyệt dữ liệu, nối phản hồi và chuẩn bị kiểm định B04. 31/12 · tích hợp, 04/01 · B04 |
| 29/12/2026 · 2.1B.1 và 2.1B.2 | BE-TK-2, 3, 5 · K12 | Đối chiếu 24 xe, 12 phụ kiện. Gắn thông số theo phiên bản, tra cỡ theo cm và chặn câu hỏi nhắc sai mẫu. | `featurebe/thokhang-khotrithuc`, nền `2c60603` kèm thay đổi cục bộ | Không đổi FE | [Kiểm thử](../chat/RAG_KNOWLEDGE_TEST_REPORT.md) · 649/649 ca, 7.405 lần xác nhận. Pint đạt 269 tệp. | Đối chiếu phiên bản với SKU thực, bổ sung 19 hồ sơ và 12 bảng cỡ còn thiếu, duyệt từng nguồn trước B04. |
| 29/12/2026 · **Sau merge** | BE-TK-1, 2, 3, 5, 6 · K12 | Đã ghép cấu hình hãng, bảng cỡ và mở rộng đánh giá. Rà soát truy vấn ngoài tập phát triển và image cũ. | [#39](https://github.com/ThoKhang/CNM-be/pull/39) · `668fa96` | FE `9e91b50`, chat vẫn mẫu | 653/653 ca, Pint 273 tệp trên image có GD, 67 mã nháp. | [Chặn sai bản và sửa nhận chiều cao](#sau-merge-2912), kiểm lại GD và chuẩn bị B04. |
| 29/12/2026 · **Củng cố 2.1B** | BE-TK-3, 5, 6 · K12 | Sửa đối chiếu mẫu, phiên bản, thông số và chiều cao. Thêm 90 câu phát triển, kiểm kết quả hạng 1 và ca từ chối. | Nền `159ab47`, thay đổi cục bộ | Không đổi FE | [Kết quả](../chat/RAG_KNOWLEDGE_TEST_REPORT.md) · 663/663 ca, 8.181 lần xác nhận, Pint 276 tệp. | Đối chiếu SKU, duyệt từng nguồn đủ căn cứ, tích hợp truy vấn sản phẩm và giữ riêng B04. |
| 29/12/2026 · **2.1B.3** | BE-TK-2, 3, 5, 6 · K12 | Đối chiếu 7 xe, 12 phụ kiện, bổ sung 12 bảng cỡ. Kiểm mã hãng và tách gợi ý khỏi dữ kiện hãng. Thêm 60 câu. | `featurebe/thokhang-rag` · nền `a68fc6f`, thay đổi cục bộ | Không đổi FE | [Kết quả](../chat/RAG_KNOWLEDGE_TEST_REPORT.md) · 669/669 ca, 9.177 lần xác nhận, Pint 277 tệp. | Xác minh Domane 50 và Diverge 49 với Đức Huy, duyệt từng bản và ghép truy vấn SKU. |
| 29/12/2026 · **2.1C** | BE-TK-2, 3, 5 · K12 | Thêm 42 FAQ, 34 hướng dẫn có nguồn và 200 câu thử. Chỉnh tìm kiếm bài, thêm tùy chọn `--top1`. | `featurebe/thokhang-rag` · nền `9a8eb26`, thay đổi cục bộ | Không đổi FE | [Kiểm thử](../chat/RAG_KNOWLEDGE_TEST_REPORT.md) · 674/674 ca, 9.796 lần xác nhận, Pint 280 tệp. | Châu và nhóm rà các luồng, Đức Huy kiểm cấu hình thực tế, Khang ghép bộ lọc SKU cùng Huỳnh. |
| 29/12/2026 · **Giai đoạn 3** | BE-TK-3, 4, 6 · K12 | Tư vấn theo SKU, 3D, bảng cỡ, tra đơn, phiên bản bộ lọc và lịch sử. | `featurebe/thokhang-rag` · nền `3984c04`, thay đổi cục bộ | Không đổi FE | [Kiểm thử](../chat/CHAT_TEST_REPORT.md) · 686/686 ca, 10.621 lần xác nhận, Pint 288 tệp | Xác nhận dữ liệu với Huỳnh và Đức Huy, duyệt nguồn, thử lại truy vấn công khai. |
| 29/12/2026 · **3.1A và 3.1B** | BE-TK-3, 5, 6 · K12 | Chuẩn hóa tiếng Việt, hiểu người được tặng xe, phân biệt sở thích và loại trừ, hỏi lại theo thẻ gần nhất, chấm điểm có giải thích. | `featurebe/thokhang-rag` · nền `3984c04`, thay đổi cục bộ | Không đổi FE | [Kiểm thử](../chat/CHAT_TEST_REPORT.md) · 698/698 bài, 11.407 lần xác nhận. Đối chiếu 240 tổ hợp, Pint 293 tệp. | Duyệt nguồn đủ căn cứ, đối chiếu mục đích đi học kết hợp đi tour, kiểm điểm với tập giữ riêng. |
| 29/12/2026 · **3.1C** | BE-TK-2, 3, 5, 6 · K12 | Rà 155 nguồn, phân loại theo căn cứ, thử duyệt và thu hồi. Kiểm 21 bảng cỡ, chặn nhầm chủ đề khi thiếu bài, hỏi lại điều kiện thị trường. | `featurebe/thokhang-rag` · nền `a97b766`, thay đổi cục bộ | Không đổi FE | [Kiểm thử](../chat/RAG_KNOWLEDGE_TEST_REPORT.md) · 706/706 bài BE, 12.262 lần xác nhận. Pint 296 tệp. | Còn 69 mã cần kiểm, 5 minh họa. Admin chưa công bố. Chuẩn bị bộ đánh giá độc lập. |
| 29/12/2026 · **3.1D** | BE-TK-3, 5, 6 · K12 | Khóa đề nội bộ, đo 100 câu và 55 lượt tư vấn. Chặn nhầm thị trường Nhật, thông tin khách khác, tra đơn bằng FAQ và nhầm chất liệu. Giữ đúng màu và cỡ sau khi tra SKU. | `featurebe/thokhang-rag` · nền `a97b766`, thay đổi cục bộ | Không đổi FE | [Kết quả](../chat/CHAT_BENCHMARK.md) · 714/714 bài BE, 12.390 lần xác nhận. Pint 303 tệp. | 28 câu lệch khi xem trước. Chưa có nguồn duyệt thật. Đề B04 giữ riêng. |
| 29/12/2026 · **3.1E** | BE-TK-3, 5, 6 · K12 | Khắc phục 28 ca trên bộ 3.1D. Đọc chiều cao bằng chữ, đối chiếu cỡ bánh và loại bơm, lọc chủ đề FAQ. Bổ sung 60 câu hồi quy và thử thêm 20 cách diễn đạt. | `featurebe/thokhang-rag` · nền `a97b766`, thay đổi cục bộ | Không đổi FE | [Kiểm thử](../chat/CHAT_TEST_REPORT.md) · 720/720 bài BE, 12.670 lần xác nhận. Pint 304 tệp. | Chưa có nguồn duyệt thật. Không dùng các bộ đã sửa theo để công bố độ chính xác trên người mới. |
| 29/12/2026 · **Rà soát sau BE #44** | BE-TK-1 đến BE-TK-6 | Đã ghép #40 và #44. Sửa lỗi thời gian ShoppingAdviceTest trước, sau đó xử lý worker, duyệt nguồn và tiếp quản chat. | [96a3c46](https://github.com/ThoKhang/CNM-be/commit/96a3c46) | [2c1e769](https://github.com/ThoKhang/CNM/commit/2c1e769) | 45/46 ca của các lớp kiểm thử bên dưới đạt trên MySQL thử. [Chi tiết và cách kiểm](#hien-tai) | Khang sửa test và Docker. Đức Huy xác minh khung 50, Huỳnh đối chiếu SKU, Châu cùng Đức Huy giữ B04, Minh Huy thử thư. |
| 29/12/2026 · **Sửa kiểm thử tư vấn** | BE-TK-3, BE-TK-5 | Đồng bộ giờ trong hai lớp kiểm thử, thêm ca kiểm ngày tạo và cập nhật. Thử riêng hai bảng cỡ rồi hoàn tác. | `featurebe/thokhang-rag` trên nền `ae63998`, chưa commit | FE `8d00f3c` chỉ đối chiếu mã, chưa ghép chat | [Hai lượt 771/771 và kết quả tư vấn](#hien-tai) | Huỳnh và Đức Huy rà bảng cỡ trước khi admin duyệt. Đo lại trên kho công khai trước 02/01. |
| 29/12/2026 · **3.2A và 3.2B** | BE-TK-2, 3, 5, 6 | Cập nhật phiếu, chặn duyệt sai bản, duyệt theo đợt, kiểm lại API khách và lọc nhầm chủ đề. | `featurebe/thokhang-rag` nền `ae63998`, chưa commit | FE `8d00f3c` đối chiếu 162 ca Node | [Kết quả 120 nguồn](../chat/benchmark-32.json) và [cách tái hiện](../chat/RAG_RELEASE_32.md) | 30 mã cần xác minh, 5 minh họa. Chưa chốt B04. |
| 29/12/2026 · **3.2C** | BE-TK-2, 3, 5, 6 | Đối chiếu 20 mã, duyệt 17 trên local. Bổ sung giới hạn và hạn rà soát, chặn lấy nhầm bài, khóa bộ 32 câu. | `featurebe/thokhang-rag` nền `ae63998`, chưa commit | Không đổi FE | [Căn cứ từng mã](../chat/RAG_REVIEW_32C.md), [kết quả](../chat/benchmark-32c.json) | Còn 13 mã chờ, 5 xe minh họa. Chưa đánh giá B04. |
| 29/12/2026 · **4A và 4B** | BE-TK-2, 3, 5 | Thêm bộ xử lý Gemini, bảng vector, chặn tác vụ lặp và kiểm kê không gọi ngoài. | `featurebe/thokhang-gemini` nền `03a6aa2`, chưa commit | Không đổi FE | [Cách chạy](../chat/GEMINI_EMBEDDING_4AB.md) | Chưa có kết quả API thật, chưa ghép truy hồi ngữ nghĩa. |
| 30/12/2026 · **4C.2** | BE-TK-2, 3, 5 | Thử Gemini trên 8 bài công khai, so thứ hạng và ghi độ trễ. | `featurebe/thokhang-gemini` nền `42076f8` | Không đổi FE | [Báo cáo](../chat/GEMINI_PILOT_4C2.md) | Cần kiểm soát hạn mức và kiểm tra câu ngoài mẫu. |
| 30/12/2026 · **4C.3** | BE-TK-2, 3, 5 | Thêm ngân sách theo phút và 24 giờ, tạo theo lô, hỗ trợ mở lại và bỏ qua vector hợp lệ. | `featurebe/thokhang-gemini` nền `42076f8` | Không đổi FE | [Cách vận hành](../chat/GEMINI_BATCH_4C3.md) | Còn 121 đoạn, cần theo dõi ngân sách khi mở rộng. |
| 30/12/2026 · **4C.4** | BE-TK-2, 3, 5 | Lập đủ 137 vector trên máy thử, kiểm dấu phiên bản và chấm 150 câu bằng Gemini. | `featurebe/thokhang-gemini` nền `42076f8` | Không đổi FE | [Kết quả](../chat/GEMINI_CORPUS_4C4.md) | Làm 4D, kiểm bằng chứng cho thông số kỹ thuật và phân biệt bài gần nghĩa. |
| 30/12/2026 · **4C.5** | BE-TK-2, 3, 5 | Kiểm chứng nguồn, chấm thêm 150 câu và phát lại 300 câu. | `featurebe/thokhang-gemini` nền `42076f8` | Không đổi FE | [Báo cáo](../chat/GEMINI_EVIDENCE_4C5.md) | Thử 4D và kiểm lại trên bộ chưa dùng để chỉnh quy tắc. |
| 30/12/2026 · **4D** | BE-TK-2, 3, 5 | Triển khai truy hồi ngữ nghĩa, xác nhận lại trích dẫn và thử qua API quản trị, CLI. | `featurebe/thokhang-gemini` nền `42076f8` | Không đổi FE | [Hướng dẫn và 32 câu](../chat/SEMANTIC_SEARCH_4D.md) | Đánh giá tìm kiếm kết hợp ở 4E. |
| 30/12/2026 · **4E** | BE-TK-2, 3, 5 | Gộp thứ hạng từ khóa và ngữ nghĩa, kiểm nguồn theo lô, thử 34 câu và sửa H008. | `featurebe/thokhang-gemini` nền `42076f8` | Không đổi FE | [Thiết kế và hướng dẫn](../chat/HYBRID_SEARCH_4E.md) | Đo lại cả bộ và kiểm định độc lập. |
| 30/12/2026 · **Kiểm định 4E** | BE-TK-2, 3, 5 | Sửa xác nhận mẫu, cỡ và ý định. Bổ sung 12 câu A, kiểm hành động, trường và thời điểm có đủ lượt. | `featurebe/thokhang-gemini` nền `42076f8` | Không đổi FE | [Kiểm định 4E](../chat/KIEM_DINH_4E.md) | Đã đo trực tiếp trọn bộ H ở lượt sau. |
| 30/12/2026 · **4E trực tiếp** | BE-TK-2, 3, 5 | Kiểm đủ 34 câu, sửa vật liệu khung và phuộc, kiểm cả hành động và tập trường. | `featurebe/thokhang-gemini` nền `42076f8` | Không đổi FE | [Kết quả](../chat/verified-4e.json) | Cần đo độ ổn định kết nối ở mức chờ mặc định. |
| 30/12/2026 · **4E.1** | BE-TK-2, 3, 5 | Đổi hạn mức theo ngày, xử lý gián đoạn, kiểm tra tải đồng thời và sửa T009. | `featurebe/thokhang-gemini` nền `42076f8` | Không đổi FE | [Cách đo](../chat/ON_DINH_4E1.md) | Đo toàn luồng khi ghép bước sinh. |
| 30/12/2026 · **5** | BE-TK-2, 3, 5 | Sinh câu có nguồn, kiểm đầu ra, ghép phiên có xác nhận, chia ngân sách theo tác vụ. | `featurebe/thokhang-gemini` nền `42076f8` | Chưa sửa React | [Cách chạy](../chat/SINH_CAU_TRA_LOI_5.md) | Hoàn thiện ngữ cảnh trước khi ghép UI. |
| 30/12/2026 · **6A và 6B** | BE-TK-2, 3, 5 | [Bộ nhớ nhu cầu theo phiên](../chat/BO_NHO_HOI_THOAI_6AB.md), khóa khi ghi, lịch dọn, xóa ngữ cảnh, giữ thứ tự thẻ | `featurebe/thokhang-gemini`, chưa tạo PR | Chưa ghép | HTTP 4 lượt, xóa riêng, xung đột 409, 120 tổ hợp thay tiêu chí | Giải tham chiếu 6C, đo B04 |
| 30/12/2026 · **6C** | BE-TK-3, 5, 6 | [Hỏi tiếp theo vị trí](../chat/THAM_CHIEU_SAN_PHAM_6C.md), SKU, cỡ và nguồn, duy trì danh sách gốc | `featurebe/thokhang-gemini`, chưa tạo PR | Chưa ghép | HTTP 9 lượt, 18 tin. Kiểm tra nguồn hết hiệu lực, thẻ ẩn, hai tab và nhiều phiên | 6D và B04 |
| 30/12/2026 · **6D** | BE-TK-3, 5, 6 | [Chuyển chủ đề](../chat/CHUYEN_CHU_DE_6D.md), tìm lại theo bộ lọc, đổi mẫu và người lái | `featurebe/thokhang-gemini`, chưa tạo PR | Chưa ghép | 9 lượt HTTP. Kiểm tra nhóm hết hạn, nguồn thu hồi, đổi giá, hết hàng, hai tab và gửi lại | 6E và B04 |
| 30/12/2026 · **6E** | BE-TK-2, 3, 5, 6 | [Truy hồi theo mẫu và nhu cầu](../chat/TRUY_HOI_THEO_NGU_CANH_6E.md), so sánh, hướng dẫn dòng xe và bảng cỡ | `featurebe/thokhang-gemini`, chưa tạo PR | Chưa ghép | 9 lượt HTTP. Kiểm 198 giá trị và 66 lượt tại máy | 6F và B04 |
| 30/12/2026 · **6F** | BE-TK-3, 5, 6 | [Kiểm định hội thoại, nhật ký và quyền](../chat/KIEM_DINH_HOI_THOAI_6F.md) | `featurebe/thokhang-gemini` trên nền `82ae483`, thay đổi cục bộ | Chưa ghép | 40 lượt trong một phiên, hai lần đo 50 lượt HTTP | Ghép React, tiếp quản, B04 và đo dịch vụ thật |

### Nhật ký kiểm thử trên BE

Ghi rõ API, vai trò, DB và trạng thái ban đầu. Chạy lại với dữ liệu thật trong môi trường thử nghiệm sau khi ghép hai repo. Ghi “mô phỏng” nếu còn dùng mock.

| Mã test và ngày | Điều kiện và thao tác hoặc lệnh | Mong đợi | Thực tế | Đạt, lỗi hoặc chưa chạy | Link bằng chứng |
| --- | --- | --- | --- | --- | --- |
| K12-04 · R075 · 01/01/2027 | Chạy bộ công khai 31d với cỡ 50 của Domane | Có nguồn đúng SKU để trả lời | Chưa có nguồn hợp lệ, bộ đạt 99/100 | Chờ chứng từ | [Kiểm tra chung](#hien-tai) |
| K12 và B04 · 31/12/2026 | Đo 31d công khai rồi xem trước trên cùng dữ liệu | Giải thích chênh lệch theo mã nguồn | 96/100 và 100/100, R006, R014, R017, R075 chưa có nguồn công khai | Còn 4 câu | [Kết quả chung](#kiem-tra-3112) |
| BE-TK-1 · 19/12 | `docker compose exec api php artisan test --filter=EmbeddingServiceTest`. HTTP mô phỏng, không ghi DB | Nhận đúng vector 1.536 chiều. Chặn dữ liệu lỗi, thiếu khóa, sai model, hết thời gian. Xử lý HTTP 429 và lỗi mạng | 19 test đạt, 53 lần kiểm tra. Chưa đo dịch vụ thật | Đạt phần mô phỏng | [Mã kiểm thử](../../api/tests/Feature/EmbeddingServiceTest.php) và [cách chạy](../06-chatbot-rag.md#thu-embedding) |
| BE-TK-1 · 19/12 | Chạy Docker development, thêm tệp trên máy sau khi container đã chạy, kiểm tra `php artisan list` và `GET /api/v1/health` | Laravel nhận lệnh mới mà không cần build lại. Kết nối được MySQL | Thấy `rag:embed`, health trả `{"status":"ok"}`. Ba migration hạ tầng đã chạy | Đạt | [Cách dựng và kiểm tra](../../README.md) |
| BE-TK-T1 · 27/12 | Thay bản, hết hạn, thu hồi, đổi trạng thái danh mục, thay giá và tồn | Ngừng dẫn nguồn sai, không lưu giá hoặc tồn vào chỉ mục | Đạt ở lớp nguồn, chưa kiểm thẻ SKU khi sinh | Một phần | [KnowledgeBaseTest](../../api/tests/Feature/KnowledgeBaseTest.php) |
| BE-TK-T2 | — | — | — | Chưa chạy | — |
| BE-TK-T3 · 27/12 | Nguồn có chỉ dẫn lạ, thiếu chính sách hoặc thiếu bảng cỡ | Từ chối dữ liệu bất thường, trả rỗng khi thiếu căn cứ | Đạt trên tập phát triển, chưa thử lỗi nhà cung cấp trong hội thoại | Một phần | [Kết quả](../chat/RAG_KNOWLEDGE_TEST_REPORT.md) |
| BE-TK-T4 | — | — | — | Chưa chạy | — |
| BE-TK-1 · kiểm tra lại · 25/12/2026 | Chạy `EmbeddingServiceTest` và `HealthTest` trong môi trường thử | Health hoạt động, kiểm được các phản hồi embedding mô phỏng | 22/22 bài đạt, chưa gọi mô hình thật | Đạt phần nền | [EmbeddingServiceTest](../../api/tests/Feature/EmbeddingServiceTest.php) |
| BE-TK-1 · sau 6 PR · 27/12/2026 | Đối chiếu compose ps -a với lịch và dịch vụ | API, DB, worker và scheduler hoạt động | Chỉ có api và db trong Docker, chưa thấy service worker | Thiếu tiến trình trên máy thử | [Compose](../../compose.yaml#L90) |
| BE-TK-2 · 27/12/2026 | PHPUnit trên MySQL thử, hai vòng hoàn tác và chạy lại migration | Chỉ đúng chủ đọc được phiên, lịch sử không lặp, lọc được nguồn hợp lệ | 13 ca chat đạt, 223 lần xác nhận. Migration chạy hai chiều và đã cập nhật local | Đạt phần lưu trữ | [ChatSessionTest](../../api/tests/Feature/ChatSessionTest.php) |
| BE-TK-4 · 27/12/2026 | Collection, hai tài khoản, hai cookie và hai POST đồng thời | Không lộ lịch sử, chỉ ghi một tin cho một lượt | 10 yêu cầu và 20 lần xác nhận đạt. Hai POST cùng mã trả 201 và 200 cùng ID. Tài khoản khác nhận 404 | Đạt kênh khách, chưa thử tiếp quản | [Báo cáo HTTP](../chat/CHAT_TEST_REPORT.md) |
| BE-TK-2 · kho · 28/12/2026 | Nạp hai lần, chạy đánh giá bản nháp, duyệt rồi thu hồi một FAQ trên DB thử | Không lặp và không đọc được nguồn bị thu hồi | Lần hai thêm 0, 16/16 hạng đầu, 4/4 rỗng, đọc nguồn 404 → 200 → 404 | Đạt phần kho, chưa phải B04 | [Cách đánh giá](../chat/RAG_KNOWLEDGE_BASE.md) |
| BE-TK-1 · showroom · 28/12/2026 | Nạp sau bộ 36 mẫu, thử lại với giá và trạng thái đã sửa | Không trùng SKU, không ghi đè chỉnh sửa | Hai ca seeder đạt, kể cả hủy toàn bộ khi SKU thuộc xe cũ | Đạt trên DB thử | [Ca showroom](../../api/tests/Feature/ShowroomBikeSeederTest.php) |
| BE-TK-2 · nguồn xe · 28/12/2026 | So sánh `php artisan rag:index --dry-run` với `nguon_tri_thuc.ma_nguon` trên máy phát triển | Cả 5 mã xe đều có nguồn để duyệt | Đọc thử 55 nguồn, 0 lỗi. DB có 50 nguồn, thiếu đúng 5 mã xe 3D | Cần nạp nháp, chưa công bố nguồn nào | [Lệnh lập chỉ mục](../../api/app/Console/Commands/IndexKnowledge.php) |
| BE-TK-2 · 2.1A · 28/12/2026 | Kiểm lịch, chạy lại `rag:index`, `rag:audit` và `rag:evaluate --preview`. Thử hai tiến trình đồng thời trên DB riêng. | Nạp đủ, không trùng hoặc tự công khai | 55 mã, 55 đoạn, 0 lỗi đồng bộ. Đúng 16/16 nguồn đầu và 4/4 câu cần rỗng. Chỉ dùng nguồn công khai đạt 0/16 do chưa duyệt. | Đạt khâu chuẩn hóa, còn 24 cảnh báo thiếu bảng cỡ. | [Báo cáo](../chat/RAG_KNOWLEDGE_TEST_REPORT.md) |
| BE-TK-2, 5 · Rà soát lại · 28/12/2026 | `rag:audit --strict --json`, chạy ngẫu nhiên 51 ca, duyệt đồng thời trong DB riêng | Từ chối duyệt kép và báo thiếu dữ liệu trước công bố | Một lần duyệt thành công, một lỗi 409. Hai mẫu khác nhau đều được duyệt. Máy phát triển giữ nguyên 55 bản nháp. | Đạt ca kỹ thuật. Toàn bộ dữ liệu phát triển chưa sẵn sàng công khai. | [Các ca mới](../../api/tests/Feature/KnowledgeReadinessTest.php) |
| BE-TK-2, 5 · Đồng thời và toàn vẹn · 28/12/2026 | Hai tiến trình đọc và thu hồi, hai kết nối sửa danh mục lúc giao dịch mở, kiểm tệp đầu vào và bộ câu hỏi | Bỏ nguồn vừa thu hồi hoặc hết hạn. Từ chối đầu vào mơ hồ. | Tra đoạn trả `null`, tìm kiếm trả `[]` sau thu hồi. 8/8 tình huống danh mục đúng kỳ vọng. 13/13 bài kiểm thử mới đạt. | Kho phát triển còn 55 nháp, chưa thể nghiệm thu trả lời. | [Kiểm thử toàn vẹn](../../api/tests/Feature/KnowledgeIntegrityTest.php) |
| Tin nhắn · 29/12 | Gửi hai lần cùng UUID trong một phiên | Lưu một tin khách | 201 rồi 200, một dòng tin khách | **Đạt phần lưu** | [ChatMessageService.php](../../api/app/Services/Chat/ChatMessageService.php) · [Mốc kiểm tra](#hien-tai) |
| Tìm nguồn nháp · 29/12 | Chạy rag:evaluate --preview | Tìm đúng nguồn và xử lý câu không có đáp án | 16/16 có nguồn và 4/4 câu trống | **Đạt xem trước** | [06-chatbot-rag.md](../06-chatbot-rag.md) · [Mốc kiểm tra](#hien-tai) |
| Tìm nguồn công khai · 29/12 | Chạy rag:evaluate | Trả đúng nguồn đã duyệt | 0/16 có nguồn, 4/4 câu trống, mã thoát 1 | **Chưa đạt** | [06-chatbot-rag.md](../06-chatbot-rag.md) · [Mốc kiểm tra](#hien-tai) |
| BE-TK-2, 3, 5 · 2.1B.1 và 2.1B.2 · 29/12 | `rag:audit`, `rag:evaluate --preview` và `rag:evaluate` sau đồng bộ | Khớp nguồn, giữ cỡ giao nhau, từ chối sai mẫu và tách nháp khỏi dữ liệu công khai | 67 mã, 0 lỗi. Xem trước đúng 43/43 nguồn đầu và 7/7 câu rỗng. Công khai vẫn 0/43 có nguồn. | Đạt kiểm thử phát triển. Chưa nghiệm thu B04. | [Kiểm thử hãng và cỡ](../../api/tests/Feature/KnowledgeManufacturerTest.php) · [Phần còn thiếu](../chat/RAG_MANUFACTURER_REVIEW.md) |
| BE-TK-2, 5 · Sau merge 29/12 | Kiểm kho và 50 câu ở hai chế độ | Đo riêng nháp và công khai | 0 lỗi, 12 cảnh báo. Xem trước 43/43, 7/7 rỗng, p95 40,75 ms. Công khai 0/43, 7/7 rỗng. | Đạt tập phát triển, chưa công khai | [Lệnh đo](../../api/app/Console/Commands/EvaluateKnowledge.php) |
| BE-TK-3 · Sau merge 29/12 | Hỏi sai năm, sai thị trường, đổi tên hai mẫu Revolt. Duyệt thử Escape 3 trong giao dịch riêng. | Không trích sai cấu hình | Có thể lấy nhầm US 2024 hoặc mẫu đang chọn. Đã rollback DB thử. | **Lỗi truy hồi** | [Nhánh từ khóa](../../api/app/Services/Rag/KnowledgeSearch.php#L64) |
| BE-TK-3, 6 · Sau merge 29/12 | Câu chiều cao Escape 3 ngoài bộ phát triển | Nhận dạng cách viết phổ biến và cỡ khách đang hỏi | 170 cm có S, M. 170,5 cm có M. 1m7, 1,7 m và câu hỏi đích danh size M trả rỗng. | **Thiếu trường hợp** | [Đọc chiều cao](../../api/app/Services/Rag/KnowledgeSearch.php#L120) |
| BE-TK-1 · Sau merge 29/12 | Cùng PNG trên hai image và DB thử | Avatar 200, ảnh sản phẩm 201 | Image phát triển cũ 200 và 500. Image có GD 200 và 201. | Cần dựng lại máy phát triển | [Dockerfile](../../Dockerfile#L8) |
| BE-TK-3, 6 · Củng cố 2.1B · 29/12 | Chạy KnowledgeProductQuestionTest cùng toàn bộ BE trên MySQL riêng | Từ chối sai xe, năm và thị trường, đủ thuộc tính, đúng cỡ | Đạt 289 cặp tên và mẫu, 72 lượt kiểm biên. Đã chạy lại các lỗi ghi ở mốc sau merge. | Đạt trong phạm vi đã thử | [Kiểm thử](../../api/tests/Feature/KnowledgeProductQuestionTest.php) |
| BE-TK-5 · Củng cố 2.1B · 29/12 | Đo 140 câu, so nháp và nguồn duyệt thử | Kiểm dữ kiện cả khi đã lấy đúng nguồn | 88/88 nguồn hạng 1, 52/52 rỗng, 38/38 thông số, 37/37 tập cỡ, 9/9 cỡ hỏi. Đã rollback dữ liệu duyệt thử. | Đạt thử nghiệm. Kho thật chưa duyệt, còn 0/88 khi bỏ `--preview`. | [Báo cáo](../chat/RAG_KNOWLEDGE_TEST_REPORT.md) |
| BE-TK-2, 3 · 2.1B.3 · 29/12 | `rag:index --catalog` hai lượt, kiểm `rag:audit --json` | Không lặp bản, không suy khung thiếu | Thêm 31 bản nháp rồi 0 bản. 79 mã, 0 lỗi, 1 cảnh báo Domane 50. | Đạt nâng cấp, còn cảnh báo | [Dữ liệu nguồn](../chat/RAG_MANUFACTURER_REVIEW.md) |
| BE-TK-5, 6 · 2.1B.3 · 29/12 | Đo 200 câu trên nháp và sau khi duyệt thử 73 mã trong DB riêng | Đúng nguồn, thuộc tính, tập cỡ và cỡ hỏi trực tiếp | 129/129 nguồn đầu, 71/71 cần rỗng, 64/64 thông số, 52/52 tập cỡ và 17/17 cỡ hỏi. Đã rollback lượt duyệt. | Đạt tập phát triển, B04 chưa chạy | [Báo cáo](../chat/RAG_KNOWLEDGE_TEST_REPORT.md) |
| BE-TK-2, 3, 5 · 2.1C · 29/12 | Chạy `rag:index` hai lần rồi `rag:audit`, `rag:evaluate --preview --top1`. Duyệt thử và rollback trên MySQL riêng. | Nạp không trùng, đúng nguồn hạng 1 và từ chối khi thiếu bằng chứng. | Thêm 76 rồi 0 bản, 155 mã, 0 lỗi, 1 cảnh báo. Đúng 289/289 và rỗng 111/111. | Đạt ở kho thử, chưa công khai. | [Báo cáo 2.1C](../chat/RAG_KNOWLEDGE_TEST_REPORT.md) |
| BE-TK-3, 5, 6 · 3.1D · 29/12 | `chat:benchmark --check`, `--preview` và công khai. Giả lập 81 mã trên MySQL riêng rồi hoàn tác. | Chấm đúng phiên bản, trích dẫn, tập cỡ, mã SKU và ngữ cảnh thật qua từng lượt. | Sau sửa trên nháp đạt 72/100 và 40/40. Giả lập 81 mã đạt 50/100 và 40/40. Với 0 mã công khai đạt 20/100 và 36/40. | Chưa đạt mục tiêu truy hồi. | [Kết quả theo mã](../chat/benchmark-31d.json) |
| BE-TK-3, 5, 6 · 3.1E · 29/12 | [Lệnh chạy](../chat/CHAT_RETRIEVAL_31E.md) trên kho xem trước, 81 nguồn giả lập và 0 nguồn công khai. | Đúng hạng đầu, đúng trường và cỡ, không mượn bài sai khi thiếu nguồn. | Bộ 3.1D đạt 100/100, 70/100, 20/100 theo thứ tự. Bộ 3.1E đạt 60/60, 53/60, 24/60. Nhóm diễn đạt mới đạt 11/20 rồi 20/20 sau sửa trên nháp. | Đạt kiểm tra hồi quy. Đang chờ phê duyệt và đo độc lập. | [Dữ liệu](../chat/benchmark-31e.json) |
| BE-TK-3 · 29/12 | MySQL thử ngày 09/01/2027, tạo độ trễ hơn một giây trước khi nạp dữ liệu trên bản sao tạm. Kiểm tra đồng hồ sau nạp. | Không vi phạm ngày khi cập nhật xe hoặc SKU, đồng hồ MySQL trở về mặc định. | Tái hiện 4 lỗi trên mã cũ. Sau sửa hai lớp đạt 26/26, 1.632 lần kiểm tra. | Đạt trên bản thử | [Thiết lập chung](../../api/tests/Support/ShoppingTestCase.php) |
| BE-TK-3, 5 · 29/12 | MySQL thử, lần lượt duyệt hai bảng cỡ trong giao dịch. Chạy 3.1D không có `--preview` sau mỗi bước. | Chỉ gợi ý cỡ khi có đúng bảng đã duyệt. | 36/40 → 39/40 → 40/40, sau hoàn tác còn 0 nguồn đã duyệt. | Đạt trong mô phỏng, kho phát triển chờ duyệt | [Kết quả từng bước](#hien-tai) |
| BE-TK-2, 3, 5 · 29/12 | Kiểm MySQL thử và API admin, sau đó xác nhận 2 và 118 nguồn trên local | Không để mã bị giữ lọt ra khách. Sai phiên bản hoàn tác cả đợt. Thu hồi phải ngừng trích. | 780/780 ca backend, 13.599 lần kiểm tra. Pint đạt 312 tệp. Công khai đúng 120 mã, 17 câu thiếu nguồn. | Đạt phạm vi 3.2B local, chưa đạt toàn kho | [Bài kiểm](../../api/tests/Feature/KnowledgeReleaseTest.php) |
| BE-TK-2, 3, 5 · 3.2C | Thử MySQL riêng, kiểm HTTP local, đo 400 câu phát triển, 192 câu hồi quy và 40 kịch bản | Không nhầm bài phanh, không dùng cỡ chưa duyệt. Hết hạn phải chặn đọc và duyệt. | Backend 783/783 ca, 13.994 lần kiểm tra. Pint đạt 313 tệp. Công khai 188/192, xem trước 192/192, tư vấn 40/40. | Đạt phạm vi 137 mã. Còn 4 câu hồi quy thiếu nguồn. | [Ca kiểm](../../api/tests/Feature/KnowledgeReleaseTest.php) · [Bộ 32c](../../api/resources/evaluation/32c.json) |
| BE-TK-2, 3, 5 · 4A và 4B | MySQL thử riêng, rollback và tạo lại bảng, giả lập HTTP cho các đoạn. Kiểm kê DB local sau khi migrate. | Không lập chỉ mục nháp, không thay vector cục bộ hay trả kết quả hết hạn. | 76/76 ca embedding. 137 đoạn duyệt, 18 nguồn nháp. Bảng thật trống. | Đạt trong phạm vi giả lập. Chưa đánh giá chi phí, độ trễ và chất lượng Gemini. | [Ca Gemini](../../api/tests/Feature/GeminiEmbeddingServiceTest.php) · [Ca MySQL](../../api/tests/Feature/EmbeddingStoreTest.php) |
| BE-TK-2, 3, 5 · 4C.2 · 30/12/2026 | `rag:embedding-pilot` xem trước, rồi `--live --json` trên MySQL local. Thử lỗi bằng HTTP giả lập trên DB riêng. | Không ghi câu hỏi, dùng lại vector hợp lệ, dừng khi lỗi. | 8 vector, 24 câu đúng đầu, 4 câu ngoài mẫu. Đã chạy tiếp từ P26 và P27. | Đã đo đủ. Chưa có bộ lọc từ chối cho xếp hạng Gemini. | [Kết quả](../chat/benchmark-4c2.json) · [Kiểm thử](../../api/tests/Feature/EmbeddingPilotTest.php) |
| BE-TK-2, 3, 5 · 4C.3 · 30/12/2026 | `rag:embedding-batch --scope=huong_dan --limit=5 --live`, sau đó `--scope=faq --limit=3 --live`, giới hạn chờ tạm 3.500 ms. Mô phỏng cả kho bằng Compose thử riêng. | Tái sử dụng vector, dừng khi hết ngân sách, không gửi nháp. | 8/8 đoạn thật. Thử riêng 137 đoạn hợp lệ, không gửi trùng. | Đạt phạm vi lập chỉ mục. Chưa đo xếp hạng trên toàn kho. | [5 hướng dẫn](../chat/batch-4c3.json) · [3 FAQ](../chat/batch-4c3-faq.json) · [Mô phỏng](../../api/tests/Integration/EmbeddingCatalogBatchTest.php) |
| BE-TK-2, 3, 5 · 4C.4 · 30/12/2026 | `rag:embedding-batch` qua 13 lô, `rag:embedding-evaluate` qua 6 lượt, mỗi lượt 25 câu. | Giữ nguồn đã duyệt, không gửi trùng, đo truy hồi và từ chối riêng. | 137/137 vector, 134/137 đúng đầu, 137/137 đúng trong ba bài đầu. Dừng đúng 12/13 câu ngoài phạm vi. | Đạt phần xếp hạng, cần cải thiện từ chối. | [Từng câu](../chat/CA_THU_4C4.md) · [Hồi quy](../chat/regression-4c4.json) |
| BE-TK-2, 3, 5 · 4C.5 · 30/12/2026 | `rag:embedding-evaluate --suite=4c5` và `rag:embedding-assess`. | Kiểm soát nguồn thiếu căn cứ, không phát sinh thêm lượt khi chấm lại. | 872/872 ca, 16.449 lần xác nhận. Tích hợp MySQL 2/2, Pint 344 tệp. Bộ V lần đầu chọn đúng 97/100 và dừng đúng 50/50. | Đã sửa ba câu dừng nhầm. Cần bộ độc lập khác trước khi lên web. | [Đối chiếu 300 câu](../chat/CA_THU_4C5.md) |
| BE-TK-2, 3, 5 · 4D · 30/12/2026 | `rag:semantic-evaluate`, kiểm thử Laravel, MySQL và Pint. | Chọn đúng nguồn đã duyệt, dừng khi thiếu bằng chứng, xử lý nguồn hết hạn và lỗi mạng. | 883/883 ca, 16.572 lần xác nhận. Tích hợp 2/2, 485 lần xác nhận. Pint 349 tệp. D đạt 20/20 và dừng 12/12. | 31d vẫn 96/100. Chưa thử trên chat khách. | [Số đo](../chat/benchmark-4d.json) |
| BE-TK-2, 3, 5 · 4E · 30/12/2026 | `rag:hybrid-evaluate`, kiểm thử MySQL, Laravel và Pint. | Đúng mẫu và nguồn, dừng khi thiếu căn cứ, giới hạn lượt và xác nhận lại trích dẫn. | 893/893 ca, 16.688 lần xác nhận. Tích hợp 2/2 với 509 lần xác nhận. Pint 355 tệp. | Đo lần đầu 19/20, dừng 14/14. Đo lại 4/4 câu đạt. Dữ liệu trước khi đo lại cả bộ. | [Kết quả sau sửa](../chat/recheck-4e.json) |
| BE-TK-2, 3, 5 · Kiểm định 4E · 30/12/2026 | `rag:hybrid-evaluate --audit --live`, đối chiếu H ngoại tuyến, MySQL, Laravel và Pint. | Đúng trường, đúng quyết định, không nhận nhầm biến thể. | 12/12 câu A, 898/898 ca Laravel với 16.723 lần xác nhận, tích hợp 2/2 với 519 lần xác nhận. Pint đạt 355 tệp. | 8 lượt Gemini. Lần đối chiếu H ngoại tuyến. 31d vẫn 96/100. | [Bộ A](../chat/audit-4e.json) · [Bộ H ngoại tuyến](../chat/replay-4e.json) |
| BE-TK-2, 3, 5 · 4E trực tiếp · 30/12/2026 | `rag:hybrid-evaluate --live`, MySQL riêng, Laravel, Pint. | 20 nguồn đúng cả trường, 12 dừng, 2 hỏi lại. | 34/34 câu H. Trung vị / P95 là 1.153 / 1.404 ms. Laravel 899/899 với 16.736 lần xác nhận. Tích hợp 2/2 với 522 lần xác nhận. Pint 355 tệp. | Hai lần gián đoạn ở 900 ms. Đạt ở 1.800 ms. | [Báo cáo và các lượt đo](../chat/KIEM_DINH_4E.md) |
| BE-TK-2, 3, 5 · 4E.1 · 30/12/2026 | Các bộ H, A, T, MySQL riêng và đo tải cục bộ. | Đúng trường, từ chối an toàn, không vượt hạn mức. | Sau sửa 70/70 câu. Laravel 910/910, tích hợp 3/3, Pint 359 tệp. | Độ trễ tải 6 tiến trình chưa tính Gemini. 31d vẫn 96/100. | [Kiểm định](../chat/ON_DINH_4E1.md) |
| BE-TK-2, 3, 5 · 5 · 30/12/2026 | `rag:evaluate-answers` ngoại tuyến và `--live`, HTTP giả, MySQL riêng, Pint. | Dẫn đúng nguồn, không tự sinh dữ kiện, bảo toàn quyền và chế độ dự phòng. | Bộ T 24/24, riêng giai đoạn 5 có 20/20 ca. Laravel 930/930, tích hợp 3/3, Pint 368 tệp. | Chưa đo độ trễ qua React, 31d còn 96/100. | [Báo cáo lần cuối](../chat/answers-recheck-5.json) |
| BE-TK-2, 3, 5 · 6A và 6B · 30/12/2026 | MySQL thử tách biệt, kiểm tra API thật tại máy, `chat:benchmark` 31d, 31e và 32c, `rag:evaluate-answers` cục bộ | Không ghi lặp, lẫn phiên hoặc hạ độ chính xác | Tư vấn 40/40, 55/55 lượt, 10/10 nhiều lượt. Truy hồi 96/100, 60/60, 32/32. Nội dung cục bộ 24/24 | Bộ nhớ đạt các ca đã thử. 31d còn 4 câu thiếu nguồn | [Cách tái hiện](../chat/BO_NHO_HOI_THOAI_6AB.md) · [Đồng thời](../../api/tests/Integration/ConversationMemoryConcurrencyTest.php) |
| BE-TK-3, 5, 6 · 6C · 30/12/2026 | MySQL thử tách biệt, kiểm tra API trên máy, kiểm tra hồi quy 31d, 31e, 32c và sinh câu cục bộ | Chọn đúng xe và nguồn. Hỏi lại khi mơ hồ | Tư vấn 40/40 và 55/55 lượt. Truy hồi 96/100, 60/60, 32/32. Câu trả lời cục bộ 24/24 | 6C đạt các ca đã thử. R006, R014, R017, R075 còn thiếu nguồn | [Cách tái hiện](../chat/THAM_CHIEU_SAN_PHAM_6C.md) · [Kiểm thử](../../api/tests/Feature/ProductFollowupTest.php) |
| BE-TK-3, 5, 6 · 6D · 30/12/2026 | MySQL thử tách biệt, HTTP cục bộ và bộ đánh giá không gọi mạng | Không dùng lẫn nhóm, người lái hoặc SKU cũ | 20/20 ca chuyên biệt, 583 kiểm tra. Laravel 988/988. Tích hợp 4/4. Pint 382 tệp | 6D đạt các ca đã thử. 31d còn 4 nguồn chưa sẵn sàng | [Hướng dẫn](../chat/CHUYEN_CHU_DE_6D.md) · [Kiểm thử](../../api/tests/Feature/ConversationTopicTest.php) |
| BE-TK-2, 3, 5, 6 · 6E · 30/12/2026 | MySQL thử tách biệt, API và HTTP mô phỏng Gemini | Không lẫn nguồn hoặc gửi ngữ cảnh ra ngoài. Hỏi lại khi thiếu mốc | 21/21 ca, 674 kiểm tra. Laravel 1.009/1.009. Tích hợp 4/4. Pint 386 tệp | Qua các ca đã thử. 31d còn 4 nguồn chưa sẵn sàng | [Cách chạy](../chat/TRUY_HOI_THEO_NGU_CANH_6E.md) · [Kiểm thử](../../api/tests/Feature/ConversationKnowledgeTest.php) |
| BE-TK-3, 5, 6 · 6F · 30/12/2026 | MySQL tạm, PHP qua HTTP cục bộ | Đúng mã xe, đúng nguồn, tách phiên, p95 tra cứu ≤ 1 giây và tư vấn ≤ 5 giây | 7/7 ca mới. HTTP 50/50 lượt mỗi lần. Laravel 1.016/1.016 | Đạt cục bộ. Còn B04 và đo từ trình duyệt | [Cách chạy](../chat/KIEM_DINH_HOI_THOAI_6F.md) · [Đo HTTP](../../api/tests/Benchmark/ConversationHttpTest.php) |

### Chốt bàn giao

- [ ] Đã đính kèm kết quả test MySQL, quyền truy cập, ví dụ request/response và migration hoặc cấu hình cần thêm.
- [ ] Đã nêu cách chạy lại, lỗi còn tồn tại và phần ngoài phạm vi.
- [ ] Đã liên kết PR của cả hai repo và cập nhật dòng phụ trách trong bảng kiểm chung sau khi được duyệt.
- [ ] Đã gửi phần PDF, chuẩn bị demo và xác nhận không còn dữ liệu nhạy cảm trong bằng chứng.

| Người xác nhận | Ngày | Phiên bản đã kiểm | Nhận xét, yêu cầu sửa hoặc kết luận |
| --- | --- | --- | --- |
| Trần Văn Thọ Khang | — | — | Chưa tự xác nhận |
| Nguyễn Huỳnh | — | — | Chưa duyệt |
