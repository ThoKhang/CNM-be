# 8A.1 · Công bố FAQ và kiểm định lại kho VELO7

31/12/2026 · Laravel trên Docker phát triển · Nhánh `featurebe/thokhang-toiuuchatbot`

[Hội thoại 8A](CHAT_8A.md) · [Số đo và mã nguồn đã duyệt](benchmark-8a1.json) · [Bộ 10 câu F](../../api/resources/evaluation/8a.json) · [Phiếu Thọ Khang](../bao-cao/tran-van-tho-khang.md)

## Thay đổi trên MySQL phát triển

Đã đối chiếu từng tiêu đề, nội dung đoạn, mã, phiên bản, dấu nội dung và dấu rà soát. API quản trị local đã công bố một đợt gồm 10 FAQ. Kiểm lại qua API công khai cho kết quả đúng nội dung 10/10. Cả 8 nguồn còn giữ nháp trả về HTTP 404.

| Chỉ số | Trước | Sau |
| --- | ---: | ---: |
| Nguồn công khai hợp lệ | 137 | 147 |
| FAQ công khai | 40 | 50 |
| Bản nháp | 18 | 8 |
| Vector hợp lệ | 137 | 147 |
| Truy hồi công khai 31d | 96/100 | 99/100 |

Lô `rag:embedding-batch --scope=faq --limit=10` chỉ có 10 đoạn chưa tạo. Sau khi chạy thật, kiểm tra lại không còn đoạn chờ, lỗi hay cần tạo lại. Dấu đối chiếu chung của phiên bản, nội dung và vector của 137 đoạn trước đó giữ nguyên. Kho có 50 FAQ, 40 hướng dẫn, 35 tài liệu sản phẩm và 22 bảng cỡ. Mô hình là `gemini-embedding-2`, 1.536 chiều, định dạng `qa-v1`.

## Trải nghiệm trên web

Ở trang chủ hoặc Tư vấn, thử gửi lần lượt các câu trong bảng. Các câu FAQ được nhận diện tại máy, kể cả khi không chọn ô tra cứu. Câu trả lời lấy từ nguồn công khai còn hiệu lực, có liên kết [S1] để xem bài gốc. Bot không xác nhận đã thu tiền, hoàn tiền hay đọc lịch sử đơn của khách khác.

| Câu hỏi | Bài cần dẫn |
| --- | --- |
| Mình huỷ đơn rồi thì tiền tự về chưa? | `faq-hoan-tien` |
| Yêu cầu hoàn tiền bị từ chối, giờ sao? | `faq-hoan-loi` |
| Ngân hàng đã trừ tiền nhưng trên web chưa thanh toán | `faq-tru-tien` |
| Sao Stripe không cho mở phiên thanh toán mới? | `faq-stripe-het-han` |
| Giao dịch đang xử lý thì có nên trả lại không? | `faq-phien-dang-xu-ly` |
| Có nên nhắn mã bảo mật cho shop? | `faq-thong-tin-the` |
| Đơn giao xong thì được đánh giá mấy lần? | `faq-danh-gia` |
| Không có tài khoản thì nhắn tin được chứ? | `faq-chat-khach` |
| Tin hiện đã lưu là shop đọc rồi hả? | `faq-chat-da-luu` |
| Vì sao không nhắn tiếp được trong cuộc trò chuyện cũ? | `faq-chat-dong` |

Đã thử 10 tiêu đề, 10 câu F và 20 cách hỏi bổ sung. Lần đầu có 10/20 câu bổ sung chưa chọn đúng bài. Sau sửa, 40/40 cách hỏi trên đều dẫn đúng bài. Có thêm 8 câu kiểm tra tránh gán sai bài, ví dụ “bị trùng đơn” khác “bị trừ tiền”. Đây là các ca phát triển và hồi quy. Nhóm vẫn cần bộ câu hỏi độc lập cho B04.

## Đo trên 147 nguồn đã duyệt

