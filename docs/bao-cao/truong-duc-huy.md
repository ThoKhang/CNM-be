# BE-DH · Trương Đức Huy

**Bảng hàng hóa, dữ liệu SKU, ảnh và dịch vụ xuất nhập kho**  
Backend · Laravel và MySQL · CNM-be · Nhóm 7ae · Giao việc dự kiến ngày 19/12/2026

[Mục lục repo](../README.md) · [Phiếu FE của Trương Đức Huy](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/truong-duc-huy.md) · [Phân công](../04-phan-cong.md) · [Bảng kiểm](../07-bang-kiem-yeu-cau.md) · [API](../08-hop-dong-api.md)

| Trường theo dõi | Ghi nhận |
| --- | --- |
| Trạng thái | Chi tiết và xe liên quan đã tích hợp. API quản trị mẫu sản phẩm A06 đã chạy trên nhánh riêng. Cần bàn giao hàm ghi sổ kho cho Công Huy. |
| Người duyệt đề xuất | Trần Công Huy (CH) |
| Tên dùng trên nhánh | `duchuy` |
| Nhánh BE mẫu | `featurebe/duchuy-sanpham` |
| Commit và tiêu đề PR mẫu | `featurebe/duchuy-sanpham: Trả danh sách biến thể của từng mẫu xe` |
| Giờ dự kiến | 17 giờ BE ở mức cơ sở, tổng hai repo 35–46 giờ |
| Phối hợp trong buổi tới | Giao hàm ghi sổ kho cho Công Huy. Cùng Châu giữ riêng 20 câu kiểm định RAG. |
| Mốc cuối | Tự kiểm và cập nhật phiếu trước 05/01/2027, duyệt 06/01, chốt bản nộp 07/01 |

## Kết quả kiểm tra chung ngày 25/12/2026

