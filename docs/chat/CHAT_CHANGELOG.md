# Lịch sử thay đổi API chat

## 27/12/2026 · featurebe/thokhang-khotrithuc

- Thêm [nhập nguồn, duyệt, thu hồi và đọc trích dẫn](RAG_KNOWLEDGE_BASE.md). Tái sử dụng hai bảng RAG có sẵn.
- Tìm kiếm và đánh giá bằng Artisan trong môi trường chưa có dịch vụ AI. [Báo cáo kiểm thử](RAG_KNOWLEDGE_TEST_REPORT.md) ghi kết quả và giới hạn. Giữ nguyên hợp đồng năm API phiên và tin nhắn.

## 27/12/2026 · featurebe/thokhang-phienchat

- Thêm 5 API tạo, liệt kê, xem phiên, lưu và đọc tin nhắn cho tài khoản khách và khách vãng lai.
- Mở rộng hai bảng hiện có bằng migration, dùng giao dịch và khóa duy nhất chống gửi lặp. Giữ lịch sử đọc được sau khi đóng phiên.
- Thêm model nguồn, đoạn tri thức và truy vấn nguồn đã duyệt. Chưa bật sinh câu trả lời.
- Thêm kiểm tra quyền, CSRF, giới hạn lượt gửi, trạng thái chỉ đọc và định dạng lỗi chung. Sắp lại import ở tệp route chung.
- Đồng bộ hai thời điểm trong `UserFactory` để tránh lỗi tạo dữ liệu thử khi đổi giây.
- Tài liệu đi kèm gồm [hợp đồng và Postman](CHAT_API_DOCUMENTATION.md), [kết quả kiểm thử](CHAT_TEST_REPORT.md), [kế hoạch tiếp theo](CHAT_IMPLEMENTATION_PLAN.md) và [phiếu cá nhân](../bao-cao/tran-van-tho-khang.md).
