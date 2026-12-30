<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // DDL nguyên tử trên MySQL. Không đổi bảng chứa chỉ mục local và lịch sử duyệt.
        DB::statement(<<<'SQL'
            CREATE TABLE embedding_tri_thuc (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                doan_tri_thuc_id BIGINT UNSIGNED NOT NULL,
                nha_cung_cap VARCHAR(32) NOT NULL,
                mo_hinh VARCHAR(100) NOT NULL,
                so_chieu SMALLINT UNSIGNED NOT NULL,
                dinh_dang VARCHAR(32) NOT NULL,
                dau_noi_dung CHAR(64) NOT NULL,
                trang_thai VARCHAR(16) NOT NULL,
                ma_luot CHAR(36) NULL,
                vec JSON NULL,
                ngay_tao DATETIME(6) NOT NULL,
                ngay_cap_nhat DATETIME(6) NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_embedding_doan (doan_tri_thuc_id, nha_cung_cap, mo_hinh, so_chieu, dinh_dang),
                KEY ix_embedding_trang_thai (nha_cung_cap, mo_hinh, so_chieu, dinh_dang, trang_thai, ngay_cap_nhat),
                CONSTRAINT fk_embedding_doan FOREIGN KEY (doan_tri_thuc_id)
                    REFERENCES doan_tri_thuc (id) ON DELETE CASCADE,
                CONSTRAINT ck_embedding_dinh_danh CHECK (
                    CHAR_LENGTH(TRIM(nha_cung_cap)) > 0 AND CHAR_LENGTH(TRIM(mo_hinh)) > 0
                    AND CHAR_LENGTH(TRIM(dinh_dang)) > 0 AND CHAR_LENGTH(dau_noi_dung) = 64 AND so_chieu = 1536
                ),
                CONSTRAINT ck_embedding_trang_thai CHECK (
                    (trang_thai = 'dang_xu_ly' AND ma_luot IS NOT NULL AND vec IS NULL)
                    OR (trang_thai = 'loi' AND ma_luot IS NULL AND vec IS NULL)
                    OR (trang_thai = 'san_sang' AND ma_luot IS NULL AND vec IS NOT NULL
                        AND JSON_TYPE(vec) = 'ARRAY' AND JSON_LENGTH(vec) = so_chieu)
                )
            ) ENGINE=InnoDB DEFAULT CHARSET=ascii COLLATE=ascii_bin
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('embedding_tri_thuc');
    }
};
