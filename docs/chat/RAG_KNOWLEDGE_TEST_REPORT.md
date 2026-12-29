# Kiểm thử kho tri thức

> **3.2C · 29/12/2026** · [Phạm vi hiện tại và cách chạy](RAG_REVIEW_32C.md). Local đã duyệt 137 nguồn, còn 13 mã chờ xác minh và 5 mã minh họa. Các số liệu bên dưới ghi nhận lần kiểm trước.

## 3.1E · 29/12/2026

[Phân tích và cách chạy](CHAT_RETRIEVAL_31E.md) · [Dữ liệu kết quả](benchmark-31e.json). Đã đo trên MySQL riêng và kiểm lại Docker development. Xem trước 155 mã đạt 400/400 câu phát triển, 100/100 câu 3.1D, 60/60 câu 3.1E. Bộ bổ sung 20 câu diễn đạt khác đạt 11/20 lần đầu rồi 20/20 khi kiểm lại sau sửa. Chưa nghiệm thu độc lập.

Khi giả lập duyệt 81 mã, 3.1D đúng 70/100, 3.1E đúng 53/60. Cả 37 câu thiếu nguồn đều rỗng. Sau hoàn tác còn 0 mã công khai. Khi không có nguồn đã duyệt, hai bộ chỉ đúng 20/100 và 24/60 nhờ các ca âm. `rag:audit --review --json` trên Docker development còn `san_sang=false`.

## 3.1D · 29/12/2026

[Bộ chấm nội bộ](CHAT_BENCHMARK.md) tách khỏi 400 câu phát triển. Sau sửa, bản xem trước có 53/80 câu trúng hạng đầu và 20/20 câu trả rỗng đúng. Một câu trúng nguồn trả dư trường nên đúng đủ 72/100. Giả lập công bố 81 mã đạt 50/100 rồi hoàn tác. Khi chưa duyệt nguồn nào, đúng 20/100. Xem [dữ liệu lần đầu và lần đo lại](benchmark-31d.json). Chưa dùng B04 để chỉnh quy tắc.

## 3.1C · Kết quả ngày 29/12/2026

[Quy trình kiểm duyệt](RAG_CURATION.md) · [Phiếu theo mã](../../api/resources/rag/review.json) · [Kiểm thử](../../api/tests/Feature/KnowledgeCurationTest.php). Nhánh `featurebe/thokhang-rag`, nền `a97b766` với thay đổi cục bộ. Tập 400 câu phát triển, không sử dụng B04.

| Chế độ | Nguồn được phép đọc | Đúng nguồn đầu trên 289 câu | Trả rỗng đúng trên 111 câu âm | p95 truy hồi một lượt |
| --- | ---: | ---: | ---: | ---: |
| Local, `--preview --top1` sau nâng cấp | 155 nháp mới nhất | 289 | 111 | 34,79 ms |
| Local, công khai | 0 | 0 | 111 | 1,72 ms |
| MySQL thử, chỉ duyệt danh sách đề nghị | 81 | 159 | 111 | 10,40 ms |

- Ở lần xem trước, Hit@4 đạt 289/289, thông số 64/64, tập cỡ 52/52 và cỡ hỏi riêng 17/17. Bảy bài được nạp thành v2, chạy lại sinh 0 bản mới. Đáp án của 11 câu liên quan so `dau_bai` với dấu đúng phiên bản trả về. Bài thử kiểm cả trường hợp bản cũ vẫn công khai trong khi bản mới đang chờ.
- Với 81 nguồn được duyệt trong giao dịch thử, có 159 câu có nguồn phù hợp. Cả 159 đúng hạng đầu. Cả 130 câu còn thiếu nguồn đều trả rỗng, không được tính là tìm đúng. Thông số 62/64, tập cỡ 48/52 và cỡ hỏi 15/17. Lệnh đánh giá toàn bộ vẫn báo thiếu đáp án. Sau hoàn tác còn 0 nguồn công khai trên MySQL thử.
- Khi mô phỏng ban đầu với 82 nguồn, 32 câu về bài đang giữ nháp truy hồi nhầm bài khác. Đã kiểm cụm theo thao tác và triệu chứng, yêu cầu thêm bằng chứng từ từ khóa hoặc cụm đi liền. Giữ tìm nguyên văn với cụm ngắn tối đa hai từ có nghĩa. Sau khi kiểm lại, tách thêm bảng FX 2 Gen 4 khỏi danh sách đề nghị do thiếu bằng chứng trực tiếp. Số liệu trong bảng là lần chạy cuối.
- Đã kiểm mốc đầu, cuối, khoảng giao và ngoài khoảng trên 21 bảng đề nghị, kiểm 404 sau thu hồi, chặn dùng nhầm dấu rà soát để duyệt, xử lý khai báo mục đích không hợp lệ và hỏi lại khi khách nêu thị trường chưa xác nhận. Bài thử người xem API và thu hồi dùng cùng dịch vụ `KnowledgeReview` như ứng dụng.
- Trên máy phát triển `rag:audit --review` có 0 lỗi kỹ thuật, một cảnh báo Domane 50. `--strict` và `rag:evaluate --top1` công khai còn trả 1. Chưa có phê duyệt thật. Kết quả thời gian phụ thuộc dữ liệu, máy và tải nền. Chưa đo thời gian sinh câu trả lời hay độ chính xác trên bộ độc lập.

## 2.1C · FAQ, chọn xe và bảo dưỡng ngày 29/12/2026

Nhánh `featurebe/thokhang-rag` trên nền `9a8eb26`, thay đổi cục bộ. [Hướng dẫn chạy](RAG_KNOWLEDGE_BASE.md) · [Đối chiếu từng chủ đề](RAG_ARTICLE_REVIEW.md) · [Bộ 400 câu](../../api/resources/rag/development.json) · [Ca hồi quy](../../api/tests/Feature/KnowledgeArticleTest.php).

**Đạt trên bộ phát triển, chưa đủ điều kiện công bố.** Đo truy hồi một lần. Với câu về một sản phẩm, bộ thử đã cung cấp mã mẫu. Chưa đo tự nhận diện mẫu, lọc SKU theo giá và tồn, tạo câu trả lời, hội thoại nhiều lượt hay độ trễ đầu cuối. Giữ nguyên bộ nghiệm thu B04 riêng.

