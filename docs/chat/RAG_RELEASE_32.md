# 3.2A và 3.2B · Duyệt kho tri thức VELO7

> **3.2C · 29/12/2026** · [Phạm vi hiện tại và cách chạy](RAG_REVIEW_32C.md). Local đã duyệt 137 nguồn, còn 13 mã chờ xác minh và 5 mã minh họa. Các số liệu bên dưới ghi nhận lần kiểm trước.

Cập nhật ngày 29/12/2026 trên nhánh `featurebe/thokhang-rag`. Dữ liệu mẫu gồm 41 sản phẩm và 126 biến thể. [Phiếu theo từng mã](../../api/resources/rag/review.json) ghi dấu nội dung đã rà, lý do và đầu mối. Tên trong phiếu là người phụ trách đối chiếu. MySQL ghi người quyết định theo phiên admin thực hiện trên máy đó.

## 1. Kết quả rà soát 3.2A

| Loại | Tổng | Đủ căn cứ trên dữ liệu mẫu | Chờ xác minh | Minh họa |
|---|---:|---:|---:|---:|
| Hồ sơ sản phẩm | 41 | 34 | 2 | 5 |
| Bảng chiều cao | 24 | 22 | 2 | 0 |
| FAQ | 50 | 40 | 10 | 0 |
| Hướng dẫn | 40 | 24 | 16 | 0 |
| **Tổng** | **155** | **120** | **30** | **5** |

Đã so khớp 155 dấu trên dữ liệu local, không thay dấu để hợp thức hóa nội dung. So với [mốc 3.1C](RAG_CURATION.md), giữ 81 mã đã đề nghị và bổ sung 37 FAQ, một bảng cỡ, một bài giải thích ký hiệu lốp. Dữ liệu tham khảo theo cấu hình trong kho mẫu. Trước khi dùng với hàng thật phải đối chiếu SKU, đời và thị trường nhập.

### Căn cứ cho các mã vừa chuyển trạng thái

