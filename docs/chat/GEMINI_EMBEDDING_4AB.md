# 4A và 4B · Tích hợp Gemini Embedding và lưu vector riêng

Backend Laravel, MySQL 8.4 · `featurebe/thokhang-gemini` · Nền `03a6aa2` · 29/12/2026

## 1. Cách kiểm tra trên máy của bạn

Trong PowerShell tại `CNM-be`, dùng Docker development như [README](../../README.md). Nếu đang dùng bản đóng gói, chạy `docker compose up -d --build` để ảnh API có mã mới. Khi API khởi động lại, Compose chạy migration còn thiếu. Với container development đang chạy và đã gắn thư mục mã, có thể chỉ chạy riêng migration này.

```powershell
docker compose exec -T api php artisan migrate --path=database/migrations/2026_12_29_000002_create_embedding_tri_thuc_table.php
docker compose exec -T api php artisan rag:audit --released --json
docker compose exec -T api php artisan rag:embeddings
docker compose exec -T api php artisan rag:search "Dầu bám má phanh thì phải làm sao?"
```

Chạy lại migration đã áp dụng không thêm bảng thứ hai. Không cần xóa volume, nhập lại SQL hay lập lại chỉ mục local. Quyết định duyệt nguồn thuộc MySQL từng máy. Nếu số lượng khác, xem [cách kiểm tra nguồn đã duyệt](RAG_REVIEW_32C.md) trước.

| Lệnh | Tác dụng | Có gọi dịch vụ ngoài không? |
| --- | --- | --- |
| `rag:embeddings` hoặc `rag:embeddings --json` | Đếm đoạn đủ điều kiện và trạng thái vector của cấu hình đang chọn | Không, kể cả khi bật API |
| `rag:embed` | Thử **một** câu mẫu cố định và in tên model, số chiều, thời gian | Có khi đã bật và có khóa. Có thể tính phí. Để đến 4C |
| `rag:index` | Nạp bản nháp và chỉ mục từ vựng cục bộ | Không |
| `rag:search` | Truy hồi bằng cơ chế cục bộ hiện tại | Không |

Trên máy Khang, `rag:embeddings --json` sau migration có `bat_api=false`, `nguon_hop_le=137`, `doan_hop_le=137`, `chua_tao=137` và `san_sang=0`. Một nguồn có thể có nhiều đoạn. Số đoạn hiện bằng số nguồn là đặc điểm của bộ mẫu. 13 nguồn chờ xác minh và 5 xe minh họa vẫn chưa được duyệt. Không có vector mô phỏng trong DB làm việc.

## 2. Cấu hình 4A

Dùng [mẫu gốc](../../.env.example) với Docker hoặc [mẫu Laravel](../../api/.env.example) khi chạy PHP trực tiếp. Không cần thêm khóa ở bước này. Giữ nguyên cấu hình MySQL và APP_KEY của máy.

```dotenv
RAG_ENABLED=false
RAG_EMBED_PROVIDER=gemini
GEMINI_API_KEY=
RAG_GEMINI_MODEL=gemini-embedding-2
RAG_DIMENSIONS=1536
RAG_MAX_INPUT_CHARS=1000
RAG_SERVER_BUDGET_MS=4500
RAG_EMBED_CAP_MS=1800
```

