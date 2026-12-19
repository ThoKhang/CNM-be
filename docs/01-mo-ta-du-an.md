# Mô tả dự án · Shop xe đạp

[Thư mục tài liệu](README.md) · Nhóm 7ae · Bản kế hoạch ngày 19/12/2026

## 1. Sản phẩm nhóm muốn xây

Một cửa hàng trực tuyến giúp người mua chọn đúng xe đạp hoặc phụ kiện, thấy giá của cấu hình còn hàng, trả tiền trực tuyến và theo dõi đơn. Với cửa hàng, một giao dịch phải truy ngược được người đặt, cấu hình, số lượng, giá đã bán, biến động tồn và lần thanh toán. Trợ lý trả lời bằng tiếng Việt, chỉ dẫn nguồn và có đường chuyển cho con người.

**Ví dụ xuyên suốt**. An đi học, ngân sách tối đa 7 triệu đồng. An hỏi trợ lý, đọc lý do gợi ý, mở một mẫu xe, chọn màu đen, khung M, bánh 27.5. Cùng mẫu có thể có khung L đắt hơn. An mua đúng biến thể M, nhận thư xác nhận rồi theo dõi giao hàng. Khi cửa hàng chỉnh giá ngày hôm sau, đơn cũ của An vẫn giữ nguyên số tiền. Tên An, cấu hình, số tiền và dữ liệu minh họa trong bộ này đều là giả lập.

**Nhóm đã chốt đề tài website bán xe đạp và phụ kiện.** Từng xe bán theo cấu hình màu, khung, bánh và mã SKU. Phụ kiện có thể không áp dụng kích cỡ khung hoặc bánh. [Báo cáo hiện trạng](02-danh-gia-hien-trang.md) nêu phần còn thiếu, còn [bảng kiểm](07-bang-kiem-yeu-cau.md) theo dõi từng yêu cầu.

## 2. Người sử dụng và giới hạn quyền

| Vai trò | Công việc chính | Ranh giới |
| --- | --- | --- |
| Khách vãng lai | Duyệt, lọc, đọc đánh giá, hỏi tư vấn, xem các tin trong phiên của mình | Yêu cầu đăng nhập trước khi lưu giỏ, đặt hàng hoặc tra đơn. Giữ đường dẫn và lựa chọn SKU để quay lại |
| Khách hàng có tài khoản | Hồ sơ, địa chỉ, giỏ cá nhân, thanh toán, theo dõi đơn, nhận mail, đánh giá, xem lại hội thoại | Chỉ thao tác trên dữ liệu thuộc mình. Không được chọn vai trò khi đăng ký |
| Quản trị viên | Dữ liệu bán hàng, kho, tài khoản, xử lý đơn, giao dịch, thống kê, xem đánh giá, lịch sử mail và hỗ trợ khách | Kiểm quyền ở từng API. Thao tác nhạy cảm lưu người thực hiện, thời điểm và lý do |
| Tác vụ hệ thống | Hết hạn, nhận sự kiện Stripe, gửi thư, lập chỉ mục kiến thức, kiểm tra lại lỗi | Thực hiện đúng một thay đổi nghiệp vụ cho mỗi sự kiện hợp lệ dù nhận nhiều lần |

## 3. Hành trình người mua

