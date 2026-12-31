# 6D · Đổi chủ đề, quay lại tìm xe và đổi người lái

Cập nhật ngày 30/12/2026 cho backend Laravel. Người phụ trách là Trần Văn Thọ Khang. Đọc thêm [bộ nhớ 6A và 6B](BO_NHO_HOI_THOAI_6AB.md), [tham chiếu sản phẩm 6C](THAM_CHIEU_SAN_PHAM_6C.md) và [hợp đồng HTTP](CHAT_API_DOCUMENTATION.md).

## 1. Bot giữ những gì

Một phiên có một bộ lọc đang dùng và tối đa một bộ lọc tạm lưu của nhóm còn lại. Hai nhóm là xe đạp và phụ kiện. Khi khách quay lại, bot dùng điều kiện mua để tìm lại trong danh mục. Giá bán, tồn kho, cấu hình hiện có và bảng cỡ đều có thể đã thay đổi. Vì thế danh sách và thứ tự có thể khác với lần trước.

| Khách nói | Xử lý mong đợi |
| --- | --- |
| “Xe địa hình”, “chiếc thứ hai” | Chọn đúng mẫu thứ hai của danh sách đó. Chưa thay đổi điều kiện mua |
| “Đổi mẫu khác dưới 16 triệu” | Giữ loại xe, áp dụng giá mới và loại toàn bộ biến thể của mẫu vừa chọn trong lượt tìm này |
| “Chuyển sang mũ bảo hiểm” | Tạm lưu nhu cầu xe. Bỏ chiều cao, mục đích, khung, bánh và ngân sách xe khỏi bộ lọc mũ |
| “Xe thứ hai giá bao nhiêu?” khi danh sách đang có mũ | Hỏi lại và gợi ý quay lại xe. Không dùng giá của mũ thứ hai làm giá xe |
| “Quay lại tìm xe” | Tìm lại xe địa hình dưới 16 triệu. Mẫu bị loại một lượt có thể xuất hiện trở lại. Đánh số theo danh sách mới |
| “Quay lại phụ kiện” | Tìm lại mũ, không dùng ngân sách xe |
| “Đổi người lái, cao 165 cm, đi làm” | Xóa cả hai nhu cầu cũ. Kiểm tra cỡ cho người mới theo các bảng còn hiệu lực |
| “Bắt đầu lại” | Bỏ cả hai bộ lọc, vị trí, mốc giá và câu hỏi chờ. Lịch sử tin nhắn vẫn còn |

### Cách phân biệt các câu dễ nhầm

- **Đổi nhóm.** Sau “Đi làm dưới 10 triệu”, cả “Bình nước” và “Tôi muốn mua phụ kiện” đều bắt đầu với ngân sách riêng. “Chuyển sang bơm tay, giữ ngân sách” mang theo mức giá trước đó. Bot giữ màu khách đã chọn theo S034. “Bỏ màu” gỡ điều kiện này. Các điều kiện nêu trong câu mới được áp dụng cho nhóm mới.
- **Tìm giá thấp nhất.** “Phụ kiện giá rẻ nhất trang web này” tìm trong toàn bộ phụ kiện đang bán còn hàng. “Bình nước giá rẻ nhất web này” giới hạn vào bình nước. Giá và màu cũ không tự áp dụng cho hai yêu cầu tìm trên toàn trang. “Trắng” hay “màu trắng” trong câu mới vẫn là điều kiện lọc. Trong cùng nhóm, “dưới 350k” rồi “màu đen rẻ nhất” vẫn giữ hạn mức 350.000 ₫. Xem [kiểm thử theo hội thoại](../../api/tests/Feature/ConversationAccessoryTest.php).
- **Đổi mẫu.** “Đổi sang Trek Marlin 5 Gen 3” thay tên mẫu đã chọn. Giữ chiều cao, mục đích, khoảng giá và các tiêu chí chưa sửa. Khi đổi sang tên mẫu mới, bỏ ký hiệu cỡ khung cũ trừ khi khách nói “giữ khung” hoặc nêu cỡ mới. Thiếu bảng cỡ hợp lệ thì dừng xác nhận độ vừa. “Đổi mẫu” khi chưa chọn riêng chiếc nào sẽ loại các mẫu trên danh sách vừa xem cho một lượt. Không tự nới giá nếu hết lựa chọn.
- **Ngắt để hỏi việc khác.** “Tạm dừng tìm xe”, tra đơn hoặc gửi tin thường sẽ ngắt tham chiếu vị trí. “Xem lại danh sách” hoặc “tiếp tục tư vấn xe” tạo kết quả mới. Một câu hỏi kiến thức hoặc tra SKU có thể tạo đối tượng riêng để hỏi tiếp, không thay thế bộ lọc mua. Mốc SKU độc lập không được dùng để tìm mẫu khác trong bộ lọc cũ.
- **Quay lại có điều kiện.** “Trở lại danh sách xe lúc nãy, dưới 8 triệu” thay ngân sách xe. “Quay lại chủ đề trước” chọn nhóm tạm lưu. Ưu tiên gọi tên nhóm khi có nhiều cách hiểu. Nếu nhóm đã hết hạn, thiếu đơn vị tiền hoặc yêu cầu trái nhóm, bot hỏi lại và giữ bộ lọc đang dùng.
- **Người khác.** “Mua cho em trai” sẽ bỏ hồ sơ người trước, kể cả khi chưa có số đo mới. “Mua chiếc thứ hai cho em trai” cần xác nhận lại mẫu. “Đừng bắt đầu lại” giữ nhu cầu. “Quên chiều cao” khi đang xem phụ kiện cũng gỡ số đo khỏi bộ lọc xe tạm lưu. Không dùng thông tin từ email, OTP hay đơn riêng để đổi người lái.

