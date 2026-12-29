# Đối chiếu tư liệu hãng và cỡ xe · 2.1B.3

> **3.2C · 29/12/2026** · [Phạm vi hiện tại và cách chạy](RAG_REVIEW_32C.md). Local đã duyệt 137 nguồn, còn 13 mã chờ xác minh và 5 mã minh họa. Các số liệu bên dưới ghi nhận lần kiểm trước.

[Quy trình nhập và duyệt](RAG_KNOWLEDGE_BASE.md) · [Biên bản kiểm thử](RAG_KNOWLEDGE_TEST_REPORT.md) · [Danh mục mẫu](../../api/database/seeders/data/catalog.php) · [Hồ sơ hãng](../../api/resources/rag/references.json) · [Các khoảng chiều cao](../../api/resources/rag/sources.json)

**29/12/2026** · Đã đối chiếu 36 hồ sơ sản phẩm và 24 bảng cỡ. 23 bảng đủ khung đang bán, một bảng còn thiếu cỡ 50. Năm xe showroom 3D chỉ để minh họa. Chưa duyệt nguồn công khai.

| Phạm vi | Số mẫu | Bằng chứng |
| --- | ---: | --- |
| Giant | 12 | Đời, thị trường và bảng cỡ trên trang cấu hình. |
| Specialized | 5 | Đời xe và bảng chọn cỡ do từng trang sản phẩm tham chiếu. |
| Trek | 4 | Mã trang sản phẩm và thế hệ. Chưa xác định năm mẫu. Không dùng số Gen làm năm. |
| Cannondale | 3 | Mã xe, năm mẫu và chiều cao từ dữ liệu công khai phục vụ bộ chọn cỡ. |
| Phụ kiện | 12 | Mã trang hoặc đường dẫn sản phẩm. Chưa xác định năm mẫu. |

**Đọc đúng phạm vi.** Đây là tài liệu cho phiên bản tham khảo của hãng. Mã hãng có thể là mã của một màu cụ thể hoặc trang chung. Trước khi công bố cần đối chiếu với SKU của cửa hàng. Hỏi đời xe, quốc gia hoặc mã khác với tài liệu thì tra lại hoặc hỏi thêm. Giá và tồn phải kiểm tra trực tiếp trong danh mục.

## 2.1B.1 · Dữ liệu có thể sử dụng

Danh mục thử không có trường năm sản xuất của từng chiếc xe. Mỗi hồ sơ chọn một phiên bản tham khảo công khai của đúng tên mẫu, đối chiếu chất liệu, thiết kế, cỡ bánh và thông số ghi trong hồ sơ. Trường `da_doi_chieu` chỉ xác nhận phạm vi này. **Nêu thị trường và đời nếu có, nếu thiếu năm phải ghi rõ và dẫn mã tham chiếu**. Người duyệt cần xác nhận cấu hình thực tế của cửa hàng trước khi công bố. Giá, màu, hàng còn bán và số lượng tồn phải tra trực tiếp theo SKU.

Các trường của cửa hàng nằm trong `metadata.thong_so`. Chỉ những chi tiết đọc được từ tài liệu hãng mới xuất hiện trong `metadata.tai_lieu.thong_so_hang`. Đường dẫn trong tên mẫu bên dưới mở trang gốc. Nên đối chiếu lại tiêu đề vì một số URL có thể chuyển sang đời mới. Hạn nội bộ được đặt sau sáu tháng, lúc 00:00 UTC ngày 28/06/2027. Đó là mốc nhóm cần kiểm tra lại hồ sơ.

