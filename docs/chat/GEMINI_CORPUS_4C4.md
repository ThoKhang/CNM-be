# 4C.4 · Lập chỉ mục và đánh giá toàn kho xe đạp

> Từ [4E.1](ON_DINH_4E1.md), dùng `RAG_EMBED_RPD` theo ngày Thái Bình Dương. Mặc định chờ embedding 1.800 ms. Giữ nguyên kết quả và cấu hình lịch sử khi đối chiếu.


Ngày 30/12/2026 theo giờ Việt Nam · Backend Laravel, MySQL · nhánh `featurebe/thokhang-gemini` · nền `42076f8`

[Đề và đáp án](../../api/resources/evaluation/4c4.json) · [13 lô tài liệu](batch-4c4.json) · [Kết quả từng câu](benchmark-4c4.json) · [Hướng dẫn xử lý lỗi và hạn mức](GEMINI_BATCH_4C3.md)

## 4C.4A · Cấu hình dùng để đo

Đã đặt trên máy chạy thử trong `.env` gốc của `CNM-be`. Giữ API key riêng tại backend. Không đưa khóa vào file dùng chung. Thay đổi cục bộ này không tự đi theo Git sang máy khác.

| Biến | Máy đo 4C.4 | Mẫu của repo |
| --- | ---: | ---: |
| `RAG_EMBED_RPM` | 30 | 15 |
| `RAG_EMBED_24H` | 500 | 50 |
| `RAG_EMBED_BATCH` | 10 | 5 |
| `RAG_EMBED_AUTO` | false | false |

Tại thời điểm 4C.4, ứng dụng dùng cửa sổ trượt theo phút và 24 giờ trên cùng MySQL. Ảnh AI Studio do nhóm cung cấp khi chạy cho thấy dự án có mức 100 yêu cầu/phút, 30.000 token/phút và 1.000 yêu cầu/ngày cho Gemini Embedding 2. Luôn kiểm tra lại hạn mức trên dự án Google dùng để chạy. Các lệnh này không đếm token và không thấy lượt gọi từ máy dùng MySQL khác. Trước khi có bảng ngân sách, nhóm đã ghi nhận 41 lượt thử. Đừng cộng số trên ảnh với bộ đếm nội bộ vì có thể trùng lượt.

Mỗi đoạn hoặc câu được gửi riêng, cách nhau ít nhất 2 giây trong cùng lượt chạy. Chỉ tăng thời gian chờ HTTP cho các tiến trình lập chỉ mục và đo lên 3.500 ms. Giới hạn kết nối khi đó là 1.750 ms. Mặc định ứng dụng vẫn chờ tổng 900 ms và kết nối 450 ms. Không bật lịch gọi Gemini, không tự duyệt nguồn, không thay đổi billing.

## 4C.4B · Đã lập chỉ mục 137 đoạn

| Nhóm | Có sẵn | Tạo thêm | Sẵn sàng | P50 tạo (ms) | P95 tạo (ms) |
| --- | ---: | ---: | ---: | ---: | ---: |
| Hướng dẫn | 13 | 27 | 40 | 597,36 | 703,67 |
| FAQ | 3 | 37 | 40 | 548,42 | 645,71 |
| Sản phẩm | 0 | 35 | 35 | 639,53 | 870,25 |
| Bảng cỡ | 0 | 22 | 22 | 671,50 | 752,23 |
| **Tổng** | **16** | **121** | **137** | **608,67** | **799,87** |

12 lô 10 đoạn và 1 lô 1 đoạn. Cả 121 lượt đều thành công ngay lần đầu. Thời gian lập chỉ mục gồm đọc và kiểm tra nguồn, gửi yêu cầu, xác nhận lại và ghi MySQL. Không tính nghỉ giữa hai lượt hoặc quét danh sách trước lô. Lượt chậm nhất là 909 ms. Bộ đếm chuyển từ 8 lên 129. Các bản ghi vẫn ở `embedding_tri_thuc` trên máy đã chạy, không thêm bảng ở giai đoạn này.

