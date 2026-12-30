# 4C.5 · Kiểm tra bằng chứng trước khi chọn tài liệu

30/12/2026 · CNM-be · `featurebe/thokhang-gemini` · nền `42076f8`

[300 câu và quyết định](CA_THU_4C5.md) · [Kết quả 4C.4](GEMINI_CORPUS_4C4.md) · [Đề kiểm tra mới](../../api/resources/evaluation/4c5.json) · [Điểm Gemini 4C.5](benchmark-4c5.json)

**Kết luận.** Sau mốc này là [4D · Semantic Search](SEMANTIC_SEARCH_4D.md), sau đó mới đến 4E · Hybrid Search. Lần kiểm tra đầu trên 150 câu mới chọn đúng 97/100 nguồn, dừng 3 câu có căn cứ và dừng đúng 50/50 câu thiếu căn cứ. Tỷ lệ chọn đúng lần đầu thiếu 1 điểm phần trăm so với mục tiêu 98%. Đã sửa ba trường hợp này và chạy lại trên dữ liệu đã lưu. Cần bộ độc lập khác trước khi khẳng định bản cuối đạt mục tiêu với khách thật.

**Giới hạn.** Toàn bộ phép đo diễn ra bằng Artisan trên nguồn công khai đã duyệt. Chưa thay đổi cách trả lời khách, chưa sinh nội dung, chưa bật Gemini cho React. Đầu ra là một ứng viên có thể dùng làm căn cứ, yêu cầu hỏi thêm hoặc dừng. Một câu có đáp án trong bài không đảm bảo mọi thông tin trong câu trả lời tương lai đều đúng.

## 4C.5A · Tìm nguyên nhân trên bộ cũ

Bộ E có 137 câu có một nguồn đích và 13 câu không có nguồn đủ căn cứ. Mỗi câu có sẵn ba kết quả từ [4C.4](benchmark-4c4.json). Dùng lại cả ba kết quả, thứ tự và thời gian đã lưu. Không gọi lại API cho bộ E.

| Câu | Vấn đề | Xử lý |
| --- | --- | --- |
| E012 | Hỏi về gravel, kết quả đầu so với road | Kiểm tra người dùng hỏi một dòng hay so nhiều dòng. |
| E030 | Hỏi đồ mang theo, bài đầu nói về touring | Tìm ý định chuẩn bị phụ kiện trong tiêu đề ứng viên. |
| E051 | Đổi nơi nhận mặc định bị lẫn với lần lưu đầu | Phân biệt đổi, thêm lần đầu và xóa mặc định. |
| E016, E017 | Chọn khung và quan hệ với cỡ bánh có các nguồn gần điểm | So đối tượng và hành động cần tìm. |
| E042, E056, E062 | Báo giá, giá đổi trong giỏ và tăng số lượng dễ lẫn với thao tác khác | Đối chiếu tiêu đề của từng ý định trước khi xét chênh lệch. |
| E093, E124, E125 | Xe có cùng tên dòng, khác phiên bản hoặc khác loại tài liệu | Khớp mẫu xe, phiên bản, trường cần hỏi và bảng cỡ. |
| E144 | Bài chung về siết bu lông vượt ngưỡng dù không có trị số cho linh kiện cụ thể | Dừng khi hỏi thông số không được chứng minh. |

E012 và E051 đã bị ngưỡng cũ dừng, E030 bị giữ sai. Tổng cộng có 10 câu có đáp án bị dừng, gồm 8 câu đã đứng đầu đúng. E144 thuộc riêng nhóm không có đáp án.

## 4C.5B · Bằng chứng bắt buộc

