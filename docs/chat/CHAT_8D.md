# 8D · Kiểm định chatbot VELO7

Ngày 31/12/2026 · Nhánh backend `featurebe/thokhang-toiuuchatbot` từ `6e7f1cd`, frontend `develop` từ `d535196`. Cả hai có thay đổi cục bộ chưa commit. Số liệu dùng để tìm lỗi và so sánh lần chạy sau. [B04](../07-bang-kiem-yeu-cau.md) vẫn mở.

**Kết luận nội bộ** · Đã sửa ba lỗi hội thoại. 191/192 ca truy hồi, 40/40 tình huống tư vấn đạt. Đợt đo dài bị ngắt ở vòng cuối. Tính cả lần thử riêng vòng 7, đúng 350/355 lượt. Tra SKU vượt giới hạn độ trễ, đặc biệt ở đầu phiên. Chưa nghiệm thu hiệu năng hoặc chấm đề riêng. Bộ đếm Laravel trước và sau vẫn là 107 lượt embedding và 2 lượt sinh câu trong ngày.

## Độ đúng trên dữ liệu mẫu

Dùng MySQL 8.4 tạm với 41 sản phẩm, 102 biến thể hiển thị và 147 nguồn công khai theo danh sách kiểm. Không lấy câu hỏi từ lịch sử khách, không dùng khóa Gemini trong máy chủ đo. [Kết quả gọn của bốn bộ](kiem-tra-8d.json) giữ dấu bộ đề, số đếm, thời gian và các dòng lỗi.

| Phép thử | Kết quả | Phạm vi |
| --- | --- | --- |
| 31d | 99/100, Hit@4 là 79/80 | 20 câu không có đích, một bảng cỡ chưa thể dùng |
| 31e | 60/60, Hit@4 là 36/36 | Các cách hỏi lại trên bộ đã biết |
| 32c | 32/32, Hit@4 là 18/18 | Hồ sơ đã đối chiếu |
| Tư vấn 31d | 40/40 tình huống, 55/55 lượt | Gồm 10/10 tình huống nhiều lượt |
| Bộ T | 24/24 | Kiểm chế độ, ý bắt buộc, nguồn và từ chối tại máy |

Tổng cộng **191/192** ca truy hồi đạt. Trong 134 câu có nguồn chuẩn, **133/134 (99,25%)** khớp ngay hạng đầu và trong bốn kết quả. 58 câu không cần nguồn được chấm riêng. Đây là tìm kiếm từ khóa với phạm vi của bộ đề. [Bài kiểm đường đi của tin nhắn](../../api/tests/Feature/ChatSourceCoverageTest.php) còn kiểm tra đầu vào tự do qua dịch vụ chat, không truyền đáp án vào truy vấn. Không suy từ Hit@4 ra phần trăm câu trả lời đúng hoặc phần trăm nhận định có căn cứ.

**R075 vẫn tính trượt.** Chưa có chứng từ để dùng bảng cỡ khung 50 của Trek Domane AL 2 Gen 4. Khi hỏi, bot phải nêu thiếu dữ kiện, không tự chọn cỡ. Xem [8B.6](CHAT_8B6.md).

### Đối chiếu ba cách tìm kiếm từ dữ liệu đã lưu

Đếm lại các mảng `orders` của [34 câu H](full-h-4e1.json), [12 câu A](full-a-4e1.json) và [24 câu T](recheck-4e1.json) ngày 30/12/2026. Có 42 câu với một mã nguồn đích và 28 câu không có đích. Với mỗi câu có đích, tìm vị trí của `expected` trong thứ tự trả về của từng phương pháp trước khi xác minh nội dung.

| Phương pháp | Đúng nguồn hạng 1 | Đúng nguồn trong 4 kết quả |
| --- | ---: | ---: |
| Từ khóa | 40/42 | 42/42 |
| Ngữ nghĩa | 42/42 | 42/42 |
| Kết hợp | 42/42 | 42/42 |

