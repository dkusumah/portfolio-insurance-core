<?php

namespace App\Models;

use App\Models\Concerns\HasXId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Policy extends Model
{
    use HasXId;

    protected $fillable = [
        'policy_no',
        'cover_note_no',
        'policy_type',
        'client_id',
        'broker_id',
        'risk_group_id',
        'risk_type_id',
        'currency_id',
        'exchange_rate',
        'period_from',
        'period_to',
        'sum_insured',
        'total_limit',
        'gross_premium',
        'net_premium',
        'deductible_summary',
        'account_executive',
        'location',
        'remarks',
        'status',
        'parent_policy_id',
        'created_by',
    ];

    protected $casts = [
        'period_from' => 'date:Y-m-d',
        'period_to' => 'date:Y-m-d',
        'exchange_rate' => 'float',
        'sum_insured' => 'float',
        'total_limit' => 'float',
        'gross_premium' => 'float',
        'net_premium' => 'float',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'client_id');
    }

    public function broker(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'broker_id');
    }

    public function riskGroup(): BelongsTo
    {
        return $this->belongsTo(RiskGroup::class);
    }

    public function riskType(): BelongsTo
    {
        return $this->belongsTo(RiskType::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function parentPolicy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_policy_id');
    }

    public function insurers(): HasMany
    {
        return $this->hasMany(PolicyInsurer::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(PolicyInstallment::class)->orderBy('installment_no');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(PolicyAsset::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class)->latest();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ModuleComment::class, 'commentable_id')
            ->where('commentable_type', 'policy')
            ->latest();
    }
}
