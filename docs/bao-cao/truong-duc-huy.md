# BE-DH · Trương Đức Huy

**Bảng hàng hóa, dữ liệu SKU, ảnh và dịch vụ xuất nhập kho**  
Backend · Laravel và MySQL · CNM-be · Nhóm 7ae · Giao việc dự kiến ngày 19/12/2026

[Mục lục repo](../README.md) · [Phiếu FE của Trương Đức Huy](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/truong-duc-huy.md) · [Phân công](../04-phan-cong.md) · [Bảng kiểm](../07-bang-kiem-yeu-cau.md) · [API](../08-hop-dong-api.md)

| Trường theo dõi | Ghi nhận |
| --- | --- |
| Trạng thái | **[Rà soát 01/01/2027](#hien-tai)** · Bàn giao ba API kho, rà dữ liệu ảnh còn dùng chung và xác minh cỡ khung với Khang. |
| Người duyệt đề xuất | Trần Công Huy (CH) |
| Tên dùng trên nhánh | `duchuy` |
| Nhánh BE mẫu | `featurebe/duchuy-sokho` |
| Commit và tiêu đề PR mẫu | `featurebe/duchuy-sokho: Đối chiếu sổ kho khi giữ và trả hàng lặp` |
| Giờ dự kiến | 17 giờ BE ở mức cơ sở, tổng hai repo 35–46 giờ |
| Phối hợp trong buổi tới | Công Huy đối chiếu giữ và trả hàng. Cùng Khang kiểm mã TDA2-A-50. Giữ riêng 10 tình huống B04 để chấm trước 04/01. |
| Mốc cuối | Tự kiểm và cập nhật phiếu trước 05/01/2027, duyệt 06/01, chốt bản nộp 07/01 |

<a id="hien-tai"></a>

## Việc cần làm sau khi ghép develop · 01/01/2027

[FE e0b9385](https://github.com/ThoKhang/CNM/commit/e0b93853d9c9f4d801f4c1e334b291a5affc5b61) · [BE 7abc19e](https://github.com/ThoKhang/CNM-be/commit/7abc19e7396639df264a9ea04dc8730cc0477de1) · [Sáu mã việc BE](#pham-vi) · [Nhật ký và minh chứng](#bao-cao)

**Ước tính chung hai repo · 40/48 mục có luồng chính, 8 mục một phần · 91,7%.** K06-01, K06-06, A07-06 và A08-01 đến A08-06 đã có luồng chính. A09-01 đến A09-08 chờ nối giao diện với kho. Mỗi mục hoàn thành một phần được tính 0,5 điểm. Mức này phản ánh tiến độ kỹ thuật. Nhóm vẫn cần nghiệm thu trên bản demo.

### Đã hoàn thành và kiểm tra

Đã có sản phẩm, SKU, ảnh và lịch sử tồn theo H03-10. `GET /api/v1/admin/inventory` trả 200 với 129 SKU. `GET /api/v1/admin/inventory/108/history` trả 200. Thử tải ảnh JPEG lên SKU 108 nhận 201, tải lại 200. DB phát triển có 41 sản phẩm, 102 SKU đang bán, 251 bản ghi ảnh, 109 liên kết cho 39 SKU, 5 bản ghi mô hình 3D.

Bản BE đã ghép đạt 1.237/1.237 kiểm thử Unit và Feature, cùng 4/4 kiểm thử tích hợp trên MySQL tạm.

### Lỗi hiện tại và việc chưa hoàn thành

**Còn tích hợp và đối chiếu dữ liệu.** FE chưa dùng ba API kho. 63/102 SKU đang bán chưa gắn ảnh riêng, có thể dùng chung ảnh nếu cùng ngoại hình. Môi trường thử từng sinh URL ảnh thiếu cổng, đã xác nhận đúng khi đặt `APP_URL` theo cổng thử. Máy phát triển đã cấu hình đúng cổng 8080. Chưa đủ chứng từ để tư vấn cỡ 50 của TDA2-A-50.

### Thứ tự xử lý đề xuất

1. **BE-DH-4 đến 6 · 01–02/01.** Đối chiếu [InventoryController](../../api/app/Http/Controllers/Admin/InventoryController.php), [quy tắc nhập](../../api/app/Http/Requests/Admin/InventoryMovementRequest.php) và [dịch vụ ghi tồn](../../api/app/Services/Inventory/AdminInventoryService.php). Bàn giao mẫu `data` và `meta`, bộ lọc, lịch sử và JSON POST cho FE. Kiểm ID dài và quyền khách. Gửi số 0, số âm khi nhập hoặc lý do trống phải nhận 422. Điều chỉnh dẫn tới tồn âm phải nhận 409 và không thêm biến động.
2. Với DB tạm, từ 6 nhập 2 rồi điều chỉnh −1, chờ 7. Đặt giữ 1 rồi hủy phải về 7. So từng dòng và số trước, sau trên hai tab. Thử hai người mua chiếc cuối cùng và đơn nhiều dòng bị thiếu một SKU. Nếu lệch, kiểm khóa dòng và transaction giữa [OrderInventory](../../api/app/Services/Orders/OrderInventory.php) và sổ biến động trước khi sửa.
3. **BE-DH-1 đến 3 · trước 04/01.** Chia SKU thiếu ảnh riêng thành cùng màu khác cỡ, khác màu và chưa có ảnh đúng. Chỉ gán khi có căn cứ. Kiểm đường dẫn sau tải lên ở cả API và FE. Xác minh mã TDA2-A-50 bằng tem, phiếu nhập và tài liệu hãng đúng đời. Bàn giao bằng chứng cho Khang hoặc ghi rõ chưa xác minh.

### Cách kiểm lại và điều kiện bàn giao

Từ `CNM-be`, chạy nhóm kiểm thử trên MySQL tạm của Compose. Dòng cuối chỉ dừng môi trường thử riêng của phiếu này.

```powershell
docker compose -p kt0101dh -f compose.cart-test.yaml run --rm --build api php artisan test --filter "AdminInventory|InventoryMovementServiceTest|AdminProductImage|ProductImageSeederTest"
docker compose -p kt0101dh -f compose.cart-test.yaml down
```

Lưu JSON đã che thông tin cho ba API, một ca 409, một ca ghi thành công và bảng đối chiếu từng biến động. Ghi riêng số SKU dùng ảnh chung hợp lý và số cần bổ sung. Giữ đề B04 ngoài Git trước khi chấm.

Trước 05/01, bổ sung vào [nhật ký](#bao-cao) mã việc, SHA hai repo, kết quả thực tế, bằng chứng đã che dữ liệu và việc còn vướng. Khi duyệt ngày 06/01, chạy lại ca trọng tâm trên bản dự kiến chốt 07/01. Đề xuất dành 08–10/01 cho diễn tập và kiểm tra lại lỗi phát sinh.

---

> **Lịch sử đến 31/12/2026.** Các phần bên dưới ghi nhận từng phiên bản cũ. Dùng [việc sau merge ngày 01/01](#hien-tai) để chọn việc tiếp theo hoặc mở [bảng phân công đã cập nhật](#pham-vi).

<a id="kiem-tra-3112"></a>

## Bàn giao dữ liệu ảnh đã gắn SKU và kiểm quản trị kho · 31/12/2026

**Kiểm tra chung trên develop** · [FE 91af4a5](https://github.com/ThoKhang/CNM/commit/91af4a59e3d78cc9103d9beb3c3479f73478a52c) · [BE a6e655f](https://github.com/ThoKhang/CNM-be/commit/a6e655f085c46e37d5db46f7a15f3978d36444bd) · [Sáu mã việc BE](#pham-vi) · [Nhật ký](#bao-cao)

**Ước tính chung FE và BE · 82,3%**. Trong 48 yêu cầu có 31 mục đã có luồng chính, 17 mục một phần và 0 mục chưa tích hợp. Mỗi mục một phần tính 0,5 điểm. Đây là kết quả rà soát kỹ thuật, chưa thay thế nghiệm thu.

**Còn một phần** · K06-01, K06-06, A07-06, A08-01 đến A08-06, A09-01 đến A09-08.

### Đã hoàn thành và kiểm chứng

- [x] [BE #49](https://github.com/ThoKhang/CNM-be/pull/49) đồng bộ màu và cờ bán. Đã đối chiếu 129 SKU, 102 đang bán. [BE #52](https://github.com/ThoKhang/CNM-be/pull/52) bổ sung [ánh xạ](../../api/database/seeders/data/product-image-variants.php) và [ProductImageSeeder](../../api/database/seeders/ProductImageSeeder.php#L113). Nạp lần hai trên MySQL thử vẫn có 109 liên kết cho 39 SKU thuộc 9 sản phẩm.
- [x] [BE #46](https://github.com/ThoKhang/CNM-be/pull/46) đã có ba API quản trị kho. Danh sách thử trả HTTP 200 với 129 SKU. Các nhóm kiểm thử nhập, điều chỉnh, lịch sử, giữ và trả tồn đạt trên DB mới.

### Lỗi và việc chưa hoàn thành

Lúc kiểm, máy phát triển có 184 ảnh và 0 liên kết SKU. DB đã chạy seeder mới có 251 dòng, 184 đường dẫn, 109 liên kết. Đây là khác biệt do nạp dữ liệu ở từng máy. Cơ chế gán ảnh đã hoạt động. Có 63/102 SKU đang bán chưa có ảnh riêng, trong đó có thể có các cỡ cùng ngoại hình dùng chung ảnh.

### Các bước xử lý

1. **BE-DH-3.** Đối với máy đã có danh mục, sao lưu hoặc thử trên bản sao trước. Từ `CNM-be`, chạy `docker compose exec -T api php artisan db:seed --class=ProductImageSeeder` nếu cần cập nhật ảnh. Không xóa DB hoặc chạy `migrate:fresh`. So sánh số ảnh trước và sau bằng truy vấn dưới đây.

2. Phân loại SKU còn lại thành nhóm dùng chung ảnh, thiếu ảnh và chưa đủ căn cứ xác định màu. Chỉ thêm liên kết có ảnh đúng. Đối chiếu ảnh chính GDF2-A-M đen và GDF2-B-M đỏ, bảo toàn ảnh tùy chỉnh khi chạy lại. Giao FE danh sách 23 SKU trùng đường dẫn giữa ảnh riêng và chung để xử lý hiển thị.

3. **BE-DH-4 đến 6.** Bàn giao ba [route kho](../../api/routes/api.php#L173) và API ảnh. Thử giữ chiếc cuối ở hai phiên, hủy hai lần, kiểm một lần trả và tồn không âm. Trên DB thử tái sử dụng, [bài đồng thời](../../api/tests/Feature/AdminInventoryConcurrencyTest.php#L43) từng đọc câu SQL bị cắt. Nếu tái hiện với ID dài, kiểm `SHOW FULL PROCESSLIST` trước khi kết luận lỗi khóa.

```sql
SELECT COUNT(*) AS so_dong, COUNT(DISTINCT duong_dan_anh) AS so_anh,
       COUNT(ma_bien_the) AS so_lien_ket, COUNT(DISTINCT ma_bien_the) AS so_sku
FROM hinh_anh_san_pham;
```

### Kiểm tra lại và báo cáo

Ghi số đo theo đúng DB và phiên bản, không cố định số SKU trong ứng dụng. Chạy seeder lần hai trên DB thử và so sánh liên kết, ảnh chính và tồn. Chỉ đánh dấu phần ghép khi FE đọc lại đúng sau tải trang.

Tại `CNM-be`, chạy nhóm kiểm thử trên MySQL tạm riêng. Lệnh `down` cuối chỉ dọn môi trường thử này.

```powershell
docker compose -p velo7dhcheck -f compose.cart-test.yaml run --rm --build -T api php artisan test --filter="ProductImageSeederTest|AdminProductImage|AdminInventory|ShopCatalogSeederTest"
docker compose -p velo7dhcheck -f compose.cart-test.yaml down
```

Ghi thêm vào [nhật ký](#bao-cao) mã việc, PR hoặc SHA hai repo, dữ liệu thử, kết quả mong đợi và thực tế, minh chứng đã che thông tin riêng và phần còn vướng. Chỉ tự xác nhận các ca đã chạy.

---

<a id="kiem-tra-3012"></a>

## Lịch sử rà soát develop · 30/12/2026

> Các số liệu và ô việc dưới đây thuộc lần kiểm tra trước. Dùng [kết quả sau khi ghép PR #38](#hien-tai) để xác định việc cần làm tiếp.

**Bản đã kiểm tra** · [FE 77d0f7e](https://github.com/ThoKhang/CNM/commit/77d0f7e91b0fcb96ca27398dfc5bda34e287bf02) · [BE 4dd5d5a](https://github.com/ThoKhang/CNM-be/commit/4dd5d5ab4edd21fd49f76081e5abbb1ff9d9d828) · [Phạm vi](#pham-vi) · [Ghi kết quả](#bao-cao)

**Kết quả đã ghi nhận** · [BE #46](https://github.com/ThoKhang/CNM-be/pull/46) đã có danh sách kho, lịch sử và ghi biến động trong giao dịch có khóa. [BE #49](https://github.com/ThoKhang/CNM-be/pull/49) cập nhật màu và trạng thái bán trong bộ mẫu. API kho trả 200 trên MySQL thử.

**Tiến độ chung của Trương Đức Huy ở hai repo** · 31/48 mục có luồng chính, 17 mục làm một phần, 0 mục thiếu tích hợp. Ước tính **82,3%** khi mỗi mục một phần tính 0,5 điểm. Đây là số liệu rà soát kỹ thuật, chưa có xác nhận nghiệm thu.

- Đang làm hoặc còn phải kiểm chứng · K06-01, K06-06, A07-06, A08-01 → A08-06, A09-01 → A09-08.

### 1. Chốt dữ liệu mẫu trước khi Khang sửa đáp án RAG · K06-06, A07-06

- [ ] So [catalog.php](../../api/database/seeders/data/catalog.php) và [ShopCatalogSeeder](../../api/database/seeders/ShopCatalogSeeder.php#L90). Máy phát triển có 126 SKU và cả 126 bật bán. Cài mới có 129 SKU, 102 bật bán. Thiếu `GTC2-C-M`, `SALS-C-52`, `CQU3-C-M` trên máy cũ. 76 mã khác màu và 27 mã khác cờ bán có thể trùng nhau. Đây là chênh lệch dữ liệu sau thay đổi bộ mẫu, chưa đủ kết luận seeder ghi sai.
- [ ] Dùng một MySQL trống và một bản sao dữ liệu cũ riêng biệt. Ghi trước danh sách theo slug và SKU, màu, giá, tồn, cờ bán, số đơn và số biến động. Chuẩn bị thêm một SKU tồn 0 và một SKU đã chỉnh tồn thủ công. Theo [quy trình nạp mẫu](../13-du-lieu-mau.md), chạy `ShopCatalogSeeder` hai lượt trên bản sao. Không dùng `migrate:fresh` hay nạp đè máy đang bán thử.
- [ ] Kiểm sau lượt một chỉ thêm mã thiếu, đổi đúng màu mẫu cũ, giữ khóa liên kết đơn, giá và tồn đã sửa. Lượt hai không tăng tồn, không tăng số dòng lịch sử và không mở bán lại SKU đã tắt. Thử xung đột SKU thuộc cấu hình khác và xác nhận giao dịch được hoàn tác.
- [ ] Bàn giao bảng trước và sau cho Khang, gồm `GES3-A-M` từ đen sang xanh đậm và `GCT3-A-M` từ đen sang xám than. Ghi rõ bộ seed và SHA dùng cho từng phép đo. Khang xử lý sáu bài RAG trượt, Đức Huy xác minh dữ liệu sản phẩm.

### 2. Ghép kho và ảnh với FE · A08, A09

- [ ] Gửi mẫu phản hồi từ [InventoryController](../../api/app/Http/Controllers/Admin/InventoryController.php) và điều kiện [ghi biến động](../../api/app/Http/Requests/Admin/InventoryMovementRequest.php). Kiểm lọc SKU, sắp hết, hết hàng và lịch sử theo biến thể. Tại [InventoryMovementService](../../api/app/Services/Inventory/InventoryMovementService.php), thử hai lượt trừ cùng lúc, một đơn giữ rồi hủy hai lần. Đối chiếu tổng thay đổi với tồn thực tế.
- [ ] Máy cũ có 184 bản ghi ảnh, hai bộ dữ liệu đều chưa có ảnh gắn trực tiếp SKU. Dùng ảnh thử tại [AdminProductImageService](../../api/app/Services/AdminProductImageService.php). Kiểm tải nhiều ảnh, gán nhầm sản phẩm, ảnh chính từng phạm vi, xếp lại, xóa và đọc lại từ trang xe.

### Kiểm tra và bàn giao BE-DH

Chạy trong `CNM-be` với Docker. [Cấu hình kiểm thử](../../compose.cart-test.yaml) dùng MySQL tạm riêng. Lưu kết quả trước khi dừng môi trường thử.

```powershell
docker compose -p kiemdh3012 -f compose.cart-test.yaml run --rm --build api php artisan test --filter='ShopCatalogSeederTest|ProductImageSeederTest|AdminInventory|InventoryMovementServiceTest|AdminProductImage'
docker compose -p kiemdh3012 -f compose.cart-test.yaml down
```

Nộp bảng chênh lệch sau hai lượt, kết quả kiểm thử đồng thời, JSON kho và ảnh theo SKU. Theo dõi riêng dữ liệu thành viên điều chỉnh có chủ đích. Chỉ đồng bộ dữ liệu chung khi đã duyệt bản đối chiếu.

Ghi thêm một dòng vào [nhật ký](#bao-cao) với mã yêu cầu, PR hoặc SHA hai repo, ca đạt và ca còn lỗi. Che dữ liệu cá nhân, khóa và thông tin phiên. Theo B05, nếu có thêm thư viện hoặc tài sản, ghi nguồn và cập nhật hướng dẫn cài đặt trong PR.

---

> **Lịch sử trước lần kiểm tra này** · Các ghi chú dưới đây phản ánh phiên bản tại thời điểm ghi. Dùng [kết quả mới nhất](#hien-tai) để xác định thứ tự xử lý.

<a id="ra-soat-2912"></a>

## Sau khi ghép BE #44 · 29/12/2026

**Bản develop** · FE [2c1e769](https://github.com/ThoKhang/CNM/commit/2c1e769) · BE [96a3c46](https://github.com/ThoKhang/CNM-be/commit/96a3c46) · [Sáu mã việc](#pham-vi) · [Ca tự kiểm](#tu-kiem) · [Nhật ký](#bao-cao)

| Đã xong chức năng chính | Còn một phần hoặc chờ kiểm chứng | Chưa có bản tích hợp hoặc bằng chứng |
|---|---|---|
| `BE-DH-1`, `BE-DH-2`, `BE-DH-5`, `BE-DH-6` | `BE-DH-3` | `BE-DH-4` |

**Đã làm và kiểm chứng.** Đã có mẫu xe, biến thể, CRUD, API ảnh và dịch vụ ghi sổ. [OrderInventory](../../api/app/Services/Orders/OrderInventory.php) đã gọi `ghiBienDong`. Có 39/39 ca InventoryMovementService và ca hai khách tranh chiếc cuối đạt. GD đã có ở máy phát triển.

**Lỗi và phần chưa hoàn thành.** Trên bộ dữ liệu đã kiểm có 184 ảnh cho 41 sản phẩm, 0 ảnh gắn biến thể. Đây là thiếu dữ liệu theo màu. Chưa thấy các route quản trị tồn theo [hợp đồng](../08-hop-dong-api.md#L33). Có 5 mô hình 3D minh họa. Kho RAG báo thiếu khung 50 của Trek Domane AL 2 Gen 4.

### Việc cần làm tiếp

1. **30/12 · Hoàn thiện kho.** Trong [api.php](../../api/routes/api.php) bổ sung dưới nhóm quản trị `GET /admin/inventory`, `GET /admin/inventory/{id}/history` và `POST /admin/inventory/{id}/movements` theo hợp đồng. Giữ tiền tố `/api/v1`. Lọc SKU, phân trang, kiểm quyền, loại biến động, số thay đổi và lý do.
2. Trong một giao dịch, khóa SKU, đọc tồn trước, tính tồn sau và chặn âm. Ghi thay đổi số lượng và gọi [InventoryMovementService.php](../../api/app/Services/Inventory/InventoryMovementService.php) một lần. Nếu ghi lịch sử lỗi, hoàn tác cả hai. Giữ và trả theo đơn do Công Huy kích hoạt. Không mở hai thao tác này để admin tùy ý gọi.
3. **31/12 · Ảnh.** Đối chiếu SKU và ảnh theo màu có căn cứ. Qua [ProductImageController.php](../../api/app/Http/Controllers/Admin/ProductImageController.php) kiểm biến thể thuộc đúng sản phẩm, ảnh chung vẫn dùng khi chưa có ảnh màu. Thêm ca gắn SKU của mẫu khác phải bị từ chối. Thử nạp lại không làm mất ánh xạ đã xác minh.
4. **Trước 04/01 · Tri thức.** Đối chiếu SKU cỡ 50 với đúng đời và thị trường, chuyển nguồn hoặc kết luận chưa đủ căn cứ cho Khang. Cùng Châu giữ riêng bộ B04, không đưa đáp án vào dữ liệu huấn luyện hay bộ phát triển.

### Kiểm tra trước khi báo hoàn thành

211/211 ca của các lớp kiểm thử bên dưới đạt trên MySQL thử. Chạy từ `CNM-be` với Docker. Lệnh dùng MySQL thử riêng.

```powershell
docker compose -p phieudh44 -f compose.cart-test.yaml run --rm -T --build api php artisan test --filter="AdminProduct|ProductImageSeederTest|InventoryMovementServiceTest|CheckoutConcurrencyTest|CheckoutOrderTest"
docker compose -p phieudh44 -f compose.cart-test.yaml down
```

**Điều kiện đạt.** Bổ sung test HTTP cho ba route mới, gồm khách bị chặn, nhập hợp lệ, tồn âm, ghi sổ lỗi và tranh chấp. Đối chiếu tồn thật, lịch sử, ảnh và biến thể sau khi tải lại.

Ghi kết quả thực tế vào [nhật ký](#bao-cao) kèm hai mã commit và bằng chứng đã che dữ liệu. Gửi bản thảo cho Châu ngày 31/12, hoàn tất tự kiểm trước 05/01/2027, duyệt chéo 06/01 và chốt nội bộ 07/01.

> **Lịch sử trước BE #44.** Các nhận xét và việc dự kiến trong những lần rà soát bên dưới phản ánh phiên bản khi đó. Dùng [mục hiện tại](#hien-tai) và [sáu mã việc đã cập nhật](#pham-vi) để giao việc tiếp.

## Lịch sử rà soát ngày 29/12/2026 trước BE #44

[Việc được giao](#pham-vi) · [Ca tự kiểm](#tu-kiem) · [Báo cáo và kiểm thử](#bao-cao) · [Cách chạy lại](../04-phan-cong.md#chay-lai)

**Việc dự kiến ở mốc cũ** · Gắn ảnh đã xác minh vào SKU, giao API kho và thống nhất sổ với Công Huy. **Mốc phối hợp dự kiến** · 30/12 · ảnh và kho.

| Phần rà soát | Kết quả |
| --- | --- |
| Đã thực hiện và kiểm tra | PR #35 có 179 JPG cùng dữ liệu nạp. DB cũ chỉ có 5 ảnh demo. Sau khi nạp ProductImageSeeder, máy kiểm tra có 184 ảnh, 41 sản phẩm có bìa và 126 SKU. Bản `fe99596` đã bổ sung images.csv và legacy-images.txt vào bản dựng server. |
| Lỗi hoặc phần chưa đủ bằng chứng | Merge đưa tệp vào mã nguồn nhưng DB trên từng volume cần nạp liên kết riêng. Có 0 bản ghi ảnh gắn biến thể trên máy thử. Chưa có đầy đủ API kho cho quản trị. Luồng đơn còn tự chèn sổ kho. |
| Phiên bản kiểm tra | FE [e2af8a5](https://github.com/ThoKhang/CNM/commit/e2af8a54a985834b8c74ed9f3afad81cc92cdab7) · BE [fe99596](https://github.com/ThoKhang/CNM-be/commit/fe9959600ddc2d364440930539d4f5fe98069aac). PR trong đợt này [#35](https://github.com/ThoKhang/CNM-be/pull/35). |

### Hướng dẫn sửa và kiểm tra lại

[ProductImageController.php](../../api/app/Http/Controllers/Admin/ProductImageController.php) · [InventoryMovementService.php](../../api/app/Services/Inventory/InventoryMovementService.php) · [OrderInventory.php](../../api/app/Services/Orders/OrderInventory.php) · [ProductImageSeeder.php](../../api/database/seeders/ProductImageSeeder.php)

1. Đối chiếu đúng DB phát triển trước khi chạy. Với DB thử mới, chuẩn bị 36 sản phẩm ShopCatalogSeeder và thêm 5 xe ShowroomBikeSeeder nếu cần cùng bộ mẫu. Với DB đã có sản phẩm, chỉ chạy `docker compose exec api php artisan db:seed --class=ProductImageSeeder` từ CNM-be. Giữ nguyên dữ liệu đang có.
2. Kiểm tra tệp nguồn theo slug, bìa và thứ tự. Bổ sung ánh xạ ảnh vào đúng mã biến thể khi xác nhận được màu thực. Dùng ảnh chung khi chưa chắc. Nạp lại hai lần trên DB thử, so số hàng, bìa và ảnh tải thủ công. Chạy ProductImageSeederTest.
3. Bàn giao `/admin/products/{product}/images` với GET, POST và `/{image}` với GET, PATCH, DELETE. Chạy nhóm AdminProductImage, kiểm tra ảnh khác sản phẩm bị từ chối, thay bìa và đường dẫn trả về.
4. Triển khai theo hợp đồng dự kiến `GET /admin/inventory`, `GET /admin/inventory/{id}/history` và `POST /admin/inventory/{id}/movements`. Bắt buộc lý do, khóa SKU trong giao dịch, cấm tồn âm và ghi số trước, sau.
5. Cùng Công Huy đặt việc cập nhật tồn và `ghiBienDong` trong cùng giao dịch. Thay chỗ ghi sổ riêng trong OrderInventory. Thử hai khách cùng mua SKU cuối, sau đó gửi hủy lặp.

**Điều kiện bàn giao** · Trên bộ mẫu đủ, xác nhận 41 bìa, 184 ảnh ban đầu và không phát sinh bản sao sau nạp lại. Ghi mã SKU được gắn ảnh thật. Hai khách tranh một SKU chỉ có một bên giữ hàng, hủy lặp chỉ hoàn một lần.

**Kiểm tra chung ngày 29/12** · Pint đạt 268 tệp. PHPUnit đạt 644/644 test với 7.224 lần xác nhận trên MySQL tạm. Đường dẫn API nghiệp vụ dùng tiền tố `/api/v1`.

**Phạm vi [nhật ký](#bao-cao)** · Các ca tích hợp tài khoản, đơn, thư và chat ghi theo lượt sau 9 PR (`aa4b193` và `bc2e99c`). Lượt sau hai bản sửa kiểm tra lại trang chủ, bộ lọc, ảnh và bộ test tự động. Các bước còn thiếu ở trên là hướng dẫn cho lần chạy tiếp theo.

<a id="moc-2812"></a>

<details>
<summary>Lịch sử ngày 28/12 · dùng để so sánh với kết quả mới</summary>

## Cập nhật ngày 28/12/2026

[Việc được giao](#pham-vi) · [Ca tự kiểm](#tu-kiem) · [Báo cáo và kiểm thử](#bao-cao)

**Đã kiểm chứng.** 50 ca quản trị sản phẩm, 60 ca biến thể, 45 ca quản trị ảnh và 39 ca dịch vụ biến động đạt. Trên Docker thử mới đã tải PNG, đọc đúng tệp qua Apache, đổi ảnh chính và xóa. Năm GLB do Khang xuất được gắn riêng trong bảng mô hình.

**Tách môi trường và chức năng.** 11 lỗi ảnh ở image cũ hết sau build có GD. Container phát triển được kiểm tra vẫn trả GD=0, giới hạn tải 2 MiB. [Kiểm tra ảnh](../../api/app/Http/Requests/Admin/ProductImageStoreRequest.php) cần GD. Chưa có API quản trị kho. [OrderInventory](../../api/app/Services/Orders/OrderInventory.php) vẫn tự ghi lịch sử ngoài dịch vụ dùng chung.

### Thứ tự xử lý đề xuất

1. **28–29/12 · BE-DH-1, 2, 3.** Kiểm `php -m` trong đúng container với Khang. Giao [API ảnh](../../api/app/Http/Controllers/Admin/ProductImageController.php) kèm ví dụ ảnh chung và ảnh riêng. T1 thử ảnh sai sản phẩm, đặt ảnh chính, chuyển phạm vi, xóa và xem lại trên trang khách. Giữ dữ liệu thử tách khỏi năm xe showroom.
2. **29/12 · BE-DH-4.** Thống nhất hợp đồng quản trị kho trước khi FE nối. Cần danh sách SKU, lọc tồn, lịch sử, nhập và điều chỉnh có lý do. Kiểm quyền, khóa dòng SKU trong giao dịch, tính tồn trước và sau, từ chối tồn âm. Giao cả mẫu lỗi và quy ước phân trang.
3. **29–30/12 · BE-DH-6.** Cùng Công Huy dùng [InventoryMovementService](../../api/app/Services/Inventory/InventoryMovementService.php) trong cùng giao dịch với thay đổi tồn. Thống nhất loại giữ, trả và mã liên kết đơn. Khi đã gọi dịch vụ, bỏ chỗ ghi cũ. T4 ép lỗi ghi lịch sử trên DB thử, xác nhận cả tồn, đơn và báo giá được hoàn tác.
4. **30/12 · BE-DH-5.** T2–T3 cho hai khách tranh SKU còn một chiếc. Chỉ một đơn thành công. Hủy lặp chỉ trả một lần. Đối chiếu số tồn với lịch sử từ điểm nhập ban đầu và lưu kết quả cho Công Huy.

**Bản làm việc đã kiểm.** BE `7fc40ba` với bộ nạp 3D cục bộ, ghép FE `cdebafb` kèm sửa build và điều hướng. Trên MySQL 8.4 riêng, PHPUnit đạt 594/594 ca với 6.528 lần xác nhận. Pint đạt 252 tệp. [Cấu hình kiểm thử](../../compose.cart-test.yaml). Phần cục bộ chưa có trong hai mã commit trên.

</details>

<details>
<summary>Lịch sử kiểm tra ngày 27/12 sau 6 PR · giữ để đối chiếu</summary>

<a id="sau-6-pr"></a>

## Tiến độ sau 6 PR · 27/12/2026

Bản `develop` ghép FE `c274890` với BE `d6ff801`. Lần kiểm tra chung trên MySQL riêng đạt 482/482 ca BE. Pint còn lỗi thứ tự import ở [routes/api.php](../../api/routes/api.php#L4). Kết quả dưới đây chỉ tính phần đã ghép. [Phạm vi gốc](#pham-vi) · [Ca tự kiểm T1–T4](#tu-kiem) · [Nhật ký bàn giao](#bao-cao)

### Kết quả từng nhiệm vụ

**Đã làm** ghi nhận phần đã có trên `develop`. Ô tự kiểm và chữ ký duyệt ở cuối phiếu do thành viên và người duyệt xác nhận.

| Mã việc | Trạng thái | Kết quả và giới hạn |
| --- | --- | --- |
| `BE-DH-1` · Dữ liệu sản phẩm | **Đã làm** | Có API chi tiết, sản phẩm liên quan, dữ liệu biến thể và kiểm thử tổ hợp SKU. |
| `BE-DH-2` · Sản phẩm và SKU | **Đã làm** | Có 5 API sản phẩm và 5 API biến thể sau PR #24. Kiểm mã SKU, tổ hợp màu, khung, bánh, giá và điều kiện xóa. 50 ca sản phẩm và 60 ca biến thể đạt. |
| `BE-DH-3` · Ảnh | **Còn thiếu** | Chưa có API tải, sắp thứ tự, đặt ảnh chính, gắn ảnh vào sản phẩm hoặc SKU và xóa ảnh. |
| `BE-DH-4` · Kho | **Còn thiếu** | Chưa có API tìm SKU, lọc tồn thấp, nhập, điều chỉnh và đọc lịch sử kho. |
| `BE-DH-5` · Kiểm tra đồng thời | **Một phần** | Bộ thử đơn hàng đã kiểm tra tranh mua chiếc cuối và hoàn tác khi ghi sổ thất bại. Cần đối chiếu sổ kho sau khi ghép chung. |
| `BE-DH-6` · Sổ kho | **Một phần** | Đã có dịch vụ `ghiBienDong` và kiểm thử. Luồng đơn hàng vẫn có hàm ghi riêng. |

### Lỗi và phần còn vướng

**Kết quả đã xác nhận.** [AdminProductTest](../../api/tests/Feature/AdminProductTest.php) đạt 50/50. [BE #24](https://github.com/ThoKhang/CNM-be/pull/24) bổ sung danh sách, chi tiết, tạo, cập nhật và xóa biến thể theo sản phẩm, [60 ca biến thể](../../api/tests/Feature/AdminProductVariantTest.php) đạt. Thao tác xóa sản phẩm có SKU bị chặn bằng 409 đúng quy tắc. Trang biến thể dùng dữ liệu mẫu là phần cần nối ở FE.

**Rủi ro khi ghép kho.** [InventoryMovementService](../../api/app/Services/Inventory/InventoryMovementService.php) đã có `ghiBienDong`. [OrderInventory](../../api/app/Services/Orders/OrderInventory.php) còn tự ghi lịch sử. Nếu bổ sung lệnh gọi mới và giữ cả đường cũ, một thay đổi có thể bị ghi hai lần. Chưa quan sát được việc trừ tồn hai lần. API ảnh và nhập, điều chỉnh kho chưa có.

**Tệp dùng chung.** Pint báo `ordered_imports` ở [routes/api.php](../../api/routes/api.php#L4) sau khi ghép hai nhánh. Minh Huy sửa, Đức Huy rà lại để tránh thay đổi middleware.

### Việc cần làm tiếp và cách kiểm tra

1. `BE-DH-1`, `BE-DH-2` · Bàn giao ID sản phẩm, dữ liệu biến thể và lỗi trùng SKU, tổ hợp hoặc xóa khi có lịch sử cho FE. Xác nhận sản phẩm chưa có SKU bán được sẽ chưa xuất hiện ở trang khách.
2. `BE-DH-6`, `BE-DH-5` · Chốt một lần ghi sổ trong cùng giao dịch với Công Huy. Chạy lại [bộ thử biến động](../../api/tests/Feature/InventoryMovementServiceTest.php), đặt chiếc cuối, đơn nhiều dòng và lỗi ghi lịch sử. Chỉ một khách được mua, hoàn tác không để sót đơn hay thay đổi tồn.
3. `BE-DH-4` · Mở `/admin/inventory`, lịch sử và thao tác nhập, điều chỉnh có lý do. Khóa dòng, lưu người thao tác, chặn tồn âm và chặn sửa tồn qua form SKU. Kiểm mỗi dòng có tồn trước cộng biến động bằng tồn sau. Hủy lặp chỉ trả hàng một lần.
4. `BE-DH-3` · Làm API ảnh nhiều tệp, kiểm loại, kích thước và quan hệ mẫu với SKU. Kiểm tra ảnh chính riêng theo phạm vi, đổi thứ tự và xóa. Đối chiếu T1 qua HTTP kể cả khi ràng buộc DB đã được thử. Báo Khang khi đổi thông số hoặc ảnh dùng cho tư vấn.

Sau khi làm xong, ghi kết quả thực tế vào [báo cáo cá nhân](#bao-cao) theo đúng mã việc và ca đã chạy. Đính kèm lệnh thử, phản hồi và dữ liệu trước, sau trên môi trường thử. Ghi rõ phần còn chờ và che thông tin riêng.

</details>

<a id="sau-pr-18"></a>

<details>
<summary>Lịch sử kiểm tra từ 25/12 đến trước đợt ghép 6 PR · Xem để đối chiếu</summary>

Các hướng dẫn trong phần này gắn với phiên bản cũ. Dùng [kết quả mới nhất](#hien-tai) để chọn việc tiếp theo.

## Phân công tại thời điểm 27/12/2026 · BE `170ac29`

### BE-DH-5, 6 · Đối chiếu tồn khi phát lại thông báo

1. Đọc [OrderInventory](../../api/app/Services/Orders/OrderInventory.php#L38) và [InventoryMovementService](../../api/app/Services/Inventory/InventoryMovementService.php#L36). Hiện phần đơn tự ghi lịch sử. Chốt với Công Huy một điểm ghi sổ cho từng biến động. Nếu chuyển sang `ghiBienDong`, bên đặt đơn vẫn khóa và cập nhật SKU trong cùng giao dịch. Thay chỗ ghi cũ để mỗi lần giữ hoặc trả chỉ có một dòng.
2. Tạo SKU thử có tồn 1. Cho hai khách cùng mua theo [CheckoutConcurrencyTest](../../api/tests/Feature/CheckoutConcurrencyTest.php). Đối chiếu một đơn giữ hàng, tồn về 0 và một dòng `giu_hang`. Trường hợp này đã có bài thử, cần chạy lại sau thay đổi dịch vụ.
3. Cho phát lại cùng thông báo của đơn và mô phỏng thử gửi lại thư. Ghi nhận tồn vẫn 0. Với đơn đủ điều kiện hủy, hủy hai lần và chạy lại xử lý quá hạn. Tồn về 1, chỉ có một dòng `tra_hang`. Nếu ghi sổ lỗi, kiểm tra giao dịch quay lui và không phát thư cho thay đổi bị hủy.
4. Chạy nhóm `InventoryMovementServiceTest|CheckoutOrderTest|CheckoutConcurrencyTest|AdminProductTest`. Lưu SKU, mã đơn thử, số trước và sau, số dòng giữ và trả. Bàn giao cho Công Huy, kèm phần chưa kiểm chứng trên giao diện kho.

[Phân công sau PR #18](../04-phan-cong.md#kiem-tra-lai) · [Lệnh kiểm tra và cách ghi bằng chứng](../04-phan-cong.md#chay-lai). Ghi kết quả mới vào nhật ký BE cuối phiếu. Các mốc cũ dùng để đối chiếu.

<a id="kiem-tra-2712"></a>
## Lịch sử kiểm tra ngày 27/12/2026 trước PR #18

> Các nhận xét dưới đây ứng với SHA cũ. Đọc [việc hiện tại](#sau-pr-18) trước khi nhận việc.

**Bản kiểm tra** · [FE `41d2179`](https://github.com/ThoKhang/CNM/commit/41d217984ede3adeb88d3c124bf98012543bb015) · [BE `14af319`](https://github.com/ThoKhang/CNM-be/commit/14af3197607dfa4ca42cd5ce4d33a0259df11320) · Báo cáo chung ở thư mục DoAnCMN, tệp `KIEM-TRA-DEVELOP-27-12-2026.md`.

[PR #14](https://github.com/ThoKhang/CNM-be/pull/14) đã ghép tại `944b7d7`, [PR #13](https://github.com/ThoKhang/CNM-be/pull/13) tại `19faca8`. Đã kiểm tra lại sau khi ghép [PR #12 của Minh Huy](https://github.com/ThoKhang/CNM-be/pull/12).

| Phần đã chạy | Bằng chứng trên develop | Phần chưa chốt |
| --- | --- | --- |
| [AdminProductTest](../../api/tests/Feature/AdminProductTest.php) | 50/50. Admin đọc danh sách 6 mẫu, tạo 201, xem 200, sửa 200, xóa 204 và xem lại 404 | Cần kiểm lại ca tài khoản khóa sau khi đổi middleware. FE quản trị chưa gọi API |
| [InventoryMovementServiceTest](../../api/tests/Feature/InventoryMovementServiceTest.php) | 39/39, gồm rollback, ghi lặp và hai kết nối ghi đồng thời | Chưa có luồng đặt và hủy đơn thật gọi dịch vụ |
| Toàn bộ Laravel | 284/286, hai bài đang lỗi thuộc `AuthSessionTest` | Phối hợp kiểm tra phiên sau khóa với Minh Huy |

### Làm trước · BE-DH-2 · Đồng bộ kiểm tra quyền với Minh Huy

**Lỗi khi ghép.** `ChiQuanTri` chạy trước `EnsureUserIsActive` nên có thể trả 403 trước lúc hủy phiên. Đã thấy phiên admin bị khóa gọi quản trị thanh toán nhận 403, sau mở khóa cùng phiên đọc `/me` vẫn được 200. [Minh Huy](pham-minh-huy.md#kiem-tra-2712) nhận phần sửa `bootstrap/app.php`, `ChiQuanTri.php` và phản hồi lỗi chung. Đức Huy nhận phần dưới đây để tránh sửa trùng.

1. Lấy SHA đã sửa quyền từ Minh Huy. Kiểm thứ tự `Authenticate → EnsureUserIsActive → ChiQuanTri → SubstituteBindings` bằng `php artisan route:list -vv --path=api/v1/admin/products`. Giữ kiểm quyền trước khi Laravel tra cứu ID.
2. Chạy [test_access](../../api/tests/Feature/AdminProductTest.php#L54) với bộ dữ liệu `locked`. Bài hiện tạo một phiên cho sáu yêu cầu. Khi cơ chế hủy phiên hoạt động, yêu cầu đầu trả 403 và yêu cầu tiếp theo cùng phiên trả 401. Bản thử ở bước này đạt 285/286. Trên develop ban đầu, bài sản phẩm vẫn đạt.
3. Tách từng động từ và đường dẫn thành ca riêng, hoặc gọi lại helper `login($role, $active)` cho tài khoản khóa **trước mỗi lượt** trong vòng lặp thay vì tạo một phiên chung. Giữ kiểm tra 403 và đủ `message`, `code`, `errors`, `request_id` cho mọi lượt có phiên khóa mới. Giữ 401 cho khách, 403 cho khách hàng đang hoạt động, cả với ID không tồn tại. Không sửa kỳ vọng thành chấp nhận tùy ý 401 hoặc 403.
4. Viết ca riêng dùng lại **cùng một phiên**, không gọi helper lần nữa. Sau lần đầu 403, kiểm yêu cầu tiếp theo trả 401. Kể cả khi mở khóa, người dùng phải đăng nhập lại. Kiểm tra không có dữ liệu bị tạo, sửa hoặc xóa khi từ chối quyền.

**Ví dụ cho vòng lặp trong `test_access`.** Thay khối đăng nhập cũ và vòng lặp bằng đoạn sau. Ca kiểm tra cùng phiên ở bước 4 cần viết riêng vì mục đích của nó là xác nhận phiên đã bị hủy.

```php
if ($role !== null && $active) {
    $this->login($role, true);
}

foreach (['GET', 'POST', 'GET/11', 'PATCH/11', 'DELETE/11', 'GET/99999999'] as $route) {
    if ($role !== null && ! $active) {
        $this->login($role, false);
    }

    [$verb, $suffix] = array_pad(explode('/', $route), 2, null);
    $this->json($verb, self::URL.($suffix ? '/'.$suffix : ''))
        ->assertStatus($status)
        ->assertJsonStructure(['message', 'code', 'errors', 'request_id']);
}
```

**Chạy lại.** Dùng [hướng dẫn MySQL thử của Minh Huy](pham-minh-huy.md#thu-mysql-2712), đổi tên dự án Compose thành `dh-kiemtra-2712`. Sau khi có `$c` và `DB_TEST_PASSWORD`, chạy nhóm sản phẩm bên dưới từ `CNM-be`, rồi chạy `AuthSessionTest` và toàn bộ suite theo hướng dẫn. Lưu kết quả trước khi dừng DB thử.

```powershell
docker compose @c run --rm -T --no-deps -e DB_TEST_PASSWORD api sh -ec 'cp /source/.env.testing.example .env.testing; php artisan test --filter=AdminProductTest'
```

Bản thử có cả hai thay đổi đạt 286/286. Đây là mốc đối chiếu trên bản sao. Khi bổ sung ca mới, tổng số bài có thể tăng. Yêu cầu là các ca cũ và mới đều đạt.

### Tiếp theo · BE-DH-4, BE-DH-6 · Nối biến động kho vào nghiệp vụ

[ghiBienDong](../../api/app/Services/Inventory/InventoryMovementService.php#L36) đã có trong `develop` nhưng chưa tìm thấy nơi gọi trong luồng nghiệp vụ. Hàm kiểm tra tồn sau và ghi lịch sử trong giao dịch đang mở. Bên gọi chịu trách nhiệm thay đổi số tồn.

1. **Đức Huy phụ trách nhập và điều chỉnh.** Theo [hợp đồng dự kiến](../08-hop-dong-api.md), bổ sung `GET /api/v1/admin/inventory`, `GET /api/v1/admin/inventory/{id}/history` và `POST /api/v1/admin/inventory/{id}/movements`. Chốt với FE rằng ID tra cứu là mã biến thể. Chỉ cho admin đang hoạt động nhập hoặc điều chỉnh, lấy mã người thực hiện từ phiên, kiểm lý do và số lượng nguyên. Không sửa tồn qua form giá.
2. Mở `DB::transaction`, khóa dòng biến thể bằng `lockForUpdate()`, đọc tồn trước, tính tồn sau và chặn âm. Ghi tồn mới rồi gọi `ghiBienDong` với mã biến thể, loại, số trước, thay đổi, số sau, mã đơn, người thực hiện và ghi chú. Nhập hàng phải dương, điều chỉnh khác 0 và có lý do. Để ngoại lệ thoát khỏi giao dịch để hoàn tác cả tồn lẫn lịch sử.
3. **Công Huy phụ trách giữ và trả theo đơn.** Bàn giao hai loại `giu_hang` và `tra_hang` cùng mã đơn. Khóa và kiểm tra trạng thái đơn trước khi đổi tồn. Chặn xử lý lại cùng sự kiện trước khi cộng hoặc trừ. Với đơn nhiều SKU, thống nhất thứ tự khóa. Ràng buộc chống trùng lịch sử không thay thế kiểm tra chống cập nhật tồn hai lần.
4. Bàn giao cho FE ví dụ mẫu, quyền, mã lỗi và trạng thái API thực tế. Giữ riêng công việc CRUD SKU, ảnh và cờ ngừng bán. Năm API mẫu sản phẩm chưa bao gồm API biến thể, ảnh hay kho.

**Nghiệm thu BE-DH-T2 đến T4.** Với SKU 101 còn 1 chiếc trong DB thử, cho hai khách cùng đặt. Chỉ một đơn được giữ xe, số dư 1 → 0. Hủy cùng đơn hai lần chỉ có một lần trả 0 → 1. Kiểm tra điều chỉnh vượt tồn bị từ chối. Mô phỏng ghi lịch sử thất bại và xác nhận đơn, tồn, lịch sử cùng hoàn tác. Ghi vào hai bảng bên dưới mã đơn thử, SKU, số trước và sau, số dòng lịch sử, SHA đã ghép với Công Huy và các ca còn chờ.

<details>
<summary>Lịch sử ngày 25/12/2026 · Xem tình trạng và kế hoạch trước khi ghép</summary>

## Kết quả kiểm tra chung ngày 25/12/2026

[FE `7954182`](https://github.com/ThoKhang/CNM/commit/7954182a56bd5edeb4b97c36b7d2a4c8838088a1) · [BE `7dcdc53`](https://github.com/ThoKhang/CNM-be/commit/7dcdc53fb4e7caf81be3614a5fa9990a85d3c072) · [Việc của tôi ở cả hai repo](../11-cong-viec-tung-thanh-vien.md#dh)

### Phần đã làm và kết quả kiểm thử

`1728444` đã có trong bản chung. [ProductTest](../../api/tests/Feature/ProductTest.php) đạt 6/6. Trên MySQL thử có 6 sản phẩm, 7 SKU. Hai API chi tiết và liên quan trả 200 sau khi nạp danh mục, hãng và sản phẩm. Trên [nhánh riêng tại f5429a9](https://github.com/ThoKhang/CNM-be/tree/f5429a9b357f4d8bb1152c779016c3ee649f14ce), Đức Huy đã thêm 5 route quản trị mẫu bằng `47c9f3a`. Chạy riêng 7 bài quản trị và 6 bài công khai đạt **13/13**.

### Lỗi và giới hạn ghi nhận ngày 25/12

Slug cũ `di-hoc-01` gọi trực tiếp trả 404. Dùng `xe-mau-di-hoc-01` sau khi nạp dữ liệu. Chưa phát hiện lỗi trong nhóm test sản phẩm. `/admin/products` chưa có trên bản chung. Kết quả 13 bài của nhánh riêng có 6 bài trùng với bản chung, không cộng vào 146 bài.

### Kế hoạch tại ngày 25/12

1. Ưu tiên `BE-DH-6` để Công Huy đặt đơn. Giao `ghiBienDong` dùng chung giao dịch và SKU 101 còn một xe. Cố ý làm ghi sổ thất bại, xác nhận cả đơn và tồn cùng hoàn tác. Gửi bảng cỡ có nguồn cho Khang.
2. Đưa phần A06 cho Công Huy duyệt, đối chiếu quyền với Minh Huy. Khi đồng bộ, giữ cả nhật ký nhánh riêng lẫn kết quả tích hợp trong phiếu này. Bổ sung CRUD biến thể, kiểm mã và tổ hợp duy nhất.
3. Hoàn thiện ảnh và API nhập, điều chỉnh kho (`BE-DH-3–5`). Chạy T2–T4 khi hai khách mua chiếc cuối, hủy lặp và điều chỉnh quá số còn. Đối chiếu từng dòng với số dư.

Các đường dẫn API nghiệp vụ dùng tiền tố `/api/v1`. Xem [cách kiểm tra trên MySQL riêng](../04-phan-cong.md#kiem-tra-lai).

</details>

</details>

## Kết quả chịu trách nhiệm tại CNM-be

Lược đồ sản phẩm, ảnh, SKU và sổ kho. Nhập, điều chỉnh, ghi biến động theo dữ liệu trước/sau của CH. Cung cấp dữ liệu thử và bảng cỡ.

**Điều kiện nghiệm thu chung** — Ảnh thuộc đúng mẫu, mỗi phạm vi chỉ có một ảnh chính. Sổ tồn khớp tổng nhập, điều chỉnh, giữ và trả.

### Nhánh và commit của Trương Đức Huy trên CNM-be

Dùng `featurebe/duchuy-<chucnang>`. Giữ phần `featurebe/duchuy-` khi đổi việc. Viết liền tên chức năng bằng chữ thường không dấu, ví dụ `bienthe`, `hinhanh`, `tonkho`.

Mỗi commit bắt đầu bằng đúng tên nhánh, theo sau là `: ` và nội dung đã làm. Ghi mã yêu cầu ở phần báo cáo và mô tả PR. [Xem quy ước Git](../09-quy-uoc-git.md).

Xem trước mẫu tại gốc repo bằng lệnh sau.

```powershell
node tools/nhom-git.mjs mau duchuy sokho "Đối chiếu sổ kho khi giữ và trả hàng lặp"
```

## Đầu vào và người cần phối hợp

NH cung cấp hãng và danh mục, CH cung cấp FK đơn và transaction đặt. Giao dữ liệu mẫu cho mọi người 21–23/12. Cung cấp tài liệu thông số có phạm vi và bảng cỡ hợp lệ cho TK 25/12.

<a id="pham-vi"></a>

## Việc phải giao tại BE

Ngày cạnh mã là lịch gốc. Phần in đậm ghi [tiến độ ngày 01/01/2027](#hien-tai). Ô đánh dấu dành cho thành viên tự xác nhận sau khi có minh chứng.

- [x] **BE-DH-1 · 21–23/12** — **Đã có sản phẩm, SKU và thông số.** Ánh xạ san_pham, bien_the_san_pham và hinh_anh_san_pham. Viết migration thêm cờ nổi bật, kiểm cột JSON chứa thông số. Seed mẫu 11, hai SKU 101 và 102, mẫu khác và phụ kiện. API chi tiết và liên quan.
- [ ] **BE-DH-2 · 24–25/12** — **Đã có CRUD và kiểm thử biến thể, màu và trạng thái bán khớp bộ mẫu.** CRUD mẫu và biến thể, kiểm mã SKU và tổ hợp duy nhất, giá, kích thước và quan hệ. Tắt bán khi đã có lịch sử. Kiểm quan hệ lich_su_ton_kho với đơn và giao hàm ghi sổ cho CH.
- [ ] **BE-DH-3 · 26–28/12** — **Đã có 109 liên kết ảnh cho 39 SKU. Còn rà ảnh dùng chung và ảnh thiếu của 63 SKU.** Xác thực loại, kích thước ảnh, đường dẫn do server cấp, FK kép, ràng buộc ảnh chính theo mẫu và theo SKU. Kiểm lại chọn cấu hình cho trang khách. Báo TK khi thay thông số.
- [ ] **BE-DH-4 · 29/12** — **Đã đọc 129 SKU và lịch sử của biến thể 108. Cần nối FE và kiểm ghi.** API kho, lọc, nhập và điều chỉnh có lý do. Khóa dòng, ghi biến động không âm, kiểm dấu thay đổi và số sau. Cấm ghi tồn qua endpoint chỉnh SKU.
- [ ] **BE-DH-5 · 30/12** — **Kiểm thử đồng thời đạt trên MySQL mới, còn kiểm ID dài và hai trình duyệt.** Cung cấp SKU thử và đối chiếu sổ kho khi CH kiểm tra hai giao dịch đồng thời. Đảm bảo rollback khi một dòng khác thiếu hàng. Đối chiếu số dư qua lịch sử.
- [ ] **BE-DH-6 · 24–25/12** — **Đã dùng chung sổ kho với đơn hàng và kiểm trả tồn khi hủy.** Cung cấp hàm ghiBienDong dùng chung transaction với bên gọi, kiểm loại, dấu và số trước/sau. Với giữ/trả do CH thực hiện chỉ ghi sổ một lần. Riêng nhập và điều chỉnh do DH quản lý cả thay đổi số lượng lẫn lịch sử.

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

<a id="tu-kiem"></a>

## Tình huống phải tự kiểm

- [x] **BE-DH-T1** — Từ chối SKU trùng, ảnh sai sản phẩm và hai ảnh chính cùng phạm vi.
- [ ] **BE-DH-T2** — Hai khách cùng đặt SKU còn 1, đúng một bên thành công. Không có biến động nếu cả đơn rollback.
- [ ] **BE-DH-T3** — Gửi lặp lệnh hủy không hoàn hai lần. Điều chỉnh âm vượt tồn bị chặn.

- [ ] **BE-DH-T4** — Giả lập ghi lịch sử bị lỗi và xác nhận CH rollback cả thay đổi. Xuất dữ liệu mẫu còn 1 chiếc và bảng cỡ đã duyệt cho TK.

**Bằng chứng cần có** — Migration và kiểm ràng buộc, kết quả hai kết nối DB đồng thời, bảng tồn trước/sau và log không chứa dữ liệu riêng.

**Phần đưa vào báo cáo chung** — Vẽ quan hệ mẫu, SKU, ảnh và sổ kho. Chứng minh giữ và trả SKU cuối bằng hai yêu cầu đồng thời. Gửi bản đầu cho NC trước 31/12, bổ sung kết quả thực trước 05/01. Phần viết chung giữa hai phiếu chỉ cần gửi một lần.

<a id="bao-cao"></a>

## Báo cáo cá nhân bắt buộc sau mỗi lần hoàn thành

**Kết quả hiện tại** · [Kiểm tra chung ngày 01/01/2027](#hien-tai). Các dòng kiểm tra chung do người rà soát ghi. Thành viên bổ sung kết quả tự kiểm và người duyệt xác nhận riêng.

Dòng **Kiểm tra chung** ghi nhận kết quả sau tích hợp. Các dòng cũ giữ nguyên bối cảnh khi thành viên tự kiểm. Phần xác nhận ở cuối phiếu dành cho người thực hiện và người duyệt.

Cập nhật ngay trong PR của repo này. Ghi mã việc ở trên và mã dòng Word tương ứng. Mỗi lần giao thêm một dòng mới, giữ lại lịch sử cũ. Nếu bị chặn, ghi việc đang chờ, người hỗ trợ và thời điểm kiểm tra lại. Không đưa khóa dịch vụ, dữ liệu riêng hay thông tin thẻ vào minh chứng.

| Ngày và giờ | Mã việc và yêu cầu | Đã làm gì, tệp thay đổi | PR hoặc SHA BE | Phiên bản FE đã ghép | Kết quả, bằng chứng | Còn vướng và hạn |
| --- | --- | --- | --- | --- | --- | --- |
| 01/01/2027 (UTC+7) | Kiểm tra chung · BE-DH · A08, A09, H03-10 | [Rà soát sau merge](#hien-tai) | `7abc19e` | `e0b9385` | Kho có 129 SKU, lịch sử SKU 108 đọc được. Ảnh tải thử 201 và đọc lại 200. | Kiểm ghi kho từ FE và chứng từ TDA2-A-50. |
| 31/12/2026 (UTC+7) | Kiểm tra chung · BE-DH | [Sau khi ghép PR #38](#kiem-tra-3112) | `a6e655f` | `91af4a5` | PR #52 đạt 109 liên kết, 39 SKU, 9 sản phẩm. API kho đọc 129 SKU. | Bàn giao bước nạp theo máy và phân loại SKU chưa có ảnh riêng. |
| 30/12/2026 (UTC+7) | Kiểm tra chung · BE-DH · K06, A07, A08, A09 | [Đối chiếu sau merge](#kiem-tra-3012) | `4dd5d5a` | `77d0f7e` | Máy cũ 126 SKU, máy mới 129. Có 76 lệch màu và 27 lệch cờ bán. Kiểm API kho đạt 200. | Xác minh nâng cấp hai lần trên bản sao rồi bàn giao danh mục. |
| 25/12/2026 09:32 | BE-DH-1 · K06-01–11 và K06-13 | Model, migration, seed, API chi tiết và liên quan | b2c2a32 + thay đổi DH cục bộ | 81d3af7 + thay đổi DH cục bộ | Xem nhật ký dưới | Chờ ghép và duyệt, chưa tạo PR |
| 25/12/2026 · **Kiểm tra chung** | BE-DH-1, 2 · K06, A06 | Chi tiết `1728444`. Quản trị mẫu `47c9f3a` trên `f5429a9` | `7dcdc53` | `7954182` | 6/6 trên bản chung. 13/13 bài sản phẩm trên nhánh riêng | Duyệt A06, bàn giao sổ kho |
| 26/12/2026 23:37 UTC+7 | BE-DH-2 · A06-01 đến A06-11 | Triển khai lại 5 API quản trị mẫu từ develop `e1605db2de7b3ac21c73275c9789364c2b9a532e` trên `featurebe/duchuy-quanlysanpham` | Thay đổi cục bộ trên featurebe/duchuy-quanlysanpham, chờ cập nhật SHA sau khi commit. | Chưa ghép FE | A06 50/50, công khai 6/6. Xem bằng chứng bên dưới. | Chờ CH duyệt, MH đối chiếu quyền, ghép FE. A07 còn riêng. |
| 27/12/2026 · **Kiểm tra chung** | BE-DH-2, 6 · A06, H03-10 | Đối chiếu sau khi ghép ba PR backend | #14, #13 tại `14af319` | `41d2179` | Sản phẩm 50/50 và dịch vụ 39/39. Lỗi phiên ở AuthSessionTest | Đồng bộ ca locked với Minh Huy và ghép ghi kho với Công Huy |
| 27/12/2026 10:28 UTC+7 | BE-DH-2 · A07-01 đến A07-10 | CRUD biến thể theo mẫu trên `featurebe/duchuy-bienthe`, nền develop `70239881c47c91b313e42446e41b6451eda4491b` sau pull fast-forward | Thay đổi cục bộ, chờ SHA sau khi commit | Chưa ghép FE | 60/60 ca A07 đạt, 718 assertions | Chờ CH duyệt, MH kiểm tra lỗi phiên, phối hợp FE-DH-2 |
| 27/12/2026 · **Kiểm tra chung sau 6 PR** | BE-DH-1 đến BE-DH-6 · K06, A06, A07, A08, A09, H03-10 | [BE #14, #24 và nơi ghi lịch sử kho](#sau-6-pr) | `d6ff801` | `c274890` | 50 ca sản phẩm và 60 ca biến thể đạt. Luồng đơn còn ghi sổ riêng. | Chốt giao dịch với Công Huy, bổ sung ảnh và kho. |
| 27/12/2026 22:41 UTC+7 | BE-DH-3 · A08 phần 1/5 | [Đọc danh sách và chi tiết ảnh theo sản phẩm](../../api/app/Http/Controllers/Admin/ProductImageController.php) | Cục bộ trên nền `c64a506` | Chưa ghép FE | [13/13 ca ảnh, 208 assertions](../../api/tests/Feature/AdminProductImageTest.php), K06 6/6, A06 50/50, A07 60/60. Pint đạt 6 tệp. | Chưa triển khai ghi ảnh A08-01 đến A08-06. |
| 27/12/2026 22:55 UTC+7 | BE-DH-3 · A08 phần 2/5 | [Tải ảnh chung và ảnh SKU](../../api/app/Services/AdminProductImageService.php) | Cục bộ trên nền `eae548a` | Chưa ghép FE | [9/9 ca upload](../../api/tests/Feature/AdminProductImageUploadTest.php), tổng 138/138 ca liên quan | Chưa triển khai PATCH và DELETE. |
| 27/12/2026 23:08 UTC+7 | BE-DH-3 · A08 phần 3/5 | [Cập nhật ảnh và phạm vi SKU](../../api/app/Services/AdminProductImageService.php) | Cục bộ trên nền `fda4663` | Chưa ghép FE | [10/10 ca PATCH](../../api/tests/Feature/AdminProductImageUpdateTest.php), tổng 148/148 ca liên quan | Chưa triển khai DELETE. |
| 27/12/2026 23:15 UTC+7 | BE-DH-3 · A08 phần 4/5 | [Xóa ảnh theo sản phẩm](../../api/app/Services/AdminProductImageService.php) | Cục bộ trên nền `61cd6d8` | Chưa ghép FE | [12/12 ca DELETE](../../api/tests/Feature/AdminProductImageDeleteTest.php), tổng 160/160 ca liên quan | Dọn file lỗi cần đối soát theo log. |
| 27/12/2026 · BE-DH-3 | A08-01–06 · phần 5/5 | [Tự kiểm qua HTTP và MySQL](#dh-a08-5) | `featurebe/duchuy-hinhanh` đến `c8d9d4e` và test mới cục bộ | Chờ FE-DH-3 | 527/527 ca, Pint đạt | Bàn giao hợp đồng ảnh cho FE và đối chiếu nguồn tư vấn với Khang. |
| 28/12/2026 · [Tổng hợp từ mã và kiểm thử](#moc-2812) | BE-DH-3, 6 · A08, H03 | Đối chiếu sau BE #28 với FE #22. Xác nhận lỗi GD phụ thuộc image, API ảnh đã hoạt động trên bản dựng mới. | [#28](https://github.com/ThoKhang/CNM-be/pull/28) · `78d43c4` | FE `cdebafb` + sửa cục bộ | [Quản lý ảnh](../../api/app/Services/AdminProductImageService.php) qua 45 ca. Còn tích hợp sổ kho với đơn. | 29–30/12 bàn giao kho và kiểm hoàn tác. |
| 29/12/2026 · **Kiểm tra chung** | BE-DH-1 đến BE-DH-6 · rà soát | [ProductImageController.php](../../api/app/Http/Controllers/Admin/ProductImageController.php) · Đã có dữ liệu ảnh, seeder và API ảnh. Còn thiếu ánh xạ theo SKU, API quản lý tồn và ghép sổ kho. | [fe99596](https://github.com/ThoKhang/CNM-be/commit/fe9959600ddc2d364440930539d4f5fe98069aac) | [e2af8a5](https://github.com/ThoKhang/CNM/commit/e2af8a54a985834b8c74ed9f3afad81cc92cdab7) | [Kết quả kiểm tra](#hien-tai) · Pint đạt 268 tệp. PHPUnit đạt 644/644 test với 7.224 lần xác nhận trên MySQL tạm. | Gắn ảnh đã xác minh vào SKU, giao API kho và thống nhất sổ với Công Huy. 30/12 · ảnh và kho |
| 29/12/2026 · **Rà soát sau BE #44** | BE-DH-1 đến BE-DH-6 | Sổ kho đã được #42 sử dụng. API ảnh đã có, còn thiếu API quản trị tồn và ánh xạ ảnh theo SKU. | [96a3c46](https://github.com/ThoKhang/CNM-be/commit/96a3c46) | [2c1e769](https://github.com/ThoKhang/CNM/commit/2c1e769) | 211/211 ca của các lớp kiểm thử bên dưới đạt trên MySQL thử. [Chi tiết và cách kiểm](#hien-tai) | Chốt hợp đồng nhập và điều chỉnh với FE, kiểm số tồn cùng Công Huy, bàn giao nguồn cỡ cho Khang. |
| 29/12/2026 · BE-DH-4 phần 1/4 | A09-01, A09-05, A09-06, A09-07 | [Danh sách tồn kho theo SKU](../../api/app/Http/Controllers/Admin/InventoryController.php) | Cục bộ trên nền `c412581` | Chưa ghép FE | [14 ca A09](../../api/tests/Feature/AdminInventoryTest.php), 202 ca hồi quy và Pint 8 tệp đạt | Còn lịch sử và thao tác ghi kho. |
| 29/12/2026 · BE-DH-4 phần 2/4 | A09-04, A09-08 | [Lịch sử theo SKU](../../api/app/Http/Controllers/Admin/InventoryController.php) | Cục bộ trên nền `0bc4e12` | Chưa ghép FE | [10 ca lịch sử](../../api/tests/Feature/AdminInventoryHistoryTest.php), 66 ca hồi quy, Pint 6 tệp đạt | Còn nhập và điều chỉnh. |
| 29/12/2026 · BE-DH-4 phần 3/4 | A09-02, A09-03 | [Nhập và điều chỉnh kho](../../api/app/Services/Inventory/AdminInventoryService.php) | Cục bộ trên nền `a228a41` | Chưa ghép FE | [33 ca mới](../../api/tests/Feature/AdminInventoryMovementTest.php), 76 ca hồi quy, Pint 6 tệp đạt | Cần đối soát nếu mất phản hồi POST. |

### Tự kiểm nhập và điều chỉnh kho · BE-DH-4 phần 3/4

- [Hợp đồng POST](../08-hop-dong-api.md#nhập-và-điều-chỉnh-tồn-kho--be-dh-4--a09-02-và-a09-03). Mức thay đổi có dấu. SKU ngừng bán vẫn quản lý tồn. Khóa SKU bằng `lockForUpdate`, kiểm tra lại quyền admin, lưu tồn một lần và gọi `ghiBienDong` một lần trong cùng transaction. Không đổi service dùng chung hoặc nghiệp vụ đơn hàng.
- 109 ca đạt với 1.326 lần xác nhận trên MySQL tạm. Đã chặn lưu SKU và gây lỗi sau INSERT sổ kho, cả hai đều giữ nguyên tồn và số dòng lịch sử. Hồi quy gồm hai API đọc, dịch vụ ghi sổ, đặt đơn và cạnh tranh mua chiếc cuối.
- Thử riêng qua HTTP với hai phiên admin. Quan sát MySQL có hai truy vấn chờ khóa SKU 101. Tồn 1 nhập +5 và +4 thành 10. Hai lượt giảm 7 trả 201 và 409, còn 3. Khi `OrderInventory::change` giữ 1 trước, yêu cầu giảm 3 bị từ chối. Sau `release` trả 1, nhập thêm 5 thành 8. Đối chiếu đủ 6 dòng sổ liên tiếp. Đây là thử nghiệm gọi trực tiếp dịch vụ giữ và trả, chưa mô phỏng tải kéo dài hay lỗi mạng sau commit.

### Tự kiểm lịch sử tồn kho · BE-DH-4 phần 2/4

- [Hợp đồng GET và mẫu JSON](../08-hop-dong-api.md#lịch-sử-tồn-kho-theo-sku--be-dh-4--a09-04-và-a09-08). Đọc sổ `lich_su_ton_kho` theo mã biến thể. Đã kiểm tra cả bốn loại, dấu số lượng, bản ghi không có đơn hoặc người thao tác, thứ tự cùng giây và hai biên ngày Việt Nam. Số truy vấn không tăng khi đổi kích thước trang từ 2 lên 50.
- MySQL tạm và phiên admin HTTP. Tra mã hiển thị đơn hủy kết hợp `tra_hang` trả 200. Khoảng ngày đảo ngược trả 422. Tổng cộng 76 ca, 936 lần xác nhận, gồm 14 ca danh sách, 39 ca ghi sổ, 12 ca đặt đơn và 1 ca cạnh tranh mua chiếc cuối.

### Tự kiểm danh sách tồn kho · BE-DH-4 phần 1/4

- [Hợp đồng GET và mẫu dữ liệu](../08-hop-dong-api.md#danh-sách-tồn-kho-quản-trị--be-dh-4--a09-01-a09-05-a09-06-a09-07). Đọc trực tiếp `bien_the_san_pham.so_luong_ton`. Giữ SKU ngừng bán, dùng ngưỡng 3 của A02. Kiểm tra số truy vấn không tăng khi đổi kích thước trang từ 1 lên 50.
- MySQL 8.4.11 tạm và Laravel 13.48.0. Đã thử phiên admin qua HTTP với Origin `http://localhost:5173` theo cấu hình Compose. Tìm `den-m` kết hợp `sap_het` trả 200 với SKU 101. `per_page=51` trả 422. Bộ hồi quy gồm K06, A06, A07, A08, DashboardMailReplayTest và InventoryMovementServiceTest.

<a id="dh-a08-5"></a>

### BE-DH-3 · Tự kiểm phần 5/5 ngày 27/12/2026

Nền `develop` tại `c64a506`. Các commit gồm `eae548a` đọc ảnh, `fda4663` tải ảnh, `61cd6d8` sửa và gán SKU, `c8d9d4e` xóa. Thêm [ca hồi quy](../../api/tests/Feature/AdminProductImageDeleteTest.php) theo cùng một ảnh từ upload chung qua PATCH sang SKU 102 tới K06, sau đó DELETE và kiểm tra cả tệp lẫn thông tin ảnh.

**Môi trường.** Hai project Docker độc lập dùng cấu hình thử từ `compose.cart-test.yaml`, image development có GD và MySQL 8.4.11 trên tmpfs. Dùng `shop_xe_dap_test` riêng từng project. PHPUnit dùng cấu hình testing của repo. Apache thử HTTP dùng cổng 18138, phiên cookie Sanctum, `DatabaseSeeder` và `ProductDemoSeeder`.

| Kiểm tra | Kết quả |
| --- | --- |
| `php artisan route:list -v --path=admin/products` | Đủ 5 route ảnh, xác thực Sanctum, tài khoản hoạt động và quyền quản trị. |
| `php artisan test --log-junit /tmp/a08.xml` | 527/527 ca, 5.833 assertions. A08 đọc 13, tải 9, sửa 10, xóa và tích hợp 13, tổng 45 ca với 811 assertions. K06 6, A06 50, A07 60, dịch vụ kho 39 đều đạt. |
| `php vendor/bin/pint --test` và `php -l` | Pint đạt 208 tệp, cú pháp đạt 13 tệp PHP của nhánh. |
| Đối chiếu môi trường | Lần đầu gán cấu hình phiên và origin HTTP cho PHPUnit có 19 lỗi phiên. Chạy với cấu hình test chuẩn đạt 526/526 trước khi thêm ca mới, 527/527 sau khi thêm. |

**BE-DH-T1 qua HTTP.** Các đường dẫn sau dùng tiền tố `/api/v1/admin/products/11`. ID chỉ áp dụng cho lần thử này.

| Thao tác | Kết quả quan sát |
| --- | --- |
| GET và POST `/images` | Ban đầu 2 ảnh seed. Ba lô PNG chung, SKU 101 và SKU 102 trả 201 với mã 8–10, 11–12 và 13. GET từng ảnh trả 200, nội dung tải từ URL khớp từng byte. |
| PATCH `/images/{id}` | Chọn lần lượt 8, 11, 13, 12 làm ảnh chính. Ba nhóm chung, 101, 102 còn đúng các ảnh chính 8, 12, 13. Ảnh 9 đổi thứ tự thành 17. Ảnh 10 gắn SKU 101 rồi gửi `{"ma_bien_the":null}` để trở lại nhóm chung. |
| Kiểm tra từ chối | Tạo trùng SKU, POST/PATCH gắn SKU 103 của mẫu 12, PNG giả, tệp 5 MiB + 1 byte và lô 11 tệp đều trả 422. Đọc ảnh 10 từ mẫu 12 trả 404. Xóa mẫu 11 và SKU 101 đang liên kết trả 409. |
| K06 và DELETE | K06 trả ảnh chung 8 trước, 9 cuối, SKU 101 và 102 có ảnh đầu 12 và 13. Giá, tồn và trạng thái SKU giữ nguyên. Xóa ảnh phụ 9 và ảnh chính 8 trả 204, hai URL trả 404, nhóm chung còn ảnh phụ. |
| Hai phiên admin gửi song song | 5 cặp PATCH chọn ảnh 11 và 12, mỗi lượt SKU 101 còn một ảnh chính. Hai POST cùng SKU 102 trả 201, bốn ảnh mới có bốn thứ tự khác nhau. PATCH chọn 13 cùng lúc DELETE ảnh chính cũ, SKU 102 còn 13 làm ảnh chính. |
| Khởi động lại container API | MySQL có 9 dòng cho mẫu 11 gồm 2 seed và 7 upload. Storage có 7 file, cả 7 URL trả đúng byte. Ảnh chính cuối cùng của SKU 101 và 102 là 11 và 13. Kiểm tra restart cùng container, chưa thử thay mới container dùng volume lâu dài. |

**Bàn giao.** [Hợp đồng A08](../08-hop-dong-api.md#đọc-ảnh-quản-trị--be-dh-3--a08) hướng dẫn FE gửi `hinh_anh[]` từng phạm vi, chọn ảnh chính và sắp xếp bằng PATCH JSON, giữ URL seed của FE và URL upload do API trả. A08-02 sửa thông tin ảnh, thay tệp bằng thao tác tải mới và xóa cũ. Các thao tác ghi cùng khóa dòng sản phẩm trong giao dịch. Khi tải lỗi, dịch vụ dọn các tệp mới. Xóa tệp quản lý sau commit khi hết tham chiếu, cần đối soát cảnh báo nếu Storage không xóa được. PHPUnit đã thử lỗi ghi, lỗi xóa, rollback và tệp dùng chung. Cần phối hợp với Khang để rà lại URL hoặc ảnh đại diện đã đưa vào nguồn tư vấn sau khi đổi ảnh chính, gán lại SKU hoặc xóa ảnh.

### Bằng chứng tự kiểm A08 phần 4 · 27/12/2026

- [DELETE A08-03](../08-hop-dong-api.md#xóa-ảnh-quản-trị--be-dh-3--a08-03) trả 204 rỗng. Dùng cùng khóa sản phẩm với POST và PATCH, khóa ảnh thuộc sản phẩm rồi xóa bản ghi trong transaction. Tài liệu không bắt buộc luôn có ảnh chính nên giữ nguyên mọi cờ khác. K06 vẫn trả danh sách rỗng khi hết ảnh.
- Chỉ xử lý đường dẫn gốc đúng dạng `/storage/products/{productId}/{uuid}.{jpg|png|webp}`. Sau commit, kiểm tra tên file trong toàn bảng trên kết nối ghi để giữ cả tham chiếu từ SKU, sản phẩm khác hoặc URL tuyệt đối. Bỏ qua đường dẫn lạ, seed, URL ngoài và không đi qua liên kết tượng trưng. Không xóa thư mục.
- Nếu xử lý sau commit thất bại, ghi mã ảnh và file tương đối vào log Laravel, dự phòng bằng PHP error log. Khi đối soát cần kiểm tra lại tham chiếu trước khi dọn. Chưa có cơ chế thử lại tự động. Nếu tiến trình dừng ngay sau commit có thể còn file dư. Truy vấn theo tên file có thể quét bảng, ưu tiên giữ file khi gặp tên trùng.
- 12 ca DELETE dùng Storage giả lập, gồm rollback sau SQL DELETE và rollback transaction bên ngoài. Cả bộ A08 phần 1–4, K06, A06 và A07 đạt 160/160 với 2256 assertions. Pint đạt 5 file PHP.
- Kiểm tra thêm bằng hai phiên admin trên Apache, MySQL 8.4 và thư mục tạm có commit thật. Hai DELETE cùng ảnh trả 204 và 404. Khi chạy cùng thao tác đặt ảnh chính hoặc chuyển SKU, PATCH trả 200 nếu hoàn tất trước, 404 nếu ảnh đã xóa. GET bản ghi và file đã xóa trả 404, ảnh bên cạnh vẫn trả 200. Khi chặn xóa file, DELETE vẫn trả 204, bản ghi không còn, file còn và có cảnh báo. Đã thử cả trường hợp log Laravel mất quyền ghi.

### Bằng chứng tự kiểm A08 phần 3 · 27/12/2026

- A08-02, A08-04, A08-05 và A08-06 dùng [PATCH và JSON minh họa](../08-hop-dong-api.md#cập-nhật-ảnh-quản-trị--be-dh-3--a08-02-a08-04-a08-05-và-a08-06). A08-02 chưa quy định thay file. Chỉ cập nhật quan hệ SKU, cờ chính và thứ tự từng ảnh. Khi chuyển ảnh chính và bỏ qua cờ, giữ ảnh chính sẵn có ở đích, chỉ mang cờ theo nếu đích chưa có ảnh chính. Nguồn có thể không còn ảnh chính.
- POST và PATCH dùng chung transaction khóa sản phẩm trước, sau đó khóa SKU được gửi nếu có. PATCH khóa ảnh theo sản phẩm, xác định phạm vi đích, bỏ cờ chính cũ trước khi lưu ảnh đích. Giữ cột sinh, khóa duy nhất và khóa ngoại ghép. Chỉ lỗi 1062 của khóa ảnh chính trả 409. Đã ép lỗi MySQL sau khi bỏ cờ để kiểm tra rollback.
- Apache và MySQL 8.4 thử nghiệm độc lập. Hai phiên admin chạy 10 cặp PATCH cạnh tranh trên SKU 102 từ trạng thái chưa có ảnh chính, sau đó chạy PATCH cùng POST. Sau mỗi lượt có đúng một ảnh chính ở từng phạm vi chung, 101 và 102. Không gặp deadlock trong các lượt này.
- Chạy chung 148 ca với 2107 assertions đạt, gồm K06, A06, A07 và cả ba phần A08. Pint đạt 6 tệp. Một lần chạy riêng bộ upload có 1 ca lỗi, chưa xác định nguyên nhân. Chạy lại riêng 7 lần và chạy chung đều đạt.

### Bằng chứng tự kiểm A08 phần 2 · 27/12/2026

- A08-01 và A08-06 dùng [hợp đồng POST, ví dụ Postman và phản hồi 201](../08-hop-dong-api.md#tải-ảnh-quản-trị--be-dh-3--a08-01-và-a08-06). Chọn `hinh_anh[]`, mã SKU tùy chọn, thứ tự mặc định nối cuối từ 0 và chỉ chọn ảnh đầu làm ảnh chính nếu có yêu cầu. Mỗi SKU và nhóm ảnh chung có phạm vi riêng.
- [Form Request](../../api/app/Http/Requests/Admin/ProductImageStoreRequest.php) đối chiếu đuôi, MIME, kích thước, cấu trúc và giải mã bằng GD. Chọn 12 triệu pixel để hạn chế bộ nhớ khi giải mã từng ảnh. Docker bổ sung GD cho JPEG, PNG và WebP. Giới hạn PHP dùng chung trong image tăng từ 2 lên 5 MiB mỗi file và từ 8 lên 52 MiB mỗi POST, đủ 10 ảnh và phần đóng gói. Giữ `max_file_uploads=20` để API phát hiện vượt 10 ảnh.
- Giữ volume `uploads`. Compose chuẩn bị quyền ghi thư mục public khi khởi động, kể cả volume cũ. Docker chưa có `public/storage`, dùng Apache Alias chỉ cho `/storage/products/`, không cần tạo liên kết trên máy phát triển. Cần build lại API để áp dụng. DB lưu `/storage/products/{productId}/{uuid}.{ext}`. Model tạo URL bằng disk public theo `APP_URL`. Ảnh seed vẫn dùng origin FE.
- Validate cả lô rồi ghi file trước khi khóa. Transaction khóa dòng sản phẩm, kiểm tra lại SKU, tính thứ tự và đổi ảnh chính cùng lúc với việc thêm metadata. Giữ ràng buộc duy nhất của MySQL. Nếu ghi lỗi, chỉ xóa các đường dẫn mới đã theo dõi, gồm file ghi dở. Báo lỗi dọn dẹp riêng rồi chuyển lỗi ban đầu cho Laravel. Nếu tiến trình dừng đột ngột hoặc disk không cho xóa, file dư cần được đối soát.
- Docker development, Apache, MySQL 8.4 tạm và hai phiên admin độc lập. Hai POST đồng thời tới SKU 102 đều trả 201, bốn ảnh có thứ tự 0–3 và đúng một ảnh chính. Gửi 10 PNG đúng 5 MiB mỗi ảnh trả 201. GET ảnh đầu của từng lô trả 200 và khớp byte. File vượt 1 byte trả 422 tại `hinh_anh.0`, request 53 MiB trả 413.
- Chạy trên DB kiểm thử tách khỏi dữ liệu HTTP. Upload 9 ca với 166 assertions, đọc ảnh 13 ca, K06 6 ca, A06 50 ca và A07 60 ca đều đạt. Có kiểm tra Storage trả false, ném exception và lỗi khóa ngoại MySQL ở bản ghi thứ hai. Pint đạt 8 file PHP.

### Bằng chứng tự kiểm A08 phần 1 · 27/12/2026

- Đã gọi HTTP bằng phiên admin trên Laravel và MySQL 8.4 độc lập. Mẫu 11 có ảnh chung 688 và ảnh SKU 101 mã 689. Chi tiết 689 trả 200. Lọc SKU 102 trả danh sách rỗng. `per_page=51` trả 422, ảnh không tồn tại trả 404. Xem [hợp đồng và JSON](../08-hop-dong-api.md#đọc-ảnh-quản-trị--be-dh-3--a08).
- Hai truy vấn đều giới hạn theo quan hệ sản phẩm. Danh sách xếp ảnh chính trước rồi theo thứ tự hiển thị và ID tăng dần trên tất cả phạm vi đã lọc. Giữ nguyên cách K06 tách ảnh chung và ảnh SKU. Đã kiểm tra quyền, truy cập chéo mẫu và số truy vấn khi đổi kích thước trang.

### Bằng chứng tự kiểm A07 · 27/12/2026

- [Controller](../../api/app/Http/Controllers/Admin/ProductVariantController.php) dùng Sanctum, tài khoản hoạt động và quyền quản trị. GET và POST tại `/api/v1/admin/products/{product}/variants`, GET, PATCH và DELETE thêm `/{variant}`. ID sai mẫu trả 404. Danh sách gồm SKU ngừng bán, sắp ID tăng, mặc định 12 và tối đa 50 mỗi trang.
- [Validation](../../api/app/Http/Requests/Admin/ProductVariantWriteRequest.php) yêu cầu mã SKU, màu và giá khi tạo. SKU tối đa 80 ký tự, màu 60, khung và bánh 30, giữ dạng chuỗi như 27.5 hoặc 700C. Thiếu cỡ khi tạo dùng mặc định MySQL. Cỡ null hoặc rỗng quy về `khong_ap_dung` do schema NOT NULL. Giá nguyên từ 0 đến 99999999999999 VND, trạng thái boolean. Cấm ghi ID, tồn và trường ngoài phạm vi.
- [Service](../../api/app/Services/AdminProductVariantService.php) khóa dòng khi sửa/xóa. PATCH giữ trường bị bỏ qua. UNIQUE toàn bảng cho SKU phân biệt hoa thường kể cả SKU ngừng bán, UNIQUE theo mẫu + màu + khung + bánh theo collation MySQL. Xung đột hai khóa trả 422. DELETE trả 204 nếu tồn 0 và không tham chiếu, 409 nếu còn tồn hoặc có giỏ, chi tiết đơn, ảnh hay lịch sử kho. Ngừng bán bằng PATCH riêng. Không có cột giữ hàng riêng. Không sửa snapshot, ghi kho hoặc thay đổi schema.
- Docker Compose thử `dh-a07-271226-1022`, MySQL 8.4.11 trên tmpfs riêng, `shop_xe_dap_test` và `shop_test`. Dùng image development build theo lock hiện tại vì image thử cũ thiếu Socialite. `php artisan route:list --path=admin/products` có 5 route A06 và 5 route A07. [AdminProductVariantTest](../../api/tests/Feature/AdminProductVariantTest.php) chạy bằng `php artisan test --filter=ProductVariant` đạt 60/60, gồm kiểm số truy vấn trang 1 và 4 dòng, rollback khi phát sinh lỗi sau cập nhật và giữ nguyên dữ liệu liên kết. PHP lint và Pint đạt 8 tệp.
- Hồi quy riêng A06 50/50, K06 6/6, InventoryMovementServiceTest 39/39, CartTest 21/21. `php artisan test` trước thay đổi 284/286 đạt, 2652 assertions. Sau thay đổi 344/346 đạt, 3370 assertions, không bỏ qua. Hai lỗi có sẵn tại AuthSessionTest dòng 152 và 182 do thiếu request_id. Chưa chạy hai yêu cầu tạo biến thể đồng thời hay ghép giao diện. Chờ xác nhận của người duyệt.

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
| A08-06, A09-01 · 01/01/2027 | Upload ảnh thử và đọc tồn qua API | Ảnh đúng SKU, danh sách phân trang | Ảnh hiển thị sau cấu hình đúng cổng, 129 SKU | Đạt API, chờ FE kho | [Kiểm tra chung](#hien-tai) |
| A08-06 · 31/12/2026 | Nạp ProductImageSeeder hai lần trên DB thử | Giữ số liên kết, không nhân bản | 109 liên kết sau hai lần, máy phát triển chưa nạp lúc kiểm | Đạt cơ chế gán ảnh | [Kết quả chung](#kiem-tra-3112) |
| BE-DH-T1 · 25/12 | MySQL 8.4.11, test_schema_constraints | Chặn SKU trùng, ảnh sai mẫu và hai ảnh chính | MySQL trả lần lượt 1062, 1452, 1062 | Đạt tự kiểm | [ProductTest](../../api/tests/Feature/ProductTest.php) |
| BE-DH-T2 | — | — | — | Chưa chạy | — |
| BE-DH-T3 | — | — | — | Chưa chạy | — |
| BE-DH-T4 | — | — | — | Chưa chạy | — |
| BE-DH-2 · A06 riêng · 25/12/2026 | Chạy `AdminProductTest` và `ProductTest` tại `f5429a9` trên MySQL thử | Phân quyền, CRUD, kiểm liên kết, danh sách công khai | 7 bài quản trị và 6 bài công khai đạt, 364 lần kiểm tra | Đạt trên nhánh riêng | [AdminProductTest](https://github.com/ThoKhang/CNM-be/blob/f5429a9b357f4d8bb1152c779016c3ee649f14ce/api/tests/Feature/AdminProductTest.php) |
| BE-DH-2 · 27/12/2026 | Admin thực hiện CRUD trên DB thử | Đúng mã HTTP, không còn mẫu sau xóa | 201, 200, 200, 204, 404. Bài tự động đạt 50/50 trên develop | Đạt ở API | [AdminProductTest](../../api/tests/Feature/AdminProductTest.php) |
| BE-DH-6 · 27/12/2026 | Chạy InventoryMovementServiceTest trên MySQL riêng | Kiểm tra giao dịch và ghi lặp | Đạt 39/39 ở dịch vụ. Chưa kiểm đơn thật | Đạt ở dịch vụ | [Kiểm thử kho](../../api/tests/Feature/InventoryMovementServiceTest.php) |
| BE-DH-2 · sau 6 PR · 27/12/2026 | Chạy AdminProductTest và AdminProductVariantTest trong bộ MySQL thử | Kiểm tra quan hệ, mã SKU, tổ hợp và điều kiện xóa | 50/50 sản phẩm, 60/60 biến thể | Đạt phần API, còn ghép UI biến thể | [Kiểm thử biến thể](../../api/tests/Feature/AdminProductVariantTest.php) |
| BE-DH-T1 · ảnh · 28/12/2026 | Đăng ảnh PNG, tải qua Apache, đặt ảnh chính rồi xóa trên DB thử | Đọc lại đúng tệp và API công khai thay đổi theo thao tác | 201, đọc đúng byte, PATCH 200, DELETE 204. Ảnh từ 1 về 0 | Đạt khi có GD | [Kiểm thử tải ảnh](../../api/tests/Feature/AdminProductImageUploadTest.php) |
| Nạp ảnh · 29/12 | Kiểm tra DB có 36 sản phẩm và 5 xe demo sau seed | Có liên kết và bìa | 179 ảnh danh mục cộng 5 ảnh demo, 41 bìa | **Đạt trên DB thử** | [ProductImageSeeder.php](../../api/database/seeders/ProductImageSeeder.php) · [Mốc kiểm tra](#hien-tai) |
| Ảnh biến thể · 29/12 | Đếm bản ghi gắn SKU | Có ảnh cho các màu đã xác minh | 0 ảnh gắn SKU trên tổng 126 SKU | **Thiếu** | [ProductImageSeeder.php](../../api/database/seeders/ProductImageSeeder.php) · [Mốc kiểm tra](#hien-tai) |
| Giữ và trả · 29/12 | Đối chiếu lịch sử khi mua rồi hủy lặp | Hai biến động | 4 → 3 → 4, một giữ và một trả | **Đạt tuần tự** | [OrderInventory.php](../../api/app/Services/Orders/OrderInventory.php) · [Mốc kiểm tra](#hien-tai) |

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


## BE-DH-3 · Catalog JPG cho K06 và A08

Trên Docker local, chạy từ CNM-be sau migration. Máy có đủ 36 mẫu chỉ chạy lệnh thứ hai.

```powershell
docker compose exec api php artisan db:seed --class=ShopCatalogSeeder
docker compose exec api php artisan db:seed --class=ProductImageSeeder
```

179 JPEG cho 36 mẫu trong `api/public/catalog/{slug}/{slug}_imgN.jpg`. img1 là toàn cảnh, sau đó là góc khác và chi tiết. Đánh số liên tục từ 1. Khi bổ sung hãy cập nhật [danh sách nguồn, thứ tự và SHA-256](../../api/database/seeders/data/images.csv). Seeder đọc file trong repo, kiểm tra hash rồi đồng bộ trong transaction. Giữ bản sao bảng hinh_anh_san_pham trước khi chuyển bộ. Chỉ những đường dẫn thuộc danh sách legacy-images.txt mới được thay thế hoặc loại bỏ. Ảnh cũ gắn SKU thiếu ánh xạ sẽ khiến giao dịch dừng. Chạy lại phục hồi ảnh seed bị xóa nếu còn trong danh sách.

Giới hạn khi chuyển bộ cũ: JPEG trùng đường dẫn được giữ theo vị trí, nên ID có thể đại diện nội dung mới. Ảnh bìa cũ ở vị trí mặc định được coi là lựa chọn của seed. Hai ảnh Domane số 2 và 5 trùng byte. Bộ ảnh dùng theo thư mục do người cung cấp phân loại.

MySQL local có 42 sản phẩm, 127 SKU. Từ 140 ảnh catalog lên 179, giữ 7 ảnh ngoài bộ. Chạy hai lần cho kết quả giống nhau. HTTP và kiểm tra byte đạt 179/179. Gallery và zoom đạt 10 mẫu ở 1280 và 390 px. PHPUnit MySQL riêng đạt 598 test, 6735 assertions với image dev. Pint đạt 4 file. FE build, lint và 127 test đạt.

| Sản phẩm | Nguồn | Repo | DB | HTTP 200 |
|---|---:|---:|---:|---:|
| CamelBak Podium 24oz | 4 | 4 | 4 | 4 |
| CamelBak Podium Chill 21oz | 4 | 4 | 4 | 4 |
| CamelBak Podium Dirt Series 21oz | 4 | 4 | 4 | 4 |
| Cannondale Quick 3 | 8 | 8 | 8 | 8 |
| Cannondale Topstone 4 | 6 | 6 | 6 | 6 |
| Cannondale Trail 5 | 6 | 6 | 6 | 6 |
| Giant Contend 3 | 5 | 5 | 5 | 5 |
| Giant Defy Advanced 2 | 3 | 3 | 3 | 3 |
| Giant Escape 3 | 7 | 7 | 7 | 7 |
| Giant FastRoad AR 2 | 6 | 6 | 6 | 6 |
| Giant Fathom 2 | 3 | 3 | 3 | 3 |
| Giant Revolt 2 | 3 | 3 | 3 | 3 |
| Giant Revolt Advanced 2 | 5 | 5 | 5 | 5 |
| Giant Revolt X Advanced Pro 2 | 9 | 9 | 9 | 9 |
| Giant Roam 2 Disc | 11 | 11 | 11 | 11 |
| Giant Stance | 8 | 8 | 8 | 8 |
| Giant Talon 2 | 6 | 6 | 6 | 6 |
| Giant TCR Advanced 2 KOM | 7 | 7 | 7 | 7 |
| Giro Fixture Mips II | 4 | 4 | 4 | 4 |
| Giro Register Mips II | 4 | 4 | 4 | 4 |
| Giro Syntax Mips | 4 | 4 | 4 | 4 |
| Lezyne Hecto Drive 500XL | 2 | 2 | 2 | 2 |
| Lezyne KTV Drive Pro+ Rear | 3 | 3 | 3 | 3 |
| Lezyne Lite Drive 1200+ | 3 | 3 | 3 | 3 |
| Lezyne Macro Floor Drive ABS | 4 | 4 | 4 | 4 |
| Lezyne Pocket Drive | 4 | 4 | 4 | 4 |
| Lezyne Pressure Drive | 4 | 4 | 4 | 4 |
| Specialized Allez Sport | 3 | 3 | 3 | 3 |
| Specialized Diverge E5 | 3 | 3 | 3 | 3 |
| Specialized Rockhopper Sport 29 | 4 | 4 | 4 | 4 |
| Specialized Sirrus 2.0 | 4 | 4 | 4 | 4 |
| Specialized Tarmac SL8 Comp | 5 | 5 | 5 | 5 |
| Trek Checkpoint ALR 5 Gen 3 | 4 | 4 | 4 | 4 |
| Trek Domane AL 2 Gen 4 | 5 | 5 | 5 | 5 |
| Trek FX 2 Gen 4 | 5 | 5 | 5 | 5 |
| Trek Marlin 5 Gen 3 | 9 | 9 | 9 | 9 |
