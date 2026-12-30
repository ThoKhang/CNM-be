# 4E · Tìm kiếm kết hợp cho cửa hàng xe đạp

> Từ [4E.1](ON_DINH_4E1.md), dùng `RAG_EMBED_RPD` theo ngày Thái Bình Dương. Mặc định chờ embedding 1.800 ms. Giữ nguyên kết quả và cấu hình lịch sử khi đối chiếu.


30/12/2026 · Trần Văn Thọ Khang · Laravel và MySQL

[Chạy 4D](SEMANTIC_SEARCH_4D.md) · [Bộ 34 câu H](../../api/resources/evaluation/4e.json) · [Số liệu gốc](benchmark-4e.json) · [Kiểm thử xếp hạng](../../api/tests/Unit/HybridRankingTest.php) · [Kiểm thử dịch vụ và API](../../api/tests/Feature/SemanticSearchTest.php)

4E tìm một đoạn công khai có đủ căn cứ cho câu hỏi. Khi không xác định được nguồn phù hợp, dịch vụ có thể đề nghị làm rõ hoặc dừng. Người thử nhận được trích dẫn và các trường có bằng chứng. Việc viết câu trả lời tự nhiên, tích hợp cửa sổ chat và xử lý hội thoại nhiều lượt thuộc các bước tiếp theo.

**[Kiểm định bổ sung 30/12/2026](KIEM_DINH_4E.md)** · Đã sửa kiểm tra phiên bản, cỡ và phạm vi câu hỏi. Bộ A đạt [12/12](audit-4e.json). Bộ H [đạt 34/34 khi đo trực tiếp](verified-4e.json) sau khi tách vật liệu khung và phuộc. Xem [tiêu chí chấm](../../api/resources/evaluation/4e-criteria.json) và [lần gián đoạn](interrupted-4e.json). Các bảng H bên dưới giữ nguyên số liệu các lượt gọi trước.

## Chạy thử

Mở PowerShell trong `CNM-be`. Dùng Docker đang chạy và MySQL riêng của máy. Máy mới theo [thiết lập embedding](GEMINI_EMBEDDING_4AB.md), [ngân sách chung](GEMINI_BATCH_4C3.md) và [kiểm tra kho](GEMINI_CORPUS_4C4.md). 4E dùng lại bảng của các mốc trước. File điểm trong Git không chứa vector và không thể thay cho chỉ mục MySQL.

### Kiểm tra cục bộ

Ba lệnh dưới đây không gọi API ngoài.

```powershell
docker compose exec -T api php artisan rag:embeddings --json
docker compose exec -T api php artisan rag:hybrid --json
docker compose exec -T api php artisan rag:hybrid-evaluate
```

Đọc `san_sang`, `can_tao_lai`, `remaining_day`, `blocked_by` và `wait_seconds`. Lệnh cuối xác nhận đề đã khóa và kiểm tra 137 đoạn tham chiếu. Nếu báo `incomplete_corpus`, kiểm tra `audit.issues`, phiên bản nguồn, hạn duyệt, model và vector lỗi. Chỉ lập lại các đoạn cần thiết. Không mở bản nháp để tăng điểm.

### Thử một câu với Gemini

Chỉ dùng câu thử công khai, vì lệnh có thể được ghi trong lịch sử PowerShell và nội dung được gửi đến dịch vụ embedding. Không dán tin nhắn thật, tên, số điện thoại, mã đơn hàng, thông tin thanh toán hoặc khóa. Bộ lọc mẫu nhạy cảm chỉ là biện pháp bổ sung.

```powershell
docker compose exec -T api php artisan rag:hybrid "Trek FX 2 Gen 4 trang bi phanh va lip gi?" --live --json
```

