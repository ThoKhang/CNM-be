<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tin_nhan_chat', function (Blueprint $table) {
            // Chỉ lưu chế độ, phiên bản lọc, thời điểm và các ID biến thể theo thứ tự.
            $table->json('thong_tin_tu_van')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tin_nhan_chat', function (Blueprint $table) {
            $table->dropColumn('thong_tin_tu_van');
        });
    }
};
