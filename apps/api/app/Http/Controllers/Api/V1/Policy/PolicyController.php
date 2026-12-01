<?php

namespace App\Http\Controllers\Api\V1\Policy;

use App\Http\Controllers\Controller;
use App\Models\ModuleComment;
use App\Models\Policy;
use App\Models\PolicyAsset;
use App\Models\PolicyInstallment;
use App\Models\PolicyInsurer;
use App\Support\HashId;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PolicyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Policy::query()->with([
            'client:id,code,name,is_verified',
            'broker:id,code,name',
            'riskGroup:id,code,name',
            'riskType:id,code,name',
            'currency:id,code,symbol,exchange_rate_to_usd',
            'insurers' => fn ($q) => $q->with('underwriter:id,name')->where('role', 'Lead'),
        ]);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->whereRaw('LOWER(policy_no) LIKE ?', ['%' . strtolower($search) . '%'])
                    ->orWhereRaw('LOWER(cover_note_no) LIKE ?', ['%' . strtolower($search) . '%'])
                    ->orWhereHas('client', fn ($c) => $c->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($search) . '%']));
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($riskGroupId = $request->query('risk_group_id')) {
            $query->where('risk_group_id', HashId::decode($riskGroupId));
        }

        if ($clientId = $request->query('client_id')) {
            $query->where('client_id', HashId::decode($clientId));
        }

        if ($request->boolean('due_renewal')) {
            $query->where('status', 'active')
                ->whereBetween('period_to', [Carbon::today(), Carbon::today()->addDays(60)]);
        }

        $perPage = min(max((int) $request->query('per_page', 12), 1), 100);
        $policies = $query->orderByDesc('period_from')->paginate($perPage);

        return $this->success([
            'tiles' => $this->computeTiles(),
            'policies' => $policies,
        ]);
    }

    public function forClaim(): JsonResponse
    {
        $policies = Policy::with(['client:id,code,name', 'currency:id,code,symbol', 'riskType:id,name'])
            ->whereIn('status', ['active', 'expired'])
            ->orderBy('policy_no')
            ->get(['id', 'policy_no', 'client_id', 'currency_id', 'risk_type_id', 'period_from', 'period_to', 'status']);

        return $this->success($policies);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatePolicy($request);

        $policy = DB::transaction(function () use ($validated, $request): Policy {
            $policy = Policy::create([
                ...$validated,
                'created_by' => $request->user()->id,
            ]);

            if (! empty($validated['lead_underwriter_id'])) {
                PolicyInsurer::create([
                    'policy_id' => $policy->id,
                    'underwriter_id' => $validated['lead_underwriter_id'],
                    'role' => 'Lead',
                    'share_percentage' => $validated['lead_share_percentage'] ?? 100,
                ]);
            }

            return $policy;
        });

        return $this->created(
            $policy->load(['client:id,name', 'broker:id,name', 'riskGroup:id,name', 'riskType:id,name', 'currency:id,code,symbol']),
            'Policy created successfully.'
        );
    }

    public function show(string $id): JsonResponse
    {
        $policy = Policy::resolveIdOrFail($id);
        $policy->load([
            'client:id,code,name,city,is_verified,verification_status',
            'broker:id,code,name',
            'riskGroup:id,code,name',
            'riskType:id,code,name',
            'currency:id,code,symbol,exchange_rate_to_usd',
            'parentPolicy:id,policy_no',
            'insurers.underwriter:id,code,name',
            'installments',
            'assets',
            'claims' => fn ($q) => $q->with(['causeOfLoss:id,name', 'currency:id,code,symbol'])->latest(),
            'comments.user:id,name,email,role',
        ]);

        return $this->success($policy);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $policy = Policy::resolveIdOrFail($id);
        $validated = $this->validatePolicy($request, $policy->id);

        $policy->update($validated);

        return $this->success(
            $policy->fresh()->load(['client:id,name', 'broker:id,name', 'riskGroup:id,name', 'riskType:id,name', 'currency:id,code,symbol']),
            'Policy updated successfully.'
        );
    }

    public function destroy(string $id): JsonResponse
    {
        $policy = Policy::resolveIdOrFail($id);
        $policy->delete();

        return $this->success(null, 'Policy deleted successfully.');
    }

    public function renew(Request $request, string $id): JsonResponse
    {
        $original = Policy::with(['insurers', 'assets'])->resolveIdOrFail($id);

        $renewed = DB::transaction(function () use ($original, $request): Policy {
            $newPeriodFrom = Carbon::parse($original->period_to)->addDay();
            $newPeriodTo = Carbon::parse($newPeriodFrom)->addYear()->subDay();

            $renewed = Policy::create([
                'policy_no' => $original->policy_no . '-R' . now()->format('y'),
                'cover_note_no' => $original->cover_note_no ? $original->cover_note_no . '-REN' : null,
                'policy_type' => $original->policy_type,
                'client_id' => $original->client_id,
                'broker_id' => $original->broker_id,
                'risk_group_id' => $original->risk_group_id,
                'risk_type_id' => $original->risk_type_id,
                'currency_id' => $original->currency_id,
                'exchange_rate' => $original->exchange_rate,
                'period_from' => $newPeriodFrom->toDateString(),
                'period_to' => $newPeriodTo->toDateString(),
                'sum_insured' => $original->sum_insured,
                'total_limit' => $original->total_limit,
                'gross_premium' => $original->gross_premium,
                'net_premium' => $original->net_premium,
                'deductible_summary' => $original->deductible_summary,
                'account_executive' => $original->account_executive,
                'location' => $original->location,
                'remarks' => 'Renewed from ' . $original->policy_no,
                'status' => 'active',
                'parent_policy_id' => $original->id,
                'created_by' => $request->user()->id,
            ]);

            foreach ($original->insurers as $insurer) {
                $renewed->insurers()->create([
                    'underwriter_id' => $insurer->underwriter_id,
                    'role' => $insurer->role,
                    'share_percentage' => $insurer->share_percentage,
                    'reference_no' => $insurer->reference_no,
                ]);
            }

            foreach ($original->assets as $asset) {
                $renewed->assets()->create([
                    'asset_name' => $asset->asset_name,
                    'category' => $asset->category,
                    'location' => $asset->location,
                    'declared_value' => $asset->declared_value,
                ]);
            }

            $original->update(['status' => 'renewed']);

            return $renewed;
        });

        return $this->created($renewed, 'Policy renewed successfully.');
    }

    public function storeInsurer(Request $request, string $id): JsonResponse
    {
        $policy = Policy::resolveIdOrFail($id);
        $rawUnderwriter = $request->input('underwriter_id');
        if ($rawUnderwriter !== null) {
            $request->merge(['underwriter_id' => HashId::decode($rawUnderwriter)]);
        }

        $validated = $request->validate([
            'underwriter_id' => ['required', 'integer', 'exists:companies,id'],
            'role' => ['required', Rule::in(['Lead', 'Co-Insurer'])],
            'share_percentage' => ['required', 'numeric', 'min:0.01', 'max:100'],
            'reference_no' => ['nullable', 'string', 'max:80'],
        ]);

        $insurer = $policy->insurers()->create($validated);

        return $this->created($insurer->load('underwriter:id,code,name'), 'Insurer allocation added.');
    }

    public function destroyInsurer(string $id, int $insurerId): JsonResponse
    {
        $policy = Policy::resolveIdOrFail($id);
        PolicyInsurer::where('policy_id', $policy->id)->where('id', $insurerId)->firstOrFail()->delete();

        return $this->success(null, 'Insurer allocation removed.');
    }

    public function storeInstallment(Request $request, string $id): JsonResponse
    {
        $policy = Policy::resolveIdOrFail($id);

        $validated = $request->validate([
            'installment_no' => ['required', 'integer', 'min:1'],
            'due_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'payment_status' => ['required', Rule::in(['pending', 'paid', 'overdue'])],
            'paid_at' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $installment = $policy->installments()->create($validated);

        return $this->created($installment, 'Installment scheduled.');
    }

    public function updateInstallment(Request $request, string $id, int $installmentId): JsonResponse
    {
        $policy = Policy::resolveIdOrFail($id);
        $installment = PolicyInstallment::where('policy_id', $policy->id)->where('id', $installmentId)->firstOrFail();

        $validated = $request->validate([
            'payment_status' => ['required', Rule::in(['pending', 'paid', 'overdue'])],
            'paid_at' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validated['payment_status'] === 'paid' && empty($validated['paid_at'])) {
            $validated['paid_at'] = now()->toDateString();
        }

        $installment->update($validated);

        return $this->success($installment->fresh(), 'Installment updated.');
    }

    public function destroyInstallment(string $id, int $installmentId): JsonResponse
    {
        $policy = Policy::resolveIdOrFail($id);
        PolicyInstallment::where('policy_id', $policy->id)->where('id', $installmentId)->firstOrFail()->delete();

        return $this->success(null, 'Installment removed.');
    }

    public function storeAsset(Request $request, string $id): JsonResponse
    {
        $policy = Policy::resolveIdOrFail($id);

        $validated = $request->validate([
            'asset_name' => ['required', 'string', 'max:160'],
            'category' => ['nullable', 'string', 'max:80'],
            'location' => ['nullable', 'string', 'max:180'],
            'declared_value' => ['required', 'numeric', 'min:0'],
        ]);

        $asset = $policy->assets()->create($validated);

        return $this->created($asset, 'Insured asset added.');
    }

    public function destroyAsset(string $id, int $assetId): JsonResponse
    {
        $policy = Policy::resolveIdOrFail($id);
        PolicyAsset::where('policy_id', $policy->id)->where('id', $assetId)->firstOrFail()->delete();

        return $this->success(null, 'Insured asset removed.');
    }

    public function storeComment(Request $request, string $id): JsonResponse
    {
        $policy = Policy::resolveIdOrFail($id);
        $validated = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $comment = ModuleComment::create([
            'commentable_type' => 'policy',
            'commentable_id' => $policy->id,
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
        ]);

        return $this->created($comment->load('user:id,name,email,role'), 'Comment posted.');
    }

    public function destroyComment(string $id, int $commentId): JsonResponse
    {
        $policy = Policy::resolveIdOrFail($id);
        ModuleComment::where('commentable_type', 'policy')
            ->where('commentable_id', $policy->id)
            ->where('id', $commentId)
            ->firstOrFail()
            ->delete();

        return $this->success(null, 'Comment deleted.');
    }

    private function computeTiles(): array
    {
        $today = Carbon::today();
        $inSixtyDays = Carbon::today()->addDays(60);

        $activePolicies = Policy::with(['currency:id,exchange_rate_to_usd', 'riskGroup:id,code'])
            ->where('status', 'active')
            ->get();

        $totalPremiums = $activePolicies->sum(fn (Policy $p): float => $p->gross_premium * ($p->currency?->exchange_rate_to_usd ?: 1.0));
        $totalVar = $activePolicies->sum(fn (Policy $p): float => $p->sum_insured * ($p->currency?->exchange_rate_to_usd ?: 1.0));
        $dueRenewal = $activePolicies->filter(fn (Policy $p): bool => $p->period_to && $p->period_to->between($today, $inSixtyDays))->count();

        return [
            'active_policies' => $activePolicies->count(),
            'total_premiums' => round($totalPremiums, 2),
            'due_for_renewal' => $dueRenewal,
            'total_var' => round($totalVar, 2),
        ];
    }

    private function validatePolicy(Request $request, ?int $ignoreId = null): array
    {
        foreach (['client_id', 'broker_id', 'risk_group_id', 'risk_type_id', 'currency_id', 'lead_underwriter_id'] as $fk) {
            if ($request->filled($fk)) {
                $request->merge([$fk => HashId::decode($request->input($fk))]);
            }
        }

        return $request->validate([
            'policy_no' => ['required', 'string', 'max:80', Rule::unique('policies', 'policy_no')->ignore($ignoreId)],
            'cover_note_no' => ['nullable', 'string', 'max:80'],
            'policy_type' => ['required', Rule::in(['Direct', 'Brokered', 'Master'])],
            'client_id' => ['required', 'integer', 'exists:companies,id'],
            'broker_id' => ['nullable', 'integer', 'exists:companies,id'],
            'risk_group_id' => ['required', 'integer', 'exists:risk_groups,id'],
            'risk_type_id' => ['required', 'integer', 'exists:risk_types,id'],
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'exchange_rate' => ['nullable', 'numeric', 'min:0.000001'],
            'period_from' => ['required', 'date'],
            'period_to' => ['required', 'date', 'after_or_equal:period_from'],
            'sum_insured' => ['required', 'numeric', 'min:0'],
            'total_limit' => ['nullable', 'numeric', 'min:0'],
            'gross_premium' => ['required', 'numeric', 'min:0'],
            'net_premium' => ['nullable', 'numeric', 'min:0'],
            'deductible_summary' => ['nullable', 'string', 'max:2000'],
            'account_executive' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:3000'],
            'status' => ['required', Rule::in(['active', 'draft', 'expired', 'cancelled', 'renewed'])],
            'lead_underwriter_id' => ['nullable', 'integer', 'exists:companies,id'],
            'lead_share_percentage' => ['nullable', 'numeric', 'min:1', 'max:100'],
        ]);
    }
}
