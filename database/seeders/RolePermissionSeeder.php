<?php

namespace Database\Seeders;

use App\Models\Module;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class RolePermissionSeeder extends Seeder
{
    /**
     * Seed system modules, permissions, roles, and default assignments.
     */
    public function run(): void
    {
        $modulesConfig = config('permissions.modules', []);
        $rolesConfig = config('permissions.roles', []);

        $permissionIdsBySlug = [];
        $sortOrder = 1;

        foreach ($modulesConfig as $moduleSlug => $moduleData) {
            $module = Module::updateOrCreate(
                ['slug' => $moduleSlug],
                [
                    'name' => $moduleData['name'],
                    'description' => $moduleData['description'] ?? null,
                    'sort_order' => $sortOrder++,
                    'is_active' => true,
                ]
            );

            foreach ($moduleData['actions'] ?? [] as $action) {
                $slug = "{$moduleSlug}.{$action}";

                $permission = Permission::updateOrCreate(
                    ['slug' => $slug],
                    [
                        'module_id' => $module->id,
                        'name' => Str::headline($action).' '.$moduleData['name'],
                        'action' => $action,
                        'description' => "Allow {$action} access on {$moduleData['name']}.",
                        'status' => 'active',
                    ]
                );

                $permissionIdsBySlug[$slug] = $permission->id;
            }
        }

        foreach ($rolesConfig as $roleSlug => $roleData) {
            $role = Role::updateOrCreate(
                ['slug' => $roleSlug],
                [
                    'name' => $roleData['name'],
                    'description' => $roleData['description'] ?? null,
                    'is_system' => $roleData['is_system'] ?? true,
                    'status' => 'active',
                ]
            );

            $permissionIds = collect($roleData['permissions'] ?? [])
                ->map(fn (string $slug) => $permissionIdsBySlug[$slug] ?? null)
                ->filter()
                ->values()
                ->all();

            $role->permissions()->sync($permissionIds);
        }
    }
}
