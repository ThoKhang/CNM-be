# Kiểm thử kho tri thức

## Giai đoạn 2.1A · 28/12/2026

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
