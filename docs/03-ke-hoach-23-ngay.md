# Kế hoạch 19/12/2026 – 10/01/2027 · Shop xe đạp

[Thư mục tài liệu](README.md) · Nhóm 7ae · Bản kế hoạch ngày 19/12/2026

## 1. Mốc cam kết và khả năng hoàn thành

Khoảng 19/12/2026 đến hết 10/01/2027 có **23 ngày lịch** theo giờ Việt Nam. Chọn 07/01 là ngày phải có bản nộp được. Ảnh ghi 08/01, nhóm yêu cầu kế hoạch tới 10/01, thiết kế CSDL ghi 11/01. Đề tài là shop xe đạp. TK xác minh giờ và kênh nộp ngay từ đầu. Khi chưa có xác nhận khác, không dựa vào 09–10/01 để kịp mốc 08/01.

**Ước lượng để ra quyết định**. Từ 19/12 đến 07/01 có 20 ngày, dành 01/01 làm ngày nghỉ. Nếu mỗi người làm được 3 giờ tập trung mỗi ngày còn lại, kể cả cuối tuần, nhóm có 7 × 19 × 3 = 399 giờ. Dành 20% để họp, duyệt chéo, sửa lỗi và xử lý sự cố, còn khoảng 319 giờ. Phần xây, tự kiểm và viết tài liệu của từng người ước 298–391 giờ. Kịch bản nhanh còn khoảng 21 giờ, kịch bản chậm thiếu khoảng 72 giờ. Tổng giờ không giải quyết được việc chờ API và tài khoản bên ngoài.

| Người | Giờ dự kiến | Đầu ra có thể tốn thêm thời gian |
| --- | --- | --- |
| Phạm Minh Huy | 45–59 | Xác thực đa kênh, quản lý phiên, phân quyền và phục hồi tác vụ mail |
| Nguyễn Huỳnh | 44–58 | Tìm kiếm theo SKU, đồng bộ bộ lọc, tối ưu truy vấn và dashboard |
| Trương Đức Huy | 35–46 | Sản phẩm, biến thể, ảnh, nhập hàng và sổ kho |
| Trần Công Huy | 47–61 | Giỏ, đặt đơn, khóa tồn đồng thời và phục hồi khi mất kết nối |
| Trương Ngọc Châu | 35–46 | Hồ sơ, địa chỉ, đánh giá, nội dung thư, nhật ký và PDF |
| Lê Duy Quốc | 45–59 | Thanh toán, xử lý sự kiện sai thứ tự, đối soát và hoàn tiền |
| Trần Văn Thọ Khang | 47–62 | RAG nhiều lượt, đánh giá độ chính xác, tốc độ và tích hợp bản nộp |

**Kiểm tra tải theo người.** Với 3 giờ/ngày và 20% dự phòng, mỗi người có khoảng 45,6 giờ làm phần được giao. Ngay ở mức ước lượng thấp, CH và TK mỗi người cần thêm khoảng 1,4 giờ. Ngày 19/12, DH nhận soạn dữ liệu tranh kho, NC nhận tổng hợp kết quả thử hội thoại để hỗ trợ hai phần này. Nếu vẫn vượt giờ, chốt thêm hai buổi ngắn hoặc chuyển phần kiểm thử giao diện cho người còn giờ. Giữ một chủ quyết định nghiệp vụ cho mỗi mã.

Nếu chỉ có 2 giờ/người/ngày trong 19 ngày thì còn khoảng 213 giờ sau dự phòng. Nếu bỏ toàn bộ cuối tuần và 01/01 thì chỉ còn 13 ngày, khoảng 218 giờ ở mức 3 giờ/người/ngày. Cả hai đều dưới mức ước tính nhanh. Ngày 19/12 từng người ghi giờ thật vào hai phiếu, tránh cộng hai lần giờ làm chung. Nếu thấp hơn kế hoạch, ghép cặp, điều chỉnh lịch ngay và nêu cụ thể phần cần xin giảng viên xác nhận.

## 2. Trình tự quyết định tiến độ

