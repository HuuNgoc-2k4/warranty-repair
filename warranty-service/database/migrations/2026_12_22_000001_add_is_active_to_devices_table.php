<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @return void
     */
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            // Xoá thiết bị chỉ đặt false (không xoá dòng) để phiếu và lượt sửa cũ vẫn tra được theo serial
            $table->boolean('is_active')->default(true)->index()->after('image');
        });
    }

    /**
     * @return void
     */
    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
