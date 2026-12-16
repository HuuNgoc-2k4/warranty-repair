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
        // Mỗi lần sửa bảo hành ghi một dòng; ref (T{ticketId}) UNIQUE để Repair gửi lại không đếm hai lần
        Schema::create('warranty_repairs', function (Blueprint $table) {
            $table->id();
            $table->string('serial', 64)->index();
            $table->string('ref', 64)->unique();
            $table->timestamps();
        });
    }

    /**
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('warranty_repairs');
    }
};