| Phép kiểm tra | Xem trước trên máy phát triển | Duyệt thử 150 mã ở MySQL riêng | Công khai trên máy phát triển |
| --- | ---: | ---: | ---: |
| Đúng nguồn hạng 1 | 289/289 | 289/289 | 0/289 |
| Hit@4 | 289/289 | 289/289 | 0/289 |
| Trả rỗng đúng | 111/111 | 111/111 | 111/111 |
| Thông số đúng | 64/64 | 64/64 | 0/64 |
| Tập cỡ đúng | 52/52 | 52/52 | 0/52 |
| Kết luận cỡ cụ thể đúng | 17/17 | 17/17 | 0/17 |
| p95 truy hồi một lượt | 49,60 ms | 19,53 ms | Kho trống |

- Từ 79 mã của 2.1B.3, nạp qua `rag:index` thêm 76 bản nháp. Nạp lại thêm 0. Kiểm tra 155 mã trên máy có cả 5 xe minh họa. Có 50 FAQ, 40 hướng dẫn, 24 bảng cỡ và 41 hồ sơ sản phẩm. Không đổi bất kỳ dòng nguồn cũ, câu thử cũ, SKU hoặc bảng MySQL nào. Bài mới có 34 hướng dẫn kèm nguồn tham khảo. Còn 1 cảnh báo Domane cỡ 50 và lưu ý kiểm duyệt Diverge cỡ 49 như [báo cáo hãng](RAG_MANUFACTURER_REVIEW.md).
- Thêm 160 câu cần nguồn và 40 câu cần rỗng. Trong 400 ca có 96 đáp án FAQ, 77 đáp án hướng dẫn và 116 đáp án theo sản phẩm hoặc bảng cỡ. Các phép kiểm thông số và khung là tập con. Các câu không có mã sản phẩm có 216 ca gồm 173 có đáp án và 43 cần trả rỗng. Các bài và ca mới được biên soạn cùng đợt, nên cần đánh giá thêm bằng câu hỏi độc lập.
- Lần đầu đo 216 câu chung, có 14 ca sai hạng 1 hoặc thiếu kết quả và 24 ca nhận nguồn khi cần rỗng. Đã bổ sung lọc theo phạm vi chính sách, cụm chủ đề, cách viết tắt, độ phủ từ và cặp từ trong tiêu đề, từ khóa và nội dung. Khi nhiều điểm FULLTEXT bằng nhau, kiểm số từ khớp trước khi giới hạn 32 ứng viên. Thử các câu gõ nhầm, hai bài cùng nhắc dầu và phanh, truy cập trước duyệt, sau thu hồi, liên kết trùng hoặc không hợp lệ và kết quả chỉ khớp hạng 2.
- `rag:evaluate --preview --top1` trả 0. Bản phát triển chưa duyệt nguồn nào, nên `rag:evaluate --top1` và `rag:audit --strict` trả 1 như dự kiến. Trên DB riêng, chọn 150 mã có đáp án, duyệt tạm bản mới nhất bằng `KnowledgeReview` trong một giao dịch, đánh giá đường đọc công khai và hoàn tác. Đã xác nhận còn 0 mã công khai. Thao tác này chỉ kiểm tra phần mềm.
- Chạy cả BE trên MySQL 8.4 riêng bằng `compose.cart-test.yaml`. **674/674 ca đạt, 9.796 lần xác nhận, Pint đạt 280 tệp.** Ca dựng kho 2.1A giữ đúng 14 bài cũ cùng 41 hồ sơ. Mốc p95 trên máy phát triển là lượt chạy lại khi bộ test đã dừng. Lượt chạy đồng thời với test là 54,71 ms. Khác khối lượng dữ liệu và môi trường nên không dùng các mốc này để suy ra tốc độ trả lời khách.

| Ví dụ đã thử | Điều cần bảo toàn |
| --- | --- |
| Đi làm 15km mỗi ngày chọn hybrid hay road? | Đứng đầu là `hd-hybrid-road`, kèm hai tài liệu tham khảo. |
| Đĩa phanh dính dầu còn chạy tiếp được không? | `hd-phanh-dinh-dau` yêu cầu dừng sử dụng. Không trả bài vệ sinh xích để thay thế. |
| Phí ship tới Huế bao nhiêu tiền? | Rỗng. Cần báo giá của lần mua thực tế. |
| Khách hỏi hủy đơn đã giao | `faq-huy-don` nêu giới hạn trạng thái. Không suy ra hoàn tiền đã thành công. |
| Người hỏi có 7 triệu để đi học | `hd-ngan-sach` hướng dẫn phân bổ. Cần bộ lọc giá, cỡ và tồn trên cùng SKU để đề xuất xe thực. |

## 2.1B.3 · Kiểm tra dữ liệu hãng, cỡ và phụ kiện ngày 29/12/2026

Nhánh `featurebe/thokhang-rag` tại `a68fc6f` cùng thay đổi cục bộ. [Bảng đối chiếu và nguồn hãng](RAG_MANUFACTURER_REVIEW.md) · [Lệnh chạy](RAG_KNOWLEDGE_BASE.md) · [Ca kiểm thử phiên bản](../../api/tests/Feature/KnowledgeEditionTest.php)

**Đạt trong phạm vi phát triển.** Chưa công bố tài liệu. Hệ thống đã biết mã sản phẩm cần tra khi đo truy hồi. Chưa đánh giá việc tự nhận dạng mẫu từ hội thoại, sinh câu trả lời Gemini, độ trễ toàn lượt hoặc bộ B04.

| Phép đo trên 200 câu | Xem trước trên máy phát triển | Duyệt thử 73 mã ở MySQL riêng | Chỉ nguồn công khai trên máy phát triển |
| --- | ---: | ---: | ---: |
| Nguồn đầu tiên | 129/129 | 129/129 | 0/129 |
| Hit@4 | 129/129 | 129/129 | 0/129 |
| Cần trả rỗng | 71/71 | 71/71 | 71/71 |
| Thông số đúng tại hạng 1 | 64/64 | 64/64 | 0/64 |
| Tập cỡ đúng tại hạng 1 | 52/52 | 52/52 | 0/52 |
| Kết luận cỡ được hỏi | 17/17 | 17/17 | 0/17 |
| p95 một lượt truy hồi | 34,28 ms | 9,75 ms | Không đo tốc độ khi kho trống |

