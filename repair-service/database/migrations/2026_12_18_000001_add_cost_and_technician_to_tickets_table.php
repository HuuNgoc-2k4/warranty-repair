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
        Schema::table('tickets', function (Blueprint $table) {
            // Giá linh kiện lấy từ Inventory lúc giữ hàng (snapshot): null khi chưa giữ được
            $table->unsignedInteger('unit_price')->nullable()->after('qty');
            $table->unsignedInteger('labor_fee')->default(0)->after('unit_price');
            // technician_id là id người dùng ở gateway (khác schema), không đặt khóa ngoại, tên lưu kèm để hiển thị
            $table->unsignedBigInteger('technician_id')->nullable()->index()->after('labor_fee');
            $table->string('technician_name', 120)->nullable()->after('technician_id');
        });
    }

    /**
     * @return void
     */
    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['technician_id']);
            $table->dropColumn(['unit_price', 'labor_fee', 'technician_id', 'technician_name']);
        });
    }
};
