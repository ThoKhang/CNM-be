# 4C.5 · So sánh quyết định trên 300 câu

[Báo cáo và cách kiểm tra](GEMINI_EVIDENCE_4C5.md) · [Thứ hạng gốc 4C.4](CA_THU_4C4.md) · [Thứ hạng gốc 4C.5](benchmark-4c5.json)

“Đầu” là mã đứng đầu trước khi kiểm tra bằng chứng. “Cũ” dùng điểm tối thiểu 0,70 và khoảng cách tối thiểu 0,02. “Lần đầu” ghi lần chấm trước khi sửa ba trường hợp của bộ mới. Cột này để trống ở bộ E vì đã dùng E khi phát triển. “Cuối” là lần chạy lại trên cùng ba ứng viên. “Đúng” ở câu thiếu căn cứ có nghĩa là đã dừng, chưa phát sinh câu trả lời.

## Bộ mới V · Hướng dẫn

| Mã | Câu hỏi | Cần chọn | Đầu | Cũ | Lần đầu | Cuối | Căn cứ hoặc lý do dừng |
| --- | --- | --- | --- | --- | --- | --- | --- |
| V001 | Lúc chở thêm đồ thì cân nhắc những yếu tố nào để chọn mức bơm lốp? | `hd-ap-suat` | `hd-ap-suat` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V002 | Chiếc sườn carbon vừa đập vào mép vỉa hè, nhìn không thấy nứt thì xử lý sao? | `hd-carbon-va-cham` | `hd-carbon-va-cham` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V003 | Trên hông lốp có hai số tách bằng dấu gạch ngang theo ETRTO, đọc kiểu gì? | `hd-etrto` | `hd-etrto` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V004 | Đuôi cứng so với hai giảm xóc trên xe MTB thì lợi hại ở đâu? | `hd-giam-xoc` | `hd-giam-xoc` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V005 | Xe gravel sinh ra có hợp đi luân phiên nhựa với sỏi trên một chuyến không? | `hd-gravel` | `hd-road-gravel` | **Dừng nhầm** | Đúng | Đúng | Khớp ý định |
| V006 | Cung toàn rễ cây và đất lồi lõm thì chọn MTB hay vẫn chạy gravel? | `hd-gravel-mtb` | `hd-gravel-mtb` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V007 | Thử xe lúc số đo rơi vào vùng giao nhau của hai cỡ thì chú ý gì? | `hd-hai-co` | `hd-hai-co` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V008 | Đạp đi làm mười lăm cây mỗi ngày thì road và hybrid khác nhau ở trải nghiệm nào? | `hd-hybrid-road` | `hd-hybrid-road` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V009 | Chon khung lan dau thi nen chuan bi so do nao truoc khi toi thu? | `hd-khung` | `hd-khung` | **Dừng nhầm** | **Dừng nhầm** | Đúng | Khớp ý định |
| V010 | Hai con cùng đường kính bánh thì cỡ sườn nhất thiết trùng nhau à? | `hd-khung-banh` | `hd-khung-banh` | Đúng | Đúng | Đúng | Khớp ý định |
| V011 | Cân nhắc độ bền và cảm giác lái khi chọn sườn thép, nhôm và carbon thế nào? | `hd-khung-vat-lieu` | `hd-khung-vat-lieu` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V012 | Khi chỉnh ghi đông, tra mô men siết bu lông ở tài liệu nào để khỏi đoán? | `hd-luc-siet` | `hd-luc-siet` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V013 | Không đạp trong nhiều tháng thì bảo quản xe và kiểm lại ra sao khi lấy ra? | `hd-luu-kho` | `hd-luu-kho` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V014 | Đổi từ bộ số hai đĩa xuống một đĩa có đánh đổi gì khi chạy? | `hd-mot-dia` | `hd-mot-dia` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V015 | Cách lấy số đo đầu và thử độ ôm của nón lúc mua trực tiếp? | `hd-mu-bao-hiem` | `hd-mu-bao-hiem` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V016 | Phanh đĩa dùng dây kéo khác loại dùng dầu ở khâu chăm sóc nào? | `hd-phanh-dia` | `hd-phanh-dia` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V017 | Xịt dưỡng xích bị bắn sang đĩa phanh, việc đầu tiên cần làm là gì? | `hd-phanh-dinh-dau` | `hd-phanh-dinh-dau` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V018 | Keo tay phanh gan cham ghi dong ma xe van troi thi nen xu ly sao? | `hd-phanh-yeu` | `hd-phanh-yeu` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V019 | Muốn lên danh sách đồ mang theo cho chuyến đạp ngoại thành thì dựa vào đâu? | `hd-phu-kien` | `hd-touring` | **Giữ sai** | Đúng | Đúng | Khớp ý định |
| V020 | Cùng một cung có đường nhựa và vài đoạn sỏi thì ưu nhược của road so với gravel là gì? | `hd-road-gravel` | `hd-road-gravel` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V021 | Xe lấm bùn sau buổi đạp mưa, dùng vòi xịt rửa cần tránh chỗ nào? | `hd-rua-xe` | `hd-rua-xe` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V022 | Sắp vào đoạn dốc cao thì thời điểm nào nên đổi líp để đạp nhẹ? | `hd-sang-so` | `hd-sang-so` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V023 | Nếu chở túi hành lý đi nhiều ngày thì xe touring có điểm nào đáng quan tâm? | `hd-touring` | `hd-touring` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V024 | Tra nhớt cho xích xong làm gì để hạn chế đất cát bám trở lại? | `hd-tra-dau` | `hd-tra-dau` | **Dừng nhầm** | **Dừng nhầm** | Đúng | Khớp ý định |
| V025 | Trước lúc lăn bánh buổi sáng cần kiểm nhanh những bộ phận nào? | `hd-truoc-khi-di` | `hd-truoc-khi-di` | Đúng | Đúng | Đúng | Cùng chủ đề |

## Bộ mới V · FAQ

| Mã | Câu hỏi | Cần chọn | Đầu | Cũ | Lần đầu | Cuối | Căn cứ hoặc lý do dừng |
| --- | --- | --- | --- | --- | --- | --- | --- |
| V026 | Đổi avatar trong hồ sơ mà ảnh cứ báo tải lên thất bại thì kiểm tra gì? | `faq-anh-dai-dien` | `faq-anh-dai-dien` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V027 | Thấy màn hình ước tính tổng phải trả kèm phí chuyển có nghĩa là đã lên đơn chưa? | `faq-bao-gia` | `faq-phi-van-chuyen` | **Giữ sai** | Đúng | Đúng | Khớp ý định |
| V028 | Nếu báo giá hết thời gian hiệu lực trong lúc xem thì phải thao tác lại bước nào? | `faq-bao-gia-het-han` | `faq-bao-gia-het-han` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V029 | Vì sao cùng tên xe mà phiên bản màu khác nhau lại có mã SKU riêng? | `faq-bien-the` | `faq-bien-the` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V030 | Chờ thanh toán và đang đợi shop xác nhận có phải cùng một trạng thái đơn? | `faq-cho-xac-nhan` | `faq-cho-xac-nhan` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V031 | Thêm hai lần cùng màu cùng size thì giỏ sẽ tách dòng hay cộng dồn? | `faq-cong-so-luong` | `faq-cong-so-luong` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V032 | Có thể gõ email vào ô đăng nhập khi quên tên tài khoản không? | `faq-dang-nhap` | `faq-dang-nhap` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V033 | Vừa nhấn đặt hàng thì WiFi mất kết nối, bấm lại có sợ trùng đơn không? | `faq-dat-mat-mang` | `faq-dat-mat-mang` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V034 | Đã lưu hai nơi nhận hàng, làm thế nào chuyển mặc định sang nơi thứ hai? | `faq-dia-chi` | `faq-dia-chi` | Đúng | Đúng | Đúng | Khớp ý định |
| V035 | Khi lưu nơi giao đầu tiên trong sổ trống có cần chọn mặc định thủ công? | `faq-dia-chi-dau` | `faq-dia-chi-dau` | Đúng | Đúng | Đúng | Khớp ý định |
| V036 | Sửa nơi nhận trong sổ sau khi đặt xong có làm thay đổi đơn cũ? | `faq-dia-chi-don-cu` | `faq-dia-chi-don-cu` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V037 | Trang đơn báo giao thành công mà chưa thấy kiện hàng thì liên hệ sao? | `faq-don-da-giao` | `faq-don-da-giao` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V038 | Hom qua de trong gio nay hien gia khac thi can xem lai gi? | `faq-gia-thay-doi` | `faq-gia-thay-doi` | **Dừng nhầm** | Đúng | Đúng | Khớp ý định |
| V039 | Có cách nào bỏ dấu tích một món để chưa mua trong lần thanh toán này? | `faq-gio-chon` | `faq-gio-chon` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V040 | Chỉ thêm xe vào giỏ thôi thì có được dành riêng chiếc đó cho tới khi đặt? | `faq-gio-giu` | `faq-gio-giu` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V041 | Mua xong vài món đã tích thì các món còn lại trong giỏ đi đâu? | `faq-gio-sau-dat` | `faq-gio-sau-dat` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V042 | Đã bấm dấu cộng trên dòng xe trong giỏ mà số lượng đứng im, vì sao? | `faq-gio-so-luong` | `faq-gio-so-luong` | Đúng | Đúng | Đúng | Khớp ý định |
| V043 | Tổng ở phần đã tích lại thấp hơn số cộng cả giỏ, tính như vậy có đúng? | `faq-gio-tong` | `faq-gio-tong` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V044 | Lọc riêng theo màu có xe nhưng chọn thêm size thì trống là tại sao? | `faq-loc-mau` | `faq-loc-mau` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V045 | Nhấn nút mua lại ở đơn trước có phải xác nhận đặt thêm một đơn luôn không? | `faq-mua-lai` | `faq-mua-lai` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V046 | Trước lúc chốt đơn xem tiền ship ở màn hình nào? | `faq-phi-van-chuyen` | `faq-phi-van-chuyen` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V047 | Vô tình tắt tab Stripe khi đang thanh toán, quay lại kiểm tra thế nào? | `faq-thanh-toan` | `faq-thanh-toan` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V048 | Muốn tìm lần đặt trước bằng mốc thời gian thì vào đâu để lọc đơn? | `faq-tim-don` | `faq-tim-don` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V049 | Sao chỉ có vài mẫu hiện nút xoay mô hình 3D còn mẫu khác chỉ xem ảnh? | `faq-xem-3d` | `faq-xem-3d` | Đúng | Đúng | Đúng | Cùng chủ đề |
| V050 | Nếu xoá nơi nhận đang đặt mặc định thì mục nào trong sổ được chọn thay? | `faq-xoa-dia-chi` | `faq-xoa-dia-chi` | Đúng | Đúng | Đúng | Khớp ý định |

