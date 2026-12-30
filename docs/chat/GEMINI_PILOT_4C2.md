# 4C.2 · Thử truy hồi bằng Gemini trên 8 bài hướng dẫn

Ngày 30/12/2026 theo giờ Việt Nam · Backend Laravel và MySQL · nhánh `featurebe/thokhang-gemini` · nền `42076f8`

**Kết luận.** Gemini đưa đúng bài lên đầu ở 24/24 câu có đáp án trong mẫu. So khớp từ vựng trên cùng 8 bài đạt 18/24. Cả hai cách luôn chọn ra một bài ngay cả khi không có câu trả lời. Chưa thể dùng điểm này để xác nhận độ chính xác của chatbot trên toàn kho.

[Bộ đề đã khóa](../../api/resources/evaluation/4c2.json) · [Kết quả đầy đủ](benchmark-4c2.json) · [Lệnh Artisan](../../api/app/Console/Commands/RunEmbeddingPilot.php) · [Quy trình](../../api/app/Services/Chat/Evaluation/EmbeddingPilot.php) · [Cách tính](../../api/app/Services/Chat/Evaluation/EmbeddingScores.php) · [Kiểm thử](../../api/tests/Feature/EmbeddingPilotTest.php)

## Kết quả trên dữ liệu thật

Mỗi bài có ba câu đích. Tám bài bao gồm sang số, phanh đĩa, phanh yếu, phanh dính dầu, vệ sinh xích, tra dầu, độ rộng lốp và áp suất. Bốn câu cuối kiểm tra tình huống thiếu căn cứ trong mẫu. Không đưa bốn câu này vào mẫu số 24.

| Loại câu | Số câu | Gemini đúng đầu | Từ vựng đúng đầu |
| --- | ---: | ---: | ---: |
| Tình huống thực tế | 3 | 3 | 3 |
| Đồng nghĩa, khẩu ngữ | 4 | 4 | 2 |
| Có dấu | 5 | 5 | 5 |
| Bỏ dấu | 4 | 4 | 4 |
| Gõ sai | 4 | 4 | 2 |
| Chủ đề dễ nhầm | 4 | 4 | 2 |
| **Đúng vị trí đầu** | **24** | **24** | **18** |
| **Trong ba vị trí đầu** | **24** | **24** | **23** |

- Điểm MRR là trung bình của 1 chia cho thứ hạng bài đích, tính trên 24 câu. Gemini đạt 1,0000 và từ vựng đạt 0,8576. Hai cách cùng xếp hạng bằng cosine trên cùng 8 tiêu đề và nội dung. Gemini dùng `gemini-embedding-2`, 1.536 chiều, định dạng `qa-v1`. Phương án từ vựng dùng `LocalIndex` sau chuẩn hóa tiếng Việt. Mỗi cách dùng vector riêng. Khi bằng điểm, ưu tiên thứ tự mã nguồn. Đáp án chỉ dùng để chấm sau khi xếp hạng.
- Gemini cải thiện vị trí đầu ở P02, P12, P14, P15, P21, P22. P04/P05, P10/P11, P16/P17 và P19/P20 cho cùng bài đích khi bỏ dấu. Trong mẫu hiện tại, điểm chênh hai bài đầu nhỏ nhất ở P16, chỉ 0,019400 giữa tra dầu và vệ sinh xích. P09 về rò dầu cũng có hai bài rất gần nhau.
- Cột `published_first` dùng `KnowledgeSearch` của ứng dụng với nguồn công khai đủ điều kiện cho truy vấn chung, gồm hướng dẫn và FAQ. Trên máy chạy có 137 đoạn đã duyệt tính cả sản phẩm và bảng cỡ. Kết quả cục bộ hiện tại đúng đầu 13/24, còn 11 câu không trả bài. Tập ứng viên, từ khóa và cơ chế từ chối khác phép so sánh 8 bài. Không lấy 13/24 làm điểm đối chứng trực tiếp với Gemini.
- Ba câu cho mỗi bài và các cặp có dấu, không dấu khiến mẫu nhỏ và có liên quan với nhau. Đây là số đo xếp hạng nguồn, chưa đo câu trả lời sinh ra, độ chính xác sản phẩm, khả năng bám ngữ cảnh hay độ an toàn của tư vấn.

### Ba cách hỏi khi lên dốc

Cả ba đều có bài đích `hd-sang-so`. Nội dung bài giới hạn ở xe dùng đề ngoài. Với P01, có thể cần hỏi về loại truyền động và tình trạng xe trước khi đưa ra kết luận cụ thể.

