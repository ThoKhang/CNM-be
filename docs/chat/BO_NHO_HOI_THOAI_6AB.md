# Bộ nhớ hội thoại 6A và 6B · VELO7

Backend Laravel, MySQL · Trần Văn Thọ Khang · 30/12/2026

**6A** quản lý trạng thái trên từng phiên chat, hạn sử dụng, phiên bản và quyền xóa. **6B** cập nhật nhu cầu mua xe theo những gì khách vừa nói. Mọi lượt trong ví dụ dưới đây chạy trên máy chủ của cửa hàng. Có thể để `RAG_ENABLED=false` và không cần khóa Gemini.

## 1. Thử ngay trên máy phát triển

Trong thư mục `CNM-be` đã cấu hình theo [README](../../README.md), có thể bỏ lệnh đầu khi Docker development đang chạy đúng bản mã. Xem `migrate:status` trước khi cập nhật đúng MySQL phát triển. Máy đã chạy migration rồi có thể gọi lại lệnh `migrate`.

```powershell
docker compose -f compose.yaml -f compose.dev.yaml up -d --build
docker compose exec api php artisan migrate:status
docker compose exec api php artisan migrate
docker compose exec api php artisan route:list --path=chat/sessions
docker compose exec api php artisan schedule:list
```

Cần thấy migration `2026_12_30_000002_add_conversation_memory_to_phien_chat` đã chạy, 6 đường dẫn phiên và lịch `chat:forget-expired`. Các thành viên chỉ cần nhận mã và chạy migration trên máy mình. Không trao đổi bản sao phiên khách, cookie hoặc tệp `.env`. Các gợi ý cụ thể tùy dữ liệu xe, tồn kho, trạng thái công bố và bảng cỡ tại lúc thử.

### Thử bốn lượt qua PowerShell

Chạy cả khối trong một cửa sổ. Dùng cookie của khách vãng lai mới. Nếu đổi địa chỉ, giữ cùng một hostname cho tất cả yêu cầu và dùng origin frontend đã cấu hình ở máy bạn. Mỗi lần thử tạo một phiên và tám tin trong MySQL phát triển. Lệnh cuối xóa riêng ngữ cảnh, lịch sử vẫn đọc được.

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

