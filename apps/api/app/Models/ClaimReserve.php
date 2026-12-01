<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClaimReserve extends Model
{
    protected $fillable = ['claim_id', 'entry_type', 'reserve_delta', 'paid_amount', 'notes', 'recorded_by'];

    protected $casts = [
        'reserve_delta' => 'float',
        'paid_amount' => 'float',
    ];

    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