| Bộ đo | Kết quả | Lượt Gemini Embedding | p95 các câu gọi mạng |
| --- | --- | ---: | ---: |
| 8A · 10 câu F | 10/10 xếp đúng nguồn đầu tiên | 10 | 857 ms cho bước tạo vector câu hỏi |
| 4D · Tìm theo ngữ nghĩa | 20 chọn đúng, 12 dừng đúng | 28 | 1.022 ms |
| 4E · Tìm kết hợp H | 20 chọn đúng, 14 dừng đúng | 28 | 1.338 ms |
| 4E.1 · Bộ T | 16 chọn đúng, 8 dừng đúng | 21 | 1.290 ms |
| 4E · Kiểm tra bổ sung A | 6 chọn đúng, 6 dừng đúng | 8 | 1.288 ms |

Tổng 105 lượt ghi nhận trong bộ đếm nội bộ, gồm 10 lượt tạo vector tài liệu và 95 lượt đo câu hỏi có sẵn. Không gửi tin nhắn của khách hoặc thông tin đơn hàng thực. Đợt này không gọi mô hình sinh câu trả lời. p95 truy hồi chưa bao gồm sinh câu trả lời hoặc hiển thị trình duyệt.

Ở F003, bài mở lại phiên Stripe đạt 0,796986, sát bài thanh toán chung 0,786693. Phép thử giả định yêu cầu khoảng cách 0,02 sẽ từ chối câu này, dù đúng bài đứng đầu. Giữ ngưỡng cũ. Trên luồng chat, câu hỏi khớp tình huống hết hạn và trích đúng `faq-stripe-het-han`. Điểm cosine từ vựng riêng đạt 7/10 ở hạng đầu. Không dùng chỉ số này để suy ra độ chính xác chung của chatbot.

| Bộ đo cục bộ | Kết quả trên nguồn công khai |
| --- | --- |
| 31d | 99/100 truy hồi, 40/40 kịch bản, 55/55 lượt. R006, R014, R017 đã có nguồn. R075 còn thiếu bảng cỡ |
| 31e, 32c | 60/60 và 32/32 |
| 400 câu phát triển | 285/289 câu có đáp án đứng đầu, 111/111 câu cần trả rỗng đúng. DEV-47, DEV-141, DEV-171, DEV-172 trả rỗng vì tài liệu chưa được phép dùng |

## Vì sao còn 8 bản nháp

