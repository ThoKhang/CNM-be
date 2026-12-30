# Bản thảo bàn giao Nguyễn Huỳnh · 30/12/2026

Bản đối chiếu FE [8d00f3c](https://github.com/ThoKhang/CNM/commit/8d00f3c) và BE [c412581](https://github.com/ThoKhang/CNM-be/commit/c412581). Hai nhánh công việc cục bộ trùng với `origin/develop`. Kiểm thử chạy trên Chrome và MySQL Docker riêng. Các đơn trong báo cáo là dữ liệu mô phỏng.

## K05 · Tìm kiếm và lọc theo biến thể

- Chọn **27,5″** ở 390 và 1280 px. Network và URL đều dùng `27.5`. Đổi từ trang 2 về trang 1, giữ lọc còn hàng và trả 2 sản phẩm với 4 SKU đúng cỡ bánh.
- Ca đen M và trắng L khớp bộ gợi ý chatbot. Lọc đen L trả rỗng. Trên cặp commit này, đợt trước cũng kiểm phản hồi cũ đến muộn và Back giữ bộ lọc, trang và danh sách.
- Ca đổi liên tiếp hãng Giant, màu xanh dương, khung M và giá tối đa 16 triệu giữ kết quả cuối `GCT3-B-M` và `GES3-B-M` dù phản hồi lọc hãng về sau. Mở chi tiết rồi Back khôi phục cùng URL, bộ lọc và trang 1.
- Ca tắt SKU thử `GCT3-A-S` trên MySQL riêng loại đúng SKU khỏi danh sách và thẻ chatbot. Giá thấp nhất trong ca này đổi từ 14.000.000 ₫ lên 14.990.000 ₫. Giao dịch kiểm thử được hoàn tác.
- API và truy vấn ứng viên khớp 9/9 ca. API dùng 8 câu SQL ở kích thước trang 1, 12 và 50, với một lượt đo khoảng 13, 16 và 16 ms.
- Chatbot khớp tập SKU trước xếp hạng 6/9 ca. Hai ca hỏi theo tiền tố `DH01-DEN-` bị hiểu thành mã đầy đủ. Tra mã hết hàng `SALS-A-49` vẫn trả thẻ báo hết hàng theo quy tắc tra mã trực tiếp.
- [Ảnh 390 px](bang-chung-30-12/k05-banh-275-390.png) · [Ảnh 1280 px](bang-chung-30-12/k05-banh-275-1280.png)

## K04 · Trang chủ

- Nhóm bán chạy trên MySQL thử xếp Giant Escape 3 trước Giant Contend 3, tương ứng 5 và 2 sản phẩm đã giao. Đơn có 8 sản phẩm đang chờ xác nhận được loại khỏi doanh số.
- Chrome ở 390 px hiển thị đúng hai thẻ với slug và mã biến thể từ API. Bấm thẻ đầu mở đúng trang chi tiết. Các nhóm mới, nổi bật và thương hiệu đã được kiểm ở lượt trước.
- Còn đối chiếu bằng đơn nhóm bàn giao và kiểm widget chat sau khi tích hợp. [Ảnh nhóm bán chạy trên mobile](bang-chung-30-12/k04-ban-chay-mobile.png)

## A02 · Đối chiếu 13 tiêu chí trên dữ liệu thử

Kỳ 28–29/12/2026 theo giờ Việt Nam. Có hai đơn đã giao và một đơn đã thu đang chờ xác nhận. Thu lúc 23:59 ngày 28/12, hoàn một khoản và ghi hai mốc giao sau nửa đêm ngày 29/12.

| Mã | Chỉ số | Kết quả đối chiếu API và Chrome |
| --- | --- | --- |
| A02-01 | Doanh thu | Thu 1.500.000 ₫, hoàn 200.000 ₫, thực thu 1.300.000 ₫. |
| A02-02 | Tổng đơn | 3 đơn trong kỳ. |
| A02-03 | Đơn theo trạng thái | 2 đã giao, 1 chờ xác nhận, các trạng thái khác bằng 0. |
| A02-04 | Khách hàng | 2 tài khoản khách. |
| A02-05 | Sản phẩm | 41 sản phẩm. |
| A02-06 | Đã bán | 7 sản phẩm theo lịch sử giao thành công. |
| A02-07 | Bán chạy | Giant Escape 3 bán 5, Giant Contend 3 bán 2. |
| A02-08 | Sắp hết | 39 SKU còn từ 1 đến 3. |
| A02-09 | Hết hàng | 17 SKU. |
| A02-10 | Biểu đồ doanh thu | Hai ngày hiển thị 1.500.000 ₫ và −200.000 ₫. |
| A02-11 | Biểu đồ đơn hàng | Các hàng trạng thái hiển thị đúng theo API. |
| A02-12 | Lọc theo kỳ | Chrome gửi đúng ngày 28–29/12. Ca trực tiếp trước đó xác nhận 366 ngày trả 200, 367 ngày trả 422. Còn nghiệm thu vị trí hiển thị lỗi ngày. |
| A02-13 | Đơn cần xử lý | Một đơn thử `NH-AUDIT-C` đã thu và đang chờ xác nhận. |

Laravel trả lỗi `den_ngay` cho kỳ 367 ngày, giao diện hiện lỗi bên dưới cả form. Phần này giữ nguyên theo yêu cầu. Còn đối soát với giao dịch của Quốc và chốt cách tính `thuc_thu` khi hoàn khoản thu không chốt. [Ảnh Dashboard](bang-chung-30-12/a02-doi-chieu-du-lieu-thu.png) · [Ảnh lỗi 422 thật](a02-dashboard-live/367-ngay-loi-422.png)

## Duyệt chéo RAG của Thọ Khang

Chạy PHPUnit trên BE `c412581` cho danh sách sản phẩm, trang chủ, Dashboard, xếp hạng tư vấn, phát hành nguồn, bài viết, hỏi thông số sản phẩm và phiên chat. Tổng cộng **63/63 test đạt**, 3.499 lần xác nhận. B04 vẫn cần bộ đề độc lập. Widget và luồng khách cần nghiệm thu khi có FE tích hợp.

## Nội dung hỏi ý kiến Khang

> Khang ơi, mình đã đối chiếu 9 ca tìm SKU giữa API danh sách và chatbot. Hai ca tìm theo tiền tố DH01-DEN- có kết quả trên web, còn chatbot hiểu thành mã đầy đủ nên không tìm thấy. Khi nhập mã SKU chính xác kèm “còn hàng”, chatbot vẫn tra mã và báo hết hàng. Khang xác nhận giúp mình phần nghiệm thu K05 có cần hỗ trợ tiền tố và áp dụng điều kiện còn hàng khi tra mã chính xác không nhé.
>
> K04 đã kiểm đúng thứ tự bán chạy trên đơn thử và mở đúng SKU ở 390 px. Khi có bản chat tích hợp hoặc bộ đơn nghiệm thu, cho mình xin mốc phiên bản hoặc dữ liệu thử để đối chiếu lại. Với A02, phiếu ngày 29/12 ghi lỗi 422 hiện tại ô tương ứng. Bản hiện tại báo lỗi của ô “Đến ngày” dưới cả form. Khang xác nhận giúp đây có phải tiêu chí cần xử lý trước khi đóng A02 không nhé.

Mốc gửi bản thảo cho Châu là 31/12. Các câu hỏi ở trên là nội dung dự kiến trao đổi với Khang.
