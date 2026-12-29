# 3.2C · Kiểm chứng hướng dẫn kỹ thuật và cấu hình xe

Ngày 29/12/2026 · Backend `featurebe/thokhang-rag`, nền `ae63998` · Docker development, MySQL mẫu. [So với 3.2B](RAG_RELEASE_32.md) · [Kết quả đo](benchmark-32c.json) · [Phiếu nguồn](../../api/resources/rag/review.json)

## 1. Phạm vi

Đã rà 20 trong 30 mã cần xác minh. Cho phép dùng 16 hướng dẫn chung và hồ sơ cấu hình tham khảo của Specialized Diverge E5. Giữ lại 3 mã có dữ liệu xung đột và 10 FAQ cần kiểm tra luồng thực tế. 5 xe minh họa vẫn tách riêng. Không sửa nhãn SKU, bảng cỡ, giá hay tồn kho. Không gọi dịch vụ AI.

| Loại | Số mã | Đã duyệt trước | Đã duyệt sau | Chờ | Minh họa |
| --- | ---: | ---: | ---: | ---: | ---: |
| Hồ sơ sản phẩm | 41 | 34 | 35 | 1 | 5 |
| Bảng cỡ theo mẫu | 24 | 22 | 22 | 2 | 0 |
| Hướng dẫn | 40 | 24 | 40 | 0 | 0 |
| FAQ | 50 | 40 | 40 | 10 | 0 |
| Tổng | 155 | 120 | 137 | 13 | 5 |

Đây là đối chiếu tài liệu công khai cho kho mẫu. Chưa kiểm tra xe vật lý hoặc nhận xác nhận từ kỹ thuật viên. Cột `doi_chieu` trong phiếu chỉ đầu mối phụ trách của nhóm. Quyết định trên máy phát triển được ghi bằng phiên quản trị thử của máy đó.

## 2. Bằng chứng cho từng bài

[GuideEvidence](../../api/app/Services/Rag/GuideEvidence.php) gắn từng kết luận với dấu nội dung bài, ngày đối chiếu, phạm vi và liên kết do nhóm chọn trong [GuideReferences](../../api/app/Services/Rag/GuideReferences.php). Các tài liệu về linh kiện cụ thể chỉ làm căn cứ trong phạm vi chúng mô tả. Chẳng hạn tài liệu SRAM Eagle không thể xác nhận một tổ hợp khác. Không tải trang hãng trong lúc tìm kiếm.