| Mã | Màn hình và hành vi cần có | Điều kiện chấp nhận chính |
| --- | --- | --- |
| K01 | Đăng ký, đăng nhập username hoặc email và mật khẩu, Google, Facebook, thoát, xác thực, gửi lại, quên, đặt lại và đổi mật khẩu | Thông báo hết hạn rõ ràng. Không tự liên kết tài khoản chỉ vì trùng email |
| K02–03 | Hồ sơ, ảnh đại diện, liên kết hoặc gỡ mạng xã hội, danh sách địa chỉ, thêm, sửa, xóa, đặt mặc định | Có cách đăng nhập còn hoạt động sau khi gỡ. Mỗi người có tối đa một địa chỉ mặc định |
| K04 | Banner, danh mục, hãng, hàng mới, nổi bật, bán chạy và theo danh mục | Mẫu ngừng bán và nhánh bị ẩn biến mất khỏi các khu vực công khai |
| K05 | Từ khóa, danh mục, hãng, giá, màu, khung, bánh, trạng thái kho, sắp xếp theo giá hoặc mới nhất, phân trang | Có ít nhất một biến thể đáp ứng đồng thời các điều kiện. Không lấy màu của SKU A và giá của SKU B |
| K06 | Ảnh chung và riêng có phóng to, mô tả, thông số, hãng, lựa chọn cấu hình, giá, số lượng, nhận xét, sản phẩm liên quan | Không thể chọn tổ hợp không bán. Nút thêm giỏ và mua ngay dùng đúng mã biến thể |
| K07–08 | Gộp dòng cùng SKU, tăng giảm, bỏ dòng, xóa hết, chọn một số hoặc tất cả, thêm địa chỉ khi đặt, ghi chú, xem phí và xác nhận | Máy chủ báo lại giá và tồn. Đơn chỉ gồm các dòng đã chọn. Mua ngay không xóa giỏ |
| K09 | Chuyển sang Stripe Checkout thử nghiệm, chờ kết quả, xem thành công, thất bại, hết hạn, thử lại và theo dõi hoàn tiền | Trang kết quả đọc trạng thái từ Laravel. Mở URL thành công không tự xác nhận đã thu |
| K10 | Danh sách, tìm kiếm, lọc trạng thái, chi tiết, thời gian xử lý, theo dõi, hủy hợp lệ, mua lại | Mua lại lấy giá và tồn hiện tại. Đơn cũ giữ bản chụp |
| K11 | Điểm trung bình, lọc sao, nội dung nhận xét, lịch sử cá nhân | Đúng chủ đơn đã giao được đánh giá 1–5 sao, mỗi dòng mua một lần |
| K12 | Phiên mới, lịch sử, tìm và gợi ý xe theo mục đích, giá, chiều cao, hỏi chính sách, tra đơn và chuyển nhân viên | Có nguồn cho nội dung tư vấn. Thiếu bảng size của mẫu thì hỏi thêm hoặc chuyển người thật |

Mỗi trang có trạng thái đang tải, trống, lỗi có thể thử lại, mất phiên và dữ liệu hợp lệ. Các biểu mẫu giữ dữ liệu hợp lệ khi gặp lỗi, chỉ rõ trường cần sửa. Kiểm tra bàn phím, nhãn nhập, tiêu điểm, độ tương phản và bố cục ở 360 px, 768 px, 1280 px. Nút thanh toán có thông báo tiến trình và chống bấm lặp.

## 4. Công việc của cửa hàng

| Mã | Chức năng | Quy tắc kiểm tra |
| --- | --- | --- |
| A01, A03 | Đăng nhập quản trị, hồ sơ, đổi mật khẩu, tìm người dùng, lọc vai trò và trạng thái, chi tiết, khóa, mở và xem lịch sử đơn | Đề xuất bổ sung tạo, cập nhật, vô hiệu hóa tài khoản để đáp ứng CRUD trong ảnh. Không xóa lịch sử giao dịch hay khóa quản trị cuối |
| A02 | Lọc theo ngày, biểu đồ doanh thu và đơn, số khách, sản phẩm, lượng bán, top bán, tồn thấp, hết hàng, danh sách chờ xử lý | Hiển thị kỳ tính, đơn vị, trạng thái được tính. Không cộng mọi lần thử trả tiền |
| A04–05 | Cây danh mục và hãng có logo, thêm, xem, sửa, tìm, ẩn hiện, xóa khi chưa liên kết | Không tạo chu trình, không xóa bản ghi có con hoặc sản phẩm |
| A06–08 | Dữ liệu mẫu xe, thông số, danh mục, hãng, giá cơ bản, SKU, màu, khung, bánh, giá bán, cờ bán, ảnh, sắp xếp và ảnh chính | Mã SKU duy nhất. Ảnh gắn vào đúng mẫu. Chỉ xóa dữ liệu chưa được tham chiếu |
| A09 | Tìm SKU, xem còn, gần hết, hết, nhập, điều chỉnh và lịch sử giữ, trả kho | Điều chỉnh có lý do. Số sau bằng số trước cộng biến động và không âm |
| A10 | Tìm, lọc ngày và trạng thái đơn, tiền, chi tiết, xác nhận, giao, hoàn tất, hủy có lý do và lịch sử | Kiểm tra bước chuyển trên máy chủ, không bỏ cóc |
| A11 | Tìm giao dịch Stripe, xem lần thử, lọc, đối soát, cảnh báo bất thường, hoàn toàn phần, xem và xử lý lại webhook lỗi | Hiển thị kết quả thật của lần hoàn. Có bản ghi cho sự kiện trùng, lệch tiền hay đến muộn |
| A12–14 | Tìm, lọc đánh giá theo sản phẩm, sao, ngày. Xem và trả lời hội thoại. Xem mail theo mẫu, kết quả và nguyên nhân lỗi | Không tự chỉnh lời nhận xét. Tạm dừng bot khi có nhân viên. Che thông tin riêng trong log |