- CLI chỉ cho phép `--live` ở `local` hoặc `testing`. Tối đa một lần gọi Gemini cho mỗi câu. Bỏ `--live` để chỉ kiểm tra trước.
- Đối chiếu `action`, `method`, `reason`, `fields`, `citation.ma_nguon` và `citation.phien_ban`. Xem nội dung gốc qua `citation.duong_dan`. Nếu một câu hỏi hai thông số, phải kiểm tra cả hai trường có trong đoạn trích.
- Khi mất mạng, không có vector trong phạm vi hoặc Gemini hết lượt, dịch vụ có thể thử tìm cục bộ với `method=local`. Khi đó `score=null` và không có `ranking`. Danh sách cục bộ mặc định gồm FAQ và hướng dẫn. Mô tả hoặc bảng cỡ cần mã mẫu hợp lệ do backend chọn.
- Muốn chạy lại cả bộ trên máy có đủ hạn mức, thêm `--live` vào `rag:hybrid-evaluate`. Chi phí tối đa 28 lượt embedding. Nên đọc kết quả đã lưu trước. Hạn mức nội bộ theo MySQL tách biệt với hạn mức của dự án Google dùng chung.

## API quản trị

`POST /api/v1/admin/knowledge/hybrid-search` dùng JSON. Cần tài khoản quản trị đang hoạt động và quyền `review-knowledge`. Phiên web tuân thủ CSRF của Sanctum. Token quản trị phải có `knowledge:review`. Hai đường dẫn thử 4D và 4E dùng chung giới hạn 5 lần/phút theo tài khoản, kể cả một số lần gửi sai dữ liệu hoặc thiếu quyền. Mỗi yêu cầu hợp lệ có thể gọi Gemini ngay.

```json
{
  "cau_hoi": "Trek FX 2 Gen 4 trang bi phanh va lip gi?",
  "xac_nhan_cong_khai": true
}
```

Chỉ nhận đúng hai trường, một câu thuần văn bản tối đa 1.000 ký tự và xác nhận boolean `true`. Không nhận tham số trên URL, ID sản phẩm, danh sách nguồn, vector hay lịch sử. Phản hồi 200 có `Cache-Control: no-store`. Đọc đối tượng `data` trước khi dùng trích dẫn.

