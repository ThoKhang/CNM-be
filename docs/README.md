# Shop xe đạp trực tuyến · Nhóm 7ae · Backend

**Ngày lập 19/12/2026** · ReactJS trên `CNM` · Laravel và MySQL trên `CNM-be`

Khách tìm xe theo nhu cầu, chọn đúng màu, cỡ khung và bánh, đặt hàng, thanh toán qua Stripe rồi theo dõi giao hàng. Quản trị viên quản lý hàng, kho, giao dịch và hỗ trợ khách. Chatbot giải thích dựa trên tài liệu được duyệt và kiểm tra lại sản phẩm đang bán.

> **Đề tài đã chốt là website bán xe đạp và phụ kiện.** Nhóm hoàn thiện bản nộp ngày 07/01/2027, sẵn sàng trước mốc 08/01 trong ảnh giao bài. Bản thiết kế ghi 11/01 nên TK cần xác nhận giờ và kênh nộp chính thức. Kế hoạch theo dõi đến hết 10/01.

## Bắt đầu trong 10 phút

**Chạy backend** theo [hướng dẫn cài MySQL và Laravel bằng Docker](10-cai-dat-mysql.md). Bản mặc định mở API trên `http://localhost:8080` và MySQL trên `127.0.0.1:3308`. React chỉ gọi API.

