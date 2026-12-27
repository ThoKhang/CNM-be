<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Một sự kiện có nhiều lượt gửi. Giữ nguyên các CHECK kết quả của lịch sử từng lượt.
        Schema::create('su_kien_gui_mail', function (Blueprint $table): void {
            $table->string('ma_su_kien', 191)->collation('utf8mb4_0900_bin')->primary();
            $table->string('loai_su_kien', 50);
            $table->foreignId('ma_nguoi_nhan')->nullable()->constrained('nguoi_dung', 'ma_nguoi_dung')->nullOnDelete();
            $table->json('du_lieu_an_toan');
            $table->unsignedTinyInteger('so_lan_thu')->default(0);
            $table->enum('trang_thai', [
                'cho_xu_ly', 'dang_gui', 'thanh_cong', 'cho_thu_lai', 'can_kiem_tra', 'that_bai_vinh_vien',
            ])->collation('utf8mb4_0900_as_cs')->default('cho_xu_ly');
            $table->string('loi_cuoi')->nullable();
            $table->timestamp('lan_gui_cuoi_luc')->nullable();
            $table->timestamp('ngay_tao')->useCurrent();
            $table->index(['trang_thai', 'ngay_tao']);
        });

        Schema::table('lich_su_gui_mail', function (Blueprint $table): void {
            $table->string('ma_su_kien', 191)->collation('utf8mb4_0900_bin')->nullable();
            $table->unsignedTinyInteger('lan_thu')->nullable();
            $table->unique(['ma_su_kien', 'lan_thu']);
            $table->foreign('ma_su_kien')->references('ma_su_kien')->on('su_kien_gui_mail');
        });
    }

    public function down(): void
    {
        Schema::table('lich_su_gui_mail', function (Blueprint $table): void {
            $table->dropForeign(['ma_su_kien']);
            $table->dropUnique(['ma_su_kien', 'lan_thu']);
            $table->dropColumn(['ma_su_kien', 'lan_thu']);
        });
        Schema::dropIfExists('su_kien_gui_mail');
    }
};
