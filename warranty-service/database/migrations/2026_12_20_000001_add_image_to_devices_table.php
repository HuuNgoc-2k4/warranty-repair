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
            // Đường dẫn ảnh trên disk device_images, null thì giao diện dùng biểu tượng mặc định
            $table->string('image')->nullable()->after('repair_count');
        });
    }

    /**
     * @return void
     */
    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn('image');
        });
    }
};
