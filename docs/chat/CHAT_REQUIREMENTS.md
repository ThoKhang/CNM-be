# Phạm vi phiên chat khách hàng

Người thực hiện theo phân công là Trần Văn Thọ Khang. Đề xuất Nguyễn Huỳnh duyệt. Xem [phiếu BE](../bao-cao/tran-van-tho-khang.md), [hợp đồng API](CHAT_API_DOCUMENTATION.md) và [bảng kiểm](../07-bang-kiem-yeu-cau.md).

## Phạm vi đợt này

| Mã | Kết quả cần có | Tiêu chí kiểm tra |
| --- | --- | --- |
| BE-TK-2 · K12-10 | Khách và tài khoản thường tạo được phiên | Chủ lấy từ phía máy chủ. Hai trình duyệt tách biệt không truy cập được phiên của nhau |
| BE-TK-2 · K12-09 | Mở lại phiên, đọc lịch sử đúng thứ tự | Phân trang ổn định khi trùng thời gian. Tải sau ID cuối không lặp tin. Phiên của khách không đi theo tài khoản khi đăng nhập |
| BE-TK-4 · một phần K12-01 | Nhận và lưu tin người dùng | Cùng mã và nội dung chỉ có một bản ghi. Đổi nội dung với mã cũ bị từ chối. Tin đã lưu đọc được kể cả khi phiên đóng |
| BE-TK-2 · nền dữ liệu RAG | Ánh xạ nguồn và đoạn nội dung | Chỉ chọn được nguồn công khai, đã duyệt, còn hiệu lực và đang dùng. Vector không xuất trong kết quả JSON của đoạn |

## Giới hạn nghiệm thu

- Đã có 5 API phía khách. Tài khoản quản trị sẽ dùng kênh riêng khi triển khai A13. Khách chưa đăng nhập cần giữ cookie để mở lại phiên.
- [Giai đoạn 2](RAG_KNOWLEDGE_BASE.md) đã có nhập, duyệt, thay phiên bản, thu hồi và tìm kiếm cục bộ. Chưa cần khóa AI. Còn truy hồi ngữ nghĩa, sinh câu, tư vấn SKU, tra đơn và tiếp quản. Cần nối FE trước khi nghiệm thu toàn luồng K12.
- [Kế hoạch triển khai](CHAT_IMPLEMENTATION_PLAN.md) trình bày ranh giới các phần. [Báo cáo thử](CHAT_TEST_REPORT.md) ghi kết quả quan sát được.
