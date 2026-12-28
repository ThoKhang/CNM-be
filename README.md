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

Để thử [kho tri thức RAG](docs/chat/RAG_KNOWLEDGE_BASE.md), sau khi nạp danh mục và chạy migration, dùng `docker compose exec api php artisan rag:index` rồi `docker compose exec api php artisan rag:audit`. Với đủ 41 sản phẩm có 55 nguồn. Chạy `docker compose exec api php artisan rag:search "đi học trong thành phố" --preview` để thử cả bản nháp. Scheduler đồng bộ danh mục mỗi 5 phút. Quản trị viên duyệt riêng từng nguồn. Kho chạy cục bộ, không cần API key. [EmbeddingService](docs/06-chatbot-rag.md#thu-embedding) là phần thử nghiệm riêng, mặc định tắt.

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