1. **29/12/2026** · Đã đặt được đơn từ giỏ và build thành công. Xem [việc từng thành viên](11-cong-viec-tung-thanh-vien.md#ra-soat-2912), [thứ tự sửa và cách chạy lại](04-phan-cong.md#kiem-tra-lai).
2. Mở lịch và hai phiếu mang tên mình. Chốt với người phối hợp trường dữ liệu, lỗi và ngày bàn giao. Tạo nhánh theo mẫu trong phiếu.
3. Khi hoàn thành một đầu việc, cập nhật phiếu ở **đúng repo**, gắn PR và bằng chứng kiểm thử. Người duyệt đối chiếu bảng kiểm chung trước khi đánh dấu đạt.

## Tài liệu chung

1. [Mô tả dự án](01-mo-ta-du-an.md) — Dự án bán xe gì, ai sử dụng, cách đặt hàng và cách nghiệm thu.
2. [Đánh giá hiện trạng](02-danh-gia-hien-trang.md) — Hiện trạng hai repo, mâu thuẫn tài liệu và cách triển khai MySQL.
3. [Kế hoạch 19/12/2026 – 10/01/2027](03-ke-hoach-23-ngay.md) — Lịch từng ngày, ước lượng, điểm kiểm tra và phương án khi chậm.
4. [Phân công bảy thành viên](04-phan-cong.md) — Phụ trách từng phần, phối hợp, quy tắc Git và báo cáo.
5. [Hướng dẫn công nghệ](05-cong-nghe.md) — Công nghệ, tài liệu chính thức, cách dựng môi trường và bài tập thử.
6. [Chatbot RAG](06-chatbot-rag.md) — Cách xây chatbot RAG có nguồn, có kiểm thử và phân quyền.
7. [Bảng kiểm nghiệm thu](07-bang-kiem-yeu-cau.md) — 259 yêu cầu gốc, người nhận, hạn, tiêu chí đạt và ô minh chứng.
8. [Hợp đồng API đề xuất](08-hop-dong-api.md) — Giao tiếp React – Laravel, dữ liệu mẫu và cách xử lý lỗi.
9. [Quy ước Git và mẫu lệnh](09-quy-uoc-git.md) — Đặt tên nhánh theo người và chức năng, dùng tên nhánh làm tiền tố commit.
10. [Cài đặt MySQL và Docker](10-cai-dat-mysql.md) — Tự động nạp SQL, dùng Workbench, chạy Laravel và đưa lên máy chủ.
11. [Công việc chi tiết của từng thành viên](11-cong-viec-tung-thanh-vien.md) — Chọn tên để xem từng việc FE và BE, hạn giao, người phối hợp và cách tự kiểm.
12. [Thanh toán Stripe và đối soát](12-thanh-toan-stripe.md) — API thanh toán, webhook, hoàn tiền, trạng thái, hợp đồng nội bộ với CH, NC, NH và cách chạy thử.
13. [Dữ liệu mẫu, sao lưu và khôi phục](13-du-lieu-mau.md) — 24 xe, 12 phụ kiện, nguồn tra ảnh theo mẫu, SKU và bảng mô hình 3D.
14. [API giỏ hàng UC07](cart/CART_API_DOCUMENTATION.md) — Hợp đồng cho frontend, Postman và cách chạy trên MySQL test.
15. [API phiên chat và tin nhắn](chat/CHAT_API_DOCUMENTATION.md) — Hướng dẫn dùng cookie, 5 API khách, [Postman](chat/Chat.postman_collection.json) và [kết quả thử](chat/CHAT_TEST_REPORT.md).
16. [Kho tri thức RAG](chat/RAG_KNOWLEDGE_BASE.md) — Nhập, duyệt, thu hồi, thử tìm kiếm cục bộ và [kiểm thử giai đoạn 2](chat/RAG_KNOWLEDGE_TEST_REPORT.md).

## Phiếu giao việc và báo cáo

**[Xem tiến độ và việc cần làm của 7 thành viên](11-cong-viec-tung-thanh-vien.md)**. Bản cập nhật ngày 25/12/2026 ghi kết quả theo từng repo. Chọn phiếu của mình dưới đây, đọc mục kiểm tra chung trước, sau đó đối chiếu sáu việc và bốn tình huống tự kiểm.

| Thành viên | Phần việc | ReactJS | Laravel và MySQL |
| --- | --- | --- | --- |
| Phạm Minh Huy (MH) | Xác thực đa kênh, quản lý phiên, phân quyền và phục hồi tác vụ mail | [FE-MH](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/pham-minh-huy.md) | [BE-MH](bao-cao/pham-minh-huy.md) |
| Nguyễn Huỳnh (NH) | Tìm kiếm theo SKU, đồng bộ bộ lọc, tối ưu truy vấn và dashboard | [FE-NH](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/nguyen-huynh.md) | [BE-NH](bao-cao/nguyen-huynh.md) |
| Trương Đức Huy (DH) | Sản phẩm, biến thể, ảnh, nhập hàng và sổ kho | [FE-DH](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/truong-duc-huy.md) | [BE-DH](bao-cao/truong-duc-huy.md) |
| Trần Công Huy (CH) | Giỏ, đặt đơn, khóa tồn đồng thời và phục hồi khi mất kết nối | [FE-CH](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/tran-cong-huy.md) | [BE-CH](bao-cao/tran-cong-huy.md) |
| Trương Ngọc Châu (NC) | Hồ sơ, địa chỉ, đánh giá, nội dung thư, nhật ký và PDF | [FE-NC](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/truong-ngoc-chau.md) | [BE-NC](bao-cao/truong-ngoc-chau.md) |
| Lê Duy Quốc (DQ) | Thanh toán, xử lý sự kiện sai thứ tự, đối soát và hoàn tiền | [FE-DQ](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/le-duy-quoc.md) | [BE-DQ](bao-cao/le-duy-quoc.md) |
| Trần Văn Thọ Khang (TK) | RAG nhiều lượt, đánh giá độ chính xác, tốc độ và tích hợp bản nộp | [FE-TK](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/tran-van-tho-khang.md) | [BE-TK](bao-cao/tran-van-tho-khang.md) |

Bản chung được quản lý một nơi tại `CNM-be/docs`. Liên kết đến phiếu ở repo còn lại dùng nhánh `develop` trên GitHub. Thay đổi cục bộ chỉ hiện ở đó sau khi đẩy lên nhánh tương ứng. Khi làm việc ngoại tuyến với cả hai repo, mở `DoAnCMN/BAT-DAU.md` hoặc đi đến `CNM/docs` ở repo bên cạnh.

Các ô trống còn chờ thực hiện hoặc xác minh. Kết quả kiểm tra chung không thay cho xác nhận của người duyệt. Không đưa khóa bí mật, mật khẩu, thông tin thanh toán hoặc dữ liệu khách thật vào báo cáo.