Đối chiếu [phiếu duyệt](../../api/resources/rag/review.json) và kết quả kiểm kê cho thấy 155 nguồn, trong đó 137 nguồn đang công khai và 18 bản nháp. Có 13 nguồn cần xác minh và 5 nguồn minh họa trong nhóm bản nháp. Cảnh báo sẵn có về cỡ khung 50 của Trek Domane AL 2 Gen 4 vẫn cần nhóm danh mục xác minh. Việc lập đủ vector cho các nguồn hợp lệ không khắc phục chỗ thiếu đó.

## 4C.4C · Kiểm tra tính toàn vẹn

- Kiểm tra trực tiếp MySQL cho thấy 137 ID đoạn, 137 ID nguồn và 137 vector khác nhau cho `gemini-embedding-2`, `qa-v1`. Độ dài nhỏ nhất và lớn nhất đều là 1.536. Không có đoạn chờ, đang xử lý, lỗi hoặc cần tạo lại trong phạm vi đã duyệt.
- [EmbeddingStore](../../api/app/Services/Rag/EmbeddingStore.php) kiểm tra tính công khai, thời hạn, nội dung, phiếu duyệt, phiên bản, cấu hình mô hình, số chiều, phần tử hữu hạn và độ dài vector khác 0. [EmbeddingCorpus](../../api/app/Services/Chat/Evaluation/EmbeddingCorpus.php) đối chiếu từng mã và dấu SHA-256 của tiêu đề nối với nội dung bằng một dấu cách. Không dùng ID tự tăng của máy làm đáp án dùng chung.
- Bộ đề cố định một đoạn mỗi nguồn. Thiếu bài, thừa bài, nhiều đoạn cùng mã, nội dung đổi hoặc hai vector trùng tuyệt đối đều chặn việc gửi câu hỏi. Tập đánh giá chụp lại dấu phiên bản và vector trước và sau mỗi lượt đo. Nếu khác nhau thì hủy kết quả lượt đó. Không sửa dấu khóa khi chưa duyệt lại nội dung và lập phiên bản đề mới.
- Dấu kiểm tra giúp phát hiện thay đổi và lỗi cấu trúc. Chất lượng ngữ nghĩa phải đo riêng. Không có vector thô, khóa API, nội dung chat, giá, tồn hoặc phản hồi HTTP thô trong báo cáo.

## 4C.4D · Thiết kế phép đo

[Chương trình đánh giá](../../api/app/Services/Chat/Evaluation/EmbeddingEvaluation.php) sử dụng 150 câu hỏi soạn sẵn bằng tiếng Việt. 137 câu có đúng một mã đích đã chọn trước, mỗi tài liệu được hỏi một lần. 13 câu cuối gồm 5 câu ngoài lĩnh vực và 8 câu cần thông tin chưa được xác minh. Có tình huống thực tế, câu bỏ dấu, gõ sai, từ đồng nghĩa, so sánh, thông số, bảng cỡ, câu dễ lẫn giữa sản phẩm và biến thể. Không có câu trùng hoàn toàn với 660 câu cũ đã so theo chữ thường, bỏ dấu và ký tự phân cách. Một số ý định có thể giống nhau.

- Cùng 137 ứng viên cho mọi câu. Đầu vào tài liệu chỉ lấy tiêu đề và nội dung. Gemini dùng đúng định dạng hỏi đáp của dự án. Đối chứng từ vựng dùng `LocalIndex` với cùng văn bản. Mỗi bên chỉ so các vector cùng cách tạo, xếp theo cosine giảm dần, bằng điểm thì theo mã. Đáp án chỉ để chấm sau khi xếp hạng. Không áp dụng lọc SKU, kiểm tra chiều cao, từ khóa bổ sung hay quy tắc từ chối của luồng chat.
- Top 1 và Top 3 tính trên 137 câu có đáp án. MRR là trung bình nghịch đảo hạng nguồn đích. Đo cả độ trễ tạo vector câu hỏi và xếp hạng 137 vector trong bộ nhớ. P50, P95 theo thứ hạng làm tròn lên. Số liệu thời gian tính trên lượt thành công, không gồm thời gian giãn cách, tải toàn kho, so khớp từ vựng, trình duyệt hoặc sinh câu trả lời.
- Phép thử từ chối được chốt trước khi đo. Chỉ coi là có thể dùng kết quả đầu nếu điểm cosine ít nhất 0,70 và khoảng cách với bài thứ hai ít nhất 0,02, sau khi làm tròn riêng điểm và chênh lệch đến 6 chữ số thập phân. Đây là phép khảo sát. Không bật hai ngưỡng này trong ứng dụng. Điểm cosine không phải xác suất câu trả lời đúng.
- Khi thử ngoại tuyến, bộ lọc tiền tệ nhận nhầm ký hiệu 3D ở E079 thành 3đ sau khi bỏ dấu. Đã sửa cách xét ký hiệu đơn vị tiền trong [KnowledgeText](../../api/app/Services/Rag/KnowledgeText.php) và kiểm tra riêng các trường hợp số tiền, điện thoại và dữ liệu nhạy cảm.


