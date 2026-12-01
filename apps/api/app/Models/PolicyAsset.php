<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PolicyAsset extends Model
{
    protected $fillable = ['policy_id', 'asset_name', 'category', 'location', 'declared_value'];

    protected $casts = [
        'declared_value' => 'float',
    ];

    public function policy(): BelongsTo
    {
        return $this->belongsTo(Policy::class);
    }
}