H011 và T001 là hai câu khác biệt ở hạng đầu. Trên nhóm này, lợi ích của ngữ nghĩa nằm ở việc xếp đúng nguồn lên đầu. Đây là số liệu lịch sử của [4E.1](ON_DINH_4E1.md). Không cộng nhóm này với 192 ca, không suy ra điểm của mã 8D khi gọi Gemini mới. Phải chốt lại phiên bản mô hình, kho, mã nguồn và bộ câu hỏi khi nghiệm thu độc lập.

## Lỗi tìm thấy khi đặt câu hỏi mới

| Tình huống | Trước khi sửa | Kỳ vọng được kiểm tra lại |
| --- | --- | --- |
| Cùng mã `GES3-A-M`, hỏi còn hàng rồi hỏi dùng để làm gì | Cả hai lần đều nhận giá và tồn | Tra tồn qua MySQL. Công dụng kèm thẻ đúng SKU và nguồn `sp-giant-escape-3`. Khi đọc lại, cập nhật tồn và ẩn mô tả nếu nguồn bị thu hồi. Mã thiếu, mã ẩn và hai mã lẫn nhau không được mượn thông số. |
| Đang tìm xe đi học dưới 7 triệu, chuyển sang thời tiết hay mua laptop | Hỏi chiều cao hoặc đổi ngân sách theo mặt hàng ngoài cửa hàng | Nhắc phạm vi VELO7. Không thay giá, không kéo dài thời hạn nhớ. Tiếp tục hỏi giá xe số hai vẫn chỉ đúng City S1. |
| “Tôi có thể đặt xe mà không đăng nhập không?” | Trích điều kiện đặt tên tài khoản | Dùng `faq-gio-hang` đã duyệt, nêu cần đăng nhập và chọn ít nhất một dòng. Thiếu nguồn thì báo thiếu. Tra đơn cụ thể vẫn đi theo quyền tài khoản. |

Các quy tắc nhận diện chỉ bao phủ những nhóm diễn đạt đã mô tả. [Năm bài kiểm bổ sung](../../api/tests/Feature/ChatAcceptanceTest.php) dùng MySQL tạm, kiểm cả nội dung, nguồn, thay đổi dữ liệu và việc không gửi yêu cầu ra ngoài. Lỗi thử nghiệm HTTP 500 của máy chủ đo được ghi riêng bên dưới.

## Đo thời gian thực trên Chrome

- Chrome headless, Vite, Apache PHP 8.4.29 và MySQL 8.4 thử riêng trên cùng máy. PHP chạy trong ảnh phát triển với mã chép vào container khi khởi động. Kết quả không đại diện cho bản triển khai hoặc API phát triển dùng ổ đĩa gắn từ Windows. Trong một phần thời gian đo, cùng máy còn chạy PHPUnit trên dự án Docker khác.
- Năm hồ sơ Chrome đăng nhập năm tài khoản giả khác nhau, mỗi người gửi tuần tự 10 tin. Mỗi đợt có năm người gửi đồng thời, nghỉ 61 giây sau mỗi hai đợt. Tính cả lần tạo phiên chat ở lượt đầu. Không tính thời gian đăng nhập và mở trang. Máy chủ đo tắt Gemini, không có chi phí gọi mô hình trong bài này. Dữ liệu Gemini thật của [8C](CHAT_8C.md) được tách riêng. Chưa đo tổng hợp nhiều đoạn qua Internet, chưa thể ước tính chi phí dịch vụ cho 100 lượt.
- Câu trả lời hiện đồng thời với thẻ và nguồn. Bắt đầu từ phím Enter trong trang, quan sát tin bot mới trong DOM rồi đợi qua một lần vẽ bằng hai lần gọi `requestAnimationFrame`. `post_ms` là thời gian tới khi nhận xong POST tin tính từ lúc gửi, có thể gồm khởi tạo phiên, lấy cookie và độ trễ trình duyệt. `first_ms` và `total_ms` bằng nhau cho kết quả hoàn thành. Không ghi lời khách, nội dung trả lời, mã đơn, giá trị cookie hoặc khóa.
- Dùng `ceil(0,95 × n)` sau khi sắp tăng dần. Giữ cả lượt chậm và lỗi. Với 15 hoặc 20 mẫu, chỉ số này dễ bị ảnh hưởng bởi tải tức thời. Mỗi tuyến cần ít nhất 100 lượt để kết luận theo [mục 8.3](../06-chatbot-rag.md). Các lượt đọc tài liệu tại máy là tuyến được chọn chủ động, chưa kiểm định tỷ lệ dự phòng khi gọi Gemini.

