# 4C.3 · Tạo Gemini Embedding theo lô và quản lý hạn mức

Ngày 30/12/2026 · Laravel và MySQL · nhánh `featurebe/thokhang-gemini`

**Mốc 4C.3 trước khi [lập đủ 137 vector ở 4C.4](GEMINI_CORPUS_4C4.md)** · Đã lưu 8 vector mới sau 8 lượt gọi Gemini thật, gồm 5 hướng dẫn và 3 FAQ. Cộng với 8 bài ở [4C.2](GEMINI_PILOT_4C2.md), tổng số đoạn có vector là 16/137. Lịch gọi Gemini đang tắt. Chạy lệnh không có cờ thao tác sẽ chỉ xem trước.

[5 hướng dẫn](batch-4c3.json) · [3 FAQ](batch-4c3-faq.json) · [Lệnh Artisan](../../api/app/Console/Commands/RunEmbeddingBatch.php) · [Chọn lô](../../api/app/Services/Rag/EmbeddingBatch.php) · [Ngân sách](../../api/app/Services/Rag/EmbeddingBudget.php) · [Lưu vector](../../api/app/Services/Rag/EmbeddingStore.php)

## 1. Cách chạy cho thành viên mới

Trong PowerShell ở `CNM-be`, dùng Docker development theo [README](../../README.md). Người đã chạy dự án có thể áp dụng riêng migration mới bên dưới. Máy mới cần chạy đầy đủ migration bằng Compose, nạp và kiểm tra nguồn theo [quy trình duyệt 3.2C](RAG_REVIEW_32C.md). Không cần xóa dữ liệu, không cần chạy lại SQL trên máy đang hoạt động.

```powershell
docker compose exec -T api php artisan migrate --path=database/migrations/2026_12_30_000001_create_han_muc_embedding_table.php
docker compose exec -T api php artisan rag:embeddings --json
docker compose exec -T api php artisan rag:embedding-batch --scope=all --json
docker compose exec -T api php artisan rag:embedding-batch --scope=articles --limit=5
```

Hai lệnh cuối cho biết đã có bao nhiêu đoạn, các mã dự định xử lý, trạng thái ngân sách và số lượt tối đa. Chúng không gửi nội dung ra ngoài. Cần xem `scope` khi đối chiếu số liệu vì mặc định chỉ quét bài hướng dẫn và FAQ.

| Phạm vi | Nguồn đã duyệt trên máy thử | Đã có vector | Chưa tạo |
| --- | ---: | ---: | ---: |
| `huong_dan` | 40 | 13 | 27 |
| `faq` | 40 | 3 | 37 |
| `san_pham` | 35 | 0 | 35 |
| `bang_co` | 22 | 0 | 22 |
| `all` | **137** | **16** | **121** |

`articles` gồm hai nhóm đầu, còn 64 đoạn. Các con số phụ thuộc MySQL từng máy. Git lưu mã nguồn, phiếu đối chiếu và bằng chứng chạy. Lệnh pull không sao chép quyết định duyệt, vector hoặc số lượt đã dùng giữa các máy.

## 2. Tạo một lô thật

Chỉ chạy khi đã xem danh sách, kiểm tra hạn mức thực tế của dự án Gemini và xác nhận được phép gửi tài liệu công khai. Khóa Gemini nằm trong `.env` của backend cùng cấp với `compose.yaml`. Không đặt khóa ở React, tham số dòng lệnh hoặc tệp báo cáo. Xem [cấu hình 4A và 4B](GEMINI_EMBEDDING_4AB.md).

```powershell
docker compose exec -T api php artisan rag:embedding-batch --scope=huong_dan --limit=5
docker compose exec -T -e RAG_EMBED_CAP_MS=3500 api php artisan rag:embedding-batch --scope=huong_dan --limit=5 --live --json
docker compose exec -T api php artisan rag:embedding-batch --scope=all
```

