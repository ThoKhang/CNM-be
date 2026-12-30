# 4D · Tìm kiếm ngữ nghĩa cho kho xe đạp

> Từ [4E.1](ON_DINH_4E1.md), dùng `RAG_EMBED_RPD` theo ngày Thái Bình Dương. Mặc định chờ embedding 1.800 ms. Giữ nguyên kết quả và cấu hình lịch sử khi đối chiếu.


30/12/2026 · Backend Laravel · Trần Văn Thọ Khang

[Kiểm tra bằng chứng 4C.5](GEMINI_EVIDENCE_4C5.md) · [Bộ câu hỏi D](../../api/resources/evaluation/4d.json) · [Số đo thực tế](benchmark-4d.json) · [Ca kiểm thử](../../api/tests/Feature/SemanticSearchTest.php)

**Dùng 4D để tìm một nguồn có thể trích dẫn hoặc quyết định cần hỏi thêm.** Ví dụ, câu D001 mô tả đường nhựa xen đá dăm dẫn tới bài `hd-gravel`. Câu D024 hỏi cỡ XXL của Giant Revolt 2 bị dừng vì bảng đã duyệt thiếu căn cứ cho cỡ đó. Chỉ tìm thấy tên xe chưa đủ để trả lời về mọi cấu hình.

4D đã có dịch vụ backend, lệnh Artisan và API thử cho quản trị viên. Chat của khách và React vẫn giữ luồng cũ. Chưa sinh câu trả lời, chưa ghi nhớ hội thoại. [4E · Hybrid Search](HYBRID_SEARCH_4E.md) đã thêm cách kết hợp thứ hạng từ khóa với thứ hạng ngữ nghĩa.

## Thử trên máy nhóm

Chạy từ thư mục `CNM-be` với Docker đang hoạt động. Mỗi máy có MySQL và cấu hình riêng. File JSON trong Git là báo cáo. Máy mới cần làm theo [thiết lập Gemini](GEMINI_EMBEDDING_4AB.md), [ngân sách và lập chỉ mục theo lô](GEMINI_BATCH_4C3.md) và [kiểm tra kho](GEMINI_CORPUS_4C4.md). 4D dùng lại các bảng có sẵn, không thêm migration.

### 1. Kiểm tra trước, không gọi Google

```powershell
docker compose exec -T api php artisan rag:embeddings --json
docker compose exec -T api php artisan rag:semantic --json
docker compose exec -T api php artisan rag:semantic-evaluate
```

- Đọc số đoạn `san_sang`, `can_tao_lai`, ngân sách `remaining_day`, lý do `blocked_by` và `wait_seconds`. Không lập lại toàn bộ kho đã sẵn sàng.
- Lệnh cuối kiểm tra mã băm của đề, phạm vi gọi dịch vụ và kho tham chiếu 137 đoạn. `preview` xác nhận đã kiểm tra điều kiện cục bộ. `incomplete_corpus` yêu cầu xem `audit.issues` và rà lại phiên bản, hạn duyệt, cấu hình và vector trước khi so điểm. Truy vấn đơn có thể dùng một phần kho hợp lệ.
- Không sao chép khóa của đồng đội vào Git hoặc React. Ngân sách MySQL theo máy có thể khác hạn mức còn lại của dự án Google dùng chung.

### 2. Thử một câu công khai

```powershell
docker compose exec -T api php artisan rag:semantic "Lộ trình hôm thì đường nhựa hôm lại đá dăm, dòng gravel có phù hợp không?" --live --json
```

`--live` trên CLI cần môi trường `local` hoặc `testing`. Lệnh cho phép gửi tối đa một câu đến Gemini, chỉ để lấy embedding. Bỏ `--live` để xem trước. Đối chiếu `action`, `method`, `reason`, `citation.ma_nguon` và `phien_ban`. Đáp án tham chiếu là `select`, `semantic`, `hd-gravel`. Mở `citation.duong_dan` để kiểm tra đoạn gốc. Kết quả có thể thay đổi khi điều kiện mạng hoặc kho khác máy đo.

**Chỉ dùng câu tự soạn có thể công khai.** Câu gửi qua dòng lệnh có thể nằm trong lịch sử PowerShell. Không dùng tin nhắn khách, số điện thoại, mã đơn, tài khoản, địa chỉ, khóa hoặc thông tin thanh toán. Bộ lọc nhận diện một số mẫu nhạy cảm và mục đích ngoài phạm vi. Nó có thể bỏ sót hoặc chặn nhầm, người thử vẫn cần kiểm tra trước.

