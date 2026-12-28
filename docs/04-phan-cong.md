# Phân công bảy thành viên · Shop xe đạp

[Thư mục tài liệu](README.md) · Nhóm 7ae · Bản kế hoạch ngày 19/12/2026

Mở [công việc chi tiết của từng thành viên](11-cong-viec-tung-thanh-vien.md) để xem phần đã làm, lỗi đã kiểm tra và việc tiếp theo ở cả FE lẫn BE. Vào hai phiếu theo tên để xem mã việc, vị trí cần sửa và nhật ký.

<a id="kiem-tra-lai"></a>

## Việc cần sửa sau kiểm tra ngày 29/12/2026

**Bản kiểm tra ngày 29/12/2026** · FE [e2af8a5](https://github.com/ThoKhang/CNM/commit/e2af8a54a985834b8c74ed9f3afad81cc92cdab7) và BE [fe99596](https://github.com/ThoKhang/CNM-be/commit/fe9959600ddc2d364440930539d4f5fe98069aac) trùng `develop` trên GitHub khi đối chiếu. Frontend build thành công, lint không cảnh báo và 139/139 test đạt. Backend đạt 644/644 test, 7.224 lần xác nhận và 268 tệp qua Pint trên cơ sở dữ liệu thử riêng.

**Kết luận** · Có thể tiếp tục ghép và trình diễn luồng đặt đơn từ giỏ trên dữ liệu thử. Đề xuất giữ ở `develop` đến khi xử lý xong đổi tài khoản lúc đặt đơn, nút thanh toán mặc định, đối soát thu và hoàn, dữ liệu quản trị cùng hàng đợi thư. Tư vấn thật còn thiếu câu trả lời có nguồn.

**Cách đọc kết quả** · Các ca trình duyệt về tài khoản, đơn và SMTP cục bộ được chạy sau 9 PR ở FE `aa4b193` và BE `bc2e99c`. Sau hai bản sửa, đã kiểm tra lại trang chủ, bộ lọc, ảnh và bộ test tự động. Các ca còn mở cần thử lại sau khi sửa. Chưa có giao dịch Stripe Sandbox mới, bộ tám thư Mailtrap hay kiểm định B04 độc lập trong đợt này.

[Đối chiếu kết quả từng phần](11-cong-viec-tung-thanh-vien.md#ra-soat-2912) · [Lệnh kiểm tra](#chay-lai)

| Thành viên và phiếu chi tiết | Việc ưu tiên | Điều kiện kiểm lại | Mốc phối hợp dự kiến |
| --- | --- | --- | --- |
| **Trần Công Huy**<br>[FE](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/tran-cong-huy.md#hien-tai) · [BE](bao-cao/tran-cong-huy.md#hien-tai) | Tách đơn chờ theo chủ và sửa nút thanh toán. Nối mua ngay, hủy, mua lại và quản trị đơn. | A lấy lại đúng một đơn, B không thấy gợi ý. Admin đọc cùng mã. Hủy lặp chỉ hoàn kho và phát thư một lần. | 30/12 · đơn, 02/01 · thư |
| **Phạm Minh Huy**<br>[FE](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/pham-minh-huy.md#hien-tai) · [BE](bao-cao/pham-minh-huy.md#hien-tai) | Kiểm tra phiên khi đổi tài khoản với Công Huy, kiểm tra worker với Khang và kết quả gửi với Châu. | Hai tab mất quyền khi khóa. Đổi tài khoản không còn dữ liệu riêng, gửi lặp chỉ có một thư thành công. | 30/12 · phiên, 02/01 · thư |
| **Lê Duy Quốc**<br>[FE](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/le-duy-quoc.md#hien-tai) · [BE](bao-cao/le-duy-quoc.md#hien-tai) | Dùng chung chế độ API với Công Huy. Thử hai tab, tiền đến muộn, thu và hoàn trên Stripe Sandbox. | Mở thanh toán được khi bỏ biến cấu hình. Một thu, một hoàn, phát lại không đổi số tiền. | 30/12 · thu và hoàn |
| **Trương Đức Huy**<br>[FE](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/truong-duc-huy.md#hien-tai) · [BE](bao-cao/truong-duc-huy.md#hien-tai) | Ánh xạ ảnh đã xác minh theo SKU. Nối quản trị ảnh, tồn và thay chỗ ghi sổ kho riêng cùng Công Huy. | Hai màu có ảnh đúng. Hai khách mua SKU cuối chỉ một bên giữ được. Hủy lặp trả đúng một lần. | 30/12 · ảnh và kho |
| **Nguyễn Huỳnh**<br>[FE](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/nguyen-huynh.md#hien-tai) · [BE](bao-cao/nguyen-huynh.md#hien-tai) | Kiểm tra lọc khi đổi điều kiện liên tục, so 13 chỉ số A02 với Quốc. Giao truy vấn SKU cho Khang. | Từng kết quả khớp một SKU. Kỳ thu và kỳ hoàn khớp dữ liệu gốc, không tăng khi nhận lặp. | 30/12 · lọc, 31/12 · số liệu |
| **Trương Ngọc Châu**<br>[FE](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/truong-ngoc-chau.md#hien-tai) · [BE](bao-cao/truong-ngoc-chau.md#hien-tai) | Nối hồ sơ, đánh giá và lịch sử thư. Nhận bản thảo của từng người và lập bảng tám thư. | Mỗi dòng đã giao chỉ được đánh giá một lần. Có kết quả từng lần gửi và PDF mở được. | 31/12 · bản thảo, 02/01 · thư |
| **Trần Văn Thọ Khang**<br>[FE](https://github.com/ThoKhang/CNM/blob/develop/docs/bao-cao/tran-van-tho-khang.md#hien-tai) · [BE](bao-cao/tran-van-tho-khang.md#hien-tai) | Bổ sung worker, nối chat thật, duyệt nguồn cùng Đức Huy và Châu, kiểm thử đóng gói. | Hàng đợi chạy tự động, tư vấn có nguồn, nhân viên nhận được phiên, B04 có kết quả độc lập. | 31/12 · tích hợp, 04/01 · B04 |

### Thứ tự ghép và mốc kiểm tra

1. **29–30/12/2026** · Dùng chung mã đơn để kiểm tra từ giỏ, địa chỉ, báo giá, đặt đơn, đổi phiên đến thanh toán. Tách đơn hủy và đơn giao thành hai kịch bản. Đối chiếu sổ kho, khoản thu, khoản hoàn và thư.
2. **31/12/2026** · Mỗi người gửi bản thảo cùng bằng chứng cho Châu. Khang tập hợp phiên bản, thử demo và ghi rõ màn hình nào còn dùng dữ liệu mẫu.
3. **02/01/2027** · Châu cùng Minh Huy, Công Huy, Quốc và Khang đối chiếu tám thư trên Mailtrap Sandbox. **04/01** · Khang báo cáo B04 trên bộ câu hỏi độc lập do Đức Huy và Châu giữ.
4. **Trước 05/01** · Hoàn tất tự kiểm và minh chứng. **06/01** · Duyệt chéo. **07/01** · Chốt bộ nộp nội bộ. Đối chiếu lịch chính thức của giảng viên trước khi nộp.

<a id="chay-lai"></a>

### Cách chạy lại trên Docker thử

**Giao diện** · Từ `CNM/web` với Node 24 và các gói đã cài theo lockfile, chạy lần lượt các lệnh bên dưới. Với bản sao mới, chạy `npm.cmd ci` trước.

```powershell
npm.cmd run lint
npm.cmd test
npm.cmd run build
```

**Máy chủ** · Từ `CNM-be` mở PowerShell với Docker đang chạy. Dùng tên dự án Compose riêng, DB MySQL tạm trong bộ nhớ và tài khoản thử. Lệnh kiểm tra tên DB và người dùng trước khi chạy PHPUnit. Kết thúc phiên sẽ dọn các container thử. Giữ Compose phát triển riêng.

```powershell
$kiemThu = @('-p', 'cnm-docs29-check', '-f', 'compose.cart-test.yaml')
$matKhauCu = $env:DB_TEST_PASSWORD
try {
    docker compose @kiemThu up -d --wait db
    if ($LASTEXITCODE -ne 0) { throw 'DB thử chưa sẵn sàng' }
    $db = 'SELECT DATABASE(), CURRENT_USER();' | docker compose @kiemThu exec -T db sh -c 'MYSQL_PWD=$MYSQL_PASSWORD mysql -N -u$MYSQL_USER $MYSQL_DATABASE'
    if ($LASTEXITCODE -ne 0 -or $db -notmatch 'shop_xe_dap_test\s+shop_test@') { throw 'Dừng vì sai DB hoặc tài khoản thử' }
    $env:DB_TEST_PASSWORD = (docker compose @kiemThu config --format json | ConvertFrom-Json).services.db.environment.MYSQL_PASSWORD
    docker compose @kiemThu run --rm --build -T --no-deps -e DB_TEST_PASSWORD api sh -ec 'cp /source/.env.testing.example .env.testing && php vendor/bin/pint --test && php vendor/bin/phpunit --colors=never'
    if ($LASTEXITCODE -ne 0) { throw 'Cần kiểm tra log Pint và PHPUnit' }
} finally {
    $env:DB_TEST_PASSWORD = $matKhauCu
    docker compose @kiemThu down
}
```

Để chạy riêng từng phần, thêm `--filter CheckoutOrderTest` sau `--colors=never` trong lệnh trên. Có thể đổi tên bộ test thành `ProductImageSeederTest`, `HomeCatalogTest`, `ProductListingTest`, `MailEventDispatcherTest` hoặc `DashboardMailReplayTest`. Chạy lại toàn bộ trước khi bàn giao.

**Khi máy đã có sản phẩm nhưng thiếu ảnh** · Kiểm tra đúng DB phát triển và sao lưu trước khi nạp. Từ `CNM-be` chạy `docker compose exec api php artisan db:seed --class=ProductImageSeeder` trên DB thử đã có sản phẩm. Không cần khởi tạo lại DB hay xóa volume. Với bộ 36 sản phẩm danh mục và 5 xe demo, kiểm tra 179 ảnh danh mục cộng 5 ảnh demo, đúng 41 bìa. Nếu dữ liệu nền khác, so theo từng slug. Thử nạp lại trên bản sao và xác nhận không tăng số ảnh.

**Kiểm tra tích hợp trên DB phát triển riêng** · Dùng hai khách A, B và một quản trị viên thử. Thêm xe 14.990.000 đ, chọn địa chỉ và đối chiếu phí 30.000 đ, tổng 15.020.000 đ nếu dùng đúng bộ mẫu. Sau khi BE tạo đơn, mô phỏng mất phản hồi trên trình duyệt. Đổi sang B trên cùng tab, về A và tra lại. Kiểm tra nút thanh toán cả khi bỏ biến chế độ. Chọn nhánh hủy để kiểm tồn 4 → 3 → 4 và nhánh riêng để đối soát tiền cùng thư thử.

### Ghi kết quả để người khác kiểm lại

Nối thêm một dòng vào nhật ký trong `docs/bao-cao/<tên-thành-viên>.md` ở đúng repo. Ghi mã yêu cầu, ngày, SHA và PR của hai bên nếu có, dữ liệu thử, thao tác, kỳ vọng, kết quả thực tế, liên kết bằng chứng, phần chưa thử và người cần phối hợp. Với thư, ghi thêm mã sự kiện thử, số lượt, trạng thái cuối và số thư nhận được. Che địa chỉ, cookie, mã xác thực, đường dẫn chứa mã và thông tin kết nối. Giữ ô nghiệm thu mở cho tới khi có đủ bằng chứng và người duyệt xác nhận.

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