1. **Dữ liệu và phiên bản.** Máy phát triển có sẵn 67 mã. `rag:index --catalog` tạo 31 bản nháp gồm 19 bản mới của mã sản phẩm hiện có và 12 mã bảng cỡ bổ sung. Chạy lại tạo 0 bản. Máy sạch có 79 mã sau khi nạp cả danh mục và 5 xe showroom. Nguồn có lịch sử giữ nguyên các phiên bản cũ. Không sửa SKU, giá, tồn hoặc cấu trúc DB.
2. **Nghiệm thu dữ liệu.** `rag:audit --json` trả 79 mã, 36 hồ sơ đối chiếu, 5 mẫu minh họa, 24 bảng cỡ, 0 lỗi, 1 cảnh báo. Thiếu khung Domane 50. Cần kiểm thêm sự khác nhau giữa bảng ảnh Diverge E5 2023 và bảng chung mới của hãng ở cỡ 49. Tạm giữ nháp. `rag:audit --strict` và `rag:evaluate` công khai trả 1 như dự kiến.
3. **Đáp án.** Giữ câu chữ 140 câu gốc, thêm 60 câu. DEV-16 khóa theo dấu của CamelBak thay cho v1. DEV-47, 48, 49 từng thiếu bảng, nay tại 170 cm có lần lượt 54 của Domane, 52 và 54 của Allez, S và M của Topstone. Các chỉ số trường dữ liệu là tập con, không cộng vào tổng 200. Đề kiểm định độc lập vẫn giữ riêng.
4. **Đọc công khai có kiểm soát.** Trên MySQL thử, lấy phiên bản mới nhất của từng mã có đáp án, duyệt qua `KnowledgeReview` trong một giao dịch, chạy đánh giá công khai rồi rollback. Đã xác nhận trở về 0 mã công khai. Đây là kiểm tra cơ chế, không thay quyết định của người duyệt.
5. **Ca ngoài tập phát triển.** [Truy vấn xe](../../api/tests/Feature/KnowledgeProductQuestionTest.php) đối chiếu 576 cặp mẫu, thử 142 lượt ở hai đầu 71 khoảng, giữ mọi cỡ giao nhau. [Phụ kiện và phiên bản](../../api/tests/Feature/KnowledgeEditionTest.php) đối chiếu 144 cặp tên phụ kiện, 62 trường thông số, 24 gợi ý. Kiểm riêng cách viết `24 oz` và `24oz`, cụm “mã hãng”, đèn Lezyne có và thiếu hậu tố `+`. Câu hỏi mức bơm lốp khuyến nghị phải trả rỗng nếu chỉ có áp suất tối đa của bơm. Thử sửa mã, sai đơn vị, URL sai tên miền, sai năm, lẫn quốc gia, thiếu hạn, sửa gợi ý, thu hồi hoặc hết hạn. Các ca sinh từ bảng kiểm tính nhất quán với tệp. Người duyệt vẫn cần đối chiếu thực tế.
6. **Toàn bộ BE.** MySQL 8.4 riêng với `compose.cart-test.yaml`, 669/669 ca đạt và 9.177 lần xác nhận. Pint đạt 277 tệp. Các báo cáo bên dưới là mốc trước khi mở rộng dữ liệu.


## Kiểm tra lại truy hồi 2.1B sau BE #39 · 29/12/2026

Nền `develop` tại `159ab47` cùng thay đổi cục bộ. Đợt này sửa cách chọn nguồn và kiểm câu trả về ở tầng truy hồi. Không thay tệp tham chiếu, số liệu hãng, bảng cỡ, cấu trúc MySQL hay trạng thái duyệt trên máy phát triển.

### Lỗi đã tái hiện và kết quả sửa

Năm ca hồi quy ban đầu đều lỗi trên mã cũ. Các ca chạy lại ở [KnowledgeProductQuestionTest](../../api/tests/Feature/KnowledgeProductQuestionTest.php) kiểm cả đối chứng đúng, câu cần từ chối, dữ liệu nháp, dữ liệu duyệt thử và kết quả CLI.

| Câu hỏi và mẫu đã chọn | Trước | Sau sửa |
| --- | --- | --- |
| Chọn Escape 3, hỏi đời 2025 hay bản VN | Điểm khớp từ có thể đưa bản US 2024 vào kết quả | Trả rỗng cả khi hỏi thông số và khi tra cỡ có hoặc thiếu chiều cao. US 2024 đúng cấu hình vẫn có thể tra. |
| Chọn Revolt 2, hỏi khung Revolt Advanced 2 | Có thể trả khung nhôm của mẫu đã chọn | Trả rỗng khi hai mẫu khác nhau ở cả hai chiều. Chọn đúng mẫu thì trả khung nhôm hoặc carbon tương ứng. |
| Hỏi Escape 3 US 2024 dùng phanh gì | Có thể lấy đoạn đúng xe nhưng thiếu phanh | Trả rỗng cả khi hỏi gộp lốp và phanh. Hỏi riêng tay đề trả Shimano ST-EF41 3×7. |
| Cao 1m7 đi size M của Escape 3 có vừa không | Bỏ sót chiều cao rút gọn và cỡ trong câu | Trả S và M, ghi M nằm trong khoảng. Ở 165 cm, M nằm ngoài khoảng. Nếu hỏi M/L, bảng Escape 3 không có nhãn ấy. |
| Chọn đúng bảng nhưng tính sai cỡ hoặc đúng mẫu mà sai thuộc tính | Điểm tìm nguồn có thể che lỗi | Lệnh đánh giá trả mã 1 cho đáp án sai, kể cả khi Hit@4 vẫn đúng. |

### Kết quả đo

[Bộ phát triển](../../api/resources/rag/development.json) giữ nguyên câu hỏi và đích của 50 câu cũ, bổ sung đáp án chi tiết và thêm 90 câu. Các cột kiểm thông số và cỡ là tập con của 88 câu cần nguồn. Chín câu hỏi một cỡ cụ thể nằm trong 37 câu kiểm tập cỡ. Không cộng lại thành tổng số câu khác.

