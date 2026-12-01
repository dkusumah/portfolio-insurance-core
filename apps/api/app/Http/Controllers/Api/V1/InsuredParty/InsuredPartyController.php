<?php

namespace App\Http\Controllers\Api\V1\InsuredParty;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyUserAccess;
use App\Models\CompanyVerificationRequest;
use App\Models\User;
use App\Support\HashId;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class InsuredPartyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $type = strtoupper((string) $request->query('type', Company::TYPE_INSURED_PARTY));
        $allowedTypes = [Company::TYPE_HOLDING, Company::TYPE_GROUP, Company::TYPE_INSURED_PARTY];
        if (! in_array($type, $allowedTypes, true)) {
            $type = Company::TYPE_INSURED_PARTY;
        }

        $query = Company::query()
            ->with(['parent:id,code,name,type', 'industry:id,name', 'country:id,code,name', 'owner:id,name,email'])
            ->withCount(['children', 'policies', 'claims'])
            ->where('type', $type);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($search) . '%'])
                    ->orWhereRaw('LOWER(code) LIKE ?', ['%' . strtolower($search) . '%'])
                    ->orWhereRaw('LOWER(city) LIKE ?', ['%' . strtolower($search) . '%']);
            });
        }

        if ($verification = $request->query('verification_status')) {
            $query->where('verification_status', $verification);
        }

        if ($role = $request->query('role')) {
            if ($role === 'Owner') {
                $query->where('owner_id', $user->id);
            } elseif (in_array($role, ['Admin', 'Member', 'Partner'], true)) {
                $query->whereHas('userAccess', function ($q) use ($user, $role): void {
                    $q->where('user_id', $user->id)->where('access_role', $role);
                });
            }
        }

        $perPage = min(max((int) $request->query('per_page', 12), 1), 100);
        $paginated = $query->orderBy('name')->paginate($perPage);

        $paginated->getCollection()->transform(function (Company $company) use ($user): Company {
            $access = CompanyUserAccess::where('company_id', $company->id)
                ->where('user_id', $user->id)
                ->first();

            $company->setAttribute(
                'user_access_role',
                $company->owner_id === $user->id ? 'Owner' : ($access?->access_role ?? 'Viewer')
            );

            return $company;
        });

        return $this->success($paginated);
    }

    public function hierarchy(): JsonResponse
    {
        $holdings = Company::where('type', Company::TYPE_HOLDING)
            ->with(['children' => function ($q): void {
                $q->orderBy('name')->with(['children' => function ($sub): void {
                    $sub->orderBy('name');
                }]);
            }])
            ->orderBy('name')
            ->get();

        return $this->success($holdings);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateCompany($request);

        $code = $validated['code'] ?? strtoupper(substr($validated['type'], 0, 3)) . '-' . strtoupper(Str::random(5));

        $company = Company::create([
            ...$validated,
            'code' => $code,
            'owner_id' => $request->user()->id,
            'verification_status' => 'unverified',
            'is_verified' => false,
            'status' => 'active',
        ]);

        CompanyUserAccess::updateOrCreate(
            ['company_id' => $company->id, 'user_id' => $request->user()->id],
            ['access_role' => 'Owner', 'status' => 'active']
        );

        return $this->created(
            $company->load(['parent:id,code,name,type', 'industry:id,name', 'country:id,code,name']),
            'Insured party entity created successfully.'
        );
    }

    public function show(string $id): JsonResponse
    {
        $company = Company::resolveIdOrFail($id);
        $company->load([
            'parent:id,code,name,type',
            'children:id,code,name,type,parent_id,city,is_verified,verification_status',
            'industry:id,name',
            'country:id,code,name',
            'owner:id,name,email',
            'userAccess.user:id,name,email,job_title,role',
            'verificationRequests.requester:id,name,email',
            'verificationRequests.reviewer:id,name,email',
            'policies' => fn ($q) => $q->with(['currency:id,code,symbol', 'riskType:id,name'])->latest()->limit(10),
            'claims' => fn ($q) => $q->with(['currency:id,code,symbol', 'causeOfLoss:id,name', 'policy:id,policy_no'])->latest()->limit(10),
        ]);

        return $this->success($company);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $company = Company::resolveIdOrFail($id);
        $validated = $this->validateCompany($request, $company->id);

        $company->update($validated);

        return $this->success(
            $company->fresh()->load(['parent:id,code,name,type', 'industry:id,name', 'country:id,code,name']),
            'Insured party entity updated successfully.'
        );
    }

    public function destroy(string $id): JsonResponse
    {
        $company = Company::resolveIdOrFail($id);
        $company->delete();

        return $this->success(null, 'Insured party entity deleted successfully.');
    }

    public function addAccess(Request $request, string $id): JsonResponse
    {
        $company = Company::resolveIdOrFail($id);

        $validated = $request->validate([
            'email' => ['required', 'email'],
            'access_role' => ['required', Rule::in(['Owner', 'Admin', 'Member', 'Partner'])],
        ]);

        $targetUser = User::where('email', strtolower($validated['email']))->first();
        if (! $targetUser) {
            return $this->error('No registered user found with that email address.', 404);
        }

        $access = CompanyUserAccess::updateOrCreate(
            ['company_id' => $company->id, 'user_id' => $targetUser->id],
            ['access_role' => $validated['access_role'], 'status' => 'active']
        );

        return $this->created($access->load('user:id,name,email,job_title,role'), 'Team access updated.');
    }

    public function removeAccess(string $id, int $accessId): JsonResponse
    {
        $company = Company::resolveIdOrFail($id);

        $access = CompanyUserAccess::where('company_id', $company->id)
            ->where('id', $accessId)
            ->firstOrFail();

        if ($access->user_id === $company->owner_id) {
            return $this->error('Cannot remove the primary company owner.', 422);
        }

        $access->delete();

        return $this->success(null, 'User access removed.');
    }

    public function submitVerification(Request $request, string $id): JsonResponse
    {
        $company = Company::resolveIdOrFail($id);

        $validated = $request->validate([
            'document_type' => ['required', 'string', 'max:100'],
            'document_number' => ['required', 'string', 'max:100'],
            'document_file_name' => ['nullable', 'string', 'max:180'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $existingPending = CompanyVerificationRequest::where('company_id', $company->id)
            ->where('status', 'pending')
            ->exists();

        if ($existingPending) {
            return $this->error('A verification request is already pending review for this entity.', 422);
        }

        $verificationRequest = CompanyVerificationRequest::create([
            'company_id' => $company->id,
            'requested_by' => $request->user()->id,
            'document_type' => $validated['document_type'],
            'document_number' => $validated['document_number'],
            'document_file_name' => $validated['document_file_name'] ?? 'corporate-registration.pdf',
            'notes' => $validated['notes'] ?? null,
            'status' => 'pending',
        ]);

        $company->update([
            'verification_status' => 'pending',
            'is_verified' => false,
        ]);

        return $this->created($verificationRequest->load('requester:id,name,email'), 'Verification request submitted for admin review.');
    }

    private function validateCompany(Request $request, ?int $ignoreId = null): array
    {
        $rawParent = $request->input('parent_id');
        if ($rawParent !== null && $rawParent !== '') {
            $request->merge(['parent_id' => HashId::decode($rawParent)]);
        }

        return $request->validate([
            'code' => ['nullable', 'string', 'max:40', Rule::unique('companies', 'code')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:180'],
            'type' => ['required', Rule::in([Company::TYPE_HOLDING, Company::TYPE_GROUP, Company::TYPE_INSURED_PARTY])],
            'parent_id' => ['nullable', 'integer', 'exists:companies,id'],
            'industry_id' => ['nullable', 'integer', 'exists:industries,id'],
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address1' => ['nullable', 'string', 'max:255'],
            'address2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'post_code' => ['nullable', 'string', 'max:30'],
            'no_of_employees' => ['nullable', 'integer', 'min:1'],
        ]);
    }
}
