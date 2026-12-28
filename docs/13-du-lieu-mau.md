# Dữ liệu mẫu cho shop xe đạp · MySQL 8.4

Dùng từ thư mục **CNM-be**. Mỗi thành viên dùng MySQL trên máy mình. Trước khi bắt đầu, lấy phiên bản mã nguồn có [ShopCatalogSeeder](../api/database/seeders/ShopCatalogSeeder.php) và [migration 3D](../api/database/migrations/2026_12_27_000002_create_mo_hinh_3d_san_pham_table.php). Git chia sẻ dữ liệu mẫu qua các tệp này. Các thay đổi trong Workbench chỉ có trên máy người sửa.

| Tình huống | Cách làm |
| --- | --- |
| Đang chạy Docker, kể cả máy có dữ liệu cũ | [Nạp bổ sung bằng Laravel](#nap) |
| Muốn xem xe và tìm ảnh | [Bảng 36 mẫu và liên kết hãng](#tra-cuu) |
| Muốn lưu lại dữ liệu vừa làm | [Tạo bản sao riêng](#sao-luu) |
| DB bị lỗi hoặc cần bản sao đầy đủ trên MySQL trống | [Khôi phục từ SQL](#khoi-phuc) |
| Đã có mô hình xe GLB | [Gắn tệp vào sản phẩm](#mo-hinh) |

<a id="nap"></a>

## 1. Nạp bổ sung cho cả nhóm

Máy mới làm theo [README](../README.md) để tạo `.env` riêng và chạy Docker development. Nếu `db` và `api` đang chạy ở chế độ development thì bỏ qua lệnh khởi động.

```powershell
docker compose -f compose.yaml -f compose.dev.yaml up -d --build
docker compose ps
```

Khi cả hai dịch vụ đã `healthy`, chạy trong PowerShell. Dòng đầu phải cho biết môi trường `local`.

```powershell
docker compose exec api php artisan env
docker compose exec api php artisan migrate
docker compose exec api php artisan db:seed --class=ShopCatalogSeeder
```

Chạy seeder một lần, sau này chạy lại khi nhóm thêm mẫu mới. Nếu gặp `production`, kiểm tra đã chạy đúng hai tệp Compose ở trên. Seeder từ chối chạy ở môi trường triển khai. Thành viên cần tài khoản thử trên **DB mới trống** có thể chạy riêng `docker compose exec api php artisan db:seed --class=DatabaseSeeder`. Lệnh tạo tài khoản có thể đặt lại mật khẩu và trạng thái tài khoản thử trùng email, nên bỏ qua nếu đã có tài khoản.

- Dữ liệu gốc nằm trong [catalog.php](../api/database/seeders/data/catalog.php). Mỗi xe có 4 biến thể, phụ kiện có 2. SKU là mã bán hàng duy nhất của một biến thể. Dùng slug và SKU để trao đổi giữa các máy vì số ID có thể khác.
- Seeder bổ sung bản ghi thiếu, giữ giá, tồn kho, trạng thái, mô tả và lịch sử của bản ghi có sẵn. Mỗi SKU mới có tồn dương được ghi một lần `nhap_hang`. Nạp lại sau khi bán hết sẽ không làm đầy kho.
- Nếu trùng slug nhưng khác tên, khác hãng, khác nhóm, hoặc SKU trỏ tới cấu hình khác, cả đợt nạp bị hủy. Đối chiếu thông báo với [tệp dữ liệu](../api/database/seeders/data/catalog.php) và kiểm tra khóa trùng trong Workbench. Giữ nguyên đơn hàng, lịch sử và ID đang được tham chiếu. Không xóa volume để xử lý lỗi.
- Có thể dùng cùng `ProductDemoSeeder` cũ trên DB thử riêng. Bộ cũ thêm xe giả và liên kết ảnh. Bộ mới chừa mã sản phẩm 11 và biến thể 101, 102 cho các bài thử cũ. Đừng nạp SQL đầy đủ vào DB chạy PHPUnit vì các bài thử cần dữ liệu ban đầu riêng.
- Cấu trúc MySQL cần cả hai SQL nền và migration Laravel. Hai file nền trong `database/mysql` tự chạy khi Docker có volume mới. Tệp khôi phục được đặt riêng ở `database/snapshots` để tránh Docker nhập chồng.

### Ảnh catalog cho K06 và A08

Chạy trên Docker development sau khi kiểm tra `php artisan env` trong container trả về `local`. Nếu đã có đủ sản phẩm, chỉ chạy dòng thứ hai. Đây cũng là bước bổ sung ảnh sau khi khôi phục bản SQL ngày 27/12.

```powershell
docker compose exec api php artisan db:seed --class=ShopCatalogSeeder
docker compose exec api php artisan db:seed --class=ProductImageSeeder
```

[ProductImageSeeder](../api/database/seeders/ProductImageSeeder.php) đọc [thư mục catalog](../api/public/catalog), đối chiếu slug và tên trong catalog.php với MySQL. Nếu khác, kiểm tra dữ liệu trước khi chạy lại. Các thư mục chưa có ảnh được bỏ qua. Lần nạp đầu có 140 ảnh chung cho 27 mẫu. [Bảng kiểm kê](bao-cao/truong-duc-huy.md#anh-catalog) ghi rõ 9 mẫu đang chờ xác nhận.

- Để thêm ảnh, đối chiếu đúng mẫu, phiên bản và quyền sử dụng. Sao chép vào `api/public/catalog/{slug}/{slug}_imgN.ext` với đuôi đúng định dạng jpg, png, webp hoặc avif. Chọn ảnh toàn cảnh làm img1, sau đó đến góc khác và chi tiết. Đánh số liên tục từ 1, nối tiếp số cuối khi bổ sung. Giữ nguyên các đường dẫn đã chia sẻ. Cập nhật [ánh xạ và SHA-256](bao-cao/anh-san-pham.csv), chạy lại seeder ảnh và kiểm tra Git nhận diện tệp mới.
- MySQL chỉ lưu đường dẫn `/catalog/...`. Laravel trả URL công khai theo yêu cầu HTTP hoặc APP_URL khi chạy CLI. Docker development dùng thư mục gắn trực tiếp. Bản đóng gói cần build lại sau khi thêm tệp. AVIF dùng cho ảnh tĩnh, quy tắc upload A08 giữ nguyên.
- Seeder nhận diện theo sản phẩm và đường dẫn, giữ ảnh chính hiện có, thứ tự đã chỉnh và ảnh đã chuyển sang SKU. Khi thiếu ảnh chính chung, img1 còn ở phạm vi chung sẽ được chọn. A08 chỉ xóa liên kết của ảnh catalog. Nạp lại sẽ tạo lại liên kết đã xóa nếu tệp vẫn còn.
- Kiểm tra `GET /api/v1/products/giant-contend-3` có 5 ảnh chung trên dữ liệu mới, mở URL đầu để kiểm tra ảnh AVIF. Chạy truy vấn dưới hai lần, trước và sau khi nạp lại. Số ảnh phải ổn định. Trên bộ mới, mỗi mẫu có đúng một ảnh chính chung.

```sql
SELECT s.duong_dan_tinh, COUNT(*) AS so_anh, SUM(h.la_anh_chinh) AS anh_chinh
FROM hinh_anh_san_pham h JOIN san_pham s USING (ma_san_pham)
WHERE h.duong_dan_anh LIKE '/catalog/%' AND h.ma_bien_the IS NULL
GROUP BY s.duong_dan_tinh ORDER BY s.duong_dan_tinh;
```

## 2. Kiểm tra bằng Workbench và trình duyệt

Kết nối theo [hướng dẫn MySQL](10-cai-dat-mysql.md) rồi nhấp đúp schema `shop_xe_dap` hoặc schema mà máy đang dùng. Chạy truy vấn sau.

```sql
SELECT DATABASE() AS dang_dung,
       (SELECT COUNT(*) FROM san_pham) AS san_pham,
       (SELECT SUM(noi_bat) FROM san_pham) AS noi_bat,
       COUNT(*) AS sku, SUM(so_luong_ton) AS tong_ton,
       SUM(so_luong_ton = 0) AS sku_het
FROM bien_the_san_pham;

SELECT dm.ten_danh_muc, sp.ten_san_pham, sp.duong_dan_tinh,
       bt.ma_sku, bt.mau_sac, bt.kich_thuoc_khung, bt.kich_thuoc_banh,
       bt.gia_ban, bt.so_luong_ton
FROM san_pham sp
JOIN danh_muc dm USING (ma_danh_muc)
JOIN bien_the_san_pham bt USING (ma_san_pham)
ORDER BY dm.ten_danh_muc, sp.ten_san_pham, bt.ma_sku;
```

Trên DB chỉ có bộ mẫu ngày 27/12/2026, kết quả là **7 hãng, 10 danh mục, 36 sản phẩm, 10 nổi bật, 120 SKU, 720 đơn vị tồn, 16 SKU hết hàng**. Có 104 dòng nhập kho. Máy có dữ liệu trước đó sẽ có tổng khác.

| Việc thử | Dữ liệu nên dùng |
| --- | --- |
| Xem chi tiết và bốn sản phẩm liên quan | [API Giant Contend 3](http://localhost:8080/api/v1/products/giant-contend-3) · [API liên quan](http://localhost:8080/api/v1/products/giant-contend-3/related) |
| Kiểm tra hai màu có giá khác nhau | `GCT3-A-M` giá 14.990.000 đồng, `GCT3-B-M` giá 15.490.000 đồng |
| Thử giới hạn số lượng | `GCT3-A-M` chỉ còn 1 xe khi mới nạp |
| Thử sản phẩm hết cả bốn biến thể | [Giant Revolt X Advanced Pro 2](http://localhost:8080/api/v1/products/giant-revolt-x-advanced-pro-2) |
| Thử phụ kiện không có khung và bánh | [CamelBak Podium 24oz](http://localhost:8080/api/v1/products/camelbak-podium-24oz) |

Trang chi tiết React dùng API theo slug. Một số danh sách trên trang chủ và cửa hàng vẫn dùng dữ liệu tĩnh trong `CNM/web/src/features/catalog/sample.ts`. Mở trực tiếp liên kết ở bảng dưới khi FE đang chạy tại cổng 5173. Chưa có hình thì giao diện sẽ báo “Chưa có ảnh sản phẩm”. Các đường dẫn dùng cổng mặc định, thay cổng nếu máy bạn cấu hình khác.

<a id="tra-cuu"></a>

## 3. Tra cứu hình minh họa

Tên mẫu dẫn đến trang hãng hoặc tài liệu sản phẩm. Sao chép tên ở cột thứ hai, thêm `side view` cho góc ngang hoặc `white background` cho ảnh nền trắng. Kiểm tra đúng phiên bản, màu và quyền sử dụng trước khi đưa ảnh lên website. Cột slug mở trang chi tiết trên máy bạn.

**Giá VND, màu, cỡ, cấu hình bán và số tồn là dữ liệu mô phỏng.** Tên mẫu giúp tìm hình và tra cứu. Thông số có thể khác theo năm và thị trường. Bản SQL 27/12 không kèm ảnh, GLB, người dùng, đơn hàng, giao dịch, token hay dữ liệu chatbot cá nhân.

| Nhóm | Tên mẫu và nguồn tham khảo | Slug mở FE | Giá cơ bản | SKU ví dụ |
| --- | --- | --- | ---: | --- |
| Đường trường | [Giant Contend 3](https://www.giant-bicycles.com/us/contend-3) | [giant-contend-3](http://localhost:5173/san-pham/giant-contend-3) | 14.990.000 | GCT3-A-S |
| Đường trường | [Giant Defy Advanced 2](https://www.giant-bicycles.com/us/defy-advanced-2) | [giant-defy-advanced-2](http://localhost:5173/san-pham/giant-defy-advanced-2) | 61.990.000 | GDF2-A-S |
| Đường trường | [Giant TCR Advanced 2 KOM](https://static.giant-bicycles.com/pdf/giant-tcr-advanced-2-kom-ro-md-4161.pdf#page=1) | [giant-tcr-advanced-2-kom](http://localhost:5173/san-pham/giant-tcr-advanced-2-kom) | 57.900.000 | GTC2-A-S |
| Đường trường | [Trek Domane AL 2 Gen 4](https://www.trekbikes.com/us/en_US/bikes/road-bikes/performance-road-bikes/domane/domane-al/domane-al-2-gen-4/a/5301358/) | [trek-domane-al-2-gen-4](http://localhost:5173/san-pham/trek-domane-al-2-gen-4) | 24.990.000 | TDA2-A-50 |
| Đường trường | [Specialized Allez Sport](https://www.specialized.com/us/en/allez-sport/p/154238) | [specialized-allez-sport](http://localhost:5173/san-pham/specialized-allez-sport) | 32.990.000 | SALS-A-49 |
| Đường trường | [Specialized Tarmac SL8 Comp](https://www.specialized.com/us/en/tarmac-sl8-comp-shimano-105-di2/p/4221578) | [specialized-tarmac-sl8-comp](http://localhost:5173/san-pham/specialized-tarmac-sl8-comp) | 112.900.000 | STS8-A-49 |
| Địa hình | [Giant Talon 2](https://www.giant-bicycles.com/us/talon-2) | [giant-talon-2](http://localhost:5173/san-pham/giant-talon-2) | 13.990.000 | GTL2-A-M |
| Địa hình | [Giant Fathom 2](https://www.giant-bicycles.com/us/fathom-2) | [giant-fathom-2](http://localhost:5173/san-pham/giant-fathom-2) | 29.800.000 | GFT2-A-S |
| Địa hình | [Giant Stance](https://www.giant-bicycles.com/us/stance) | [giant-stance](http://localhost:5173/san-pham/giant-stance) | 45.990.000 | GST1-A-M |
| Địa hình | [Trek Marlin 5 Gen 3](https://www.trekbikes.com/us/en_US/bikes/mountain-bikes/cross-country-mountain-bikes/marlin/f/F321/marlin-5-gen-3/57363/) | [trek-marlin-5-gen-3](http://localhost:5173/san-pham/trek-marlin-5-gen-3) | 15.790.000 | TM53-A-M |
| Địa hình | [Specialized Rockhopper Sport 29](https://www.specialized.com/us/en/rockhopper-sport-29/p/199575) | [specialized-rockhopper-sport-29](http://localhost:5173/san-pham/specialized-rockhopper-sport-29) | 18.900.000 | SRH9-A-M |
| Địa hình | [Cannondale Trail 5](https://www.cannondale.com/en/bikes/mountain/trail-bikes/trail/trail-5) | [cannondale-trail-5](http://localhost:5173/san-pham/cannondale-trail-5) | 17.690.000 | CTL5-A-M |
| Đường phố | [Giant Escape 3](https://www.giant-bicycles.com/us/escape-3) | [giant-escape-3](http://localhost:5173/san-pham/giant-escape-3) | 8.490.000 | GES3-A-S |
| Đường phố | [Giant Roam 2 Disc](https://www.giant-bicycles.com/us/roam-2-disc) | [giant-roam-2-disc](http://localhost:5173/san-pham/giant-roam-2-disc) | 16.990.000 | GRM2-A-S |
| Đường phố | [Giant FastRoad AR 2](https://www.giant-bicycles.com/us/fastroad-ar-2) | [giant-fastroad-ar-2](http://localhost:5173/san-pham/giant-fastroad-ar-2) | 22.990.000 | GFR2-A-S |
| Đường phố | [Trek FX 2 Gen 4](https://www.trekbikes.com/us/en_US/bikes/hybrid-bikes/active-fitness-bikes/fx/f/F421/fx-2-gen-4/40815/5292992/) | [trek-fx-2-gen-4](http://localhost:5173/san-pham/trek-fx-2-gen-4) | 16.290.000 | TF24-A-S |
| Đường phố | [Specialized Sirrus 2.0](https://www.specialized.com/us/en/sirrus-20/p/200206) | [specialized-sirrus-2-0](http://localhost:5173/san-pham/specialized-sirrus-2-0) | 15.990.000 | SSR2-A-S |
| Đường phố | [Cannondale Quick 3](https://www.cannondale.com/en-us/bikes/active/fitness/quick/quick-3) | [cannondale-quick-3](http://localhost:5173/san-pham/cannondale-quick-3) | 21.990.000 | CQU3-A-S |
| Gravel | [Giant Revolt 2](https://www.giant-bicycles.com/us/revolt-2) | [giant-revolt-2](http://localhost:5173/san-pham/giant-revolt-2) | 26.990.000 | GRV2-A-S |
| Gravel | [Giant Revolt Advanced 2](https://www.giant-bicycles.com/us/revolt-advanced-2) | [giant-revolt-advanced-2](http://localhost:5173/san-pham/giant-revolt-advanced-2) | 64.900.000 | GRA2-A-S |
| Gravel | [Giant Revolt X Advanced Pro 2](https://static.giant-bicycles.com/pdf/giant-revolt-x-advanced-pro-2-en-us-3550.pdf#page=1) | [giant-revolt-x-advanced-pro-2](http://localhost:5173/san-pham/giant-revolt-x-advanced-pro-2) | 99.900.000 | GRX2-A-S |
| Gravel | [Trek Checkpoint ALR 5 Gen 3](https://www.trekbikes.com/us/en_US/bikes/bikepacking-touring-bikes/checkpoint/checkpoint-alr/f/F224-2/checkpoint-alr-5-gen-3/49946/5332798/) | [trek-checkpoint-alr-5-gen-3](http://localhost:5173/san-pham/trek-checkpoint-alr-5-gen-3) | 49.990.000 | TCP5-A-S |
| Gravel | [Specialized Diverge E5](https://www.specialized.com/us/en/diverge-e5-shimano-claris/p/217060) | [specialized-diverge-e5](http://localhost:5173/san-pham/specialized-diverge-e5) | 31.900.000 | SDE5-A-49 |
| Gravel | [Cannondale Topstone 4](https://www.cannondale.com/en/bikes/road/gravel/topstone-alloy/topstone-4) | [cannondale-topstone-4](http://localhost:5173/san-pham/cannondale-topstone-4) | 29.490.000 | CTS4-A-S |
| Bình nước | [CamelBak Podium Chill 21oz](https://www.camelbak.com/product/podium-chill-21oz%2C-custom-black%2Fblack/CB-1874002062.html) | [camelbak-podium-chill-21oz](http://localhost:5173/san-pham/camelbak-podium-chill-21oz) | 369.000 | CPC21-A |
| Bình nước | [CamelBak Podium Dirt Series 21oz](https://www.camelbak.com/product/podium%C2%AE-dirt-series-21oz-bike-bottle/CB-1902.html) | [camelbak-podium-dirt-series-21oz](http://localhost:5173/san-pham/camelbak-podium-dirt-series-21oz) | 339.000 | CPD21-A |
| Bình nước | [CamelBak Podium 24oz](https://www.camelbak.com/product/podium%C2%AE-24oz-bike-bottle/CB-1875.html) | [camelbak-podium-24oz](http://localhost:5173/san-pham/camelbak-podium-24oz) | 239.000 | CP24-A |
| Mũ bảo hiểm | [Giro Register Mips II](https://www.giro.com/product/register-mips-ii-helmet/100000000200000175.html) | [giro-register-mips-ii](http://localhost:5173/san-pham/giro-register-mips-ii) | 1.490.000 | GRMII-A |
| Mũ bảo hiểm | [Giro Syntax Mips](https://www.giro.com/product/syntax-mips-helmet/100000000300000101.html) | [giro-syntax-mips](http://localhost:5173/san-pham/giro-syntax-mips) | 2.490.000 | GSYN-A |
| Mũ bảo hiểm | [Giro Fixture Mips II](https://www.giro.com/product/fixture-mips-ii-helmet/100000002400000017.html) | [giro-fixture-mips-ii](http://localhost:5173/san-pham/giro-fixture-mips-ii) | 1.690.000 | GFMII-A |
| Đèn xe | [Lezyne Hecto Drive 500XL](https://ride.lezyne.com/products/hecto-drive-500xl-1) | [lezyne-hecto-drive-500xl](http://localhost:5173/san-pham/lezyne-hecto-drive-500xl) | 849.000 | LHD5-A |
| Đèn xe | [Lezyne KTV Drive Pro+ Rear](https://ride.lezyne.com/products/ktv-drive-pro-plus-rear) | [lezyne-ktv-drive-pro-plus-rear](http://localhost:5173/san-pham/lezyne-ktv-drive-pro-plus-rear) | 699.000 | LKTV-A |
| Đèn xe | [Lezyne Lite Drive 1200+](https://ride.lezyne.com/products/lite-drive-1200-plus-led-front-bike-light) | [lezyne-lite-drive-1200-plus](http://localhost:5173/san-pham/lezyne-lite-drive-1200-plus) | 1.890.000 | LLD12-A |
| Bơm xe | [Lezyne Pocket Drive](https://ride.lezyne.com/products/pocket-drive-compact-road-bike-and-gravel-bike-hand-pump) | [lezyne-pocket-drive](http://localhost:5173/san-pham/lezyne-pocket-drive) | 699.000 | LPD-A |
| Bơm xe | [Lezyne Macro Floor Drive ABS](https://ride.lezyne.com/products/macro-floor-drive-abs-bike-floor-pump) | [lezyne-macro-floor-drive-abs](http://localhost:5173/san-pham/lezyne-macro-floor-drive-abs) | 1.150.000 | LMFD-A |
| Bơm xe | [Lezyne Pressure Drive](https://ride.lezyne.com/products/lezyne-pressure-drive-road-gravel-mtb-bike-hand-pump) | [lezyne-pressure-drive](http://localhost:5173/san-pham/lezyne-pressure-drive) | 949.000 | LPRS-A |

<a id="sao-luu"></a>

## 4. Tạo bản sao riêng sau khi làm việc

Khi `db` đang chạy, chọn lúc không có ai sửa cấu trúc bảng hoặc chạy migration. Trong PowerShell tại `CNM-be`, chạy [công cụ sao lưu](../tools/sao-luu-mysql.ps1).

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\tools\sao-luu-mysql.ps1
```

Script gọi `mysqldump` bên trong Docker, sao chép nguyên tệp UTF-8 sang `backups/shop-<ngày>-<giờ>-<mili giây>.sql` và in đường dẫn khi thành công. Mỗi lần tạo một bản mới. Tránh dùng dấu `>` để xuất SQL trực tiếp từ Windows PowerShell cũ vì có thể làm đổi mã hóa.

**Giữ bản riêng ngoài Git.** Thư mục `backups/` đã được bỏ qua. Bản này có dữ liệu của máy tại thời điểm sao lưu, kể cả tài khoản, phiên và thông tin đơn hàng nếu có. Lưu thêm một bản ở nơi riêng ngoài ổ đĩa làm việc. Không gửi `.env` hoặc bản riêng lên nhóm. SQL chỉ lưu các bản ghi. Khi có ảnh và tệp GLB, cần sao lưu cả nơi lưu tệp, ví dụ volume `uploads` nếu đặt trong `storage/app`. Giữ `APP_KEY` ban đầu ở nơi riêng để đọc dữ liệu đã mã hóa của ứng dụng khi khôi phục.

<a id="khoi-phuc"></a>

## 5. Khôi phục qua schema mới

Chọn **một** tệp cho lần khôi phục.

- [shop-xe-dap.sql](../database/snapshots/shop-xe-dap.sql) là bản sạch cho cả nhóm, xuất từ MySQL thử riêng, gồm 37 bảng, 14 migration đã chạy và danh mục mẫu. Các bảng tài khoản và giao dịch trống.
- `backups/shop-....sql` là bản cá nhân, gồm cấu trúc và dữ liệu tại thời điểm tạo. Chọn bản này để lấy lại công việc đã làm trên máy.

Hai loại tệp đều cần **schema hoàn toàn trống**. Chúng không tự chọn database và không có lệnh `DROP TABLE`. Dùng MySQL 8.4. Không nhập chung với `01-shop.sql`, `02-rag.sql` hay tệp SQL ở repo FE. Không dùng `down -v`, `db:wipe` hoặc `migrate:fresh` để khôi phục.

### A. Dùng Docker của nhóm

1. Dừng thao tác ghi dữ liệu, sao lưu DB cũ nếu còn đọc được. Giữ `db` đang chạy. Mở MySQL bằng tài khoản quản trị cục bộ, nhập giá trị `MYSQL_ROOT_PASSWORD` trong `.env` khi được hỏi.

```powershell
docker compose exec db mysql --default-character-set=utf8mb4 -u root -p
```

2. Tạo schema mới. Nếu tên này đã tồn tại, chọn tên mới trong **tất cả** các bước. Không nhập vào schema cũ. Thay `shop_app` bằng `DB_USERNAME` nếu máy dùng tên khác. Chỉ cấp quyền ứng dụng trên schema khôi phục đó.

```sql
CREATE DATABASE shop_xe_dap_phuchoi CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
GRANT ALL PRIVILEGES ON `shop_xe_dap_phuchoi`.* TO 'shop_app'@'%';
SHOW TABLES FROM shop_xe_dap_phuchoi;
exit
```

3. Chỉ tiếp tục nếu lệnh tạo thành công và `SHOW TABLES` trả tập rỗng. Trong PowerShell chọn tệp, ví dụ dưới dùng bản chung. Với bản cá nhân thay giá trị `$file` bằng đường dẫn chính xác đến tệp cần lấy lại. Dùng `docker compose cp` để giữ nguyên UTF-8.

```powershell
$file = '.\database\snapshots\shop-xe-dap.sql'
docker compose cp $file db:/tmp/cnm-phuchoi.sql
if ($LASTEXITCODE -ne 0) { throw 'Copy failed' }
try {
    docker compose exec -T db sh -ec 'MYSQL_PWD=$MYSQL_PASSWORD mysql -u$MYSQL_USER --default-character-set=utf8mb4 shop_xe_dap_phuchoi < /tmp/cnm-phuchoi.sql'
    if ($LASTEXITCODE -ne 0) { throw 'Restore failed' }
} finally {
    docker compose exec -T db rm -f /tmp/cnm-phuchoi.sql
}
```

4. Trong Workbench, làm mới Schemas, nhấp đúp `shop_xe_dap_phuchoi` và kiểm tra theo mục 2. Nếu nhập lỗi giữa chừng, giữ DB chính, sửa nguyên nhân và dùng một schema trống khác. Để xem dữ liệu trong Workbench, có thể dừng ở đây.
5. Nếu muốn Laravel sử dụng bản vừa khôi phục, ghi lại `DB_DATABASE` cũ rồi đổi thành `DB_DATABASE=shop_xe_dap_phuchoi` trong `CNM-be/.env`. Khởi động lại các dịch vụ với cấu hình mới. Việc này giữ volume cũ. Laravel sẽ chạy migration mới hơn bản sao nếu có.

```powershell
docker compose -f compose.yaml -f compose.dev.yaml up -d --force-recreate
docker compose ps
docker compose exec api php artisan migrate:status
```

Mở [health](http://localhost:8080/api/v1/health) và thử chi tiết một xe. Muốn quay lại DB cũ thì trả `DB_DATABASE` về tên cũ và chạy lại các lệnh ở bước 5. Không cần nạp lại seeder nếu khôi phục bản chung.

### B. Dùng Workbench trên MySQL cài riêng

Tạo schema trống mới bằng tài khoản có quyền tạo DB. Nhấp đúp đúng schema để tên in đậm và chạy `SELECT DATABASE()` trong cửa sổ truy vấn. Mở **File → Open SQL Script**, chọn tệp ở trên, kiểm tra tên schema một lần nữa và chạy toàn bộ tệp. Xem **Action Output**, làm mới Schemas và kiểm tra theo mục 2. Muốn Laravel dùng DB này, cấp tài khoản ứng dụng trên đúng schema và làm theo [hướng dẫn kết nối](10-cai-dat-mysql.md).

<a id="mo-hinh"></a>

## 6. Cách lưu mô hình 3D

### Nạp xe có sẵn trong phòng 3D

Trong `CNM-be` ở môi trường development, chạy sau migration. Máy đã nạp 36 sản phẩm hoặc khôi phục bản SQL ngày 27/12 cũng dùng lệnh này. [ShowroomBikeSeeder](../api/database/seeders/ShowroomBikeSeeder.php) chỉ bổ sung bộ xe 3D. Không cần chạy lại mỗi lần khởi động.

```powershell
docker compose exec api php artisan db:seed --class=ShowroomBikeSeeder
```

| Trang sản phẩm | SKU | Giá ban đầu | Tồn ban đầu |
| --- | --- | ---: | ---: |
| [Aero R1 Carbon](http://localhost:5173/san-pham/aero-r1) | AERO-R1-54 | 32.990.000 đ | 5 |
| [Ridge X3 Trail](http://localhost:5173/san-pham/ridge-x3) | RIDGE-X3-M | 24.500.000 đ | 2 |
| [Terra G2 Gravel](http://localhost:5173/san-pham/terra-g2) | TERRA-G2-L | 18.900.000 đ | 3 |
| [City S1 Classic](http://localhost:5173/san-pham/city-s1) | CITY-S1-S | 6.490.000 đ | 4 |
| [Đi Học 01](http://localhost:5173/san-pham/di-hoc-01) | DH01-DEN-M-275 | 6.400.000 đ | 1 |
| Đi Học 01 · cỡ L | DH01-DEN-L-275 | 7.200.000 đ | 0 |

Các xe minh họa dùng giá và tồn từ phòng xe của nhóm. Mỗi xe có một ảnh bìa từ FE và một mô hình GLB chung cho các cỡ. Nạp lại giữ nguyên giá, tồn, ảnh và mô hình đã chỉnh. Nếu SKU đã thuộc sản phẩm khác, Laravel hủy lần nạp. Trường hợp thường gặp là `ProductDemoSeeder` cũ đã gán hai SKU Đi Học 01 cho `xe-mau-di-hoc-01`. Giữ nguyên dữ liệu và kiểm tra quan hệ SKU trước khi chuyển bộ mẫu.

Trong MySQL Workbench, chọn `shop_xe_dap` rồi chạy truy vấn này. Với bộ mẫu có 5 mô hình và 6 dòng biến thể.

```sql
SELECT s.ten_san_pham, b.ma_sku, b.gia_ban, b.so_luong_ton, m.duong_dan_glb, m.trang_thai_hien_thi
FROM mo_hinh_3d_san_pham m
JOIN san_pham s ON s.ma_san_pham = m.ma_san_pham
JOIN bien_the_san_pham b ON b.ma_san_pham = s.ma_san_pham
WHERE m.ma_bien_the IS NULL AND m.duong_dan_glb LIKE 'models/showroom/%'
ORDER BY s.ma_san_pham, b.ma_bien_the;
```

React hiện dựng mô hình trực tiếp bằng Three.js theo slug và SKU trong `CNM/web/src/features/studio`. Mở trang chi tiết và bấm **Xem 3D**. BE phục vụ [tệp GLB của Aero R1](http://localhost:8080/models/showroom/aero-r1.glb) cùng bốn tệp khác tại `api/public/models/showroom/`. Trình xem hiện tại chưa đọc trạng thái hiển thị hoặc đường dẫn GLB từ API.

Khi thay đổi thiết kế trong mã FE, dùng Node 24 với thư viện của `CNM/web` đã cài. Từ `CNM-be`, chạy `node tools/xuat-xe-3d.mjs ../CNM/web` để xuất lại [dữ liệu mẫu](../api/resources/showroom.json) và năm GLB. Chia sẻ các tệp này cùng seeder. Máy chỉ cần nạp MySQL không phải chạy bước xuất.

### Gắn mô hình khác theo sản phẩm hoặc biến thể

Bảng `mo_hinh_3d_san_pham` dành cho mô hình GLB có thật. Một mẫu có thể dùng chung khung xe cho mọi cỡ, hoặc có mô hình riêng cho một SKU khác màu. Tách bảng này giúp quản lý độc lập với ảnh và giữ được nhiều SKU không có mô hình riêng.

| Trường | Quy tắc |
| --- | --- |
| `ma_san_pham` | Bắt buộc, tham chiếu sản phẩm |
| `ma_bien_the` | `NULL` cho mô hình chung. Nếu điền phải thuộc chính sản phẩm đó. Mỗi sản phẩm có tối đa một dòng chung và mỗi SKU có tối đa một dòng riêng |
| `duong_dan_glb` | Khóa tệp tương đối dạng `models/giant-contend-3/den.glb`. Thư mục và tên chỉ dùng chữ Latin, chữ số, dấu gạch ngang và gạch dưới. Đuôi `.glb` viết thường |
| `trang_thai_hien_thi` | Mặc định 0 để kiểm tra trước. Chỉ chuyển 1 khi tệp tải và xoay được |
| `ngay_tao`, `ngay_cap_nhat` | MySQL tự ghi thời điểm |

Ví dụ sau chỉ dùng **khi đã có tệp** `models/giant-contend-3/chung.glb` trong nơi lưu công khai đã cấu hình. Một đường dẫn trong SQL không tự tải tệp lên máy chủ.

```sql
INSERT INTO mo_hinh_3d_san_pham (ma_san_pham, ma_bien_the, duong_dan_glb)
SELECT ma_san_pham, NULL, 'models/giant-contend-3/chung.glb'
FROM san_pham WHERE duong_dan_tinh = 'giant-contend-3';
```

Khi nối API với trình xem, lấy ưu tiên mô hình của SKU đang chọn rồi đến mô hình chung đang bật. Truy vấn dưới nhận SKU và trả tối đa một dòng.

```sql
SELECT m.duong_dan_glb
FROM bien_the_san_pham b
JOIN mo_hinh_3d_san_pham m ON m.ma_san_pham = b.ma_san_pham
WHERE b.ma_sku = 'GCT3-A-M'
  AND m.trang_thai_hien_thi = 1
  AND (m.ma_bien_the = b.ma_bien_the OR m.ma_bien_the IS NULL)
ORDER BY m.ma_bien_the IS NULL
LIMIT 1;
```

Khi tích hợp GLB vào API chi tiết, kiểm tra tệp tồn tại, đưa ra URL công khai hợp lệ và ẩn lựa chọn 3D khi không có mô hình phù hợp.
