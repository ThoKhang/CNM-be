# BE-NH · Nguyễn Huỳnh

**API phân loại, tìm SKU và tổng hợp dashboard**  
Backend · Laravel và MySQL · CNM-be · Nhóm 7ae · Giao việc dự kiến ngày 19/12/2026

[Mục lục repo](../README.md) · [Phiếu FE của Nguyễn Huỳnh](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/nguyen-huynh.md) · [Phân công](../04-phan-cong.md) · [Bảng kiểm](../07-bang-kiem-yeu-cau.md) · [API](../08-hop-dong-api.md)

| Trường theo dõi | Ghi nhận |
| --- | --- |
| Trạng thái | Đã triển khai API tìm kiếm, quản trị danh mục và hãng, trang chủ. Việc tiếp theo là kiểm tra chéo môi trường Khang bàn giao và số liệu A02. |
| Người duyệt đề xuất | Trương Đức Huy (DH) |
| Tên dùng trên nhánh | `nguyenhuynh` |
| Nhánh BE mẫu | `featurebe/nguyenhuynh-timkiem` |
| Commit và tiêu đề PR mẫu | `featurebe/nguyenhuynh-timkiem: Lọc màu và giá trên cùng một SKU` |
| Giờ dự kiến | 22 giờ BE ở mức cơ sở, tổng hai repo 44–58 giờ |
| Phối hợp trong buổi tới | Đức Huy cần ID danh mục, hãng và SKU. Khang cần bộ lọc dùng chung. Công Huy và Quốc bàn giao dữ liệu đơn, thu và hoàn cho A02. |
| Mốc cuối | Tự kiểm và cập nhật phiếu trước 05/01/2027, duyệt 06/01, chốt bản nộp 07/01 |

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

<a id="sau-pr-18"></a>

<details>
<summary>Lịch sử kiểm tra từ 25/12 đến trước đợt ghép 6 PR · Xem để đối chiếu</summary>

