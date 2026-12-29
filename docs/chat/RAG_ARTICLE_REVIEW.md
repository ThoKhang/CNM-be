# Kiểm duyệt FAQ và hướng dẫn xe đạp · 2.1C và 3.1C

**Ngày đối chiếu 29/12/2026** · [Nguồn nhập](../../api/resources/rag/sources.json) · [Cách đồng bộ, duyệt và thu hồi](RAG_KNOWLEDGE_BASE.md) · [Báo cáo](RAG_KNOWLEDGE_TEST_REPORT.md)

Kho có 50 FAQ và 40 bài tư vấn chung. Mỗi bài hiện vừa một đoạn để trích riêng. Từ [3.1C](RAG_CURATION.md), cả 40 bài đều có liên kết. Sáu bài gốc có thêm nguồn và `hd-shimano-sram` chuyển từ PDF cũ trả 404 sang [mục tương thích của Shimano](https://productinfo.shimano.com/en/compatibility). Bản trước vẫn còn trong lịch sử khi nâng cấp. Quản trị viên xem nội dung từng bản trước khi quyết định.

## Kiểm tra trước khi công bố

1. Đọc [quy tắc cửa hàng](../07-bang-kiem-yeu-cau.md), so với hành vi API và thử lại thao tác trên giao diện của cùng bản phát hành. Các liên kết mã bên dưới giúp kiểm tra nghiệp vụ. Chưa kiểm tra được giao diện hoặc chưa có chức năng thì giữ nháp. Đặc biệt, điều kiện đánh giá của `faq-danh-gia` đang dựa vào yêu cầu K11.
2. Kiểm tra nguồn của từng bài kỹ thuật, phạm vi sử dụng, các ngoại lệ và hướng dẫn đi kèm đúng linh kiện. Nếu thiếu thông tin, ưu tiên câu hỏi làm rõ và kiểm tra thực tế. Không dùng gợi ý chung để quyết định một chiếc xe có an toàn sau va đập hay để tính mức bơm, lực siết hoặc tải trọng.
3. Dùng `rag:search` với `--preview` để đọc bản nháp. Thử cả câu gần nghĩa và câu về chủ đề khác. Sau khi được duyệt, chạy lại không có cờ này. Cần truy hồi đúng tài liệu còn hiệu lực. Khi bài không còn đúng, thu hồi bản đang công khai trước khi thay bằng nội dung đã xác minh.
4. Khi đổi nghiệp vụ, duyệt lại nhóm tương ứng. Đổi tài liệu kỹ thuật thì cập nhật [danh sách liên kết](../../api/app/Services/Rag/GuideReferences.php), nạp lại bài và rà phiên bản. Hệ thống không tự kiểm tra nội dung website bên ngoài. Ngày trên là mốc biên tập, chưa có lịch tự gia hạn cho FAQ hay hướng dẫn.

## 42 FAQ mới theo nghiệp vụ

Các mã dưới đây lược tiền tố `faq-`. Đối chiếu theo [các tuyến API](../../api/routes/api.php) và từng nhóm. Tên nút, quy trình gửi thư và trạng thái trả tiền còn phụ thuộc phiên bản đang triển khai.

### Tài khoản

`dang-ky`, `ten-dang-nhap`, `dang-nhap`, `xac-thuc`, `quen-mat-khau`, `doi-mat-khau`, `ho-so`, `anh-dai-dien`, `go-lien-ket`, `dang-xuat`

[Đăng ký](../../api/app/Http/Requests/RegisterRequest.php), [đăng nhập](../../api/app/Http/Controllers/AuthSessionController.php), [xác thực](../../api/app/Http/Controllers/EmailVerificationController.php), [mật khẩu](../../api/app/Http/Controllers/PasswordManagementController.php), [hồ sơ](../../api/app/Http/Requests/UpdateProfileRequest.php), [ảnh](../../api/app/Http/Requests/UploadAvatarRequest.php), [liên kết](../../api/app/Http/Controllers/SocialLinkManagementController.php). Kiểm tra với tài khoản thường và tài khoản liên kết. Không hứa thư đã đến chỉ vì yêu cầu được tiếp nhận.

### Địa chỉ

`dia-chi-dau`, `xoa-dia-chi`, `dia-chi-don-cu`

[Sổ địa chỉ](../../api/app/Services/DiaChiService.php) và [thông tin lưu trên đơn](../../api/app/Services/Orders/CheckoutService.php). Thử địa chỉ đầu tiên, xóa mặc định và sửa nơi nhận sau khi tạo đơn.

### Sản phẩm

`tim-kiem`, `loc-mau`, `bien-the`, `loc-gia`, `xem-3d`

[Danh mục](../../api/app/Services/ProductCatalog.php) và [dữ liệu showroom](../../api/resources/showroom.json). Kiểm thử bộ lọc trên cùng biến thể. Đối chiếu khả năng xem mô hình và màu thực tế với FE trước khi duyệt.

### Giỏ hàng

`gio-dang-nhap`, `cong-so-luong`, `gio-chon`, `gio-tong`, `gio-so-luong`, `gio-xoa`, `gio-giu`

[Thao tác](../../api/app/Services/Cart/CartService.php), [tính tổng](../../api/app/Services/Cart/CartTotals.php) và [giữ hàng khi đặt](../../api/app/Services/Orders/CheckoutService.php). Thử thêm trùng biến thể, bỏ chọn, đổi số lượng và xóa một dòng.

### Đặt và giao hàng

`bao-gia`, `bao-gia-het-han`, `phi-van-chuyen`, `gio-sau-dat`, `dat-mat-mang`, `tim-don`, `mua-lai`, `cho-xac-nhan`, `don-da-giao`

[Báo giá và đặt](../../api/app/Services/Orders/CheckoutService.php), [lọc đơn](../../api/app/Services/Orders/OrderQueries.php), [mua lại](../../api/app/Http/Controllers/Api/V1/OrderController.php), [trạng thái](../../api/app/Services/Orders/OrderLifecycle.php). Kiểm tra trên chính tài khoản đặt. Người báo chưa nhận kiện cần được hỗ trợ riêng.

### Thanh toán

`stripe-het-han`, `tru-tien`, `phien-dang-xu-ly`, `thong-tin-the`, `hoan-loi`

[Phiên Stripe](../../api/app/Services/ThanhToan/PhienThanhToanService.php), [xác nhận thu](../../api/app/Services/ThanhToan/DonHangThanhToanMacDinh.php), [hoàn tiền](../../api/app/Services/ThanhToan/HoanTienService.php). Thử phiên quá hạn, giao dịch chưa rõ và hoàn lỗi trong môi trường thử. Không khẳng định đã thu hoặc đã hoàn từ đường dẫn quay về.

### Hỗ trợ

`chat-khach`, `chat-dong`, `chat-da-luu`

[Quyền xem phiên](../../api/app/Policies/PhienChatPolicy.php) và [lưu tin](../../api/app/Services/Chat/ChatMessageService.php). Thử khách, người đăng nhập và phiên đã đóng. Xác nhận trạng thái đã lưu không đồng nghĩa đã có người phản hồi.

Các câu cũ về giỏ, đổi giá, hủy, theo dõi, thanh toán, hoàn tiền, địa chỉ và đánh giá tiếp tục do nhóm kiểm lại trước khi duyệt. Hướng dẫn tìm dòng phí vận chuyển chỉ giải thích nơi xem phí. Số tiền, ngày giao, giao dịch của một người, tồn và giá của từng phiên bản cần tra đúng hệ thống. Chưa có căn cứ để hứa tặng quà, bảo hành, đổi trả, trả góp, COD hay giao miễn phí.

## Sáu bài gốc đã gắn thêm tài liệu

| Mã | Căn cứ |
| --- | --- |
| `hd-do-thi` | [Hybrid](https://www.rei.com/learn/expert-advice/hybrid-bikes--how-to-choose.html) và [chọn xe](https://www.rei.com/learn/expert-advice/bicycle.html) |
| `hd-dia-hinh` | [Chọn xe địa hình](https://www.rei.com/learn/expert-advice/mountain-bike.html) |
| `hd-duong-truong` | [Chọn road](https://www.rei.com/learn/expert-advice/how-to-choose-road-bikes.html) và [tư thế](https://www.rei.com/learn/expert-advice/bike-fit.html) |
| `hd-gravel` | [Road và gravel](https://www.rei.com/learn/expert-advice/road-bikes-vs-gravel-bikes.html) và [đi tour](https://www.rei.com/learn/expert-advice/how-to-choose-a-bike-for-bike-touring.html) |
| `hd-khung` | [Tư thế](https://www.rei.com/learn/expert-advice/bike-fit.html) và [sổ tay Trek](https://media.trekbikes.com/image/upload/v1777060271/TrekBicycleOwnersManual_EN-US_Rev6_Apr2026.pdf) |
| `hd-phu-kien` | [Bơm](https://www.rei.com/learn/expert-advice/bike-pumps.html), [đèn](https://www.rei.com/learn/expert-advice/bike-lights.html), [mũ](https://www.rei.com/learn/expert-advice/bicycle-helmet.html) |

## 34 bài hướng dẫn mới

Các mã bài dùng tiền tố `hd-`. Cột tài liệu dẫn tới những phần đọc tham khảo. Ví dụ phân bổ ngân sách và chọn xe theo quãng đường là gợi ý biên soạn của nhóm. Tên hãng trong một câu so sánh không khẳng định thương hiệu nào tốt hơn. Các số dùng để giải thích ký hiệu lốp hoặc minh họa nhu cầu không phải thông số của một SKU.

### Chọn và so sánh xe

| Mã | Chủ đề | Tài liệu tham khảo |
| --- | --- | --- |
| `hd-touring` | Chọn xe touring chở hành lý đi nhiều ngày | [REI · Touring](https://www.rei.com/learn/expert-advice/how-to-choose-a-bike-for-bike-touring.html) · [REI · Road và gravel](https://www.rei.com/learn/expert-advice/road-bikes-vs-gravel-bikes.html) |
| `hd-road-gravel` | Nên chọn road hay gravel khi vừa chạy nhựa vừa đi sỏi? | [REI · Road và gravel](https://www.rei.com/learn/expert-advice/road-bikes-vs-gravel-bikes.html) |
| `hd-gravel-mtb` | Gravel hay MTB cho đường đất nhiều rễ cây? | [REI · Road và gravel](https://www.rei.com/learn/expert-advice/road-bikes-vs-gravel-bikes.html) · [REI · MTB](https://www.rei.com/learn/expert-advice/mountain-bike.html) |
| `hd-hybrid-road` | Đi làm 15 km mỗi ngày chọn hybrid hay road? | [REI · Hybrid và vật liệu](https://www.rei.com/learn/expert-advice/hybrid-bikes--how-to-choose.html) · [REI · Road](https://www.rei.com/learn/expert-advice/how-to-choose-road-bikes.html) |
| `hd-ngan-sach` | Sinh viên mua xe đi học nên phân bổ ngân sách thế nào? | [REI · Chọn xe](https://www.rei.com/learn/expert-advice/bicycle.html) · [REI · Hybrid và vật liệu](https://www.rei.com/learn/expert-advice/hybrid-bikes--how-to-choose.html) |
| `hd-moi-tap` | Người mới bắt đầu có nên mua xe road? | [REI · Road](https://www.rei.com/learn/expert-advice/how-to-choose-road-bikes.html) · [REI · Thử cỡ xe](https://www.rei.com/learn/expert-advice/bike-fit.html) · [Trek · Hướng dẫn sử dụng xe, bản 6](https://media.trekbikes.com/image/upload/v1777060271/TrekBicycleOwnersManual_EN-US_Rev6_Apr2026.pdf) |
| `hd-so-hang` | Giant hay Trek, so hai hãng xe từ đâu? | [REI · Chọn xe](https://www.rei.com/learn/expert-advice/bicycle.html) · [REI · Thử cỡ xe](https://www.rei.com/learn/expert-advice/bike-fit.html) |
| `hd-chieu-cao` | Chọn xe theo chiều cao và cân nặng cần thêm gì? | [REI · Thử cỡ xe](https://www.rei.com/learn/expert-advice/bike-fit.html) · [Trek · Hướng dẫn sử dụng xe, bản 6](https://media.trekbikes.com/image/upload/v1777060271/TrekBicycleOwnersManual_EN-US_Rev6_Apr2026.pdf) |
| `hd-hai-co` | Nằm giữa hai cỡ khung nên thử gì? | [REI · Thử cỡ xe](https://www.rei.com/learn/expert-advice/bike-fit.html) |
| `hd-khung-banh` | Cỡ bánh có quyết định cỡ khung không? | [REI · Thử cỡ xe](https://www.rei.com/learn/expert-advice/bike-fit.html) · [Schwalbe · Cách ghi cỡ lốp](https://www.schwalbe.com/en/technology-faq/tire-sizes/) |
| `hd-khung-vat-lieu` | Chọn khung nhôm, carbon hay thép? | [REI · Hybrid và vật liệu](https://www.rei.com/learn/expert-advice/hybrid-bikes--how-to-choose.html) · [REI · Touring](https://www.rei.com/learn/expert-advice/how-to-choose-a-bike-for-bike-touring.html) |

### Linh kiện

| Mã | Chủ đề | Tài liệu tham khảo |
| --- | --- | --- |
| `hd-phanh-vanh` | Phanh vành và phanh đĩa khác nhau ra sao? | [REI · Các loại phanh](https://www.rei.com/learn/expert-advice/rim-vs-disc-brakes.html) |
| `hd-phanh-dia` | Phanh đĩa cơ hay phanh đĩa thủy lực? | [REI · Các loại phanh](https://www.rei.com/learn/expert-advice/rim-vs-disc-brakes.html) · [Trek · Hướng dẫn sử dụng xe, bản 6](https://media.trekbikes.com/image/upload/v1777060271/TrekBicycleOwnersManual_EN-US_Rev6_Apr2026.pdf) |
| `hd-phuoc` | Phuộc cứng và phuộc nhún khác nhau thế nào? | [REI · MTB](https://www.rei.com/learn/expert-advice/mountain-bike.html) · [REI · Hybrid và vật liệu](https://www.rei.com/learn/expert-advice/hybrid-bikes--how-to-choose.html) |
| `hd-giam-xoc` | MTB đuôi cứng hay hai giảm xóc? | [REI · MTB](https://www.rei.com/learn/expert-advice/mountain-bike.html) |
| `hd-bo-truyen-dong` | Bộ truyền động xe đạp gồm những gì? | [REI · Đổi số](https://www.rei.com/learn/expert-advice/bike-gears-and-shifting.html) |
| `hd-mot-dia` | Bộ số một đĩa và hai đĩa khác gì? | [REI · Đổi số](https://www.rei.com/learn/expert-advice/bike-gears-and-shifting.html) · [SRAM · Bộ truyền động Apex](https://www.sram.com/en/learn/apex-axs-d1-welcome-guide/dial-in-your-drivetrain) |
| `hd-shimano-sram` | So sánh Shimano và SRAM khi chọn hoặc nâng cấp bộ số | [Shimano · Bảng tương thích](https://productinfo.shimano.com/en/compatibility) · [SRAM · Bộ truyền động Apex](https://www.sram.com/en/learn/apex-axs-d1-welcome-guide/dial-in-your-drivetrain) |
| `hd-sang-so` | Lên dốc nên chuyển đĩa và líp thế nào? | [REI · Đổi số](https://www.rei.com/learn/expert-advice/bike-gears-and-shifting.html) |
| `hd-banh-mtb` | Chọn bánh MTB 26, 27.5 hay 29 inch? | [REI · Bánh MTB](https://www.rei.com/learn/expert-advice/mountain-bike-wheel-size.html) · [REI · MTB](https://www.rei.com/learn/expert-advice/mountain-bike.html) · [Schwalbe · Bảng quy đổi cỡ lốp](https://www.schwalbe.com/media/32/85/58/1694006374/Schwalbe-TechInfo-2015_GB.pdf#page=5) |
| `hd-etrto` | Đọc ký hiệu ETRTO của lốp 700C và 29 inch | [Schwalbe · Cách ghi cỡ lốp](https://www.schwalbe.com/en/technology-faq/tire-sizes/) · [Schwalbe · Bảng quy đổi cỡ lốp](https://www.schwalbe.com/media/32/85/58/1694006374/Schwalbe-TechInfo-2015_GB.pdf#page=5) · [Schwalbe · Kích thước thực](https://www.schwalbe.com/en/technology-faq/tire-dimensions/) |
| `hd-lop-rong` | Có thể thay lốp rộng hơn cho xe hiện tại không? | [Schwalbe · Kích thước thực](https://www.schwalbe.com/en/technology-faq/tire-dimensions/) · [Schwalbe · Cách ghi cỡ lốp](https://www.schwalbe.com/en/technology-faq/tire-sizes/) · [Trek · Hướng dẫn sử dụng xe, bản 6](https://media.trekbikes.com/image/upload/v1777060271/TrekBicycleOwnersManual_EN-US_Rev6_Apr2026.pdf) |
| `hd-ap-suat` | Xác định áp suất bơm lốp theo xe và người lái | [Schwalbe · Áp suất](https://www.schwalbe.com/en/technology-faq/tire-pressure/) · [Trek · Hướng dẫn sử dụng xe, bản 6](https://media.trekbikes.com/image/upload/v1777060271/TrekBicycleOwnersManual_EN-US_Rev6_Apr2026.pdf) |

### Sử dụng và bảo dưỡng

| Mã | Chủ đề | Tài liệu tham khảo |
| --- | --- | --- |
| `hd-truoc-khi-di` | Kiểm tra xe trước mỗi chuyến đi | [REI · Kiểm tra xe](https://www.rei.com/learn/expert-advice/bike-maintenance.html) · [Trek · Hướng dẫn sử dụng xe, bản 6](https://media.trekbikes.com/image/upload/v1777060271/TrekBicycleOwnersManual_EN-US_Rev6_Apr2026.pdf) |
| `hd-rua-xe` | Rửa xe đạp sau khi đi mưa hoặc bám bùn | [Trek · Hướng dẫn sử dụng xe, bản 6](https://media.trekbikes.com/image/upload/v1777060271/TrekBicycleOwnersManual_EN-US_Rev6_Apr2026.pdf) · [REI · Kiểm tra xe](https://www.rei.com/learn/expert-advice/bike-maintenance.html) |
| `hd-ve-sinh-xich` | Làm sạch xích bị bám cát và dầu cũ | [Shimano · Vệ sinh xích](https://bike.shimano.com/en-NA/stories/article/a-clean-chain.html) · [Trek · Hướng dẫn sử dụng xe, bản 6](https://media.trekbikes.com/image/upload/v1777060271/TrekBicycleOwnersManual_EN-US_Rev6_Apr2026.pdf) |
| `hd-tra-dau` | Tra dầu xích thế nào để hạn chế bám bụi? | [Shimano · Vệ sinh xích](https://bike.shimano.com/en-NA/stories/article/a-clean-chain.html) · [Trek · Hướng dẫn sử dụng xe, bản 6](https://media.trekbikes.com/image/upload/v1777060271/TrekBicycleOwnersManual_EN-US_Rev6_Apr2026.pdf) |
| `hd-phanh-yeu` | Tay phanh bóp sát ghi đông hoặc phanh yếu | [Trek · Hướng dẫn sử dụng xe, bản 6](https://media.trekbikes.com/image/upload/v1777060271/TrekBicycleOwnersManual_EN-US_Rev6_Apr2026.pdf) · [REI · Kiểm tra xe](https://www.rei.com/learn/expert-advice/bike-maintenance.html) |
| `hd-phanh-dinh-dau` | Làm gì khi dầu xích dính đĩa phanh? | [Trek · Hướng dẫn sử dụng xe, bản 6](https://media.trekbikes.com/image/upload/v1777060271/TrekBicycleOwnersManual_EN-US_Rev6_Apr2026.pdf) · [REI · Các loại phanh](https://www.rei.com/learn/expert-advice/rim-vs-disc-brakes.html) |
| `hd-carbon-va-cham` | Khung carbon sau va chạm có thể đi tiếp không? | [Trek · Kiểm tra carbon](https://www.trekbikes.com/us/en_US/carbon_care/) · [Trek · Hướng dẫn sử dụng xe, bản 6](https://media.trekbikes.com/image/upload/v1777060271/TrekBicycleOwnersManual_EN-US_Rev6_Apr2026.pdf) |
| `hd-luu-kho` | Cất xe lâu ngày và kiểm tra khi dùng lại | [Trek · Hướng dẫn sử dụng xe, bản 6](https://media.trekbikes.com/image/upload/v1777060271/TrekBicycleOwnersManual_EN-US_Rev6_Apr2026.pdf) · [REI · Bảo quản](https://www.rei.com/learn/expert-advice/bike-storage.html) · [REI · Kiểm tra xe](https://www.rei.com/learn/expert-advice/bike-maintenance.html) |
| `hd-luc-siet` | Siết bu lông ghi đông và cọc yên cần lưu ý gì? | [REI · Kiểm tra xe](https://www.rei.com/learn/expert-advice/bike-maintenance.html) · [Trek · Hướng dẫn sử dụng xe, bản 6](https://media.trekbikes.com/image/upload/v1777060271/TrekBicycleOwnersManual_EN-US_Rev6_Apr2026.pdf) |
| `hd-mu-bao-hiem` | Đo vòng đầu và thử mũ bảo hiểm xe đạp | [REI · Mũ bảo hiểm](https://www.rei.com/learn/expert-advice/bicycle-helmet.html) |
| `hd-den-xe` | Kiểm tra đèn trước và đèn sau khi đi tối | [Trek · Hướng dẫn sử dụng xe, bản 6](https://media.trekbikes.com/image/upload/v1777060271/TrekBicycleOwnersManual_EN-US_Rev6_Apr2026.pdf) |

Bảng quy đổi Schwalbe dùng để giải thích ký hiệu. Cần kiểm riêng độ rộng thực, vành, phuộc và khoảng hở khung. Tài liệu Shimano và SRAM chỉ minh họa cách tra từng hệ. Không lấy một bảng của một dòng linh kiện để khẳng định mọi đời xe đều lắp chung được.

Sáu bài cũ giữ nguyên dữ liệu. Có thể rà `hd-do-thi` với [hybrid](https://www.rei.com/learn/expert-advice/hybrid-bikes--how-to-choose.html), `hd-dia-hinh` với [MTB](https://www.rei.com/learn/expert-advice/mountain-bike.html), `hd-duong-truong` với [road](https://www.rei.com/learn/expert-advice/how-to-choose-road-bikes.html), `hd-gravel` với [road và gravel](https://www.rei.com/learn/expert-advice/road-bikes-vs-gravel-bikes.html), `hd-khung` với [thử xe](https://www.rei.com/learn/expert-advice/bike-fit.html) và `hd-phu-kien` với [hồ sơ phụ kiện](RAG_MANUFACTURER_REVIEW.md). Các liên kết bổ sung ở đoạn này chỉ phục vụ kiểm duyệt.

## Những chỗ dễ nhầm

| Câu hỏi | Kỳ vọng ở tầng truy hồi |
| --- | --- |
| Chọn xe đi làm 15 km mỗi ngày, hybrid hay road? | Bài so sánh, hỏi thêm quãng đường một chiều và mặt đường. |
| Mua xe cho sinh viên có 7 triệu | Hướng dẫn phân bổ ngân sách. Cần truy vấn biến thể thực để nêu mẫu xe cụ thể. |
| Má phanh dính dầu | Cảnh báo dừng sử dụng. Khi bài bị thu hồi, không lấy lời khuyên vệ sinh xích thay thế. |
| Mình cao 1m65, nặng 65 kg | Nêu thông tin cần có, chưa chốt cỡ hay tải. Khi đã biết ID mẫu, dùng bảng cỡ của đúng mẫu. |
| Đơn của tôi đã được hoàn chưa? | Không tra từ FAQ. Chỉ đọc dữ liệu giao dịch sau khi kiểm tra quyền. |
| Cửa hàng bảo hành mấy năm? | Trả rỗng tới khi có chính sách được xác minh. |