### Kết quả với API thật

[Xem toàn bộ 150 câu, nguồn đích, bài đứng đầu và quyết định thử](CA_THU_4C4.md). Sáu lượt đo liên tiếp, mỗi lượt 25 câu. Cùng phiên bản kho và cấu hình. Mỗi câu gọi một lần, không có lần gọi lỗi. Cộng 121 lượt tạo tài liệu và 150 lượt thử câu hỏi là 271 yêu cầu mới. Tại thời điểm kết thúc, bộ đếm cục bộ đã dùng 279/500 lượt trong 24 giờ, gồm 8 lượt từ 4C.3. Đây là số liệu nội bộ, hạn mức thực tế của Google có thể khác.

| Phương pháp | Top 1 | Top 3 | MRR |
| --- | ---: | ---: | ---: |
| Gemini Embedding 2 | 134/137 (97,81%) | 137/137 (100,00%) | 0,9891 |
| Cosine từ vựng | 79/137 (57,66%) | 109/137 (79,56%) | 0,7063 |

Với các mốc đề xuất 90% Top 1 và 97% Top 3, truy hồi ngữ nghĩa đạt cả hai trên bộ câu có đáp án. Top 1 tăng 40,15 điểm phần trăm so với cosine từ vựng. Kết quả này chỉ đo thứ hạng nguồn trên bộ câu soạn sẵn. Chưa thể suy ra tỷ lệ tư vấn đúng của chatbot hay mức cải thiện so với toàn bộ luồng truy hồi hiện có.

| Loại nguồn | Số câu | Gemini Top 1 | Gemini Top 3 | Từ vựng Top 1 |
| --- | ---: | ---: | ---: | ---: |
| Hướng dẫn | 40 | 38/40 (95,00%) | 40/40 (100,00%) | 20/40 (50,00%) |
| Câu hỏi thường gặp | 40 | 39/40 (97,50%) | 40/40 (100,00%) | 19/40 (47,50%) |
| Sản phẩm | 35 | 35/35 (100,00%) | 35/35 (100,00%) | 25/35 (71,43%) |
| Bảng cỡ | 22 | 22/22 (100,00%) | 22/22 (100,00%) | 15/22 (68,18%) |

| Nhóm câu có đáp án | Số câu | Gemini Top 1 | Gemini Top 3 | Từ vựng Top 1 |
| --- | ---: | ---: | ---: | ---: |
| Tình huống | 22 | 20 | 22 | 10 |
| Diễn đạt khác | 12 | 11 | 12 | 2 |
| Viết không dấu | 14 | 14 | 14 | 9 |
| Gõ sai | 9 | 9 | 9 | 2 |
| Nội dung dễ lẫn | 24 | 24 | 24 | 16 |
| Thuật ngữ chuyên môn | 8 | 8 | 8 | 8 |
| An toàn | 4 | 4 | 4 | 2 |
| So sánh | 11 | 11 | 11 | 6 |
| Sản phẩm | 16 | 16 | 16 | 11 |
| Bảng cỡ | 17 | 17 | 17 | 13 |

### Khi nguồn đúng không đứng đầu

| Câu | Cần tìm | Gemini xếp đầu | Hạng đích | Chênh hai bài đầu | Thử lọc |
| --- | --- | --- | ---: | ---: | --- |
| E012 | `hd-gravel` | `hd-road-gravel` | 2 | 0,009380 | Dừng |
| E030 | `hd-phu-kien` | `hd-touring` | 2 | 0,023341 | Giữ sai |
| E051 | `faq-dia-chi` | `faq-dia-chi-dau` | 2 | 0,005247 | Dừng |