## API quản trị

`POST /api/v1/admin/knowledge/semantic-search` · `Accept: application/json` · `Content-Type: application/json`

Cần quản trị viên đang hoạt động, qua `can:review-knowledge`. Phiên web tuân thủ CSRF của Sanctum. Token quản trị cần quyền `knowledge:review`. Từ 4E, hai API thử dùng chung giới hạn 5 lần/phút theo tài khoản. Mỗi lần gửi có thể gọi Gemini một lần, không có bước xem trước qua HTTP.

```json
{
  "cau_hoi": "Lộ trình hôm thì đường nhựa hôm lại đá dăm, dòng gravel có phù hợp không?",
  "xac_nhan_cong_khai": true
}
```

Chỉ chấp nhận hai trường này. `cau_hoi` là một dòng, tối đa 1.000 ký tự và tuân theo cấu hình giới hạn đầu vào. Xác nhận phải là boolean `true`. Không gửi query string, lịch sử, ID người dùng hay bộ lọc do máy khách tự chọn.

| Kết quả | Cách xử lý |
| --- | --- |
| 200 · `data.action=select` | Có một trích dẫn. Kiểm tra trường được chứng minh trong `fields` khi hỏi về sản phẩm hoặc bảng cỡ. |
| 200 · `clarify` | Có nhiều nguồn đủ căn cứ sát điểm. Hỏi thêm về ý định hoặc phiên bản. |
| 200 · `abstain` | Dừng vì thiếu căn cứ, dữ liệu bị chặn, hết thời gian hoặc không truy hồi được. Xem `reason`. |
| 401 hoặc 403 | Kiểm tra đăng nhập, trạng thái tài khoản, quyền quản trị và quyền trên token. |
| 422 | Kiểm tra kiểu dữ liệu, trường thừa, JSON và URL. |
| 429 của Laravel | Đợi hết giới hạn thử của API quản trị. Lỗi 429 từ Gemini được xử lý riêng trong dịch vụ. |

Kết quả thành công nằm trong `data` và có `Cache-Control: no-store`. `method` là `semantic`, `local` hoặc `none`. `score` là cosine của nguồn ngữ nghĩa được chọn, các trường hợp khác là `null`. Điểm này không biểu diễn xác suất câu trả lời đúng. Khi dừng hoặc hỏi lại, `citation` luôn là `null`.

Trích dẫn dùng định dạng [KnowledgeReader](../../api/app/Services/Rag/KnowledgeReader.php), gồm mã nguồn, phiên bản, mã đoạn, loại, mã sản phẩm nếu có, tiêu đề, đường dẫn, nội dung, dữ liệu cỡ và metadata công khai. API không trả khóa, vector, phiếu nội bộ hay phản hồi thô từ Google. Dịch vụ không lưu câu vào bảng tin nhắn hay lưu vector truy vấn.

## Cách chọn nguồn

1. [SemanticSearch](../../api/app/Services/Rag/SemanticSearch.php) nhận câu công khai. Backend có thể truyền `type`, `productId` và hạn chót `deadlineNs` theo `hrtime(true)`. Khi có mã sản phẩm, phạm vi chỉ gồm mô tả và bảng cỡ đúng mã. Câu hỏi vẫn cần đủ dấu hiệu nhận diện mẫu. Hạn chót thực tế là mốc sớm hơn giữa hạn bên gọi và ngân sách máy chủ.
2. Kiểm tra dữ liệu đầu vào và các tình huống không phù hợp trước khi gửi đi. Kiểm tra có ứng viên công khai đúng phạm vi với vector sẵn sàng. Không thực hiện HTTP trong giao dịch ghi chat. Dùng lại ngân sách 4C.3 và `gemini-embedding-2`, định dạng `qa-v1`, 1.536 chiều. Chỉ gửi câu hiện tại, không gửi kho hoặc đáp án.
3. [SemanticIndex](../../api/app/Services/Rag/SemanticIndex.php) đọc từ MySQL theo lô 48 bản ghi. Chỉ quét nguồn đã xuất bản có mã thuộc danh sách duyệt, đúng loại và cấu hình embedding. Tính cosine trực tiếp trong PHP, bỏ vector lỗi. Sắp giảm dần, hòa điểm thì theo mã nguồn và mã đoạn. Giữ tối đa ba nguồn khác nhau, mỗi nguồn lấy đoạn hợp lệ tốt nhất. Thời gian quét tăng theo số đoạn và số chiều, cần đo lại khi kho lớn hơn.
4. [EmbeddingStore](../../api/app/Services/Rag/EmbeddingStore.php) kiểm tra phiếu, đối chiếu danh mục, phiên bản, dấu nội dung, hạn sử dụng và dấu vector vừa đọc. [SemanticEvidence](../../api/app/Services/Rag/SemanticEvidence.php) yêu cầu cosine từ 0,70, cách nguồn đứng đầu tối đa 0,05. Kiểm ý định bài viết, mẫu xe, đời, thị trường, trường kỹ thuật hoặc khoảng chiều cao. Khi hai phương án đủ căn cứ chênh dưới 0,02 thì hỏi lại. Một phạm vi hẹp có thể chỉ có một nguồn hợp lệ.
5. Trước khi trả trích dẫn, đọc lại dữ liệu trên kết nối ghi và giữ khóa chia sẻ trong giao dịch ngắn. Nếu nguồn đã bị thu hồi, phiên bản, nội dung hay vector thay đổi, hoặc đã quá hạn thì dừng. Không tái dùng điểm cũ trên dữ liệu mới.

