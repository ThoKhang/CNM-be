# Shop xe đạp · Công việc của từng thành viên

[Phân công chung](04-phan-cong.md) · [Lịch từng ngày](03-ke-hoach-23-ngay.md) · [259 yêu cầu](07-bang-kiem-yeu-cau.md) · [Hợp đồng API](08-hop-dong-api.md) · [Hướng dẫn chạy dự án](10-cai-dat-mysql.md)

**Chọn tên để xem việc cần làm, người nhận và cách kiểm tra.** Dùng hai phiếu của từng người để ghi kết quả thực hiện. Giờ là ước lượng tổng cho cả hai repo. Số yêu cầu là số dòng có người chịu trách nhiệm chính trong bảng kiểm, mỗi dòng chỉ tính một lần.

| Thành viên | Phần phụ trách | Yêu cầu | Giờ dự kiến | Người duyệt đề xuất |
| --- | --- | ---: | ---: | --- |
| [Phạm Minh Huy](#mh) | Tài khoản, đăng nhập và phân quyền | 33 | 45–59 | Trương Ngọc Châu |
| [Nguyễn Huỳnh](#nh) | Khung React, danh mục, tìm kiếm và thống kê | 50 | 44–58 | Trương Đức Huy |
| [Trương Đức Huy](#dh) | Chi tiết xe, biến thể, ảnh và sổ kho | 48 | 35–46 | Trần Công Huy |
| [Trần Công Huy](#ch) | Giỏ hàng, đặt hàng, đơn hàng và giữ tồn | 47 | 47–61 | Lê Duy Quốc |
| [Trương Ngọc Châu](#nc) | Hồ sơ, địa chỉ, đánh giá, thư và PDF | 37 | 35–46 | Phạm Minh Huy |
| [Lê Duy Quốc](#dq) | Thanh toán Stripe, đối soát và hoàn tiền | 28 | 45–59 | Trần Văn Thọ Khang |
| [Trần Văn Thọ Khang](#tk) | Chatbot RAG, tích hợp và đóng gói | 16 | 47–62 | Nguyễn Huỳnh |

<a id="ra-soat-2912"></a>

## Tình trạng tích hợp ngày 29/12/2026

**Bản kiểm tra ngày 29/12/2026** · FE [e2af8a5](https://github.com/ThoKhang/CNM/commit/e2af8a54a985834b8c74ed9f3afad81cc92cdab7) và BE [fe99596](https://github.com/ThoKhang/CNM-be/commit/fe9959600ddc2d364440930539d4f5fe98069aac) trùng `develop` trên GitHub khi đối chiếu. Frontend build thành công, lint không cảnh báo và 139/139 test đạt. Backend đạt 644/644 test, 7.224 lần xác nhận và 268 tệp qua Pint trên cơ sở dữ liệu thử riêng.

**Kết luận** · Có thể tiếp tục ghép và trình diễn luồng đặt đơn từ giỏ trên dữ liệu thử. Đề xuất giữ ở `develop` đến khi xử lý xong đổi tài khoản lúc đặt đơn, nút thanh toán mặc định, đối soát thu và hoàn, dữ liệu quản trị cùng hàng đợi thư. Tư vấn thật còn thiếu câu trả lời có nguồn.

**Cách đọc kết quả** · Các ca trình duyệt về tài khoản, đơn và SMTP cục bộ được chạy sau 9 PR ở FE `aa4b193` và BE `bc2e99c`. Sau hai bản sửa, đã kiểm tra lại trang chủ, bộ lọc, ảnh và bộ test tự động. Các ca còn mở cần thử lại sau khi sửa. Chưa có giao dịch Stripe Sandbox mới, bộ tám thư Mailtrap hay kiểm định B04 độc lập trong đợt này.

| Hạng mục | Đã kiểm tra | Còn phải làm |
| --- | --- | --- |
| Build giao diện | Hai lỗi TS6133 ở Account và cart đã hết. Lint, test và build đều qua. | Chạy lại ba lệnh sau khi sửa checkout. |
| Trang chủ, danh sách xe | Bốn nhóm xe, không còn mục phụ kiện ở khối này. Tổ hợp Xanh dương, M, 700C trả GCT3-B-M và GES3-B-M ở 390 và 1280 px. | Kiểm tra lọc khi mạng chậm và số liệu thống kê khi hoàn tiền. |
| Ảnh sản phẩm | Đã bổ sung hai tệp nạp ảnh vào bản server. Sau khi nạp liên kết trên DB thử, 184/184 ảnh đọc được và 41/41 sản phẩm có bìa. | Máy có DB cũ cần nạp riêng. Còn 0 ảnh gắn SKU trên 126 SKU. |
| Tài khoản và đơn | Thu hồi phiên ở hai tab. Tạo đơn 201, gửi lại 200 cùng đơn. Thiếu lý do hủy trả 422, hủy đúng hai lần chỉ trả tồn một lần. | Sửa lời nhắc đơn A còn hiện cho B. BE đã chặn B với 404. Nối thao tác khách và quản trị đơn. |
| Thanh toán và thư | Đã vào trang thanh toán khi cấu hình api. Worker chạy riêng gửi được một thư qua SMTP cục bộ. | Thiếu nút khi bỏ cấu hình. Cần kiểm tra thu, hoàn, đăng ký thư trạng thái, chạy worker thường trực và đối chiếu tám loại thư. |
| Chatbot và 3D | Gửi trùng UUID chỉ lưu một tin khách. Xem trước 16/16 câu có nguồn, 4/4 câu trống. Năm tệp GLB truy cập được. | Công khai 0/16 câu có nguồn, 4/4 câu trống. Còn nối UI, phản hồi, tiếp quản và mô hình theo xe. |
Xem [thứ tự sửa và cách chạy lại](04-phan-cong.md#kiem-tra-lai). Bảy người có 14 phiếu và 84 đầu việc FE, BE. Bảng 259 yêu cầu vẫn dùng để duyệt theo từng dòng. Các kết quả dưới đây là ghi nhận tích hợp, chưa quy đổi thành tỷ lệ nghiệm thu.

Mốc trong các bảng bên dưới là lịch gốc. Những việc đã qua hạn mà chưa có đủ bằng chứng vẫn cần làm tiếp. Kết quả tự kiểm được giữ trong phiếu riêng để người duyệt đối chiếu.

**Cách đọc.** FE là giao diện React trong `CNM`. BE là API Laravel và MySQL trong `CNM-be`. Ví dụ `FE-NH-1` là việc giao diện số 1 của Nguyễn Huỳnh, còn `FE-NH-T1` là tình huống kiểm thử số 1 trong phiếu FE của Huỳnh. Số thứ tự kiểm thử độc lập với số thứ tự công việc. K là khách hàng, A là quản trị, H là xử lý hệ thống và B là yêu cầu bổ sung. SKU là mã cho một biến thể cụ thể, chẳng hạn xe màu đen, khung M, bánh 27,5 inch.

**Mốc thời gian.** Tháng 12 thuộc năm 2026, tháng 01 thuộc năm 2027. Các khoảng ngày có thể trùng vì một số việc chạy song song. Ngày 01/01 dự kiến nghỉ. Các đường dẫn API nghiệp vụ dùng tiền tố `/api/v1` theo hợp đồng. Phiếu FE trên GitHub trỏ đến nhánh `develop`. Khi đọc ngoại tuyến, mở cùng tên tệp trong `CNM/docs/bao-cao/`.

<a id="mh"></a>

## 1. Phạm Minh Huy · Tài khoản, đăng nhập và phân quyền

[Phiếu FE MH](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/pham-minh-huy.md#hien-tai) · [Phiếu BE MH](bao-cao/pham-minh-huy.md#hien-tai)

- **FE** — Đăng nhập, quản trị và thu hồi phiên đã hoạt động. Cần kiểm tra đổi người dùng khi đang đặt đơn.
- **BE** — Đã có phân quyền, thu hồi phiên và lớp gửi SMTP. Cần kiểm tra hàng đợi liên tục cùng Mailtrap.
- **Buổi tới** — Cùng Công Huy thử đổi tài khoản khi đơn đang chờ. Bàn giao mã sự kiện mail và cách thử lại cho Châu, Khang.

**Bằng chứng cần bổ sung** · Hai tab mất quyền khi khóa. Đổi tài khoản không còn dữ liệu riêng, gửi lặp chỉ có một thư thành công. **Mốc phối hợp dự kiến** · 30/12 · phiên, 02/01 · thư.

**Kế hoạch và tiêu chí bàn giao**

| Giao diện · CNM | Máy chủ và dữ liệu · CNM-be |
| --- | --- |
| **20–21/12** · `FE-MH-1`<br>Đọc `/me` khi mở trang. Phân biệt đang kiểm tra, chưa đăng nhập, khách hàng và quản trị viên. Sau đăng nhập, đưa người mua về đúng xe đã chọn. | **20–21/12** · `BE-MH-1`<br>Kiểm Laravel, Sanctum và MySQL từ bản sao mới. Bổ sung `ten_dang_nhap` duy nhất, ánh xạ tài khoản xã hội và mã xác thực. Tạo dữ liệu thử theo vai trò. |
| **22–24/12** · `FE-MH-2`<br>Làm form đăng nhập bằng tên hoặc email, Google, Facebook, đăng xuất và đổi mật khẩu. Ghép phần hồ sơ quản trị của Châu. | **22–24/12** · `BE-MH-2`<br>Làm `/auth/register`, `/auth/login`, `/auth/logout`, `/me`. Kiểm mật khẩu, trạng thái khóa, quyền quản trị và phiên khi nhận kết quả từ Google, Facebook. |
| **24–28/12** · `FE-MH-6`<br>Đăng xuất trên một tab phải xóa hồ sơ ở các tab khác. Hủy yêu cầu cũ, hiển thị thời gian chờ gửi lại email. | **24–26/12 và 02/01** · `BE-MH-6`<br>Thu hồi phiên cũ. Cấp mã sự kiện gửi thư, thử lại lỗi tạm thời tối đa **3 lần tính cả lần đầu**. Nếu chưa biết thư đã đến chưa, chuyển sang kiểm tra. |
| **25–26/12** · `FE-MH-3`<br>Làm đăng ký, xác minh, quên và đặt lại mật khẩu. Cho liên kết và gỡ tài khoản xã hội có xác nhận. | **25–26/12** · `BE-MH-3`<br>Mã xác minh có hạn, chỉ dùng một lần. Xác minh lại danh tính trước khi liên kết, chặn gỡ phương thức đăng nhập cuối cùng. |
| **27–28/12** · `FE-MH-4`<br>Cho quản trị viên tìm, lọc, xem hồ sơ và đơn, tạo, sửa, khóa và mở tài khoản. | **27–28/12** · `BE-MH-4`<br>Triển khai `/admin/users` theo B02. Chặn tự nâng quyền, khóa quản trị viên cuối cùng và xử lý đúng tài khoản đã có đơn. |
| **02/01** · `FE-MH-5`<br>Thử trên điện thoại khi hết phiên, sai quyền, nhập sai hoặc gửi quá nhiều lần. | **02/01** · `BE-MH-5`<br>Rà quyền từng API cùng chủ chức năng. Thử khách vãng lai, người dùng thường, quản trị và tài khoản khóa. Ghi kết quả H04. |

**Bàn giao** — 21–23/12 giao cấu trúc `/me`, mã lỗi và tài khoản thử cho cả nhóm. 24/12 ghép hồ sơ với Châu. 26/12 bàn giao quy tắc thử lại email. 02/01 đối chiếu tám loại thư.

**Khi tự kiểm** — Đăng xuất ở tab A khi tab B còn tải hồ sơ. Tab B không được hiện lại dữ liệu cũ. Thử hai tiến trình cùng nhận một sự kiện thư, chỉ một tiến trình được gửi. Lưu video, mã HTTP và lịch sử lượt gửi đã che dữ liệu.

**Các dòng cần đối chiếu** — `K01-01–K01-10`, `K02-04–K02-05`, `A01-01–A01-03`, `A01-05`, `A03-01–A03-08`, `H01-10`, `H04-01–H04-08`.

<a id="nh"></a>

## 2. Nguyễn Huỳnh · Khung React, danh mục, tìm kiếm và thống kê

[Phiếu FE NH](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/nguyen-huynh.md#hien-tai) · [Phiếu BE NH](bao-cao/nguyen-huynh.md#hien-tai)

- **FE** — Trang chủ và bộ lọc đã sửa, đã thử trên màn hình nhỏ và lớn. Cần đối soát thống kê theo kỳ.
- **BE** — Đã có API trang chủ, lọc cùng biến thể và thống kê. Còn kiểm tra ranh giới ngày và doanh thu hoàn.
- **Buổi tới** — Chốt dữ liệu lọc với Đức Huy, đối chiếu doanh thu với Quốc và giao bộ lọc SKU cho Khang.

**Bằng chứng cần bổ sung** · Từng kết quả khớp một SKU. Kỳ thu và kỳ hoàn khớp dữ liệu gốc, không tăng khi nhận lặp. **Mốc phối hợp dự kiến** · 30/12 · lọc, 31/12 · số liệu.

**Kế hoạch và tiêu chí bàn giao**

| Giao diện · CNM | Máy chủ và dữ liệu · CNM-be |
| --- | --- |
| **20–21/12** · `FE-NH-1`<br>Tạo dự án, khóa phiên bản thư viện, định tuyến trang khách và quản trị, menu, bộ gọi API, biểu mẫu, hộp thoại và trạng thái đang tải, rỗng, lỗi. | **20–21/12** · `BE-NH-1`<br>Ánh xạ `danh_muc`, `thuong_hieu`, xử lý trùng tên danh mục gốc. Tạo cây danh mục hai cấp, hãng thử và ID ổn định cho Đức Huy. |
| **22–24/12** · `FE-NH-2`<br>Làm trang quản trị thêm, xem, sửa, ẩn, xóa danh mục và thương hiệu. Hiện logo và giải thích khi không thể xóa. | **22–24/12** · `BE-NH-2`<br>Cung cấp `/categories`, `/brands` và API quản trị. Kiểm quyền, chặn vòng cha con và tên trùng cùng cấp. Ẩn cả nhánh, chặn xóa bản ghi đã được dùng. |
| **25–27/12** · `FE-NH-3`<br>Làm trang tìm kiếm theo từ khóa, hãng, danh mục, giá, màu, khung, bánh, còn hàng. Lưu bộ lọc, sắp xếp và số trang vào URL. | **25–27/12** · `BE-NH-3`<br>Làm `/products`. Mọi điều kiện phải cùng đúng trên một SKU. Trả giá thấp nhất trong các biến thể thỏa lọc, hỗ trợ tiếng Việt không dấu và phân trang ổn định. |
| **25–27/12** · `FE-NH-6`<br>Đợi khoảng 250 ms sau khi gõ, hủy yêu cầu cũ, chỉ hiện kết quả mới nhất. Giữ trạng thái khi nhấn Quay lại. | **25–27/12 và 02/01** · `BE-NH-6`<br>Dùng chung `ProductCatalog::candidateVariants` với Khang. Đo truy vấn trước và sau tối ưu. Ngày 02/01 kiểm doanh thu khi ngày hoàn khác ngày thu. |
| **28/12** · `FE-NH-4`<br>Ghép banner, nhóm xe mới, nổi bật, bán chạy, hãng và danh mục. Nối trang chi tiết và chừa vị trí cho cửa sổ chat. | **28/12** · `BE-NH-4`<br>Cung cấp `/home`, loại biến thể dừng bán. Tính bán chạy theo số lượng đã giao. |
| **31/12–02/01** · `FE-NH-5`<br>Làm thẻ số liệu, biểu đồ, bộ lọc ngày, danh sách đơn cần xử lý, xe bán chạy, tồn thấp và hết hàng. Hiển thị được kỳ không có đơn. | **31/12–02/01** · `BE-NH-5`<br>Làm `/admin/dashboard` đủ 13 yêu cầu A02 theo giờ Việt Nam. Tổng hợp thu và hoàn riêng trước khi ghép dòng hàng. Tồn kho tính tại lúc xem. |

**Bàn giao** — 20–21/12 giao khung React cho cả nhóm và ID danh mục, hãng cho Đức Huy. 27/12 đối chiếu bộ lọc với Khang. 30/12 nhận dữ liệu đơn, thu, hoàn từ Công Huy và Quốc.

**Khi tự kiểm** — Khung M chỉ có xe giá 8 triệu, khung L giá 6 triệu. Khi khách chọn M và tối đa 7 triệu, mẫu này phải bị loại. So danh sách ID giữa API và chatbot trên ít nhất sáu bộ lọc. Lưu URL, ảnh và bảng tính tay đối chiếu doanh thu.

**Các dòng cần đối chiếu** — `K04-01–K04-07`, `K05-01–K05-14`, `A02-01–A02-13`, `A04-01–A04-08`, `A05-01–A05-08`.

<a id="dh"></a>

## 3. Trương Đức Huy · Chi tiết xe, biến thể, ảnh và sổ kho

[Phiếu FE DH](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/truong-duc-huy.md#hien-tai) · [Phiếu BE DH](bao-cao/truong-duc-huy.md#hien-tai)

- **FE** — Chi tiết và thư viện ảnh đã tải được. Đổi màu còn dùng ảnh chung, quản trị ảnh và kho còn dùng mẫu.
- **BE** — Đã có dữ liệu ảnh, seeder và API ảnh. Còn thiếu ánh xạ theo SKU, API quản lý tồn và ghép sổ kho.
- **Buổi tới** — Giao hai SKU khác màu cho Huỳnh và Khang. Cùng Công Huy thống nhất một nơi ghi sổ kho và thử mua, hủy lặp.

**Bằng chứng cần bổ sung** · Hai màu có ảnh đúng. Hai khách mua SKU cuối chỉ một bên giữ được. Hủy lặp trả đúng một lần. **Mốc phối hợp dự kiến** · 30/12 · ảnh và kho.

**Kế hoạch và tiêu chí bàn giao**

| Giao diện · CNM | Máy chủ và dữ liệu · CNM-be |
| --- | --- |
| **21–23/12** · `FE-DH-1`<br>Dựng trang `/san-pham/:slug` với bộ ảnh phóng to, mô tả, thông số, hãng, xe liên quan và lựa chọn cấu hình. | **21–23/12** · `BE-DH-1`<br>Ánh xạ mẫu xe, SKU, ảnh và thông số JSON. Thêm cờ nổi bật. Cung cấp API chi tiết, liên quan và dữ liệu thử gồm cả phụ kiện. |
| **24–25/12** · `FE-DH-2`<br>Làm màn hình quản trị mẫu xe và biến thể. Cho sửa giá, màu, khung, bánh, trạng thái bán. Tách chỉnh tồn sang màn hình kho. | **24–25/12** · `BE-DH-2`<br>Làm `/admin/products` và API biến thể. Kiểm mã SKU, tổ hợp duy nhất, giá, quan hệ và lịch sử bán trước khi xóa hoặc ngừng bán. |
| **25–29/12** · `FE-DH-6`<br>Phân biệt nhập, điều chỉnh, giữ và trả theo đơn trong lịch sử. Quản trị viên chỉ thao tác nhập và điều chỉnh trực tiếp. | **24–25/12** · `BE-DH-6`<br>Giao `ghiBienDong` cho Công Huy. Kiểm loại thay đổi, số trước, số thay đổi và số sau. Ghi cùng giao dịch với đơn, tránh cộng hoặc trừ tồn lần thứ hai. |
| **26–28/12** · `FE-DH-3`<br>Đổi màu hoặc cỡ phải đổi đúng ảnh, giá, tồn và lượng tối đa. Ghép nút mua của Công Huy và đánh giá của Châu. Cho tải nhiều ảnh, chọn ảnh chính, sắp xếp, xóa. | **26–28/12** · `BE-DH-3`<br>Kiểm loại, dung lượng và quan hệ ảnh với mẫu, SKU. Chỉ cho một ảnh chính trong mỗi phạm vi. Báo Khang khi đổi thông số cần cập nhật nguồn. |
| **29/12** · `FE-DH-4`<br>Làm màn hình tìm SKU, lọc hàng sắp hết, nhập và điều chỉnh có lý do, xem lịch sử theo mã đơn. | **29/12** · `BE-DH-4`<br>Làm `/admin/inventory` và lịch sử biến động. Khóa dòng, chặn tồn âm, lưu người thao tác và lý do. |
| **30/12** · `FE-DH-5`<br>Cùng Công Huy chạy đặt và hủy trên hai tab. Chụp màn hình số tồn và các dòng sổ liên quan. | **30/12** · `BE-DH-5`<br>Thử cạnh tranh chiếc cuối, đơn nhiều dòng và lỗi ghi lịch sử. Đối chiếu số dư với tổng biến động, bảo đảm giao dịch lỗi được hoàn tác. |

**Bàn giao** — 21–23/12 giao dữ liệu xe cho Huỳnh, Công Huy, Châu và Khang. Chậm nhất 25/12 giao hàm ghi sổ cho Công Huy, bảng cỡ có nguồn cho Khang và cùng Châu giữ riêng bộ câu hỏi kiểm định. 29–30/12 đối chiếu kho.

**Khi tự kiểm** — Chuyển từ SKU 101 còn hàng sang 102 hết hàng phải đổi giá và khóa nút mua. Hủy cùng đơn hai lần chỉ trả kho một lần. Lưu ảnh theo SKU và bảng số lượng trước, thay đổi, sau cho từng mã đơn.

**Các dòng cần đối chiếu** — `K06-01–K06-11`, `K06-13`, `A06-01–A06-11`, `A07-01–A07-10`, `A08-01–A08-06`, `A09-01–A09-08`, `H03-10`.

<a id="ch"></a>

## 4. Trần Công Huy · Giỏ hàng, đặt hàng, đơn hàng và giữ tồn

[Phiếu FE CH](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/tran-cong-huy.md#hien-tai) · [Phiếu BE CH](bao-cao/tran-cong-huy.md#hien-tai)

- **FE** — Đã đặt đơn từ giỏ. Còn lỗi khôi phục khi đổi tài khoản và nút thanh toán khi thiếu cấu hình.
- **BE** — Đã tạo, tra, hủy và mua lại qua API. Cần thống nhất sổ kho và bổ sung thư chuyển trạng thái.
- **Buổi tới** — Sửa khôi phục đơn cùng Minh Huy, nối nút thanh toán cùng Quốc. Đối soát kho với Đức Huy và sự kiện thư với Châu.

**Bằng chứng cần bổ sung** · A lấy lại đúng một đơn, B không thấy gợi ý. Admin đọc cùng mã. Hủy lặp chỉ hoàn kho và phát thư một lần. **Mốc phối hợp dự kiến** · 30/12 · đơn, 02/01 · thư.

**Kế hoạch và tiêu chí bàn giao**

| Giao diện · CNM | Máy chủ và dữ liệu · CNM-be |
| --- | --- |
| **21–24/12** · `FE-CH-1`<br>Làm nút thêm giỏ và mua ngay. Cho sửa số lượng, chọn một phần hoặc tất cả, xóa có xác nhận, tính tổng phần chọn và báo thay đổi giá. | **21–24/12** · `BE-CH-1`<br>Làm `/cart` và các dòng giỏ. Kiểm đúng chủ, một giỏ mỗi tài khoản, gộp cùng SKU, số lượng dương. Cung cấp đơn mẫu cho Quốc. |
| **25–30/12** · `FE-CH-6`<br>Lưu mã của lần đặt theo tài khoản. Khi mất phản hồi, tìm lại đơn theo mã. Nếu đổi nội dung, yêu cầu xác nhận báo giá mới. | **24–30/12** · `BE-CH-6`<br>Viết `giuHang`, `traHang`, `/orders/lookup`. Khóa SKU theo ID tăng dần, kiểm lại giá và số lượng. Gọi `ghiBienDong` của Đức Huy trong cùng giao dịch. |
| **25–26/12** · `FE-CH-2`<br>Ghép địa chỉ của Châu, ghi chú, phí giao, tổng tiền và thời hạn báo giá. Chặn bấm lặp, giao mã đơn cho Quốc. | **25–26/12** · `BE-CH-2`<br>Tạo `/checkout/quote`, `/orders`. Tính lại tiền, lưu thông tin xe và giá lúc mua, giữ hàng và bỏ đúng dòng đã chọn. Cùng khóa và nội dung trả đơn cũ. |
| **27–28/12** · `FE-CH-3`<br>Ghép nút mua vào trang xe. Mua ngay giữ nguyên giỏ cũ. Khi giá đổi hoặc báo giá hết hạn, cho khách xác nhận lại. | **27–28/12** · `BE-CH-3`<br>Giao `xacNhanDaThu` cho Quốc, kiểm quyền truy cập đơn và lưu lịch sử. Chỉ phát sự kiện sau khi giao dịch thành công. |
| **29–30/12** · `FE-CH-4`<br>Cho khách tìm, xem tiến trình, hủy có lý do và mua lại. Làm màn quản trị lọc ngày, trạng thái đơn, tiền và thao tác hợp lệ. | **29–30/12** · `BE-CH-4`<br>Làm `/orders/{ma}` và chuyển bước quản trị. Đối soát với Quốc trước khi hủy quá hạn, trả tồn một lần, đề nghị hoàn nếu đã thu. Tính giá mới khi mua lại. |
| **30/12** · `FE-CH-5`<br>Hiện trạng thái từ máy chủ khi xử lý ở nhiều tab. Báo cần tải lại nếu đơn đã thay đổi. | **30/12** · `BE-CH-5`<br>Thử sự kiện thanh toán đến khi đơn hết hạn. Khóa và đọc lại đơn sau đối soát, trả lỗi 409 khi xung đột. Không giữ khóa MySQL trong lúc gọi Stripe. |

**Bàn giao** — 21/12 giao đơn mẫu cho Quốc. 25–26/12 giao đơn đặt thật trong môi trường thử. Trước 29/12 giao lịch sử và trạng thái cho Minh Huy, Huỳnh, Châu và hàm `traDonCuaToi` cho Khang.

**Khi tự kiểm** — Hai khách đặt cùng chiếc cuối qua hai kết nối MySQL, chỉ một người thành công. Ngắt mạng sau khi lưu đơn rồi thử lại phải ra đơn cũ. Đơn có một dòng thiếu hàng phải giữ nguyên giỏ và kho. Lưu mã đơn, số dư, lịch sử và phản hồi API.

**Các dòng cần đối chiếu** — `K06-14–K06-15`, `K07-01–K07-09`, `K08-01–K08-02`, `K08-04–K08-09`, `K10-01–K10-08`, `A10-01–A10-12`, `H03-01–H03-06`, `H03-08–H03-09`.

<a id="nc"></a>

## 5. Trương Ngọc Châu · Hồ sơ, địa chỉ, đánh giá, thư và PDF

[Phiếu FE NC](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/truong-ngoc-chau.md#hien-tai) · [Phiếu BE NC](bao-cao/truong-ngoc-chau.md#hien-tai)

- **FE** — Địa chỉ dùng được khi đặt hàng. Hồ sơ, đánh giá và lịch sử thư còn dữ liệu mẫu hoặc thiếu giao diện.
- **BE** — Địa chỉ đã dùng trong đơn. Còn API hồ sơ, đánh giá và tra cứu từng lần gửi thư.
- **Buổi tới** — Dùng địa chỉ thật với Công Huy. Nhận mã sự kiện từ Minh Huy, Công Huy và Quốc để kiểm tra nhật ký cùng Khang.

**Bằng chứng cần bổ sung** · Mỗi dòng đã giao chỉ được đánh giá một lần. Có kết quả từng lần gửi và PDF mở được. **Mốc phối hợp dự kiến** · 31/12 · bản thảo, 02/01 · thư.

**Kế hoạch và tiêu chí bàn giao**

| Giao diện · CNM | Máy chủ và dữ liệu · CNM-be |
| --- | --- |
| **21–23/12** · `FE-NC-1`<br>Làm sổ địa chỉ thêm, sửa, xóa, đặt mặc định, hiển thị lỗi và chọn ngay địa chỉ vừa thêm tại bước đặt hàng. | **20–23/12** · `BE-NC-1`<br>Làm `/me/addresses`, kiểm đúng chủ, chỉ một địa chỉ mặc định. Trả ID cho bước đặt hàng. Thử gửi một thư qua Mailtrap trước 22/12. |
| **24–26/12** · `FE-NC-2`<br>Làm hồ sơ khách và quản trị, xem trước ảnh đại diện, cập nhật menu. Gắn phần đổi mật khẩu, liên kết mạng xã hội của Minh Huy. | **24–26/12** · `BE-NC-2`<br>Làm `/me`, `/me/avatar`. Giới hạn trường cho sửa, chặn đổi vai trò, kiểm ảnh. Mở rộng nhật ký thư và soạn thư xác minh, đặt lại mật khẩu. |
| **25–29/12** · `FE-NC-6`<br>Nhóm các lần gửi theo mã sự kiện, hiển thị đang chờ thử lại, đã dừng hay cần xác minh. | **25–29/12** · `BE-NC-6`<br>Dùng lại `SmtpMailEventSender` đã ghép. Đối chiếu kết quả từng lần, loại lỗi và quyết định thử lại của bộ điều phối. Chuẩn bị câu hỏi thường gặp đã duyệt cho Khang. |
| **27–28/12** · `FE-NC-3`<br>Giao khối đánh giá cho trang xe, hiển thị trung bình, số sao và lọc. Kiểm lại địa chỉ ở trang đặt hàng. | **27–29/12** · `BE-NC-3`<br>Liên kết đánh giá với đúng dòng mua, người mua và trạng thái đã giao. Làm API điểm trung bình, lọc và lịch sử. Giới hạn nhật ký thư cho quản trị. |
| **29–30/12** · `FE-NC-4`<br>Cho khách đánh giá mỗi dòng đã giao một lần. Cho quản trị viên lọc đánh giá và xem lịch sử gửi thư, lỗi đã che dữ liệu. | **30/12** · `BE-NC-4`<br>Kiểm 1–5 sao và khóa duy nhất theo dòng mua. Hoàn thiện `/admin/reviews`, đối chiếu nhật ký `/admin/mail-logs` đã bàn giao ngày 29/12. Chốt sự kiện gửi thư đơn hàng và thanh toán. |
| **31/12–02/01** · `FE-NC-5`<br>Đối chiếu thư với trạng thái trên màn hình. Gom ảnh, chú thích và phân biệt ảnh mô phỏng với kết quả chạy thử. | **31/12–02/01** · `BE-NC-5`<br>Kiểm tám loại thư trong Mailtrap gồm xác thực, đặt lại mật khẩu, thanh toán, xác nhận đơn, đang giao, đã giao, hủy và hoàn. Rà sơ đồ DB trong PDF theo migration thực tế. |

**Bàn giao** — 23/12 giao địa chỉ cho Công Huy, 24/12 giao hồ sơ quản trị cho Minh Huy. 25/12 cùng Đức Huy giữ riêng 20 câu kiểm định. Trước 28/12 giao khối đánh giá. Bàn giao nhật ký email A14 ngày 29/12. Gom chương của nhóm ngày 31/12 và chốt PDF cùng Khang ngày 07/01.

**Khi tự kiểm** — Thử đổi địa chỉ mặc định đồng thời, đánh giá đơn người khác và gửi lại cùng đánh giá. Đối chiếu một email lỗi rồi thành công với hai lượt ghi nhận. Lưu ảnh hộp thư thử, nhật ký đã ẩn thông tin và bản PDF mở được.

**Các dòng cần đối chiếu** — `K02-01–K02-03`, `K03-01–K03-05`, `K06-12`, `K08-03`, `K11-01–K11-06`, `A01-04`, `A12-01–A12-06`, `A14-01–A14-05`, `H01-01–H01-09`.

<a id="dq"></a>

## 6. Lê Duy Quốc · Thanh toán Stripe, đối soát và hoàn tiền

[Phiếu FE DQ](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/le-duy-quoc.md#hien-tai) · [Phiếu BE DQ](bao-cao/le-duy-quoc.md#hien-tai)

- **FE** — Trang thanh toán và quản trị mở được. Cần thống nhất điều kiện hiện nút và thử lại luồng Stripe Sandbox.
- **BE** — Có API thanh toán, đối soát và webhook. Cần kiểm tra lại thu, hoàn và phát lại sự kiện trên đơn mới.
- **Buổi tới** — Cùng Công Huy thống nhất chế độ thanh toán. Giao một đơn thu và hoàn cho Huỳnh đối soát và Châu kiểm tra thư.

**Bằng chứng cần bổ sung** · Mở thanh toán được khi bỏ biến cấu hình. Một thu, một hoàn, phát lại không đổi số tiền. **Mốc phối hợp dự kiến** · 30/12 · thu và hoàn.

**Kế hoạch và tiêu chí bàn giao**

| Giao diện · CNM | Máy chủ và dữ liệu · CNM-be |
| --- | --- |
| **21–22/12** · `FE-DQ-1`<br>Tạo nút chuyển đến Stripe Checkout và trang quay về. Chặn bấm lặp, chỉ dùng URL phiên từ backend. React không thu dữ liệu thẻ. | **21–22/12** · `BE-DQ-1`<br>Thử Stripe ở chế độ kiểm thử. Ánh xạ giao dịch và sự kiện webhook, viết migration `yeu_cau_hoan_tien` và ràng buộc chống hoàn trùng. |
| **25–27/12** · `FE-DQ-2`<br>Nối đơn thật, hiển thị chờ và kiểm tra trạng thái có giới hạn. Khi đóng tab rồi mở lại, tải kết quả theo mã đơn. | **25–27/12** · `BE-DQ-2`<br>Kiểm chủ, hạn, tiền và VND trước khi mở phiên. Dùng lại phiên hợp lệ. Xác minh chữ ký webhook, lưu sự kiện rồi đối chiếu đơn và khoản thu trước khi báo Công Huy. |
| **27/12–02/01** · `FE-DQ-6`<br>Hiển thị thời điểm cập nhật, kết quả tại shop và kết quả Stripe cạnh nhau. Khi quay lại tab, đọc trạng thái mới trước khi cho thanh toán hoặc hoàn. | **27/12–02/01** · `BE-DQ-6`<br>Phân biệt sự kiện trùng với nhiều sự kiện của cùng lần thu. Phục hồi tác vụ bị gián đoạn sau khi đã lưu. Báo Công Huy và Châu đúng một lần khi có kết luận. |
| **28–30/12** · `FE-DQ-3`<br>Hiển thị thất bại, hết hạn, nút thử lại hợp lệ, các lần trả và tiến độ hoàn. Trạng thái thành công phải đến từ backend. | **28–30/12** · `BE-DQ-3`<br>Xử lý sự kiện trễ, ngược thứ tự và tiền đến sau hủy. Đưa trường hợp lệch vào đối soát. Giữ nguyên giao dịch đã chốt và để Công Huy xử lý tồn. |
| **31/12–02/01** · `FE-DQ-4`<br>Cho quản trị tìm theo mã Stripe, xem lịch sử, so chênh lệch và xác nhận hoàn toàn bộ có lý do. | **31/12–02/01** · `BE-DQ-4`<br>Làm `/admin/payments`, đối soát và hoàn toàn bộ với khóa chống lặp. Lưu mã hoàn, theo dõi chờ hoặc lỗi, chỉ phát sự kiện sau khi ghi thành công. |
| **02/01** · `FE-DQ-5`<br>Làm bảng sự kiện webhook, lỗi đã lược dữ liệu, nút xử lý lại đúng quyền và trạng thái. | **02/01** · `BE-DQ-5`<br>Làm `/admin/webhooks`. Chỉ xử lý lại sự kiện hợp lệ, ghi người yêu cầu và số lượt. Quét sự kiện chờ, bàn giao dữ liệu thu và hoàn theo ngày cho Huỳnh. |

**Bàn giao** — 22/12 giao trạng thái mẫu cho Công Huy. 27/12 ghép xác nhận thu. Trước 30/12 giao dữ liệu và sự kiện mẫu cho Huỳnh, Châu. 02/01 kiểm lại số liệu hoàn và màn quản trị.

**Khi tự kiểm** — Mở trực tiếp URL thành công khi chưa trả phải vẫn hiện chờ. Thử chữ ký sai, hai sự kiện cho một khoản thu và hai tab cùng yêu cầu hoàn. Chỉ một lần thu, một lần hoàn hợp lệ. Lưu mã giao dịch thử và diễn biến trước, sau đã che dữ liệu.

**Các dòng cần đối chiếu** — `K09-01–K09-08`, `A11-01–A11-11`, `H02-01–H02-08`, `H03-07`.

<a id="tk"></a>

## 7. Trần Văn Thọ Khang · Chatbot RAG, tích hợp và đóng gói

[Phiếu FE TK](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/tran-van-tho-khang.md#hien-tai) · [Phiếu BE TK](bao-cao/tran-van-tho-khang.md#hien-tai)

- **FE** — Đã có giao diện tư vấn mẫu. Chưa nối phiên, tin nhắn, trả lời có nguồn và tiếp quản thật.
- **BE** — Đã lưu được tin khách và lập chỉ mục nháp. Chưa có nguồn công khai, câu trả lời thật, tiếp quản và worker thường trực.
- **Buổi tới** — Chốt bộ lọc với Huỳnh, dữ liệu xe với Đức Huy, nguồn được duyệt với Châu và cách chạy hàng đợi với Minh Huy.

**Bằng chứng cần bổ sung** · Hàng đợi chạy tự động, tư vấn có nguồn, nhân viên nhận được phiên, B04 có kết quả độc lập. **Mốc phối hợp dự kiến** · 31/12 · tích hợp, 04/01 · B04.

**Kế hoạch và tiêu chí bàn giao**

| Giao diện · CNM | Máy chủ và dữ liệu · CNM-be |
| --- | --- |
| **20–22/12** · `FE-TK-1`<br>Vẽ luồng hỏi xe, hỏi lại và chuyển cho nhân viên. Dựng cửa sổ chat dùng được bằng bàn phím, có nút đóng và trạng thái chờ. | **19–22/12** · `BE-TK-1`<br>Kiểm 23 bảng nền và migration, thử FULLTEXT và độ tương đồng cosine trên JSON. Dùng dữ liệu giả để thử tạo vector và sinh câu trả lời. Kiểm hạn mức và cách tắt dịch vụ. |
| **25–28/12** · `FE-TK-2`<br>Tạo phiên, tải lịch sử theo trang, giữ thứ tự tin và dùng mã chống gửi lặp. Đổi người phải xóa dữ liệu phiên cũ. Ghép cửa sổ chat vào khung của Huỳnh. | **23–26/12** · `BE-TK-2`<br>Bổ sung trường cho phiên và tin nhắn. Ánh xạ hai bảng RAG, kiểm quyền chủ phiên. Duyệt và thay phiên bản nguồn, gắn bảng cỡ đúng mẫu xe. |
| **27/12–04/01** · `FE-TK-6`<br>Hiển thị các tiêu chí đang hiểu, cho sửa từng tiêu chí. Bỏ phản hồi đến muộn khi đổi phiên. Đo từ lúc gửi đến thông tin hữu ích đầu tiên và kết quả đầy đủ. | **25/12–04/01** · `BE-TK-6`<br>Giữ tiêu chí qua nhiều lượt. Gọi `ProductCatalog::candidateVariants` của Huỳnh. Kết hợp từ khóa và ngữ nghĩa, lọc nguồn, giới hạn thời gian từng bước. Ghi lại cấu hình, độ trễ, chi phí và số lần phải trả lời rút gọn. |
| **29–30/12** · `FE-TK-3`<br>Hiện thẻ đúng SKU, giá VND, liên kết xe và nguồn. Nếu thiếu bảng cỡ thì hỏi lại. Khi tra đơn, yêu cầu đăng nhập và dẫn tới đúng đơn. | **27–30/12** · `BE-TK-3`<br>Tra đơn, giá và tồn trực tiếp từ dữ liệu shop. Với câu tư vấn, chuẩn hóa ngân sách, chiều cao, tìm tài liệu đã duyệt rồi sinh câu trả lời. Xác minh nguồn, giá, tồn và mã xe trước khi trả. |
| **31/12–02/01** · `FE-TK-4`<br>Làm yêu cầu nhân viên, danh sách phiên quản trị, nhận chat, trả lời, đóng phiên. Dừng bot khi người thật tiếp quản. Cho thử lại nếu quá thời gian. | **31/12–02/01** · `BE-TK-4`<br>Làm `/chat/sessions` và `/admin/chat/sessions`. Kiểm quyền, chặn lượt trùng, giới hạn tần suất và trả lời dự phòng nếu dịch vụ ngoài gặp lỗi. |
| **03–06/01** · `FE-TK-5`<br>Thử toàn luồng với hai tài khoản và khách vãng lai trên máy mới. Lưu phiên bản FE ghép được với BE, video và giới hạn thực tế gửi Châu. | **25/12–07/01** · `BE-TK-5`<br>Ngày 25/12 chốt 20 câu phát triển. Đức Huy và Châu giữ riêng 20 câu kiểm định. 04/01 công bố kết quả. Cùng Châu kiểm hai mã commit, PDF, nguồn tài sản và cách dựng trước khi bàn giao. |

**Bàn giao** — 20/12 xác nhận B01, 24/12 cùng Minh Huy kiểm B03. 25/12 nhận bảng cỡ và câu hỏi thường gặp. 27/12 đối chiếu kết quả lọc với Huỳnh. 31/12 thử chuyển nhân viên với Châu. 04/01 giao báo cáo B04. 07/01 kiểm bộ nộp B06.

**Khi tự kiểm** — Khách A không đọc được đơn của B. Luồng tra đơn không gửi dữ liệu cho mô hình. Thử nguồn bị thu hồi, hết hàng, đổi phiên, hỏi nối tiếp và dịch vụ quá hạn. Lưu kết quả từng câu, số lỗi và video chuyển nhân viên.

**Các dòng cần đối chiếu** — `K12-01–K12-11`, `A13-01–A13-05`.

### Chỉ tiêu cần đo cho chatbot

Theo [kế hoạch kiểm thử RAG](06-chatbot-rag.md), ít nhất 90% câu cần truy hồi phải có nguồn đúng trong bốn đoạn được chọn. Mục tiêu trả lời đúng mục đích từ 90%, nhận định có căn cứ từ 95%. Tất cả ca bắt buộc về quyền, SKU, giá, tồn và phạm vi nguồn phải đạt.

Ít nhất 95% lượt tra đơn, giá hoặc tồn phải hoàn tất trong 1 giây. Mốc tương ứng cho tư vấn tổng hợp là 5 giây. Tỷ lệ dùng phương án dự phòng khi hệ thống hoạt động bình thường tối đa 5% mỗi luồng. Báo số mẫu và kết quả đo thực tế cho từng luồng.

## Bàn giao chung và báo cáo

| Mốc | Kết quả nhóm phải kiểm tra |
| --- | --- |
| 19–22/12 | Khang xác nhận hạn, giờ, người đại diện và phạm vi quản trị. Mỗi người báo giờ có thể làm và phần đang chờ. Huỳnh và Minh Huy thử kết nối React với Laravel. Minh Huy thử Google và Facebook, Châu thử Mailtrap, Quốc thử Stripe, Khang thử dịch vụ chatbot. |
| 24–26/12 | Minh Huy và Khang thử trên DB mới, kiểm ràng buộc và dữ liệu mẫu. Nhóm phải tạo được đơn từ giao diện, giữ kho đúng và mở phiên Stripe thử nghiệm. |
| 27–30/12 | Chạy từ tìm xe tới thanh toán, giao, đánh giá, hủy và trả kho. Chụp dữ liệu trước và sau khi thử hai khách mua chiếc cuối. |
| 31/12 | Mỗi người gửi Châu bản thảo chương cá nhân, ghi rõ phần mô phỏng. Demo lần đầu và lưu hai mã commit chạy cùng nhau. |
| 02–04/01 | 02/01 đối chiếu 259 yêu cầu và sáu mục B01–B06. Ghi người xử lý, hạn và lỗi cho mục chưa đạt. 03/01 đổi người và máy kiểm. 04/01 kiểm lại tiền, tồn, quyền và kết quả đo chatbot. |
| 05–07/01 | 05/01 chốt minh chứng của 14 phiếu và dựng thử từ hai bản sao mới. 06/01 duyệt chéo, tổng duyệt và kiểm nguồn tài sản (B05). Trước 18 giờ ngày 07/01, Khang và Châu chuẩn bị bộ nộp B06 để người đại diện nộp khi được phép. |
| 08–10/01 | Ảnh giao bài ghi 08/01, giờ và kênh nộp cần xác nhận. Kiểm biên nhận và quyền truy cập. Ngày 09–10/01 dành cho phản hồi, sao lưu và tập bảo vệ. |

**Sau mỗi việc**, thêm một dòng vào mục “Báo cáo cá nhân” trong đúng phiếu FE hoặc BE, giữ lịch sử cũ. Ghi ngày, mã nhiệm vụ, mã yêu cầu, tệp đã sửa, liên kết PR hoặc mã commit, phiên bản ghép với repo kia, kết quả thực tế, minh chứng và phần còn vướng. Ghi rõ ca nào chưa chạy. Cập nhật nhật ký kiểm thử T1–T4 ở từng phiếu.

- **FE** đính kèm đường dẫn màn hình, trình duyệt, kích thước, ảnh hoặc video và kết quả kiểm tra bản dựng.
- **BE** ghi API, quyền truy cập, migration, lệnh kiểm thử, phản hồi và dữ liệu trước/sau đã che thông tin riêng. Không đưa mật khẩu, khóa, nội dung `.env` hay dữ liệu khách thật vào báo cáo.
- **Người duyệt** chạy lại ít nhất một ca thành công và một ca bị từ chối. Sau khi xác minh, cập nhật [bảng kiểm](07-bang-kiem-yeu-cau.md) và gắn liên kết minh chứng. Nếu công việc chỉ ảnh hưởng một bên, ghi lý do ở phiếu bên kia và dẫn PR liên quan.

[Quy ước nhánh và commit](09-quy-uoc-git.md) dùng tên nhánh làm tiền tố thông điệp. Ví dụ với phần tìm kiếm của Huỳnh.

```text
featurefe/nguyenhuynh-timkiem: Giữ bộ lọc khi quay lại danh sách xe
featurebe/nguyenhuynh-timkiem: Lọc giá và màu trên cùng một biến thể
```
