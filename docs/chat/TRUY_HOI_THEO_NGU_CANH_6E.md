# 6E · Truy hồi tri thức theo ngữ cảnh cuộc trò chuyện

Cập nhật ngày 30/12/2026 cho backend CNM-be. Người phụ trách là Trần Văn Thọ Khang. Đọc trước [bộ nhớ phiên](BO_NHO_HOI_THOAI_6AB.md), [tham chiếu thẻ](THAM_CHIEU_SAN_PHAM_6C.md) và [chuyển chủ đề](CHUYEN_CHU_DE_6D.md).

## 1. Khi nào bot có thể trả lời tiếp

Khách đang xem danh sách xe địa hình và đã chọn chiếc thứ hai. Khi họ hỏi “còn khung và lốp thì sao?”, máy chủ tìm đúng hai thông số trong hồ sơ đã duyệt của sản phẩm đó. Nếu khách hỏi tiếp “còn xe đầu tiên thì sao?”, máy chủ giữ yêu cầu về khung và lốp, đổi sang ID của xe đầu tiên và kiểm lại nguồn. Nếu chiếc đầu tiên vừa bị ẩn, bot hỏi lại vị trí hợp lệ. Không dịch xe số hai lên thay.

| Tình huống | Căn cứ trả lời | Khi thiếu dữ liệu |
| --- | --- | --- |
| “Còn phanh và phuộc thì sao?” | Mẫu đang chọn, tối đa ba thông số trong cùng một đoạn được xác minh | Nhiều lựa chọn thì hỏi vị trí. Thiếu một trường thì trả `thieu_nguon` |
| “So sánh khung và lốp xe thứ hai với xe đầu tiên” | Hai mẫu, hai nguồn theo thứ tự hỏi. `[S1]` ứng với xe thứ hai, `[S2]` ứng với xe đầu tiên | Không đủ hai nguồn thì không đưa kết luận so sánh |
| “Nó có hợp với nhu cầu của tôi không?” | Đối chiếu mục đích đang lọc với danh mục hiện hành và dẫn mô tả đã duyệt của mẫu xe | Thiếu mục đích thì hỏi lại. Không kết luận thay cho kiểm tra cỡ, giá hoặc tồn |
| “Nó có hợp đi đường mòn không?” | Chỉ kiểm tra giả định ở câu này. “Có hợp với tôi không?” ở lượt sau vẫn dùng nhu cầu đang lọc | Nêu rõ nếu danh mục chưa đủ căn cứ. Không tự đổi mục đích mua |
| “Dòng xe này phù hợp với ai?” | Bài hướng dẫn đúng dòng xe của thẻ đã chọn hoặc danh sách cùng loại | Nhiều dòng hoặc chưa biết dòng thì hỏi lại. Thiếu đúng bài thì dừng |
| “Tôi nên chọn size nào?” ngay sau khi hỏi thông số một mẫu qua RAG | Bảng cỡ của chính mẫu vừa được trích dẫn và một chiều cao hợp lệ | Thiếu chiều cao thì hỏi. Nếu hai cỡ cùng phù hợp, hiện cả hai. Không tự chọn SKU |
| “Nó còn hàng không?” | Đọc lại biến thể trong MySQL nếu đã có thẻ | Nếu chỉ có tài liệu của mẫu, yêu cầu khách chọn cấu hình hoặc cung cấp SKU |

## 2. Luồng xử lý phía Laravel

