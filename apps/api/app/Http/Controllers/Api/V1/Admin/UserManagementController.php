<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status', 'active'); // active | inactive
        $query = User::query()->withCount('ownedCompanies');

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($role = $request->query('role')) {
            $query->where('role', $role);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($search) . '%'])
                    ->orWhereRaw('LOWER(email) LIKE ?', ['%' . strtolower($search) . '%']);
            });
        }

        return $this->success($query->orderBy('name')->paginate(15));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:40'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'role' => ['required', Rule::in(['admin', 'client', 'broker', 'underwriter'])],
            'is_active' => ['boolean'],
        ]);

        $user = User::create([
            ...$validated,
            'email' => strtolower($validated['email']),
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return $this->created($user, 'User created successfully.');
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $user = User::resolveIdOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:40'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'role' => ['required', Rule::in(['admin', 'client', 'broker', 'underwriter'])],
            'is_active' => ['boolean'],
        ]);

        $user->fill([
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'phone' => $validated['phone'] ?? null,
            'job_title' => $validated['job_title'] ?? null,
            'role' => $validated['role'],
            'is_active' => $validated['is_active'] ?? $user->is_active,
        ]);

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();

        return $this->success($user->fresh(), 'User updated successfully.');
    }

    public function toggleStatus(Request $request, string $id): JsonResponse
    {
        $user = User::resolveIdOrFail($id);

        if ($user->id === $request->user()->id) {
            return $this->error('You cannot deactivate your own active session account.', 422);
        }

        $user->update(['is_active' => ! $user->is_active]);

        return $this->success($user->fresh(), $user->is_active ? 'User activated.' : 'User deactivated.');
    }
}
