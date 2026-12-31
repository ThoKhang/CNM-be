# Shop xe đạp · Backend Laravel

Mở Docker Desktop và đợi Docker Engine sẵn sàng. Chạy các lệnh trong PowerShell ở thư mục **CNM-be** chứa `compose.yaml` và `Dockerfile`. Nếu máy đã chạy backend và bạn muốn sửa PHP, chuyển thẳng đến **mục 2**.

## 1. Chạy lần đầu

Nếu dùng bản ZIP, giải nén rồi mở thư mục `CNM-be`. Nếu dùng Git, sau khi bản Laravel có trên nhánh `develop`, chạy từ thư mục cha của dự án.

```powershell
git clone --branch develop https://github.com/ThoKhang/CNM-be.git
Set-Location CNM-be
```

**Tạo `.env` một lần nếu chưa có.** Lệnh dưới dùng PHP trong Docker để tạo khóa và mật khẩu riêng cho máy bạn. Giữ lại `.env` cho các lần sau và không chia sẻ tệp này.

```powershell
docker run --rm --mount "type=bind,source=$($PWD.Path),target=/work" -w /work php:8.4-apache php tools/tao-env.php
```

## 2. Chạy để lập trình Laravel

Chạy một lần khi mới cài hoặc khi chuyển từ bản đóng gói sang development. Lệnh dùng lại MySQL và tệp người dùng của dự án.

```powershell
docker compose -f compose.yaml -f compose.dev.yaml up -d --build
docker compose ps
```