1. [ChatMessageService](../../api/app/Services/Chat/ChatMessageService.php) định tuyến câu hiện tại. [ConversationMemoryService](../../api/app/Services/Chat/ConversationMemoryService.php) kiểm tra hạn, phiên bản và tham chiếu tới tin từ đúng phiên. Việc ghi hai tin và cập nhật bộ nhớ nằm trong cùng giao dịch.
2. [ConversationTopics](../../api/app/Services/Chat/ConversationTopics.php) xử lý bắt đầu lại, đổi người đi xe, đổi nhóm, tìm lại và câu về cả dòng xe. Nhóm tạm lưu không được dùng để trả lời câu hỏi ngầm. Khách cần yêu cầu quay lại nhóm đó.
3. [ProductReference](../../api/app/Services/Chat/ProductReference.php) tách vị trí và đại từ. [KnowledgeIntent](../../api/app/Services/Chat/KnowledgeIntent.php) nhận diện nhóm từ đã biết. Chỉ các mã hợp lệ như `khung+lop`, `mo_ta` hay `nhu_cau` được giữ để hỏi tiếp. Không ghi lại câu cũ vào bộ nhớ cấu trúc. Trường `cho_hoi` dùng khi chờ khách làm rõ. Trường `tiep_noi` chỉ dùng khi trước đó đã trả được thông tin có nguồn.
4. [ProductFollowup](../../api/app/Services/Chat/ProductFollowup.php) kiểm tra vị trí trên danh sách gốc đã làm mới hoặc lấy ID mẫu từ trích dẫn còn hiệu lực. Khi vừa hỏi chiều cao theo nguồn, câu trả lời độc lập như “170 cm” hay “tôi cao một mét bảy” dùng cho lần đối chiếu ấy. Bộ lọc mua không bị sửa từ câu trả lời làm rõ này.
5. [ContextualKnowledge](../../api/app/Services/Rag/ContextualKnowledge.php) lấy hồ sơ hoặc bảng cỡ đã duyệt qua [KnowledgeReader](../../api/app/Services/Rag/KnowledgeReader.php). Truy vấn cấu trúc dùng đúng ID, tên chuẩn và các trường đã nhận diện. [ModelEvidence](../../api/app/Services/Rag/ModelEvidence.php) kiểm tra bằng chứng trong tài liệu. [AnswerEvidence](../../api/app/Services/Rag/AnswerEvidence.php) dựng nội dung và trích dẫn. Nếu có nhiều đoạn tranh chấp hoặc thiếu trường thì từ chối kết luận.
6. Với câu hỏi về dòng xe, hệ thống dùng nhánh tìm kiếm cục bộ của [SemanticSearch](../../api/app/Services/Rag/SemanticSearch.php) với truy vấn đã định sẵn. Chỉ nhận bài đúng mã `hd-dia-hinh`, `hd-duong-truong`, `hd-do-thi` hoặc `hd-gravel`. Khi đang tham chiếu danh sách, lời giải thích về dòng xe giữ vị trí đã chọn để có thể hỏi tiếp về SKU.
7. [ChatReplyReader](../../api/app/Services/Chat/ChatReplyReader.php) kiểm lại nguồn khi đọc lịch sử và gửi lại cùng UUID. Nếu một nguồn của cặp so sánh bị thu hồi, máy chủ bỏ cả kết quả so sánh. Giao diện cần dùng phản hồi mới nhất từ API.

### Bộ nhớ và quyền gửi dữ liệu

- Ngữ cảnh được giải quyết tại máy chủ. Giá, ngân sách, số đo, đơn riêng, ID phiên và lịch sử không được ghép vào yêu cầu gửi Gemini. Câu hỏi nối tiếp thuộc luồng trên vẫn chạy cục bộ khi gửi kèm `xac_nhan_cong_khai=true`.
- Một câu kiến thức độc lập có thể dùng luồng [giai đoạn 5](SINH_CAU_TRA_LOI_5.md) khi người dùng đồng ý cho chính lượt đó và cấu hình cho phép. Không tự kế thừa sự đồng ý. Không gửi `false` hay chuỗi `"true"` thay cho việc bỏ trường hoặc dùng boolean `true`.
- Bộ nhớ dùng cột hiện có trên `phien_chat`. Không có bảng mới. Hai mã nội bộ `tiep_noi` và `cho_hoi` do máy chủ quản lý. Client không gửi nguồn, câu viết lại, lịch sử hoặc ID mẫu để thay thế ngữ cảnh.
- Các tin đã lưu có thể vẫn chứa nội dung từng hỏi. `DELETE /api/v1/chat/sessions/{id}/memory` xóa bộ nhớ đang dùng và nhóm tạm lưu, giữ lịch sử. Bot không tìm ngược trong lịch sử để phục hồi bộ nhớ đã xóa.

## 3. Chạy thử chín lượt qua HTTP

Chạy từ `CNM-be` sau khi làm theo [README](../../README.md). Cần danh mục mẫu, migration bộ nhớ và các tài liệu đã duyệt. Dùng `docker compose up -d` nếu dịch vụ chưa chạy. Đoạn PowerShell dưới đây tạo một phiên vãng lai và lưu 18 tin thử. Không cần gọi Gemini. Gửi đủ cookie và XSRF theo [hợp đồng API](CHAT_API_DOCUMENTATION.md).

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