## 2. Thử qua HTTP bằng PowerShell

Chạy từ thư mục `CNM-be` với Docker đang hoạt động. Máy mới cần làm theo [README](../../README.md) để có dữ liệu sản phẩm và migration bộ nhớ 6A. Bản 6D dùng lại cột JSON hiện có. Không cần thêm bảng, nhập lại SQL, tạo embedding hay cấu hình Gemini cho các câu bên dưới.

```powershell
docker compose up -d
docker compose exec -T api php artisan migrate:status
```

Đoạn dưới tạo một phiên khách vãng lai và lưu chín cặp tin thử. Chạy nguyên khối trong một cửa sổ PowerShell. Nếu vừa thử nhiều lần và gặp HTTP 429, đợi theo `Retry-After`. Với 409, đọc lại chi tiết phiên trước khi quyết định gửi lượt mới.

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

$chat = Invoke-ChatMemoryDemo POST $api @{ tieu_de_phien = 'Thử chuyển chủ đề 6D' }
$url = "$api/$($chat.ma_phien_chat)"
$questions = @(
    'Xe địa hình',
    'Chiếc thứ hai',
    'Đổi mẫu khác dưới 16 triệu',
    'Chuyển sang mũ bảo hiểm',
    'Xe thứ hai giá bao nhiêu?',
    'Quay lại tìm xe',
    'Đổi người lái, cao 165 cm, đi làm',
    'Quay lại phụ kiện',
    'Bắt đầu lại'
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
    Write-Output ($chat.bo_loc | ConvertTo-Json -Compress)
    Write-Output $chat.ngu_canh.nhom_tam_luu
}
$chat | Select-Object bo_loc, phien_ban_bo_loc, phien_ban_ngu_canh, ngu_canh_het_han
```

Lần chạy trên dữ liệu phát triển, mẫu thứ hai là `TM53-A-M`. Lượt đổi mẫu dưới 16 triệu trả `GTL2-A-M`. Sau khi xem mũ và quay lại, cả hai mẫu thỏa ngân sách. Lượt đổi người lái bỏ nhóm tạm lưu. Lượt cuối có bộ lọc rỗng, hạn trống và phiên bản ngữ cảnh 9. Các mã SKU có thể thay đổi theo danh mục. Đối chiếu tiêu chí và nhóm, tránh cố định mã SKU trong React.

## 3. Hợp đồng API và lưu trữ

- Gửi `POST /api/v1/chat/sessions/{id}/messages` như 6C, gồm `ma_yeu_cau` mới, `noi_dung` và hai số phiên bản lấy từ chi tiết phiên. Chỉ gửi lại UUID cũ cho chính lượt cần thử lại. Lượt trùng không kích hoạt đổi nhóm lần nữa. Bỏ cả hai phiên bản là lưu tin thường, HTTP 201.
- Chỉ `GET /api/v1/chat/sessions/{id}` của chủ phiên mới hiển thị tên nhóm tạm lưu trong `ngu_canh.nhom_tam_luu` nếu có. Trường này có thể vắng mặt. Giao diện có thể dùng để hiện nút “Quay lại xe” hoặc “Quay lại phụ kiện”. Nút gửi một câu bình thường. Client không được tự gán bộ lọc, ID thẻ hay trạng thái bộ nhớ.
- Khi danh sách mới về, bỏ vị trí đang chọn trên giao diện. Dùng `vi_tri` của chính danh sách đó. Sau khi xóa bộ nhớ, giữ lịch sử tách biệt với trạng thái hiện hành. Tải lại phiên nếu nhận phản hồi của UUID cũ.

Ví dụ trích từ chi tiết phiên khi đang tìm mũ và chưa chọn mẫu nào. Các ID bên dưới là minh họa.

```json
{
  "bo_loc": {"nhom": "phu-kien", "danh_muc": "mu-bao-hiem"},
  "ngu_canh": {
    "chu_de": "tu_van",
    "goi_y_gan_nhat": [{"vi_tri": 1, "ma_san_pham": "31", "ma_bien_the": "103"}],
    "ma_san_pham_quan_tam": null,
    "nhom_tam_luu": "xe-dap"
  }
}
```

### Thời hạn và dữ liệu riêng

1. [Bộ nhớ phiên](../../api/app/Services/Chat/ConversationMemoryService.php) dùng `phien_chat.bo_loc` cho nhu cầu hiện tại. Phần tạm lưu trong `ngu_canh.tam_luu` chỉ gồm bộ lọc hợp lệ của nhóm kia và hạn gốc tính bằng giây Unix. Không sao chép giá bán, tồn, thẻ, vị trí, mã đơn hoặc nội dung tin vào phần này.
2. `CHAT_MEMORY_MINUTES` mặc định 30 phút, tối đa bằng hạn phiên. Nếu khách hỏi xe lúc 10 giờ rồi chuyển sang phụ kiện lúc 10 giờ 20, nhu cầu xe vẫn hết hạn lúc 10 giờ 30 nếu khách chưa quay lại. Đọc phiên, gửi trùng và tra cứu kiến thức riêng không gia hạn nhu cầu cũ.
3. Khi bản tạm hết hạn, chi tiết phiên ẩn ngay tên nhóm. Máy chủ kiểm tra lại dưới khóa khi gửi tin. [Tác vụ dọn nền](../../api/routes/console.php) xóa phần quá hạn và giữ nguyên thời điểm cập nhật hội thoại. Hết hạn riêng phần tạm không đổi phiên bản danh sách còn hiệu lực. Hết hạn toàn bộ thì áp dụng quy tắc tăng phiên bản của 6A.
4. `DELETE /api/v1/chat/sessions/{id}/memory` với hai số phiên bản xóa cả hai bộ lọc và tham chiếu. Dữ liệu tin nhắn vẫn theo chính sách lịch sử. Không khôi phục bộ nhớ từ lịch sử, từ phiên khác hoặc bằng cách thử lại tin đã gửi.

## 4. Kiểm thử và giới hạn

[ConversationTopics](../../api/app/Services/Chat/ConversationTopics.php) nhận diện lệnh chuyển chủ đề trước khi xử lý đại từ. [ShoppingNeeds](../../api/app/Services/Chat/ShoppingNeeds.php) chọn điều kiện giữ lại. [CatalogSearch](../../api/app/Services/Chat/CatalogSearch.php) lọc lại từng SKU, kiểm tra nguồn cỡ và xếp hạng. [Bộ kiểm thử 6D](../../api/tests/Feature/ConversationTopicTest.php) kiểm tra luồng HTTP, thu hồi nguồn, giá và tồn thay đổi, người lái mới, hạn, gửi lặp, quyền truy cập và hai tab.

Để thử thêm trên dữ liệu khác, ghép mỗi câu ở cột đầu với từng câu trong cột thứ hai. Tạo phiên mới cho mỗi cặp, lưu lại `bo_loc` sau từng lượt. Sau hai câu đầu, gửi lần lượt “quay lại tìm xe”, “xem lại phụ kiện”, “quay lại chủ đề trước”, “bắt đầu lại”, “quay lại phụ kiện”. Ba lần quay lại đầu tiên phải khôi phục đúng điều kiện xe, phụ kiện, rồi xe. Hai lượt cuối phải có bộ lọc trống, kể cả khi từng có kết quả trước đó. Lần thử trong giao dịch đã hoàn tác trên máy phát triển đạt 12/12 cặp, tổng 84 lượt.

| Câu đầu, chọn một trong bốn | Câu tiếp theo, chọn một trong ba |
| --- | --- |
| “Đi học dưới 10 triệu”, “Xe địa hình”, “Giant Escape 3”, “Đi làm cao 170 cm” | “Chuyển sang mũ bảo hiểm”, “Chuyển sang bơm tay dưới 500k”, “Chuyển sang đèn trước” |

Chạy kiểm thử trên MySQL tách biệt. Dùng tên dự án Compose riêng để không đụng tới dữ liệu phát triển.

```powershell
docker compose -p tk6dtest -f compose.cart-test.yaml build api
docker compose -p tk6dtest -f compose.cart-test.yaml run --rm -T api php artisan test --filter="ConversationTopicTest|ConversationMemoryTest|ProductFollowupTest|ShoppingRankingTest"
docker compose -p tk6dtest -f compose.cart-test.yaml down
```

Phạm vi 6D là các mẫu câu tiếng Việt đã nhận diện trong cùng phiên. Bot chỉ giữ một bộ lọc gần nhất cho mỗi nhóm. Không có lịch sử nhiều bộ lọc cho từng mẫu hay từng người. Đã bổ sung [truy hồi tri thức theo ngữ cảnh ở 6E](TRUY_HOI_THEO_NGU_CANH_6E.md). Còn quản lý bộ nhớ trên React và đánh giá độc lập B04. Xem [kết quả và các nguồn chưa sẵn sàng](../bao-cao/tran-van-tho-khang.md#hien-tai).