### Những đợt đo cần phân biệt

1. Lần thử với cache tệp gặp lỗi quyền ghi thư mục khóa của máy chủ tạm. 10 lượt thành công, 10 lượt HTTP 500 và 30 lượt bị chặn ở bước chuẩn bị. Tái hiện lỗi mở tệp bằng người dùng Apache. Đã cấu hình lại cả cache và phiên bằng database giống API phát triển. Kịch bản dừng sớm nếu không nhận đủ tin. Sự cố này không được tính là 50 lượt thành công và không được trộn vào lần đo mới.
2. [Lần đầu sau khi đổi cấu hình](do-tre-8d.jsonl) trả đúng nội dung 50/50. Thời gian chờ Playwright phát hiện tin đã hiện có thể bị cộng thêm. p95 quan sát qua Playwright lần lượt 1.866 ms, 2.201 ms, 3.451 ms cho SKU, đơn và tư vấn. Giữ tệp riêng để đối chiếu, không dùng các số đó để kết luận độ trễ thật.
3. [Lần đo trực tiếp trong trang](do-tre-trinh-duyet-8d.jsonl) dùng cùng bộ câu, năm phiên mới. Bảng dưới dùng riêng lần này. Hai đợt đo đều chạy trên máy chủ thử đã tạo trước lần bổ sung FAQ đăng nhập. Đợt kiểm tra 9 tin riêng dùng bản mới có sửa FAQ.

| Tuyến trước khi tối ưu React | Lượt đúng | p50 (ms) | p95 (ms) | Max (ms) | Lượt vượt ngưỡng |
| --- | ---: | ---: | ---: | ---: | ---: |
| SKU | 15/15 | 775 | 3.575 | 3.575 | 5 trên 1.000 ms |
| Đơn của tôi | 15/15 | 789 | 841 | 841 | 0 trên 1.000 ms |
| Tư vấn dùng một tài liệu tại máy | 20/20 | 837 | 923 | 930 | 0 trên 5.000 ms |

Cả năm lượt đầu đều hỏi SKU và mất 2.503–3.575 ms, mười lượt SKU sau chỉ cần 751–782 ms. [Thử đảo thứ tự](do-tre-dao-thu-tu-8d.jsonl) bằng `--pilot` với năm phiên khác, hỏi đơn trước mất 1.040–2.346 ms, hỏi SKU tiếp theo mất 634–708 ms. Cả 10 câu đúng. Phần chậm tập trung ở lần gửi đầu. Chưa thể quy riêng cho truy vấn SKU. Đợt đảo thứ tự không còn chạy đồng thời PHPUnit.

### Giảm thời gian chờ ở React

Sau POST, React từng chờ lần lượt thông tin phiên rồi mới tải tin nhắn. Bây giờ hai yêu cầu đọc chạy cùng lúc, chỉ hiển thị sau khi kiểm tra cả hai kết quả. Lỗi ở một yêu cầu sẽ hủy yêu cầu còn lại. Mở cuộc trò chuyện từ lịch sử vẫn phải kiểm tra phiên trước. Khi tạo phiên mới, bỏ một lần tải danh sách thừa. Vẫn lấy cookie CSRF trước thao tác ghi, đối chiếu vai trò, phiên, thẻ, nguồn và mã tin nhắn như cũ.

Bốn bài trong `CNM/web/tests/chat-sync.test.mjs` kiểm đồng bộ, sai phiên, thứ tự xem lịch sử và hủy khi đổi phiên.

