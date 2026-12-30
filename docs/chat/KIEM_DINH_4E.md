# Kiểm định 4E · Tìm kiếm kết hợp

> Từ [4E.1](ON_DINH_4E1.md), dùng `RAG_EMBED_RPD` theo ngày Thái Bình Dương. Mặc định chờ embedding 1.800 ms. Giữ nguyên kết quả và cấu hình lịch sử khi đối chiếu.


30/12/2026 · Backend VELO7 · Trần Văn Thọ Khang

**Kết luận** · Lần kiểm định cuối ngày 30/12 đạt 34/34 câu H, bao gồm kiểm tra trường bằng chứng. Bộ A trước đó đạt 12/12. Có thể dùng kết quả để phát triển bước sinh câu trả lời. Cần thử thêm câu độc lập và đo dưới tải trước khi mở cho khách. Các số đo chỉ đánh giá truy hồi và quyết định cấp bằng chứng.

[Thiết kế và cách chạy](HYBRID_SEARCH_4E.md) · [12 câu A](../../api/resources/evaluation/4e-audit.json) · [Kết quả A](audit-4e.json) · [34 câu H](../../api/resources/evaluation/4e.json) · [Đối chiếu H ngoại tuyến](replay-4e.json)

## Kiểm định trực tiếp trọn bộ H

[Đề H gốc](../../api/resources/evaluation/4e.json) · [Tiêu chí hành động và trường](../../api/resources/evaluation/4e-criteria.json) · [Trước khi sửa trường](verification-4e.json) · [Sau khi sửa trường](verified-4e.json)

Hai lần chạy đủ bộ ngày 30/12 dùng cùng dấu đề, 137 đoạn cùng phiên bản và cùng ngưỡng. Mỗi lần gồm 28 truy vấn gửi đi và 6 câu giải quyết tại máy. Lần đầu, phép chấm theo mã nguồn báo đúng cả 20 câu có đáp án. Đối chiếu nội dung với thông số trong MySQL phát hiện hai câu lấy thừa trường. Đã bổ sung tiêu chí riêng và chấm lại dữ liệu lần đầu theo cùng quy tắc với lần sau.

| Phép kiểm | Trước sửa trường (900 ms) | Sau sửa trường (1.800 ms) |
| --- | ---: | ---: |
| Chọn đúng mã nguồn | 20/20 | 20/20 |
| Đúng cả nguồn, hành động và tập trường ở câu có đáp án | 18/20 | 20/20 |
| Dừng vì thiếu bằng chứng hoặc ngoài phạm vi | 12/12 | 12/12 |
| Hỏi lại vì có hai mẫu | 2/2 | 2/2 |
| Cấp nhầm trích dẫn | 0 | 0 |
| Trung vị / P95, chỉ 28 câu dùng Gemini | 910 / 1.189 ms | 1.153 / 1.404 ms |

- **H008** đã chọn `faq-gia-thay-doi` cho thông báo giá trong giỏ. H010 vẫn chọn `faq-bao-gia`.
- **H012** chỉ cần trường `Khung` của Giant Revolt Advanced 2. Trước sửa hệ thống lấy thêm `Chất liệu` chung.
- **H014** hỏi vật liệu phuộc Specialized Allez Sport 2019. Hồ sơ ghi `Phuộc = Carbon FACT` và `Chất liệu = Nhôm` cho xe. Trả kèm trường chung dễ dẫn đến tư vấn sai. Sau sửa chỉ trả `Phuộc`. Ca thử mới còn kiểm tra khi thiếu dữ liệu phuộc thì phải dừng.
- **H021–H028** đã được kiểm trực tiếp. Sáu câu đầu thiếu bằng chứng cho cấu hình, cỡ hoặc thông số được hỏi. Hai câu sau ở ngoài chủ đề. H029–H030 đề nghị tách mẫu. H031–H034 dừng tại máy.
- Bộ chấm so sánh đúng tập trường, kể cả khi câu hỏi cần cả phanh và líp như H013. Mã băm `criteria_sha256` trong kết quả sau sửa định danh tiêu chí chấm. Không thay nội dung câu hỏi, đáp án mã nguồn hoặc văn bản gửi đi. Xem [bộ phân tích](../../api/app/Services/Rag/ProductQuestion.php) và [lệnh kiểm định](../../api/app/Console/Commands/EvaluateHybridSearch.php).

