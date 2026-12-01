<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PolicyInsurer extends Model
{
    protected $fillable = ['policy_id', 'underwriter_id', 'role', 'share_percentage', 'reference_no'];

    protected $casts = [
        'share_percentage' => 'float',
    ];

    public function policy(): BelongsTo
    {
        return $this->belongsTo(Policy::class);
    }

    public function underwriter(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'underwriter_id');
    }
}
