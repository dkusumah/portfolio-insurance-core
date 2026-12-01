<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Claim;
use App\Models\Company;
use App\Models\Policy;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function summary(): JsonResponse
    {
        $today = Carbon::today();
        $inSixtyDays = Carbon::today()->addDays(60);

        $activePolicies = Policy::with(['currency', 'riskGroup'])
            ->where('status', 'active')
            ->get();

        $totalPremiumUsd = $activePolicies->sum(function (Policy $policy): float {
            $rate = $policy->currency?->exchange_rate_to_usd ?: 1.0;
            return $policy->gross_premium * $rate;
        });

        $totalVarUsd = $activePolicies->sum(function (Policy $policy): float {
            $rate = $policy->currency?->exchange_rate_to_usd ?: 1.0;
            return $policy->sum_insured * $rate;
        });

        $dueForRenewal = Policy::with(['client:id,name', 'currency:id,code,symbol', 'riskType:id,name'])
            ->where('status', 'active')
            ->whereBetween('period_to', [$today, $inSixtyDays])
            ->orderBy('period_to')
            ->limit(6)
            ->get();

        $openClaimsQuery = Claim::with('currency')
            ->whereIn('status', ['notification', 'open', 'under_review']);

        $openClaims = $openClaimsQuery->get();
        $openClaimExposureUsd = $openClaims->sum(function (Claim $claim): float {
            $rate = $claim->currency?->exchange_rate_to_usd ?: 1.0;
            return $claim->claim_amount * $rate;
        });

        $recentClaims = Claim::with(['policy:id,policy_no', 'client:id,name', 'causeOfLoss:id,name', 'currency:id,code,symbol'])
            ->latest()
            ->limit(6)
            ->get();

        $riskBreakdown = Policy::query()
            ->join('risk_groups', 'policies.risk_group_id', '=', 'risk_groups.id')
            ->selectRaw('risk_groups.name as name, COUNT(policies.id) as policy_count, COALESCE(SUM(policies.gross_premium), 0) as total_premium')
            ->where('policies.status', 'active')
            ->groupBy('risk_groups.name')
            ->orderByDesc('policy_count')
            ->get();

        return $this->success([
            'kpis' => [
                'insured_parties_count' => Company::where('type', Company::TYPE_INSURED_PARTY)->count(),
                'verified_parties_count' => Company::where('type', Company::TYPE_INSURED_PARTY)->where('is_verified', true)->count(),
                'active_policies_count' => $activePolicies->count(),
                'due_for_renewal_count' => $dueForRenewal->count(),
                'total_premium_usd' => round($totalPremiumUsd, 2),
                'total_var_usd' => round($totalVarUsd, 2),
                'open_claims_count' => $openClaims->count(),
                'open_claim_exposure_usd' => round($openClaimExposureUsd, 2),
            ],
            'due_for_renewal' => $dueForRenewal,
            'recent_claims' => $recentClaims,
            'risk_breakdown' => $riskBreakdown,
        ]);
    }
}