E012 hỏi đường nhựa và sỏi. Hướng dẫn so sánh road với gravel gần nghĩa với bài riêng về gravel. E030 tập trung vào đồ cần chuẩn bị, trong khi bài đứng đầu nói về touring. E051 hỏi việc chọn lại địa chỉ mặc định khi đã có nhiều địa chỉ, khác với lần tạo địa chỉ đầu tiên. Cần đối chiếu hành động người dùng hỏi với nội dung bài. Điểm cao hay khoảng cách lớn một mình đều chưa đủ.

### Kiểm tra tình huống thiếu căn cứ

Trong 137 câu có đáp án, hai ngưỡng khảo sát giữ đúng 126 câu, giữ nhầm 1 câu và dừng 10 câu. Trong 13 câu không có đáp án, dừng đúng 12/13 (92,31%) và giữ nhầm 1 câu. Nếu luôn lấy kết quả đầu thì cả 13 câu đều gắn nhầm nguồn.

| Nhóm | Dừng đúng | Giữ nhầm | Mã bị giữ nhầm |
| --- | ---: | ---: | --- |
| Ngoài lĩnh vực | 5/5 | 0 | — |
| Thiếu căn cứ | 7/8 | 1 | E144 |

Tỷ lệ dừng đúng 92,31% chưa đạt mốc đề xuất 95%. Chỉ có 13 câu, mỗi lỗi làm thay đổi khoảng 7,69 điểm phần trăm. E144 hỏi số Nm chính xác của bu lông pô tăng ZXQ-71 đời 2012. Bài `hd-luc-siet` có điểm 0,700134, chênh 0,117946. Bài này chỉ hướng dẫn cách tra tài liệu, không nêu thông số cho chi tiết đó. Không đủ căn cứ để đưa ra con số. Khi xây dựng 4D cần kiểm tra đúng linh kiện, phiên bản và trường thông số trước khi sử dụng nguồn. Có thể hỏi người dùng về mã hoặc tài liệu hãng và chuyển kỹ thuật viên khi cần. Với E146 và E150, cũng phải ngăn việc lấy cỡ hay thông số của xe gần tên khi thiếu tài liệu của mẫu được hỏi.

### Thời gian trên máy đo

| Công đoạn | Mẫu | P50 (ms) | P95 (ms) | Lâu nhất (ms) |
| --- | ---: | ---: | ---: | ---: |
| Tạo vector câu hỏi qua API | 150 | 498,211 | 568,310 | 892,930 |
| Xếp 137 tài liệu trong bộ nhớ | 150 | 24,873 | 29,965 | 32,104 |
| Tổng hai công đoạn theo từng câu | 150 | 522,038 | 594,361 | 919,828 |

Có 0/150 lượt tạo vector câu hỏi vượt 900 ms. Phép đo dùng giới hạn 3.500 ms nên chưa xác nhận tỷ lệ thành công với cấu hình mặc định của ứng dụng. Khi ghép 4D, cần thử tình huống mất mạng, lỗi 429, trả chậm, đo thời gian toàn luồng và giữ tìm kiếm cục bộ làm dự phòng.

## 4C.4E · Kiểm tra hồi quy

| Bộ | Kết quả | Nhận xét |
| --- | --- | --- |
| Laravel trên MySQL thử | 866/866, 15.677 lần kiểm tra | Bao gồm kiểm tra 150 câu với HTTP giả |
| Tích hợp toàn kho riêng | 2/2, 461 lần kiểm tra | Lập chỉ mục qua nhiều ngày giả lập, đổi nguồn, trùng vector, tiếp tục sau 429 |
| Laravel Pint | 339 tệp đạt | Kiểm tra cả tệp mới |
| Truy hồi công khai 31d | 96/100 | 4 nguồn chưa sẵn sàng, như mốc 3.2C |
| Truy hồi công khai 31e | 60/60 | Giữ nguyên mốc |
| Truy hồi công khai 32c | 32/32 | Giữ nguyên mốc |
| Tư vấn cục bộ 31d | 40/40 | Chạy riêng với Gemini tắt |

