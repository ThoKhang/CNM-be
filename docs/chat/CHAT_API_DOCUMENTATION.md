# API phiên chat và tin nhắn · VELO7

Cập nhật ngày 29/12/2026 · [Hướng dẫn tư vấn](SHOPPING_ADVICE.md) · [Yêu cầu](CHAT_REQUIREMENTS.md) · [Kiểm thử](CHAT_TEST_REPORT.md) · [Postman lưu tin](Chat.postman_collection.json)

**Gửi tin theo hai cách.** Bỏ qua `phien_ban_bo_loc` khi chỉ cần lưu câu hỏi. Gửi phiên bản hiện hành, bắt đầu từ 0, để nhận phản hồi bằng quy tắc và truy vấn MySQL. Chưa có Gemini và tiếp quản của nhân viên.

## Chạy trên máy phát triển

Từ thư mục `CNM-be` đã cấu hình theo [README](../../README.md), khi bật Docker Desktop, dùng lệnh sau cho môi trường development.

```powershell
docker compose -f compose.yaml -f compose.dev.yaml up -d --build api
docker compose exec api php artisan migrate:status
docker compose exec api php artisan route:list --path=chat
```

Khi container development đang chạy, kiểm tra `migrate:status`. Chạy `docker compose exec api php artisan migrate` trên đúng DB local nếu còn chờ. Cần cả `2026_12_27_000003_extend_chat_sessions_and_messages` và `2026_12_29_000001_add_advice_to_chat_messages` ở trạng thái `Ran`. Giữ dữ liệu hiện có và có thể để `RAG_ENABLED=false`.

## Chạy thử bằng Postman

1. Import [Chat.postman_collection.json](Chat.postman_collection.json). Chọn **No Auth**, bật Cookie Jar, dùng cửa sổ thử có cookie trống. Mặc định `base_url` là `http://localhost:8080`, `origin` là `http://localhost:5173`. Giữ cùng tên miền suốt lượt chạy.
2. Mở **Run collection**, chạy đúng thứ tự 01–10 trong một lượt. Bước 01 nhận cookie, 02 tạo phiên và sinh UUID. Collection tự lưu ID phiên, ID tin và đọc lại XSRF từ phản hồi trong lần chạy.
3. Kỳ vọng 20 kiểm tra đạt. HTTP 409 và 422 tại bước 07 và 08 là hai kết quả từ chối mong đợi. Mỗi lượt chạy thêm một phiên và một tin trên máy đích. Chỉ chạy trên dữ liệu thử.
4. Để kiểm tra người đăng nhập, đăng nhập bằng tài khoản khách thử ở cùng Cookie Jar trước khi chạy. Dùng một Cookie Jar khác với tài khoản khác để đọc URL phiên vừa tạo. Kỳ vọng 404. Không đưa cookie hay dữ liệu đăng nhập vào tài liệu.

## Giao tiếp từ React

Các yêu cầu dùng `Accept: application/json`. Gửi JSON bằng `Content-Type: application/json`. Cả khách vãng lai và người đăng nhập đều dùng cookie Laravel. Trước khi ghi, gọi `GET /sanctum/csrf-cookie` trên cùng host và gửi giá trị đã giải mã URL của cookie `XSRF-TOKEN` trong header `X-XSRF-TOKEN`. Với Axios bật `withCredentials` và `withXSRFToken`. Giữ đúng origin SPA. Không truyền Bearer token, ID chủ, vai trò hoặc mã khách.

