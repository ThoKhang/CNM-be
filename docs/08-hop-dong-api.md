# Hợp đồng API đề xuất · Shop xe đạp

[Thư mục tài liệu](README.md) · Nhóm 7ae · Bản kế hoạch ngày 19/12/2026

## 1. Thỏa thuận trước khi viết mã

Đã triển khai `GET /api/v1/health`, `GET /up`, `GET /sanctum/csrf-cookie`, `POST /api/v1/auth/register`, `POST /api/v1/auth/verify`, `POST /api/v1/auth/resend`, `POST /api/v1/auth/login`, `GET /api/v1/me`, `POST /api/v1/auth/logout` và [chín API giỏ hàng UC07](cart/CART_API_DOCUMENTATION.md). Các API nghiệp vụ còn lại bên dưới là đề xuất v1. MH và NH thống nhất bộ mẫu JSON ngày 19–20/12. Mỗi chủ phần cập nhật hợp đồng và ví dụ trước khi đổi trường. Dùng file này để FE thử với mock và BE viết test đáp ứng cùng dữ liệu.

- Đường dẫn dưới đây mặc định có tiền tố `/api/v1`. Ngoại lệ ghi rõ. API trả JSON UTF-8. Dùng `Accept: application/json`, `Content-Type: application/json` khi gửi JSON, `multipart/form-data` khi tải ảnh. Dùng cookie phiên và CSRF cho SPA.
- Tên trường theo tiếng Việt không dấu như DB, URL dùng tiếng Anh. ID bigint trả dạng chuỗi để tránh mất độ chính xác trong JavaScript. Tiền là số nguyên VND trong phạm vi an toàn đã kiểm tra. Số lượng là số nguyên dương. Ngày giờ ISO 8601 có múi giờ. Các cờ là boolean. Thuộc tính không tồn tại ghi `null` theo hợp đồng.
- Danh sách dùng `page` bắt đầu từ 1, `per_page` mặc định 12, tối đa 50. Sắp xếp thêm khóa chính khi trùng giá hoặc thời gian. Trả `data` và `meta` gồm `page, per_page, total, last_page`. Mã 201 cho tạo mới, 200 cho đọc hoặc thay đổi, 202 khi chờ xử lý và 204 khi không có nội dung.
- Cách ghi `CRUD /path` dưới đây nghĩa là `GET /path`, `GET /path/{id}`, `POST /path`, `PATCH /path/{id}`, `DELETE /path/{id}`. Nếu có lịch sử phải từ chối xóa hoặc vô hiệu hóa theo từng nghiệp vụ. Không cho trình duyệt tự quyết vai trò, người sở hữu, giá cuối hoặc trạng thái đã thu.

### Thử kết nối với backend

Cài đặt theo [hướng dẫn Docker](10-cai-dat-mysql.md). FE chạy ở `http://localhost:5173` gọi `GET http://localhost:8080/api/v1/health`. Kết quả `200 {"status":"ok"}` cho biết Laravel truy cập được các bảng đại diện của shop và RAG. Khi truy vấn kiểm tra gặp lỗi kết nối hoặc thiếu bảng, API trả `503 {"status":"unavailable"}`. Đây là route kiểm tra dịch vụ, không trả thông tin tài khoản hay cấu hình kết nối. Dùng `/up` để kiểm tra Laravel riêng.

## 2. Danh sách API và người chịu trách nhiệm