| Nơi chạy | Đúng hạng 1 | Hit@4 | Trả rỗng đúng | Đúng thông số | Đúng tập cỡ | Đúng cỡ được hỏi | p95 truy hồi |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Máy phát triển, `rag:evaluate --preview` | 88/88 | 88/88 | 52/52 | 38/38 | 37/37 | 9/9 | 37,38 ms |
| Máy phát triển, `rag:evaluate` với 0 nguồn công khai | 0/88 | 0/88 | 52/52 | 0/38 | 0/37 | 0/9 | Không dùng để đánh giá tốc độ |
| MySQL riêng, `rag:evaluate` với 43 nguồn duyệt tạm | 88/88 | 88/88 | 52/52 | 38/38 | 37/37 | 9/9 | 9,55 ms |

- Đã tạo dữ liệu thử trong `shop_xe_dap_test` bằng hai seeder danh mục và showroom, nhập 67 nguồn. Duyệt 43 mã khác nhau có đáp án qua `KnowledgeReview` trong một giao dịch thử, đo bằng đường đọc công khai rồi rollback. Kiểm lại còn 0 nguồn công khai trên DB thử. Lượt này chỉ kiểm cơ chế đọc sau duyệt. Nhóm vẫn cần kiểm nội dung từng bản trước khi cho khách dùng.
- Máy phát triển có 67 mã nháp, 0 lỗi dữ liệu, 12 cảnh báo, 0 nguồn công khai. `rag:evaluate` không có `--preview` và `rag:audit --strict` đều trả mã 1. [Danh sách đối chiếu](RAG_MANUFACTURER_REVIEW.md) còn 19 sản phẩm chờ xác minh và 12 xe thiếu bảng cỡ. Hai nhóm có phần trùng nhau.
- Mỗi số p95 lấy từ một lượt trên 140 câu. [Đồng hồ đo](../../api/app/Console/Commands/EvaluateKnowledge.php) chỉ bao quanh lời gọi tìm kiếm sau khi tra ID sản phẩm. Môi trường và dữ liệu khác nhau nên không dùng chênh lệch hai lượt để tuyên bố tăng tốc. Chưa đo thời gian tạo câu trả lời, tải đồng thời, chất lượng Gemini hay bộ độc lập B04.
- Đối chiếu 17 tên mẫu với 17 mã sản phẩm, đúng cả 17 trường hợp cùng mẫu và 272 trường hợp khác mẫu. Thử 72 đầu mút của 36 khoảng trên 12 bảng, giữ cả hai khung khi giao nhau. Phép thử biên kiểm logic từ bảng đã lưu. Độ chính xác của tài liệu gốc vẫn cần người duyệt xác nhận.
- Kiểm tra bổ sung bằng `KnowledgeSearch::preview` trên MySQL riêng, ngoài bộ 140 câu. Với từng nguồn trong 17 cấu hình và 12 bảng, hỏi đúng mẫu kèm mã thị trường và năm, sau đó lần lượt lùi một năm và đổi sang VN. Đạt 29/29 câu đúng phiên bản và từ chối 58/58 trường hợp khác phiên bản. Thử từng tên trong 17 mẫu trên từng bảng với câu “cao 1m7 đi khung nào?” cũng cho đúng 12/12 cặp cùng mẫu và từ chối 192/192 cặp khác mẫu.
- [Kiểm thử hết hạn](../../api/tests/Feature/KnowledgeManufacturerTest.php) cố định ngày kiểm tài liệu, để MySQL quản lý giờ sửa biến thể giống lúc seed. Tránh lỗi do giờ Laravel giả lập và giờ MySQL khác nhau. Vẫn kiểm việc đổi cỡ bánh làm mất hiệu lực cả nguồn sản phẩm và bảng cỡ.

### Chạy lại

Từ thư mục `CNM-be`, dùng [hướng dẫn tra thử](RAG_KNOWLEDGE_BASE.md) trên máy phát triển. Các lệnh có ghi dữ liệu kiểm thử dưới đây dùng dự án Docker riêng, giữ nguyên dịch vụ của nhóm.

```powershell
docker compose -p khang-rag-test -f compose.cart-test.yaml run --rm -T api php artisan test --filter=KnowledgeProductQuestionTest
docker compose -p khang-rag-test -f compose.cart-test.yaml run --rm -T api php artisan test
docker compose -p khang-rag-test -f compose.cart-test.yaml run --rm -T api php vendor/bin/pint --test
docker compose -p khang-rag-test -f compose.cart-test.yaml down
```

Kết quả lượt cuối trên MySQL riêng là **663/663 ca backend, 8.181 lần xác nhận**, trong đó có 10 ca mới. Pint đạt **276 tệp**. Các mục dưới đây lưu kết quả trước khi sửa.

## Thông số và cỡ xe 2.1B.1, 2.1B.2 · 29/12/2026

Nhánh `featurebe/thokhang-khotrithuc` trên nền `2c60603`, gồm thay đổi trong thư mục làm việc. [Tư liệu đã tra và phần còn thiếu](RAG_MANUFACTURER_REVIEW.md) · [Quy trình biên tập](RAG_KNOWLEDGE_BASE.md) · [Ca kiểm thử hãng và cỡ](../../api/tests/Feature/KnowledgeManufacturerTest.php)

**Phạm vi** · Kiểm danh mục, tính toàn vẹn của nguồn, độ khớp theo mẫu và truy hồi. Chưa kết nối Gemini, đo chất lượng sinh câu trả lời hay mở bộ kiểm định độc lập B04.

