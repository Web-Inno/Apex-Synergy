<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RoleManagementController extends Controller
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function index(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.roles.index');
        }

        return response()->json([
            'roles' => Role::query()->with('permissions:id,module_id,name,action,slug')->get(),
            'modules' => Module::query()->with('permissions:id,module_id,name,action,slug')->orderBy('sort_order')->get(),
        ]);
    }

    public function syncPermissions(Request $request, Role $role): JsonResponse
    {
        $validated = $request->validate([
            'permission_ids' => ['required', 'array'],
            'permission_ids.*' => ['integer', 'distinct', 'exists:permissions,id'],
        ]);

        if ($role->slug === 'admin') {
            $rolesManageId = Permission::where('slug', 'roles.manage')->value('id');
            if ($rolesManageId !== null && ! in_array($rolesManageId, $validated['permission_ids'], true)) {
                return response()->json([
                    'message' => 'Cannot remove roles.manage permission from the administrator role.',
                ], 422);
            }
        }

        DB::transaction(function () use ($request, $role, $validated): void {
            $oldIds = $role->permissions()->pluck('permissions.id')->all();
            $role->permissions()->sync($validated['permission_ids']);

            $this->audit->record(
                $request,
                'role.permissions.synced',
                'roles',
                $role,
                ['permission_ids' => $oldIds],
                ['permission_ids' => $validated['permission_ids']]
            );
        });

        return response()->json([
            'data' => $role->refresh()->load('permissions:id,module_id,name,action,slug'),
        ]);
    }
}
