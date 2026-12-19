# Đánh giá hiện trạng · Shop xe đạp

[Thư mục tài liệu](README.md) · Nhóm 7ae · Bản kế hoạch ngày 19/12/2026

## Kết luận ngày 19/12/2026

**Đề tài shop xe đạp đã được xác nhận. Nhóm có thể bắt đầu triển khai. Chưa đủ điều kiện để chạy thử hoặc cam kết xong toàn bộ.** Tài liệu nghiệp vụ khá cụ thể, đặc biệt ở biến thể xe và truy vết thanh toán. Trở ngại lớn là chưa có khung ứng dụng, chưa có migration PostgreSQL, chưa chứng minh các tích hợp và có ba mốc thời gian khác nhau. [Kế hoạch](03-ke-hoach-23-ngay.md) dành ngày 07/01 để đóng gói trước mốc sớm nhất.

## 1. Đã kiểm tra những gì

Kiểm kê **sáu tệp đầu vào** trong cây làm việc trước khi viết tài liệu, gồm cả nội dung bảng và tiêu đề trong Word. Xem trạng thái, nhánh, commit và remote cục bộ của Git. Thư mục nội bộ `.git` dùng cho quản lý phiên bản. Kết quả phản ánh bản cục bộ tại thời điểm đọc, không khẳng định nội dung chưa tải về từ GitHub.

| Tệp gốc tính từ DoAnCMN | Bằng chứng | Nhận định |
| --- | --- | --- |
| `1797002023811_1677261818904073145_g5192990543444597742_2aba0c7a314a535907f4275ae9e4b4fb.jpg` | Nhóm 5–8 người, gửi danh sách, thời gian 08/01/2027, mã nguồn và PDF, cấm lấy source trên mạng | Bảy người phù hợp. Cần xác nhận hạn nộp, cách hiểu CRUD, người đại diện và ngày gửi danh sách |
| `ChucNangBackEnd.docx` | Phần I có 12 mục, II có 14, III có 4. Tổng 107 + 116 + 36 = 259 dòng | Bao gồm cả hành vi giao diện như phóng ảnh, chọn tất cả. Không quy đổi thành 259 API riêng |
| `Thiet_Ke_Co_So_Du_Lieu_Shop_Xe_Dap.docx` | Phần đầu ghi xe đạp, hạn 11/01/2027. Phần 1–3 có 18 bảng và bảng tổng hợp 22 quan hệ | Có ích cho phân tích. Cần vẽ lại ERD theo migration cuối |
| `CNM/README` | Nhóm 7ae, đúng bảy họ tên, chưa chỉ định trưởng nhóm | Chưa có hướng dẫn chạy, bản React, script build hoặc test |
| `CNM/Shop_Xe_Dap_MySQL.sql` | Đã đọc 828 dòng. Đếm được 21 lệnh tạo bảng, 27 khóa ngoại và 107 CHECK, gồm 63 CHECK bổ sung | Là bản MySQL ở repo FE. Có 21 lệnh DROP TABLE và chưa có dữ liệu mẫu. Không thực thi để kiểm kê |
| `CNM-be/Readme` | Chỉ có chữ `backend` | Chưa có Laravel, cấu hình mẫu, migration, route, queue, test hay hướng dẫn dựng |

