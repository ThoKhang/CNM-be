# Kiểm thử kho tri thức · 27/12/2026

Nhánh `featurebe/thokhang-khotrithuc` phát triển từ `8a0195c` của `featurebe/thokhang-phienchat`. PHP 8.4.29, PHPUnit 12.5.50 và MySQL 8.4 trong Docker. [Cách chạy và duyệt nguồn](RAG_KNOWLEDGE_BASE.md)

## Kết quả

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
    docker compose @test run --rm -T api php vendor/bin/phpunit --order-by=random --random-order-seed=2712
    if ($LASTEXITCODE) { throw 'PHPUnit failed' }
    docker compose @test run --rm -T api php vendor/bin/pint --test
    if ($LASTEXITCODE) { throw 'Pint failed' }
    docker compose @test run --rm -T api php artisan db:seed --class=ShopCatalogSeeder
    if ($LASTEXITCODE) { throw 'ShopCatalogSeeder failed' }
    1..2 | ForEach-Object {
        docker compose @test run --rm -T api php artisan rag:index
        if ($LASTEXITCODE) { throw 'rag:index failed' }
    }
    docker compose @test run --rm -T api php artisan rag:evaluate --preview
    if ($LASTEXITCODE) { throw 'rag:evaluate failed' }
} finally {
    docker compose @test down
}
```