```mermaid
flowchart TD
    N[Nền React và Laravel cùng API mẫu] --> U[Phiên và địa chỉ]
    N --> P[Danh mục và SKU thật]
    U --> C[Giỏ và tạo đơn]
    P --> C
    C --> S[Thanh toán và webhook]
    S --> G[Xác nhận và giao]
    G --> V[Đánh giá và doanh thu]
    P --> R[RAG và thẻ xe]
    U --> R
    C --> R
    N --> M[Mailtrap và OAuth thử]
    V --> T[Kiểm thử hệ thống]
    R --> T
    M --> T
    T --> D[Dựng máy sạch và PDF]
```

Phụ thuộc cần ưu tiên là **tài khoản + SKU → đặt đơn → Stripe → giao → đánh giá và báo cáo**. DQ chạy Stripe độc lập bằng đơn giả từ đầu. TK thử tìm nguồn trước khi có giao diện hoàn chỉnh. Người chờ API dùng JSON mẫu đã thống nhất, rồi kiểm thử lại với BE thật.

## 3. Lịch từng ngày

Mã người, phần việc riêng và người duyệt ở [bảng phân công](04-phan-cong.md). Mỗi tối nhóm đối chiếu đầu ra với [bảng kiểm](07-bang-kiem-yeu-cau.md). Các ngày ghi thứ Bảy và Chủ nhật có công việc dự kiến cần xác nhận sức người.

