<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = ['event_id', 'type', 'ticket_id', 'to_status', 'channel', 'message', 'status', 'error', 'sent_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ticket_id' => 'integer',
            'sent_at' => 'datetime'
        ];
    }
}
