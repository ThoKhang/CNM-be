# Phân công bảy thành viên · Shop xe đạp

[Thư mục tài liệu](README.md) · Nhóm 7ae · Bản kế hoạch ngày 19/12/2026

Mở [công việc chi tiết của từng thành viên](11-cong-viec-tung-thanh-vien.md) để xem phần đã làm, lỗi đã kiểm tra và việc tiếp theo ở cả FE lẫn BE. Vào hai phiếu theo tên để xem mã việc, vị trí cần sửa và nhật ký.

## Thứ tự phối hợp sau lần kiểm tra ngày 25/12/2026

**Mục tiêu của buổi tới là tạo được một đơn từ React, tải lại vẫn thấy đúng đơn và tồn kho chỉ giảm một lần.** Để kiểm tra kết quả, cần lưu mã đơn, SKU, số lượng trước và sau, kèm trạng thái trả về từ Laravel. Các mốc bên dưới giữ theo kế hoạch của nhóm.

1. **Ưu tiên ngày 25–26/12.** Công Huy, Châu và Quốc sửa dữ liệu kiểm thử song song. Minh Huy xử lý phiên, quyền tài khoản khóa và bàn giao hai khách thử. Khang phụ trách chạy lại trên môi trường tách biệt.
2. **Ghép luồng mua xe.** Huỳnh cung cấp danh sách xe. Đức Huy giao hàm ghi sổ kho. Châu xác nhận địa chỉ mặc định. Công Huy nối giỏ, báo giá và tạo đơn, sau đó giao mã đơn cho Quốc mở phiên Stripe thử nghiệm. Khang chốt nguồn RAG cùng Đức Huy và Châu.
3. **Ngày 27–30/12.** Thử hai khách mua chiếc cuối, gửi lại yêu cầu khi mất mạng, hủy và trả tồn, webhook đến muộn hoặc đến hai lần. Đối chiếu xem đơn đúng chủ, đánh giá sau giao và email. Kiểm bộ lọc xe giữa tìm kiếm và chatbot.
4. **Từ 31/12 đến 07/01.** Gửi nội dung cho Châu, đo B04 ngày 04/01, bổ sung bằng chứng trước 05/01, duyệt chéo 06/01 và chốt bộ nộp 07/01. Khang xác nhận hạn và kênh nộp theo B01.

<a id="kiem-tra-lai"></a>

### Kết quả kiểm thử và người xử lý