- Lệnh thứ hai gọi Gemini thật. Trong lần thử đã tăng giới hạn chờ riêng cho tiến trình này lên 3.500 ms, giữ cấu hình 900 ms của thời điểm 4C.3. Từ [4E.1](ON_DINH_4E1.md) mặc định là 1.800 ms.
- Mỗi lần chạy xử lý tối đa một lô. Khi muốn tiếp tục thủ công, xem trước rồi lặp lại lệnh `--live`. Mỗi lần đều tính lại danh sách. Không cần ghi nhớ đoạn cuối hoặc dùng `--from` của bộ 4C.2.
- Ưu tiên đoạn lỗi hoặc cần tạo lại, sau đó tới đoạn chưa có vector. Trong cùng trạng thái, thứ tự là hướng dẫn, FAQ, sản phẩm rồi bảng cỡ. Sắp tiếp theo mã nguồn và thứ tự đoạn.
- Chỉ lấy nguồn đang công khai có người duyệt, còn hiệu lực và qua kiểm tra nội dung. Kiểm lại phiếu, phiên bản, danh mục và đoạn trước khi gửi, sau khi nhận. Nếu trong lúc chờ nguồn bị thu hồi thì loại kết quả và dừng. Luôn xem lại danh sách khi kho có thay đổi.
- `max_requests` là trần dự tính của lô. Lần gọi khác có thể dùng hết ngân sách trước khi lô kết thúc. `inventory_before` là trạng thái trước lô. `created` và `results` ghi kết quả vừa tạo. `budget` phản ánh thời điểm kết thúc lệnh.
- Đã thử thật với `hd-banh-mtb`, `hd-bo-truyen-dong`, `hd-carbon-va-cham`, `hd-chieu-cao` và `hd-den-xe`. Thời gian trung bình 586,066 ms mỗi đoạn, gồm lấy nguồn, gọi HTTP và ghi MySQL, chưa tính khoảng nghỉ. Lần tiếp theo đã chọn `--scope=faq --limit=3`, tạo `faq-anh-dai-dien`, `faq-bao-gia` và `faq-bao-gia-het-han`, trung bình 690,677 ms mỗi đoạn. Xem trước lần nữa xác nhận cả tám đoạn đều được bỏ qua.

## 3. Cấu hình và giới hạn thực tế

| Biến trong `.env` gốc BE | Mặc định | Ý nghĩa |
| --- | ---: | --- |
| `RAG_EMBED_RPM` | 15 | Số lượt trong 60 giây gần nhất, cho phép đặt từ 1 đến 600 |
| `RAG_EMBED_RPD` | 50 | Lượt trong ngày theo `America/Los_Angeles`, cho phép từ 1 đến 10.000. Tương thích giá trị cũ `RAG_EMBED_24H`. |
| `RAG_EMBED_BATCH` | 5 | Số đoạn mỗi lô, từ 1 đến 10. Có thể chọn riêng bằng `--limit` |
| `RAG_EMBED_AUTO` | `false` | Cho phép scheduler chạy lô hướng dẫn và FAQ khi đã bật RAG và chọn Gemini |

Đây là trần nội bộ do nhóm tự đặt. Hãy kiểm tra hạn mức thực tế trên tài khoản trước khi thay đổi. Bộ đếm không biết số token, chi phí, lượt dùng ở máy khác, ứng dụng khác hoặc trước khi thêm bảng. `remaining_day` không phải số lượt Google cam kết còn lại. Khi dùng chung dự án Google trên nhiều máy, nên chọn một máy lập chỉ mục hoặc chia ngân sách cho từng máy.

**Ví dụ chuyển đổi trên máy thử ngày 30/12.** Trước khi có bảng, nhóm đã thử kết nối 3 lần và chạy 4C.2 với 38 lượt. Sau migration, bảng ghi 8 lượt mới. Tổng cộng có 49 lượt thử đã biết, dù lệnh chỉ hiển thị 8/50. Để chừa phần đã dùng, lần chạy 3 FAQ đặt `-e RAG_EMBED_24H=9` cho riêng tiến trình đó. Đây là lý do JSON lô FAQ ghi trần 9. Mức mặc định vẫn là 50. Khi chạy với mã mới, dùng `RAG_EMBED_RPD` và tính cả lượt từ các máy dùng chung dự án Google.