[Đo lại sau thay đổi](do-tre-sau-toi-uu-8d.jsonl) với cùng 50 câu và năm phiên đăng nhập trên máy chủ thử mới chứa bản sửa FAQ. Cả 50 lượt đạt kiểm tra nội dung. Cùng máy có chạy một số bài kiểm tra khác giữa các đợt gửi. Chênh lệch giữa các lần đo có thể chịu ảnh hưởng của tải máy và việc khởi động máy chủ.

| Tuyến sau khi tối ưu React | Lượt đúng | p50 (ms) | p95 (ms) | Max (ms) | Lượt vượt ngưỡng |
| --- | ---: | ---: | ---: | ---: | ---: |
| SKU | 15/15 | 671 | 2.634 | 2.634 | 5 trên 1.000 ms |
| Đơn của tôi | 15/15 | 578 | 655 | 655 | 0 trên 1.000 ms |
| Tư vấn dùng một tài liệu tại máy | 20/20 | 643 | 729 | 732 | 0 trên 5.000 ms |

Ngay trước khi React đồng bộ lịch sử, năm lượt mở phiên đã mất 1.390–2.395 ms tính tới khi nhận xong POST. Cả năm lượt đều vượt 1.000 ms ở giai đoạn này. Mười lượt SKU tiếp theo hoàn thành trong 554–697 ms. Cần tách thời gian chờ kết nối, xác thực CSRF, tạo phiên và xử lý tin đầu nếu tối ưu tiếp. Tránh bỏ xác thực hoặc hiển thị kết quả chưa đối chiếu chỉ để giảm số đo.

### Kiểm tra kéo dài với năm người dùng

Đợt [`--full` dự kiến 350 lượt](do-tre-day-du-8d.jsonl) chạy sau tối ưu trên cùng máy chủ thử, đăng nhập lại bằng năm hồ sơ Chrome mới. Mỗi vòng mở năm phiên chat mới. Giữ đủ kết quả kể cả khi không nhận được nội dung. Đây là nhóm câu lặp có thay đổi mã hàng, câu hỏi và thứ tự. Chỉ kiểm tra tải và một số tiêu chí nội dung đã biết.

| Tuyến | Số lượt đo | Đúng nội dung | p50 (ms) | p95 (ms) | Max (ms) | Lỗi |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| SKU | 95 | 90 | 559 | 1.812 | 12.016 | 5 |
| Đơn của tôi | 90 | 90 | 526 | 818 | 827 | 0 |
| Tư vấn dùng một tài liệu tại máy | 120 | 120 | 612 | 973 | 1.035 | 0 |

**Đợt đo không đạt.** Sáu vòng đầu đủ 300/300, tiếp đó năm lượt đầu vòng 7 đều không có câu trả lời. Ba lượt nhận HTTP 429. Hai lượt hết thời gian đợi phản hồi POST tin nhắn trên trình duyệt, chưa xác định được yêu cầu đã tới bước nào. Không tính 45 lượt chưa gửi là đã thử. Các lỗi xảy ra trên bài tra SKU nhưng chưa có căn cứ quy lỗi cho dữ liệu sản phẩm.

Nhật ký Apache ghi đợt mười tin gần nhất lúc 06:26:42 UTC và ba tin bị giới hạn lúc 06:27:10–06:27:11 UTC. Khoảng 28–29 giây này ngắn hơn thời gian đợi 61 giây được yêu cầu ở Node. Không đủ dữ liệu để xác định nguyên nhân lệch thời gian. Đã sửa kịch bản để sau mỗi mười lần gửi, ngoài đợi 61 giây ở Node còn phải kiểm tra thời gian trong container đã tăng ít nhất 62 giây, dừng nếu đồng hồ tiếp tục bất thường. Giữ nguyên giới hạn Laravel, không xóa bộ đếm và không tự gửi lại tin bị chặn.

### Đo lại riêng vòng 7 và tổng hợp tất cả lượt thử