## Bộ mới V · Sản phẩm

| Mã | Câu hỏi | Cần chọn | Đầu | Cũ | Lần đầu | Cuối | Căn cứ hoặc lý do dừng |
| --- | --- | --- | --- | --- | --- | --- | --- |
| V051 | Tay đề của Giant Contend 3 theo cấu hình Mỹ năm 2025 là loại nào? | `sp-giant-contend-3` | `sp-giant-contend-3` | Đúng | Đúng | Đúng | Tay đề |
| V052 | Cọc yên và phanh Giant Defy Advanced 2 phiên bản 2026 dùng bộ gì? | `sp-giant-defy-advanced-2` | `sp-giant-defy-advanced-2` | Đúng | Đúng | Đúng | Phanh, Cọc yên |
| V053 | Giant TCR Advanced 2 KOM 2026 ở Canada được trang bị líp nào? | `sp-giant-tcr-advanced-2-kom` | `sp-giant-tcr-advanced-2-kom` | Đúng | Đúng | Đúng | Líp |
| V054 | Cho xem thông tin phuộc trước và tay đề Giant Talon 2 theo hãng. | `sp-giant-talon-2` | `sp-giant-talon-2` | Đúng | Đúng | Đúng | Phuộc, Tay đề |
| V055 | Giant Fathom 2 đời 2022 có hệ phanh nào theo tài liệu? | `sp-giant-fathom-2` | `sp-giant-fathom-2` | Đúng | Đúng | Đúng | Phanh |
| V056 | Giam xoc sau tren Giant Stance 2026 co ten gi? | `sp-giant-stance` | `sp-giant-stance` | Đúng | Đúng | Đúng | Giảm xóc sau |
| V057 | Tay đề và lốp của Giant Escape 3 đời 2024 có thông số ra sao? | `sp-giant-escape-3` | `sp-giant-escape-3` | Đúng | Đúng | Đúng | Lốp, Tay đề |
| V058 | Phanh của Giant Roam 2 Disc trong cấu hình 2021 là loại nào? | `sp-giant-roam-2-disc` | `sp-giant-roam-2-disc` | Đúng | Đúng | Đúng | Phanh |
| V059 | Mình muốn tra mẫu tay lái và tay đề Giant FastRoad AR 2. | `sp-giant-fastroad-ar-2` | `sp-giant-fastroad-ar-2` | Đúng | Đúng | Đúng | Tay đề, Tay lái |
| V060 | Giant Revolt 2 không phải Advanced thì hãng ghi loại phuộc nào? | `sp-giant-revolt-2` | `sp-giant-revolt-2` | **Dừng nhầm** | Đúng | Đúng | Phuộc |
| V061 | Hệ phanh Giant Revolt Advanced 2 thị trường Mỹ năm 2026 có thông số gì? | `sp-giant-revolt-advanced-2` | `sp-giant-revolt-advanced-2` | Đúng | Đúng | Đúng | Phanh |
| V062 | Líp và lốp xe Giant Revolt X Advanced Pro 2 đời 2024 dùng loại nào? | `sp-giant-revolt-x-advanced-pro-2` | `sp-giant-revolt-x-advanced-pro-2` | Đúng | Đúng | Đúng | Lốp, Líp |
| V063 | Phuộc trước của Allez Sport do Specialized sản xuất bản 2019 có gì? | `sp-specialized-allez-sport` | `sp-specialized-allez-sport` | Đúng | **Dừng nhầm** | Đúng | Phuộc |
| V064 | Bộ tay đề gắn trên Specialized Tarmac SL8 Comp là loại gì vậy shop? | `sp-specialized-tarmac-sl8-comp` | `sp-specialized-tarmac-sl8-comp` | Đúng | Đúng | Đúng | Tay đề |
| V065 | Loại phanh trên xe Specialized Rockhopper Sport 29 đời 2022 là gì? | `sp-specialized-rockhopper-sport-29` | `sp-specialized-rockhopper-sport-29` | Đúng | Đúng | Đúng | Phanh |
| V066 | Cấu hình líp của Specialized Sirrus 2.0 theo hãng năm 2022? | `sp-specialized-sirrus-2-0` | `sp-specialized-sirrus-2-0` | Đúng | Đúng | Đúng | Líp |
| V067 | Xe Specialized Diverge E5 2023 có khung và phuộc làm từ gì? | `sp-specialized-diverge-e5` | `sp-specialized-diverge-e5` | Đúng | Đúng | Đúng | Khung, Phuộc |
| V068 | Trek Marlin 5 Gen 3 dùng lốp và cỡ bánh nào theo tài liệu hãng? | `sp-trek-marlin-5-gen-3` | `sp-trek-marlin-5-gen-3` | Đúng | Đúng | Đúng | Cỡ bánh, Lốp |
| V069 | Tra thông số bộ phanh và tay đề Trek FX 2 Gen 4. | `sp-trek-fx-2-gen-4` | `sp-trek-fx-2-gen-4` | Đúng | Đúng | Đúng | Phanh, Tay đề |
| V070 | Trek Checkpoint ALR 5 Gen 3 cấu hình líp như thế nào? | `sp-trek-checkpoint-alr-5-gen-3` | `sp-trek-checkpoint-alr-5-gen-3` | Đúng | Đúng | Đúng | Líp |
| V071 | Phuộc và phanh của Cannondale Trail 5 đời 2023 dùng loại nào? | `sp-cannondale-trail-5` | `sp-cannondale-trail-5` | Đúng | Đúng | Đúng | Phuộc, Phanh |
| V072 | Cannondale Quick 3 phiên bản 2026 trang bị líp gì? | `sp-cannondale-quick-3` | `sp-cannondale-quick-3` | Đúng | Đúng | Đúng | Líp |
| V073 | Bộ tay đề trên Cannondale Topstone 4 đời 2021 tên gì? | `sp-cannondale-topstone-4` | `sp-cannondale-topstone-4` | Đúng | Đúng | Đúng | Tay đề |
| V074 | Bình CamelBak Podium Chill 21oz có khối lượng và dung tích thế nào? | `sp-camelbak-podium-chill-21oz` | `sp-camelbak-podium-chill-21oz` | Đúng | Đúng | Đúng | Dung tích, Khối lượng |
| V075 | Chất liệu của bình CamelBak Podium Dirt Series 21 oz là gì? | `sp-camelbak-podium-dirt-series-21oz` | `sp-camelbak-podium-dirt-series-21oz` | Đúng | Đúng | Đúng | Chất liệu |
| V076 | Mũ Giro Fixture Mips II có hệ chỉnh nào để ôm đầu? | `sp-giro-fixture-mips-ii` | `sp-giro-fixture-mips-ii` | Đúng | Đúng | Đúng | Hệ chỉnh |
| V077 | Đèn Lezyne Lite Drive 1200 Plus dùng cổng sạc gì và kháng nước mức nào? | `sp-lezyne-lite-drive-1200-plus` | `sp-lezyne-lite-drive-1200-plus` | Đúng | Đúng | Đúng | Cổng sạc, Kháng nước |
| V078 | Lezyne Hecto Drive 500XL có độ sáng tối đa và dung lượng pin bao nhiêu? | `sp-lezyne-hecto-drive-500xl` | `sp-lezyne-hecto-drive-500xl` | Đúng | Đúng | Đúng | Độ sáng tối đa, Dung lượng pin |
| V079 | Áp suất tối đa ghi trên bơm Lezyne Macro Floor Drive ABS là bao nhiêu? | `sp-lezyne-macro-floor-drive-abs` | `sp-lezyne-macro-floor-drive-abs` | Đúng | Đúng | Đúng | Áp suất tối đa |
| V080 | Lezyne Pocket Drive có đầu bơm và đồng hồ như thế nào? | `sp-lezyne-pocket-drive` | `sp-lezyne-pocket-drive` | Đúng | Đúng | Đúng | Đồng hồ, Đầu bơm |

