<?php

namespace App\Models;

use App\Models\Concerns\HasXId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyVerificationRequest extends Model
{
    use HasXId;

    protected $fillable = [
        'company_id',
        'requested_by',
        'reviewed_by',
        'document_type',
        'document_number',
        'document_file_name',
        'notes',
        'status',
        'rejection_reason',
        'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
