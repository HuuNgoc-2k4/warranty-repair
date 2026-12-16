<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Part extends Model
{
    protected $fillable = ['name', 'available', 'low_stock_threshold', 'type', 'brand', 'price', 'image', 'description', 'is_active'];

    protected $appends = ['is_low_stock'];

    /**
     * Còn ít hơn hoặc bằng ngưỡng cảnh báo (kể cả hết hàng).
     *
     * @return bool
     */
    public function getIsLowStockAttribute(): bool
    {
        return (int) $this->available <= (int) $this->low_stock_threshold;
    }

    /**
     * @return HasMany
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }
}