- [EmbeddingProvider](../../api/app/Contracts/EmbeddingProvider.php) định nghĩa ba thao tác lấy cấu hình, tạo vector cho câu hỏi và tạo vector cho tài liệu. [Laravel](../../api/app/Providers/AppServiceProvider.php) chọn bộ xử lý theo `RAG_EMBED_PROVIDER`. Chỉ `gemini` và `openai` được hỗ trợ. Chọn sai hoặc thiếu khóa sẽ dừng yêu cầu. Không tự chuyển văn bản sang dịch vụ khác.
- [GeminiEmbeddingService](../../api/app/Services/Rag/GeminiEmbeddingService.php) gọi `embedContent` với một phần văn bản, dùng header `x-goog-api-key` và `outputDimensionality=1536`. Câu hỏi dùng tiền tố `task: question answering | query:`, tài liệu dùng `title: … | text: …`. Đây là quy ước `qa-v1` cho [Gemini Embedding 2](https://ai.google.dev/gemini-api/docs/embeddings). Không gửi trường `taskType` của thế hệ trước. Xem [hợp đồng REST](https://ai.google.dev/api/embeddings).
- Bộ [OpenAI cũ](../../api/app/Services/Rag/EmbeddingService.php) vẫn dùng `OPENAI_API_KEY` và `RAG_EMBED_MODEL` khi chọn đích danh `openai`. `RAG_ANSWER_MODEL` là cấu hình thử nghiệm cũ, chưa tham gia sinh câu trả lời.
- [Lớp HTTP](../../api/app/Services/Rag/HttpEmbeddingProvider.php) giới hạn nội dung, kiểm đầu vào UTF-8, dấu hiệu thông tin riêng, liên kết, câu lệnh lạ, giá và tồn. Tiêu đề tối đa 255 ký tự. Tổng tiêu đề, một ký tự ngăn cách và nội dung tối đa 1.000 ký tự trước khi thêm tiền tố. Giới hạn cấu hình có thể giảm mức này. Không đưa khóa vào URL, không theo chuyển hướng và không ghi phản hồi thô vào thông báo lỗi.
- Đối với luồng chat sau này, chỉ đưa phần câu hỏi công khai đã qua định tuyến vào `embedQuery`. Bộ lọc mẫu không nhận diện được mọi dữ liệu cá nhân. Giá, tồn, đơn hàng, địa chỉ cá nhân và thông tin phiên phải được xử lý cục bộ. Không đưa nguyên lịch sử chat hoặc request vào dịch vụ.
- Mỗi lần gọi chỉ gửi một yêu cầu. Hạn của lượt tính theo `hrtime(true)` bằng nano giây. Từ [4E.1](ON_DINH_4E1.md) mặc định dành tối đa 1.800 ms cho embedding, tối đa 900 ms để kết nối, giữ 350 ms kiểm tra nguồn. Nếu còn dưới 150 ms cho HTTP, dừng trước khi gửi. [EmbeddingException](../../api/app/Services/Rag/EmbeddingException.php) đánh dấu lỗi kết nối, HTTP 408, 429, 500, 502, 503, 504 để worker sau này cân nhắc thử lại. Đọc `Retry-After` dạng thời điểm HTTP hoặc số giây tối đa chín chữ số cho 429 hoặc 503. Chưa tự chạy lại.
- Vector phải là danh sách 1.536 số hữu hạn, có tổng bình phương dương và hữu hạn. Không dùng vector toàn 0, phần tử kiểu chuỗi, thiếu chiều, phản hồi kèm lỗi hoặc trộn các mô hình.

## 3. Lưu trữ 4B

[Migration](../../api/database/migrations/2026_12_29_000002_create_embedding_tri_thuc_table.php) tạo bảng `embedding_tri_thuc`. [EmbeddingStore](../../api/app/Services/Rag/EmbeddingStore.php) lập chỉ mục theo từng ID đoạn đã công bố. Bảng `doan_tri_thuc` vẫn giữ FULLTEXT và vector local để kiểm tra tính toàn vẹn và phục vụ tìm kiếm hiện tại.

| Cột | Ý nghĩa |
| --- | --- |
| `id`, `doan_tri_thuc_id` | Khóa chính và khóa ngoại tới đoạn. Xóa hẳn đoạn mới xóa theo bản ghi phụ |
| `nha_cung_cap`, `mo_hinh`, `so_chieu`, `dinh_dang` | Cùng ID đoạn tạo khóa duy nhất. Hai mô hình cùng số chiều vẫn có các vector riêng |
| `dau_noi_dung` | SHA-256 của mã nguồn, phiên bản, dấu nguồn, thứ tự đoạn, tiêu đề và nội dung |
| `trang_thai`, `ma_luot` | Đang xử lý, sẵn sàng hoặc lỗi. Mã lượt chỉ có trong lúc chờ kết quả |
| `vec` | JSON 1.536 phần tử khi sẵn sàng. MySQL kiểm dạng và độ dài. Laravel kiểm từng số khi ghi và đọc |
| `ngay_tao`, `ngay_cap_nhat` | Thời điểm tạo và cập nhật. Mốc cập nhật dùng để phát hiện lượt bị treo |

**Quy trình xử lý một đoạn**

1. `index(id)` kiểm tra cờ bật. Trong giao dịch ngắn, khóa nguồn, kiểm lại bằng [KnowledgeReader](../../api/app/Services/Rag/KnowledgeReader.php) rồi kiểm phiên bản và cấu hình. Bỏ qua đoạn chưa duyệt, đã hết hạn, bị thu hồi, sai nội dung hoặc đã có vector hợp lệ.
2. Ghi trạng thái `dang_xu_ly` cùng mã lượt riêng. Nếu đã có lượt cùng đoạn còn hiệu lực, trả về mà không gọi thêm. Sau 120 giây, lượt mới có thể tiếp quản. Đây là thời hạn nội bộ đề xuất cho xử lý nền.
3. Kết thúc giao dịch rồi mới gọi nhà cung cấp với tiêu đề và nội dung. Khi tích hợp worker ở 4C, gọi `index` sau khi giao dịch duyệt đã commit, bên ngoài giao dịch do bên gọi tạo.
4. Kiểm tra lại nguồn, dấu, cấu hình và quyền của lượt trước khi ghi. Chỉ lượt còn sở hữu bản ghi mới được hoàn tất. Nếu nguồn đổi hoặc bị thu hồi, loại kết quả. Lỗi nhà cung cấp để lại `loi` và vector rỗng. Phản hồi cũ không được ghi đè lượt mới.
5. `read(id)` trả vector sau khi kiểm lại điều kiện đọc. Thu hồi làm vector cũ mất quyền sử dụng ngay, dù bản ghi có thể còn trong MySQL. Bản mới được duyệt cần vector của chính nó. Khi tích hợp xếp hạng, tiếp tục kiểm nguồn trước khi trích dẫn cho khách.

`chua_tao` và `can_tao_lai` là kết quả kiểm kê. Mục sau gồm lượt quá hạn, sai dấu hoặc vector hỏng. Chỉ đếm các đoạn đang được phép sử dụng và đúng cấu hình đã chọn. Lệnh kiểm kê không tự sửa dữ liệu.

Có thể đối chiếu số bản ghi vật lý bằng MySQL Workbench.

```sql
SELECT nha_cung_cap, mo_hinh, so_chieu, dinh_dang, trang_thai, COUNT(*) AS so_doan
FROM embedding_tri_thuc
GROUP BY nha_cung_cap, mo_hinh, so_chieu, dinh_dang, trang_thai;
```

Bảng trống ở giai đoạn này là bình thường. Truy vấn SQL trên có thể gồm cả bản ghi lịch sử sau khi có dữ liệu thật.

## 4. Kiểm thử và bàn giao

Chạy ở `CNM-be` với MySQL thử riêng. Compose dùng bản sao mã và cơ sở dữ liệu tạm. Không chạy PHPUnit trên DB làm việc.

```powershell
docker compose -p tk4test -f compose.cart-test.yaml run --rm -T api php artisan test --filter=Embedding
docker compose -p tk4test -f compose.cart-test.yaml run --rm -T api php artisan test
docker compose -p tk4test -f compose.cart-test.yaml run --rm -T api php vendor/bin/pint --test
docker compose -p tk4test -f compose.cart-test.yaml down
```

- [Kiểm thử Gemini](../../api/tests/Feature/GeminiEmbeddingServiceTest.php) và [bộ thử cũ](../../api/tests/Feature/EmbeddingServiceTest.php) kiểm định dạng câu hỏi, tài liệu, khóa tách riêng, lỗi timeout, đổi hướng, phản hồi hỏng và giới hạn nhà cung cấp.
- [Kiểm thử lưu trữ](../../api/tests/Feature/EmbeddingStoreTest.php) chạy 137 đoạn với HTTP giả, loại 18 nguồn nháp, so nguyên trạng các dòng chỉ mục local. Thử thêm trường hợp lập chỉ mục lặp, khác nhà cung cấp, thu hồi ngay trong lúc chờ, trả chậm, dữ liệu lỗi, ẩn sản phẩm, duyệt lại và hết hạn. Ca tự động mô phỏng hai lượt xen kẽ trong callback. Kiểm tra bổ sung trên MySQL thử tách riêng bằng hai tiến trình PHP, giữ tiến trình đầu chờ HTTP giả lập rồi yêu cầu cùng đoạn từ tiến trình thứ hai. Tiến trình thứ hai thấy một lượt đang xử lý và bỏ qua. Tổng cộng đúng một yêu cầu giả và một bản ghi sẵn sàng. Thử tiếp với hai tiến trình và bài phanh yếu. Quản trị viên thu hồi trong lúc chờ, tiến trình đầu bỏ kết quả và số bản ghi của đoạn bị thu hồi bằng 0. Chưa kiểm tra tải thực tế với nhiều worker.
- Đã thử tạo bảng, rollback một migration và tạo lại trên MySQL thử. Chỉ thao tác rollback trong DB thử riêng vì hàm `down()` xóa bảng phụ và toàn bộ vector trong đó. Khi cần ngừng gọi ngoài, giữ `RAG_ENABLED=false` rồi nạp lại môi trường Docker.
- Kết quả ngày 29/12/2026 · 76 ca embedding, 453 lần kiểm tra. Toàn bộ backend đạt 840/840 ca với 14.394 lần kiểm tra trên MySQL thử. Pint đạt 324 tệp. Kiểm tra sau migration local cho thấy 137 nguồn công khai đúng phiếu và 18 bản nháp như [mốc 3.2C](RAG_REVIEW_32C.md).

**Cập nhật ngày 30/12/2026** · Đã thử một câu mẫu bằng `rag:embed` và đánh giá nhóm nhỏ bằng [quy trình 4C.2](GEMINI_PILOT_4C2.md). Các số liệu ở trên là mốc trước khi chạy API thật. Khóa lấy riêng tại [Google AI Studio](https://aistudio.google.com/apikey) và chỉ cấu hình ở backend. Không ghi khóa vào Git, React, chat hay ảnh chụp. Trước khi dùng Gemini ở phiên bản hiện tại, áp dụng thêm migration và đọc [quy trình hạn mức 4C.3](GEMINI_BATCH_4C3.md). Các lệnh Gemini dùng chung ngân sách MySQL.

[4D · Tìm kiếm ngữ nghĩa](SEMANTIC_SEARCH_4D.md) dùng lại vector đã duyệt và ngân sách chung. Đọc [số đo 32 câu](benchmark-4d.json) trước khi chạy thêm. Xem [4E · Tìm kiếm kết hợp](HYBRID_SEARCH_4E.md) để đối chiếu ba cách xếp hạng.
