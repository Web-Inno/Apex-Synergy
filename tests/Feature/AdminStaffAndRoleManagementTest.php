<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

it('allows super admin to create a staff role and create a module-scoped admin account', function () {
    $superAdmin = User::factory()->create([
        'role_id' => Role::where('slug', 'admin')->value('id'),
        'status' => 'active',
    ]);

    $settlementViewId = Permission::where('slug', 'settlements.view')->value('id');
    $paymentsViewId = Permission::where('slug', 'payments.view')->value('id');

    $roleRes = $this->actingAs($superAdmin)
        ->postJson(route('admin.roles.store'), [
            'name' => 'Finance Admin',
            'description' => 'Handles settlements and refunds',
            'grant_admin_access' => true,
            'permission_ids' => [$settlementViewId, $paymentsViewId],
        ])
        ->assertCreated();

    $financeRoleId = $roleRes->json('data.id');
    $financeRole = Role::with('permissions')->findOrFail($financeRoleId);

    expect($financeRole->slug)->toBe('finance_admin')
        ->and($financeRole->hasPermission('admin.access'))->toBeTrue()
        ->and($financeRole->hasPermission('settlements.view'))->toBeTrue()
        ->and($financeRole->hasPermission('payments.view'))->toBeTrue()
        ->and($financeRole->hasPermission('roles.manage'))->toBeFalse();

    $staffRes = $this->actingAs($superAdmin)
        ->postJson(route('admin.staff.store'), [
            'name' => 'Aye Aye Finance',
            'email' => 'finance-staff@apexsynergy.test',
            'phone' => '+959123456789',
            'password' => 'SecretPass123!',
            'role_id' => $financeRoleId,
        ])
        ->assertCreated();

    $financeUser = User::with('role.permissions')->findOrFail($staffRes->json('data.id'));

    expect($financeUser->isAdminStaff())->toBeTrue()
        ->and($financeUser->dashboardRoute())->toBe('admin.dashboard');

    // Allowed routes for Finance Admin
    $this->actingAs($financeUser)->get(route('admin.settlements.index'))->assertOk();
    $this->actingAs($financeUser)->get(route('admin.refunds.index'))->assertOk();

    // Forbidden routes outside Finance Admin scope
    $this->actingAs($financeUser)->get(route('admin.roles.index'))->assertForbidden();
    $this->actingAs($financeUser)->get(route('admin.staff.index'))->assertForbidden();
    $this->actingAs($financeUser)->get(route('admin.settings.index'))->assertForbidden();
});

it('blocks non-staff roles from being assigned on admin staff creation and blocks self-lockout', function () {
    $superAdmin = User::factory()->create([
        'role_id' => Role::where('slug', 'admin')->value('id'),
        'status' => 'active',
    ]);

    $customerRole = Role::where('slug', 'customer')->firstOrFail();

    $this->actingAs($superAdmin)
        ->postJson(route('admin.staff.store'), [
            'name' => 'Not Staff',
            'email' => 'notstaff@apexsynergy.test',
            'password' => 'SecretPass123!',
            'role_id' => $customerRole->id,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('role_id');

    $this->actingAs($superAdmin)
        ->patchJson(route('admin.staff.status.update', ['user' => $superAdmin->id]), [
            'status' => 'suspended',
        ])
        ->assertStatus(422);

    $customer = User::factory()->create([
        'role_id' => $customerRole->id,
        'status' => 'active',
    ]);

    $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();
});
