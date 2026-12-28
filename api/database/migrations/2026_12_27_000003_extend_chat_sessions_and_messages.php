<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('phien_chat', function (Blueprint $table) {
            $table->enum('che_do', ['bot', 'cho_admin', 'admin', 'da_dong'])->default('bot');
            $table->foreignId('ma_admin_phu_trach')->nullable()->constrained('nguoi_dung', 'ma_nguoi_dung');
            $table->timestamp('het_han')->nullable();
            $table->json('bo_loc')->nullable();
            $table->unsignedBigInteger('phien_ban_bo_loc')->default(0);
            $table->index(['ma_nguoi_dung', 'ngay_cap_nhat', 'ma_phien_chat'], 'ix_chat_user');
            $table->index(['ma_khach_vang_lai', 'ngay_cap_nhat', 'ma_phien_chat'], 'ix_chat_guest');
        });

        Schema::table('tin_nhan_chat', function (Blueprint $table) {
            // Các tin trước migration chưa có mã yêu cầu.
            $table->uuid('ma_yeu_cau')->nullable();
            $table->foreignId('ma_admin_gui')->nullable()->constrained('nguoi_dung', 'ma_nguoi_dung');
            $table->string('trang_thai', 32)->default('da_luu');
            $table->json('nguon_trich_dan')->nullable();
            $table->unique(['ma_phien_chat', 'ma_yeu_cau', 'nguoi_gui'], 'uq_chat_request_sender');
            $table->index(['ma_phien_chat', 'ma_tin_nhan'], 'ix_chat_history');
        });
    }

    public function down(): void
    {
        // InnoDB có thể bỏ chỉ mục đơn của khóa ngoại khi có ix_chat_user.
        if (! Schema::hasIndex('phien_chat', ['ma_nguoi_dung'])) {
            Schema::table('phien_chat', function (Blueprint $table) {
                $table->index('ma_nguoi_dung', 'fk_phien_chat_1');
            });
        }

        Schema::table('tin_nhan_chat', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ma_admin_gui');
            $table->dropUnique('uq_chat_request_sender');
            $table->dropIndex('ix_chat_history');
            $table->dropColumn(['ma_yeu_cau', 'trang_thai', 'nguon_trich_dan']);
        });

        Schema::table('phien_chat', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ma_admin_phu_trach');
            $table->dropIndex('ix_chat_user');
            $table->dropIndex('ix_chat_guest');
            $table->dropColumn(['che_do', 'het_han', 'bo_loc', 'phien_ban_bo_loc']);
        });
    }
};
