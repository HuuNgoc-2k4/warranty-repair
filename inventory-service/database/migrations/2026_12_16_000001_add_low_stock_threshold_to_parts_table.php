<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parts', function (Blueprint $table) {
            // Còn ít hơn hoặc bằng ngưỡng này thì coi là sắp hết hàng
            $table->unsignedInteger('low_stock_threshold')->default(5)->after('available');
        });
    }

    public function down(): void
    {
        Schema::table('parts', function (Blueprint $table) {
            $table->dropColumn('low_stock_threshold');
        });
    }
};