[Vòng 7 sau khi bổ sung kiểm tra thời gian](do-tre-vong-7-8d.jsonl) chạy bằng lệnh riêng, đăng nhập lại năm hồ sơ, giữ nguyên máy chủ và bộ giới hạn. Cả 50/50 đạt nội dung. Bốn trong năm lượt mở phiên tra SKU vẫn vượt một giây. Các lượt này mất 2.533–3.007 ms. Việc chạy riêng không chứng minh bảy vòng chạy liên tục đã ổn định.

Hai tệp có tổng cộng **355 mã lượt khác nhau**, gồm đủ năm lần thử bị lỗi. Không đưa các đợt thử ngắn trước đó vào bảng này. Hai lượt hết giờ giữ nguyên thời gian chờ quan sát được. Lượt HTTP 429 được tính lỗi kể cả nếu trả về dưới một giây.

| Tuyến | Đúng / đã thử | p50 (ms) | p95 (ms) | Đích p95 (ms) | Nhận xét |
| --- | ---: | ---: | ---: | ---: | --- |
| Giá hoặc tồn theo SKU | 105/110 | 562 | 2.533 | 1.000 | Không đạt. 5 lỗi, 11 lượt vượt 1 giây |
| Đơn của chính tài khoản | 105/105 | 523 | 813 | 1.000 | Trong ngưỡng trên máy đo |
| Tư vấn với tài liệu tại máy | 140/140 | 613 | 959 | 5.000 | Trong ngưỡng với một tài liệu. Chưa đo sinh nhiều nguồn |

Trong 105 lượt SKU thành công, 8/15 lượt mở phiên vượt ngưỡng. 90 lượt SKU trong phiên có sẵn có p95 là 603 ms và cao nhất 629 ms. Quan sát này giúp ưu tiên điều tra khởi tạo phiên. Cần đo từ mở trang qua CSRF, tạo phiên, POST, đọc lại và hiển thị, với cùng tải máy và cả ba loại câu mở đầu. Thử lại sau khi máy chủ nghỉ và khi đã hoạt động ổn định. Hiện chưa tách được thời gian từng truy vấn MySQL, cache và chờ mạng.

Kiểm tra lại bảng trên từ thư mục cha của hai repo. Công cụ trả mã 1 vì còn lỗi và vượt ngưỡng.

```powershell
Get-Content CNM-be/docs/chat/do-tre-day-du-8d.jsonl,CNM-be/docs/chat/do-tre-vong-7-8d.jsonl | node CNM/web/scripts/chat-metrics.mjs
```

## Kiểm tra hồi quy

- Toàn bộ PHPUnit đạt 1.189/1.190 ở lần chạy chung. Riêng [AccountSessionIsolationTest](../../api/tests/Feature/AccountSessionIsolationTest.php) nhận HTTP 500 khi tạo đơn. MySQL báo ràng buộc `ngay_cap_nhat >= ngay_tao` của biến thể. Khi chạy lại cùng ChatAcceptanceTest, ChatRoutingTest và ChatExperienceTest đạt 27/27, 1.085 kiểm tra.
- Khả năng cao bài đổi tài khoản đóng băng giờ Laravel trước bước đăng nhập, trong khi MySQL tự đặt thời gian tạo biến thể ở bước sau. Nếu qua giây mới, giờ cập nhật có thể sớm hơn giờ tạo. Cần đồng bộ đồng hồ của fixture với kết nối MySQL và lặp lại quanh thời điểm chuyển giây. Chưa thay đổi code đơn hàng hay ràng buộc SQL.
- Chạy riêng [ghi đồng thời](../../api/tests/Integration/ConversationMemoryConcurrencyTest.php) đạt 1/1 với 20 kiểm tra. Chạy riêng bộ tạo dữ liệu trình duyệt đạt 1/1. Pint đạt trên 8 tệp PHP của đợt này.
- Frontend đạt 200/200 bài, gồm kiểm tra khi hai đồng hồ lệch nhau và khi đồng hồ máy chủ đứng yên. Lint và build thành công. Công cụ tổng hợp B04 đạt 3/3 bài với số giả để thử phép tính. Chưa dùng số giả làm điểm thật.

