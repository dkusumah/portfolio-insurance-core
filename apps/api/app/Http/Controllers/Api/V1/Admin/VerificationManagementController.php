<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanyVerificationRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VerificationManagementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $bucket = $request->query('bucket', 'pending'); // pending | history

        $query = CompanyVerificationRequest::with([
            'company:id,code,name,type,email,phone,address1,city,country_id,industry_id,is_verified,verification_status',
            'company.country:id,name',
            'company.industry:id,name',
            'requester:id,name,email',
            'reviewer:id,name,email',
        ]);

        if ($bucket === 'pending') {
            $query->where('status', 'pending');
        } else {
            $query->whereIn('status', ['verified', 'rejected']);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->whereHas('company', function ($q) use ($search): void {
                $q->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($search) . '%'])
                    ->orWhereRaw('LOWER(code) LIKE ?', ['%' . strtolower($search) . '%']);
            });
        }

        return $this->success([
            'pending_count' => CompanyVerificationRequest::where('status', 'pending')->count(),
            'requests' => $query->latest()->paginate(15),
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $verification = CompanyVerificationRequest::with([
            'company.country:id,name',
            'company.industry:id,name',
            'company.parent:id,name,type',
            'requester:id,name,email,job_title',
            'reviewer:id,name,email',
        ])->findOrFail(\App\Support\HashId::decode($id));

        return $this->success($verification);
    }

    public function approve(Request $request, string $id): JsonResponse
    {
        $verification = CompanyVerificationRequest::with('company')
            ->findOrFail(\App\Support\HashId::decode($id));

        if ($verification->status !== 'pending') {
            return $this->error('This verification request has already been reviewed.', 422);
        }

        DB::transaction(function () use ($verification, $request): void {
            $verification->update([
                'status' => 'verified',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            $verification->company->update([
                'is_verified' => true,
                'verification_status' => 'verified',
            ]);
        });

        return $this->success($verification->fresh()->load(['company', 'reviewer:id,name']), 'Insured party verified and approved.');
    }

    public function reject(Request $request, string $id): JsonResponse
    {
        $verification = CompanyVerificationRequest::with('company')
            ->findOrFail(\App\Support\HashId::decode($id));

        if ($verification->status !== 'pending') {
            return $this->error('This verification request has already been reviewed.', 422);
        }

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($verification, $validated, $request): void {
            $verification->update([
                'status' => 'rejected',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'rejection_reason' => $validated['rejection_reason'],
            ]);

            $verification->company->update([
                'is_verified' => false,
                'verification_status' => 'rejected',
            ]);
        });

        return $this->success($verification->fresh()->load(['company', 'reviewer:id,name']), 'Verification request rejected.');
    }
}
