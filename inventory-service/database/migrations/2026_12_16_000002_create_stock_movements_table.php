<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sổ cái xuất nhập kho: chỉ thêm dòng, không sửa hay xóa
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('part_id')->index();
            $table->string('type', 32)->index();
            $table->unsignedInteger('quantity');
            // Số tồn ngay sau lần biến động này
            $table->integer('balance_after');
            // ref của lượt giữ (T{ticketId}) nếu biến động đến từ phiếu
            $table->string('ref', 64)->nullable()->index();
            // Người thao tác (X-User từ gateway), null khi hệ thống tự ghi
            $table->string('actor', 120)->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
