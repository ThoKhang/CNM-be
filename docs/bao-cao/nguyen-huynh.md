# BE-NH · Nguyễn Huỳnh

**API phân loại, tìm SKU và tổng hợp dashboard**  
Backend · Laravel và MySQL · CNM-be · Nhóm 7ae · Giao việc dự kiến ngày 19/12/2026

[Mục lục repo](../README.md) · [Phiếu FE của Nguyễn Huỳnh](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/nguyen-huynh.md) · [Phân công](../04-phan-cong.md) · [Bảng kiểm](../07-bang-kiem-yeu-cau.md) · [API](../08-hop-dong-api.md)

| Trường theo dõi | Ghi nhận |
| --- | --- |
| Trạng thái | **[Rà soát 01/01/2027](#hien-tai)** · Giữ kết quả thống kê đúng theo ngày Việt Nam và đối chiếu giao dịch với Quốc. |
| Người duyệt đề xuất | Trương Đức Huy (DH) |
| Tên dùng trên nhánh | `nguyenhuynh` |
| Nhánh BE mẫu | `featurebe/nguyenhuynh-timkiem` |
| Commit và tiêu đề PR mẫu | `featurebe/nguyenhuynh-timkiem: Lọc màu và giá trên cùng một SKU` |
| Giờ dự kiến | 22 giờ BE ở mức cơ sở, tổng hai repo 44–58 giờ |
| Phối hợp trong buổi tới | Quốc đối chiếu thu và hoàn, Công Huy xác nhận ngày giao, Đức Huy và Khang đối chiếu SKU. |
| Mốc cuối | Tự kiểm và cập nhật phiếu trước 05/01/2027, duyệt 06/01, chốt bản nộp 07/01 |

<a id="hien-tai"></a>

## Việc cần làm sau khi ghép develop · 01/01/2027

[FE e0b9385](https://github.com/ThoKhang/CNM/commit/e0b93853d9c9f4d801f4c1e334b291a5affc5b61) · [BE 7abc19e](https://github.com/ThoKhang/CNM-be/commit/7abc19e7396639df264a9ea04dc8730cc0477de1) · [Sáu mã việc BE](#pham-vi) · [Nhật ký và minh chứng](#bao-cao)

**Ước tính chung hai repo · 50/50 mục có luồng chính · 100%.** A02-12 đã được sửa. Còn kiểm tra tích hợp và đối chiếu số liệu trước khi duyệt. Mỗi mục hoàn thành một phần được tính 0,5 điểm. Mức này phản ánh tiến độ kỹ thuật. Nhóm vẫn cần nghiệm thu trên bản demo.

### Đã hoàn thành và kiểm tra

API danh mục, thương hiệu, trang chủ, tìm kiếm và dashboard đã hoạt động. Lần kiểm này `GET /api/v1/admin/dashboard` nhận khoảng 366 ngày, từ chối 367 ngày. FE #44 đã hiển thị đúng lỗi. Có kiểm thử tự động đối chiếu thu, hoàn khác kỳ. Không có thay đổi BE mới mang tên nhánh Huỳnh ở đợt ghép này.

Bản BE đã ghép đạt 1.237/1.237 kiểm thử Unit và Feature, cùng 4/4 kiểm thử tích hợp trên MySQL tạm.

### Lỗi hiện tại và việc chưa hoàn thành

**Chưa phát hiện lỗi mới trong API đã thử.** Cần đối chiếu cùng một bộ giao dịch trên dashboard và báo cáo thanh toán sau BE #62, đặc biệt lúc khoản hoàn bị đảo và quanh nửa đêm. Lỗi thời gian của đánh giá và nhật ký thư được giao cho Châu.

### Thứ tự xử lý đề xuất

1. **BE-NH-5 · 01–02/01.** Dùng [AdminDashboard](../../api/app/Services/AdminDashboard.php) và [bài đối chiếu thu hoàn](../../api/tests/Feature/ThanhToan/BoDoiChieuThuHoanTest.php). Cho thu ngày A, hoàn ngày B rồi mô phỏng hoàn thành công chuyển thất bại. So `tong_thu`, `tong_hoan`, `thuc_thu` giữa `/api/v1/admin/dashboard` và `/api/v1/admin/payments/summary` với cùng `tu_ngay`, `den_ngay`. Kiểm từng ngày, cả kỳ và tổng biểu đồ.
2. Nếu lệch, xác định chỉ tiêu dựa trên ngày đặt, ngày giao hay ngày thu và hoàn. So hai mốc đầu ngày ở `Asia/Ho_Chi_Minh` đổi sang UTC. Dùng điều kiện từ đầu kỳ đến trước đầu ngày sau kỳ. Kiểm trước và sau 00:00, ngày không có giao dịch và sự kiện cũ gửi lại. Chỉ sửa tầng tổng hợp khi có ca tái hiện.
3. **BE-NH-1 đến 4 và 6 · 03–04/01.** Kiểm trạng thái ẩn của danh mục và hãng, dữ liệu nổi bật, tìm `DH01-DEN-` và `DH01-DEN-M-275`. Bộ lọc màu, giá, cỡ phải cùng khớp một biến thể. So mã trả về với Đức Huy và Khang, chatbot cần hỏi lại nếu mã chưa đủ để xác định duy nhất.

### Cách kiểm lại và điều kiện bàn giao

Từ `CNM-be`, chạy nhóm kiểm thử trên MySQL tạm của Compose. Dòng cuối chỉ dừng môi trường thử riêng của phiếu này.

```powershell
docker compose -p kt0101nh -f compose.cart-test.yaml run --rm --build api php artisan test --filter "HomeCatalogTest|ProductListingTest|ShoppingCatalogColorTest|BoDoiChieuThuHoanTest|DashboardMailReplayTest"
docker compose -p kt0101nh -f compose.cart-test.yaml down
```

Ghi riêng A, B, toàn kỳ, mốc giờ, số thu, hoàn, ròng và số đơn. Đính kèm kết quả đối chiếu sau khi phát lại sự kiện cùng mã, không cộng lặp.

Trước 05/01, bổ sung vào [nhật ký](#bao-cao) mã việc, SHA hai repo, kết quả thực tế, bằng chứng đã che dữ liệu và việc còn vướng. Khi duyệt ngày 06/01, chạy lại ca trọng tâm trên bản dự kiến chốt 07/01. Đề xuất dành 08–10/01 cho diễn tập và kiểm tra lại lỗi phát sinh.

---

> **Lịch sử đến 31/12/2026.** Các phần bên dưới ghi nhận từng phiên bản cũ. Dùng [việc sau merge ngày 01/01](#hien-tai) để chọn việc tiếp theo hoặc mở [bảng phân công đã cập nhật](#pham-vi).

<a id="kiem-tra-3112"></a>

## Giữ đúng số liệu theo kỳ và hỗ trợ kiểm tra A02-12 · 31/12/2026

**Kiểm tra chung trên develop** · [FE 91af4a5](https://github.com/ThoKhang/CNM/commit/91af4a59e3d78cc9103d9beb3c3479f73478a52c) · [BE a6e655f](https://github.com/ThoKhang/CNM-be/commit/a6e655f085c46e37d5db46f7a15f3978d36444bd) · [Sáu mã việc BE](#pham-vi) · [Nhật ký](#bao-cao)

**Ước tính chung FE và BE · 99,0%**. Trong 50 yêu cầu có 49 mục đã có luồng chính, 1 mục một phần và 0 mục chưa tích hợp. Mỗi mục một phần tính 0,5 điểm. Đây là kết quả rà soát kỹ thuật, chưa thay thế nghiệm thu.

**Còn một phần** · A02-12.

### Đã hoàn thành và kiểm chứng

- [x] Đã có danh mục, hãng, sản phẩm, tìm kiếm, dữ liệu trang chủ và [AdminDashboard](../../api/app/Services/AdminDashboard.php). Đã kiểm GET dashboard bằng tài khoản admin.
- [x] Từ 01/01/2025 đến 01/01/2026 nhận 200. Đến 02/01/2026 nhận 422 với thông báo tối đa 366 ngày. Kiểm thử [thu và hoàn khác kỳ](../../api/tests/Feature/ThanhToan/BoDoiChieuThuHoanTest.php) đạt.

### Lỗi và việc chưa hoàn thành

Chưa tái hiện sai số hoặc lỗi chặn ở API dashboard. Đầu việc A02-12 còn ở chỗ FE đặt thông báo. Cần bảo vệ cách tính ngày giao, thu và hoàn khi ghép cập nhật từ Công Huy và Quốc.

### Các bước xử lý

1. **BE-NH-5.** Lưu mẫu 200 và 422 đã che dữ liệu của `GET /api/v1/admin/dashboard` với `tu_ngay`, `den_ngay` nêu trên. Bổ sung kiểm tra từ ngày lớn hơn đến ngày, ngày trùng nhau và biên nửa đêm theo giờ Việt Nam. Giao đúng trường lỗi cho FE.

2. Đối chiếu một lần thu ở ngày A, hoàn thành công ở ngày B và khoảng gộp A–B. Số thu ròng phải khớp từng điểm biểu đồ, hoàn đang chờ chưa trừ tiền và phát lại webhook không cộng đôi. Đối chiếu ngày giao bằng trạng thái `da_giao`.

3. **BE-NH-3 và 6.** Dùng [ProductCatalog](../../api/app/Services/ProductCatalog.php) kiểm tra cùng SKU thỏa màu, cỡ, giá và trạng thái bán. So tiền tố `DH01-DEN-` với mã đầy đủ. Bàn giao danh sách mã hợp lệ để Khang phân biệt tìm gần đúng với tra tồn từng mã.

### Kiểm tra lại và báo cáo

Kèm tham số ngày, tổng dashboard, giao dịch thu và hoàn đã ẩn định danh. Chốt A02-12 cùng FE sau khi nhập lại kỳ hợp lệ thành công.

Tại `CNM-be`, chạy nhóm kiểm thử trên MySQL tạm riêng. Lệnh `down` cuối chỉ dọn môi trường thử này.

```powershell
docker compose -p velo7nhcheck -f compose.cart-test.yaml run --rm --build -T api php artisan test --filter="HomeCatalogTest|ProductListingTest|BoDoiChieuThuHoanTest|DashboardMailReplayTest"
docker compose -p velo7nhcheck -f compose.cart-test.yaml down
```

Ghi thêm vào [nhật ký](#bao-cao) mã việc, PR hoặc SHA hai repo, dữ liệu thử, kết quả mong đợi và thực tế, minh chứng đã che thông tin riêng và phần còn vướng. Chỉ tự xác nhận các ca đã chạy.

---

<a id="kiem-tra-3012"></a>

## Lịch sử rà soát develop · 30/12/2026

> Các số liệu và ô việc dưới đây thuộc lần kiểm tra trước. Dùng [kết quả sau khi ghép PR #38](#hien-tai) để xác định việc cần làm tiếp.

**Bản đã kiểm tra** · [FE 77d0f7e](https://github.com/ThoKhang/CNM/commit/77d0f7e91b0fcb96ca27398dfc5bda34e287bf02) · [BE 4dd5d5a](https://github.com/ThoKhang/CNM-be/commit/4dd5d5ab4edd21fd49f76081e5abbb1ff9d9d828) · [Phạm vi](#pham-vi) · [Ghi kết quả](#bao-cao)

**Kết quả đã ghi nhận** · Trang chủ, danh mục, thương hiệu và thống kê đã có API. [BE #48](https://github.com/ThoKhang/CNM-be/pull/48) bổ sung biên bản và ảnh. Chưa ghi nhận sai số doanh thu trên giao dịch thật vì chưa có lượt thu và hoàn Sandbox trong đợt này.

**Tiến độ chung của Nguyễn Huỳnh ở hai repo** · 47/50 mục có luồng chính, 3 mục làm một phần, 0 mục thiếu tích hợp. Ước tính **97,0%** khi mỗi mục một phần tính 0,5 điểm. Đây là số liệu rà soát kỹ thuật, chưa có xác nhận nghiệm thu.

- Đang làm hoặc còn phải kiểm chứng · A02-01, A02-10, A02-12.

### 1. Đối chiếu doanh thu trên cùng bộ giao dịch · A02-01, A02-10

- [ ] Xem [biên bản #48](nh/ban-giao-30-12.md) trước khi thử lại. Các số cũ đến từ đơn mô phỏng. Chuẩn bị giao dịch thử với Quốc, ghi mã tham chiếu đã che, thời điểm thu, thời điểm hoàn xong, số tiền và trạng thái cuối.
- [ ] Kiểm [AdminDashboard](../../api/app/Services/AdminDashboard.php) và [BaoCaoThanhToan](../../api/app/Services/ThanhToan/BaoCaoThanhToan.php). Dùng `Asia/Ho_Chi_Minh` và khoảng từ đầu ngày đến trước đầu ngày kế tiếp sau ngày kết thúc. Thu đã chốt theo `thoi_gian_thanh_toan`, hoàn thành công theo `ngay_hoan_tat`. Tránh trừ lại khoản hoàn ở kỳ thu.
- [ ] Chạy `GET /api/v1/admin/dashboard` cho từng ngày và cả kỳ. Với mẫu thu 1.500.000 ₫ lúc 23 giờ 59, hoàn 200.000 ₫ sau nửa đêm, kỳ sau có thể âm và cả hai ngày còn 1.300.000 ₫. Thêm giao dịch chưa chốt, hoàn đang chờ, thất bại và webhook lặp. Đối chiếu tổng các ngày với tổng kỳ, số thu chốt và số hoàn đã hoàn tất. Nếu lệch, truy từng mã giao dịch rồi kiểm điều kiện thời gian và phép nối gây nhân dòng.

### 2. Biên ngày và lượng bán · A02-12, K04

- [ ] Thử `tu_ngay=2025-01-01` với `den_ngay=2026-01-01` và `2026-01-02`. Kỳ 366 ngày cần 200, 367 ngày cần 422 đúng trường `den_ngay`. Bổ sung ca đảo ngày và kiểm khách thường bị từ chối.
- [ ] Cùng Công Huy tạo hai mốc lịch sử đã giao cho một đơn thử và một đơn đang chờ. Lấy lần giao đầu, kiểm không đếm đôi số lượng và không tính đơn chờ vào bán chạy. So kết quả giữa trang chủ và dashboard khi dùng cùng khoảng dữ liệu.

### 3. Kiểm tìm kiếm sau #49 · K05

- [ ] [ProductCatalog](../../api/app/Services/ProductCatalog.php) tìm `GET /api/v1/products?q=DH01-DEN-` đã trả Đi Học 01. Gửi Khang kết quả theo tiền tố, mã đầy đủ và trạng thái còn hàng. So cùng tập SKU trước khi xếp hạng chat. Kiểm bộ lọc màu, khung, bánh và giá phải cùng đúng trên một biến thể đang bán. Thử tắt SKU rẻ nhất và đo lại giá thấp nhất.

### Kiểm tra và bàn giao BE-NH

Chạy trong `CNM-be` với Docker. [Cấu hình kiểm thử](../../compose.cart-test.yaml) dùng MySQL tạm riêng. Lưu kết quả trước khi dừng môi trường thử.

```powershell
docker compose -p kiemnh3012 -f compose.cart-test.yaml run --rm --build api php artisan test --filter='HomeCatalogTest|ProductListingTest|AdminTaxonomyTest|DashboardMailReplayTest'
docker compose -p kiemnh3012 -f compose.cart-test.yaml down
```

Ghi bảng ba kỳ, kết quả 366 và 367 ngày, số dòng và tập SKU trước và sau đổi cờ bán. Nếu cần thêm bài hồi quy, mở rộng [DashboardMailReplayTest](../../api/tests/Feature/ThanhToan/DashboardMailReplayTest.php) và [ProductListingTest](../../api/tests/Feature/ProductListingTest.php).

Ghi thêm một dòng vào [nhật ký](#bao-cao) với mã yêu cầu, PR hoặc SHA hai repo, ca đạt và ca còn lỗi. Che dữ liệu cá nhân, khóa và thông tin phiên. Theo B05, nếu có thêm thư viện hoặc tài sản, ghi nguồn và cập nhật hướng dẫn cài đặt trong PR.

---

> **Lịch sử trước lần kiểm tra này** · Các ghi chú dưới đây phản ánh phiên bản tại thời điểm ghi. Dùng [kết quả mới nhất](#hien-tai) để xác định thứ tự xử lý.

<a id="ra-soat-2912"></a>

## Sau khi ghép BE #44 · 29/12/2026

**Bản develop** · FE [2c1e769](https://github.com/ThoKhang/CNM/commit/2c1e769) · BE [96a3c46](https://github.com/ThoKhang/CNM-be/commit/96a3c46) · [Sáu mã việc](#pham-vi) · [Ca tự kiểm](#tu-kiem) · [Nhật ký](#bao-cao)

| Đã xong chức năng chính | Còn một phần hoặc chờ kiểm chứng | Chưa có bản tích hợp hoặc bằng chứng |
|---|---|---|
| `BE-NH-1`, `BE-NH-2`, `BE-NH-3`, `BE-NH-4` | `BE-NH-5`, `BE-NH-6` | — |

**Đã làm và kiểm chứng.** Đã có cây danh mục, quản lý thương hiệu, truy vấn sản phẩm, trang chủ và tổng quan quản trị. [CatalogSearch.php](../../api/app/Services/Chat/CatalogSearch.php) đã gọi `ProductCatalog::candidateVariants`. AdminTaxonomy đạt 3/3, ProductListing 5/5, HomeCatalog 3/3 và DashboardMailReplay 2/2.

**Lỗi và phần chưa hoàn thành.** Chưa thấy lỗi mới ở các bài đã chạy. Cần kiểm toàn bộ A02 và đo thời gian truy vấn với nhiều SKU. Báo cáo giao dịch theo UTC và dashboard theo giờ Việt Nam có thể khác ngày nếu đem so trực tiếp.

### Việc cần làm tiếp

1. **30/12 · Kiểm đúng một biến thể.** Với [ProductCatalog.php](../../api/app/Services/ProductCatalog.php) tạo một mẫu chỉ có đen M và trắng L. Tìm đen L phải rỗng. Tắt một SKU, kiểm giá thấp nhất, tồn và thẻ chat. Nếu sai, áp các điều kiện trên cùng truy vấn biến thể, tránh kiểm từng thuộc tính ở các SKU khác nhau.
2. So `/products` với kết quả gợi ý của Khang trên cùng điều kiện và dữ liệu. Ghi số truy vấn, thời gian và kích thước tập thử. Nếu truy vấn tăng theo từng xe, kiểm cách nạp trước quan hệ và kế hoạch truy vấn trước khi thay chỉ mục.
3. **31/12–02/01 · Đối soát.** Trong [AdminDashboard.php](../../api/app/Services/AdminDashboard.php) và [BaoCaoThanhToan.php](../../api/app/Services/ThanhToan/BaoCaoThanhToan.php), dùng khoảng từ đầu ngày tới trước đầu ngày tiếp theo theo giờ Việt Nam, đổi mốc sang UTC một lần. Tách thu chốt theo `thoi_gian_thanh_toan` và hoàn thành công theo `ngay_hoan_tat`. Đơn giao dùng lịch sử đã giao.
4. Thử thu 23 giờ 59, hoàn 0 giờ 01 hôm sau, thu muộn chưa chốt, sự kiện lặp và kỳ rỗng. Nếu tổng tăng sau phát lại, kiểm số dòng khi nối bảng và nhóm theo giao dịch trước khi tính tổng.

### Kiểm tra trước khi báo hoàn thành

26/26 ca của các lớp kiểm thử bên dưới đạt trên MySQL thử. Chạy từ `CNM-be` với Docker. Lệnh dùng MySQL thử riêng.

```powershell
docker compose -p phieunh44 -f compose.cart-test.yaml run --rm -T --build api php artisan test --filter="AdminTaxonomyTest|ProductListingTest|HomeCatalogTest|DashboardMailReplayTest|ShoppingRankingTest"
docker compose -p phieunh44 -f compose.cart-test.yaml down
```

**Điều kiện đạt.** Gửi bảng 13 mục A02 cho FE, gồm múi giờ, thời gian đầu và cuối, số gốc và kết quả API. Phát lại không đổi tổng. Báo riêng số đo truy vấn trên dữ liệu mẫu.

Ghi kết quả thực tế vào [nhật ký](#bao-cao) kèm hai mã commit và bằng chứng đã che dữ liệu. Gửi bản thảo cho Châu ngày 31/12, hoàn tất tự kiểm trước 05/01/2027, duyệt chéo 06/01 và chốt nội bộ 07/01.

> **Lịch sử trước BE #44.** Các nhận xét và việc dự kiến trong những lần rà soát bên dưới phản ánh phiên bản khi đó. Dùng [mục hiện tại](#hien-tai) và [sáu mã việc đã cập nhật](#pham-vi) để giao việc tiếp.

## Lịch sử rà soát ngày 29/12/2026 trước BE #44

[Việc được giao](#pham-vi) · [Ca tự kiểm](#tu-kiem) · [Báo cáo và kiểm thử](#bao-cao) · [Cách chạy lại](../04-phan-cong.md#chay-lai)

**Việc dự kiến ở mốc cũ** · Kiểm kỳ báo cáo, hoàn tiền và bàn giao truy vấn SKU cho tư vấn. **Mốc phối hợp dự kiến** · 30/12 · lọc, 31/12 · số liệu.

| Phần rà soát | Kết quả |
| --- | --- |
| Đã thực hiện và kiểm tra | HomeController và ProductCatalog đã hoạt động. Bản `fe99596` trả bốn nhóm xe thay cho việc lấy đầu danh sách chữ cái vốn đưa Bình nước, Bơm xe và Đèn xe lên đầu. Dữ liệu thử gồm 29 xe và 12 phụ kiện. |
| Lỗi hoặc phần chưa đủ bằng chứng | Thống kê đã trả kết quả. Một đơn chưa ghi doanh thu chưa đủ để kiểm tra quy tắc thu, giao và hoàn theo ngày. Cần kiểm chứng nhiều trạng thái trước khi chốt A02. |
| Phiên bản kiểm tra | FE [e2af8a5](https://github.com/ThoKhang/CNM/commit/e2af8a54a985834b8c74ed9f3afad81cc92cdab7) · BE [fe99596](https://github.com/ThoKhang/CNM-be/commit/fe9959600ddc2d364440930539d4f5fe98069aac). PR trong đợt này [#30](https://github.com/ThoKhang/CNM-be/pull/30) · [#31](https://github.com/ThoKhang/CNM-be/pull/31) · [#32](https://github.com/ThoKhang/CNM-be/pull/32). |

### Hướng dẫn sửa và kiểm tra lại

[HomeController.php](../../api/app/Http/Controllers/HomeController.php) · [ProductCatalog.php](../../api/app/Services/ProductCatalog.php) · [AdminDashboard.php](../../api/app/Services/AdminDashboard.php)

1. Chạy HomeCatalogTest và ProductListingTest. Giữ điều kiện danh mục xe theo dữ liệu ổn định, loại mã đã chọn khi dựng khối mới. Thêm bộ dữ liệu có phụ kiện đứng đầu bảng chữ cái.
2. Tạo một xe mà màu hợp ở SKU thứ nhất và cỡ hợp ở SKU thứ hai. Truy vấn đồng thời phải loại xe này. Cung cấp `candidateVariants` cho Khang, tránh gọi hàm lọc riêng tư. So giá, tồn và trạng thái bán trên cùng SKU.
3. Gửi `tu_ngay` và `den_ngay` dạng YYYY-MM-DD theo Asia/Ho_Chi_Minh. Kiểm tra một ngày, 366 ngày, 367 ngày, thiếu một mốc và khoảng đảo. Kiểm tra lỗi 422 của khoảng sai.
4. Đối chiếu đơn, khoản thu và khoản hoàn ở hai phía nửa đêm. Chạy DashboardMailReplayTest, thử phát lại sự kiện rồi so số đếm và doanh thu trước và sau. Ghi truy vấn cùng số liệu gốc cho từng chỉ số.

**Điều kiện bàn giao** · Đính kèm kết quả 4 nhóm, danh sách SKU, số truy vấn theo kích thước trang và bảng 13 dòng đối chiếu A02. Phát lại sự kiện không được tăng doanh thu.

**Kiểm tra chung ngày 29/12** · Pint đạt 268 tệp. PHPUnit đạt 644/644 test với 7.224 lần xác nhận trên MySQL tạm. Đường dẫn API nghiệp vụ dùng tiền tố `/api/v1`.

**Phạm vi [nhật ký](#bao-cao)** · Các ca tích hợp tài khoản, đơn, thư và chat ghi theo lượt sau 9 PR (`aa4b193` và `bc2e99c`). Lượt sau hai bản sửa kiểm tra lại trang chủ, bộ lọc, ảnh và bộ test tự động. Các bước còn thiếu ở trên là hướng dẫn cho lần chạy tiếp theo.

<a id="moc-2812"></a>

<details>
<summary>Lịch sử ngày 28/12 · dùng để so sánh với kết quả mới</summary>

## Cập nhật ngày 28/12/2026

[Việc được giao](#pham-vi) · [Ca tự kiểm](#tu-kiem) · [Báo cáo và kiểm thử](#bao-cao)

**Đã kiểm chứng.** BE #27 đã ghép API danh mục, hãng, logo, tìm kiếm và [dashboard](../../api/app/Services/AdminDashboard.php). Đã tạo, xem, sửa, xóa hãng và danh mục bằng HTTP trên DB thử. [ProductCatalog](../../api/app/Services/ProductCatalog.php) có `candidateVariants` để lấy tập SKU ứng viên cho chatbot.

**K04 chưa có API.** Gọi `GET /api/v1/home` trả 404 dù các đường chi tiết và tìm kiếm trả 200. Các commit thử nghiệm trang chủ đã được tách khỏi phần tìm kiếm. Cần đối chiếu lại dữ liệu khi bổ sung năm xe mới, tránh dùng ID tự tăng cố định cho các máy khác nhau.

### Thứ tự xử lý đề xuất

1. **28–29/12 · BE-NH-4.** Thêm route công khai trong [routes](../../api/routes/api.php), controller, dịch vụ và ca kiểm thử K04. Khai báo rõ từng khối banner, danh mục, hãng, mới, nổi bật và bán chạy. Dùng điều kiện hiển thị chung của catalog, loại SKU dừng bán, chỉ tính số lượng đã giao cho bán chạy. Trả slug, ảnh, giá và trạng thái tồn của SKU phù hợp.
2. **29/12 · BE-NH-1, 2, 3.** T1–T2 thử vòng danh mục, trùng gốc, hãng tắt, danh mục cha ẩn, xe không còn SKU bán. Tạo một hãng chưa có xe và giao ví dụ phân trang quản trị cho Đức Huy. Kiểm lại bộ lọc kết hợp màu, khung và giá trên cùng một SKU.
3. **30/12–02/01 · BE-NH-6.** Với Khang chạy lại ít nhất sáu bộ lọc trong phiếu. So ID ứng viên trước phân trang trên cùng DB với kết quả tìm xe, lưu phần chênh và số truy vấn. Không dùng danh sách ID của một máy làm đáp án cố định.
4. **Trước 02/01 · BE-NH-5.** T3 đối chiếu thu, hoàn và doanh thu ròng từng ngày Việt Nam với Quốc. Thử một đơn hai dòng, ba lần thanh toán, phát lại thư và hoàn khác kỳ. Tổng tiền không được nhân theo dòng hàng hay lượt gửi.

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
| `BE-NH-1` · Mô hình dữ liệu | **Đã làm** | Có mô hình danh mục và thương hiệu, dữ liệu cây hai cấp, hãng mẫu và xử lý trùng tên danh mục gốc. |
| `BE-NH-2` · Danh mục và hãng | **Còn thiếu** | Cần API công khai, API quản trị danh mục và hãng, tải logo và kiểm tra quan hệ cha con. |
| `BE-NH-3` · Tìm kiếm | **Còn thiếu** | Chưa có `GET /products` để tìm, lọc, tính giá và phân trang trên các biến thể thật. |
| `BE-NH-4` · Trang chủ | **Còn thiếu** | Cần `GET /home` trả xe mới, nổi bật, bán chạy, danh mục và hãng đủ điều kiện hiển thị. |
| `BE-NH-5` · Thống kê | **Còn thiếu** | Chưa có `GET /admin/dashboard` cho 13 yêu cầu A02. Quốc đã có API tổng hợp thu và hoàn. |
| `BE-NH-6` · Lọc theo SKU | **Còn thiếu** | Chưa có hàm lọc SKU dùng chung với chatbot và số đo truy vấn trước, sau tối ưu. |

### Lỗi và phần còn vướng

**Thiếu đường dẫn danh sách.** Đã có [Category](../../api/app/Models/Category.php), [Brand](../../api/app/Models/Brand.php) và [CatalogTaxonomySeeder](../../api/database/seeders/CatalogTaxonomySeeder.php). Trong [routes/api.php](../../api/routes/api.php) chưa có `GET /products`, `/categories`, `/brands`, `/home` và `/admin/dashboard`. FE chưa có nguồn để thay danh sách mẫu.

**Phân biệt kết quả 404.** API chi tiết của Đức Huy đã trả 200 cho `giant-contend-3` và 404 với sáu slug cũ. Danh sách cần lấy slug đang bán từ MySQL. Chưa có kết quả kiểm thử truy vấn lọc hoặc thống kê mới.

### Việc cần làm tiếp và cách kiểm tra

1. `BE-NH-1`, `BE-NH-2` · Cung cấp danh mục hai cấp, hãng, logo và các thao tác quản trị theo [hợp đồng API](../08-hop-dong-api.md). Trả cả danh mục có thể chọn dù chưa có sản phẩm. Thử T1 với vòng cha con, trùng tên cùng cấp, ẩn nhánh và xóa hãng đã dùng.
2. `BE-NH-3`, `BE-NH-6` · Viết `locBienThe` dùng chung cho tìm kiếm và RAG. Màu, giá, cỡ khung, bánh và tồn phải đúng trên cùng một SKU. Tính giá thấp nhất trong các SKU thỏa mãn. Chạy T2 và T4, so tập ID trước phân trang với Khang trên ít nhất 6 bộ lọc và lưu số đo truy vấn.
3. `BE-NH-4` · Trả nhóm xe mới, nổi bật và bán chạy theo số lượng đã giao. Loại hàng dừng bán. Đối chiếu từng slug ở trang chủ với API chi tiết và kiểm tra lại khi quản trị viên ẩn hãng hoặc sản phẩm.
4. `BE-NH-5` · Làm đủ 13 dòng A02 theo giờ Việt Nam. Tổng hợp thu và hoàn riêng trước khi ghép dòng hàng. Đối chiếu [số liệu thanh toán](../../api/app/Services/ThanhToan/BaoCaoThanhToan.php) với Quốc, thử T3 với hai dòng hàng, ba lần thử trả tiền và ngày hoàn khác ngày thu.

Sau khi làm xong, ghi kết quả thực tế vào [báo cáo cá nhân](#bao-cao) theo đúng mã việc và ca đã chạy. Đính kèm lệnh thử, phản hồi và dữ liệu trước, sau trên môi trường thử. Ghi rõ phần còn chờ và che thông tin riêng.

</details>

<a id="sau-pr-18"></a>

<details>
<summary>Lịch sử kiểm tra từ 25/12 đến trước đợt ghép 6 PR · Xem để đối chiếu</summary>

Các hướng dẫn trong phần này gắn với phiên bản cũ. Dùng [kết quả mới nhất](#hien-tai) để chọn việc tiếp theo.

## Phân công tại thời điểm 27/12/2026 · BE `170ac29`

### Kiểm tra chéo Docker và BE-NH-5 · A02

1. Dùng bản sạch chứa PR của Khang. Từ `CNM-be` chạy [bộ lệnh thử](../04-phan-cong.md#chay-lai) với tên project riêng, ví dụ `cnm-nh-pr18`. Không sao chép thêm file vào container. Ghi rõ kết quả hai nhóm email, số bài bỏ qua và toàn bộ PHPUnit. Nếu thiếu view, gửi tên mẫu và SHA cho Khang. Nếu lỗi kết nối DB, ghi bước dừng thay vì cộng vào lỗi nghiệp vụ.
2. Nhận một đơn đã thu và một kết quả hoàn từ Quốc, ghi kỳ thống kê, mã đơn, tổng thu, tổng hoàn. Chụp số liệu trước khi phát lại thông báo. Nhờ Quốc phát lại cùng mã và Châu mô phỏng một lần gửi thư lỗi rồi thành công.
3. Đếm lại số đơn, số giao dịch, tiền thu, tiền hoàn và doanh thu ròng cùng kỳ. Các số này phải giữ nguyên qua các lần thử gửi. Nếu nối bảng để truy vấn, tổng hợp tiền theo giao dịch trước khi nối các dòng khác. Lịch sử thư có thể có nhiều dòng cho một sự kiện.
4. Khi API dashboard chưa có, ghi kết quả đối chiếu DB và đánh dấu phần hiển thị còn chờ. Bàn giao bảng trước, sau cùng dữ liệu thử cho Khang và Quốc. Đây là phần kiểm tra chéo, Minh Huy vẫn phụ trách điều phối gửi.

[Phân công sau PR #18](../04-phan-cong.md#kiem-tra-lai) · [Lệnh kiểm tra và cách ghi bằng chứng](../04-phan-cong.md#chay-lai). Ghi kết quả mới vào nhật ký BE cuối phiếu. Các mốc cũ dùng để đối chiếu.

## Kết quả kiểm tra chung ngày 25/12/2026

[FE `7954182`](https://github.com/ThoKhang/CNM/commit/7954182a56bd5edeb4b97c36b7d2a4c8838088a1) · [BE `7dcdc53`](https://github.com/ThoKhang/CNM-be/commit/7dcdc53fb4e7caf81be3614a5fa9990a85d3c072) · [Việc của tôi ở cả hai repo](../11-cong-viec-tung-thanh-vien.md#nh)

### Phần đã làm và kết quả kiểm thử

`1ed5db5`, `dd5400a`, `300ea49` bổ sung model, ràng buộc tên danh mục gốc và [dữ liệu mẫu](../../api/database/seeders/CatalogTaxonomySeeder.php). Chạy lại seeder trên MySQL 8.4 thử vẫn có 7 danh mục và 6 hãng. Mẫu xe của Đức Huy đọc được sau khi nạp tiếp `ProductDemoSeeder`.

### Lỗi và giới hạn hiện tại

`GET /products`, `/categories`, `/brands` trả 404 vì [chưa có route danh sách](../../api/routes/api.php). MySQL từ chối tên gốc “Xe đạp” bị chèn lặp ở 4 bài giỏ. Đây là ràng buộc hoạt động đúng. Công Huy sửa dữ liệu thử giỏ, Huỳnh giữ quy tắc duy nhất và cung cấp cách tra theo slug.

### Việc còn lại theo thứ tự ưu tiên

1. Giao `GET /categories`, `/brands` và `/products` trước cho FE. Chốt slug, khóa sắp xếp ổn định và phân trang với Đức Huy. Bổ sung CRUD quản trị, chống vòng lặp, kiểm tra tham chiếu khi xóa và ẩn cả nhánh.
2. Làm `locBienThe` cho `BE-NH-3, 6` với Khang. Giá, màu, kích cỡ và tồn phải khớp cùng một SKU. So tập ID trước phân trang với RAG ở 6 bộ điều kiện, kèm kết quả T1, T2, T4 và kế hoạch truy vấn.
3. Bổ sung `/home`, `/admin/dashboard` và đối chiếu T3 với Công Huy, Quốc. Đơn nhiều dòng chỉ tính tiền thu một lần, tiền hoàn trừ đúng ngày hoàn.

Các đường dẫn API nghiệp vụ dùng tiền tố `/api/v1`. Xem [cách kiểm tra trên MySQL riêng](../04-phan-cong.md#kiem-tra-lai).

</details>

## Kết quả chịu trách nhiệm tại CNM-be

Xây bộ lọc SKU chung cho danh sách và chatbot, chuẩn hóa tiếng Việt, kiểm kế hoạch truy vấn và tổng hợp thu, hoàn theo ngày riêng trước khi nối.

**Điều kiện nghiệm thu chung** — Bộ lọc cùng điều kiện trả cùng tập ứng viên ở API và chatbot. Đơn nhiều lần thử chỉ tính một lần thu.

### Nhánh và commit của Nguyễn Huỳnh trên CNM-be

Dùng `featurebe/nguyenhuynh-<chucnang>`. Giữ phần `featurebe/nguyenhuynh-` khi đổi việc. Viết liền tên chức năng bằng chữ thường không dấu, ví dụ `trangchu`, `danhmuc`, `thongke`.

Mỗi commit bắt đầu bằng đúng tên nhánh, theo sau là `: ` và nội dung đã làm. Ghi mã yêu cầu ở phần báo cáo và mô tả PR. [Xem quy ước Git](../09-quy-uoc-git.md).

Xem trước mẫu tại gốc repo bằng lệnh sau.

```powershell
node tools/nhom-git.mjs mau nguyenhuynh timkiem "Lọc màu và giá trên cùng một SKU"
```

## Đầu vào và người cần phối hợp

DH cần ID hãng, danh mục ngày 21/12. Dùng chung điều kiện hiển thị với DH và TK. CH chốt ngày đặt, giao. DQ chốt thời điểm thu và hoàn. DH chốt mức tồn.

<a id="pham-vi"></a>

## Việc phải giao tại BE

Ngày cạnh mã là lịch gốc. Phần in đậm ghi [tiến độ ngày 01/01/2027](#hien-tai). Ô đánh dấu dành cho thành viên tự xác nhận sau khi có minh chứng.

- [ ] **BE-NH-1 · 20–21/12** — **Đã có mô hình danh mục và hãng.** Ánh xạ thuong_hieu, danh_muc. Viết migration chặn trùng tên danh mục gốc sau khi kiểm tra dữ liệu. Seed cây hai cấp và hãng có trạng thái hiển thị. Chốt slug, phân trang, thứ tự ổn định với DH.
- [x] **BE-NH-2 · 22–24/12** — **Đã có API quản trị và kiểm quyền.** API public và admin CRUD, quyền, logo, chống cha con vòng lặp, trùng tên cùng cha kể cả gốc, từ chối xóa khi có tham chiếu. Quy định ẩn cả nhánh.
- [x] **BE-NH-3 · 25–27/12** — **Bộ lọc áp dụng trên cùng biến thể.** Gom điều kiện biến thể vào cùng truy vấn tồn tại, tính giá thấp nhất thỏa lọc, giới hạn sort và phân trang, xử lý tìm không dấu. Kiểm tra số truy vấn khi tải danh sách.
- [ ] **BE-NH-4 · 28/12** — **Đã có dữ liệu trang chủ và nhóm xe.** /home trả cấu hình banner, nhóm mới, nổi bật theo cờ DH, bán chạy theo số lượng đã giao và theo danh mục. Không đưa SKU tắt vào kết quả.
- [ ] **BE-NH-5 · 31/12–02/01** — **API đúng biên 366 ngày. Đối chiếu lại khoản hoàn bị đảo sau BE #62.** [API Dashboard](../08-hop-dong-api.md#a02--thống-kê-quản-trị) tổng hợp theo ngày Việt Nam, lấy lượng bán từ ngày xác nhận giao thành công. Đã kiểm tra ca thu và hoàn ở hai phía của 00:00, đơn nhiều dòng, và số liệu giữ nguyên khi email gửi lại hoặc phát lại thông báo. Còn đối chiếu với dữ liệu bàn giao chung.

- [ ] **BE-NH-6 · 25–27/12 và 02/01** — **Đã có truy vấn dùng chung. Cần theo dõi truy vấn và đối chiếu tiền tố SKU với chat.** `ProductCatalog::candidateVariants($filters)` nhận bộ lọc đã chuẩn hóa theo API danh sách và trả Query Builder trước phân trang. Trên môi trường thử có 36 sản phẩm từ `ShopCatalogSeeder`, tập SKU đo được khớp API danh sách. Truy vấn ứng viên dùng 1 câu SQL, API danh sách dùng 8 câu ở cả ba kích thước trang 1, 12 và 50. Một lần `EXPLAIN ANALYZE` trên MySQL 8.4.11 với hãng Giant, danh mục xe đạp và còn hàng trả 39 SKU trong khoảng 7 ms tại nút kết quả. Còn chạy đối chiếu với chatbot của Khang.

## Trách nhiệm đối chiếu với Word

Các mã dưới đây là trách nhiệm tổng thể của Nguyễn Huỳnh qua cả hai repo. Ghi quy tắc dữ liệu và quyền. Với chức năng thuần hiển thị, dẫn PR giao diện và ghi lý do không cần API mới.

| Nhóm | Dòng nhận chính | Hạn kiểm chung |
| --- | --- | --- |
| K04 · Trang chủ | Toàn bộ 7 dòng | 28/12 |
| K05 · Tra cứu sản phẩm | Toàn bộ 14 dòng | 27/12 |
| A02 · Dashboard | Toàn bộ 13 dòng | 02/01 |
| A04 · Quản lý danh mục | Toàn bộ 8 dòng | 24/12 |
| A05 · Quản lý thương hiệu | Toàn bộ 8 dòng | 24/12 |

<a id="tu-kiem"></a>

## Tình huống phải tự kiểm

- [ ] **BE-NH-T1** — Không tạo vòng A → B → A hoặc hai nút gốc cùng tên. Hãng được tham chiếu không thể xóa.
- [ ] **BE-NH-T2** — Hai SKU khác nhau lần lượt thỏa giá và màu không làm mẫu lọt qua bộ lọc kết hợp.
- [ ] **BE-NH-T3** — Đơn hai dòng ba lần thử chỉ được tính một lần thu. Hoàn khác ngày trừ đúng kỳ.

- [ ] **BE-NH-T4** — So tập ID trước phân trang của tìm kiếm và bot ở ít nhất 6 bộ điều kiện, gồm hai SKU chỉ khớp từng phần. Đính kèm kế hoạch truy vấn và kết quả đối chiếu.

**Bằng chứng cần có** — JSON truy vấn lọc trước/sau ẩn, test cây và phân trang. Bảng số liệu tự tính theo từng kỳ so với API và test quyền 403.

**Phần đưa vào báo cáo chung** — Minh họa người dùng lọc cùng lúc nhiều điều kiện và giải thích cách đối chiếu doanh thu với các lần hoàn. Gửi bản đầu cho NC trước 31/12, bổ sung kết quả thực trước 05/01. Phần viết chung giữa hai phiếu chỉ cần gửi một lần.

<a id="bao-cao"></a>

## Báo cáo cá nhân bắt buộc sau mỗi lần hoàn thành

**Kết quả hiện tại** · [Kiểm tra chung ngày 01/01/2027](#hien-tai). Các dòng kiểm tra chung do người rà soát ghi. Thành viên bổ sung kết quả tự kiểm và người duyệt xác nhận riêng.

Dòng **Kiểm tra chung** ghi nhận kết quả sau tích hợp. Các dòng cũ giữ nguyên bối cảnh khi thành viên tự kiểm. Phần xác nhận ở cuối phiếu dành cho người thực hiện và người duyệt.

Cập nhật ngay trong PR của repo này. Ghi mã việc ở trên và mã dòng Word tương ứng. Mỗi lần giao thêm một dòng mới, giữ lại lịch sử cũ. Nếu bị chặn, ghi việc đang chờ, người hỗ trợ và thời điểm kiểm tra lại. Không đưa khóa dịch vụ, dữ liệu riêng hay thông tin thẻ vào minh chứng.

| Ngày và giờ | Mã việc và yêu cầu | Đã làm gì, tệp thay đổi | PR hoặc SHA BE | Phiên bản FE đã ghép | Kết quả, bằng chứng | Còn vướng và hạn |
| --- | --- | --- | --- | --- | --- | --- |
| 01/01/2027 (UTC+7) | Kiểm tra chung · BE-NH · A02-12, A02-01, A02-10 | [Rà soát sau merge](#hien-tai) | `7abc19e` | `e0b9385` | Giới hạn ngày API hoạt động, FE đã gắn lỗi đúng trường. | Kiểm số liệu sau khi đảo hoàn. |
| 31/12/2026 (UTC+7) | Kiểm tra chung · BE-NH | [Sau khi ghép PR #38](#kiem-tra-3112) | `a6e655f` | `91af4a5` | Khoảng 366 ngày nhận 200, 367 ngày nhận 422. Đối chiếu thu và hoàn khác kỳ đạt. | Bàn giao phản hồi cho FE và so kết quả tìm SKU với chatbot. |
| 30/12/2026 (UTC+7) | Kiểm tra chung · BE-NH · A02, K04, K05 | [Đối chiếu sau merge](#kiem-tra-3012) | `4dd5d5a` | `77d0f7e` | PR #48 bổ sung biên bản và ảnh. Mốc thử 366 ngày trả 200 và 367 ngày trả 422. Chưa thấy lỗi chặn ở API danh mục. | Đối chiếu giao dịch, biên ngày và dữ liệu sau đổi màu. |
| 20/12/2026 20:03 (UTC+7) | BE-NH-1 · Dữ liệu nền A04 và A05 | Ánh xạ model, thêm ràng buộc tên danh mục gốc và seed cây hai cấp, hãng hiện/ẩn | `1ed5db5`, `dd5400a`, `300ea49` | — | Pint và 23/23 test đạt. Kiểm tra migration và seed trên MySQL 9.6 cục bộ. | Chờ Đức Huy xác nhận ID, slug và thứ tự phân trang trước mốc 21/12. |
| 25/12/2026 · **Kiểm tra chung** | BE-NH-1, 2, 3 · A04, A05, K05 | Đối chiếu model, khóa duy nhất và seeder `300ea49` | `7dcdc53` | `7954182` | 7 danh mục và 6 hãng. API danh sách trả 404 | Mở danh sách và thống nhất bộ lọc với TK |
| 27/12/2026 · **Kiểm tra chung sau 6 PR** | BE-NH-1 đến BE-NH-6 · A04, A05, K04, K05, A02 | [Rà mô hình, dữ liệu phân loại và route](#sau-6-pr) | `d6ff801` | `c274890` | Đã có dữ liệu nền. Chưa có 5 đường đọc chính cho cửa hàng và thống kê. | Cấp API phân loại, tìm kiếm và lọc dùng chung trước. |
| 26/12/2026 | BE-NH-2, BE-NH-3, BE-NH-6 · A04, A05, K05 | Thêm API danh mục, hãng, sản phẩm và truy vấn `candidateVariants` | `db3a41a`, `d7acc7a` | `242bf89` | 8/8 bài sản phẩm trên MySQL thử riêng và 6/6 unit test. Sáu bộ đối chiếu SKU khớp. Khi trang có 1 hoặc 6 sản phẩm, mỗi yêu cầu dùng 8 truy vấn gồm bộ lọc. `EXPLAIN ANALYZE` ghi nhận dùng chỉ mục theo mã sản phẩm ở bảng biến thể. | Còn CRUD quản trị và kiểm tra cùng luồng RAG. |
| 27/12/2026 | BE-NH-2 · A04, A05 | CRUD quản trị và tải logo | `8b9e4f4` | `3d7db6d` | Đã kiểm 401/403, vòng lặp, trùng tên và xóa có liên kết trên MySQL thử riêng. | Đối chiếu dữ liệu phân loại trong form sản phẩm của Đức Huy. |
| 27/12/2026 | BE-NH-5 · A02 · Kiểm tra chéo | Đối chiếu DB và API tổng hợp thanh toán trước/sau lỗi gửi tạm thời và phát lại cùng mã thông báo | `c81288b` | — | 15/15 bài, 168 lần xác nhận trên MySQL 9.6 thử riêng. [Kịch bản A02](#đối-chiếu-a02-khi-phát-lại-thông-báo) | Chờ ca dữ liệu chung, dashboard FE và kiểm tra Docker. |
| 27/12/2026 | BE-NH-6 · K05 | Chuẩn bị sáu ca lọc SKU để đối chiếu với chatbot | Nhánh PR BE #27 | `33590e1` | Cả sáu ca cho cùng tập SKU ở API danh sách và truy vấn ứng viên trên dữ liệu mẫu. | Chờ chạy cùng chatbot của Khang. |
| 28/12/2026 · [Tổng hợp từ mã và kiểm thử](#moc-2812) | BE-NH-5, 6 · A02, K05 | Bổ sung mốc API dashboard và bàn giao truy vấn ứng viên sau các ca đối chiếu trước đó. | [#27](https://github.com/ThoKhang/CNM-be/pull/27) · `02a6692` | FE `cdebafb` + sửa cục bộ | Dashboard trả 200. [DashboardMailReplayTest](../../api/tests/Feature/ThanhToan/DashboardMailReplayTest.php) 2/2 ca đạt. | Đối chiếu khác kỳ và ghép bộ lọc với Khang trước 02/01. |
| 27/12/2026 | BE-NH-5 · A02 | Thêm ca đơn hai dòng, ba lần thử trả tiền | Nhánh NH | `33590e1` | Dashboard tính đúng một lần thu dù hai phiên trước hết hạn và thất bại. | Còn đối chiếu với dữ liệu Quốc bàn giao. |
| 29/12/2026 · **Kiểm tra chung** | BE-NH-1 đến BE-NH-6 · rà soát | [HomeController.php](../../api/app/Http/Controllers/HomeController.php) · Đã có API trang chủ, lọc cùng biến thể và thống kê. Còn kiểm tra ranh giới ngày và doanh thu hoàn. | [fe99596](https://github.com/ThoKhang/CNM-be/commit/fe9959600ddc2d364440930539d4f5fe98069aac) | [e2af8a5](https://github.com/ThoKhang/CNM/commit/e2af8a54a985834b8c74ed9f3afad81cc92cdab7) | [Kết quả kiểm tra](#kiem-tra-3112) · Pint đạt 268 tệp. PHPUnit đạt 644/644 test với 7.224 lần xác nhận trên MySQL tạm. | Kiểm kỳ báo cáo, hoàn tiền và bàn giao truy vấn SKU cho tư vấn. 30/12 · lọc, 31/12 · số liệu |
| 29/12/2026 · **Rà soát sau BE #44** | BE-NH-1 đến BE-NH-6 | API danh mục, lọc, trang chủ và thống kê đã có. Khang đã dùng truy vấn SKU chung. Còn kiểm kỳ thu hoàn và hiệu năng. | [96a3c46](https://github.com/ThoKhang/CNM-be/commit/96a3c46) | [2c1e769](https://github.com/ThoKhang/CNM/commit/2c1e769) | 26/26 ca của các lớp kiểm thử bên dưới đạt trên MySQL thử. [Chi tiết và cách kiểm](#hien-tai) | Nhận hai mã đơn mẫu khác kỳ của Quốc. Đồng kiểm danh sách SKU với Đức Huy và Khang. |

### Đối chiếu A02 khi phát lại thông báo

Ca tự kiểm trên MySQL `shop_xe_dap_test` tách biệt. Dùng hai đơn thử, một đơn có hai dòng hàng. Hai lần thu 6.400.000 và 2.000.000 VND đã chốt, sau đó hoàn toàn bộ đơn 2.000.000 VND qua Stripe giả lập. Giữ nguyên kỳ 27/12/2026 UTC khi đọc DB và gọi `GET /api/v1/admin/payments/summary`.

| Chỉ số | Trước gửi thử | Sau lỗi tạm, thử lại và phát lại cùng mã |
| --- | ---: | ---: |
| Số đơn | 2 | 2 |
| Số lần thu đã chốt | 2 | 2 |
| Số lần hoàn thành công | 1 | 1 |
| Tổng thu (VND) | 8.400.000 | 8.400.000 |
| Tổng hoàn (VND) | 2.000.000 | 2.000.000 |
| Thực thu (VND) | 6.400.000 | 6.400.000 |

Cả hai thông báo thu và hoàn đều giữ cùng mã nghiệp vụ khi phát lại. Mỗi thông báo ghi đúng hai dòng lịch sử, một lỗi tạm và một lần thành công. Phát lại job cũ giữ nguyên số lượt gửi. Test dùng listener và bộ gửi giả để ghép các dịch vụ hiện có. Kết quả áp dụng cho dữ liệu thử ở mức DB và API tổng hợp thanh toán. Dashboard A02, dữ liệu bàn giao của nhóm và Docker bản sạch vẫn chờ kiểm riêng.

Chạy từ `CNM-be/api` với MySQL thử đã nạp schema nền và migration.

Ca ngày 28/12 trên nhánh Dashboard dùng listener thanh toán `DangKyThuThanhToan` đã ghép vào develop. Hai phiên trước của đơn hai dòng lần lượt hết hạn và thất bại. Phiên thứ ba chốt đúng một khoản thu. Bộ gửi vẫn dùng dữ liệu mô phỏng để kiểm thử lỗi tạm, gửi lại và chống xếp trùng job. Cần chạy riêng với bộ gửi đã đăng ký và dữ liệu của Quốc để nghiệm thu cùng nhóm.

Ca đối chiếu hai ngày theo giờ Việt Nam kiểm số thu 8.400.000 đ ở ngày đầu và hoàn 2.000.000 đ ở ngày sau. Khi chọn cả hai ngày, API phải trả thu ròng 6.400.000 đ và giữ đúng từng điểm doanh thu theo ngày.

```powershell
php vendor/bin/phpunit --filter 'DashboardMailReplayTest|QuanTriThanhToanTest|MailEventDispatcherTest'
```

### Ca đối chiếu bộ lọc với chatbot · K05

Nạp `ShopCatalogSeeder` và `ShowroomBikeSeeder` trên MySQL thử (41 sản phẩm, 126 SKU). Từ cùng bộ lọc đã chuẩn hóa, lấy ID SKU của `ProductCatalog::candidateVariants($filters)` trước phân trang. Đối chiếu với ID SKU của chatbot ở bước lọc ứng viên trước xếp hạng. So dưới dạng tập hợp và giữ mã SKU để đọc kết quả giữa các môi trường có ID khác nhau.

| Ca | Bộ lọc | SKU dự kiến |
| --- | --- | --- |
| Tên, danh mục cha, hãng | `q=Giant Contend 3`, `danh_muc[]=xe-dap`, `thuong_hieu[]=giant` | `GCT3-A-S`, `GCT3-A-M`, `GCT3-A-L`, `GCT3-B-M` |
| Mã SKU | `q=GCT3-A-L` | `GCT3-A-L` |
| Đủ điều kiện cùng SKU | `q=Giant Contend 3`, màu Xanh dương, khung M, bánh 700C, còn hàng | `GCT3-B-M` |
| Màu và giá ở hai SKU khác nhau | `q=Giant Contend 3`, màu Xanh dương, `gia_den=15000000` | Rỗng |
| Loại SKU hết hàng | `q=SALS-A-49`, `con_hang=1` | Rỗng |
| Phụ kiện trong danh mục con | `q=CPC21-B`, `danh_muc[]=phu-kien`, `thuong_hieu[]=camelbak`, `con_hang=1` | `CPC21-B` |
| Hai biến thể Đi Học 01 | `q=DH01-DEN-`, `danh_muc[]=xe-dap` | `DH01-DEN-M-275`, `DH01-DEN-L-275` |
| Đi Học 01 còn hàng | `q=DH01-DEN-`, `con_hang=1` | `DH01-DEN-M-275` |
| Tìm tên tiếng Việt không dấu | `q=di hoc 01`, `con_hang=1` | `DH01-DEN-M-275` |

Ca tự kiểm `ProductListingTest::test_rag_handoff_cases_match_product_listing_and_expected_shop_skus` dùng chín bộ lọc để so API danh sách và truy vấn ứng viên. Còn xác nhận cột kết quả của chatbot với Khang sau khi nối dịch vụ.

### Dữ liệu mẫu bàn giao cho Đức Huy

Chạy các lệnh sau trong `CNM-be/api` khi Laravel đã kết nối tới MySQL dự án.

```powershell
php artisan migrate
php artisan db:seed --class=CatalogTaxonomySeeder
```

Seeder chạy theo yêu cầu. Dùng `duong_dan_tinh` để tra khóa chính trong cơ sở dữ liệu đang dùng. ID tự tăng giữ nguyên khi chạy lại seed trên cùng cơ sở dữ liệu và có thể khác giữa các máy.

| Cây danh mục | Slug | ID đã kiểm tra cục bộ |
| --- | --- | ---: |
| Xe đạp | `xe-dap` | 15 |
| Xe đạp → Đường trường | `duong-truong` | 16 |
| Xe đạp → Địa hình | `dia-hinh` | 17 |
| Xe đạp → Đường phố | `do-thi` | 18 |
| Xe đạp → Gravel | `gravel` | 19 |
| Phụ kiện | `phu-kien` | 20 |
| Phụ kiện → Mũ bảo hiểm | `mu-bao-hiem` | 21 |

| Slug hãng | ID đã kiểm tra cục bộ | Hiển thị |
| --- | ---: | --- |
| `velo7` | 1 | Có |
| `city` | 2 | Có |
| `ridge` | 3 | Có |
| `aero` | 4 | Có |
| `terra` | 5 | Có |
| `velo7-thu-nghiem` | 6 | Không |

Đề xuất để Đức Huy xác nhận theo [hợp đồng API](../08-hop-dong-api.md). Slug viết thường, không dấu, phân cách bằng gạch nối và duy nhất trong từng bảng. Danh sách phân trang dùng `page` từ 1, `per_page` mặc định 12, tối đa 50. Sắp xếp mặc định theo tên tăng dần rồi theo ID tăng dần để giữ thứ tự khi tên trùng.

Kết quả kiểm tra trên MySQL. Migration dừng trước khi sửa schema nếu có tên gốc trùng. Sau khi áp dụng, thêm tên gốc trùng hoặc chuyển danh mục con lên gốc với tên đã có đều bị từ chối. Danh mục con cùng tên được phép nếu khác cha. Đã rollback rồi áp dụng lại migration thành công. Seed hai lần giữ nguyên ID, quan hệ cha–con và trạng thái hiển thị đã chỉnh.

### Nhật ký kiểm thử trên BE

Ghi rõ API, vai trò, DB và trạng thái ban đầu. Chạy lại với dữ liệu thật trong môi trường thử nghiệm sau khi ghép hai repo. Ghi “mô phỏng” nếu còn dùng mock.

| Mã test và ngày | Điều kiện và thao tác hoặc lệnh | Mong đợi | Thực tế | Đạt, lỗi hoặc chưa chạy | Link bằng chứng |
| --- | --- | --- | --- | --- | --- |
| A02-12 · 01/01/2027 | Truy vấn 01/01/2025 đến 01/01/2026 và 02/01/2026 | Nhận 366 ngày và từ chối 367 ngày | 200 rồi 422 theo độ dài khoảng | Đạt | [Kiểm tra chung](#hien-tai) |
| A02-12 · 31/12/2026 | Gọi dashboard với 366 và 367 ngày | Chấp nhận mốc tối đa và từ chối khi vượt | Lần lượt 200 và 422 | Đạt ở API | [Kết quả chung](#kiem-tra-3112) |
| BE-NH-T1 · 25/12/2026 | Thử trùng tên, vòng lặp và xóa hãng có tham chiếu | Theo T1 ở trên | Đã xác nhận chặn trùng tên, còn hai trường hợp chưa chạy | Kiểm tra một phần | Xem kết quả chung |
| BE-NH-T2 | — | — | — | Chưa chạy | — |
| BE-NH-T3 | — | — | — | Chưa chạy | — |
| BE-NH-T4 | — | — | — | Chưa chạy | — |
| BE-NH-T1 · một phần · 25/12/2026 | Tạo lặp tên danh mục gốc trong bộ thử giỏ | MySQL từ chối tên trùng | 1062 khi tên gốc đã tồn tại | Đạt riêng điều kiện trùng tên | [Migration](../../api/database/migrations/2026_12_20_200000_enforce_unique_root_category_names.php) |
| BE-NH-3 · sau 6 PR · 27/12/2026 | Đối chiếu route danh sách với route chi tiết sản phẩm | Có GET danh sách và chi tiết riêng | Có chi tiết, thiếu GET danh sách | Rà mã, chưa chạy lọc thật | [Định tuyến](../../api/routes/api.php) |
| BE-NH-4 · K04 · 28/12/2026 | GET /api/v1/home và năm slug 3D | Danh sách trang chủ cùng các trang đích dùng dữ liệu shop | Trang chủ 404, năm sản phẩm trả 200 | Thiếu route K04 | [Routes](../../api/routes/api.php) |
| BE-NH-T1, T2 · một phần · 28/12/2026 | Chạy AdminTaxonomyTest và ProductListingTest | Phân loại và lọc đúng dữ liệu | 3/3 và 4/4 ca đạt. Còn đối chiếu với chatbot | Đạt các bộ đã chạy | [Ca danh sách](../../api/tests/Feature/ProductListingTest.php) |
| Danh sách · 29/12 | Đo với 1, 12 và 50 sản phẩm | Số truy vấn không tăng theo số dòng | 8 truy vấn ở mỗi cỡ trang | **Đạt** | [ProductCatalog.php](../../api/app/Services/ProductCatalog.php) · [Mốc kiểm tra](#hien-tai) |
| Thống kê · 29/12 | Xem dữ liệu thử với quyền quản trị | Khớp dữ liệu nền | 1 đơn, 2 khách, 41 sản phẩm, doanh thu 0 đ | **Đạt trên mẫu** | [AdminDashboard.php](../../api/app/Services/AdminDashboard.php) · [Mốc kiểm tra](#hien-tai) |
| Khoản hoàn · 29/12 | Thu, giao và hoàn ở hai ngày khác nhau | Đúng từng kỳ theo quy tắc A02 | Chưa đủ mẫu tích hợp để chốt | **Chưa xác nhận** | [AdminDashboard.php](../../api/app/Services/AdminDashboard.php) · [Mốc kiểm tra](#hien-tai) |

### Chốt bàn giao

- [ ] Đã đính kèm kết quả test MySQL, quyền truy cập, ví dụ request/response và migration hoặc cấu hình cần thêm.
- [ ] Đã nêu cách chạy lại, lỗi còn tồn tại và phần ngoài phạm vi.
- [ ] Đã liên kết PR của cả hai repo và cập nhật dòng phụ trách trong bảng kiểm chung sau khi được duyệt.
- [ ] Đã gửi phần PDF, chuẩn bị demo và xác nhận không còn dữ liệu nhạy cảm trong bằng chứng.

| Người xác nhận | Ngày | Phiên bản đã kiểm | Nhận xét, yêu cầu sửa hoặc kết luận |
| --- | --- | --- | --- |
| Nguyễn Huỳnh | — | — | Chưa tự xác nhận |
| Trương Đức Huy | — | — | Chưa duyệt |

### Kết quả tự kiểm BE-NH-4 · K04 trên nhánh trang chủ

- `HomeCatalogTest` đạt 20 lần xác nhận trên MySQL Docker, gồm nhóm bán chạy theo SKU đang bán trong đơn đã giao, nhóm nổi bật và loại nhánh danh mục bị ẩn.
- Kiểm tra tích hợp Chrome với FE trên dữ liệu mẫu thấy đủ 7 nhóm từ `GET /api/v1/home`. Còn đối chiếu dữ liệu đơn bàn giao của nhóm.
- Kiểm thử với bộ 41 sản phẩm trên MySQL Docker. Sau khi ẩn hãng Giant qua API quản trị, hãng và xe bán chạy của hãng biến mất khỏi trang chủ. Khi mở lại, Giant Contend 3 xuất hiện lại trong nhóm bán chạy theo đơn thử đã giao.
