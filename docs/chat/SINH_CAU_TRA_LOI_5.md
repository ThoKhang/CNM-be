# Giai đoạn 5 · Trả lời có căn cứ với Gemini

**Thọ Khang · backend Laravel · 30/12/2026** · [4E.1](ON_DINH_4E1.md) · [API chat](CHAT_API_DOCUMENTATION.md) · [Phiếu công việc](../bao-cao/tran-van-tho-khang.md#hien-tai)

Mục tiêu là trả lời một câu hỏi công khai bằng tiếng Việt, chỉ ra căn cứ và biết khi nào cần hỏi thêm. Phiên bản này dùng **tối đa một đoạn đã duyệt cho một câu hỏi**. Tìm kiếm kết hợp chọn đoạn, Gemini soạn câu theo dạng trích xuất và Laravel kiểm lại. Giá, biến thể, số lượng, quyền và đơn hàng thuộc luồng nghiệp vụ riêng.

## 1. Chạy thử từ PowerShell

Mở Docker Desktop và đến thư mục backend. Máy đã chạy 4E.1 chỉ cần kiểm tra dịch vụ và các lệnh đọc dưới đây. Máy mới làm theo [README](../../README.md), [MySQL](../10-cai-dat-mysql.md), [duyệt kho](RAG_RELEASE_32.md) và [kiểm kê chỉ mục](GEMINI_BATCH_4C3.md). Dùng CSDL có nguồn công khai còn hạn. Vector trên máy của một thành viên không tự chuyển qua Git.

```powershell
cd D:\DoAnCMN\CNM-be
docker compose ps
docker compose exec -T api php artisan migrate:status
docker compose exec -T api php artisan rag:embeddings
docker compose exec -T api php artisan rag:answer --json
docker compose exec -T api php artisan rag:answer "Cao 171 cm, Giant Fathom 2 chọn cỡ khung nào?"
docker compose exec -T api php artisan rag:answer "Giant Revolt 2 có phuộc gì?"
docker compose exec -T api php artisan rag:answer "Để xe trong giỏ qua đêm thì cửa hàng có giữ hàng cho mình không?"
docker compose exec -T api php artisan rag:evaluate-answers
```

Các lệnh này không gọi Gemini. Với bảng Giant Fathom 2 bản US 2022 đang dùng, câu đầu phải nêu S từ 163 đến 172 cm và M từ 171 đến 180 cm, khuyên thử cả hai. Với Giant Revolt 2 bản US 2026, câu thứ hai nêu phuộc Advanced-grade Composite. Câu cuối phải phân biệt thêm vào giỏ với tạo đơn thành công.

### Cấu hình để thử thật

Dùng `CNM-be/.env` khi chạy Compose hoặc `api/.env` khi chạy PHP trực tiếp. Đặt `GEMINI_API_KEY` riêng ở backend, cùng khóa dùng cho embedding nếu dự án cấp quyền. Không đưa khóa vào Git, báo cáo, lệnh có lưu lịch sử hay biến Vite. Các tệp mẫu tắt gọi ngoài.

```dotenv
RAG_ENABLED=true
RAG_EMBED_PROVIDER=gemini
RAG_GEMINI_MODEL=gemini-embedding-2
RAG_ANSWER_MODEL=gemini-3.1-flash-lite
RAG_GENERATE_ENABLED=true
RAG_CHAT_ENABLED=false
RAG_GENERATE_RPM=5
RAG_GENERATE_RPD=30
RAG_EMBED_CAP_MS=1800
RAG_GENERATE_CAP_MS=2600
RAG_SERVER_BUDGET_MS=4500
```

Giữ hạn mức embedding đang dùng. Sau khi thay biến môi trường trên máy development, áp dụng lại cấu hình. Với máy mới chưa có bảng ngân sách từ 4C, kiểm tra đúng CSDL và chạy `php artisan migrate` trong container theo hướng dẫn dự án. Giai đoạn 5 dùng lại các bảng đã có.

```powershell
docker compose -f compose.yaml -f compose.dev.yaml up -d --build
docker compose exec -T api php artisan rag:answer --json
docker compose exec -T api php artisan rag:answer "Chọn xe gravel cho đường hỗn hợp" --live --json
```

`--live` cho phép gửi một câu thử công khai ở môi trường local hoặc testing. Kiểm tra `trace.retrieval=hybrid` và `trace.generation=gemini` để xác nhận đã dùng cả hai mô hình. `server` là dữ kiện hoặc cảnh báo do Laravel dựng. `quote` là bản trích khi chạy cục bộ hoặc khi bỏ bản sinh. `none` thường đi cùng câu hỏi lại hoặc thiếu nguồn. Đọc cả `reply.che_do` và `trace.reason`, vì HTTP 200 có thể là một lần dừng an toàn.

## 2. Quyết định cho từng loại câu

| Khách hỏi | Nơi xử lý | Cách kiểm |
| --- | --- | --- |
| Đang có xe nào dưới 10 triệu, SKU, hàng còn bán, đơn cá nhân | [CatalogAdvisor](../../api/app/Services/Chat/CatalogAdvisor.php) trong API phiên | Xem giá, quyền, biến thể và tồn hiện tại bằng SQL. CLI thử kho không có người dùng nên hướng dẫn tra cứu |
| Chọn dòng xe, phân biệt hai dòng, giải thích quy trình giỏ | [GroundedAnswer](../../api/app/Services/Rag/GroundedAnswer.php) gọi [Hybrid Search](../../api/app/Services/Rag/SemanticSearch.php) | Chỉ dùng kết quả `select`. Một lượt có tối đa một embedding truy vấn và một lần sinh |
| Khung, phanh, phuộc, phụ kiện | [ModelEvidence](../../api/app/Services/Rag/ModelEvidence.php) và [AnswerEvidence](../../api/app/Services/Rag/AnswerEvidence.php) | Đúng mẫu, phiên bản, thị trường và trường có trong đoạn. Tên, dữ kiện và phiên bản lấy từ máy chủ |
| Chiều cao 171 cm, 1m71 hoặc một mét bảy mốt | [RiderSize](../../api/app/Services/Rag/RiderSize.php) và bảng cỡ đã duyệt | Tra tại máy, giữ số lẻ và cả hai đầu khoảng. Nếu giao nhau thì giữ mọi cỡ phù hợp. Hỏi riêng một cỡ thì lọc nhãn đó |
| Cảnh báo phanh, lực siết, áp suất hoặc va chạm | Đoạn hướng dẫn trọn vẹn hoặc dừng | Không suy ra mô men, áp suất hay cách sửa theo cảm tính |
| Hỏi hai mẫu cùng lúc, thiếu đời xe, thiếu căn cứ | `hoi_lai` hoặc `thieu_nguon` | Không tự ghép thông tin của hai mẫu. Không gắn nguồn khi chưa có kết luận |
| Cần nhân viên | `chuyen_admin` | Hiện lời hướng dẫn. Bước tiếp quản và thông báo cho nhân viên vẫn cần triển khai |

Luồng công khai lọc các dạng dữ liệu riêng đã nhận biết, chuỗi giống khóa, mã đơn, HTML, chỉ dẫn giả, thông tin liên hệ và số đo. Quy tắc nhận diện không thể phát hiện hết tên riêng hay số đo viết bất thường. Vì vậy giữ `RAG_CHAT_ENABLED=false` trên môi trường có khách thật cho đến khi hoàn tất giao diện đồng ý, kiểm tra quyền riêng tư và thử độc lập. Không sử dụng dữ liệu khách hàng để chạy các lệnh mẫu.

## 3. Kiểm tra nội dung và nguồn

1. [GeminiAnswerGenerator](../../api/app/Services/Rag/GeminiAnswerGenerator.php) gọi [generateContent](https://ai.google.dev/api/generate-content) của [Gemini 3.1 Flash-Lite](https://ai.google.dev/gemini-api/docs/models/gemini-3.1-flash-lite). Chỉ dẫn hệ thống tách khỏi dữ liệu. Một phần tử `contents` chứa câu hỏi hiện tại, các câu của S1 và quy tắc giữ câu. Không gửi lịch sử, bộ lọc, cookie, mã người dùng, vector, phiếu nội bộ hay công cụ thực thi.
2. Dùng [JSON Schema](https://ai.google.dev/gemini-api/docs/structured-output) với ba khóa bắt buộc. `che_do` là một trong bốn chế độ. `noi_dung` là danh sách câu có hậu tố ` [S1]`. `nguon` phải là `["S1"]` khi tư vấn. Ba chế độ còn lại yêu cầu hai danh sách rỗng và dùng câu mẫu từ Laravel.
3. Chỉ nhận một ứng viên hoàn tất, vai trò model, một phần văn bản, JSON đúng kiểu, không trùng khóa, không có trường tự thêm. So từng câu theo đúng thứ tự với bản gốc. Bỏ câu lặp, nhãn lạ, số liệu tự thêm, đường dẫn tự viết hoặc thiếu điều kiện bằng cách loại cả bản sinh. Khi Google chặn vì an toàn, dừng trả lời.
4. Chỉ năm bài định hướng đã đối chiếu nội dung mới cho phép rút gọn, tối đa ba câu. Câu đầu luôn bắt buộc. Hai bài so sánh road với gravel hoặc hybrid phải giữ cả hai phía. Nếu nội dung đổi, dấu kiểm không còn khớp và phải giữ trọn đoạn. FAQ và các bài khác phải giữ nguyên điều kiện, kể cả khi dài hơn ba câu. Đoạn dài hoặc cảnh báo an toàn được trả trực tiếp.
5. Dựng lại từ chuỗi do máy chủ giữ. [SemanticIndex](../../api/app/Services/Rag/SemanticIndex.php) đối chiếu lại đoạn và điều kiện xuất bản. Khi lưu vào phiên, [ChatMessageService](../../api/app/Services/Chat/ChatMessageService.php) kiểm lại bằng mã nguồn, phiên bản và mã đoạn. Lịch sử ẩn bản trả lời đã mất nguồn. Việc ẩn không xóa tin trong cơ sở dữ liệu.

## 4. API để thử và nối giao diện sau này

Gửi `POST /api/v1/admin/knowledge/answer` với quyền duyệt tri thức như [API quản trị](RAG_RELEASE_32.md#hợp-đồng-api), JSON thuần và không có query string. Giới hạn 5 lượt/phút dùng chung với API thử truy hồi. API quản trị không tạo phiên. Khi bật hai cờ RAG và sinh, yêu cầu này có thể sử dụng Gemini.

```json
{"cau_hoi":"Chọn xe gravel cho đường hỗn hợp","xac_nhan_cong_khai":true}
```

Đọc `data.noi_dung`, `data.nguon[0].nhan`, `ma_nguon`, `phien_ban`, `ma_doan`, `duong_dan`. Dùng `meta` để phân biệt cách trả lời và thời gian, không đưa thông tin kỹ thuật vào khung chat. Đường dẫn chỉ lấy từ nguồn đã xác nhận. Hãy hiển thị văn bản thuần và liên kết nguồn riêng.

API khách dùng [cookie và CSRF của phiên](CHAT_API_DOCUMENTATION.md), gửi `POST /api/v1/chat/sessions/{id}/messages`. Dùng UUID mới cho mỗi câu, lấy phiên bản bộ lọc hiện tại của phiên. Chỉ gửi cờ công khai khi khách đồng ý với chính câu này.

```json
{"ma_yeu_cau":"bd0f6433-7202-401b-8ff3-0e5ad276dd77","noi_dung":"Chọn xe gravel cho đường hỗn hợp","phien_ban_bo_loc":0,"xac_nhan_cong_khai":true}
```

- Bỏ phiên bản và cờ thì chỉ lưu tin. Có phiên bản và thiếu cờ thì dùng tư vấn SQL cũ. Cờ có mặt phải là boolean `true` và đi kèm phiên bản. Khi cờ hợp lệ và `RAG_CHAT_ENABLED=false`, nhánh tri thức chỉ tìm cục bộ. Câu nghiệp vụ vẫn đi theo luồng SQL.
- Có cờ và đủ cấu hình, phiên được kiểm tra quyền và trạng thái trước khi lấy dữ liệu và khi lưu. Dùng khóa cache theo phiên trong tối đa 15 giây. Để các tiến trình dùng cùng khóa, dùng cache database hoặc Redis chung. Không giữ giao dịch SQL khi gọi mạng.
- UUID đã lưu được đọc lại nếu cùng nội dung và chế độ. Khi phiên đang trả lời hoặc có tin mới xen vào, báo 409 và tải lại phiên. Hai tin người dùng và bot được ghi cùng giao dịch. Nếu tiến trình chết trước khi ghi, có thể tốn lại lượt API khi thử lại.
- `nguon` có thể chứa một trích dẫn dù `san_pham=[]`. Các trường chẩn đoán, token và prompt không trả qua API khách.

## 5. Hạn mức, thời gian và xử lý sự cố

[GeminiBudget](../../api/app/Services/Rag/GeminiBudget.php) đặt lượt trong MySQL trước khi gửi HTTP. Hai dòng của `han_muc_embedding` dùng riêng khóa `gemini` và `gemini:answer`. Lượt đã đặt không hoàn lại khi lỗi mạng. Cấu hình mặc định của bước sinh là 5 lượt trong 60 giây và 30 lượt một ngày. Đây là trần nội bộ. Đọc [hạn mức Gemini theo dự án](https://ai.google.dev/gemini-api/docs/rate-limits) và đối chiếu với AI Studio. Máy khác dùng cùng dự án nhưng DB riêng không chia sẻ bộ đếm. Hạn mức token/phút và việc sử dụng bên ngoài ứng dụng vẫn phải theo dõi ở nhà cung cấp.

```powershell
docker compose exec -T api php artisan rag:answer --json
docker compose exec -T api php artisan rag:answer --pause
docker compose exec -T api php artisan rag:answer --resume
```

Lệnh đầu chỉ đọc. Chỉ dùng hai lệnh tiếp theo khi cần khóa hoặc mở lại phần sinh. `--pause` vẫn cho phép truy hồi có embedding. `--resume` không xóa lượt hay bỏ thời gian chờ. Đặt `RAG_GENERATE_ENABLED=false` rồi áp dụng Compose để cả hai bước của luồng trả lời chuyển về máy. Các công cụ 4D, 4E và tác vụ lập chỉ mục có cấu hình riêng. Muốn tắt toàn bộ gọi RAG bên ngoài, đặt `RAG_ENABLED=false` và áp dụng lại.

| Dấu hiệu | Kiểm tra và xử lý |
| --- | --- |
| `ngoai_tuyen` | Xem cờ, model, môi trường, `--live` và quyền của API đang gọi. Thử trước bằng CLI |
| `chua_co_vector` | Kiểm kê vector đúng cấu hình cho nguồn đã duyệt. Tránh lập lại toàn bộ chỉ mục khi chỉ thiếu một nguồn |
| `rpm`, `daily`, `cooldown` | Đọc `wait_seconds`, `reset_at_vn` và `last_error` riêng từng tác vụ. Không xóa dòng đếm |
| `http_429`, `timeout`, `connection` | Không gửi lại trong cùng lượt. Dùng đoạn còn hiệu lực, chờ theo Retry-After và kiểm tra mạng |
| `paused` | Kiểm tra khóa, quyền, model, mã HTTP, sửa nguyên nhân rồi mở lại đúng tác vụ. Lỗi không thể thử lại hoặc ba lần lỗi dịch vụ liên tiếp có thể khóa tác vụ |
| `sai_cau_truc_hoac_can_cu` | Bản sinh đã bị loại. Kiểm tra định dạng và nội dung bằng dữ liệu mô phỏng, giữ kiểm chứng nguyên văn |
| `nguon_da_thay_doi`, `thieu_bang_chung_mau` | Kiểm tra đúng phiên bản, thời hạn đối chiếu và trạng thái bán trước khi duyệt. Không tự bật nháp để cải thiện điểm |

[HTTP dùng chung](../../api/app/Services/Rag/RagHttpClient.php) gửi khóa qua header, không theo redirect, không tự thử lại. Ngân sách xử lý của dịch vụ trả lời là tối đa 4.500 ms theo đồng hồ đơn điệu. Mỗi HTTP bị giới hạn thêm bởi phần còn lại trừ 350 ms. Khi không đủ thời gian, dịch vụ bỏ bước sinh hoặc dừng. Mốc này không đặt timeout cứng cho mọi câu SQL, thời gian chờ vào máy chủ, middleware, trình duyệt hoặc lưu hai tin.

## 6. Thử lại có thể đối chiếu

```powershell
docker compose exec -T api php artisan rag:evaluate-answers --json
docker compose exec -T api php artisan rag:answer --json
docker compose exec -T api php artisan rag:evaluate-answers --live --json
```

Lệnh thứ ba có thể dùng hạn mức. [Bộ đo](../../api/app/Console/Commands/EvaluateAnswers.php) đối chiếu SHA-256 của [24 câu T](../../api/resources/evaluation/4e-holdout.json), chỉ gửi câu hỏi, lưu tổng hợp theo mã và không xuất câu khách, prompt hoặc nội dung API thô. Cần chỗ dự phòng cho 24 embedding và 4 lượt sinh trong phút và ngày. Đây là bước kiểm tra trước, các tiến trình khác vẫn có thể dùng lượt. Máy đặt trần embedding dưới 24/phút có thể chạy ngoại tuyến hoặc thử từng câu. Không tự tăng trần khi chưa kiểm tra hạn mức.

Mỗi ca phải khớp chế độ, mã nguồn, nhãn, dấu hiệu nội dung bắt buộc và thời gian. Có trường `path_ok` riêng nên câu được trích dự phòng ở vị trí cần Gemini sẽ không được tính đạt. Đo trực tuyến dừng sớm khi gặp lỗi đường xử lý hoặc quá thời gian. Mã thoát 0 là đạt, 1 là chưa đạt hoặc gián đoạn, 2 là từ chối cấu hình hay đề thử. Không gộp kết quả các đợt dở dang.

| Lần đo | Đạt | Số lượt sinh | P95 dịch vụ | Lâu nhất |
| --- | --- | --- | --- | --- |
| [Chạy cục bộ](answers-local-5.json) | 24/24 | 0 | 100,12 ms | 122,92 ms |
| [Có gọi Gemini](answers-live-5.json) | 24/24 | 4 | 2.113,39 ms | 3.535,77 ms |
| [Đo lại sau khi buộc giữ hai phía so sánh](answers-recheck-5.json) | 24/24 | 4 | 2.058,31 ms | 2.071,46 ms |

Mỗi đợt trực tuyến có 17 embedding truy vấn. Các câu T001, T002, T003 và T006 nhận kết quả Gemini hợp lệ. 12 câu dùng cảnh báo hoặc trường do Laravel dựng. Hai câu hỏi lại và sáu câu thiếu nguồn. T018 là cỡ yêu cầu nằm ngoài khoảng, nên lớp trả lời hỏi lại và không khẳng định vừa. T021 hỏi hai mẫu xe, cần tách câu. Các lượt này không phát sinh thẻ bán hàng.

- Tổng cộng hai đợt và một câu thử gravel dùng 35 embedding và 9 lượt sinh trên máy phát triển. Tổng token do bước sinh báo lần lượt là 1.842, 1.930 và 422. Bộ đếm nội bộ kết thúc tại 695/800 embedding và 9/30 lượt sinh. Các số này là ảnh chụp trong ngày thử.
- Lần chạy cục bộ đầu chọn nhầm bài xóa giỏ cho T001, thiếu bài rửa xe và cỡ bánh cho T004 và T006. Sau khi sửa cụm từ và kiểm ý định, thử thêm H và A phát hiện năm ca cần chuẩn hóa. Đã sửa cách hiểu ETRTO, một và hai đĩa, thay đổi giá, tạo đơn từ báo giá và thêm cùng biến thể. Kiểm tra cục bộ sau sửa cho 70/70 mã nguồn hoặc kết quả rỗng khớp trên H, A, T. Chỉ bộ T có kiểm thêm mệnh đề và đường xử lý qua lệnh trên.
- Các bộ này đã được dùng khi phát triển nên chỉ có ý nghĩa hồi quy. Chưa đo B04 độc lập, đối thoại nhiều lượt với Gemini, tải người dùng thực, độ tự nhiên qua người đọc hoặc độ trễ từ trình duyệt. Không suy rộng các con số thành độ chính xác cho mọi câu hỏi.
- Bộ công khai 31d vẫn thiếu nguồn ở R006, R014, R017 và R075. Xem [kiểm định 4E](KIEM_DINH_4E.md) và quy trình duyệt. Đánh giá riêng các câu còn thiếu trước khi đưa vào danh mục tư vấn.

### Kiểm thử không sử dụng khóa thật

Dùng Compose test tách khỏi CSDL development. Cấu hình test dùng MySQL trong bộ nhớ tạm, bộ gửi giả và chặn yêu cầu mạng ngoài dự kiến.

```powershell
docker compose -p rag5test -f compose.cart-test.yaml run --rm -T api php artisan test --filter=GroundedAnswerTest
docker compose -p rag5test -f compose.cart-test.yaml run --rm -T api php artisan test
docker compose -p rag5test -f compose.cart-test.yaml run --rm -T api php artisan test tests/Integration
docker compose -p rag5test -f compose.cart-test.yaml down
docker compose exec -T api php vendor/bin/pint --test
```

[20 ca chuyên biệt](../../api/tests/Feature/GroundedAnswerTest.php) kiểm quyền, cờ công khai, rò rỉ lịch sử, hình dạng JSON, nhãn, dữ kiện, nguồn bị rút, gián đoạn, trùng UUID, thay đổi phiên, hỏi cỡ và bộ đo. [Bài thử đồng thời](../../api/tests/Integration/HybridConcurrencyTest.php) cho sáu tiến trình cùng truy hồi, chỉ hai tiến trình được nhà cung cấp mô phỏng sinh câu và bốn tiến trình còn lại trích nguồn. [Worker](../../api/tests/Support/hybrid-worker.php) kiểm tra giao dịch SQL đã đóng lúc gọi dịch vụ.

Kết quả trên máy thử ngày 30/12/2026 gồm 930/930 ca Laravel với 17.621 lần xác nhận, trong đó 20/20 ca chuyên biệt với 699 lần xác nhận. Bộ tích hợp riêng đạt 3/3 với 651 lần xác nhận. Pint đạt 368 tệp. Các bộ chat 31e, 32c và tư vấn lần lượt đạt 60/60, 32/32 và 40/40 kịch bản với 55 lượt. Kết quả 31d và phạm vi kiểm định được nêu ở trên.

## 7. Bàn giao

Trước giai đoạn 6, tách rõ câu đang hỏi về mẫu nào, lưu tham chiếu tối thiểu qua nhiều lượt và đặt lại khi đổi chủ đề. Tiếp tục đọc lại nguồn và dữ liệu bán tại mỗi lượt. Giao diện React, tiếp quản thật, kiểm thử độc lập B04 và đo cuối đến cuối thuộc các bước tiếp theo.