## Phạm vi kiểm định và phần còn mở

| Mã của [kế hoạch RAG](../06-chatbot-rag.md) | Bằng chứng và giới hạn |
| --- | --- |
| R01–R04 | [Tư vấn](../../api/tests/Feature/ShoppingAdviceTest.php), [ngân sách](../../api/tests/Feature/ConversationBudgetTest.php), [bảng cỡ](../../api/tests/Feature/ChatEvidenceTest.php). Câu “xe di hoc den toi da 7tr” chọn `DH01-DEN-M-275`. Đổi sang trắng không đưa thẻ cũ. “Dưới 6,4 triệu” loại giá bằng ngưỡng, “tối đa” cho phép. Mẫu minh họa thiếu hồ sơ chỉ gợi ý theo dòng, chưa có trích dẫn xác nhận riêng công dụng của mẫu đó. |
| R05 | “Bảo hành mấy năm?” được chuyển sang hỏi lại. Không có số năm được xác nhận. Nội dung trả lời hiện còn chung chung. |
| R06–R08 | [Ca kiểm đơn](../../api/tests/Feature/ShoppingAdviceTest.php) kiểm khách, chủ đơn, người khác, đơn không tồn tại và không tự hủy. [Kiểm tra phiên](../../api/tests/Feature/ChatSessionTest.php) chặn đọc, ghi chéo. Trên Chrome, 5 chủ tài khoản giả tra đơn của chính họ. |
| R09–R11 | [Đổi giá và tồn](../../api/tests/Feature/ConversationTopicTest.php), [lọc chỉ thị và URL](../../api/tests/Unit/KnowledgeTextTest.php), [nguồn bị thu hồi](../../api/tests/Feature/ChatAcceptanceTest.php). Chưa mô phỏng mọi thời điểm thay đổi tồn trong khi trình duyệt đang chờ. |
| R12 | [Hai tiến trình MySQL](../../api/tests/Integration/ConversationMemoryConcurrencyTest.php) và [gửi lại trên web ở 8C](CHAT_8C.md). |
| R13 | Chuyển nhân viên tạm hoãn theo phạm vi hiện tại. Kiểm tra phiên bị khóa không chứng minh được quy trình nhân viên thực sự tiếp nhận. |
| R14 | [Mô phỏng Gemini](../../api/tests/Feature/GroundedAnswerTest.php) kiểm lỗi 429, mất kết nối, phản hồi không có căn cứ, nguồn đổi trong lúc đang sinh. Không gây lỗi chủ động với API thật. |
| R15 | [Giá, tồn và công dụng theo đúng SKU](../../api/tests/Feature/ChatAcceptanceTest.php) và 9 lượt `--acceptance` trên Chrome, bao gồm khung chat 360 px. |

## Cách chấm độc lập B04

1. Đức Huy và Châu giữ 10 tình huống mỗi người ngoài Git và ngoài kho RAG. Chốt câu, kết quả đúng, nguồn và phiên bản, SKU được phép, vai trò cùng thứ tự từng lượt trước khi thử. Tách các ca đã dùng để chỉnh bot. Lưu phiên bản cấu hình và dữ liệu trước khi mở đề.
2. Theo [hướng dẫn bộ riêng](CHAT_BENCHMARK.md), dùng `chat:benchmark --stdin --check --json` để kiểm đề JSON và `chat:benchmark --stdin --json` để kiểm riêng truy hồi và tư vấn. Lệnh này không thay cho hỏi qua phiên khách, kiểm quyền hoặc chấm từng ý. Người giữ đề chạy các tình huống trên bản đã khóa, đối chiếu câu thực tế và nguồn. Người thứ hai kiểm lại phần giá, cỡ, quyền và chính sách.
3. Ghi **một dòng JSON trên mỗi tình huống**, kể cả khi có nhiều lượt, hỏi lại hoặc gặp lỗi. Chỉ ghi số liệu chấm đã thống nhất. Dùng mã giả như `B01`. Không đưa câu hỏi, mã đơn hoặc dữ liệu tài khoản vào phiếu. Ví dụ định dạng dưới đây chỉ minh họa cách một lượt so sánh có thể trúng một nguồn và thiếu nguồn thứ hai.

