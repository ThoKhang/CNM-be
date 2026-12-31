# API phiên chat và tin nhắn · VELO7

Cập nhật ngày 30/12/2026 · [Hướng dẫn tư vấn](SHOPPING_ADVICE.md) · [Yêu cầu](CHAT_REQUIREMENTS.md) · [Kiểm thử](CHAT_TEST_REPORT.md) · [Postman lưu tin](Chat.postman_collection.json)

**Ba cách gửi tin.** Chỉ gửi nội dung và UUID để lưu. Thêm phiên bản bộ lọc để dùng SQL. Thêm cả xác nhận công khai để dùng [tư vấn tri thức](SINH_CAU_TRA_LOI_5.md) cho câu phù hợp. Nhân viên chưa thể tiếp quản trực tiếp.

## Chạy trên máy phát triển

Từ thư mục `CNM-be` đã cấu hình theo [README](../../README.md), khi bật Docker Desktop, dùng lệnh sau cho môi trường development.

```powershell
docker compose -f compose.yaml -f compose.dev.yaml up -d --build api
docker compose exec api php artisan migrate:status
docker compose exec api php artisan route:list --path=chat
```

Khi container development đang chạy, kiểm tra `migrate:status`. Chạy `docker compose exec api php artisan migrate` trên đúng DB local nếu còn chờ. Cần `2026_12_27_000003_extend_chat_sessions_and_messages`, `2026_12_29_000001_add_advice_to_chat_messages` và `2026_12_30_000002_add_conversation_memory_to_phien_chat` ở trạng thái `Ran`. Giữ dữ liệu hiện có và có thể để `RAG_ENABLED=false`.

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
| `POST /api/v1/chat/sessions/{id}/messages` | `ma_yeu_cau` UUID, `noi_dung` từ 1 đến 1.000 ký tự. Để tư vấn, gửi `phien_ban_bo_loc` và nên kèm `phien_ban_ngu_canh`. Mỗi số nguyên từ 0 đến 9007199254740991. Khi có phiên bản, có thể thêm `xac_nhan_cong_khai` với giá trị JSON `true` | Chỉ lưu tin trả 201, gửi lại trả 200. Tư vấn trả 200 với tin bot |
| `DELETE /api/v1/chat/sessions/{id}/memory` | JSON bắt buộc có `phien_ban_bo_loc` và `phien_ban_ngu_canh` lấy từ phiên hiện tại | 200, phiên sau khi xóa bộ nhớ, giữ lịch sử |
| `GET /api/v1/chat/sessions/{id}/messages` | `after_id` mặc định 0 và `per_page` mặc định 12, tối đa 50 | 200, tin theo ID tăng dần và con trỏ trang kế tiếp |

