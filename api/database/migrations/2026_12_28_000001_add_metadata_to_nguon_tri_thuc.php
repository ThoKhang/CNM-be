<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Giữ nguyên lịch sử. rag:index chỉ nâng cấp bản nháp cũ sau khi đối chiếu nội dung.
        Schema::table('nguon_tri_thuc', function (Blueprint $table) {
            $table->json('metadata')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('nguon_tri_thuc', function (Blueprint $table) {
            $table->dropColumn('metadata');
        });
    }
};
