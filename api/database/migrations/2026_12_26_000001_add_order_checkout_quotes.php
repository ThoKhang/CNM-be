<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('don_hang', function (Blueprint $table) {
            $table->char('dau_noi_dung_dat_hang', 64)->nullable();
        });

        Schema::create('bao_gia_dat_hang', function (Blueprint $table) {
            $table->uuid('ma_bao_gia')->primary();
            $table->unsignedBigInteger('ma_nguoi_dung');
            $table->mediumText('du_lieu');
            $table->timestamp('het_han')->index();
            $table->timestamp('da_su_dung')->nullable();
            $table->foreign('ma_nguoi_dung')->references('ma_nguoi_dung')->on('nguoi_dung')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bao_gia_dat_hang');
        Schema::table('don_hang', function (Blueprint $table) {
            $table->dropColumn('dau_noi_dung_dat_hang');
        });
    }
};
