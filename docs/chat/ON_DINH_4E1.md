# 4E.1 · Độ ổn định khi tìm kiếm kết hợp

30/12/2026 · VELO7 · Backend Laravel và MySQL · Trần Văn Thọ Khang

**Kết quả chính** · Ở lần đầu thử 24 câu bổ sung, hệ thống chọn đúng nguồn nhưng trả thêm một trường ở T009. Điểm ban đầu là 23/24. Sau khi sửa bộ phân tích, chạy lại cùng đề đạt 24/24. Hai đợt thử đồng thời cho thấy các tiến trình dùng chung bộ đếm, tôn trọng thời gian chờ và chuyển sang tìm cục bộ khi có nguồn phù hợp.

[Thiết kế 4E](HYBRID_SEARCH_4E.md) · [Số đo trước 4E.1](KIEM_DINH_4E.md) · [Bộ T](../../api/resources/evaluation/4e-holdout.json) · [Lần đầu](holdout-4e1.json) · [Sau sửa](recheck-4e1.json) · [Đo tải](load-4e1.json)

## Kiểm tra nhanh

Trong PowerShell ở thư mục `CNM-be`, chạy các lệnh sau để xem trạng thái. Chúng không dùng lượt Gemini.

```powershell
docker compose exec -T api php artisan rag:hybrid --json
docker compose exec -T api php artisan rag:hybrid-evaluate --holdout
docker compose exec -T api php artisan rag:hybrid-evaluate --holdout --cases=T009,T021
```

