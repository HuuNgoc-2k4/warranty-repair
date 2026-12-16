<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    protected $fillable = ['serial', 'model', 'purchase_date', 'warranty_months', 'repair_count', 'max_free_repairs', 'image', 'is_active'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'warranty_months' => 'integer',
            'repair_count' => 'integer',
            'max_free_repairs' => 'integer',
            'is_active' => 'boolean'
        ];
    }
}
