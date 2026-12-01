<?php

namespace App\Models;

use App\Models\Concerns\HasXId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Claim extends Model
{
    use HasXId;

    protected $fillable = [
        'claim_no',
        'insurer_claim_no',
        'loss_adj_claim_no',
        'policy_id',
        'client_id',
        'cause_of_loss_id',
        'currency_id',
        'date_of_loss',
        'date_advised',
        'location',
        'insured_pic',
        'loss_adjuster_name',
        'status',
        'claim_amount',
        'reserve_amount',
        'deductible_amount',
        'paid_amount',
        'loss_description',
        'claim_detail',
        'created_by',
    ];

    protected $casts = [
        'date_of_loss' => 'date:Y-m-d',
        'date_advised' => 'date:Y-m-d',
        'claim_amount' => 'float',
        'reserve_amount' => 'float',
        'deductible_amount' => 'float',
        'paid_amount' => 'float',
    ];

    public function policy(): BelongsTo
    {
        return $this->belongsTo(Policy::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'client_id');
    }

    public function causeOfLoss(): BelongsTo
    {
        return $this->belongsTo(CauseOfLoss::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reserves(): HasMany
    {
        return $this->hasMany(ClaimReserve::class)->latest();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ModuleComment::class, 'commentable_id')
            ->where('commentable_type', 'claim')
            ->latest();
    }
}
