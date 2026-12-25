<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $hasDuplicateRoots = DB::table('danh_muc')
            ->select('ten_danh_muc')
            ->whereNull('ma_danh_muc_cha')
            ->groupBy('ten_danh_muc')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicateRoots) {
            throw new RuntimeException('Có danh mục gốc trùng tên. Hãy xử lý dữ liệu trước khi chạy lại migration.');
        }

        // Danh mục con vẫn dùng ràng buộc duy nhất theo danh mục cha của schema nền.
        DB::statement(<<<'SQL'
            ALTER TABLE danh_muc
                ADD UNIQUE INDEX uq_danh_muc_ten_goc
                ((CASE WHEN ma_danh_muc_cha IS NULL THEN ten_danh_muc END))
            SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE danh_muc DROP INDEX uq_danh_muc_ten_goc');
    }
};
