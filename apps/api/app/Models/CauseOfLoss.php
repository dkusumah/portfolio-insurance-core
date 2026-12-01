<?php

namespace App\Models;

use App\Models\Concerns\HasXId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CauseOfLoss extends Model
{
    use HasXId;

    protected $table = 'causes_of_loss';

    protected $fillable = ['risk_group_id', 'code', 'name', 'description', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function riskGroup(): BelongsTo
    {
        return $this->belongsTo(RiskGroup::class);
    }
}