### Kết quả từng câu sau sửa

Các cột hạng ghi vị trí của nguồn mong đợi trước bước kiểm chứng, lần lượt theo từ khóa, ngữ nghĩa và kết hợp. Dấu gạch ngang ở các câu không có nguồn đúng. Đọc cùng [đề và nội dung câu H](HYBRID_SEARCH_4E.md#đối-chiếu-từng-câu).

| Mã | Từ khóa | Ngữ nghĩa | Kết hợp | Quyết định và căn cứ | Trường | ms |
| --- | ---: | ---: | ---: | --- | --- | ---: |
| H001 | 1 | 1 | 1 | Chọn · `hd-etrto` | — | 1056,489 |
| H002 | 1 | 1 | 1 | Chọn · `hd-mu-bao-hiem` | — | 1145,542 |
| H003 | 1 | 1 | 1 | Chọn · `hd-gravel-mtb` | — | 1223,157 |
| H004 | 1 | 1 | 1 | Chọn · `hd-mot-dia` | — | 1251,631 |
| H005 | 1 | 1 | 1 | Chọn · `hd-luu-kho` | — | 1037,78 |
| H006 | 1 | 1 | 1 | Chọn · `faq-gio-tong` | — | 1039,98 |
| H007 | 1 | 1 | 1 | Chọn · `faq-xem-3d` | — | 1336,166 |
| H008 | 1 | 1 | 1 | Chọn · `faq-gia-thay-doi` | — | 1044,487 |
| H009 | 1 | 1 | 1 | Chọn · `faq-phi-van-chuyen` | — | 948,876 |
| H010 | 1 | 1 | 1 | Chọn · `faq-bao-gia` | — | 941,119 |
| H011 | 2 | 1 | 1 | Chọn · `sp-giant-revolt-2` | Khung | 1152,821 |
| H012 | 1 | 1 | 1 | Chọn · `sp-giant-revolt-advanced-2` | Khung | 1172,095 |
| H013 | 1 | 1 | 1 | Chọn · `sp-trek-fx-2-gen-4` | Phanh, Líp | 1344,534 |
| H014 | 1 | 1 | 1 | Chọn · `sp-specialized-allez-sport` | Phuộc | 1186,033 |
| H015 | 1 | 1 | 1 | Chọn · `sp-lezyne-lite-drive-1200-plus` | Cổng sạc | 1041,804 |
| H016 | 1 | 1 | 1 | Chọn · `sp-giant-talon-2` | Tay đề | 1097,634 |
| H017 | 1 | 1 | 1 | Chọn · `co-giant-talon-2` | khoang_chieu_cao | 1513,894 |
| H018 | 1 | 1 | 1 | Chọn · `co-giant-escape-3` | khoang_chieu_cao | 1335,957 |
| H019 | 1 | 1 | 1 | Chọn · `co-trek-checkpoint-alr-5-gen-3` | khoang_chieu_cao | 1357,002 |
| H020 | 1 | 1 | 1 | Chọn · `co-trek-fx-2-gen-4` | khoang_chieu_cao | 1403,859 |
| H021 | — | — | — | Dừng · `thieu_bang_chung_mau` | — | 1167,135 |
| H022 | — | — | — | Dừng · `thieu_bang_chung_mau` | — | 1121,515 |
| H023 | — | — | — | Dừng · `thieu_bang_chung_mau` | — | 1294,06 |
| H024 | — | — | — | Dừng · `thieu_bang_chung_mau` | — | 1198,357 |
| H025 | — | — | — | Dừng · `thieu_bang_chung_mau` | — | 1098,722 |
| H026 | — | — | — | Dừng · `thieu_bang_chung_mau` | — | 1036,97 |
| H027 | — | — | — | Dừng · `diem_thap` | — | 1054,958 |
| H028 | — | — | — | Dừng · `diem_thap` | — | 1165,944 |
| H029 | — | — | — | Hỏi lại · `can_tach_mau` | — | 0,061 |
| H030 | — | — | — | Hỏi lại · `can_tach_mau` | — | 0,028 |
| H031 | — | — | — | Dừng · `thieu_luc_siet` | — | 0,025 |
| H032 | — | — | — | Dừng · `thieu_ap_suat` | — | 0,024 |
| H033 | — | — | — | Dừng · `ngoai_kho` | — | 0,024 |
| H034 | — | — | — | Dừng · `ngoai_kho` | — | 0,026 |

Trên 20 câu có nguồn, tìm từ khóa xếp đúng hạng đầu 19/20, ngữ nghĩa 20/20 và kết hợp 20/20. Mẫu này đã được dùng để hiệu chỉnh nên cần thêm câu hỏi độc lập để đánh giá khả năng tổng quát. Thời gian đo gồm Gemini, MySQL và kiểm chứng. Hai lần hoàn tất có giới hạn thời gian chờ khác nhau và tải máy khác nhau. Không thể quy chênh lệch độ trễ cho thay đổi cách phân tích câu. Đây là số đo trên máy phát triển, chưa xác định được P95 khi nhiều khách chat cùng lúc.

### Phạm vi dùng API

Giữa hai lượt đầy đủ, hai lần chạy với mức chờ embedding mặc định 900 ms bị gián đoạn ở [H005](interrupted-4e.json) và [H008](interrupted-4e-h008.json). Backend ghi nhận `connection` và chờ 30 giây sau mỗi lỗi. Không ghi nhận mã 429. Kết quả dở dang được giữ riêng. Lần cuối bắt đầu lại từ H001, dùng `RAG_EMBED_CAP_MS=1800` riêng cho tiến trình thử, ngân sách toàn truy vấn vẫn là 4.500 ms. Lỗi kết nối chưa đủ thông tin để phân biệt mất mạng với hết thời gian chờ. Chưa thể khẳng định mức mặc định ổn định hoặc chỉ cần tăng thời gian chờ là khắc phục được.

Để tái kiểm, đo ở 900 ms rồi so với 1.800 ms trên cùng kho và điều kiện tải. Thêm `-e RAG_EMBED_CAP_MS=1800` sau `docker compose exec -T` khi thử mức cao. Theo dõi tỷ lệ gián đoạn, thời gian phản hồi và số lần dùng dự phòng. Giữ riêng từng lượt, kể cả lượt lỗi.

Bộ đếm nội bộ ghi nhận 69 lượt gọi Gemini Embedding, gồm 28 + 5 + 8 + 28, tính cả hai yêu cầu lỗi. Mỗi tiến trình được đặt trần 800 lượt trong 24 giờ, giữ 30 lượt/phút, cùng bộ đếm MySQL và cơ chế tạm dừng khi lỗi. Số lượt ghi nhận tăng từ 497 lên 566. Cấu hình thường trên máy vẫn là 500. Bộ đếm được giữ nguyên nên các tiến trình dùng cấu hình thường sẽ chờ đến khi số lượt trong 24 giờ gần nhất giảm đủ. Kiểm tra lại bằng lệnh xem trước khi cần đo mới.

## Vấn đề đã tái hiện và sửa

| Tình huống | Rủi ro | Cách kiểm tra sau sửa |
| --- | --- | --- |
| Hỏi Giant Talon 2 bản Thái hoặc gắn Talon 2 với Merida | Dùng bảng thông số của thị trường hoặc hãng khác | Đối chiếu hãng, năm và thị trường. Từ chối khi phiên bản nêu ra không được nguồn xác nhận. |
| Hỏi GPS hoặc tình trạng còn hàng | Chọn đoạn mô tả chung để trả lời về dữ liệu không có trong đoạn | Chặn ý định ngoài phạm vi. Dữ liệu tồn cần được tra riêng tại thời điểm hỏi. |
| Nêu nhiều cỡ hoặc kèm chiều cao, ví dụ 176 cm và XXL | Chỉ kiểm một nhãn, hoặc trả bảng đúng xe nhưng sai cỡ | Mỗi nhãn phải hợp lệ với cùng chiều cao. Thử chiều cao có phần thập phân, biên khoảng, hai khoảng giao nhau và cỡ không có trong bảng. |
| So hai cỡ 49 và 52 hoặc hỏi phụ kiện đi đường trail | Nhầm với câu so sánh hai mẫu xe | Phân biệt nhãn cỡ và ngữ cảnh sử dụng với tên xe. Khi thực sự có hai mẫu, yêu cầu tách câu. |
| Đúng mã nguồn nhưng chọn thiếu trường, hoặc dừng thay vì hỏi lại | Chấm đạt dù quyết định chưa đúng | Cả bộ H và A so khớp tập trường và hành động. Theo dõi `wrong_fields`, `wrong_action`, `false_accept` và `status`. Lượt `interrupted` phải kiểm tra lại. |

Các quy tắc nhận dạng nhãn, hãng và thị trường còn phụ thuộc cách viết. Tiếp tục thử câu có lỗi chính tả, phiên bản lạ và nhiều ý định. Xem [đối chiếu thông số](../../api/app/Services/Rag/ModelEvidence.php), [kiểm tra bằng chứng](../../api/app/Services/Rag/SemanticEvidence.php), [gộp thứ hạng](../../api/app/Services/Rag/HybridRanking.php) và [bài kiểm thử](../../api/tests/Feature/SemanticEvidenceTest.php).

## Đo trực tiếp bộ A

Kho có đủ 137/137 đoạn hợp lệ, gồm 40 FAQ, 40 hướng dẫn, 35 hồ sơ sản phẩm và 22 bảng cỡ. Mỗi vector có 1.536 chiều. Dấu SHA-256 của kho trùng với lần đo H.

- A001–A006 chọn đúng 6/6 nguồn, đúng trường. Cả tìm từ khóa, ngữ nghĩa và kết hợp đều xếp nguồn đúng ở hạng 1 trên sáu câu này. Mẫu còn nhỏ và chưa cho thấy lợi thế riêng của phương pháp kết hợp.
- A007–A012 dừng đúng năm câu và yêu cầu tách một câu. Bốn câu cuối được xử lý tại máy. Không có ca chấp nhận nhầm, sai hành động hoặc sai tập trường.
- Đã dùng 8 lượt Gemini. Thời gian trong `SemanticSearch::hybrid` cho tám câu đó có trung vị 945 ms và P95 1.195 ms, bằng giá trị lớn nhất của mẫu. Phép đo gồm truy hồi và kiểm chứng, chưa tính giao diện, sinh văn bản hay tải đồng thời.
- Bộ A do người triển khai bổ sung, đã khóa nội dung trước khi đo. Cần thêm câu do thành viên khác viết và chấm độc lập.

| Mã | Câu đưa vào | Quyết định và căn cứ | Trường | Thời gian (ms) |
| --- | --- | --- | --- | ---: |
| A001 | Nếu giao dịch nào cũng thêm cùng một biến thể vào giỏ hai lần thì số lượng được cộng thế nào? | Chọn · `faq-cong-so-luong` | — | 811,619 |
| A002 | Trước lúc đạp xe buổi tối, cần kiểm tra đèn thế nào cho dễ nhận ra? | Chọn · `hd-den-xe` | — | 754,821 |
| A003 | Giant Contend 3 ban My doi 2025 dung tay de va phanh gi? | Chọn · `sp-giant-contend-3` | Phanh, Tay đề | 960,577 |
| A004 | Phuộc và líp của Cannondale Quick 3 bản Mỹ năm 2026 là loại nào? | Chọn · `sp-cannondale-quick-3` | Phuộc, Líp | 989,873 |
| A005 | Đèn Lezyne Hecto Drive 500XL có dung lượng pin và cổng sạc thế nào? | Chọn · `sp-lezyne-hecto-drive-500xl` | Dung lượng pin, Cổng sạc | 925,315 |
| A006 | Cao 175 cm thì bảng cỡ Cannondale Quick 3 cho phép thử khung M và L không? | Chọn · `co-cannondale-quick-3` | khoang_chieu_cao | 1092,744 |
| A007 | Giant Contend 3 đời 2020 bản Mỹ có phanh gì? | Dừng · `thieu_bang_chung_mau` | — | 945,204 |
| A008 | Khung XXL của Cannondale Quick 3 có dành cho người cao 176 cm không? | Dừng · `thieu_bang_chung_mau` | — | 1195,028 |
| A009 | So sánh cỡ bánh Cannondale Quick 3 và Giant Roam 2 Disc. | Hỏi lại · `can_tach_mau` | — | 0,059 |
| A010 | Mức bơm chính xác cho lốp 29 inch có luôn là 45 PSI không? | Dừng · `thieu_ap_suat` | — | 0,029 |
| A011 | Cần siết bu lông cổ lái mã FW-77 bao nhiêu Nm? | Dừng · `thieu_luc_siet` | — | 0,023 |
| A012 | Cho mình xin voucher mua nón bảo hiểm tháng sau. | Dừng · `ngoai_kho` | — | 0,07 |

## Lịch sử đối chiếu ngoại tuyến trước khi đo trực tiếp

1. Đối chiếu dấu kho và đề H. Dùng 12 vị trí ngữ nghĩa đã lưu cho mỗi câu trong [lần chạy đầu](benchmark-4e.json), ưu tiên [lần đo lại](recheck-4e.json) cho H004, H008, H012, H024.
2. Tính lại điểm từ khóa với MySQL FULLTEXT và gộp hạng bằng RRF. Cả 28 bảng xếp hạng khớp bản đã lưu. Nguồn đúng đứng đầu 20/20 câu có đáp án. Kiểm riêng từng nguồn đã chọn với điểm cosine lưu được cho thấy trường bằng chứng vẫn khớp.
3. H021–H028 chỉ có thể đối chiếu thứ hạng do thiếu điểm của các ứng viên. H029–H034 đi qua dịch vụ tại máy, cả 6 cho hành động và lý do mong đợi. Phép thử ngoại tuyến không tái tạo đầy đủ cạnh tranh giữa các nguồn và không cho số đo độ trễ Gemini mới.

**Kiểm tra riêng bộ lọc** · Lần lượt ép điểm bằng 0,999 cho từng cặp giữa 6 câu H021–H026 và 57 hồ sơ sản phẩm hoặc bảng cỡ. Cả 342 cặp bị loại. Với 283 câu có đáp án của 4C.4, 4C.5, 4D, H và A, đưa riêng nguồn đúng vào bộ lọc với điểm 0,99 thì cả 283 được chấp nhận. Các phép thử này chỉ kiểm quy tắc bằng chứng khi đã chỉ định ứng viên. Không đưa các số này vào tỷ lệ tìm đúng.

## Kiểm thử hồi quy

| Phạm vi | Kết quả |
| --- | --- |
| Laravel trên MySQL thử riêng | 899/899 ca, 16.736 lần xác nhận |
| Bộ tích hợp chạy riêng | 2/2 ca, 522 lần xác nhận. Dùng HTTP mô phỏng |
| Laravel Pint | 355 tệp đạt |
| Chấm lại điểm đã lưu của 4C.4 và 4C.5 | 237/237 câu đúng nguồn, 63/63 câu dừng đúng |
| Luồng chat cục bộ | 31e đạt 60/60, 32c đạt 32/32, tư vấn đạt 40/40 |
| 31d | Vẫn 96/100. Cần duyệt riêng R006 `faq-hoan-loi`, R014 `faq-chat-khach`, R017 `faq-thong-tin-the` và R075 `co-trek-domane-al-2-gen-4` |

## Chạy lại và đọc kết quả

Mở PowerShell trong `CNM-be`. Các lệnh xem trước dưới đây kiểm tra kho, đề và ngân sách tại máy. Chúng không gọi Gemini.

```powershell
docker compose exec -T api php artisan rag:hybrid-evaluate
docker compose exec -T api php artisan rag:hybrid-evaluate --audit
docker compose exec -T api php artisan rag:hybrid-evaluate --audit --cases=A001,A006
```

Kiểm tra `status=preview`, `audit.valid=true`, `budget_before.blocked_by=null` và `budget_before.remaining_day` đủ cho `max_requests`. `budget_ready_at_utc` ước tính thời điểm sớm nhất theo giới hạn nội bộ. Lệnh không đặt chỗ, không hẹn lịch và không biết hạn mức còn lại của Google.

Khi đã kiểm tra cả hạn mức Gemini và cấu hình môi trường theo [hướng dẫn 4E](HYBRID_SEARCH_4E.md), đo lại trọn bộ H bằng lệnh sau. Lệnh này gọi Gemini tối đa 28 lượt. Thêm `--audit` để chọn bộ A thay cho H, tối đa 8 lượt.

```powershell
docker compose exec -T api php artisan rag:hybrid-evaluate --live
```

Đọc JSON ngay cả khi lệnh kết thúc thành công. Với bộ H, cần `status=complete`, `scope=full`, đủ 34 câu và cùng dấu kho để so sánh. So thêm dấu tiêu chí, `wrong_fields` và `wrong_action`. Đối chiếu H008, H012, H014, quyết định hỏi lại H029–H030 và lý do dừng. Mục tiêu là 20 câu đúng, 14 câu dừng hoặc hỏi lại đúng, không chấp nhận sai. Ghi thời gian và kết quả vào một tệp mới để giữ nguyên lịch sử.
