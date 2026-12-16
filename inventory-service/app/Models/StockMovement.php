<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = ['part_id', 'type', 'quantity', 'balance_after', 'ref', 'actor', 'note'];
}