[FE `7954182`](https://github.com/ThoKhang/CNM/commit/7954182a56bd5edeb4b97c36b7d2a4c8838088a1) · [BE `7dcdc53`](https://github.com/ThoKhang/CNM-be/commit/7dcdc53fb4e7caf81be3614a5fa9990a85d3c072) · [Việc của tôi ở cả hai repo](../11-cong-viec-tung-thanh-vien.md#dh)

### Phần đã làm và kết quả kiểm thử

`1728444` đã có trong bản chung. [ProductTest](../../api/tests/Feature/ProductTest.php) đạt 6/6. Trên MySQL thử có 6 sản phẩm, 7 SKU. Hai API chi tiết và liên quan trả 200 sau khi nạp danh mục, hãng và sản phẩm. Trên [nhánh riêng tại f5429a9](https://github.com/ThoKhang/CNM-be/tree/f5429a9b357f4d8bb1152c779016c3ee649f14ce), Đức Huy đã thêm 5 route quản trị mẫu bằng `47c9f3a`. Chạy riêng 7 bài quản trị và 6 bài công khai đạt **13/13**.

### Lỗi và giới hạn hiện tại

Slug cũ `di-hoc-01` gọi trực tiếp trả 404. Dùng `xe-mau-di-hoc-01` sau khi nạp dữ liệu. Chưa phát hiện lỗi trong nhóm test sản phẩm. `/admin/products` chưa có trên bản chung. Kết quả 13 bài của nhánh riêng có 6 bài trùng với bản chung, không cộng vào 146 bài.

### Việc còn lại theo thứ tự ưu tiên

1. Ưu tiên `BE-DH-6` để Công Huy đặt đơn. Giao `ghiBienDong` dùng chung giao dịch và SKU 101 còn một xe. Cố ý làm ghi sổ thất bại, xác nhận cả đơn và tồn cùng hoàn tác. Gửi bảng cỡ có nguồn cho Khang.
2. Đưa phần A06 cho Công Huy duyệt, đối chiếu quyền với Minh Huy. Khi đồng bộ, giữ cả nhật ký nhánh riêng lẫn kết quả tích hợp trong phiếu này. Bổ sung CRUD biến thể, kiểm mã và tổ hợp duy nhất.
3. Hoàn thiện ảnh và API nhập, điều chỉnh kho (`BE-DH-3–5`). Chạy T2–T4 khi hai khách mua chiếc cuối, hủy lặp và điều chỉnh quá số còn. Đối chiếu từng dòng với số dư.

Các đường dẫn API nghiệp vụ dùng tiền tố `/api/v1`. Xem [cách kiểm tra trên MySQL riêng](../04-phan-cong.md#kiem-tra-lai).

## Kết quả chịu trách nhiệm tại CNM-be

Lược đồ sản phẩm, ảnh, SKU và sổ kho. Nhập, điều chỉnh, ghi biến động theo dữ liệu trước/sau của CH. Cung cấp dữ liệu thử và bảng cỡ.

**Điều kiện nghiệm thu chung** — Ảnh thuộc đúng mẫu, mỗi phạm vi chỉ có một ảnh chính. Sổ tồn khớp tổng nhập, điều chỉnh, giữ và trả.

### Nhánh và commit của Trương Đức Huy trên CNM-be

Dùng `featurebe/duchuy-<chucnang>`. Giữ phần `featurebe/duchuy-` khi đổi việc. Viết liền tên chức năng bằng chữ thường không dấu, ví dụ `bienthe`, `hinhanh`, `tonkho`.

Mỗi commit bắt đầu bằng đúng tên nhánh, theo sau là `: ` và nội dung đã làm. Ghi mã yêu cầu ở phần báo cáo và mô tả PR. [Xem quy ước Git](../09-quy-uoc-git.md).

Xem trước mẫu tại gốc repo bằng lệnh sau.

```powershell
node tools/nhom-git.mjs mau duchuy sanpham "Trả danh sách biến thể của từng mẫu xe"
```

## Đầu vào và người cần phối hợp

NH cung cấp hãng và danh mục, CH cung cấp FK đơn và transaction đặt. Giao dữ liệu mẫu cho mọi người 21–23/12. Cung cấp tài liệu thông số có phạm vi và bảng cỡ hợp lệ cho TK 25/12.

## Việc phải giao tại BE

Các mốc dưới đây là kế hoạch gốc. Trạng thái in đậm ghi nhận đến 25/12/2026. Chỉ đánh dấu khi đủ minh chứng cho toàn bộ đầu việc.

- [x] **BE-DH-1 · 21–23/12** — **Đã tự kiểm.** Ánh xạ san_pham, bien_the_san_pham và hinh_anh_san_pham. Viết migration thêm cờ nổi bật, kiểm cột JSON chứa thông số. Seed mẫu 11, hai SKU 101 và 102, mẫu khác và phụ kiện. API chi tiết và liên quan.
- [ ] **BE-DH-2 · 24–25/12** — **A06 ở nhánh riêng.** CRUD mẫu và biến thể, kiểm mã SKU và tổ hợp duy nhất, giá, kích thước và quan hệ. Tắt bán khi đã có lịch sử. Kiểm quan hệ lich_su_ton_kho với đơn và giao hàm ghi sổ cho CH.
- [ ] **BE-DH-3 · 26–28/12** — **Chưa có API ảnh.** Xác thực loại, kích thước ảnh, đường dẫn do server cấp, FK kép, ràng buộc ảnh chính theo mẫu và theo SKU. Kiểm lại chọn cấu hình cho trang khách. Báo TK khi thay thông số.
- [ ] **BE-DH-4 · 29/12** — **Chưa có API kho.** API kho, lọc, nhập và điều chỉnh có lý do. Khóa dòng, ghi biến động không âm, kiểm dấu thay đổi và số sau. Cấm ghi tồn qua endpoint chỉnh SKU.
- [ ] **BE-DH-5 · 30/12** — **Chưa kiểm đồng thời.** Cung cấp SKU thử và đối chiếu sổ kho khi CH kiểm tra hai giao dịch đồng thời. Đảm bảo rollback khi một dòng khác thiếu hàng. Đối chiếu số dư qua lịch sử.

- [ ] **BE-DH-6 · 24–25/12** — **Chưa bàn giao.** Cung cấp hàm ghiBienDong dùng chung transaction với bên gọi, kiểm loại, dấu và số trước/sau. Với giữ/trả do CH thực hiện chỉ ghi sổ một lần. Riêng nhập và điều chỉnh do DH quản lý cả thay đổi số lượng lẫn lịch sử.

## Trách nhiệm đối chiếu với Word

Các mã dưới đây là trách nhiệm tổng thể của Trương Đức Huy qua cả hai repo. Ghi quy tắc dữ liệu và quyền. Với chức năng thuần hiển thị, dẫn PR giao diện và ghi lý do không cần API mới.

| Nhóm | Dòng nhận chính | Hạn kiểm chung |
| --- | --- | --- |
| K06 · Chi tiết sản phẩm | K06-01, K06-02, K06-03, K06-04, K06-05, K06-06, K06-07, K06-08, K06-09, K06-10, K06-11, K06-13 | 28/12 |
| A06 · Quản lý sản phẩm | Toàn bộ 11 dòng | 25/12 |
| A07 · Quản lý biến thể sản phẩm | Toàn bộ 10 dòng | 25/12 |
| A08 · Quản lý hình ảnh sản phẩm | Toàn bộ 6 dòng | 28/12 |
| A09 · Quản lý kho hàng | Toàn bộ 8 dòng | 29/12 |
| H03 · Xử lý đơn hàng và tồn kho | H03-10 | 30/12 |

## Tình huống phải tự kiểm

- [x] **BE-DH-T1** — Từ chối SKU trùng, ảnh sai sản phẩm và hai ảnh chính cùng phạm vi.
- [ ] **BE-DH-T2** — Hai khách cùng đặt SKU còn 1, đúng một bên thành công. Không có biến động nếu cả đơn rollback.
- [ ] **BE-DH-T3** — Gửi lặp lệnh hủy không hoàn hai lần. Điều chỉnh âm vượt tồn bị chặn.

- [ ] **BE-DH-T4** — Giả lập ghi lịch sử bị lỗi và xác nhận CH rollback cả thay đổi. Xuất dữ liệu mẫu còn 1 chiếc và bảng cỡ đã duyệt cho TK.

**Bằng chứng cần có** — Migration và kiểm ràng buộc, kết quả hai kết nối DB đồng thời, bảng tồn trước/sau và log không chứa dữ liệu riêng.

**Phần đưa vào báo cáo chung** — Vẽ quan hệ mẫu, SKU, ảnh và sổ kho. Chứng minh giữ và trả SKU cuối bằng hai yêu cầu đồng thời. Gửi bản đầu cho NC trước 31/12, bổ sung kết quả thực trước 05/01. Phần viết chung giữa hai phiếu chỉ cần gửi một lần.

## Báo cáo cá nhân bắt buộc sau mỗi lần hoàn thành

Dòng **Kiểm tra chung** ghi nhận kết quả sau tích hợp. Các dòng cũ giữ nguyên bối cảnh khi thành viên tự kiểm. Phần xác nhận ở cuối phiếu dành cho người thực hiện và người duyệt.

Cập nhật ngay trong PR của repo này. Ghi mã việc ở trên và mã dòng Word tương ứng. Mỗi lần giao thêm một dòng mới, giữ lại lịch sử cũ. Nếu bị chặn, ghi việc đang chờ, người hỗ trợ và thời điểm kiểm tra lại. Không đưa khóa dịch vụ, dữ liệu riêng hay thông tin thẻ vào minh chứng.

| Ngày và giờ | Mã việc và yêu cầu | Đã làm gì, tệp thay đổi | PR hoặc SHA BE | Phiên bản FE đã ghép | Kết quả, bằng chứng | Còn vướng và hạn |
| --- | --- | --- | --- | --- | --- | --- |
| 25/12/2026 09:32 | BE-DH-1 · K06-01–11 và K06-13 | Model, migration, seed, API chi tiết và liên quan | b2c2a32 + thay đổi DH cục bộ | 81d3af7 + thay đổi DH cục bộ | Xem nhật ký dưới | Chờ ghép và duyệt, chưa tạo PR |
| 25/12/2026 · **Kiểm tra chung** | BE-DH-1, 2 · K06, A06 | Chi tiết `1728444`. Quản trị mẫu `47c9f3a` trên `f5429a9` | `7dcdc53` | `7954182` | 6/6 trên bản chung. 13/13 bài sản phẩm trên nhánh riêng | Duyệt A06, bàn giao sổ kho |
| 26/12/2026 23:37 UTC+7 | BE-DH-2 · A06-01 đến A06-11 | Triển khai lại 5 API quản trị mẫu từ develop `e1605db2de7b3ac21c73275c9789364c2b9a532e` trên `featurebe/duchuy-quanlysanpham` | Thay đổi cục bộ trên featurebe/duchuy-quanlysanpham, chờ cập nhật SHA sau khi commit. | Chưa ghép FE | A06 50/50, công khai 6/6. Xem bằng chứng bên dưới. | Chờ CH duyệt, MH đối chiếu quyền, ghép FE. A07 còn riêng. |

### Bằng chứng triển khai lại A06 · 26/12/2026

- `php artisan route:list --path=admin/products` có 5 route dưới `/api/v1`. GET và POST tại `/admin/products`, GET, PATCH và DELETE tại `/admin/products/{id}`. Tìm tên/slug, lọc, phân trang ổn định, quản lý mô tả, JSON, danh mục, hãng, giá cơ bản, cờ bán và nổi bật. Kiểm FK khi xóa.
- Thêm trong `api/app` các tệp `Http/Controllers/Admin/ProductController.php`, `Http/Requests/Admin/ProductIndexRequest.php`, `Http/Requests/Admin/ProductWriteRequest.php`, `Http/Resources/AdminProductResource.php`, `Http/Responses/AdminProductError.php`, `Services/AdminProductService.php` và thêm [AdminProductTest](../../api/tests/Feature/AdminProductTest.php).
- Sửa `api/app/Models/Product.php`, `api/app/Http/Middleware/ChiQuanTri.php`, `api/bootstrap/app.php`, `api/routes/api.php`, [OpenAPI](../../api/resources/openapi.yaml), [hợp đồng A06](../08-hop-dong-api.md) và phiếu này. Dùng lại migration noi_bat, không đổi schema.
- Docker Compose `compose.cart-test.yaml` project `dh-a06-261226-2329`, tmpfs MySQL 8.4.11 riêng, xác minh `testing`, `mysql`, `shop_xe_dap_test`, `shop_test`. Truyền `DB_TEST_PASSWORD` từ cấu hình thử và chép `.env.testing.example` sang `.env.testing` trong container. PHP 8.4.29, Laravel 13.48.0. Seed ProductDemoSeeder trong transaction từng test.
- `php artisan test --filter=AdminProductTest` đạt 50/50, 696 assertions. Kiểm quyền trước khi tìm ID, token admin, phân biệt JSON rỗng, PATCH giữ SKU, 409 riêng từng FK ảnh/SKU/RAG và số truy vấn không tăng theo độ dài trang. `php artisan test --filter=ProductTest` khớp cả hai lớp, đạt 56/56, 747 assertions, gồm [6 ca công khai](../../api/tests/Feature/ProductTest.php) với 51 assertions. Pint đạt 11 tệp PHP.
- `php artisan test` trước thay đổi đạt 88/146, 58 lỗi, 629 assertions. Sau thay đổi đạt 138/196, 58 lỗi, 0 bỏ qua, 1325 assertions. Còn 4 lỗi 1062 trùng tên danh mục gốc Xe đạp ở giỏ hàng và 54 lỗi 1364 thiếu ten_dang_nhap trong fixture địa chỉ và thanh toán. Chưa kiểm bằng FE hoặc phiên đăng nhập thật. Chưa nghiệm thu BE-DH-2.

### Nhật ký kiểm thử trên BE

Ghi rõ API, vai trò, DB và trạng thái ban đầu. Chạy lại với dữ liệu thật trong môi trường thử nghiệm sau khi ghép hai repo. Ghi “mô phỏng” nếu còn dùng mock.

| Mã test và ngày | Điều kiện và thao tác hoặc lệnh | Mong đợi | Thực tế | Đạt, lỗi hoặc chưa chạy | Link bằng chứng |
| --- | --- | --- | --- | --- | --- |
| BE-DH-T1 · 25/12 | MySQL 8.4.11, test_schema_constraints | Chặn SKU trùng, ảnh sai mẫu và hai ảnh chính | MySQL trả lần lượt 1062, 1452, 1062 | Đạt tự kiểm | [ProductTest](../../api/tests/Feature/ProductTest.php) |
| BE-DH-T2 | — | — | — | Chưa chạy | — |
| BE-DH-T3 | — | — | — | Chưa chạy | — |
| BE-DH-T4 | — | — | — | Chưa chạy | — |
| BE-DH-2 · A06 riêng · 25/12/2026 | Chạy `AdminProductTest` và `ProductTest` tại `f5429a9` trên MySQL thử | Phân quyền, CRUD, kiểm liên kết, danh sách công khai | 7 bài quản trị và 6 bài công khai đạt, 364 lần kiểm tra | Đạt trên nhánh riêng | [AdminProductTest](https://github.com/ThoKhang/CNM-be/blob/f5429a9b357f4d8bb1152c779016c3ee649f14ce/api/tests/Feature/AdminProductTest.php) |

### BE-DH-1 · Kết quả tự kiểm

Ghép `featurebe/duchuy-sanpham` với `featurefe/duchuy-sanpham` trên hai nền develop trong bảng. K06-01–02 có ảnh chung và riêng, K06-03–05 có mô tả, JSON và hãng, K06-06–11 có cấu hình, giá, tồn để FE giới hạn lượng mua, K06-13 có gợi ý cùng danh mục. Zoom và chọn số lượng thực hiện tại FE. Chưa đánh dấu bảng kiểm chung.

- Trong `api`, thay đổi `routes/api.php`, `app/Models/{Product,ProductVariant,ProductImage,Brand,Category}.php`, `app/Services/ProductCatalog.php`, `app/Http/Controllers/ProductController.php`, `app/Http/Resources/ProductResource.php`, migration `2026_12_25_000001_add_noi_bat_to_san_pham.php`, `database/seeders/ProductDemoSeeder.php` và test ở trên. GET chỉ nhận slug nên kiểm định dạng tại route. [Hợp đồng và phản hồi](../08-hop-dong-api.md) ghi quy tắc chọn tối đa bốn mẫu.
- Dùng PHP 8.4.29 và MySQL 8.4.11 riêng trên loopback cổng 33581 vì máy thiếu Docker. Khởi tạo DB trống `shop_xe_dap_test` với tài khoản riêng `shop_test`, nạp `database/mysql/01-shop.sql` rồi `02-rag.sql` một lần, xác nhận 23 bảng và 0 sản phẩm. Chạy migration rồi seed hai lần thành công. Rollback riêng migration DH rồi migrate lại, cả 6 mẫu nhận false. Đã khôi phục cờ true cho mẫu thử 11 và kiểm lại seed.
- Pint đạt, Laravel 29/29 test, 123 assertions. Khách GET mẫu 11 trả 200, 101 còn 1 và 102 hết. Slug sai, mẫu ẩn, hãng ẩn, danh mục hoặc cha ẩn, không còn SKU bán trả 404. Ẩn 101 vẫn thấy 102. Gợi ý trả City S1, ẩn hãng City còn mảng rỗng. Thay tồn 101 thành 9 trong transaction test làm seed báo xung đột và giữ 9. Seeder kiểm ID, slug, cấu hình, mã và ảnh, dừng toàn giao dịch khi khác. Kiểm bản ghi được báo hoặc dùng DB thử mới, không ghi đè.
- Chạy lại từ `api` sau khi cấu hình `.env.testing` riêng theo [hướng dẫn](../05-cong-nghe.md), gồm APP_KEY, kết nối và mật khẩu thử. Kiểm tra tên DB trước khi migrate. Để chạy trên DB phát triển đã nạp schema, bỏ `--env=testing` ở lệnh migrate và seed.

```sh
composer install
php artisan config:clear
php artisan db:show --env=testing
php artisan migrate --env=testing
php artisan db:seed --env=testing --class=ProductDemoSeeder
php vendor/bin/pint --test
php artisan test
php artisan serve --env=testing --host=localhost --port=8080
```

Dùng lại Brand và Category của NH tại `83a475c` cùng slug seed. NH cần đối chiếu khi ghép CatalogTaxonomySeeder. Giữ cover của CH tại `207356d`, đã kiểm trực tiếp quan hệ, chưa chạy toàn nhánh giỏ. CH cần hợp nhất ba model khi ghép. NC cung cấp đánh giá riêng. CRUD, upload, ghiBienDong, kho, đặt và hủy đơn chưa thực hiện trong đợt này.

### BE-DH-6 · H03-10 · Ghi lịch sử kho · 26/12/2026

| Ngày và giờ | Mã việc và yêu cầu | Đã làm gì, tệp thay đổi | PR hoặc SHA BE | Phiên bản FE đã ghép | Kết quả, bằng chứng | Còn vướng và hạn |
| --- | --- | --- | --- | --- | --- | --- |
| 26/12/2026 22:42 UTC+7 | BE-DH-6 · H03-10 | Thêm [model](../../api/app/Models/InventoryMovement.php), [service](../../api/app/Services/Inventory/InventoryMovementService.php), [test](../../api/tests/Feature/InventoryMovementServiceTest.php), [tiến trình thứ hai](../../api/tests/Support/inventory-replay.php). Cập nhật [hợp đồng CH → DH](../08-hop-dong-api.md) và báo cáo này. | Thay đổi cục bộ trên featurebe/duchuy-tonkho, chờ cập nhật SHA sau khi commit. | Chưa ghép FE | Tự kiểm service đạt 39/39, 296 assertions. Pint đạt 4 tệp PHP. | Chờ CH ghép BE-CH-2, BE-CH-6 và duyệt H03-10, mốc 30/12. |

**Kết quả tự kiểm trên Docker**. PHP 8.4.29, Laravel 13.48.0, MySQL 8.4.11 InnoDB. Không sửa SQL, migration hay dữ liệu phát triển. Dùng lại ProductDemoSeeder. Sau kiểm thử mẫu 11 còn SKU 101 giá 6.400.000 tồn 1, 102 giá 7.200.000 tồn 0. DB thử còn 0 đơn và 0 dòng lịch sử.

| Ca | Quan sát |
| --- | --- |
| 01–05, 23 | Nhập 10 + 5 = 15, điều chỉnh 10 − 3 = 7 và 10 + 3 = 13, giữ 1 − 1 = 0, trả 0 + 1 = 1, giữ 10 − 2 = 8. Service không sửa tồn. |
| 06–18, 22, 27 và bổ sung | Chặn sai loại, dấu, công thức, lý do, quyền, ID, tràn số, ngoài transaction. Kiểm đúng hai SKU. MySQL chặn CHECK 3819 và FK 1452. |
| 19–21, 26, 28 | Giữ/trả lặp cùng dữ liệu trả dòng cũ, khác dữ liệu báo xung đột. Hai lần nhập cùng thông số có hai ID. Hai tiến trình dùng dữ liệu đã commit, quan sát kết nối thứ hai chờ khóa SKU, cả hai nhận cùng ID, một dòng giữ và tồn 0. |
| 24–25, 29 | Trong transaction cô lập dữ liệu thử, rollback giao dịch con của bên gọi khi thiếu mã đơn, INSERT vi phạm CHECK hoặc lỗi sau ghi. Đơn và lịch sử biến mất, tồn 0 về 1. Lần trừ lặp 1 xuống 0 bị hoàn tác cả khi gửi số cũ và số mới, giữ một dòng. |

**Chạy lại** từ CNM-be với project Compose thử mới, DB tmpfs riêng. Truyền biến thử trong phiên PowerShell để khớp cấu hình testing, sao chép mẫu môi trường bên trong container. Kiểm đúng DB và tài khoản trước khi chạy API. Entrypoint API tự migrate.

```powershell
$c = @('-p', 'dh6-261226-2236', '-f', 'compose.cart-test.yaml')
docker compose @c up -d --wait db
docker compose @c exec -T db sh -c 'MYSQL_PWD=$MYSQL_PASSWORD mysql -u$MYSQL_USER $MYSQL_DATABASE -e "SELECT DATABASE(),CURRENT_USER(),VERSION();"'
# Chỉ tiếp tục khi là shop_xe_dap_test và shop_test@%
$env:DB_TEST_PASSWORD = (docker compose @c config --format json | ConvertFrom-Json).services.db.environment.MYSQL_PASSWORD
docker compose @c run --rm -T --no-deps -e DB_TEST_PASSWORD api sh -ec 'cp /source/.env.testing.example .env.testing; php artisan db:seed --class=CatalogTaxonomySeeder; php artisan db:seed --class=ProductDemoSeeder; php artisan test --filter=InventoryMovementServiceTest; php artisan test'
Push-Location api
php vendor/bin/pint --test app/Models/InventoryMovement.php app/Services/Inventory/InventoryMovementService.php tests/Feature/InventoryMovementServiceTest.php tests/Support/inventory-replay.php
Pop-Location
```

Toàn bộ `php artisan test` trên DB thử đã seed có 72 đạt, 74 lỗi trước khi thêm code và 111 đạt, 74 lỗi sau đó (739 assertions). Có 20 lỗi 1062 trùng danh mục gốc Xe đạp ở giỏ hàng và 54 lỗi 1364 thiếu ten_dang_nhap trong dữ liệu thử địa chỉ, thanh toán. Không sửa các module này.

**Bàn giao cho Công Huy**. Inject `App\Services\Inventory\InventoryMovementService`, gọi `ghiBienDong` sau khi khóa và cập nhật SKU trong cùng giao dịch. CH chặn lặp theo đơn trước khi cập nhật, để exception thoát ra để rollback. Chưa kiểm hai khách đặt chiếc cuối qua API, hủy lặp hay trả khi hết hạn trên luồng thật. Chưa xác nhận thay người duyệt.

### Chốt bàn giao

- [ ] Đã đính kèm kết quả test MySQL, quyền truy cập, ví dụ request/response và migration hoặc cấu hình cần thêm.
- [ ] Đã nêu cách chạy lại, lỗi còn tồn tại và phần ngoài phạm vi.
- [ ] Đã liên kết PR của cả hai repo và cập nhật dòng phụ trách trong bảng kiểm chung sau khi được duyệt.
- [ ] Đã gửi phần PDF, chuẩn bị demo và xác nhận không còn dữ liệu nhạy cảm trong bằng chứng.

| Người xác nhận | Ngày | Phiên bản đã kiểm | Nhận xét, yêu cầu sửa hoặc kết luận |
| --- | --- | --- | --- |
| Trương Đức Huy | — | — | Chưa tự xác nhận |
| Trần Công Huy | — | — | Chưa duyệt |
