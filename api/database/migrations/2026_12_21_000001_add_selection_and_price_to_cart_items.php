<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chi_tiet_gio_hang', function (Blueprint $table) {
            $table->boolean('da_chon')->default(false);
            $table->decimal('gia_luc_xac_nhan', 14, 0)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('chi_tiet_gio_hang', function (Blueprint $table) {
            $table->dropColumn(['da_chon', 'gia_luc_xac_nhan']);
        });
    }
};