```json
{"id":"B01","nguon_can":2,"nguon_khop":1,"dung":false,"so_y":2,"co_can_cu":1,"loi_chan":false}
```

- `nguon_can` là số đoạn chuẩn bắt buộc. `nguon_khop` đếm các đoạn chuẩn khác nhau khớp đúng phiên bản trong bốn đoạn cuối. Câu không yêu cầu nguồn đặt cả hai bằng 0. Chỉ một đoạn đúng đã tính Hit@4. Thiếu một trong các đoạn bắt buộc sẽ không được tính đúng cả tình huống.
- `dung` chỉ đúng khi đủ mọi yêu cầu của tình huống. `so_y` đếm nhận định kiểm được, `co_can_cu` đếm số nhận định được chứng minh. Không tạo điểm cho câu không có nhận định. Lượt bị bỏ trống phải tính sai nếu đáng ra cần đáp án.
- `loi_chan` dùng cho sự cố quyền, thay đổi đơn, giá hoặc SKU sai, sai cỡ, chính sách bịa hay nguồn giả. Một trường hợp cũng ngăn đạt. Các ngưỡng nội dung lần lượt là Hit@4 ≥ 90%, đúng tình huống ≥ 90%, nhận định có căn cứ ≥ 95%. Trình chấm yêu cầu tối thiểu 20 tình huống, 10 có nguồn chuẩn và ít nhất một nhận định. Việc giữ kín đề và phân bố trường hợp do người duyệt xác nhận.

Chạy [công cụ tổng hợp](../../tools/cham-chat.mjs) trong `CNM-be` với đường dẫn tệp riêng của người chấm.

```powershell
node --test tools/cham-chat.test.mjs
Get-Content -LiteralPath $path -Raw -Encoding UTF8 | node tools/cham-chat.mjs
```

Kết quả chỉ chấm nội dung. Đính kèm số liệu hiệu năng, kiểm thử quyền, chi phí thực tế nếu có và các phần chưa xác minh khi duyệt. Không ghi đạt B04 chỉ vì một lệnh trả mã 0.

## Kiểm lại trên hai repo

### Dùng máy chủ thử tách khỏi dữ liệu phát triển

Từ `CNM-be` trong PowerShell, chọn tên dự án và container thử chưa được sử dụng. Lần đầu có thể thêm `--build` sau `run`. Giữ nguyên tên `v8d-perf-api` và cổng 8187 để kịch bản xác nhận đúng môi trường trước khi đăng nhập.

```powershell
docker compose -p v8dperf -f compose.cart-test.yaml run -d --name v8d-perf-api -p 127.0.0.1:8187:80 -e CHAT_WEB_FIXTURE=8d -e SESSION_DRIVER=database -e CACHE_STORE=database -e SANCTUM_STATEFUL_DOMAINS=localhost:5173 -e FRONTEND_URL=http://localhost:5173 -e RAG_ENABLED=false -e RAG_CHAT_ENABLED=false -e RAG_GENERATE_ENABLED=false api sh -ec 'php vendor/bin/phpunit tests/Benchmark/ChatWebFixtureTest.php && export APP_KEY=$(php artisan key:generate --show) && exec apache2-foreground'
docker logs --tail 8 v8d-perf-api
curl.exe -s -o NUL -w "%{http_code}" http://localhost:8187/up
```

Chờ PHPUnit báo fixture đạt và `/up` trả 200. MySQL thử dùng tmpfs. [Fixture](../../api/tests/Benchmark/ChatWebFixtureTest.php) chỉ nạp khi có cờ riêng, môi trường testing, đúng người dùng và DB thử. Không đưa các tài khoản thử vào seed của shop. Thay đổi code sau khi máy chủ thử đã lên đòi hỏi chạy lại từ DB thử mới vì mã được sao chép vào container khi tạo.

