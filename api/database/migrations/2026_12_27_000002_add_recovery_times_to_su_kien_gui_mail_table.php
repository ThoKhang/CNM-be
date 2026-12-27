<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('su_kien_gui_mail', function (Blueprint $table): void {
            $table->timestamp('thu_lai_luc')->nullable();
            $table->timestamp('dispatch_lai_sau')->nullable();
            $table->index(['trang_thai', 'lan_gui_cuoi_luc'], 'mail_dang_gui_idx');
            $table->index(['trang_thai', 'thu_lai_luc', 'dispatch_lai_sau'], 'mail_thu_lai_idx');
        });
    }

    public function down(): void
    {
        Schema::table('su_kien_gui_mail', function (Blueprint $table): void {
            $table->dropIndex('mail_dang_gui_idx');
            $table->dropIndex('mail_thu_lai_idx');
            $table->dropColumn(['thu_lai_luc', 'dispatch_lai_sau']);
        });
    }
};
