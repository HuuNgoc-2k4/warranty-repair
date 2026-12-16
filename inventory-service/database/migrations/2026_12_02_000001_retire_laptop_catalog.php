<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Retire parts through the same flag as inventory deletion so old tickets keep their IDs.
        DB::table('parts')->where(function ($parts) {
            $parts->where('type', 'LAPTOP')
                ->orWhereIn('kcc_id', [15373, 12166])
                ->orWhereIn('description', [
                    'Tấm nền màn hình laptop', 'Pin Li-ion cho laptop',
                    'Cụm webcam tích hợp laptop', 'RAM laptop DDR4 3200 MHz',
                ]);
            foreach (['laptop', 'notebook', 'macbook', 'SO-DIMM', 'SODIMM', 'máy tính xách tay'] as $term) {
                $parts->orWhere('name', 'like', "%{$term}%");
            }
        })->where('is_active', true)->update(['is_active' => false, 'updated_at' => now()]);
    }
};