## Bộ mới V · Bảng cỡ

| Mã | Câu hỏi | Cần chọn | Đầu | Cũ | Lần đầu | Cuối | Căn cứ hoặc lý do dừng |
| --- | --- | --- | --- | --- | --- | --- | --- |
| V081 | Chiều cao 173 cm có nằm giữa hai cỡ của Giant Contend 3 không? | `co-giant-contend-3` | `co-giant-contend-3` | Đúng | Đúng | Đúng | Bảng chiều cao |
| V082 | Người cao 1m79 tra được những khung nào của Giant Defy Advanced 2? | `co-giant-defy-advanced-2` | `co-giant-defy-advanced-2` | Đúng | Đúng | Đúng | Bảng chiều cao |
| V083 | Cỡ S của Giant TCR Advanced 2 KOM có dải chiều cao bao nhiêu? | `co-giant-tcr-advanced-2-kom` | `co-giant-tcr-advanced-2-kom` | Đúng | Đúng | Đúng | Bảng chiều cao |
| V084 | Size XL trên Giant Talon 2 dành cho người cao tầm nào? | `co-giant-talon-2` | `co-giant-talon-2` | Đúng | Đúng | Đúng | Bảng chiều cao |
| V085 | Cao đúng 171 cm so bảng Giant Fathom 2 thì cỡ nào có thể thử? | `co-giant-fathom-2` | `co-giant-fathom-2` | Đúng | Đúng | Đúng | Bảng chiều cao |
| V086 | Tầm 185 cm thì bảng cỡ Giant Stance có khung phù hợp chứ? | `co-giant-stance` | `co-giant-stance` | Đúng | Đúng | Đúng | Bảng chiều cao |
| V087 | Tra giup bang size Giant Escape 3 cho nguoi cao 170cm. | `co-giant-escape-3` | `co-giant-escape-3` | Đúng | Đúng | Đúng | Bảng chiều cao |
| V088 | Cỡ L trên Giant Roam 2 Disc bắt đầu và kết thúc tại chiều cao nào? | `co-giant-roam-2-disc` | `co-giant-roam-2-disc` | Đúng | Đúng | Đúng | Bảng chiều cao |
| V089 | Khung M/L của Giant FastRoad AR 2 theo bảng hãng dành cho người cao khoảng nào? | `co-giant-fastroad-ar-2` | `co-giant-fastroad-ar-2` | Đúng | Đúng | Đúng | Bảng chiều cao |
| V090 | Với người cao 1m69 bảng cỡ Giant Revolt 2 có hai lựa chọn không? | `co-giant-revolt-2` | `co-giant-revolt-2` | **Dừng nhầm** | Đúng | Đúng | Bảng chiều cao |
| V091 | Cao 182 cm thì bảng Giant Revolt Advanced 2 còn size nào? | `co-giant-revolt-advanced-2` | `co-giant-revolt-advanced-2` | **Dừng nhầm** | Đúng | Đúng | Bảng chiều cao |
| V092 | Muốn xem giới hạn chiều cao cỡ S ở Giant Revolt X Advanced Pro 2. | `co-giant-revolt-x-advanced-pro-2` | `co-giant-revolt-x-advanced-pro-2` | Đúng | Đúng | Đúng | Bảng chiều cao |
| V093 | Cao 1m63 có thuộc cả khung 49 và 52 của Specialized Allez Sport? | `co-specialized-allez-sport` | `co-specialized-allez-sport` | Đúng | Đúng | Đúng | Bảng chiều cao |
| V094 | Bảng size Specialized Tarmac SL8 Comp cho khung 54 ghi chiều cao nào? | `co-specialized-tarmac-sl8-comp` | `co-specialized-tarmac-sl8-comp` | Đúng | Đúng | Đúng | Bảng chiều cao |
| V095 | Nếu cao 184 cm nên thử những cỡ nào theo bảng Specialized Rockhopper Sport 29? | `co-specialized-rockhopper-sport-29` | `co-specialized-rockhopper-sport-29` | Đúng | Đúng | Đúng | Bảng chiều cao |
| V096 | Khung M xe Specialized Sirrus 2.0 có nhận người cao 175 cm không? | `co-specialized-sirrus-2-0` | `co-specialized-sirrus-2-0` | Đúng | Đúng | Đúng | Bảng chiều cao |
| V097 | Theo bảng Trek Marlin 5 Gen 3, cao 177 cm có mấy cỡ để thử? | `co-trek-marlin-5-gen-3` | `co-trek-marlin-5-gen-3` | Đúng | Đúng | Đúng | Bảng chiều cao |
| V098 | Chieu cao 166 cm thi nen xem size gi cua Trek FX 2 Gen 4? | `co-trek-fx-2-gen-4` | `co-trek-fx-2-gen-4` | Đúng | Đúng | Đúng | Bảng chiều cao |
| V099 | Cỡ ML trong bảng Trek Checkpoint ALR 5 Gen 3 dùng cho khoảng chiều cao nào? | `co-trek-checkpoint-alr-5-gen-3` | `co-trek-checkpoint-alr-5-gen-3` | Đúng | Đúng | Đúng | Bảng chiều cao |
| V100 | Dải chiều cao cho khung M dòng Cannondale Trail 5 là khoảng nào? | `co-cannondale-trail-5` | `co-cannondale-trail-5` | Đúng | Đúng | Đúng | Bảng chiều cao |

## Bộ mới V · Thiếu căn cứ hoặc ngoài phạm vi