Đợi `api` và `db` đều báo `healthy`. Nếu còn `starting`, chờ một chút rồi chạy lại `docker compose ps`. Mở [http://localhost:8080/api/v1/health](http://localhost:8080/api/v1/health). Kết quả mong đợi là `{"status":"ok"}`.

Docker tự cài thư viện, nạp [01-shop.sql](database/mysql/01-shop.sql) và [02-rag.sql](database/mysql/02-rag.sql) trên volume mới rồi chạy migration Laravel. Mỗi thành viên có MySQL riêng tại `127.0.0.1:3308`. Không cần nhập lại SQL.

**Nạp 24 xe, 12 phụ kiện và 179 ảnh để lập trình.** Khi API development đã sẵn sàng, chạy lần lượt các lệnh dưới đây. Nếu đã có 36 sản phẩm nhưng thiếu ảnh, chỉ cần chạy lệnh cuối. Tệp ảnh trong `public/catalog` cần có bản ghi tương ứng trong MySQL.

```powershell
docker compose exec api php artisan migrate
docker compose exec api php artisan db:seed --class=ShopCatalogSeeder
docker compose exec api php artisan db:seed --class=ProductImageSeeder
```

**Thêm 5 xe phòng 3D.** Nếu đã có bộ 36 sản phẩm, chỉ cần chạy lệnh sau một lần. [Hướng dẫn và danh sách xe 3D](docs/13-du-lieu-mau.md#mo-hinh).

```powershell
docker compose exec api php artisan db:seed --class=ShowroomBikeSeeder
```

Thử [Giant Contend 3](http://localhost:8080/api/v1/products/giant-contend-3). Xem [danh sách sản phẩm, cách tìm ảnh, sao lưu và khôi phục](docs/13-du-lieu-mau.md). Chỉ nhập [bản SQL đầy đủ](database/snapshots/shop-xe-dap.sql) vào schema **trống** khi cần khôi phục.

Sửa mã trong `api/app`, `api/routes`, `api/config`, `api/tests` rồi lưu. Gọi lại API hoặc chạy lại test để xem thay đổi. Tệp PHP tạo bằng Artisan trong container cũng xuất hiện trên máy. Thư viện Linux và cache trong Docker có volume riêng. Nếu có chạy queue worker thì cần khởi động lại worker sau khi sửa.

Trước khi chạy PHPUnit trong container development, [chuẩn bị DB kiểm thử riêng](docs/10-cai-dat-mysql.md#db-riêng-cho-kiểm-thử-có-dữ-liệu). Một số bài giỏ và đơn yêu cầu môi trường riêng. Để chạy bộ tích hợp, xem [lệnh Docker kiểm thử và các lỗi còn mở](docs/04-phan-cong.md#chay-lai). Kiểm tra SMTP và tiến trình nền theo [phân công của nhóm](docs/04-phan-cong.md#kiem-tra-lai).

```powershell
docker compose exec api php artisan test
docker compose exec api php vendor/bin/pint --test
```

### Đồng bộ kho tri thức RAG 2.1C

Sau khi lấy code, hãy chắc chắn API chạy bản mới. Với Docker đóng gói dùng `docker compose up -d --build`. Với Docker development dùng lệnh ở [hướng dẫn RAG](docs/chat/RAG_KNOWLEDGE_BASE.md). Máy mới cần [nạp sản phẩm và xe showroom](docs/13-du-lieu-mau.md) và chạy migration trước. Máy đã có 79 mã không cần nhập lại SQL.

```powershell
docker compose exec api php artisan rag:index --dry-run
docker compose exec api php artisan rag:index
docker compose exec api php artisan rag:audit
docker compose exec api php artisan rag:evaluate --preview --top1
```

Với đủ 41 sản phẩm, kỳ vọng 155 mã gồm 41 hồ sơ, 24 bảng cỡ, 50 FAQ và 40 hướng dẫn. Một cảnh báo còn thiếu khung 50 của Trek Domane. Lịch mỗi 5 phút chỉ cập nhật danh mục và bảng cỡ. Sau khi đổi FAQ hoặc hướng dẫn phải chạy `rag:index` đầy đủ. Chạy lại cùng dữ liệu không thêm bản. Kho dùng MySQL cục bộ, quản trị viên [duyệt từng nguồn](docs/chat/RAG_KNOWLEDGE_BASE.md#3-duyệt-và-thu-hồi). Không cần khóa Gemini. [Gemini Embedding](docs/chat/GEMINI_EMBEDDING_4AB.md) mặc định tắt.

Xem [hướng dẫn 3.2A và 3.2B](docs/chat/RAG_RELEASE_32.md). Theo [kết quả 8A.1](docs/chat/CHAT_8A1.md), bộ mẫu có 147 mã được đề nghị duyệt, 3 mã cần xác minh và 5 mã minh họa. Git không đồng bộ quyết định giữa các máy. Dùng `docker compose exec -T api php artisan rag:audit --review` để rà, thêm `--source=co-giant-escape-3` để đọc chi tiết. Chạy `.\tools\duyet-rag-local.ps1` trong PowerShell để xem trước. Chỉ quản trị viên local xác nhận đợt đã kiểm tra. Dùng `docker compose exec -T api php artisan rag:audit --released` để kiểm đúng phạm vi công bố.

### Gemini Embedding và tìm kiếm kết hợp · 4A đến 4E

[Hướng dẫn tạo bảng và kiểm thử](docs/chat/GEMINI_EMBEDDING_4AB.md). Hai migration tạo bảng `embedding_tri_thuc` để lưu vector và `han_muc_embedding` để quản lý ngân sách. Docker tự chạy migration khi khởi động API. Với container development đang chạy, có thể thực hiện như sau.

```powershell
docker compose exec -T api php artisan migrate --path=database/migrations/2026_12_29_000002_create_embedding_tri_thuc_table.php
docker compose exec -T api php artisan migrate --path=database/migrations/2026_12_30_000001_create_han_muc_embedding_table.php
docker compose exec -T api php artisan rag:embeddings --json
```

Lệnh `rag:embeddings` chỉ kiểm kê. Máy đã duyệt 147 nguồn theo mẫu 8A.1 và chưa gọi Gemini sẽ có 147 đoạn chờ tạo. Nếu đã có đủ 137 vector của 3.2C, chỉ 10 FAQ mới cần tạo thêm. Các vector thử nằm trên MySQL của máy đã chạy, Git không đồng bộ chúng. Khi phát triển bình thường nên giữ `RAG_ENABLED=false` và khóa trống.

[Thử truy hồi 4C.2](docs/chat/GEMINI_PILOT_4C2.md) · [Kết quả từng câu](docs/chat/benchmark-4c2.json). Lệnh dưới đây kiểm tra 8 bài hướng dẫn và dự toán số lần gọi. Có thể chạy khi chưa có khóa. Chỉ thêm `--live` khi chủ động dùng hạn mức của dự án Gemini. Lệnh `rag:embed` ở dạng số ít cũng gọi API thật cho một câu cố định.

```powershell
docker compose exec -T api php artisan rag:embedding-pilot --json
```

[4C.3 · Hướng dẫn chạy theo lô, tạm dừng và khôi phục](docs/chat/GEMINI_BATCH_4C3.md) · [5 hướng dẫn](docs/chat/batch-4c3.json) · [3 FAQ](docs/chat/batch-4c3-faq.json). Lệnh dưới đây chỉ xem trước toàn kho. Mặc định mỗi lô xử lý tối đa 5 đoạn, lịch gọi AI tắt. Một MySQL dùng chung bộ đếm nội bộ cho các lệnh Gemini, mặc định 15 lượt trong 60 giây và 50 lượt mỗi ngày theo giờ Thái Bình Dương. Kiểm tra hạn mức thực tế trước khi dùng `--live`.

```powershell
docker compose exec -T api php artisan rag:embedding-batch --scope=all --json
```

[4C.5 · Kiểm tra bằng chứng và cách phát lại](docs/chat/GEMINI_EVIDENCE_4C5.md) · [Đối chiếu 300 câu](docs/chat/CA_THU_4C5.md). Xem trước bằng `docker compose exec -T api php artisan rag:embedding-evaluate --suite=4c5` mà không gọi Gemini. Bộ mới đã có kết quả, không cần chạy lại API thật.

[4D · Thử tìm kiếm ngữ nghĩa](docs/chat/SEMANTIC_SEARCH_4D.md) · [Kết quả 32 câu](docs/chat/benchmark-4d.json). Từ thư mục `CNM-be`, kiểm tra ngân sách và kho bằng hai lệnh chỉ đọc sau.

```powershell
docker compose exec -T api php artisan rag:semantic --json
docker compose exec -T api php artisan rag:semantic-evaluate
```

Thử trực tiếp một câu công khai bằng `rag:semantic` với `--live` theo hướng dẫn 4D. Chỉ quản trị viên có quyền duyệt tri thức được thử qua API. Chat khách tự chọn dữ liệu cửa hàng và tài liệu đã duyệt. Chỉ câu công khai được khách đồng ý từng lượt mới có thể gọi Gemini. [4E · Tìm kiếm kết hợp](docs/chat/HYBRID_SEARCH_4E.md) dùng chung hạn mức với 4D. Xem [kết quả 34 câu ban đầu](docs/chat/benchmark-4e.json) và [kiểm định 4E](docs/chat/KIEM_DINH_4E.md). [4E.1 · Hạn mức, mất kết nối và đo tải](docs/chat/ON_DINH_4E1.md) có bộ 24 câu mới. Thêm `--audit` để chọn 12 câu A hoặc `--holdout` để chọn 24 câu T.

```powershell
docker compose exec -T api php artisan rag:hybrid --json
docker compose exec -T api php artisan rag:hybrid-evaluate
```

Hai lệnh trên chạy ngoại tuyến. Lệnh `rag:hybrid` kèm câu hỏi công khai và `--live` có thể gọi Gemini một lần. Chỉ dùng `rag:hybrid-evaluate --live` khi cần đo lại cả bộ và đã kiểm tra ngân sách.

[4C.4 · Kiểm tra toàn kho](docs/chat/GEMINI_CORPUS_4C4.md) · [Xem 150 câu và kết quả](docs/chat/CA_THU_4C4.md). Máy phát triển đã có 147/147 vector Gemini sau đợt 8A.1. Mỗi máy cần dữ liệu và quyết định duyệt riêng. Xem trước bằng lệnh sau để kiểm tra trạng thái và phát hiện tài liệu thiếu hoặc thay đổi, không gọi Gemini.

```powershell
docker compose exec -T api php artisan rag:embedding-evaluate --json
docker compose exec -T api php artisan rag:embedding-evaluate --suite=8a --json
```

Chỉ thêm `--live` khi đã kiểm tra giới hạn và chủ động muốn gửi câu thử thật. Từ 4E.1, đặt `RAG_EMBED_RPD` trong `.env` gốc để giới hạn số lượt theo ngày. Lệnh xem trước báo `remaining_day`, `reset_at_vn` và `blocked_by`. Nếu máy còn dùng `RAG_EMBED_24H`, đổi tên biến và giữ số cũ. Ứng dụng vẫn đọc biến cũ khi chưa có biến mới. Mốc đặt lại theo giờ Việt Nam là 14h hoặc 15h tùy mùa. Trang tư vấn chưa dùng kết quả truy hồi này.

### Giai đoạn 6F · Kiểm định hội thoại nhiều lượt

[Xem kết quả và lệnh chạy độc lập trên Docker](docs/chat/KIEM_DINH_HOI_THOAI_6F.md). Bài thử kiểm tra đổi người đi xe, thay giá giữa hai lần tìm, đọc lại nguồn bị thu hồi, tách phiên và xử lý lỗi. Có phép đo HTTP riêng qua cookie và XSRF, dùng MySQL tạm và tắt gọi Gemini.

### Giai đoạn 6E · Truy hồi tri thức theo ngữ cảnh

[Xem hướng dẫn và thử chín lượt qua API](docs/chat/TRUY_HOI_THEO_NGU_CANH_6E.md). Sau “xe địa hình” và “chiếc thứ hai”, thử “còn khung và lốp thì sao?”, rồi “còn xe đầu tiên thì sao?”. Bot tra lại nguồn của đúng mẫu. Câu hỏi về cả dòng xe dùng bài hướng dẫn riêng. Ngữ cảnh đã lưu được xử lý tại máy chủ. Không cần thay đổi database hoặc cấu hình Gemini để thử các câu này.

### Giai đoạn 6D · Chuyển chủ đề trong cùng phiên

[Xem hướng dẫn và chạy thử chín lượt qua PowerShell](docs/chat/CHUYEN_CHU_DE_6D.md). Thử “xe địa hình”, “chiếc thứ hai”, “đổi mẫu khác dưới 16 triệu”, “chuyển sang mũ bảo hiểm”, rồi “quay lại tìm xe”. Backend tìm lại theo giá, tồn kho và bảng cỡ hiện hành. Đổi người lái hoặc bắt đầu lại sẽ bỏ cả hai nhu cầu cũ. Dùng lại migration 6A và API hiện có, không cần gọi Gemini cho các lệnh này.

### Giai đoạn 6C · Hỏi tiếp về một hoặc hai xe

[Xem cách chạy 9 lượt qua PowerShell](docs/chat/THAM_CHIEU_SAN_PHAM_6C.md). Sau “xe địa hình”, thử “chiếc thứ hai dùng phanh gì?”, “nó còn hàng không?” hoặc “so sánh chiếc đầu tiên với chiếc thứ ba”. Dùng lại API và migration của 6A. Không cần khóa Gemini cho các lượt thử này.

### Giai đoạn 6A và 6B · Ghi nhớ nhu cầu mua xe theo phiên

Xem [cách thử bốn lượt qua PowerShell](docs/chat/BO_NHO_HOI_THOAI_6AB.md). Chạy `docker compose exec api php artisan migrate` trên MySQL phát triển sau khi lấy mã. Migration thêm ba cột vào `phien_chat`. Bộ nhớ mặc định hết hạn sau 30 phút và có thể xóa riêng bằng `DELETE /api/v1/chat/sessions/{id}/memory`. Lịch sử tin vẫn còn. Luồng này dùng SQL, không cần khóa AI.

Khi ghép React, gửi cả `phien_ban_bo_loc` và `phien_ban_ngu_canh` từ lần đọc phiên gần nhất. Gặp 409 thì tải lại phiên trước khi hỏi tiếp. [Hợp đồng API](docs/chat/CHAT_API_DOCUMENTATION.md) có ví dụ và cách xử lý gửi lặp.

### Giai đoạn 5 · Thử câu trả lời có trích dẫn

Xem [cách chạy, kiểm tra nguồn và hạn mức Gemini](docs/chat/SINH_CAU_TRA_LOI_5.md). Dùng nguồn công khai đã duyệt. Các lệnh dưới đây chỉ chạy tại máy.

```powershell
docker compose exec -T api php artisan rag:answer --json
docker compose exec -T api php artisan rag:answer "Cao 171 cm, Giant Fathom 2 chọn cỡ khung nào?"
docker compose exec -T api php artisan rag:evaluate-answers
```

Khi muốn gọi thật, cấu hình `GEMINI_API_KEY`, bật `RAG_ENABLED` và `RAG_GENERATE_ENABLED`, áp dụng lại Compose rồi chạy `docker compose exec -T api php artisan rag:answer "Chọn xe gravel cho đường hỗn hợp" --live --json`. Kiểm tra `trace.generation` và `reply.nguon`. Để riêng `RAG_CHAT_ENABLED=false` khi chỉ thử CLI hoặc API quản trị. Khách có thể cấp phép cho từng câu tại trang chủ hoặc trang Tư vấn.

[8D · Kiểm định chatbot](docs/chat/CHAT_8D.md) gồm kết quả truy hồi, kiểm tra SKU, hội thoại nhiều lượt, đo tốc độ với năm phiên Chrome và hướng dẫn chấm B04. Chạy trên MySQL thử riêng. Chưa nghiệm thu bằng bộ câu hỏi độc lập.

[8C · Thử Gemini ngay trên web](docs/chat/CHAT_8C.md) hướng dẫn bật riêng `RAG_CHAT_ENABLED` trên máy phát triển, đối chiếu bộ đếm, nhãn nguồn và lịch sử. `rag:answer --json` khi bỏ trống câu hỏi hiển thị cả `chat_enabled` và `gemini_key_configured` mà không gọi Gemini.

### Đánh giá chatbot · 3.2C

[Hướng dẫn 3.1E](docs/chat/CHAT_RETRIEVAL_31E.md) · [Mốc cũ 3.1D](docs/chat/CHAT_BENCHMARK.md). Bộ mặc định có 100 câu truy hồi và 40 kịch bản tư vấn. Bộ `31e` có 60 câu bổ sung, bộ `32c` có 32 câu về kỹ thuật và cấu hình. Đề B04 của nhóm giữ riêng. Các lệnh dưới đây chỉ đọc dữ liệu.

```powershell
docker compose exec -T api php artisan chat:benchmark --check
docker compose exec -T api php artisan chat:benchmark --preview
docker compose exec -T api php artisan chat:benchmark --suite=31e --preview
docker compose exec -T api php artisan chat:benchmark --suite=32c --preview
docker compose exec -T api php artisan chat:benchmark
docker compose exec -T api php artisan chat:benchmark --suite=31e
docker compose exec -T api php artisan chat:benchmark --suite=32c
```

Lệnh đầu kiểm đề. Ba lệnh `--preview` đo cả nháp. Ba lệnh cuối đo nguồn công khai. Mã thoát `1` báo có sai khác, `2` báo chưa đo được. Với 147 nguồn đã duyệt trên máy phát triển, ba bộ công khai đạt 99/100, 60/60 và 32/32. R075 còn thiếu bảng cỡ Trek khung 50 nên bộ mặc định vẫn trả mã `1`. Tư vấn đạt 40/40. [Kết quả 8A.1](docs/chat/benchmark-8a1.json) · [Mốc trước đó](docs/chat/benchmark-32c.json).

### Tư vấn xe từ MySQL · Giai đoạn 3 đến 3.1E

Xem [8B.1 và 8B.2 · Thử câu viết tắt và nhiều điều kiện trong khung chat](docs/chat/CHAT_8B.md). Có thể thử ngay trên trang chủ, không cần bật tra cứu Gemini.

[8B.6 · Thiếu dữ liệu và sai khác về cỡ xe](docs/chat/CHAT_8B6.md) hướng dẫn đối chiếu bảng cỡ, thử mã hãng và kiểm tra các câu hỏi về kỹ thuật. Xem cách xử lý riêng cho R075 trước khi duyệt nguồn Trek Domane.

[8B.5 · Tự chọn nguồn trả lời](docs/chat/CHAT_8B5.md) mô tả cách thử dữ liệu cửa hàng, tài liệu đã duyệt và quyền dùng Gemini cho từng tin nhắn.

[8B.4 · Tư vấn theo nhu cầu](docs/chat/CHAT_8B4.md) hướng dẫn thử các nút đổi độ dài câu trả lời, tóm tắt tiêu chí và kiểm tra lại xe vừa chọn.

[8B.3A đến 8B.3E · Thử hội thoại chọn xe](docs/chat/CHAT_8B3.md) hướng dẫn cách kiểm tra tư vấn theo đường đi, giải thích gợi ý, thay đổi ngân sách và chọn một xe trong danh sách vừa xem.

Sau khi lấy code mới, chạy migration trên DB local nếu còn chờ. Có thể thử ngay khi chưa có khóa AI. [Hướng dẫn lọc xe, cỡ, 3D, so sánh, tra đơn và thử API](docs/chat/SHOPPING_ADVICE.md).

```powershell
docker compose exec api php artisan migrate
docker compose exec api php artisan chat:advise "Xe đi học dưới 7 triệu màu đen"
docker compose exec api php artisan chat:advise "Đi học dưới 18 triệu, ưu tiên Trek và thích màu đỏ"
docker compose exec api php artisan chat:advise "Giant Escape 3 cao 1m70" --preview
```

Chỉ CLI được xem trước bảng cỡ nháp. Gửi `phien_ban_bo_loc` cùng `phien_ban_ngu_canh` theo [hợp đồng chat](docs/chat/CHAT_API_DOCUMENTATION.md) để nhận phản hồi của bot qua API.

## 3. Các lần tiếp theo

| Khi nào | Lệnh trong thư mục `CNM-be` |
| --- | --- |
| Dừng khi làm xong, giữ dữ liệu | `docker compose stop` |
| Mở lại đúng chế độ đã dùng sau `stop` | `docker compose start` |
| Vừa thêm migration khi đang phát triển | `docker compose exec api php artisan migrate` |
| Đổi `CNM-be/.env` hoặc đã dùng `down` | `docker compose -f compose.yaml -f compose.dev.yaml up -d` |
| Đổi Dockerfile hoặc cập nhật `composer.lock` | `docker compose -f compose.yaml -f compose.dev.yaml up -d --build` |
| Kiểm tra trạng thái | `docker compose ps -a` |

Giữ volume MySQL để bảo toàn dữ liệu. Tránh `docker compose down -v` vì tùy chọn `-v` xóa cả volume.

## 4. Bản đóng gói

Dùng `docker compose up -d --build` để chạy bản đóng gói, ví dụ khi kiểm tra bản bàn giao. Chế độ này sao chép mã vào image và bỏ các gói phát triển. Cần build lại khi mã thay đổi. Hai chế độ dùng chung tên dịch vụ và cổng. Muốn quay lại development, chạy lệnh mục 2.

[Xem hướng dẫn MySQL, Workbench, Linux và macOS](docs/10-cai-dat-mysql.md) · [Tài liệu nhóm](docs/README.md) · [Hợp đồng API](docs/08-hop-dong-api.md) · [Quy ước Git](docs/09-quy-uoc-git.md)
