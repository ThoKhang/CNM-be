# Đối chiếu tư liệu hãng và cỡ xe · 2.1B.1 và 2.1B.2

[Quy trình nhập và duyệt](RAG_KNOWLEDGE_BASE.md) · [Biên bản kiểm thử](RAG_KNOWLEDGE_TEST_REPORT.md) · [Danh mục mẫu](../../api/database/seeders/data/catalog.php) · [Hồ sơ hãng](../../api/resources/rag/references.json) · [Các khoảng chiều cao](../../api/resources/rag/sources.json)

**Mốc rà soát 29/12/2026 giờ Việt Nam** tương ứng ngày 28/12 UTC của trường `ngay_xac_minh`. Đã xem tư liệu của 24 xe và 12 phụ kiện. Năm xe 3D minh họa nằm ngoài nhóm 36 sản phẩm này. Không dùng hình ảnh để suy ra linh kiện hay cỡ khung.

| Kết quả | Số mẫu | Phạm vi có thể kiểm thử |
| --- | ---: | --- |
| Có cấu hình hãng và bảng cỡ | 12 | Đối chiếu 36 khoảng cm của Giant với đúng nhãn khung trong danh mục. |
| Có cấu hình hãng, thiếu bảng cỡ đủ căn cứ | 5 | Chỉ dùng thông số của bản Specialized đã ghi rõ năm và thị trường. |
| Còn chờ xác nhận cấu hình | 19 | 7 xe và 12 phụ kiện. Các ghi chú nghiên cứu dưới đây chỉ để đối chiếu, không được lập chỉ mục như dữ kiện hãng. |

## 2.1B.1 · Dữ liệu có thể sử dụng

Danh mục thử không có trường năm sản xuất của từng chiếc xe. Mỗi hồ sơ chọn một phiên bản tham khảo công khai của đúng tên mẫu, đối chiếu chất liệu, thiết kế, cỡ bánh và thông số ghi trong hồ sơ. Trường `da_doi_chieu` chỉ xác nhận phạm vi này. **Phải nêu thị trường và đời xe khi trích dẫn**. Người duyệt cần xác nhận cấu hình thực tế của cửa hàng trước khi công bố. Giá, màu, hàng còn bán và số lượng tồn phải tra trực tiếp theo SKU.

Các trường của cửa hàng nằm trong `metadata.thong_so`. Chỉ những chi tiết đọc được từ tài liệu hãng mới xuất hiện trong `metadata.tai_lieu.thong_so_hang`. Đường dẫn trong tên mẫu bên dưới mở trang gốc. Nên đối chiếu lại tiêu đề vì một số URL có thể chuyển sang đời mới. Hạn nội bộ được đặt sau sáu tháng, lúc 00:00 UTC ngày 28/06/2027. Đó là mốc nhóm cần kiểm tra lại hồ sơ.