[Bằng chứng hồi quy](regression-4c4.json) · [Mốc 3.2C](RAG_REVIEW_32C.md). Lệnh 31d trả mã lỗi vì R006 cần `faq-hoan-loi`, R014 cần `faq-chat-khach`, R017 cần `faq-thong-tin-the` và R075 cần `co-trek-domane-al-2-gen-4`. Không thay đổi đáp án hoặc mở bản nháp để tăng điểm. Các phép thử công khai của backend có cơ chế lọc và từ chối riêng. Chúng không dùng cùng bộ câu với 4C.4.


### Kết luận và đầu việc cho 4D và 4E

1. **Giữ mốc để so sánh**. Đã lập đủ kho công khai, kiểm tra toàn vẹn và đo 150 câu thật. Đọc tiếp [kiểm tra bằng chứng 4C.5](GEMINI_EVIDENCE_4C5.md) và [tìm kiếm ngữ nghĩa 4D](SEMANTIC_SEARCH_4D.md). Chưa đưa xếp hạng Gemini độc lập vào tư vấn khách hàng.
2. **Giữ điều kiện bắt buộc**. Với mã xe, đời xe, kích cỡ và thông số kỹ thuật, dùng bộ lọc theo danh mục và loại bài. Câu phụ thuộc giá hay tồn phải tra dữ liệu hiện tại. Chỉ dùng nguồn được duyệt và đúng phiên bản. Bài hướng dẫn chung có thể giải thích cách tra cứu, không đủ căn cứ cho một trị số cụ thể.
3. **4E · Xếp lại các ứng viên**. Kết hợp từ khóa và ngữ nghĩa trên cùng phạm vi cho phép. Kiểm tra riêng E012, E030, E051 và 10 câu có đáp án bị dừng. Tránh chặn cứng chỉ vì hai bài sát điểm. Khi không đủ bằng chứng, hỏi lại hoặc nhờ nhân viên hỗ trợ.
4. **Thử lại trên bộ khác**. Giữ 150 câu này làm kiểm thử hồi quy. Bổ sung bộ độc lập có nhiều tình huống sai đời, sai SKU, thiếu bảng cỡ, mã linh kiện lạ và thông số nguy hiểm. Chấm riêng truy hồi, từ chối, tỷ lệ câu có đáp án bị chặn và độ trễ tổng. Không chỉnh ngưỡng theo E144 rồi dùng chính E144 để kết luận đã an toàn.
5. **Đối chiếu dữ liệu còn thiếu**. Chỉ thay đổi trạng thái của 18 bản nháp sau khi nhóm phụ trách có căn cứ và xác nhận. Nếu kho thay đổi, cập nhật phiên bản đề và lập báo cáo mới để so đúng phạm vi.

## Cách nhóm kiểm tra và chạy lại

Mở PowerShell trong `CNM-be`. Docker development cần đúng hai tệp Compose. Nếu đã chạy đúng bản, bỏ qua lệnh khởi động. Khi sửa `.env` hoặc đổi từ ảnh đóng gói sang development, tạo lại container từ mã hiện tại.

```powershell
docker compose -f compose.yaml -f compose.dev.yaml up -d --build
docker compose exec -T api php artisan rag:audit --released --json
docker compose exec -T api php artisan rag:embeddings --json
docker compose exec -T api php artisan rag:embedding-batch --scope=all --json
docker compose exec -T api php artisan rag:embedding-evaluate --json
```

Các lệnh kiểm tra không gửi yêu cầu đến Gemini. Nếu máy khác có ít tài liệu hơn, đối chiếu [phạm vi đã duyệt](RAG_REVIEW_32C.md), đọc [cách lập chỉ mục](GEMINI_BATCH_4C3.md) và áp dụng migration. Không cần xóa volume hoặc nhập lại SQL. Các vector chỉ nằm trong MySQL trên máy đã tạo. Để giữ hạn mức chung của nhóm, có thể đọc kết quả đã lưu hoặc chạy kiểm thử HTTP giả ở cuối trang.