**Chat · cập nhật 30/12/2026** · Đã có [phiên và tin nhắn phía khách](chat/CHAT_API_DOCUMENTATION.md), [tư vấn theo SKU](chat/SHOPPING_ADVICE.md) và [duyệt tri thức theo phiên bản](chat/RAG_RELEASE_32.md#hợp-đồng-api). `POST /admin/knowledge/release` yêu cầu phiên quản trị hoặc token admin có `knowledge:review`. Gửi danh sách phiên bản đã đối chiếu theo hợp đồng 3.2B, giới hạn 5 đợt/phút. Theo [3.2C](chat/RAG_REVIEW_32C.md), 16 bài kỹ thuật có thêm `metadata.doi_chieu_ky_thuat` khi đọc công khai và `ra_soat.doi_chieu_ky_thuat` khi xem phiếu còn hạn. Giữ cả cảnh báo và phạm vi áp dụng. Bài hết hạn đối chiếu trả 404. [Giai đoạn 5](chat/SINH_CAU_TRA_LOI_5.md) bổ sung `POST /admin/knowledge/answer` cho quản trị có quyền duyệt, nhận `cau_hoi` và `xac_nhan_cong_khai=true`. Theo [8B.5](chat/CHAT_8B5.md), tin khách có phiên bản bộ lọc tự tra danh mục và tài liệu nội bộ. `kenh_tra_loi` phản ánh căn cứ của câu trả lời. Chỉ cân nhắc Gemini cho câu hướng dẫn công khai khi có `xac_nhan_cong_khai=true` của lượt đó và cấu hình máy chủ cho phép. Chuyển nhân viên và quản trị hội thoại vẫn cần tích hợp.

**30/12/2026 · [4E · Hybrid Search](chat/HYBRID_SEARCH_4E.md#api-quản-trị)** · `POST /admin/knowledge/hybrid-search` nhận cùng JSON và yêu cầu cùng quyền với 4D. Dùng chung giới hạn 5 lần/phút cho mỗi tài khoản trên hai đường dẫn. Khi `data.action=select` và `data.method=hybrid`, trả thêm `data.ranking` gồm `keyword`, `semantic`, `hybrid`, `rrf`. `data.score` vẫn là cosine. Khi dừng hoặc cần hỏi lại, không có trích dẫn. Chưa dùng cho tin nhắn khách.

**30/12/2026 · [4D · Semantic Search](chat/SEMANTIC_SEARCH_4D.md#api-quản-trị)** · `POST /admin/knowledge/semantic-search` yêu cầu phiên quản trị có quyền duyệt hoặc token quản trị có `knowledge:review`. Giới hạn 5 lần/phút. Chỉ nhận JSON gồm `cau_hoi` công khai và `xac_nhan_cong_khai` bằng `true`. Mỗi lần có thể gửi một câu tới Gemini. Đọc `data.action` trước khi dùng `data.citation`. Không gửi tin nhắn, thông tin khách hàng hay lịch sử phiên vào API này.

| Người | Nhóm | Đường dẫn đề xuất và dữ liệu trao đổi |
| --- | --- | --- |
| MH | Nền, đăng nhập | `GET /health`, `POST /auth/register`, `/auth/login`, `/auth/logout`, `GET /me`. Login nhận `dinh_danh, mat_khau`. Trả hồ sơ công khai trong phiên và vai trò |
| MH | Tài khoản | `POST /auth/verify`, `/auth/resend`, `/auth/forgot-password`, `/auth/reset-password`, `PATCH /me/password`. Mã xác thực dùng một lần theo mục đích và thời hạn |
| MH | Mạng xã hội | Ngoài tiền tố, dùng route có session `GET /oauth/{provider}/redirect`, `GET /oauth/{provider}/callback`. `POST /me/social/{provider}/link` mở ý định liên kết, `DELETE /me/social/{provider}` gỡ. Chỉ Google, Facebook |
| MH | Quản trị tài khoản | `CRUD /admin/users` với DELETE vô hiệu hóa logic theo B02. Khóa/mở bằng `PATCH /admin/users/{id}/status`. Lịch sử đơn phân trang qua `GET /admin/users/{id}/orders` |
| NC | Hồ sơ và địa chỉ | `PATCH /me`, `POST /me/avatar`, `CRUD /me/addresses`, `PATCH /me/addresses/{id}/default`. Trả ID mới cho checkout. Dùng cho cả hồ sơ admin |
| NH | Trang chủ và phân loại | `GET /home`, `/categories`, `/brands`. `CRUD /admin/categories`, `CRUD /admin/brands`, `POST /admin/brands/{id}/logo`. Cây trả ID cha, tên, slug và cờ hiển thị |
| NH | Tìm kiếm | `GET /products` với `q, danh_muc, thuong_hieu, gia_tu, gia_den, mau, khung, banh, con_hang, sort`. Cho phép `gia_tang, gia_giam, moi_nhat`. Giá từ biến thể thỏa lọc |
| DH | Chi tiết | `GET /products/{slug}` trả mẫu, ảnh, thông số và SKU có thể hiển thị. `GET /products/{slug}/related`. Nhúng phần đánh giá do NC cung cấp |
| DH | Quản trị hàng hóa | `CRUD /admin/products`, `CRUD /admin/products/{id}/variants`, `CRUD /admin/products/{id}/images`. Ảnh nhận SKU tùy chọn, thứ tự, ảnh chính. Không sửa tồn bằng form biến thể |
| DH | Kho | `GET /admin/inventory`, `GET /admin/inventory/{id}/history`, `POST /admin/inventory/{id}/movements` nhận loại, mức thay đổi và lý do. Chỉ mở nhập và điều chỉnh cho admin |
| CH | Giỏ | [UC07 đã triển khai](cart/CART_API_DOCUMENTATION.md), gồm `GET /cart`, thêm, sửa và xóa dòng dưới `/cart/items`, chọn từng dòng và chọn tất cả, xóa giỏ, `GET /cart/summary` và `POST /cart/validate` |
| CH | Đặt và theo dõi | `POST /checkout/quote`, `POST /orders`, `GET /orders`, `GET /orders/{ma}`, `POST /orders/{ma}/cancel`, `POST /orders/{ma}/reorder`. Mã trên URL là mã hiển thị. Kiểm chủ đơn kể cả khi biết mã |
| CH | Khôi phục sau mất kết nối | `POST /orders/lookup` nhận `khoa_yeu_cau_dat_hang` trong body. Chỉ tìm theo khóa và chủ phiên, trả đơn nếu đã tạo, trả 404 chung nếu chưa thấy. Không tìm thấy ngay sau mất mạng chưa chứng minh giao dịch cũ đã hủy. Gửi lại yêu cầu đặt với đúng khóa và nội dung nếu cần |
| CH | Quản trị đơn | `GET /admin/orders`, `GET /admin/orders/{ma}`, `POST /admin/orders/{ma}/transition`. Lọc theo chủ đơn, ngày, mã, trạng thái đơn và tiền. Body chuyển bước gồm trạng thái đích và lý do khi hủy |
| DQ | Thanh toán | `POST /orders/{ma}/checkout-session` trả URL hoặc trạng thái đang tạo. `GET /orders/{ma}/payments` trả từng lần thử và tình trạng hoàn. `POST /stripe/webhook` chỉ nhận sự kiện đã xác thực chữ ký. [Ví dụ, mã lỗi và trạng thái](12-thanh-toan-stripe.md) |
| DQ | Đối soát | `GET /admin/payments`, `GET /admin/payments/{id}`, `POST /admin/payments/{id}/reconcile`, `POST /admin/payments/{id}/refund`, `GET /admin/webhooks`, `POST /admin/webhooks/{id}/retry`. Bổ sung `GET /admin/webhooks/{id}` và `GET /admin/payments/summary` (thu trừ hoàn cho NH) |
| NC | Đánh giá | `GET /products/{slug}/reviews` trả sao trung bình và phân trang, `POST /reviews` nhận ID dòng đơn, sao, nội dung, `GET /me/reviews`. `GET /admin/reviews` và `GET /admin/reviews/{id}` |
| NC | Nhật ký mail | `GET /admin/mail-logs` và `GET /admin/mail-logs/{id}` với loại, trạng thái, mã đơn. Không trả token hay thông tin đăng nhập SMTP |
| NH | Thống kê | `GET /admin/dashboard?tu_ngay=2026-12-19&den_ngay=2027-01-07`. Nhận tổng và chuỗi ngày, danh sách tồn yếu, top bán, danh sách chờ. Định nghĩa theo mục 7 bản mô tả |

### A02 · Thống kê quản trị

`GET /api/v1/admin/dashboard` yêu cầu phiên quản trị đang hoạt động. Gửi cả `tu_ngay` và `den_ngay` theo dạng `YYYY-MM-DD`, tối đa 366 ngày tính cả hai đầu. Khi bỏ cả hai tham số, kỳ mặc định gồm hôm nay và 6 ngày liền trước theo giờ Việt Nam. Khoảng ngày không hợp lệ trả 422.

- `data.tong` có `tong_thu`, `tong_hoan`, `thuc_thu` (số nguyên VND), `don_hang`, `don_can_xu_ly`, `khach_hang`, `san_pham`, `da_ban`, `sap_het` và `het_hang`. Ngày đầu được tính từ 00:00 đến trước 00:00 ngày sau ngày cuối, theo `mui_gio: Asia/Ho_Chi_Minh`.
- `doanh_thu_theo_ngay` trả từng ngày, kể cả ngày trống. Thu chốt ghi theo ngày trả gốc, hoàn thành công ghi theo ngày hoàn. `don_theo_trang_thai` đếm trạng thái hiện tại của đơn đặt trong kỳ. `ban_chay` gom tối đa 8 sản phẩm theo số lượng từ lần ghi nhận giao thành công trong kỳ, dùng mã sản phẩm dạng chuỗi.
- `khach_hang` (vai trò `user`), `san_pham` và tồn kho là số hiện tại. `canh_bao_ton` lấy tối đa 8 SKU đang bán của sản phẩm đang bán, ưu tiên tồn 0 rồi tồn 1–3. `don_can_xu_ly` lấy tối đa 8 đơn đặt sớm nhất trong kỳ đang chờ xác nhận hoặc đã xác nhận, có giao dịch chốt đã thu còn hiệu lực. Ngày đặt trong danh sách trả ISO 8601 UTC.
| TK | Tiêu chí hội thoại | `GET /chat/sessions/{id}` trả nhu cầu, thẻ tham chiếu và hạn cho chủ phiên. `POST /chat/sessions/{id}/messages` nhận `phien_ban_bo_loc` và hỗ trợ `phien_ban_ngu_canh` để kiểm tra cả thay đổi danh sách xe. Bản cũ trả 409. `DELETE /chat/sessions/{id}/memory` yêu cầu cả hai phiên bản, giữ lịch sử. Xem [6A và 6B](chat/BO_NHO_HOI_THOAI_6AB.md). [6C](chat/THAM_CHIEU_SAN_PHAM_6C.md) trả `vi_tri_tham_chieu` cho các lượt đã xác định được thẻ và giữ số thứ tự gốc. [6D](chat/CHUYEN_CHU_DE_6D.md) bổ sung `ngu_canh.nhom_tam_luu` tùy chọn ở chi tiết phiên. Quay lại bằng câu hỏi, xóa bộ nhớ sẽ bỏ cả hai nhóm. [6E](chat/TRUY_HOI_THEO_NGU_CANH_6E.md) xử lý câu nối tiếp theo nguồn và thứ tự hỏi. Không gửi thêm trường ngữ cảnh. Giao diện chọn `thay_doi_bo_loc` còn là kế hoạch |
| TK | Hỗ trợ | `GET/POST /chat/sessions`, `GET/POST /chat/sessions/{id}/messages`, `POST /chat/sessions/{id}/handoff`. `GET /admin/chat/sessions`, `GET/POST /admin/chat/sessions/{id}/messages`, `POST /admin/chat/sessions/{id}/claim` và `/close`. Xem [hợp đồng RAG](06-chatbot-rag.md) |

### Danh sách công khai

- `GET /api/v1/categories` và `GET /api/v1/brands` trả `data` là mảng để dùng làm bộ lọc. Danh mục là danh sách phẳng có ID cha. Ẩn danh mục cha sẽ loại cả nhánh. Hãng ẩn không xuất hiện. Thứ tự mặc định là tên, rồi ID tăng dần.
- `GET /api/v1/products` trả cấu trúc sản phẩm như trang chi tiết. `bien_the` chỉ gồm các SKU khớp toàn bộ điều kiện và xếp theo giá tăng dần, rồi ID tăng dần. Danh sách sản phẩm sắp xếp giá theo SKU khớp rẻ nhất. Nếu giá hoặc thời điểm tạo bằng nhau, thứ tự theo ID sản phẩm tăng dần.
- `danh_muc`, `thuong_hieu`, `mau`, `khung` và `banh` nhận một giá trị hoặc mảng dạng `khung[]=M&khung[]=L`. Danh mục và thương hiệu dùng slug. Chọn danh mục cha bao gồm các danh mục con hiển thị. `con_hang=1` giới hạn SKU có tồn. Kết quả trả `meta` có `page`, `per_page`, `total`, `last_page` và `bo_loc` chứa các giá trị màu, khung, bánh công khai.
- Ví dụ lọc xe đạp khung L tối đa 7 triệu qua `/api/v1/products?danh_muc=xe-dap&khung=L&gia_den=7000000`. Dịch vụ RAG có thể dùng `ProductCatalog::candidateVariants($filters)` để lấy cùng tập SKU trước khi phân trang hay xếp hạng.

### Quản trị danh mục và thương hiệu

- `GET /api/v1/admin/categories` và `/admin/brands` nhận `q`, `page`, `per_page`. Trả số sản phẩm liên kết theo từng dòng. Danh mục có thêm số danh mục con và `meta.danh_muc_cha` để chọn cha trong biểu mẫu.
- `GET`, `PATCH`, `DELETE /api/v1/admin/{categories|brands}/{id}` dùng ID dạng chuỗi. `POST` vào danh sách trả 201. Tên và slug là bắt buộc khi tạo. Danh mục gốc dùng `ma_danh_muc_cha: null`. Ẩn cha loại cả nhánh ở danh sách công khai. Lỗi slug, tên trùng hoặc vòng lặp trả 422. Xóa bản ghi có liên kết trả 409. Các thao tác quản trị yêu cầu tài khoản admin đang hoạt động.
- `POST /api/v1/admin/brands/{id}/logo` nhận trường multipart `logo`, định dạng JPG, PNG hoặc WebP tối đa 2 MiB. Phản hồi trả `data.logo_url` dạng đường dẫn API phục vụ ảnh.

## 3. Mẫu dữ liệu chung

### Đăng ký tài khoản · BE-MH-2 · K01-01

`POST /api/v1/auth/register` tạo tài khoản, chưa đăng nhập tự động. SPA lấy cookie CSRF trước khi gửi. Bốn trường bắt buộc có trong mẫu sau.

```json
{
  "ho_ten": "Phạm Minh Huy",
  "ten_dang_nhap": " Minh.HUY_01 ",
  "email": " Huy@Example.Test ",
  "mat_khau": "XeDap!123"
}
```

- Họ tên tối đa 150 ký tự. Máy chủ bỏ khoảng trắng hai đầu và viết thường tên đăng nhập cùng email trước khi kiểm tra trùng. Tên đăng nhập dài 3–50 ký tự, chỉ dùng `a-z`, `0-9`, `.` và `_`. Email tối đa 255 ký tự.
- Mật khẩu tối thiểu 8 ký tự. Nếu gửi `mat_khau_confirmation`, giá trị phải khớp mật khẩu. Trường `so_dien_thoai` có thể bỏ qua, để `null` hoặc gửi chuỗi 9–15 chữ số, có thể thêm `+` ở đầu.
- Máy chủ bỏ qua vai trò và trạng thái do trình duyệt gửi. Khi thành công, API trả HTTP `201` cùng hồ sơ vừa tạo.

```json
{
  "data": {
    "ma_nguoi_dung": "42",
    "ho_ten": "Phạm Minh Huy",
    "ten_dang_nhap": "minh.huy_01",
    "email": "huy@example.test",
    "co_mat_khau": true,
    "so_dien_thoai": null,
    "anh_dai_dien": null,
    "vai_tro": "user",
    "trang_thai_hoat_dong": true,
    "thoi_gian_xac_thuc_email": null,
    "ngay_tao": "2026-12-26T08:00:00+00:00",
    "ngay_cap_nhat": "2026-12-26T08:00:00+00:00"
  }
}
```

Nếu tên đăng nhập đã tồn tại nhưng email chưa được sử dụng, API trả HTTP `422`. FE hiển thị từng lỗi cạnh trường tương ứng.

```json
{
  "message": "Dữ liệu gửi lên không hợp lệ.",
  "code": "DU_LIEU_KHONG_HOP_LE",
  "errors": {"ten_dang_nhap": ["Tên đăng nhập đã được sử dụng."]},
  "request_id": "31803c20-03df-4f74-8128-3a3a1dc33dbb"
}
```

### Xác thực email · BE-MH-3 · K01-06, K01-07

Khi đăng ký hoặc gửi lại, BE lưu bản băm SHA-256 và đăng ký [sự kiện gửi thư](#loi-gui-mail) trong cùng giao dịch. Worker gửi sau commit. Mã dùng một lần, có hạn 60 phút kể từ khi cấp. FE đọc tham số `token` từ liên kết `FRONTEND_URL/xac-minh-email?token=...` và gửi mã trong JSON. Cả hai API đều cho phép khách. SPA vẫn dùng cookie và CSRF như mục bên dưới.

- `POST /api/v1/auth/verify` nhận `{"token":"<mã trong email>"}`. Thành công trả `200` với `data` như đăng ký và `thoi_gian_xac_thuc_email` theo ISO 8601. Mã sai, sai mục đích, bị thay thế hoặc đã dùng trả `422 TOKEN_KHONG_HOP_LE_HOAC_DA_DUNG`. Mã hết hạn trả `422 TOKEN_DA_HET_HAN`.
- `POST /api/v1/auth/resend` nhận `{"email":"huy@example.test"}` hoặc `{}` nếu đã có phiên. Chỉ tài khoản chưa xác thực được cấp mã mới và thu hồi mã email cũ. Phản hồi `200` giống nhau cho cả địa chỉ lạ và tài khoản đã xác thực.

```json
{"message":"Nếu tài khoản cần xác thực, bạn sẽ nhận được email hướng dẫn."}
```

Chờ ít nhất 60 giây kể từ lúc đăng ký hoặc gửi lại. Giới hạn yêu cầu gửi lại áp dụng cho cả địa chỉ lạ và đã xác thực. Khi nhận `429 QUA_NHIEU_YEU_CAU`, chờ số giây trong header `Retry-After`. Dữ liệu đầu vào thiếu hoặc sai định dạng trả `422 DU_LIEU_KHONG_HOP_LE`.

Khi thử cục bộ, cấu hình `MAIL_MAILER=smtp` với hộp thư thử và chạy `php artisan queue:work database` trong môi trường API. Lấy liên kết từ hộp thư thử. Bộ gửi từ chối mailer `log` và `failover` để tránh ghi mã vào nhật ký.

### Quản lý mật khẩu · BE-MH-3 · K01-08, K01-09, K01-10, A01-05

Đã triển khai ba API sau với tiền tố `/api/v1`. Gửi `Accept: application/json` và `Content-Type: application/json`. Khi dùng phiên SPA, giữ Cookie Jar, gửi `Origin: http://localhost:5173` và `X-XSRF-TOKEN` như mục phiên bên dưới.

**Quên mật khẩu** dùng `POST /api/v1/auth/forgot-password`.

```json
{"email":" Huy@Example.Test "}
```

Email được trim và viết thường. Với email đúng định dạng, mọi trường hợp đều trả `200` cùng phản hồi sau, kể cả email lạ, tài khoản khóa hoặc đang trong cooldown.

```json
{"message":"Nếu email tồn tại trong hệ thống, chúng tôi đã gửi hướng dẫn đặt lại mật khẩu."}
```

Chỉ tài khoản hoạt động được gửi thư. Hai lần cấp mã cho cùng tài khoản cách nhau ít nhất 60 giây. Trong thời gian chờ, BE giữ mã hiện tại và không gửi thêm thư. Mã mới có mục đích `dat_lai_mat_khau`, hạn 15 phút, chỉ lưu SHA-256 và xóa mã đặt lại cũ chưa dùng. Mã xác thực email được giữ nguyên. BE đăng ký sự kiện trong giao dịch cấp mã và worker gửi sau commit. FE đọc tham số `token` từ liên kết `FRONTEND_URL/dat-lai-mat-khau?token=...` rồi gửi mã trong JSON.

**Đặt lại mật khẩu** dùng `POST /api/v1/auth/reset-password`.

```json
{"token":"<mã từ thư đặt lại mật khẩu>","mat_khau":"MatKhauMoi!2026","mat_khau_confirmation":"MatKhauMoi!2026"}
```

Mật khẩu tối thiểu 8 ký tự. Có thể bỏ `mat_khau_confirmation`, nhưng nếu gửi phải khớp. Thành công trả `200 {"message":"Đặt lại mật khẩu thành công. Vui lòng đăng nhập lại."}`. BE tiêu thụ mã một lần, cập nhật mật khẩu, thu hồi mọi Sanctum personal access token và hủy phiên hiện tại nếu request có session. Phạm vi hủy session là phiên gửi request. Các phiên ở trình duyệt khác chưa được thu hồi bởi API này.

Mã sai, đã dùng hoặc sai mục đích trả `422 TOKEN_KHONG_HOP_LE_HOAC_DA_DUNG`. Mã hết hạn trả `422 TOKEN_DA_HET_HAN`. Tài khoản đã bị khóa trả `403`, giữ nguyên mật khẩu và mã chưa dùng.

**Đổi mật khẩu** dùng `PATCH /api/v1/me/password`, yêu cầu đăng nhập và tài khoản hoạt động, dùng chung cho user và admin.

```json
{"mat_khau_hien_tai":"MatKhauCu!2026","mat_khau_moi":"MatKhauMoi!2026","mat_khau_moi_confirmation":"MatKhauMoi!2026"}
```

Mật khẩu mới tối thiểu 8 ký tự và phải khác mật khẩu hiện tại. Có thể bỏ trường confirmation. Tài khoản Google/Facebook chưa có mật khẩu cục bộ được bỏ `mat_khau_hien_tai`. Sai mật khẩu hiện tại hoặc mật khẩu mới trùng mật khẩu cũ trả `422` với lỗi theo trường. Chưa đăng nhập trả `401`, tài khoản khóa trả `403`.

Thành công trả `200 {"message":"Đổi mật khẩu thành công."}`, thu hồi mọi personal access token và các mã đặt lại mật khẩu chưa dùng. Phiên hiện tại được đổi ID và CSRF, vẫn đăng nhập. FE/Postman đọc lại cookie XSRF mới cho yêu cầu tiếp theo. Nếu dùng Bearer token, token đó cũng bị thu hồi và cần xác thực lại. Khoảng trắng trong mật khẩu được giữ nguyên. Các API không trả mật khẩu hoặc token trong JSON.

### Phiên Sanctum SPA · BE-MH-2 · A01-01 đến A01-03

Chạy [collection Postman](auth/AuthSession.postman_collection.json) theo thứ tự với Cookie Jar bật và phiên trống. Môi trường local dùng `http://localhost:8080`, header `Accept: application/json` và `Origin: http://localhost:5173`. SPA gửi kèm cookie trên mọi yêu cầu. Với POST, thêm `Content-Type: application/json` và `X-XSRF-TOKEN` lấy từ cookie `XSRF-TOKEN` mới nhất sau khi giải mã URL một lần.

1. `GET /sanctum/csrf-cookie` trả `204` và đặt cookie. URL này nằm ngoài `/api/v1`.
2. `POST /api/v1/auth/login` nhận hai chuỗi bắt buộc, ví dụ `{"dinh_danh":"  KHACH01@SHOP.TEST  ","mat_khau":"XeDapDev!2026"}`. Chỉ định danh được bỏ khoảng trắng hai đầu và chuyển sang chữ thường. Có `@` thì tra email, còn lại tra tên đăng nhập. Thành công trả `200`, đổi ID phiên và CSRF, trả `data` giống hồ sơ đăng ký với vai trò hiện tại.
3. `GET /api/v1/me` trả `200` với cùng hồ sơ, thêm `data.nha_cung_cap_da_lien_ket` (ví dụ `["google"]`) và giữ `data.socialAccounts`. Khi chưa liên kết, cả hai mảng đều rỗng. Mỗi phần tử của `socialAccounts` chỉ gồm mã liên kết nội bộ, nhà cung cấp và ngày liên kết, ví dụ `{"ma_tai_khoan_mxh":"3","nha_cung_cap":"google","ngay_lien_ket":"2026-12-26T08:00:00+00:00"}`.
4. `GET /api/v1/admin/payments` trả `401 CHUA_DANG_NHAP` cho khách, `403 KHONG_CO_QUYEN` cho khách hàng đang hoạt động và `200` cho admin hoạt động. Khi thiếu quyền, khách hàng giữ phiên và gọi `GET /api/v1/me` vẫn nhận `200`.
5. `POST /api/v1/auth/logout` nhận `{}`, hủy phiên và đổi CSRF. Kết quả `200` là `{"message":"Đăng xuất thành công."}`. Gọi lại `GET /api/v1/me` trả `401`.

Khi admin khóa tài khoản, hệ thống xóa token Sanctum và phiên trong bảng `sessions` ngay. Dùng lại token hoặc phiên đã xóa nhận `401 CHUA_DANG_NHAP` trên `/me` và `/orders`, kể cả sau khi mở khóa. Nếu Sanctum vẫn nhận diện được chủ phiên hoặc token, `EnsureUserIsActive` phát hiện tài khoản khóa sẽ hủy phiên hoặc thu hồi token đó và trả `403 TAI_KHOAN_BI_KHOA`. Lần gọi `/me` tiếp theo nhận `401`.

Các lỗi phiên `401`, `403` và lỗi gỡ phương thức đăng nhập cuối `409` trả `message`, `code`, `errors` và `request_id`. FE đọc `request_id` từ JSON. Giá trị UUID này trùng với header `X-Request-Id` của phản hồi.

Đăng nhập thiếu trường trả `422`. Sai CSRF trả `419`, cần lấy lại cookie. Tài khoản bị khóa nhập đúng mật khẩu nhận `403 TAI_KHOAN_BI_KHOA`. Sai mật khẩu, sai định danh và tài khoản chưa có mật khẩu cùng nhận `401` như sau.

```json
{
  "message": "Định danh hoặc mật khẩu không đúng.",
  "code": "SAI_THONG_TIN_DANG_NHAP",
  "errors": {},
  "request_id": "5b9b40b7-b1e8-4e4d-9bf2-bddc705c6631"
}
```

### Đăng nhập Google và Facebook · BE-MH-2

Hai route dưới đây dùng session web, nằm ngoài `/api/v1`. Chỉ hỗ trợ `google` và `facebook`. Nhà cung cấp khác trả `404`.

1. FE điều hướng trình duyệt đến `GET /oauth/{provider}/redirect`. Backend lưu nhà cung cấp cùng `state` trong session và chuyển hướng trình duyệt sang trang xác thực.
2. Nhà cung cấp đưa trình duyệt về `GET /oauth/{provider}/callback`. Backend kiểm tra nhà cung cấp, Socialite đối chiếu `state` một lần trước khi đổi mã lấy hồ sơ. Giữ nguyên trình duyệt và cookie trong cả hai bước.
3. Backend tra liên kết theo cặp nhà cung cấp và ID bên ngoài. Liên kết có sẵn dùng đúng chủ tài khoản. Với danh tính mới, backend chỉ tạo user và liên kết trong cùng giao dịch khi có email chưa dùng. Email trùng không cấp quyền truy cập hay tạo liên kết.
4. Thành công, backend đổi ID phiên rồi trả `302` về `FRONTEND_URL?oauth_success=1`. FE gọi `GET /api/v1/me` kèm cookie để nhận hồ sơ. Không truyền token hoặc ID bên ngoài qua URL.

Khi thất bại, backend trả `302` về `FRONTEND_URL?oauth_error=...`.

| Giá trị `oauth_error` | Ý nghĩa |
| --- | --- |
| `chua_cau_hinh_oauth` | Máy chủ thiếu client ID hoặc secret |
| `xac_thuc_mxh_that_bai` | Đã hủy, sai nhà cung cấp, state không hợp lệ hoặc xác thực thất bại |
| `tai_khoan_bi_khoa` | Tài khoản liên kết đang bị khóa |
| `email_da_ton_tai` | Email đã có chủ. Hướng dẫn người dùng đăng nhập bằng phương thức đã có |
| `thieu_email_mxh` | Chưa có liên kết và nhà cung cấp không trả email |

**Thử trên máy local.** Với Docker, sao chép sáu biến `GOOGLE_*` và `FACEBOOK_*` từ `.env.example` vào `.env` ở gốc BE, điền thông tin ứng dụng của nhà cung cấp muốn thử và chạy `docker compose -f compose.yaml -f compose.dev.yaml up -d --no-deps api`. Với PHP trực tiếp, dùng `api/.env` và chạy `php artisan config:clear` từ `api`. Chỉ đặt khóa thật trong tệp môi trường riêng.

| Nhà cung cấp | URL mở trong trình duyệt | URI callback phải khớp cấu hình của nhà cung cấp |
| --- | --- | --- |
| Google | `http://localhost:8080/oauth/google/redirect` | `http://localhost:8080/oauth/google/callback` |
| Facebook | `http://localhost:8080/oauth/facebook/redirect` | `http://localhost:8080/oauth/facebook/callback` |

[SocialAuthTest](../api/tests/Feature/SocialAuthTest.php) dùng phản hồi HTTP giả lập cho hai nhà cung cấp. Đăng nhập với ứng dụng thật cần kiểm tra riêng sau khi cấu hình khóa.

### Liên kết và gỡ tài khoản mạng xã hội · K02-04, K02-05

Hai API đã triển khai với `auth:sanctum` và `EnsureUserIsActive`. Chỉ nhận `google` hoặc `facebook`, provider khác trả `404`. Tài khoản khóa trả `403`, khách trả `401`.

`POST /api/v1/me/social/google/link` mở ý định liên kết trong phiên trình duyệt đang đăng nhập. Gửi `Accept: application/json`, `Content-Type: application/json`, cookie phiên và `X-XSRF-TOKEN`. API này chạy middleware web để luôn có session và CSRF. Bearer token đơn lẻ không đủ mở luồng liên kết trên trình duyệt, trường hợp đó trả `401`.

```json
{"mat_khau_hien_tai":"MatKhauCu!2026"}
```

Hồ sơ `UserResource` trả về trường boolean `data.co_mat_khau`. Khi giá trị là `true`, FE yêu cầu người dùng nhập mật khẩu hiện tại. Thiếu hoặc sai mật khẩu trả `422` với lỗi trường `mat_khau_hien_tai`. Khi giá trị là `false`, tài khoản chưa có mật khẩu cục bộ, FE gửi `{}` và dùng phiên đăng nhập hiện tại. Provider đã liên kết trả `409 NHA_CUNG_CAP_DA_LIEN_KET`.

Thành công trả `200` với URL do backend sinh.

```json
{"redirect_url":"http://localhost:8080/oauth/google/redirect"}
```

Ý định chứa `user_id`, `provider`, `expires_at`, có hạn 10 phút và dùng một lần. Mở ý định mới hủy state OAuth trước đó. FE điều hướng đến `redirect_url` bằng cùng trình duyệt và cookie. Callback vẫn kiểm tra state của Socialite, tiêu thụ ý định, đối chiếu user và trạng thái hoạt động trước khi tạo liên kết. Liên kết dựa trên ID provider đã xác thực, không phụ thuộc email trả về.

Callback thành công đổi ID phiên và CSRF, chuyển hướng `FRONTEND_URL?oauth_linked=1`. FE gọi lại `GET /api/v1/me` để cập nhật hồ sơ. Callback lỗi chuyển hướng với `oauth_error`.

| Giá trị | Ý nghĩa |
| --- | --- |
| `tai_khoan_mxh_da_lien_ket_khac` | Danh tính provider thuộc user khác, giữ nguyên chủ hiện tại |
| `lien_ket_mxh_het_han` | Ý định hết hạn, sai provider, user đã đổi hoặc đã đăng xuất |
| `nha_cung_cap_da_lien_ket` | Provider đã được liên kết trong thời gian chờ callback |
| `tai_khoan_bi_khoa` | User bị khóa sau khi mở ý định |
| `xac_thuc_mxh_that_bai` | Hủy cấp quyền, state sai hoặc lỗi trao đổi với provider |

`DELETE /api/v1/me/social/{provider}` và `DELETE /api/v1/me/social-accounts/{provider}` dùng chung xử lý gỡ liên kết, không cần body. BE khóa dòng user trong transaction và kiểm tra các phương thức đăng nhập còn lại.

- Chưa liên kết provider trả `404 KHONG_TIM_THAY`.
- Không có mật khẩu và chỉ còn một provider trả `409 KHONG_THE_GO_PHUONG_THUC_CUOI`. Phiên và liên kết được giữ nguyên, `GET /api/v1/me` vẫn trả `200`.
- Còn mật khẩu hoặc provider thứ hai thì xóa liên kết, trả `200` với `UserResource` trong `data`, gồm `nha_cung_cap_da_lien_ket` và `socialAccounts` đã cập nhật. Không trả ID bên provider hay mật khẩu.

Trong Postman, dùng Cookie Jar và lấy CSRF qua `GET /sanctum/csrf-cookie`, đăng nhập trước khi mở ý định. Toàn bộ luồng OAuth cần cùng cookie phiên, tránh mở URL sang trình duyệt chưa đăng nhập. Thay `google` bằng `facebook` để thử Facebook.

### Quản trị tài khoản · BE-MH-4 · A03-01 đến A03-08 · B02

Các API quản trị người dùng yêu cầu admin đang hoạt động. Khách chưa đăng nhập nhận `401 CHUA_DANG_NHAP`. Người dùng đang hoạt động nhưng thiếu quyền nhận `403 KHONG_CO_QUYEN` và vẫn giữ phiên. Nếu tài khoản gọi API bị khóa, hệ thống thu hồi phiên và trả `403 TAI_KHOAN_BI_KHOA`.

`GET /api/v1/admin/users?q=Minh&vai_tro=user&trang_thai_hoat_dong=1&page=1&per_page=12` kết hợp các bộ lọc bằng AND.

- `q` tìm chuỗi con trong họ tên, tên đăng nhập hoặc email. Từ khóa tối đa 255 ký tự, được bỏ khoảng trắng thừa và coi `%`, `_`, `!` là ký tự thường.
- `vai_tro` nhận `user` hoặc `admin`. `trang_thai_hoat_dong` nhận `1`, `true` cho tài khoản hoạt động và `0`, `false` cho tài khoản bị khóa.
- `page` mặc định 1, từ 1 đến 2147483647. `per_page` mặc định 12, từ 1 đến 50. Giá trị không hợp lệ trả `422 DU_LIEU_KHONG_HOP_LE` với lỗi theo trường.
- Kết quả sắp theo `ngay_tao` giảm dần rồi `ma_nguoi_dung` giảm dần. `data` là mảng hồ sơ như `GET /me`, gồm ID chuỗi, `co_mat_khau`, `nha_cung_cap_da_lien_ket` và thêm `so_don_hang` cho từng tài khoản. Ví dụ khi không tìm thấy kết quả, API trả `{"data":[],"meta":{"page":1,"per_page":12,"total":0,"last_page":1}}`.

`GET /api/v1/admin/users/{id}` trả hồ sơ trong `data` với `so_dia_chi`, tổng số đơn `so_don_hang` và tối đa 5 đơn mới nhất trong `don_hang_gan_day`. Khi chưa có đơn, mảng rỗng và `so_don_hang` bằng 0. Hồ sơ luôn có `don_hang_url`, ví dụ `/api/v1/admin/users/42/orders`. FE dùng trực tiếp đường dẫn này từ gốc máy chủ, tránh thêm `/api/v1` lần nữa. Có thể hiện nút “Xem tất cả” khi `so_don_hang` lớn hơn số phần tử trong `don_hang_gan_day`.

#### Lịch sử đơn của tài khoản · A03-08

`GET /api/v1/admin/users/{id}/orders` chỉ lấy đơn của tài khoản `{id}` trong đường dẫn, kể cả khi tài khoản đó đã bị vô hiệu hóa. API bỏ qua `ma_nguoi_dung` trên query. Màn quản trị đơn vẫn có thể dùng `GET /api/v1/admin/orders?ma_nguoi_dung={id}` để lọc thêm theo ngày hoặc trạng thái.

Admin đang hoạt động có thể dùng phiên SPA hoặc Bearer token Sanctum cho cả hai API. Khi dùng Bearer, chỉ API lịch sử yêu cầu thêm quyền `orders:admin`. Nếu thiếu quyền này, API trả `403 KHONG_CO_QUYEN` trước khi tra cứu tài khoản, ngay cả khi ID không tồn tại.

- `page` từ 1 đến 2147483647, mặc định 1. `per_page` từ 1 đến 50, mặc định 12. Giá trị ngoài khoảng trả `422 DU_LIEU_KHONG_HOP_LE` với lỗi theo trường.
- Cả hai API sắp đơn theo `ngay_dat` giảm dần, rồi `ma_don_hang` giảm dần nếu trùng thời điểm. Các phần tử trong `don_hang_gan_day` và `data` của lịch sử dùng chung [UserOrderSummary](../api/resources/openapi.yaml). API không trả `khoa_yeu_cau_dat_hang`, `dia_chi_giao_hang`, tên hay số điện thoại người nhận.
- `meta.page` và `meta.per_page` là trang và kích thước trang đã yêu cầu hoặc giá trị mặc định. `meta.total` đếm toàn bộ đơn của tài khoản. `meta.last_page` là số trang, tối thiểu 1. Khi chưa có đơn hoặc khi `page` vượt trang cuối, lịch sử trả `200` với `data: []` và giữ nguyên `meta.page`.
- `{id}` gồm 1–20 chữ số và không bắt đầu bằng 0. Cả chi tiết và lịch sử đều trả `404 KHONG_TIM_THAY` khi ID sai định dạng hoặc không tồn tại. Ví dụ `{"message":"Không tìm thấy tài nguyên.","code":"KHONG_TIM_THAY","errors":{},"request_id":"164100d4-386e-4b66-9900-6ad849189a89"}`.

Ví dụ `GET /api/v1/admin/users/42/orders?page=3&per_page=3` trả `200` với đơn cuối trong lịch sử 7 đơn.

```json
{
  "data": [
    {
      "ma_don_hang": "101",
      "ma_hien_thi_don_hang": "DH-101",
      "ma_nguoi_dung": "42",
      "trang_thai_don_hang": "cho_thanh_toan",
      "trang_thai_thanh_toan": "chua_thanh_toan",
      "tam_tinh": 150000,
      "phi_van_chuyen": 30000,
      "tong_tien": 180000,
      "don_vi_tien_te": "VND",
      "ngay_dat": "2026-12-31T02:00:00.000000Z",
      "han_thanh_toan": "2026-12-31T03:00:00.000000Z"
    }
  ],
  "meta": {"page": 3, "per_page": 3, "total": 7, "last_page": 3}
}
```

#### Tạo và cập nhật tài khoản

`POST /api/v1/admin/users` trả `201` cùng hồ sơ trong `data`. Máy chủ băm mật khẩu và đánh dấu email đã xác thực khi tạo. Ví dụ tạo khách hàng đang hoạt động với dữ liệu thử.

```json
{
  "ho_ten": "Nguyễn Minh An",
  "ten_dang_nhap": "minh.an_01",
  "email": "minh.an@example.test",
  "vai_tro": "user",
  "mat_khau": "ViDu!2026"
}
```

- Các trường trong ví dụ là bắt buộc khi tạo. Họ tên tối đa 150 ký tự. Tên đăng nhập và email được bỏ khoảng trắng hai đầu, chuyển thành chữ thường và kiểm tra duy nhất theo từng trường. Tên đăng nhập dài 3–50 ký tự, chỉ gồm `a-z`, `0-9`, dấu chấm và gạch dưới. Email tối đa 255 ký tự. Vai trò nhận `user` hoặc `admin`.
- Mật khẩu tối thiểu 8 ký tự, giữ khoảng trắng và phải khớp `mat_khau_confirmation` nếu gửi kèm. `so_dien_thoai` có thể bỏ qua hoặc gửi `null`. Cột dài 20 ký tự và ràng buộc MySQL yêu cầu 9–15 chữ số, có thể bắt đầu bằng `+`. `trang_thai_hoat_dong` là boolean, mặc định `true`.
- `PATCH /api/v1/admin/users/{id}` nhận từng phần, ví dụ `{"ho_ten":"Nguyễn An","so_dien_thoai":null}`. Giá trị bỏ qua được giữ nguyên. Nếu bỏ qua mật khẩu hoặc gửi `null`, mật khẩu cũ vẫn còn. Tài khoản được giữ tên đăng nhập và email của chính mình. Thành công trả `200` cùng hồ sơ.

#### Khóa, mở khóa và vô hiệu hóa

- `PATCH /api/v1/admin/users/{id}/status` nhận `{"trang_thai_hoat_dong":false,"ly_do":"Yêu cầu của chủ tài khoản"}`. Gửi `true` để mở khóa. Trường trạng thái bắt buộc. Lý do tùy chọn, tối đa 255 ký tự, chỉ kiểm tra đầu vào và chưa lưu vào DB. Thành công trả `200` cùng hồ sơ.
- `DELETE /api/v1/admin/users/{id}` đặt trạng thái hoạt động về `false`, giữ người dùng, đơn hàng, thanh toán và các liên kết. Thành công trả `200` với `{"message":"Đã vô hiệu hóa tài khoản và giữ nguyên lịch sử giao dịch."}`.
- Admin không được tự đổi vai trò, tự khóa hay tự vô hiệu hóa. Phải giữ ít nhất một admin hoạt động. Vi phạm quy tắc hoặc trùng định danh trả `422 DU_LIEU_KHONG_HOP_LE` kèm lỗi theo trường. Tài khoản không tồn tại trả `404 KHONG_TIM_THAY`.
- Đổi mật khẩu, hạ quyền hoặc khóa sẽ thu hồi phiên lưu trong bảng `sessions` và token Sanctum của tài khoản đó. Mở khóa cần đăng nhập mới. Đổi email hủy mã xác thực và mã đặt lại chưa dùng của địa chỉ cũ. Đổi mật khẩu hủy mã đặt lại chưa dùng.

### Trang chủ · K04

`GET /api/v1/home` trả `data` gồm `banner`, `danh_muc`, `thuong_hieu`, `moi`, `noi_bat`, `ban_chay` và `theo_danh_muc`. Mỗi nhóm sản phẩm chứa tối đa 4 mẫu, dùng cùng cấu trúc chi tiết sản phẩm và quy tắc hiển thị công khai. Nhóm nổi bật dựa vào cờ `noi_bat`. Nhóm bán chạy cộng số lượng của SKU đang bán trong các đơn `da_giao`. Khi chưa có đơn đã giao, nhóm bán chạy trả mảng rỗng.

### Chi tiết và sản phẩm liên quan · BE-DH-1

Giao diện dùng `/san-pham/{slug}`. Liên kết mẫu cũ `di-hoc-01` chuyển sang `xe-mau-di-hoc-01`, giữ tham số `khung`. Có thể chọn trực tiếp bằng `?ma_bien_the=102`. API không dùng tiền tố giao diện.

- `GET /api/v1/products/xe-mau-di-hoc-01` trả 200 như dưới. ID tự tăng có thể khác giữa các DB. Mẫu và ít nhất một SKU đang bán, hãng cùng toàn bộ đường từ danh mục gốc phải hiển thị. Giữ SKU hết hàng. Mẫu không công khai hoặc không có trả 404, ví dụ `{"message":"Không tìm thấy sản phẩm."}`. Slug gồm chữ thường ASCII và số, phân cách bằng dấu gạch nối đơn. Sai định dạng trả 404 tại router.
- `GET /api/v1/products/xe-mau-di-hoc-01/related` áp dụng cùng điều kiện cho mẫu gốc và kết quả. Trả `data` là mảng tối đa 4 mẫu cùng mã danh mục, loại mẫu hiện tại, ưu tiên nổi bật rồi mã sản phẩm tăng dần. Đây là nhóm gợi ý cố định, không phân trang. Mỗi phần tử có cấu trúc như chi tiết. Không có gợi ý trả `{"data":[]}`.
- Ảnh chung nằm ở mẫu, ảnh riêng nằm trong từng SKU. Mỗi nhóm xếp ảnh chính trước, sau đó thứ tự và ID tăng dần. FE ghép ảnh riêng trước ảnh chung. Đường dẫn `/images/` của bộ seed trỏ tới public của FE. Giá hiển thị lấy từ SKU. Đánh giá chờ API riêng của NC.

```json
{
  "data": {
    "ma_san_pham": "11",
    "ten_san_pham": "Xe mẫu Đi Học 01",
    "duong_dan_tinh": "xe-mau-di-hoc-01",
    "mo_ta_chi_tiet": "Khung gọn và lốp có gai nhỏ cho những đoạn đường đi học thay đổi mặt nền.",
    "thong_so_ky_thuat": {
      "Chất liệu": "Nhôm"
    },
    "gia_co_ban": 6500000,
    "noi_bat": true,
    "thuong_hieu": {
      "ma_thuong_hieu": "1",
      "ten_thuong_hieu": "VELO7",
      "duong_dan_tinh": "velo7"
    },
    "danh_muc": {
      "ma_danh_muc": "6",
      "ten_danh_muc": "Đường phố",
      "duong_dan_tinh": "do-thi"
    },
    "hinh_anh": [
      {
        "ma_hinh_anh": "1",
        "ma_bien_the": null,
        "duong_dan_anh": "/images/urban.jpg",
        "la_anh_chinh": true,
        "thu_tu_hien_thi": 1
      }
    ],
    "bien_the": [
      {
        "ma_bien_the": "101",
        "ma_sku": "DH01-DEN-M-275",
        "mau_sac": "Đen",
        "kich_thuoc_khung": "M",
        "kich_thuoc_banh": "27.5",
        "gia_ban": 6400000,
        "so_luong_ton": 1,
        "trang_thai_ban": true,
        "hinh_anh": [
          {
            "ma_hinh_anh": "2",
            "ma_bien_the": "101",
            "duong_dan_anh": "/images/xe3.jpg",
            "la_anh_chinh": true,
            "thu_tu_hien_thi": 1
          }
        ]
      },
      {
        "ma_bien_the": "102",
        "ma_sku": "DH01-DEN-L-275",
        "mau_sac": "Đen",
        "kich_thuoc_khung": "L",
        "kich_thuoc_banh": "27.5",
        "gia_ban": 7200000,
        "so_luong_ton": 0,
        "trang_thai_ban": true,
        "hinh_anh": []
      }
    ]
  }
}
```

### Quản trị sản phẩm · BE-DH-2 · A06-01 đến A06-11

Tất cả đường dẫn dưới đây dùng tiền tố `/api/v1`, yêu cầu Sanctum và tài khoản admin đang hoạt động. Gửi `Accept: application/json`, khi ghi dùng `Content-Type: application/json`. Swagger local tại `/api/documentation`, nhóm **Quản trị sản phẩm**.

| Method | Đường dẫn | Thành công |
| --- | --- | --- |
| GET | `/admin/products` | 200, danh sách gồm cả mẫu ngừng bán và chưa có SKU |
| GET | `/admin/products/{id}` | 200, chi tiết theo ID sản phẩm |
| POST | `/admin/products` | 201, chi tiết mới và giá trị mặc định đã đọc lại từ DB |
| PATCH | `/admin/products/{id}` | 200, chi tiết sau cập nhật |
| DELETE | `/admin/products/{id}` | 204, không có body |

**Danh sách**. Ví dụ `GET /api/v1/admin/products?q=dh01&trang_thai_ban=1&noi_bat=0&sort=gia_tang&page=1&per_page=12`. Các điều kiện kết hợp bằng AND. Từ khóa `q` tối đa 280 ký tự tìm chuỗi con trong tên hoặc slug, coi % và _ là ký tự thường. `ma_danh_muc`, `ma_thuong_hieu` lọc theo ID chính xác. Hai cờ nhận 0 hoặc 1. `sort` nhận `moi_nhat` (mặc định), `gia_tang`, `gia_giam`, `ten_tang`. Khi bằng nhau, sắp theo ID cùng chiều. Giá lọc thứ tự là giá cơ bản. `page` từ 1 đến 2147483647, mặc định 1. `per_page` từ 1 đến 50, mặc định 12. Tham số lạ trả 422.

```json
{
  "data": [{
    "ma_san_pham": "31", "ten_san_pham": "Xe địa hình DH01", "duong_dan_tinh": "xe-dia-hinh-dh01",
    "ma_danh_muc": "2", "ma_thuong_hieu": "1", "gia_co_ban": 7500000,
    "danh_muc": {"ma_danh_muc": "2", "ten_danh_muc": "Đường phố"},
    "thuong_hieu": {"ma_thuong_hieu": "1", "ten_thuong_hieu": "VELO7"},
    "anh_dai_dien": null, "so_bien_the": 0, "trang_thai_ban": true, "noi_bat": false
  }],
  "meta": {"page": 1, "per_page": 12, "total": 1, "last_page": 1}
}
```

**Tạo**. Năm trường đầu bắt buộc. Thay ID ví dụ bằng danh mục và hãng đang tồn tại. Tên tối đa 255 ký tự, không toàn khoảng trắng. Slug duy nhất, tối đa 280 ký tự, khớp `^[a-z0-9]+(-[a-z0-9]+)*$`. Giá nguyên VND từ 0 đến 99999999999999. Mô tả tối đa 65535 byte UTF-8, thông số là object, cả hai mặc định null. Cờ bán mặc định true, nổi bật mặc định false, chỉ nhận boolean JSON.

```json
{
  "ten_san_pham": "Xe địa hình DH01",
  "duong_dan_tinh": "xe-dia-hinh-dh01",
  "ma_danh_muc": "2",
  "ma_thuong_hieu": "1",
  "gia_co_ban": 7500000,
  "mo_ta_chi_tiet": "Xe dùng cho đường hỗn hợp.",
  "thong_so_ky_thuat": {"phanh": "Đĩa"},
  "trang_thai_ban": true,
  "noi_bat": false
}
```

**Chi tiết, tạo và sửa** trả một object trong `data`. ID và thời gian dưới đây minh họa một lần tạo.

```json
{
  "data": {
    "ma_san_pham": "31", "ten_san_pham": "Xe địa hình DH01", "duong_dan_tinh": "xe-dia-hinh-dh01",
    "ma_danh_muc": "2", "ma_thuong_hieu": "1", "gia_co_ban": 7500000,
    "danh_muc": {"ma_danh_muc": "2", "ten_danh_muc": "Đường phố"},
    "thuong_hieu": {"ma_thuong_hieu": "1", "ten_thuong_hieu": "VELO7"},
    "anh_dai_dien": null, "so_bien_the": 0, "trang_thai_ban": true, "noi_bat": false,
    "mo_ta_chi_tiet": "Xe dùng cho đường hỗn hợp.", "thong_so_ky_thuat": {"phanh": "Đĩa"},
    "ngay_tao": "2026-12-26T16:30:00.000000Z", "ngay_cap_nhat": "2026-12-26T16:30:00.000000Z"
  }
}
```

**PATCH** gửi ít nhất một trường trong mẫu tạo, ví dụ `{"gia_co_ban":0,"mo_ta_chi_tiet":null,"trang_thai_ban":false}`. Trường bỏ qua giữ nguyên. Gửi null để xóa mô tả hoặc thông số. Gửi object để thay toàn bộ thông số, kể cả `{}`. Không ghi ID sản phẩm, thời gian, giá SKU, tồn hoặc giá lịch sử đơn. Ngừng bán ẩn mẫu khỏi chi tiết và gợi ý công khai. Bật lại vẫn cần hãng, cây danh mục hiển thị và SKU đang bán theo BE-DH-1.

**Lỗi**. Khách chưa đăng nhập nhận 401, user thường hoặc admin bị khóa nhận 403, ID không tồn tại nhận 404. Ví dụ 422 khi gửi giá âm.

```json
{"message":"Dữ liệu sản phẩm không hợp lệ.","code":"DU_LIEU_KHONG_HOP_LE","errors":{"gia_co_ban":["Giá phải từ 0 đến 99999999999999 VND."]},"request_id":"277cbd45-9994-49ba-84a4-80501d6b7f20"}
```

**DELETE** chỉ xóa mẫu chưa được tham chiếu. Khóa ngoại InnoDB chặn xóa khi còn SKU, ảnh hoặc nguồn tri thức, kể cả liên kết phát sinh đồng thời. Dữ liệu được giữ nguyên. Ví dụ 409.

```json
{"message":"Sản phẩm đã có dữ liệu liên quan. Vui lòng chuyển sang ngừng bán.","code":"SAN_PHAM_DANG_SU_DUNG","errors":{},"request_id":"57d35917-0eb6-46d3-8d82-c6b9b7957688"}
```

### Đọc ảnh quản trị · BE-DH-3 · A08

Hai API yêu cầu phiên Sanctum của quản trị viên đang hoạt động, kể cả khi mẫu hoặc SKU ngừng bán.

- `GET /api/v1/admin/products/{product}/images` trả tất cả ảnh của mẫu, gồm cả ảnh riêng của SKU. Dùng `pham_vi=chung` để lấy ảnh có `ma_bien_the=null`, `pham_vi=sku` để lấy tất cả ảnh riêng hoặc `ma_bien_the=101` để lấy ảnh riêng của một SKU thuộc mẫu. Không ghép ảnh chung vào kết quả lọc SKU.
- Trên toàn bộ kết quả sau lọc, xếp `la_anh_chinh` giảm dần, rồi `thu_tu_hien_thi` và `ma_hinh_anh` tăng dần trước khi phân trang. Mỗi phạm vi có thể có một ảnh chính riêng. `page` từ 1 đến 2147483647, `per_page` từ 1 đến 50, mặc định lần lượt 1 và 12. Không có ảnh vẫn trả 200 với `data: []`.
- `GET /api/v1/admin/products/{product}/images/{image}` trả một ảnh trong `data`, không có `meta`. Đường dẫn ảnh mẫu dùng `/images/...` của FE. Đường dẫn hệ thống không công khai được trả thành `null`.
- Chưa đăng nhập trả 401, tài khoản khóa hoặc thiếu quyền trả 403. Sản phẩm hoặc ảnh không tồn tại và ảnh thuộc mẫu khác trả 404. Danh sách trả 422 nếu SKU không thuộc mẫu, kết hợp mã SKU với `pham_vi=chung`, dùng tham số lạ hoặc giá trị không hợp lệ.

Ví dụ `GET /api/v1/admin/products/11/images` trên MySQL thử với `ProductDemoSeeder`. ID ảnh thay đổi theo lần nạp.

```json
{
  "data": [
    {"ma_hinh_anh":"688","ma_san_pham":"11","ma_bien_the":null,"duong_dan_anh":"/images/urban.jpg","la_anh_chinh":true,"thu_tu_hien_thi":1},
    {"ma_hinh_anh":"689","ma_san_pham":"11","ma_bien_the":"101","duong_dan_anh":"/images/xe3.jpg","la_anh_chinh":true,"thu_tu_hien_thi":1}
  ],
  "meta": {"page":1,"per_page":12,"total":2,"last_page":1}
}
```

### Tải ảnh quản trị · BE-DH-3 · A08-01 và A08-06

`POST /api/v1/admin/products/{product}/images` dùng phiên Sanctum của quản trị viên đang hoạt động, `Accept: application/json` và `multipart/form-data`. Khi dùng phiên trình duyệt, gửi cookie và token CSRF như các thao tác ghi A06.

| Trường | Giá trị |
| --- | --- |
| `hinh_anh[]` | Lặp lại trường File theo thứ tự gửi. Từ 1 đến 10 ảnh JPEG (.jpg, .jpeg), PNG hoặc WebP tĩnh. Tối đa 5 MiB và 12 triệu điểm ảnh mỗi tệp. Cả request kể cả biên multipart tối đa 52 MiB. |
| `ma_bien_the` | Tùy chọn. Bỏ qua để lưu ảnh chung (NULL). Nếu có mã thì SKU phải thuộc sản phẩm trên URL. |
| `thu_tu_hien_thi` | Tùy chọn. Số nguyên bắt đầu từ 0, tăng 1 theo thứ tự gửi. Giá trị cuối tối đa 2147483647. Mặc định nối sau số lớn nhất trong phạm vi, bắt đầu từ 0 nếu trống. |
| `la_anh_chinh` | Tùy chọn, nhận `1`, `true`, `0`, `false`. Khi bật, ảnh đầu tiên thay ảnh chính trong phạm vi đã chọn. Khi tắt hoặc bỏ qua, giữ nguyên trạng thái các ảnh cũ và các ảnh mới đều là ảnh phụ. |

Không gửi trường khác, kể cả `ma_san_pham` hoặc đường dẫn. Một lần gửi chỉ thuộc một phạm vi. API lưu cả lô hoặc hủy cả lô. Thành công trả 201 với `data` theo thứ tự gửi. A08 và K06 trả URL tuyệt đối của public disk cho ảnh mới, giữ đường dẫn tương đối `/images/...` cho ảnh seed.

Ví dụ Postman sau khi đăng nhập admin, chọn Body → form-data, thêm hai dòng File cùng key `hinh_anh[]` với hai PNG, hai dòng Text `ma_bien_the=102` và `la_anh_chinh=true`. Để Postman tự thêm boundary. Dưới đây là phản hồi 201 của mẫu 11 trên máy chủ thử nghiệm cổng 18088.

```json
{
  "data": [
    {
      "ma_hinh_anh": "1216",
      "ma_san_pham": "11",
      "ma_bien_the": "102",
      "duong_dan_anh": "http://localhost:18088/storage/products/11/286170ed-9501-45e9-8073-327a3d77ac11.png",
      "la_anh_chinh": true,
      "thu_tu_hien_thi": 0
    },
    {
      "ma_hinh_anh": "1217",
      "ma_san_pham": "11",
      "ma_bien_the": "102",
      "duong_dan_anh": "http://localhost:18088/storage/products/11/597c96c9-be89-4088-89f5-8a9f28a5024c.png",
      "la_anh_chinh": false,
      "thu_tu_hien_thi": 1
    }
  ]
}
```

Lỗi dùng `message`, `code`, `errors`, `request_id`. Chưa đăng nhập trả 401, thiếu quyền trả 403, thiếu sản phẩm trả 404, vượt giới hạn request trả 413. File hoặc trường sai trả 422, ví dụ `errors["hinh_anh.1"]` cho ảnh thứ hai. Lỗi ghi Storage hoặc MySQL trả 500 với mã `LOI_YEU_CAU`.

### Cập nhật ảnh quản trị · BE-DH-3 · A08-02, A08-04, A08-05 và A08-06

`PATCH /api/v1/admin/products/{product}/images/{image}` dùng phiên admin đang hoạt động và CSRF như khi tải ảnh. Gửi `Content-Type: application/json`, `Accept: application/json`. Thành công trả 200 với một ảnh trong `data` theo cấu trúc GET chi tiết.

| Thao tác | Body JSON |
| --- | --- |
| Đổi thứ tự, giữ SKU và cờ chính | `{"thu_tu_hien_thi":0}` |
| Đặt làm ảnh chính trong phạm vi hiện tại | `{"la_anh_chinh":true}` |
| Bỏ cờ chính | `{"la_anh_chinh":false}` |
| Gắn ảnh chung hoặc chuyển từ SKU khác sang SKU 101 | `{"ma_bien_the":"101"}` |
| Chuyển thành ảnh chung | `{"ma_bien_the":null}` |
| Chuyển sang SKU 102 và thay ảnh chính, đổi thứ tự | `{"ma_bien_the":"102","la_anh_chinh":true,"thu_tu_hien_thi":3}` |

- Gửi ít nhất một trường. Chỉ nhận ba trường trên. Không thay file hoặc đường dẫn. Mã SKU nhận số nguyên dương hoặc chuỗi chữ số không có số 0 ở đầu, phải thuộc mẫu. Chỉ JSON `null` gỡ SKU, bỏ qua trường thì giữ SKU cũ.
- Cờ chính nhận boolean JSON. `true` thay ảnh chính tại đích, `false` chỉ bỏ cờ của ảnh được sửa. Khi chuyển phạm vi mà bỏ qua cờ, ảnh phụ vẫn là ảnh phụ. Ảnh chính giữ cờ nếu đích chưa có ảnh chính, nếu đã có thì ảnh chuyển đến thành ảnh phụ. Không tự chọn ảnh thay thế ở nguồn.
- Thứ tự nhận số nguyên JSON từ 0 đến 2147483647. Giữ nguyên khi bỏ qua. FE có thể gửi từng PATCH để sắp xếp. Cho phép trùng thứ tự. A08 và K06 xếp ảnh chính trước, tiếp theo thứ tự tăng dần rồi mã ảnh tăng dần trong tập ảnh đang đọc.
- Trả 401 khi thiếu phiên, 403 khi thiếu quyền, 404 khi thiếu sản phẩm hoặc ảnh không thuộc sản phẩm. Trả 422 khi body sai hoặc SKU không thuộc mẫu. Trả 409 với `XUNG_DOT_ANH_CHINH` khi MySQL báo trùng khóa duy nhất của ảnh chính.

#### Ví dụ chuyển ảnh riêng về ảnh chung và xử lý lỗi A08

Trong Postman, dùng cùng một host cho cả phiên. Gửi `Origin` thuộc danh sách SPA của Sanctum và `Accept: application/json`. Gọi `GET /sanctum/csrf-cookie`, giữ cookie, rồi gửi `POST /api/v1/auth/login` với JSON gồm `dinh_danh` và `mat_khau` của admin thử. Trước mỗi lần ghi, kể cả đăng nhập, đặt `X-XSRF-TOKEN` bằng giá trị cookie `XSRF-TOKEN` hiện tại sau khi giải mã URL.

Với ảnh 10 của sản phẩm 11 đang gắn SKU 101, gửi `PATCH /api/v1/admin/products/11/images/10` với `Content-Type: application/json` và `{"ma_bien_the":null}`. Đọc lại bằng GET cùng URL sau khi API khởi động lại được 200. ID, tên file và cổng dưới đây thuộc lần thử riêng.

```json
{
  "data": {
    "ma_hinh_anh": "10",
    "ma_san_pham": "11",
    "ma_bien_the": null,
    "duong_dan_anh": "http://localhost:18138/storage/products/11/eaea76b7-181f-4930-8df5-f2e3fa679425.png",
    "la_anh_chinh": false,
    "thu_tu_hien_thi": 4
  }
}
```

Gửi tiếp `{"ma_bien_the":"103"}` khi SKU 103 thuộc mẫu 12 sẽ nhận 422 với `code=DU_LIEU_KHONG_HOP_LE` và `errors.ma_bien_the=["Biến thể không thuộc sản phẩm."]`. FE giữ lựa chọn cũ, hiển thị lỗi tại ô SKU. Với lỗi tệp, chỉ số trong `errors["hinh_anh.1"]` bắt đầu từ 0. Nếu có 409 khi đổi ảnh chính, đọc lại danh sách của phạm vi đích trước khi thử lại.

Sau POST, PATCH hoặc DELETE thành công, tải lại các phạm vi bị tác động và chi tiết K06. Khi chuyển ảnh, cập nhật cả nhóm nguồn và đích. Dùng trực tiếp URL tuyệt đối API trả về cho ảnh mới. Với `/images/...`, dùng origin FE. Hiển thị ảnh dự phòng nếu đường dẫn là `null`.

### Xóa ảnh quản trị · BE-DH-3 · A08-03

`DELETE /api/v1/admin/products/{product}/images/{image}` dùng phiên quản trị viên đang hoạt động và CSRF như PATCH. Gửi `Accept: application/json`. Không gửi body, file hay tham số truy vấn. Ví dụ `DELETE /api/v1/admin/products/11/images/648` trả **204** với body rỗng khi xóa thành công.

- Xóa đúng bản ghi thuộc sản phẩm trên URL, kể cả ảnh riêng của SKU. Không tự đặt cờ chính cho ảnh khác. Nếu còn ảnh phụ, K06 vẫn xếp theo thứ tự hiển thị rồi mã ảnh. Hết ảnh trong phạm vi thì trả `hinh_anh: []`.
- Chỉ sau khi commit mới dọn file do API upload quản lý và không còn tham chiếu. Ảnh seed, URL ngoài và đường dẫn ngoài phạm vi chỉ bị gỡ khỏi DB. File đã mất không cản trở xóa bản ghi. Nếu dọn file thất bại, server ghi cảnh báo để đối soát và vẫn trả 204 vì bản ghi đã xóa.
- Thiếu phiên trả 401, tài khoản khóa hoặc thiếu quyền trả 403. Thiếu sản phẩm, ảnh sai sản phẩm hoặc gọi lại sau khi đã xóa trả 404. Gửi thêm trường dữ liệu, kể cả đường dẫn, trả 422.

### Tích hợp quản trị kho · BE-DH-4 · A09

Ba API dùng phiên Sanctum của quản trị viên đang hoạt động. Gửi `Accept: application/json` và cookie phiên. Khi POST từ SPA, gửi thêm `Content-Type: application/json` và `X-XSRF-TOKEN` lấy từ cookie `XSRF-TOKEN` đã giải mã URL theo luồng đăng nhập. Giữ ID dạng chuỗi. Trong các đường dẫn dưới đây, `{id}` là `ma_bien_the`.

| Method | Đường dẫn | FE sử dụng |
| --- | --- | --- |
| GET | `/api/v1/admin/inventory` | FE-DH-4 tìm SKU, xem tồn và trạng thái kinh doanh. |
| GET | `/api/v1/admin/inventory/{id}/history` | FE-DH-4 và FE-DH-6 đối chiếu biến động của một SKU. |
| POST | `/api/v1/admin/inventory/{id}/movements` | FE-DH-4 nhập hàng hoặc điều chỉnh theo chênh lệch có dấu. |

Khi tra đơn hủy, chọn SKU, đặt `q` bằng mã đơn hiển thị, ví dụ `GET /api/v1/admin/inventory/101/history?q=XD-20261229-ABC123`. Bỏ `loai_bien_dong` để thấy cả giữ và trả. Tìm kiếm khớp một phần, nên đối chiếu lại `ma_hien_thi_don_hang` khi cần đúng một đơn. Xem `trang_thai_don_hang` để biết trạng thái hiện tại. Mỗi dòng thỏa `so_luong_truoc + so_luong_thay_doi = so_luong_sau`. Đặt lại `page=1` khi đổi bộ lọc. Sau POST 201, tải lại danh sách và lịch sử SKU.

| HTTP | Mã lỗi | Cách xử lý |
| --- | --- | --- |
| 401 | `CHUA_DANG_NHAP` | Đăng nhập lại. |
| 403 | `KHONG_CO_QUYEN` | Kiểm tra quyền admin, giữ phiên. |
| 403 | `TAI_KHOAN_BI_KHOA` | Xóa dữ liệu phiên phía FE và thông báo tài khoản bị khóa. |
| 404 | `KHONG_TIM_THAY` | Tải lại danh sách nếu SKU không còn tồn tại. |
| 409 | `TON_KHO_KHONG_HOP_LE` | Đọc lại tồn trước khi điều chỉnh. Giao dịch bị từ chối. |
| 419 | `CSRF_KHONG_HOP_LE` | Làm mới phiên và token CSRF của SPA. |
| 422 | `DU_LIEU_KHONG_HOP_LE` | Hiển thị thông báo theo tên trường trong `errors`. |
| 500 | `LOI_HE_THONG` | Giữ `request_id` để đối soát, kiểm tra lịch sử trước khi thử lại. |

Ví dụ phản hồi 409 khi giảm 13 trên SKU chỉ còn 12. Mã truy vết thay đổi theo request.

```json
{
  "message": "Tồn sau biến động phải từ 0 đến 2147483647. Vui lòng kiểm tra lại tồn hiện tại.",
  "code": "TON_KHO_KHONG_HOP_LE",
  "errors": {},
  "request_id": "9ade2893-db28-44e6-8f4c-85b08cb9878e"
}
```

### Danh sách tồn kho quản trị · BE-DH-4 · A09-01, A09-05, A09-06, A09-07

`GET /api/v1/admin/inventory` dùng phiên Sanctum của admin đang hoạt động. Gửi `Accept: application/json`. Mỗi dòng là một SKU, xếp theo `ma_bien_the` tăng dần. Giữ cả SKU và sản phẩm ngừng bán để quản lý tồn. `trang_thai_ban` là cờ của SKU, `trang_thai_ban_san_pham` là cờ của sản phẩm. Dùng ảnh SKU trước, sau đó ảnh chung, cuối cùng là `null`.

| Query | Quy tắc |
| --- | --- |
| `q` | Tối đa 280 ký tự, tìm một phần mã SKU hoặc tên sản phẩm. Bỏ khoảng trắng hai đầu, bỏ lọc nếu trống. Không phân biệt hoa thường. Các ký tự `%`, `_`, `!` được tìm theo nghĩa đen. |
| `trang_thai_ton` | Bỏ qua hoặc `tat_ca` để xem tất cả. `het_hang` khi tồn bằng 0, `sap_het` từ 1 đến 3, `con_hang` từ 4 trở lên. Dùng chung ngưỡng với A02 trong `config/inventory.php`. |
| `page` | Số nguyên từ 1 đến 2147483647, mặc định 1. |
| `per_page` | Số nguyên từ 1 đến 50, mặc định 12. |

Ví dụ `GET /api/v1/admin/inventory?q=den-m&trang_thai_ton=sap_het&page=1&per_page=12` trả 200 trên dữ liệu ProductDemoSeeder.

```json
{
  "data": [{
    "ma_bien_the": "101", "ma_san_pham": "11", "ma_sku": "DH01-DEN-M-275",
    "mau_sac": "Đen", "kich_thuoc_khung": "M", "kich_thuoc_banh": "27.5",
    "so_luong_ton": 1, "trang_thai_ban": true, "ten_san_pham": "Xe mẫu Đi Học 01",
    "anh_dai_dien": "/images/xe3.jpg", "trang_thai_ban_san_pham": true,
    "trang_thai_ton": "sap_het"
  }],
  "meta": {"page": 1, "per_page": 12, "total": 1, "last_page": 1}
}
```

Thiếu phiên trả 401, thiếu quyền hoặc tài khoản khóa trả 403. Tham số lạ hoặc sai trả 422 với `code=DU_LIEU_KHONG_HOP_LE`, `message`, `request_id` và lỗi từng trường, ví dụ `errors.per_page=["Giá trị phải từ 1 đến 50."]`.

### Lịch sử tồn kho theo SKU · BE-DH-4 · A09-04 và A09-08

`GET /api/v1/admin/inventory/{id}/history` yêu cầu phiên Sanctum của admin đang hoạt động. Dùng `ma_bien_the` từ danh sách tồn kho làm `id`. Trả 200 theo `ngay_tao` giảm dần, sau đó `ma_lich_su_ton_kho` giảm dần. SKU chưa phát sinh biến động trả `data: []`. Thiếu phiên trả 401, thiếu quyền hoặc tài khoản khóa trả 403, SKU không tồn tại trả 404, tham số sai trả 422.

| Query tùy chọn | Quy tắc |
| --- | --- |
| `loai_bien_dong` | `nhap_hang` tăng, `dieu_chinh` tăng hoặc giảm, `giu_hang` giảm theo đơn, `tra_hang` tăng theo đơn. Bỏ qua để xem tất cả. |
| `q` | Tối đa 40 ký tự, khớp một phần `ma_hien_thi_don_hang`. Nếu bỏ trống vẫn lấy biến động không có đơn. |
| `tu_ngay`, `den_ngay` | Ngày phát sinh biến động theo Asia/Ho_Chi_Minh, định dạng YYYY-MM-DD, tính cả hai ngày. Có thể gửi từng mốc riêng. |
| `page`, `per_page` | Như danh sách kho, mặc định trang 1, 12 dòng, tối đa 50 dòng mỗi trang. |

Các bộ lọc kết hợp theo AND. Số lượng và ghi chú lấy từ sổ kho. Tên sản phẩm, SKU, trạng thái đơn và tên quản trị viên phản ánh dữ liệu hiện tại. Chỉ hiển thị tên người thực hiện nếu tài khoản là admin. Khi không có liên kết, các trường liên quan trả `null`. Thời điểm trả về theo UTC.

Ví dụ HTTP 200 từ MySQL thử với `GET /api/v1/admin/inventory/101/history?q=ABC123&loai_bien_dong=tra_hang`.

```json
{
  "data": [{
    "ma_lich_su_ton_kho": "93", "ma_bien_the": "101", "loai_bien_dong": "tra_hang",
    "so_luong_truoc": 0, "so_luong_thay_doi": 1, "so_luong_sau": 1, "ghi_chu": null,
    "ma_don_hang": "53", "ma_nguoi_thuc_hien": null, "ma_sku": "DH01-DEN-M-275",
    "ten_san_pham": "Xe mẫu Đi Học 01", "ma_hien_thi_don_hang": "XD-20261229-ABC123",
    "trang_thai_don_hang": "da_huy", "ten_nguoi_thuc_hien": null,
    "ngay_tao": "2026-12-29T15:06:58.000000Z"
  }],
  "meta": {"page": 1, "per_page": 12, "total": 1, "last_page": 1}
}
```

### Nhập và điều chỉnh tồn kho · BE-DH-4 · A09-02 và A09-03

`POST /api/v1/admin/inventory/{id}/movements` nhận mã biến thể trên URL. Dùng phiên admin đang hoạt động, CSRF cho SPA, `Accept: application/json` và `Content-Type: application/json`. Chỉ gửi ba trường JSON dưới đây, không gửi query.

| Trường | Quy tắc |
| --- | --- |
| `loai_bien_dong` | Chỉ `nhap_hang` hoặc `dieu_chinh`. Giữ và trả thuộc nghiệp vụ đơn hàng. |
| `so_luong_thay_doi` | Chênh lệch có dấu, số nguyên JSON trong INT MySQL, khác 0. Nhập bắt buộc dương. Điều chỉnh có thể tăng hoặc giảm về 0. |
| `ghi_chu` | Lý do bắt buộc cho cả hai loại, phải có ký tự khác khoảng trắng và tối đa 65.535 byte UTF-8. |

Ví dụ nhập `{"loai_bien_dong":"nhap_hang","so_luong_thay_doi":5,"ghi_chu":"Nhận hàng"}`, điều chỉnh `{"loai_bien_dong":"dieu_chinh","so_luong_thay_doi":-7,"ghi_chu":"Kiểm kê thử"}`. Cho phép kiểm kê và nhập SKU ngừng bán, giữ nguyên trạng thái bán. Máy chủ lấy người thực hiện từ phiên và tính tồn từ dòng SKU đã khóa.

Phản hồi 201 cùng cấu trúc một dòng lịch sử. Ví dụ thực tế khi điều chỉnh SKU 101 trên MySQL thử.

```json
{
  "data": {
    "ma_lich_su_ton_kho": "84", "ma_bien_the": "101", "loai_bien_dong": "dieu_chinh",
    "so_luong_truoc": 10, "so_luong_thay_doi": -7, "so_luong_sau": 3,
    "ghi_chu": "Kiểm kê thử", "ma_don_hang": null, "ma_nguoi_thuc_hien": "128",
    "ma_sku": "DH01-DEN-M-275", "ten_san_pham": "Xe mẫu Đi Học 01",
    "ma_hien_thi_don_hang": null, "trang_thai_don_hang": null,
    "ten_nguoi_thuc_hien": "Quản trị viên", "ngay_tao": "2026-12-29T15:12:38.000000Z"
  }
}
```

Thiếu phiên trả 401, thiếu quyền hoặc tài khoản khóa trả 403, không tìm thấy SKU trả 404. Sai dữ liệu hoặc gửi thêm trường trả 422. Nếu tồn sau nằm ngoài 0–2147483647, trả 409 `TON_KHO_KHONG_HOP_LE` và giữ nguyên tồn cùng lịch sử. Mỗi POST hợp lệ là một thao tác riêng. Nếu mất phản hồi, đối chiếu tồn và lịch sử trước khi gửi lại.

### Từ báo giá tới đơn

1. `POST /checkout/quote` nhận `nguon, ma_dia_chi, dong` như mẫu dưới nhưng chưa có `ma_bao_gia`. Với `gio_hang` gửi ID dòng giỏ và số lượng, BE xác thực chủ, đối chiếu số lượng với giỏ và tự tìm SKU. Với `mua_ngay` chỉ gửi một dòng gồm `ma_bien_the, so_luong`.
2. Trả mã báo giá tạm gắn với chủ phiên, danh sách hàng và giá, hạn, phí và tổng. Có thể lưu trong cache phía máy chủ. Báo giá không giữ hàng. Khi thay đổi SKU, số lượng hoặc địa chỉ, yêu cầu báo giá mới.
3. `POST /orders` nhận thêm mã báo giá và header `Idempotency-Key` duy nhất cho ý định đặt. Giữ nguyên khóa khi retry cùng nội dung. Lưu dấu nội dung đã chuẩn hóa với khóa và chủ. Tìm yêu cầu đã xử lý trước khi đọc lại giỏ hoặc báo giá đã tiêu thụ. Cùng khóa khác nội dung trả 409. Xử lý cả cuộc đua trên chỉ mục duy nhất.

```json
{
  "nguon":"gio_hang",
  "ma_dia_chi":"31",
  "dong":[{"ma_chi_tiet_gio_hang":"51","so_luong":1}],
  "ma_bao_gia":"bg_demo_001",
  "ghi_chu":"Gọi trước khi giao"
}
```

```json
{
  "data":{
    "ma_hien_thi_don_hang":"XD-20261226-0001",
    "trang_thai_don_hang":"cho_thanh_toan",
    "tam_tinh":6400000,
    "phi_van_chuyen":30000,
    "tong_tien":6430000,
    "don_vi_tien_te":"VND",
    "han_thanh_toan":"2026-12-26T14:00:00Z"
  }
}
```

4. Trong transaction khóa dòng giỏ và SKU theo thứ tự cố định, đọc trạng thái bán và giá từ DB, kiểm tra địa chỉ và số lượng. Nếu dữ liệu thay đổi, yêu cầu xác nhận lại. Ghi đơn, dòng, lịch sử, trừ tồn khả dụng và bỏ riêng dòng đã mua. Không giữ khóa DB trong lúc gọi Stripe.
5. `POST /orders/XD-20261226-0001/checkout-session` dùng khóa riêng cho lần trả. BE khóa đơn, tái sử dụng phiên còn hợp lệ hoặc đặt chỗ một lần thử mới, commit, gọi Stripe với khóa ổn định và cập nhật kết quả. Nếu mất phản hồi thì đối soát lần cũ. Không tạo phiên thứ hai khi chưa biết kết quả.
6. Đề xuất hạn giữ hàng 60 phút. [Stripe Checkout](https://docs.stripe.com/api/checkout/sessions/create) quy định `expires_at` từ 30 phút đến 24 giờ sau lúc tạo phiên. Căn hạn phiên theo hạn đơn, có dự phòng sai lệch đồng hồ. Nếu còn dưới ngưỡng cho phép, chỉ dùng phiên còn hợp lệ, nếu không có thì hướng dẫn hủy an toàn rồi đặt lại. Không tự kéo dài giữ kho qua mỗi lần bấm.
7. Khi quay về, FE gọi lại trạng thái theo chu kỳ có giới hạn và có nút kiểm tra lại. Kết thúc polling khi đã rõ, khi rời trang hoặc quá thời gian. URL quay về hay nút hủy Stripe không tự đổi trạng thái đơn.

Trong chi tiết đơn, mỗi phần tử `data.dong` có `da_danh_gia` kiểu boolean, đối chiếu theo `ma_chi_tiet_don_hang`. Khách chỉ có thể gửi đánh giá cho dòng chưa đánh giá thuộc đơn của mình đã giao. API ghi đánh giá kiểm tra lại các điều kiện này và từ chối lượt gửi trùng.

### Hợp đồng nội bộ

| Bên phát → bên nhận | Sự kiện hoặc thao tác | Dữ liệu và điều kiện |
| --- | --- | --- |
| CH → DH | `ghiBienDong` sau `giuHang` hoặc `traHang` do CH xử lý | CH khóa và cập nhật SKU, truyền mã đơn, biến thể, loại, số trước, thay đổi và số sau. DH ghi sổ ngay trong transaction của CH, không cập nhật lại tồn. Lỗi ghi sổ phải rollback cả đơn. Lịch sử duy nhất theo đơn, SKU và loại |
| DQ → CH | `xacNhanDaThu` | Mã đơn, lần trả, số tiền, tiền tệ, thời điểm đã kiểm. Chốt lần thu và cập nhật đơn trong một giao dịch |
| CH → DQ | `doiSoatTruocHuy`, `deNghiHoan` | Kiểm phiên đang mở và tiền đến muộn. Hoàn dùng yêu cầu riêng chống lặp và chỉ sau quyết định hủy hợp lệ |
| MH, CH, DQ → NC | Xác thực, reset, trạng thái đơn, thu, hoàn | Khóa sự kiện, mã người nhận, mã đơn hoặc mã yêu cầu. Ghi sự kiện bền vững rồi chạy job sau commit. Không ghi token thô vào log |
| NC → MH | `guiMotLan` và kết quả ghi nhận | MH cấp mã sự kiện và điều phối hàng đợi, NC gửi theo mẫu và ghi từng lần thử. Chỉ thử lại lỗi tạm thời, không phát lại thư thành công. Nếu mất phản hồi sau khi gửi thì đánh dấu cần kiểm tra |
| NH, DH → TK | Thay đổi tên, thông số, hiển thị, nguồn | Vô hiệu hóa nguồn cũ khi cần, lập chỉ mục lại. Giá và tồn đọc trực tiếp |
| NH → TK | `locBienThe` | Cùng quy tắc hiển thị, màu, size, giá và trạng thái kho. Trả danh sách ID hợp lệ trước xếp hạng. So tập ứng viên trên cùng bộ lọc trước khi giới hạn số thẻ |
| CH → TK | `traDonCuaToi` | Chủ từ phiên máy chủ và mã đơn. Chỉ trả trạng thái an toàn qua mẫu cố định |
| CH, DQ, DH → NH | Đơn, thu, hoàn, tồn | Dùng thống nhất ngày và trạng thái để không đếm lặp khi nối nhiều dòng |

<a id="loi-gui-mail"></a>

#### MH, CH, DQ → NC · BE-MH-6 / H01-10 · Đăng ký và nhận lượt gửi

Trong transaction nghiệp vụ, gọi [MailEventDispatcher](../api/app/Services/MailEventDispatcher.php) với khóa ổn định cho mỗi sự kiện và người nhận. Ví dụ khi xử lý thông báo đã thu tiền của DQ, dùng lại cùng `ma_thong_bao` nếu thông báo được phát lại.

```php
$dispatcher->register(
    maSuKien: 'da_thu:'.$thongBao->ma_thong_bao,
    loaiSuKien: 'da_thu',
    maNguoiNhan: (int) $thongBao->du_lieu['ma_nguoi_dung'],
    duLieu: ['ma_don_hang' => (int) $thongBao->ma_don_hang] + $thongBao->du_lieu,
);
```

- `register` trả `true` khi tạo sự kiện và chỉ đẩy [SendMailEvent](../api/app/Jobs/SendMailEvent.php) sau commit. Mã đã có trả `false`, giữ nguyên người nhận, dữ liệu và trạng thái. Job chỉ mang mã sự kiện và số lượt.
- Dùng mã nghiệp vụ nội bộ cho khóa và loại sự kiện. Với thư xác thực hoặc đặt lại mật khẩu, tham chiếu ID lần cấp mã. Không truyền token, mật khẩu, URL chứa mã hoặc cấu hình SMTP. JSON chỉ nhận số nguyên không âm cho `ma_don_hang`, `ma_yeu_cau`, `ma_yeu_cau_hoan`, `ma_thanh_toan`, `ma_thong_bao`, `ma_ban_ghi`, `so_tien` và giá trị `VND` cho `don_vi_tien_te`.
- MH khóa dòng `su_kien_gui_mail` và chỉ cấp đúng lượt kế tiếp. Sau khi nhả khóa, job gọi [MailEventSender::guiMotLan](../api/app/Contracts/MailEventSender.php). NC ghi một dòng `lich_su_gui_mail` cho mỗi cặp `ma_su_kien`, `lan_thu` tương ứng với `so_lan_thu` vừa cấp. Hai cột mới cho phép NULL để giữ lịch sử cũ.
- NC trả [MailSendResult](../api/app/Contracts/MailSendResult.php). `Success` kết thúc thành công. `TemporaryFailure` cho thử lại sau một phút, tối đa ba lượt tính cả lượt đầu. `PermanentFailure` dừng ngay. `Unknown` hoặc ngoại lệ khi gửi chuyển sang `can_kiem_tra`. Khi worker dừng đột ngột ở `dang_gui`, cần đối soát trước khi xử lý tiếp.

Hai loại thư tài khoản dùng khóa `xac_thuc_email:<ma_ban_ghi>` và `dat_lai_mat_khau:<ma_ban_ghi>`. Trường `du_lieu_an_toan` chỉ chứa `ma_ban_ghi` dạng số nguyên. API và worker cần dùng chung `APP_KEY`, DB và hàng đợi. Mã được dựng bằng HMAC-SHA-256 với khóa riêng dẫn xuất từ `APP_KEY`, gắn với lần cấp, người nhận, mục đích, hạn dùng và email. Trước mỗi lượt, worker kiểm tra lần cấp mới nhất cùng mục đích, trạng thái tài khoản, hạn dùng, việc sử dụng mã và bản băm. Thử lại giữ nguyên mã và hạn. Nếu khóa thay đổi làm bản băm không khớp, lượt gửi dừng vĩnh viễn và người dùng cần yêu cầu mã mới.

**Điểm cần xử lý sau PR #18.** Nếu thao tác đẩy job sau commit thất bại, sự kiện vẫn tồn tại và đăng ký trùng sẽ trả `false`. Theo dõi cả lượt đầu và lượt thử lại ở [phiếu Minh Huy](bao-cao/pham-minh-huy.md#sau-pr-18). [Châu](bao-cao/truong-ngoc-chau.md#sau-pr-18) triển khai bộ gửi. [Công Huy](bao-cao/tran-cong-huy.md#sau-pr-18) đối chiếu mã lịch sử đơn. [Quốc](bao-cao/le-duy-quoc.md#sau-pr-18) xác định chủ đơn cho cả thông báo hoàn tiền. Ví dụ `da_thu` ở trên chỉ áp dụng khi dữ liệu có mã người dùng.

##### Khôi phục sự kiện gửi thư bị kẹt

Lệnh `mail:recover-stuck` gọi `MailEventDispatcher::recoverStuckEvents()` để quét bảng `su_kien_gui_mail` theo lô và khôi phục cả lượt đầu lẫn lượt thử lại bị mất sau commit.

Sau khi chạy migration, bật Laravel Scheduler bằng `php artisan schedule:work` hoặc cron gọi `php artisan schedule:run` mỗi phút. [Lệnh khôi phục](../api/app/Console/Commands/RecoverStuckMailEvents.php) chạy mỗi phút với `withoutOverlapping()`. Có thể chạy thủ công bằng `php artisan mail:recover-stuck`. Số sự kiện in ra gồm cả các bản ghi chuyển sang đối soát hoặc hết lượt.

| Trạng thái | Điều kiện theo UTC | Xử lý |
| --- | --- | --- |
| `cho_xu_ly` | Chưa nhận lượt nào, `lan_gui_cuoi_luc` là NULL và đã đủ 60 giây từ `ngay_tao` | Đẩy lại job lượt 1 |
| `cho_thu_lai` | Đến `thu_lai_luc`, được đặt một phút sau khi `finish()` ghi nhận lỗi tạm. Dữ liệu cũ thiếu mốc này dùng `lan_gui_cuoi_luc` cộng 60 giây | Đẩy job lượt `so_lan_thu + 1`. Nếu đã đủ 3 lượt, chuyển sang `that_bai_vinh_vien` |
| `dang_gui` | Đã đủ 180 giây từ `lan_gui_cuoi_luc`. Nếu mốc này là NULL, dùng `ngay_tao` | Chuyển sang `can_kiem_tra` ở mọi lượt. Đối soát với NC vì SMTP có thể đã nhận thư. Không tự động gửi lại |
| `thanh_cong`, `can_kiem_tra`, `that_bai_vinh_vien` | Mọi thời điểm | Bỏ qua |

Mỗi sự kiện được kiểm tra lại dưới khóa dòng trong transaction. Hai trạng thái chờ chỉ được đẩy lại khi `dispatch_lai_sau` là NULL hoặc đã đến hạn. Trước khi commit, MH đặt mốc này cách hiện tại 60 giây để lần quét tiếp theo tránh đẩy trùng. Job chỉ được đẩy sau commit. Nếu job cũ vẫn còn trong hàng đợi, chỉ một job nhận được quyền gửi cùng lượt qua `claim()`. Chỉ `claim()` tăng `so_lan_thu` và xóa hai mốc chờ. Kết quả `finish()` đến muộn không ghi đè trạng thái đã chuyển sang đối soát.

#### CH → DH · BE-DH-6 / H03-10 · Ghi lịch sử kho

Laravel tự inject [InventoryMovementService](../api/app/Services/Inventory/InventoryMovementService.php) vào constructor của service đơn hàng. Không có endpoint ghi sổ.

```php
use App\Models\DonHang;
use App\Models\InventoryMovement;
use App\Models\ProductVariant;
use App\Services\Inventory\InventoryMovementService;
use Illuminate\Support\Facades\DB;

// Trong lớp của CH
public function __construct(private readonly InventoryMovementService $kho) {}
```

Chữ ký trả về [InventoryMovement](../api/app/Models/InventoryMovement.php) đã lưu trong giao dịch hiện tại, hoặc dòng cũ khi gọi lại hợp lệ.

```php
public function ghiBienDong(
    mixed $maBienThe,
    string $loaiBienDong,
    mixed $soLuongTruoc,
    mixed $soLuongThayDoi,
    mixed $soLuongSau,
    mixed $maDonHang = null,
    mixed $maNguoiThucHien = null,
    ?string $ghiChu = null,
): InventoryMovement
```

Năm tham số đầu bắt buộc. Các vị trí `mixed` được kiểm kiểu trực tiếp để chặn PHP tự đổi số thực hoặc boolean. ID phải là `int` dương hoặc chuỗi chữ số thập phân dương không có số 0 đầu, trong BIGINT UNSIGNED, có bản ghi tương ứng. Ba số lượng phải là `int` trong INT có dấu, trước và sau không âm, thay đổi khác 0, sau = trước + thay đổi. Ghi chú UTF-8 tối đa 65.535 byte.

| Loại | Thay đổi | Mã đơn | Người thực hiện và ghi chú |
| --- | --- | --- | --- |
| giu_hang | Âm | Bắt buộc | Có thể bỏ cả hai |
| tra_hang | Dương | Bắt buộc | Có thể bỏ cả hai khi tự động trả |
| nhap_hang | Dương | null | Admin đang hoạt động, ghi chú tùy chọn |
| dieu_chinh | Tăng hoặc giảm | null | Admin đang hoạt động, lý do có ký tự ngoài khoảng trắng |

**Trình tự bên CH**. Dùng cùng connection MySQL mặc định của Laravel. Trong `DB::transaction`, khi đặt kiểm khóa yêu cầu theo chủ và nội dung, trả đơn cũ nếu trùng hợp lệ, từ chối khi khác. Khi hủy hoặc hết hạn khóa đơn và kiểm lại trạng thái, chỉ trả phần đã giữ chưa hoàn. Khóa toàn bộ SKU theo ID số tăng dần bằng `orderBy('ma_bien_the')->lockForUpdate()`. Gộp các dòng cùng SKU trước khi cập nhật. Không gọi dịch vụ ngoài khi giữ khóa.

Ví dụ cho một SKU của đơn vừa tạo hoặc đã khóa. Hai callback do CH cung cấp, chạy dưới khóa đơn. `$canXuLy` kiểm tra trạng thái và chống lặp trước khi sửa tồn, `$hoanTat` lưu trạng thái tương ứng. Khi tạo mới, đặt cả bước tạo đơn trong cùng giao dịch. Số lượng dương lấy từ nghiệp vụ đơn đã kiểm, khi trả lấy từ dòng đơn đã giữ.

```php
// $tra = false khi giữ, true khi hủy hoặc hết hạn
DB::transaction(function () use ($maDon, $maSku, $qty, $tra, $canXuLy, $hoanTat) {
    $don = DonHang::query()->lockForUpdate()->findOrFail($maDon);
    if (! $canXuLy($don, $tra)) {
        return;
    }
    $sku = ProductVariant::query()->lockForUpdate()->findOrFail($maSku);
    $truoc = $sku->so_luong_ton;
    if (! is_int($qty) || $qty <= 0 || (! $tra && $truoc < $qty)
        || ($tra && $qty > 2147483647 - $truoc)) {
        throw new \DomainException('Số lượng không hợp lệ hoặc không đủ tồn.');
    }
    if ($tra) {
        $sku->increment('so_luong_ton', $qty);
        $this->kho->ghiBienDong($maSku, 'tra_hang', $truoc, $qty, $truoc + $qty, $maDon);
    } else {
        $sku->decrement('so_luong_ton', $qty);
        $this->kho->ghiBienDong($maSku, 'giu_hang', $truoc, -$qty, $truoc - $qty, $maDon);
    }
    $hoanTat($don, $tra);
});
```

**Ghi lặp**. Service chỉ ghi sổ cho cả bốn loại. CH cập nhật tồn giữ/trả, DH sẽ cập nhật tồn nhập/điều chỉnh ở nghiệp vụ quản trị riêng. Service đọc lại tồn dưới khóa, yêu cầu bằng số sau kể cả khi gọi lặp. Chỉ xử lý MySQL 1062 của `uq_lich_su_ton_kho_cap_1` theo đơn, SKU và loại. Ba số lượng, người và ghi chú phải giống hệt. Với đơn NULL mỗi lần nhập/điều chỉnh ghi riêng. Nếu đã cập nhật lần hai, số sau cũ sẽ lệch tồn hoặc số liệu mới xung đột. Khi tồn đã thay đổi rồi trở lại cùng giá trị, riêng sổ không thể nhận diện mọi lần xử lý lặp. CH luôn phải chặn từ trạng thái đơn trước khi cập nhật.

**Rollback**. Để exception thoát khỏi closure để Laravel rollback cả đơn, tồn và lịch sử. Chỉ xử lý phản hồi bên ngoài giao dịch. `LogicException` khi thiếu transaction, `InvalidArgumentException` khi sai đầu vào, quan hệ hoặc quyền, `DomainException` khi lệch tồn hoặc xung đột, `RuntimeException` khi lưu bị hủy. Các lỗi DB khác truyền nguyên lên bên gọi, không trả SQL hoặc thông báo DB thô cho khách. Service không commit hay rollback.

**Dữ liệu thử**. Trên MySQL thử riêng đã migrate, chạy `php artisan db:seed --env=testing --class=ProductDemoSeeder`. Mẫu 11 có 101 (`DH01-DEN-M-275`, 6.400.000 VND, tồn 1) và 102 (`DH01-DEN-L-275`, 7.200.000 VND, tồn 0). Khi có API đặt hàng, cho hai khách dùng hai khóa khác nhau đặt cùng lúc mỗi người một chiếc 101. Kỳ vọng một đơn giữ thành công, tồn 0 và một dòng giữ. Test 28 hiện kiểm hai kết nối ghi cùng một biến động của một đơn.

## 4. Lỗi và cách FE phản hồi

```json
{"message":"SKU đã hết hàng","code":"HET_HANG","errors":{"dong.0.so_luong":["Chỉ còn 0 sản phẩm"]},"request_id":"demo-001"}
```

| HTTP | FE cần làm |
| --- | --- |
| 401 / 419 | Yêu cầu đăng nhập lại hoặc khởi tạo CSRF. Tránh gửi lại thao tác tạo đơn hay hoàn với khóa mới |
| 403 / 404 | Báo thiếu quyền hoặc không tìm thấy. Tài nguyên riêng của người khác trả 404 để tránh lộ sự tồn tại |
| 409 | Với `HET_HANG`, `GIA_DA_DOI`, `BAO_GIA_HET_HAN` thì làm mới. Với `KHOA_TRUNG_NOI_DUNG_KHAC` hoặc `SAI_TRANG_THAI` thì đối chiếu ý định cũ |
| 422 | Hiển thị lỗi theo trường, giữ dữ liệu không nhạy cảm còn hợp lệ |
| 429 | Chờ theo `Retry-After` và khóa gửi tạm thời |
| 500 / 503 / mất kết nối | Hiện mã truy vết, kiểm tra trạng thái cũ trước khi thử lại. Không hiện stack trace hoặc bí mật |

### Chạy và thử API đơn hàng

Các route đặt hàng bên trên dùng phiên khách hàng Sanctum. Token kiểm thử của khách cần quyền `orders`. Các route `/admin/orders` cần tài khoản quản trị hoạt động và quyền `orders:admin` khi dùng token. Để thử cả giỏ và đơn trong Postman, dùng [cách cấp token trên môi trường thử](cart/CART_API_DOCUMENTATION.md#chạy-backend-và-postman) với quyền `['cart', 'orders']`.

Checkout mặc định giữ báo giá 15 phút và giữ tồn trong 60 phút sau khi tạo đơn. Phí giao thử là 30.000 VND, lấy từ `api/config/orders.php`. Gửi `Idempotency-Key` khi tạo đơn. Lần tạo trả `201`, lần gửi lại cùng khóa và nội dung trả `200`, còn cùng khóa khác nội dung trả `409 KHOA_TRUNG_NOI_DUNG_KHAC`. Báo giá chỉ dùng được cho một đơn.

- `POST /orders/{ma}/cancel` nhận `ly_do_huy`. Khách được hủy trước khi quản trị xác nhận. API trả `409 THANH_TOAN_CHUA_RO` khi vẫn cần đối soát.
- `POST /admin/orders/{ma}/transition` nhận `trang_thai_don_hang`. Nếu đích là `da_huy`, gửi `ly_do_huy`. Hủy đơn đang giao còn yêu cầu `da_nhan_lai_hang: true`.
- `POST /orders/{ma}/reorder` thêm vào giỏ theo giá và tồn hiện tại, trả giỏ đã cập nhật. Nếu một dòng không còn mua được, toàn bộ thao tác được hoàn tác.
- `GET /orders` và `GET /admin/orders` nhận `q`, `trang_thai_don_hang`, `trang_thai_thanh_toan`, `tu_ngay`, `den_ngay`, `page` và `per_page`. Bản quản trị hỗ trợ thêm `ma_nguoi_dung`. Ranh giới ngày theo giờ Việt Nam.

Compose khởi động dịch vụ `scheduler` sau khi API và migration sẵn sàng. Lịch chạy `don-hang:het-han` để đối soát và trả tồn, rồi xử lý yêu cầu hoàn đã lưu qua lịch thanh toán. Lịch sử trạng thái được ghi cùng giao dịch. Sự kiện `OrderStatusChanged` phát sau commit với ID lịch sử để bên gửi thư dùng làm khóa chống lặp.

Chạy kiểm thử trên DB riêng từ `CNM-be`.

```powershell
docker compose -f compose.cart-test.yaml run --build --rm api php vendor/bin/phpunit
```

PR thay đổi API phải có ví dụ thành công và lỗi, test quyền, mô tả tương thích và liên kết PR tiêu thụ ở repo kia. Trước khi merge, kiểm đối chiếu danh sách route thực với bảng trên và sửa tài liệu nếu có thay đổi.

---

[Quay về mục lục](README.md) · [Quy ước Git](09-quy-uoc-git.md)