| Tài liệu chính | Thị trường và đời tham khảo | Ví dụ thông số đối chiếu | Cỡ khung |
| --- | --- | --- | --- |
| [Giant Contend 3](https://www.giant-bicycles.com/us/contend-3-2025) | US 2025 | Nhôm ALUXX · Tay đề Shimano Claris | Có bảng bên dưới |
| [Giant Defy Advanced 2](https://www.giant-bicycles.com/us/defy-advanced-2-2026) | US 2026 | Carbon Advanced-grade Composite · Cọc yên Giant D-Fuse composite | Có bảng bên dưới |
| [Giant TCR Advanced 2 KOM](https://www.giant-bicycles.com/ca/tcr-advanced-2--kom-) | CA 2026 | Carbon Advanced-grade Composite · Líp Shimano 105, 12 tốc độ, 11–36 răng | Có bảng bên dưới |
| [Specialized Allez Sport](https://www.specialized.com/us/en/allez-sport/p/154238) | US 2019 | Nhôm E5 Premium · Phuộc Carbon FACT | Xem 2.1B.3 |
| [Specialized Tarmac SL8 Comp](https://www.specialized.com/us/en/tarmac-sl8-comp-shimano-105-di2/p/4221578) | US 2026 | Carbon FACT 10r · Phuộc Carbon FACT 10r | Xem 2.1B.3 |
| [Giant Talon 2](https://www.giant-bicycles.com/us/talon-2-2027) | US 2027 | Nhôm ALUXX · Phuộc SXC32-3 RL, lò xo | Có bảng bên dưới |
| [Giant Fathom 2](https://www.giant-bicycles.com/us/fathom-2-2022) | US 2022 | Nhôm ALUXX SL · Phuộc Giant Crest 34 RCL, hành trình 130 mm | Có bảng bên dưới |
| [Giant Stance](https://www.giant-bicycles.com/us/stance) | US 2026 | Nhôm ALUXX, hệ thống FlexPoint 130 mm · Phuộc Giant STL 34, hành trình 140 mm | Có bảng bên dưới |
| [Specialized Rockhopper Sport 29](https://www.specialized.com/us/en/rockhopper-sport-29/p/199575) | US 2022 | Nhôm A1 Premium · Phuộc SR Suntour XCM 29 | Xem 2.1B.3 |
| [Giant Escape 3](https://www.giant-bicycles.com/us/escape-3-2024) | US 2024 | Nhôm ALUXX · Tay đề Shimano ST-EF41 3×7 | Có bảng bên dưới |
| [Giant Roam 2 Disc](https://www.giant-bicycles.com/us/roam-2-disc-2021) | US 2021 | Nhôm ALUXX · Phuộc SR Suntour NEX HLO, hành trình 63 mm | Có bảng bên dưới |
| [Giant FastRoad AR 2](https://www.giant-bicycles.com/us/fastroad-ar-2-2027) | US 2027 | Nhôm ALUXX · Tay lái Sport Flat HL-MTB300BT | Có bảng bên dưới |
| [Specialized Sirrus 2.0](https://www.specialized.com/us/en/sirrus-20/p/200206) | US 2022 | Nhôm A1 Premium · Tay đề microSHIFT SL-R758, hệ 2×8 | Xem 2.1B.3 |
| [Giant Revolt 2](https://www.giant-bicycles.com/us/revolt-2-2026) | US 2026 | Nhôm ALUXX, trục sau 12×142 mm · Phuộc Advanced-grade Composite | Có bảng bên dưới |
| [Giant Revolt Advanced 2](https://www.giant-bicycles.com/us/revolt-advanced-2-2026) | US 2026 | Carbon Advanced-grade Composite · Tay đề Shimano GRX RX-610 2×12 | Có bảng bên dưới |
| [Giant Revolt X Advanced Pro 2](https://www.giant-bicycles.com/gb/revolt-x-advanced-pro-2-2024) | GB 2024 | Carbon Advanced-grade Composite · Phuộc RockShox Rudy XPLR, hành trình 40 mm | Có bảng bên dưới |
| [Specialized Diverge E5](https://www.specialized.com/us/en/diverge-e5-shimano-claris/p/217060) | US 2023 | Nhôm E5 Premium · Phuộc Carbon FACT | Xem 2.1B.3 |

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
- **Thiếu dữ liệu** · Hỏi khách về mã hàng hoặc phiên bản. Nếu không xác nhận được thì nhờ nhân viên. Chiều cao trong khoảng không bảo đảm còn hàng hay chắc chắn phù hợp.

## 2.1B.3 · Bảy cấu hình bổ sung

Các hồ sơ mới được kiểm ngày 29/12/2026 UTC, hẹn kiểm lại ngày 29/06/2027 UTC. Riêng năm bảng Specialized kế thừa hạn sớm hơn của hồ sơ xe. Đường dẫn tên mẫu là trang cấu hình. Mở trường `url_bo_sung` để kiểm nguồn chọn cỡ khi dữ liệu nằm ở tài liệu riêng.

| Mẫu | Thị trường, đời nếu có và mã | Tay đề | Phanh |
| --- | --- | --- | --- |
| [Trek Domane AL 2 Gen 4](https://www.trekbikes.com/pl/pl_PL/bikes/road-bikes/performance-road-bikes/domane/domane-al/f/F221-5/domane-al-2-gen-4/41587/5301359/) | PL · 5301359 | Shimano Claris ST-R2000 8 tốc độ | Đĩa cơ Tektro C550 |
| [Trek Marlin 5 Gen 3](https://www.trekbikes.com/gb/en_GB/bikes/mountain-bikes/cross-country-mountain-bikes/marlin/marlin-5-gen-3/a/5292525/) | GB · 5292525 | Shimano U4000 9 tốc độ | Đĩa dầu Tektro HD-M275 hoặc HD-M276 tùy cấu hình |
| [Trek FX 2 Gen 4](https://www.trekbikes.com/us/en_US/bikes/hybrid-bikes/active-fitness-bikes/fx/f/F421/fx-2-gen-4/40815/5292983/) | US · 5292983 | Shimano U4000 9 tốc độ | Đĩa dầu Tektro HD-R280 |
| [Trek Checkpoint ALR 5 Gen 3](https://www.trekbikes.com/us/en_US/bikes/bikepacking-touring-bikes/checkpoint/checkpoint-alr/f/F224-2/checkpoint-alr-5-gen-3/49946/5332798/) | US · 5332798 | SRAM Apex 12 tốc độ | Đĩa dầu SRAM Apex D1 |
| [Cannondale Trail 5](https://www.cannondale.com/en/bikes/mountain/trail-bikes/trail/trail-5) | INT · 2023 · C26503U | microSHIFT Advent X 10 tốc độ | Đĩa dầu Tektro M275 |
| [Cannondale Quick 3](https://www.cannondale.com/en-us/bikes/active/fitness/quick/quick-3) | US · 2026 · C3105GU | Shimano Essa RapidFire 8 tốc độ | Đĩa dầu Shimano MT200 |
| [Cannondale Topstone 4](https://www.cannondale.com/en/bikes/road/gravel/topstone-alloy/topstone-4) | INT · 2021 · C15801M | microSHIFT Advent X 10 tốc độ | Đĩa cơ Promax Render R |

### 12 bảng chiều cao mới

| Mẫu và cấu hình | Tài liệu chọn cỡ | Các khoảng chiều cao theo cm, gồm hai đầu |
| --- | --- | --- |
| [Specialized Allez Sport](https://www.specialized.com/us/en/allez-sport/p/154238) | [Dữ liệu hãng](https://resources.specialized.com/image/sizeChartAllez) | 49 155–163 · 52 163–170 · 54 170–175 |
| [Specialized Tarmac SL8 Comp](https://www.specialized.com/us/en/tarmac-sl8-comp-shimano-105-di2/p/4221578) | [Dữ liệu hãng](https://media.specialized.com/size-charts/all-size-charts_12_16_2026.json) | 49 155–163 · 52 163–170 · 54 170–175 |
| [Specialized Rockhopper Sport 29](https://www.specialized.com/us/en/rockhopper-sport-29/p/199575) | [Dữ liệu hãng](https://resources.specialized.com/image/SCOM-10124-Rockhopper) | M 163–178 · L 175–185 · XL 183–195 |
| [Specialized Sirrus 2.0](https://www.specialized.com/us/en/sirrus-20/p/200206) | [Dữ liệu hãng](https://resources.specialized.com/image/sizeChartSirrus) | S 155–165 · M 165–175 · L 175–183 |
| [Specialized Diverge E5](https://www.specialized.com/us/en/diverge-e5-shimano-claris/p/217060) | [Dữ liệu hãng](https://resources.specialized.com/image/SCOM-9828-Diverge-Vertical) | 49 152–163 · 52 163–170 · 54 170–178 |
| [Trek Domane AL 2 Gen 4](https://www.trekbikes.com/pl/pl_PL/bikes/road-bikes/performance-road-bikes/domane/domane-al/f/F221-5/domane-al-2-gen-4/41587/5301359/) | Mục chọn cỡ trên trang mẫu | 52 163–168 · 54 168–174 |
| [Trek Marlin 5 Gen 3](https://www.trekbikes.com/gb/en_GB/bikes/mountain-bikes/cross-country-mountain-bikes/marlin/marlin-5-gen-3/a/5292525/) | Mục chọn cỡ trên trang mẫu | M 165–177 · M/L 173–180 · L 177–188 |
| [Trek FX 2 Gen 4](https://www.trekbikes.com/us/en_US/bikes/hybrid-bikes/active-fitness-bikes/fx/f/F421/fx-2-gen-4/40815/5292983/) | Mục chọn cỡ trên trang mẫu | S 155–165 · M 165–175 · L 175–186 |
| [Trek Checkpoint ALR 5 Gen 3](https://www.trekbikes.com/us/en_US/bikes/bikepacking-touring-bikes/checkpoint/checkpoint-alr/f/F224-2/checkpoint-alr-5-gen-3/49946/5332798/) | Mục chọn cỡ trên trang mẫu | S 158–164 · M 164–177 · ML 177–188 |
| [Cannondale Trail 5](https://www.cannondale.com/en/bikes/mountain/trail-bikes/trail/trail-5) | [Dữ liệu hãng](https://www.cannondale.com/en/api/products/7658-COLL2023) | M 162–172 · L 170–182 · XL 182–190 |
| [Cannondale Quick 3](https://www.cannondale.com/en-us/bikes/active/fitness/quick/quick-3) | [Dữ liệu hãng](https://www.cannondale.com/en-us/api/products/0754-COLL2026) | S 157–170 · M 165–177 · L 175–187 |
| [Cannondale Topstone 4](https://www.cannondale.com/en/bikes/road/gravel/topstone-alloy/topstone-4) | [Dữ liệu hãng](https://www.cannondale.com/en/api/products/2937-2021) | S 162–175 · M 170–185 · L 180–193 |

- **Trek Domane AL 2 Gen 4** · [Bản PL 5301359](https://www.trekbikes.com/pl/pl_PL/bikes/road-bikes/performance-road-bikes/domane/domane-al/f/F221-5/domane-al-2-gen-4/41587/5301359/) liệt kê 49, 52, 54 trong nhóm cỡ nhỏ liên quan. Danh mục có 50, 52, 54. Giữ 52 và 54. Cỡ 50 phải trả `khong_co_du_lieu` khi hỏi kèm chiều cao. Đức Huy cần kiểm lại mã và nhãn trên khung. Nếu đổi SKU, kiểm cả đơn và lịch sử kho trước khi sửa dữ liệu. Nếu 50 đúng, cần tài liệu riêng của phiên bản ấy. Không tự đổi 49 thành 50 để xóa cảnh báo.
- **Trek Marlin và Checkpoint** · Đối chiếu ML với M/L, giữ nguyên chữ ghi trong SKU. Chỉ dùng cấu hình bánh 29 của Marlin. Với [nhóm Checkpoint](https://www.trekbikes.com/us/en_US/bikes/bikepacking-touring-bikes/checkpoint/checkpoint-alr/f/F224-2/), xác nhận mẫu được chọn là ALR 5 Gen 3 mã 5332798 trước khi đọc bảng.
- **Rà lại 3.1C** · Giữ nháp hồ sơ cùng bảng cỡ Domane và Diverge. Riêng FX 2 Gen 4, trang 5292983 có cấu hình và kích thước hình học, chưa kiểm lại được khoảng chiều cao người lái trong lượt này. Giữ nháp bảng cỡ FX, xem [phiếu duyệt](RAG_CURATION.md) để phân biệt với hồ sơ sản phẩm.
- **Specialized** · Allez, Rockhopper và Sirrus dùng hình được trang sản phẩm liên kết. Tarmac dùng phần Metric, CS ID `1322750913`. Diverge E5 2023 có cỡ 49, 52, 54 trong hình học mẫu. Dùng hàng Diverge trên [hình của hãng](https://resources.specialized.com/image/SCOM-9828-Diverge-Vertical), không lấy STR hay EVO. [Dữ liệu chung mới hơn](https://media.specialized.com/size-charts/all-size-charts_12_16_2026.json) mục `1322511375` ghi 48 và 50 trong phần Metric, khác hình và dãy cỡ của bản 2023. Cần kiểm lại cỡ 49 trước khi duyệt.
- **Cannondale** · `INT` chỉ trang quốc tế tiếng Anh không nêu quốc gia. Kiểm `ModelYear` và chỉ dùng `Variants` có SKU bắt đầu bằng mã hãng đã ghi. Quy đổi SM, MD, LG thành S, M, L. Trường `MinHeight` và `MaxHeight` tính bằng inch. [Bộ chọn cỡ của hãng](https://www.cannondale.com/Areas/Cannondale/Assets/js/pdp.js?v=1.7.6) hiển thị cm bằng cách lấy phần nguyên sau khi nhân 2,54. Ví dụ M của Quick 3 từ 65 đến 70 inch, bảng hiển thị 165–177 cm. Đây là khoảng tham khảo theo cách hiển thị đó.

## 12 phụ kiện bổ sung

Dùng mã trang cho CamelBak và Giro. Với Lezyne, `ma_hang` là phần định danh sau `/products/` của trang Mỹ, không phải SKU của từng màu. Chọn đúng phiên bản, đặc biệt bản KTV Drive Pro+ Rear và loại đầu bơm Macro Floor Drive ABS. Không suy năm mẫu từ ngày truy cập.

| Mẫu | Thông số đã kiểm | Cách chọn do nhóm biên soạn |
| --- | --- | --- |
| [CamelBak Podium Chill 21oz](https://www.camelbak.com/product/podium%C2%AE-chill%E2%84%A2-21oz-bike-bottle/CB-1874.html) | 21 oz · 99 g | Chọn bình hai lớp khi ưu tiên giữ mát. Kiểm tra gọng và khoảng trống cho bình cao 23,8 cm |
| [CamelBak Podium Dirt Series 21oz](https://www.camelbak.com/product/podium%C2%AE-dirt-series-21oz-bike-bottle/CB-1902.html) | 21 oz · 79 g | Cân nhắc bản có nắp che nếu thường đi đường bụi hoặc bùn. Kiểm tra gọng với đường kính 7,4 cm |
| [CamelBak Podium 24oz](https://www.camelbak.com/product/podium%C2%AE-24oz-bike-bottle/CB-1875.html) | 24 oz · 77 g | Chọn dung tích 24 oz nếu muốn mang nhiều nước hơn loại 21 oz và khung đủ khoảng trống |
| [Giro Register Mips II](https://www.giro.com/product/register-mips-ii-helmet/100000000200000175.html) | Roc Loc Sport Mips | Đo vòng đầu bằng thước dây đặt ngang. Đối chiếu nhãn cỡ trước khi thử hệ chỉnh Roc Loc Sport Mips |
| [Giro Syntax Mips](https://www.giro.com/product/syntax-mips-helmet/100000000300000101.html) | Roc Loc 5 Air Mips · 280 g ở cỡ M | Đo vòng đầu rồi thử đúng cỡ. Con số 280 g chỉ áp dụng cho cỡ M |
| [Giro Fixture Mips II](https://www.giro.com/product/fixture-mips-ii-helmet/100000002400000017.html) | Roc Loc Sport · 330 g ở cỡ UA | Kiểm tra vòng đầu và nhãn cỡ thực tế. UA là cỡ người lớn phổ thông, vẫn cần thử độ ôm |
| [Lezyne Hecto Drive 500XL](https://ride.lezyne.com/products/hecto-drive-500xl-1) | 500 lm · USB tích hợp | Chọn đèn trước khi cần chiếu đường. Kiểm tra chỗ gắn và khả năng sạc bằng đầu USB tích hợp |
| [Lezyne KTV Drive Pro+ Rear](https://ride.lezyne.com/products/ktv-drive-pro-rear) | 150 lm · USB-C | Chọn đèn sau để tăng khả năng được nhìn thấy từ phía sau. Phân biệt bản Pro+ với Ai Alert |
| [Lezyne Lite Drive 1200+](https://ride.lezyne.com/products/lite-drive-1200-plus-led-front-bike-light) | 1200 lm · USB-C | Kiểm tra vị trí gắn đèn trước và cáp USB-C. Độ sáng tối đa và thời lượng tối đa thuộc các chế độ khác nhau |
| [Lezyne Pocket Drive](https://ride.lezyne.com/products/pocket-drive-compact-road-bike-and-gravel-bike-hand-pump) | 160 psi · ABS Flex Hose | Chọn bơm tay nếu cần mang theo. Kiểm tra loại van và chuẩn bị cách đo áp suất riêng |
| [Lezyne Macro Floor Drive ABS](https://ride.lezyne.com/products/macro-floor-drive-abs-bike-floor-pump) | 220 psi · ABS Flip Chuck hoặc Dual Valve tùy phiên bản | Ưu tiên bơm sàn có đồng hồ khi dùng tại nhà. Kiểm tra đầu bơm trên đúng phiên bản |
| [Lezyne Pressure Drive](https://ride.lezyne.com/products/lezyne-pressure-drive-road-gravel-mtb-bike-hand-pump) | 120 psi · ABS Flex Hose | Đối chiếu loại van và nhu cầu mang theo. Dùng đồng hồ riêng nếu cần đo áp suất |

Tách `goi_y_bien_soan` khỏi `tai_lieu.thong_so_hang`. Đối chiếu thông tin trên trang từng sản phẩm, [cách lắp đầu bơm Lezyne](https://support.lezyne.com/hc/en-us/articles/115005035134-How-to-Use-the-ABS-1-Pro-ABS-Flip-Chuck-and-ABS-Flex-Hose), [hướng dẫn về lốp và vành của Trek](https://media.trekbikes.com/image/upload/v1772741823/TrekBicycleOwnersManual_EN_Rev6_Mar2026.pdf#page=17) và [cách sạc đèn nhỏ của Lezyne](https://support.lezyne.com/hc/en-us/articles/360000950073-How-to-Charge-Our-Smaller-Lights). Không lấy áp suất tối đa của bơm để khuyến nghị áp suất lốp. Chưa có dữ liệu vòng đầu theo SKU mũ, không dùng chiều cao người đạp để suy cỡ mũ.

## Rà lại trước khi duyệt

1. Đức Huy đối chiếu năm, thị trường, hình dạng khung, vật liệu, cỡ bánh và biến thể đang bán với phiên bản cửa hàng. Đánh dấu riêng cấu hình thay thế có thể khác theo lô.
2. Khang đối chiếu lại URL, dữ kiện, hạn nội bộ và dấu của cả hai mã `sp-`, `co-`. Dùng `rag:audit --json` để xem `tai_lieu`, `khung_dang_ban`, `khoang_cm` của từng nguồn. Nếu có sai khác, ghi lý do và giữ nháp.
3. Chạy kiểm thử trên máy mới và DB nâng cấp. Thử hai đầu khoảng, cỡ giao nhau, khoảng trống, mẫu khác, phiên bản hết hạn và đã thu hồi. Lưu bằng chứng trong [phiếu BE của Khang](../bao-cao/tran-van-tho-khang.md).
4. Người duyệt đọc lại từng phiên bản trước khi dùng API công bố. Sau khi duyệt, kiểm tra lại câu hỏi với lệnh tìm kiếm không có `--preview`. Lưu kết quả thực tế riêng với kết quả xem trước.
