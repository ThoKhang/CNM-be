# 6C · Hỏi tiếp về xe vừa được gợi ý

Trần Văn Thọ Khang · Backend VELO7 · 30/12/2026

Bot hiểu “xe thứ hai”, “chiếc đầu tiên”, “chiếc cuối”, “mẫu đó”, “nó” và một số câu lược bỏ chủ ngữ. Khi có nhiều lựa chọn, bot hỏi lại vị trí. Sau khi xác định xe, bot có thể trả lời về giá, tồn kho, màu, cỡ, mô hình 3D, một thông số được duyệt hoặc so sánh hai xe.

Sử dụng [bộ nhớ phiên 6A và 6B](BO_NHO_HOI_THOAI_6AB.md) và [API chat hiện có](CHAT_API_DOCUMENTATION.md). Không cần migration mới sau 6A, không cần khóa AI để chạy ví dụ. Chức năng hiện nằm ở backend. Giao diện React chưa ghép luồng này.

## 1. Chạy thử một cuộc hội thoại

Trong thư mục `CNM-be`, kiểm tra các container và tình trạng migration. Nếu mới lấy mã, xem [README](../../README.md) để khởi động và cập nhật MySQL phát triển.

```powershell
docker compose ps
docker compose exec api php artisan migrate:status
```

Chạy cả khối bên dưới trong PowerShell với địa chỉ API mặc định. Mỗi lần chạy tạo một phiên khách và 18 tin thử, dùng 9 trong giới hạn 10 lượt ghi mỗi phút. Nếu gặp 429, đợi theo `Retry-After` trước khi chạy lại. Chỉ chạy trên môi trường phát triển. Các gợi ý tùy thuộc dữ liệu và nguồn đã duyệt ở máy bạn.

```powershell
$base = 'http://localhost:8080'
$api = "$base/api/v1/chat/sessions"
$headers = @{ Accept = 'application/json'; Origin = 'http://localhost:5173' }
Invoke-RestMethod -Uri "$base/sanctum/csrf-cookie" -SessionVariable session6 -Headers $headers | Out-Null

function Invoke-ChatMemoryDemo {
    param([string]$Method, [string]$Uri, [hashtable]$Data)
    $cookie = $session6.Cookies.GetCookies([uri]$base)['XSRF-TOKEN']
    $headers['X-XSRF-TOKEN'] = [uri]::UnescapeDataString($cookie.Value)
    $params = @{ Uri = $Uri; Method = $Method; WebSession = $session6; Headers = $headers; ErrorAction = 'Stop' }
    if ($Data) {
        $params.ContentType = 'application/json'
        $params.Body = [System.Text.Encoding]::UTF8.GetBytes(($Data | ConvertTo-Json -Compress))
    }
    (Invoke-RestMethod @params).data
}

$chat = Invoke-ChatMemoryDemo POST $api @{ tieu_de_phien = 'Thử tham chiếu 6C' }
$url = "$api/$($chat.ma_phien_chat)"
$questions = @(
    'Xe địa hình',
    'Chiếc thứ hai sử dụng phanh gì?',
    'Chiếc đó có phù hợp với chiều cao của tôi không?',
    'Mình cao 1m72',
    'Nó có màu đỏ và size M không?',
    'Con đầu tiên có màu trắng không?',
    'So sánh chiếc thứ nhất với chiếc thứ ba.',
    'Nó giá bao nhiêu?',
    'Xe số 2'
)
foreach ($text in $questions) {
    $answer = Invoke-ChatMemoryDemo POST "$url/messages" @{
        ma_yeu_cau = [guid]::NewGuid().ToString()
        noi_dung = $text
        phien_ban_bo_loc = $chat.phien_ban_bo_loc
        phien_ban_ngu_canh = $chat.phien_ban_ngu_canh
    }
    $chat = Invoke-ChatMemoryDemo GET $url
    Write-Output $text
    Write-Output $answer.noi_dung
    Write-Output ($answer.san_pham.ma_sku -join ',')
    Write-Output ($answer.nguon.ma_nguon -join ',')
}
$chat.ngu_canh | ConvertTo-Json -Depth 4
```

### Đối chiếu kết quả

Đây là kết quả ghi nhận trên dữ liệu phát triển ngày 30/12/2026. Khi dữ liệu thay đổi, hãy đối chiếu với danh sách mà chính phiên vừa nhận.

