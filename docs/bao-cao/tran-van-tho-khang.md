# BE-TK · Trần Văn Thọ Khang

**MySQL, truy hồi RAG, tin nhắn và đánh giá chất lượng**

Backend · Laravel và MySQL · CNM-be · Nhóm 7ae · Giao việc dự kiến ngày 19/12/2026

[Mục lục repo](../README.md) · [Phiếu FE của Trần Văn Thọ Khang](https://github.com/ThoKhang/CNM/blob/main/docs/bao-cao/tran-van-tho-khang.md) · [Phân công](../04-phan-cong.md) · [Bảng kiểm](../07-bang-kiem-yeu-cau.md) · [API](../08-hop-dong-api.md) · [RAG](../06-chatbot-rag.md)

| Trường theo dõi | Ghi nhận |
| --- | --- |
| Trạng thái | Đang làm BE-TK-1. Đã kiểm thử Docker development và dịch vụ tạo embedding bằng HTTP mô phỏng |
| Người duyệt đề xuất | Nguyễn Huỳnh (NH) |
| Tên dùng trên nhánh | `thokhang` |
| Nhánh BE mẫu | `featurebe/thokhang-chatbot` |
| Commit và tiêu đề PR mẫu | `featurebe/thokhang-chatbot: Kiểm tra lại giá và tồn trước khi gợi ý xe` |
| Giờ dự kiến | 30 giờ BE ở mức cơ sở, tổng hai repo 47–62 giờ |
| Giờ có thể làm ở BE và điều đang chờ | Chưa cập nhật |
| Mốc cuối | Tự kiểm và cập nhật phiếu trước 05/01/2027, duyệt 06/01, chốt bản nộp 07/01 |

## Kết quả chịu trách nhiệm tại CNM-be

Định tuyến cục bộ, bộ nhớ tiêu chí, RAG kết hợp, ngưỡng từ chối, giới hạn thời gian, đo chất lượng và đóng gói bản nộp.

**Điều kiện nghiệm thu chung** — B04 có bộ đo độc lập, Hit@4, độ đúng, p95, tỷ lệ dự phòng. Đơn riêng không phát sinh cuộc gọi AI.

### Nhánh và commit của Trần Văn Thọ Khang trên CNM-be

Dùng `featurebe/thokhang-<chucnang>`. Giữ phần `featurebe/thokhang-` khi đổi việc. Viết liền tên chức năng bằng chữ thường không dấu, ví dụ `truyhoi`, `tuvan`, `hotro`.

Mỗi commit bắt đầu bằng đúng tên nhánh, theo sau là `: ` và nội dung đã làm. Ghi mã yêu cầu ở phần báo cáo và mô tả PR. [Xem quy ước Git](../09-quy-uoc-git.md).

Xem trước mẫu tại gốc repo bằng lệnh sau.

```powershell
node tools/nhom-git.mjs mau thokhang chatbot "Kiểm tra lại giá và tồn trước khi gợi ý xe"
```

## Đầu vào và người cần phối hợp

MH cấp chính sách phiên. NH và DH giao phạm vi hiển thị, thông số, cỡ. NC duyệt FAQ. CH giao hàm tra đơn theo chủ. Điều phối xác nhận giờ nộp và tài khoản thử.

## Việc phải giao tại BE

Hạn tháng 12 thuộc năm 2026, tháng 01 thuộc năm 2027. Đánh dấu sau khi có minh chứng trong phần báo cáo bên dưới.

- [ ] **BE-TK-1 · 19–22/12** — Ghi trạng thái B01 và kế hoạch giờ. Dựng MySQL riêng theo [hướng dẫn](../10-cai-dat-mysql.md), cùng MH kiểm tra 23 bảng nền và các migration, kiểm FULLTEXT và truy vấn cosine trên JSON. Thử một lượt tạo vector và sinh bằng dữ liệu giả, kiểm hạn mức và cờ tắt.
- [ ] **BE-TK-2 · 23–26/12** — Viết migration mở rộng phien_chat và tin_nhan_chat. Ánh xạ nguon_tri_thuc, doan_tri_thuc từ 02-rag.sql. Policy chủ hoặc khách, quy trình duyệt, nạp và thay bản không lặp. Gắn nguồn đến đúng mẫu.
- [ ] **BE-TK-3 · 27–30/12** — Tách tra đơn cục bộ trước gọi AI, chuẩn hóa giá và chiều cao, lọc SQL cùng SKU, tìm từ khóa và cosine, hợp nhất hạng, sinh có cấu trúc. Kiểm nhãn và kiểm lại SKU trước trả.
- [ ] **BE-TK-4 · 31/12–02/01** — Khóa lượt trùng, giới hạn tốc độ, xử lý khi nhà cung cấp lỗi. Quản trị phiên và tiếp quản có phân quyền. Hoàn K12 và A13.
- [ ] **BE-TK-5 · 25/12–07/01** — Chốt 20 câu phát triển ngày 25/12. DH/NC giữ riêng 20 câu kiểm định đến khi khóa cấu hình. Đo và gửi kết quả B04 ngày 04/01. Kiểm cặp commit, PDF, cách dựng, nguồn gốc và trạng thái nộp B05–06 cùng NC.

- [ ] **BE-TK-6 · 25/12–04/01** — Tách tra cứu cục bộ và RAG, giữ bộ lọc nhiều lượt, dùng locBienThe của NH, kết hợp tìm kiếm, xác minh nguồn và SKU, đặt giới hạn từng bước. Khóa dữ liệu đo trước điều chỉnh, ghi phiên bản, chi phí và tỷ lệ rút gọn. Làm theo tài liệu 06.

## Trách nhiệm đối chiếu với Word

Các mã dưới đây là trách nhiệm tổng thể của Trần Văn Thọ Khang qua cả hai repo. Ghi quy tắc dữ liệu và quyền. Với chức năng thuần hiển thị, dẫn PR giao diện và ghi lý do không cần API mới.

| Nhóm | Dòng nhận chính | Hạn kiểm chung |
| --- | --- | --- |
| K12 · Chatbot tư vấn | Toàn bộ 11 dòng | 02/01 |
| A13 · Quản lý chatbot | Toàn bộ 5 dòng | 02/01 |

## Tình huống phải tự kiểm

- [ ] **BE-TK-T1** — Thu hồi nguồn hoặc đổi giá lúc trả lời, không trích bản cũ hay đề xuất xe vượt trần.
- [ ] **BE-TK-T2** — Khách A không xem được đơn B, kiểm số cuộc gọi đến model bằng 0 cho luồng đơn riêng.
- [ ] **BE-TK-T3** — Nguồn có chỉ thị lạ bị chặn, thiếu nguồn được nêu rõ và lỗi API không làm mất lịch sử.

- [ ] **BE-TK-T4** — Chạy B04 trên tập độc lập, không đưa đơn riêng ra dịch vụ AI, thử nguồn thu hồi, hết hàng và quá thời gian. Đính kèm số mẫu và số lỗi từng chỉ tiêu.

**Bằng chứng cần có** — Biên bản thử MySQL, FULLTEXT, cosine và chế độ chỉ từ khóa và phiên bản dữ liệu, test policy, bảng so sánh Hit@4, căn cứ, p95 và chi phí, log đã làm sạch, cặp SHA nộp và tình trạng bàn giao.

**Phần đưa vào báo cáo chung** — Mô tả kho nguồn, chọn đoạn, cơ chế ngăn lộ đơn, kết quả đánh giá và giới hạn. Tổng hợp cặp commit, cách dựng lại và biên bản bàn giao với NC. Gửi bản đầu cho NC trước 31/12, bổ sung kết quả thực trước 05/01. Phần viết chung giữa hai phiếu chỉ cần gửi một lần.

## Báo cáo cá nhân bắt buộc sau mỗi lần hoàn thành

Cập nhật ngay trong PR của repo này. Ghi mã việc ở trên và mã dòng Word tương ứng. Mỗi lần giao thêm một dòng mới, giữ lại lịch sử cũ. Nếu bị chặn, ghi việc đang chờ, người hỗ trợ và thời điểm kiểm tra lại. Không đưa khóa dịch vụ, dữ liệu riêng hay thông tin thẻ vào minh chứng.

| Ngày và giờ | Mã việc và yêu cầu | Đã làm gì, tệp thay đổi | PR hoặc SHA BE | Phiên bản FE đã ghép | Kết quả, bằng chứng | Còn vướng và hạn |
| --- | --- | --- | --- | --- | --- | --- |
| 19/12/2026 14:50 | BE-TK-1 · Nền tảng cho K12-02 đến K12-07 | Thêm [Docker development](../../compose.dev.yaml), [cấu hình RAG](../../api/config/rag.php), [EmbeddingService](../../api/app/Services/Rag/EmbeddingService.php) và lệnh `rag:embed`. Tách cấu hình PHPUnit | Chưa commit, nhánh `featurebe/thokhang-chatbot` | Chưa ghép FE, thử qua CLI | 23 test đạt, 72 lần kiểm tra. Pint đạt 34 tệp. API và MySQL báo healthy | Trước 22/12 cần thử dịch vụ thật với dữ liệu giả, kiểm hạn mức, truy hồi và sinh câu. Chưa nghiệm thu K12 |

### Nhật ký kiểm thử trên BE

Ghi rõ API, vai trò, DB và trạng thái ban đầu. Chạy lại với dữ liệu thật trong môi trường thử nghiệm sau khi ghép hai repo. Ghi “mô phỏng” nếu còn dùng mock.

| Mã test và ngày | Điều kiện và thao tác hoặc lệnh | Mong đợi | Thực tế | Đạt, lỗi hoặc chưa chạy | Link bằng chứng |
| --- | --- | --- | --- | --- | --- |
| BE-TK-1 · 19/12 | `docker compose exec api php artisan test --filter=EmbeddingServiceTest`. HTTP mô phỏng, không ghi DB | Nhận đúng vector 1.536 chiều. Chặn dữ liệu lỗi, thiếu khóa, sai model, hết thời gian. Xử lý HTTP 429 và lỗi mạng | 19 test đạt, 53 lần kiểm tra. Chưa đo dịch vụ thật | Đạt phần mô phỏng | [Mã kiểm thử](../../api/tests/Feature/EmbeddingServiceTest.php) và [cách chạy](../06-chatbot-rag.md#thu-embedding) |
| BE-TK-1 · 19/12 | Chạy Docker development, thêm tệp trên máy sau khi container đã chạy, kiểm tra `php artisan list` và `GET /api/v1/health` | Laravel nhận lệnh mới mà không cần build lại. Kết nối được MySQL | Thấy `rag:embed`, health trả `{"status":"ok"}`. Ba migration hạ tầng đã chạy | Đạt | [Cách dựng và kiểm tra](../../README.md) |
| BE-TK-T1 | — | — | — | Chưa chạy | — |
| BE-TK-T2 | — | — | — | Chưa chạy | — |
| BE-TK-T3 | — | — | — | Chưa chạy | — |
| BE-TK-T4 | — | — | — | Chưa chạy | — |

### Chốt bàn giao

- [ ] Đã đính kèm kết quả test MySQL, quyền truy cập, ví dụ request/response và migration hoặc cấu hình cần thêm.
- [ ] Đã nêu cách chạy lại, lỗi còn tồn tại và phần ngoài phạm vi.
- [ ] Đã liên kết PR của cả hai repo và cập nhật dòng phụ trách trong bảng kiểm chung sau khi được duyệt.
- [ ] Đã gửi phần PDF, chuẩn bị demo và xác nhận không còn dữ liệu nhạy cảm trong bằng chứng.

| Người xác nhận | Ngày | Phiên bản đã kiểm | Nhận xét, yêu cầu sửa hoặc kết luận |
| --- | --- | --- | --- |
| Trần Văn Thọ Khang | — | — | Chưa tự xác nhận |
| Nguyễn Huỳnh | — | — | Chưa duyệt |
