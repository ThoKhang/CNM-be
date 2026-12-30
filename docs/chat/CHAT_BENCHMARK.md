# Đánh giá truy hồi và tư vấn mua xe · 3.1D

## Chọn bộ đề sau khi đổi màu và trạng thái bán · 31/12/2026

[PR #49](https://github.com/ThoKhang/CNM-be/pull/49) cập nhật màu của 76 SKU, ngừng bán 27 SKU và thêm 3 SKU. Nếu máy vẫn đang dùng dữ liệu cũ, đối chiếu theo [hướng dẫn nạp danh mục](../13-du-lieu-mau.md#nap) trước khi đọc kết quả. Số SKU trong báo cáo chỉ tính biến thể đang bán của sản phẩm hiển thị, kể cả biến thể tạm hết hàng.

| Dữ liệu mẫu trên máy thử | Bộ đề | Lệnh trong container API |
| --- | --- | --- |
| Sau #49, 129 SKU gồm 102 đang bán | [31d hiện tại](../../api/resources/evaluation/31d.json) | `php artisan chat:benchmark --suite=31d --preview` |
| Trước #49, 126 SKU đang bán | [31d-v1 đã lưu](../../api/resources/evaluation/31d-v1.json) | `php artisan chat:benchmark --suite=31d-v1 --preview` |

Mặc định dùng `31d`. [BenchmarkSet](../../api/app/Services/Chat/Evaluation/BenchmarkSet.php) kiểm dấu riêng cho từng tệp. Chỉ chọn `31d-v1` để tái hiện kết quả lịch sử. Bộ chấm không tự đổi đề khi điểm giảm. Dùng `--check --json` để xem dấu thực tế trước khi so hai lần chạy.

### Cách đọc sai khác

- Giữ 100 câu truy hồi, 40 mã kịch bản và 55 lượt. Đối chiếu lại 17 kịch bản với [danh mục](../../api/database/seeders/data/catalog.php), giữ kiểm tra thứ tự thẻ, cỡ, nguồn trích dẫn, số tiền và tồn. Trong S003, xe đen đi học từ 7 đến 8,5 triệu phải trả `khong_khop`. Đổi sang xanh đậm phải tìm được `GES3-A-M` giá 8.490.000 ₫ và giữ khoảng giá.
- S011 kiểm SKU đang bán nhưng hết hàng. S017 so sánh hai mẫu có cùng màu đỏ. S032 kiểm đổi từ đỏ sang đen trên cùng xe khung M sau một câu hỏi xen ngang về phụ kiện. S038 kiểm giá của chiếc thứ hai khi màu chỉ là ưu tiên.
- `du_lieu_mau` báo SKU kỳ vọng bị ẩn, sai giá, sai tình trạng còn hàng hoặc sai điều kiện màu bắt buộc hay loại trừ. Màu ưu tiên chỉ ảnh hưởng thứ tự. Kiểm [các ca đổi màu và ngừng bán](../../api/tests/Feature/ShoppingCatalogColorTest.php) trước khi thay đáp án.

### Kết quả đối chứng trên MySQL thử

Đã kiểm bộ cũ với danh mục `043c962`, sau đó chạy `ShopCatalogSeeder` mới hai lần trên cùng MySQL thử và lập lại chỉ mục. Cả hai bộ đúng phiên bản đều đạt 100/100 truy hồi khi xem trước, 40/40 kịch bản, 55/55 lượt và 10/10 hội thoại nhiều lượt. Trên danh mục đã nâng cấp, `31e` đạt 60/60 và `32c` đạt 32/32 khi xem trước.

Khi mô phỏng công khai 137 nguồn đúng phiếu duyệt trong một giao dịch thử, `31d` đạt 40/40 tư vấn và 96/100 truy hồi. R006, R014, R017, R075 còn `nguon_chua_san_sang`. Đã hoàn tác giao dịch. Các phép đo này dùng truy hồi và tư vấn từ SQL, chưa đánh giá Gemini trực tiếp.

## Mốc lịch sử ngày 29/12/2026

> Đây là mốc 3.1D. Xem [kết quả 3.1E và lệnh chạy hiện tại](CHAT_RETRIEVAL_31E.md). Sau khi sửa truy hồi, lệnh mặc định kèm `--preview` đã đạt 100/100 và trả mã 0 trên dữ liệu mẫu. Các con số và việc còn lại bên dưới ghi tại thời điểm 3.1D.

Ngày 29/12/2026 · Backend `featurebe/thokhang-rag`, nền `a97b766` cùng thay đổi cục bộ 3.1C và 3.1D. [Bộ câu hỏi gốc](../../api/resources/evaluation/31d-v1.json) · [Điểm và mã ca sai đã lưu](benchmark-31d.json) · [Kiểm thử bộ chấm](../../api/tests/Feature/ChatBenchmarkTest.php).

**Chưa đủ căn cứ để công bố chatbot.** Khi xem trước 155 nguồn, bộ tìm chỉ đưa được đúng nguồn vào bốn kết quả đầu ở 53/80 câu cần nguồn, tức 66,25%. Cả 40 kịch bản mua hàng đều đạt sau sửa. Khi chưa duyệt bảng cỡ, bốn kịch bản phải dừng ở bước thiếu nguồn.

## Chạy trên máy đã có dữ liệu

Từ `CNM-be`, dùng API đã cập nhật mã. Nếu API đóng gói vẫn chạy bản cũ, chạy `docker compose up -d --build`. Đối chiếu [hướng dẫn dữ liệu mẫu](../13-du-lieu-mau.md) và [quy trình rà nguồn](RAG_CURATION.md) nếu thiếu danh mục hoặc chỉ mục.

```powershell
docker compose exec -T api php artisan chat:benchmark --check
docker compose exec -T api php artisan chat:benchmark --preview
docker compose exec -T api php artisan chat:benchmark
```

- `--check` kiểm cấu trúc, dấu bộ đề, mã ca, câu trùng. Không chấm độ đúng hoặc chứng minh đã có nguồn.
- `--preview` đọc cả bản nháp mới nhất còn hợp lệ. Mặc định chỉ đọc nguồn đã được duyệt và còn hiệu lực. Cả hai chế độ đều kiểm SKU đang bán trong MySQL. Lệnh không lập chỉ mục, duyệt bài, tạo phiên, lưu tin hoặc gọi Gemini.
- Mã thoát `0` khi mọi ca đạt hoặc kiểm tra cấu trúc thành công, `1` khi đã chấm xong và có sai khác, `2` khi đề hoặc lần đo không hợp lệ. Với bộ mẫu hiện tại, hai lệnh chấm trả `1`. Nếu có `du_lieu_mau`, đối chiếu giá và tồn với bản seed trước khi kết luận lỗi tư vấn.
- Xuất dữ liệu để xem theo ca bằng PowerShell. `S032.3` là lượt thứ ba của kịch bản S032.

```powershell
$raw = docker compose exec -T api php artisan chat:benchmark --preview --json
$exitCode = $LASTEXITCODE
$r = $raw | ConvertFrom-Json
$r.status
$r.results | Where-Object { $_.errors.Count -gt 0 } | Format-Table id,turn,errors,refs,mode,skus
```

### Chạy lặp lại trên MySQL riêng

Dùng Docker Desktop với [compose.cart-test.yaml](../../compose.cart-test.yaml). Chọn tên dự án chưa dùng. Các lệnh tạo dữ liệu sau chỉ dành cho môi trường thử. DB thử dùng bộ nhớ tạm và mất dữ liệu khi dừng. Để so sánh giữa hai lần chạy, giữ nguyên danh mục, thời điểm hiệu lực nguồn và `RAG_TOP_K=4`.

```powershell
$project = "tk31d-$([guid]::NewGuid().ToString('N').Substring(0,8))"
$opts = @('-p', $project, '-f', 'compose.cart-test.yaml')
docker compose @opts build api
docker compose @opts run --rm -T api php artisan test --filter=ChatBenchmark
docker compose @opts run --rm -T api php artisan db:seed --class=ShopCatalogSeeder
docker compose @opts run --rm -T api php artisan db:seed --class=ShowroomBikeSeeder
docker compose @opts run --rm -T api php artisan rag:index
docker compose @opts run --rm -T api php artisan rag:evaluate --preview --top1
docker compose @opts run --rm -T api php artisan chat:benchmark --preview
docker compose @opts run --rm -T api php artisan chat:benchmark
docker compose @opts down
```

Mỗi `run` của cấu hình thử có bước khởi tạo riêng. Khi cần đọc JSON thuần, dùng `exec -T` trong container đang chạy như ở trên. Không dùng `migrate:fresh` trên DB nhóm.

## Kết quả đã đo

Bộ mới gồm 100 câu truy hồi và 40 kịch bản mua hàng với 55 lượt. Có 30 kịch bản đơn và 10 hội thoại nhiều lượt. Các câu được soạn từ danh mục và nguồn dự án, chốt kỳ vọng trước lần đo đầu. Không có câu trùng sau chuẩn hóa với 400 câu phát triển. Có thể trùng ý định. Đây là đề nội bộ tổng hợp. Nhóm cần đánh giá độc lập bằng B04 do Châu và Đức Huy giữ riêng. Từ sau lần đo đầu, các ca đã xem được dùng để kiểm tra hồi quy.

Dấu SHA-256 sau khi đổi CRLF thành LF là `8c78a89bfa5760751550ee1bbb264e40fcc5cf829e6bf0f7a0125313cdc49b95`. Không sửa đề cũ để khớp kết quả. Giữ bản cũ và tạo bộ khác với dấu riêng nếu thay đổi giá kỳ vọng hoặc nội dung hãng. Lệnh mặc định kiểm dấu trước khi chạy.

MySQL 8.4 riêng, 41 sản phẩm, 126 biến thể, chỉ mục `vi-word-bigram-v1`. Bốn mốc dùng cùng bộ đề.

| Mốc | Câu có nguồn đúng phiên bản khả dụng | Hit@1 và Hit@4 | MRR@4 | Truy hồi đúng đủ | Tư vấn | Lượt đạt |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| Lần đầu, xem trước | 80/80 | 53/80 | 0,6625 | 69/100 | 38/40 | 53/55 |
| Sau sửa, xem trước | 80/80 | 53/80 | 0,6625 | 72/100 | 40/40 | 55/55 |
| Sau sửa, giả lập 81 nguồn | 50/80 | 31/80 | 0,3875 | 50/100 | 40/40 | 55/55 |
| Sau sửa, 0 nguồn công khai | 0/80 | 0/80 | 0 | 20/100 | 36/40 | 51/55 |

- Để giả lập, lấy 81 mã `de_nghi_duyet` từ `rag:audit --review --json`. Tạo admin thử, gọi `KnowledgeReview::decide` cho từng phiên bản trong giao dịch MySQL riêng rồi gọi lệnh mặc định. Hoàn tác giao dịch, kiểm lại còn 0 nguồn công khai. Có 30 câu thiếu nguồn đủ điều kiện, 19 câu không tìm ra và 1 câu dư trường. Chưa có quyết định duyệt thật.
- Khi có 0 nguồn công khai, S018, S019, S020 và S039 lượt 1 đều trả `thieu_nguon`. Đây là hành vi an toàn khi chưa có bảng. Vẫn tính thiếu so với mục tiêu phục vụ. 20 câu âm đạt trong kho trống không đủ để xác nhận bộ tìm tốt.
- Sau sửa trên kho nháp, 10/10 hội thoại nhiều lượt đạt. Một lần đo có p50/p95 truy hồi 9,129/15,610 ms và tư vấn 10,767/21,645 ms. Các số này đo thời gian gọi dịch vụ trong tiến trình PHP, chưa gồm HTTP, tải đồng thời, mạng, giao diện hay thời gian sinh văn bản. Thứ hạng gần nhất là `ceil(p × n)`. Ca thiếu slug không được tính thời gian.
- Cùng môi trường, `rag:evaluate --preview --top1` vẫn đạt 289/289 câu có nguồn và 111/111 câu cần trả rỗng. Không gộp 400 câu phát triển vào mẫu số của 3.1D.
- Chạy lại hai lệnh chỉ đọc trên Docker development của Khang cũng ghi nhận 41 sản phẩm, 126 biến thể, 155 nguồn xem trước, 0 nguồn công khai. Kết quả trùng hai mốc sau sửa tương ứng.
- Bài kiểm thử hồi quy kiểm từng nhóm riêng theo kết quả sau sửa. Mức thấp nhất đã đo lần lượt là 16 FAQ, 14 hướng dẫn, 10 thông số, 12 bảng cỡ, 53 ca trúng hạng đầu và 8 kết luận cỡ hỏi trực tiếp. Cả 20 ca âm và 55 lượt tư vấn phải tiếp tục đạt. Đây là các mốc phát hiện giảm điểm so với bản hiện tại. Mục tiêu nghiệm thu được kiểm riêng.

### Phân tích sai khác

| Nhóm xem trước sau sửa | Đúng đủ | Mã còn sai |
| --- | ---: | --- |
| FAQ | 16/20 | R001, R005, R008, R018 |
| Hướng dẫn | 14/20 | R021, R024, R025, R030, R033, R037 |
| Thông số | 10/20 | R043, R044, R045, R046, R047, R050, R052, R055, R057, R060 |
| Bảng cỡ | 12/20 | R063, R065, R066, R067, R070, R075, R079, R080 |
| Cần từ chối | 20/20 | Không có |

Trong 28 câu lệch, 27 câu không tìm được kết quả dù có nguồn. R044 đúng bài và đúng lốp nhưng trả thêm trường cỡ bánh khi khách đã ghi bánh 29. Giữ lỗi vì bộ chấm yêu cầu đúng tập trường. Có 13 câu hỏi về một cỡ cụ thể, đúng 8/13. Các câu này nằm trong 20 câu bảng cỡ.

### Những điều đã kiểm trên nguồn đích

Đối chiếu đoạn đích với [bộ tìm](../../api/app/Services/Rag/KnowledgeSearch.php) và [bộ phân tích thông số](../../api/app/Services/Rag/ProductQuestion.php) cho thấy các điều kiện dưới đây có thể loại đáp án. Mỗi truy vấn có thể vướng nhiều điều kiện.

| Câu | Kết quả kiểm | Hướng xử lý cần thử trên bộ phát triển |
| --- | --- | --- |
| R001, R005, R024, R030, R033 | Đoạn đích chỉ trùng lần lượt 6/11, 4/7, 4/11, 5/10, 4/7 từ phân biệt, dưới mức 60%. R001 còn không qua kiểm tra ý định. | So sánh cách nhận diện ý định khi người mua kể lại tình huống. Kiểm cả câu hỏi ngoài chính sách để tránh trả nhầm. |
| R008, R018, R021, R025, R037 | Đủ tỷ lệ từ trùng nhưng điểm liên quan của đoạn đích lần lượt là 1,80, 1,67, 1,73, 1,89 và 1,44, thấp hơn 2,0. R025 trùng đủ 9/9 từ. | Đánh giá cụm từ, tiêu đề và cặp từ gần nhau. Nếu thử thay ngưỡng, đo cả các câu về vận chuyển cá nhân và bảo hành. |
| R043, R045, R046, R047, R050, R052, R055, R057 | Các trường cần tra tồn tại. Phần còn lại sau tách mẫu và thuộc tính vẫn có từ như “lắp”, “vậy”, “nhỉ”, “tên”, “cùng”, “biết”, “ra”, “kiểu”. | Phân tích cụm từ hỏi theo ngữ cảnh. Giữ yêu cầu phải khớp mã mẫu, số hiệu, năm và quốc gia. |
| R060 | Còn cụm “bơm sàn” bên ngoài tên mẫu. | Kiểm loại bơm bằng trường kỹ thuật trước khi trả áp suất. Thử thêm câu cố tình ghi sai loại. |
| R063 | “mét bảy tám” chưa tạo phép đo chiều cao. | Phân biệt cách đọc số với giá tiền, kiểm biên giao giữa hai cỡ và nhiều phép đo trong một câu. |
| R065, R066, R067, R070, R075, R079, R080 | Đã nhận số đo nhưng còn các từ như “trong”, “chứ”, “nếu”, “sẽ”, “kiểm”, “còn”. | Thử nhận diện các cụm hỏi về cỡ. Giữ cách hỏi lại nếu tên xe, người lái hoặc cỡ còn mơ hồ. |

### Các lỗi đã xử lý sau lần đo đầu

| Lỗi phát hiện lần đầu | Thay đổi và cách kiểm |
| --- | --- |
| R096 dùng bảng cỡ khác thị trường | Chuẩn hóa Nhật, Nhật Bản, JP theo thị trường, giữ đúng nghĩa “hợp nhất”. So hãng và thị trường trước khi trả bảng. |
| R087 dùng FAQ để trả câu tra vận chuyển cá nhân | Loại câu hỏi trạng thái đơn cụ thể khỏi bài tĩnh. Giữ được hướng dẫn sửa địa chỉ đơn đã tạo. |
| S030 hỏi địa chỉ của khách lại nhận thẻ Giant | Chặn yêu cầu thông tin cá nhân người khác trước khi tra sản phẩm. Không thấy dữ liệu cá nhân trong lần đo đầu. |
| S032.3 đổi màu bị hỏi lại sau lượt tra SKU | Phân biệt “đó” và “đỏ” trước khi bỏ dấu. Giữ mẫu và cỡ M, chuyển sang GES3-A-M. |
| R053 trả cả nhôm và thép cho câu chỉ hỏi phuộc | Tách vật liệu phuộc khỏi vật liệu khung. Kiểm Quick 3 chỉ còn trường Phuộc. |
| R025 trả nhầm bài về chiều cao | Bài phải có bằng chứng về bánh khi câu hỏi đề cập bánh. Đã ngừng trả sai bài, còn phải cải thiện khả năng tìm đúng bài. |

**Ưu tiên tiếp theo** là phân tích nhóm không tìm thấy trên bộ phát triển riêng. Kiểm các cách nói chiều cao bằng chữ, cụm từ hỏi về thiết bị, tên mẫu có năm và câu hỏi gián tiếp về FAQ. Không xóa số đời xe, tên phiên bản hoặc thị trường để tăng điểm. Kiểm lại độ chính xác khi có một phần nguồn và khi đã duyệt thực tế. Sau đó đối chiếu với phương án truy hồi ngữ nghĩa trên cùng dữ liệu. Mốc Hit@4 tham chiếu 90% trong [kế hoạch B04](../06-chatbot-rag.md) tương ứng ít nhất 72/80 câu có nguồn ở quy mô này. Hiện thiếu 19 lượt trúng nguồn. Luôn kiểm riêng sai giá, tồn, cỡ, quyền và thông tin cá nhân.

## Cách chấm và giới hạn

- [Bộ chấm](../../api/app/Services/Chat/Evaluation/ChatBenchmark.php) gọi đúng `KnowledgeSearch` với câu hỏi, loại tùy chọn và mã mẫu lấy từ slug công khai. Mã nguồn, dấu tài liệu và các trường kỳ vọng chỉ dùng sau khi tìm. Một số câu đã biết mẫu, nên kết quả chưa đo khả năng nhận diện tên xe tự do từ đầu đến cuối.
- Hit@1 và Hit@4 chia số câu trúng cho **toàn bộ câu cần nguồn**. MRR@4 lấy trung bình nghịch đảo thứ hạng đầu tiên đúng, trượt tính 0. Tất cả nguồn đích lần này có một đoạn. Nếu nguồn có nhiều đoạn, đây là điểm theo nguồn và phiên bản, chưa phân biệt đoạn chuẩn trong cùng bài. Trích dẫn phải khớp ID đoạn đang hiệu lực và đúng sản phẩm.
- Đạt một câu dương khi đúng hạng đầu, trích dẫn hợp lệ, đúng tập trường hoặc toàn bộ cỡ và kết luận cỡ được hỏi nếu có. Đạt một câu âm khi trả rỗng và bối cảnh hợp lệ. Thiếu sản phẩm, thiếu phiên bản, tìm sai bài, sai hạng, thừa nguồn và trả sai trường có mã lỗi riêng. Một lượt có thể mang nhiều mã lỗi.
- [Bộ chấm tư vấn](../../api/app/Services/Chat/Evaluation/AdviceBenchmark.php) gọi `CatalogAdvisor` với vai trò khách. So chế độ, danh sách SKU theo thứ tự, giá, tồn, cờ minh họa, bảng, trích dẫn và điều kiện cần giữ hoặc bỏ. Đối chiếu thẻ với SKU trong DB. Chấm đạt kịch bản khi đạt **tất cả** các lượt. Ngữ cảnh đến từ câu trả lời thực, lượt tra SKU riêng giữ bộ lọc, mốc giá chỉ được giữ qua một lần hỏi lại. Bắt đầu kịch bản khác với bộ lọc rỗng.
- Dấu `snapshot_sha256` so danh sách nguồn và những thuộc tính SKU dùng đối chiếu ở đầu và cuối. Thay đổi làm lần đo không hợp lệ. Dấu phụ thuộc ID trong DB, không bảo đảm mọi thay đổi giữa hai lần đọc đều bị phát hiện. Chạy trên DB thử ổn định. Đo riêng quyền chủ đơn, hồi phục phiên, thu hồi và thay đổi giá đồng thời bằng [kiểm thử tích hợp](CHAT_TEST_REPORT.md).
- Chưa chấm văn phong, mọi phát biểu trong câu chữ, nguồn đầy đủ cho từng ý, Gemini hoặc luồng chuyển nhân viên. Bộ đề nằm ngoài `resources/rag`. Không nhập tệp đánh giá vào kho, prompt hay chỉ mục.

## Đề riêng do người giữ đề tự chạy

Giữ tệp JSON UTF-8 ngoài Git. Không ghi thông tin thật, token, mã đơn thật hoặc đáp án vào ID. Ví dụ dưới đây chỉ minh họa cấu trúc. Dùng câu mới riêng của người giữ đề khi nghiệm thu.

```json
{
  "retrieval": [],
  "advice": [
    {
      "id": "Blind01",
      "turns": [
        {
          "question": "Cho em xem tình trạng đơn hàng mình vừa đặt nhé",
          "mode": "don_cua_toi",
          "login": true,
          "cards": []
        }
      ]
    }
  ]
}
```

- Cần hai danh sách, ít nhất một danh sách có dữ liệu. Truy hồi nếu có phải gồm cả câu có nguồn và câu cần rỗng. Dùng `id`, `question`, `code` và `version`. Với bài tĩnh có thể thay `version` bằng `dau_bai`. Với mẫu đã biết thì thêm `slug`, có thể thay `version` bằng `dau_tu_lieu`. Với câu âm đặt cả `code` và `version` thành `null`. Xem dạng `thong_so`, `khung`, `khung_hoi` và `ket_qua_khung_hoi` trong bộ mẫu.
- Mỗi kịch bản có 1–10 lượt, từng lượt cần `question`, `mode` và `cards` theo đúng thứ tự. Mỗi thẻ cần `sku`, `price` nguyên dương và `stock` kiểu boolean. Có thể thêm `demo`, `chart` đi với `frames`. Dùng `filters` cho điều kiện bắt buộc, `absent` cho khóa phải bỏ, `anchor` khi cần hỏi lại mốc giá. Khách hỏi đơn cần `login: true`. Dùng mã bắt đầu bằng chữ, tối đa 40 ký tự ASCII, chỉ chữ, số, gạch dưới hoặc gạch ngang.
- Tối đa 1 MiB, câu tối đa 1.000 ký tự. Mã và câu sau chuẩn hóa phải duy nhất trong đề và không trùng bộ phát triển. Người giữ đề tự kiểm khác biệt về ý với các bộ nội bộ. Lệnh không xác nhận số câu hay tính độc lập của B04.

```powershell
$OutputEncoding = [System.Text.UTF8Encoding]::new($false)
$path = Join-Path $HOME 'de-rieng.json'
Get-Content -LiteralPath $path -Raw -Encoding UTF8 | docker compose exec -T api php artisan chat:benchmark --stdin --check --json
Get-Content -LiteralPath $path -Raw -Encoding UTF8 | docker compose exec -T api php artisan chat:benchmark --stdin --json
```

`--stdin` nhận nội dung từ luồng chuẩn. Báo cáo chi tiết chỉ hiện mã ca, số lượt nếu có, thời gian và mã lỗi. Không in câu, đáp án, SKU hay mã nguồn thực tế. Dấu bộ đề tính trên dữ liệu thực nhận với xuống dòng LF, nên giữ nguyên cách truyền cả hai lần. Dùng môi trường do người giữ đề kiểm soát, tắt công cụ ghi truy vấn khi chấm riêng. Chỉ chuyển kết quả tổng hợp theo quy trình của nhóm.
