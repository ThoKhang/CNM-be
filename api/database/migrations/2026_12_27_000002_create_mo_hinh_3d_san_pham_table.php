<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL cho phép nhiều NULL trong UNIQUE. Dùng 0 cho phạm vi chung của sản phẩm.
        DB::statement(<<<'SQL'
            CREATE TABLE mo_hinh_3d_san_pham (
                ma_mo_hinh BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                ma_san_pham BIGINT UNSIGNED NOT NULL,
                ma_bien_the BIGINT UNSIGNED NULL,
                duong_dan_glb VARCHAR(500) NOT NULL,
                trang_thai_hien_thi BOOLEAN NOT NULL DEFAULT FALSE,
                ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_3d_pham_vi (ma_san_pham, (COALESCE(ma_bien_the, 0))),
                KEY idx_3d_bien_the (ma_san_pham, ma_bien_the),
                CONSTRAINT fk_3d_san_pham FOREIGN KEY (ma_san_pham)
                    REFERENCES san_pham (ma_san_pham),
                CONSTRAINT fk_3d_bien_the FOREIGN KEY (ma_san_pham, ma_bien_the)
                    REFERENCES bien_the_san_pham (ma_san_pham, ma_bien_the),
                CONSTRAINT ck_3d_glb CHECK (
                    REGEXP_LIKE(duong_dan_glb, '^models/([a-zA-Z0-9_-]+/)*[a-zA-Z0-9_-]+[.]glb$', 'c')
                ),
                CONSTRAINT ck_3d_hien_thi CHECK (trang_thai_hien_thi IN (0, 1))
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('mo_hinh_3d_san_pham');
    }
};
