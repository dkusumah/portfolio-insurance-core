<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Claim;
use App\Models\Company;
use App\Models\CompanyVerificationRequest;
use App\Models\Policy;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class AdminDashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $pendingVerifications = CompanyVerificationRequest::with([
            'company:id,code,name,type,city,country_id',
            'company.country:id,name',
            'requester:id,name,email',
        ])
            ->where('status', 'pending')
            ->latest()
            ->limit(8)
            ->get();

        return $this->success([
            'stats' => [
                'holdings_count' => Company::where('type', Company::TYPE_HOLDING)->count(),
                'groups_count' => Company::where('type', Company::TYPE_GROUP)->count(),
                'insured_parties_count' => Company::where('type', Company::TYPE_INSURED_PARTY)->count(),
                'verified_parties_count' => Company::where('type', Company::TYPE_INSURED_PARTY)->where('is_verified', true)->count(),
                'pending_verifications_count' => CompanyVerificationRequest::where('status', 'pending')->count(),
                'brokers_count' => Company::where('type', Company::TYPE_BROKER)->count(),
                'underwriters_count' => Company::where('type', Company::TYPE_UNDERWRITER)->count(),
                'active_users_count' => User::where('is_active', true)->count(),
                'inactive_users_count' => User::where('is_active', false)->count(),
                'policies_count' => Policy::count(),
                'claims_count' => Claim::count(),
            ],
            'pending_verifications' => $pendingVerifications,
        ]);
    }
}
