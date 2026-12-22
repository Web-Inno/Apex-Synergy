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
use Illuminate\Support\Str;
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

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'grant_admin_access' => ['nullable', 'boolean'],
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['integer', 'distinct', 'exists:permissions,id'],
        ]);

        $slug = Str::slug($validated['name'], '_');
        if ($slug === '' || in_array($slug, ['admin', 'restaurant', 'customer', 'delivery_partner'], true)) {
            return response()->json([
                'message' => 'Please choose a different role name (reserved slug).',
                'errors' => ['name' => ['Please choose a different role name (reserved slug).']],
            ], 422);
        }

        if (Role::where('slug', $slug)->exists()) {
            return response()->json([
                'message' => 'A role with this name already exists.',
                'errors' => ['name' => ['A role with this name already exists.']],
            ], 422);
        }

        $role = DB::transaction(function () use ($request, $validated, $slug): Role {
            $role = Role::create([
                'name' => trim($validated['name']),
                'slug' => $slug,
                'description' => isset($validated['description']) ? trim($validated['description']) : null,
                'is_system' => false,
                'status' => 'active',
            ]);

            $permissionIds = $validated['permission_ids'] ?? [];
            if ($validated['grant_admin_access'] ?? true) {
                $adminAccessId = Permission::where('slug', 'admin.access')->value('id');
                if ($adminAccessId !== null && ! in_array($adminAccessId, $permissionIds, true)) {
                    $permissionIds[] = $adminAccessId;
                }
            }

            if ($permissionIds !== []) {
                $role->permissions()->sync($permissionIds);
            }

            $this->audit->record(
                $request,
                'role.created',
                'roles',
                $role,
                [],
                [
                    'name' => $role->name,
                    'slug' => $role->slug,
                    'permission_ids' => $permissionIds,
                ]
            );

            return $role;
        });

        return response()->json([
            'data' => $role->load('permissions:id,module_id,name,action,slug'),
        ], 201);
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
