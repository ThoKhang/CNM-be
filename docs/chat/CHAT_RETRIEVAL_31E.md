# 3.1E · Hiểu câu hỏi tiếng Việt và kiểm chứng truy hồi

> **3.2C · 29/12/2026** · [Phạm vi hiện tại và cách chạy](RAG_REVIEW_32C.md). Local đã duyệt 137 nguồn, còn 13 mã chờ xác minh và 5 mã minh họa. Các số liệu bên dưới ghi nhận lần kiểm trước.

29/12/2026 · Trần Văn Thọ Khang · `CNM-be`, nhánh `featurebe/thokhang-rag`, nền `a97b766` cùng phần việc đang làm. [Kết quả theo bộ](benchmark-31e.json) · [Lần đo trước](CHAT_BENCHMARK.md) · [Kiểm thử 3.1E](../../api/tests/Feature/KnowledgeLanguageTest.php)

**Đã xử lý 28 ca lệch trên bộ 3.1D khi xem trước.** Bốn kịch bản tư vấn cỡ vẫn thiếu nguồn ở môi trường chưa duyệt. Điểm tuyệt đối sau khi sửa trên các câu đã biết chỉ dùng để phát hiện lỗi tái diễn. Chưa thể suy ra độ chính xác trên khách hàng mới hoặc trên luồng sinh câu trả lời.

## Chạy lại

Mở PowerShell trong `CNM-be` đã chạy Docker. Nếu dùng image đóng gói, cập nhật bằng `docker compose up -d --build`. Nếu thiếu danh mục hoặc nguồn, đọc [cách nạp dữ liệu](../13-du-lieu-mau.md) và [rà soát nguồn](RAG_CURATION.md). Bản sửa truy vấn này không cần migration, nạp lại SQL hoặc lập lại chỉ mục khi đã có đủ dữ liệu 3.1C.

```powershell
docker compose exec -T api php artisan chat:benchmark --suite=31e --check
docker compose exec -T api php artisan rag:evaluate --preview --top1
docker compose exec -T api php artisan chat:benchmark --preview
docker compose exec -T api php artisan chat:benchmark --suite=31e --preview
docker compose exec -T api php artisan chat:benchmark
docker compose exec -T api php artisan chat:benchmark --suite=31e
```

- `--check` kiểm cấu trúc và dấu bộ đề. Mặc định là `31d` theo danh mục sau PR #49. Các lựa chọn khác gồm `31e`, `32c` và `31d-v1` dành cho [danh mục cũ](CHAT_BENCHMARK.md). Không kết hợp `--suite` với `--stdin`.
- `--preview` đọc các bản mới nhất đủ điều kiện xem trước. Bỏ tùy chọn này để đo đường đọc công khai. Lệnh chỉ đọc, không gọi API AI, tạo phiên hay công bố bài.
- Thêm `--json` để xem từng mã, thời gian, lỗi, nguồn và SKU trên bộ nội bộ. Mã thoát `0` khi đạt, `1` khi còn lệch kỳ vọng, `2` khi đầu vào hoặc lần đo không hợp lệ. Khi 0 nguồn công khai, hai lệnh cuối trả `1` vì còn thiếu dữ liệu.
- Chạy kiểm thử trên MySQL riêng theo [hướng dẫn Docker thử](CHAT_BENCHMARK.md). Dùng `php artisan test --filter=KnowledgeLanguageTest` để kiểm các trường hợp tiếng Việt, `KnowledgeCurationTest` để kiểm khi thiếu nguồn, `ChatBenchmarkTest` để kiểm bộ chấm.
- [Bộ 3.1E](../../api/resources/evaluation/31e.json) gồm 12 câu FAQ/hướng dẫn, 12 câu thông số, 12 câu chiều cao và 24 câu cần trả rỗng. Các ID E001–E060 và câu đã chuẩn hóa được kiểm trùng với bộ phát triển và [3.1D](../../api/resources/evaluation/31d.json). Câu cùng chủ đề có thể dùng chung nguồn chuẩn. Bộ này chỉ đo truy hồi. Dùng 3.1D để đo thêm tư vấn nhiều lượt.

## Đọc đúng kết quả

