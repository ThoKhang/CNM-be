<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * BE-DQ-1 · Bổ sung cột cho phiên Stripe, trạng thái đối soát và yêu cầu xử lý lại webhook.
 * Chỉ thêm cột, không đổi ràng buộc gốc của 01-shop.sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE thanh_toan
                ADD COLUMN duong_dan_thanh_toan VARCHAR(2048) NULL DEFAULT NULL AFTER ma_charge_stripe,
                ADD COLUMN het_han_phien TIMESTAMP NULL DEFAULT NULL AFTER duong_dan_thanh_toan,
                ADD COLUMN trang_thai_doi_soat VARCHAR(20) COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'chua_doi_soat' AFTER la_giao_dich_chot,
                ADD COLUMN ngay_doi_soat TIMESTAMP NULL DEFAULT NULL AFTER trang_thai_doi_soat,
                ADD KEY idx_thanh_toan_2 (trang_thai_thanh_toan, het_han_phien),
                ADD KEY idx_thanh_toan_3 (trang_thai_doi_soat, ngay_tao),
                ADD CONSTRAINT ck_thanh_toan_trang_thai_doi_soat
                    CHECK (trang_thai_doi_soat IN ('chua_doi_soat', 'khop', 'lech', 'chua_ro'))
            SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE su_kien_webhook_stripe
                ADD COLUMN ma_doi_tuong_stripe VARCHAR(255) COLLATE utf8mb4_bin NULL DEFAULT NULL AFTER loai_su_kien,
                ADD COLUMN thoi_gian_tao_stripe TIMESTAMP NULL DEFAULT NULL AFTER ma_doi_tuong_stripe,
                ADD COLUMN ket_qua_xu_ly VARCHAR(60) NULL DEFAULT NULL AFTER thong_bao_loi,
                ADD COLUMN so_lan_yeu_cau_xu_ly_lai INT NOT NULL DEFAULT 0 AFTER so_lan_xu_ly,
                ADD COLUMN ma_nguoi_yeu_cau_xu_ly_lai BIGINT UNSIGNED NULL DEFAULT NULL AFTER so_lan_yeu_cau_xu_ly_lai,
                ADD COLUMN ngay_yeu_cau_xu_ly_lai TIMESTAMP NULL DEFAULT NULL AFTER ma_nguoi_yeu_cau_xu_ly_lai,
                ADD KEY idx_su_kien_webhook_stripe_2 (ma_doi_tuong_stripe),
                ADD KEY idx_su_kien_webhook_stripe_3 (ma_thanh_toan, ngay_nhan),
                ADD CONSTRAINT fk_su_kien_webhook_stripe_2 FOREIGN KEY (ma_nguoi_yeu_cau_xu_ly_lai)
                    REFERENCES nguoi_dung (ma_nguoi_dung)
                    ON DELETE SET NULL ON UPDATE RESTRICT,
                ADD CONSTRAINT ck_su_kien_webhook_stripe_xu_ly_lai
                    CHECK (so_lan_yeu_cau_xu_ly_lai >= 0)
            SQL);
    }

    public function down(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE su_kien_webhook_stripe
                DROP CHECK ck_su_kien_webhook_stripe_xu_ly_lai,
                DROP FOREIGN KEY fk_su_kien_webhook_stripe_2,
                DROP KEY idx_su_kien_webhook_stripe_3,
                DROP KEY idx_su_kien_webhook_stripe_2,
                DROP COLUMN ngay_yeu_cau_xu_ly_lai,
                DROP COLUMN ma_nguoi_yeu_cau_xu_ly_lai,
                DROP COLUMN so_lan_yeu_cau_xu_ly_lai,
                DROP COLUMN ket_qua_xu_ly,
                DROP COLUMN thoi_gian_tao_stripe,
                DROP COLUMN ma_doi_tuong_stripe
            SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE thanh_toan
                DROP CHECK ck_thanh_toan_trang_thai_doi_soat,
                DROP KEY idx_thanh_toan_3,
                DROP KEY idx_thanh_toan_2,
                DROP COLUMN ngay_doi_soat,
                DROP COLUMN trang_thai_doi_soat,
                DROP COLUMN het_han_phien,
                DROP COLUMN duong_dan_thanh_toan
            SQL);
    }
};
