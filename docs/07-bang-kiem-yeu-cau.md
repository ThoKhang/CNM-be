# Bảng kiểm nghiệm thu · Shop xe đạp

[Thư mục tài liệu](README.md) · Nhóm 7ae · Bản kế hoạch ngày 19/12/2026

Đọc cùng [phân công](04-phan-cong.md). Giữ nguyên 259 dòng chức năng của `ChucNangBackEnd.docx`, đánh số theo đúng thứ tự trong từng mục. K = khách (107), A = quản trị (116), H = xử lý hệ thống (36). Hạn của nhóm là hạn cuối kiểm tra tích hợp, có thể giao thành phần sớm hơn. Mốc tháng 12 thuộc năm 2026, tháng 01 thuộc năm 2027.

[MH · Phạm Minh Huy](bao-cao/pham-minh-huy.md) · [NH · Nguyễn Huỳnh](bao-cao/nguyen-huynh.md) · [DH · Trương Đức Huy](bao-cao/truong-duc-huy.md) · [CH · Trần Công Huy](bao-cao/tran-cong-huy.md) · [NC · Trương Ngọc Châu](bao-cao/truong-ngoc-chau.md) · [DQ · Lê Duy Quốc](bao-cao/le-duy-quoc.md) · [TK · Trần Văn Thọ Khang](bao-cao/tran-van-tho-khang.md)

**Cách đánh dấu**. Mỗi dòng có một đầu mối chịu trách nhiệm cho kết quả cuối. Đầu mối của mục tổ chức chạy tình huống xuyên suốt. Ghi mã này vào báo cáo FE và BE tương ứng, dán liên kết đến PR hoặc kết quả test vào ô cuối rồi đổi `☐` thành `☑` sau khi người duyệt xác nhận. Nếu chỉ có tác vụ nền, ghi minh chứng BE và trạng thái quan sát được trên FE. Không dùng ảnh mock làm bằng chứng tích hợp.