| Tài liệu chính | Thị trường và đời tham khảo | Ví dụ thông số đối chiếu | Cỡ khung |
| --- | --- | --- | --- |
| [Giant Contend 3](https://www.giant-bicycles.com/us/contend-3-2025) | US 2025 | Nhôm ALUXX · Tay đề Shimano Claris | Có bảng bên dưới |
| [Giant Defy Advanced 2](https://www.giant-bicycles.com/us/defy-advanced-2-2026) | US 2026 | Carbon Advanced-grade Composite · Cọc yên Giant D-Fuse composite | Có bảng bên dưới |
| [Giant TCR Advanced 2 KOM](https://www.giant-bicycles.com/ca/tcr-advanced-2--kom-) | CA 2026 | Carbon Advanced-grade Composite · Líp Shimano 105, 12 tốc độ, 11–36 răng | Có bảng bên dưới |
| [Specialized Allez Sport](https://www.specialized.com/us/en/allez-sport/p/154238) | US 2019 | Nhôm E5 Premium · Phuộc Carbon FACT | Chờ bảng chiều cao |
| [Specialized Tarmac SL8 Comp](https://www.specialized.com/us/en/tarmac-sl8-comp-shimano-105-di2/p/4221578) | US 2026 | Carbon FACT 10r · Phuộc Carbon FACT 10r | Chờ bảng chiều cao |
| [Giant Talon 2](https://www.giant-bicycles.com/us/talon-2-2027) | US 2027 | Nhôm ALUXX · Phuộc SXC32-3 RL, lò xo | Có bảng bên dưới |
| [Giant Fathom 2](https://www.giant-bicycles.com/us/fathom-2-2022) | US 2022 | Nhôm ALUXX SL · Phuộc Giant Crest 34 RCL, hành trình 130 mm | Có bảng bên dưới |
| [Giant Stance](https://www.giant-bicycles.com/us/stance) | US 2026 | Nhôm ALUXX, hệ thống FlexPoint 130 mm · Phuộc Giant STL 34, hành trình 140 mm | Có bảng bên dưới |
| [Specialized Rockhopper Sport 29](https://www.specialized.com/us/en/rockhopper-sport-29/p/199575) | US 2022 | Nhôm A1 Premium · Phuộc SR Suntour XCM 29 | Chờ bảng chiều cao |
| [Giant Escape 3](https://www.giant-bicycles.com/us/escape-3-2024) | US 2024 | Nhôm ALUXX · Tay đề Shimano ST-EF41 3×7 | Có bảng bên dưới |
| [Giant Roam 2 Disc](https://www.giant-bicycles.com/us/roam-2-disc-2021) | US 2021 | Nhôm ALUXX · Phuộc SR Suntour NEX HLO, hành trình 63 mm | Có bảng bên dưới |
| [Giant FastRoad AR 2](https://www.giant-bicycles.com/us/fastroad-ar-2-2027) | US 2027 | Nhôm ALUXX · Tay lái Sport Flat HL-MTB300BT | Có bảng bên dưới |
| [Specialized Sirrus 2.0](https://www.specialized.com/us/en/sirrus-20/p/200206) | US 2022 | Nhôm A1 Premium · Tay đề microSHIFT SL-R758, hệ 2×8 | Chờ bảng chiều cao |
| [Giant Revolt 2](https://www.giant-bicycles.com/us/revolt-2-2026) | US 2026 | Nhôm ALUXX, trục sau 12×142 mm · Phuộc Advanced-grade Composite | Có bảng bên dưới |
| [Giant Revolt Advanced 2](https://www.giant-bicycles.com/us/revolt-advanced-2-2026) | US 2026 | Carbon Advanced-grade Composite · Tay đề Shimano GRX RX-610 2×12 | Có bảng bên dưới |
| [Giant Revolt X Advanced Pro 2](https://www.giant-bicycles.com/gb/revolt-x-advanced-pro-2-2024) | GB 2024 | Carbon Advanced-grade Composite · Phuộc RockShox Rudy XPLR, hành trình 40 mm | Có bảng bên dưới |
| [Specialized Diverge E5](https://www.specialized.com/us/en/diverge-e5-shimano-claris/p/217060) | US 2023 | Nhôm E5 Premium · Phuộc Carbon FACT | Chờ bảng chiều cao |

Với TCR Advanced 2 KOM đã chọn trang Canada và với Revolt X Advanced Pro 2 đã chọn trang Anh vì có cả cấu hình và hướng dẫn cỡ của cùng phiên bản. Talon 2 và FastRoad AR 2 có tên đời 2027 do hãng công bố. Talon 2 chỉ lấy cấu hình bánh 29 inch. Tarmac SL8 Comp đối chiếu bản Shimano 105 Di2, Diverge E5 đối chiếu bản Shimano Claris. Nếu xe thực tế khác cấu hình này, giữ nháp và thay hồ sơ.

## 2.1B.2 · Bảng cỡ theo mẫu

Các khoảng là **chiều cao người đạp theo cm**, lấy từ mục *Sizing Guide and Geometry* trên chính trang cấu hình. Đã đối chiếu nhãn `ML` của Giant với `M/L` trong dữ liệu mẫu. Chỉ giữ các nhãn tương ứng với khung đang bán. Không tự lấp khoảng trống giữa hai cỡ hoặc dùng chiều dài ống khung thay chiều cao người đạp.

| Mẫu và tài liệu | Thị trường | Khoảng áp dụng trong danh mục |
| --- | --- | --- |
| [Giant Contend 3](https://www.giant-bicycles.com/us/contend-3-2025) | US 2025 | S 165–175 · M 171–181 · L 183–193 |
| [Giant Defy Advanced 2](https://www.giant-bicycles.com/us/defy-advanced-2-2026) | US 2026 | S 166–174 · M 172–180 · M/L 178–186 |
| [Giant TCR Advanced 2 KOM](https://www.giant-bicycles.com/ca/tcr-advanced-2--kom-) | CA 2026 | S 165–175 · M 171–181 · M/L 177–187 |
| [Giant Talon 2](https://www.giant-bicycles.com/us/talon-2-2027) | US 2027 | M 169–179 · L 176–186 · XL 183–193 |
| [Giant Fathom 2](https://www.giant-bicycles.com/us/fathom-2-2022) | US 2022 | S 163–172 · M 171–180 · L 179–188 |
| [Giant Stance](https://www.giant-bicycles.com/us/stance) | US 2026 | M 171–180 · L 179–188 · XL 187–198 |
| [Giant Escape 3](https://www.giant-bicycles.com/us/escape-3-2024) | US 2024 | S 160–170 · M 170–180 · L 180–190 |
| [Giant Roam 2 Disc](https://www.giant-bicycles.com/us/roam-2-disc-2021) | US 2021 | S 160–170 · M 170–180 · L 180–190 |
| [Giant FastRoad AR 2](https://www.giant-bicycles.com/us/fastroad-ar-2-2027) | US 2027 | S 160–170 · M 170–180 · M/L 175–185 |
| [Giant Revolt 2](https://www.giant-bicycles.com/us/revolt-2-2026) | US 2026 | S 159–171 · M 169–181 · M/L 174–186 |
| [Giant Revolt Advanced 2](https://www.giant-bicycles.com/us/revolt-advanced-2-2026) | US 2026 | S 159–171 · M 169–181 · M/L 174–186 |
| [Giant Revolt X Advanced Pro 2](https://www.giant-bicycles.com/gb/revolt-x-advanced-pro-2-2024) | GB 2024 | S 159–171 · M 169–181 · M/L 174–186 |

- **Hai cỡ giao nhau** · 170 cm với Escape 3 bản US 2024 nằm ở cả S và M. Giữ cả hai để khách đối chiếu và thử xe.
- **Khoảng trống** · 182 cm với Contend 3 bản US 2025 nằm giữa M và L của cửa hàng. Hãng có ML nhưng bộ SKU đang bán không có cỡ này. Kết quả phải rỗng. Không ép sang L.
- **Chưa có bảng** · Năm mẫu Specialized kể trên có thông số hình học hoặc liên kết hướng dẫn, nhưng chưa xác minh được khoảng chiều cao theo từng khung của đúng bản. Không lấy bảng của một dòng xe tương tự.
- **Thiếu hoặc sai phiên bản** · Hỏi khách về đời xe, bản bán và mã hàng. Nếu chưa đối chiếu được thì chuyển nhân viên. Một khung phù hợp chiều cao vẫn có thể hết hàng.

## 7 xe cần kiểm tiếp

| Tài liệu đã tra | Dữ kiện để nhận diện | Việc còn thiếu |
| --- | --- | --- |
| [Trek Domane AL 2 Gen 4](https://www.trekbikes.com/us/en_US/bikes/road-bikes/performance-road-bikes/domane/domane-al/domane-al-2-gen-4/a/5301358/) | Nhôm Alpha 100, tay đề Claris 8 tốc độ. | Thiếu năm và khoảng theo chiều cao cho 50, 52, 54. Không áp bảng Gen 3. |
| [Trek Marlin 5 Gen 3](https://www.trekbikes.com/us/en_US/bikes/mountain-bikes/cross-country-mountain-bikes/marlin/marlin-5-gen-3/a/5292526/) | Khung Alpha Silver, tay đề Shimano U4000 9 tốc độ. | Chưa chốt năm và cỡ M, M/L, L cho bản bánh 29 inch. |
| [Cannondale Trail 5](https://www.cannondale.com/en/bikes/mountain/trail-bikes/trail/trail-5) | Mã C26503U, nhôm SmartForm C3, líp 10 tốc độ. | Cần xác nhận năm, thị trường và bảng M, L, XL của mã này. |
| [Trek FX 2 Gen 4](https://www.trekbikes.com/us/en_US/bikes/hybrid-bikes/active-fitness-bikes/fx/f/F421/fx-2-gen-4/40815/5292992/) | Trang nhóm FX 2 ghi nhôm Alpha Gold, Shimano U4000 9 tốc độ. | Cần xác nhận đúng Gen 4, năm và bảng S, M, L. |
| [Cannondale Quick 3](https://www.cannondale.com/en-us/bikes/active/fitness/quick/quick-3) | Mã C3105GU, nhôm SmartForm C3, Shimano Essa 8 tốc độ. | Thiếu năm và bảng S, M, L ứng với đúng mã. |
| [Trek Checkpoint ALR 5 Gen 3](https://www.trekbikes.com/us/en_US/bikes/bikepacking-touring-bikes/checkpoint/checkpoint-alr/f/F224-2/checkpoint-alr-5-gen-3/49946/5332798/) | Nhôm Alpha 300, phuộc carbon, SRAM Apex 12 tốc độ. | Thiếu năm và bảng S, M, ML. Giữ đúng mã ML của danh mục. |
| [Cannondale Topstone 4](https://www.cannondale.com/en/bikes/road/gravel/topstone-alloy/topstone-4) | Mã C15801M, nhôm SmartForm C2, microSHIFT Advent X 10 tốc độ. | Cần năm, thị trường và bảng S, M, L. |

## 12 phụ kiện cần kiểm tiếp

Các trang sau xác nhận tên, mã hoặc một số thông số nhưng chưa đủ cơ sở gắn năm mẫu theo quy tắc hiện tại. Giữ nguyên `cho_doi_chieu`. Không lấy năm ở chân trang, năm mua hàng hay năm truy cập làm năm mẫu. Khi hãng không định danh phụ kiện bằng năm, nhóm cần thống nhất cách quản lý theo mã phiên bản của hãng trước khi dùng trong kho.

| Tài liệu đã tra | Dữ kiện để nhận diện | Ghi chú phân biệt |
| --- | --- | --- |
| [CamelBak Podium Chill 21oz](https://www.camelbak.com/product/podium%C2%AE-chill%E2%84%A2-21oz-bike-bottle/CB-1874.html) | Bình 21 oz, cấu trúc hai lớp. | Mã CB-1874. |
| [CamelBak Podium Dirt Series 21oz](https://www.camelbak.com/product/podium%C2%AE-dirt-series-21oz-bike-bottle/CB-1902.html) | Bình Dirt Series 21 oz. | Mã CB-1902. Giữ riêng dòng Dirt Series Chill. |
| [CamelBak Podium 24oz](https://www.camelbak.com/product/podium%C2%AE-24oz-bike-bottle/CB-1875.html) | Bình Podium 24 oz. | Mã CB-1875. |
| [Giro Register Mips II](https://www.giro.com/product/register-mips-ii-helmet/100000000200000175.html) | Khóa chỉnh Roc Loc Sport Mips. | Mã 100000000200000175. |
| [Giro Syntax Mips](https://www.giro.com/product/syntax-mips-helmet/100000000300000101.html) | Khóa chỉnh Roc Loc 5 Air Mips, 280 g ở cỡ M. | Mã 100000000300000101. |
| [Giro Fixture Mips II](https://www.giro.com/product/fixture-mips-ii-helmet/100000002400000017.html) | Khóa chỉnh Roc Loc Sport, 330 g ở cỡ UA. | Mã 100000002400000017. |
| [Lezyne Hecto Drive 500XL](https://ride.lezyne.com/products/hecto-drive-500xl-1) | Đèn trước, tối đa 500 lm. | Pin 650 mAh. |
| [Lezyne KTV Drive Pro+ Rear](https://ride.lezyne.com/products/ktv-drive-pro-plus-rear) | Đèn sau, tối đa 150 lm. | Phân biệt bản Pro+ với bản Ai Alert. |
| [Lezyne Lite Drive 1200+](https://ride.lezyne.com/products/lite-drive-1200-plus-led-front-bike-light) | Đèn trước, tối đa 1.200 lm. | Pin 3.800 mAh. |
| [Lezyne Pocket Drive](https://ride.lezyne.com/products/pocket-drive-compact-road-bike-and-gravel-bike-hand-pump) | Bơm tay, tối đa 160 psi. | Van Presta và Schrader. |
| [Lezyne Macro Floor Drive ABS](https://ride.lezyne.com/products/macro-floor-drive-abs-bike-floor-pump) | Bơm sàn, tối đa 220 psi. | Van Presta và Schrader. |
| [Lezyne Pressure Drive](https://ride.lezyne.com/products/lezyne-pressure-drive-road-gravel-mtb-bike-hand-pump) | Bơm tay, tối đa 120 psi. | Van Presta và Schrader. |

## Rà lại trước khi duyệt

1. Đức Huy đối chiếu năm, thị trường, hình dạng khung, vật liệu, cỡ bánh và biến thể đang bán với phiên bản cửa hàng. Đánh dấu riêng cấu hình thay thế có thể khác theo lô.
2. Khang đối chiếu lại URL, dữ kiện, hạn nội bộ và dấu của cả hai mã `sp-`, `co-`. Dùng `rag:audit --json` để xem `tai_lieu`, `khung_dang_ban`, `khoang_cm` của từng nguồn. Nếu có sai khác, ghi lý do và giữ nháp.
3. Chạy kiểm thử trên máy mới và DB nâng cấp. Thử hai đầu khoảng, cỡ giao nhau, khoảng trống, mẫu khác, phiên bản hết hạn và đã thu hồi. Lưu bằng chứng trong [phiếu BE của Khang](../bao-cao/tran-van-tho-khang.md).
4. Người duyệt đọc lại từng phiên bản trước khi dùng API công bố. Sau khi duyệt, kiểm tra lại câu hỏi với lệnh tìm kiếm không có `--preview`. Lưu kết quả thực tế riêng với kết quả xem trước.