Đo bằng Laravel và MySQL 8.4 riêng có 41 sản phẩm, 126 biến thể, 155 nguồn, chỉ mục `vi-word-bigram-v1` và `top_k=4`. Các câu tra một mẫu có sẵn slug làm bối cảnh. Không truyền đáp án vào dịch vụ. Câu trả rỗng được chấm riêng. Mẫu số Hit@4 bao gồm mọi câu cần nguồn, kể cả khi chưa duyệt. Đúng đủ còn yêu cầu hạng đầu đúng phiên bản, có trích dẫn và các trường hoặc tập cỡ đúng như kỳ vọng.

| Bộ đề | Lần đầu trước khi sửa nhóm đó | Đo lại trên kho xem trước | Hit@4 sau sửa | Trả rỗng đúng |
| --- | ---: | ---: | ---: | ---: |
| 400 câu phát triển | 400/400 | 400/400 | 289/289 | 111/111 |
| 3.1D | 72/100 | 100/100 | 80/80 | 20/20 |
| 3.1E | 33/60 | 60/60 | 36/36 | 24/24 |
| 20 câu diễn đạt khác, đo sau khi sửa hai bộ trên | 11/20 | 20/20 | 16/16 | 4/4 |

- 3.1D đạt 40/40 kịch bản với 55/55 lượt tư vấn, trong đó 10/10 kịch bản nhiều lượt. Kiểm riêng giá, tồn và cỡ trên từng thẻ. Tất cả 13 ca hỏi cỡ cụ thể của 3.1D và 7 ca tương ứng của 3.1E đều đúng khi xem trước.
- Một lượt đo có p95 truy hồi 15,599 ms trên 3.1D và 13,071 ms trên 3.1E. P95 tư vấn 3.1D là 17,743 ms. Chỉ đo lời gọi dịch vụ PHP, chưa gồm HTTP, giao diện, tải đồng thời hay thời gian gọi Gemini.
- R004, R013 và R025 còn các đoạn phụ cùng chủ đề sau bài đúng. Ví dụ R004 có cả hướng dẫn bỏ chọn khi xóa món. Khi ghép bước sinh câu trả lời cần kiểm riêng từng ý với đoạn được dẫn. Hit@4 không phản ánh độ chính xác của tất cả đoạn phụ.
- Bộ [20 câu diễn đạt khác](31e-paraphrases.json) được soạn nội bộ sau lượt sửa đầu, tách khỏi hai bộ mặc định. Lần đầu trúng nguồn 7/16 và trả rỗng đúng 4/4. P002 và P004 tìm sai bài, bảy câu P005, P006, P008, P009, P012, P015, P016 không có kết quả. Sau khi xác định nguyên nhân và sửa đã đạt 20/20. Đây cũng là bộ hồi quy từ thời điểm đó. Châu và Đức Huy vẫn giữ riêng B04. Chưa đo kiểm độc lập bằng B04.

Để kiểm lại nhóm câu diễn đạt khác, truyền tệp qua luồng chuẩn. Dấu tính từ dữ liệu nhận có thể khác dấu tệp do PowerShell bổ sung xuống dòng. Trong chế độ này báo cáo chỉ ghi mã ca, số lượt, thời gian và mã lỗi ở phần chi tiết.

```powershell
$OutputEncoding = [System.Text.UTF8Encoding]::new($false)
Get-Content -Raw -Encoding UTF8 docs/chat/31e-paraphrases.json | docker compose exec -T api php artisan chat:benchmark --stdin --preview
```

### Khi kho chưa công khai đủ

| Trạng thái kho | Đúng đủ 3.1D | Đúng đủ 3.1E | Tư vấn 3.1D |
| --- | ---: | ---: | ---: |
| Xem trước 155 nguồn | 100/100 | 60/60 | 40/40 |
| Giả lập 81 nguồn được đề nghị duyệt | 70/100 | 53/60 | 40/40 |
| 0 nguồn công khai | 20/100 | 24/60 | 36/40 |

Trong giao dịch MySQL riêng, admin thử duyệt 81 mã được đề nghị. Hệ thống tìm đúng 50/50 và 29/29 câu có nguồn khả dụng. 30 và 7 câu thiếu nguồn đều trả rỗng. Vẫn ghi các câu này là chưa đạt mục tiêu phục vụ. Đã hoàn tác và xác nhận 0 mã công khai sau thử. [Bài kiểm tra từng phần](../../api/tests/Feature/KnowledgeCurationTest.php) kiểm cả trường hợp không được trả bài gần nghĩa thay thế.