| Phương thức và đường dẫn | Đầu vào | Thành công |
| --- | --- | --- |
| `POST /api/v1/chat/sessions` | `{}` hoặc `{"tieu_de_phien":"Mua xe đi học"}`. Nếu gửi tiêu đề, dùng 1–200 ký tự | 201, phiên mới |
| `GET /api/v1/chat/sessions` | `page` từ 1 đến 1.000.000, `per_page` mặc định 12, tối đa 50 | 200, `data` và `meta` gồm `page`, `per_page`, `total`, `last_page` |
| `GET /api/v1/chat/sessions/{id}` | ID nguyên dương của phiên | 200, một phiên thuộc người gọi |
| `POST /api/v1/chat/sessions/{id}/messages` | `ma_yeu_cau` UUID, `noi_dung` từ 1 đến 1.000 ký tự. Tùy chọn `phien_ban_bo_loc` nguyên từ 0 đến 9007199254740991 | Chỉ lưu tin trả 201, gửi lại trả 200. Tư vấn trả 200 với tin bot |
| `GET /api/v1/chat/sessions/{id}/messages` | `after_id` mặc định 0 và `per_page` mặc định 12, tối đa 50 | 200, tin theo ID tăng dần và con trỏ trang kế tiếp |

Các ID trả dạng chuỗi. Danh sách phiên xếp theo lần cập nhật mới nhất, sau đó theo ID giảm dần. Khi không đặt tiêu đề, tin đầu tiên cung cấp tiêu đề rút gọn. Dữ liệu bộ lọc hiện chỉ đọc, dành cho bước tư vấn nhiều lượt sau này.

### Ví dụ tạo phiên

```json
{
  "data": {
    "ma_phien_chat": "7",
    "tieu_de_phien": null,
    "che_do": "bot",
    "chi_doc": false,
    "bo_loc": {},
    "phien_ban_bo_loc": 0,
    "het_han": null,
    "ngay_tao": "2026-12-27T12:00:00.000000Z",
    "ngay_cap_nhat": "2026-12-27T12:00:00.000000Z"
  }
}
```

`che_do` biểu thị trạng thái phiên, mặc định `bot`. Các trạng thái còn lại là `cho_admin`, `admin` và `da_dong`. Khi `chi_doc=true`, vẫn đọc được lịch sử nhưng không thêm tin mới. Chưa áp dụng thời hạn cố định cho phiên mới. Khách mất cookie không còn quyền truy cập phiên cũ.

### Ví dụ lưu và đọc lại một tin

Gửi `POST /api/v1/chat/sessions/7/messages` với nội dung sau.

```json
{
  "ma_yeu_cau": "a26e19f2-41cb-4f80-a131-248174f64137",
  "noi_dung": "Mình cao 1m65, đi học, có khoảng 7 triệu."
}
```

```json
{
  "data": {
    "ma_tin_nhan": "121",
    "ma_phien_chat": "7",
    "ma_yeu_cau": "a26e19f2-41cb-4f80-a131-248174f64137",
    "nguoi_gui": "nguoi_dung",
    "noi_dung": "Mình cao 1m65, đi học, có khoảng 7 triệu.",
    "trang_thai": "da_luu",
    "thoi_gian_gui": "2026-12-27T12:00:05.000000Z"
  }
}
```

- Tạo UUID mới khi khách chủ động gửi một tin mới. Nếu mất phản hồi, giữ UUID và nội dung cũ để thử lại. Máy chủ bỏ khoảng trắng ở hai đầu và chuẩn hóa xuống dòng. Một mã có thể dùng độc lập ở phiên khác.
- `GET /api/v1/chat/sessions/7/messages?after_id=0&per_page=12` trả mảng `data`. Sau khi hiển thị, dùng `meta.after_id` cho lần tiếp theo. Nếu `has_more=true`, tiếp tục tải. Nếu không có tin mới, con trỏ giữ nguyên.
- Khi đã đọc tới tin 121 và không có tin tiếp, phản hồi là `{"data":[],"meta":{"per_page":12,"has_more":false,"after_id":"121"}}`. Khi đổi tài khoản, xóa bộ nhớ đệm của phiên cũ và danh sách tin.

### Gửi tin yêu cầu tư vấn

```json
{"ma_yeu_cau":"612952df-3fc8-45bf-840f-41b39e1393a8","noi_dung":"Xe đi học dưới 7 triệu màu đen","phien_ban_bo_loc":0}
```

