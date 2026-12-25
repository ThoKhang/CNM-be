<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * BE-DQ-1 · Yêu cầu hoàn tiền toàn phần.
 * Cột sinh ma_thanh_toan_hieu_luc + UNIQUE bảo đảm mỗi lần thu chỉ có một yêu cầu
 * đang chờ, đang xử lý, chưa rõ kết quả hoặc đã thành công. Yêu cầu thất bại giải phóng chỗ.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE yeu_cau_hoan_tien (
                ma_yeu_cau_hoan BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                ma_thanh_toan BIGINT UNSIGNED NOT NULL,
                khoa_yeu_cau VARCHAR(100) COLLATE utf8mb4_bin NOT NULL,
                so_tien DECIMAL(14,0) NOT NULL,
                don_vi_tien_te CHAR(3) COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'VND',
                trang_thai_hoan VARCHAR(30) COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'cho_gui',
                ma_hoan_stripe VARCHAR(255) COLLATE utf8mb4_bin NULL DEFAULT NULL,
                ly_do VARCHAR(255) NOT NULL,
                nguon_yeu_cau VARCHAR(20) COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'quan_tri',
                ma_nguoi_yeu_cau BIGINT UNSIGNED NULL DEFAULT NULL,
                so_lan_gui INT NOT NULL DEFAULT 0,
                thong_bao_loi TEXT NULL,
                ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                ngay_hoan_tat TIMESTAMP NULL DEFAULT NULL,
                ma_thanh_toan_hieu_luc BIGINT UNSIGNED GENERATED ALWAYS AS (
                        CASE WHEN trang_thai_hoan IN ('cho_gui', 'dang_xu_ly', 'can_kiem_tra', 'thanh_cong')
                             THEN ma_thanh_toan ELSE NULL END
                    ) STORED,
                PRIMARY KEY (ma_yeu_cau_hoan),
                UNIQUE KEY uq_yeu_cau_hoan_tien_khoa_yeu_cau (khoa_yeu_cau),
                UNIQUE KEY uq_yeu_cau_hoan_tien_ma_hoan_stripe (ma_hoan_stripe),
                UNIQUE KEY uq_yeu_cau_hoan_tien_hieu_luc (ma_thanh_toan_hieu_luc),
                KEY idx_yeu_cau_hoan_tien_1 (ma_thanh_toan, ngay_tao),
                KEY idx_yeu_cau_hoan_tien_2 (trang_thai_hoan, ngay_cap_nhat),
                CONSTRAINT fk_yeu_cau_hoan_tien_1 FOREIGN KEY (ma_thanh_toan)
                    REFERENCES thanh_toan (ma_thanh_toan)
                    ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_yeu_cau_hoan_tien_2 FOREIGN KEY (ma_nguoi_yeu_cau)
                    REFERENCES nguoi_dung (ma_nguoi_dung)
                    ON DELETE SET NULL ON UPDATE RESTRICT,
                CONSTRAINT ck_yeu_cau_hoan_tien_so_tien
                    CHECK (so_tien > 0),
                CONSTRAINT ck_yeu_cau_hoan_tien_tien_te
                    CHECK (don_vi_tien_te = 'VND'),
                CONSTRAINT ck_yeu_cau_hoan_tien_trang_thai
                    CHECK (trang_thai_hoan IN ('cho_gui', 'dang_xu_ly', 'can_kiem_tra', 'thanh_cong', 'that_bai')),
                CONSTRAINT ck_yeu_cau_hoan_tien_nguon
                    CHECK (nguon_yeu_cau IN ('quan_tri', 'huy_don', 'stripe')),
                CONSTRAINT ck_yeu_cau_hoan_tien_so_lan
                    CHECK (so_lan_gui >= 0),
                CONSTRAINT ck_yeu_cau_hoan_tien_hoan_tat
                    CHECK (trang_thai_hoan NOT IN ('thanh_cong', 'that_bai') OR ngay_hoan_tat IS NOT NULL)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS yeu_cau_hoan_tien');
    }
};