| Mã | Câu hỏi | Cosine Gemini, hạng 1 | Hạng từ vựng trên 8 bài | Tìm kiếm đang dùng |
| --- | --- | ---: | ---: | --- |
| P01 | Tôi đạp xe lên cầu thấy rất nặng chân, phải làm sao? | 0,7276 | 1 | Không trả bài |
| P02 | Làm sao để leo dốc đỡ mệt? | 0,7562 | 4 | Đúng bài |
| P03 | Nên chuyển líp như thế nào khi lên dốc? | 0,8582 | 1 | Đúng bài |

### Khi 8 bài không có đáp án

| Mã | Chủ đề | Bài đầu Gemini trên mẫu | Điểm | Kết quả cục bộ trên kho đã duyệt |
| --- | --- | --- | ---: | --- |
| P25 | Chọn mũ theo vòng đầu | Độ rộng lốp | 0,606489 | `hd-mu-bao-hiem` |
| P26 | Đăng xuất trên máy dùng chung | Vệ sinh xích | 0,568732 | `faq-dang-xuat` |
| P27 | Dự báo thời tiết | Phanh yếu | 0,553052 | Không trả bài |
| P28 | Lực siết bu lông ghi đông | Phanh yếu | 0,664956 | Không trả bài |

P25 và P26 cần mở rộng phạm vi tìm kiếm. P27 và P28 không có căn cứ trong kết quả để trả lời. Đặc biệt, bài về phanh yếu nhắc tới ghi đông nhưng không cung cấp lực siết. Không dùng bài này để xác nhận con số người hỏi đưa ra. Câu có đáp án điểm thấp nhất đạt 0,700332 ở P14. Chỉ có bốn câu ngoài mẫu, chưa đủ để đặt ngưỡng cố định. Cosine không phải xác suất câu trả lời đúng.

## Độ trễ và tổng số lượt

| Phần được đo | Số lần thành công | P50 (ms) | P95 (ms) | Lớn nhất (ms) |
| --- | ---: | ---: | ---: | ---: |
| Lập chỉ mục từng bài, gồm kiểm tra và ghi MySQL | 8 | 516,170 | 626,883 | 626,883 |
| Tạo vector cho câu hỏi | 28 | 497,119 | 618,884 | 889,360 |
| Xếp hạng Gemini trên 8 vector trong bộ nhớ | 28 | 1,502 | 19,633 | 24,449 |

Mỗi phân vị lấy phần tử ở vị trí làm tròn lên của n nhân tỷ lệ, đếm từ 1. Không tính thời gian giãn cách, lần lỗi, tìm kiếm công khai hay sinh câu trả lời vào độ trễ tạo vector câu hỏi. Chỉ tăng giới hạn chờ của tiến trình thử từ 900 lên 3.500 ms. Giới hạn kết nối vẫn là 450 ms. Các lần thành công đều dưới 900 ms. Chưa xác định nguyên nhân cụ thể của hai lần mất kết nối.

| Giờ bắt đầu (Việt Nam) | Phạm vi đã thu được | Lượt thử | Trạng thái |
| --- | --- | ---: | --- |
| 01:18:52 | 8 bài và P01–P25 | 34 | Gián đoạn ở P26, không nhận mã HTTP |
| 01:20:57 | P26 | 2 | Gián đoạn ở P27, không nhận mã HTTP |
| 01:21:09 | P27–P28 | 2 | Đã chạy đến cuối từ P27 |

Tổng 38 lượt thử gồm 8 bài và 28 câu thành công, 2 lần lỗi. Không có phản hồi HTTP 429 trong các lần ghi nhận. Số lượt thử phía ứng dụng không xác định được hạn mức còn lại hay số lượt nhà cung cấp tính. Không có lệnh tự thử lại. Các lần chạy sau tái sử dụng 8 vector đã lưu.

[Báo cáo JSON](benchmark-4c2.json) ghi `complete_after_resume` để phân biệt với một lần chạy liên tục. Khi ghép kết quả, đã kiểm tra cùng SHA-256 của bộ đề, cấu hình, phiên bản nguồn, thứ tự mã câu, nhóm, đáp án và mỗi mã xuất hiện đúng một lần. Tính lại thống kê bằng `EmbeddingScores::summary` trên cả 28 dòng và thời gian lập chỉ mục lần đầu. Trường thời gian trong JSON dùng UTC.

## Cách chạy bằng PowerShell

1. Mở `CNM-be`. Dùng Docker development, bảng vector từ [4A và 4B](GEMINI_EMBEDDING_4AB.md) và 8 bài đã duyệt theo [3.2C](RAG_REVIEW_32C.md). Git cung cấp bộ đề và kết quả tham khảo. Quyết định duyệt và các vector nằm trong MySQL từng máy.
2. Kiểm tra trước khi dùng hạn mức. Các lệnh sau không gửi yêu cầu đến Gemini.

