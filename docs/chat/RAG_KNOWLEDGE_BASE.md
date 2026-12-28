# Kho tri thức của trợ lý xe đạp

**Giai đoạn 2 · BE-TK-2** · [Kết quả kiểm thử](RAG_KNOWLEDGE_TEST_REPORT.md) · [Thiết kế RAG](../06-chatbot-rag.md) · [Phiên và tin nhắn](CHAT_API_DOCUMENTATION.md)

Kho trả về đoạn văn kèm mã nguồn, phiên bản, mã đoạn và đường dẫn. Mọi thao tác bên dưới chạy cục bộ, kể cả khi `RAG_ENABLED=false`. Giữ nguyên khóa AI để trống. Năm API phiên và tin nhắn vẫn hoạt động như giai đoạn 1. Tin nhắn mới chưa tự kích hoạt tìm kiếm hay sinh câu trả lời.

## 1. Thử trong Docker

Mở PowerShell tại thư mục `CNM-be`. Nếu container đang chạy với [Docker development](../../README.md) và đã có 36 sản phẩm, bắt đầu từ `rag:index --dry-run`. Nếu mới lấy code và dùng image đóng gói, chạy `docker compose up -d --build`. Để có danh mục mẫu trên máy mới, làm theo [hướng dẫn nạp dữ liệu](../13-du-lieu-mau.md#nap). Hai bảng [nguon_tri_thuc và doan_tri_thuc](../../database/mysql/02-rag.sql) đã có từ đầu dự án. Không chạy lại SQL khởi tạo trên DB đang dùng.

```powershell
docker compose exec api php artisan rag:index --dry-run
docker compose exec api php artisan rag:index
docker compose exec api php artisan rag:search "Đi học trong thành phố nên chọn xe nào?" --preview
docker compose exec api php artisan rag:search "Xe này phù hợp đi học không?" --product=giant-escape-3 --preview
docker compose exec api php artisan rag:search "Shop cho đổi trả trong mấy ngày?" --preview
docker compose exec api php artisan rag:evaluate --preview
```

- Lệnh đầu chỉ kiểm tra. Lệnh thứ hai ghi bản nháp. Với danh mục mẫu chưa sửa, dự kiến 50 nguồn. Chạy lại với cùng dữ liệu tạo thêm 0 bản. Khi có lỗi, lệnh trả mã khác 0 và chỉ ra mã nguồn cần biên tập. Mỗi nguồn có giao dịch riêng.
- `--preview` dành cho người vận hành xem trước bản mới nhất, kể cả nháp. Bỏ cờ để chỉ lấy bản công khai. Nếu chưa duyệt, kết quả rỗng là đúng. Trong ví dụ trên, hai câu đầu cần tìm `hd-do-thi` và `sp-giant-escape-3`. Câu đổi trả cần trả rỗng vì nhóm chưa cung cấp chính sách.
- `--product` nhận slug đang hiển thị. Thiếu slug thì chỉ tìm FAQ và hướng dẫn. Dùng `--type=faq`, `--type=huong_dan` hoặc khi đã chọn mẫu dùng `--type=san_pham`, `--type=bang_co`. Với nhu cầu so sánh, truy hồi riêng từng mẫu.
- `rag:evaluate` đối chiếu 20 câu trong [tập phát triển](../../api/resources/rag/development.json) với đúng mã và phiên bản của dữ liệu demo. Mẫu bị ẩn, đổi phiên bản hoặc chưa được duyệt có thể khiến phép đo khác đi. Không đổi đáp án chỉ để tăng điểm.

## 2. Biên tập nguồn

| Nguồn | Nội dung được nhập | Người rà trước khi công bố |
| --- | --- | --- |
| 8 FAQ trong [sources.json](../../api/resources/rag/sources.json) | Giỏ, xác nhận giá, hủy, theo dõi đơn, thanh toán, hoàn, địa chỉ và đánh giá | Châu rà nội dung, Công Huy đối chiếu [giỏ](../cart/CART_BUSINESS_RULES.md) và [điều kiện hủy](../../api/app/Services/Orders/OrderLifecycle.php), Quốc kiểm [Stripe](../12-thanh-toan-stripe.md). Một số chức năng như đánh giá còn là yêu cầu trong [bảng kiểm](../07-bang-kiem-yeu-cau.md). Chỉ duyệt khi chức năng trên bản demo đã khớp. |
| 6 hướng dẫn cũng trong `sources.json` | Đô thị, địa hình, đường trường, gravel, chọn cỡ và phụ kiện | Đức Huy rà với [dữ liệu mẫu](../../api/database/seeders/data/catalog.php). Các hướng dẫn do nhóm biên soạn cho demo. |
| `sp-<slug>` từ Laravel | Tên, mô tả, danh mục, hãng và các trường thông số cho phép, một nguồn trên mỗi mẫu hiển thị | Huỳnh và Đức Huy đối chiếu trang sản phẩm. 36 mẫu gồm xe và phụ kiện. Tồn bằng 0 vẫn có thể có mô tả. |
| `co-<slug>` trong `sources.json` | Bảng cỡ đúng mẫu, đơn vị cm, gồm cả hai đầu khoảng | Đức Huy cung cấp thông tin được xác minh theo phiên bản xe. Chưa có bảng chính thức nên chưa nạp bảng cỡ demo vào DB người dùng. |

### Thêm FAQ hay hướng dẫn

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

## 3. Duyệt và thu hồi

Ví dụ sau dùng `faq-huy-don`. Sau khi chỉnh nội dung, chạy `docker compose exec api php artisan rag:index --source=faq-huy-don`. Ghi số ID sau dấu `#` để mở đúng bản. Lệnh không tự công bố.

Dùng Postman với phiên đăng nhập quản trị của shop, cùng cookie, `Origin`, `Accept: application/json` và `X-XSRF-TOKEN` theo [hướng dẫn đăng nhập](../08-hop-dong-api.md). Với token Sanctum, tài khoản admin cần quyền `knowledge:review`. URL gốc trên máy phát triển là `http://localhost:8080/api/v1`.

| Phương thức và đường dẫn | Kết quả |
| --- | --- |
| `GET /admin/knowledge?page=1` | Danh sách mới nhất trước, 25 phiên bản mỗi trang |
| `GET /admin/knowledge/{id}` | Xem đoạn gốc, từ khóa đã chuẩn hóa, mẫu, hạn, đường dẫn và `dau_noi_dung` |
| `POST /admin/knowledge/{id}/publish` | Duyệt đúng nháp mới nhất còn hạn. Ghi người duyệt từ phiên. Bản cũ ngừng dùng trong cùng giao dịch |
| `GET /chat/knowledge/{ma_nguon}/{phien_ban}` | Khách đọc đúng phiên bản công khai. Nháp, hết hạn, ẩn, thu hồi hoặc thay phiên bản trả 404 |
| `POST /admin/knowledge/{id}/revoke` | Ngừng công khai bản đang dùng. Các trích dẫn cũ phải được kiểm tra lại |

Cả hai POST dùng JSON `{"dau_noi_dung":"<sao chép đủ 64 ký tự từ GET chi tiết>" }`. Đường dẫn quản trị dùng ID bản ghi, còn đường đọc công khai dùng mã nguồn và số phiên bản. Ví dụ `GET /chat/knowledge/faq-huy-don/1`. Với 401, đăng nhập lại. Với 403, kiểm tra tài khoản, vai trò và quyền. Với 422, kiểm dữ liệu gửi. Với 409, tải lại đúng bản và đối chiếu thay đổi trước khi quyết định. Sau khi thu hồi, chạy lại lệnh với nội dung y hệt sẽ giữ bản đã thu hồi. Để xuất bản lại, biên tập nguồn, tạo bản mới và duyệt lại.

### Khi dữ liệu thay đổi

- Đổi giá hoặc số lượng ở SKU không tạo bản tri thức mới. Lấy giá và tồn trực tiếp từ MySQL ở bước lọc SKU. Đơn cá nhân cần tra tại Laravel sau kiểm tra chủ sở hữu. Kho không đọc lịch sử chat, đơn, khách hàng hay đánh giá tự do để làm nguồn.
- Sau khi đổi mô tả hoặc thuộc tính công khai, chạy lại `rag:index`. Bản mô tả không còn khớp hoặc sản phẩm bị ẩn sẽ bị loại khi tra cứu. Đổi slug thì rà lại mã bảng cỡ và liên kết. Khóa ngoại từ nguồn tới sản phẩm có thể chặn xóa vật lý. Dùng trạng thái ngừng bán khi có lịch sử liên quan.
- Với FAQ và hướng dẫn, bản đã duyệt vẫn phục vụ đến khi thay bản, thu hồi hoặc hết hạn. **Xóa khỏi JSON không thu hồi bản đã công bố.** Khi chính sách sai, thu hồi qua API ngay rồi sửa nội dung.
- Chưa có lịch tự động nhập khi sửa sản phẩm. Có thể chạy trực tiếp hoặc đưa việc vào hàng đợi riêng. Khi dùng `QUEUE_CONNECTION=database`, lệnh dưới chỉ lấy việc ở `rag-index`.

```powershell
docker compose exec api php artisan rag:index --source=sp-giant-escape-3 --queue
docker compose exec api php artisan queue:work database --queue=rag-index --stop-when-empty
```

## 4. Tích hợp với chatbot sau giai đoạn này

[SourceImporter](../../api/app/Services/Rag/SourceImporter.php) khóa theo mã, kiểm dấu nội dung và toàn bộ đoạn trước khi ghi. FAQ giữ nguyên câu hỏi ở tiêu đề và câu trả lời trong một đoạn. Bảng cỡ luôn giữ nguyên. Hướng dẫn dài tách theo câu với tối đa 1.000 ký tự gồm tiêu đề, lặp câu cuối tối đa 160 ký tự nếu đủ chỗ. Lỗi giữa lượt ghi sẽ hoàn tác toàn bộ phiên bản của nguồn đó.

[KnowledgeSearch](../../api/app/Services/Rag/KnowledgeSearch.php) dùng FULLTEXT MySQL để xếp tối đa 32 ứng viên trong phạm vi đã chọn. Sau khi chuẩn hóa tiếng Việt và bỏ từ đệm, cần khớp ít nhất 60% từ khác nhau, tối thiểu hai từ nếu câu còn từ hai từ trở lên. Các cụm dễ nhầm như “đổi trả” cần xuất hiện nguyên cụm. [LocalIndex](../../api/app/Services/Rag/LocalIndex.php) tạo vector đếm từ và cặp từ 1.536 chiều theo `vi-word-bigram-v1`. Thuật toán gộp thứ hạng FULLTEXT và cosine bằng RRF với hệ số 60. Sau khi đối chiếu lại nguồn, giữ tối đa 4 đoạn và tối đa 2 đoạn mỗi nguồn.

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

Nên kiểm tra lại ngay trước khi trả tin. Với sản phẩm, truyền `'san_pham'` và ID mẫu ở tham số thứ ba của `search`. Không đưa thẳng kết quả xem trước vào ngữ cảnh. Không có nguồn phù hợp thì hỏi lại, nêu rõ phần thiếu hoặc chuyển nhân viên.