$chat = Invoke-ChatMemoryDemo POST $api @{ tieu_de_phien = 'Thử truy hồi theo ngữ cảnh 6E' }
$url = "$api/$($chat.ma_phien_chat)"
$questions = @(
    'Xe địa hình',
    'Chiếc thứ hai',
    'Còn khung và lốp thì sao?',
    'Còn xe đầu tiên thì sao?',
    'So sánh khung và lốp xe thứ hai với xe đầu tiên',
    'Bắt đầu lại, đi học dưới 10 triệu',
    'Xe thứ ba có hợp với nhu cầu của tôi không?',
    'Dòng xe này phù hợp với ai?',
    'Nó còn hàng không?'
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
    Write-Output ($answer.nguon.ma_nguon -join ',')
}
$chat | Select-Object bo_loc, phien_ban_bo_loc, phien_ban_ngu_canh, ngu_canh_het_han
```

Với dữ liệu phát triển ngày kiểm tra, hai lượt hỏi khung và lốp trả lần lượt `sp-trek-marlin-5-gen-3` và `sp-giant-talon-2`. Lượt so sánh có đủ hai nguồn. Sau khi bắt đầu lại, chiếc thứ ba là Giant Escape 3. Nguồn hướng dẫn của dòng xe là `hd-do-thi`. Câu hỏi cuối kiểm tra `GES3-A-M`. Tên xe và SKU có thể thay đổi khi giá, tồn hoặc dữ liệu thay đổi.

Nếu gặp 409, tải lại chi tiết phiên và kiểm tra hai số phiên bản. Nếu gặp 429, chờ theo `Retry-After`. Nếu gặp `thieu_nguon`, kiểm tra phiên bản, phạm vi duyệt, thời hạn và đúng mã sản phẩm. Không duyệt tài liệu chỉ để khớp kết quả minh họa.

## 4. Kiểm định và giới hạn

Chạy trên MySQL thử riêng. Từ thư mục `CNM-be`, dùng các lệnh sau.

```powershell
docker compose -p tk6etest -f compose.cart-test.yaml build api
docker compose -p tk6etest -f compose.cart-test.yaml run --rm -T api php artisan test --filter="ConversationKnowledgeTest|GroundedAnswerTest|ConversationTopicTest|ProductFollowupTest|ConversationMemoryTest"
docker compose -p tk6etest -f compose.cart-test.yaml down
```

- [Kiểm thử hội thoại](../../api/tests/Feature/ConversationKnowledgeTest.php) kiểm tra đổi mẫu, câu rút gọn, so sánh, quyền truy cập, nguồn hết hạn hoặc bị thu hồi, yêu cầu lặp và hai tab. [Kiểm thử dịch vụ sinh câu](../../api/tests/Feature/GroundedAnswerTest.php) mô phỏng Gemini qua HTTP để kiểm tra phạm vi dữ liệu và sự đồng ý từng lượt.
- Lần rà dữ liệu phát triển đã kiểm tra 198 giá trị thuộc 27 nhóm thông số trong tập 35 hồ sơ sản phẩm công bố. Đây là kiểm tra kết quả truy hồi so với dữ liệu lưu trong kho. Việc đối chiếu lại tài liệu hãng và xác nhận phiên bản hàng đang bán vẫn cần thực hiện khi cập nhật nguồn.
- Đo tại máy phát triển bằng cách chạy lại chín câu HTTP ở trên, thêm “bắt đầu lại” và “còn khung và lốp thì sao?” vào cuối. Lặp sáu phiên riêng trong giao dịch đã hoàn tác, chặn HTTP đi ra ngoài. Đủ 66/66 lượt đúng chế độ và mã nguồn dự kiến. Thời gian nội bộ `ChatMessageService::store` có trung vị 23,62 ms và phân vị 95 là 59,92 ms. Số đo này không bao gồm trình duyệt, mạng, tải đồng thời của khách hay Gemini thật.
- Giới hạn hiện có là các cách diễn đạt tiếng Việt được nhận diện, tối đa hai sản phẩm và ba trường kỹ thuật mỗi mẫu trong lượt so sánh. Chưa xử lý mọi câu hỏi mở, chưa ghi nhớ xuyên phiên hay ghép giao diện React. Xem [phiếu Thọ Khang](../bao-cao/tran-van-tho-khang.md#hien-tai) để theo dõi kết quả và phần còn lại.