| Phạm vi | Kiểm tra | Giới hạn khi trả lời |
|---|---|---|
| 9 FAQ giỏ | [CartTest](../../api/tests/Feature/CartTest.php), [CheckoutOrderTest](../../api/tests/Feature/CheckoutOrderTest.php) và `Cart.tsx` kiểm gộp SKU, chọn dòng, tính tổng, xác nhận lại giá, xóa và đặt hàng | Không cam kết giữ tồn khi khách vừa thêm vào giỏ |
| 11 FAQ đơn | [CheckoutService](../../api/app/Services/Orders/CheckoutService.php), [OrderQueries](../../api/app/Services/Orders/OrderQueries.php), `CustomerOrders.tsx` và `OrderViews.tsx` | Dùng báo giá thực tế cho số tiền. Chỉ tra đơn theo chủ phiên |
| 2 FAQ thanh toán | [WebhookStripeTest](../../api/tests/Feature/ThanhToan/WebhookStripeTest.php) kiểm bước ghi nhận giao dịch. `OrderPaymentPage.tsx` đọc trạng thái từ API | Chỉ giải thích bước quay về và chờ xác nhận. Không kết luận đã thu hoặc đã hoàn từ URL |
| 3 FAQ địa chỉ và 2 FAQ hồ sơ | [DiaChiTest](../../api/tests/Feature/DiaChiTest.php), [ProfileTest](../../api/tests/Feature/ProfileTest.php), `AddressBook.tsx`, `Account.tsx` | Xóa địa chỉ mặc định mới kích hoạt chọn địa chỉ thay thế. Địa chỉ trên đơn cũ là bản đã lưu |
| 7 FAQ tài khoản | [EmailVerificationTest](../../api/tests/Feature/EmailVerificationTest.php), [PasswordManagementTest](../../api/tests/Feature/PasswordManagementTest.php), [SocialLinkManagementTest](../../api/tests/Feature/SocialLinkManagementTest.php) và các biểu mẫu React tương ứng | Giải thích thao tác, không xác nhận hộp thư đã nhận hay nhà cung cấp bên ngoài đang hoạt động |
| 3 FAQ tìm và lọc | [ProductListingTest](../../api/tests/Feature/ProductListingTest.php), [ProductCatalog](../../api/app/Services/ProductCatalog.php), `Storefront.tsx`, `ShopPanels.tsx` | Màu, cỡ và giá phải cùng một biến thể |
| `hd-etrto` | [Schwalbe về ký hiệu](https://www.schwalbe.com/en/technology-faq/tire-sizes/) và [kích thước](https://www.schwalbe.com/en/technology-faq/tire-dimensions/) | Giải thích hai số, không khẳng định lắp được chỉ theo đường kính |
| `co-trek-fx-2-gen-4` | [Trek US 40815/5292983](https://www.trekbikes.com/us/en_US/bikes/hybrid-bikes/active-fitness-bikes/fx/f/F421/fx-2-gen-4/40815/5292983/), cột Rider Height của bảng Sizing | Cỡ S 155–165, M 165–175, L 175–186 cm. Trả cả hai cỡ khi chiều cao nằm đúng ranh giới. Chỉ liệt kê SKU đang bán |

Đối chiếu thêm bảng [Giant Escape 3 US 2024](https://www.giant-bicycles.com/us/escape-3-2024) và [Trek Marlin 5 Gen 3 GB](https://www.trekbikes.com/gb/en_GB/bikes/mountain-bikes/cross-country-mountain-bikes/marlin/marlin-5-gen-3/a/5292536/?pr_rd_page=1) với [hồ sơ từng đời](RAG_MANUFACTURER_REVIEW.md). Escape 3 ở 170 cm có S và M. Với Marlin ở 175 cm giữ M và M/L, đối chiếu cách hãng ghi ML. Không thay nhãn hàng trong kho. Ca S018, S019, S020 và S039 phụ thuộc vào đúng hai bảng này.

### 30 mã còn chờ và 5 mã loại khỏi phạm vi

| Đầu mối | Mã hoặc nhóm | Căn cứ cần bổ sung |
|---|---|---|
| Đức Huy, Huỳnh | Hai mã `sp-` và `co-` của `trek-domane-al-2-gen-4` | [Trek PL 5301359](https://www.trekbikes.com/pl/pl_PL/bikes/road-bikes/performance-road-bikes/domane/domane-al/f/F221-5/domane-al-2-gen-4/41587/5301359/) có 49, danh mục ghi 50 cho `TDA2-A-50`. Cần tem và chứng từ nhập đúng đời. Giữ cảnh báo, không nội suy, không sửa nhãn hay tồn kho để khớp |
| Đức Huy, Huỳnh | Hai mã của `specialized-diverge-e5` | [Diverge Claris 217060](https://www.specialized.com/us/en/diverge-e5-shimano-claris/p/217060) có bán 49. Điều đó chưa giải quyết khác biệt giữa bảng chiều cao riêng và bảng chung đã ghi ở [3.1C](RAG_CURATION.md). Chờ bảng đúng cấu hình nhập |
| Đức Huy | 16 hướng dẫn kỹ thuật, chăm sóc và an toàn | Đối chiếu từng đường dẫn trong [GuideReferences](../../api/app/Services/Rag/GuideReferences.php) và tài liệu linh kiện. Cần người có chuyên môn kiểm phạm vi áp dụng và tình huống phải ngừng sử dụng. Xem [hướng dẫn Trek](https://media.trekbikes.com/image/upload/v1777060271/TrekBicycleOwnersManual_EN-US_Rev6_Apr2026.pdf) và [bảng tương thích Shimano](https://productinfo.shimano.com/en/compatibility) |
| Duy Quốc | 6 FAQ về phiên Stripe, trừ tiền, thông tin thẻ, hoàn tiền | Đối chiếu giao diện khách và dữ liệu thử Stripe, cả khi có lỗi hoặc chưa rõ kết quả. Không dùng thẻ thật |
| Ngọc Châu | `faq-danh-gia` | Cần giao diện và API đánh giá theo dòng đơn, xác nhận chủ đơn, trạng thái giao và chống lặp |
| Thọ Khang | `faq-chat-khach`, `faq-chat-dong`, `faq-chat-da-luu` | Ghép React với phiên chat thật, thử khách, chuyển tài khoản, phiên hết hạn, đóng phiên và tải lại |
| Thọ Khang | 5 xe showroom 3D | Giữ nhãn minh họa. Không dùng để trích cấu hình hãng hoặc suy cỡ |

Để xem đầy đủ mã còn chờ theo người phụ trách, chạy tại `CNM-be` trong PowerShell với Docker đang chạy.

```powershell
$r = docker compose exec -T api php artisan rag:audit --review --json | ConvertFrom-Json
$r.nguon | Where-Object { $_.ra_soat.ket_luan -eq 'can_xac_minh' } |
    Select-Object ma_nguon, @{n='PhuTrach';e={$_.ra_soat.doi_chieu}}, @{n='CanKiem';e={$_.ra_soat.ghi_chu}}
```

### Bằng chứng cần thu cho từng mã

Bảng này ghi điều kiện đề nghị xem xét lại. Từng mã vẫn có quyết định riêng dù nằm chung một hàng. Không gửi dữ liệu khách hoặc thông tin thẻ vào kho.

| Mã | Thử hoặc đối chiếu trước lần duyệt tiếp |
|---|---|
| `sp-trek-domane-al-2-gen-4`, `co-trek-domane-al-2-gen-4` | Xác nhận cấu hình bằng hồ sơ nhập. Tách riêng bằng chứng về cỡ 50 và danh sách nhãn khung thực tế |
| `sp-specialized-diverge-e5`, `co-specialized-diverge-e5` | Đối chiếu mã bản Claris, thị trường và đời. Gắn đúng tài liệu chiều cao với cỡ 49, kiểm cả hai đầu khoảng |
| `faq-hoan-tien`, `faq-hoan-loi` | Chạy lần lượt hoàn đang xử lý, thành công và thất bại ở môi trường thử. So kết quả giao dịch trên màn hình khách với API, kể cả khi yêu cầu được gửi lại |
| `faq-stripe-het-han`, `faq-phien-dang-xu-ly` | Thử phiên quá hạn, gần hết hạn và đang xử lý. Kiểm trạng thái nút thanh toán khi tải lại hoặc mở hai tab |
| `faq-tru-tien`, `faq-thong-tin-the` | Thử luồng quay về trước khi cửa hàng nhận kết quả. Đọc lại trạng thái, kiểm đường chuyển đến cổng thử và việc không yêu cầu thông tin thẻ qua chat |
| `faq-danh-gia` | Kiểm đơn thuộc người khác, chưa giao, đủ điều kiện và đánh giá lặp cùng dòng |
| `faq-chat-khach`, `faq-chat-dong`, `faq-chat-da-luu` | Test trình duyệt mới, đăng nhập sau khi trò chuyện, hết hạn, gửi lặp cùng UUID và nhân viên chưa đọc. Đối chiếu nhãn UI với dữ liệu API |
| `hd-phanh-dia`, `hd-phanh-yeu`, `hd-phanh-dinh-dau` | Tách bài phân biệt cơ chế khỏi xử lý sự cố. Kỹ thuật viên kiểm chỉ dẫn dừng sử dụng và chuyển hỗ trợ theo bộ phanh |
| `hd-shimano-sram`, `hd-sang-so` | Kiểm phạm vi loại truyền động và cách diễn đạt khi thiếu mã linh kiện. Không xác nhận tương thích từ số cấp |
| `hd-lop-rong`, `hd-ap-suat` | Kiểm điều kiện áp dụng cho lốp, vành và giới hạn của khung. Thử câu hỏi thiếu thông số và không suy đoán áp suất |
| `hd-luc-siet`, `hd-carbon-va-cham` | Kiểm trường hợp thiếu tài liệu đúng chi tiết hoặc nghi hư hỏng sau va chạm. Không suy an toàn từ hình ảnh |
| `hd-truoc-khi-di`, `hd-mu-bao-hiem`, `hd-den-xe` | So giới hạn của hướng dẫn kiểm tra tổng quát với hướng dẫn của đúng thiết bị. Kiểm trường hợp có dấu hiệu hỏng |
| `hd-rua-xe`, `hd-ve-sinh-xich`, `hd-tra-dau`, `hd-luu-kho` | Kiểm riêng vệ sinh, bôi trơn và bảo quản. Thử câu về phanh nhiễm dầu để bảo đảm không trả nhầm bài xích |

## 2. Máy của thành viên khác chạy 3.2B thế nào?

Git mang theo nội dung và phiếu rà soát. Mỗi MySQL giữ riêng phiên bản, ID nội bộ, người duyệt và lịch sử. Không sao chép ID của máy Khang, không nhập lại dump, không xóa volume. Dùng [Docker development](../../README.md) bằng `docker compose -f compose.yaml -f compose.dev.yaml up -d --build` trong thư mục `CNM-be`. Lần đầu cần [dữ liệu mẫu và showroom](../13-du-lieu-mau.md). Trên máy đã có dữ liệu, xem tình trạng trước khi nạp phần thay đổi.

```powershell
docker compose exec -T api php artisan rag:index --dry-run
docker compose exec -T api php artisan rag:index
docker compose exec -T api php artisan rag:audit --review
docker compose exec -T api php artisan rag:audit --source=co-giant-escape-3
docker compose exec -T api php artisan rag:audit --released
```

Nếu lệnh cuối đạt thì máy đã có đúng tập đề nghị. Khi chưa đạt, xem mã nào đang chờ. Chỉ quản trị viên đã đối chiếu nội dung mới chạy bước xác nhận. Công cụ [duyet-rag-local.ps1](../../tools/duyet-rag-local.ps1) dành cho Docker local tại `127.0.0.1:8080`. Lần đầu chỉ liệt kê nháp khớp phiếu và in dấu xác nhận cuối bảng. Ví dụ dưới đây chọn hai bảng cỡ trước.

```powershell
$ma = 'co-giant-escape-3','co-trek-marlin-5-gen-3'
.\tools\duyet-rag-local.ps1 -MaNguon $ma
```

Kiểm tra từng mã bằng `rag:audit --source=...`. Nếu đồng ý đúng danh sách vừa đọc, thay phần trong dấu nháy bằng dấu nhận được rồi đăng nhập khi PowerShell hỏi.

```powershell
.\tools\duyet-rag-local.ps1 -MaNguon $ma -XacNhan 'dan-dau-cua-dot-vua-xem'
```

Để xem phần đề nghị còn lại, bỏ `-MaNguon` ở cả hai bước. Luôn xem lại khi danh sách thay đổi. Không ghi mật khẩu vào lệnh hoặc Git.

```powershell
.\tools\duyet-rag-local.ps1
.\tools\duyet-rag-local.ps1 -XacNhan 'dan-dau-cua-phan-con-lai'
docker compose exec -T api php artisan rag:audit --released --json
```

Nếu bị ngắt kết nối, đọc lại `rag:audit --review` trước khi gửi tiếp. Danh sách không đưa bản đã công bố hoặc đã thu hồi vào đợt sau. Máy khác có SKU hoặc cấu hình khác cần kiểm phiếu riêng. Lệnh xác nhận không bỏ qua quyền admin.

### Hợp đồng API

Dùng [phiên Sanctum](../08-hop-dong-api.md) của quản trị viên đang hoạt động. Với token cần quyền `knowledge:review`. Tiền tố `/api/v1`. Đọc `GET /admin/knowledge/{id}` để đối chiếu nội dung. Cả hai cách duyệt đều kiểm lại bản mới nhất, nguồn gốc, hạn, nội dung, chỉ mục, dấu phiếu và tập khung khi nắm khóa MySQL. Trạng thái `can_xac_minh`, `minh_hoa`, thiếu hoặc lệch phiếu đều chặn duyệt. Không cần phiếu hợp lệ khi thu hồi.

- Duyệt lẻ qua [API hiện có](RAG_KNOWLEDGE_BASE.md#3-duyệt-và-thu-hồi), gửi đúng `dau_noi_dung`.
- Duyệt theo đợt bằng `POST /admin/knowledge/release`. Trường `nguon` là danh sách 1–150 phần tử. Mỗi phần tử gồm `id` dạng chuỗi, `ma_nguon`, `phien_ban` dạng số nguyên, `dau_noi_dung` và `dau_ra_soat` lấy từ `ra_soat.dau_ra_soat`. Hai dấu là hai giá trị riêng. API không nhận cờ tự duyệt, ID người duyệt hay ký hiệu chọn toàn bộ.
- Thành công trả 200 và danh sách ID, mã, phiên bản, đường dẫn. Mã 401/403 yêu cầu kiểm phiên và quyền. Mã 404 báo không có ID. Mã 409 yêu cầu đọc lại bản và bằng chứng. Mã 422 báo danh sách thiếu, trùng hoặc sai định dạng. Mã 429 báo vượt giới hạn. Một phần tử lỗi sẽ hoàn tác các phần tử đã ghi trong cùng yêu cầu.
- Nếu đã công bố rồi mới phát hiện sai, lấy lại ID, phiên bản và dấu nội dung từ admin. Gửi `POST /admin/knowledge/{id}/revoke` với `dau_noi_dung`. Kiểm URL trích dẫn trả 404, thử câu hỏi công khai và kiểm lại lịch sử chat. Bản cũ không tự bật lại. Khi cần phục hồi, làm theo [quy trình nháp mới](RAG_KNOWLEDGE_BASE.md#khi-dữ-liệu-thay-đổi).

### Phân biệt các phép đo

- `rag:audit --released` kiểm đúng tập được đề nghị trên máy đó. Mã 0 đòi hỏi mọi mã được đề nghị khớp bản mới nhất, số bản bật và đọc được khớp, không có bản bị giữ lọt vào hoặc thiếu phiếu. Xem thêm `canh_bao` kể cả khi đạt.
- `rag:audit --strict` kiểm toàn kho. Còn nguồn chờ hoặc cảnh báo thì mã 1 là đúng. Không đưa xe minh họa vào chỉ để đạt chỉ số này.
- `chat:benchmark` và `rag:evaluate` giữ nguyên bộ đề và mẫu số kể cả câu thiếu nguồn. Kết quả dưới đây đo truy hồi và tư vấn cục bộ. B04, Gemini, vận hành thực tế và giao diện khách cần phép thử riêng.

## 3. Kết quả đã đo ngày 29/12/2026

Dùng API quản trị trên Docker local, duyệt hai bảng Giant Escape 3 và Trek Marlin 5 Gen 3, đo lại rồi duyệt 118 nguồn còn lại. Trạng thái trước khi chạy là 155 nháp. Trạng thái cuối là 120 nguồn đang phục vụ, 35 nháp, không còn đề nghị chưa xử lý. [Số liệu máy đọc được](benchmark-32.json) ghi phiên bản tại máy đo và các mã câu còn thiếu. Tệp này không dùng để nhập hoặc cấp quyền ở máy khác.

| Chỉ số | Chưa duyệt | Sau 3.2B | Xem trước mọi nháp |
|---|---:|---:|---:|
| 3.1D, toàn bộ truy hồi | 20/100 | 85/100 | 100/100 |
| 3.1D, đúng nguồn đầu tiên trên câu cần nguồn | 0/80 | 65/80 | 80/80 |
| 3.1E, toàn bộ truy hồi | 24/60 | 58/60 | 60/60 |
| 3.1E, đúng nguồn đầu tiên trên câu cần nguồn | 0/36 | 34/36 | 36/36 |
| Tư vấn | 36/40 | 40/40 | 40/40 |
| Lượt hội thoại | 51/55 | 55/55 | 55/55 |
| Kịch bản nhiều lượt | 9/10 | 10/10 | 10/10 |

Trong 160 câu có 116 câu cần nguồn. Tìm đúng hạng đầu 99 câu, 17 câu còn thiếu trả rỗng. Có 44 câu khác cần trả rỗng và cả 44 đều đạt. Tính cả hai nhóm đạt 143/160. Cả 17 câu còn thiếu đều không có trích dẫn thay thế. Tất cả bộ đề, nhãn và số câu giữ nguyên.

| Câu chưa đạt | Nguồn cần xử lý |
|---|---|
| R006, R014, R017 | Hoàn lỗi, chat khách, bảo vệ thông tin thẻ |
| R031–R040 | Tương thích truyền động, áp suất, rửa xe, vệ sinh xích, hai bài về phanh, va chạm carbon, mũ, lực siết và lưu kho |
| R050, R075 | Hồ sơ Diverge E5 và bảng cỡ Domane AL 2 Gen 4 |
| E009, E010 | Rửa xe và va chạm carbon, cùng phụ thuộc hai bài của 3.1D |

Bộ phát triển 400 câu tìm đúng hạng đầu 232/289 câu cần nguồn và trả rỗng đúng 111/111 câu âm. Còn thiếu 57 câu cần nguồn. Xem trước đạt 289/289 và 111/111. Mã thoát 1 của phép đo công khai thể hiện phần thiếu này. Mẫu số không bị giảm sau khi giữ nháp.

Khi chỉ một phần kho được duyệt, đã phát hiện 4 câu trả nhầm bài lân cận. Bộ lọc nay kiểm chủ đề ở tiêu đề và từ khóa trước khi lấy đoạn. Thử riêng hai bài đăng nhập và đổi mật khẩu, truy vấn khôi phục phải trả rỗng cho đến khi có đúng bài. Tương tự với lỗi trừ tiền và đánh giá. [Kiểm thử xuất bản](../../api/tests/Feature/KnowledgeReleaseTest.php) và [kiểm thử kho duyệt một phần](../../api/tests/Feature/KnowledgeCurationTest.php) kiểm những trường hợp này.

- [Bộ backend](../../compose.cart-test.yaml) đạt 780/780 ca và 13.599 lần kiểm tra. Pint đạt 312 tệp. FE đạt 162/162 ca Node. Không chạy Stripe hay gửi thư thật trong đợt này.
- API khách trên máy phát triển trả 200 đúng phiên bản cho 8 nguồn lấy mẫu, không lộ phiếu và người duyệt. Cả 35 URL nháp trả 404. Bộ đọc xác nhận 120/120 nguồn qua `--released`. Toàn kho vẫn còn một cảnh báo cỡ 50, `--strict` trả 1.
- p95 truy hồi công khai ở lần đo local lần lượt là 28,343 ms và 32,781 ms cho 3.1D, 3.1E. Tư vấn đạt p95 69,346 ms. Các số chỉ đo tác vụ nội bộ trên máy này, chưa đo tải đồng thời, độ trễ trình duyệt hay dịch vụ AI.
- React hiện dùng dữ liệu hội thoại mẫu. API phiên khách sử dụng bộ tư vấn theo danh mục. Kết quả tìm tài liệu không đồng nghĩa bot đã sinh câu trả lời tự do.

```powershell
docker compose exec -T api php artisan chat:benchmark --suite=31d
docker compose exec -T api php artisan chat:benchmark --suite=31e
docker compose exec -T api php artisan rag:evaluate --top1
docker compose exec -T api php artisan chat:advise "Trek FX 2 Gen 4 cao 165cm" --json
docker compose exec -T api php artisan chat:advise "Trek Domane AL 2 Gen 4 cao 168cm khung 50" --json
```

Kết quả gọi trực tiếp `chat:advise` trên MySQL local sau khi công bố, không bật xem trước.

| Câu hỏi | Kết quả | Nguồn hoặc lý do |
|---|---|---|
| Cao 170cm mua Giant Escape 3 | `GES3-A-M`, cỡ S và M | `co-giant-escape-3` |
| Cao 175cm Trek Marlin 5 Gen 3 | `TM53-A-M`, cỡ M và M/L | `co-trek-marlin-5-gen-3` |
| Trek FX 2 Gen 4 cao 165cm | `TF24-A-S`, cỡ S và M | `co-trek-fx-2-gen-4` |
| Trek Domane AL 2 Gen 4 cao 168 cm khung 50 | `thieu_nguon`, không có thẻ xe | Cỡ chưa xác minh |
| Specialized Diverge E5 cao 155 cm | `thieu_nguon`, không có thẻ xe | Bảng cỡ chưa được duyệt |

Thử thêm `--preview` vào từng lệnh đo để so với nháp. FX 2 tại 165 cm có S và M trong bảng tham khảo. Domane cỡ 50 phải dừng ở `thieu_nguon`. Không dùng `--preview` trong luồng khách.

Chạy PHPUnit trên MySQL thử riêng, không chạy vào DB đang làm việc.

```powershell
docker compose -p velo7-rag32 -f compose.cart-test.yaml run --rm -T --build api php artisan test
docker compose -p velo7-rag32 -f compose.cart-test.yaml down
```

## 4. Xử lý nguồn bị giữ và bước tiếp

1. Mở từng mã bằng `rag:audit --source=...`. Đối chiếu đề xuất trong phiếu với thông số, lời bài và bản ghi thử. Nếu sai, sửa nguồn gốc đúng phạm vi rồi tạo nháp mới. Chỉ cập nhật dấu rà soát cho mã đã kiểm. Không ghi trực tiếp cờ `dang_dung` hay `cong_khai` trong SQL.
2. Khi bổ sung căn cứ, cập nhật lý do, người đối chiếu, kết luận theo từng mã trong phiếu và kiểm thử tương ứng. Duyệt đúng phiên bản. Đo lại cả trường hợp có nguồn và không có nguồn, kiểm tra thu hồi.
3. Khi thử Gemini Embedding và tìm kiếm kết hợp, so với cùng tập mã, cùng phiên bản và bộ đề. Giữ điều kiện quyền, thời hạn và từ chối khi thiếu dữ liệu. Giá và tồn tiếp tục đọc từ MySQL. Để riêng bộ B04 cho đánh giá độc lập.
