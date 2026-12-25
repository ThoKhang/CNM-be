# BE-DH · Trương Đức Huy

**Bảng hàng hóa, dữ liệu SKU, ảnh và dịch vụ xuất nhập kho**  
Backend · Laravel và MySQL · CNM-be · Nhóm 7ae · Giao việc dự kiến ngày 19/12/2026

[Mục lục repo](../README.md) · [Phiếu FE của Trương Đức Huy](https://github.com/ThoKhang/CNM/blob/main/docs/bao-cao/truong-duc-huy.md) · [Phân công](../04-phan-cong.md) · [Bảng kiểm](../07-bang-kiem-yeu-cau.md) · [API](../08-hop-dong-api.md)

| Trường theo dõi | Ghi nhận |
| --- | --- |
| Trạng thái | BE-DH-1 và phần A06 của BE-DH-2 đã tự kiểm, chờ CH duyệt |
| Người duyệt đề xuất | Trần Công Huy (CH) |
| Tên dùng trên nhánh | `duchuy` |
| Nhánh BE mẫu | `featurebe/duchuy-sanpham` |
| Commit và tiêu đề PR mẫu | `featurebe/duchuy-sanpham: Trả danh sách biến thể của từng mẫu xe` |
| Giờ dự kiến | 17 giờ BE ở mức cơ sở, tổng hai repo 35–46 giờ |
| Giờ có thể làm ở BE và điều đang chờ | Chưa cập nhật |
| Mốc cuối | Tự kiểm và cập nhật phiếu trước 05/01/2027, duyệt 06/01, chốt bản nộp 07/01 |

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

Hạn tháng 12 thuộc năm 2026, tháng 01 thuộc năm 2027. Đánh dấu sau khi có minh chứng trong phần báo cáo bên dưới.

- [x] **BE-DH-1 · 21–23/12** — Ánh xạ san_pham, bien_the_san_pham và hinh_anh_san_pham. Viết migration thêm cờ nổi bật, kiểm cột JSON chứa thông số. Seed mẫu 11, hai SKU 101 và 102, mẫu khác và phụ kiện. API chi tiết và liên quan.
- [ ] **BE-DH-2 · 24–25/12** — CRUD mẫu và biến thể, kiểm mã SKU và tổ hợp duy nhất, giá, kích thước và quan hệ. Tắt bán khi đã có lịch sử. Kiểm quan hệ lich_su_ton_kho với đơn và giao hàm ghi sổ cho CH.
- [ ] **BE-DH-3 · 26–28/12** — Xác thực loại, kích thước ảnh, đường dẫn do server cấp, FK kép, ràng buộc ảnh chính theo mẫu và theo SKU. Kiểm lại chọn cấu hình cho trang khách. Báo TK khi thay thông số.
- [ ] **BE-DH-4 · 29/12** — API kho, lọc, nhập và điều chỉnh có lý do. Khóa dòng, ghi biến động không âm, kiểm dấu thay đổi và số sau. Cấm ghi tồn qua endpoint chỉnh SKU.
- [ ] **BE-DH-5 · 30/12** — Cung cấp SKU thử và đối chiếu sổ kho khi CH kiểm tra hai giao dịch đồng thời. Đảm bảo rollback khi một dòng khác thiếu hàng. Đối chiếu số dư qua lịch sử.

- [ ] **BE-DH-6 · 24–25/12** — Cung cấp hàm ghiBienDong dùng chung transaction với bên gọi, kiểm loại, dấu và số trước/sau. Với giữ/trả do CH thực hiện chỉ ghi sổ một lần. Riêng nhập và điều chỉnh do DH quản lý cả thay đổi số lượng lẫn lịch sử.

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

Cập nhật ngay trong PR của repo này. Ghi mã việc ở trên và mã dòng Word tương ứng. Mỗi lần giao thêm một dòng mới, giữ lại lịch sử cũ. Nếu bị chặn, ghi việc đang chờ, người hỗ trợ và thời điểm kiểm tra lại. Không đưa khóa dịch vụ, dữ liệu riêng hay thông tin thẻ vào minh chứng.

| Ngày và giờ | Mã việc và yêu cầu | Đã làm gì, tệp thay đổi | PR hoặc SHA BE | Phiên bản FE đã ghép | Kết quả, bằng chứng | Còn vướng và hạn |
| --- | --- | --- | --- | --- | --- | --- |
| 25/12/2026 09:32 | BE-DH-1 · K06-01–11 và K06-13 | Model, migration, seed, API chi tiết và liên quan | b2c2a32 + thay đổi DH cục bộ | 81d3af7 + thay đổi DH cục bộ | Xem nhật ký dưới | Chờ ghép và duyệt, chưa tạo PR |
| 25/12/2026 11:49 | BE-DH-2 · A06-01–A06-11 | API quản trị mẫu sản phẩm, commit 1/6 | Nền 1728444 + thay đổi A06 | Chưa ghép FE quản trị | 36/36 test BE, Pint đạt | Chờ CH duyệt, phần biến thể và kho làm sau |

### Nhật ký kiểm thử trên BE

Ghi rõ API, vai trò, DB và trạng thái ban đầu. Chạy lại với dữ liệu thật trong môi trường thử nghiệm sau khi ghép hai repo. Ghi “mô phỏng” nếu còn dùng mock.

| Mã test và ngày | Điều kiện và thao tác hoặc lệnh | Mong đợi | Thực tế | Đạt, lỗi hoặc chưa chạy | Link bằng chứng |
| --- | --- | --- | --- | --- | --- |
| BE-DH-T1 · 25/12 | MySQL 8.4.11, test_schema_constraints | Chặn SKU trùng, ảnh sai mẫu và hai ảnh chính | MySQL trả lần lượt 1062, 1452, 1062 | Đạt tự kiểm | [ProductTest](../../api/tests/Feature/ProductTest.php) |
| BE-DH-T2 | — | — | — | Chưa chạy | — |
| BE-DH-T3 | — | — | — | Chưa chạy | — |
| BE-DH-T4 | — | — | — | Chưa chạy | — |

### BE-DH-1 · Kết quả tự kiểm

Ghép `featurebe/duchuy-sanpham` với `featurefe/duchuy-sanpham` trên hai nền develop trong bảng. K06-01–02 có ảnh chung và riêng, K06-03–05 có mô tả, JSON và hãng, K06-06–11 có cấu hình, giá, tồn để FE giới hạn lượng mua, K06-13 có gợi ý cùng danh mục. Zoom và chọn số lượng thực hiện tại FE. Chưa đánh dấu bảng kiểm chung.

- Trong `api`, thay đổi `routes/api.php`, `app/Models/{Product,ProductVariant,ProductImage,Brand,Category}.php`, `app/Services/ProductCatalog.php`, `app/Http/Controllers/ProductController.php`, `app/Http/Resources/ProductResource.php`, migration `2026_12_25_000001_add_noi_bat_to_san_pham.php`, `database/seeders/ProductDemoSeeder.php` và test ở trên. GET chỉ nhận slug nên kiểm định dạng tại route. [Hợp đồng và phản hồi](../08-hop-dong-api.md) ghi quy tắc chọn tối đa bốn mẫu.
- Dùng PHP 8.4.29 và MySQL 8.4.11 riêng trên loopback cổng 33581 khi chưa phát hiện Docker Desktop. Khởi tạo DB trống `shop_xe_dap_test` với tài khoản riêng `shop_test`, nạp `database/mysql/01-shop.sql` rồi `02-rag.sql` một lần, xác nhận 23 bảng và 0 sản phẩm. Chạy migration rồi seed hai lần thành công. Rollback riêng migration DH rồi migrate lại, cả 6 mẫu nhận false. Đã khôi phục cờ true cho mẫu thử 11 và kiểm lại seed.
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

### BE-DH-2 · Quản trị mẫu sản phẩm · Commit 1/6

Tự kiểm trên nhánh `featurebe/duchuy-sanpham` từ `1728444`. Chưa đánh dấu nghiệm thu chung. Xem [hợp đồng, JSON và lỗi](../08-hop-dong-api.md) và [7 test quản trị](../../api/tests/Feature/AdminProductTest.php).

| Mã | Thao tác có phiên admin | Kết quả |
| --- | --- | --- |
| A06-01, 02, 11 | GET /api/v1/admin/products và GET /api/v1/admin/products/{id} | 200, tìm tên và slug, lọc kết hợp, sắp xếp ổn định và phân trang, đọc cả mẫu đã tắt bán |
| A06-03, 04, 06–09 | POST /api/v1/admin/products và PATCH /api/v1/admin/products/{id} | 201/200, đổi hãng, danh mục, giá, mô tả và JSON. Phân biệt null với bỏ qua. Dữ liệu sai trả 422 |
| A06-05 | DELETE /api/v1/admin/products/{id} | 204 khi chưa liên kết, sau đó GET trả 404. Mỗi loại tham chiếu SKU, ảnh, RAG đều trả 409. Hai kết nối tranh khóa trả 409 và giữ dòng |
| A06-10 | PATCH mẫu 11 với trang_thai_ban=false rồi true | Chi tiết công khai từ 200 sang 404 rồi 200, mẫu ngừng bán biến mất khỏi gợi ý. Admin vẫn đọc được |

- Cả năm route kiểm phiên Sanctum. Test dùng phiên web qua actingAs. Khách nhận 401, user thường và admin bị khóa nhận 403. Chưa thử đăng nhập từ trình duyệt. Đã đối chiếu quyền admin đang hoạt động và giữ các route, model dùng chung với CH khi ghép develop. Giữ quy tắc kiểm ID trước truy vấn. NH cung cấp ID hãng và danh mục. TK cần rà nguồn RAG khi nội dung thay đổi.
- Tệp dưới `api` gồm `routes/api.php`, `bootstrap/app.php`, `app/Models/Product.php`, `app/Services/AdminProductService.php`, `tests/Feature/AdminProductTest.php`. Trong `app/Http` có `Controllers/Admin/ProductController.php`, `Requests/Admin/{ProductIndexRequest,SaveProductRequest}.php`, `Resources/AdminProductResource.php`, `Middleware/RequireProductAdmin.php` và `Responses/AdminProductError.php`. Không đổi schema. Chưa thực hiện CRUD biến thể, upload, kho hay ghiBienDong.
- Đã kiểm tra lại commit `47c9f3a` trên Docker Desktop với Compose development. Dùng PHP 8.4.29, MySQL 8.4.11 riêng, 30 bảng, migration noi_bat đã chạy. Từ `api` dùng `.env.testing` theo hướng dẫn BE-DH-1. Chỉ chạy test khi xác nhận đúng `shop_xe_dap_test` và `shop_test`. Test dùng transaction hoàn tác. Đã chạy toàn bộ 36 test với 436 assertions, gồm API công khai. Pint đạt.

```sh
php artisan db:show --env=testing
php artisan migrate:status --env=testing
php artisan route:list --path=admin/products -v
php artisan test --filter=AdminProductTest
php artisan test
php vendor/bin/pint --test
```

### Kiểm tra tích hợp A06 với develop

Đã ghép `47c9f3a` với `d3b8154` (gồm PR #9 và `52d0055`). Giữ cấu hình Sanctum, CSRF webhook Stripe, xử lý lỗi giỏ và kiểm tra DB thử của nhóm. Có 34 route API, trong đó 5 route quản trị sản phẩm.

- Docker Compose dùng `compose.cart-test.yaml` trên DB riêng. Truyền DB_TEST_PASSWORD khớp tài khoản shop_test, APP_KEY tạm và chép `/source/.env.testing.example` vào thư mục ứng dụng trong container trước khi chạy PHPUnit. `php artisan test --filter=ProductTest` đạt 13/13, 364 assertions. Pint đạt trên 9 tệp PHP riêng của phần sản phẩm.
- Toàn bộ test sau tích hợp đạt 95/153. Chạy đối chứng cùng cấu hình trên develop đạt 88/146. Cả hai có 4 lỗi trùng tên danh mục gốc trong test giỏ và 54 lỗi thiếu ten_dang_nhap trong dữ liệu test địa chỉ, thanh toán. Bản thử riêng bổ sung tên đăng nhập và tên danh mục duy nhất đạt 153/153. Các sửa đổi dữ liệu thử đó chưa nằm trong nhánh này, cần CH, NC và DQ phối hợp.

### Chốt bàn giao

- [ ] Đã đính kèm kết quả test MySQL, quyền truy cập, ví dụ request/response và migration hoặc cấu hình cần thêm.
- [ ] Đã nêu cách chạy lại, lỗi còn tồn tại và phần ngoài phạm vi.
- [ ] Đã liên kết PR của cả hai repo và cập nhật dòng phụ trách trong bảng kiểm chung sau khi được duyệt.
- [ ] Đã gửi phần PDF, chuẩn bị demo và xác nhận không còn dữ liệu nhạy cảm trong bằng chứng.

| Người xác nhận | Ngày | Phiên bản đã kiểm | Nhận xét, yêu cầu sửa hoặc kết luận |
| --- | --- | --- | --- |
| Trương Đức Huy | — | — | Chưa tự xác nhận |
| Trần Công Huy | — | — | Chưa duyệt |