Khi kho trống, các câu S018, S019, S020, S039 lượt 1 dừng ở `thieu_nguon`. Cần người phụ trách đối chiếu và duyệt từng bảng, gồm `co-trek-marlin-5-gen-3` và `co-giant-escape-3` cho những câu này. Không tự động duyệt hàng loạt để làm tăng điểm.

## Những thay đổi quan trọng

| Nhóm | Cách xử lý | Điều kiện dừng |
| --- | --- | --- |
| Chiều cao | [RiderSize](../../api/app/Services/Rag/RiderSize.php) chuẩn hóa cách đọc số chung với [ShoppingLanguage](../../api/app/Services/Chat/ShoppingLanguage.php). “Mét bảy tư vấn” là 170 cm, “mét bảy tư” là 174 cm. Phân biệt chữ “năm” của đời xe. | Không tự chọn một trong hai số đo hoặc hai cỡ. Không coi chiều cao yên hay vòng đầu là chiều cao người đi xe. |
| Khung | Giữ M/L, cỡ giao nhau, nhãn được hỏi và kết luận riêng. Nhận nhãn chữ đứng riêng khi đi với câu hỏi rõ về độ vừa. | Không tự lấy số trong tên xe làm cỡ. Không bỏ qua đời hoặc thị trường không khớp. |
| Thông số | [ProductQuestion](../../api/app/Services/Rag/ProductQuestion.php) tách điều kiện có sẵn khỏi trường muốn tra. “Bánh 29 lốp gì” kiểm cỡ 29 và chỉ trả trường lốp. Kiểm cả loại bơm sàn hoặc bơm tay. | Đòi giá trị khớp metadata và nội dung chính đoạn trích. Chặn bánh 29.4 khi hồ sơ chỉ có 29, sai loại bơm, sai phiên bản và thuộc tính không có căn cứ. |
| FAQ | [ArticleQuestion](../../api/app/Services/Rag/ArticleQuestion.php) phân biệt báo giá trong giỏ, giữ chỗ, giỏ sau đặt đơn, tiền ship, quay về từ Stripe và tra cứu giao dịch của cá nhân. | Từ chối câu đòi số tiền, thời hạn hay kết quả giao dịch chưa xác minh. Không suy trạng thái đơn từ FAQ. |
| Hướng dẫn | Tính thêm điểm cho tối đa hai cụm từ có bằng chứng ở cả câu hỏi và bài. Giữ ngưỡng trùng từ 60% và điểm liên quan 2,0. So sánh road và gravel theo hai loại mặt đường phải có cả hai dòng và cả hai mặt đường trong bài. | Không lấy bài mũ bảo hiểm cho câu thử khung. Không đoán theo mã lốp khác chỉ vì trùng đường kính. |
| Đo lường | Khóa dấu hai bộ, kiểm trùng, giữ số thực trong JSON để MRR bằng `1.0` vẫn có đúng kiểu. Không đưa câu thử vào chỉ mục. | Đổi bộ đề, nội dung, giá hay tồn phải lập mốc mới và lưu lý do. |

## Việc còn lại trước khi triển khai thực tế

1. Xác minh 69 mã còn chờ, phân biệt 5 mã minh họa, rà mục đích theo mẫu và các bảng Domane 50, Diverge 49, FX 2 Gen 4 theo [phiếu 3.1C](RAG_CURATION.md). Admin duyệt từng phiên bản rồi chạy lại hai bộ trên kho công khai.
2. Dùng kết quả trên làm mốc đối chiếu khi thử Gemini Embedding và Hybrid Search. Giữ nguồn đúng phiên bản, kiểm quyền và tra giá, tồn trực tiếp từ MySQL. Đo cả trường hợp nhà cung cấp bị lỗi và độ trễ dưới tải.
3. Khi có luồng trả lời đầy đủ, chốt phiên bản trước khi người giữ B04 đo. Tách điểm tìm nguồn khỏi đúng nội dung, đúng SKU, trích dẫn, bảo mật và trải nghiệm hội thoại. Không dùng B04 để chỉnh quy tắc.