- Năm xe minh họa chỉ dùng cho danh mục và trải nghiệm 3D. Giữ nhãn trên thẻ xe.
- Hai tài liệu Domane vẫn cần chứng từ đúng xe. [Trang Trek mã 5301359](https://www.trekbikes.com/pl/pl_PL/rowery/rowery-szosowe/rowery-szosowe-wyczynowe/domane/domane-al/f/F221-5/domane-al-2-gen-4/41587/5301359/) ghi phuộc Domane SL và cỡ 49 cho biến thể đó. [Hồ sơ dự án](../../api/resources/rag/references.json) ghi phuộc Domane AL. MySQL có `TDA2-A-50`, trong khi bảng đang chuẩn bị chỉ có 52 và 54. Cần đối chiếu tem, phiếu nhập, mã hãng và bảng cỡ trước khi sửa dữ liệu.
- Với [Specialized Diverge E5 Claris 2023 tại Mỹ](https://www.specialized.com/us/en/diverge-e5-shimano-claris/p/217060), SKU `SDE5-A-49` đang bán. [Hình hướng dẫn của hãng](https://resources.specialized.com/image/SCOM-9828-Diverge-Vertical) có 49. [Bảng 1322511375](https://media.specialized.com/size-charts/all-size-charts_12_16_2026.json) có 49 trong phần Imperial nhưng mục Metric dùng 48 và 50. Giữ bảng ở dạng nháp tới khi có bảng theo centimet thống nhất cho đúng phiên bản.

Vì vậy, `rag:audit --released` đạt phạm vi duyệt nhưng `san_sang` toàn danh sách vẫn là `false`. Còn một cảnh báo cỡ Trek 50 và không có lỗi kiểm kê. `chat:benchmark --suite=31d` và `rag:evaluate --top1` vẫn trả mã thoát 1. Xem trước nháp đủ đáp án không phải căn cứ công bố.

## Kiểm thử mã nguồn

Laravel trên MySQL thử tách riêng đạt 1.137/1.137 ca với 23.394 điểm kiểm tra. Bộ tích hợp đạt 4/4 với 708 điểm kiểm tra. Pint đạt 420 tệp. [ChatExperienceTest](../../api/tests/Feature/ChatExperienceTest.php) kiểm cả nội dung trích dẫn, API khi nguồn bị thu hồi và các câu gần nghĩa dễ nhận nhầm. Các ca kiểm thử dùng HTTP mô phỏng, tách riêng với phép đo Gemini thật ở trên.

## Đồng bộ trên máy thành viên khác

Git chỉ chuyển mã và tài liệu. Quyết định duyệt và vector nằm trong MySQL từng máy. Không sao chép khóa, phiên đăng nhập, ID bản ghi hay dữ liệu khách từ máy khác.

Từ PowerShell ở `CNM-be`, chạy các lệnh kiểm tra sau. Các lệnh này không gọi Gemini.

```powershell
docker compose exec -T api php artisan rag:index --dry-run
docker compose exec -T api php artisan rag:audit --review
docker compose exec -T api php artisan rag:embeddings
docker compose exec -T api php artisan rag:embedding-evaluate --suite=8a
```

Nếu máy đã có 147 nguồn và đủ vector, chỉ cần kiểm lại. Nếu máy đã có 137 nguồn nhưng thiếu bản nháp, dùng `docker compose exec -T api php artisan rag:index` để nhập nội dung từ repo. Nếu bắt đầu với kho trống, thực hiện [quy trình nạp và duyệt cơ sở](RAG_RELEASE_32.md) trước khi so với số đo trên máy phát triển.

**Máy đã có 137 nguồn và 10 FAQ mới còn nháp** có thể xem trước đúng danh sách này.

```powershell
$baoCao = Get-Content -Raw -Encoding UTF8 .\docs\chat\benchmark-8a1.json | ConvertFrom-Json
$maFaq = @($baoCao.new_faq.ma_nguon)
.\tools\duyet-rag-local.ps1 -MaNguon $maFaq
```

Đối chiếu từng bản nháp trên chính máy đó. Nếu một số mã đã duyệt, chỉ chọn những mã còn nháp và xem trước lại. Sau khi kiểm nội dung, quản trị viên chạy lại lệnh trên với `-XacNhan` và dấu do lần xem trước vừa in. Công cụ yêu cầu đăng nhập quản trị local.

```powershell
docker compose exec -T api php artisan rag:audit --released
docker compose exec -T api php artisan rag:embedding-batch --scope=faq --limit=10
```

Lệnh xem trước báo số đoạn còn thiếu và hạn mức. Chỉ sau khi kiểm tra phạm vi, cấu hình và hạn mức mới thêm `--live` vào lệnh tạo lô để ghi vector. Máy chưa từng tạo vector cần xử lý các nhóm còn lại theo [hướng dẫn tạo lô](GEMINI_BATCH_4C3.md). Không cần tạo lại vector đang hợp lệ.

```powershell
docker compose exec -T api php artisan rag:embeddings
docker compose exec -T api php artisan rag:embedding-evaluate --suite=8a
docker compose exec -T api php artisan rag:semantic-evaluate
docker compose exec -T api php artisan rag:hybrid-evaluate
docker compose exec -T api php artisan rag:hybrid-evaluate --holdout
docker compose exec -T api php artisan rag:hybrid-evaluate --audit
docker compose exec -T api php artisan chat:benchmark --suite=31d
docker compose exec -T api php artisan chat:benchmark --suite=31e
docker compose exec -T api php artisan chat:benchmark --suite=32c
docker compose exec -T api php artisan rag:evaluate --top1
```

Các bộ đo vector mặc định chỉ kiểm điều kiện. Khi thực sự cần đo lại bằng Gemini, thêm `--live` cho từng bộ sau khi xem `max_requests`. Kết quả đo khi kho hoặc cấu hình thay đổi cần ghi riêng. Không dùng số liệu trên máy phát triển để xác nhận máy khác đã sẵn sàng.
