# Giai đoạn 3 đến 3.1E · Tư vấn theo danh mục VELO7

[3.1E](CHAT_RETRIEVAL_31E.md) dùng chung cách đọc chiều cao cho bộ lọc và tra bảng. “Cao mét bảy tư vấn xe đi học” giữ 170 cm, “cao mét bảy tư đi học” là 174 cm. Trường hợp nhiều chiều cao phải hỏi lại. Chỉ tra được cỡ khi bảng tương ứng đủ điều kiện đọc.

Ngày 29/12/2026 · Trần Văn Thọ Khang · [Hợp đồng API](CHAT_API_DOCUMENTATION.md) · [Kiểm thử](../../api/tests/Feature/ShoppingAdviceTest.php) · [Kho tri thức](RAG_KNOWLEDGE_BASE.md)

## 1. Chạy thử trên máy của nhóm

Từ thư mục `CNM-be`, dùng Docker theo [README](../../README.md). Khi máy đã có catalog, giữ nguyên volume MySQL. Máy mới theo [hướng dẫn nạp dữ liệu](../13-du-lieu-mau.md) trước khi so sánh kết quả. Nếu dùng image đóng gói cần build lại khi lấy code mới.

```powershell
docker compose exec api php artisan migrate:status
docker compose exec api php artisan migrate
docker compose exec api php artisan chat:advise "Tìm xe đi học dưới 7 triệu màu đen khung M bánh 27.5"
docker compose exec api php artisan chat:advise "So sánh Trek FX 2 với Giant Escape 3" --json
docker compose exec api php artisan chat:advise "Xe đạp 3D dưới 7 triệu"
docker compose exec api php artisan chat:advise "GES3-A-S"
docker compose exec api php artisan chat:advise "Đi học dưới 7 củ, ko thích màu đen"
docker compose exec api php artisan chat:advise "Đi học dưới 18 triệu, thích xe màu đỏ, ưu tiên Trek" --json
docker compose exec api php artisan chat:advise "Đi học cao mét bảy, dưới 10 triệu, ưu tiên màu đen và thích khung nhôm" --preview
```

Chạy `migrate` một lần khi có migration đang chờ trên DB local. [Migration mới](../../api/database/migrations/2026_12_29_000001_add_advice_to_chat_messages.php) thêm cột JSON cho phép NULL vào bảng tin nhắn. CLI chạy từng câu độc lập, đọc dữ liệu tại thời điểm gọi, không tạo phiên và không có tài khoản tra đơn.

Với dữ liệu mẫu ban đầu, câu thứ nhất trả Đi Học 01 mã `DH01-DEN-M-275`, giá 6.400.000 ₫. Hai xe 3D dưới 7 triệu là Đi Học 01 và City S1 Classic. SKU `GES3-A-S` hết hàng, khác với `GES3-A-M` còn bán. Nếu số liệu khác, đối chiếu giá và tồn hiện tại của chính SKU trước khi kết luận có lỗi.

### Kiểm tra bảng cỡ

```powershell
docker compose exec api php artisan chat:advise "Cao 1m70, muốn đi học, dưới 10 triệu, thích màu đen"
docker compose exec api php artisan chat:advise "Cao 1m70, muốn đi học, dưới 10 triệu, thích màu đen" --preview --json
```

Khi chưa có bảng đã duyệt, câu đầu trả `thieu_nguon`. Với kho 155 bản nháp đúng phiên bản, câu hai tìm ra Giant Escape 3 khung M. Chiều cao này nằm trong hai khoảng S và M. Khung S màu đen đang hết hàng. Thẻ phân biệt cỡ tham khảo và cấu hình mua được. Mẫu showroom không được mượn bảng cỡ của xe khác.

Nếu chưa có bản nháp, làm theo [quy trình nhập và duyệt](RAG_KNOWLEDGE_BASE.md). Chỉ bật `--preview` trong Artisan để đối chiếu. API từ chối trường xem trước. Không duyệt tự động để vượt qua kiểm thử. Thông số nhà sản xuất, năm và thị trường vẫn cần người phụ trách đối chiếu với cấu hình bán thực tế.

