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
            // Số lần đã sửa miễn phí trong bảo hành; đủ giới hạn thì hết quyền bảo hành dù còn hạn
            $table->unsignedSmallInteger('repair_count')->default(0)->after('warranty_months');
        });
    }

    /**
     * @return void
     */
    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn('repair_count');
        });
    }
};