1. [EmbeddingStore](../../api/app/Services/Rag/EmbeddingStore.php) kiểm tra nguồn còn hiệu lực và còn công khai, đối chiếu nội dung, phiếu và vector. [EmbeddingCorpus](../../api/app/Services/Chat/Evaluation/EmbeddingCorpus.php) chỉ cung cấp tiêu đề, nội dung, metadata, bảng cỡ và loại bài cho bước đánh giá khi toàn kho hợp lệ. Kiểm kê trước và sau khi chạy. Bộ V dùng lại danh sách 137 dấu văn bản đã khóa của bộ E.
2. [ModelEvidence](../../api/app/Services/Rag/ModelEvidence.php) kiểm tra mẫu dựa trên slug và hãng. Phân biệt hậu tố, mã số, năm mẫu và thị trường đã nhận diện. Xử lý tên có dấu cộng, dung tích, ký hiệu M/L, lỗi lặp hoặc đảo chữ ở từ dài đi kèm tên hãng. Với thuộc tính nhận diện được, kiểm tra từng trường cấu trúc và giá trị trong nội dung. Thiếu một trong các trường yêu cầu thì dừng.
3. Với bảng cỡ, kiểm tra nhãn khung và khoảng chiều cao, tính cả hai đầu. Không suy chiều cao từ chiều dài chân trong. Trả về bảng tham chiếu, chưa quyết định người dùng phải mua khung cụ thể nào. Cần tiếp tục dùng luồng danh mục cho SKU, giá và tồn thực tế.
4. [SemanticEvidence](../../api/app/Services/Rag/SemanticEvidence.php) tách câu hỏi cách tra tài liệu khỏi yêu cầu nêu số Nm cụ thể, tách áp suất tối đa của bơm khỏi áp suất lốp được khuyến nghị. Khi thiếu dữ liệu, không lấy trị số từ sản phẩm gần tên. Bài có nhãn `mo_ta` chỉ dùng cho mô tả chung, không được dùng để suy ra thông số kỹ thuật.
5. Chỉ kiểm các khái niệm, đơn vị và cách diễn đạt đã hỗ trợ. Quy tắc tiếng Việt có thể hiểu nhầm từ đồng âm, thiếu dấu, bí danh mới hay câu hỏi nhiều mẫu. Khi tích hợp 4D phải kiểm quyền và phiên bản lần nữa trước khi trích dẫn, kết hợp mã sản phẩm đã xác định bởi danh mục. Không dùng một mình bộ lọc này để xác nhận thông số nhạy cảm.

## 4C.5C · Quyết định khi điểm sát nhau

Mốc cũ chỉ giữ kết quả đầu nếu cosine ≥ 0,70 và chênh ít nhất 0,02 với kết quả kế tiếp. Cách mới kiểm tra trong ba bài đứng đầu, chỉ xem bài đạt ít nhất 0,70 và cách bài đầu tối đa 0,05. Kiểm tra ý định và bằng chứng trước khi tính độ chênh giữa những ứng viên còn đủ điều kiện. Với câu hỏi chung chưa có ý định chuyên biệt, bài cần có từ liên quan trong tiêu đề, từ khóa hoặc nội dung. Nếu hai ứng viên vẫn cách nhau dưới 0,02 thì đề nghị hỏi lại. Không tự hạ ngưỡng khi thiếu dữ liệu.

| Giá trị | Ý nghĩa cho luồng tiếp theo |
| --- | --- |
| `select` | Có một ứng viên, trả mã, lý do và danh sách trường hỗ trợ nếu có. |
| `clarify` | Các ứng viên còn quá gần. Cần hỏi lại trước khi dùng nguồn. |
| `abstain` | Thiếu căn cứ, sai mẫu, thiếu trường, ngoài phạm vi hoặc điểm thấp. Không đoán. |

Đây là các ngưỡng thực nghiệm, chưa được hiệu chuẩn thành xác suất. Vẫn giữ nguyên thứ hạng gốc để so sánh. Không truyền ID câu, đáp án, nhóm chấm hay thứ hạng mong đợi cho bộ chọn.

## 4C.5D · Bộ 300 câu và cách chấm

- Bộ E dùng khi phát triển. Bộ V thêm 100 câu có đáp án, gồm 25 hướng dẫn, 25 FAQ, 30 sản phẩm, 20 bảng cỡ. 50 câu âm gồm 5 lực siết, 5 áp suất, 10 sai đời hoặc thị trường, 10 thiếu thông số, 10 thiếu bảng cỡ hợp lệ, 5 ngoài dịch vụ và 5 ngoài lĩnh vực.
- Bộ V đã được khóa trước khi chạy thật và không trùng nguyên văn sau chuẩn hóa với 810 câu trước. Cùng người biên soạn, cùng danh mục và có các ý định tương tự. Đây là câu mô phỏng. Chưa có kiểm định độc lập bằng hội thoại của khách.
- [Lần đầu của bộ V](evidence-4c5-first.json) dùng quy tắc chốt trước khi đọc điểm V. Sau khi xem điểm, đã sửa V009 (chuẩn bị số đo để chọn khung), V024 (phân biệt tra nhớt và làm sạch xích), V063 (xét năm chính xác trước khi loại cụm “bản 2019”, tránh đọc nhầm từ “có” theo sau thành mã thị trường). Đã bổ sung yêu cầu khớp chủ đề với bài chung. Từ đây V trở thành bộ hồi quy.
- [Kết quả cuối bộ E](evidence-4c4.json) và [kết quả cuối bộ V](evidence-4c5.json) ghi quyết định theo từng câu và dấu của hai tệp quy tắc. [EvidenceEvaluation](../../api/app/Services/Chat/Evaluation/EvidenceEvaluation.php) đối chiếu phiên bản, cấu trúc và thứ tự, tính lại thống kê từ từng dòng. Chỉ so đáp án sau khi đã chọn. Chỉ dùng báo cáo do nhóm tin cậy tạo ra. Việc kiểm tra cấu trúc không chứng minh nguồn gốc của một tệp do người ngoài gửi.

