<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            // event_id do Repair sinh (outbox), UNIQUE để nhận lại cùng sự kiện không gửi tin hai lần
            $table->string('event_id', 64)->unique();
            $table->string('type', 32)->index();
            $table->unsignedBigInteger('ticket_id')->index();
            $table->string('to_status', 32);
            $table->string('channel', 16)->index();
            $table->text('message');
            $table->string('status', 16)->index();
            $table->string('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