Các hướng dẫn trong phần này gắn với phiên bản cũ. Dùng [tiến độ sau 6 PR](#sau-6-pr) để chọn việc tiếp theo.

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

Các mốc dưới đây là kế hoạch gốc. Trạng thái in đậm ghi nhận đến 27/12/2026. Chỉ đánh dấu khi đủ minh chứng cho toàn bộ đầu việc.

- [ ] **BE-NH-1 · 20–21/12** — **Đã tự kiểm, chờ bàn giao.** Ánh xạ thuong_hieu, danh_muc. Viết migration chặn trùng tên danh mục gốc sau khi kiểm tra dữ liệu. Seed cây hai cấp và hãng có trạng thái hiển thị. Chốt slug, phân trang, thứ tự ổn định với DH.
- [x] **BE-NH-2 · 22–24/12** — **Đã triển khai và tự kiểm API.** API public và admin CRUD, quyền, logo, chống cha con vòng lặp, trùng tên cùng cha kể cả gốc, từ chối xóa khi có tham chiếu. Quy định ẩn cả nhánh.
- [x] **BE-NH-3 · 25–27/12** — **Đã triển khai và tự kiểm.** Gom điều kiện biến thể vào cùng truy vấn tồn tại, tính giá thấp nhất thỏa lọc, giới hạn sort và phân trang, xử lý tìm không dấu. Kiểm tra số truy vấn khi tải danh sách.
- [x] **BE-NH-4 · 28/12** — **Đã triển khai và tự kiểm với đơn mẫu.** /home trả cấu hình banner, nhóm mới, nổi bật theo cờ DH, bán chạy theo số lượng đã giao và theo danh mục. Không đưa SKU tắt vào kết quả.
- [ ] **BE-NH-5 · 31/12–02/01** — **Đã triển khai trên nhánh NH.** [API Dashboard](../08-hop-dong-api.md#a02--thống-kê-quản-trị) tổng hợp theo ngày Việt Nam, lấy lượng bán từ ngày xác nhận giao thành công. Đã kiểm tra ca thu và hoàn ở hai phía của 00:00, đơn nhiều dòng, và số liệu giữ nguyên khi email gửi lại hoặc phát lại thông báo. Còn đối chiếu với dữ liệu bàn giao chung.

- [ ] **BE-NH-6 · 25–27/12 và 02/01** — **Đã có bộ lọc dùng chung, chờ tích hợp RAG.** `ProductCatalog::candidateVariants($filters)` nhận bộ lọc đã chuẩn hóa theo API danh sách và trả Query Builder trước phân trang. Trên môi trường thử có 36 sản phẩm từ `ShopCatalogSeeder`, tập SKU đo được khớp API danh sách. Truy vấn ứng viên dùng 1 câu SQL, API danh sách dùng 8 câu ở cả ba kích thước trang 1, 12 và 50. Một lần `EXPLAIN ANALYZE` trên MySQL 8.4.11 với hãng Giant, danh mục xe đạp và còn hàng trả 39 SKU trong khoảng 7 ms tại nút kết quả. Còn chạy đối chiếu với chatbot của Khang.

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

Dòng **Kiểm tra chung** ghi nhận kết quả sau tích hợp. Các dòng cũ giữ nguyên bối cảnh khi thành viên tự kiểm. Phần xác nhận ở cuối phiếu dành cho người thực hiện và người duyệt.

Cập nhật ngay trong PR của repo này. Ghi mã việc ở trên và mã dòng Word tương ứng. Mỗi lần giao thêm một dòng mới, giữ lại lịch sử cũ. Nếu bị chặn, ghi việc đang chờ, người hỗ trợ và thời điểm kiểm tra lại. Không đưa khóa dịch vụ, dữ liệu riêng hay thông tin thẻ vào minh chứng.

| Ngày và giờ | Mã việc và yêu cầu | Đã làm gì, tệp thay đổi | PR hoặc SHA BE | Phiên bản FE đã ghép | Kết quả, bằng chứng | Còn vướng và hạn |
| --- | --- | --- | --- | --- | --- | --- |
| 20/12/2026 20:03 (UTC+7) | BE-NH-1 · Dữ liệu nền A04 và A05 | Ánh xạ model, thêm ràng buộc tên danh mục gốc và seed cây hai cấp, hãng hiện/ẩn | `1ed5db5`, `dd5400a`, `300ea49` | — | Pint và 23/23 test đạt. Kiểm tra migration và seed trên MySQL 9.6 cục bộ. | Chờ Đức Huy xác nhận ID, slug và thứ tự phân trang trước mốc 21/12. |
| 25/12/2026 · **Kiểm tra chung** | BE-NH-1, 2, 3 · A04, A05, K05 | Đối chiếu model, khóa duy nhất và seeder `300ea49` | `7dcdc53` | `7954182` | 7 danh mục và 6 hãng. API danh sách trả 404 | Mở danh sách và thống nhất bộ lọc với TK |
| 27/12/2026 · **Kiểm tra chung sau 6 PR** | BE-NH-1 đến BE-NH-6 · A04, A05, K04, K05, A02 | [Rà mô hình, dữ liệu phân loại và route](#sau-6-pr) | `d6ff801` | `c274890` | Đã có dữ liệu nền. Chưa có 5 đường đọc chính cho cửa hàng và thống kê. | Cấp API phân loại, tìm kiếm và lọc dùng chung trước. |
| 26/12/2026 | BE-NH-2, BE-NH-3, BE-NH-6 · A04, A05, K05 | Thêm API danh mục, hãng, sản phẩm và truy vấn `candidateVariants` | `db3a41a`, `d7acc7a` | `242bf89` | 8/8 bài sản phẩm trên MySQL thử riêng và 6/6 unit test. Sáu bộ đối chiếu SKU khớp. Khi trang có 1 hoặc 6 sản phẩm, mỗi yêu cầu dùng 8 truy vấn gồm bộ lọc. `EXPLAIN ANALYZE` ghi nhận dùng chỉ mục theo mã sản phẩm ở bảng biến thể. | Còn CRUD quản trị và kiểm tra cùng luồng RAG. |
| 27/12/2026 | BE-NH-2, BE-NH-4 · A04, A05, K04 | CRUD quản trị, tải logo, API trang chủ và nhóm bán chạy | `8b9e4f4`, `10d61fa` | `3d7db6d`, `bac424f` | 12/12 bài taxonomy, trang chủ và sản phẩm trên MySQL thử riêng. 6/6 unit test. Kiểm 401/403, vòng lặp, trùng tên, xóa có liên kết và doanh số SKU đang bán từ đơn đã giao. | Đối chiếu đăng nhập và đơn thật khi tích hợp. |
| 27/12/2026 | BE-NH-5 · A02 · Kiểm tra chéo | Đối chiếu DB và API tổng hợp thanh toán trước/sau lỗi gửi tạm thời và phát lại cùng mã thông báo | `c81288b` | — | 15/15 bài, 168 lần xác nhận trên MySQL 9.6 thử riêng. [Kịch bản A02](#đối-chiếu-a02-khi-phát-lại-thông-báo) | Chờ ca dữ liệu chung, dashboard FE và kiểm tra Docker. |
| 27/12/2026 | BE-NH-6 · K05 | Chuẩn bị sáu ca lọc SKU để đối chiếu với chatbot | Nhánh PR BE #27 | `33590e1` | Cả sáu ca cho cùng tập SKU ở API danh sách và truy vấn ứng viên trên dữ liệu mẫu. | Chờ chạy cùng chatbot của Khang. |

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

```powershell
php vendor/bin/phpunit --filter 'DashboardMailReplayTest|QuanTriThanhToanTest|MailEventDispatcherTest'
```

### Sáu ca đối chiếu bộ lọc với chatbot · K05

Nạp `ShopCatalogSeeder` trên MySQL thử. Từ cùng bộ lọc đã chuẩn hóa, lấy ID SKU của `ProductCatalog::candidateVariants($filters)` trước phân trang. Đối chiếu với ID SKU của chatbot ở bước lọc ứng viên trước xếp hạng. So dưới dạng tập hợp và giữ mã SKU để đọc kết quả giữa các môi trường có ID khác nhau.

| Ca | Bộ lọc | SKU dự kiến |
| --- | --- | --- |
| Tên, danh mục cha, hãng | `q=Giant Contend 3`, `danh_muc[]=xe-dap`, `thuong_hieu[]=giant` | `GCT3-A-S`, `GCT3-A-M`, `GCT3-A-L`, `GCT3-B-M` |
| Mã SKU | `q=GCT3-A-L` | `GCT3-A-L` |
| Đủ điều kiện cùng SKU | `q=Giant Contend 3`, màu Xanh dương, khung M, bánh 700C, còn hàng | `GCT3-B-M` |
| Màu và giá ở hai SKU khác nhau | `q=Giant Contend 3`, màu Xanh dương, `gia_den=15000000` | Rỗng |
| Loại SKU hết hàng | `q=SALS-A-49`, `con_hang=1` | Rỗng |
| Phụ kiện trong danh mục con | `q=CPC21-B`, `danh_muc[]=phu-kien`, `thuong_hieu[]=camelbak`, `con_hang=1` | `CPC21-B` |

Ca tự kiểm `ProductListingTest::test_rag_handoff_cases_match_product_listing_and_expected_shop_skus` dùng cùng sáu bộ lọc để so API danh sách và truy vấn ứng viên. Còn xác nhận cột kết quả của chatbot với Khang sau khi nối dịch vụ.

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
| BE-NH-T1 · 25/12/2026 | Thử trùng tên, vòng lặp và xóa hãng có tham chiếu | Theo T1 ở trên | Đã xác nhận chặn trùng tên, còn hai trường hợp chưa chạy | Kiểm tra một phần | Xem kết quả chung |
| BE-NH-T2 | — | — | — | Chưa chạy | — |
| BE-NH-T3 | — | — | — | Chưa chạy | — |
| BE-NH-T4 | — | — | — | Chưa chạy | — |
| BE-NH-T1 · một phần · 25/12/2026 | Tạo lặp tên danh mục gốc trong bộ thử giỏ | MySQL từ chối tên trùng | 1062 khi tên gốc đã tồn tại | Đạt riêng điều kiện trùng tên | [Migration](../../api/database/migrations/2026_12_20_200000_enforce_unique_root_category_names.php) |
| BE-NH-3 · sau 6 PR · 27/12/2026 | Đối chiếu route danh sách với route chi tiết sản phẩm | Có GET danh sách và chi tiết riêng | Có chi tiết, thiếu GET danh sách | Rà mã, chưa chạy lọc thật | [Định tuyến](../../api/routes/api.php) |

### Chốt bàn giao

- [ ] Đã đính kèm kết quả test MySQL, quyền truy cập, ví dụ request/response và migration hoặc cấu hình cần thêm.
- [ ] Đã nêu cách chạy lại, lỗi còn tồn tại và phần ngoài phạm vi.
- [ ] Đã liên kết PR của cả hai repo và cập nhật dòng phụ trách trong bảng kiểm chung sau khi được duyệt.
- [ ] Đã gửi phần PDF, chuẩn bị demo và xác nhận không còn dữ liệu nhạy cảm trong bằng chứng.

| Người xác nhận | Ngày | Phiên bản đã kiểm | Nhận xét, yêu cầu sửa hoặc kết luận |
| --- | --- | --- | --- |
| Nguyễn Huỳnh | — | — | Chưa tự xác nhận |
| Trương Đức Huy | — | — | Chưa duyệt |