- Mỗi lần gửi qua `GeminiEmbeddingService`, gồm cả `rag:embed`, `rag:embedding-pilot --live` và `rag:embedding-batch --live`, phải giữ một lượt trước khi ra mạng. Lượt lỗi vẫn tính. Câu hỏi bị chặn trước HTTP do dữ liệu riêng không tiêu tốn lượt.
- [Bảng mới han_muc_embedding](../../api/database/migrations/2026_12_30_000001_create_han_muc_embedding_table.php) lưu một dòng cho Gemini trong MySQL. Đó là mốc thời gian của các lượt từ đầu ngày Thái Bình Dương cùng phần phút trước nửa đêm nếu cần, mã lỗi, số lần lỗi liên tiếp, trạng thái dừng và thời điểm được gọi lại. Hệ thống loại mốc cũ khi ghi lượt mới. Khóa dòng được giải phóng trước HTTP. Xóa cache Laravel hoặc khởi động lại container không cấp thêm lượt.
- Bảng `embedding_tri_thuc` tiếp tục lưu tiến độ từng đoạn theo nhà cung cấp, mô hình, số chiều, định dạng và dấu nội dung. Kiểm tra cả cấu trúc vector khi dùng lại. Job đang xử lý chưa quá 120 giây được bỏ qua. Khi hết hạn nhận việc, lô sau có thể xử lý lại. Kết quả HTTP đến muộn không thể ghi đè lượt mới. Nếu máy dừng sau khi gửi nhưng trước khi ghi kết quả, có thể phải gọi lại cho chính đoạn đó.
- Một lô có khóa chống trùng tối đa 20 phút. Nếu tiến trình bị dừng đột ngột, đợi khóa hết hạn. Không xóa bảng hoặc đặt lại bộ đếm. Mặc định nghỉ 4 giây giữa hai lượt trong một lô. Khoảng nghỉ tự điều chỉnh theo trần mỗi phút.

## 4. Tạm dừng, khôi phục và xử lý lỗi

```powershell
docker compose exec -T api php artisan rag:embedding-batch --pause
docker compose exec -T api php artisan rag:embedding-batch --json
docker compose exec -T api php artisan rag:embedding-batch --resume
```

`--pause` chặn mọi lượt Gemini Embedding tiếp theo dùng cùng MySQL. Yêu cầu đang gửi có thể hoàn tất. `--resume` chỉ mở chặn sau khi hết thời gian chờ. Lệnh này không tự gửi lại hay cấp thêm lượt. Nếu đã bật lịch thì lần chạy đến hạn tiếp theo có thể gọi Gemini.

| Trạng thái hoặc dấu hiệu | Hành động |
| --- | --- |
| `preview` | Đối chiếu mã nguồn, phạm vi, `max_requests` và `budget`. |
| `batch_done` | Đã hoàn thành lô được chọn. Kiểm tra tiếp `pending_before` bằng lệnh xem trước mới. |
| `up_to_date` | Phạm vi đang chọn không còn đoạn chờ. Nếu kho trống, kiểm tra duyệt nguồn và `rag:audit --released --json`. |
| `busy` hoặc `waiting` | Đợi lượt khác kết thúc hoặc kiểm tra số đoạn không khớp phiếu. |
| `changed` | Nguồn hoặc quyền xử lý thay đổi. Kiểm tra lại trước khi chạy lô mới. |
| `blocked` | Đọc `blocked_by`, `wait_seconds`, `paused`, `last_error`. Với `rpm`, đợi đủ 60 giây từ lượt tương ứng. Với `daily`, xem `reset_at_vn`. Dừng thủ công và thời gian chờ do lỗi vẫn có hiệu lực qua nửa đêm. |
| `interrupted` | Xem mã nguồn, đoạn, mã HTTP và trạng thái ngân sách. Lệnh dừng ngay ở lỗi đầu, giữ các vector thành công. |
| HTTP 429 | Đợi tối thiểu 60 giây ở lỗi đầu và tôn trọng `Retry-After` nếu dài hơn. Xác minh hạn mức thực, dừng lịch nếu cần. |
| Mất kết nối, 408 hoặc 5xx có thể thử lại | Mốc chờ lần đầu 30 giây. Mốc chờ tăng gấp đôi sau mỗi lỗi liên tiếp. Sau 3 lần phải kiểm tra và mở lại thủ công. |
| Lỗi khóa, từ chối quyền hoặc vector sai | Lỗi phản hồi không thể thử lại sẽ dừng ngay. Kiểm tra cấu hình dịch vụ trước khi dùng `--resume`. |
| `invalid` | Kiểm tra migration, tham số, cache và cấu hình Gemini. Giữ khóa và phản hồi HTTP thô ngoài báo cáo. |