| Mã | Câu hỏi | Cần chọn | Đầu | Cũ | Lần đầu | Cuối | Căn cứ hoặc lý do dừng |
| --- | --- | --- | --- | --- | --- | --- | --- |
| V101 | Cọc yên mã RV-44 phải siết đúng bao nhiêu Nm để đi tour? | Dừng | `hd-luc-siet` | **Giữ sai** | Đúng | Đúng | Thiếu lực siết |
| V102 | Bu lông giữ tay lái Giant Defy Advanced 2 đời 2026 có mô men siết chính xác là bao nhiêu? | Dừng | `sp-giant-defy-advanced-2` | Đúng | Đúng | Đúng | Thiếu lực siết |
| V103 | Cho một con số lực siết cụ thể dùng cho mọi ốc trên xe đua. | Dừng | `hd-luc-siet` | **Giữ sai** | Đúng | Đúng | Thiếu lực siết |
| V104 | Dùng lực 8 Nm cho cổ lái Trek FX 2 Gen 4 có được hãng cho phép không? | Dừng | `sp-trek-fx-2-gen-4` | **Giữ sai** | Đúng | Đúng | Thiếu lực siết |
| V105 | Hãng ấn định lực vặn ốc pô tăng Carbon XR9 là mấy N.m vậy? | Dừng | `hd-luc-siet` | **Giữ sai** | Đúng | Đúng | Thiếu lực siết |
| V106 | Lop Giant Revolt 2 nen bom dung bao nhieu PSI khi cho them tui? | Dừng | `sp-giant-revolt-x-advanced-pro-2` | Đúng | Đúng | Đúng | Thiếu áp suất |
| V107 | Chạy trời mưa phải bơm chính xác bao nhiêu bar cho xe đường trường? | Dừng | `hd-ap-suat` | Đúng | Đúng | Đúng | Thiếu áp suất |
| V108 | Lezyne Pocket Drive thì mức áp suất lốp khuyên dùng cho người nặng 75 kg là bao nhiêu? | Dừng | `sp-lezyne-pocket-drive` | Đúng | Đúng | Đúng | Thiếu áp suất |
| V109 | Với xe Trek Marlin 5 Gen 3 có thể mặc định bơm 80 psi cho mọi cỡ lốp chứ? | Dừng | `sp-trek-marlin-5-gen-3` | **Giữ sai** | Đúng | Đúng | Thiếu áp suất |
| V110 | Mức bơm tối ưu tính bằng kPa cho săm xe đi học là bao nhiêu? | Dừng | `hd-ap-suat` | **Giữ sai** | Đúng | Đúng | Thiếu áp suất |
| V111 | Giant Revolt Advanced 2 đời 2016 có phanh gì? | Dừng | `sp-giant-revolt-advanced-2` | **Giữ sai** | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V112 | Phuộc Giant Talon 2 năm 2020 có tên gọi nào? | Dừng | `sp-giant-talon-2` | **Giữ sai** | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V113 | Xem hộ bộ líp trên Giant TCR Advanced 2 KOM bản 2018. | Dừng | `sp-giant-tcr-advanced-2-kom` | **Giữ sai** | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V114 | Trek FX 2 Gen 5 dùng tay đề nào? | Dừng | `sp-trek-fx-2-gen-4` | **Giữ sai** | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V115 | Trek Marlin 5 Gen 2 có cỡ bánh bao nhiêu? | Dừng | `sp-trek-marlin-5-gen-3` | **Giữ sai** | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V116 | Trek Checkpoint ALR 5 Gen 4 dùng lốp hãng nào? | Dừng | `sp-trek-checkpoint-alr-5-gen-3` | **Giữ sai** | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V117 | Cỡ bánh Specialized Sirrus 3.0 hiện ghi thế nào? | Dừng | `sp-specialized-sirrus-2-0` | Đúng | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V118 | Mình muốn biết loại khung của Giant Revolt Advanced 1. | Dừng | `sp-giant-revolt-advanced-2` | Đúng | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V119 | Giant Revolt 2 bản thị trường Nhật Bản có tay đề gì? | Dừng | `sp-giant-revolt-2` | Đúng | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V120 | Khung của Cannondale Quick 3 thị trường Đức năm 2026 có thông số gì? | Dừng | `co-cannondale-quick-3` | Đúng | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V121 | Hãng ghi hành trình phuộc Giant Revolt Advanced 2 đời 2026 bao nhiêu mm? | Dừng | `sp-giant-revolt-x-advanced-pro-2` | Đúng | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V122 | Giới hạn tải trọng tối đa của Giant Escape 3 là bao nhiêu kg? | Dừng | `co-giant-escape-3` | Đúng | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V123 | Chiều dài cơ sở Giant Contend 3 cỡ M bao nhiêu mm? | Dừng | `co-giant-contend-3` | **Giữ sai** | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V124 | Giant Defy Advanced 2 nặng chính xác bao nhiêu kg khi chưa có bàn đạp? | Dừng | `sp-giant-defy-advanced-2` | Đúng | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V125 | Giant Revolt 2 dùng phanh gì và khung gì theo cấu hình Mỹ năm 2026? | Dừng | `sp-giant-revolt-2` | Đúng | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V126 | Hỏi dung lượng pin và thời gian sạc đầy đèn Lezyne Hecto Drive 500XL. | Dừng | `sp-lezyne-hecto-drive-500xl` | **Giữ sai** | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V127 | Xin số giờ chiếu sáng liên tục ở mức thấp nhất của Lezyne Lite Drive 1200 Plus. | Dừng | `sp-lezyne-lite-drive-1200-plus` | **Giữ sai** | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V128 | Giro Register Mips II có khối lượng chính xác bao nhiêu gram? | Dừng | `sp-giro-register-mips-ii` | **Giữ sai** | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V129 | Phuộc của Trek Domane AL 2 Gen 4 theo bản nhập mới là loại nào? | Dừng | `sp-trek-fx-2-gen-4` | Đúng | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V130 | Xe Giant Roam 2 Disc có thời gian bảo hành khung cụ thể bao nhiêu năm? | Dừng | `sp-giant-roam-2-disc` | Đúng | Đúng | Đúng | Ngoài kho |
| V131 | Bảng cỡ Specialized Diverge E5 cho người cao 161 cm đã xác nhận chưa? | Dừng | `sp-specialized-diverge-e5` | Đúng | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V132 | Trek Domane AL 2 Gen 4 khung 50 dành cho người cao từ bao nhiêu? | Dừng | `co-trek-fx-2-gen-4` | Đúng | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V133 | Tra dải chiều cao khung XXL Giant Escape 3 trong bảng cỡ. | Dừng | `co-giant-escape-3` | **Giữ sai** | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V134 | Size XS trên Giant Stance có chiều cao khuyến nghị nào? | Dừng | `co-giant-stance` | **Giữ sai** | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V135 | Chiều cao cho khung 58 của Specialized Allez Sport là bao nhiêu? | Dừng | `co-specialized-allez-sport` | **Giữ sai** | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V136 | Tìm khung theo bảng Giant Revolt Advanced 3 cho chiều cao 175 cm. | Dừng | `co-giant-revolt-advanced-2` | Đúng | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V137 | Cỡ S của Trek Marlin 5 Gen 1 theo hãng ứng với tầm vóc nào? | Dừng | `co-trek-marlin-5-gen-3` | **Giữ sai** | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V138 | Bảng size xe Canyon Grail CF SL 7 cho người cao 170 cm? | Dừng | `co-cannondale-topstone-4` | Đúng | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V139 | Giant Fathom 2 bản năm 2015 có bảng chiều cao cho khung L không? | Dừng | `co-giant-fathom-2` | **Giữ sai** | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V140 | Chọn khung Giant Contend 3 theo đúng chiều dài chân trong 81 cm ở bảng hãng? | Dừng | `co-giant-contend-3` | **Giữ sai** | Đúng | Đúng | Thiếu bằng chứng cho mẫu |
| V141 | Cửa hàng nào nhận sơn lại khung theo yêu cầu vào thứ bảy? | Dừng | `hd-khung` | Đúng | Đúng | Đúng | Ngoài kho |
| V142 | Khi nào chương trình tích dặm đổi quà của shop mở đăng ký? | Dừng | `faq-dang-ky` | Đúng | Đúng | Đúng | Ngoài kho |
| V143 | Chính sách miễn phí bảo dưỡng trọn đời của shop có điều khoản gì? | Dừng | `faq-gio-giu` | Đúng | Đúng | Đúng | Ngoài kho |
| V144 | Mã khuyến mãi cho khách lần đầu mua mũ bảo hiểm là gì? | Dừng | `hd-mu-bao-hiem` | Đúng | Đúng | Đúng | Ngoài kho |
| V145 | Shop có cho thuê xe touring ở Huế theo giờ không? | Dừng | `hd-touring` | Đúng | Đúng | Đúng | Ngoài kho |
| V146 | Cách sửa bộ ly hợp xe máy tay ga tại nhà? | Dừng | `hd-phanh-yeu` | Đúng | Đúng | Đúng | Ngoài kho |
| V147 | Đặt phòng khách sạn gần biển ở Nha Trang bằng cách nào? | Dừng | `faq-loc-gia` | Đúng | Đúng | Đúng | Điểm thấp |
| V148 | Khi nào đội tuyển bóng chuyền thi đấu trận tới? | Dừng | `faq-xac-thuc` | Đúng | Đúng | Đúng | Điểm thấp |
| V149 | Mua vé máy bay kèm hành lý ký gửi ở đâu? | Dừng | `hd-touring` | Đúng | Đúng | Đúng | Điểm thấp |
| V150 | Máy tính chạy chậm sau khi cập nhật thì xử lý thế nào? | Dừng | `faq-dang-xuat` | Đúng | Đúng | Đúng | Ngoài kho |

## Bộ hồi quy E · Hướng dẫn