## 5. Thiết kế hệ thống

```mermaid
flowchart LR
    C[Khách] --> FE[ReactJS / CNM]
    A[Quản trị] --> FE
    FE -->|JSON và cookie phiên| API[Laravel / CNM-be]
    API --> DB[(MySQL · InnoDB)]
    API --> O[Google và Facebook]
    API --> S[Stripe Checkout]
    S -->|Webhook có chữ ký| API
    API --> Q[Hàng đợi Laravel]
    Q --> M[Mailtrap Sandbox]
    Q --> DB
    SC[Lịch chạy] --> API
    API --> R[Dịch vụ tư vấn]
    R --> DB
    R --> L[Embedding và mô hình sinh]
```

Dùng một ứng dụng Laravel với các mô-đun tài khoản, danh mục, kho, đơn, thanh toán, thông báo và tư vấn. React chỉ gọi API và mở luồng được máy chủ cấp. Dùng MySQL làm nơi lưu dữ liệu nghiệp vụ, hàng đợi lúc đầu có thể dùng cùng máy chủ DB. Không đưa mật khẩu DB hoặc khóa nhà cung cấp vào bản build trình duyệt.

### Dữ liệu MySQL của shop xe đạp

| Nhóm | Bảng tham chiếu theo bản SQL 21 bảng | Quan hệ quan trọng |
| --- | --- | --- |
| Tài khoản | `nguoi_dung`, `tai_khoan_mang_xa_hoi`, `dia_chi_nguoi_dung`, `ma_xac_thuc` | Một tài khoản có thể có nhiều loại liên kết, địa chỉ và mã dùng một lần |
| Hàng hóa | `danh_muc`, `thuong_hieu`, `san_pham`, `bien_the_san_pham`, `hinh_anh_san_pham` | Danh mục tự tham chiếu. Mẫu thuộc một hãng và một danh mục. Mỗi SKU là một cấu hình có giá và tồn |
| Mua sắm | `gio_hang`, `chi_tiet_gio_hang`, `don_hang`, `chi_tiet_don_hang`, `danh_gia` | Tối đa một giỏ mỗi người. Đơn có nhiều dòng. Một dòng được đánh giá tối đa một lần |
| Tiền và kiểm toán | `thanh_toan`, `su_kien_webhook_stripe`, `lich_su_trang_thai_don_hang`, `lich_su_ton_kho`, `lich_su_gui_mail` | Có thể thử trả nhiều lần. Chỉ một lần được chốt. Lưu sự kiện, lịch sử và người thao tác |
| Hỗ trợ | `phien_chat`, `tin_nhan_chat` | Phiên thuộc đúng một tài khoản hoặc một khách vãng lai. Tin có vai trò gửi và mảng gợi ý |

Trong repo BE, [01-shop.sql](../database/mysql/01-shop.sql) tạo 21 bảng nghiệp vụ với 27 khóa ngoại. [02-rag.sql](../database/mysql/02-rag.sql) thêm `nguon_tri_thuc` liên kết với mẫu xe và người duyệt, cùng `doan_tri_thuc` liên kết với nguồn. Tổng cộng có 23 bảng và 30 khóa ngoại. Phần hoàn tiền, các trường mở rộng và hạ tầng Laravel sẽ được bổ sung theo [đánh giá hiện trạng](02-danh-gia-hien-trang.md).

### Sơ đồ quan hệ của 23 bảng MySQL

Bốn sơ đồ chia 30 khóa ngoại thành các nhóm nhỏ để dễ đọc. Cùng một tên ở hai sơ đồ là cùng một bảng. Ký hiệu `||` là đúng một, `o|` là không hoặc một, `o{` là không hoặc nhiều. Sơ đồ phản ánh hai tệp SQL khởi tạo trong BE. Khi hoàn thành migration, nhóm cần cập nhật bản dùng trong PDF với phần hoàn tiền và các trường mới.

**Tài khoản, liên lạc và hỗ trợ**

```mermaid
erDiagram
    nguoi_dung ||--o{ tai_khoan_mang_xa_hoi : "lien ket"
    nguoi_dung ||--o{ dia_chi_nguoi_dung : "luu"
    nguoi_dung ||--o{ ma_xac_thuc : "yeu cau"
    nguoi_dung o|--o{ lich_su_gui_mail : "nhan thu"
    don_hang o|--o{ lich_su_gui_mail : "lien quan"
    nguoi_dung o|--o{ phien_chat : "so huu neu dang nhap"
    phien_chat ||--o{ tin_nhan_chat : "chua"
```