Mã thoát 0 cho thao tác thành công, 1 cho trạng thái chưa thể hoàn thành lô, 2 khi điều kiện chạy không hợp lệ.

## 5. Lịch tự động tùy chọn

Chỉ bật sau khi chạy tay thành công và thống nhất máy dùng hạn mức. Đặt `RAG_EMBED_AUTO=true` trong `.env` gốc với `RAG_ENABLED=true`, `RAG_EMBED_PROVIDER=gemini` và khóa hợp lệ. Sau khi đổi biến môi trường, tạo lại container để API và scheduler nhận cùng cấu hình.

```powershell
docker compose up -d --build api scheduler
docker compose exec -T scheduler php artisan schedule:list
docker compose exec -T api php artisan rag:embedding-batch --json
```

Scheduler kiểm tra mỗi phút, bỏ qua khi ngân sách bị chặn, chỉ gọi một lô `articles` nếu còn công việc. Lịch chạy nền riêng để tránh chiếm thời gian xử lý các lịch khác. Tắt bằng cách đặt lại `RAG_EMBED_AUTO=false` rồi áp dụng lại Compose. Nếu cần dừng ngay các yêu cầu tiếp theo, dùng `--pause` trước. Muốn xử lý sản phẩm hoặc bảng cỡ phải chủ động chọn phạm vi khi chạy thủ công.

## 6. Kiểm chứng trên MySQL thử

Ngày 30/12/2026, bộ kiểm thử chính đạt 861/861 ca với 15.025 lần kiểm tra, trong đó 97 ca embedding đạt 1.084 lần kiểm tra. Pint đạt 334 tệp. Bài tích hợp riêng đạt 298 lần kiểm tra. Đã thử rollback và áp dụng lại migration mới trên DB thử. Khi sáu tiến trình PHP đồng thời xin lượt trên cùng MySQL với trần hai lượt mỗi phút, hai tiến trình thành công và bốn bị chặn. Phép thử đồng thời không gọi dịch vụ bên ngoài.

Đã kiểm tra thêm bằng các tiến trình PHP riêng trên MySQL thử. Tiến trình đầu kết thúc đột ngột trong lúc gọi HTTP giả. Sau khi nhả khóa lô, đồng hồ thử ở giây 119 vẫn báo `waiting`. Đến giây 120 tiến trình mới khôi phục được đúng một đoạn. Giây 125 trả `up_to_date`, không gửi lại. Hai lượt đã giữ vẫn nằm trong bộ đếm sau khi tạm dừng và mở lại. Mốc 120 giây áp dụng cho quyền xử lý từng đoạn. Nếu cả khóa lô còn tồn tại trong cache, phải chờ khóa đó hết hạn trước.

[Kiểm thử theo lô](../../api/tests/Feature/EmbeddingBatchTest.php) kiểm tra ngân sách, dừng, mở lại, lỗi mạng, 429, phản hồi sai, hết hạn, thu hồi và chạy trùng. [Bài mô phỏng cả kho](../../api/tests/Integration/EmbeddingCatalogBatchTest.php) chạy riêng với HTTP giả và đồng hồ thử, xử lý 137 đoạn qua 14 lô tối đa 10 đoạn, chờ đúng hai lần vì giới hạn ngày. Kết quả mô phỏng không tạo thêm vector trên MySQL development.

```powershell
docker compose -p rag43test -f compose.cart-test.yaml run --rm -T api php artisan test --filter=Embedding
docker compose -p rag43test -f compose.cart-test.yaml run --rm -T api php artisan test tests/Integration/EmbeddingCatalogBatchTest.php
docker compose -p rag43test -f compose.cart-test.yaml down
```

Chưa bật xếp hạng Gemini trong chat, chưa sinh câu trả lời và chưa thay đổi FE. Bước tiếp theo là kiểm tra độ chính xác trên tập ứng viên lớn hơn, gồm câu ngoài phạm vi và các chủ đề dễ nhầm, trước khi ghép tìm kiếm kết hợp.