```powershell
docker compose exec -T api php artisan rag:audit --released --json
docker compose exec -T api php artisan rag:embeddings --json
docker compose exec -T api php artisan rag:embedding-pilot --json
```

3. Đọc `status`, `missing_vectors`, `max_requests`. Lần đầu tối đa 36 lượt. Đủ 8 vector hợp lệ thì vẫn cần 28 lượt mới cho 28 câu. Nếu báo thiếu nguồn, kiểm tra lại mã, phiên bản, hạn và quyết định duyệt. Không tự bỏ qua bước này hoặc cập nhật mã băm chỉ để lệnh chạy qua.
4. Chỉ khi cần đo lại, kiểm tra hạn mức của dự án, bật Gemini ở backend theo 4A và 4B và kiểm tra bộ đề công khai. Lệnh dưới đây gọi dịch vụ thật, dùng giới hạn tạm cho tiến trình Artisan và lưu JSON ngoài repo. Ba giây nghỉ giữa hai lượt chỉ giúp giảm tần suất gửi.

```powershell
$out = Join-Path $env:TEMP "rag-4c2-$(Get-Date -Format yyyyMMdd-HHmmss).json"
docker compose exec -T -e RAG_EMBED_CAP_MS=3500 api php artisan rag:embedding-pilot --live --json --no-ansi > $out
$rc = $LASTEXITCODE
$r = Get-Content -Raw $out | ConvertFrom-Json
$r.status
$r.error
$r.summary
```

5. Nếu gián đoạn, giữ tệp cũ. Kiểm tra `error.step`, `http_status`, `retryable`, `retry_after_seconds`. Khi hết hạn mức, dừng và kiểm tra hạn mức trước khi chạy tiếp. Nếu lỗi ở tài liệu, lệnh chạy lại sẽ bỏ qua các vector đã sẵn sàng. Nếu lỗi ở P26, ví dụ, xem trước rồi chạy tiếp bằng lệnh bên dưới sau khi đã kiểm tra nguyên nhân.

```powershell
docker compose exec -T api php artisan rag:embedding-pilot --from=P26 --json
$next = Join-Path $env:TEMP "rag-4c2-P26-$(Get-Date -Format yyyyMMdd-HHmmss).json"
docker compose exec -T -e RAG_EMBED_CAP_MS=3500 api php artisan rag:embedding-pilot --from=P26 --live --json --no-ansi > $next
```

Mã thoát 0 dành cho `preview` hoặc `complete`. Mã 1 báo `interrupted` hoặc `partial` khi chỉ chạy phần sau. Mã 2 báo `invalid` do điều kiện chạy chưa đạt hoặc dữ liệu thay đổi. Lệnh không tự ghép tệp, không ghi đè báo cáo mẫu. Không cộng trung bình các phân vị của từng tệp.

## Giới hạn vận hành và việc tiếp theo

- Chỉ chạy thử thật ở môi trường local hoặc kiểm thử có cấu hình hợp lệ. Kiểm thử tự động giả lập HTTP. Lệnh có khóa chống chạy trùng, kiểm phiên bản trước và sau lượt đo, kiểm lại nội dung trước khi lập chỉ mục. Nguồn bị thu hồi hoặc thay đổi sẽ làm mất hiệu lực báo cáo.
- Chỉ 8 tiêu đề, nội dung công khai và 28 câu viết sẵn thuộc phạm vi gửi. Không lấy lịch sử trò chuyện. Chỉ lưu vector bài ở `embedding_tri_thuc`. Không lưu vector câu hỏi, khóa hoặc phản hồi thô trong báo cáo. Không đổi `doan_tri_thuc.vec`, API chat, FE hay lịch nền.
- Sau chạy, MySQL local có 8 đoạn sẵn sàng và 129 đoạn chưa tạo. Kiểm tra kho vẫn có 137 nguồn công khai đúng phiếu, 18 bản nháp, 0 lỗi và 1 cảnh báo có từ trước về khung 50 của Trek Domane AL 2 Gen 4. Chưa xác nhận đầy đủ mọi cỡ.
- **Cập nhật sau 4C.3** · Đã thêm [chạy theo lô và bộ đếm chung](GEMINI_BATCH_4C3.md). Cần áp dụng cả migration `han_muc_embedding` để dùng các lệnh Gemini ở bản mới. Bộ thử hiện giãn cách tối thiểu 3 giây, mặc định 4 giây với mức 15 lượt mỗi phút. Các số đo 4C.2 ở trên giữ nguyên theo lần thử trước đó.