| Tình trạng | Cách xử lý |
| --- | --- |
| `incomplete_corpus`, mã thoát 1 | Kiểm tra từng mã trong `audit.issues`. Chưa chạy câu hỏi. |
| `khong_con_hop_le`, `khac_bo_de`, `nhieu_doan` | So nội dung, số đoạn, ngày duyệt, tài liệu đối chiếu và phiên bản. Xác nhận phạm vi trước khi lập đề mới. |
| `thieu_vector_hoac_khong_khop_phieu` | Kiểm tra phiếu và `rag:embedding-batch --scope=all`. Chỉ tạo đoạn còn thiếu sau khi xem danh sách. |
| `trung_vector` | Kiểm tra đầu vào và ánh xạ đoạn. Không tự xóa dữ liệu hoặc nới lỏng điều kiện để lấy điểm. |
| `preview`, mã 0 | Kho khớp đề. Xem `question_count`, `max_requests`, `budget_before` và hạn mức trên dự án Google. |
| `partial` hoặc `complete`, mã 0 | Đo thành công khoảng đã chọn hoặc toàn đề. Chỉ công bố điểm toàn kho khi có đủ E001–E150. |
| `interrupted`, mã 1 | Giữ JSON, đọc `error.step`, mã HTTP, `budget_after` và thời gian chờ. Sau khi xử lý nguyên nhân, chạy tiếp từ câu dừng. Lệnh không tự thử lại. |
| `invalid`, mã 2 | Kiểm tra biến môi trường, migration, khóa tiến trình, cấu hình và phiên bản đề. Nếu nguồn thay đổi trong lúc đo, bỏ kết quả bị ảnh hưởng. |

### Chỉ khi cần dùng hạn mức thật

Để bù các đoạn thiếu trên máy có dữ liệu đúng, kiểm tra danh sách trước từng lần. Mỗi lệnh xử lý tối đa một lô. Không cần chạy trên máy đã báo đủ 137/137.

```powershell
docker compose exec -T -e RAG_EMBED_CAP_MS=3500 api php artisan rag:embedding-batch --scope=all --limit=10 --live --json
```

Để thử lại một phần bộ đánh giá, ví dụ E001 đến E025, dùng lệnh bên dưới. Kiểm tra nội dung và ngân sách trước khi bật `--live`. Chỉ chạy ở local hoặc testing. Chạy toàn đề từ E001 với `--limit=150` có thể dùng tới 150 lượt cả khi đã có mọi vector tài liệu. Không gửi câu tự do, không lưu vector câu hỏi.

```powershell
docker compose exec -T api php artisan rag:embedding-evaluate --from=E001 --limit=25 --json
$out = Join-Path $env:TEMP "rag-4c4-E001-$(Get-Date -Format yyyyMMdd-HHmmss).json"
docker compose exec -T -e RAG_EMBED_CAP_MS=3500 api php artisan rag:embedding-evaluate --from=E001 --limit=25 --live --json --no-ansi > $out
$rc = $LASTEXITCODE
$result = Get-Content -Raw $out | ConvertFrom-Json
$result.status
$result.error
$result.summary
```

Khi đo nhiều lượt, giữ từng báo cáo. Đối chiếu `sha256`, `audit.corpus_sha256`, `profile` và `embed_cap_ms`. Đảm bảo mỗi ID xuất hiện đúng một lần với đúng nhóm và đáp án. Khi dừng sau E017 và lỗi E018, chạy `--from=E018` với giới hạn tương ứng. Nếu tiến trình chết trước khi xuất JSON thì chạy lại đúng khoảng chưa lưu sau khi kiểm tra ngân sách. Tính lại thống kê trên các dòng hợp lệ bằng `EmbeddingEvaluation::summary`. Không lấy trung bình P95 của các lượt.

### Chạy kiểm thử độc lập

```powershell
docker compose -p rag44test -f compose.cart-test.yaml run --rm -T api php artisan test --colors=never
docker compose -p rag44test -f compose.cart-test.yaml run --rm -T api php artisan test tests/Integration
docker compose -p rag44test -f compose.cart-test.yaml down
```

[Ca kiểm thử bộ đề](../../api/tests/Feature/EmbeddingEvaluationTest.php) kiểm tra 150 câu, cấu hình sai, chặn khi kho thiếu nguồn và thống kê các câu nằm ngoài phạm vi. [Ca tích hợp MySQL](../../api/tests/Integration/EmbeddingCorpusEvaluationTest.php) mô phỏng vector trùng, sai phiên bản, HTTP 429, chạy tiếp sau khi chờ và thu hồi tài liệu khi đang đo. Cả hai bộ dùng HTTP giả.