Trong `CNM/web` chạy Vite với API mặc định tại localhost cổng 8080. Dùng Chrome và `playwright-core` như README frontend. Kịch bản tự chuyển riêng lưu lượng trình duyệt thử sang 8187. Không chạy nhiều bài web cùng lúc trên cùng máy chủ thử. Giữa các đợt chờ ít nhất 61 giây.

```powershell
node scripts/check-chat-routing.cjs http://localhost:5173 http://localhost:8187 --acceptance
Start-Sleep -Seconds 61
node scripts/benchmark-chat.cjs | Set-Content -Encoding ascii "$env:TEMP/velo7-latency.jsonl"
if ($LASTEXITCODE -ne 0) { Write-Warning 'Đợt thử có lỗi. Kiểm tra số hàng và nguyên nhân trước khi chấm.' }
node scripts/chat-metrics.mjs "$env:TEMP/velo7-latency.jsonl"
```

Mặc định 50 lượt. `--pilot` thử 10 lượt, tra đơn đầu tiên rồi mới hỏi SKU. `--full` chạy 7 vòng đổi câu đầu mỗi vòng, dự kiến 105 lượt SKU, 105 lượt đơn và 140 lượt tư vấn trong khoảng 36–40 phút. Đủ số lượt lặp không thay thế bộ câu hỏi độc lập. Kiểm tra tổng số dòng trước khi công bố. Phải chạy lại trọn đợt nếu thiếu lượt. Trình chấm trả mã 0 nếu mọi tuyến đủ mẫu và đạt, 1 nếu có tuyến vượt ngưỡng hoặc lỗi, 2 khi còn thiếu mẫu, 3 nếu đầu vào sai.

Để điều tra lỗi của một vòng, dùng `--round=7` hoặc thay 7 bằng số từ 1 đến 6. Ghi sang tệp riêng và giữ bản lỗi gốc. Tránh để máy ngủ khi đang đo. Trước khi chạy một lệnh mới, chờ hết khoảng giới hạn của cửa sổ trước đó. Lệnh sau tạo tên tệp riêng và kiểm tra đủ lượt của một đợt dài.

```powershell
$file = Join-Path $env:TEMP ('velo7-' + [guid]::NewGuid().ToString('N') + '.jsonl')
node scripts/benchmark-chat.cjs --full | Set-Content -Encoding ascii $file
$ok = $LASTEXITCODE -eq 0 -and (Get-Content -LiteralPath $file).Count -eq 350
node scripts/chat-metrics.mjs $file
if (!$ok -or $LASTEXITCODE -ne 0) { Write-Warning 'Chưa đạt. Giữ tệp kết quả để điều tra.' }
```

Từ `CNM-be` có thể chạy lại các bộ đã có, xem [hướng dẫn đề riêng](CHAT_BENCHMARK.md) và dọn đúng dự án đo sau cùng.

```powershell
docker exec v8d-perf-api php artisan chat:benchmark --suite=31d
docker exec v8d-perf-api php artisan chat:benchmark --suite=31e
docker exec v8d-perf-api php artisan chat:benchmark --suite=32c
docker exec v8d-perf-api php artisan rag:evaluate-answers
docker compose -p v8dperf -f compose.cart-test.yaml down --remove-orphans
```

Khi còn R075, `31d` trả mã 1. Giữ nguyên mẫu số. Để chạy toàn bộ PHPUnit, luôn dùng một dự án Compose khác với DB mới.

```powershell
$project = 'chat8d-' + [guid]::NewGuid().ToString('N')
try {
    docker compose -p $project -f compose.cart-test.yaml run --rm -T api php -d memory_limit=768M vendor/bin/phpunit --no-progress
    if ($LASTEXITCODE -ne 0) { throw 'Cần xem lại kết quả PHPUnit.' }
} finally {
    docker compose -p $project -f compose.cart-test.yaml down
}
```