| Lượt | Điều cần thấy |
| --- | --- |
| 1 | Ba xe lần lượt là Giant Talon 2, Trek Marlin 5 Gen 3 và Cannondale Trail 5 |
| 2 | Chọn Trek ở vị trí 2. Đọc thông số phanh từ `sp-trek-marlin-5-gen-3`, giữ chú thích cấu hình và thị trường |
| 3 | “Chiếc đó” tiếp tục chỉ Trek. Bot hỏi chiều cao vì phiên chưa có số đo |
| 4 | Với 172 cm, bot kiểm tra cỡ M của chiếc Trek bằng `co-trek-marlin-5-gen-3` |
| 5 | Bot không ghép màu đỏ của bản M/L với cỡ M của bản màu đen |
| 6 | Câu hỏi màu trắng quay lại đúng Giant Talon 2 ở vị trí 1 |
| 7 | So sánh thẻ 1 và 3 theo đúng thứ tự khách hỏi. Chênh lệch được tính từ hai giá vừa đọc |
| 8 | Vừa so sánh hai xe nên “nó” chưa rõ. Bot hỏi khách chọn vị trí, không tự chọn xe rẻ hơn |
| 9 | “Xe số 2” tiếp tục câu hỏi giá. Bot đọc giá và tồn của `TM53-A-M`. `phien_ban_bo_loc` là 1 và `phien_ban_ngu_canh` là 9 |

Dùng `(Invoke-ChatMemoryDemo GET "$url/messages?per_page=20").Count` để đếm 18 tin của phiên thử. Không gửi dữ liệu đăng nhập, khóa dịch vụ hay thông tin liên hệ vào chat.

## 2. Quy tắc nhận diện và xử lý

| Tình huống | Hành vi |
| --- | --- |
| Một danh sách có ba thẻ | “Thứ hai”, “xe số 2”, “chiếc 2” cùng trỏ vị trí 2. “Cuối” trỏ vị trí cuối của danh sách gốc |
| Hỏi một thẻ rồi hỏi “nó”, “giá bao nhiêu?” | Giữ đúng xe vừa chọn. Một danh sách vốn chỉ có một thẻ cũng có thể làm mốc |
| Nhiều thẻ, chưa chọn xe | Hỏi lại. Có thể trả lời bằng vị trí để tiếp tục câu vừa hỏi. Các trường hợp phức tạp cần ghi lại cả câu |
| Thẻ bị ẩn | Bỏ thẻ khỏi phần hiển thị. Không dồn lại vị trí. Hỏi lại nếu khách chỉ đúng thẻ đã ẩn |
| Hết hàng nhưng SKU vẫn hiển thị | Cho biết trạng thái hiện hành. Không tự đổi qua cấu hình khác |
| Hỏi “có màu đỏ cỡ M không?” | Kiểm tra cùng mẫu, cùng màu và cỡ trên một biến thể đang bán. Thẻ gốc vẫn cho biết cấu hình khách đang xem |
| Hỏi “chiếc đó có vừa với chiều cao của tôi không?” | Dùng số đo hợp lệ đã nhớ. Nếu thiếu, hỏi thêm một chiều cao. Khi khách đưa số đo để đối chiếu riêng một xe, số đo này chỉ dùng cho lần kiểm tra đó. Muốn thay bộ lọc chung, gửi riêng “mình cao 172 cm” khi không còn câu hỏi chờ |
| Hai cỡ cùng phù hợp | Hiển thị cả hai cỡ theo bảng của đúng mẫu, nhắc thử xe. Không tự chọn cỡ thay khách |
| Hỏi phanh, khung, phuộc, tay đề hoặc lốp | Tra trường có bằng chứng ở nguồn đã duyệt, giữ phiên bản và thị trường ghi trong tài liệu. Chưa có căn cứ thì trả `thieu_nguon` |
| Hỏi sau một câu trả lời có nguồn về một mẫu cụ thể | Có thể hỏi thông số khác của mẫu đó. Giá và tồn cần có SKU, khi chưa chọn phiên bản bot sẽ hỏi lại |
| “So sánh xe 3 với xe 1” | Hiển thị hai SKU theo thứ tự 3 rồi 1. Tính chênh lệch giá, kèm màu, khung, bánh và tình trạng nếu có |
| “So sánh phanh chiếc thứ hai với chiếc thứ ba” | Chỉ trả kết quả khi đủ hai bằng chứng phù hợp. Gắn `[S1]` và `[S2]` theo thứ tự hỏi |
| Chuyển sang đơn hàng, tin chỉ lưu, xóa hoặc hết hạn | Ngừng sử dụng danh sách cũ. Hệ thống không dò lịch sử xa để đoán thay người dùng |

