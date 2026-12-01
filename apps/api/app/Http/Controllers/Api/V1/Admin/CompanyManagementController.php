<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Support\HashId;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CompanyManagementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $type = strtoupper((string) $request->query('type', Company::TYPE_INSURED_PARTY));
        $allowed = [
            Company::TYPE_HOLDING,
            Company::TYPE_GROUP,
            Company::TYPE_INSURED_PARTY,
            Company::TYPE_BROKER,
            Company::TYPE_UNDERWRITER,
        ];

        $query = Company::query()
            ->with(['parent:id,code,name,type', 'industry:id,name', 'country:id,code,name', 'owner:id,name,email'])
            ->withCount(['children', 'policies', 'claims']);

        if (in_array($type, $allowed, true)) {
            $query->where('type', $type);
        } elseif ($type === 'COUNTERPARTIES') {
            $query->whereIn('type', [Company::TYPE_BROKER, Company::TYPE_UNDERWRITER]);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($search) . '%'])
                    ->orWhereRaw('LOWER(code) LIKE ?', ['%' . strtolower($search) . '%'])
                    ->orWhereRaw('LOWER(email) LIKE ?', ['%' . strtolower($search) . '%']);
            });
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return $this->success($query->orderBy('name')->paginate($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatePayload($request);
        $code = $validated['code'] ?? strtoupper(substr($validated['type'], 0, 3)) . '-' . strtoupper(Str::random(5));

        $company = Company::create([
            ...$validated,
            'code' => $code,
            'owner_id' => $validated['owner_id'] ?? $request->user()->id,
            'verification_status' => $validated['is_verified'] ?? false ? 'verified' : 'unverified',
            'status' => $validated['status'] ?? 'active',
        ]);

        return $this->created($company->load(['parent:id,name', 'industry:id,name', 'country:id,name']), 'Entity created.');
    }

    public function show(string $id): JsonResponse
    {
        $company = Company::resolveIdOrFail($id);

        return $this->success($company->load(['parent:id,name', 'industry:id,name', 'country:id,name', 'owner:id,name,email']));
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $company = Company::resolveIdOrFail($id);
        $validated = $this->validatePayload($request, $company->id);

        $company->update($validated);

        return $this->success($company->fresh()->load(['parent:id,name', 'industry:id,name', 'country:id,name']), 'Entity updated.');
    }

    public function destroy(string $id): JsonResponse
    {
        $company = Company::resolveIdOrFail($id);
        $company->delete();

        return $this->success(null, 'Entity deleted.');
    }

    private function validatePayload(Request $request, ?int $ignoreId = null): array
    {
        if ($request->filled('parent_id')) {
            $request->merge(['parent_id' => HashId::decode($request->input('parent_id'))]);
        }

        return $request->validate([
            'code' => ['nullable', 'string', 'max:40', Rule::unique('companies', 'code')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:180'],
            'type' => ['required', Rule::in([
                Company::TYPE_HOLDING,
                Company::TYPE_GROUP,
                Company::TYPE_INSURED_PARTY,
                Company::TYPE_BROKER,
                Company::TYPE_UNDERWRITER,
            ])],
            'parent_id' => ['nullable', 'integer', 'exists:companies,id'],
            'industry_id' => ['nullable', 'integer', 'exists:industries,id'],
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address1' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'post_code' => ['nullable', 'string', 'max:30'],
            'is_verified' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
    }
}
