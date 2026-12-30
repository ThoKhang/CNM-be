<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Một dòng dùng chung giữa API, Artisan và scheduler. Không lưu khóa, nội dung hoặc vector.
        Schema::create('han_muc_embedding', function (Blueprint $table) {
            $table->string('nha_cung_cap', 32)->primary();
            $table->json('luot_goi');
            $table->unsignedBigInteger('tam_dung_den')->default(0);
            $table->unsignedSmallInteger('loi_lien_tiep')->default(0);
            $table->string('ma_loi', 32)->nullable();
            $table->boolean('can_kiem_tra')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('han_muc_embedding');
    }
};