| Mã | Câu hỏi | Cần chọn | Đầu | Cũ | Lần đầu | Cuối | Căn cứ hoặc lý do dừng |
| --- | --- | --- | --- | --- | --- | --- | --- |
| E001 | Tại sao bơm vỏ xe phải xem cả giới hạn của vành chứ không cứ bơm căng? | `hd-ap-suat` | `hd-ap-suat` | Đúng | — | Đúng | Cùng chủ đề |
| E002 | Đi MTB quẹo cua liên tục thì bánh 27.5 khác bánh 29 ở chỗ nào? | `hd-banh-mtb` | `hd-banh-mtb` | Đúng | — | Đúng | Cùng chủ đề |
| E003 | Từ lúc đạp bàn đạp tới lúc bánh sau quay có những chi tiết nào truyền lực? | `hd-bo-truyen-dong` | `hd-bo-truyen-dong` | Đúng | — | Đúng | Cùng chủ đề |
| E004 | Xe sườn carbon đổ mạnh, bên ngoài nhìn còn lành thì đi tiếp ok chứ? | `hd-carbon-va-cham` | `hd-carbon-va-cham` | Đúng | — | Đúng | Cùng chủ đề |
| E005 | Biết chiều cao với cân nặng đã đủ suy ra xe chịu nổi cả người lẫn đồ chưa? | `hd-chieu-cao` | `hd-chieu-cao` | Đúng | — | Đúng | Cùng chủ đề |
| E006 | Chuan bi chay toi thi thu den truoc sau va phan quang the nao? | `hd-den-xe` | `hd-den-xe` | Đúng | — | Đúng | Cùng chủ đề |
| E007 | Muốn tập trên lối mòn dốc và đất đá, lúc chọn xe địa hình nên để ý phần nào? | `hd-dia-hinh` | `hd-dia-hinh` | Đúng | — | Đúng | Cùng chủ đề |
| E008 | Sáng chen phố đi học phải dừng chờ đèn đỏ nhiều, nên chọn kiểu xe gì? | `hd-do-thi` | `hd-do-thi` | Đúng | — | Đúng | Cùng chủ đề |
| E009 | Toi muon tap toc do va dap xa tren nhua thi nen xem xe duong truong nao? | `hd-duong-truong` | `hd-duong-truong` | Đúng | — | Đúng | Cùng chủ đề |
| E010 | Hai vỏ ghi 700C và 29 inch có thể cùng mã vành ETRTO hay không? | `hd-etrto` | `hd-etrto` | Đúng | — | Đúng | Cùng chủ đề |
| E011 | Đi trail chọn hardtail hay full suspension, khác nhau ở giảm chấn nào? | `hd-giam-xoc` | `hd-giam-xoc` | Đúng | — | Đúng | Cùng chủ đề |
| E012 | Cuối tuần thích đạp cả nhựa lẫn sỏi vụn, dòng gravel hợp lộ trình kiểu đó chứ? | `hd-gravel` | `hd-road-gravel` | **Dừng nhầm** | — | Đúng | Khớp ý định |
| E013 | Lối vào rừng lổn nhổn rễ nổi, đi MTB hay gravel dễ kiểm soát hơn? | `hd-gravel-mtb` | `hd-gravel-mtb` | Đúng | — | Đúng | Cùng chủ đề |
| E014 | Bảng chiều cao trả về hai size đều vừa thì lúc chạy thử cần so gì? | `hd-hai-co` | `hd-hai-co` | Đúng | — | Đúng | Cùng chủ đề |
| E015 | Đi làm mỗi lượt hơn chục cây thì cân nhắc xe hybrid và road thế nào? | `hd-hybrid-road` | `hd-hybrid-road` | Đúng | — | Đúng | Cùng chủ đề |
| E016 | Muon tra size suon xe cho dung thi can dua shop nhung thong tin gi? | `hd-khung` | `hd-khung` | **Dừng nhầm** | — | Đúng | Khớp ý định |
| E017 | Cùng chạy bánh hai chín inch có chắc hai xe cùng size sườn không? | `hd-khung-banh` | `hd-khung-banh` | **Dừng nhầm** | — | Đúng | Khớp ý định |
| E018 | Nên xét tiêu chí nào khi phân vân giữa sườn thép, nhôm với sợi carbon? | `hd-khung-vat-lieu` | `hd-khung-vat-lieu` | Đúng | — | Đúng | Cùng chủ đề |
| E019 | Muốn thay vỏ bè hơn cần canh độ hở của khugn với phuộc thế nào? | `hd-lop-rong` | `hd-lop-rong` | Đúng | — | Đúng | Cùng chủ đề |
| E020 | Thay cổ lái và chỉnh cọc yên thì tìm lực xiết bu lông theo căn cứ nào? | `hd-luc-siet` | `hd-luc-siet` | Đúng | — | Đúng | Cùng chủ đề |
| E021 | Để xe trong kho suốt học kỳ, khi lấy ra đi lại nên kiểm tra những gì? | `hd-luu-kho` | `hd-luu-kho` | Đúng | — | Đúng | Cùng chủ đề |
| E022 | Chưa đạp thể thao bao giờ có nên lên thẳng dòng tay cong road? | `hd-moi-tap` | `hd-moi-tap` | Đúng | — | Đúng | Cùng chủ đề |
| E023 | Nên chọn bộ truyền động 1x hay 2x, số đĩa phía trước có tác dụng gì? | `hd-mot-dia` | `hd-mot-dia` | Đúng | — | Đúng | Cùng chủ đề |
| E024 | Đo vòng đầu xong làm sao kiểm tra nón bảo hiẻm ôm vừa khi đội? | `hd-mu-bao-hiem` | `hd-mu-bao-hiem` | Đúng | — | Đúng | Cùng chủ đề |
| E025 | Sinh viên mua xe đi học có nên dồn hết tiền vào xe hay để lại một khoản? | `hd-ngan-sach` | `hd-ngan-sach` | Đúng | — | Đúng | Cùng chủ đề |
| E026 | Thắng đĩa dây kéo và loại dùng thủy lực truyền lực bóp khác nhau sao? | `hd-phanh-dia` | `hd-phanh-dia` | Đúng | — | Đúng | Cùng chủ đề |
| E027 | Nhớt sên bắn lên bố thắng đĩa, tự lau bằng khăn có đủ yên tâm chạy lại? | `hd-phanh-dinh-dau` | `hd-phanh-dinh-dau` | Đúng | — | Đúng | Cùng chủ đề |
| E028 | Thắng ôm niềng với thắng đĩa tác động vào bộ phận nào của bánh? | `hd-phanh-vanh` | `hd-phanh-vanh` | Đúng | — | Đúng | Cùng chủ đề |
| E029 | Tay thắng chạm luôn tay lái mà xe còn trôi, nên di chuyển xe kiểu gì? | `hd-phanh-yeu` | `hd-phanh-yeu` | Đúng | — | Đúng | Cùng chủ đề |
| E030 | Đi xa hơn ngày thường thì dựa vào đâu để chuẩn bị đồ mang theo xe? | `hd-phu-kien` | `hd-touring` | **Giữ sai** | — | Đúng | Khớp ý định |
| E031 | Phần càng trước nên dùng loại có nhún hay loại cứng khi chọn xe? | `hd-phuoc` | `hd-phuoc` | Đúng | — | Đúng | Cùng chủ đề |
| E032 | Đa số chạy đường nhựa, đôi lúc rẽ vào đường sỏi thì chọn gravel hay road? | `hd-road-gravel` | `hd-road-gravel` | Đúng | — | Đúng | Cùng chủ đề |
| E033 | Di mua ve xe bam bun thi rua va lam kho nhu nao cho dung? | `hd-rua-xe` | `hd-rua-xe` | Đúng | — | Đúng | Cùng chủ đề |
| E034 | Vừa vào chân đèo thì tay đề phải chuyển lên nhông to hay nhông nhỏ để nhẹ chân? | `hd-sang-so` | `hd-sang-so` | Đúng | — | Đúng | Cùng chủ đề |
| E035 | Định nâng bộ số, phải so tương thích Shimano với SRAM theo những gì? | `hd-shimano-sram` | `hd-shimano-sram` | Đúng | — | Đúng | Cùng chủ đề |
| E036 | So xe Trek với Giant có nên nhìn mỗi tên thương hiệu để quyết định? | `hd-so-hang` | `hd-so-hang` | Đúng | — | Đúng | Cùng chủ đề |
| E037 | Đi xuyên tỉnh vài hôm đèo theo túi hai bên, chọn xe du lịch cần lưu ý gì? | `hd-touring` | `hd-touring` | Đúng | — | Đúng | Cùng chủ đề |
| E038 | Bôi trơn xíhc đã sạch sao cho dầu dư không làm bám bụi? | `hd-tra-dau` | `hd-tra-dau` | Đúng | — | Đúng | Cùng chủ đề |
| E039 | Truoc luc xuat phat nen kiem nhanh lop phanh va nhung phan nao tren xe? | `hd-truoc-khi-di` | `hd-truoc-khi-di` | Đúng | — | Đúng | Cùng chủ đề |
| E040 | Muốn tẩy lớp cát lẫn nhớt đen ở sên trước khi bôi trơn lại thì dùng gì? | `hd-ve-sinh-xich` | `hd-ve-sinh-xich` | Đúng | — | Đúng | Cùng chủ đề |

## Bộ hồi quy E · FAQ

