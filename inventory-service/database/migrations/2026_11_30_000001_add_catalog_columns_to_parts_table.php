<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parts', function (Blueprint $table) {
            $table->string('type')->nullable()->index();
            $table->string('brand')->nullable()->index();
            $table->unsignedInteger('price')->default(0);
            $table->string('image')->nullable();
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->dropIndex(['name']);
            $table->unique('name');
        });
    }

    public function down(): void
    {
        Schema::table('parts', function (Blueprint $table) {
            $table->dropUnique(['name']);
            $table->index('name');
            $table->dropColumn(['type', 'brand', 'price', 'image', 'description', 'is_active']);
        });
    }
};