**Từ danh mục tới dòng mua**

```mermaid
erDiagram
    danh_muc o|--o{ danh_muc : "cha con"
    danh_muc ||--o{ san_pham : "phan loai"
    thuong_hieu ||--o{ san_pham : "cung cap"
    san_pham ||--o{ bien_the_san_pham : "co SKU"
    san_pham ||--o{ hinh_anh_san_pham : "co anh"
    bien_the_san_pham o|--o{ hinh_anh_san_pham : "anh rieng dung mau"
    nguoi_dung ||--o| gio_hang : "so huu"
    gio_hang ||--o{ chi_tiet_gio_hang : "chua"
    bien_the_san_pham ||--o{ chi_tiet_gio_hang : "duoc chon"
    nguoi_dung ||--o{ don_hang : "dat"
    don_hang ||--o{ chi_tiet_don_hang : "gom"
    bien_the_san_pham ||--o{ chi_tiet_don_hang : "duoc mua"
    chi_tiet_don_hang ||--o| danh_gia : "duoc nhan xet"
```

**Theo dõi tiền, trạng thái và kho**

```mermaid
erDiagram
    don_hang ||--o{ thanh_toan : "lan thu"
    thanh_toan o|--o{ su_kien_webhook_stripe : "doi soat"
    don_hang ||--o{ lich_su_trang_thai_don_hang : "chuyen buoc"
    nguoi_dung o|--o{ lich_su_trang_thai_don_hang : "thuc hien"
    bien_the_san_pham ||--o{ lich_su_ton_kho : "bien dong"
    don_hang o|--o{ lich_su_ton_kho : "giu hoac tra"
    nguoi_dung o|--o{ lich_su_ton_kho : "thao tac"
```

**Kho tư liệu của chatbot**

```mermaid
erDiagram
    nguoi_dung o|--o{ nguon_tri_thuc : "duyet phien ban"
    san_pham o|--o{ nguon_tri_thuc : "ap dung cho mau xe"
    nguon_tri_thuc ||--o{ doan_tri_thuc : "tach thanh doan"
```

Nguồn có thể chưa có người duyệt khi còn là bản nháp. Mô tả xe và bảng cỡ bắt buộc gắn mã mẫu. FAQ chung có thể để trống mã mẫu. Quy trình [duyệt và tìm nguồn](06-chatbot-rag.md) chỉ sử dụng phiên bản công khai còn hiệu lực.

Lược đồ cho phép tạo bản ghi cha trước dòng con. Tầng nghiệp vụ phải bảo đảm đơn đã lưu thành công có ít nhất một dòng, tổng dòng đúng với tạm tính và sự kiện Stripe chỉ cập nhật giao dịch sau khi đối soát.

## 6. Quy trình đặt và xử lý đơn

```mermaid
stateDiagram-v2
    [*] --> cho_thanh_toan
    cho_thanh_toan --> cho_xac_nhan: Da thu dung tien
    cho_xac_nhan --> da_xac_nhan: Admin xac nhan
    da_xac_nhan --> dang_giao: Ban giao
    dang_giao --> da_giao: Giao thanh cong
    cho_thanh_toan --> da_huy: Huy hoac qua han an toan
    cho_xac_nhan --> da_huy: Huy hop le
    da_xac_nhan --> da_huy: Admin huy truoc khi gui
    dang_giao --> da_huy: Admin xac nhan da nhan lai hang
    da_huy --> [*]
    da_giao --> [*]
```