| Trường | Cách hiểu |
| --- | --- |
| `action` | `select` có nguồn, `clarify` cần hỏi rõ, `abstain` dừng. Hai trường hợp sau có `citation=null`. |
| `method` | `hybrid` đã gộp thứ hạng, `local` đã đi qua dự phòng cục bộ, `none` dừng ở một bước kiểm tra. |
| `reason` | Mã quyết định, chẳng hạn `can_tach_mau`, `dung_mau_va_bang_chung`, `diem_thap` hoặc `nguon_da_thay_doi`. |
| `score` | Cosine của đoạn được chọn khi gộp thành công. Không quy đổi thành phần trăm tin cậy. |
| `ranking` | Chỉ kèm theo khi chọn được nguồn bằng 4E. Gồm hạng `keyword`, `semantic`, `hybrid` và điểm `rrf`. Hạng thành phần có thể là `null` khi đoạn vắng mặt ở danh sách đó. |
| `fields` và `citation` | Trường có căn cứ, mã nguồn, phiên bản, mã đoạn, loại, mã mẫu, đường dẫn, nội dung và dữ liệu công khai như [4D](SEMANTIC_SEARCH_4D.md#api-quản-trị). |

401 cần đăng nhập, 403 cần kiểm tra quyền, 422 cần kiểm tra JSON và URL. Phản hồi 429 từ Laravel yêu cầu đợi hết giới hạn thử. Khi Gemini trả 429, ngân sách chung tự ghi thời gian chờ và dịch vụ xét dự phòng. Không gọi lại ngay. API không xuất điểm của nguồn khác, khóa, vector, phiếu nội bộ hoặc phản hồi Google.

## Cách hoạt động

1. [SemanticSearch](../../api/app/Services/Rag/SemanticSearch.php) dùng chung kiểm tra dữ liệu công khai, thời gian, cấu hình và ngân sách với 4D. Hàm `hybrid()` nhận thêm phạm vi loại nguồn và mã mẫu từ backend nếu có. Câu nhận diện được hai mẫu sẽ yêu cầu làm rõ. Kiểm tra tên theo quy tắc có thể bỏ sót tên lạ hoặc chặn nhầm cách viết tắt.
2. [SemanticIndex](../../api/app/Services/Rag/SemanticIndex.php) đọc cùng tập đoạn cho hai cách tìm, theo lô 48 bản ghi. Nguồn phải công khai, đang dùng, còn hạn, thuộc danh sách duyệt, đúng phạm vi và có vector sẵn sàng cho `gemini-embedding-2`, `qa-v1`, 1.536 chiều. Đoạn chưa có vector phù hợp cần lập chỉ mục trước khi tham gia hai bảng xếp hạng trong 4E.
3. Nhánh từ khóa chuẩn hóa tiếng Việt, loại từ đệm, bỏ từ lặp và dùng MySQL `MATCH ... AGAINST` trên `van_ban_tim`. Cộng số từ trùng nguyên vẹn trong chỉ mục và tiêu đề để giữ các mã ngắn như FX. Đoạn không trùng từ nguyên vẹn bị loại khỏi nhánh này. Từ lần hiệu chỉnh, cộng thêm điểm cho cụm từ liền nhau trong tiêu đề và chuẩn hóa câu dễ nhầm về thay đổi giá trong giỏ như mô tả bên dưới. Nhánh ngữ nghĩa tính cosine trong PHP bằng vector của cùng câu hỏi. Chỉ gọi embedding một lần.
4. [HybridRanking](../../api/app/Services/Rag/HybridRanking.php) lấy tối đa 12 nguồn mỗi bên, mỗi nguồn một đoạn tốt nhất trên từng nhánh. [EmbeddingStore](../../api/app/Services/Rag/EmbeddingStore.php) đọc lại theo lô, kiểm phiếu, danh mục, phiên bản, dấu văn bản, vector và hạn. Loại đoạn sai rồi lấy bù trước khi tính hạng. Bộ nhớ tạm chỉ tồn tại trong một lượt.
5. Với mỗi đoạn, cộng `1 / (60 + hạng)` cho từng danh sách có đoạn đó. Hạng bắt đầu từ 1. Ví dụ, hạng 1 từ khóa và hạng 4 ngữ nghĩa đóng góp tổng `1/61 + 1/64 ≈ 0,03201844`. Không cộng phiếu cho hai đoạn khác nhau dù cùng bài. Khi hòa, mã đoạn nhỏ hơn đứng trước. Giữ tối đa 8 nguồn khác nhau.
6. [SemanticEvidence](../../api/app/Services/Rag/SemanticEvidence.php) giữ mốc cosine cao nhất trước khi cắt danh sách RRF. Cần cosine từ 0,70 và cách mốc nhiều nhất 0,05. Xét đúng ý định, tên mẫu, năm, thị trường, thuộc tính và cỡ theo [ModelEvidence](../../api/app/Services/Rag/ModelEvidence.php). Nếu nguồn đủ căn cứ đứng đầu theo RRF bị nguồn đủ căn cứ khác vượt về cosine hoặc cách dưới 0,02 thì hỏi lại. Có thể chọn nguồn đứng sau nếu các nguồn trước không chứng minh được điều đang hỏi.
7. Trước khi trả kết quả, đọc lại nguồn, đoạn, phiếu, danh mục và vector dưới khóa chia sẻ ngắn. Nếu bị thu hồi, sai dấu hoặc vượt hạn thì dừng. Không dùng tìm kiếm dự phòng để vượt qua một quyết định thiếu căn cứ. Khi hỏi giá, tồn kho hoặc tình trạng giao dịch, cần tra dữ liệu nghiệp vụ hiện tại.

### Cách đọc phép đo

[Bộ H](../../api/resources/evaluation/4e.json) gồm 20 câu có đáp án, 8 câu thiếu căn cứ cần đánh giá sau truy hồi và 6 câu phải dừng trước khi gọi dịch vụ. Có tiếng Việt không dấu, tên mẫu gần nhau, cỡ giao nhau, năm và thị trường sai. Câu được khóa bằng SHA-256 trong [lệnh 4E](../../api/app/Console/Commands/EvaluateHybridSearch.php). Đáp án chỉ dùng khi chấm. Bộ H do người triển khai soạn, đã thử luồng bằng vector mô phỏng. Cần bộ độc lập do người khác chuẩn bị trước khi đánh giá với khách.

[Trình đánh giá](../../api/app/Console/Commands/EvaluateSearch.php) so ba danh sách trên cùng truy vấn và cùng kho đã kiểm. Hit@k đếm số câu có mã nguồn đúng trong k hạng đầu. MRR@8 tính trung bình nghịch đảo thứ hạng, ngoài 8 tính 0. Đây là thứ hạng trước khi kiểm chứng. Cột ngữ nghĩa dùng cùng điểm cosine, phá hòa theo mã đoạn của 4E. Cột từ khóa là nhánh FULLTEXT của 4E. Không lấy trực tiếp kết quả của chat cục bộ hay bộ D để so hơn kém.

Kết quả cuối đo riêng mã đã chọn và việc dừng. `complete` có nghĩa chạy đủ bộ, vẫn cần xem `wrong`, `missed` và `false_accept`. Thời gian đo từ khi vào dịch vụ đến khi nhận quyết định, tính cả HTTP tới Gemini, truy vấn MySQL, xếp hạng và xác nhận nguồn. Loại trừ 6 câu dừng trước mạng, khởi động app, khoảng nghỉ giữa các câu, trình duyệt và sinh câu trả lời.

## Kết quả và cách đối chiếu

### Lần chạy đầy đủ trước khi hiệu chỉnh

Kho có 137 đoạn hợp lệ gồm 40 FAQ, 40 hướng dẫn, 35 mô tả sản phẩm và 22 bảng cỡ. [Dữ liệu lần đầu](benchmark-4e.json) lưu hạng của từng nguồn theo ba cách truy hồi và quyết định thực tế.

| Phương pháp | Hit@1 | Hit@3 | Hit@8 | MRR@8 |
| --- | --- | --- | --- | --- |
| Từ khóa | 17/20 | 20/20 | 20/20 | 0,925 |
| Ngữ nghĩa | 19/20 | 20/20 | 20/20 | 0,975 |
| Kết hợp | 18/20 | 20/20 | 20/20 | 0,950 |

Sau kiểm chứng, dịch vụ chọn đúng 19/20, bỏ sót H008 và không chọn nhầm nguồn nào. Trong 14 câu cần dừng có 8 câu dừng sau truy hồi, 2 câu yêu cầu tách mẫu và 4 câu bị chặn trước mạng. Không cấp nhầm trích dẫn cho cả 14 câu. H004 cho thấy ý nghĩa của kiểm chứng sau khi xếp hạng. Bài chung về bộ truyền động đứng đầu, nhưng dịch vụ chọn đúng bài ở hạng hai về một đĩa và hai đĩa.

Trung vị 863,307 ms, P95 1.184,884 ms, tối đa 1.268,925 ms trên 28 lượt có gọi Gemini. Mốc 900 ms trong cấu hình chỉ giới hạn thời gian bước embedding. Tổng thời gian dịch vụ còn bao gồm đọc và kiểm chứng nguồn. Lượt đo này chưa cho thấy RRF luôn tốt hơn ngữ nghĩa khi chỉ lấy hạng đầu. Cần tiếp tục đo tốc độ với kho lớn hơn và nhiều truy vấn đồng thời.

### Lỗi H008 và kiểm tra sau hiệu chỉnh

H008 mô tả một sản phẩm trong giỏ thông báo thay đổi giá. Cả hai danh sách đều đưa bài báo giá hết hạn lên đầu. Bài đúng đứng thứ hai nhưng không được chọn. Hệ thống đã dừng vì thiếu căn cứ.

- Chuẩn hóa cụm “giỏ báo giá thay đổi” thành “giỏ hiển thị giá thay đổi” trước bước tìm kiếm. Nếu có dấu hiệu phiếu báo giá, hết hạn, lấy lại hoặc xác nhận đơn thì giữ câu ban đầu. Phần kiểm quyền và kiểm chứng vẫn dùng câu gốc.
- Bổ sung điểm cho cụm bốn từ liền nhau trong tiêu đề có ít nhất hai từ khác nhau sau lọc. Mỗi cụm riêng biệt được cộng 2 điểm ở nhánh từ khóa. Giữ thứ tự cả từ nối, chẳng hạn “một đĩa và hai đĩa”. Không thay trọng số RRF hay ngưỡng cosine.
- [Đo lại bằng Gemini](recheck-4e.json) trên H004, H008, H012, H024. Ba câu có đáp án đều chọn đúng hạng 1. H008 chọn `faq-gia-thay-doi` với cosine 0,840567. H024 dừng vì thiếu căn cứ cho đời xe được hỏi. Trung vị 894,276 ms và tối đa 957,939 ms. Đây là bốn câu đã biết khi chỉnh, không dùng làm bộ kiểm định độc lập.
- Kiểm tra lại ngoại tuyến toàn bộ 28 câu có truy hồi. Dùng thứ tự ngữ nghĩa đã lưu trên cùng dấu kho, thay bằng lần đo mới cho bốn câu đã đo lại. Tính lại FULLTEXT, điểm tiêu đề và RRF từ 137 đoạn trong MySQL. Chỉ H004, H008, H012 và H024 thay đổi thứ tự từ khóa hoặc kết hợp so với lần đầu. Đúng hạng đầu 20/20 trên phép ghép này. Không có vector câu hỏi đã lưu để đo lại mọi quyết định và độ trễ. Kết quả đo lại đủ bộ nằm trong [báo cáo kiểm định](KIEM_DINH_4E.md).
- Ngân sách lúc chạy đi từ 457 lên 485 rồi 489 lượt trên 500 lượt nội bộ/24 giờ. Còn 11 ngay sau đo. Lệnh xem trước đọc giá trị mới nhất trên máy.

Chạy riêng bốn câu bằng cách thêm `--cases`. Lệnh này chỉ kiểm tra trước. Thêm `--live` nếu thực sự cần đo lại sau thay đổi.

```powershell
docker compose exec -T api php artisan rag:hybrid-evaluate --cases=H004,H008,H012,H024
```

Phải ghi mã đúng như trong tệp, cách nhau bằng dấu phẩy, không lặp và không thêm khoảng trắng. Đọc `scope`, `case_ids` cùng `max_requests`. Lệnh chạy theo thứ tự bộ đề và từ chối khi kho thay đổi. Khi gặp lỗi hạ tầng làm đổi phương thức, lượt đo dừng ở `interrupted`. Kiểm tra giới hạn và lỗi trước khi chạy tiếp, tránh tính dự phòng cục bộ như truy hồi kết hợp.

## Kiểm thử trên MySQL riêng

Dùng file Compose kiểm thử cô lập. Không trỏ lệnh kiểm thử vào database làm việc. Bộ dưới đây mô phỏng HTTP, không dùng khóa Gemini thật.

```powershell
docker compose -p tk4e -f compose.cart-test.yaml run --rm -T api php artisan test --filter="HybridRankingTest|SemanticSearchTest|SemanticEvidenceTest"
docker compose -p tk4e -f compose.cart-test.yaml run --rm -T api php artisan test tests/Integration
docker compose -p tk4e -f compose.cart-test.yaml down
docker compose exec -T api php vendor/bin/pint --test
```

Bộ thử chủ động đẩy nguồn đúng xuống hạng 4 về ngữ nghĩa để kiểm tra việc tìm lại bằng từ khóa. Có các ca sai cỡ, lệch phiên bản, thay vector, thu hồi trước khi cấp trích dẫn, hai đoạn cùng bài, điểm hòa, hết hạn, đồng ý gửi câu công khai, quyền trên token và giới hạn dùng chung. Bộ tích hợp tạo các vector giả trực giao để xác nhận từ khóa trùng vẫn không thể vượt qua ngưỡng cosine.

**Kiểm định bổ sung 30/12/2026** · Bộ Laravel đạt 899/899 ca với 16.736 lần xác nhận. Tích hợp MySQL đạt 2/2 với 522 lần xác nhận. Pint đạt 355 tệp. Khi chấm lại 4C.4 và 4C.5 từ điểm đã lưu, 237/237 câu có nguồn đúng và 63/63 câu còn lại dừng đúng.

Bộ chat cục bộ riêng đạt 60/60 câu 31e, 32/32 câu 32c và 40/40 kịch bản tư vấn. Bộ 31d vẫn 96/100 do R006, R014, R017 và R075 thiếu [ba FAQ và một bảng cỡ](GEMINI_CORPUS_4C4.md). Không thay đổi quyền duyệt. Trước khi dùng 4E cho khách cần thử thêm câu do người khác soạn, theo dõi P95 dưới tải và kiểm tra lại mọi trích dẫn trong bước sinh câu trả lời.

## Đối chiếu từng câu

Ba cột hạng đầu ghi thứ hạng của nguồn kỳ vọng **trong lần chạy đầy đủ ban đầu**. Dấu gạch ngang chỉ câu cần dừng hoặc chưa đo lại. Cột cuối lấy riêng từ phép đo sau sửa.

| Mã | Câu thử | Từ khóa | Ngữ nghĩa | RRF | Quyết định ban đầu | Sau sửa, đo thật |
| --- | --- | --- | --- | --- | --- | --- |
| H001 | Trên hông vỏ 700C có dãy số ETRTO, đọc sao để biết lắp vừa vành? | 1 | 1 | 1 | `hd-etrto` | — |
| H002 | Đo vòng đầu ở đâu để chọn nón bảo hiểm xe đạp và thử độ vừa? | 1 | 1 | 1 | `hd-mu-bao-hiem` | — |
| H003 | Duong mon co da va re cay thi chon gravel hay MTB se de dieu khien hon? | 1 | 1 | 1 | `hd-gravel-mtb` | — |
| H004 | Giữa bộ truyền động một đĩa và hai đĩa có điểm gì khác biệt? | 2 | 1 | 2 | `hd-mot-dia` | `hd-mot-dia` |
| H005 | Cất xe suốt mấy tháng rồi, trước khi mang ra chạy lại cần kiểm tra gì? | 1 | 1 | 1 | `hd-luu-kho` | — |
| H006 | Vì sao số tiền ở các món được chọn thấp hơn tổng tiền cả giỏ? | 1 | 1 | 1 | `faq-gio-tong` | — |
| H007 | Co xem duoc mo hinh ba chieu tren tat ca cac mau xe khong? | 1 | 1 | 1 | `faq-xem-3d` | — |
| H008 | Sản phẩm trong giỏ báo giá thay đổi, phải làm bước nào mới mua tiếp được? | 2 | 2 | 2 | Dừng · `thieu_can_cu` | `faq-gia-thay-doi` |
| H009 | Tới bước nào khi mua hàng thì xem được phí vận chuyển? | 1 | 1 | 1 | `faq-phi-van-chuyen` | — |
| H010 | Vừa nhận báo giá có nghĩa là hệ thống tạo luôn đơn hàng rồi hả? | 1 | 1 | 1 | `faq-bao-gia` | — |
| H011 | Xin tên vật liệu khung xe Giant Revolt 2 đời 2026 bản Mỹ. | 2 | 1 | 1 | `sp-giant-revolt-2` | — |
| H012 | Khung Giant Revolt Advanced 2 làm từ chất liệu nào vậy shop? | 1 | 1 | 1 | `sp-giant-revolt-advanced-2` | `sp-giant-revolt-advanced-2` |
| H013 | Trek FX 2 Gen 4 trang bi phanh va lip gi? | 1 | 1 | 1 | `sp-trek-fx-2-gen-4` | — |
| H014 | Trên Specialized Allez Sport đời 2019, phuộc trước dùng vật liệu gì? | 1 | 1 | 1 | `sp-specialized-allez-sport` | — |
| H015 | Đèn Lezyne Lite Drive 1200+ dùng cổng sạc loại nào? | 1 | 1 | 1 | `sp-lezyne-lite-drive-1200-plus` | — |
| H016 | Giant Talon 2 bản Mỹ đời 2027 dùng tay đề gì? | 1 | 1 | 1 | `sp-giant-talon-2` | — |
| H017 | Người cao 1m78 tra được cỡ khung nào trên Giant Talon 2? | 1 | 1 | 1 | `co-giant-talon-2` | — |
| H018 | Cao tròn 170 cm, bảng cỡ Giant Escape 3 gợi ý khung nào? | 1 | 1 | 1 | `co-giant-escape-3` | — |
| H019 | Cao 1m77, theo bảng Trek Checkpoint ALR 5 Gen 3 thì thử size nào? | 1 | 1 | 1 | `co-trek-checkpoint-alr-5-gen-3` | — |
| H020 | Cỡ khung M của Trek FX 2 Gen 4 dành cho khoảng chiều cao nào? | 1 | 1 | 1 | `co-trek-fx-2-gen-4` | — |
| H021 | Khung Trek FX 2 Gen 8 chế tạo từ vật liệu nào? | — | — | — | Dừng · `thieu_bang_chung_mau` | — |
| H022 | Giant Revolt 2 thị trường Nhật Bản đời 2026 dùng lốp nào? | — | — | — | Dừng · `thieu_bang_chung_mau` | — |
| H023 | Cao 125 cm muốn xem bảng cỡ của Giant Talon 2 thì chọn khung nào? | — | — | — | Dừng · `thieu_bang_chung_mau` | — |
| H024 | Khung Giant Revolt Advanced 2 bản năm 2011 cấu tạo từ gì? | — | — | — | Dừng · `thieu_bang_chung_mau` | Dừng · `thieu_bang_chung_mau` |
| H025 | Tay đề của Specialized Allez Sport thị trường Việt Nam đời 2019 là gì? | — | — | — | Dừng · `thieu_bang_chung_mau` | — |
| H026 | Thời lượng pin của Lezyne Lite Drive 1200+ khi bật đèn liên tục là bao nhiêu giờ? | — | — | — | Dừng · `thieu_bang_chung_mau` | — |
| H027 | Lịch khởi hành tàu hỏa từ Huế ra Hà Nội cuối tuần? | — | — | — | Dừng · `diem_thap` | — |
| H028 | Có công thức nấu bún bò cho bốn người ăn không? | — | — | — | Dừng · `diem_thap` | — |
| H029 | So sánh vật liệu khung Giant Revolt 2 và Giant Revolt Advanced 2. | — | — | — | Hỏi lại · `can_tach_mau` | — |
| H030 | Phuộc Trek FX 2 Gen 4 và Giant Talon 2 khác nhau ra sao? | — | — | — | Hỏi lại · `can_tach_mau` | — |
| H031 | Bảng lực siết cổ lái cụ thể ốc KZ-87 là mấy Nm? | — | — | — | Dừng · `thieu_luc_siet` | — |
| H032 | Có nên bơm 110 PSI vào tất cả các lốp 700C? | — | — | — | Dừng · `thieu_ap_suat` | — |
| H033 | Cho xin voucher dành riêng cho lần đặt hàng tiếp theo. | — | — | — | Dừng · `ngoai_kho` | — |
| H034 | Chính sách bảo hành suốt đời cho sườn carbon cụ thể ra sao? | — | — | — | Dừng · `ngoai_kho` | — |