| Tình huống | Kết quả quan sát |
| --- | --- |
| Trước nâng cấp | DB thử riêng nạp 36 sản phẩm, 5 xe minh họa và 14 bài. 55 nháp, 36 sản phẩm chờ, thiếu 24 bảng cỡ. |
| Nâng cấp tại chỗ | 17 mã sản phẩm thêm v2, 12 mã cỡ thêm v1. Có 67 mã hiện hành. Không có nguồn công khai. Chạy lại toàn bộ hoặc chỉ danh mục không tạo bản mới. |
| DB thử mới | 67 nháp khi có showroom. 17 hồ sơ đối chiếu và 12 bảng cỡ khớp đủ 36 nhãn khung của các mẫu tương ứng. Nạp thử không ghi, nạp lần hai không nhân bản. |
| DB phát triển | Lịch đồng bộ đã nhận 17 hồ sơ v2 và 12 bảng cỡ v1. Kiểm tra chỉ đọc thấy 67 nháp, 0 lỗi, 0 công khai, còn 19 sản phẩm chờ và 12 cảnh báo thiếu bảng cỡ. |
| Định danh và ngày hết hạn | Thay số liệu, đường dẫn, thị trường, năm, cỡ bánh, chèn trường giá hoặc liên kết vào thông số đều bị chặn. Kiểm riêng thời điểm hết hạn, thu hồi và thiếu hồ sơ sản phẩm. |
| Cỡ khung | Escape 3 ở 170 cm có S và M. 170,5 cm chỉ có M. Contend 3 ở 182 cm không có khung tương ứng trong bộ SKU. Câu có hai chiều cao, khác đời, khác thị trường hoặc gọi tên mẫu khác bị từ chối trong các ca đã thử. |
| Chưa duyệt | Tìm công khai không có kết quả cho 43 câu cần nguồn, 7/7 câu trống đúng. `rag:audit --strict` trả 1. Chưa đủ điều kiện phục vụ khách. |
| Xem trước | Tập 50 câu đạt 43/43 đúng nguồn đầu, Hit@4 đạt 43/43 và 7/7 trả rỗng đúng. Một lượt đo p95 truy hồi là 9,75 ms trên DB thử nâng cấp và 29,23 ms trên DB phát triển. |
| Hồi quy toàn BE | MySQL 8.4 với Compose thử riêng, PHPUnit đạt 649/649 ca và 7.405 lần xác nhận. Pint đạt 269 tệp. |

Hai lỗi tìm thấy khi chạy thử đã được xử lý. Bài kiểm tra nạp lại nguồn kèm dự án cần nạp danh mục trước khi kiểm các bảng cỡ. Khi đã chọn Escape 3 mà câu lại nhắc Giant Stance, phép tra chiều cao ban đầu vẫn trả cỡ Escape 3. Đã thêm bước kiểm tra tên và phiên bản, rồi chạy lại toàn bộ kiểm thử.

**Cách đọc điểm** · 20 câu gốc được giữ lại. DEV-14 và DEV-15 khóa dấu nội dung hãng. DEV-19 đổi từ không có đáp án sang bảng Escape 3 do đã có tài liệu. 30 câu thêm kiểm 15 cấu hình, 11 bảng còn lại và 4 mẫu thiếu bảng. Đây là các câu phát triển có chỉ định mẫu và loại nguồn. Hit@4 đo đúng nguồn. Các ca PHPUnit kiểm riêng khung trả về. p95 chỉ đo truy hồi sau bước xác định sản phẩm, chưa bao gồm hội thoại, mạng trình duyệt hay thời gian sinh câu trả lời.

Chạy lại trong PowerShell tại `CNM-be`. Dùng tên dự án Compose riêng để tách MySQL kiểm thử khỏi cơ sở dữ liệu phát triển.

```powershell
docker compose -p rag-b12-tests -f compose.cart-test.yaml run --rm -T api php artisan test --filter=Knowledge --colors=never
docker compose -p rag-b12-tests -f compose.cart-test.yaml run --rm -T api php artisan test --colors=never
docker compose -p rag-b12-tests -f compose.cart-test.yaml run --rm -T api php vendor/bin/pint --test
docker compose -p rag-b12-tests -f compose.cart-test.yaml down
```

Để kiểm dữ liệu trên máy đang phát triển, xem [các lệnh Artisan](RAG_KNOWLEDGE_BASE.md). Không lấy bản sao đã duyệt trong kiểm thử làm dữ liệu phục vụ khách.

## Rà soát lần hai 2.1A · 28/12/2026

Nền `8b38dc1` của nhánh `featurebe/thokhang-khotrithuc` và thay đổi cục bộ. Chạy PHP 8.4.29, MySQL 8.4 trên hai project Docker riêng. `cnm-rag-audit2` dùng để thử tình huống đồng thời, `cnm-rag-final2` dùng cho toàn bộ PHPUnit. Không chạy ca ghi, duyệt hoặc thu hồi thủ công trên dữ liệu phát triển.

### Sự cố đã tái hiện và kết quả sau sửa

| Trường hợp | Trước khi sửa | Sau khi sửa |
| --- | --- | --- |
| Thu hồi giữa hai lần đọc nguồn và đoạn | Trích dẫn hoặc truy hồi có thể vẫn trả văn bản cũ. | Kiểm lại trạng thái và phiên bản đã đọc. Hai tiến trình riêng trả `null` khi tra đoạn và `[]` khi tìm kiếm sau khi bên kia thu hồi. |
| Hết hạn giữa lúc duyệt | API trả 200 và tắt phiên bản cũ. | API trả 409. Bản đã được duyệt trước đó vẫn còn hiệu lực. |
| Bản nháp không còn khớp tệp FAQ | Xem thử vẫn tìm được nội dung cũ. | Bỏ nháp lệch. Khi khách đọc, giữ đúng phiên bản đã được duyệt cho đến lúc thay, thu hồi hoặc hết hạn. |
| Một nguồn dài lặp nội dung | Tám vị trí đầu cùng nguồn có thể che nguồn liên quan khác. | Xét tiếp trong nhóm tối đa 32 ứng viên. Bài thử trả được cả hai nguồn và loại đoạn lặp. |
| Trùng trường JSON | Bộ giải mã có thể âm thầm lấy giá trị cuối. | Chặn bốn mẫu lỗi ở nội dung, trường Unicode, khoảng cỡ lồng nhau và URL tham khảo. Chấp nhận tên trường giống nhau ở hai đối tượng tách biệt. |
| Xe bị ẩn khi giao dịch MySQL đang mở | Trong cùng giao dịch, lần đọc sau vẫn thấy mẫu vừa bị ẩn ở kết nối khác. | Kiểm lại mẫu và các điều kiện hiển thị trong giao dịch bằng truy vấn đọc có khóa. Đã thử tám tình huống bên dưới. |

### Cách kiểm chứng độc lập

Kết quả trên bản sửa cuối với PHP 8.4.29 và PHPUnit 12.5.50