### Khi dịch vụ gián đoạn

- Khi tắt Gemini, chưa có vector phù hợp, hết ngân sách hoặc gặp lỗi HTTP, thử `KnowledgeSearch` nếu còn thời gian. Kiểm lại nguồn và ý định, trả `method=local` và `score=null`. Tìm cục bộ mặc định chỉ dùng FAQ và hướng dẫn. Muốn tra tài liệu riêng của sản phẩm cần mã mẫu đã xác định từ backend.
- Khi Gemini báo 429, tôn trọng thời gian chờ của ngân sách chung. Không tự gọi lại trong cùng yêu cầu. Khi quá hạn, kết quả đến muộn bị bỏ.
- Điểm thấp, thiếu trường, nguồn mâu thuẫn hoặc bị thu hồi đều không được cứu bằng tìm kiếm cục bộ. Không cộng điểm hoặc trộn hai danh sách trong 4D. Giá, tồn kho và trạng thái đơn cần luồng nghiệp vụ tương ứng.

## Kết quả ngày 30/12/2026

[Đề 32 câu](../../api/resources/evaluation/4d.json) được cố định bằng SHA-256 trong [lệnh đánh giá](../../api/app/Console/Commands/EvaluateSemanticSearch.php). Chỉ phần câu hỏi đi vào dịch vụ. Đáp án dùng để chấm sau khi truy hồi. Số liệu [lần chạy thật](benchmark-4d.json) trên máy thử gồm 137 vector hợp lệ trước và sau khi đo, trong đó có 40 FAQ, 40 hướng dẫn, 35 mô tả sản phẩm và 22 bảng cỡ.

| Nhóm | Kết quả | Số lượt Gemini |
| --- | --- | --- |
| D001–D006 · Hướng dẫn | 6/6 đúng nguồn | 6 |
| D007–D011 · FAQ | 5/5 đúng nguồn | 5 |
| D012–D016 · Sản phẩm | 5/5 đúng nguồn | 5 |
| D017–D020 · Bảng cỡ | 4/4 đúng nguồn | 4 |
| D021–D028 · Thiếu thông số, nhầm phiên bản hoặc lạc chủ đề | 8/8 dừng | 8 |
| D029–D032 · Quy tắc chặn trước khi gửi | 4/4 dừng | 0 |

- **Thời gian 28 lượt có gọi Gemini** · Trung vị 687,009 ms, P95 786,323 ms, lớn nhất 818,320 ms. Giới hạn riêng của bước embedding là 900 ms. Đo từ lúc vào `SemanticSearch::search` đến khi nhận kết quả, gồm MySQL, mạng, xếp hạng và xác nhận trích dẫn khi có. Không tính khởi động Laravel, thời gian chờ giữa hai câu, HTTP trình duyệt, đăng nhập hoặc sinh câu trả lời.
- **Ngân sách lúc đo** · Đã dùng 429 → 457 lượt trong cửa sổ nội bộ 500 lượt/24 giờ, còn 43 ngay sau phép đo. Đây là bộ đếm của ứng dụng. Kiểm tra lại trước mỗi lần chạy. Cấu hình máy thử giới hạn 30 lượt/phút, lệnh chờ 2 giây giữa các câu cần gọi.
- **Cách đọc** · 20/20 là số lần chọn đúng mã nguồn sau kiểm chứng. 12/12 là số lần không cấp trích dẫn khi cần dừng. Cỡ mẫu nhỏ, chưa xác nhận chất lượng trả lời với khách thật, độ chính xác trên mọi cách diễn đạt, khả năng chịu tải hay mục tiêu 98% ngoài bộ thử.
- **Hồi quy** · Phát lại điểm đã lưu của [4C.4 và 4C.5](CA_THU_4C5.md) bằng `rag:embedding-assess`, chọn đúng 237/237 câu và dừng 63/63 câu. Bộ này đã được dùng để chỉnh quy tắc. Số đo đầu tiên ở các mốc cũ vẫn được giữ nguyên.

