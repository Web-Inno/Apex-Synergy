<?php

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

test('admin screens render for authorized admin and forbid unauthorized users', function () {
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $customerRole = Role::where('slug', 'customer')->firstOrFail();

    $admin = User::factory()->create(['role_id' => $adminRole->id]);
    $customer = User::factory()->create(['role_id' => $customerRole->id]);

    $routes = [
        'admin.dashboard',
        'admin.restaurants.index',
        'admin.branches.index',
        'admin.delivery-partners.index',
        'admin.subscriptions.index',
        'admin.orders.index',
        'admin.deliveries.monitor',
        'admin.menu-items.pending',
        'admin.refunds.index',
        'admin.settlements.index',
        'admin.users.index',
        'admin.service-zones.index',
        'admin.vouchers.index',
        'admin.roles.index',
        'admin.audit-logs.index',
        'admin.settings.index',
        'admin.public-pages.index',
    ];

    foreach ($routes as $name) {
        $this->actingAs($admin)->get(route($name))->assertOk();
        if ($name !== 'admin.deliveries.monitor') {
            $this->actingAs($admin)->getJson(route($name))->assertOk();
        }
        $this->actingAs($customer)->get(route($name))->assertForbidden();
    }
});

test('admin cannot remove roles.manage from admin role and audit logs redact sensitive keys', function () {
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $admin = User::factory()->create(['role_id' => $adminRole->id]);
    $otherPermId = Permission::where('slug', 'users.view')->value('id');

    $this->actingAs($admin)
        ->putJson(route('admin.roles.permissions.sync', $adminRole), [
            'permission_ids' => [$otherPermId],
        ])
        ->assertStatus(422);

    AuditLog::create([
        'user_id' => $admin->id,
        'action' => 'user.updated',
        'module' => 'users',
        'auditable_type' => User::class,
        'auditable_id' => $admin->id,
        'old_values' => ['password' => 'secret123', 'nrc_number' => '12/KaMaYa(N)123456', 'name' => 'Old'],
        'new_values' => ['name' => 'New'],
        'created_at' => now(),
    ]);

    $res = $this->actingAs($admin)
        ->getJson(route('admin.audit-logs.index'))
        ->assertOk();

    $log = $res->json('data.0');
    expect($log['old_values']['password'])->toBe('[REDACTED]')
        ->and($log['old_values']['nrc_number'])->toBe('[REDACTED]')
        ->and($log['old_values']['name'])->toBe('Old');
});