Các câu lẫn nhiều yêu cầu, chọn hơn hai xe, chọn trùng hoặc có điều kiện phiên bản chưa nhận diện được có thể dẫn đến `hoi_lai`. Tách từng đặc tính để kiểm tra. Không suy đoán tải trọng, độ an toàn, hiệu năng hoặc độ vừa từ một mẫu xe khác.

## 3. Cách ghép React

Mỗi tin tư vấn gửi `POST /api/v1/chat/sessions/{id}/messages` với UUID mới và hai phiên bản hiện tại của phiên. Ví dụ dưới đây dùng số phiên bản sau lượt tạo danh sách đầu tiên.

```json
{
  "ma_yeu_cau": "4132b37c-71ce-4282-a054-a2c34eeef752",
  "noi_dung": "Chiếc thứ hai sử dụng phanh gì?",
  "phien_ban_bo_loc": 1,
  "phien_ban_ngu_canh": 1
}
```

1. Giữ riêng danh sách gốc và phản hồi theo từng lượt. Khi có `data.vi_tri_tham_chieu`, đọc phần tử theo thứ tự của `data.san_pham`. Ví dụ `[3,1]` cho biết hai thẻ đang trả lời tương ứng vị trí 3 và 1. Không đổi nhãn thành xe 1 và 2. Khi bot hỏi lại hoặc thiếu nguồn, có thể không có thẻ.
2. Với `GET /api/v1/chat/sessions/{id}`, đọc `ngu_canh.goi_y_gan_nhat` theo `vi_tri`. Chủ đề `tham_chieu` giữ danh sách gốc. `ma_san_pham_quan_tam` có thể rỗng nếu chưa chọn, vừa so sánh hai xe hoặc xe không còn hiển thị. Lấy giá và tồn từ thẻ mới nhất.
3. Không gửi danh sách, giá, `vi_tri_tham_chieu`, vị trí đang chọn hoặc dữ liệu bộ nhớ bằng trường tự tạo. Nếu cần nút chọn, gửi tin bình thường như “xe số 2”. Khi gặp 409, đọc lại phiên và tin trước khi cho khách chọn lại.
4. Kiểm tra `nguon` khi dựng liên kết. Lịch sử kiểm tra lại nguồn trước khi hiện câu kỹ thuật. Nếu thiếu một nửa bằng chứng khi so sánh, ẩn cả cặp. Với dữ liệu động, lịch sử trả thẻ đã cập nhật cùng lời nhắc hỏi lại, tránh hiển thị giá cũ.
5. Xem [hợp đồng cookie, XSRF, gửi lại UUID và giới hạn tốc độ](CHAT_API_DOCUMENTATION.md). Việc hiểu câu chỉ vị trí chạy cục bộ. Cờ xác nhận công khai ở giai đoạn 5 chỉ cần khi người dùng chủ động hỏi kho tri thức theo cơ chế đó.

## 4. Mã nguồn và kiểm thử

- [ProductReference](../../api/app/Services/Chat/ProductReference.php) tách vị trí, đại từ, mục đích câu hỏi và cỡ cần kiểm tra. Phân biệt “xe từ 6 triệu”, “xe 3D”, “xe đô thị” với vị trí xe.
- [ProductFollowup](../../api/app/Services/Chat/ProductFollowup.php) xử lý trường hợp cần hỏi lại. [ConversationMemoryService](../../api/app/Services/Chat/ConversationMemoryService.php) gắn lựa chọn, mã câu hỏi chờ và tin gốc vào đúng phiên. Không lưu lại nguyên văn câu hỏi trong bộ nhớ cấu trúc.
- [ProductFacts](../../api/app/Services/Chat/ProductFacts.php) đọc dữ liệu bán hàng và kiểm tra thông số qua nguồn đã công bố. [ChatReplyReader](../../api/app/Services/Chat/ChatReplyReader.php) kiểm lại thẻ và nguồn khi đọc lịch sử hoặc gửi lại UUID.
- [ProductFollowupTest](../../api/tests/Feature/ProductFollowupTest.php) kiểm tra 20 ca, gồm 110 tổ hợp đại từ, vị trí và ý định. Đây là kiểm thử theo quy tắc, chưa đánh giá độ chính xác trên mọi cách diễn đạt của khách hàng.

Chạy kiểm thử trên MySQL riêng, từ `CNM-be`. Tên dự án Compose dưới đây chỉ dành cho thử nghiệm.

```powershell
docker compose -p tk6ctest -f compose.cart-test.yaml build api
docker compose -p tk6ctest -f compose.cart-test.yaml run --rm -T api php artisan test --filter="ProductFollowupTest|ShoppingRankingTest|ConversationMemoryTest"
docker compose -p tk6ctest -f compose.cart-test.yaml down
```
