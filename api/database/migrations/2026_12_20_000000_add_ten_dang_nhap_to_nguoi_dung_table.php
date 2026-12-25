<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nguoi_dung', function (Blueprint $table) {
            $table->string('ten_dang_nhap', 50)->nullable();
        });

        // The primary key is unique even when two emails have the same local part.
        // Preserve the existing ON UPDATE timestamp during the backfill.
        DB::update(<<<'SQL'
            UPDATE nguoi_dung
            SET ten_dang_nhap = CONCAT('user_', ma_nguoi_dung),
                ngay_cap_nhat = ngay_cap_nhat
            WHERE ten_dang_nhap IS NULL
            SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE nguoi_dung
                MODIFY COLUMN ten_dang_nhap VARCHAR(50) NOT NULL,
                ADD UNIQUE INDEX uq_nguoi_dung_ten_dang_nhap (ten_dang_nhap),
                ADD CONSTRAINT ck_nguoi_dung_ten_dang_nhap CHECK (
                    CHAR_LENGTH(ten_dang_nhap) > 0
                    AND NOT REGEXP_LIKE(ten_dang_nhap, '[@[:space:]]')
                )
            SQL);
    }

    public function down(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE nguoi_dung
                DROP CHECK ck_nguoi_dung_ten_dang_nhap,
                DROP INDEX uq_nguoi_dung_ten_dang_nhap,
                DROP COLUMN ten_dang_nhap
            SQL);
    }
};
