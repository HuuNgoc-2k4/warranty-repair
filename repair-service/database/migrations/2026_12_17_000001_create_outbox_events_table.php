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
        // Hộp thư đi (outbox): sự kiện được ghi cùng giao dịch với thay đổi phiếu, tiến trình relay gửi đi sau
        Schema::create('outbox_events', function (Blueprint $table) {
            $table->id();
            // Khóa idempotent gửi sang bên nhận (notification-service dùng nó để khử trùng)
            $table->string('event_id', 64)->unique();
            $table->string('type', 32);
            $table->json('payload');
            $table->string('status', 16)->index();
            $table->unsignedInteger('attempts')->default(0);
            $table->string('last_error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('outbox_events');
    }
};
