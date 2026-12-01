<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\CauseOfLoss;
use App\Models\Currency;
use App\Models\RiskGroup;
use App\Models\RiskType;
use App\Support\HashId;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReferenceManagementController extends Controller
{
    public function index(string $resource): JsonResponse
    {
        return match ($resource) {
            'risk-groups' => $this->success(RiskGroup::withCount('riskTypes')->orderBy('name')->get()),
            'risk-types' => $this->success(RiskType::with('riskGroup:id,code,name')->orderBy('name')->get()),
            'causes-of-loss' => $this->success(CauseOfLoss::with('riskGroup:id,code,name')->orderBy('name')->get()),
            'currencies' => $this->success(Currency::orderBy('code')->get()),
            default => $this->error('Unknown reference resource.', 404),
        };
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        return match ($resource) {
            'risk-groups' => $this->created(RiskGroup::create($this->validateRiskGroup($request)), 'Risk group created.'),
            'risk-types' => $this->created(RiskType::create($this->validateRiskType($request))->load('riskGroup:id,code,name'), 'Risk type created.'),
            'causes-of-loss' => $this->created(CauseOfLoss::create($this->validateCauseOfLoss($request))->load('riskGroup:id,code,name'), 'Cause of loss created.'),
            'currencies' => $this->created(Currency::create($this->validateCurrency($request)), 'Currency created.'),
            default => $this->error('Unknown reference resource.', 404),
        };
    }

    public function update(Request $request, string $resource, string $id): JsonResponse
    {
        $numericId = HashId::decode($id);

        if ($resource === 'risk-groups') {
            $item = RiskGroup::findOrFail($numericId);
            $item->update($this->validateRiskGroup($request, $numericId));

            return $this->success($item->fresh(), 'Risk group updated.');
        }

        if ($resource === 'risk-types') {
            $item = RiskType::findOrFail($numericId);
            $item->update($this->validateRiskType($request, $numericId));

            return $this->success($item->fresh()->load('riskGroup:id,code,name'), 'Risk type updated.');
        }

        if ($resource === 'causes-of-loss') {
            $item = CauseOfLoss::findOrFail($numericId);
            $item->update($this->validateCauseOfLoss($request, $numericId));

            return $this->success($item->fresh()->load('riskGroup:id,code,name'), 'Cause of loss updated.');
        }

        if ($resource === 'currencies') {
            $item = Currency::findOrFail($numericId);
            $item->update($this->validateCurrency($request, $numericId));

            return $this->success($item->fresh(), 'Currency updated.');
        }

        return $this->error('Unknown reference resource.', 404);
    }

    public function destroy(string $resource, string $id): JsonResponse
    {
        $numericId = HashId::decode($id);

        $model = match ($resource) {
            'risk-groups' => RiskGroup::findOrFail($numericId),
            'risk-types' => RiskType::findOrFail($numericId),
            'causes-of-loss' => CauseOfLoss::findOrFail($numericId),
            'currencies' => Currency::findOrFail($numericId),
            default => null,
        };

        if (! $model) {
            return $this->error('Unknown reference resource.', 404);
        }

        $model->delete();

        return $this->success(null, 'Reference item deleted.');
    }

    private function validateRiskGroup(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('risk_groups', 'code')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ]);
    }

    private function validateRiskType(Request $request, ?int $ignoreId = null): array
    {
        if ($request->filled('risk_group_id')) {
            $request->merge(['risk_group_id' => HashId::decode($request->input('risk_group_id'))]);
        }

        return $request->validate([
            'risk_group_id' => ['required', 'integer', 'exists:risk_groups,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('risk_types', 'code')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ]);
    }

    private function validateCauseOfLoss(Request $request, ?int $ignoreId = null): array
    {
        if ($request->filled('risk_group_id')) {
            $request->merge(['risk_group_id' => HashId::decode($request->input('risk_group_id'))]);
        }

        return $request->validate([
            'risk_group_id' => ['nullable', 'integer', 'exists:risk_groups,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('causes_of_loss', 'code')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ]);
    }

    private function validateCurrency(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:10', Rule::unique('currencies', 'code')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:80'],
            'symbol' => ['required', 'string', 'max:12'],
            'exchange_rate_to_usd' => ['required', 'numeric', 'min:0.000001'],
            'is_active' => ['boolean'],
        ]);
    }
}
