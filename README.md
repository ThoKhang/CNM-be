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

Xem [hướng dẫn 3.2A và 3.2B](docs/chat/RAG_RELEASE_32.md). Theo [kết quả 3.2C](docs/chat/RAG_REVIEW_32C.md), trên bộ mẫu có 137 mã được đề nghị duyệt, 13 mã cần xác minh và 5 mã minh họa. Git không đồng bộ quyết định giữa các máy. Dùng `docker compose exec -T api php artisan rag:audit --review` để rà, thêm `--source=co-giant-escape-3` để đọc chi tiết. Chạy `.\tools\duyet-rag-local.ps1` trong PowerShell để xem trước. Chỉ quản trị viên local xác nhận đợt đã kiểm tra. Dùng `docker compose exec -T api php artisan rag:audit --released` để kiểm đúng phạm vi công bố.

### Gemini Embedding · 4A và 4B

[Hướng dẫn tạo bảng và kiểm thử](docs/chat/GEMINI_EMBEDDING_4AB.md). Bản này thêm bảng `embedding_tri_thuc` bằng migration. Docker tự chạy migration khi khởi động API. Với container development đang chạy, có thể thực hiện như sau.

```powershell
docker compose exec -T api php artisan migrate --path=database/migrations/2026_12_29_000002_create_embedding_tri_thuc_table.php
docker compose exec -T api php artisan rag:embeddings --json
```

Lệnh `rag:embeddings` chỉ kiểm kê. Máy đã duyệt 137 nguồn theo mẫu 3.2C sẽ thấy 137 đoạn chờ tạo, 0 vector Gemini. Giữ `RAG_ENABLED=false` và khóa trống. Lệnh `rag:embed` ở dạng số ít là phép thử API thật dành cho bước 4C.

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

Lệnh đầu kiểm đề. Ba lệnh `--preview` đo cả nháp. Ba lệnh cuối đo nguồn công khai. Mã thoát `1` báo có sai khác, `2` báo chưa đo được. Với 137 nguồn đã duyệt trên máy phát triển, ba bộ công khai đạt 96/100, 60/60 và 32/32. Bốn câu thiếu nguồn ở bộ mặc định trả rỗng, nên bộ này vẫn trả mã `1`. Tư vấn đạt 40/40. [Kết quả theo mã](docs/chat/benchmark-32c.json).

### Tư vấn xe từ MySQL · Giai đoạn 3 đến 3.1E

Sau khi lấy code mới, chạy migration trên DB local nếu còn chờ. Có thể thử ngay khi chưa có khóa AI. [Hướng dẫn lọc xe, cỡ, 3D, so sánh, tra đơn và thử API](docs/chat/SHOPPING_ADVICE.md).

```powershell
docker compose exec api php artisan migrate
docker compose exec api php artisan chat:advise "Xe đi học dưới 7 triệu màu đen"
docker compose exec api php artisan chat:advise "Đi học dưới 18 triệu, ưu tiên Trek và thích màu đỏ"
docker compose exec api php artisan chat:advise "Giant Escape 3 cao 1m70" --preview
```

Chỉ CLI được xem trước bảng cỡ nháp. Gửi thêm `phien_ban_bo_loc` theo [hợp đồng chat](docs/chat/CHAT_API_DOCUMENTATION.md) để nhận phản hồi của bot qua API.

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