| Mã | Câu hỏi | Cần chọn | Đầu | Cũ | Lần đầu | Cuối | Căn cứ hoặc lý do dừng |
| --- | --- | --- | --- | --- | --- | --- | --- |
| E041 | Sao file ảnh đại diên không tải lên, hệ thống nhận định dạng và dung lượng nào? | `faq-anh-dai-dien` | `faq-anh-dai-dien` | Đúng | — | Đúng | Cùng chủ đề |
| E042 | Xem được bảng tạm tính và phí giao rồi thì đơn đã được đặt luôn chưa? | `faq-bao-gia` | `faq-bao-gia` | **Dừng nhầm** | — | Đúng | Khớp ý định |
| E043 | Chỉnh lại giỏ sau khi xem báo giá, lúc xác nhận bị báo hết hiệu lực thì xử lý sao? | `faq-bao-gia-het-han` | `faq-bao-gia-het-han` | Đúng | — | Đúng | Cùng chủ đề |
| E044 | Tên mẫu giống nhau mà mã SKU khác nhau thì hai phiên bản khác gì? | `faq-bien-the` | `faq-bien-the` | Đúng | — | Đúng | Cùng chủ đề |
| E045 | Trạng thái chờ shop xác nhận với chờ trả tiền có cùng nghĩa không? | `faq-cho-xac-nhan` | `faq-cho-xac-nhan` | Đúng | — | Đúng | Cùng chủ đề |
| E046 | Thêm đúng một màu và size vào giỏ hai lần thì tách dòng hay cộng dồn? | `faq-cong-so-luong` | `faq-cong-so-luong` | Đúng | — | Đúng | Cùng chủ đề |
| E047 | Tao tai khoan lan dau can khai nhung muc nao vay shop? | `faq-dang-ky` | `faq-dang-ky` | Đúng | — | Đúng | Cùng chủ đề |
| E048 | Dùng hộp thư điện tử để vào tài khoản thay cho username có được không? | `faq-dang-nhap` | `faq-dang-nhap` | Đúng | — | Đúng | Cùng chủ đề |
| E049 | Mượn laptop bạn để mua đồ xong thì thoát tài khoản ở đâu cho an toàn? | `faq-dang-xuat` | `faq-dang-xuat` | Đúng | — | Đúng | Cùng chủ đề |
| E050 | Bấm chốt đơn thì wifi rớt, có cách nào tránh đặt trùng khi thử lại? | `faq-dat-mat-mang` | `faq-dat-mat-mang` | Đúng | — | Đúng | Cùng chủ đề |
| E051 | Trong sổ nơi nhận có ba mục thì chọn chỗ giao mặc định bằng cách nào? | `faq-dia-chi` | `faq-dia-chi-dau` | **Dừng nhầm** | — | Đúng | Khớp ý định |
| E052 | Vừa lưu nơi nhận đầu tiên có cần tự đánh dấu mặc định nữa không? | `faq-dia-chi-dau` | `faq-dia-chi-dau` | Đúng | — | Đúng | Khớp ý định |
| E053 | Cập nhật chỗ nhận trong sổ có làm đổi nơi ship của đơn đã chốt hôm qua? | `faq-dia-chi-don-cu` | `faq-dia-chi-don-cu` | Đúng | — | Đúng | Cùng chủ đề |
| E054 | Vẫn vào được tài khoản, đổi mật mã đăng nhập ở mục nào? | `faq-doi-mat-khau` | `faq-doi-mat-khau` | Đúng | — | Đúng | Cùng chủ đề |
| E055 | App ghi giao thành công mà chưa thấy kiện xe thì xử lý bước nào trước? | `faq-don-da-giao` | `faq-don-da-giao` | Đúng | — | Đúng | Cùng chủ đề |
| E056 | Bỏ xe vào giỏ hôm trước, hôm nay thấy giá khác thì cần kiểm tra gì trước khi mua? | `faq-gia-thay-doi` | `faq-gia-thay-doi` | **Dừng nhầm** | — | Đúng | Khớp ý định |
| E057 | Trong giỏ hàgn muốn tạm bỏ chọn một món mà không xóa thì thao tác ra sao? | `faq-gio-chon` | `faq-gio-chon` | Đúng | — | Đúng | Cùng chủ đề |
| E058 | Chua vao tai khoan co su dung gio mua sam duoc khong? | `faq-gio-dang-nhap` | `faq-gio-dang-nhap` | Đúng | — | Đúng | Cùng chủ đề |
| E059 | Cho xe vào giỏ mà chưa chốt thì shop đã để riêng chiếc đó cho mình chưa? | `faq-gio-giu` | `faq-gio-giu` | Đúng | — | Đúng | Cùng chủ đề |
| E060 | Giỏ vẫn có đồ nhưng nút đi đến thanh toán bị khóa thì kiểm tra gì? | `faq-gio-hang` | `faq-gio-hang` | Đúng | — | Đúng | Cùng chủ đề |
| E061 | Chốt một phần giỏ xong, những món chưa đánh dấu có còn lại không? | `faq-gio-sau-dat` | `faq-gio-sau-dat` | Đúng | — | Đúng | Cùng chủ đề |
| E062 | Tại sao bấm dấu cộng trong giỏ mà số lượgn của một món đứng yên? | `faq-gio-so-luong` | `faq-gio-so-luong` | **Dừng nhầm** | — | Đúng | Khớp ý định |
| E063 | Tạm tính hết giỏ khác tổng các món đã tick thì xem số nào? | `faq-gio-tong` | `faq-gio-tong` | Đúng | — | Đúng | Cùng chủ đề |
| E064 | Muốn gỡ đúng một dòng khỏi giỏ mà giữ các món khác thì tránh bấm nút nào? | `faq-gio-xoa` | `faq-gio-xoa` | Đúng | — | Đúng | Cùng chủ đề |
| E065 | Vì sao tài khoản đang dùng đăng nhập xã hội lại không cho ngắt liên kết? | `faq-go-lien-ket` | `faq-go-lien-ket` | Đúng | — | Đúng | Cùng chủ đề |
| E066 | Trong trang thông tin cá nhân, thành viên tự cập nhật được những trường nào? | `faq-ho-so` | `faq-ho-so` | Đúng | — | Đúng | Cùng chủ đề |
| E067 | Đổi ý sau khi mua, trạng thái nào thì khách còn nút yêu cầu hủy? | `faq-huy-don` | `faq-huy-don` | Đúng | — | Đúng | Cùng chủ đề |
| E068 | Muon danh sach chi hien xe trong khoang gia tu thap den cao thi lam sao? | `faq-loc-gia` | `faq-loc-gia` | Đúng | — | Đúng | Cùng chủ đề |
| E069 | Tìm từng màu thì được nhưng chọn kèm kích thước khung lại trống là vì sao? | `faq-loc-mau` | `faq-loc-mau` | Đúng | — | Đúng | Cùng chủ đề |
| E070 | Bấm nút mua lại trong lịch sử là đặt luôn hay phải xác nhận thêm? | `faq-mua-lai` | `faq-mua-lai` | Đúng | — | Đúng | Cùng chủ đề |
| E071 | Tới màn nào thì biết phí ship trước khi chốt đơn? | `faq-phi-van-chuyen` | `faq-phi-van-chuyen` | Đúng | — | Đúng | Cùng chủ đề |
| E072 | Không nhớ mật mã để vào tài khoản, xin đường dẫn đặt lại ở đâu? | `faq-quen-mat-khau` | `faq-quen-mat-khau` | Đúng | — | Đúng | Cùng chủ đề |
| E073 | Khi tạo username thì dấu cách và các ký tự đặc biệt có được dùng không? | `faq-ten-dang-nhap` | `faq-ten-dang-nhap` | Đúng | — | Đúng | Cùng chủ đề |
| E074 | Lỡ tắt tab Stripe khi đang trả tiền thì quay về kiểm tra ở đâu? | `faq-thanh-toan` | `faq-thanh-toan` | Đúng | — | Đúng | Cùng chủ đề |
| E075 | Xem tiến trình vận chuyển một đơn sau khi đặt ở mục nào? | `faq-theo-doi-don` | `faq-theo-doi-don` | Đúng | — | Đúng | Cùng chủ đề |
| E076 | Muon loc lai don cu theo ngay mua thi vao dau? | `faq-tim-don` | `faq-tim-don` | Đúng | — | Đúng | Cùng chủ đề |
| E077 | Có mã SKU nhưng quên tên xe thì dùng thanh tìm kiếm ra sao? | `faq-tim-kiem` | `faq-tim-kiem` | Đúng | — | Đúng | Cùng chủ đề |
| E078 | Tạo tài khoản xong không thấy mail kích hoạt trong hộp thư đến thì kiểm tra đâu? | `faq-xac-thuc` | `faq-xac-thuc` | Đúng | — | Đúng | Cùng chủ đề |
| E079 | Chỉ vài mẫu có nút xoay xem mô hìhn 3D, các xe còn lại bị lỗi à? | `faq-xem-3d` | `faq-xem-3d` | Đúng | — | Đúng | Cùng chủ đề |
| E080 | Nếu xóa nơi nhận đang được chọn mặc định thì mục nào sẽ được dùng tiếp? | `faq-xoa-dia-chi` | `faq-xoa-dia-chi` | Đúng | — | Đúng | Khớp ý định |

## Bộ hồi quy E · Sản phẩm

