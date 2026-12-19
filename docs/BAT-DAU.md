# Shop xe đạp trực tuyến · Nhóm 7ae

**Ngày lập 19/12/2026** · ReactJS trên `CNM` · Laravel và MySQL trên `CNM-be`

Khách tìm xe theo nhu cầu, chọn đúng màu, cỡ khung và bánh, đặt hàng, thanh toán qua Stripe rồi theo dõi giao hàng. Quản trị viên quản lý hàng, kho, giao dịch và hỗ trợ khách. Chatbot giải thích dựa trên tài liệu được duyệt và kiểm tra lại sản phẩm đang bán.

> **Đề tài đã chốt là website bán xe đạp và phụ kiện.** Nhóm hoàn thiện bản nộp ngày 07/01/2027, sẵn sàng trước mốc 08/01 trong ảnh giao bài. Bản thiết kế ghi 11/01 nên TK cần xác nhận giờ và kênh nộp chính thức. Kế hoạch theo dõi đến hết 10/01.

## Bắt đầu trong 10 phút

**Dựng MySQL** theo [hướng dẫn ở mục 2](CNM-be/docs/05-cong-nghe.md). Dùng hai tệp trong `CNM-be/database/mysql` cho DB trống. Tệp SQL gốc trong `CNM` có lệnh xóa bảng. React chỉ kết nối tới API Laravel.

1. Đọc mô tả và đánh giá. Hai repo ban đầu chưa có ứng dụng chạy được.
2. Mở lịch và hai phiếu mang tên mình. Chốt với người phối hợp trường dữ liệu, lỗi và ngày bàn giao. Tạo nhánh theo mẫu trong phiếu.
3. Khi hoàn thành một đầu việc, cập nhật phiếu ở **đúng repo**, gắn PR và bằng chứng kiểm thử. Người duyệt đối chiếu bảng kiểm chung trước khi đánh dấu đạt.

## Tài liệu chung

1. [Mô tả dự án](CNM-be/docs/01-mo-ta-du-an.md) — Dự án bán xe gì, ai sử dụng, cách đặt hàng và cách nghiệm thu.
2. [Đánh giá hiện trạng](CNM-be/docs/02-danh-gia-hien-trang.md) — Hiện trạng hai repo, mâu thuẫn tài liệu và cách triển khai MySQL.
3. [Kế hoạch 19/12/2026 – 10/01/2027](CNM-be/docs/03-ke-hoach-23-ngay.md) — Lịch từng ngày, ước lượng, điểm kiểm tra và phương án khi chậm.
4. [Phân công bảy thành viên](CNM-be/docs/04-phan-cong.md) — Phụ trách từng phần, phối hợp, quy tắc Git và báo cáo.
5. [Hướng dẫn công nghệ](CNM-be/docs/05-cong-nghe.md) — Công nghệ, tài liệu chính thức, cách dựng môi trường và bài tập thử.
6. [Chatbot RAG](CNM-be/docs/06-chatbot-rag.md) — Cách xây chatbot RAG có nguồn, có kiểm thử và phân quyền.
7. [Bảng kiểm nghiệm thu](CNM-be/docs/07-bang-kiem-yeu-cau.md) — 259 yêu cầu gốc, người nhận, hạn, tiêu chí đạt và ô minh chứng.
8. [Hợp đồng API đề xuất](CNM-be/docs/08-hop-dong-api.md) — Giao tiếp React – Laravel, dữ liệu mẫu và cách xử lý lỗi.
9. [Quy ước Git và mẫu lệnh](CNM-be/docs/09-quy-uoc-git.md) — Đặt tên nhánh theo người và chức năng, dùng tên nhánh làm tiền tố commit.

## Phiếu giao việc và báo cáo

| Thành viên | Phần việc | ReactJS | Laravel và MySQL |
| --- | --- | --- | --- |
| Phạm Minh Huy (MH) | Xác thực đa kênh, quản lý phiên, phân quyền và phục hồi tác vụ mail | [FE-MH](CNM/docs/bao-cao/pham-minh-huy.md) | [BE-MH](CNM-be/docs/bao-cao/pham-minh-huy.md) |
| Nguyễn Huỳnh (NH) | Tìm kiếm theo SKU, đồng bộ bộ lọc, tối ưu truy vấn và dashboard | [FE-NH](CNM/docs/bao-cao/nguyen-huynh.md) | [BE-NH](CNM-be/docs/bao-cao/nguyen-huynh.md) |
| Trương Đức Huy (DH) | Sản phẩm, biến thể, ảnh, nhập hàng và sổ kho | [FE-DH](CNM/docs/bao-cao/truong-duc-huy.md) | [BE-DH](CNM-be/docs/bao-cao/truong-duc-huy.md) |
| Trần Công Huy (CH) | Giỏ, đặt đơn, khóa tồn đồng thời và phục hồi khi mất kết nối | [FE-CH](CNM/docs/bao-cao/tran-cong-huy.md) | [BE-CH](CNM-be/docs/bao-cao/tran-cong-huy.md) |
| Trương Ngọc Châu (NC) | Hồ sơ, địa chỉ, đánh giá, nội dung thư, nhật ký và PDF | [FE-NC](CNM/docs/bao-cao/truong-ngoc-chau.md) | [BE-NC](CNM-be/docs/bao-cao/truong-ngoc-chau.md) |
| Lê Duy Quốc (DQ) | Thanh toán, xử lý sự kiện sai thứ tự, đối soát và hoàn tiền | [FE-DQ](CNM/docs/bao-cao/le-duy-quoc.md) | [BE-DQ](CNM-be/docs/bao-cao/le-duy-quoc.md) |
| Trần Văn Thọ Khang (TK) | RAG nhiều lượt, đánh giá độ chính xác, tốc độ và tích hợp bản nộp | [FE-TK](CNM/docs/bao-cao/tran-van-tho-khang.md) | [BE-TK](CNM-be/docs/bao-cao/tran-van-tho-khang.md) |

Đây là mục lục cục bộ ở ngoài hai repo. Các liên kết ở trên mở file cùng thư mục làm việc. [Mục lục FE](CNM/docs/README.md) và [mục lục BE](CNM-be/docs/README.md) dành cho GitHub.

Đây là tài liệu lập kế hoạch. Các ô trống chờ nhóm thực hiện và xác minh. Không đưa khóa bí mật, mật khẩu, thông tin thanh toán hoặc dữ liệu khách thật vào báo cáo.
