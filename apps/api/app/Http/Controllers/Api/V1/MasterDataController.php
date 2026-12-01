<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CauseOfLoss;
use App\Models\Company;
use App\Models\Country;
use App\Models\Currency;
use App\Models\Industry;
use App\Models\RiskGroup;
use App\Models\RiskType;
use Illuminate\Http\JsonResponse;

class MasterDataController extends Controller
{
    public function bootstrap(): JsonResponse
    {
        return $this->success([
            'currencies' => Currency::where('is_active', true)->orderBy('code')->get(),
            'countries' => Country::orderBy('name')->get(),
            'industries' => Industry::orderBy('name')->get(),
            'risk_groups' => RiskGroup::where('is_active', true)->orderBy('name')->get(),
            'risk_types' => RiskType::where('is_active', true)->with('riskGroup:id,name,code')->orderBy('name')->get(),
            'causes_of_loss' => CauseOfLoss::where('is_active', true)->orderBy('name')->get(),
            'brokers' => Company::where('type', Company::TYPE_BROKER)->where('status', 'active')->orderBy('name')->get(['id', 'code', 'name']),
            'underwriters' => Company::where('type', Company::TYPE_UNDERWRITER)->where('status', 'active')->orderBy('name')->get(['id', 'code', 'name']),
            'insured_parties' => Company::where('type', Company::TYPE_INSURED_PARTY)->where('status', 'active')->orderBy('name')->get(['id', 'code', 'name', 'is_verified', 'verification_status']),
            'holdings' => Company::where('type', Company::TYPE_HOLDING)->orderBy('name')->get(['id', 'code', 'name']),
            'groups' => Company::where('type', Company::TYPE_GROUP)->orderBy('name')->get(['id', 'code', 'name', 'parent_id']),
        ]);
    }
}
