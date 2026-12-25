<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * BE-DQ-3, BE-DQ-6 · Cảnh báo đối soát và hộp thư thông báo (outbox).
 * khoa_canh_bao chống ghi trùng cùng một cảnh báo khi sự kiện được phát lại.
 * UNIQUE (loai_thong_bao, ma_tham_chieu) bảo đảm CH/NC chỉ nhận đúng một lần cho mỗi lần chốt.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE canh_bao_doi_soat (
                ma_canh_bao BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                khoa_canh_bao VARCHAR(191) COLLATE utf8mb4_bin NOT NULL,
                loai_canh_bao VARCHAR(40) COLLATE utf8mb4_0900_as_cs NOT NULL,
                ma_thanh_toan BIGINT UNSIGNED NULL DEFAULT NULL,
                ma_don_hang BIGINT UNSIGNED NULL DEFAULT NULL,
                ma_su_kien BIGINT UNSIGNED NULL DEFAULT NULL,
                noi_dung VARCHAR(500) NOT NULL,
                du_lieu JSON NULL,
                da_xu_ly BOOLEAN NOT NULL DEFAULT FALSE,
                ma_nguoi_xu_ly BIGINT UNSIGNED NULL DEFAULT NULL,
                ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                ngay_xu_ly TIMESTAMP NULL DEFAULT NULL,
                PRIMARY KEY (ma_canh_bao),
                UNIQUE KEY uq_canh_bao_doi_soat_khoa (khoa_canh_bao),
                KEY idx_canh_bao_doi_soat_1 (ma_thanh_toan, da_xu_ly),
                KEY idx_canh_bao_doi_soat_2 (da_xu_ly, ngay_tao),
                CONSTRAINT fk_canh_bao_doi_soat_1 FOREIGN KEY (ma_thanh_toan)
                    REFERENCES thanh_toan (ma_thanh_toan)
                    ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_canh_bao_doi_soat_2 FOREIGN KEY (ma_don_hang)
                    REFERENCES don_hang (ma_don_hang)
                    ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_canh_bao_doi_soat_3 FOREIGN KEY (ma_su_kien)
                    REFERENCES su_kien_webhook_stripe (ma_su_kien)
                    ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_canh_bao_doi_soat_4 FOREIGN KEY (ma_nguoi_xu_ly)
                    REFERENCES nguoi_dung (ma_nguoi_dung)
                    ON DELETE SET NULL ON UPDATE RESTRICT,
                CONSTRAINT ck_canh_bao_doi_soat_loai
                    CHECK (loai_canh_bao IN ('tien_den_muon', 'thu_trung', 'lech_so_tien', 'lech_tien_te',
                        'lech_don_hang', 'khong_tim_thay_thanh_toan', 'hoan_that_bai', 'hoan_ngoai_he_thong')),
                CONSTRAINT ck_canh_bao_doi_soat_da_xu_ly
                    CHECK (da_xu_ly IN (0, 1) AND (da_xu_ly = 0 OR ngay_xu_ly IS NOT NULL))
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE thong_bao_thanh_toan (
                ma_thong_bao BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                loai_thong_bao VARCHAR(30) COLLATE utf8mb4_0900_as_cs NOT NULL,
                ma_tham_chieu BIGINT UNSIGNED NOT NULL,
                ma_don_hang BIGINT UNSIGNED NOT NULL,
                ma_thanh_toan BIGINT UNSIGNED NOT NULL,
                du_lieu JSON NOT NULL,
                trang_thai_phat VARCHAR(20) COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'cho_phat',
                so_lan_phat INT NOT NULL DEFAULT 0,
                ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                ngay_phat TIMESTAMP NULL DEFAULT NULL,
                PRIMARY KEY (ma_thong_bao),
                UNIQUE KEY uq_thong_bao_thanh_toan_cap_1 (loai_thong_bao, ma_tham_chieu),
                KEY idx_thong_bao_thanh_toan_1 (trang_thai_phat, ngay_tao),
                KEY idx_thong_bao_thanh_toan_2 (ma_don_hang, ngay_tao),
                CONSTRAINT fk_thong_bao_thanh_toan_1 FOREIGN KEY (ma_don_hang)
                    REFERENCES don_hang (ma_don_hang)
                    ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_thong_bao_thanh_toan_2 FOREIGN KEY (ma_thanh_toan)
                    REFERENCES thanh_toan (ma_thanh_toan)
                    ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT ck_thong_bao_thanh_toan_loai
                    CHECK (loai_thong_bao IN ('da_thu', 'hoan_tien_thanh_cong', 'hoan_tien_that_bai')),
                CONSTRAINT ck_thong_bao_thanh_toan_trang_thai
                    CHECK (trang_thai_phat IN ('cho_phat', 'da_phat')),
                CONSTRAINT ck_thong_bao_thanh_toan_so_lan
                    CHECK (so_lan_phat >= 0)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS thong_bao_thanh_toan');
        DB::statement('DROP TABLE IF EXISTS canh_bao_doi_soat');
    }
};