Cặp mã được kiểm tra là [CNM `7954182`](https://github.com/ThoKhang/CNM/commit/7954182a56bd5edeb4b97c36b7d2a4c8838088a1) và [CNM-be `7dcdc53`](https://github.com/ThoKhang/CNM-be/commit/7dcdc53fb4e7caf81be3614a5fa9990a85d3c072). Các kết quả thử trên trình duyệt và API ở `a68cc9b` và `d3b8154` vẫn áp dụng vì hai commit kế tiếp chỉ thay đổi mẫu PR.

| Kết quả quan sát | Đầu mối và nơi cần sửa | Cách xác nhận đã xử lý |
| --- | --- | --- |
| Compose thử dừng ở migration, MySQL 1045 | Công Huy sửa [compose.cart-test.yaml](../compose.cart-test.yaml), Minh Huy đối chiếu [database.php](../api/config/database.php), Khang kiểm tra lại. Dịch vụ API cần nhận `DB_TEST_PASSWORD` khớp tài khoản MySQL thử và chép `.env.testing.example` vào thư mục chạy PHPUnit. | Từ DB thử trống, migration và PHPUnit chạy được bằng Compose. |
| **4 lỗi giỏ** · MySQL 1062 | Công Huy sửa [hàm tạo SKU](../api/tests/Support/CartDatabaseTestCase.php#L36). Dùng lại danh mục hoặc đặt tên gốc riêng cho mỗi lần tạo. Huỳnh giữ ràng buộc chống trùng. | Tạo nhiều SKU trong một bài. Cả 35 bài giỏ hiện có đều đạt. |
| **6 lỗi địa chỉ** · MySQL 1364 | Châu bổ sung `ten_dang_nhap` duy nhất ở [createUser](../api/tests/Feature/DiaChiTest.php#L70). | 7 bài `DiaChiTest` và 2 bài `DiaChiNguoiDungTest` đều đạt. |
| **48 lỗi thanh toán** · MySQL 1364 | Quốc bổ sung `ten_dang_nhap` duy nhất ở [taoNguoiDung](../api/tests/Support/DungDuLieuThanhToan.php#L31). Minh Huy xác nhận quy tắc dùng chung với Châu. | 50 bài thanh toán mô phỏng đều đạt. Ghi riêng kết quả Stripe sandbox. |
| **Tài khoản khóa vẫn đọc được địa chỉ** | Minh Huy xử lý phiên, token và kiểm tra trạng thái chung. Châu kiểm tra [quyền địa chỉ](../api/app/Policies/DiaChiNguoiDungPolicy.php). | Khóa sau đăng nhập rồi gọi lại địa chỉ, giỏ và thanh toán. Tất cả phải từ chối phiên cũ. Kiểm lại bằng cả cookie và token. |
| Pint báo 3 tệp | Minh Huy điều phối sửa `api/app/Models/User.php`, `api/bootstrap/app.php`, `api/routes/api.php` cùng các thành viên dùng chung route. | Chạy lại Pint và `git diff --check`. |

**Cách đọc 58 lỗi.** Sau khi cấp đủ cấu hình cho MySQL thử, PHPUnit chạy 146 bài, 88 đạt và 58 dừng ở khâu tạo dữ liệu. Ba nhóm 4 + 6 + 48 là toàn bộ 58 lỗi. Lỗi 1045 xảy ra trước khi chạy PHPUnit. Lỗi quyền tài khoản khóa phát hiện khi thử API riêng. Hai vấn đề này cần kiểm tra độc lập.

Trong bản sao tạm, chỉ sửa ba chỗ tạo dữ liệu ở bảng trên thì **146/146 đạt, 1.190 lần kiểm tra**. Bản chung vẫn còn các lỗi đó. Số bài có thể tăng khi bổ sung test mới. Khi chạy lại cần ghi cả số đạt, lỗi, thất bại và bỏ qua.

### Lệnh kiểm tra sau khi sửa

Từ `CNM/web`, dùng Node.js 24. Khi mới tải mã hoặc lockfile thay đổi, chạy `npm.cmd ci` trước.

```powershell
npm.cmd run lint
npm.cmd test
npm.cmd run build
```

Từ `CNM-be`, sau khi sửa cấu hình Compose thử ở dòng đầu bảng, chạy với Docker Desktop. Tệp này dùng MySQL riêng trong bộ nhớ, bật `CART_MYSQL_TESTS=1` và không dùng volume phát triển. Các lệnh dưới đây chỉ thao tác trên dự án Compose thử.

```powershell
$kiemThu = @('-p', 'cnm-kiem-thu-nhom', '-f', 'compose.cart-test.yaml')
docker compose @kiemThu run --rm --build -T api php vendor/bin/phpunit
docker compose @kiemThu run --rm -T api php vendor/bin/pint --test
docker compose @kiemThu down
```

Nếu chạy trực tiếp trong `CNM-be/api`, làm theo [hướng dẫn tạo DB thử](10-cai-dat-mysql.md#db-riêng-cho-kiểm-thử-có-dữ-liệu) và kiểm tra đúng `shop_xe_dap_test` với tài khoản `shop_test`. Các lệnh PHPUnit trong phiếu BE dùng thư mục này. Ghi kết quả mới vào cuối nhật ký, giữ lại kết quả cũ để so sánh.

## 1. Phân công theo kết quả bàn giao

Đề tài của nhóm là website bán xe đạp và phụ kiện. Mỗi người phụ trách một phần từ giao diện tới API, có người duyệt chéo và kết quả cần chứng minh. Khang điều phối tích hợp, Châu biên tập PDF. Giờ bên dưới là ước lượng dùng lập lịch, cần đối chiếu lịch học ngày 19/12. Ba thành viên tên Huy dùng mã MH, DH và CH.

| Mã và thành viên | Chịu trách nhiệm | Dòng Word | Giờ cả hai repo | Người duyệt | Hai phiếu riêng |
| --- | --- | ---: | ---: | --- | --- |
| MH · Phạm Minh Huy | Xác thực đa kênh, quản lý phiên, phân quyền và phục hồi tác vụ mail | 33 | 45–59 | NC | [FE](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/pham-minh-huy.md) · [BE](bao-cao/pham-minh-huy.md) |
| NH · Nguyễn Huỳnh | Tìm kiếm theo SKU, đồng bộ bộ lọc, tối ưu truy vấn và dashboard | 50 | 44–58 | DH | [FE](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/nguyen-huynh.md) · [BE](bao-cao/nguyen-huynh.md) |
| DH · Trương Đức Huy | Sản phẩm, biến thể, ảnh, nhập hàng và sổ kho | 48 | 35–46 | CH | [FE](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/truong-duc-huy.md) · [BE](bao-cao/truong-duc-huy.md) |
| CH · Trần Công Huy | Giỏ, đặt đơn, khóa tồn đồng thời và phục hồi khi mất kết nối | 47 | 47–61 | DQ | [FE](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/tran-cong-huy.md) · [BE](bao-cao/tran-cong-huy.md) |
| NC · Trương Ngọc Châu | Hồ sơ, địa chỉ, đánh giá, nội dung thư, nhật ký và PDF | 37 | 35–46 | MH | [FE](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/truong-ngoc-chau.md) · [BE](bao-cao/truong-ngoc-chau.md) |
| DQ · Lê Duy Quốc | Thanh toán, xử lý sự kiện sai thứ tự, đối soát và hoàn tiền | 28 | 45–59 | TK | [FE](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/le-duy-quoc.md) · [BE](bao-cao/le-duy-quoc.md) |
| TK · Trần Văn Thọ Khang | RAG nhiều lượt, đánh giá độ chính xác, tốc độ và tích hợp bản nộp | 16 | 47–62 | NH | [FE](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/tran-van-tho-khang.md) · [BE](bao-cao/tran-van-tho-khang.md) |

Số dòng tính theo đầu mối chính ở [bảng kiểm](07-bang-kiem-yeu-cau.md), cộng lại bằng 259. Một nhiệm vụ RAG hoặc đối soát có nhiều bước triển khai và kiểm thử. Giờ đã gồm tự kiểm và viết tài liệu, chưa kể thời gian dự phòng chung. Xem [lịch ngày](03-ke-hoach-23-ngay.md) để tính tải thực tế.

## 2. Đầu ra cụ thể ở mỗi repo

Giờ FE và BE là cách chia mức ước lượng thấp để cả nhóm theo dõi phụ thuộc. Công việc chung như PDF tính một lần trong phần BE của người phụ trách.

| Chủ việc | CNM · ReactJS | CNM-be · Laravel và MySQL | Kiểm chứng khi ghép hai repo |
| --- | --- | --- | --- |
| MH | **18 giờ** · Quản lý đăng nhập nhiều tab, chuyển tài khoản, xóa dữ liệu riêng sau khi bị khóa, xác minh lại trước khi liên kết và hiển thị tiến trình gửi lại thư. | **27 giờ** · Sanctum và OAuth có state, thu hồi phiên, kiểm chính sách từng API, bảo vệ mã dùng một lần. Phụ trách khóa chống gửi trùng và chính sách thử lại thư H01-10. | Đăng xuất ở tab A làm tab B mất dữ liệu riêng. Một sự kiện thư bị phát lại không gửi thêm thư đã thành công. |
| NH | **22 giờ** · Đồng bộ bộ lọc với URL, hủy yêu cầu tìm cũ, phân trang ổn định, dashboard tự cập nhật theo kỳ và xử lý dữ liệu trả về sai thứ tự. | **22 giờ** · Xây bộ lọc SKU chung cho danh sách và chatbot, chuẩn hóa tiếng Việt, kiểm kế hoạch truy vấn và tổng hợp thu, hoàn theo ngày riêng trước khi nối. | Bộ lọc cùng điều kiện trả cùng tập ứng viên ở API và chatbot. Đơn nhiều lần thử chỉ tính một lần thu. |
| DH | **18 giờ** · Trang chi tiết đổi cấu hình và ảnh, CRUD mẫu và SKU, thư viện ảnh, màn nhập hàng và bảng biến động theo SKU. | **17 giờ** · Lược đồ sản phẩm, ảnh, SKU và sổ kho. Nhập, điều chỉnh, ghi biến động theo dữ liệu trước/sau của CH. Cung cấp dữ liệu thử và bảng cỡ. | Ảnh thuộc đúng mẫu, mỗi phạm vi chỉ có một ảnh chính. Sổ tồn khớp tổng nhập, điều chỉnh, giữ và trả. |
| CH | **18 giờ** · Giỏ chọn dòng, mua ngay và checkout có báo giá. Khôi phục đúng ý định đặt sau mất kết nối, xử lý thay đổi giá, theo dõi và xử lý đơn nhiều trạng thái. | **29 giờ** · Khóa SKU theo thứ tự, giữ và trả kho trong cùng giao dịch với đơn, chặn đặt trùng và âm kho, xử lý khi webhook đến đúng lúc đơn hết hạn. Gọi hàm ghi lịch sử của DH trong cùng giao dịch. | Hai khách mua chiếc cuối chỉ một đơn thành công. Mất phản hồi rồi gửi lại vẫn ra đơn cũ, không trừ thêm tồn. |
| NC | **18 giờ** · Hồ sơ, địa chỉ, đánh giá theo dòng mua và bộ lọc nhật ký mail, hiển thị kết quả từng lần gửi do MH điều phối. | **17 giờ** · API hồ sơ, sổ địa chỉ, đánh giá, tám mẫu thư và ghi log từng lần. Cung cấp tác vụ gửi một lần cho cơ chế thử lại của MH. Biên tập PDF. | Địa chỉ mặc định duy nhất, chỉ chủ dòng đã giao được đánh giá. Đối chiếu đủ tám mẫu trong Mailtrap. |
| DQ | **17 giờ** · Màn hình phục hồi phiên thanh toán, dừng truy vấn đúng lúc, dòng thời gian thu/hoàn, so sánh DB với Stripe và cảnh báo lệch. | **28 giờ** · Tách sự kiện khỏi thay đổi nghiệp vụ. Xử lý webhook trùng, trễ, sai thứ tự, đối soát các lần thu, kiểm soát hoàn đồng thời và phục hồi sự kiện chờ. | Phát lại sự kiện theo thứ tự khác vẫn có cùng kết quả cuối. Khoản thu muộn vào đối soát, không mở lại đơn hủy. |
| TK | **17 giờ** · Chat theo ngữ cảnh nhiều lượt, thẻ đúng SKU, dẫn nguồn, gửi lại không nhân đôi, tiếp quản và đo từ khi nhấn gửi đến khi thấy kết quả. | **30 giờ** · Định tuyến cục bộ, bộ nhớ tiêu chí, RAG kết hợp, ngưỡng từ chối, giới hạn thời gian, đo chất lượng và đóng gói bản nộp. | B04 có bộ đo độc lập, Hit@4, độ đúng, p95, tỷ lệ dự phòng. Đơn riêng không phát sinh cuộc gọi AI. |

### Điểm bàn giao giữa các thành viên

| Người giao | Hạng mục và tiêu chí | Người nhận và mốc cần dùng |
| --- | --- | --- |
| MH | Nền Laravel, health, phiên và seed hai khách với admin. Trả ID, vai trò và tài khoản khóa. Làm đăng nhập xã hội cả K02-04/05. Hướng dẫn NC dùng cơ chế gửi lại H01-10 chậm nhất 26/12 | Cả nhóm ngày 21–23/12. NC đặt component liên kết vào trang hồ sơ |
| NH | Nền React, bộ HTTP và route dùng chung, menu admin, trạng thái tải, lỗi và phân trang. Danh mục và hãng có ID ổn định | Cả nhóm ngày 20–21/12. DH dùng cho form, TK dùng phạm vi tìm |
| DH | Bộ dữ liệu thử mẫu 11 có SKU 101 và 102. Component chi tiết có chỗ gắn hành động CH, đánh giá NC. Hàm ghi lịch sử biến động trong transaction đang mở của CH | NH, CH, TK và NC dùng schema từ 21/12. CH nhận hàm ghi sổ và SKU thử chậm nhất 25/12 |
| CH | Báo giá, đơn mẫu, tra cứu theo chủ, lịch sử, chuyển trạng thái dùng chung. CH trực tiếp giữ và trả tồn khi đặt, hủy hoặc hết hạn. DQ xác minh trạng thái tiền trước khi CH hủy | DQ nhận mẫu 21/12 và đơn thật 25–26/12. NC, NH, MH, TK nhận dữ liệu đơn trước 29/12 |
| NC | UI tài khoản và avatar kể cả A01-04, địa chỉ K08-03, khối đánh giá K06-12. Nhận thông báo chung qua sự kiện và ghi kết quả từng lần. MH điều phối thử lại | CH nhận địa chỉ 23/12. MH nhận form 24/12. DH nhận khối đánh giá trước 28/12. Mọi người gửi nội dung PDF trước 31/12 |
| DQ | Thử Stripe, mã phiên, trạng thái, kiểm webhook, thông tin đã thu và hoàn, điều kiện có thể hủy. Không tự sửa số tồn | CH nhận ví dụ 22/12, xác nhận thu 27/12. NC và NH nhận sự kiện và dữ liệu trước 30/12 |
| TK | MySQL, nguồn RAG, JSON và FULLTEXT, API phiên và widget, câu trả lời dự phòng, tổng hợp hai mã phiên bản của nhóm | MH có môi trường từ 20/12. NH gắn widget trước 28/12. Chạy tiếp quản với NC 31/12, chuyển kết quả đo cho NC 04/01 |

**Quy tắc sửa chung**. MH quản lý cấu hình API, model xác thực và tập hợp route, NH quản lý router và giao diện chung. Nạp [21 bảng nghiệp vụ](../database/mysql/01-shop.sql) rồi [2 bảng RAG](../database/mysql/02-rag.sql) một lần trên DB trống. Người phụ trách từng phần viết migration cho thay đổi sau mốc 23 bảng, endpoint và component của phần mình. Thống nhất thứ tự FK trước khi merge. Người cần thay API mở PR ghi cả thay đổi phía gọi và lỗi dự kiến. Không sửa migration đã dùng chung để thay lược đồ mà thiếu migration tiến lên.

## 3. Quy trình Git và báo cáo bắt buộc của nhóm

### Tên nhánh của từng thành viên

| Thành viên | Tên dùng trên nhánh | Frontend · CNM | Backend · CNM-be |
| --- | --- | --- | --- |
| Phạm Minh Huy | `minhhuy` | `featurefe/minhhuy-dangnhap` | `featurebe/minhhuy-dangnhap` |
| Nguyễn Huỳnh | `nguyenhuynh` | `featurefe/nguyenhuynh-timkiem` | `featurebe/nguyenhuynh-timkiem` |
| Trương Đức Huy | `duchuy` | `featurefe/duchuy-sanpham` | `featurebe/duchuy-sanpham` |
| Trần Công Huy | `conghuy` | `featurefe/conghuy-dathang` | `featurebe/conghuy-dathang` |
| Trương Ngọc Châu | `ngocchau` | `featurefe/ngocchau-diachi` | `featurebe/ngocchau-diachi` |
| Lê Duy Quốc | `duyquoc` | `featurefe/duyquoc-thanhtoan` | `featurebe/duyquoc-thanhtoan` |
| Trần Văn Thọ Khang | `thokhang` | `featurefe/thokhang-chatbot` | `featurebe/thokhang-chatbot` |

Giữ tên người như trong bảng, thay phần sau dấu gạch nối bằng chức năng đang làm. Tên chức năng viết liền, chữ thường, không dấu. Ví dụ `featurebe/thokhang-dangnhap` minh họa cách đặt tên. Khang phụ trách chatbot, Minh Huy phụ trách đăng nhập.

### Mẫu commit theo phân công

Dùng nguyên tên nhánh, thêm dấu hai chấm, một khoảng trắng và nội dung đã làm. Tiêu đề PR dùng cùng mẫu. Mỗi phiếu cá nhân có sẵn ví dụ cho repo tương ứng.

| Thành viên | Ví dụ commit FE | Ví dụ commit BE |
| --- | --- | --- |
| Phạm Minh Huy | `featurefe/minhhuy-dangnhap: Đồng bộ đăng nhập giữa các tab` | `featurebe/minhhuy-dangnhap: Kiểm tra tên đăng nhập và mật khẩu` |
| Nguyễn Huỳnh | `featurefe/nguyenhuynh-timkiem: Giữ bộ lọc xe khi chuyển trang` | `featurebe/nguyenhuynh-timkiem: Lọc màu và giá trên cùng một SKU` |
| Trương Đức Huy | `featurefe/duchuy-sanpham: Đổi ảnh theo màu xe đã chọn` | `featurebe/duchuy-sanpham: Trả danh sách biến thể của từng mẫu xe` |
| Trần Công Huy | `featurefe/conghuy-dathang: Khôi phục đơn khi mất kết nối` | `featurebe/conghuy-dathang: Giữ tồn kho khi tạo đơn` |
| Trương Ngọc Châu | `featurefe/ngocchau-diachi: Chọn địa chỉ vừa thêm khi đặt hàng` | `featurebe/ngocchau-diachi: Kiểm tra quyền sửa địa chỉ giao hàng` |
| Lê Duy Quốc | `featurefe/duyquoc-thanhtoan: Hiển thị kết quả thanh toán Stripe` | `featurebe/duyquoc-thanhtoan: Đối chiếu khoản thu theo mã phiên Stripe` |
| Trần Văn Thọ Khang | `featurefe/thokhang-chatbot: Hiển thị thẻ xe và nguồn tư vấn` | `featurebe/thokhang-chatbot: Kiểm tra lại giá và tồn trước khi gợi ý xe` |

### Báo cáo sau khi làm xong

1. Làm theo [quy ước Git](09-quy-uoc-git.md) của repo đang sửa. Mã thành viên và mã yêu cầu chỉ dùng trong báo cáo, bảng kiểm và nội dung PR.
2. Mô tả PR ghi mục tiêu, phạm vi, cách chạy, thay đổi dữ liệu, kết quả mong đợi và thực tế, bằng chứng, PR bên kia, lỗi còn lại. Đổi cấu trúc API thì cập nhật [hợp đồng](08-hop-dong-api.md). Không commit `.env`, token, thư thật, khóa API, bản ghi riêng hoặc thông tin thẻ.
3. **Ngay khi xong từng việc**, cập nhật `docs/bao-cao/<ho-ten>.md` ngay trong PR của repo tương ứng. Ghi một dòng mỗi lần giao. FE đưa đường dẫn màn hình, ảnh hoặc video, trình duyệt, kích thước và trạng thái. BE đưa endpoint, migration, ca kiểm quyền, lệnh test và dữ liệu trước/sau đã che thông tin. Đính kèm link PR hoặc SHA mã được thử, không cố chèn SHA của chính commit đang viết.
4. Nếu một mã chỉ có xử lý nền, BE ghi bằng chứng chính, FE ghi tác động quan sát được hoặc “không thay đổi FE” kèm lý do và PR BE. Tương tự cho phần chỉ có giao diện. Đừng sao chép một nội dung vào hai báo cáo. Nếu hai PR phụ thuộc nhau, ghi thứ tự merge và cặp phiên bản đã kiểm.
5. Người duyệt chạy lại ít nhất luồng chính và một ca bị từ chối. Với tiền, kho và quyền, mời thêm chủ phần liên quan đối chiếu. Khi đã có minh chứng ở cả hai phía cần thiết, cập nhật một hàng tương ứng tại `CNM-be/docs/07-bang-kiem-yeu-cau.md`. Chỉ sửa các hàng được giao để giảm xung đột.
6. Khi phát hiện lỗi, ghi mã, cách lặp, ảnh hưởng, người xử lý, hạn và bằng chứng kiểm lại. Gỡ dấu đạt nếu kiểm lại thất bại. Không dùng số commit để thay kết quả thực chạy.

## 4. Định nghĩa hoàn thành

- [ ] Mã yêu cầu có đầu ra và ranh giới quyền rõ. Đã ghép với phiên bản repo kia, dữ liệu và tài khoản thử hợp lệ.
- [ ] Luồng đúng, trống, lỗi, lặp hoặc sai quyền đã kiểm theo phạm vi. Không còn lỗi nghiêm trọng tại phần giao.
- [ ] FE chạy build, BE chạy test trên MySQL, có bằng chứng kết quả và ghi rõ test nào chưa thể chạy.
- [ ] Mã do nhóm tự thực hiện. Có hướng dẫn dựng, biến môi trường mẫu, nguồn tham khảo và cách khôi phục nếu thay đổi DB.
- [ ] Hai phiếu cá nhân cập nhật, người duyệt xác nhận, bảng kiểm có liên kết. Chương PDF và phần demo khớp kết quả.

## 5. Chốt đóng góp cho PDF

Mỗi người gửi NC phần mình theo cấu trúc ngắn gồm vấn đề, phương án chọn, sơ đồ hoặc màn hình, dữ liệu và API, một ca đúng, một lỗi đã xử lý, giới hạn, liên kết PR. Bản đầu 31/12, bản có minh chứng 05/01, duyệt cuối 06/01. NC chỉ tổng hợp nội dung đã được xác minh. TK lưu cặp mã commit đã demo và người chịu trách nhiệm nộp sau khi nhóm thống nhất.

---

[Quay về mục lục](README.md) · [Hướng dẫn công nghệ](05-cong-nghe.md)