Các ID trả dạng chuỗi. Danh sách phiên xếp theo lần cập nhật mới nhất, sau đó theo ID giảm dần. Nếu chưa có tiêu đề, lượt tư vấn đầu dùng tên chung. Lượt chỉ lưu tin có thể dùng nội dung rút gọn. Máy chủ duy trì bộ lọc theo lời khách trong phiên.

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
    "phien_ban_ngu_canh": 0,
    "ngu_canh_het_han": null,
    "ngu_canh": {
      "chu_de": null,
      "goi_y_gan_nhat": [],
      "ma_san_pham_quan_tam": null
    },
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
{"ma_yeu_cau":"612952df-3fc8-45bf-840f-41b39e1393a8","noi_dung":"Xe đi học dưới 7 triệu màu đen","phien_ban_bo_loc":0,"phien_ban_ngu_canh":0}
```

Kết quả `data` gồm thông tin tin nhắn với `nguoi_gui=bot` và các trường `che_do`, `kenh_tra_loi`, `phien_ban_bo_loc`, `phien_ban_ngu_canh`, `kiem_tra_luc`, `san_pham`, `nguon`, `da_cap_nhat`. Khi đọc lại thẻ, dùng `cap_nhat_luc` cho thời điểm cập nhật. Cùng UUID có hai tin khác vai trò. Phân biệt bằng `ma_tin_nhan`. Lượt tiếp theo lấy phiên bản từ phản hồi hoặc tải lại phiên. Hiển thị cả câu và thẻ, đánh dấu mẫu `minh_hoa`. Xem [các trường hợp và ca thử](SHOPPING_ADVICE.md).

Từ 3.1A và 3.1B, thẻ tư vấn mới có `xep_hang` gồm điểm thô, điểm tối đa, điểm từng tiêu chí, lý do, sở thích chưa đạt. Hiển thị `ly_do` và `uu_tien_chua_dat`. Thiếu trường này khi tra SKU hoặc đọc lại lịch sử là bình thường. Điểm chỉ so sánh được trong cùng lượt. Nếu bot hỏi mốc giá, giữ đúng thứ tự thẻ gốc. Gửi “xe thứ hai” dưới dạng tin mới, giữ phiên bản trả về. Không gửi giá hay danh sách thẻ từ client. [Chi tiết chấm điểm và điều kiện loại](SHOPPING_ADVICE.md).

Ở 3.1C, `xep_hang.can_cu_muc_dich` có thể là `san_pham`, `danh_muc` hoặc `null`. Với `danh_muc` chỉ gợi ý theo nhóm. [Phiếu nội bộ](RAG_CURATION.md) chỉ xuất hiện khi xem chi tiết bằng API admin. Không gửi phiếu này qua thẻ tư vấn công khai.

### 7A.1 · Xe cần thử và phương án ngoài ngân sách

Hai thao tác **Xem xe ngoài ngân sách** và **Giữ ngân sách** là tin nhắn thông thường. Dùng cùng API, UUID và hai phiên bản như các lượt tư vấn khác. Mọi mức giá đều tính bằng đồng.

| Trường trong phản hồi | Cách hiển thị |
| --- | --- |
| `mau_tham_khao` | Ở lượt `thieu_nguon`, hiển thị riêng danh sách cần thử, theo đúng thứ tự. `san_pham` và `nguon` vẫn rỗng. Không gắn nhãn vừa người hoặc dùng điểm xếp hạng giả định. |
| `cho_xem_them` | Khi bằng `true`, cho phép hỏi lại về mức giá. Chỉ hiện nút cho tin bot mới nhất nếu ID phiên, phiên bản bộ lọc và phiên bản ngữ cảnh khớp. |
| `ngoai_ngan_sach` | Lượt xem riêng có một thẻ trong `san_pham`. Ghi rõ mức gốc `moc_gia` và số tiền vượt `chenh_lech`. Khi chênh lệch bằng 0, giá chạm biên mà điều kiện “dưới” đã loại. Không đánh dấu là trong ngân sách. |

Ngữ cảnh `thu_xe` cho phép hỏi “chiếc thứ hai” trong nhóm cần thử. Các xe đó không xuất hiện trong `ngu_canh.goi_y_gan_nhat`. Khi đọc lịch sử hoặc thử lại, dùng kết quả đã kiểm tra từ máy chủ. Không dựng lại đề xuất nếu thẻ đã bị ẩn, thay đổi giá, hết hàng hoặc mất nguồn. Không đưa thông tin đối chiếu nội bộ vào yêu cầu gửi lên.

### Bộ nhớ nhu cầu theo phiên

[Hướng dẫn 6A và 6B](BO_NHO_HOI_THOAI_6AB.md) có ví dụ chạy thử, hạn và quy tắc đổi tiêu chí. `GET` chi tiết trả thêm `ngu_canh` gồm chủ đề, ID thẻ theo vị trí gốc và sản phẩm quan tâm khi có căn cứ. Danh sách phiên chỉ có bộ lọc, hai phiên bản và hạn ngữ cảnh. Dữ liệu do máy chủ cập nhật. Tin cũ có thể chưa có phiên bản ngữ cảnh.

Gửi hai số phiên bản cùng mỗi lượt tư vấn mới. Khách cũ chỉ gửi phiên bản bộ lọc vẫn dùng được nhưng có thể bỏ lỡ thay đổi danh sách xe ở tab khác. Khi gửi lại cùng UUID, đừng thay trạng thái hiện tại bằng phiên bản cũ trong tin đã lưu. Nếu cần, tải lại chi tiết phiên.

Xóa bộ nhớ trên phiên bot đang hoạt động bằng `DELETE /api/v1/chat/sessions/7/memory`, ví dụ thân JSON `{"phien_ban_bo_loc":1,"phien_ban_ngu_canh":2}`. Dùng cùng cookie và XSRF như gửi tin. Đọc lại hai số từ kết quả. Lịch sử vẫn có thể chứa nhu cầu khách đã nói.

### Hỏi tiếp về thẻ đã xem

Xem [ví dụ 6C với 9 lượt tư vấn](THAM_CHIEU_SAN_PHAM_6C.md). Gửi câu chỉ vị trí hoặc đại từ qua API gửi tin thông thường, kèm cả hai phiên bản. Không thêm trường tự chọn của client.

- `vi_tri_tham_chieu` là mảng vị trí gốc bắt đầu từ 1 trong tin phản hồi. Chẳng hạn `[3,1]` giữ thứ tự khi so sánh xe 3 với xe 1. Tin hỏi lại có thể không kèm thẻ. Đề nghị khách xác nhận nếu đại từ chưa rõ.
- `ngu_canh.chu_de=tham_chieu` giữ danh sách gợi ý gốc của phiên. Khi quay lại cuộc trò chuyện, dùng `goi_y_gan_nhat[].vi_tri` để giữ đúng số kể cả khi một thẻ bị ẩn. Khi hỏi riêng hai xe, không tự chọn chiếc cuối làm sản phẩm quan tâm.
- `nguon[].nhan` có thể là `S1` hoặc `S2`. Thiếu bằng chứng cho một trong hai mẫu thì không hiển thị phép so sánh kỹ thuật. Không gửi giá, danh sách hoặc vị trí qua trường mới trong yêu cầu.

### Đổi chủ đề và quay lại tìm sản phẩm

[6D](CHUYEN_CHU_DE_6D.md) dùng cùng API gửi tin, không thêm tham số. Khi có nhóm còn hiệu lực để quay lại, chi tiết phiên trả thêm `ngu_canh.nhom_tam_luu` bằng `xe-dap` hoặc `phu-kien`. Trường này vắng mặt khi nhóm cũ đã hết hạn hoặc bị xóa. Không dựa vào `ngu_canh_het_han` của nhóm hiện tại để tự suy ra hạn nhóm kia.

Gửi “quay lại tìm xe” hoặc “quay lại phụ kiện” để lấy danh sách mới. Xóa vị trí đã chọn ở giao diện và đọc lại chi tiết phiên. Với “đổi người lái”, “bắt đầu lại” hoặc `DELETE /memory` của phiên, cả hai bộ lọc cũ đều được bỏ. Lịch sử được giữ nguyên.

### Truy hồi tri thức theo ngữ cảnh

[Xem luồng 6E](TRUY_HOI_THEO_NGU_CANH_6E.md). Dùng POST gửi tin với UUID và hai số phiên bản. Câu hỏi nối tiếp đã nhận diện như “còn khung và lốp thì sao?” không cần `xac_nhan_cong_khai`. Khi gửi kèm cờ này, các câu cần dùng ngữ cảnh vẫn được xử lý cục bộ. Không thêm ID sản phẩm, nguồn, trường `tiep_noi`, `cho_hoi` hay lịch sử vào yêu cầu.

- Với `tu_van` hoặc `so_sanh`, ghép `[S1]` và `[S2]` theo `nguon[].nhan`. Thứ tự hỏi có thể khác thứ tự trên màn hình. Không tự gắn nguồn có `ma_san_pham=null` vào một SKU.
- Bài hướng dẫn dòng xe có thể không kèm thẻ. Đọc lại chi tiết phiên để biết danh sách nào còn có thể tham chiếu. Với nguồn chỉ xác nhận tên mẫu, khách cần chọn đúng biến thể trước khi hỏi giá hoặc tồn.
- Với `hoi_lai`, gửi câu làm rõ bằng UUID mới. Với `thieu_nguon`, không dùng lại câu trả lời cũ hoặc trích riêng vế còn nguồn của phép so sánh. Nhận 409 thì tải lại phiên trước khi tiếp tục.

### Tự chọn nguồn trả lời và quyền dùng Gemini

[Từ 8B.5](CHAT_8B5.md), gửi tin tư vấn như thường lệ là đủ để tra danh mục và kho tri thức đã duyệt. `kenh_tra_loi` phản ánh bằng chứng còn hợp lệ khi đọc tin. `mysql` có thẻ, `rag` có tài liệu, `mysql_rag` có cả hai, `gemini` có câu trả lời đã kiểm chứng và tài liệu, `noi_bo` dành cho phản hồi không kèm thẻ hoặc trích dẫn. Trường này không đếm số lần gọi API.

Chỉ thêm cờ bên dưới nếu khách đồng ý cho câu hướng dẫn công khai này có thể được gửi đến Gemini.

```json
{"ma_yeu_cau":"bd0f6433-7202-401b-8ff3-0e5ad276dd77","noi_dung":"Chọn xe gravel cho đường hỗn hợp","phien_ban_bo_loc":0,"phien_ban_ngu_canh":0,"xac_nhan_cong_khai":true}
```

Gửi cờ theo từng lượt sau khi người dùng đồng ý. Thiếu phiên bản hoặc gửi cờ dạng chuỗi, số hay `false` trả 422. Bỏ hẳn cờ nếu không đồng ý. Gửi lại cùng UUID phải giữ nguyên câu hỏi và lựa chọn của lượt gửi đầu. Đổi quyền khi gửi lại có thể trả `409 TRUNG_MA_KHAC_CHE_DO`. Khi tắt gọi ngoài từ chat, câu tri thức dùng dữ liệu cục bộ. Giá, tồn và đơn cá nhân dùng luồng nghiệp vụ. Câu tri thức giữ nguyên bộ lọc và chỉ đưa câu hỏi hiện hành qua bước kiểm tra công khai.

Bot trả `tu_van` kèm nhãn `[S1]` và một phần tử trong `nguon` có `nhan`, `ma_nguon`, `phien_ban`, `ma_doan`, `ma_san_pham`, `tieu_de`, `duong_dan`. Hiện nguồn kể cả khi `san_pham` rỗng. Khi gặp `hoi_lai`, `thieu_nguon` hay `chuyen_admin`, dùng câu hướng dẫn của máy chủ. Đừng hiển thị rằng đã có nhân viên nhận phiên. Khi tải lại lịch sử, thay bản cũ bằng dữ liệu mới vì nguồn có thể đã bị thu hồi.

## Xử lý lỗi

| HTTP | Mã | Cách xử lý |
| --- | --- | --- |
| 401 | `CHUA_DANG_NHAP` | Bỏ Bearer token, dùng cookie phiên SPA |
| 403 | `KHONG_CO_QUYEN` | Tài khoản khóa hoặc quản trị đang dùng kênh khách. Dừng gửi |
| 404 | `KHONG_TIM_THAY` | Phiên không tồn tại hoặc thuộc người khác. Làm mới danh sách |
| 409 | `DANG_TU_VAN` | Chờ phản hồi rồi tải lại lịch sử trước khi gửi lại UUID |
| 409 | `PHIEN_DA_THAY_DOI` | Đã có tin xen vào trong lúc chờ. Đọc lại phiên và phiên bản trước khi hỏi tiếp |
| 409 | `TRUNG_MA_KHAC_NOI_DUNG` | Nếu đã sửa nội dung để gửi tin mới, dùng UUID mới |
| 409 | `PHIEN_CHI_DOC` | Phiên đã đóng hoặc hết hạn, cho phép mở phiên mới |
| 409 | `PHIEN_BAN_NGU_CANH_CU` | Ngữ cảnh đã đổi hoặc hết hạn. Đọc lại phiên và kiểm tra vị trí các thẻ trước khi gửi tiếp |
| 409 | `PHIEN_BAN_BO_LOC_CU` | Lấy trạng thái mới từ GET phiên trước khi gửi tiếp |
| 409 | `TRUNG_MA_KHAC_CHE_DO` | Gửi lại đúng yêu cầu gốc, không thêm hoặc bỏ trường phiên bản |
| 409 | `PHIEN_KHONG_DUNG_BOT` | Chờ nhân viên, dừng gửi yêu cầu tư vấn tự động |
| 419 | `CSRF_KHONG_HOP_LE` | Kiểm tra phiên hiện hành và lấy lại CSRF trước khi thử lại |
| 422 | `DU_LIEU_KHONG_HOP_LE` | Hiện `errors` bên cạnh trường tương ứng, bỏ trường ngoài hợp đồng |
| 429 | `QUA_NHIEU_YEU_CAU` | Đợi theo `Retry-After`. Mỗi phút giới hạn 10 lần gửi tin và xóa bộ nhớ cộng chung theo IP và theo chủ cùng phiên, 10 lần tạo phiên và 120 lượt đọc riêng |
| 500 | `LOI_HE_THONG` | Lưu mã truy vết. Đọc lại phiên và lịch sử trước khi người dùng thử lại cùng UUID và nội dung |

Phản hồi lỗi có `message`, `code`, `errors` và `request_id`. Khi báo lỗi chỉ cần mã tra cứu và bước tái hiện đã che nội dung cá nhân.

Từ [6F](KIEM_DINH_HOI_THOAI_6F.md), cả phản hồi lỗi trên nhóm đường dẫn `/api/v1/chat/sessions` dùng `Cache-Control: private, no-store`. Với lỗi hệ thống được Laravel ghi nhận, tìm sự kiện `chat.request_failed` theo `request_id`. Tránh đưa tin, tiêu đề, cookie hoặc thông tin cá nhân vào nhật ký phía trình duyệt. Khi chuyển người dùng hay phiên, hủy yêu cầu cũ và bỏ kết quả trả về muộn.