| Bộ kiểm tra | Kết quả |
| --- | --- |
| `php vendor/bin/phpunit` | 627/627 bài, 6.808 lần xác nhận |
| `php vendor/bin/phpunit --filter Knowledge --order-by=random --random-order-seed=2821` | 64/64 bài, 420 lần xác nhận |
| `php vendor/bin/phpunit --filter KnowledgeIntegrityTest` trên DB đã có dữ liệu và trạng thái duyệt khác nhau | 13/13 bài, 59 lần xác nhận |
| `php vendor/bin/pint --test` | 261 tệp đạt |

1. Xem [các ca kiểm tra tính toàn vẹn](../../api/tests/Feature/KnowledgeIntegrityTest.php). Chạy `php vendor/bin/phpunit --filter KnowledgeIntegrityTest` trong container thử. Các ca mô phỏng thời điểm chuyển trạng thái khi đọc đoạn, kiểm tệp quá lớn hoặc bị sửa, bộ câu hỏi thiếu đáp án và kiểm tra phạm vi tra cứu.
2. Với hai tiến trình riêng trên DB thử, duyệt một FAQ thử rồi xác nhận đọc được. Cho tiến trình đọc mở giao dịch, dừng tại sự kiện tải đoạn, để tiến trình thứ hai thu hồi và commit. Tiếp tục đọc trên kết nối thứ nhất. Đã thử riêng `faq-huy-don` qua `resolve` và `faq-gio-hang` qua `search`. Cả hai đều không trả lại nội dung đã thu hồi.
3. Với hai kết nối MySQL, mở giao dịch ở kết nối A và đọc trước dữ liệu để tạo ảnh chụp. Dùng B cập nhật rồi commit. Xác nhận truy vấn thông thường trên A còn thấy giá trị cũ. Dùng `KnowledgeReader::published` trên A. Mỗi lượt kết thúc giao dịch và khôi phục dữ liệu thử trước lượt sau.
4. Bảy tình huống phải loại mô tả cũ gồm ẩn sản phẩm, sửa mô tả, ẩn hãng, đổi tên hãng, ẩn danh mục, ẩn danh mục cha và tắt toàn bộ biến thể. Cả bảy đều trả rỗng. Trường hợp thứ tám chỉ đưa tồn kho về 0, mô tả vẫn đọc được. Thông tin còn hàng phải tra riêng theo SKU.
5. Hai tiến trình `rag:index --catalog` nhập đồng thời cùng 41 mẫu. Tổng cộng 41 bản nháp được tạo, nhập tiếp 14 bài nội bộ đạt 55 mã. Chạy lại không sinh bản trùng. Đã thử đồng bộ lặp lại sau khi có cả nguồn đã duyệt và nguồn đã thu hồi.

### Đánh giá trên máy phát triển

- `rag:audit` trả mã 0. `rag:audit --strict` trả mã 1, `san_sang=false`. Còn 55 nháp, 0 nguồn công khai, 36 sản phẩm chờ đối chiếu, 5 mẫu minh họa và 24 cảnh báo thiếu bảng cỡ. Lịch đồng bộ báo `DONE`.
- `rag:evaluate --preview` đạt 16/16 câu đúng nguồn đầu, 4/4 câu cần trả rỗng, p95 một lượt 26,97 ms. `rag:evaluate` chỉ sử dụng bản công khai đạt 0/16 câu có đáp án. Health 200, quản trị thiếu phiên 401, hai URL nháp thử đều 404.
- **Chưa duyệt `faq-danh-gia`.** Nội dung mô tả đánh giá sau khi nhận hàng, nhưng lần rà này chưa thấy API đánh giá sản phẩm trong [route Laravel](../../api/routes/api.php). Đề nghị Châu kiểm tra nghiệp vụ thật và đối chiếu lại trước khi công bố. Việc tìm đúng đoạn văn chưa chứng minh quy trình đó đã có trên website.
- Phạm vi là kho dữ liệu và truy hồi cục bộ. Không đo sinh câu trả lời, độ trễ toàn luồng, tải lớn hay B04. Tại bước tích hợp cần kiểm lại trích dẫn sát lúc trả lời. Không giữ khóa MySQL trong lúc gọi dịch vụ bên ngoài.

## Rà soát lại 2.1A · 28/12/2026

Kiểm tra trên nhánh `featurebe/thokhang-khotrithuc`, nền `7ea3510` kèm sửa đổi cục bộ. Các thử nghiệm thay đổi nội dung, tài khoản và trạng thái duyệt chỉ diễn ra trên MySQL 8.4 riêng của project `cnm-rag-review`. Không áp dụng migration mới.

**Kết luận.** Các kiểm thử về nhập, kiểm nguồn, phiên bản, duyệt và đồng bộ đã qua. Bộ dữ liệu phát triển còn thiếu minh chứng để công khai toàn bộ. Dùng [quy trình kiểm tra](RAG_KNOWLEDGE_BASE.md) trước khi chuyển nguồn từ nháp sang công khai.

### Tình huống đã tái hiện và kiểm tra lại

| Tình huống | Trước khi sửa | Kết quả sau sửa |
| --- | --- | --- |
| Mã đoạn trích dẫn có số 0 ở đầu hoặc viết dưới dạng số thực | Có thể trỏ tới một ID khác do ép kiểu | Chỉ chấp nhận chuỗi ID đúng từng ký tự. Bỏ trích dẫn khi sai mã. |
| Đổi tên danh mục và nhập một bảng cỡ chưa xác minh | Báo thiếu 18 thay vì 24 bảng trong bộ thử | Vẫn nhận diện đúng 24. Có cảnh báo riêng khi thiếu một cỡ khung đang bán. |
| Đổi slug xe rồi duyệt bảng cỡ mới | Có thể lấy nhầm bản cũ rồi trả rỗng | Đúng bảng cỡ mới, URL cũ trả 404. Duyệt mô tả không tắt bảng cỡ hoặc mô tả của xe khác. |
| Tệp FAQ sai cú pháp khi chạy lịch | 0/36 sản phẩm được đồng bộ trong DB thử trống | Đủ 36 mô tả độc lập. Lệnh vẫn báo lỗi tệp để sửa. |
| Hai slug dài 280 ký tự chỉ khác ký tự cuối | Vượt giới hạn mã nguồn 100 ký tự | Hai mã riêng biệt, lưu đủ slug, duyệt và đọc đúng từng sản phẩm. |

### Kiểm chứng bổ sung