Kết quả `data` gồm thông tin tin nhắn với `nguoi_gui=bot` và các trường `che_do`, `phien_ban_bo_loc`, `kiem_tra_luc`, `san_pham`, `nguon`, `da_cap_nhat`. Khi đọc lại thẻ, dùng `cap_nhat_luc` cho thời điểm cập nhật. Cùng UUID có hai tin khác vai trò. Phân biệt bằng `ma_tin_nhan`. Lượt tiếp theo lấy phiên bản từ phản hồi hoặc tải lại phiên. Hiển thị cả câu và thẻ, đánh dấu mẫu `minh_hoa`. Xem [các trường hợp và ca thử](SHOPPING_ADVICE.md).

Từ 3.1A và 3.1B, thẻ tư vấn mới có `xep_hang` gồm điểm thô, điểm tối đa, điểm từng tiêu chí, lý do, sở thích chưa đạt. Hiển thị `ly_do` và `uu_tien_chua_dat`. Thiếu trường này khi tra SKU hoặc đọc lại lịch sử là bình thường. Điểm chỉ so sánh được trong cùng lượt. Nếu bot hỏi mốc giá, giữ đúng thứ tự thẻ gốc. Gửi “xe thứ hai” dưới dạng tin mới, giữ phiên bản trả về. Không gửi giá hay danh sách thẻ từ client. [Chi tiết chấm điểm và điều kiện loại](SHOPPING_ADVICE.md).

Ở 3.1C, `xep_hang.can_cu_muc_dich` có thể là `san_pham`, `danh_muc` hoặc `null`. Với `danh_muc` chỉ gợi ý theo nhóm. [Phiếu nội bộ](RAG_CURATION.md) chỉ xuất hiện khi xem chi tiết bằng API admin. Không gửi phiếu này qua thẻ tư vấn công khai.

## Xử lý lỗi

| HTTP | Mã | Cách xử lý |
| --- | --- | --- |
| 401 | `CHUA_DANG_NHAP` | Bỏ Bearer token, dùng cookie phiên SPA |
| 403 | `KHONG_CO_QUYEN` | Tài khoản khóa hoặc quản trị đang dùng kênh khách. Dừng gửi |
| 404 | `KHONG_TIM_THAY` | Phiên không tồn tại hoặc thuộc người khác. Làm mới danh sách |
| 409 | `TRUNG_MA_KHAC_NOI_DUNG` | Nếu đã sửa nội dung để gửi tin mới, dùng UUID mới |
| 409 | `PHIEN_CHI_DOC` | Phiên đã đóng hoặc hết hạn, cho phép mở phiên mới |
| 409 | `PHIEN_BAN_BO_LOC_CU` | Lấy trạng thái mới từ GET phiên trước khi gửi tiếp |
| 409 | `TRUNG_MA_KHAC_CHE_DO` | Gửi lại đúng yêu cầu gốc, không thêm hoặc bỏ trường phiên bản |
| 409 | `PHIEN_KHONG_DUNG_BOT` | Chờ nhân viên, dừng gửi yêu cầu tư vấn tự động |
| 419 | `CSRF_KHONG_HOP_LE` | Kiểm tra phiên hiện hành và lấy lại CSRF trước khi thử lại |
| 422 | `DU_LIEU_KHONG_HOP_LE` | Hiện `errors` bên cạnh trường tương ứng, bỏ trường ngoài hợp đồng |
| 429 | `QUA_NHIEU_YEU_CAU` | Đợi theo `Retry-After`. Mỗi phút giới hạn 10 lần gửi theo IP và theo chủ cùng phiên, 10 lần tạo phiên và 120 lượt đọc riêng |

Phản hồi lỗi có `message`, `code`, `errors` và `request_id`. Khi báo lỗi chỉ cần mã tra cứu và bước tái hiện đã che nội dung cá nhân.