| Ca | Mã | Tài liệu đối chiếu | Giới hạn tư vấn |
| --- | --- | --- | --- |
| C001 | `hd-phanh-dia` | [REI](https://www.rei.com/learn/expert-advice/rim-vs-disc-brakes.html) · [Shimano tr. 78](https://si.shimano.com/en/pdfs/dm/GN0001/DM-GN0001-26-ENG.pdf#page=78) | So sánh cơ cấu truyền lực. Tay phanh hụt hoặc rò dầu cần kiểm tra trực tiếp. |
| C002 | `hd-shimano-sram` | [Shimano](https://productinfo.shimano.com/en/compatibility) · [SRAM Eagle](https://support.sram.com/hc/en-us/articles/5928600310555-Can-I-use-non-SRAM-cassettes-with-my-SRAM-Eagle-drivetrain) | Cần mã linh kiện và bảng tương thích đúng thế hệ. Số cấp không xác nhận lắp chung. |
| C003 | `hd-sang-so` | [Trek](https://www.trekbikes.com/us/en_US/how-to-shift-gears/) · [REI](https://www.rei.com/learn/expert-advice/bike-gears-and-shifting.html) | Chỉ áp dụng cho đề ngoài hoạt động bình thường. Xích trượt liên tục cần dừng xe. |
| C004 | `hd-lop-rong` | [Schwalbe kích thước](https://www.schwalbe.com/en/technology-faq/tire-dimensions/) · [Schwalbe cỡ lốp](https://www.schwalbe.com/en/technology-faq/tire-sizes/) | Phải kiểm tra cả vành, khung, phuộc và khoảng hở. Không kết luận vừa một mẫu xe cụ thể. |
| C005 | `hd-ap-suat` | [Schwalbe áp suất](https://www.schwalbe.com/en/technology-faq/tire-pressure/) · [Schwalbe vành](https://www.schwalbe.com/en/tubeless-racing-bike-requirement/) | Không đưa ra mức bơm cụ thể. Cần giới hạn của cả lốp và vành, tải và điều kiện sử dụng. |
| C006 | `hd-truoc-khi-di` | [Trek tr. 10](https://media.trekbikes.com/image/upload/TK_Bicycle_OwnersManual_EN-GB_Rev4_Oct2021_WEB.pdf#page=10) · [REI](https://www.rei.com/learn/expert-advice/bike-maintenance.html) | Kiểm tra trước khi đi không thay thế sửa chữa. Dừng nếu bánh lỏng hoặc phanh yếu. |
| C007 | `hd-rua-xe` | [Trek tr. 50](https://media.trekbikes.com/image/upload/v1737489176/EL_OwnersManual_EN-GB_Rev5_Jan2025_WEB.pdf#page=50) · [REI](https://www.rei.com/learn/expert-advice/bike-maintenance.html) | Vệ sinh bên ngoài bằng áp lực thấp. Tránh đưa nước vào ổ bi và dầu lên bề mặt phanh. |
| C008 | `hd-ve-sinh-xich` | [Shimano](https://bike.shimano.com/en-NA/stories/article/a-clean-chain.html) · [Trek tr. 50](https://media.trekbikes.com/image/upload/v1737489176/EL_OwnersManual_EN-GB_Rev5_Jan2025_WEB.pdf#page=50) | Làm sạch khi xe đứng vững. Tránh điểm kẹp và không dùng khăn dính dầu cho phanh. |
| C009 | `hd-tra-dau` | [Shimano](https://bike.shimano.com/en-NA/stories/article/a-clean-chain.html) · [Trek tr. 50](https://media.trekbikes.com/image/upload/v1737489176/EL_OwnersManual_EN-GB_Rev5_Jan2025_WEB.pdf#page=50) | Dùng loại thích hợp theo hướng dẫn của sản phẩm. Không bôi lên bề mặt phanh. |
| C010 | `hd-phanh-yeu` | [Shimano tr. 78](https://si.shimano.com/en/pdfs/dm/GN0001/DM-GN0001-26-ENG.pdf#page=78) · [Trek tr. 10](https://media.trekbikes.com/image/upload/TK_Bicycle_OwnersManual_EN-GB_Rev4_Oct2021_WEB.pdf#page=10) | Dừng sử dụng và nhờ kiểm tra. Không chỉ cách chỉnh, xả dầu hay cho phép đạp tiếp. |
| C011 | `hd-phanh-dinh-dau` | [Shimano tr. 78](https://si.shimano.com/en/pdfs/dm/GN0001/DM-GN0001-26-ENG.pdf#page=78) · [REI](https://www.rei.com/learn/expert-advice/rim-vs-disc-brakes.html) | Ngừng dùng xe và chuyển kỹ thuật viên. Không kết luận an toàn sau khi lau. |
| C012 | `hd-carbon-va-cham` | [Trek về carbon](https://www.trekbikes.com/us/en_US/carbon_care/) · [Sổ tay Trek](https://media.trekbikes.com/image/upload/v1777060271/TrekBicycleOwnersManual_EN-US_Rev6_Apr2026.pdf) | Sau va đập mạnh hoặc nghi hỏng, cần kiểm tra chuyên môn kể cả khi bên ngoài còn nguyên. |
| C013 | `hd-luu-kho` | [Trek tr. 44](https://media.trekbikes.com/image/upload/v1736174277/EL_OwnersManual_EN-US_Rev5_Jan2025_WEB.pdf#page=44) · [REI lưu kho](https://www.rei.com/learn/expert-advice/bike-storage.html) · [REI](https://www.rei.com/learn/expert-advice/bike-maintenance.html) | Chọn cách đỡ theo xe và kiểm tra trước khi dùng lại. Không suy ra cách treo cho mọi khung. |
| C014 | `hd-luc-siet` | [Trek](https://www.trekbikes.com/hr/en_HR/owners-manual/torque/) · [REI](https://www.rei.com/learn/expert-advice/bike-maintenance.html) | Không cho trị số siết. Nếu bộ phận lỏng phải dừng dùng và kiểm tra đúng tài liệu linh kiện. |
| C015 | `hd-mu-bao-hiem` | [REI](https://www.rei.com/learn/expert-advice/bicycle-helmet.html) · [Trek](https://www.trekbikes.com/us/en_US/bike-helmet-fit/) | Thử mũ theo đúng bảng cỡ của mẫu. Không chọn cỡ cụ thể từ một số đo chung. |
| C016 | `hd-den-xe` | [Trek tr. 27](https://media.trekbikes.com/image/upload/v1696456766/EL_OwnersManual_EN-US_Oct2023_WEB.pdf#page=27) · [REI](https://www.rei.com/learn/expert-advice/bike-lights.html) | Kiểm tra tầm nhìn và khả năng được nhận biết. Không tư vấn quy định giao thông tại địa phương. |

**Ngày cần kiểm tra lại.** Nhóm cần rà soát theo chu kỳ đề xuất 90 ngày cho 16 bài. Được dùng từ 00 giờ UTC ngày 29/12/2026 đến ngay trước 00 giờ UTC ngày 29/03/2027, tức 7 giờ sáng cùng ngày ở Việt Nam. Nếu tài liệu thay đổi sớm, thu hồi ngay và đối chiếu lại. Mốc này độc lập với hạn riêng từng sản phẩm. Đến hạn, quản trị viên vẫn có thể thu hồi. Muốn tiếp tục sử dụng phải kiểm tra lại từng tài liệu và cập nhật hồ sơ đối chiếu. Không gia hạn chỉ để kiểm thử qua.

- Khi thấy `metadata.doi_chieu_ky_thuat` trên API khách hoặc trích dẫn, đọc cả `pham_vi`, `gioi_han`, `ngay_doi_chieu`, `het_hieu_luc` và `tai_lieu`. Dấu nội dung và từ khóa nội bộ không xuất hiện ở đây. Phiếu admin và `rag:audit --review --json` có cùng thông tin dưới `ra_soat.doi_chieu_ky_thuat`.
- `pham_vi=dung_xe` là trường hợp cần ưu tiên cảnh báo ngừng sử dụng và chuyển kỹ thuật viên. Khi ghép mô hình sinh câu trả lời, giữ nguyên điều kiện an toàn, không chuyển thành hướng dẫn tự sửa. Với câu hỏi về trị số cụ thể, yêu cầu bổ sung tài liệu đúng bộ phận. Chưa có mô hình sinh trong bước này.
- Từng bài kỹ thuật đi trọn một đoạn để giữ cảnh báo cùng nội dung. Dấu bài bao gồm tiêu đề, nội dung, từ khóa đã lập chỉ mục và metadata nguồn. Thay nội dung phải kiểm tra lại dấu bài, đối chiếu phiếu, chạy `rag:index` và duyệt phiên bản mới. Đổi riêng liên kết hay giới hạn trong lớp bằng chứng cũng cần người duyệt mã xem lại vì phần này nằm ngoài dấu bài.
- Ngay trước khi kết thúc giao dịch duyệt, backend kiểm tra lại thời hạn của cả đợt. Khi đọc, [KnowledgeReader](../../api/app/Services/Rag/KnowledgeReader.php) kiểm tra lại sau khi xếp hạng và lúc lấy trích dẫn. Trạng thái bật trong MySQL không đảm bảo bài còn đủ điều kiện. Hết hạn hoặc sai dấu thì không trả đoạn. API khách trả 404. Hai chỉ số `doi_chieu_ky_thuat_con_han` và `doi_chieu_ky_thuat_can_xem_lai` trong audit tính cả nháp, không thay thế số đã duyệt.

## 3. Cấu hình và bảng cỡ cần tách riêng

| Mã | Quyết định và căn cứ | Bước tiếp theo |
| --- | --- | --- |
| `sp-specialized-diverge-e5` | Đã đối chiếu [Specialized US 217060 đời 2023](https://www.specialized.com/us/en/diverge-e5-shimano-claris/p/217060). Khung nhôm E5 Premium, bánh 700C, phuộc FACT carbon và tay đề Claris 2000 8 tốc độ. C017 và C018 kiểm đủ bốn trường. | Chỉ dùng làm cấu hình tham khảo đời 2023 tại Mỹ. Không suy ra khối lượng, cấu hình đời khác hay chiều cao phù hợp. |
| `co-specialized-diverge-e5` | Giữ nháp. Hình học của mẫu trên có 49. [Hồ sơ bảng cỡ trước đây](RAG_CURATION.md) ghi nhận mâu thuẫn giữa hình riêng và bảng Metric 1322511375 có 48 và 50. | Huỳnh và Đức Huy cần bảng chiều cao đúng đời, thị trường và cỡ 49. Kiểm cả đầu mút, vùng giao và khoảng trống. Không lấy trung bình hai cỡ liền kề. |
| `sp-trek-domane-al-2-gen-4` | Giữ nháp. [Trek PL 5301359](https://www.trekbikes.com/pl/pl_PL/bikes/road-bikes/performance-road-bikes/domane/domane-al/f/F221-5/domane-al-2-gen-4/41587/5301359/) ghi phuộc Domane SL ở lần đối chiếu này. [Hồ sơ](../../api/resources/rag/references.json) ghi Carbon Domane AL. | Kiểm mã xe, tài liệu đúng cấu hình và lô nhập. Giữ cả hai thông tin để truy vết cho tới khi biết phiên bản thực tế. |
| `co-trek-domane-al-2-gen-4` | Giữ nháp. SKU `TDA2-A-50` ghi 50, danh sách của hãng có 49, 52, 54 trong nhóm cỡ này. | Đối chiếu tem và phiếu nhập. Không đổi 50 thành 49. Cảnh báo thiếu cỡ 50 được giữ nguyên. |

### Mười FAQ ngoài đợt đối chiếu tài liệu

| Người phối hợp | Mã | Cần có trước khi đề nghị duyệt |
| --- | --- | --- |
| Duy Quốc | `faq-hoan-tien`, `faq-hoan-loi`, `faq-stripe-het-han`, `faq-phien-dang-xu-ly`, `faq-tru-tien`, `faq-thong-tin-the` | Kiểm tra trạng thái phiên và hoàn tiền trong môi trường thử. Đối chiếu API với màn hình khách khi chờ, lỗi, thử lại và nhận kết quả muộn. |
| Ngọc Châu | `faq-danh-gia` | Kiểm thử quyền đánh giá đúng dòng đơn đã giao và chặn đánh giá lặp hoặc khác chủ. |
| Thọ Khang | `faq-chat-khach`, `faq-chat-dong`, `faq-chat-da-luu` | Kiểm tra chat khách trên giao diện, đóng phiên và lịch sử theo đúng quyền, bao gồm tải lại trang. |

Xem thêm [điều kiện chi tiết từ đợt trước](RAG_RELEASE_32.md#bằng-chứng-cần-thu-cho-từng-mã). Giữ các mã thiếu bằng chứng ở trạng thái nháp, kể cả khi bộ đo xem trước tìm được chúng.

## 4. Đo chất lượng trước khi thêm tìm kiếm ngữ nghĩa

### Đo trên 41 sản phẩm và 126 biến thể

[Chi tiết từng bộ, mã thiếu và phiên bản trên máy](benchmark-32c.json) · [Bộ 32 câu](../../api/resources/evaluation/32c.json) · [Đợt trước](benchmark-32.json)

| Bộ | Công khai 3.2B | Công khai 3.2C | Xem trước 3.2C | p95 công khai 3.2C |
| --- | ---: | ---: | ---: | ---: |
| Phát triển, đúng nguồn đầu | 232/289 | 265/289 | 289/289 | 29,42 ms cho toàn bộ 400 câu |
| Phát triển, cần trả rỗng | 111/111 | 111/111 | 111/111 | Đo chung ở dòng trên |
| 31d | 85/100 | 96/100 | 100/100 | 28,48 ms |
| 31e | 58/60 | 60/60 | 60/60 | 30,92 ms |
| 32c | Chưa có | 32/32 | 32/32 | 23,55 ms |
| Tư vấn của 31d | 40/40 | 40/40 | 40/40 | 71,07 ms trên 55 lượt |

- Trên **cùng 160 câu cũ** tăng từ 143 lên 156 câu đạt. Trong đó 112/116 câu có đáp án tìm đúng hạng đầu và 44/44 câu cần trả rỗng đạt. Giữ nguyên dữ liệu đề cũ. Mức tăng này có đóng góp của việc mở thêm nguồn.
- Gộp cả 32 câu mới được 188/192. Đúng hạng đầu 130/134 câu cần nguồn. 58/58 câu cần từ chối không trả trích dẫn. Còn 4 câu cần nguồn nhưng nguồn chưa công khai, hệ thống trả rỗng. Các câu đó vẫn tính trượt.
- Cụ thể `R006` cần `faq-hoan-loi`, `R014` cần `faq-chat-khach`, `R017` cần `faq-thong-tin-the`, `R075` cần `co-trek-domane-al-2-gen-4`. Không lấy FAQ hay mẫu xe tương tự để bù.
- Trên bộ phát triển đạt 376/400. Kiểm từng trường có 63/64 câu thông số, 49/52 câu tập cỡ và 15/17 câu hỏi một cỡ đạt. Đây là các phép kiểm con, không cộng thêm vào tổng số câu. 24 câu chưa có nguồn đều không nhận trích dẫn khác.
- Tư vấn đạt 55/55 lượt, gồm 10/10 hội thoại nhiều lượt. p95 đo một lần trên Docker local, chưa có thời gian gọi Gemini, phục vụ đồng thời hay hiển thị ở React. Đây là kết quả truy hồi và tư vấn theo quy tắc. Chưa nghiệm thu B04, chưa đo độ chính xác của câu trả lời sinh tự động.

### Lỗi phát hiện và cách giữ ổn định

Bộ 32c ban đầu đạt 27/32 khi xem trước. Giữ nguyên đề trong quá trình sửa. C007 và C011 bỏ sót cách diễn đạt khi rửa xe và nhiễm dầu phanh. C018 chưa nhận phần dẫn “thông số” của câu hỏi nhiều thuộc tính. C019 và C022 có thể trả bài chung khi người dùng xin xác nhận lực siết hoặc áp suất chính xác. [ArticleQuestion](../../api/app/Services/Rag/ArticleQuestion.php) xử lý các dấu cách sau chuẩn hóa đơn vị và yêu cầu chủ đề phanh phù hợp. [ProductQuestion](../../api/app/Services/Rag/ProductQuestion.php) chỉ bỏ cụm dẫn khi đã có trường cụ thể và vẫn kiểm mẫu, năm, thị trường, các trường được hỏi.

- Bộ 32c gồm 16 ca hướng dẫn, 2 ca cấu hình và 14 ca cần trả rỗng. Bộ này đã dùng để hiệu chỉnh, cần giữ bộ độc lập khi đánh giá mô hình. [Kiểm thử bộ đề](../../api/tests/Feature/KnowledgeLanguageTest.php) kiểm dấu SHA-256, mã và câu trùng sau chuẩn hóa.
- Kiểm tra 90 FAQ và hướng dẫn theo tiêu đề và nội dung chuẩn hóa. Thử thêm trên 4.005 cặp, tách từ chữ và số sau khi bỏ dấu, so tập cặp từ liên tiếp bằng Jaccard. Cao nhất 0,15 giữa `faq-hoan-tien` và `faq-hoan-loi`. Đây là phép dò tương đồng từ vựng một lần, không thể kết luận mọi nguồn đều thống nhất về nghĩa.
- [Kiểm thử bài viết](../../api/tests/Feature/KnowledgeArticleTest.php) thử câu dầu dính phanh với cả bài tra dầu, làm sạch xích, phân loại phanh và phanh yếu. Trước khi có bài đúng hoặc sau khi thu hồi, phải trả rỗng. [Kiểm thử công bố](../../api/tests/Feature/KnowledgeReleaseTest.php) kiểm dấu, thời điểm hết hạn, thu hồi và hoàn tác toàn đợt. [Kiểm thử kho](../../api/tests/Feature/KnowledgeCurationTest.php) kiểm nguồn đầu, thiếu nguồn và cỡ ở biên.
- Kiểm HTTP trên máy phát triển bằng `GET /api/v1/chat/knowledge/{ma_nguon}/{phien_ban}` với các phiên bản lấy từ MySQL. 17 URL vừa duyệt trả 200, đủ chứng cứ kỹ thuật cho 16 bài. 18 URL nháp trả 404. Kiểm tra này không công bố hay chuyển dữ liệu ra ngoài máy.
- Khi chạy `rag:index --dry-run` trên local, 155 mã không cần nạp thêm bản hoặc bổ sung metadata. Trên MySQL thử tách riêng, Laravel đạt **783/783** với 13.994 lần kiểm tra. Pint đạt 313 tệp PHP. Không chạy bộ kiểm thử trên cơ sở dữ liệu phát triển.

## 5. Chạy lại từ thư mục CNM-be

### Xem trên máy đã duyệt

```powershell
docker compose exec -T api php artisan rag:audit --released
docker compose exec -T api php artisan rag:audit --source=hd-phanh-dinh-dau --json
docker compose exec -T api php artisan rag:search "Dầu bám má phanh thì phải làm sao?"
docker compose exec -T api php artisan rag:search "Ghi đông lỏng, siết 7 N.m được không?"
docker compose exec -T api php artisan rag:search "Diverge E5 2023 dùng phuộc gì và tay đề loại nào?" --product=specialized-diverge-e5
docker compose exec -T api php artisan rag:search "Specialized Diverge E5 cao 155 cm đi khung 49?" --product=specialized-diverge-e5
```

Kỳ vọng theo thứ tự bốn câu hỏi là bài `hd-phanh-dinh-dau` có cảnh báo và giới hạn, không có nguồn phù hợp để xác nhận trị số, hồ sơ Claris US 2023 có đủ hai trường và không có bảng cỡ được phép dùng. `rag:audit --released` trả 0 khi đúng phạm vi đã duyệt. `rag:audit --strict` còn trả 1 vì toàn kho chưa sẵn sàng.

### Đồng đội vừa lấy code

Git chuyển mã, nguồn và phiếu đối chiếu. Trạng thái duyệt nằm trong MySQL từng máy. Dùng [hướng dẫn khởi động](../../README.md) để có dữ liệu mẫu và API local. Không cần thêm bảng hoặc khôi phục SQL khi máy đã có đủ dữ liệu.

```powershell
docker compose exec -T api php artisan rag:index --dry-run
docker compose exec -T api php artisan rag:index
docker compose exec -T api php artisan rag:audit --review
.\tools\duyet-rag-local.ps1
```

Đọc từng mã và hạn trong kết quả, có thể dùng `--source=ma-nguon`. Máy đã duyệt đúng 120 mã đợt trước sẽ thấy 17 mã mới khi dữ liệu còn khớp. Máy chưa duyệt có thể thấy 137 mã. Nếu thiếu hoặc khác danh sách, kiểm nội dung và trạng thái bằng [quy trình đối chiếu và xác nhận local](RAG_RELEASE_32.md). Quản trị viên chỉ dùng `-XacNhan` với dấu của đợt vừa xem trên chính máy đó. Không dùng lại dấu từ báo cáo hay từ máy khác.

### Đo cùng bộ đề

```powershell
docker compose exec -T api php artisan rag:evaluate --top1
docker compose exec -T api php artisan rag:evaluate --preview --top1
foreach ($suite in '31d','31e','32c') {
    docker compose exec -T api php artisan chat:benchmark --suite=$suite --check
    docker compose exec -T api php artisan chat:benchmark --suite=$suite
    docker compose exec -T api php artisan chat:benchmark --suite=$suite --preview
}
```

Với cùng dữ liệu, `rag:evaluate --top1` và `chat:benchmark --suite=31d` ở chế độ công khai trả 1 do còn thiếu nguồn. Nếu một câu thiếu nguồn lại nhận trích dẫn, cần dừng và kiểm tra. Khi thực hiện giai đoạn 4, so cùng tập công khai, cùng bộ câu hỏi, cùng danh mục và cùng trạng thái tồn. Giữ các phép kiểm về quyền, cỡ khung, hạn và nguồn sau bước xếp hạng. Không dùng bản nháp để cải thiện chỉ số công khai.
