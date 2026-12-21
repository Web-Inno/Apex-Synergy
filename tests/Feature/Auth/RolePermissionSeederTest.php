<?php

use App\Models\Module;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

test('role permission seeder creates modules, permissions, and system roles idempotently', function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    expect(Role::count())->toBe(count(config('permissions.roles')))
        ->and(Module::count())->toBe(count(config('permissions.modules')));

    $expectedPermissionCount = collect(config('permissions.modules'))
        ->sum(fn (array $module) => count($module['actions']));

    expect(Permission::count())->toBe($expectedPermissionCount);

    $ordersModule = Module::where('slug', 'orders')->firstOrFail();
    expect($ordersModule->permissions()->pluck('slug')->all())
        ->toContain('orders.create', 'orders.view', 'orders.accept', 'orders.prepare', 'orders.cancel', 'orders.track');
});

test('user role and permission checks respect seeded assignments', function () {
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $customerRole = Role::where('slug', 'customer')->firstOrFail();

    $admin = User::factory()->create(['role_id' => $adminRole->id]);
    $customer = User::factory()->create(['role_id' => $customerRole->id]);

    expect($admin->hasRole('admin'))->toBeTrue()
        ->and($admin->hasPermission('users.manage'))->toBeTrue()
        ->and($admin->hasPermission('orders.accept'))->toBeFalse()
        ->and($customer->hasRole('customer'))->toBeTrue()
        ->and($customer->hasPermission('orders.create'))->toBeTrue()
        ->and($customer->hasPermission('users.manage'))->toBeFalse();
});
