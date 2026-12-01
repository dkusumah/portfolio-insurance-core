<?php

namespace App\Http\Controllers\Api\V1\Claim;

use App\Http\Controllers\Controller;
use App\Models\Claim;
use App\Models\ModuleComment;
use App\Models\Policy;
use App\Support\HashId;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ClaimController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Claim::query()->with([
            'policy:id,policy_no,risk_type_id',
            'policy.riskType:id,name',
            'client:id,code,name',
            'causeOfLoss:id,code,name',
            'currency:id,code,symbol,exchange_rate_to_usd',
        ]);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->whereRaw('LOWER(claim_no) LIKE ?', ['%' . strtolower($search) . '%'])
                    ->orWhereRaw('LOWER(insurer_claim_no) LIKE ?', ['%' . strtolower($search) . '%'])
                    ->orWhereHas('policy', fn ($p) => $p->whereRaw('LOWER(policy_no) LIKE ?', ['%' . strtolower($search) . '%']))
                    ->orWhereHas('client', fn ($c) => $c->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($search) . '%']));
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($causeId = $request->query('cause_of_loss_id')) {
            $query->where('cause_of_loss_id', HashId::decode($causeId));
        }

        if ($clientId = $request->query('client_id')) {
            $query->where('client_id', HashId::decode($clientId));
        }

        $perPage = min(max((int) $request->query('per_page', 12), 1), 100);
        $claims = $query->orderByDesc('date_of_loss')->paginate($perPage);

        return $this->success([
            'tiles' => $this->computeTiles(),
            'claims' => $claims,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateClaim($request);
        $policy = Policy::findOrFail($validated['policy_id']);

        $claim = DB::transaction(function () use ($validated, $policy, $request): Claim {
            $claim = Claim::create([
                ...$validated,
                'reserve_amount' => $validated['reserve_amount'] ?? 0,
                'deductible_amount' => $validated['deductible_amount'] ?? 0,
                'paid_amount' => $validated['paid_amount'] ?? 0,
                'client_id' => $policy->client_id,
                'currency_id' => $validated['currency_id'] ?? $policy->currency_id,
                'created_by' => $request->user()->id,
            ]);

            if (($claim->reserve_amount ?? 0) > 0 || ($claim->paid_amount ?? 0) > 0) {
                $claim->reserves()->create([
                    'entry_type' => 'Initial Reserve',
                    'reserve_delta' => $claim->reserve_amount ?? 0,
                    'paid_amount' => $claim->paid_amount ?? 0,
                    'notes' => 'Initial claim reserve recorded upon registration.',
                    'recorded_by' => $request->user()->id,
                ]);
            }

            return $claim;
        });

        return $this->created(
            $claim->load(['policy:id,policy_no', 'client:id,name', 'causeOfLoss:id,name', 'currency:id,code,symbol']),
            'Claim registered successfully.'
        );
    }

    public function show(string $id): JsonResponse
    {
        $claim = Claim::resolveIdOrFail($id);
        $claim->load([
            'policy:id,policy_no,cover_note_no,period_from,period_to,sum_insured,risk_type_id',
            'policy.riskType:id,name',
            'client:id,code,name,city,is_verified',
            'causeOfLoss:id,code,name',
            'currency:id,code,symbol,exchange_rate_to_usd',
            'reserves.recorder:id,name,email',
            'comments.user:id,name,email,role',
        ]);

        return $this->success($claim);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $claim = Claim::resolveIdOrFail($id);
        $validated = $this->validateClaim($request, $claim->id);
        $policy = Policy::findOrFail($validated['policy_id']);

        $claim->update([
            ...$validated,
            'client_id' => $policy->client_id,
            'currency_id' => $validated['currency_id'] ?? $policy->currency_id,
        ]);

        return $this->success(
            $claim->fresh()->load(['policy:id,policy_no', 'client:id,name', 'causeOfLoss:id,name', 'currency:id,code,symbol']),
            'Claim updated successfully.'
        );
    }

    public function destroy(string $id): JsonResponse
    {
        $claim = Claim::resolveIdOrFail($id);
        $claim->delete();

        return $this->success(null, 'Claim deleted successfully.');
    }

    public function storeReserve(Request $request, string $id): JsonResponse
    {
        $claim = Claim::resolveIdOrFail($id);

        $validated = $request->validate([
            'entry_type' => ['required', Rule::in(['Initial Reserve', 'Reserve Adjustment', 'Partial Settlement', 'Final Settlement'])],
            'reserve_delta' => ['required', 'numeric'],
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $entry = DB::transaction(function () use ($claim, $validated, $request) {
            $entry = $claim->reserves()->create([
                ...$validated,
                'recorded_by' => $request->user()->id,
            ]);

            $claim->reserve_amount = max(0, $claim->reserve_amount + (float) $validated['reserve_delta']);
            $claim->paid_amount = max(0, $claim->paid_amount + (float) $validated['paid_amount']);

            if ($validated['entry_type'] === 'Final Settlement') {
                $claim->status = 'settled';
            }

            $claim->save();

            return $entry;
        });

        return $this->created([
            'entry' => $entry->load('recorder:id,name,email'),
            'claim' => $claim->fresh(),
        ], 'Reserve / settlement entry recorded.');
    }

    public function storeComment(Request $request, string $id): JsonResponse
    {
        $claim = Claim::resolveIdOrFail($id);
        $validated = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $comment = ModuleComment::create([
            'commentable_type' => 'claim',
            'commentable_id' => $claim->id,
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
        ]);

        return $this->created($comment->load('user:id,name,email,role'), 'Comment posted.');
    }

    public function destroyComment(string $id, int $commentId): JsonResponse
    {
        $claim = Claim::resolveIdOrFail($id);
        ModuleComment::where('commentable_type', 'claim')
            ->where('commentable_id', $claim->id)
            ->where('id', $commentId)
            ->firstOrFail()
            ->delete();

        return $this->success(null, 'Comment deleted.');
    }

    private function computeTiles(): array
    {
        $claims = Claim::with('currency:id,exchange_rate_to_usd')->get();

        $openClaims = $claims->whereIn('status', ['open', 'under_review']);
        $notifClaims = $claims->where('status', 'notification');

        $openAmount = $openClaims->sum(fn (Claim $c): float => $c->claim_amount * ($c->currency?->exchange_rate_to_usd ?: 1.0));
        $notifAmount = $notifClaims->sum(fn (Claim $c): float => $c->claim_amount * ($c->currency?->exchange_rate_to_usd ?: 1.0));

        return [
            'open_claims' => $openClaims->count(),
            'open_claim_amount' => round($openAmount, 2),
            'notif_claims' => $notifClaims->count(),
            'notif_claim_amount' => round($notifAmount, 2),
        ];
    }

    private function validateClaim(Request $request, ?int $ignoreId = null): array
    {
        foreach (['policy_id', 'cause_of_loss_id', 'currency_id'] as $fk) {
            if ($request->filled($fk)) {
                $request->merge([$fk => HashId::decode($request->input($fk))]);
            }
        }

        return $request->validate([
            'claim_no' => ['required', 'string', 'max:80', Rule::unique('claims', 'claim_no')->ignore($ignoreId)],
            'insurer_claim_no' => ['nullable', 'string', 'max:80'],
            'loss_adj_claim_no' => ['nullable', 'string', 'max:80'],
            'policy_id' => ['required', 'integer', 'exists:policies,id'],
            'cause_of_loss_id' => ['required', 'integer', 'exists:causes_of_loss,id'],
            'currency_id' => ['nullable', 'integer', 'exists:currencies,id'],
            'date_of_loss' => ['required', 'date'],
            'date_advised' => ['required', 'date', 'after_or_equal:date_of_loss'],
            'location' => ['nullable', 'string', 'max:255'],
            'insured_pic' => ['nullable', 'string', 'max:120'],
            'loss_adjuster_name' => ['nullable', 'string', 'max:140'],
            'status' => ['required', Rule::in(['notification', 'open', 'under_review', 'settled', 'closed', 'rejected'])],
            'claim_amount' => ['required', 'numeric', 'min:0'],
            'reserve_amount' => ['nullable', 'numeric', 'min:0'],
            'deductible_amount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'loss_description' => ['required', 'string', 'max:3000'],
            'claim_detail' => ['nullable', 'string', 'max:4000'],
        ]);
    }
}
