# Đánh giá hiện trạng · Shop xe đạp

[Thư mục tài liệu](README.md) · Nhóm 7ae · Bản kế hoạch ngày 19/12/2026

## Kết luận ngày 19/12/2026

**Backend đã chạy được trên Docker. Nhóm còn cần triển khai các chức năng của shop.** Tài liệu nghiệp vụ khá cụ thể, đặc biệt ở biến thể xe và truy vết thanh toán. Nhóm còn thiếu giao diện React, dữ liệu mẫu và bằng chứng tích hợp nghiệp vụ. Ba mốc thời gian khác nhau cũng cần được xác nhận. [Kế hoạch](03-ke-hoach-23-ngay.md) dành ngày 07/01 để đóng gói trước mốc sớm nhất.

## 1. Đã kiểm tra những gì

Kiểm kê **sáu tệp đầu vào** trong cây làm việc trước khi viết tài liệu, gồm cả nội dung bảng và tiêu đề trong Word. Xem trạng thái, nhánh, commit và remote cục bộ của Git. Thư mục nội bộ `.git` dùng cho quản lý phiên bản. Kết quả phản ánh bản cục bộ tại thời điểm đọc, không khẳng định nội dung chưa tải về từ GitHub.

| Tệp gốc tính từ DoAnCMN | Bằng chứng | Nhận định |
| --- | --- | --- |
| `1797002023811_1677261818904073145_g5192990543444597742_2aba0c7a314a535907f4275ae9e4b4fb.jpg` | Nhóm 5–8 người, gửi danh sách, thời gian 08/01/2027, mã nguồn và PDF, cấm lấy source trên mạng | Bảy người phù hợp. Cần xác nhận hạn nộp, cách hiểu CRUD, người đại diện và ngày gửi danh sách |
| `ChucNangBackEnd.docx` | Phần I có 12 mục, II có 14, III có 4. Tổng 107 + 116 + 36 = 259 dòng | Bao gồm cả hành vi giao diện như phóng ảnh, chọn tất cả. Không quy đổi thành 259 API riêng |
| `Thiet_Ke_Co_So_Du_Lieu_Shop_Xe_Dap.docx` | Phần đầu ghi xe đạp, hạn 11/01/2027. Phần 1–3 có 18 bảng và bảng tổng hợp 22 quan hệ | Có ích cho phân tích. Cần vẽ lại ERD theo migration cuối |
| `CNM/README` | Nhóm 7ae, đúng bảy họ tên, chưa chỉ định trưởng nhóm | Chưa có hướng dẫn chạy, bản React, script build hoặc test |
| `CNM/Shop_Xe_Dap_MySQL.sql` | Đã đọc 828 dòng. Đếm được 21 lệnh tạo bảng, 27 khóa ngoại và 107 CHECK, gồm 63 CHECK bổ sung | Là bản MySQL ở repo FE. Có 21 lệnh DROP TABLE và chưa có dữ liệu mẫu. Chỉ thử phần tạo bảng trên DB tạm |
| `CNM-be/Readme` | Chỉ có chữ `backend` | Ban đầu thiếu cấu hình và hướng dẫn. Hiện đã có Laravel 13, Sanctum, MySQL 8.4, Docker, hai tệp khởi tạo, truy vấn RAG và hướng dẫn |