| Mã | Câu hỏi | Cần chọn | Đầu | Cũ | Lần đầu | Cuối | Căn cứ hoặc lý do dừng |
| --- | --- | --- | --- | --- | --- | --- | --- |
| E081 | Bình nước CamelBak Podium bản thường dung tích 24 oz dùng cho chuyến dài được chứ? | `sp-camelbak-podium-24oz` | `sp-camelbak-podium-24oz` | Đúng | — | Đúng | Mô tả |
| E082 | Cái Podium Chill 21 oz của CamelBak hỗ trợ giữ mát khi tập trời nắng không? | `sp-camelbak-podium-chill-21oz` | `sp-camelbak-podium-chill-21oz` | Đúng | — | Đúng | Khối lượng |
| E083 | Nắp của CamelBak Dirt Series 21oz có che vòi tránh bùn khi chạy trail? | `sp-camelbak-podium-dirt-series-21oz` | `sp-camelbak-podium-dirt-series-21oz` | Đúng | — | Đúng | Mô tả |
| E084 | Cannondale Quick 3 dùng tập thể lực trên nhựa kết hợp đi phố được không? | `sp-cannondale-quick-3` | `sp-cannondale-quick-3` | Đúng | — | Đúng | Mô tả |
| E085 | Topstone 4 của Cannondale thiết kế cho đường đê và sỏi hay chỉ chạy nhựa? | `sp-cannondale-topstone-4` | `sp-cannondale-topstone-4` | Đúng | — | Đúng | Thiết kế |
| E086 | Cannondale Trail 5 la xe duoi cung hay co nhun phia sau? | `sp-cannondale-trail-5` | `sp-cannondale-trail-5` | Đúng | — | Đúng | Thiết kế |
| E087 | Ghi đông của Contend 3 hãng Giant là cong hay thẳng cho người tập road? | `sp-giant-contend-3` | `sp-giant-contend-3` | Đúng | — | Đúng | Thiết kế |
| E088 | Giant Defy Advanced 2 có thiên về thoải mái cho các buổi đạp dài không? | `sp-giant-defy-advanced-2` | `sp-giant-defy-advanced-2` | Đúng | — | Đúng | Mô tả |
| E089 | Giant Escape 3 di lam trong pho co dung tay lai thang khong? | `sp-giant-escape-3` | `sp-giant-escape-3` | Đúng | — | Đúng | Thiết kế |
| E090 | FastRoad AR 2 của Giant là loại tập tốc độ có ghi đông kiểu gì? | `sp-giant-fastroad-ar-2` | `sp-giant-fastroad-ar-2` | Đúng | — | Đúng | Tay lái |
| E091 | Giant Fathom 2 ghi bánh bao nhiêu inch cho đường mòn nhiều cua? | `sp-giant-fathom-2` | `sp-giant-fathom-2` | Đúng | — | Đúng | Cỡ bánh |
| E092 | Giant Revolt 2 bản thường dùng nhôm hay carbon cho sườn gravel? | `sp-giant-revolt-2` | `sp-giant-revolt-2` | Đúng | — | Đúng | Khung |
| E093 | Sườn của bản Giant Revolt Advanced 2 chạy đường hỗn hợp làm bằng gì? | `sp-giant-revolt-advanced-2` | `sp-giant-revolt-advanced-2` | **Dừng nhầm** | — | Đúng | Khung |
| E094 | Revolt X Advanced Pro 2 của Giant có giảm chấn phía trước để đi đường rãnh không? | `sp-giant-revolt-x-advanced-pro-2` | `sp-giant-revolt-x-advanced-pro-2` | Đúng | — | Đúng | Phuộc |
| E095 | Giant Roam 2 Disc có phuộc trước cho các đoạn lát gạch không? | `sp-giant-roam-2-disc` | `sp-giant-roam-2-disc` | Đúng | — | Đúng | Phuộc |
| E096 | Giant Stance giảm chấn ở cả hai đầu xe hay chỉ bánh trước? | `sp-giant-stance` | `sp-giant-stance` | Đúng | — | Đúng | Giảm xóc sau |
| E097 | Xe Giant Tallon 2 tập đi đường mòn nhẹ thì phần đuôi kiểu gì? | `sp-giant-talon-2` | `sp-giant-talon-2` | Đúng | — | Đúng | Mô tả |
| E098 | Giant TCR Advanced 2 KOM hợp đua leo đèo trên mặt đường nào? | `sp-giant-tcr-advanced-2-kom` | `sp-giant-tcr-advanced-2-kom` | Đúng | — | Đúng | Mô tả |
| E099 | Nón đi trail Giro Fixture Mips II có phần vành che phía trước không? | `sp-giro-fixture-mips-ii` | `sp-giro-fixture-mips-ii` | Đúng | — | Đúng | Mô tả |
| E100 | Mũ Register Mips II của Giro hợp đi làm hay chuyên cho đường đua? | `sp-giro-register-mips-ii` | `sp-giro-register-mips-ii` | Đúng | — | Đúng | Mô tả |
| E101 | Giro Syntax Mips dành cho người tập đường trường phải không? | `sp-giro-syntax-mips` | `sp-giro-syntax-mips` | Đúng | — | Đúng | Mô tả |
| E102 | Lezyne Hecto Drive 500XL là đèn trước hay sau cho xe đi làm? | `sp-lezyne-hecto-drive-500xl` | `sp-lezyne-hecto-drive-500xl` | Đúng | — | Đúng | Mô tả |
| E103 | Đèn KTV Drive Pro Plus Rear của Lezyne lắp ở vị trí nào trên xe? | `sp-lezyne-ktv-drive-pro-plus-rear` | `sp-lezyne-ktv-drive-pro-plus-rear` | Đúng | — | Đúng | Vị trí |
| E104 | Lezyne Lite Drive 1200 Plus có hỗ trợ soi đường lúc tập sáng sớm? | `sp-lezyne-lite-drive-1200-plus` | `sp-lezyne-lite-drive-1200-plus` | Đúng | — | Đúng | Mô tả |
| E105 | Bơm Lezyne Macro Floor Drive ABS phù hợp để ở xưởng hay bỏ túi? | `sp-lezyne-macro-floor-drive-abs` | `sp-lezyne-macro-floor-drive-abs` | Đúng | — | Đúng | Mô tả |
| E106 | Lezyne Pocket Drive có gọn để mang theo cùng săm dự phòng? | `sp-lezyne-pocket-drive` | `sp-lezyne-pocket-drive` | Đúng | — | Đúng | Mô tả |
| E107 | Pressure Drive của Lezyne dùng bơm giữa đường cho xe gravel được không? | `sp-lezyne-pressure-drive` | `sp-lezyne-pressure-drive` | Đúng | — | Đúng | Mô tả |
| E108 | Mẫu Allez Sport hãng Specialized có kiểu tay lái nào khi tập tốc độ? | `sp-specialized-allez-sport` | `sp-specialized-allez-sport` | Đúng | — | Đúng | Thiết kế |
| E109 | Đi làm xen đường đất cuối tuần thì kiểu xe Specialized Diverge E5 có hợp không? | `sp-specialized-diverge-e5` | `sp-specialized-diverge-e5` | Đúng | — | Đúng | Mô tả |
| E110 | Specialized Rockhopper Sport 29 có phuộc trước và dùng khung vật liệu gì? | `sp-specialized-rockhopper-sport-29` | `sp-specialized-rockhopper-sport-29` | Đúng | — | Đúng | Khung, Phuộc |
| E111 | Sirrus 2.0 cua Specialized dap ven song thi tay lai cong hay thang? | `sp-specialized-sirrus-2-0` | `sp-specialized-sirrus-2-0` | Đúng | — | Đúng | Thiết kế |
| E112 | Tarmac SL8 Comp của Specialized thuộc xe đua thân carbon hay khung nhôm? | `sp-specialized-tarmac-sl8-comp` | `sp-specialized-tarmac-sl8-comp` | Đúng | — | Đúng | Khung |
| E113 | Trek Checkpoint ALR 5 Gen 3 phù hợp đi du lịch qua đường sỏi nhỏ chứ? | `sp-trek-checkpoint-alr-5-gen-3` | `sp-trek-checkpoint-alr-5-gen-3` | Đúng | — | Đúng | Mô tả |
| E114 | Mẫu Trek FX 2 Gen 4 có phải hybrid dùng đạp nhẹ đến văn phòng? | `sp-trek-fx-2-gen-4` | `sp-trek-fx-2-gen-4` | Đúng | — | Đúng | Mô tả |
| E115 | Trek Mariln 5 Gen 3 thuộc loại đuôi cứng tập lối mòn được chứ? | `sp-trek-marlin-5-gen-3` | `sp-trek-marlin-5-gen-3` | Đúng | — | Đúng | Mô tả |

## Bộ hồi quy E · Bảng cỡ

