# 8C · Kiểm tra Gemini trong khung chat VELO7

Mục tiêu là kiểm tra một tin từ trình duyệt qua Laravel, đối chiếu câu trả lời với tài liệu đã duyệt, sau đó mở lại lịch sử. Chỉ dùng câu hỏi mẫu công khai. Không nhập thông tin tài khoản, liên hệ, thanh toán hoặc đơn hàng thật.

## Thử ngay trên web

1. Vào [trang chủ](http://localhost:5173/) và bấm biểu tượng chat hoặc mở [phiên tư vấn mới](http://localhost:5173/tu-van?phien=moi).
2. Để trống ô **Cho phép gửi câu hỏi công khai này tới Gemini nếu cần**. Gửi **Chọn xe gravel cho đường hỗn hợp**. Với dữ liệu mẫu đã duyệt, nhãn là **Tài liệu VELO7**. Bấm **[S1]** để đọc nguồn.
3. Nhập lại đúng câu này, tích ô rồi gửi. Nếu Gemini trả lời và qua được bước kiểm tra, nhãn là **Gemini · Theo tài liệu VELO7**. So sánh từng câu với đoạn trong **[S1]**. Câu trả lời có thể ngắn hơn, nhưng phải giữ nguyên ý bắt buộc. Hai bản có thể có nội dung giống nhau.
4. Kiểm tra ô đã tự bỏ tích. Gửi cùng câu lần nữa khi để trống. Tin mới phải dùng tài liệu tại máy. Mở rộng sang trang Tư vấn, tải lại và kiểm tra nguồn của tin cũ.
5. Thử **Đi học dưới 7 triệu**, **Cao một mét bảy mươi lăm chọn Escape 3 size S được chứ?** và **Tra đơn hàng của tôi**. Ngay cả khi tích ô, các luồng này vẫn do Laravel xử lý bằng dữ liệu cửa hàng, bảng cỡ hoặc quyền truy cập phiên.

## Đọc kết quả

- Ô đồng ý chỉ áp dụng cho tin hiện tại. Khi đủ điều kiện, Laravel dùng Gemini Embedding 2 để tìm tài liệu, sau đó dùng Gemini 3.1 Flash-Lite để chọn câu từ một đoạn đã duyệt. Dữ liệu gửi sang bộ sinh gồm câu hỏi công khai, các câu từ nguồn S1 và quy tắc chọn câu. Lịch sử, bộ lọc mua hàng và thông tin người dùng không nằm trong yêu cầu sinh.
- Chỉ ghi nhận thành công qua Gemini khi `kenh_tra_loi=gemini`, nội dung đúng nguồn và nút trích dẫn đọc được. HTTP 200 hoặc bộ đếm tăng riêng lẻ chưa đủ. Mở lịch sử kiểm tra lại nguồn, có thể ẩn nội dung nếu tài liệu đã bị thu hồi.
- Nếu chỉ thấy **Tài liệu VELO7**, có thể câu hỏi được giải quyết tại máy hoặc hệ thống đã dùng bản trích sau khi dịch vụ gặp lỗi. Khi thiếu bằng chứng, bot có thể hỏi lại. Không gửi dồn dập để ép hiện nhãn Gemini.

## Kết quả ngày 31/12/2026

Thử bằng Chrome và API phát triển với 147 nguồn công khai, 147 vector sẵn sàng. Mỗi phiên dùng hồ sơ khách mới. Không thay đổi giá, tồn, tài khoản hay cấu trúc MySQL. Ba phiên thử lưu tổng cộng 16 cặp tin nhắn. Phiên đầu để trống ô đồng ý cho cả 4 tin. Hai phiên sau mỗi phiên có 6 tin.

| Nơi gửi câu có cấp quyền | Nguồn kiểm tra | Từ Enter đến khi hiện phản hồi | Gửi lại câu khi để trống ô |
| --- | --- | --- | --- |
| Trang chủ · Chọn xe gravel cho đường hỗn hợp | `hd-gravel` | Gemini, 3.524 ms | Tài liệu tại máy, 1.687 ms |
| Trang Tư vấn · Nên chọn road hay gravel khi đường nhựa xen đường sỏi? | `hd-road-gravel` | Gemini, 3.249 ms | Tài liệu tại máy, 1.617 ms |

Cả hai ca giữ các câu bắt buộc theo đúng thứ tự của nguồn. Mở lại được S1 sau khi chuyển sang giao diện 360 px và tải lại trang. Gửi lại đúng mã yêu cầu trả về cùng mã tin. Đổi quyền trên mã cũ trả HTTP 409 với `TRUNG_MA_KHAC_CHE_DO`. Cả hai thao tác và việc tải lại đều không làm tăng bộ đếm.

- Trong mỗi phiên có gọi thật, bốn tin đầu gồm hướng dẫn không cấp quyền, chọn xe theo ngân sách, tra bảng cỡ và hỏi đơn hàng. Ba tin sau trong số này có tích ô. Tổng lượt gọi đến hết tin thứ tư vẫn bằng 0 ở cả hai bộ đếm.
- Đối chiếu trước và sau toàn bộ đợt thử, embedding từ 105 lên 107 trên trần nội bộ 800, sinh câu từ 0 lên 2 trên trần 30. Giữ nguyên cấu hình hạn mức. Hai phép đo trên diễn ra khi chạy bộ kiểm thử backend riêng. Chưa đủ mẫu để suy ra p95 hay tỷ lệ đúng chung.
- Không cố gây lỗi với dịch vụ thật. Các ca hết thời gian, HTTP 429, sai nội dung và nguồn bị thu hồi dùng [kiểm thử mô phỏng](../../api/tests/Feature/GroundedAnswerTest.php). [Câu R075](CHAT_8B6.md) vẫn cần chứng từ riêng. Việc kiểm định bằng bộ câu hỏi độc lập B04 còn mở.

Kiểm thử hồi quy trên MySQL tạm đạt 1.185 bài với 26.548 kiểm tra. Phía React đạt 191 bài, lint và build thành công. Các bài tự động chạy tách khỏi hai câu hỏi gọi Gemini thật.

## Cấu hình và kiểm tra tại máy

Chạy trong `CNM-be` với Docker phát triển. Máy cần có nguồn công khai và vector tương ứng. [Cách chuẩn bị kho tri thức](../../README.md) nằm trong README backend. Chỉ đặt khóa `GEMINI_API_KEY` trong `CNM-be/.env` cục bộ. Không đưa khóa vào Git, mã React, ảnh chụp hoặc báo cáo. Giữ nguyên trần gọi hiện có.

```dotenv
RAG_ENABLED=true
RAG_EMBED_PROVIDER=gemini
RAG_GEMINI_MODEL=gemini-embedding-2
RAG_GENERATE_ENABLED=true
RAG_ANSWER_MODEL=gemini-3.1-flash-lite
RAG_CHAT_ENABLED=true
```

Khi các dịch vụ phát triển khác đã chạy, áp dụng thay đổi cho API rồi kiểm tra. Dùng đúng bộ tệp Compose đã dùng khi khởi động. Nếu đang dùng riêng `compose.yaml`, bỏ `-f compose.yaml -f compose.dev.yaml` và dùng `--build` khi cần cập nhật mã trong ảnh Docker.

```powershell
docker compose -f compose.yaml -f compose.dev.yaml up -d --no-deps --wait api
docker compose exec -T api php artisan rag:answer --json
```

Lệnh thứ hai không có câu hỏi, chỉ đọc trạng thái. `enabled` cho biết RAG và sinh câu đã bật cùng nhau. `chat_enabled` là công tắc riêng cho khách. `gemini_key_configured` chỉ xác nhận có giá trị cấu hình. Kiểm tra cả tên hai mô hình, `remaining_minute`, `remaining_day`, `blocked_by` và `last_error` của `embedding` và `generation`. Đây là số liệu nội bộ của Laravel. Lượt gửi hỏng cũng có thể được tính. Không dùng số liệu này để kết luận về hóa đơn hoặc hạn mức nhà cung cấp.

**Tắt Gemini trong chat** bằng cách đặt `RAG_CHAT_ENABLED=false` rồi chạy lại hai lệnh. Chỉ chạy `docker compose start` sẽ giữ biến môi trường cũ của container. Cấu hình mẫu của nhóm vẫn tắt mặc định. Không cần xóa volume, nạp lại SQL hay tạo lại vector để đổi công tắc chat.

## Kiểm tra lặp lại trên Chrome

Kịch bản nằm ở `CNM/web/scripts/check-chat-gemini.cjs`. Xem README trong `CNM/web` để cài công cụ. Cần Chrome, `playwright-core`, Docker CLI, hai repo cạnh nhau, Vite tại `localhost:5173` và API phát triển tại `localhost:8080`. Chọn **một** lệnh khi chạy trong `CNM/web`.

| Lệnh | Phạm vi |
| --- | --- |
| `node scripts/check-chat-gemini.cjs` | 4 tin, để trống ô đồng ý, bộ đếm phải giữ nguyên |
| `node scripts/check-chat-gemini.cjs --live` | 6 tin, thử một câu công khai về gravel ở trang chủ |
| `node scripts/check-chat-gemini.cjs --live --compare` | 6 tin, thử một câu công khai so sánh road và gravel sau khi mở trang Tư vấn |

Mỗi lần chạy tạo một phiên khách có lưu tin ở MySQL phát triển. Mỗi lượt chạy `--live` còn gửi lại cùng mã và thử đổi quyền trên mã đó, tổng cộng 8 yêu cầu ghi. Giới hạn chat là 10 lượt/phút theo IP và phiên. Chờ ít nhất một phút giữa hai lần chạy. Tránh chạy đồng thời công việc khác dùng Gemini trên cùng cơ sở dữ liệu hoặc đúng lúc đổi ngày hạn mức. Kịch bản đối chiếu chênh lệch bộ đếm dùng chung, không tự thử lại khi lỗi.