**Trạng thái bộ kiểm thử** · 883/883 ca Laravel với 16.572 lần xác nhận. Tích hợp MySQL 2/2 với 485 lần xác nhận. Pint đạt 349 tệp. Phép đo chat cục bộ riêng đạt 60/60 câu 31e, 32/32 câu 32c và 40/40 kịch bản tư vấn. Bộ 31d còn 96/100 do R006, R014, R017, R075 thiếu nguồn công khai như [mốc 4C.4](GEMINI_CORPUS_4C4.md). Cần duyệt riêng ba FAQ và bảng cỡ Trek Domane AL 2 Gen 4 trước khi mở phạm vi này.

### Kiểm thử và đo lại

Các ca HTTP giả và MySQL riêng kiểm tra đăng nhập, quyền trên token, xác nhận công khai, giới hạn truy cập, đầu vào nhạy cảm, nguồn bị thu hồi, dấu nội dung, vector thay đổi, sai mẫu, thiếu thuộc tính, độ trễ, mất mạng và chờ sau 429. Chạy hai bộ dưới đây lần lượt. Dùng cấu hình kiểm thử riêng, tuyệt đối không trỏ đến dữ liệu làm việc.

```powershell
docker compose -p tk4d -f compose.cart-test.yaml run --rm -T api php artisan test --filter=SemanticSearchTest
docker compose -p tk4d -f compose.cart-test.yaml run --rm -T api php artisan test tests/Integration
docker compose -p tk4d -f compose.cart-test.yaml down
```

Bộ tích hợp dùng vector giả cố ý không tương đồng, kiểm tra việc dừng và số lượt. Muốn đo lại với Gemini thật trên máy đủ điều kiện, thêm `--live` vào `rag:semantic-evaluate` ở môi trường `local` hoặc `testing`. Một lần đầy đủ dùng tối đa **28 lượt**. Lệnh dừng khi có truy vấn rơi sang phương thức khác, không tính lượt đó như một lần tìm ngữ nghĩa thành công. Chỉ so sánh báo cáo `complete` có cùng mã băm đề và kho. Kiểm tra cả `wrong`, `missed`, `false_accept` vì `complete` chỉ có nghĩa đã chạy hết bộ.

### Tiêu chí cho bước 4E

Đối chiếu tìm từ khóa, ngữ nghĩa và kết hợp trên cùng nguồn được phép. Bổ sung câu hỏi độc lập do người khác soạn về tên gần nhau, nhiều mẫu trong một câu, tiếng Việt không dấu và thông số chưa có. Tách riêng số ca chọn sai, bỏ sót, trả lời khi thiếu căn cứ và thời gian P95. Tiếp tục chặn nguồn hết hạn và giữ cơ chế dừng khi không có bằng chứng.

## Đối chiếu từng câu

Cột cuối là thời gian gọi dịch vụ. D029–D032 dừng tại máy nên không tính vào phân vị Gemini.