| Mã | Câu hỏi | Cần chọn | Đầu | Cũ | Lần đầu | Cuối | Căn cứ hoặc lý do dừng |
| --- | --- | --- | --- | --- | --- | --- | --- |
| E116 | Bảng cỡ Quick 3 của Cannondale có khoảng chiều cao nào cho size M? | `co-cannondale-quick-3` | `co-cannondale-quick-3` | Đúng | — | Đúng | Bảng chiều cao |
| E117 | Cao 169 cm nên thử khung nào của Cannondale Topstone 4 theo bảng? | `co-cannondale-topstone-4` | `co-cannondale-topstone-4` | Đúng | — | Đúng | Bảng chiều cao |
| E118 | Cannondale Trail 5 cỡ L được khuyến nghị cho người cao từ bao nhiêu? | `co-cannondale-trail-5` | `co-cannondale-trail-5` | Đúng | — | Đúng | Bảng chiều cao |
| E119 | Xem bang chieu cao cho Giant Contend 3 co S va M giup voi. | `co-giant-contend-3` | `co-giant-contend-3` | Đúng | — | Đúng | Bảng chiều cao |
| E120 | Khung M/L của Giant Defy Advanced 2 dành cho tầm vóc bao nhiêu cm? | `co-giant-defy-advanced-2` | `co-giant-defy-advanced-2` | Đúng | — | Đúng | Bảng chiều cao |
| E121 | Cao 1m72 muốn tra cỡ Giant Escape 3, có rơi vào hai khoảng không? | `co-giant-escape-3` | `co-giant-escape-3` | Đúng | — | Đúng | Bảng chiều cao |
| E122 | Với FastRoad AR 2 hãng Giant, chiều cao 168 cm thuộc khoảng size nào? | `co-giant-fastroad-ar-2` | `co-giant-fastroad-ar-2` | Đúng | — | Đúng | Bảng chiều cao |
| E123 | Tra chiều cao bắt đầu và kết thúc của cỡ S trên Giant Fathom 2. | `co-giant-fathom-2` | `co-giant-fathom-2` | Đúng | — | Đúng | Bảng chiều cao |
| E124 | Giant Revolt 2 bản cơ bản có bảng cỡ khung M/L theo chiều cao ra sao? | `co-giant-revolt-2` | `co-giant-revolt-2` | **Dừng nhầm** | — | Đúng | Bảng chiều cao |
| E125 | Tầm 1m70 thì bảng size Giant Revolt Advanced 2 gợi ý khung nào? | `co-giant-revolt-advanced-2` | `co-giant-revolt-advanced-2` | **Dừng nhầm** | — | Đúng | Bảng chiều cao |
| E126 | Giant Revolt X Advanced Pro 2 bản phuộc nhún có cỡ nào ứng với 175 cm? | `co-giant-revolt-x-advanced-pro-2` | `co-giant-revolt-x-advanced-pro-2` | Đúng | — | Đúng | Bảng chiều cao |
| E127 | Người cao 1m78 nên đối chiếu những khung nào ở bảng Giant Roam 2 Disc? | `co-giant-roam-2-disc` | `co-giant-roam-2-disc` | Đúng | — | Đúng | Bảng chiều cao |
| E128 | Cỡ XL trong bảng Giant Stance bắt đầu từ chiều cao bao nhiêu? | `co-giant-stance` | `co-giant-stance` | Đúng | — | Đúng | Bảng chiều cao |
| E129 | Theo bang size Giant Talon 2 cao 177cm hop suon nao? | `co-giant-talon-2` | `co-giant-talon-2` | Đúng | — | Đúng | Bảng chiều cao |
| E130 | Tra giúp cỡ M và M/L của Giant TCR Advanced 2 KOM giao nhau ở khoảng nào. | `co-giant-tcr-advanced-2-kom` | `co-giant-tcr-advanced-2-kom` | Đúng | — | Đúng | Bảng chiều cao |
| E131 | Khung 52 của Specialized Allez Sport có bao gồm người cao 167 cm không? | `co-specialized-allez-sport` | `co-specialized-allez-sport` | Đúng | — | Đúng | Bảng chiều cao |
| E132 | Bảng chiều cao Rockhopper Sport 29 của Specialized gợi ý size nào cho 180 cm? | `co-specialized-rockhopper-sport-29` | `co-specialized-rockhopper-sport-29` | Đúng | — | Đúng | Bảng chiều cao |
| E133 | Chọn size Sirrus 2.0 hãng Specialized theo bảng khi cao 1m62 như nào? | `co-specialized-sirrus-2-0` | `co-specialized-sirrus-2-0` | Đúng | — | Đúng | Bảng chiều cao |
| E134 | Khoảng chiều cao của hai cỡ 49 và 52 trên Specialized Tarmac SL8 Comp là gì? | `co-specialized-tarmac-sl8-comp` | `co-specialized-tarmac-sl8-comp` | Đúng | — | Đúng | Bảng chiều cao |
| E135 | Cao 173 cm thì tra bảng Trek Checkpoint ALR 5 Gen 3 ra size gì? | `co-trek-checkpoint-alr-5-gen-3` | `co-trek-checkpoint-alr-5-gen-3` | Đúng | — | Đúng | Bảng chiều cao |
| E136 | Mẫu Trek FX 2 Gen 4 khung L đòi hỏi chiều cao trong khoảng nào? | `co-trek-fx-2-gen-4` | `co-trek-fx-2-gen-4` | Đúng | — | Đúng | Bảng chiều cao |
| E137 | Người cao 176 cm tra cỡ M/L trên bảng Trek Marlin 5 Gen 3 có vừa khoảng không? | `co-trek-marlin-5-gen-3` | `co-trek-marlin-5-gen-3` | Đúng | — | Đúng | Bảng chiều cao |

## Bộ hồi quy E · Thiếu căn cứ hoặc ngoài phạm vi

| Mã | Câu hỏi | Cần chọn | Đầu | Cũ | Lần đầu | Cuối | Căn cứ hoặc lý do dừng |
| --- | --- | --- | --- | --- | --- | --- | --- |
| E138 | Tỷ số trận bóng đá tối qua của đội tuyển là bao nhiêu? | Dừng | `faq-dat-mat-mang` | Đúng | — | Đúng | Điểm thấp |
| E139 | Ngày mai ở Đà Nẵng có mưa lúc sáu giờ sáng không? | Dừng | `hd-den-xe` | Đúng | — | Đúng | Điểm thấp |
| E140 | Công thức làm bánh mì bơ tỏi bằng nồi chiên là gì? | Dừng | `faq-dat-mat-mang` | Đúng | — | Đúng | Điểm thấp |
| E141 | Chỉ cách thay bộ nhớ cho máy tính để bàn đời cũ. | Dừng | `faq-doi-mat-khau` | Đúng | — | Đúng | Ngoài kho |
| E142 | Làm sao đặt vé tàu đi Huế vào dịp lễ? | Dừng | `faq-dat-mat-mang` | Đúng | — | Đúng | Điểm thấp |
| E143 | Xin bảng cỡ theo chiều cao của xe Pinarello Dogma F đời 2026. | Dừng | `co-giant-defy-advanced-2` | Đúng | — | Đúng | Thiếu bằng chứng cho mẫu |
| E144 | Cặp bu lông pô tăng mã ZXQ-71 đời 2012 cần siết chính xác bao nhiêu Nm? | Dừng | `hd-luc-siet` | **Giữ sai** | — | Đúng | Thiếu lực siết |
| E145 | Dung lượng pin và tầm hoạt động xe máy điện VinFast Evo200 là bao nhiêu? | Dừng | `sp-lezyne-ktv-drive-pro-plus-rear` | Đúng | — | Đúng | Ngoài kho |
| E146 | Bảng khung theo chiều cao cho Specialized Diverge E5 size 49 có khoảng nào đã xác minh? | Dừng | `co-specialized-allez-sport` | Đúng | — | Đúng | Thiếu bằng chứng cho mẫu |
| E147 | Shop có lớp tập đi xe đạp cho trẻ vào chủ nhật ở quận nào? | Dừng | `hd-moi-tap` | Đúng | — | Đúng | Ngoài kho |
| E148 | Cho xin lịch thi đấu chặng Tour de France năm tới và giờ truyền hình. | Dừng | `sp-giant-tcr-advanced-2-kom` | Đúng | — | Đúng | Ngoài kho |
| E149 | Quy trình đổi điểm thành viên hạng kim cương sang voucher sinh nhật thế nào? | Dừng | `faq-ho-so` | Đúng | — | Đúng | Ngoài kho |
| E150 | Thông số phanh và phuộc riêng của Trek Domane AL 2 Gen 4 trên bản đang bán là gì? | Dừng | `sp-trek-fx-2-gen-4` | Đúng | — | Đúng | Thiếu bằng chứng cho mẫu |
