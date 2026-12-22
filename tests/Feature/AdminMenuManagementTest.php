<?php

use App\Models\AuditLog;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MenuItemVariant;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

function seedAdminMenuFixtures(): array
{
    test()->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $restaurantRole = Role::where('slug', 'restaurant')->firstOrFail();
    $customerRole = Role::where('slug', 'customer')->firstOrFail();

    $admin = User::factory()->create(['role_id' => $adminRole->id]);
    $customer = User::factory()->create(['role_id' => $customerRole->id]);
    $noPermRole = Role::create(['name' => 'Support Admin', 'slug' => 'support_admin']);
    $noPermAdmin = User::factory()->create(['role_id' => $noPermRole->id]);

    $ownerA = User::factory()->create(['role_id' => $restaurantRole->id]);
    $ownerB = User::factory()->create(['role_id' => $restaurantRole->id]);
    $ownerEmpty = User::factory()->create(['role_id' => $restaurantRole->id]);

    $restA = RestaurantProfile::create([
        'user_id' => $ownerA->id,
        'name' => 'Golden Bowl Noodle House',
        'slug' => 'golden-bowl',
        'phone' => '09500000001',
        'email' => 'golden@example.test',
        'nrc_number' => '12/KaMaYa(N)999001',
        'approval_status' => 'approved',
    ]);

    $restB = RestaurantProfile::create([
        'user_id' => $ownerB->id,
        'name' => 'River Breeze Tea Room',
        'slug' => 'river-breeze',
        'phone' => '09500000002',
        'email' => 'river@example.test',
        'approval_status' => 'approved',
    ]);

    $restEmpty = RestaurantProfile::create([
        'user_id' => $ownerEmpty->id,
        'name' => 'Empty Kitchen',
        'slug' => 'empty-kitchen',
        'phone' => '09500000003',
        'email' => 'empty@example.test',
        'approval_status' => 'pending',
    ]);

    $catNoodles = MenuCategory::create(['restaurant_profile_id' => $restA->id, 'name' => 'Noodles']);
    $catDrinks = MenuCategory::create(['restaurant_profile_id' => $restB->id, 'name' => 'Tea & Drinks']);

    $pendingItem = MenuItem::create([
        'restaurant_profile_id' => $restA->id,
        'menu_category_id' => $catNoodles->id,
        'name' => 'Shan Noodle',
        'description' => 'Savory handmade rice noodles.',
        'base_price' => 3500,
        'preparation_time' => 15,
        'is_available' => true,
        'is_featured' => true,
    ]);
    $pendingItem->forceFill(['moderation_status' => MenuItem::MODERATION_PENDING])->save();

    MenuItemVariant::create([
        'menu_item_id' => $pendingItem->id,
        'name' => 'Large Bowl',
        'price' => 4500,
        'is_available' => true,
    ]);

    $approvedItem = MenuItem::create([
        'restaurant_profile_id' => $restA->id,
        'menu_category_id' => $catNoodles->id,
        'name' => 'Mohinga Special',
        'description' => 'Traditional fish broth noodle soup.',
        'base_price' => 2500,
        'is_available' => false,
        'is_featured' => false,
    ]);
    $approvedItem->forceFill([
        'moderation_status' => MenuItem::MODERATION_APPROVED,
        'reviewed_by' => $admin->id,
        'reviewed_at' => now(),
    ])->save();

    $rejectedItem = MenuItem::create([
        'restaurant_profile_id' => $restB->id,
        'menu_category_id' => $catDrinks->id,
        'name' => 'Mystery Drink',
        'description' => 'Unverified ingredient.',
        'base_price' => 2000,
        'is_available' => true,
        'is_featured' => false,
    ]);
    $rejectedItem->forceFill([
        'moderation_status' => MenuItem::MODERATION_REJECTED,
        'moderation_reason' => 'Unclear ingredients.',
        'reviewed_by' => $admin->id,
        'reviewed_at' => now(),
    ])->save();

    $suspendedItem = MenuItem::create([
        'restaurant_profile_id' => $restB->id,
        'menu_category_id' => $catDrinks->id,
        'name' => 'Prohibited Tonic',
        'description' => 'Policy violation.',
        'base_price' => 9000,
        'is_available' => false,
        'is_featured' => true,
    ]);
    $suspendedItem->forceFill([
        'moderation_status' => MenuItem::MODERATION_SUSPENDED,
        'moderation_reason' => 'Violates food-only policy.',
        'reviewed_by' => $admin->id,
        'reviewed_at' => now(),
    ])->save();

    return compact(
        'admin',
        'customer',
        'noPermAdmin',
        'restA',
        'restB',
        'restEmpty',
        'catNoodles',
        'catDrinks',
        'pendingItem',
        'approvedItem',
        'rejectedItem',
        'suspendedItem'
    );
}

test('admin with menu.moderate sees all statuses on index and pending-only on pending alias', function () {
    $ctx = seedAdminMenuFixtures();

    // HTML views render 200
    $this->actingAs($ctx['admin'])->get(route('admin.menu-items.index'))->assertOk();
    $this->actingAs($ctx['admin'])->get(route('admin.menu-items.pending'))->assertOk();

    // JSON index returns all 4 items + accurate status counts
    $all = $this->actingAs($ctx['admin'])
        ->getJson(route('admin.menu-items.index'))
        ->assertOk();

    expect($all->json('meta.total'))->toBe(4)
        ->and($all->json('counts.all'))->toBe(4)
        ->and($all->json('counts.pending'))->toBe(1)
        ->and($all->json('counts.approved'))->toBe(1)
        ->and($all->json('counts.rejected'))->toBe(1)
        ->and($all->json('counts.suspended'))->toBe(1);

    // JSON pending alias defaults to pending only
    $pending = $this->actingAs($ctx['admin'])
        ->getJson(route('admin.menu-items.pending'))
        ->assertOk();

    expect($pending->json('meta.total'))->toBe(1)
        ->and($pending->json('data.0.name'))->toBe('Shan Noodle');
});