| Cách đo | Đúng Top 1 | Đúng Top 3 | MRR |
| --- | ---: | ---: | ---: |
| Gemini E | 134/137 | 137/137 | 0,9891 |
| Gemini V | 97/100 | 100/100 | 0,9850 |
| Cosine từ vựng V | 63/100 | 89/100 | 0,7700 |

| Quyết định | Chọn đúng | Chọn sai | Dừng nhầm | Dừng đúng khi thiếu căn cứ | Giữ sai khi thiếu căn cứ |
| --- | ---: | ---: | ---: | ---: | ---: |
| Ngưỡng cũ trên E | 126 | 1 | 10 | 12/13 | 1 |
| Ngưỡng cũ trên V | 91 | 2 | 7 | 28/50 | 22 |
| Quy tắc mới trên V lần đầu | 97 | 0 | 3 | 50/50 | 0 |
| Chạy lại E sau sửa | 137 | 0 | 0 | 13/13 | 0 |
| Chạy lại V sau sửa | 100 | 0 | 0 | 50/50 | 0 |

V005, V019, V027 có nguồn đúng ban đầu ở hạng hai. Bước kiểm tra bằng chứng khôi phục cả ba. V009, V024, V063 là ba câu khác, có nguồn đúng ngay hạng đầu nhưng bị dừng ở lần kiểm tra đầu. Không báo điểm sau khi sửa như một phép đo trên dữ liệu chưa xem.

## 4C.5E · Thời gian và chất lượng

Cả 150 lượt Gemini mới trên máy thử đều thành công ngay lần đầu ở cấu hình 900 ms, kết nối tối đa 450 ms. Sáu lần chạy, mỗi lần 25 câu cách nhau ít nhất 2 giây. Bộ đếm MySQL chuyển từ 279 lên 429/500 trong cửa sổ 24 giờ. Mức còn lại 71 là giới hạn cục bộ tại thời điểm đo. Không thay đổi billing, lịch tự động hoặc hạn mức của repo.

| Công đoạn trên bộ V | P50 ms | P95 ms | Lâu nhất ms |
| --- | ---: | ---: | ---: |
| Tạo vector, gọi Gemini thật | 488,039 | 541,561 | 674,009 |
| Xếp 137 nguồn trong bộ nhớ | 24,557 | 30,384 | 41,968 |
| Xét bằng chứng khi phát lại | 0,044 | 0,119 | 12,142 |
| Cộng ba thời gian theo từng câu | 512,675 | 568,834 | 697,779 |

P95 lấy theo thứ hạng làm tròn lên. Tổng là ước tính ghép thời gian từ hai lượt chạy theo ID, không cộng trực tiếp ba P95. Chưa đo tải đồng thời, thời gian đọc và kiểm kho, giãn cách, frontend hay sinh câu trả lời. Bộ E cũ đã dùng giới hạn 3.500 ms nên tách riêng.

| Chỉ tiêu đề xuất | Kiểm tra trên bộ V |
| --- | --- |
| Top 1 ≥ 98% | **Chưa đạt** ở thứ hạng gốc 97%. Lần đầu sau kiểm tra căn cứ cũng chọn đúng 97%, với ba câu khác bị dừng. |
| Top 3 ≥ 99% | Đạt 100/100. |
| Dừng đúng ≥ 98%, dừng nhầm ≤ 3% | Lần đầu đạt 50/50 và 3/100. |
| Không giữ thông số kỹ thuật thiếu bằng chứng | Không ghi nhận lần giữ sai trong các ca âm được thử. Không suy rộng cho mọi câu hỏi. |
| P95 truy hồi ≤ 800 ms | Đạt trong phạm vi ba công đoạn đã nêu. Chưa xác nhận thời gian toàn luồng. |

### Kiểm thử và các nguồn còn thiếu