### Hỏi tiếp về chiều cao và màu xe khi thiếu bảng cỡ

Mở một cuộc trò chuyện mới tại [Tư vấn](http://localhost:5173/tu-van) với dữ liệu mẫu của nhóm. Gửi từng câu trong cùng phiên.

| Câu hỏi | Kết quả cần kiểm tra |
| --- | --- |
| Đi học dưới 7 triệu | Hai thẻ Đi Học 01 và City S1 Classic nếu đúng các SKU mẫu còn hàng. |
| Tôi cao 1m75, tôi nên đi xe nào? | Giữ mức dưới 7 triệu và mục đích đi học. Giải thích vì sao cần thử xe. Không khẳng định cỡ M hay S vừa người cao 175 cm. |
| Tôi là học sinh, tôi muốn có một chiếc xe đẹp để đi học | Nêu màu từ danh mục, phân biệt mẫu minh họa và hỏi khách thích đen hay xanh nhạt. |
| Tôi thích màu đen | Tập trung vào Đi Học 01 và giữ cảnh báo về cỡ khung. |
| Tối đa 9 triệu | Chỉ đổi mức giá khi khách yêu cầu. Với bảng cỡ Giant Escape 3 đã duyệt và cấu hình còn bán, kiểm tra thẻ GES3-A-M và nguồn. |

Ở các lượt thiếu bảng cỡ, [SizeGuidance](../../api/app/Services/Chat/SizeGuidance.php) chỉ mô tả nhãn khung và màu để tham khảo. Phản hồi vẫn là `thieu_nguon`, trường `san_pham` và `nguon` rỗng. Khung đã có bảng nhưng nằm ngoài khoảng chiều cao sẽ bị loại khỏi phần mô tả. Khi tải lại lịch sử hoặc gửi lại cùng mã, máy chủ kiểm tra các SKU được nhắc qua `doi_chieu_khung` trong metadata nội bộ. Nếu SKU bị ẩn, hết hàng hoặc thay đổi giá, máy chủ ẩn mô tả cũ. Xem [kiểm thử hội thoại](../../api/tests/Feature/ConversationSizeGuidanceTest.php).

### 7A.1 · Kiểm tra ngân sách và phương án thay thế

1. Thử ba câu đầu của bảng trên. Chọn **Chiếc thứ hai** bằng cách nhập tin nhắn. Với dữ liệu mẫu chưa thay đổi, kết quả phải là City S1 Classic. Hỏi tiếp về độ vừa vẫn cần nguồn cho đúng mẫu và khung.
2. Gửi **Xem lại danh sách**, rồi **Xem xe ngoài ngân sách**. Máy chủ tìm phương án rẻ nhất bên ngoài giới hạn bằng bản sao bộ lọc. Các điều kiện bắt buộc khác như chiều cao, màu, hãng, mục đích và tồn kho vẫn áp dụng. Chỉ nhận xe có khung nằm trong khoảng của nguồn đã duyệt nếu khách khai chiều cao.
3. Với bảng cỡ Giant Escape 3 đang hoạt động và SKU GES3-A-M còn giá 8.490.000 ₫, phản hồi ghi chênh 1.490.000 ₫. Kiểm tra `bo_loc.gia_den` vẫn là 7000000 và `gom_gia_den` vẫn là false. Giá đúng mốc “dưới” nằm ngoài khoảng, chênh 0 ₫. Giá đúng mốc “tối đa” nằm trong khoảng.
4. Gửi **Giữ ngân sách** để tra lại trong mức cũ. Muốn đổi mức, gửi tổng mới như **Tối đa 8.490.000 ₫**. Khi không có xe đáp ứng, thử bỏ một điều kiện như **Bỏ lọc màu**. Kiểm tra chiều cao và giới hạn giá không đổi.
5. Thu hồi bảng cỡ trong môi trường thử hoặc thay đổi giá SKU rồi đọc lại hội thoại. Giá chênh đã cũ và đề xuất hết hiệu lực phải biến mất. Nếu khách đã xóa bộ nhớ, tin nhắn vẫn còn nhưng các nút đổi mức phải ẩn.

[Kiểm thử tự động](../../api/tests/Feature/ConversationBudgetTest.php) chạy trên MySQL thử riêng. Từ `CNM-be` chạy `docker compose -f compose.cart-test.yaml run --rm api php artisan test --filter=ConversationBudgetTest`. Xem thêm [các trường API](CHAT_API_DOCUMENTATION.md#7a1--xe-cần-thử-và-phương-án-ngoài-ngân-sách).

## 2. Cách xử lý một lượt

1. [CatalogAdvisor](../../api/app/Services/Chat/CatalogAdvisor.php) tách thao tác tài khoản, tra đơn, từ chối yêu cầu chưa hỗ trợ và chuyển nhu cầu mua hàng sang bộ lọc. Luồng này dùng quy tắc tiếng Việt, chưa gọi mô hình, embedding hay API ngoài.
2. [CatalogVocabulary](../../api/app/Services/Chat/CatalogVocabulary.php) chuẩn hóa Unicode, phân biệt đèn với đen, tra hãng và tên mẫu từ danh mục công khai. Tên rút gọn phải xác định duy nhất một mẫu. Tách tên xe và mã trước khi đọc các con số.
3. [ShoppingNeeds](../../api/app/Services/Chat/ShoppingNeeds.php) và [ShoppingBudget](../../api/app/Services/Chat/ShoppingBudget.php) đọc nhu cầu, nhóm hàng, chiều cao, màu, khung, bánh, chất liệu, vị trí đèn, loại bơm, 3D và khoảng tiền VND. Giá được tính bằng số nguyên. `6tr4` và `6,4 triệu` cùng bằng 6.400.000. “Dưới” và “trên” loại giá bằng mốc. “Tối đa” và “từ” tính cả mốc. Số tiền không ghi hướng hoặc có “khoảng” được hiểu là ngân sách tối đa. “Tầm 7” cần làm rõ.
4. [CatalogSearch](../../api/app/Services/Chat/CatalogSearch.php) gọi [ProductCatalog](../../api/app/Services/ProductCatalog.php). Chỉ dùng sản phẩm, hãng, cây danh mục và SKU đang hiển thị. Tất cả yêu cầu giá, tồn, khung, bánh, màu và mô hình 3D phải thỏa ở cùng biến thể. Mô hình công khai cấp sản phẩm áp dụng cho cả mẫu. Mô hình cấp SKU áp dụng riêng cho SKU đó. Cờ `minh_hoa` tách xe showroom khỏi xe có thông số hãng. Cờ `co_3d` phản ánh bản ghi đang hiển thị, chưa kiểm tra tải tệp trên trình duyệt.
5. Khi có chiều cao, chỉ loại trước theo tình trạng xuất bản rồi dùng [KnowledgeReader](../../api/app/Services/Rag/KnowledgeReader.php) kiểm tra nội dung, mẫu, phiên bản, hạn và khoảng khung. Trước khi trả thẻ, truy vấn lại đúng các biến thể đã chọn và xác minh nguồn. Hết hiệu lực hoặc sai cấu hình thì loại, giữ nguyên điều kiện mua.
6. Trả tối đa ba mẫu khác nhau, mỗi mẫu lấy biến thể xếp hạng tốt nhất thỏa mọi điều kiện bắt buộc. So sánh hai mẫu theo thứ tự đã hỏi, tính chênh lệch giá hai cấu hình. Thiếu một mẫu thì dừng so sánh. Tra trực tiếp SKU cho phép báo hết hàng và giữ nguyên bộ lọc của phiên. Lúc đặt hàng, giỏ và checkout vẫn cần đối chiếu lại giá, tồn.

### Mục đích và giới hạn

Ưu tiên danh sách mã `thong_so_ky_thuat.muc_dich` trên sản phẩm. Khi thiếu trường này, dùng quy ước tạm theo danh mục bên dưới. Nhiều mục đích được kiểm đồng thời. Các quy ước cần Huỳnh và Đức Huy xác nhận trước khi dùng để tư vấn chính thức.

Ở [3.1C](RAG_CURATION.md), `xep_hang.can_cu_muc_dich` trả `san_pham` khi khớp khai báo, `danh_muc` khi suy từ nhóm và `null` khi không hỏi mục đích. Cả 24 mẫu thật của bộ dữ liệu đang dùng nhóm. Không coi điểm suy từ danh mục là xác nhận xe phù hợp cả đi học lẫn đi tour. Hỏi thêm mặt đường và quãng đường. Muốn khai báo, dùng mảng mã riêng biệt, ví dụ `"muc_dich":["di_hoc","di_lam"]` khi đã có căn cứ. Trường có mặt nhưng rỗng, null, chuỗi đơn, lồng mảng, trùng hoặc lạ sẽ loại mẫu khỏi truy vấn có mục đích. Tra SKU không cần mục đích vẫn dùng được.

Thông tin thị trường trong hồ sơ hãng là của cấu hình tham khảo. Luồng mua xe hỏi lại nếu phát hiện điều kiện thị trường chưa được xác nhận theo SKU, kể cả khi trùng với thị trường tham khảo. Ví dụ “Giant Escape 3 bản Anh cao 170 cm” hoặc “Giant Escape 3 UK” phải trả `hoi_lai`, giữ bộ lọc trước. “Anh cao 170 cm, muốn mua Giant Escape 3” vẫn được lọc bình thường. Mã khung khách gõ ML tìm cả ML và M/L. Khi kiểm bảng cỡ phải khớp nguyên nhãn của SKU. Không bỏ dấu phân cách tùy ý trong cỡ số.

| Điều khách nói | Mã | Danh mục dự phòng |
| --- | --- | --- |
| Đi học, đến trường | `di_hoc` | Đô thị |
| Đi làm, đi lại hằng ngày | `di_lam` | Đô thị |
| Đường mòn, đường rừng | `duong_mon` | Địa hình |
| Đi tour, đường sỏi | `di_tour` | Gravel |
| Tốc độ, đua xe | `toc_do` | Đường trường |
| Thể thao, tập luyện | `the_thao` | Bốn nhóm xe, kết hợp với mục đích cụ thể nếu có |

### 3.1A · Đọc câu hỏi tự nhiên

[ShoppingLanguage](../../api/app/Services/Chat/ShoppingLanguage.php) chỉ sửa các cụm từ đã định nghĩa, gồm một số chữ viết tắt và lỗi gõ. [ShoppingPreferences](../../api/app/Services/Chat/ShoppingPreferences.php) tách điều kiện bắt buộc, điều kiện cần tránh và sở thích. Dùng `--json` để kiểm tra cách hiểu qua `bo_loc` trước khi đánh giá kết quả.

| Khách hỏi | Cách hiểu và điều cần kiểm |
| --- | --- |
| “Mình có tầm 7 củ đổ lại” | Tối đa 7.000.000 ₫, lấy cả xe đúng mốc. “Dưới 7 củ” loại xe bằng mốc |
| “6 triệu 400k”, “bảy triệu rưỡi”, “từ sáu đến tám triệu” | 6.400.000 ₫, 7.500.000 ₫, khoảng 6–8 triệu. “Tầm 7” hoặc “7 triệu 500” cần hỏi lại |
| “Tôi cao mét sáu lăm”, “cao một mét bảy mươi lăm” | 165 cm, 175 cm. Cần bảng còn hiệu lực của đúng mẫu. Không lấy chiều cao để suy cỡ bánh |
| “di hok ko qua 7tr sz M” | Đi học, tối đa 7 triệu, khung M |
| “Đi học mà cuối tuần đi phượt” | Nếu không có mã mục đích, gợi ý xem gravel và hỏi thêm về tuyến đường. Điều này cũng áp dụng cho đi làm kết hợp đi tour. Khi có mã khai báo, phải khớp tất cả mục đích |
| “Màu đen”, “chỉ lấy màu đen” | Bắt buộc. Mọi thẻ phải có màu này |
| “Ưu tiên màu đen”, “thích khung nhôm” | Chấm thêm điểm cho cấu hình đúng sở thích. Thẻ khác vẫn phải thỏa điều kiện bắt buộc và ghi rõ sở thích chưa đạt |
| “Không thích màu đen, có màu khác không?” | Loại SKU màu đen, kể cả khi trước đó đã chọn đen. “Bỏ màu” xóa cả điều kiện, sở thích và danh sách màu cần tránh |
| “Mua xe cho em trai” | Xóa tiêu chí người đi trước, hỏi lại chiều cao và nhu cầu nếu thiếu. Không dùng chiều cao của người mua để chọn khung cho người nhận |

Khi khách nói “rẻ hơn con vừa rồi”, [PriceReference](../../api/app/Services/Chat/PriceReference.php) dùng lượt tư vấn hoặc so sánh ngay trước trong cùng phiên. API tải lại đúng các ID biến thể từ MySQL, kiểm quyền, nguồn, hiển thị, tồn kho rồi dùng giá hiện tại. Nếu có nhiều xe, bot hỏi vị trí. Khách có thể trả lời ngay “xe thứ hai” hoặc hỏi “rẻ hơn chiếc thứ hai”. Xe bị ẩn không làm dịch vị trí xe khác. Từ chối khi thiếu mốc, xe hết hàng, đã đổi chủ đề hoặc mốc giá trái với điều kiện cũ.

Giá mới phải thấp hơn giá mốc, không vượt trần cũ. Bỏ ràng buộc tên mẫu cũ để tìm lựa chọn thay thế. Các tiêu chí chưa sửa như mục đích, giá sàn, màu và khung tiếp tục áp dụng. Một câu hỏi mới sau khi đổi chủ đề cần nêu lại mốc. CLI chạy mỗi câu độc lập nên chỉ có API phiên mới thử được luồng này.

### 3.1B · Chấm điểm và giải thích trên từng thẻ

[CatalogRanking](../../api/app/Services/Chat/CatalogRanking.php) chỉ xếp hạng thẻ đủ điều kiện mua. Duyệt theo lô và so sánh cả biến thể đắt hơn của cùng mẫu. Có thể bỏ bước đọc bảng cỡ tốn thời gian khi ngay cả điểm tối đa của biến thể vẫn không cải thiện được ba vị trí đang giữ. Trước khi trả, hệ thống đối chiếu lại SKU và điểm. Mỗi mẫu chỉ có một thẻ.

| Tiêu chí | Điểm tối đa | Cách tính phiên bản đầu |
| --- | ---: | --- |
| Mục đích | 35 | Đủ mã do cửa hàng khai báo được 35. Khi dùng danh mục suy ra mục đích được 28, tương ứng hệ số tạm 0,8 |
| Kích thước | 25 | Khung đúng yêu cầu hoặc chiều cao đã kiểm với bảng cỡ. Nếu hỏi cả hai thì phải đúng cả hai. Không thiên vị một cỡ trong khoảng giao |
| Ngân sách | 20 | Đạt giới hạn giá được 20. Nếu nói “tầm” hoặc “khoảng” thì xếp gần mốc, tính `20 × (1 − |giá − mốc| / mốc)` nhưng vẫn chặn giá vượt mốc. “Đổ lại” chỉ là trần |
| Sở thích | 10 | Chia đều cho hãng và màu có yêu cầu. Sở thích không đạt nhận 0 ở phần tương ứng |
| Kỹ thuật | 10 | Chia đều cho chất liệu, 3D, cỡ bánh, vị trí đèn hoặc loại bơm được hỏi |

Điều kiện bắt buộc luôn được kiểm trước khi trả thẻ. Chỉ cộng điểm tối đa của nhóm tiêu chí được hỏi. So điểm cao trước, sau đó giá thấp, cuối cùng ID biến thể nhỏ. Nếu khách yêu cầu “rẻ nhất”, so giá trước rồi mới đến điểm và ID. Không có tiêu chí tính điểm thì so giá và ID. Hai mẫu so sánh vẫn theo thứ tự khách hỏi.

Ví dụ “Đi học dưới 18 triệu, thích xe màu đỏ, ưu tiên Trek” trên dữ liệu mẫu trả Trek FX 2 Gen 4 đỏ, `TF24-A-S`, giá 16.290.000 ₫ đầu tiên. Điểm 58/65 gồm 28 điểm cho gợi ý theo danh mục, 20 cho ngân sách và 10 cho sở thích. Đây là điểm sắp xếp trong lượt, không phải xác suất xe vừa người hoặc độ chính xác AI. Các trọng số cần được hiệu chỉnh sau khi có đánh giá độc lập.

API trả `san_pham[].xep_hang` gồm `diem`, `diem_toi_da`, `chi_tiet`, `ly_do` và `uu_tien_chua_dat` cho kết quả tư vấn mới. Tra chính xác một SKU, đọc lịch sử và gửi lại cùng UUID không hiển thị điểm cũ. FE nên hiển thị lý do và tiêu chí chưa đạt cùng thẻ. Không quy đổi điểm thành phần trăm tin cậy.

**Giới hạn** · Bộ quy tắc chưa hiểu mọi cách diễn đạt, đặc biệt là nhiều điều kiện phủ định lồng nhau, số nói tắt thiếu đơn vị, hoặc tham chiếu nhiều lượt cách xa nhau. Khối lượng và quãng đường ghi bằng kg, km chưa dùng để chấm điểm. Chưa có Gemini, hỏi đáp FAQ qua hội thoại, tiếp quản nhân viên hay UI React. Giữ việc duyệt nguồn và bộ đánh giá độc lập cho bước tiếp theo.

## 3. Nối API và kiểm tra hai tab

Theo [cách gửi cookie và XSRF](CHAT_API_DOCUMENTATION.md), tạo phiên bằng `POST /api/v1/chat/sessions`. Lấy ID, `phien_ban_bo_loc` và `phien_ban_ngu_canh` từ kết quả. Xem [bộ nhớ nhiều lượt](BO_NHO_HOI_THOAI_6AB.md) và [hỏi tiếp về vị trí, thông số, màu và cỡ](THAM_CHIEU_SAN_PHAM_6C.md). Gửi từng lượt tới `POST /api/v1/chat/sessions/{id}/messages`.

```json
{
  "ma_yeu_cau": "612952df-3fc8-45bf-840f-41b39e1393a8",
  "phien_ban_bo_loc": 0,
  "phien_ban_ngu_canh": 0,
  "noi_dung": "Tìm xe đi học dưới 7 triệu màu đen"
}
```

- Có phiên bản thì nhận HTTP 200 và tin bot. Đọc `data.che_do`, `noi_dung`, `san_pham`, `nguon`, `kiem_tra_luc`, `phien_ban_bo_loc` và `phien_ban_ngu_canh`. Hiển thị thẻ và gắn nhãn xe minh họa. Khi máy chủ nhận cùng UUID và nội dung cùng chế độ thì trả tin đã lưu, không thêm bản ghi. Thiếu phiên bản thì API vẫn chỉ lưu tin người dùng theo hợp đồng cũ.
- Lấy phiên bản từ phản hồi trước, đổi UUID và gửi “còn màu xanh nhạt?”. Kỳ vọng giữ mục đích đi học và mốc dưới 7 triệu. Dữ liệu ban đầu chuyển từ Đi Học 01 sang City S1 Classic. Phiên bản bộ lọc chỉ tăng khi tiêu chí thay đổi. Phiên bản ngữ cảnh tăng sau mỗi lượt bot. `GET /api/v1/chat/sessions/{id}` trả bộ lọc hiện tại cho chủ phiên. Không gửi trực tiếp `bo_loc`, ID chủ hay nhãn người gửi.
- Dùng UUID mới và phiên bản cũ ở tab khác phải trả HTTP 409. Đọc lại phiên, cho người dùng kiểm tra điều kiện trước khi gửi tiếp. “Từ 8 đến 6 triệu” phải hỏi lại và giữ bộ lọc. “Bỏ giới hạn giá”, “bỏ màu”, “bỏ chiều cao”, “bỏ khung”, “bỏ cỡ bánh”, “bỏ hãng” và “bỏ 3D” gỡ riêng từng tiêu chí. Khi chuyển giữa xe và phụ kiện, cả câu ngắn như “bơm tay” cũng bắt đầu với ngân sách riêng. Chỉ mang theo ngân sách khi khách nói rõ muốn giữ. Vẫn giữ màu đã chọn theo S034, trừ yêu cầu bỏ màu hoặc tìm rẻ nhất trên toàn trang. [6D](CHUYEN_CHU_DE_6D.md) tạm lưu điều kiện nhóm kia trong phiên và tìm lại theo dữ liệu hiện hành khi khách quay lại. “Tìm xe khác từ đầu” xóa lựa chọn cũ.
- `tu_van`, `so_sanh` và `sku` trả thẻ. `hoi_lai` yêu cầu làm rõ. `khong_khop` báo không có cấu hình thỏa điều kiện. `thieu_nguon` báo thiếu căn cứ xác nhận cỡ. `don_cua_toi` chỉ trả trạng thái tại lần tra cứu sau khi kiểm chủ đơn. `huong_dan_thao_tac` hướng khách tự xác nhận trên giao diện.
- Hai tin người dùng và bot được ghi trong một giao dịch MySQL. `du_lieu_goi_y` lưu các ID sản phẩm. `thong_tin_tu_van` giữ mã biến thể theo thứ tự, thời điểm, chế độ và phiên bản bộ lọc. `nguon_trich_dan` giữ mã nguồn, phiên bản và mã đoạn. Lịch sử và gửi lại cùng UUID đọc mới giá và trạng thái của đúng SKU, loại thẻ ẩn hoặc nguồn bị thu hồi, trả `da_cap_nhat=true` cùng `cap_nhat_luc`. Các thẻ cũ có thể không còn thỏa ngân sách. Để tư vấn lại, gửi một lượt mới.
- Tài khoản khách hàng chỉ tra đơn bằng đúng một mã đầy đủ từ mục đơn của mình. Mã của người khác và mã không tồn tại cho cùng thông báo. Mã có thể nằm trong tin gốc của chủ phiên, không sao chép sang tiêu đề tự tạo, bộ lọc hay phản hồi bot. Không ghi mã đơn thật vào ảnh kiểm thử.

### Đối chiếu mục đích đã chọn

Từ [6E](TRUY_HOI_THEO_NGU_CANH_6E.md), khi đã chọn một thẻ, “nó có hợp với nhu cầu của tôi không?” dùng mục đích đang lọc cùng mô tả có nguồn. “Nó có hợp đi đường mòn không?” chỉ kiểm tra giả định ở lượt này. Không đổi mục đích mua. Vẫn phải kiểm tra riêng bảng cỡ, giá và tồn kho.

## 4. Chạy kiểm thử tách biệt

```powershell
docker compose -p velo7-check-advice -f compose.cart-test.yaml run --rm -T api php artisan test --filter=Shopping
docker compose -p velo7-check-advice -f compose.cart-test.yaml down
```

[Bộ kiểm thử xếp hạng](../../api/tests/Feature/ShoppingRankingTest.php) đối chiếu độc lập 240 tổ hợp loại xe, giá, màu và cỡ. Bộ thử tạo 41 sản phẩm trong giao dịch trên `shop_xe_dap_test`, so mọi tên và SKU với dữ liệu nạp, kiểm tra thu hồi bảng cỡ, giá đổi, tồn về 0, danh mục bị ẩn, xung đột hai tab, quyền phiên và quyền đơn. Không chạy kiểm thử trên DB phát triển. Nếu cần tạm ngừng tư vấn, ngừng gửi trường phiên bản, giữ cột mới để bảo toàn lịch sử.

