<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('phien_chat', function (Blueprint $table) {
            // Chỉ lưu chủ đề và con trỏ đến tin của chính phiên, không nhân bản thẻ.
            $table->json('ngu_canh')->nullable();
            $table->unsignedBigInteger('phien_ban_ngu_canh')->default(0);
            $table->dateTime('ngu_canh_het_han')->nullable()->index();
        });

        // Không làm mới bộ lọc cũ bằng thời điểm chạy migration.
        $minutes = max(1, min(1440, (int) config('chat.memory_minutes', 30)));
        DB::table('phien_chat')->whereNotNull('bo_loc')->update([
            'ngu_canh_het_han' => DB::raw("DATE_ADD(ngay_cap_nhat, INTERVAL $minutes MINUTE)"),
            'ngay_cap_nhat' => DB::raw('ngay_cap_nhat'),
        ]);
    }

    public function down(): void
    {
        Schema::table('phien_chat', function (Blueprint $table) {
            $table->dropIndex(['ngu_canh_het_han']);
            $table->dropColumn(['ngu_canh', 'phien_ban_ngu_canh', 'ngu_canh_het_han']);
        });
    }
};
