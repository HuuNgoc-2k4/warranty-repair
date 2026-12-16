<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            // Giá linh kiện chốt lúc giữ: đổi giá sau đó không làm lệch phiếu đã có
            $table->unsignedInteger('unit_price')->default(0)->after('qty');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn('unit_price');
        });
    }
};
