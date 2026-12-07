<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('devices')->where(function ($devices) {
            foreach (['laptop', 'notebook', 'macbook', 'máy tính xách tay'] as $term) {
                $devices->orWhere('model', 'like', "%{$term}%");
            }
        })->delete();
    }
};