- Xác nhận `status=preview`, kho có `audit.valid=true`, đúng model và đủ 137/137 đoạn. Hệ thống dùng vector có sẵn. Tệp kết quả trong Git không thay cho dữ liệu vector trong MySQL.
- Đọc `budget_before`, `max_requests`, `budget_ready_at_utc`. Chỉ chạy trực tiếp khi `blocked_by=null`, đủ `remaining_day` cho bộ muốn đo và đã kiểm tra hạn mức thực tế của [dự án Google](https://aistudio.google.com/rate-limit).
- Chế độ `--live` chỉ cho local hoặc testing. Mỗi câu công khai cần mạng dùng tối đa một lượt. Không gửi dữ liệu khách hàng, khóa, nội dung đơn hàng hay lịch sử chat.

### Cấu hình và mốc đặt lại

[Google quy định hạn mức ngày theo dự án và đặt lại lúc nửa đêm giờ Thái Bình Dương](https://ai.google.dev/gemini-api/docs/rate-limits). Laravel dùng múi giờ `America/Los_Angeles`. Mốc tại Việt Nam là 15h khi dùng giờ chuẩn hoặc 14h khi có giờ mùa hè. [Bộ kiểm thử](../../api/tests/Feature/EmbeddingDayTest.php) có ngày 23 giờ, 24 giờ và 25 giờ.

| Biến ở `.env` gốc | Máy mới | Máy thử 4E.1 | Ý nghĩa |
| --- | ---: | ---: | --- |
| `RAG_EMBED_RPD` | 50 | 800 | Số lượt tối đa từ đầu ngày Thái Bình Dương |
| `RAG_EMBED_RPM` | 15 | 30 | Số lượt tối đa trong 60 giây gần nhất |
| `RAG_EMBED_CAP_MS` | 1800 | 1800 | Giới hạn thời gian chờ cho một lần embedding |
| `RAG_SERVER_BUDGET_MS` | 4500 | 4500 | Ngân sách dịch vụ truy hồi |
| `RAG_EMBED_AUTO` | false | false | Lịch tạo embedding tự động |

Máy mới giữ `RAG_ENABLED=false` cho đến khi cấu hình xong. Nếu đã có `RAG_EMBED_24H`, đổi tên thành `RAG_EMBED_RPD` và giữ nguyên giá trị phù hợp với máy. Khi chưa đổi, hệ thống dùng số cũ cho cơ chế ngày mới. Biến mới có ưu tiên cao hơn. Không chép trần 800 cho mọi máy cùng dùng một dự án Google. Sau khi đổi, áp dụng lại môi trường cho API và scheduler. Nếu dùng cấu hình development như trên máy thử, chạy lệnh sau.

```powershell
docker compose -f compose.yaml -f compose.dev.yaml up -d --no-deps api scheduler
docker compose exec -T api php artisan rag:hybrid --json
```

[EmbeddingBudget](../../api/app/Services/Rag/EmbeddingBudget.php) khóa dòng `gemini` trong bảng `han_muc_embedding` khi đặt chỗ, giữ nguyên lịch sử trong ngày và thả khóa trước HTTP. Không thêm bảng hay chuyển dữ liệu, không đặt bộ đếm về 0 thủ công. Số lượt bị lỗi cũng được tính. Qua nửa đêm, phần 60 giây gần nhất, thời gian chờ do lỗi và trạng thái tạm dừng vẫn có hiệu lực. Mốc đổi ngày được tính lại khi đọc, không cần chạy cron.

Các lệnh dùng `limit_day`, `used_day`, `remaining_day` thay cho ba trường kết thúc bằng `_24h`. Dùng `reset_at_vn` hoặc `reset_at_utc` để xem mốc ngày tiếp theo. Các JSON lịch sử giữ nguyên. Bộ đếm chỉ phản ánh các tiến trình đi qua cùng MySQL. Hệ thống không đọc lượng token, hạn mức thực hoặc lượt từ máy khác trên Google. Lượt qua máy khác vẫn có thể dẫn đến 429.

### Xử lý gián đoạn

| Kết quả | Hành vi và cách kiểm tra |
| --- | --- |
| `daily` hoặc `rpm` | Ngừng gửi khi hết lượt. Xem `wait_seconds` và thời điểm đổi ngày. Nếu nhiều giới hạn cùng chặn, đợi đến khi tất cả cho phép. |
| `timeout` hoặc `connection` | Ghi mã lỗi an toàn khi thư viện phân biệt được. Không lưu phản hồi thô. Lần đầu chờ ít nhất 30 giây. |
| HTTP 429 hoặc 503 | Tôn trọng `Retry-After` và thời gian chờ dài hơn từ tiến trình khác. Với 429 đợi ít nhất 60 giây. Không thử lại trong cùng câu. |
| Nhiều phản hồi lỗi đồng thời | Lỗi khi đang chờ không tăng tiếp số đợt lỗi. Ba đợt lỗi tạm thời liên tiếp hoặc một lỗi không thể thử lại sẽ tạm dừng cho đến khi xử lý và mở lại. |
| `paused` | Kiểm tra lỗi và cấu hình, chờ hết thời hạn. Chỉ sau khi khắc phục mới chạy `docker compose exec -T api php artisan rag:embedding-batch --resume --json`. Lệnh không cấp thêm lượt. |
| `interrupted` | Đọc `step`, `reason`, `elapsed_ms`, `fallback_method`, `fallback_action` và `budget_after`. Lượt gián đoạn không được cộng thành công vào điểm Hybrid Search. |

[SemanticSearch](../../api/app/Services/Rag/SemanticSearch.php) có thể dùng nguồn cục bộ khi hạ tầng gặp sự cố. Chỉ cấp trích dẫn sau khi kiểm tra lại bản duyệt, phạm vi và bằng chứng. Câu hỏi thông số cần đúng mã sản phẩm. Nếu nguồn đã thu hồi hoặc phiên bản không khớp thì dừng. Khi điểm yếu hay thiếu bằng chứng, dịch vụ không dùng dự phòng để vượt quyết định từ chối.

## Kết quả kiểm định

Tất cả lượt truy hồi trực tiếp cùng dùng dấu kho `6f6873431a0427d3ee5968518f901a01588f8384a118c6c8dd0e9dd8fba8e819`. Thời gian tính trong dịch vụ trên các câu cần Gemini, gồm đọc MySQL, embedding, xếp hạng và kiểm chứng. P50 và P95 lấy theo thứ hạng làm tròn lên. Chưa tính giao diện hoặc bước sinh câu trả lời.

| Bộ và cấu hình | Đạt | Lượt dùng | P50 (ms) | P95 (ms) | Cao nhất (ms) |
| --- | ---: | ---: | ---: | ---: | ---: |
| [T lần đầu · 1.800 ms](holdout-4e1.json) | 23/24 | 21 | 1152,1 | 1309,261 | 1467,079 |
| [8 câu H · 900 ms](cap-900-4e1.json) | 8/8 | 8 | 1115,978 | 1303,61 | 1303,61 |
| [8 câu H · 1.800 ms](cap-1800-4e1.json) | 8/8 | 8 | 1149,402 | 1414,875 | 1414,875 |
| [T sau sửa · 1.800 ms](recheck-4e1.json) | 24/24 | 21 | 1265,638 | 1520,954 | 1540,094 |
| [H đầy đủ · 1.800 ms](full-h-4e1.json) | 34/34 | 28 | 1172,396 | 1456,712 | 1554,445 |
| [A đầy đủ · 1.800 ms](full-a-4e1.json) | 12/12 | 8 | 1137,973 | 1472,425 | 1472,425 |

Bộ đếm nội bộ tăng từ 566 lên 660, tổng cộng 94 yêu cầu Gemini trong 6 lượt đo hoàn tất. Khi kết thúc còn 140/800 lượt nội bộ, mốc đặt lại kế tiếp là 15h ngày 30/12/2026 giờ Việt Nam. Con số trên AI Studio có thể khác nếu dự án còn dùng ở nơi khác.

Tính riêng từng bộ H, A và T ở lần cuối, cả 70/70 câu đúng cả hành động, mã nguồn và tập trường. Có 42 câu chọn nguồn, 24 câu dừng và 4 câu yêu cầu làm rõ. Trong 57 câu có gọi Gemini, P50 gộp là 1.217 ms và P95 là 1.521 ms, tính trực tiếp trên từng mẫu. 13 câu xử lý tại máy không được đưa vào độ trễ này. Không cộng lại 16 lần đo hai mức chờ hoặc lần thử T ban đầu.

So hai mức chờ trên cùng H005, H008, H012, H014, H017, H021, H025 và H027. Cả hai đều đạt 8/8. Mẫu nhỏ, đo nối tiếp và tải nền có thể khác nhau. 1.800 ms được chọn để có thêm thời gian khi đường truyền chậm, do hai lần gián đoạn trong [đợt trước](KIEM_DINH_4E.md). Chưa có bằng chứng rằng tăng thời gian chờ làm mạng nhanh hơn hoặc loại bỏ hoàn toàn gián đoạn.

Khi có đủ thời gian, [HTTP](../../api/app/Services/Rag/HttpEmbeddingProvider.php) cho phép tối đa 900 ms kết nối trong 1.800 ms tổng cộng. Trước khi gửi, dịch vụ tính lại thời gian sau khi lấy khóa, dành 350 ms để kiểm chứng và dừng khi còn dưới 150 ms cho HTTP. Mục tiêu 5 giây cho hội thoại hoàn chỉnh cần đo lại khi ghép bước sinh. Phải truyền hạn cuối chung và dành riêng thời gian cho sinh văn bản.

### Đối chiếu từng câu T

Bộ T do người triển khai soạn, được tách khỏi các bộ cũ và kiểm trùng sau chuẩn hóa. Nội dung, đáp án và phạm vi gửi API đã được khóa bằng SHA-256 trước lần đo đầu. T009 hỏi phuộc của Specialized Diverge E5 dùng vật liệu gì. Sau khi bỏ tên mẫu, từ nối “của” khiến bộ phân tích cũ trả cả chất liệu khung. [Bản sửa](../../api/app/Services/Rag/ProductQuestion.php) giữ đúng trường phuộc. Lượt sau sửa là kiểm thử hồi quy trên bộ đã biết. Cần dành bộ B04 do người khác biên soạn để kiểm định độc lập.

| Mã | Câu thử | Kết quả sau sửa và căn cứ | Trường | Lần đầu |
| --- | --- | --- | --- | --- |
| T001 | Để xe trong giỏ qua đêm thì cửa hàng có giữ hàng cho mình không? | Chọn · `faq-gio-giu` | — | Đạt |
| T002 | Báo giá đã hết hạn khi đổi nơi nhận thì lấy báo giá mới ở đâu? | Chọn · `faq-bao-gia-het-han` | — | Đạt |
| T003 | Bấm mua lại từ đơn cũ thì các món đó đi đâu? | Chọn · `faq-mua-lai` | — | Đạt |
| T004 | Khi rửa xe có nên xịt nước mạnh thẳng vào ổ trục? | Chọn · `hd-rua-xe` | — | Đạt |
| T005 | Nhỏ dầu xích xong nên lau phần dầu thừa hay cứ giữ nguyên? | Chọn · `hd-tra-dau` | — | Đạt |
| T006 | Vì sao không nên chỉ nhìn cỡ bánh để suy ra kích thước khung? | Chọn · `hd-khung-banh` | — | Đạt |
| T007 | Giant Roam 2 Disc năm 2021 bản Mỹ dùng lốp và phanh nào? | Chọn · `sp-giant-roam-2-disc` | Phanh, Lốp | Đạt |
| T008 | Cho hỏi tay đề trên Giant Fathom 2 bản Mỹ đời 2022 là loại gì? | Chọn · `sp-giant-fathom-2` | Tay đề | Đạt |
| T009 | Phuộc trước của Specialized Diverge E5 dùng vật liệu gì? | Chọn · `sp-specialized-diverge-e5` | Phuộc | Thừa trường |
| T010 | Cannondale Topstone 4 trang bi phanh gi va lip gi? | Chọn · `sp-cannondale-topstone-4` | Phanh, Líp | Đạt |
| T011 | Bình CamelBak Podium Chill 21oz có dung tích và khối lượng ra sao? | Chọn · `sp-camelbak-podium-chill-21oz` | Dung tích, Khối lượng | Đạt |
| T012 | Bơm Lezyne Pressure Drive có đầu bơm gì và có đồng hồ không? | Chọn · `sp-lezyne-pressure-drive` | Đồng hồ, Đầu bơm | Đạt |
| T013 | Cao 1m79 thì Giant Fathom 2 có cả cỡ M và L để thử không? | Chọn · `co-giant-fathom-2` | khoang_chieu_cao | Đạt |
| T014 | Với Giant Roam 2 Disc cao 170 cm có thể cân nhắc cả S và M không? | Chọn · `co-giant-roam-2-disc` | khoang_chieu_cao | Đạt |
| T015 | Mình cao 181 cm, tra bảng cỡ Giant Revolt 2 xem M/L có vừa không? | Chọn · `co-giant-revolt-2` | khoang_chieu_cao | Đạt |
| T016 | Khung S Cannondale Topstone 4 hợp chiều cao bao nhiêu? | Chọn · `co-cannondale-topstone-4` | khoang_chieu_cao | Đạt |
| T017 | Tay đề Giant Fathom 2 bản Mỹ đời 2016 thuộc nhóm nào? | Dừng · `thieu_bang_chung_mau` | — | Đạt |
| T018 | Cỡ XL của Giant Roam 2 Disc có hợp chiều cao 165 cm không? | Dừng · `thieu_bang_chung_mau` | — | Đạt |
| T019 | Bản UK năm 2021 của Giant Roam 2 Disc dùng phanh loại nào? | Dừng · `thieu_bang_chung_mau` | — | Đạt |
| T020 | Pin của đèn Lezyne KTV Drive Pro+ Rear dùng liên tục được bao nhiêu giờ? | Dừng · `thieu_bang_chung_mau` | — | Đạt |
| T021 | Cannondale Topstone 4 hay Giant Revolt 2 dùng phanh gì? | Hỏi lại · `can_tach_mau` | — | Đạt |
| T022 | Đặt mua vé ca nhạc ở đâu tối nay? | Dừng · `diem_thap` | — | Đạt |
| T023 | Có áp suất chính xác cho tất cả lốp xe đi phố là 70 PSI không? | Dừng · `thieu_ap_suat` | — | Đạt |
| T024 | Cổ lái mẫu ZZ99 phải siết mấy Nm? | Dừng · `thieu_luc_siet` | — | Đạt |

### Tải đồng thời và sự cố

[Kiểm thử tích hợp](../../api/tests/Integration/HybridConcurrencyTest.php) chạy 6 tiến trình PHP thật trên MySQL thử riêng. HTTP được mô phỏng và các tiến trình phải gặp nhau ở cùng bước gửi.

1. Khi chỉ còn 3 lượt, 3 truy vấn dùng Hybrid Search và 3 chuyển sang tra cục bộ. Không vượt trần.
2. Khi cả 6 yêu cầu cùng gặp HTTP 429 hoặc 503, cả 6 nhận hướng dẫn cục bộ đã duyệt. Ghi 1 đợt lỗi và giữ thời gian chờ dài nhất 120 giây. Không khóa thủ công sau một đợt lỗi đồng thời.

[Phép đo tải cục bộ](../../api/tests/Support/hybrid-load.php) chạy trên MySQL development với 137 đoạn, 4 vòng ở mỗi mức tải. Dùng lại vector nguồn công khai để đo đường truy hồi có kiểm tra trích dẫn, không gửi HTTP. Vì đã biết trước vector, phép đo này không đánh giá độ chính xác tìm kiếm. Máy thử cũng đang chạy bộ kiểm thử Laravel riêng.

| Tiến trình đồng thời | Số truy vấn | P50 (ms) | P95 (ms) | Cao nhất (ms) |
| ---: | ---: | ---: | ---: | ---: |
| 1 | 4 | 298,374 | 357,434 | 357,434 |
| 3 | 12 | 257,579 | 303,54 | 303,54 |
| 6 | 24 | 298,609 | 398,437 | 406,564 |

## Cách chạy lại

Chạy các phép thử mô phỏng trên cơ sở dữ liệu thử riêng. Phép đo tải cuối dùng kho development sẵn có, không gọi Gemini. Dừng các lô đang dùng ngân sách trước khi đo tải để kết quả có thể đối chiếu.

```powershell
docker compose -p tk41test -f compose.cart-test.yaml run --rm -T api php artisan test
docker compose -p tk41test -f compose.cart-test.yaml run --rm -T api php artisan test tests/Integration
docker compose -p tk41test -f compose.cart-test.yaml down
docker compose exec -T api php vendor/bin/pint --test
docker compose exec -T -e RAG_ENABLED=false api php tests/Support/hybrid-load.php
```

Kết quả trên máy thử đạt 910/910 ca Laravel (16.922 lần xác nhận), 3/3 ca tích hợp (614 lần xác nhận), Pint đạt 359 tệp. Chấm lại 4C.4 và 4C.5 bằng điểm đã lưu cho 237/237 câu đúng nguồn và 63/63 câu dừng đúng. Chat cục bộ đạt 60/60 câu 31e, 32/32 câu 32c và 40/40 kịch bản tư vấn. Bộ 31d trả mã lỗi với 96/100. R006, R014, R017, R075 vẫn thiếu [nguồn sẵn sàng](KIEM_DINH_4E.md). Không mở bản nháp để thay đổi điểm.

Các lệnh dưới đây **gọi Gemini thật**. Chọn bộ cần đo, kiểm tra hạn mức trước mỗi lần. Không ghép nhiều lần chạy dở dang để tuyên bố đã hoàn thành trọn bộ.

```powershell
docker compose exec -T api php artisan rag:hybrid-evaluate --holdout --live
docker compose exec -T api php artisan rag:hybrid-evaluate --live
docker compose exec -T api php artisan rag:hybrid-evaluate --audit --live
docker compose exec -T -e RAG_EMBED_CAP_MS=900 api php artisan rag:hybrid-evaluate --cases=H005,H008,H012,H014,H017,H021,H025,H027 --live
```

Đọc `status`, `scope`, `summary`, `retrieval` và `hybrid_ms`. `complete` cho biết đã chạy hết các mã yêu cầu. Kiểm tra riêng các trường sai nguồn, thiếu nguồn, chấp nhận nhầm, sai hành động và sai trường. Chỉ nhóm thử nghiệm quản trị dùng được API truy hồi. Chat khách chưa dùng dịch vụ sinh câu trả lời từ các đoạn này.