$chat = Invoke-ChatMemoryDemo POST $api @{ tieu_de_phien = 'Thử bộ nhớ 6AB' }
$url = "$api/$($chat.ma_phien_chat)"
foreach ($text in @('Đi học từ 6 đến dưới 10 triệu', 'Mình cao 1m72', 'Ưu tiên màu đen', 'Nâng trần lên 12 triệu')) {
    $answer = Invoke-ChatMemoryDemo POST "$url/messages" @{
        noi_dung = $text
        ma_yeu_cau = [guid]::NewGuid().ToString()
        phien_ban_bo_loc = $chat.phien_ban_bo_loc
        phien_ban_ngu_canh = $chat.phien_ban_ngu_canh
    }
    $chat = Invoke-ChatMemoryDemo GET $url
    $answer.noi_dung
    $chat.bo_loc | ConvertTo-Json -Compress
}
$cleared = Invoke-ChatMemoryDemo DELETE "$url/memory" @{
    phien_ban_bo_loc = $chat.phien_ban_bo_loc
    phien_ban_ngu_canh = $chat.phien_ban_ngu_canh
}
$cleared | Select-Object bo_loc, phien_ban_bo_loc, phien_ban_ngu_canh, ngu_canh_het_han
(Invoke-ChatMemoryDemo GET "$url/messages").Count
```

| Lượt | Đầu vào | Kết quả cần kiểm ở `bo_loc` |
| --- | --- | --- |
| 1 | Đi học từ 6 đến dưới 10 triệu | `muc_dich=["di_hoc"]`, `gia_tu=6000000`, `gom_gia_tu=true`, `gia_den=10000000`, `gom_gia_den=false` |
| 2 | Mình cao 1m72 | Thêm `chieu_cao_cm=172`, giữ mục đích và khoảng giá |
| 3 | Ưu tiên màu đen | Thêm `uu_tien_mau_sac="Đen"`. Xe màu khác vẫn có thể xuất hiện |
| 4 | Nâng trần lên 12 triệu | Từ 6 triệu đến hết 12 triệu, giữ đi học, chiều cao và màu ưu tiên |
| Xóa | `DELETE …/memory` | `bo_loc={}`, hết hạn bằng `null`, hai số phiên bản đều là 5 trong ví dụ, lịch sử có 8 tin |

Nếu thiếu bảng cỡ, bot có thể trả `thieu_nguon` mặc dù đã lưu đúng chiều cao. Nếu không có xe đạt mọi điều kiện, `khong_khop` vẫn giữ bộ lọc để khách sửa tiếp.

## 2. Giao ước giữa React và Laravel

Dùng [cookie, XSRF và mã lỗi chung](CHAT_API_DOCUMENTATION.md). Mọi ID sản phẩm, biến thể, tin và phiên đều là chuỗi. Hai số phiên bản là số nguyên JSON. Gọi `GET /api/v1/chat/sessions/{id}` khi mở hoặc quay lại phiên. Ví dụ rút gọn khi có gợi ý, ID dưới đây chỉ minh họa.

```json
{
  "data": {
    "ma_phien_chat": "7",
    "phien_ban_bo_loc": 1,
    "phien_ban_ngu_canh": 1,
    "ngu_canh_het_han": "2026-12-30T06:30:00.000000Z",
    "bo_loc": {
      "nhom": "xe-dap",
      "muc_dich": ["di_hoc"],
      "gia_den": 10000000,
      "gom_gia_den": false
    },
    "ngu_canh": {
      "chu_de": "tu_van",
      "goi_y_gan_nhat": [
        {"vi_tri": 1, "ma_san_pham": "31", "ma_bien_the": "105"},
        {"vi_tri": 2, "ma_san_pham": "42", "ma_bien_the": "126"}
      ],
      "ma_san_pham_quan_tam": null
    }
  }
}
```

- `GET /api/v1/chat/sessions` trả hạn và phiên bản từng phiên. Chỉ chi tiết phiên mới trả `ngu_canh` để tránh đọc hàng loạt thẻ xe.
- `POST /api/v1/chat/sessions/{id}/messages` nhận `ma_yeu_cau` là UUID, `noi_dung` và hai phiên bản vừa đọc. Mỗi lượt mới dùng UUID mới. Phản hồi tư vấn chứa hai số phiên bản sau lượt đó. Tin cũ trước migration có thể thiếu số phiên bản ngữ cảnh.
- `phien_ban_bo_loc` tăng khi điều kiện mua thay đổi hoặc bị xóa. `phien_ban_ngu_canh` tăng theo mỗi lượt bot kể cả tra SKU, hỏi lại, thay danh sách gợi ý hoặc chuyển sang nội dung khác. Lưu tin thường làm mất tham chiếu cũ khi có. Xóa chủ động luôn tăng phiên bản ngữ cảnh để hủy cả câu trả lời đang chờ. Hết hạn tăng phiên bản khi phiên còn trạng thái cần dọn.
- Để tương thích, chỉ gửi `phien_ban_bo_loc` vẫn tư vấn được, nhưng thiếu bảo vệ khi hai tab cùng bộ lọc mà khác danh sách. Bỏ cả hai phiên bản chỉ lưu tin khách. Chỉ gửi `phien_ban_ngu_canh` hoặc tự gán `bo_loc`, `ngu_canh`, ID thẻ hay chủ phiên sẽ nhận 422.
- Gửi lại đúng UUID, nội dung và chế độ sau lỗi mạng nhận tin đã lưu, kể cả sau khi xóa ngữ cảnh. Tin đó có thể mang phiên bản cũ. Không lùi phiên bản phía giao diện. Khi chưa rõ trạng thái hiện tại, đọc lại phiên. Thay nội dung với cùng UUID trả 409.
- `DELETE /api/v1/chat/sessions/{id}/memory` nhận thân JSON gồm đúng hai phiên bản. Ví dụ `{"phien_ban_bo_loc":1,"phien_ban_ngu_canh":2}`. Cần cookie, XSRF và quyền của chủ phiên bot đang mở. Phản hồi 200 là trạng thái đã xóa. Dùng chung giới hạn ghi với gửi tin. Thao tác này giữ tiêu đề, phiên, tin cũ và nguồn trích dẫn trong lịch sử.
- Với 409 `PHIEN_BAN_NGU_CANH_CU`, `PHIEN_BAN_BO_LOC_CU` hoặc `PHIEN_DA_THAY_DOI`, tải lại phiên và tin mới, cho khách kiểm tra rồi mới gửi tiếp. Đừng tự đổi số phiên bản và gửi lại câu dựa vào thứ tự xe cũ. Phiên của người khác trả 404. Phiên đóng hoặc hết hạn chỉ đọc lịch sử.

## 3. Cách bộ nhớ hoạt động

[Migration](../../api/database/migrations/2026_12_30_000002_add_conversation_memory_to_phien_chat.php) mở rộng `phien_chat`. Giữ `bo_loc` và `phien_ban_bo_loc`. Thêm `ngu_canh` JSON có thể rỗng, `phien_ban_ngu_canh` bắt đầu từ 0 và `ngu_canh_het_han` có chỉ mục. Phiên cũ tính hạn từ `ngay_cap_nhat`, không dựng lại gợi ý bằng cách dò lịch sử. Tin mới ghi phiên bản vào `tin_nhan_chat.thong_tin_tu_van` hiện có.

1. [ChatSessionService](../../api/app/Services/Chat/ChatSessionService.php) kiểm tra đúng chủ phiên. Khách vãng lai gắn với cookie phiên web. Hai phiên của cùng một người vẫn độc lập. Đăng nhập không nhập bộ nhớ vãng lai vào tài khoản.
2. [ChatMessageService](../../api/app/Services/Chat/ChatMessageService.php) khóa dòng phiên trong giao dịch. Kiểm tra gửi lặp trước, sau đó kiểm tra hạn và phiên bản. Cặp tin khách, tin bot và cập nhật bộ nhớ cùng thành công hoặc cùng hủy.
3. [ShoppingNeeds](../../api/app/Services/Chat/ShoppingNeeds.php) phân tích câu mới trên bản sao bộ lọc. [ShoppingFilters](../../api/app/Services/Chat/ShoppingFilters.php) giới hạn khóa và kiểu giá trị. Bộ nhớ có cấu trúc không chứa bản sao câu nói, số điện thoại, OTP, địa chỉ, mã đơn hay giá và tồn kho của thẻ. Tin nhắn gốc vẫn được lưu theo cơ chế lịch sử. Tránh nhập thông tin đăng nhập vào chat.
4. [ConversationMemoryService](../../api/app/Services/Chat/ConversationMemoryService.php) lưu chủ đề và ID tin bot cùng phiên. [ChatReplyReader](../../api/app/Services/Chat/ChatReplyReader.php) đọc lại danh mục và tình trạng nguồn. Nếu thẻ thứ nhất bị ẩn, thẻ thứ hai vẫn mang `vi_tri=2`. Bot không dùng lại xe đã ẩn hoặc hết hàng để so mốc giá. Một kết quả duy nhất do xếp hạng không tự trở thành lựa chọn của khách.
5. Trạng thái `chu_de` có thể là `nhu_cau`, `tu_van`, `so_sanh`, `sku`, `cho_moc_gia`, `kien_thuc`, `tham_chieu` hoặc `null`. Sản phẩm quan tâm có thể được nhận diện từ SKU, một tên mẫu rõ ràng hoặc nguồn có mã xe còn hợp lệ. Tra SKU riêng không thay thế điều kiện mua trước đó.
6. Nhánh tri thức của giai đoạn 5 tiếp tục nhận riêng câu hiện tại theo cờ xác nhận từng tin. Bộ nhớ không tự bật Gemini, không ghép lịch sử vào yêu cầu gửi ra ngoài. Khi phải chờ câu trả lời, hệ thống nhả khóa SQL rồi kiểm tra lại phiên bản và tin cuối trước khi ghi. Tin xen vào hoặc thao tác xóa có thể khiến kết quả bị hủy.
7. [Truy hồi 6E](TRUY_HOI_THEO_NGU_CANH_6E.md) có thể giữ mã thông số cần đối chiếu tiếp và câu hỏi chờ chiều cao. Chỉ đọc lại nguồn còn hợp lệ trong cùng phiên. Các trường này thuộc máy chủ và không có trong yêu cầu từ React.

### Quy tắc sửa nhu cầu

| Câu tiếp theo | Cách xử lý |
| --- | --- |
| “Cuối tuần còn đi phượt” sau “đi học” | Thêm `di_tour` vào danh sách. Cần thỏa cả hai mục đích |
| “Đổi sang đi làm” | Thay mục đích, giữ các điều kiện còn lại |
| “Ưu tiên Giant”, rồi “không lấy Trek” | Giữ ưu tiên Giant và loại Trek |
| “Bỏ màu đen”, “bỏ màu”, “quên chiều cao” | Lần lượt loại đen, xóa mọi điều kiện màu, gỡ số đo |
| “Đổi giá tối thiểu thành 7 triệu” | Giữ giá trần và điều kiện có tính mức trần hay không |
| “Tăng 2tr”, khoảng giá đảo ngược hoặc hai chiều cao | Hỏi lại, giữ điều kiện hợp lệ trước đó |
| “Bơm tay” sau khi hỏi xe | Bỏ ngân sách và số đo của xe. Giữ màu khách đã chọn, trừ khi khách yêu cầu bỏ màu |
| “Mua cho em trai” | Ngừng dùng số đo cũ. Hỏi lại nếu chưa rõ người lái mới |
| “Bắt đầu lại”, “xóa bộ lọc” | Bỏ nhu cầu trước đó và ngừng dùng danh sách cũ |
| “Còn xe nào rẻ hơn?” sau nhiều gợi ý | Hỏi khách chọn mốc, có thể trả lời “xe thứ hai”. Giá được đọc lại từ SKU |

Khi [chuyển nhóm](CHUYEN_CHU_DE_6D.md), bot chỉ dùng lại mức giá cũ nếu khách nói rõ “giữ ngân sách”. Màu đã chọn được giữ theo S034. Nhắn “bỏ màu” để gỡ điều kiện màu. Phần tạm lưu của nhóm kia giữ đúng hạn cũ. Chỉ tên nhóm được trả qua `ngu_canh.nhom_tam_luu`. “Quay lại tìm xe” truy vấn lại danh mục. “Bắt đầu lại” và xóa bộ nhớ bỏ cả hai nhóm.

Phạm vi hiện tại dùng từ điển và quy tắc tiếng Việt. Từ [6C](THAM_CHIEU_SAN_PHAM_6C.md), bot có thể trả lời “chiếc thứ hai dùng phanh gì?” khi có nguồn phù hợp và giữ vị trí xe ở chủ đề `tham_chieu`. Chưa có ghi nhớ xuyên phiên, tự tổng hợp câu chuyện cũ hay màn hình React quản lý bộ nhớ.

## 4. Hạn lưu và vận hành

Mặc định là 30 phút từ lượt tư vấn hữu ích, tối đa đến hạn phiên. Đặt `CHAT_MEMORY_MINUTES` trong `CNM-be/.env` từ 1 đến 1440 rồi tạo lại container API và scheduler nếu muốn đổi. Đổi cấu hình áp dụng cho lần gia hạn tiếp theo. Đọc, gửi lại UUID, lưu tin thường, hỏi đơn hàng và yêu cầu nhạy cảm không làm mới số đo. Tất cả mốc API là UTC.

Khi hết hạn, phiên trả trạng thái đã quên ngay cả khi scheduler dừng. GET tính trên bản sao nên không thay đổi MySQL. Lượt ghi hợp lệ hoặc lịch mỗi 5 phút sẽ dọn dữ liệu đã hết hạn. Tác vụ lấy khóa rồi kiểm lại để tránh xóa nhu cầu vừa được cập nhật. Chạy dọn bằng tay khi cần trên đúng môi trường.

```powershell
docker compose exec api php artisan chat:forget-expired
```

Lệnh chỉ báo số phiên đã dọn. Nếu dừng scheduler lâu, dữ liệu hết hạn vẫn có thể nằm trong các cột MySQL đến lần dọn tiếp theo. Xóa bộ nhớ không thay thế quy trình xóa lịch sử hoặc dữ liệu tài khoản.

## 5. Kiểm thử lặp lại

Dùng MySQL thử riêng của [compose.cart-test.yaml](../../compose.cart-test.yaml). Tên dự án `tk6abtest` dành riêng cho lần chạy này. Không chạy bộ kiểm thử trên MySQL có dữ liệu của nhóm.

```powershell
docker compose -p tk6abtest -f compose.cart-test.yaml build api
docker compose -p tk6abtest -f compose.cart-test.yaml run --rm -T api php artisan test --filter="ConversationMemoryTest|ChatSessionTest|ShoppingAdviceTest|ShoppingRankingTest|GroundedAnswerTest"
docker compose -p tk6abtest -f compose.cart-test.yaml run --rm -T api php artisan test tests/Integration/ConversationMemoryConcurrencyTest.php
docker compose -p tk6abtest -f compose.cart-test.yaml down
```

- [Kiểm thử phiên](../../api/tests/Feature/ConversationMemoryTest.php) bao gồm vòng đời, phiên bản, quyền sở hữu, yêu cầu giả mạo và 120 tổ hợp cập nhật điều kiện. Đây là các tổ hợp bộ lọc, chưa phải 120 cuộc trò chuyện thực tế.
- [Kiểm thử đồng thời](../../api/tests/Integration/ConversationMemoryConcurrencyTest.php) dùng hai tiến trình PHP riêng và MySQL. Hai UUID khác nhau ở cùng phiên bản chỉ ghi thành công một lượt. Hai lần gửi cùng UUID nhận cùng mã tin bot.
- [Kiểm thử câu trả lời](../../api/tests/Feature/GroundedAnswerTest.php) mô phỏng thu hồi nguồn và xóa ngữ cảnh khi đang chờ. [Kiểm thử chủ phiên](../../api/tests/Feature/ChatSessionTest.php) kiểm tra cookie khác và đăng nhập sau khi chat vãng lai.

Xem [phiếu Thọ Khang](../bao-cao/tran-van-tho-khang.md#hien-tai) để đối chiếu kết quả và phần còn thiếu.
