<?php

namespace App\Models;

use App\Models\Concerns\HasXId;
use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    use HasXId;

    protected $fillable = ['code', 'name', 'symbol', 'exchange_rate_to_usd', 'is_active'];

    protected $casts = [
        'exchange_rate_to_usd' => 'float',
        'is_active' => 'boolean',
    ];
}
