# Phạm vi phiên chat khách hàng

Người thực hiện theo phân công là Trần Văn Thọ Khang. Đề xuất Nguyễn Huỳnh duyệt. Xem [phiếu BE](../bao-cao/tran-van-tho-khang.md), [hợp đồng API](CHAT_API_DOCUMENTATION.md) và [bảng kiểm](../07-bang-kiem-yeu-cau.md).

## Phạm vi đợt này

| Mã | Kết quả cần có | Tiêu chí kiểm tra |
| --- | --- | --- |
| BE-TK-2 · K12-10 | Khách và tài khoản thường tạo được phiên | Chủ lấy từ phía máy chủ. Hai trình duyệt tách biệt không truy cập được phiên của nhau |
| BE-TK-2 · K12-09 | Mở lại phiên, đọc lịch sử đúng thứ tự | Phân trang ổn định khi trùng thời gian. Tải sau ID cuối không lặp tin. Phiên của khách không đi theo tài khoản khi đăng nhập |
| BE-TK-4 · một phần K12-01 | Nhận và lưu tin người dùng | Cùng mã và nội dung chỉ có một bản ghi. Đổi nội dung với mã cũ bị từ chối. Tin đã lưu đọc được kể cả khi phiên đóng |
| BE-TK-2 · nền dữ liệu RAG | Ánh xạ nguồn và đoạn nội dung | Chỉ chọn được nguồn công khai, đã duyệt, còn hiệu lực và đang dùng. Vector không xuất trong kết quả JSON của đoạn |
| BE-TK-3, 6 · K12-02 đến 06 | [Lọc, so sánh, kiểm cỡ và đọc lại giá](SHOPPING_ADVICE.md) | Cùng một SKU thỏa mọi tiêu chí. Thiếu bảng cỡ đã duyệt phải dừng tư vấn theo chiều cao |
| BE-TK-3 · K12-08 | Tra trạng thái đơn cá nhân | Dùng tài khoản của chủ phiên. Mã của người khác và mã không tồn tại cho cùng thông báo |
| BE-TK-3, 6 · 3.1A, 3.1B | Nhận dạng cách nói tiếng Việt, chấm và giải thích lựa chọn, tìm xe rẻ hơn | Không chấm bù điều kiện sai. Giữ thứ tự thẻ, hỏi khi nhiều mốc giá. Kiểm giá lại trong đúng phiên. [Bài thử](../../api/tests/Feature/ShoppingRankingTest.php) |
| BE-TK-2, 3, 5, 6 · 3.1C | Rà soát từng nguồn, phân biệt căn cứ theo SKU, thử với một phần kho đã duyệt | Dấu lệch phải rà lại. Không dùng bản nháp để trả lời khách. Câu thiếu bài phù hợp phải trả rỗng trong [kịch bản kiểm thử](../../api/tests/Feature/KnowledgeCurationTest.php). Xem [phạm vi kiểm duyệt](RAG_CURATION.md). |
| BE-TK-3, 5, 6 · 6F | [Kiểm định nhiều lượt và quyền riêng tư](KIEM_DINH_HOI_THOAI_6F.md) | Đổi người lái phải bỏ số đo cũ. Không hiện trích dẫn đã thu hồi. Lỗi ghi không lưu nửa lượt hoặc đưa nội dung SQL vào nhật ký Laravel. Đo p95 tra cứu ≤ 1 giây và tư vấn ≤ 5 giây. |

## Giới hạn nghiệm thu

- Đã có 6 API phía khách, gồm cả xóa bộ nhớ. Tài khoản quản trị sẽ dùng kênh riêng khi triển khai A13. Khách chưa đăng nhập cần giữ cookie để mở lại phiên.
- [Giai đoạn 2](RAG_KNOWLEDGE_BASE.md) có truy hồi cục bộ. [Giai đoạn 3](SHOPPING_ADVICE.md) tra cứu trực tiếp qua MySQL và giữ bộ lọc theo phiên. Đã có tìm kiếm ngữ nghĩa, truy hồi kết hợp, [sinh câu có nguồn](SINH_CAU_TRA_LOI_5.md) và [truy hồi theo ngữ cảnh trong phiên](TRUY_HOI_THEO_NGU_CANH_6E.md). Còn đánh giá độc lập, tiếp quản và ghép FE trước khi nghiệm thu toàn luồng K12.
- [Kế hoạch triển khai](CHAT_IMPLEMENTATION_PLAN.md) trình bày ranh giới các phần. [Báo cáo thử](CHAT_TEST_REPORT.md) ghi kết quả quan sát được.