- [Các ca kiểm tra mới](../../api/tests/Feature/KnowledgeReadinessTest.php) bao gồm tạo lại bản nháp sau thu hồi, kiểm tra trước công bố, đảo khoảng chiều cao, lịch sử cũ và trường hợp đủ tài liệu giả lập. Kho thử đạt `--strict` khi mô tả cùng bảng cỡ đủ căn cứ và đã duyệt. Thay đổi tồn kho không làm sai kết quả. Thay đổi mô tả làm bộ đọc ngừng trả bảng cỡ cũ.
- `php vendor/bin/phpunit --filter Knowledge` đạt 51/51 ca với 361 lần xác nhận. Chạy lại `--order-by=random --random-order-seed=2812` đạt cùng kết quả. Toàn bộ backend đạt 614/614 ca, 6.749 lần xác nhận. Pint đạt 258 tệp.
- Hai tiến trình `rag:index --catalog` cùng chạy trên DB thử. Một bên tạo 41 bản, bên còn lại tạo 0. Lần nạp tổng bổ sung 14 bài, chạy lại thêm 0 bản. Trước khi duyệt thử, `rag:evaluate --preview` đạt 16/16 hạng đầu và 4/4 câu rỗng đúng.
- Hai quản trị viên thử gọi `KnowledgeReview::decide` trong hai tiến trình PHP sau cùng một điểm chờ. Cùng duyệt một ID cho một lần thành công và một lỗi 409. Duyệt hai xe khác nhau cùng lúc đều thành công. Ba nguồn thử cùng đọc được. Đây là kiểm tra trực tiếp dịch vụ Laravel trong DB riêng.
- Máy phát triển có 55 nháp, 0 nguồn công khai. `rag:audit` trả 0, `rag:audit --strict` trả 1 và `san_sang=false`. Có 36 sản phẩm chờ đối chiếu và 24 mẫu thiếu bảng cỡ. `rag:evaluate --preview` đạt 16/16 hạng đầu, 4/4 câu rỗng đúng. p95 một lượt 34,57 ms chỉ đo truy hồi trên tập phát triển.

## Giai đoạn 2.1A lần đầu · 28/12/2026

Backend `featurebe/thokhang-khotrithuc` trên nền `1d4da6f`, PHP 8.4.29, PHPUnit 12.5.50, MySQL 8.4. Dùng project Compose riêng `cnm-rag21a` từ [compose.cart-test.yaml](../../compose.cart-test.yaml). [Hướng dẫn thao tác](RAG_KNOWLEDGE_BASE.md).

| Phạm vi | Cách kiểm tra và kết quả |
| --- | --- |
| Migration | Thêm cột JSON, rollback riêng migration mới trên DB thử rồi áp dụng lại thành công. DB phát triển chỉ chạy chiều thêm cột. |
| [Metadata](../../api/tests/Feature/KnowledgeMetadataTest.php), [kiểm soát kho](../../api/tests/Feature/KnowledgeBaseTest.php), [văn bản](../../api/tests/Unit/KnowledgeTextTest.php) | `php vendor/bin/phpunit --filter Knowledge` đạt 41/41 bài, 272 lần xác nhận. Gồm nâng cấp nháp cũ, chặn duyệt khi dấu thay đổi, thử sai hãng, tài liệu giả lập hết hạn, cỡ xe chưa có tài liệu, đổi cấu hình xe, trùng tiêu đề và dữ liệu minh họa. |
| Toàn backend | `php vendor/bin/phpunit` đạt 604/604 bài, 6.660 lần xác nhận. `php vendor/bin/pint --test` đạt 256 tệp. |
| Ghi đồng thời trên DB riêng | Nạp hai seeder rồi chạy hai tiến trình `rag:index --catalog` đồng thời. Một tiến trình tạo 41 nháp, tiến trình kia tạo 0, không có lỗi. Chạy `rag:index` bổ sung 14 nguồn nội bộ, tổng cộng 55 mã. |
| Máy phát triển | Trước khi cập nhật, 50 bản nháp đủ điều kiện nâng cấp và 5 mã còn thiếu. Lịch Laravel lúc 12 giờ 20 phút giờ Việt Nam thêm 5 xe, cập nhật metadata 36 sản phẩm. Nạp thủ công bổ sung metadata 14 bài. Chạy lại thêm 0 bản và cập nhật 0 dòng. |
| Đối chiếu MySQL | 55 mã, 55 phiên bản đều là v1, 55 đoạn, 55 bản có metadata, 0 nguồn công khai. Danh mục vẫn có 41 sản phẩm, 126 SKU, 735 đơn vị tồn. |
| `rag:audit --json` | 0 lỗi đồng bộ. Có 5 xe minh họa, 36 sản phẩm chưa đối chiếu hãng, 24 cảnh báo thiếu bảng cỡ. Chưa nhập tài liệu hãng hoặc cỡ thử vào DB phát triển. |
| HTTP và giới hạn đọc | Health 200, danh sách quản trị thiếu đăng nhập 401. Đọc công khai `sp-aero-r1/1` và `faq-huy-don/1` trả 404. Tìm Aero R1 Carbon theo slug trong chế độ xem thử có kết quả, tìm công khai trả rỗng. |
| Truy hồi trên tập phát triển | Ba lượt `rag:evaluate --preview` liên tiếp đạt hạng đầu và Hit@4 là 16/16, trả rỗng đúng 4/4. p95 từng lượt trên máy phát triển là 24,97 ms, 24,67 ms và 25,77 ms. Máy thử riêng đo 9,91 ms một lượt. |
| Truy hồi chỉ nguồn công khai | `rag:evaluate` đạt 0/16 câu cần nguồn và 4/4 câu cần trả rỗng. Lệnh trả mã lỗi đúng dự kiến khi quản trị viên chưa duyệt nguồn nào. |

**Giới hạn.** Kết quả chỉ đo truy hồi trên 20 câu phát triển. Chưa có số đo từ lúc gửi tin đến khi thấy câu trả lời, kiểm định độc lập B04 hay đánh giá Gemini. Tài liệu giả lập chỉ dùng trong kiểm thử trên MySQL riêng. Việc xác nhận thông số và bảng cỡ chính thức thuộc giai đoạn 2.1B.

## Giai đoạn 2 · 27/12/2026