- Laravel trên MySQL thử đạt 872/872 ca, 16.449 lần xác nhận. [Kiểm thử riêng](../../api/tests/Feature/SemanticEvidenceTest.php) kiểm tra chống trùng, thời gian chờ, thiếu căn cứ, trường cấu trúc, năm, vùng, nhãn khung và cách viết gần nhau. Bộ tích hợp riêng đạt 2/2 với 475 lần xác nhận. [Kiểm thử phát lại](../../api/tests/Integration/EmbeddingCorpusEvaluationTest.php) dùng HTTP giả, đổi phiên bản, ID, thứ tự, điểm, hạng, thời gian và đếm lượt gửi. Pint đạt 344 tệp.
- Chạy lại `chat:benchmark` với `RAG_ENABLED=false` cho cùng kết quả với [mốc trước](regression-4c4.json). Truy hồi công khai 31d đạt 96/100, 31e đạt 60/60, 32c đạt 32/32, tư vấn 31d đạt 40/40. Lệnh 31d trả mã lỗi. Đây là bộ khác với E và V.
- R006 và R017 cần Quốc kiểm tra hoàn tiền lỗi và thông tin thẻ. R014 cần Khang kiểm tra chat khách. R075 cần nhóm danh mục đối chiếu tem khung và phiếu nhập Trek Domane AL 2 Gen 4. Không dùng mẫu xe gần tên để thay thế. [Phiếu xác minh](RAG_REVIEW_32C.md) vẫn giữ riêng 13 nguồn chờ xác minh và 5 nguồn minh họa.

## Chạy lại mà không tốn hạn mức

Mở PowerShell tại `CNM-be`, API cần chạy đúng Docker development và cùng phiên bản kho. Lệnh đầu chỉ kiểm kê. Hai lệnh phát lại nạp trực tiếp báo cáo trong repo, không gọi Gemini.

```powershell
docker compose exec -T api php artisan rag:embedding-evaluate --suite=4c5
$OutputEncoding = [Console]::OutputEncoding = [System.Text.UTF8Encoding]::new()
foreach ($suite in @('4c4','4c5')) {
    $report = Get-Content -Raw -Encoding UTF8 ".\docs\chat\benchmark-$suite.json"
    $answer = $report | docker compose exec -T api php artisan rag:embedding-assess --suite=$suite --stdin --no-ansi
    $rc = $LASTEXITCODE
    $result = $answer | ConvertFrom-Json
    if ($rc -ne 0) { throw $result.error }
    $result.dataset
    $result.decisions
    $result.estimated_retrieval_ms
}
```

Nếu máy khác thiếu vector hoặc có phiên bản khác, lệnh phát lại dừng để tránh gán điểm của máy này cho kho máy khác. Đọc bảng 300 câu và JSON đã lưu, hoặc thử bằng MySQL riêng với HTTP mô phỏng. Không chép khóa, sửa dấu phiên bản hay xóa cơ sở dữ liệu đang dùng.

```powershell
docker compose -p rag45test -f compose.cart-test.yaml run --rm -T api php artisan test --colors=never
docker compose -p rag45test -f compose.cart-test.yaml run --rm -T api php artisan test tests/Integration
docker compose -p rag45test -f compose.cart-test.yaml down
```

### Chỉ khi cần đo thật trên kho phù hợp

Xem trước với `docker compose exec -T api php artisan rag:embedding-evaluate --suite=4c5 --json`. Trước khi chạy toàn đề phải xem hạn mức trên Google và các trường `audit.valid`, `max_requests`, `budget_before`. Tại thời điểm báo cáo, 71 lượt nội bộ không đủ cho 150 câu mới. Không lặp lệnh thật chỉ để xem kết quả.

Chỉ thêm `--live` khi chủ động muốn gửi bộ đề. Giới hạn một phần bằng `--from=V001 --limit=25`. Mỗi lượt lưu JSON ra tệp riêng, không ghi đè kết quả nhóm. Dừng ở lỗi đầu, xem `error.step`, `budget_after` và xử lý theo [hướng dẫn hạn mức](GEMINI_BATCH_4C3.md). Giữ đúng phạm vi V001–V150. Khi ghép các phần cần cùng bộ, dấu kho, mô hình, thời gian chờ và bảo đảm mỗi mã có đúng một dòng thành công theo thứ tự. Chỉ dùng báo cáo đầy đủ để chấm. Khi chạy toàn bộ một lần, có thể dùng trực tiếp JSON trạng thái `complete` làm đầu vào. Thời gian có thể thay đổi theo máy.

### Bước kế tiếp

4D cần so sánh với cùng kho công khai và một bộ mới chưa xem, đặc biệt là câu hỏi nhiều sản phẩm, thị trường, đơn vị lạ và cách gọi địa phương. Đo riêng trường hợp Gemini lỗi hoặc chậm, kiểm tra dự phòng cục bộ và giữ quy tắc kiểm chứng trước khi đưa vào chat. Không tăng điểm bằng cách thay đáp án, mở bản nháp hoặc lấy giá và tồn từ mô tả.
