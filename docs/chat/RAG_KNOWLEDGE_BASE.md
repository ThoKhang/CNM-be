# Kho tri thức của trợ lý xe đạp

> **3.2C · 29/12/2026** · [Phạm vi hiện tại và cách chạy](RAG_REVIEW_32C.md). Local đã duyệt 137 nguồn, còn 13 mã chờ xác minh và 5 mã minh họa. Các số liệu bên dưới ghi nhận lần kiểm trước.

[Đánh giá 3.1E](CHAT_RETRIEVAL_31E.md) cập nhật cách hiểu câu hỏi, đối chiếu thuộc tính và xếp hạng bài. Các bộ trong `resources/evaluation` nằm ngoài dữ liệu lập chỉ mục. Giai đoạn này giữ nguyên quy trình duyệt nguồn 3.1C bên dưới.

**Giai đoạn 3.1C · BE-TK-2, 3, 5** · [Phiếu duyệt theo nguồn](RAG_CURATION.md) · [50 FAQ và 40 hướng dẫn](RAG_ARTICLE_REVIEW.md) · [Đối chiếu 36 sản phẩm và 24 bảng cỡ](RAG_MANUFACTURER_REVIEW.md) · [Kết quả kiểm thử](RAG_KNOWLEDGE_TEST_REPORT.md) · [Thiết kế RAG](../06-chatbot-rag.md) · [Phiên và tin nhắn](CHAT_API_DOCUMENTATION.md)

Kho trả về đoạn văn kèm mã nguồn, phiên bản, mã đoạn và đường dẫn. Truy hồi cục bộ dùng được khi `RAG_ENABLED=false`. Tin nhắn có phiên bản bộ lọc có thể gọi [tư vấn theo SKU](SHOPPING_ADVICE.md). Chat chưa tự trả lời theo FAQ hoặc gọi Gemini.

## 1. Thử trong Docker