Git ban đầu sạch trên `main`. FE tại [6f499ce](https://github.com/ThoKhang/CNM/commit/6f499ce), BE tại [09346da](https://github.com/ThoKhang/CNM-be/commit/09346da). Tên repo thực tế là [CNM](https://github.com/ThoKhang/CNM) và [CNM-be](https://github.com/ThoKhang/CNM-be). Chưa có bằng chứng để chấm tỷ lệ phần trăm tính năng chạy được. Không suy đoán nhóm đã hay chưa đăng ký tài khoản dịch vụ chỉ từ cây mã.

## 2. Quyết định cần chốt và rủi ro

| Mức | Vấn đề và ảnh hưởng | Đề xuất xử lý và người theo dõi | Bằng chứng kết thúc |
| --- | --- | --- | --- |
| Đã chốt | Website bán xe đạp và phụ kiện | Thiết kế danh mục, SKU, lọc theo cỡ, tư vấn và dữ liệu thử đều dùng nghiệp vụ xe đạp | Nhóm đã xác nhận phạm vi. TK theo dõi riêng việc gửi danh sách vì ảnh không ghi ngày gửi tuyệt đối |
| Chặn lịch | 08/01 trong ảnh, 10/01 theo yêu cầu nhóm, 11/01 trong Word | TK chốt giờ, kênh và cách nộp. Sẵn sàng trước 08/01. Nếu đã mở cổng thì nộp ngay 07/01 | Có bằng chứng tiếp nhận đúng hạn |
| Chặn tích hợp | Cần ghép React với API | MH kiểm tra lại Laravel và Sanctum trên máy thứ hai, NH dựng React, TK kiểm bộ SQL trên máy thứ hai | Máy khác khởi động được, FE đọc dữ liệu seed từ MySQL |
| Cao | Ảnh yêu cầu username/password và CRUD. Word chỉ có email, quản trị chủ yếu khóa và mở | MH thêm `ten_dang_nhap` duy nhất sau chuẩn hóa, cho đăng nhập bằng username hoặc email, không cho username chứa @. Đề xuất CRUD hồ sơ, admin tạo/sửa và vô hiệu hóa có kiểm soát. Xác nhận yêu cầu xóa thực tế | Hai kiểu đăng nhập, admin/user bị phân quyền đúng, chứng minh CRUD theo tiêu chí đã chốt |
| Cao | OAuth, Mailtrap, Stripe, mô hình và truy hồi RAG chưa được chứng minh trên máy demo | MH, NC, DQ, TK chạy thử riêng trước 22/12. Kiểm tra quyền app Facebook, tài khoản test, callback, Stripe có hỗ trợ VND trên tài khoản thử, quota AI | Có log thử đã che khóa. Kết quả mô phỏng phải gắn nhãn |
| Cao | Tồn và thu tiền có thể thay đổi đồng thời | DH, CH, DQ thử SKU còn 1, bấm lặp, webhook trễ, hoàn lỗi, đóng trình duyệt | Chỉ một đơn giữ thành công, số dư kho và số lần thu/hoàn khớp |
| Cao | Kho tri thức còn trống. Word không cung cấp bảng cỡ xe, quy định đổi trả hay bảo hành thực tế | DH và NC cung cấp dữ liệu tự soạn có phạm vi áp dụng. TK duyệt nguồn trước nạp, chưa có nguồn thì hỏi lại hoặc chuyển admin | Bộ câu hỏi giữ riêng và dẫn chứng đã kiểm tra |
| Cao | 259 dòng, 7 người, thời gian có cuối tuần và ngày 01/01 | Mỗi người báo số giờ có thể làm vào 19/12, kiểm tra lại ngày 24 và 28/12 | Dự báo phần còn lại theo giờ và bằng chứng tích hợp |
| Vừa | Chưa có người phụ trách PDF chính thức, thiếu mẫu giao diện, thiếu quy trình duyệt | NC gom báo cáo, NH thống nhất bố cục, TK điều phối tạm thời. Mỗi người viết phần của mình | Mục lục, bản nháp, 14 phiếu có bằng chứng, hai người kiểm PDF |

## 3. Những gì nên giữ và những điểm cần sửa

Giữ cách đặt tên tiếng Việt không dấu dạng `snake_case`, phân tách mẫu và SKU, lưu giá khi mua, hạn thanh toán, khóa chống lặp, ảnh theo biến thể, sổ kho và kiểm soát đúng một chủ phiên chat. Dùng hai tệp SQL trong `CNM-be/database/mysql` làm lược đồ ban đầu, sau đó dùng [migration Laravel](https://laravel.com/docs/13.x/migrations) đã kiểm thử làm chuẩn triển khai.

| Đối chiếu Word và dòng trong SQL | Lựa chọn đề xuất cho MySQL |
| --- | --- |
| SQL gốc 13–47 có lệnh tạo và chọn `shop_xe_dap` rồi xóa bảng | Giữ file gốc làm tư liệu. Không import, không chạy trên DB chung. Tạo DB riêng ngoài migration, tuyệt đối tách môi trường test |
| Word bảng 1–3 và SQL 52–112 chưa có username. `quan_huyen` bắt buộc trong Word nhưng cho trống ở SQL | Bổ sung username chuẩn hóa và kiểm tra duy nhất không phân biệt hoa thường cho cả email, username. Cho quận/huyện trống. Giữ khóa duy nhất trên cột tự sinh `ma_nguoi_dung_mac_dinh` |
| Word bảng 6–8 cho phép cỡ NULL, SQL 148–234 dùng `khong_ap_dung` và FK kép cho ảnh | Thống nhất giá trị quy ước cho phụ kiện và ẩn khi hiển thị. Giữ FK kép. Xác định nổi bật bằng cờ `noi_bat` bổ sung, banner dùng cấu hình tĩnh do nhóm quản lý |
| Word bảng 9 nối thẳng user, sản phẩm và đơn. SQL 343–356 nối vào dòng mua | Theo SQL để ràng buộc một lần nhận xét cho từng dòng. BE suy ra chủ, trạng thái đã giao và sản phẩm qua đơn, dòng và SKU. Không cho đổi sản phẩm gốc của SKU đã bán |
| Word bảng 12–14 dùng giá có phần lẻ, nhắc COD, USD và đơn mới chờ xác nhận. SQL 269–339, 360–406 cho Stripe, VND và chờ trả | Dùng `DECIMAL(14,0)`, kiểm giới hạn thu thực tế trước khi mở phiên. Tách trạng thái tiền, đơn và yêu cầu hoàn. Lưu dấu yêu cầu để so nội dung khi gửi lại cùng khóa |
| Word gộp payload vào giao dịch. SQL 492–577 bổ sung `su_kien_webhook_stripe`, `lich_su_trang_thai_don_hang`, `lich_su_ton_kho` | Giữ cả ba. Chỉ lưu trường sự kiện cần đối soát, giới hạn quyền và thời hạn lưu. Không dùng toàn bộ payload làm dữ liệu công khai |
| SQL 402–405 chỉ buộc giao dịch chốt nằm trong hai trạng thái đã thu hoặc hoàn | Quy định giao dịch chốt là lần thu hợp lệ duy nhất. Khi đã có lần chốt, dịch vụ phải từ chối mở lần mới, kể cả sau hoàn. Đưa lần thu ngoài dự kiến vào đối soát riêng |
| SQL 688–719 và 810–818 có nhiều CHECK nhưng chưa đồng bộ các bảng | Dịch vụ duy nhất chuyển trạng thái dưới khóa dòng, kiểm tra trạng thái hiện tại, người thao tác và lịch sử trong cùng transaction. Tách thời điểm bắt đầu giao và giao thành công để tính doanh số |
| SQL 434–489 lưu thư và chat, chưa có người nhận hỗ trợ cụ thể, nguồn và mã yêu cầu chat | Bổ sung định danh sự kiện mail chống lặp, số lần thử. Mở rộng phiên, tin và dùng hai bảng RAG theo [hướng dẫn](06-chatbot-rag.md) |

**Hoàn tiền** cần trạng thái chờ, thành công và thất bại. Đề xuất bảng `yeu_cau_hoan_tien` với khóa chính, FK thanh toán, mã yêu cầu duy nhất, mã hoàn Stripe duy nhất khi có, số tiền, trạng thái, người yêu cầu, lý do, thời điểm đề nghị, hoàn thành, mã lỗi an toàn. Khóa việc tạo hai yêu cầu đang mở hoặc thành công cho cùng lần thu. Chỉ hoàn toàn phần. Sau một lỗi rõ ràng admin mới được thử lại. Sự cố không rõ kết quả cần đối soát trước.

## 4. MySQL đã triển khai đến đâu

Dùng MySQL 8.4 cho Docker và MySQL 8.0.16 trở lên nếu cài trực tiếp. Nhóm cần [CHECK được thực thi](https://dev.mysql.com/doc/refman/8.4/en/create-table-check-constraints.html) để chặn dữ liệu sai. [Hướng dẫn khởi tạo](10-cai-dat-mysql.md) mô tả cả hai cách.

Đã thử trên một máy chủ MySQL 8.0.46 tạm, tách khỏi dữ liệu thật. Kết quả lũy kế lấy từ `information_schema.TABLE_CONSTRAINTS`.

| Tệp vừa nạp | Bảng có khóa chính | UNIQUE | Khóa ngoại | CHECK |
| --- | ---: | ---: | ---: | ---: |
| [01-shop.sql](../database/mysql/01-shop.sql) | 21 | 28 | 27 | 107 |
| [02-rag.sql](../database/mysql/02-rag.sql) | 23 | 31 | 30 | 114 |

Bản BE giữ các cột JSON và cột sinh nằm trong khối `/*!50708 ... */` của tệp gốc. Cả hai tệp BE đều dùng DB đang chọn, không có lệnh xóa bảng. Bản thử từ chối hai phiên bản đang dùng của cùng nguồn và vector sai số chiều. [Truy vấn RAG](../database/queries/rag.sql) đã qua các ca dùng từ khóa, cosine và kết hợp trên dữ liệu giả, loại bản nháp, nguồn hết hạn, mẫu xe ngoài phạm vi và model khác. Chưa đo độ đúng hay tốc độ của chatbot với dữ liệu thực tế.

### Các quy tắc cần giữ khi viết Laravel

| Phần | Việc cần kiểm tra |
| --- | --- |
| Tên cột và kiểu dữ liệu | Ánh xạ đúng PK, FK `BIGINT UNSIGNED`, khóa tự tăng, tiền VND `DECIMAL(14,0)`, JSON và cờ 0/1. Dùng InnoDB, `utf8mb4`. Giữ collation riêng của SKU, mã ngoài và trạng thái |
| Mốc thời gian | Ghi và đọc theo UTC, đặt múi giờ phiên MySQL `+00:00`. Ánh xạ cột thời gian tiếng Việt và quy tắc `ON UPDATE`. Xuất ISO 8601, hiển thị theo giờ Việt Nam |
| Một dòng thỏa điều kiện | Giữ [cột tự sinh](https://dev.mysql.com/doc/refman/8.4/en/create-table-generated-columns.html) và UNIQUE của `ma_nguoi_dung_mac_dinh`, `khoa_anh_chinh`, `ma_don_hang_dang_mo`, `ma_don_hang_chot`. Không gửi giá trị vào các cột này khi ghi |
| Giao dịch đồng thời | Khóa dòng cần xử lý bằng [SELECT … FOR UPDATE](https://dev.mysql.com/doc/refman/8.4/en/innodb-locking-reads.html) trong transaction. Kiểm lại tồn, trạng thái và khóa chống lặp trước khi ghi. Hai kết nối thử cùng mua chiếc cuối |
| Danh mục | Khóa `UNIQUE(ma_danh_muc_cha, ten_danh_muc)` hiện tại cho phép trùng tên gốc vì [UNIQUE cho phép nhiều NULL](https://dev.mysql.com/doc/refman/8.4/en/create-index.html). NH kiểm dữ liệu trùng, thống nhất cách chuẩn hóa tên và chặn chu trình ở BE |

Ví dụ cho migration của NH. Chạy SELECT trước. Khi không còn dòng trùng, thêm khóa cho tên gốc và giữ nguyên khóa theo cha của danh mục con.

```sql
SELECT ten_danh_muc, COUNT(*) AS so_lan
FROM danh_muc WHERE ma_danh_muc_cha IS NULL
GROUP BY ten_danh_muc HAVING COUNT(*) > 1;

ALTER TABLE danh_muc
    ADD COLUMN ten_goc VARCHAR(150) GENERATED ALWAYS AS
        (CASE WHEN ma_danh_muc_cha IS NULL THEN ten_danh_muc ELSE NULL END) STORED,
    ADD UNIQUE KEY uq_danh_muc_ten_goc (ten_goc);
```

### Thứ tự bàn giao

1. MH và TK dựng hai DB phát triển và kiểm thử riêng. Nạp 01 rồi 02 đúng một lần cho mỗi DB trống. Tất cả thành viên dùng chung mốc 23 bảng và chỉ viết migration cho phần thay đổi.
2. MH ánh xạ tài khoản, thêm username và hạ tầng Laravel. NH kiểm hãng, danh mục. NC phụ trách địa chỉ, đánh giá, thư và khóa chống gửi lặp.
3. DH quản lý mẫu, SKU, ảnh, sổ kho và cờ nổi bật. CH quản lý giỏ, đơn và lịch sử. DQ kiểm thanh toán, webhook và bổ sung bảng hoàn tiền.
4. TK mở rộng phiên và tin nhắn, nạp nguồn đã duyệt, chạy kiểm thử truy hồi. NC cập nhật ERD theo DB sau migration, phân biệt bảng nghiệp vụ và hạ tầng.
5. Dựng lại trên DB thử trống, chạy migration bổ sung và seed. Thử rollback riêng migration mới trên DB thử. Kiểm tra dữ liệu hợp lệ lẫn vi phạm và so với PDF.

## 5. Mốc cho phép tích hợp

- [ ] Máy thứ hai chạy được theo hướng dẫn mà không chép `.env` của tác giả.
- [ ] FE đọc sản phẩm thật, đăng nhập và bị chặn đúng vai trò khi đổi phiên.
- [ ] Hai yêu cầu đồng thời không làm âm kho, tính tiền sai hoặc chốt hai lần.
- [ ] Dùng OAuth thật trên tài khoản thử, hộp thư Mailtrap, Stripe sandbox và RAG có nguồn. Ghi riêng chỗ chưa chạy được.
- [ ] Đối chiếu ERD trong PDF với MySQL sau khi nạp 23 bảng và chạy migration bổ sung.

Đã thử Docker với Laravel 13.48.0 và MySQL 8.4.11 trên máy phát triển. Ba migration tạo thêm sáu bảng hạ tầng cùng bảng theo dõi migration, tổng cộng 30 bảng. `GET /api/v1/health` trả về 200 và `GET /sanctum/csrf-cookie` trả về 204. Chưa xác minh tích hợp React, tài khoản dịch vụ hoặc mốc nộp chính thức.

---

[Quay về mục lục](README.md) · [Kế hoạch 19/12/2026 – 10/01/2027](03-ke-hoach-23-ngay.md)
