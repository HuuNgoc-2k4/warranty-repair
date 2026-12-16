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
            // Số lần sửa miễn phí tối đa của từng thiết bị, thiết bị cũ lấy mặc định 3
            $table->unsignedSmallInteger('max_free_repairs')->default(3)->after('repair_count');
        });
    }

    /**
     * @return void
     */
    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn('max_free_repairs');
        });
    }
};
