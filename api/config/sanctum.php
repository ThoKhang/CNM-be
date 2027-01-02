<?php

return [
    // Sanctum giữ các mặc định khác của gói. Giá trị 0 sẽ vô hiệu hóa kiểm tra tuổi token.
    'expiration' => max(1, (int) env('SANCTUM_EXPIRATION', 120)),
];
