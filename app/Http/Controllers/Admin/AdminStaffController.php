<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminStaffController extends Controller
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function index(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.staff.index');
        }

        $staffRoles = Role::query()
            ->where('status', 'active')
            ->where(function ($query): void {
                $query->where('slug', 'admin')
                    ->orWhereHas('permissions', fn ($perm) => $perm->where('slug', 'admin.access'));
            })
            ->with('permissions:id,slug')
            ->orderByRaw("CASE WHEN slug = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'description', 'is_system']);

        $staffUsers = User::query()
            ->whereHas('role', function ($query): void {
                $query->where('slug', 'admin')
                    ->orWhereHas('permissions', fn ($perm) => $perm->where('slug', 'admin.access'));
            })
            ->with('role:id,name,slug')
            ->latest('id')
            ->get(['id', 'role_id', 'name', 'email', 'phone', 'status', 'last_login_at', 'created_at']);

        return response()->json([
            'staff' => $staffUsers,
            'staff_roles' => $staffRoles,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:8', 'max:128'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
        ]);

        $role = Role::with('permissions:id,slug')->findOrFail($validated['role_id']);
        if (! $this->isEligibleStaffRole($role)) {
            return response()->json([
                'message' => 'Only admin-panel staff roles can be assigned here.',
                'errors' => ['role_id' => ['Only admin-panel staff roles can be assigned here.']],
            ], 422);
        }

        if ($this->grantsRoleManagement($role) && ! $request->user()->hasRole('admin')) {
            return response()->json([
                'message' => 'Only a Super Admin can create an account with role management privileges.',
            ], 403);
        }

        $staff = DB::transaction(function () use ($request, $validated, $role): User {
            $staff = User::create([
                'role_id' => $role->id,
                'name' => trim($validated['name']),
                'email' => strtolower(trim($validated['email'])),
                'phone' => isset($validated['phone']) && trim($validated['phone']) !== '' ? trim($validated['phone']) : null,
                'password' => $validated['password'],
                'status' => 'active',
            ]);
            $staff->forceFill(['email_verified_at' => now()])->save();

            $this->audit->record(
                $request,
                'admin_staff.created',
                'users',
                $staff,
                [],
                [
                    'name' => $staff->name,
                    'email' => $staff->email,
                    'role_id' => $role->id,
                    'role_slug' => $role->slug,
                    'status' => $staff->status,
                ]
            );

            return $staff;
        });

        return response()->json([
            'data' => $staff->load('role:id,name,slug'),
        ], 201);
    }

    public function updateRole(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'role_id' => ['required', 'integer', 'exists:roles,id'],
        ]);

        if ((int) $user->id === (int) $request->user()->id) {
            return response()->json([
                'message' => 'You cannot change your own role.',
            ], 422);
        }

        if (! $user->isAdminStaff()) {
            return response()->json([
                'message' => 'Target user is not an admin staff account.',
            ], 422);
        }

        $newRole = Role::with('permissions:id,slug')->findOrFail($validated['role_id']);
        if (! $this->isEligibleStaffRole($newRole)) {
            return response()->json([
                'message' => 'Only admin-panel staff roles can be assigned here.',
            ], 422);
        }

        if (($this->grantsRoleManagement($newRole) || $user->hasRole('admin')) && ! $request->user()->hasRole('admin')) {
            return response()->json([
                'message' => 'Only a Super Admin can modify Super Admin privileges.',
            ], 403);
        }

        DB::transaction(function () use ($request, $user, $newRole): void {
            $old = $user->only(['role_id']);
            $user->forceFill(['role_id' => $newRole->id])->save();

            $this->audit->record(
                $request,
                'admin_staff.role_updated',
                'users',
                $user,
                $old,
                ['role_id' => $newRole->id, 'role_slug' => $newRole->slug]
            );
        });

        return response()->json([
            'data' => $user->refresh()->load('role:id,name,slug'),
        ]);
    }

    public function updateStatus(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['active', 'suspended'])],
        ]);

        if ((int) $user->id === (int) $request->user()->id) {
            return response()->json([
                'message' => 'You cannot suspend or deactivate your own account.',
            ], 422);
        }

        if (! $user->isAdminStaff()) {
            return response()->json([
                'message' => 'Target user is not an admin staff account.',
            ], 422);
        }

        if ($user->hasRole('admin') && ! $request->user()->hasRole('admin')) {
            return response()->json([
                'message' => 'Only a Super Admin can change a Super Admin account status.',
            ], 403);
        }

        DB::transaction(function () use ($request, $user, $validated): void {
            $old = $user->only(['status']);
            $user->forceFill(['status' => $validated['status']])->save();

            $this->audit->record(
                $request,
                'admin_staff.status_updated',
                'users',
                $user,
                $old,
                ['status' => $validated['status']]
            );
        });

        return response()->json([
            'data' => $user->refresh()->load('role:id,name,slug'),
        ]);
    }

    private function isEligibleStaffRole(Role $role): bool
    {
        if ($role->status !== 'active') {
            return false;
        }

        return $role->slug === 'admin'
            || $role->permissions->contains('slug', 'admin.access');
    }

    private function grantsRoleManagement(Role $role): bool
    {
        return $role->slug === 'admin'
            || $role->permissions->contains('slug', 'roles.manage');
    }
}