Mở PowerShell tại thư mục `CNM-be`. Nếu mới lấy code và dùng image đóng gói, chạy `docker compose up -d --build`. Với [Docker development](../../README.md), dùng `docker compose -f compose.yaml -f compose.dev.yaml up -d --build`. API chạy migration lúc khởi động. Nếu giữ container dev đang chạy khi đổi nhánh, chạy `docker compose exec api php artisan migrate` trước khi nhập để thêm [cột metadata](../../api/database/migrations/2026_12_28_000001_add_metadata_to_nguon_tri_thuc.php). Không chạy lại SQL khởi tạo trên DB đang dùng. Máy mới cần [nạp danh mục](../13-du-lieu-mau.md#nap) và [5 xe showroom](../13-du-lieu-mau.md#mo-hinh) để có đủ 41 sản phẩm.

```powershell
docker compose exec api php artisan rag:index --dry-run
docker compose exec api php artisan rag:index
docker compose exec api php artisan rag:audit
docker compose exec api php artisan rag:search "Đi học trong thành phố nên chọn xe nào?" --preview
docker compose exec api php artisan rag:search "Xe này phù hợp đi học không?" --product=giant-escape-3 --preview
docker compose exec api php artisan rag:search "Giant Escape 3 cao 1m70 chọn cỡ nào?" --product=giant-escape-3 --type=bang_co --preview
docker compose exec api php artisan rag:search "Cao 1m7 đi size M có vừa không?" --product=giant-escape-3 --preview
docker compose exec api php artisan rag:search "Escape 3 bản US 2024 dùng tay đề gì?" --product=giant-escape-3 --preview
docker compose exec api php artisan rag:search "Escape 3 đời 2025 dùng tay đề gì?" --product=giant-escape-3 --preview
docker compose exec api php artisan rag:search "Tay đề Shimano Sora" --product=specialized-allez-sport --type=san_pham --preview
docker compose exec api php artisan rag:search "Shop cho đổi trả trong mấy ngày?" --preview
docker compose exec api php artisan rag:evaluate --preview
```

- Lệnh đầu chỉ kiểm tra. Lệnh thứ hai ghi bản nháp. Dự kiến 150 mã khi có 36 sản phẩm ban đầu, 155 mã khi thêm 5 xe 3D. Trong đó có 50 FAQ và 40 hướng dẫn. Có 24 bảng cỡ, trong đó Trek Domane AL 2 Gen 4 chỉ có căn cứ cho cỡ 52 và 54. Từ 79 mã của 2.1B.3, có thêm 42 FAQ và 34 hướng dẫn. Chạy lại với cùng dữ liệu tạo thêm 0 bản. Mỗi nguồn có giao dịch riêng. `rag:audit` kiểm tra dữ liệu đã lưu và liệt kê các thiếu sót.
- `--preview` dành cho người vận hành xem trước bản mới nhất, kể cả nháp. Bỏ cờ để chỉ lấy bản công khai. Nếu chưa duyệt, kết quả rỗng là đúng. Trong ví dụ trên, hai câu đầu cần tìm `hd-do-thi` và `sp-giant-escape-3`. Câu đổi trả cần trả rỗng vì nhóm chưa cung cấp chính sách.
- `--product` nhận slug đang hiển thị. Thiếu slug thì chỉ tìm FAQ và hướng dẫn. Dùng `--type=faq`, `--type=huong_dan` hoặc khi đã chọn mẫu dùng `--type=san_pham`, `--type=bang_co`. Với nhu cầu so sánh, truy hồi riêng từng mẫu.
- `rag:evaluate` đối chiếu 400 câu trong [tập phát triển](../../api/resources/rag/development.json). Giữ 200 câu trước và thêm 200 câu. Có 289 câu cần tìm nguồn và 111 câu cần trả rỗng. Dùng thêm `--top1` để yêu cầu đúng nguồn đầu tiên cho mọi câu có đáp án. Với sản phẩm hoặc bảng cỡ, có thể khóa đáp án bằng mã và `dau_tu_lieu` thay cho số `version` vì cùng tài liệu có thể là v1 trên máy mới và v2 trên máy nâng cấp. Mỗi câu chỉ chọn một cách. Lệnh so dấu của chính phiên bản được trả về. Đổi dữ liệu phải rà lại cả đáp án. Với FAQ và hướng dẫn, có thể dùng `dau_bai` là dấu nội dung của đúng bài đã kiểm thay cho `version`. Không dùng `dau_tu_lieu` của sản phẩm hoặc `dau_ra_soat` của phiếu thay thế. Bảy hướng dẫn sửa ở 3.1C dùng cách này để cùng kiểm được trên máy mới lẫn máy nâng cấp.
- Trước khi đo, [KnowledgeEvaluationSet](../../api/app/Services/Rag/KnowledgeEvaluationSet.php) kiểm tra từng câu có ID riêng, câu hỏi có từ dùng để tìm, mã nguồn và phiên bản phù hợp với loại tài liệu và sản phẩm. Câu dự kiến không có đáp án phải ghi rõ `"code": null` và `"version": null`. Bộ phát triển phải có cả hai loại câu. Nếu dữ liệu thử không hợp lệ, lệnh thoát 1 trước khi tính điểm.
- `--preview` chỉ dùng phiên bản có số `phien_ban` cao nhất và còn khớp đầu vào hiện tại. Nếu vừa sửa FAQ mà chưa nạp lại, bản nháp cũ không được dùng để đo. Khi đó chạy `rag:audit`, kiểm tra chênh lệch rồi nhập lại đúng mã. FAQ đã duyệt vẫn có thể phục vụ khách theo quy trình thu hồi bên dưới.

### Nâng từ 2.1B.3 lên 2.1C khi đã có 79 mã

FAQ và hướng dẫn nằm trong Git, còn mỗi máy có MySQL riêng. Khi API đã chạy mã mới, mở PowerShell tại `CNM-be`. Chạy lệnh kiểm tra đầu vào trước. Nếu có lỗi, kiểm lại dữ liệu trước khi nạp. Không chạy lại SQL hay seeder trên máy đã có đủ danh mục. Scheduler chỉ chạy `--catalog`, vì vậy phải nhập toàn kho một lần.

```powershell
docker compose exec api php artisan rag:index --dry-run
docker compose exec api php artisan rag:index
docker compose exec api php artisan rag:audit
docker compose exec api php artisan rag:search "Đi làm 15km mỗi ngày chọn hybrid hay road?" --preview
docker compose exec api php artisan rag:search "Đĩa phanh dính dầu còn chạy tiếp được không?" --preview
docker compose exec api php artisan rag:search "Phí ship tới Huế bao nhiêu tiền?" --preview
docker compose exec api php artisan rag:evaluate --preview --top1
```

Từ dữ liệu chuẩn có thêm 76 bản nháp. Chạy lại tạo thêm 0 bản. Ba ví dụ lần lượt cần `hd-hybrid-road`, `hd-phanh-dinh-dau` và kết quả rỗng. Chỉ có bài chỉ chỗ xem phí, chưa có bằng chứng về mức phí cụ thể. Không duyệt hàng loạt. Xem [bằng chứng theo nghiệp vụ và lưu ý kiểm duyệt](RAG_ARTICLE_REVIEW.md).

### Đối chiếu riêng phần danh mục 2.1B.2 lên 2.1B.3

Từ `CNM-be`, dùng API đang chạy đúng phiên bản mã nguồn. Không cần nhập lại SQL, chạy lại seeder hoặc tạo khóa Gemini. Nếu scheduler đã đồng bộ trước, số bản mới có thể bằng 0. `--catalog` chỉ cập nhật sản phẩm và bảng cỡ. Máy mới dùng các lệnh đầy đủ ở trên để có cả FAQ và hướng dẫn.

```powershell
docker compose exec api php artisan rag:index --catalog --dry-run
docker compose exec api php artisan rag:index --catalog
docker compose exec api php artisan rag:audit --json
docker compose exec api php artisan rag:search "Cao 168 cm đi size 50?" --product=trek-domane-al-2-gen-4 --preview
docker compose exec api php artisan rag:search "Cao 1m75 đi size M/L?" --product=trek-marlin-5-gen-3 --preview
docker compose exec api php artisan rag:search "Quick 3 bản US 2026 phanh loại gì?" --product=cannondale-quick-3 --preview
docker compose exec api php artisan rag:search "Dung lượng pin?" --product=lezyne-lite-drive-1200-plus --preview
docker compose exec api php artisan rag:search "Cách dùng Lezyne Pocket Drive?" --product=lezyne-pocket-drive --preview
docker compose exec api php artisan rag:evaluate --preview
```

Kỳ vọng cỡ 50 thiếu bằng chứng, không tự đổi thành 49. Marlin có cả M và M/L tại 175 cm. Quick 3 bản Mỹ 2026 dùng phanh đĩa dầu Shimano MT200. Lite Drive 1200+ có pin 3800 mAh. Gợi ý sử dụng Pocket Drive phải ghi rõ do nhóm biên soạn. Đối chiếu [dữ liệu gốc](RAG_MANUFACTURER_REVIEW.md) trước khi duyệt. Với 0 nguồn duyệt, `rag:evaluate` công khai chưa đạt. `rag:audit --strict` vẫn trả mã 1 khi còn cảnh báo.

### Cách đọc kết quả sau khi chọn sản phẩm

[ProductQuestion](../../api/app/Services/Rag/ProductQuestion.php) kiểm tên xe, đời và thị trường được nêu trong câu. Chẳng hạn khi chọn `giant-escape-3`, bản US 2024 có tay đề Shimano ST-EF41 3×7. Hỏi đời 2025 hoặc bản VN sẽ trả rỗng. Nếu hỏi phanh bản US 2024, hồ sơ hiện chưa ghi loại phanh nên cũng trả rỗng. Khi chọn Revolt 2, không lấy khung nhôm của mẫu này để trả lời câu nhắc Revolt Advanced 2. Lớp hội thoại sau này cần hỏi lại khi chưa biết chính xác phiên bản.

| Kết quả khi gọi `KnowledgeSearch::search` | Cách dùng |
| --- | --- |
| `[]` | Không có bằng chứng phù hợp, thông tin mâu thuẫn hoặc câu chưa nhận dạng được. Không suy ra xe thiếu trang bị, hết hàng hay không có cỡ. |
| `thong_so_phu_hop` | Các cặp tên và giá trị đúng với metadata và có trong chính đoạn trích. Hỏi nhiều thông số thì phải có đủ trong cùng đoạn. |
| Có `du_lieu_co`, thiếu `khoang_phu_hop` | Mới tra bảng, chưa tính cho chiều cao cụ thể. |
| `khoang_phu_hop: []` | Có bảng hợp lệ, đã tính nhưng không có khoảng chứa chiều cao ấy. |
| Có cả S và M | Giữ cả hai cỡ. Ví dụ với Escape 3 tại 170 cm. Ở 170,5 cm chỉ còn M. |
| Có `khung_hoi` và `ket_qua_khung_hoi` | Khách nêu chiều cao và một cỡ cụ thể. `phu_hop` là nằm trong khoảng, `ngoai_khoang` là bảng có cỡ nhưng chiều cao ngoài khoảng, `khong_co_du_lieu` là bảng thiếu cỡ ấy. Không lọc mất các cỡ khác phù hợp. |

[RiderSize](../../api/app/Services/Rag/RiderSize.php) nhận một chiều cao có đơn vị như `1m7`, `1,7 m`, `1.70m`, `1 mét 70` và `170 cm`. Cả năm cách đều là 170 cm. `1m07` là 107 cm. Có thể bỏ qua một cân nặng kèm kg khi chỉ tra cỡ theo chiều cao. Không dùng cân nặng để kết luận tải trọng. Từ chối số âm, nhiều chiều cao, câu hỏi lẫn cỡ yên, chiều dài khung hoặc nhãn không nhận dạng được. Cách viết bằng chữ, so sánh nhiều xe và câu hỏi chưa chọn mẫu cần lớp phân tích nhu cầu ở giai đoạn sau.

[EvaluateKnowledge](../../api/app/Console/Commands/EvaluateKnowledge.php) báo riêng hạng 1, Hit@4 và số lần trả rỗng đúng. Các đáp án bổ sung trong JSON chỉ được kiểm trên **kết quả xếp hạng 1**. Kết quả này phải đúng cả mã và phiên bản hoặc dấu tư liệu.

- `thong_so` là đối tượng có tên trường và giá trị chính xác, chỉ dùng cho `sp-`.
- `khung` là danh sách nhãn không trùng, không xét thứ tự, chỉ dùng cho `co-`. Ghi `[]` khi đã tra chiều cao ngoài mọi khoảng. Bỏ khóa khi chỉ kiểm tài liệu.
- `khung_hoi` đi cùng `ket_qua_khung_hoi` và `khung`. ML và M/L là một cỡ. Câu cần trả rỗng không mang ba trường này hay thông số.
- Một câu có thể tham gia nhiều chỉ số. Lệnh trả mã lỗi nếu thiếu nguồn trong bốn kết quả, trả nguồn cho câu cần rỗng, sai dữ kiện yêu cầu ở hạng 1 hoặc dữ liệu kiểm thử không hợp lệ. Xem [kết quả và phạm vi phép đo](RAG_KNOWLEDGE_TEST_REPORT.md).

## 2. Biên tập nguồn

| Nguồn | Nội dung được nhập | Người rà trước khi công bố |
| --- | --- | --- |
| 50 FAQ trong [sources.json](../../api/resources/rag/sources.json) | Giỏ, xác nhận giá, hủy, theo dõi đơn, thanh toán, hoàn, địa chỉ và đánh giá | Châu rà nội dung, Công Huy đối chiếu [giỏ](../cart/CART_BUSINESS_RULES.md) và [điều kiện hủy](../../api/app/Services/Orders/OrderLifecycle.php), Quốc kiểm [Stripe](../12-thanh-toan-stripe.md). Một số chức năng như đánh giá còn là yêu cầu trong [bảng kiểm](../07-bang-kiem-yeu-cau.md). Chỉ duyệt khi chức năng trên bản demo đã khớp. |
| 40 hướng dẫn cũng trong `sources.json` | Chọn xe, so sánh, linh kiện, tư thế, sử dụng và bảo dưỡng | Đức Huy rà với [dữ liệu mẫu](../../api/database/seeders/data/catalog.php). Các hướng dẫn do nhóm biên soạn cho demo. |
| `sp-<slug>` từ Laravel | Tên, mô tả, danh mục, hãng và các trường thông số cho phép, một nguồn trên mỗi mẫu hiển thị | Huỳnh và Đức Huy đối chiếu trang sản phẩm. Có 24 mẫu xe, 12 phụ kiện và 5 xe minh họa. Tồn bằng 0 vẫn có thể có mô tả. |
| `co-<slug>` trong `sources.json` | Bảng cỡ đúng mẫu, đơn vị cm, gồm cả hai đầu khoảng | Có 12 bảng Giant, 5 Specialized, 4 Trek và 3 Cannondale. Kiểm lại cỡ 50 của Domane và cỡ 49 của Diverge với Đức Huy trước khi duyệt. |

### Thêm FAQ hay hướng dẫn

Bài `hd-` có thể khai báo thêm `"tham_khao": ["manual", "abc"]`. Dùng từ 1 đến 4 mã khác nhau trong [GuideReferences](../../api/app/Services/Rag/GuideReferences.php). Phải kiểm lại tài liệu khi thay đổi liên kết. URL được ghi vào `metadata.tham_khao`, tham gia dấu nội dung và đi cùng trích dẫn. Không nhập URL thô vào nội dung, từ khóa hay danh sách mã. Các hướng dẫn cũ giữ phiên bản nếu không khai báo trường này. FAQ của cửa hàng đối chiếu bằng [bảng nghiệp vụ](RAG_ARTICLE_REVIEW.md) và không nhận trường liên kết hãng.

[KnowledgeFile](../../api/app/Services/Rag/KnowledgeFile.php) đọc tệp nguồn, tham chiếu, showroom và bộ câu hỏi. Từng tệp tối đa 1 MiB. Trường lặp trong cùng một đối tượng JSON, kể cả khi viết bằng escape Unicode, làm tệp bị từ chối. Cùng một tên trường trong hai đối tượng khác nhau vẫn hợp lệ. Tìm byte được báo lỗi và chỉ giữ giá trị đã đối chiếu. Nếu tệp bị hỏng, hệ thống không sử dụng lại nội dung từ lần đọc trước.

Thêm một phần tử vào mảng JSON của `sources.json`, dùng tiền tố `faq-` hoặc `hd-`. Mã tối đa 100 ký tự, chữ thường không dấu, số và gạch nối. Tiêu đề, từ khóa và nội dung là văn bản thuần. `het_hieu_luc` tùy chọn, theo UTC dạng `YYYY-MM-DD HH:MM:SS`. Giữ nguyên mã khi cập nhật nội dung. Không chép thông tin đơn cụ thể, email, số điện thoại, thông tin đăng nhập, HTML, liên kết ngoài, giá hoặc tồn vào kho.

```json
{
  "ma_nguon": "faq-vi-du",
  "tieu_de": "Vì sao cần kiểm tra lại màu xe trong giỏ?",
  "tu_khoa": "màu sắc biến thể giỏ hàng",
  "noi_dung": "Mỗi dòng trong giỏ ứng với một biến thể. Kiểm tra màu và kích thước trước khi đặt."
}
```

[SourceLibrary](../../api/app/Services/Rag/SourceLibrary.php) chỉ nhận nguồn định sẵn. [KnowledgeText](../../api/app/Services/Rag/KnowledgeText.php) từ chối một số mẫu dữ liệu riêng, giá, tồn và chỉ dẫn bất thường. Bộ lọc này có thể bỏ sót hoặc chặn nhầm. Quản trị viên phải đọc nội dung, từ khóa và kiểm nguồn gốc. Đừng duyệt tự động. Khi chạy bằng image đóng gói, cần dựng lại image chứa tệp mới.

### Thêm bảng cỡ

Khi đã có mã sản phẩm, tìm kiếm nhận một chiều cao rõ đơn vị như `1m65`, `1,65 m` hoặc `165 cm` cùng yêu cầu chọn cỡ. Tên xe, năm và thị trường nêu trong câu cần khớp mẫu được chọn. Truy vấn phức tạp hoặc nhiều số đo có thể trả rỗng để tránh đoán. Để lấy đúng khoảng, dùng `KnowledgeReader::sizeRanges`. Chế độ xem trước bằng Artisan vẫn yêu cầu bảng có tài liệu. Kết quả phản ánh các cỡ khung trong danh mục và chưa kiểm tra tồn.

Tra mã dự kiến ở trường `ma_bang_co` của `rag:audit --json`. Mã thông thường là `co-<slug>`. Khi đường dẫn tĩnh dài hơn 97 ký tự, [KnowledgeCode](../../api/app/Services/Rag/KnowledgeCode.php) tự sinh mã `sp--<dấu SHA-256>` và `co--<dấu SHA-256>` để vừa cột 100 ký tự. Không cắt bớt đường dẫn. Trang sản phẩm và `--product` vẫn dùng slug nguyên gốc. Cả hai mã rút gọn giữ nguyên trên các máy có cùng slug.

Dạng mẫu dưới đây chỉ minh họa cấu trúc cho dữ liệu thử, không dùng làm khuyến nghị thực tế. Thay slug và từng khoảng bằng dữ liệu đã được kiểm tra. Không lấy cỡ của xe cùng hãng áp sang mẫu khác.

```json
{
  "ma_nguon": "co-xe-thu-nghiem",
  "khoang": [
    {"khung": "S", "tu": 155, "den": 165},
    {"khung": "M", "tu": 165, "den": 175}
  ]
}
```

Hệ thống đối chiếu tên khung với biến thể đang bán, chặn khoảng đảo và cỡ lặp. Khi tích hợp, gọi `KnowledgeReader::sizeRanges($productId, $heightCm)`. Kết quả `null` là thiếu bảng hợp lệ. Mảng `khoang_phu_hop` rỗng là ngoài phạm vi. Nếu có hai khoảng như tại 165 cm trong mẫu, hãy hỏi thêm hoặc mời thử xe. Một kết quả duy nhất vẫn cần đối chiếu đúng SKU, ngân sách, màu và tồn hiện tại.

Kiểm tra thứ tự chiều cao trong cùng thang cỡ số hoặc cỡ chữ phổ biến từ XXS đến XXL. M/L và ML được coi là cùng bậc. Khi khung lớn hơn có mốc dưới hoặc trên nhỏ hơn khung nhỏ, chương trình yêu cầu rà lại tài liệu. Nếu hãng dùng thang riêng, giữ nguyên bằng chứng và rà quy tắc trước khi nạp. Không quy đổi cỡ chữ sang cỡ số bằng suy đoán.

### Metadata và tài liệu hãng

Mỗi phiên bản trong `nguon_tri_thuc` có một cột JSON `metadata`. Mã nguồn, số phiên bản, mẫu xe, hạn dùng, người duyệt và ngày duyệt vẫn ở cột riêng. [SourceLibrary](../../api/app/Services/Rag/SourceLibrary.php) tạo metadata từ dữ liệu được phép, không nhận trực tiếp từ yêu cầu HTTP.

| Trường | Cách đọc |
| --- | --- |
| `schema`, `ngon_ngu`, `nguon_goc` | Cấu trúc v1, tiếng Việt. FAQ thuộc `cua_hang`, hướng dẫn thuộc `bien_soan`. Sản phẩm lấy từ `danh_muc` hoặc `minh_hoa`. |
| `tu_khoa` | Từ khóa đã kiểm tra cho FAQ và hướng dẫn, chỉ trả cho quản trị. |
| `slug`, `ten_san_pham`, `thuong_hieu`, `danh_muc`, `thong_so` | Thông tin nhận diện mẫu và thông số được phép. Loại bỏ trường tự do ngoài danh sách, giá và tồn. |
| `xac_minh` | `cho_doi_chieu` khi chưa có căn cứ từ hãng, `da_doi_chieu` khi có hồ sơ hợp lệ, `minh_hoa` với xe showroom. Cả ba trạng thái đều cần quản trị viên duyệt riêng để công khai. |
| `dau_tu_lieu` | Dấu nhận diện dữ liệu để người biên tập đối chiếu trên nhiều máy. Không phụ thuộc ID tự tăng. Chỉ dùng cho tài liệu tham khảo, không dùng làm tham số duyệt. |
| `tai_lieu` | `null` khi thiếu bằng chứng. Khi có, ghi URL trang sản phẩm, phạm vi thị trường, năm mẫu hoặc mã hãng, ngày đối chiếu và hạn nếu có. |
| `tai_lieu.thong_so_hang` | Thông số của đúng bản tham khảo. Khi hiển thị phải kèm thị trường, URL và năm hoặc mã tham chiếu. Nếu chưa có năm thì nêu rõ. Giá và tồn vẫn lấy từ dịch vụ sản phẩm. |

**Phân biệt xác minh và công khai.** Quản trị viên có thể duyệt mô tả nội bộ khi đã kiểm tra đúng với cửa hàng. Không dùng mô tả đó để khẳng định hãng đã xác nhận thông số. Với `minh_hoa`, ghi rõ đây là mẫu showroom khi tích hợp chatbot, không suy ra cấu hình xe thật từ tệp 3D. Bảng cỡ thiếu tài liệu hãng chỉ được xem thử. API duyệt trả 409. Kết quả công khai và trích dẫn có metadata đã lọc, bỏ `dau_tu_lieu` và `tu_khoa`.

**Cách bổ sung tài liệu ở giai đoạn 2.1B**

1. Tìm trang hãng đúng mẫu, đời xe và thị trường. So từng thông số với danh mục. Ghi rõ khác biệt và sửa dữ liệu gốc trước nếu cần. Đối với bảng cỡ, thêm khoảng vào `sources.json` và kiểm xem biến thể tương ứng đang bán. Nếu không có năm hoặc mã tham chiếu hợp lệ cho hãng tương ứng, giữ trạng thái chờ đối chiếu.
2. Từ `CNM-be` chạy đoạn PowerShell sau để lấy dấu của đúng mã. Thay bằng mã `co-...` khi kiểm bảng cỡ. Lệnh báo lỗi đồng bộ nếu còn bản nháp thiếu hoặc đã đổi. Báo cáo vẫn trả dấu hiện tại nếu đầu vào đủ để đối chiếu.

```powershell
$audit = docker compose exec -T api php artisan rag:audit --json | ConvertFrom-Json
$audit.nguon | Where-Object { $_.ma_nguon -eq 'sp-giant-contend-3' }
```

3. Sau khi đối chiếu, thêm hồ sơ vào [references.json](../../api/resources/rag/references.json). Mỗi mã có tối đa một tài liệu chính. Nếu chưa đủ bằng chứng, bỏ qua mã đó và ghi phần còn thiếu vào [bảng đối chiếu](RAG_MANUFACTURER_REVIEW.md). Các trường của hồ sơ được kiểm tra như sau.

| Trường | Điều kiện |
| --- | --- |
| `ma_nguon` | `sp-<slug>` hoặc `co-<slug>`. Hai mã có dấu riêng. |
| `url` | HTTPS có đường dẫn trang tài liệu, đúng tên miền của hãng (Lezyne dùng riêng `ride.lezyne.com`), không chứa tài khoản, tham số hay fragment. Xem [danh sách được phép](../../api/app/Services/Rag/SourceReferences.php). |
| `nam_mau`, `thi_truong` | Giant, Specialized và Cannondale cần năm dạng số nguyên. Hồ sơ Trek và phụ kiện dùng mã, bỏ khóa năm khi hãng chưa công bố. Thị trường có hai chữ in hoa. Riêng Cannondale dùng thêm `INT` cho trang quốc tế. Bảng cỡ phải khớp phiên bản sản phẩm. |
| `ma_hang` | Trek dùng mã cuối đường dẫn, Cannondale dùng mã xe, CamelBak và Giro dùng mã trang, Lezyne dùng phần tên sau `/products/`. Không suy ra màu, mã hàng nội bộ hay năm từ chuỗi này. |
| `url_bo_sung` | Cannondale dùng liên kết dữ liệu cấp cho bộ chọn cỡ. Bảng Specialized ghi đường dẫn ảnh hoặc dữ liệu Metric tương ứng. `url` chính vẫn phải khớp giữa bảng và trang xe. |
| `goi_y_bien_soan` | Hai trường `Cách chọn` và `Cách dùng` cho phụ kiện. Nội dung do nhóm viết, được kiểm dấu và lưu riêng trong metadata, không gộp vào thông số hãng. |
| `ngay_xac_minh` | Ngày đã kiểm bằng mắt, dạng `YYYY-MM-DD` theo UTC, không ở tương lai. |
| `thong_so_hang` | Chỉ thêm vào mã `sp-`. Xe bắt buộc có khung và cỡ bánh khớp biến thể đang bán. Phụ kiện có nhóm trường theo loại bình, mũ, đèn hoặc bơm. Dùng đúng đơn vị oz, lm, mAh, psi cho từng trường. Tên trường phải thuộc danh sách của `SourceReferences`. Với loại hồ sơ này, bảng cỡ dùng cùng URL, đời và thị trường với sản phẩm. |
| `dau_tu_lieu` | Dấu của từng mã, gồm cả nội dung và phiên bản tham khảo khi có thông số hãng. Dấu bảng cỡ phụ thuộc vào dấu sản phẩm. |
| `het_hieu_luc` | Bắt buộc khi có `ma_hang`, tùy chọn với các hồ sơ còn lại. Dùng UTC `YYYY-MM-DD HH:MM:SS`. Bảng cỡ lấy hạn sớm nhất của bảng, hồ sơ bảng và sản phẩm. |

Khi thêm hoặc đổi `thong_so_hang`, biên tập trên bản thử riêng. Để chuỗi rỗng ở `dau_tu_lieu` của hồ sơ đang kiểm, chạy lại lệnh ở bước 2. Lúc này lệnh báo sai dấu là đúng. Kiểm từng giá trị trên trang gốc rồi điền dấu trả về cho đúng mã. Kiểm lại cả mã sản phẩm và mã cỡ trước khi nhập. Nếu dữ liệu không hợp lệ và báo cáo không trả dấu, sửa nguồn trước. Không tự động sao chép dấu cho tất cả hồ sơ.

4. Kiểm đầu vào, nhập và xem lại nguồn. Nếu dùng image đóng gói, dựng lại image chứa JSON mới trước khi kiểm. Kiểm tra tự động chỉ xác nhận cấu trúc và sự nhất quán. Laravel không tải URL để đọc hoặc xác thực nội dung. Người duyệt cần mở trang hãng trước khi xác nhận.

```powershell
docker compose exec api php artisan rag:index --source=sp-giant-contend-3 --dry-run
docker compose exec api php artisan rag:index --source=sp-giant-contend-3
docker compose exec api php artisan rag:audit
```

5. Khi dấu sai, kiểm lại thay đổi thay vì chỉ chép dấu mới. Một tài liệu sai hoặc hết hạn khiến nguồn đó ngừng được sử dụng. Nếu cần bỏ tham chiếu, gỡ hồ sơ khỏi JSON, nhập lại và duyệt bản mới theo đúng trạng thái. Không thay thế bằng nguồn từ xe có tên gần giống.

### Đọc kết quả kiểm tra và xử lý khi đồng bộ

- `rag:audit` chỉ đọc. `dau_vao` đếm mã hiện có, `da_luu` đếm mã khác nhau kể cả mã cũ. `cong_khai_hop_le` chỉ đếm nguồn đã duyệt mà bộ đọc còn chấp nhận. `ban_moi_nhat_cong_khai` đếm mã trong danh sách có đúng bản mới nhất đang phục vụ. Một FAQ có thể còn bản v1 được duyệt khi v2 đang chờ. So `phien_ban_cong_khai` với `phien_ban` trong JSON.
- Mã thoát 1 khi thiếu nguồn, nội dung không khớp, cần nâng cấp hoặc lỗi tham chiếu. Kiểm tra mục `loi` và `nguon` trong JSON. Với `thieu`, `lech` hoặc `can_nang_cap`, kiểm đầu vào rồi chạy `rag:index`. Nếu sai hạn, trùng mã, trùng tiêu đề chuẩn hóa hay sai tài liệu, sửa đầu vào trước.
- Chế độ mặc định cho phép cảnh báo. `ngoai_danh_sach` đếm cả lịch sử đã thu hồi. Chỉ mã ngoài danh sách còn bật mới phát cảnh báo này. Rà thêm các nguồn trùng nội dung và thiếu thông số.
- `thieu_bang_co` đếm xe thuộc cây `xe-dap` hoặc có biến thể khai báo khung, loại trừ mẫu minh họa. Bảng chưa đối chiếu, sai hoặc hết hạn vẫn tính là thiếu. `bang_co_thieu_khung` đếm bảng có tài liệu hợp lệ nhưng thiếu ít nhất một cỡ đang bán. Số này và `bang_co_da_doi_chieu` đo đầu vào. Cần kiểm riêng trạng thái duyệt. Không điền chiều cao giả để hết cảnh báo.
- Với bản nháp cũ chưa từng duyệt, chương trình đối chiếu dấu cũ, đường dẫn, từng đoạn và vector trước khi bổ sung metadata tại chỗ. ID và phiên bản giữ nguyên, `dau_noi_dung` thay đổi. Bắt buộc tải lại màn duyệt. Khi nội dung khác hoặc phiên bản đã được duyệt, nhập tạo bản nháp mới nếu cần. Lịch sử cũ được giữ. Mô tả sản phẩm đã duyệt trước khi có metadata cần nhập lại và duyệt phiên bản mới. FAQ và hướng dẫn đã duyệt vẫn được đọc nếu còn nguyên vẹn.
- Kiểm tra `docker compose ps scheduler`, `docker compose exec api php artisan schedule:list` và `docker compose logs --tail 40 scheduler`. Chủ động đồng bộ ngay bằng `docker compose exec api php artisan rag:index --catalog`. Nếu scheduler không chạy, các bản đang công khai vẫn được kiểm lại mỗi lần đọc. Thay đổi giá hoặc tồn không cần lập chỉ mục.

### Kiểm tra trước khi dùng toàn bộ kho

```powershell
docker compose exec -T api php artisan rag:audit
docker compose exec -T api php artisan rag:audit --strict
$result = docker compose exec -T api php artisan rag:audit --strict --json | ConvertFrom-Json
$result.san_sang
$result.tong
$result.nguon | Where-Object { $_.trang_thai -ne 'da_duyet' }
```

`--strict` trả mã 1 khi `san_sang` là `false`. Muốn đạt cần có ít nhất một nguồn đầu vào, không có lỗi hay cảnh báo, mọi phiên bản mới nhất đều đã được duyệt và đọc được, mọi sản phẩm ngoài showroom có tài liệu đối chiếu. Bộ kiểm tra này đánh giá toàn danh sách hiện có. Người quản trị vẫn có thể duyệt riêng từng nguồn đủ căn cứ. Chỉ số này chưa đánh giá chất lượng câu trả lời AI hoặc mức độ bao phủ tất cả câu hỏi của khách.

Nếu `sources.json` sai cấu trúc, `rag:index --catalog` tiếp tục xử lý các mẫu độc lập từ MySQL, bỏ qua bảng cỡ không đọc được và trả mã lỗi. Lịch tự động ghi thông báo khi chạy thất bại. Sửa tệp, kiểm `rag:index --dry-run` rồi chạy `rag:index` và `rag:audit`. Nếu `references.json` hỏng, không bỏ qua việc kiểm nguồn tham khảo để nhập sản phẩm.

## 3. Duyệt và thu hồi

Trước khi duyệt, đọc [quy trình 3.2B](RAG_RELEASE_32.md) qua `rag:audit --review`. Ví dụ thao tác bên dưới dùng `faq-huy-don` để minh họa, vẫn cần người phụ trách xác minh. Khi đổi bài, chạy `docker compose exec api php artisan rag:index --source=faq-huy-don` để nạp nháp và xem ID sau dấu `#`.

Dùng Postman với phiên đăng nhập quản trị của shop, cùng cookie, `Origin`, `Accept: application/json` và `X-XSRF-TOKEN` theo [hướng dẫn đăng nhập](../08-hop-dong-api.md). Với token Sanctum, tài khoản admin cần quyền `knowledge:review`. URL gốc trên máy phát triển là `http://localhost:8080/api/v1`.

| Phương thức và đường dẫn | Kết quả |
| --- | --- |
| `GET /admin/knowledge?page=1` | Danh sách mới nhất trước, 25 phiên bản mỗi trang |
| `GET /admin/knowledge/{id}` | Xem đoạn gốc, từ khóa đã chuẩn hóa, mẫu, hạn, `dau_noi_dung` và khuyến nghị nội bộ `ra_soat` |
| `POST /admin/knowledge/release` | [Duyệt danh sách phiên bản](RAG_RELEASE_32.md#hợp-đồng-api) đã chọn. Kiểm từng mã trong một giao dịch. Sai một mã sẽ hoàn tác cả đợt |
| `POST /admin/knowledge/{id}/publish` | Chỉ duyệt nháp mới nhất còn hạn và khớp phiếu `de_nghi_duyet`. Ghi người duyệt từ phiên. Bản cũ ngừng dùng trong cùng giao dịch |
| `GET /chat/knowledge/{ma_nguon}/{phien_ban}` | Khách đọc đúng phiên bản công khai. Nháp, hết hạn, ẩn, thu hồi hoặc thay phiên bản trả 404 |
| `POST /admin/knowledge/{id}/revoke` | Ngừng công khai bản đang dùng. Các trích dẫn cũ phải được kiểm tra lại |

Hai thao tác `publish` và `revoke` theo ID dùng JSON `{"dau_noi_dung":"<sao chép đủ 64 ký tự từ GET chi tiết>" }`. Đường dẫn quản trị dùng ID bản ghi, còn đường đọc công khai dùng mã nguồn và số phiên bản. Ví dụ `GET /chat/knowledge/faq-huy-don/1`. Với 401, đăng nhập lại. Với 403, kiểm tra tài khoản, vai trò và quyền. Với 422, kiểm dữ liệu gửi. Với 409, tải lại đúng bản và đối chiếu thay đổi trước khi quyết định. Sau khi thu hồi, chạy lại lệnh với nội dung y hệt sẽ giữ bản đã thu hồi. Để xuất bản lại, biên tập nguồn, tạo bản mới và duyệt lại.

### Khi dữ liệu thay đổi

- Muốn xin duyệt lại nội dung đã thu hồi mà vẫn giữ nguyên văn bản, chạy `docker compose exec api php artisan rag:index --source=faq-huy-don --redraft`. Chỉ dùng cho một mã có phiên bản mới nhất đã thu hồi. Lệnh tạo bản nháp mới, cần duyệt lại theo ID mới, không kết hợp với `--queue`, `--catalog` hay `--dry-run`. Đồng bộ định kỳ không tự thực hiện bước này.
- Khi đổi slug, cập nhật cả mã bảng cỡ và mã tham chiếu. Sau khi đối chiếu, duyệt lại mô tả và bảng cỡ riêng. Phê duyệt sẽ tắt bản cũ của đúng mẫu và đúng loại nguồn trong cùng giao dịch. Duyệt mô tả không thay đổi trạng thái duyệt của bảng cỡ. Khi tích hợp trích dẫn, dùng chuỗi mã đoạn chính xác mà API trả về, không đệm số 0 hoặc chuyển sang số thực.

- Đổi giá hoặc số lượng ở SKU không tạo bản tri thức mới. Lấy giá và tồn trực tiếp từ MySQL ở bước lọc SKU. Đơn cá nhân cần tra tại Laravel sau kiểm tra chủ sở hữu. Kho không đọc lịch sử chat, đơn, khách hàng hay đánh giá tự do để làm nguồn.
- Sau khi đổi mô tả hoặc thuộc tính công khai, chạy lại `rag:index`. Bản mô tả không còn khớp hoặc sản phẩm bị ẩn sẽ bị loại khi tra cứu. Đổi slug thì rà lại mã bảng cỡ và liên kết. Khóa ngoại từ nguồn tới sản phẩm có thể chặn xóa vật lý. Dùng trạng thái ngừng bán khi có lịch sử liên quan.
- Với FAQ và hướng dẫn, bản đã duyệt vẫn phục vụ đến khi thay bản, thu hồi hoặc hết hạn. **Xóa khỏi JSON không thu hồi bản đã công bố.** Khi chính sách sai, thu hồi qua API ngay rồi sửa nội dung.
- Khi dịch vụ `scheduler` đang chạy, [lịch Laravel](../../api/routes/console.php) gọi `rag:index --catalog --quiet` mỗi 5 phút với khóa chống chạy chồng trong 15 phút. Lệnh chỉ xử lý sản phẩm đang hiển thị và bảng cỡ tương ứng, chạy trực tiếp trong tiến trình lịch. FAQ và hướng dẫn cần nhập riêng khi chỉnh sửa. Nếu muốn chủ động giao một nguồn cho hàng đợi và dùng `QUEUE_CONNECTION=database`, lệnh dưới chỉ lấy việc ở `rag-index`.

```powershell
docker compose exec api php artisan rag:index --source=sp-giant-escape-3 --queue
docker compose exec api php artisan queue:work database --queue=rag-index --stop-when-empty
```

## 4. Tích hợp với chatbot sau giai đoạn này

Trước khi gắn trích dẫn, gọi `KnowledgeReader::resolve` với đúng mã nguồn, phiên bản và ID đoạn. Bộ đọc kiểm tra lại trạng thái sau khi đã đọc các đoạn. Nếu nguồn bị rút, bị thay thế hoặc hết hạn trong lúc chờ, bỏ trích dẫn và các ý liên quan. Khi duyệt, nếu bản nháp hết hạn trong lúc kiểm nội dung, API trả 409 và giao dịch giữ nguyên bản đã duyệt trước đó.

Với giao dịch MySQL đang mở, Laravel kiểm tra lại mẫu, hãng, danh mục cha, khung đang bán và dữ liệu phân loại xe 3D bằng các truy vấn đọc có khóa chia sẻ. Giữ giao dịch ngắn. Đóng giao dịch trước khi gọi dịch vụ AI hoặc chờ người dùng. Sau khi sinh câu trả lời phải kiểm lại căn cứ vì dữ liệu vẫn có thể thay đổi sau lần đọc cuối.

Khi nhiều đoạn lặp chiếm ưu thế, bộ xếp hạng xét tiếp các ứng viên trong phạm vi 32 đoạn ban đầu để tìm thêm nguồn khác. Giới hạn cuối vẫn là tối đa hai đoạn mỗi nguồn và bốn đoạn cho một truy vấn. Một tài liệu ngoài danh sách 32 ứng viên vẫn có thể bị bỏ sót.

[SourceImporter](../../api/app/Services/Rag/SourceImporter.php) khóa theo mã, kiểm dấu nội dung và toàn bộ đoạn trước khi ghi. FAQ giữ nguyên câu hỏi ở tiêu đề và câu trả lời trong một đoạn. Bảng cỡ luôn giữ nguyên. Hướng dẫn dài tách theo câu với tối đa 1.000 ký tự gồm tiêu đề, lặp câu cuối tối đa 160 ký tự nếu đủ chỗ. Lỗi giữa lượt ghi sẽ hoàn tác toàn bộ phiên bản của nguồn đó.

Với câu hỏi có mẫu và trường thông số hoặc cỡ, [KnowledgeSearch](../../api/app/Services/Rag/KnowledgeSearch.php) tra trực tiếp nguồn của mẫu qua [KnowledgeReader](../../api/app/Services/Rag/KnowledgeReader.php). Nếu không đủ bằng chứng, dừng truy hồi để tránh lấy một đoạn chỉ giống từ khóa. Các câu còn lại dùng FULLTEXT MySQL để xếp tối đa 32 ứng viên trong phạm vi đã chọn. Sau khi chuẩn hóa tiếng Việt và bỏ từ đệm, cần khớp ít nhất 60% từ khác nhau, tối thiểu hai từ nếu câu còn từ hai từ trở lên. Khi chưa chọn mẫu, [ArticleQuestion](../../api/app/Services/Rag/ArticleQuestion.php) chuẩn hóa một số từ viết tắt và lỗi gõ, kiểm tra chủ đề và loại câu hỏi cần thông tin riêng hoặc chính sách chưa có. Nếu điểm FULLTEXT bằng nhau, truy vấn bài viết ưu tiên số từ khớp nguyên vẹn trong tối đa 16 từ đầu trước khi giới hạn 32 ứng viên. [LocalIndex](../../api/app/Services/Rag/LocalIndex.php) tạo vector đếm từ và cặp từ 1.536 chiều theo `vi-word-bigram-v1`. Thuật toán gộp thứ hạng FULLTEXT và cosine bằng RRF với hệ số 60. Riêng FAQ và hướng dẫn được cộng điểm theo độ phủ từ, số từ khớp ở tiêu đề và từ khóa, cùng số cặp từ liền nhau sau khi bỏ từ đệm. Sau khi đối chiếu lại nguồn, giữ tối đa 4 đoạn và tối đa 2 đoạn mỗi nguồn.

Đây là truy hồi theo từ vựng. Câu diễn đạt khác xa từ ngữ trong tài liệu có thể bị bỏ sót. Khi ghép Gemini sau này, tạo chỉ mục riêng cho đúng model, kiểm số chiều, nạp lại và đánh giá trước khi đổi cách tìm. Tránh so sánh hai loại vector với nhau. Lệnh `rag:embed` cũ dùng dịch vụ riêng, không tham gia các bước ở đây.

```php
$hits = app(\App\Services\Rag\KnowledgeSearch::class)->search('đi học trong thành phố', 'huong_dan');
foreach ($hits as $hit) {
    $citation = app(\App\Services\Rag\KnowledgeReader::class)->resolve(
        $hit['ma_nguon'], $hit['phien_ban'], $hit['ma_doan']
    );
    // Nếu null, bỏ nhận định phụ thuộc vào đoạn này và truy hồi lại nếu cần.
}
```

Nên kiểm tra lại ngay trước khi trả tin. Với sản phẩm, truyền ID mẫu ở tham số thứ ba của `search`. Tham số thứ hai có thể là `null` để phân biệt thông số và cỡ, hoặc chỉ định `'san_pham'` hay `'bang_co'` khi đã biết loại. Không đưa thẳng kết quả xem trước vào ngữ cảnh. Không có nguồn phù hợp thì hỏi lại, nêu rõ phần thiếu hoặc chuyển nhân viên.
