# Nạp 36 sản phẩm mẫu và 5 xe phòng 3D vào MySQL của CNM-be

Dành cho thành viên nhóm dùng **Docker Desktop và PowerShell**. Mỗi máy có một MySQL riêng. Sau khi lấy mã nguồn, mỗi người chạy lệnh nạp dữ liệu một lần trên máy mình. Không cần cài MySQL Server, PHP hoặc Composer riêng.

**Ngày 27/12/2026** · Bộ dữ liệu ở nhánh `featurebe/thokhang-database`, commit `bc86cf6`. Lúc kiểm tra, `develop` chưa có bộ này. Khi nhánh đang làm đã có đủ tệp ở bước 1, cứ dùng ngay nhánh đó.

| Tình trạng máy | Bắt đầu ở đâu |
| --- | --- |
| Đã có thư mục `CNM-be` | [Kiểm tra mã nguồn](#kiem-tra) |
| Chưa tải backend | [Tải lần đầu](#may-moi) |
| Đã nạp xong, hôm nay mở lại | [Chạy hằng ngày](#hang-ngay) |

<a id="kiem-tra"></a>

## 1. Nếu đã có backend

Mở Docker Desktop. Trong VS Code, mở thư mục `CNM-be` rồi chọn **Terminal → New Terminal**. Chạy tại thư mục chứa `compose.yaml`. Nếu dùng đường dẫn khác thì thay dòng đầu cho phù hợp.

```powershell
Set-Location D:\DoAnCMN\CNM-be
git status --short --branch
Test-Path .\api\database\seeders\ShopCatalogSeeder.php
Test-Path .\api\database\seeders\data\catalog.php
Test-Path .\api\database\migrations\2026_12_27_000002_create_mo_hinh_3d_san_pham_table.php
```

**Nếu cả ba kết quả là `True`**, chuyển đến [bước 2](#docker). Nếu có `False`, làm theo hướng dẫn dưới đây.

### Mượn phiên bản có dữ liệu rồi quay lại nhánh cũ

Nếu `git status` liệt kê tệp đang sửa hoặc tệp mới, hãy lưu công việc theo quy trình của nhóm trước khi chuyển nhánh. Giữ nguyên thư mục dự án và tệp `.env` để dùng đúng MySQL hiện tại. Ghi lại tên nhánh cũ và giữ cùng cửa sổ PowerShell.

```powershell
$nhanhCu = git branch --show-current
git fetch origin
git switch --detach origin/featurebe/thokhang-database
Test-Path .\api\database\seeders\ShopCatalogSeeder.php
```

Kết quả cuối phải là `True`. Chế độ `detached HEAD` ở đây chỉ dùng để nạp dữ liệu tạm thời. Không sửa code hay commit trong chế độ này. Chuyển đến [bước 2](#docker) và quay về nhánh cũ sau bước 4. Nếu nhánh dữ liệu đã được gộp và xóa trên GitHub, dùng `git switch --detach origin/develop` rồi kiểm tra lại các tệp.

<a id="may-moi"></a>

### Nếu chưa tải backend

Mở PowerShell trong thư mục cha muốn lưu dự án. Chỉ chạy lệnh clone khi chưa có thư mục `CNM-be`. Sau khi nhóm đã gộp bộ dữ liệu vào `develop`, có thể thay tên nhánh ở dòng đầu bằng `develop`.

```powershell
git clone --branch featurebe/thokhang-database https://github.com/ThoKhang/CNM-be.git
Set-Location CNM-be
```

<a id="docker"></a>

## 2. Khởi động Laravel và MySQL

**Máy mới chưa có `.env`** chạy lệnh sau để tạo cấu hình riêng. Nếu máy đã có dữ liệu MySQL cũ mà bị mất `.env`, hãy tìm lại bản cấu hình cũ trước khi tiếp tục vì mật khẩu mới sẽ không khớp với MySQL đã tạo.

```powershell
docker run --rm --mount "type=bind,source=$($PWD.Path),target=/work" -w /work php:8.4-apache php tools/tao-env.php
```

Nếu máy đã có dữ liệu quan trọng và dịch vụ `db` đang chạy, có thể [tạo bản sao riêng](docs/13-du-lieu-mau.md#sao-luu) trước khi cập nhật. Không chia sẻ `.env` hoặc thư mục `backups`.

**Lần đầu hoặc khi chưa chắc đang chạy chế độ development**, chạy hai lệnh sau. Máy đã có `api` và `db` chạy ổn định ở chế độ `local` có thể sang ngay bước 3.

```powershell
docker compose -f compose.yaml -f compose.dev.yaml up -d --build
docker compose ps
```

Đợi `api` và `db` đều hiện `healthy`. Nếu còn `starting`, chờ rồi chạy lại `docker compose ps`. Docker tự tạo các bảng nền trên máy mới. Không nhập thêm file SQL bằng Workbench.

## 3. Nạp sản phẩm

Kiểm tra môi trường trước.

```powershell
docker compose exec api php artisan env
```

Khi thấy `local`, chạy lần lượt hai lệnh. Nếu thấy `production`, quay lại bước 2 và dùng đủ hai tệp Compose.

```powershell
docker compose exec api php artisan migrate
docker compose exec api php artisan db:seed --class=ShopCatalogSeeder
```

- `migrate` bổ sung các thay đổi cấu trúc còn thiếu, trong đó có bảng `mo_hinh_3d_san_pham`. Thông báo `Nothing to migrate` là bình thường.
- `ShopCatalogSeeder` nạp 24 xe đạp và 12 phụ kiện. Khi thấy `DONE`, chuyển sang bước 4. Nạp lại giữ giá và tồn kho đã sửa của SKU có sẵn. Nếu mã sản phẩm hoặc SKU xung đột, cả lần nạp bị hủy.
- **Thêm 5 xe phòng 3D** bằng `docker compose exec api php artisan db:seed --class=ShowroomBikeSeeder`. Nếu đã có dữ liệu nền và bảng mô hình, chỉ cần lệnh này. Xem [cách kiểm tra xe 3D](docs/13-du-lieu-mau.md#mo-hinh).
- Dành `ProductDemoSeeder` cho DB kiểm thử cũ. Bộ đó dùng lại hai SKU của xe Đi Học 01 cho một mã sản phẩm khác.
- **Tùy chọn cho máy mới chưa có tài khoản thử** — chạy `docker compose exec api php artisan db:seed --class=DatabaseSeeder` để tạo `admin`, `khach01` và `khach02`. Bỏ qua nếu đã có tài khoản vì lệnh này có thể đặt lại mật khẩu và trạng thái tài khoản thử trùng email.

## 4. Kiểm tra đã nạp thành công

Không cần chạy React để kiểm tra. Mở [API Giant Contend 3](http://localhost:8080/api/v1/products/giant-contend-3) hoặc chạy trong PowerShell.

```powershell
$xe = (Invoke-RestMethod 'http://localhost:8080/api/v1/products/giant-contend-3').data
$xe.ten_san_pham
$xe.bien_the.Count
```

Kết quả mong đợi là `Giant Contend 3` và `4` biến thể. Nếu đã đổi `APP_PORT` thì thay `8080` bằng cổng trên máy. Trang chủ FE có thể vẫn hiển thị xe mẫu cũ do đang dùng danh sách tĩnh.

**Nếu dùng MySQL Workbench**, kết nối `127.0.0.1`, cổng `3308`, tài khoản `shop_app`, mật khẩu lấy từ `DB_PASSWORD` trong `CNM-be/.env`. Nhấp đúp schema `shop_xe_dap`. Nếu cấu hình riêng, dùng `DB_PORT`, `DB_USERNAME` và `DB_DATABASE` của máy mình. Chạy câu SQL sau trong Workbench.

```sql
SELECT DATABASE() AS ten_database,
       (SELECT COUNT(*) FROM san_pham) AS san_pham,
       COUNT(*) AS so_sku,
       SUM(so_luong_ton) AS tong_ton,
       SUM(so_luong_ton = 0) AS sku_het_hang
FROM bien_the_san_pham;
```

Trên DB mới chỉ có bộ nền, kết quả là **36 sản phẩm, 120 SKU, tổng tồn 720 và 16 SKU hết hàng**. Sau khi thêm xe phòng 3D, dự kiến có **41 sản phẩm, 126 SKU, tổng tồn 735 và 17 SKU hết hàng**. SKU là mã của một biến thể. Nếu đã có sản phẩm khác hoặc từng đặt đơn, tổng có thể khác. Không xóa dữ liệu để ép số lượng khớp.

### Quay lại nhánh cá nhân nếu đã mượn nhánh ở bước 1

Chỉ chạy khi đã dùng `git switch --detach` ở bước 1. Nếu đã đóng PowerShell, thay `$nhanhCu` bằng tên nhánh đã ghi lại.

```powershell
git switch $nhanhCu
git status --short --branch
```

Dữ liệu đã nạp vẫn nằm trong MySQL của Docker khi đổi nhánh trong cùng thư mục. Nếu nhánh vừa quay lại chưa có seeder, vẫn có thể dùng dữ liệu đã nạp.

<a id="hang-ngay"></a>

## 5. Những lần sau chỉ cần mở và tắt

Sau khi mở Docker Desktop, tại `CNM-be` chạy các lệnh sau nếu lần trước đã dùng `stop`.

```powershell
docker compose start
docker compose ps
```

Khi làm xong, chạy `docker compose stop`. Nếu đã dùng `docker compose down` thì chạy lại `docker compose -f compose.yaml -f compose.dev.yaml up -d`. Không cần nạp lại danh mục mỗi lần mở máy.

## 6. Nếu gặp lỗi

| Hiện tượng | Cách xử lý |
| --- | --- |
| `Target class ... ShopCatalogSeeder does not exist` | Kiểm tra ba tệp ở bước 1 và chạy Docker development ở bước 2. |
| `api` chưa chạy hoặc không lên `healthy` | Chạy `docker compose logs --tail=60 api db`. Kiểm tra cổng và cấu hình theo [hướng dẫn MySQL](docs/10-cai-dat-mysql.md). Che mật khẩu trước khi gửi log cho nhóm. |
| Trùng slug, SKU hoặc `Duplicate entry` | Ghi lại mã bị trùng, đối chiếu với [danh mục gốc](api/database/seeders/data/catalog.php) và báo người phụ trách dữ liệu. Giữ nguyên bản ghi có đơn hàng. |
| API trả `404` | Kiểm tra [health](http://localhost:8080/api/v1/health), đúng cổng và đường dẫn `giant-contend-3`. Xem lại kết quả seeder và kiểm tra sản phẩm có đang được bật bán. |

**Giữ an toàn dữ liệu** — tránh `docker compose down -v`, `migrate:fresh` và `db:wipe`. Chỉ dùng [bản SQL đầy đủ](database/snapshots/shop-xe-dap.sql) khi [khôi phục vào schema trống](docs/13-du-lieu-mau.md#khoi-phuc). Xem thêm [danh sách 36 sản phẩm và nguồn tìm ảnh](docs/13-du-lieu-mau.md#tra-cuu).