| Ngày | Việc cần hoàn thành trong ngày | Kiểm chứng trước khi kết thúc |
| --- | --- | --- |
| T7 19/12 | TK chốt câu hỏi cho giảng viên, danh sách và giờ rảnh. MH/NH thử [mẫu nhánh và commit](09-quy-uoc-git.md) ở hai repo. Mỗi người đọc phiếu và ghi phụ thuộc | Bảng giờ thực, quyền truy cập hai repo, PR dự kiến, bản đầu hợp đồng API |
| CN 20/12 | MH xác nhận Laravel và Sanctum trên máy thứ hai, NH dựng React. TK kiểm 23 bảng nền và migration hạ tầng MySQL, thử JSON và FULLTEXT. NC lập mục lục PDF. DQ kiểm tra tài khoản thử. DH/CH chốt SKU, tồn và tiền | Cài được khung, FE gọi health, kiểm tra DB và lịch nộp. Nếu chưa có phản hồi ghi rõ trạng thái |
| T2 21/12 | MH tạo tài khoản, NH danh mục/hãng, DH mẫu/SKU, NC địa chỉ. CH và DQ chốt khóa đặt, trả. TK thử embedding tài liệu mẫu | Dữ liệu dùng chung có hai khách và admin. Đọc một SKU qua API. Thử truy vấn từ khóa và cosine trong MySQL |
| T3 22/12 | MH kiểm Google, Facebook, cookie. NC thử Mailtrap. DQ thử Checkout VND và listener. TK gọi mô hình và tìm nguồn. CH dựng giỏ | Có minh chứng thử từng dịch vụ hoặc báo trở ngại có người xử lý ngay trong ngày |
| T4 23/12 | NC giao K03. MH chặn sai quyền. NH/DH nối danh sách và chi tiết. CH thêm, sửa dòng. DQ và TK kiểm quyền đơn với dữ liệu mẫu | Một tài khoản thật đăng nhập, chọn địa chỉ, đọc xe và thêm biến thể |
| T5 24/12 | Hoàn A01, A04–05, K07. Ghép các migration, thử địa chỉ mặc định và ảnh chính. Lập danh sách phần phụ thuộc chưa xong | Dựng DB mới được, admin quản lý nhóm hàng, user bị chặn, giỏ giữ đúng dòng. Ước lượng lại lần 1 |
| T6 25/12 | DH hoàn A06–07 và bàn giao hàm ghi sổ kho. CH thử khóa SKU, giữ kho và bản chụp, DQ nối phiên vào đơn. NC/TK duyệt FAQ, DH giao bảng cỡ có nguồn. NC và DH giữ riêng 20 câu kiểm định | Một lần đặt thử giữ tồn và ghi lịch sử. Đổi giá gốc không sửa đơn cũ |
| T7 26/12 | Hoàn K01, K02, K08. CH/DH thử đặt lặp. MH/NC thử đăng nhập xã hội, gỡ liên kết, email tài khoản và chạy lại job lỗi. TK nạp tập đầu | Có đơn thật từ FE, giữ đúng hàng và mở được Stripe thử nghiệm |
| CN 27/12 | NH hoàn K05, so kết quả cùng bộ lọc với TK. DQ/CH nhận webhook, kiểm số tiền và chuyển chờ xác nhận. TK thử câu tiếng Việt, NC gắn thư thanh toán | Một khách đi từ tìm kiếm đến thanh toán. Gửi lại sự kiện không đổi kho |
| T2 28/12 | Hoàn K04, K06, A03, A08. Chạy trọn từ đăng nhập đến admin xác nhận. NC ráp bản thảo PDF. Đánh giá năng lực lần 2 | Trình diễn trực tiếp trên DB chung thử nghiệm. Ghi thiếu sót theo từng mã thay vì báo phần trăm cảm tính |
| T3 29/12 | Hoàn A09, A14. DH/CH thử hai khách mua chiếc cuối. DQ kiểm thời điểm hết hạn và sự kiện trễ. NC/MH thử mail lỗi, TK thử hỏi đơn của tài khoản khác | Có biên bản tồn trước/sau, tài khoản khác không lấy được đơn. Mail có log thử lại |
| T4 30/12 | Hoàn K09–11, A10, A12, H02–03. Chạy giao thành công, mua lại, đánh giá, hủy chưa trả, hủy đã trả và xử lý trễ | Ghi nhận chuỗi trạng thái, số lần thu và số lần trả kho. Đối chiếu đủ dữ liệu cho dashboard |
| T5 31/12 | DQ thử hoàn, NH tính báo cáo, TK/NC thử nhân viên nhận chat. Các thành viên hoàn thành chương cá nhân vòng 1 | Demo nội bộ lần 1, lưu hai mã commit chạy cùng nhau. Lập danh sách lỗi theo mức ảnh hưởng |
| T6 01/01 | Ngày nghỉ dự kiến. Không giao mốc chặn hay thay đổi cấu trúc DB | Có thể phục hồi bản demo 31/12. Không tính giờ ngày này vào kế hoạch |
| T7 02/01 | Hoàn K12, A02, A11, A13, H01, H04. Rà toàn bộ 259 dòng, kiểm đủ tám mail, hoàn và quyền. Ngừng thêm tính năng ngoài kế hoạch | Mọi dòng có minh chứng hoặc lỗi cụ thể. Gắn người xử lý và hạn sửa cho từng dòng chưa đạt |
| CN 03/01 | Đổi máy và người chạy. Thử luồng thành công, lỗi mạng, hết hàng, khóa tài khoản, sai vai trò, dữ liệu rỗng, điện thoại. NC ráp PDF | Có bản thử nghiệm thứ nhất và nhật ký kiểm tra của người độc lập |
| T2 04/01 | TK công bố Hit@4, độ chính xác và p95 từng luồng RAG theo B04. DQ/CH/DH chạy lại tranh chấp. MH thử quyền. NH kiểm UI và số liệu. NC kiểm mail và PDF | Mục tiêu không còn lỗi lộ dữ liệu, sai tiền, âm kho hoặc không khởi động. Nếu còn, tạm dừng đóng gói để sửa |
| T3 05/01 | Dựng từ hai bản clone mới, seed sạch, kiểm queue, lịch chạy, callback, build và kịch bản demo. Mỗi người chốt phiếu v1 | Máy không phải máy tác giả chạy được, ghi thời gian cài và lỗi còn lại. Có PDF gần cuối |
| T4 06/01 | Tổng duyệt có bấm giờ, so 259 dòng và phần bổ sung. Kiểm lịch sử tự phát triển, bí mật, nguồn ảnh, quyền xem repo và báo cáo | Bản dự kiến nộp, hai mã commit, PDF mở được, 14 phiếu đã có người duyệt hoặc nêu chỗ còn thiếu |
| T5 07/01 | TK và NC đóng gói, kiểm tải lại, xác nhận kênh nộp. Trưởng nhóm đã được xác nhận nộp ngay khi được phép | Trước 18h giờ Việt Nam có bộ sẵn nộp hoặc biên nhận. Nếu kênh chưa mở, ghi người trực nộp và giờ mở |
| T6 08/01 | Mốc sớm ghi trên ảnh. Kiểm tra biên nhận, nếu kênh vừa mở thì nộp trước giờ chính thức. Kiểm tra quyền đọc của người chấm | Có thời gian, liên kết hoặc xác nhận tiếp nhận. Không tự hiểu hạn là hết ngày |
| T7 09/01 | Rà phản hồi, chuẩn bị giải thích phần từng người, sao lưu bản đã nộp và ghi lỗi phát hiện sau nộp | Phân biệt bản đã nộp và bản sửa. Chỉ cập nhật bài nộp khi được phép |
| CN 10/01 | Đóng kế hoạch. Đối chiếu 14 báo cáo và bằng chứng, tập trả lời câu hỏi, kiểm tra bản sao ngoại tuyến. Nếu hạn xác nhận muộn hơn và chưa nộp, chốt trong hôm nay | Có biên bản cuối ghi mã phiên bản, mục đạt, chưa đạt, người chịu trách nhiệm và tình trạng nộp |

