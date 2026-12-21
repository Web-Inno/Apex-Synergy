<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Module;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoleManagementController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'roles' => Role::query()->with('permissions:id,module_id,name,action,slug')->get(),
            'modules' => Module::query()->with('permissions:id,module_id,name,action,slug')->orderBy('sort_order')->get(),
        ]);
    }

    public function syncPermissions(Request $request, Role $role): JsonResponse
    {
        $validated = $request->validate([
            'permission_ids' => ['required', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $oldIds = $role->permissions()->pluck('permissions.id')->all();
        $role->permissions()->sync($validated['permission_ids']);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'role.permissions.synced',
            'module' => 'roles',
            'auditable_type' => Role::class,
            'auditable_id' => $role->id,
            'old_values' => ['permission_ids' => $oldIds],
            'new_values' => ['permission_ids' => $validated['permission_ids']],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return response()->json([
            'data' => $role->refresh()->load('permissions:id,module_id,name,action,slug'),
        ]);
    }
}
