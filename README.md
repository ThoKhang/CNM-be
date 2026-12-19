# Shop xe đạp · Backend Laravel

Mở Docker Desktop và đợi Docker Engine sẵn sàng. Chạy các lệnh dưới đây trong PowerShell ở thư mục **CNM-be** chứa `compose.yaml` và `Dockerfile`. **Nếu đã chạy thành công, xem mục 2.**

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

**Dựng và chạy Laravel cùng MySQL.**

```powershell
docker compose up -d --build
docker compose ps
```

Đợi `api` và `db` đều báo `healthy`. Nếu còn `starting`, chờ một chút rồi chạy lại `docker compose ps`. Mở [http://localhost:8080/api/v1/health](http://localhost:8080/api/v1/health). Kết quả mong đợi là `{"status":"ok"}`.

Docker tự cài thư viện, nạp [01-shop.sql](database/mysql/01-shop.sql) và [02-rag.sql](database/mysql/02-rag.sql) trên volume mới rồi chạy migration Laravel. Mỗi thành viên có MySQL riêng tại `127.0.0.1:3308`. Không cần nhập lại SQL.

## 2. Các lần tiếp theo

| Khi nào | Lệnh trong thư mục `CNM-be` |
| --- | --- |
| Dừng khi làm xong, giữ dữ liệu | `docker compose stop` |
| Mở lại sau khi đã dùng `stop` và mã chưa đổi | `docker compose start` |
| Vừa sửa mã, kéo mã mới về hoặc đổi cấu hình | `docker compose up -d --build` |
| Đã dùng `docker compose down` để gỡ container | `docker compose up -d` |
| Kiểm tra trạng thái | `docker compose ps -a` |

Giữ volume MySQL để bảo toàn dữ liệu. Tránh `docker compose down -v` vì tùy chọn `-v` xóa cả volume.

[Xem hướng dẫn MySQL, Workbench, Linux và macOS](docs/10-cai-dat-mysql.md) · [Tài liệu nhóm](docs/README.md) · [Hợp đồng API](docs/08-hop-dong-api.md) · [Quy ước Git](docs/09-quy-uoc-git.md)