## 4. Cách theo dõi và xử lý trễ

- Trước buổi làm, mỗi người ghi 3 dòng gồm việc đã kiểm chứng, việc tiếp theo và điều đang chờ. Cuối buổi cập nhật giờ còn lại, PR và kết quả test vào đúng phiếu. Đề xuất họp 15 phút lúc 20h30. Đổi giờ theo lịch học.
- Tính tỷ lệ nghiệm thu bằng số dòng Word có bằng chứng và người duyệt chia 259. Theo dõi B01–B06 riêng. Một mục có nhiều dòng dễ vẫn có thể ít công hơn chức năng thanh toán. Ước lượng lại số giờ thực tế còn cần cho từng người.
- Khi phụ thuộc chậm hơn một buổi hoặc dự báo thiếu trên 4 giờ cho một người, báo TK ngay. NH hỗ trợ giao diện CH, MH hỗ trợ kiểm quyền và tích hợp cho TK, NC hỗ trợ soạn nguồn và kiểm hội thoại, DH chuẩn bị dữ liệu tồn, DQ cùng CH kiểm giao dịch. Chuyển việc bằng PR ghi rõ chủ mới, tránh hai người sửa cùng một migration.
- Nếu ngày 22/12 vẫn thiếu quyền bên ngoài, chạy thử giao diện và hợp đồng bằng dữ liệu mô phỏng song song với việc xin tài khoản test hợp lệ. Ghi rõ trạng thái chưa tích hợp. Nếu ngày 28/12 chưa thanh toán được, ưu tiên cả nhóm sửa luồng đặt và webhook trước khi làm đẹp.
- Khi thiếu thời gian, dừng hiệu ứng, cá nhân hóa, chatbot streaming, hạ tầng bổ sung và các ý tưởng ngoài tài liệu. Giữ toàn bộ 259 dòng trong bảng kiểm. Nếu vẫn thiếu, xin quyết định phạm vi và báo trung thực mã bị ảnh hưởng. Không đánh dấu hoàn thành thay cho phần bị hoãn.

## 5. Hồ sơ bàn giao và buổi bảo vệ

**PDF** gồm đề tài đã xác nhận, yêu cầu, người dùng, kiến trúc và ERD thật, luồng đơn và webhook, công nghệ và lý do, ví dụ màn hình, thiết kế RAG, cách kiểm thử và kết quả, hạn chế, phân công, liên kết mã nguồn, tài liệu tham khảo. NC kiểm mục lục, dấu tiếng Việt, số trang, ảnh, liên kết và đối chiếu phiên bản.

**Demo dự kiến 10 phút**. MH đăng nhập và quyền 1 phút. NH lọc 1 phút. DH giải thích SKU và tồn 1 phút. CH tạo đơn 1 phút. DQ thanh toán và webhook 2 phút. NC trình bày thư và đánh giá trên đơn đã giao 1 phút. TK tư vấn có nguồn và từ chối xem đơn người khác 2 phút. Còn 1 phút cho thống kê và tổng kết. Chuẩn bị ảnh hoặc video do nhóm tự ghi cho tình huống mạng lỗi, giới thiệu rõ đây là minh chứng đã ghi.

**Kiểm tra chéo**. Người không viết module chạy từ hướng dẫn, đối chiếu dữ liệu thử và mã commit. Lưu bản source FE, BE, PDF, danh sách phiên bản, hướng dẫn chạy, tài khoản demo qua kênh được phép và biên nhận. Tránh đóng gói `.env`, khóa dịch vụ, dữ liệu thật, `node_modules` và `vendor`.

---

[Quay về mục lục](README.md) · [Phân công bảy thành viên](04-phan-cong.md)