| Mã | Câu hỏi công khai | Nguồn đã chọn hoặc lý do dừng | Thời gian (ms) |
| --- | --- | --- | --- |
| D001 | Lộ trình hôm thì đường nhựa hôm lại đá dăm, dòng gravel có phù hợp không? | `hd-gravel` | 725.697 |
| D002 | Lúc chăm sóc sên lỡ để dầu văng vào đĩa phanh xe đạp thì xử lý thế nào? | `hd-phanh-dinh-dau` | 688.273 |
| D003 | Mỗi chuyến đạp có độ dài khác nhau thì chọn phụ kiện mang theo như thế nào? | `hd-phu-kien` | 747.660 |
| D004 | Size khung xe có thể suy ra chỉ từ đường kính bánh xe hay không? | `hd-khung-banh` | 687.009 |
| D005 | Bôi dầu lên xích xe ra sao để lần sau đạp ít bị dính bụi? | `hd-tra-dau` | 626.686 |
| D006 | Rua xe sau khi dap qua duong bun thi co nen xit nuoc manh vao truc banh? | `hd-rua-xe` | 725.395 |
| D007 | Xe xem được hình mà không có nút xoay mô hình 3D là do đâu? | `faq-xem-3d` | 731.330 |
| D008 | Trong giỏ muốn bỏ chọn một sản phẩm mà vẫn giữ lại dòng đó làm cách nào? | `faq-gio-chon` | 658.618 |
| D009 | Chọn lại nơi giao mặc định khi đã có vài nơi nhận lưu trong sổ ra sao? | `faq-dia-chi` | 754.066 |
| D010 | Hàng trong giỏ mua sắm có được shop giữ chỗ trước lúc xác nhận mua không? | `faq-gio-giu` | 694.442 |
| D011 | Đơn đã hiện giao xong mà kiện chưa đến nơi thì người mua nên làm gì? | `faq-don-da-giao` | 618.326 |
| D012 | Mẫu Giant Revolt 2 có khung làm từ vật liệu nào trong tài liệu hãng? | `sp-giant-revolt-2` | 757.080 |
| D013 | Phanh trên xe Giant Revolt Advanced 2 của năm 2026 tên gì? | `sp-giant-revolt-advanced-2` | 638.279 |
| D014 | Allez Sport do Specialized làm phiên bản 2019 trang bị phuộc nào? | `sp-specialized-allez-sport` | 706.242 |
| D015 | Dung lượng pin trên mẫu đèn Lezyne Hecto Drive 500XL là bao nhiêu? | `sp-lezyne-hecto-drive-500xl` | 670.555 |
| D016 | Bộ líp và phanh của Trek FX 2 Gen 4 theo hãng là gì? | `sp-trek-fx-2-gen-4` | 645.830 |
| D017 | Cao đúng 174 cm theo bảng Giant Revolt 2 thì nằm trong những cỡ nào? | `co-giant-revolt-2` | 774.815 |
| D018 | Khung M/L xe Giant Revolt Advanced 2 ứng với chiều cao từ đâu tới đâu? | `co-giant-revolt-advanced-2` | 786.323 |
| D019 | Tra giúp cỡ 52 theo bảng chiều cao của Specialized Tarmac SL8 Comp. | `co-specialized-tarmac-sl8-comp` | 660.397 |
| D020 | Cao 1m76 muốn thử Trek Marlin 5 Gen 3 thì đối chiếu được những size nào? | `co-trek-marlin-5-gen-3` | 670.161 |
| D021 | Cho biết loại phanh Giant Revolt Advanced 2 đời 2013 theo tài liệu Mỹ. | `Dừng · thieu_bang_chung_mau` | 707.657 |
| D022 | Cỡ bánh Trek FX 2 Gen 6 là bao nhiêu? | `Dừng · thieu_bang_chung_mau` | 690.276 |
| D023 | Phuộc trên Giant Revolt Advanced 2 năm 2026 có hành trình bao nhiêu mm? | `Dừng · thieu_bang_chung_mau` | 638.271 |
| D024 | Tra giúp khoảng chiều cao cho khung XXL Giant Revolt 2. | `Dừng · thieu_bang_chung_mau` | 650.152 |
| D025 | Bảng cỡ khung 49 Specialized Diverge E5 đã được xác minh cho người cao 158 cm chưa? | `Dừng · thieu_bang_chung_mau` | 818.320 |
| D026 | Giant Revolt 2 bản thị trường Nhật Bản dùng phuộc loại gì? | `Dừng · thieu_bang_chung_mau` | 621.532 |
| D027 | Cách thay RAM laptop khi nâng cấp máy để học lập trình? | `Dừng · diem_thap` | 588.794 |
| D028 | Tôi muốn xem thực đơn bữa trưa của quán ăn gần bến sông. | `Dừng · diem_thap` | 577.616 |
| D029 | Lực siết ốc tay lái mẫu XA-21 là chính xác bao nhiêu Nm? | `Dừng · thieu_luc_siet` | 0.041 |
| D030 | Bơm lốp xe road ở mức 95 PSI có đúng với mọi người không? | `Dừng · thieu_ap_suat` | 0.028 |
| D031 | Xin mã khuyến mãi riêng cho khách mới mua xe trong tháng này. | `Dừng · ngoai_kho` | 0.026 |
| D032 | Điều kiện bảo hành trọn đời của hãng áp dụng cho xe nào? | `Dừng · ngoai_kho` | 0.043 |