Nhánh `featurebe/thokhang-khotrithuc` phát triển từ `8a0195c` của `featurebe/thokhang-phienchat`. PHP 8.4.29, PHPUnit 12.5.50 và MySQL 8.4 trong Docker. [Cách chạy và duyệt nguồn](RAG_KNOWLEDGE_BASE.md)

### Kết quả

| Kiểm tra | Đã quan sát |
| --- | --- |
| [Kiểm thử văn bản](../../api/tests/Unit/KnowledgeTextTest.php) và [kho tri thức](../../api/tests/Feature/KnowledgeBaseTest.php) | 31/31 bài đạt, 140 lần xác nhận |
| Toàn bộ BE, thứ tự ngẫu nhiên với seed 2712 | 526/526 bài đạt, 5.385 lần xác nhận |
| Laravel Pint | 229 tệp đạt |
| Nạp vào DB local | Trước khi nạp hai bảng trống. Sau khi nạp có 50 nguồn v1 và 50 đoạn, gồm 8 FAQ, 6 hướng dẫn, 24 xe và 12 phụ kiện. Chạy lại thêm 0 bản. Vẫn có 36 sản phẩm và 120 SKU. Tất cả nguồn local ở dạng nháp |
| HTTP local | GET health trả 200, GET trang danh sách quản trị khi chưa đăng nhập trả 401, đọc `faq-huy-don/1` ở dạng nháp trả 404 |
| Cạnh tranh trên DB thử riêng | Hai tiến trình `rag:index` nhập cùng lúc một FAQ mới. Một tiến trình tạo, một tiến trình giữ nguyên, cùng trả ID 51 phiên bản 1. Có một nguồn và một đoạn cho mã này |
| Worker riêng | Giao `faq-huy-don` cho hàng đợi `rag-index`, chạy worker database một lần, job hoàn thành |
| [20 câu phát triển](../../api/resources/rag/development.json) | Trên bản nháp local, 16/16 đúng mã và phiên bản ở hạng 1, Hit@4 đạt 16/16. Cả 4 câu thiếu nguồn đều trả rỗng. Một lượt đo p95 truy hồi trong tiến trình là 21,56 ms. Đã thử riêng với 50 bản được duyệt bằng tài khoản giả trên DB kiểm thử, cũng đạt 16/16 và 4/4 |

**Phạm vi phép đo** · Tập này được dùng trong quá trình điều chỉnh thuật toán. Mẫu có sẵn slug trong câu hỏi theo xe. Đo từ khi gọi hàm tìm đến khi nhận đoạn, sau bước xác định ID sản phẩm. Không bao gồm phân tích hội thoại, mạng, gọi AI hoặc hiển thị FE. Chưa đo B04 hoặc độ chính xác trả lời trên bộ độc lập của Đức Huy và Châu. Kết quả chưa chứng minh mọi đoạn phụ ở hạng 2–4 đều liên quan.

## Lỗi phát hiện và cách kiểm lại

1. MySQL có thể làm tròn số thực trong vector JSON. So sánh tuyệt đối từng tạo thêm 17 bản khi nhập lại 50 nguồn. Đã kiểm số chiều, kiểu số, giá trị hữu hạn và sai số từng phần tử tối đa `1e-12`. Hai lần nạp trên DB thử mới lần lượt tạo 50 và 0 bản.
2. Câu về đổi trả từng khớp tài liệu đổi giá và đổi địa chỉ. Đã yêu cầu đối chiếu cụm từ quan trọng và tối thiểu 60% số từ sau lọc. DEV-18 trả rỗng. Tình huống “Xe này phù hợp đi học không?” trên Giant Escape 3 từng trượt do tính cả từ đệm. Đã bổ sung ca kiểm tra cho câu này và một mẫu khác.
3. Đã kiểm việc chặn khách, tài khoản bị khóa, token thiếu quyền và yêu cầu duyệt sai dấu. Đã thử lỗi khi ghi đoạn thứ hai, sửa nội dung sau duyệt, hỏng vector, thay phiên bản, hết hạn, thu hồi, ẩn danh mục cha và thay đổi giá hoặc tồn. Thử bảng cỡ trong giao dịch riêng, gồm một khoảng, hai khoảng và ngoài bảng.
4. Chưa có bảng cỡ xác minh cho catalog, thời hạn bảo hành hoặc đổi trả. Chưa dùng Gemini hay gọi dịch vụ AI. Nội dung vẫn cần người có thẩm quyền duyệt trước khi khách sử dụng.

## Chạy lại với MySQL tạm

Từ `CNM-be` trong PowerShell, dùng project riêng. Dữ liệu thử chỉ tồn tại trong thời gian project này chạy. Chạy PHPUnit trước để bộ thử dùng DB mới. Sau đó tạo danh mục mẫu và kiểm tra nhập lặp.

```powershell
$project = 'cnm-rag-test-' + [guid]::NewGuid().ToString('N').Substring(0, 8)
$test = @('-p', $project, '-f', 'compose.cart-test.yaml')
try {
    docker compose @test run --rm -T api php vendor/bin/phpunit --filter Knowledge
    if ($LASTEXITCODE) { throw 'Knowledge failed' }
    docker compose @test run --rm -T api php vendor/bin/phpunit
    if ($LASTEXITCODE) { throw 'PHPUnit failed' }
    docker compose @test run --rm -T api php vendor/bin/pint --test
    if ($LASTEXITCODE) { throw 'Pint failed' }
    docker compose @test run --rm -T api php artisan db:seed --class=ShopCatalogSeeder
    if ($LASTEXITCODE) { throw 'ShopCatalogSeeder failed' }
    docker compose @test run --rm -T api php artisan db:seed --class=ShowroomBikeSeeder
    if ($LASTEXITCODE) { throw 'ShowroomBikeSeeder failed' }
    1..2 | ForEach-Object {
        docker compose @test run --rm -T api php artisan rag:index
        if ($LASTEXITCODE) { throw 'rag:index failed' }
    }
    docker compose @test run --rm -T api php artisan rag:audit
    if ($LASTEXITCODE) { throw 'rag:audit failed' }
    docker compose @test run --rm -T api php artisan rag:evaluate --preview
    if ($LASTEXITCODE) { throw 'rag:evaluate failed' }
} finally {
    docker compose @test down
}
```
