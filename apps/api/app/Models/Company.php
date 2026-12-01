<?php

namespace App\Models;

use App\Models\Concerns\HasXId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    use HasXId;

    public const TYPE_HOLDING = 'HOLDING';
    public const TYPE_GROUP = 'GROUP';
    public const TYPE_INSURED_PARTY = 'INSUREDPARTY';
    public const TYPE_BROKER = 'BROKER';
    public const TYPE_UNDERWRITER = 'UNDERWRITER';

    protected $fillable = [
        'code',
        'name',
        'type',
        'parent_id',
        'owner_id',
        'industry_id',
        'country_id',
        'contact_name',
        'email',
        'phone',
        'address1',
        'address2',
        'city',
        'post_code',
        'no_of_employees',
        'is_verified',
        'verification_status',
        'status',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'no_of_employees' => 'integer',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function userAccess(): HasMany
    {
        return $this->hasMany(CompanyUserAccess::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_user_access')
            ->withPivot(['id', 'access_role', 'status'])
            ->withTimestamps();
    }

    public function verificationRequests(): HasMany
    {
        return $this->hasMany(CompanyVerificationRequest::class)->latest();
    }

    public function policies(): HasMany
    {
        return $this->hasMany(Policy::class, 'client_id');
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class, 'client_id');
    }
}
