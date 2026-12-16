<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    protected $fillable = [
        'serial', 'customer', 'phone', 'issue', 'in_warranty', 'status', 'part_id', 'qty',
        'unit_price', 'labor_fee', 'technician_id', 'technician_name',
        'idempotency_key', 'request_hash', 'failure_reason'
    ];

    protected $hidden = ['request_hash'];

    protected $appends = ['total_fee'];

    /**
     * Số tiền khách phải trả: trong bảo hành thì miễn phí, ngoài bảo hành là linh kiện (giá đã chốt lúc giữ) cộng phí công.
     *
     * @return int
     */
    public function getTotalFeeAttribute(): int
    {
        if ($this->in_warranty) {
            return 0;
        }

        return (int) $this->unit_price * (int) $this->qty + (int) $this->labor_fee;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'in_warranty' => 'boolean',
            'part_id' => 'integer',
            'qty' => 'integer',
            'unit_price' => 'integer',
            'labor_fee' => 'integer',
            'technician_id' => 'integer'
        ];
    }

    /**
     * @return HasMany
     */
    public function events(): HasMany
    {
        return $this->hasMany(TicketEvent::class)->orderBy('id');
    }
}
