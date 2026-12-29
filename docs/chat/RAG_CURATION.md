# 3.1C · Rà soát nguồn và thử tư vấn với một phần kho đã duyệt

> **3.2C · 29/12/2026** · [Phạm vi hiện tại và cách chạy](RAG_REVIEW_32C.md). Local đã duyệt 137 nguồn, còn 13 mã chờ xác minh và 5 mã minh họa. Các số liệu bên dưới ghi nhận lần kiểm trước.

**Ngày 29/12/2026** · Backend VELO7 · Nhánh `featurebe/thokhang-rag`, nền `a97b766`. Xem [phiếu biên tập theo mã](../../api/resources/rag/review.json), [hồ sơ hãng](RAG_MANUFACTURER_REVIEW.md), [FAQ và hướng dẫn](RAG_ARTICLE_REVIEW.md), [luồng duyệt qua API](RAG_KNOWLEDGE_BASE.md#3-duyệt-và-thu-hồi) và [bài thử MySQL](../../api/tests/Feature/KnowledgeCurationTest.php).

## 1. Đọc kết quả đúng cách

Trong bộ dữ liệu gồm 36 sản phẩm và 5 xe minh họa, có 155 mã khác nhau. Mỗi mã có thể có nhiều phiên bản. Cột đề nghị là kết quả đối chiếu để admin xem xét từng bản. Lần kiểm tra trên máy phát triển còn **155 nháp mới nhất, 0 nguồn công khai**. Không có tài khoản nào được ghi nhận đã duyệt thay nhóm.

| Loại nguồn | Đề nghị xem xét duyệt | Cần xác minh | Minh họa | Tổng |
| --- | ---: | ---: | ---: | ---: |
| Hồ sơ `sp-` | 34 | 2 | 5 | 41 |
| Bảng cỡ `co-` | 21 | 3 | 0 | 24 |
| Hướng dẫn `hd-` | 23 | 17 | 0 | 40 |
| FAQ `faq-` | 3 | 47 | 0 | 50 |
| **Tổng** | **81** | **69** | **5** | **155** |

- `de_nghi_duyet` nghĩa là có căn cứ để chuyển người duyệt đọc lại. Với sản phẩm, hồ sơ mô tả cấu hình **tham khảo** của thị trường và đời hoặc mã hãng đã ghi. Cần đối chiếu xe, phụ kiện thực tế trước khi dùng để cam kết cấu hình giao hàng.
- `can_xac_minh` yêu cầu bổ sung bằng chứng. `minh_hoa` dành cho năm xe dựng mẫu. Hai nhãn này là khuyến nghị biên tập, không thay đổi quyền quyết định của admin. Luồng trả thẻ thương mại vẫn đọc trực tiếp MySQL và gắn cờ xe minh họa.
- `can_ra_soat_lai` xuất hiện nếu nguồn mới chưa có phiếu hoặc dấu không khớp. `khong_kha_dung` áp dụng khi chưa có bản hợp lệ, lệch nội dung, đã thu hồi, quá hạn hoặc sai trạng thái. Xem `loi` và `trang_thai` trước khi xử lý.
- `trang_thai` mô tả bản mới nhất trên MySQL. `phien_ban_cong_khai` cho biết bản mà bộ đọc vẫn cho phép trích. Có thể đang biên tập FAQ v2 trong khi khách còn đọc v1. `xac_minh=da_doi_chieu` chỉ xác nhận hồ sơ hãng khớp dấu dữ liệu, chưa nói AI được quyền trích.
- Các tên ở `doi_chieu` là đầu mối đề xuất kiểm tra theo [bảng yêu cầu](../07-bang-kiem-yeu-cau.md). Chỉ tài khoản thực hiện quyết định qua API mới ghi vào `nguoi_duyet`.

## 2. Thực hiện trên máy của nhóm

Dùng PowerShell trong `CNM-be`. Khởi động Docker theo [README](../../README.md). Máy mới cần có [catalog và dữ liệu showroom](../13-du-lieu-mau.md) để so đúng số lượng. Không xóa volume, chạy lại SQL gốc hoặc tạo bảng mới cho 3.1C.

```powershell
docker compose exec api php artisan rag:index --dry-run
docker compose exec api php artisan rag:index
docker compose exec api php artisan rag:audit --review
docker compose exec api php artisan rag:audit --source=co-giant-escape-3
docker compose exec api php artisan rag:audit --source=co-trek-domane-al-2-gen-4
docker compose exec api php artisan rag:evaluate --preview --top1
```

`rag:index` tạo nháp nếu dữ liệu thay đổi. Khi nâng cấp từ 3.1B, sáu bài hướng dẫn gốc và `hd-shimano-sram` có thêm phiên bản. Trên máy mới có thể là v1. Chạy lại nguyên dữ liệu sẽ không tạo trùng. Lịch đồng bộ catalog không tự nhập bài hướng dẫn.

`rag:audit` chỉ đọc. `--source` trả một dòng chi tiết nhưng vẫn kiểm toàn kho nên tổng, cảnh báo và mã thoát là của cả kho. `--strict` còn trả 1 khi thiếu duyệt hoặc còn cảnh báo. Một cảnh báo khung trong kết quả kỹ thuật có thể đi kèm nhiều hồ sơ cần xác minh nghiệp vụ.

Lọc các mã theo người cần đối chiếu, hoặc xem riêng các bản nháp đang đề nghị duyệt.

```powershell
$r = docker compose exec -T api php artisan rag:audit --review --json | ConvertFrom-Json
$r.tong
$r.nguon | Where-Object { $_.ra_soat.doi_chieu -like '*Đức Huy*' -and $_.ra_soat.ket_luan -eq 'can_xac_minh' } |
    Select-Object ma_nguon, @{Name='ViecCanKiem';Expression={$_.ra_soat.ghi_chu}}
$r.nguon | Where-Object { $_.trang_thai -eq 'ban_nhap' -and $_.ra_soat.ket_luan -eq 'de_nghi_duyet' } |
    Select-Object id, ma_nguon, phien_ban, tieu_de
```

## 3. Những nguồn cần giữ nháp

| Mã hoặc nhóm | Lý do và cách kiểm |
| --- | --- |
| `sp-trek-domane-al-2-gen-4` và `co-trek-domane-al-2-gen-4` | [Trek PL 5301359](https://www.trekbikes.com/pl/pl_PL/bikes/road-bikes/performance-road-bikes/domane/domane-al/f/F221-5/domane-al-2-gen-4/41587/5301359/) có 49, 52, 54 trong nhóm liên quan. SKU `TDA2-A-50` ghi 50. Kiểm tem, đời, thị trường và đơn nhập. Chỉ có khoảng cho 52 và 54. Không suy 49 thành 50 hay tự sửa tồn kho để hết cảnh báo. |
| `sp-specialized-diverge-e5` và `co-specialized-diverge-e5` | [Bản Claris](https://www.specialized.com/us/en/diverge-e5-shimano-claris/p/217060) và [hình Diverge](https://resources.specialized.com/image/SCOM-9828-Diverge-Vertical) có 49. [Bảng chung của hãng](https://media.specialized.com/size-charts/all-size-charts_12_16_2026.json) mục `1322511375` phần Metric ghi 48 và 50. Kiểm bản 2023 và bảng đúng chiếc nhập. Không dùng STR, EVO hay nội suy từ 48 và 50. |
| `co-trek-fx-2-gen-4` | [Trang US 5292983](https://www.trekbikes.com/us/en_US/bikes/hybrid-bikes/active-fitness-bikes/fx/f/F421/fx-2-gen-4/40815/5292983/) xác nhận cấu hình và hình học. Chưa đọc lại được khoảng chiều cao người lái của Gen 4 ở lần rà này. Giữ dữ liệu cũ để đối chiếu, chờ ảnh hoặc tài liệu đúng mẫu. Duyệt hồ sơ `sp-` riêng không mở bảng cỡ. |
| 17 hướng dẫn kỹ thuật | Xem các mã trong phiếu, gồm tương thích truyền động, phanh, bánh, lốp, lực siết, chăm sóc và an toàn. Cần người có chuyên môn kiểm nội dung, giới hạn phạm vi và lúc cần chuyển kỹ thuật viên. |
| 47 FAQ | Đã đọc theo [nhóm nghiệp vụ](RAG_ARTICLE_REVIEW.md). Kiểm hành vi trên giao diện kết nối đúng API và lưu bằng chứng đã che dữ liệu. Đặc biệt `faq-danh-gia` còn dựa vào K11, chưa thấy API đánh giá theo dòng đơn. Các FAQ chat còn chờ giao diện kết nối. Ba FAQ được đề nghị xem xét là `faq-ten-dang-nhap`, `faq-bien-the`, `faq-xem-3d`. |
| 5 xe showroom | `sp-aero-r1`, `sp-ridge-x3`, `sp-terra-g2`, `sp-city-s1`, `sp-di-hoc-01` chỉ minh họa. Không tự tạo bảng cỡ từ mô hình. |

Khi rà, đã so lại các khoảng cm đang lưu với bảng của 12 mẫu Giant, kể cả bản Talon 2 bánh 29, với hình hoặc dữ liệu Metric của Specialized, dữ liệu biến thể ba mẫu Cannondale và các bảng Trek đọc được. [Danh sách liên kết và cách quy đổi](RAG_MANUFACTURER_REVIEW.md) ghi từng mẫu. Một số trang giới hạn trình tải tự động. Việc mở được trang không chứng minh mọi thông số còn đúng trên xe của cửa hàng. Nếu trang không hiển thị đầy đủ, lưu bằng chứng đúng cấu hình và ngày kiểm trước khi quyết định.

## 4. Duyệt thử từng nguồn và thu hồi

1. Chọn mã, mở kết quả `--source`. So tiêu đề, nội dung, thông số, bảng cỡ, thời hạn, phiên bản và URL. Đối chiếu `sku_thieu_co` của bảng cỡ với danh mục. Hai mã `sp-` và `co-` có hai quyết định độc lập.
2. Đăng nhập admin theo [hợp đồng API](../08-hop-dong-api.md). Lấy `GET /api/v1/admin/knowledge/{id}`. So `data.ra_soat` với CLI. ID chỉ dùng ở chính máy đó. Khi cần công bố, gửi `POST /api/v1/admin/knowledge/{id}/publish` với trường `dau_noi_dung` vừa đọc. Không dùng `dau_ra_soat` làm khóa duyệt. Gặp 409 thì tải lại bản mới và kiểm nguyên nhân.
3. Kiểm `GET /api/v1/chat/knowledge/{ma_nguon}/{phien_ban}`. Nháp hoặc bản thu hồi trả 404. API công khai không gửi phiếu nội bộ hay danh tính người duyệt. Chạy `chat:advise` không có `--preview`, xem SKU, mã nguồn và các khoảng giao nhau.
4. Nếu phát hiện nội dung sai, gửi `POST /api/v1/admin/knowledge/{id}/revoke` với cùng dấu nội dung của bản đó. Kiểm lại URL, nguồn và thẻ chat. Không tái sử dụng ID đã thu hồi. Xem [tạo nháp mới](RAG_KNOWLEDGE_BASE.md#khi-dữ-liệu-thay-đổi).
5. Lưu mã, phiên bản, ngày kiểm, tài liệu hoặc thử nghiệm đã dùng, người kiểm, kết quả thực, phần chưa kiểm và quyết định. Không đưa cookie, token, đơn thật hoặc thông tin tài khoản vào báo cáo.

```powershell
docker compose exec api php artisan chat:advise "Giant Escape 3 cao 170cm" --json
docker compose exec api php artisan chat:advise "Giant Escape 3 cao 170cm" --preview --json
docker compose exec api php artisan chat:advise "Trek Domane AL 2 Gen 4 cao 168cm khung 50" --preview --json
```

Với dữ liệu mẫu, Escape 3 chưa duyệt bảng trả `thieu_nguon`. Xem trước hoặc duyệt hợp lệ thì có khung tham khảo S và M, SKU bán được là `GES3-A-M`. Câu Domane hỏi khung 50 vẫn trả `thieu_nguon` dù xem trước. Câu chỉ tra giá SKU là luồng riêng.

## 5. Duy trì phiếu sau thay đổi

[KnowledgeChecklist](../../api/app/Services/Rag/KnowledgeChecklist.php) tạo dấu từ mã, loại, nội dung, từ khóa đã lập chỉ mục, metadata, đường dẫn sản phẩm, hạn, khoảng cỡ và tập nhãn khung đang bán. ID tự tăng, giá và tồn không tham gia dấu. Nhóm có thể dùng chung tệp Git trên các máy khác nhau. Không đồng bộ quyết định của admin giữa các cơ sở dữ liệu.

Khi dấu lệch, đọc lại bằng `--source`, so với tài liệu mới, sửa dữ liệu gốc nếu cần rồi chạy `rag:index --source=...`. Chỉ sau khi kiểm mới cập nhật dấu `dau_hien_tai` vào đúng mã trong `review.json`, kèm kết luận, lý do và đầu mối. Không sao chép hàng loạt dấu mới để làm mất cảnh báo. Chạy lại bài thử và cập nhật số lượng mong đợi nếu nhóm thực sự đổi phạm vi duyệt.

Dấu biên tập không phát hiện thay đổi nội dung ở trang ngoài khi URL trong Git vẫn giữ nguyên, thay đổi chính sách chưa nhập hoặc khác biệt xe thực tế. Khi quy trình cửa hàng đổi, rà lại các FAQ liên quan dù mã chưa đổi. Cơ chế này không tải web khi phục vụ khách.

## 6. Chạy kiểm thử cách ly

```powershell
docker compose -p velo7-31c -f compose.cart-test.yaml run --rm -T api php artisan test --filter=KnowledgeCurationTest
docker compose -p velo7-31c -f compose.cart-test.yaml down
```

Bài thử dùng MySQL tạm và tài khoản tạo trong giao dịch. Chỉ duyệt những mã từ danh sách đề nghị, kiểm tra cả 400 câu, biên của 21 bảng, xem nguồn bằng API rồi thu hồi. Xem [kết quả và giới hạn](RAG_KNOWLEDGE_TEST_REPORT.md). Đây là tập phát triển đã dùng để sửa quy tắc. Cần đánh giá độc lập trước khi báo cáo độ chính xác trên câu hỏi mới.
