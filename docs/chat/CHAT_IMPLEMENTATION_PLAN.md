# Kế hoạch triển khai chat · Trần Văn Thọ Khang

Nhánh `featurebe/thokhang-phienchat` tách từ `develop` tại `c64a506`. [Yêu cầu](CHAT_REQUIREMENTS.md) · [Gọi API](CHAT_API_DOCUMENTATION.md) · [Báo cáo thử](CHAT_TEST_REPORT.md)

## Đã triển khai trên nhánh

1. **Cấu trúc MySQL.** [Migration](../../api/database/migrations/2026_12_27_000003_extend_chat_sessions_and_messages.php) mở rộng `phien_chat` và `tin_nhan_chat` trên nền [01-shop.sql](../../database/mysql/01-shop.sql). Tin cũ có thể thiếu mã yêu cầu. Ràng buộc duy nhất mới áp dụng theo phiên, UUID và vai trò người gửi. Chỉ mục hỗ trợ tìm theo chủ, thời gian cập nhật và con trỏ lịch sử.
2. **Quyền truy cập.** [Route](../../api/routes/api.php) dùng middleware web một lần để cả khách vãng lai và tài khoản dùng được session và CSRF. [Kiểm tra kênh khách](../../api/app/Http/Middleware/EnsureChatCustomer.php) chặn tài khoản bị khóa và quản trị. [Policy phiên](../../api/app/Policies/PhienChatPolicy.php) dùng ID tài khoản hoặc giá trị định danh từ phiên Laravel do máy chủ tạo. Khi đổi người, chủ mới không tự nhận lịch sử cũ.
3. **Phiên và tin nhắn.** [ChatSessionService](../../api/app/Services/Chat/ChatSessionService.php) tạo, phân trang và kiểm tra quyền xem. [ChatMessageService](../../api/app/Services/Chat/ChatMessageService.php) khóa dòng phiên trong giao dịch, kiểm quyền, tìm tin cùng mã trước khi xét trạng thái chỉ đọc, sau đó mới ghi tin và cập nhật tiêu đề. Các lần gửi lại không thay đổi thứ tự phiên.
4. **Dữ liệu RAG.** [NguonTriThuc](../../api/app/Models/NguonTriThuc.php) ánh xạ nguồn đã duyệt. [DoanTriThuc](../../api/app/Models/DoanTriThuc.php) ánh xạ đoạn, quan hệ nguồn và cột vector từ [02-rag.sql](../../database/mysql/02-rag.sql). Dữ liệu kiểm thử tạo trong giao dịch riêng.
5. **Kiểm chứng.** [ChatSessionTest](../../api/tests/Feature/ChatSessionTest.php) chạy trên MySQL. [Collection](Chat.postman_collection.json) thử qua HTTP với cookie. Lưu kết quả vào [phiếu BE](../bao-cao/tran-van-tho-khang.md).

## Bàn giao và phần tiếp theo

- **FE-TK-2** · Thay dữ liệu mẫu trong `Chat.tsx` bằng 5 API. Duy trì con trỏ theo từng phiên, bỏ phản hồi cũ khi đổi người hoặc đổi phiên, cho gửi lại cùng UUID. Chỉ hiện câu trả lời khi thực sự có tin từ bot hoặc nhân viên.
- **BE-TK-2** · Giai đoạn 2 đã bổ sung [kho tri thức và quy trình duyệt](RAG_KNOWLEDGE_BASE.md). Đã kiểm tra nhập lặp, thu hồi và trích dẫn theo phiên bản. Khi ghép luồng trả lời, gọi lại `KnowledgeReader::resolve` ngay trước khi trả tin.
- **BE-TK-3 và BE-TK-6** · [Tư vấn mua xe](SHOPPING_ADVICE.md) lọc SKU, tra đơn theo chủ, giải thích điểm, hỏi xe rẻ hơn và phân biệt mục đích suy từ nhóm với mục đích khai báo. Đã [rà nguồn và thử duyệt một phần](RAG_CURATION.md). Còn duyệt thật, xác nhận mục đích và bổ sung truy hồi ngữ nghĩa.
- **BE-TK-5** · [Đo 3.1E](CHAT_RETRIEVAL_31E.md) đã xử lý 28 câu lệch ở [3.1D](CHAT_BENCHMARK.md). Kho xem trước đạt 100/100 và 60/60 câu hồi quy. Cần duyệt nguồn và đo trên dữ liệu công khai. Giữ B04 riêng. Dùng mốc này để đối chiếu Gemini Embedding và Hybrid Search ở giai đoạn 4.
- **BE-TK-4** · Bổ sung lệnh chuyển người thật, phân công và đóng phiên, quyền quản trị, trạng thái đang xử lý và tình huống mất kết nối với nhà cung cấp. Đo B04 sau khi có luồng thật.

## Khôi phục

Nếu cần quay lại phiên bản trước, tắt đường gọi chat ở FE và dùng phiên bản API cũ. Các cột mới có giá trị mặc định hoặc cho phép NULL. Tránh hoàn tác trên DB đang chứa dữ liệu chat cần giữ vì sẽ mất các trường trạng thái, nguồn, UUID và bộ lọc. Đã kiểm tra chiều xuống và lên trên DB thử trống.