test('admin can filter by restaurant, status, search, category, availability, featured, and pagination', function () {
    $ctx = seedAdminMenuFixtures();

    // Filter by restaurant ID
    $byRest = $this->actingAs($ctx['admin'])
        ->getJson(route('admin.menu-items.index', ['restaurant_profile_id' => $ctx['restA']->id]))
        ->assertOk();

    expect($byRest->json('meta.total'))->toBe(2)
        ->and($byRest->json('counts.all'))->toBe(2)
        ->and($byRest->json('counts.pending'))->toBe(1)
        ->and($byRest->json('counts.approved'))->toBe(1)
        ->and($byRest->json('selected_restaurant.name'))->toBe('Golden Bowl Noodle House');

    // Empty restaurant distinguishes zero items
    $byEmpty = $this->actingAs($ctx['admin'])
        ->getJson(route('admin.menu-items.index', ['restaurant_profile_id' => $ctx['restEmpty']->id]))
        ->assertOk();

    expect($byEmpty->json('meta.total'))->toBe(0)
        ->and($byEmpty->json('selected_restaurant.menu_items_count'))->toBe(0);

    // Filter by restaurant name text
    $byRestName = $this->actingAs($ctx['admin'])
        ->getJson(route('admin.menu-items.index', ['restaurant_q' => 'River Breeze']))
        ->assertOk();
    expect($byRestName->json('meta.total'))->toBe(2);

    // Filter by each moderation status
    foreach (['pending', 'approved', 'rejected', 'suspended'] as $status) {
        $res = $this->actingAs($ctx['admin'])
            ->getJson(route('admin.menu-items.index', ['moderation_status' => $status]))
            ->assertOk();
        expect($res->json('meta.total'))->toBe(1)
            ->and($res->json('data.0.moderation_status'))->toBe($status);
    }

    // Search + category + availability + featured + pagination
    $search = $this->actingAs($ctx['admin'])
        ->getJson(route('admin.menu-items.index', [
            'q' => 'Noodle',
            'menu_category_id' => $ctx['catNoodles']->id,
            'is_available' => '1',
            'is_featured' => '1',
        ]))
        ->assertOk();
    expect($search->json('meta.total'))->toBe(1)
        ->and($search->json('data.0.name'))->toBe('Shan Noodle');

    $page1 = $this->actingAs($ctx['admin'])
        ->getJson(route('admin.menu-items.index', ['per_page' => 2, 'page' => 1, 'sort' => 'name_asc']))
        ->assertOk();
    expect($page1->json('meta.total'))->toBe(4)
        ->and($page1->json('meta.last_page'))->toBe(2)
        ->and(count($page1->json('data')))->toBe(2);

    // Restaurant autocomplete exposes only safe fields (no NRC or email)
    $restLookup = $this->actingAs($ctx['admin'])
        ->getJson(route('admin.menu-items.restaurants', ['q' => 'Golden']))
        ->assertOk();
    expect($restLookup->json('data.0.name'))->toBe('Golden Bowl Noodle House')
        ->and($restLookup->json('data.0'))->not->toHaveKey('nrc_number')
        ->and($restLookup->json('data.0'))->not->toHaveKey('email');
});

test('moderation validates reasons, clears reason on approve, records audit logs, and enforces authorization', function () {
    $ctx = seedAdminMenuFixtures();

    // Unauthorized users are blocked
    $this->actingAs($ctx['customer'])->getJson(route('admin.menu-items.index'))->assertForbidden();
    $this->actingAs($ctx['noPermAdmin'])->getJson(route('admin.menu-items.index'))->assertForbidden();
    $this->actingAs($ctx['noPermAdmin'])->getJson(route('admin.menu-items.restaurants'))->assertForbidden();

    // Reject without reason fails with 422
    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.menu-items.moderate', $ctx['pendingItem']), ['status' => 'rejected'])
        ->assertStatus(422);

    // Suspend without reason fails with 422
    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.menu-items.moderate', $ctx['pendingItem']), ['status' => 'suspended'])
        ->assertStatus(422);

    // Reject with reason succeeds and writes audit log
    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.menu-items.moderate', $ctx['pendingItem']), [
            'status' => 'rejected',
            'reason' => 'Blurry photo.',
        ])
        ->assertOk()
        ->assertJsonPath('data.moderation_status', 'rejected')
        ->assertJsonPath('data.moderation_reason', 'Blurry photo.');

    expect(AuditLog::where('module', 'menu')->where('action', 'menu_item.rejected')->count())->toBe(1);

    // Approving a previously rejected item clears moderation_reason and writes audit log
    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.menu-items.moderate', $ctx['pendingItem']), [
            'status' => 'approved',
        ])
        ->assertOk()
        ->assertJsonPath('data.moderation_status', 'approved')
        ->assertJsonPath('data.moderation_reason', null);

    expect(AuditLog::where('module', 'menu')->where('action', 'menu_item.approved')->count())->toBe(1);
});