Ngoài Word, kiểm tra riêng [yêu cầu từ ảnh, lựa chọn MySQL và RAG](#bo-sung). Tình huống “Đạt khi” của mỗi mục dùng để kiểm tra cả luồng sau khi đã thử từng dòng.

## K01 · Xác thực tài khoản (Authentication)

MH chủ trì · Kiểm tra trước khi kết thúc ngày 26/12

**Đạt khi** nhóm chạy thành công tình huống sau. Đăng ký, xác thực, đăng nhập bằng tên hoặc email và thử Google lẫn Facebook. Link hết hạn hoặc đã dùng phải bị từ chối. Sau đăng xuất gọi hồ sơ phải nhận 401.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| K01-01 | Đăng ký tài khoản. | MH | ☐ | — |
| K01-02 | Đăng nhập. | MH | ☐ | — |
| K01-03 | Đăng xuất. | MH | ☐ | — |
| K01-04 | Đăng nhập bằng Google. | MH | ☐ | — |
| K01-05 | Đăng nhập bằng Facebook. | MH | ☐ | — |
| K01-06 | Xác thực email. | MH | ☐ | — |
| K01-07 | Gửi lại email xác thực. | MH | ☐ | — |
| K01-08 | Quên mật khẩu. | MH | ☐ | — |
| K01-09 | Đặt lại mật khẩu. | MH | ☐ | — |
| K01-10 | Đổi mật khẩu. | MH | ☐ | — |

## K02 · Quản lý tài khoản cá nhân

NC chủ trì · Kiểm tra trước khi kết thúc ngày 26/12

**Đạt khi** nhóm chạy thành công tình huống sau. Đổi tên, ảnh rồi tải lại. Liên kết và gỡ nhà cung cấp khi đã chứng minh quyền sở hữu, chặn gỡ phương thức đăng nhập cuối cùng.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| K02-01 | Xem thông tin cá nhân. | NC | ☐ | — |
| K02-02 | Cập nhật thông tin cá nhân. | NC | ☐ | — |
| K02-03 | Thay đổi ảnh đại diện. | NC | ☐ | — |
| K02-04 | Liên kết tài khoản Google, Facebook. | MH | ☐ | — |
| K02-05 | Hủy liên kết tài khoản mạng xã hội. | MH | ☐ | — |

## K03 · Quản lý địa chỉ giao hàng

NC chủ trì · Kiểm tra trước khi kết thúc ngày 23/12

**Đạt khi** nhóm chạy thành công tình huống sau. Tạo hai địa chỉ, đổi mặc định đồng thời, cuối cùng chỉ một dòng mặc định. Khách B không sửa được địa chỉ khách A.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| K03-01 | Xem danh sách địa chỉ. | NC | ☐ | — |
| K03-02 | Thêm địa chỉ. | NC | ☐ | — |
| K03-03 | Chỉnh sửa địa chỉ. | NC | ☐ | — |
| K03-04 | Xóa địa chỉ. | NC | ☐ | — |
| K03-05 | Thiết lập địa chỉ mặc định. | NC | ☐ | — |

## K04 · Trang chủ

NH chủ trì · Kiểm tra trước khi kết thúc ngày 28/12

**Đạt khi** nhóm chạy thành công tình huống sau. Kiểm tra từng khối với dữ liệu mẫu, đơn đã giao và đơn hủy. Ẩn sản phẩm rồi tải lại toàn bộ trang chủ.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| K04-01 | Hiển thị banner. | NH | ☐ | — |
| K04-02 | Hiển thị danh mục sản phẩm. | NH | ☐ | — |
| K04-03 | Hiển thị thương hiệu. | NH | ☐ | — |
| K04-04 | Hiển thị sản phẩm mới. | NH | ☐ | — |
| K04-05 | Hiển thị sản phẩm nổi bật. | NH | ☐ | — |
| K04-06 | Hiển thị sản phẩm bán chạy. | NH | ☐ | — |
| K04-07 | Hiển thị sản phẩm theo danh mục. | NH | ☐ | — |

## K05 · Tra cứu sản phẩm

NH chủ trì · Kiểm tra trước khi kết thúc ngày 27/12

**Đạt khi** nhóm chạy thành công tình huống sau. Kết hợp màu, cỡ và giá trên cùng một SKU. Đổi trang, quay lại giữ bộ lọc. Không có kết quả thì có nút xóa lọc.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| K05-01 | Xem danh sách sản phẩm. | NH | ☐ | — |
| K05-02 | Xem sản phẩm theo danh mục. | NH | ☐ | — |
| K05-03 | Xem sản phẩm theo thương hiệu. | NH | ☐ | — |
| K05-04 | Tìm kiếm sản phẩm theo từ khóa. | NH | ☐ | — |
| K05-05 | Lọc theo khoảng giá. | NH | ☐ | — |
| K05-06 | Lọc theo thương hiệu. | NH | ☐ | — |
| K05-07 | Lọc theo danh mục. | NH | ☐ | — |
| K05-08 | Lọc theo màu sắc. | NH | ☐ | — |
| K05-09 | Lọc theo kích thước khung xe. | NH | ☐ | — |
| K05-10 | Lọc theo kích thước bánh xe. | NH | ☐ | — |
| K05-11 | Lọc theo tình trạng còn hàng. | NH | ☐ | — |
| K05-12 | Sắp xếp theo giá tăng dần, giảm dần. | NH | ☐ | — |
| K05-13 | Sắp xếp theo sản phẩm mới nhất. | NH | ☐ | — |
| K05-14 | Phân trang sản phẩm. | NH | ☐ | — |

## K06 · Chi tiết sản phẩm

DH chủ trì · Kiểm tra trước khi kết thúc ngày 28/12

**Đạt khi** nhóm chạy thành công tình huống sau. Đổi giữa hai biến thể cùng mẫu khác giá và ảnh. Không cho mua tổ hợp không tồn tại. Mua ngay đi thẳng đến xác nhận với đúng số lượng.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| K06-01 | Xem hình ảnh sản phẩm. | DH | ☐ | — |
| K06-02 | Phóng to hình ảnh. | DH | ☐ | — |
| K06-03 | Xem mô tả sản phẩm. | DH | ☐ | — |
| K06-04 | Xem thông số kỹ thuật. | DH | ☐ | — |
| K06-05 | Xem thương hiệu. | DH | ☐ | — |
| K06-06 | Chọn màu sắc. | DH | ☐ | — |
| K06-07 | Chọn kích thước khung xe. | DH | ☐ | — |
| K06-08 | Chọn kích thước bánh xe. | DH | ☐ | — |
| K06-09 | Hiển thị giá theo biến thể. | DH | ☐ | — |
| K06-10 | Hiển thị số lượng tồn kho. | DH | ☐ | — |
| K06-11 | Chọn số lượng mua. | DH | ☐ | — |
| K06-12 | Xem đánh giá sản phẩm. | NC | ☐ | — |
| K06-13 | Xem sản phẩm liên quan. | DH | ☐ | — |
| K06-14 | Thêm vào giỏ hàng. | CH | ☐ | — |
| K06-15 | Mua ngay. | CH | ☐ | — |

## K07 · Quản lý giỏ hàng

CH chủ trì · Kiểm tra trước khi kết thúc ngày 24/12

**Đạt khi** nhóm chạy thành công tình huống sau. Thêm hai lần một SKU vẫn một dòng. Chọn một trong hai dòng, đổi giá hoặc tồn từ admin, kiểm tra phản hồi trước đặt.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| K07-01 | Xem giỏ hàng. | CH | ☐ | — |
| K07-02 | Thêm sản phẩm vào giỏ hàng. | CH | ☐ | — |
| K07-03 | Tăng, giảm số lượng sản phẩm. | CH | ☐ | — |
| K07-04 | Xóa sản phẩm khỏi giỏ hàng. | CH | ☐ | — |
| K07-05 | Chọn từng sản phẩm để thanh toán. | CH | ☐ | — |
| K07-06 | Chọn tất cả sản phẩm. | CH | ☐ | — |
| K07-07 | Xóa toàn bộ giỏ hàng. | CH | ☐ | — |
| K07-08 | Tính tổng tiền. | CH | ☐ | — |
| K07-09 | Kiểm tra giá và tồn kho. | CH | ☐ | — |

## K08 · Đặt hàng (Checkout)

CH chủ trì · Kiểm tra trước khi kết thúc ngày 26/12

**Đạt khi** nhóm chạy thành công tình huống sau. Thêm địa chỉ tại chỗ, chọn một dòng, thử gửi lại cùng khóa. Chỉ tạo một đơn, còn dòng chưa chọn, tổng đúng và lưu bản chụp.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| K08-01 | Kiểm tra thông tin sản phẩm đặt mua. | CH | ☐ | — |
| K08-02 | Chọn địa chỉ giao hàng. | CH | ☐ | — |
| K08-03 | Thêm địa chỉ giao hàng mới. | NC | ☐ | — |
| K08-04 | Nhập ghi chú đơn hàng. | CH | ☐ | — |
| K08-05 | Tính tiền sản phẩm. | CH | ☐ | — |
| K08-06 | Tính phí vận chuyển. | CH | ☐ | — |
| K08-07 | Tính tổng tiền đơn hàng. | CH | ☐ | — |
| K08-08 | Xác nhận đặt hàng. | CH | ☐ | — |
| K08-09 | Tạo đơn hàng. | CH | ☐ | — |

## K09 · Thanh toán (Stripe)

DQ chủ trì · Kiểm tra trước khi kết thúc ngày 30/12

**Đạt khi** nhóm chạy thành công tình huống sau. Thực hiện Stripe sandbox trả thành công, quay về sớm, thất bại, đóng trang và hết hạn. Đối chiếu lần trả lại và hoàn tiền với BE.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| K09-01 | Thanh toán trực tuyến qua Stripe. | DQ | ☐ | — |
| K09-02 | Hiển thị kết quả thanh toán thành công. | DQ | ☐ | — |
| K09-03 | Hiển thị kết quả thanh toán thất bại. | DQ | ☐ | — |
| K09-04 | Hiển thị trạng thái đang xử lý thanh toán. | DQ | ☐ | — |
| K09-05 | Thanh toán lại đơn hàng chưa thanh toán. | DQ | ☐ | — |
| K09-06 | Xử lý phiên thanh toán hết hạn. | DQ | ☐ | — |
| K09-07 | Xem thông tin thanh toán. | DQ | ☐ | — |
| K09-08 | Theo dõi trạng thái hoàn tiền. | DQ | ☐ | — |

## K10 · Quản lý đơn hàng cá nhân

CH chủ trì · Kiểm tra trước khi kết thúc ngày 30/12

**Đạt khi** nhóm chạy thành công tình huống sau. Tìm đơn của A, tải lịch sử và thử xem từ B. Hủy lúc cho phép và sau khi giao. Mua lại dùng giá và tình trạng bán mới.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| K10-01 | Xem danh sách đơn hàng. | CH | ☐ | — |
| K10-02 | Tìm kiếm đơn hàng. | CH | ☐ | — |
| K10-03 | Lọc đơn hàng theo trạng thái. | CH | ☐ | — |
| K10-04 | Xem chi tiết đơn hàng. | CH | ☐ | — |
| K10-05 | Xem lịch sử trạng thái đơn hàng. | CH | ☐ | — |
| K10-06 | Theo dõi tiến trình giao hàng. | CH | ☐ | — |
| K10-07 | Hủy đơn hàng khi đủ điều kiện. | CH | ☐ | — |
| K10-08 | Mua lại sản phẩm từ đơn hàng cũ. | CH | ☐ | — |

## K11 · Đánh giá sản phẩm

NC chủ trì · Kiểm tra trước khi kết thúc ngày 30/12

**Đạt khi** nhóm chạy thành công tình huống sau. Đơn đã giao có hai dòng. Chỉ chủ đơn đánh giá mỗi dòng một lần. Thử 0 và 6 sao, đối chiếu trung bình và lịch sử.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| K11-01 | Xem danh sách đánh giá. | NC | ☐ | — |
| K11-02 | Xem điểm đánh giá trung bình. | NC | ☐ | — |
| K11-03 | Lọc đánh giá theo số sao. | NC | ☐ | — |
| K11-04 | Đánh giá sản phẩm từ 1–5 sao. | NC | ☐ | — |
| K11-05 | Viết nội dung nhận xét. | NC | ☐ | — |
| K11-06 | Xem lịch sử đánh giá cá nhân. | NC | ☐ | — |

## K12 · Chatbot tư vấn

TK chủ trì · Kiểm tra trước khi kết thúc ngày 02/01

**Đạt khi** nhóm chạy thành công tình huống sau. Hỏi xe đi học theo ngân sách và chiều cao, xem nguồn và thẻ đúng SKU. Kiểm tra hai tài khoản, khách vãng lai, lịch sử, phiên mới và chuyển nhân viên.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| K12-01 | Trò chuyện với chatbot. | TK | ☐ | — |
| K12-02 | Tư vấn xe theo ngân sách. | TK | ☐ | — |
| K12-03 | Tư vấn xe theo mục đích sử dụng. | TK | ☐ | — |
| K12-04 | Tư vấn kích thước xe theo chiều cao. | TK | ☐ | — |
| K12-05 | Tìm kiếm sản phẩm bằng chatbot. | TK | ☐ | — |
| K12-06 | Gợi ý sản phẩm phù hợp. | TK | ☐ | — |
| K12-07 | Giải đáp câu hỏi thường gặp. | TK | ☐ | — |
| K12-08 | Tra cứu đơn hàng cá nhân. | TK | ☐ | — |
| K12-09 | Xem lịch sử trò chuyện. | TK | ☐ | — |
| K12-10 | Tạo cuộc trò chuyện mới. | TK | ☐ | — |
| K12-11 | Nhận hỗ trợ từ quản trị viên. | TK | ☐ | — |

## A01 · Xác thực quản trị viên

MH chủ trì · Kiểm tra trước khi kết thúc ngày 24/12

**Đạt khi** nhóm chạy thành công tình huống sau. Admin vào được trang quản trị, đổi thông tin và mật khẩu. User gọi thẳng API admin nhận 403. Kiểm tra phiên sau đăng xuất.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| A01-01 | Đăng nhập. | MH | ☐ | — |
| A01-02 | Đăng xuất. | MH | ☐ | — |
| A01-03 | Phân quyền quản trị. | MH | ☐ | — |
| A01-04 | Quản lý thông tin cá nhân. | NC | ☐ | — |
| A01-05 | Đổi mật khẩu. | MH | ☐ | — |

## A02 · Dashboard

NH chủ trì · Kiểm tra trước khi kết thúc ngày 02/01

**Đạt khi** nhóm chạy thành công tình huống sau. Tạo dữ liệu đã thu, đã hoàn, đơn chờ và đơn hủy. Đối chiếu từng chỉ số, biểu đồ và bộ lọc ngày với tổng tính độc lập.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| A02-01 | Thống kê doanh thu. | NH | ☐ | — |
| A02-02 | Thống kê tổng số đơn hàng. | NH | ☐ | — |
| A02-03 | Thống kê đơn hàng theo trạng thái. | NH | ☐ | — |
| A02-04 | Thống kê tổng số khách hàng. | NH | ☐ | — |
| A02-05 | Thống kê số lượng sản phẩm. | NH | ☐ | — |
| A02-06 | Thống kê số lượng sản phẩm đã bán. | NH | ☐ | — |
| A02-07 | Thống kê sản phẩm bán chạy. | NH | ☐ | — |
| A02-08 | Thống kê sản phẩm sắp hết hàng. | NH | ☐ | — |
| A02-09 | Thống kê sản phẩm hết hàng. | NH | ☐ | — |
| A02-10 | Hiển thị biểu đồ doanh thu theo thời gian. | NH | ☐ | — |
| A02-11 | Hiển thị biểu đồ đơn hàng. | NH | ☐ | — |
| A02-12 | Lọc thống kê theo khoảng thời gian. | NH | ☐ | — |
| A02-13 | Hiển thị đơn hàng cần xử lý. | NH | ☐ | — |

## A03 · Quản lý người dùng

MH chủ trì · Kiểm tra trước khi kết thúc ngày 28/12

**Đạt khi** nhóm chạy thành công tình huống sau. Lọc theo vai trò, khóa user đang đăng nhập, kiểm tra mất quyền ngay và mở lại. Chi tiết chỉ hiện lịch sử của đúng khách.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| A03-01 | Xem danh sách người dùng. | MH | ☐ | — |
| A03-02 | Xem chi tiết người dùng. | MH | ☐ | — |
| A03-03 | Tìm kiếm người dùng. | MH | ☐ | — |
| A03-04 | Lọc theo vai trò. | MH | ☐ | — |
| A03-05 | Lọc theo trạng thái tài khoản. | MH | ☐ | — |
| A03-06 | Khóa tài khoản. | MH | ☐ | — |
| A03-07 | Mở khóa tài khoản. | MH | ☐ | — |
| A03-08 | Xem lịch sử đơn hàng của người dùng. | MH | ☐ | — |

## A04 · Quản lý danh mục

NH chủ trì · Kiểm tra trước khi kết thúc ngày 24/12

**Đạt khi** nhóm chạy thành công tình huống sau. Tạo cây hai tầng, đổi tên, chặn đưa cha xuống con và xóa khi còn tham chiếu. Kiểm tra ẩn nhánh và tìm kiếm.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| A04-01 | Xem danh sách danh mục. | NH | ☐ | — |
| A04-02 | Xem chi tiết danh mục. | NH | ☐ | — |
| A04-03 | Thêm danh mục. | NH | ☐ | — |
| A04-04 | Sửa danh mục. | NH | ☐ | — |
| A04-05 | Xóa danh mục chưa có dữ liệu liên quan. | NH | ☐ | — |
| A04-06 | Quản lý danh mục cha, danh mục con. | NH | ☐ | — |
| A04-07 | Ẩn, hiện danh mục. | NH | ☐ | — |
| A04-08 | Tìm kiếm danh mục. | NH | ☐ | — |

## A05 · Quản lý thương hiệu

NH chủ trì · Kiểm tra trước khi kết thúc ngày 24/12

**Đạt khi** nhóm chạy thành công tình huống sau. Tạo hãng, đổi logo, ẩn rồi xem trang khách. Xóa hãng trống được, hãng có sản phẩm bị chặn.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| A05-01 | Xem danh sách thương hiệu. | NH | ☐ | — |
| A05-02 | Xem chi tiết thương hiệu. | NH | ☐ | — |
| A05-03 | Thêm thương hiệu. | NH | ☐ | — |
| A05-04 | Sửa thương hiệu. | NH | ☐ | — |
| A05-05 | Xóa thương hiệu chưa có dữ liệu liên quan. | NH | ☐ | — |
| A05-06 | Quản lý logo thương hiệu. | NH | ☐ | — |
| A05-07 | Ẩn, hiện thương hiệu. | NH | ☐ | — |
| A05-08 | Tìm kiếm thương hiệu. | NH | ☐ | — |

## A06 · Quản lý sản phẩm

DH chủ trì · Kiểm tra trước khi kết thúc ngày 25/12

**Đạt khi** nhóm chạy thành công tình huống sau. Tạo xe có thông số, sửa giá tham chiếu, lọc và tắt bán. Chỉ xóa sản phẩm trống. Lịch sử mua giữ nguyên.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| A06-01 | Xem danh sách sản phẩm. | DH | ☐ | — |
| A06-02 | Xem chi tiết sản phẩm. | DH | ☐ | — |
| A06-03 | Thêm sản phẩm. | DH | ☐ | — |
| A06-04 | Sửa sản phẩm. | DH | ☐ | — |
| A06-05 | Xóa sản phẩm chưa phát sinh dữ liệu liên quan. | DH | ☐ | — |
| A06-06 | Quản lý mô tả sản phẩm. | DH | ☐ | — |
| A06-07 | Quản lý thông số kỹ thuật. | DH | ☐ | — |
| A06-08 | Thiết lập danh mục và thương hiệu. | DH | ☐ | — |
| A06-09 | Thiết lập giá cơ bản. | DH | ☐ | — |
| A06-10 | Bật, tắt trạng thái bán. | DH | ☐ | — |
| A06-11 | Tìm kiếm, lọc và phân trang sản phẩm. | DH | ☐ | — |

## A07 · Quản lý biến thể sản phẩm

DH chủ trì · Kiểm tra trước khi kết thúc ngày 25/12

**Đạt khi** nhóm chạy thành công tình huống sau. Tạo hai SKU khác cỡ, kiểm tra tổ hợp và mã trùng bị chặn. Tắt một SKU không ảnh hưởng SKU còn lại.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| A07-01 | Xem danh sách biến thể. | DH | ☐ | — |
| A07-02 | Thêm biến thể. | DH | ☐ | — |
| A07-03 | Sửa biến thể. | DH | ☐ | — |
| A07-04 | Xóa biến thể đủ điều kiện. | DH | ☐ | — |
| A07-05 | Quản lý mã SKU. | DH | ☐ | — |
| A07-06 | Quản lý màu sắc. | DH | ☐ | — |
| A07-07 | Quản lý kích thước khung xe. | DH | ☐ | — |
| A07-08 | Quản lý kích thước bánh xe. | DH | ☐ | — |
| A07-09 | Thiết lập giá bán từng biến thể. | DH | ☐ | — |
| A07-10 | Bật, tắt trạng thái bán từng biến thể. | DH | ☐ | — |

## A08 · Quản lý hình ảnh sản phẩm

DH chủ trì · Kiểm tra trước khi kết thúc ngày 28/12

**Đạt khi** nhóm chạy thành công tình huống sau. Tải nhiều ảnh, đổi thứ tự và ảnh chính ở cấp mẫu và cấp SKU. Thử gắn ảnh sang biến thể thuộc mẫu khác, tệp sai định dạng.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| A08-01 | Tải lên nhiều hình ảnh. | DH | ☐ | — |
| A08-02 | Chỉnh sửa hình ảnh. | DH | ☐ | — |
| A08-03 | Xóa hình ảnh. | DH | ☐ | — |
| A08-04 | Thiết lập ảnh chính. | DH | ☐ | — |
| A08-05 | Thay đổi thứ tự hiển thị. | DH | ☐ | — |
| A08-06 | Gán hình ảnh theo từng biến thể. | DH | ☐ | — |

## A09 · Quản lý kho hàng

DH chủ trì · Kiểm tra trước khi kết thúc ngày 29/12

**Đạt khi** nhóm chạy thành công tình huống sau. Nhập, điều chỉnh có lý do, lọc mức tồn. Đối chiếu số trước và sau khi giữ hàng rồi hủy hai lần.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| A09-01 | Xem tồn kho theo SKU. | DH | ☐ | — |
| A09-02 | Nhập hàng. | DH | ☐ | — |
| A09-03 | Điều chỉnh số lượng tồn kho. | DH | ☐ | — |
| A09-04 | Xem lịch sử biến động tồn kho. | DH | ☐ | — |
| A09-05 | Tìm kiếm theo mã SKU. | DH | ☐ | — |
| A09-06 | Lọc sản phẩm hết hàng. | DH | ☐ | — |
| A09-07 | Lọc sản phẩm sắp hết hàng. | DH | ☐ | — |
| A09-08 | Xem lịch sử giữ hàng và trả hàng của đơn bị hủy. | DH | ☐ | — |

## A10 · Quản lý đơn hàng

CH chủ trì · Kiểm tra trước khi kết thúc ngày 30/12

**Đạt khi** nhóm chạy thành công tình huống sau. Lọc theo ngày, đơn và tiền. Đi hết tuyến xác nhận, giao và nhận. Chặn nhảy bước, hủy thiếu lý do, ghi người thực hiện.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| A10-01 | Xem danh sách đơn hàng. | CH | ☐ | — |
| A10-02 | Xem chi tiết đơn hàng. | CH | ☐ | — |
| A10-03 | Tìm kiếm đơn hàng. | CH | ☐ | — |
| A10-04 | Lọc theo ngày đặt hàng. | CH | ☐ | — |
| A10-05 | Lọc theo trạng thái đơn hàng. | CH | ☐ | — |
| A10-06 | Lọc theo trạng thái thanh toán. | CH | ☐ | — |
| A10-07 | Xác nhận đơn hàng. | CH | ☐ | — |
| A10-08 | Chuyển đơn sang trạng thái đang giao. | CH | ☐ | — |
| A10-09 | Xác nhận giao hàng thành công. | CH | ☐ | — |
| A10-10 | Hủy đơn hàng đủ điều kiện. | CH | ☐ | — |
| A10-11 | Nhập lý do hủy đơn. | CH | ☐ | — |
| A10-12 | Xem lịch sử thay đổi trạng thái đơn hàng. | CH | ☐ | — |

## A11 · Quản lý thanh toán

DQ chủ trì · Kiểm tra trước khi kết thúc ngày 02/01

**Đạt khi** nhóm chạy thành công tình huống sau. Đối soát mã Stripe, xem các lần thử, xử lý lại webhook lỗi. Hoàn toàn phần một lần, chờ kết quả cuối trước khi cập nhật.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| A11-01 | Xem danh sách giao dịch. | DQ | ☐ | — |
| A11-02 | Xem chi tiết giao dịch. | DQ | ☐ | — |
| A11-03 | Xem lịch sử các lần thanh toán. | DQ | ☐ | — |
| A11-04 | Tìm kiếm theo mã giao dịch Stripe. | DQ | ☐ | — |
| A11-05 | Lọc theo trạng thái thanh toán. | DQ | ☐ | — |
| A11-06 | Đối soát giao dịch với Stripe. | DQ | ☐ | — |
| A11-07 | Thực hiện hoàn tiền toàn phần. | DQ | ☐ | — |
| A11-08 | Theo dõi kết quả hoàn tiền. | DQ | ☐ | — |
| A11-09 | Kiểm tra các giao dịch bất thường. | DQ | ☐ | — |
| A11-10 | Xem lịch sử webhook Stripe. | DQ | ☐ | — |
| A11-11 | Xử lý lại webhook thất bại. | DQ | ☐ | — |

## A12 · Quản lý đánh giá

NC chủ trì · Kiểm tra trước khi kết thúc ngày 30/12

**Đạt khi** nhóm chạy thành công tình huống sau. Lọc đồng thời theo sao, sản phẩm và ngày, tìm nội dung, mở đúng dòng đã mua và so với trang khách.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| A12-01 | Xem danh sách đánh giá. | NC | ☐ | — |
| A12-02 | Xem chi tiết đánh giá. | NC | ☐ | — |
| A12-03 | Tìm kiếm đánh giá. | NC | ☐ | — |
| A12-04 | Lọc theo sản phẩm. | NC | ☐ | — |
| A12-05 | Lọc theo số sao. | NC | ☐ | — |
| A12-06 | Lọc theo ngày đánh giá. | NC | ☐ | — |

## A13 · Quản lý chatbot

TK chủ trì · Kiểm tra trước khi kết thúc ngày 02/01

**Đạt khi** nhóm chạy thành công tình huống sau. Admin tìm đúng cuộc trò chuyện, nhận phiên và trả lời. Khách nhận tin, bot tạm dừng, user khác bị chặn.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| A13-01 | Xem danh sách phiên trò chuyện. | TK | ☐ | — |
| A13-02 | Xem lịch sử tin nhắn. | TK | ☐ | — |
| A13-03 | Xem cuộc trò chuyện theo người dùng. | TK | ☐ | — |
| A13-04 | Tìm kiếm cuộc trò chuyện. | TK | ☐ | — |
| A13-05 | Trả lời trực tiếp khách hàng. | TK | ☐ | — |

<a id="kiem-thu-a14"></a>

## A14 · Quản lý email

> **Kiểm tra ngày 27/12/2026** · [Châu](bao-cao/truong-ngoc-chau.md#sau-pr-18) đối chiếu một lần lỗi tạm rồi thành công. Cần phân biệt kết quả từng lượt với trạng thái toàn sự kiện và che thông tin nhạy cảm. Trang mẫu chưa đủ để xác nhận A14.

NC chủ trì · Kiểm tra trước khi kết thúc ngày 29/12

**Đạt khi** nhóm chạy thành công tình huống sau. Tạo một lần gửi thành công và một lỗi có kiểm soát. Truy theo loại và trạng thái, xem chi tiết đã che bí mật.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| A14-01 | Xem lịch sử gửi email. | NC | ☐ | — |
| A14-02 | Xem chi tiết email. | NC | ☐ | — |
| A14-03 | Lọc theo loại email. | NC | ☐ | — |
| A14-04 | Lọc theo trạng thái gửi thành công, thất bại. | NC | ☐ | — |
| A14-05 | Xem nguyên nhân gửi email thất bại. | NC | ☐ | — |

<a id="kiem-thu-h01"></a>

## H01 · Gửi email qua Mailtrap

> **Kiểm tra ngày 27/12/2026** · **Chưa nghiệm thu.** [Minh Huy](bao-cao/pham-minh-huy.md#sau-pr-18) đã đạt 7/7 bài điều phối. Cần thêm hai ca mất lượt, ghép bộ gửi và đối chiếu hộp thử. [Châu](bao-cao/truong-ngoc-chau.md#sau-pr-18) kiểm mã cấp thư tài khoản, [Quốc](bao-cao/le-duy-quoc.md#sau-pr-18) cấp thông báo tiền, [Công Huy](bao-cao/tran-cong-huy.md#sau-pr-18) cấp lịch sử đơn, [Khang](bao-cao/tran-van-tho-khang.md#sau-pr-18) kiểm worker. Ghi mã sự kiện, số lần gửi, kết quả cuối và bằng chứng đã che dữ liệu theo từng dòng.

NC chủ trì · Kiểm tra trước khi kết thúc ngày 02/01

**Đạt khi** nhóm chạy thành công tình huống sau. Kích hoạt đủ tám loại thư trong Mailtrap. Thử lỗi SMTP có giới hạn và chống gửi lặp do xử lý cùng sự kiện.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| H01-01 | Gửi email xác thực tài khoản. | NC | ☐ | — |
| H01-02 | Gửi email đặt lại mật khẩu. | NC | ☐ | — |
| H01-03 | Gửi email thanh toán thành công. | NC | ☐ | — |
| H01-04 | Gửi email xác nhận đơn hàng. | NC | ☐ | — |
| H01-05 | Gửi email thông báo đang giao hàng. | NC | ☐ | — |
| H01-06 | Gửi email thông báo giao hàng thành công. | NC | ☐ | — |
| H01-07 | Gửi email thông báo hủy đơn hàng. | NC | ☐ | — |
| H01-08 | Gửi email thông báo hoàn tiền. | NC | ☐ | — |
| H01-09 | Ghi lịch sử gửi email. | NC | ☐ | — |
| H01-10 | Thử gửi lại email thất bại. | MH | ☐ | — |

## H02 · Xử lý thanh toán Stripe

DQ chủ trì · Kiểm tra trước khi kết thúc ngày 30/12

**Đạt khi** nhóm chạy thành công tình huống sau. Gửi lại sự kiện, đảo thứ tự và thử chữ ký sai bằng bộ kiểm thử. Không thu hai lần hoặc lùi trạng thái đã chốt.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| H02-01 | Tạo phiên thanh toán. | DQ | ☐ | — |
| H02-02 | Tiếp nhận webhook. | DQ | ☐ | — |
| H02-03 | Xác thực chữ ký webhook. | DQ | ☐ | — |
| H02-04 | Đồng bộ trạng thái thanh toán. | DQ | ☐ | — |
| H02-05 | Xử lý thanh toán thất bại. | DQ | ☐ | — |
| H02-06 | Xử lý thanh toán hết hạn. | DQ | ☐ | — |
| H02-07 | Xử lý webhook trùng lặp. | DQ | ☐ | — |
| H02-08 | Đồng bộ kết quả hoàn tiền. | DQ | ☐ | — |

## H03 · Xử lý đơn hàng và tồn kho

CH chủ trì · Kiểm tra trước khi kết thúc ngày 30/12

**Đạt khi** nhóm chạy thành công tình huống sau. Hai khách tranh SKU cuối. Chỉ một đơn giữ được. Cho tác vụ hết hạn chạy cùng lúc với callback và kiểm tra số lần trả tồn, lịch sử, tổng tiền.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| H03-01 | Tự động giữ tồn kho khi tạo đơn. | CH | ☐ | — |
| H03-02 | Tự động hủy đơn chưa thanh toán quá hạn. | CH | ☐ | — |
| H03-03 | Tự động hoàn tồn kho khi hủy đơn hợp lệ. | CH | ☐ | — |
| H03-04 | Kiểm tra tồn kho trước khi đặt hàng. | CH | ☐ | — |
| H03-05 | Ngăn tồn kho âm. | CH | ☐ | — |
| H03-06 | Ngăn đặt hàng trùng lặp. | CH | ☐ | — |
| H03-07 | Ngăn thanh toán trùng lặp. | DQ | ☐ | — |
| H03-08 | Lưu thông tin sản phẩm tại thời điểm mua. | CH | ☐ | — |
| H03-09 | Ghi lịch sử trạng thái đơn hàng. | CH | ☐ | — |
| H03-10 | Ghi lịch sử biến động tồn kho. | DH | ☐ | — |

<a id="kiem-thu-h04"></a>

## H04 · Bảo mật hệ thống

> **Kiểm tra ngày 27/12/2026** · [Công Huy và Minh Huy](bao-cao/tran-cong-huy.md#sau-pr-18) kiểm `/api/v1/orders` và `/api/v1/admin/orders`. Cả hai cần trả 403 khi tài khoản bị khóa, sau đó 401 khi dùng phiên cũ sau mở khóa. Hai ca bổ sung đều chưa đạt trên `170ac29`.

MH chủ trì · Kiểm tra trước khi kết thúc ngày 02/01

**Đạt khi** nhóm chạy thành công tình huống sau. Dùng hai user, một admin, một khách. Thử phiên hết hạn, truy cập chéo, dữ liệu sai và vượt giới hạn. Nhật ký không lộ bí mật.

| Mã | Yêu cầu | Người nhận | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- |
| H04-01 | Xác thực phiên đăng nhập. | MH | ☐ | — |
| H04-02 | Phân quyền Admin và User. | MH | ☐ | — |
| H04-03 | Mã hóa mật khẩu bằng hàm băm. | MH | ☐ | — |
| H04-04 | Kiểm tra quyền sở hữu dữ liệu. | MH | ☐ | — |
| H04-05 | Kiểm tra dữ liệu đầu vào. | MH | ☐ | — |
| H04-06 | Kiểm soát thời hạn token xác thực. | MH | ☐ | — |
| H04-07 | Giới hạn tần suất gửi yêu cầu. | MH | ☐ | — |
| H04-08 | Xử lý lỗi và ghi nhật ký hệ thống. | MH | ☐ | — |

<a id="bo-sung"></a>

## Yêu cầu bổ sung cần xác nhận riêng

| Mã | Đầu ra và cách xác minh | Người nhận | Hạn | Đạt | Bằng chứng |
| --- | --- | --- | --- | --- | --- |
| B01 | Xác nhận hạn và kênh nộp, cách hiểu CRUD Admin/User, danh sách nhóm và người đại diện | TK | 20/12 | ☐ | — |
| B02 | Tạo, đọc, cập nhật, vô hiệu hóa tài khoản theo quyền. Đăng nhập được bằng username và mật khẩu | MH | 28/12 | ☐ | — |
| B03 | Dựng MySQL trống từ 01-shop.sql và 02-rag.sql, xác nhận 23 bảng trước migration bổ sung, chạy seed và test ràng buộc, truy hồi FULLTEXT và cosine | MH + TK | 24/12 | ☐ | — |
| B04 | Chạy bộ câu hỏi giữ riêng và đo theo [chỉ tiêu RAG](06-chatbot-rag.md). Ghi Hit@4, tỷ lệ có căn cứ, quyền, thẻ, p95 từng luồng, dự phòng và chi phí | TK | 04/01 | ☐ | — |
| B05 | Nguyên bản hai repo tự phát triển, có lịch sử PR, hướng dẫn cài và danh mục thư viện, tài sản có nguồn | Cả nhóm | 06/01 | ☐ | — |
| B06 | Hai mã commit khớp bản demo, PDF mở được, máy khác dựng được, phân quyền tải thử hợp lệ | TK + NC | 07/01 | ☐ | — |

---

[Quay về mục lục](README.md) · [Hợp đồng API đề xuất](08-hop-dong-api.md)