1. **Tính giá**. BE đọc mã biến thể và địa chỉ của chủ đơn. Tổng dòng bằng giá SKU nhân số lượng. Tạm tính bằng tổng dòng. Tổng phải thu bằng tạm tính cộng phí vận chuyển. Đơn vị VND nguyên. Ví dụ 2 × 3.200.000 + 30.000 = 6.430.000 đồng. Phí 30.000 là dữ liệu thử, nhóm chốt quy tắc và công bố khi đặt.
2. **Đặt**. Trong một giao dịch DB, nhận diện yêu cầu lặp, khóa SKU theo thứ tự, kiểm tra lại tồn và giá, tạo đơn, chụp địa chỉ, tên, SKU, cấu hình và giá, ghi lịch sử. Quy ước `so_luong_ton` là số còn bán được. Giữ hàng bằng cách trừ ngay một lần. Bất kỳ dòng lỗi thì hủy toàn bộ giao dịch.
3. **Trả**. Sau khi lưu đơn, mở phiên Stripe. Lần trả có trạng thái riêng gồm `chua_thanh_toan`, `dang_xu_ly`, `da_thanh_toan`, `that_bai`, `het_han`, `hoan_tien`. Khi đã thu đúng và được xác minh, chốt một lần và chuyển đơn sang chờ xác nhận. Không trừ kho lần hai.
4. **Giao**. Admin xác nhận, bàn giao rồi xác nhận khách đã nhận. Mỗi bước ghi thời gian, người thao tác và lịch sử. Đánh giá chỉ mở khi đã giao.
5. **Hủy và hoàn**. Đề xuất khách được yêu cầu hủy trước khi admin xác nhận. Nếu có phiên đang mở, phải đóng và đối soát trước. Admin hủy trước khi gửi hoặc xác nhận đã nhận lại xe nếu giao thất bại. Trả tồn đúng một lần khi hàng thực sự khả dụng. Có tiền đã thu thì tạo yêu cầu hoàn riêng. Không ghi hoàn thành công khi Stripe còn xử lý.
6. **Quá hạn**. Tác vụ kiểm tra lại trạng thái thu trước khi giải phóng. Khi chưa chắc chắn, đưa vào đối soát, giữ nguyên kho. Tiền đến sau hủy phải phát cảnh báo và xử lý hoàn, không tự mở lại đơn.

## 7. Tự động hóa và chỉ số đề xuất

- **H01** gửi qua Mailtrap cho xác thực, đặt lại mật khẩu, trả tiền thành công, xác nhận đơn, đang giao, đã giao, hủy và hoàn. Ghi kết quả từng lần thử. Thư lỗi được thử lại có giới hạn sau khi giao dịch DB hoàn thành.
- **H02–03** xử lý sự kiện thanh toán, giữ và hoàn tồn, chặn lặp, lưu lịch sử. [Hợp đồng API](08-hop-dong-api.md) mô tả phản hồi và các trường hợp đồng thời.
- **H04** kiểm phiên, quyền sở hữu, vai trò, trạng thái khóa, dữ liệu đầu vào, hàm băm mật khẩu, hạn mã, giới hạn yêu cầu và nhật ký có mã truy vết.
- **Thống kê** đề xuất tính thu ròng kỳ bằng tổng thu chốt theo ngày trả trừ hoàn thành công theo ngày hoàn trong kỳ. Đơn đã hoàn vẫn giữ ngày thu gốc. Lượng bán và bán chạy tính số lượng dòng đã giao theo ngày giao thành công. Đơn theo ngày đặt. Số khách, số sản phẩm và kho là số tại lúc xem, ghi rõ trên giao diện. Tồn thấp đề xuất 1–3, hết hàng bằng 0. Dùng giờ Việt Nam và khoảng từ đầu ngày đầu đến trước đầu ngày kế tiếp ngày cuối.
- **Ngoài phạm vi dự kiến** gồm COD, đa tiền tệ, thanh toán thật, hoàn từng phần, kết nối hãng vận chuyển và huấn luyện mô hình riêng. Chỉ thay đổi khi nhóm xác nhận nhu cầu. Demo dùng Stripe thử nghiệm và hộp thư thử.

## 8. Khi nào có thể bàn giao

Chạy trên dữ liệu giả có hai khách, một admin, hai mẫu nhiều SKU, một phụ kiện, một SKU hết, một SKU tồn 1, đơn ở nhiều trạng thái và nguồn RAG đã duyệt. Trình diễn từ tìm xe đến trả tiền và đánh giá, sau đó đổi vai để quản trị, hủy, hoàn và hỗ trợ. Kiểm tra riêng việc chặn truy cập chéo và số lượng tồn khi hai khách cùng mua.

Bộ bàn giao gồm hai repo tự phát triển, hướng dẫn dựng từ bản sao mới, migration và dữ liệu mẫu, cấu hình ví dụ đã bỏ bí mật, bằng chứng kiểm thử, báo cáo cá nhân và PDF. Nếu còn dòng chưa đạt thì ghi rõ mã, tác động, người sửa và hạn. Không công bố hoàn thành toàn bộ khi thiếu minh chứng.

---

[Quay về mục lục](README.md) · [Đánh giá hiện trạng](02-danh-gia-hien-trang.md)