Git ban đầu sạch trên `main`. FE tại [6f499ce](https://github.com/ThoKhang/CNM/commit/6f499ce), BE tại [09346da](https://github.com/ThoKhang/CNM-be/commit/09346da). Tên repo thực tế là [CNM](https://github.com/ThoKhang/CNM) và [CNM-be](https://github.com/ThoKhang/CNM-be). Chưa có bằng chứng để chấm tỷ lệ phần trăm tính năng chạy được. Không suy đoán nhóm đã hay chưa đăng ký tài khoản dịch vụ chỉ từ cây mã.

## 2. Quyết định cần chốt và rủi ro

| Mức | Vấn đề và ảnh hưởng | Đề xuất xử lý và người theo dõi | Bằng chứng kết thúc |
| --- | --- | --- | --- |
| Đã chốt | Website bán xe đạp và phụ kiện | Thiết kế danh mục, SKU, lọc theo cỡ, tư vấn và dữ liệu thử đều dùng nghiệp vụ xe đạp | Nhóm đã xác nhận phạm vi. TK theo dõi riêng việc gửi danh sách vì ảnh không ghi ngày gửi tuyệt đối |
| Chặn lịch | 08/01 trong ảnh, 10/01 theo yêu cầu nhóm, 11/01 trong Word | TK chốt giờ, kênh và cách nộp. Sẵn sàng trước 08/01. Nếu đã mở cổng thì nộp ngay 07/01 | Có bằng chứng tiếp nhận đúng hạn |
| Chặn tích hợp | Thiếu dự án nền, CSDL mục tiêu khác SQL | MH dựng Laravel, NH dựng React, TK chuẩn bị pgvector. Chuyển quy tắc sang migration tại BE | Máy khác khởi động được, FE đọc dữ liệu seed từ PostgreSQL |
| Cao | Ảnh yêu cầu username/password và CRUD. Word chỉ có email, quản trị chủ yếu khóa và mở | MH thêm `ten_dang_nhap` duy nhất sau chuẩn hóa, cho đăng nhập bằng username hoặc email, không cho username chứa @. Đề xuất CRUD hồ sơ, admin tạo/sửa và vô hiệu hóa có kiểm soát. Xác nhận yêu cầu xóa thực tế | Hai kiểu đăng nhập, admin/user bị phân quyền đúng, chứng minh CRUD theo tiêu chí đã chốt |
| Cao | OAuth, Mailtrap, Stripe, mô hình và extension chưa được chứng minh trên máy demo | MH, NC, DQ, TK chạy thử riêng trước 22/12. Kiểm tra quyền app Facebook, tài khoản test, callback, Stripe có hỗ trợ VND trên tài khoản thử, quota AI | Có log thử đã che khóa. Kết quả mô phỏng phải gắn nhãn |
| Cao | Tồn và thu tiền có thể thay đổi đồng thời | DH, CH, DQ thử SKU còn 1, bấm lặp, webhook trễ, hoàn lỗi, đóng trình duyệt | Chỉ một đơn giữ thành công, số dư kho và số lần thu/hoàn khớp |
| Cao | SQL chưa có kho tri thức. Word không cung cấp bảng cỡ xe, quy định đổi trả hay bảo hành thực tế | DH và NC cung cấp dữ liệu tự soạn có phạm vi áp dụng. TK duyệt nguồn trước nạp, chưa có nguồn thì hỏi lại hoặc chuyển admin | Bộ câu hỏi giữ riêng và dẫn chứng đã kiểm tra |
| Cao | 259 dòng, 7 người, thời gian có cuối tuần và ngày 01/01 | Mỗi người báo số giờ có thể làm vào 19/12, kiểm tra lại ngày 24 và 28/12 | Dự báo phần còn lại theo giờ và bằng chứng tích hợp |
| Vừa | Chưa có người phụ trách PDF chính thức, thiếu mẫu giao diện, thiếu quy trình duyệt | NC gom báo cáo, NH thống nhất bố cục, TK điều phối tạm thời. Mỗi người viết phần của mình | Mục lục, bản nháp, 14 phiếu có bằng chứng, hai người kiểm PDF |

## 3. Những gì nên giữ và những điểm cần sửa

Giữ cách đặt tên tiếng Việt không dấu dạng `snake_case`, phân tách mẫu và SKU, lưu giá khi mua, hạn thanh toán, khóa chống lặp, ảnh theo biến thể, sổ kho và kiểm soát đúng một chủ phiên chat. Dùng quy tắc nghiệp vụ trong bản SQL chi tiết hơn làm điểm xuất phát, dùng [migration Laravel](https://laravel.com/docs/13.x/migrations) đã kiểm thử làm chuẩn triển khai.

| Đối chiếu Word và dòng trong SQL | Lựa chọn đề xuất cho PostgreSQL |
| --- | --- |
| SQL 13–47 tự cảnh báo xóa bảng. Ghi chú 15–16 khác lệnh 19–23 thực sự tạo và chọn DB | Giữ file gốc làm tư liệu. Không import, không chạy trên DB chung. Tạo DB riêng ngoài migration, tuyệt đối tách môi trường test |
| Word bảng 1–3 và SQL 52–112 chưa có username. `quan_huyen` bắt buộc trong Word nhưng cho trống ở SQL | Bổ sung username chuẩn hóa và kiểm tra duy nhất không phân biệt hoa thường cho cả email, username. Cho quận/huyện trống. Địa chỉ mặc định dùng chỉ mục duy nhất có điều kiện |
| Word bảng 6–8 cho phép cỡ NULL, SQL 148–234 dùng `khong_ap_dung` và FK kép cho ảnh | Thống nhất giá trị quy ước cho phụ kiện và ẩn khi hiển thị. Giữ FK kép. Xác định nổi bật bằng cờ `noi_bat` bổ sung, banner dùng cấu hình tĩnh do nhóm quản lý |
| Word bảng 9 nối thẳng user, sản phẩm và đơn. SQL 343–356 nối vào dòng mua | Theo SQL để ràng buộc một lần nhận xét cho từng dòng. BE suy ra chủ, trạng thái đã giao và sản phẩm qua đơn, dòng và SKU. Không cho đổi sản phẩm gốc của SKU đã bán |
| Word bảng 12–14 dùng giá có phần lẻ, nhắc COD, USD và đơn mới chờ xác nhận. SQL 269–339, 360–406 cho Stripe, VND và chờ trả | Dùng `numeric(14,0)`, kiểm giới hạn thu thực tế trước khi mở phiên. Tách trạng thái tiền, đơn và yêu cầu hoàn. Lưu dấu yêu cầu để so nội dung khi gửi lại cùng khóa |
| Word gộp payload vào giao dịch. SQL 492–577 bổ sung `su_kien_webhook_stripe`, `lich_su_trang_thai_don_hang`, `lich_su_ton_kho` | Giữ cả ba. Chỉ lưu trường sự kiện cần đối soát, giới hạn quyền và thời hạn lưu. Không dùng toàn bộ payload làm dữ liệu công khai |
| SQL 402–405 chỉ buộc giao dịch chốt nằm trong hai trạng thái đã thu hoặc hoàn | Quy định giao dịch chốt là lần thu hợp lệ duy nhất. Khi đã có lần chốt, dịch vụ phải từ chối mở lần mới, kể cả sau hoàn. Đưa lần thu ngoài dự kiến vào đối soát riêng |
| SQL 688–719 và 810–818 có nhiều CHECK nhưng chưa đồng bộ các bảng | Dịch vụ duy nhất chuyển trạng thái dưới khóa dòng, kiểm tra trạng thái hiện tại, người thao tác và lịch sử trong cùng transaction. Tách thời điểm bắt đầu giao và giao thành công để tính doanh số |
| SQL 434–489 lưu thư và chat, chưa có người nhận hỗ trợ cụ thể, nguồn và mã yêu cầu chat | Bổ sung định danh sự kiện mail chống lặp, số lần thử. Mở rộng phiên, tin và hai bảng RAG theo [hướng dẫn](06-chatbot-rag.md) |

**Hoàn tiền** cần trạng thái chờ, thành công và thất bại. Đề xuất bảng `yeu_cau_hoan_tien` với khóa chính, FK thanh toán, mã yêu cầu duy nhất, mã hoàn Stripe duy nhất khi có, số tiền, trạng thái, người yêu cầu, lý do, thời điểm đề nghị, hoàn thành, mã lỗi an toàn. Khóa việc tạo hai yêu cầu đang mở hoặc thành công cho cùng lần thu. Chỉ hoàn toàn phần. Sau một lỗi rõ ràng admin mới được thử lại. Sự cố không rõ kết quả cần đối soát trước.

## 4. Cách chuyển MySQL sang PostgreSQL 17

| Thành phần | Xử lý |
| --- | --- |
| `AUTO_INCREMENT`, `UNSIGNED`, bộ mã, `USE`, `ENGINE` | Dùng khóa bigint tự tăng từ migration hoặc cột [identity](https://www.postgresql.org/docs/17/ddl-identity-columns.html). FK khớp kiểu. Bổ sung CHECK dương khi cần, DB UTF-8 |
| `/*!50708 ... */` | Trích nội dung thật của JSON, cột tính và khóa. Nếu coi là comment sẽ mất ràng buộc |
| `JSON_TYPE`, `BOOLEAN IN (0,1)` | Chuyển sang `jsonb` và [jsonb_typeof](https://www.postgresql.org/docs/17/functions-json.html) với `'array'`, `'object'` chữ thường. Dùng boolean thực |
| `COLLATE utf8mb4_*`, regex | Quy định rõ email, tên đăng nhập, slug, SKU, mã do Stripe cấp có phân biệt hoa thường đến đâu. Chuẩn hóa ở một chỗ, kiểm tra regex tương thích `~` và dữ liệu tiếng Việt |
| `ON UPDATE CURRENT_TIMESTAMP` | Dùng `timestamptz`, lưu mốc tuyệt đối, xuất ISO 8601. Ánh xạ Eloquent theo tên cột, cập nhật thủ công nếu ghi bằng Query Builder |
| `KEY`, cột sinh chỉ để kiểm uniqueness | Dùng chỉ mục theo truy vấn và [partial unique index](https://www.postgresql.org/docs/17/indexes-partial.html). Bổ sung index cho FK hay tra cứu. Kiểm tra giới hạn tên định danh khi sinh tên dài |
| `UNIQUE(ma_danh_muc_cha, ten_danh_muc)` dòng 645–646 | NULL ở gốc có thể lọt trùng. Dùng [NULLS NOT DISTINCT](https://www.postgresql.org/docs/17/ddl-constraints.html) cho cặp này sau chuẩn hóa, vẫn phải chặn chu trình ở BE |

Ví dụ sau áp dụng trong migration sau khi tạo bảng và thống nhất tên. Thay các quy tắc MySQL tương ứng, tránh tạo hai lần.

```sql
CREATE UNIQUE INDEX uq_dia_chi_mac_dinh
    ON dia_chi_nguoi_dung (ma_nguoi_dung) WHERE la_dia_chi_mac_dinh;
CREATE UNIQUE INDEX uq_anh_chung
    ON hinh_anh_san_pham (ma_san_pham)
    WHERE la_anh_chinh AND ma_bien_the IS NULL;
CREATE UNIQUE INDEX uq_anh_bien_the
    ON hinh_anh_san_pham (ma_san_pham, ma_bien_the)
    WHERE la_anh_chinh AND ma_bien_the IS NOT NULL;
CREATE UNIQUE INDEX uq_lan_mo
    ON thanh_toan (ma_don_hang)
    WHERE trang_thai_thanh_toan IN ('chua_thanh_toan','dang_xu_ly');
CREATE UNIQUE INDEX uq_lan_chot
    ON thanh_toan (ma_don_hang) WHERE la_giao_dich_chot;
ALTER TABLE danh_muc ADD CONSTRAINT uq_ten_cung_cha
    UNIQUE NULLS NOT DISTINCT (ma_danh_muc_cha, ten_danh_muc);
```

### Thứ tự migration và người giữ dữ liệu

1. MH tạo tài khoản, liên kết, mã xác thực. NC tạo địa chỉ. NH tạo hãng và danh mục.
2. DH tạo mẫu, biến thể và ảnh. CH tạo giỏ, dòng giỏ, đơn, dòng đơn và lịch sử trạng thái.
3. DH nối sổ kho sau khi có đơn. NC thêm đánh giá và lịch sử thư. DQ thêm thanh toán, webhook và yêu cầu hoàn.
4. TK tạo phiên, tin nhắn, nguồn và đoạn RAG sau khi có user, sản phẩm và extension. MH quản lý bảng hạ tầng cho session, cache, queue, tránh scaffold tạo bảng user thứ hai.
5. Dựng mới DB thử, chạy migration và seed, rollback trên DB thử rỗng thuộc cá nhân, dựng lại. Kiểm tra từng ràng buộc bằng ca hợp lệ và ca vi phạm. Lập bảng đối chiếu 21 bảng gốc, bảng bổ sung và FK thay đổi trong PDF. Không dùng số bảng làm tiêu chí duy nhất.

## 5. Mốc cho phép tích hợp

- [ ] Máy thứ hai chạy được theo hướng dẫn mà không chép `.env` của tác giả.
- [ ] FE đọc sản phẩm thật, đăng nhập và bị chặn đúng vai trò khi đổi phiên.
- [ ] Hai yêu cầu đồng thời không làm âm kho, tính tiền sai hoặc chốt hai lần.
- [ ] Dùng OAuth thật trên tài khoản thử, hộp thư Mailtrap, Stripe sandbox và RAG có nguồn. Ghi riêng chỗ chưa chạy được.
- [ ] Đối chiếu file PDF với bản triển khai, không để ERD 18 bảng hoặc MySQL nếu mã đã dùng PostgreSQL.

Đây là phân tích tĩnh và phương án xử lý. Chưa có ứng dụng để chạy bộ test, chưa chạy SQL, chưa xác minh tài khoản dịch vụ hoặc việc giảng viên đã chấp thuận mốc nào.

---

[Quay về mục lục](README.md) · [Kế hoạch 19/12/2026 – 10/01/2027](03-ke-hoach-23-ngay.md)
