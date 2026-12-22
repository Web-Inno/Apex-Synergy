<?php

use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MerchantPolicyAcceptance;
use App\Models\PublicPage;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\MenuItemImageService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingsAndPagesSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([
        RolePermissionSeeder::class,
        SubscriptionPlanSeeder::class,
        SiteSettingsAndPagesSeeder::class,
    ]);
});

function createMenuUploadContext(int $maxMenuItems = 5, bool $acceptPolicy = true): array
{
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $otherOwner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Photo Kitchen',
        'slug' => 'photo-kitchen-'.uniqid(),
        'phone' => '09530001111',
        'approval_status' => 'approved',
    ]);

    RestaurantProfile::create([
        'user_id' => $otherOwner->id,
        'name' => 'Rival Kitchen',
        'slug' => 'rival-kitchen-'.uniqid(),
        'phone' => '09530002222',
        'approval_status' => 'approved',
    ]);

    $category = MenuCategory::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Signature Dishes',
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $plan = SubscriptionPlan::where('slug', 'starter')->firstOrFail();

    RestaurantSubscription::create([
        'restaurant_profile_id' => $restaurant->id,
        'subscription_plan_id' => $plan->id,
        'max_branches_snapshot' => 2,
        'max_menu_items_snapshot' => $maxMenuItems,
        'commission_rate_snapshot' => 15.00,
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);

    $policy = PublicPage::where('slug', 'merchant-content-policy')->firstOrFail();
    if ($acceptPolicy) {
        MerchantPolicyAcceptance::create([
            'restaurant_profile_id' => $restaurant->id,
            'user_id' => $owner->id,
            'public_page_id' => $policy->id,
            'policy_version' => $policy->version,
            'accepted_at' => now(),
        ]);
    }

    return compact('owner', 'otherOwner', 'customer', 'restaurant', 'category', 'policy');
}

it('uploads valid jpg, png, and webp images during menu item creation on the public disk', function () {
    Storage::fake('public');
    $ctx = createMenuUploadContext(5);

    $jpgRes = $this->actingAs($ctx['owner'])
        ->post(route('restaurant.menu-items.store'), [
            'menu_category_id' => $ctx['category']->id,
            'name' => 'Shan Noodles',
            'base_price' => 4500,
            'image' => UploadedFile::fake()->image('shan-noodles.jpg', 600, 400),
            'is_available' => 'true',
        ], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.moderation_status', MenuItem::MODERATION_PENDING);

    $jpgPath = $jpgRes->json('data.image');
    expect($jpgPath)->toStartWith('menu-items/')
        ->and($jpgRes->json('data.image_url'))->toBe('/storage/'.$jpgPath);
    Storage::disk('public')->assertExists($jpgPath);

    $pngRes = $this->actingAs($ctx['owner'])
        ->post(route('restaurant.menu-items.store'), [
            'menu_category_id' => $ctx['category']->id,
            'name' => 'Mohinga',
            'base_price' => 3500,
            'image' => UploadedFile::fake()->image('mohinga.png', 400, 400),
        ], ['Accept' => 'application/json'])
        ->assertCreated();

    $pngPath = $pngRes->json('data.image');
    expect($pngPath)->toStartWith('menu-items/');
    Storage::disk('public')->assertExists($pngPath);

    $webpRes = $this->actingAs($ctx['owner'])
        ->post(route('restaurant.menu-items.store'), [
            'menu_category_id' => $ctx['category']->id,
            'name' => 'Tea Leaf Salad',
            'base_price' => 3000,
            'image' => UploadedFile::fake()->image('tea-leaf.webp', 400, 400),
        ], ['Accept' => 'application/json'])
        ->assertCreated();

    $webpPath = $webpRes->json('data.image');
    expect($webpPath)->toStartWith('menu-items/');
    Storage::disk('public')->assertExists($webpPath);
});

it('rejects invalid image formats and images larger than 2MB without storing files', function () {
    Storage::fake('public');
    $ctx = createMenuUploadContext(5);

    // Invalid format: PDF
    $this->actingAs($ctx['owner'])
        ->post(route('restaurant.menu-items.store'), [
            'menu_category_id' => $ctx['category']->id,
            'name' => 'Invalid Doc Dish',
            'base_price' => 4000,
            'image' => UploadedFile::fake()->create('menu.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['image']);

    // Invalid image format: GIF (not in jpg, jpeg, png, webp)
    $this->actingAs($ctx['owner'])
        ->post(route('restaurant.menu-items.store'), [
            'menu_category_id' => $ctx['category']->id,
            'name' => 'Animated Dish',
            'base_price' => 4000,
            'image' => UploadedFile::fake()->image('animated.gif', 200, 200),
        ], ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['image']);

    // Oversized image: 2049 KB (> 2MB)
    $this->actingAs($ctx['owner'])
        ->post(route('restaurant.menu-items.store'), [
            'menu_category_id' => $ctx['category']->id,
            'name' => 'Huge Photo Dish',
            'base_price' => 4000,
            'image' => UploadedFile::fake()->image('huge.jpg', 800, 800)->size(2049),
        ], ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['image']);

    expect(Storage::disk('public')->allFiles('menu-items'))->toBe([]);
    expect(MenuItem::count())->toBe(0);
});

it('preserves backward compatibility for string image paths and external URLs', function () {
    Storage::fake('public');
    $ctx = createMenuUploadContext(5);

    $res = $this->actingAs($ctx['owner'])
        ->postJson(route('restaurant.menu-items.store'), [
            'menu_category_id' => $ctx['category']->id,
            'name' => 'Legacy Path Dish',
            'base_price' => 5000,
            'image' => 'https://cdn.example.com/dishes/legacy.jpg',
        ])
        ->assertCreated()
        ->assertJsonPath('data.image', 'https://cdn.example.com/dishes/legacy.jpg')
        ->assertJsonPath('data.image_url', 'https://cdn.example.com/dishes/legacy.jpg');

    $item = MenuItem::findOrFail($res->json('data.id'));

    $this->actingAs($ctx['owner'])
        ->patchJson(route('restaurant.menu-items.update', $item), [
            'image' => 'legacy-menu/bowl.jpg',
        ])
        ->assertOk()
        ->assertJsonPath('data.image', 'legacy-menu/bowl.jpg')
        ->assertJsonPath('data.image_url', '/storage/legacy-menu/bowl.jpg');
});

it('replaces an uploaded image and cleans up the old managed file after commit', function () {
    Storage::fake('public');
    $ctx = createMenuUploadContext(5);

    $createRes = $this->actingAs($ctx['owner'])
        ->post(route('restaurant.menu-items.store'), [
            'menu_category_id' => $ctx['category']->id,
            'name' => 'Fried Dumplings',
            'base_price' => 4800,
            'image' => UploadedFile::fake()->image('old-dumpling.jpg', 400, 400),
        ], ['Accept' => 'application/json'])
        ->assertCreated();

    $item = MenuItem::findOrFail($createRes->json('data.id'));
    $oldPath = $item->image;
    Storage::disk('public')->assertExists($oldPath);

    // Replace via standard Laravel multipart POST + _method=PATCH
    $updateRes = $this->actingAs($ctx['owner'])
        ->post(route('restaurant.menu-items.update', $item), [
            '_method' => 'PATCH',
            'image' => UploadedFile::fake()->image('new-dumpling.png', 500, 500),
        ], ['Accept' => 'application/json'])
        ->assertOk();

    $newPath = $updateRes->json('data.image');
    expect($newPath)->toStartWith('menu-items/')
        ->and($newPath)->not->toBe($oldPath);

    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($newPath);
});

it('removes an uploaded image with remove_image flag and cleans up stored file', function () {
    Storage::fake('public');
    $ctx = createMenuUploadContext(5);

    $createRes = $this->actingAs($ctx['owner'])
        ->post(route('restaurant.menu-items.store'), [
            'menu_category_id' => $ctx['category']->id,
            'name' => 'Coconut Noodles',
            'base_price' => 4200,
            'image' => UploadedFile::fake()->image('coconut.jpg', 400, 400),
        ], ['Accept' => 'application/json'])
        ->assertCreated();

    $item = MenuItem::findOrFail($createRes->json('data.id'));
    $oldPath = $item->image;
    Storage::disk('public')->assertExists($oldPath);

    $this->actingAs($ctx['owner'])
        ->patchJson(route('restaurant.menu-items.update', $item), [
            'remove_image' => true,
        ])
        ->assertOk()
        ->assertJsonPath('data.image', null)
        ->assertJsonPath('data.image_url', null);

    Storage::disk('public')->assertMissing($oldPath);
});

it('deletes the stored image when a menu item is deleted', function () {
    Storage::fake('public');
    $ctx = createMenuUploadContext(5);

    $createRes = $this->actingAs($ctx['owner'])
        ->post(route('restaurant.menu-items.store'), [
            'menu_category_id' => $ctx['category']->id,
            'name' => 'Pork Curry',
            'base_price' => 6000,
            'image' => UploadedFile::fake()->image('pork-curry.jpg', 400, 400),
        ], ['Accept' => 'application/json'])
        ->assertCreated();

    $item = MenuItem::findOrFail($createRes->json('data.id'));
    $storedPath = $item->image;
    Storage::disk('public')->assertExists($storedPath);

    $this->actingAs($ctx['owner'])
        ->deleteJson(route('restaurant.menu-items.destroy', $item))
        ->assertOk();

    expect(MenuItem::find($item->id))->toBeNull();
    Storage::disk('public')->assertMissing($storedPath);
});

it('never deletes external image URLs or unrelated storage files on replace, remove, or delete', function () {
    Storage::fake('public');
    $ctx = createMenuUploadContext(5);

    Storage::disk('public')->put('site/logo/brand.png', 'brand-binary');

    $externalItem = MenuItem::create([
        'restaurant_profile_id' => $ctx['restaurant']->id,
        'menu_category_id' => $ctx['category']->id,
        'name' => 'External Photo Dish',
        'base_price' => 5000,
        'image' => 'https://cdn.example.com/menu-items/external.jpg',
    ]);

    $unrelatedPathItem = MenuItem::create([
        'restaurant_profile_id' => $ctx['restaurant']->id,
        'menu_category_id' => $ctx['category']->id,
        'name' => 'Unrelated Path Dish',
        'base_price' => 5000,
        'image' => 'site/logo/brand.png',
    ]);

    $traversalItem = MenuItem::create([
        'restaurant_profile_id' => $ctx['restaurant']->id,
        'menu_category_id' => $ctx['category']->id,
        'name' => 'Traversal Dish',
        'base_price' => 5000,
        'image' => 'menu-items/../site/logo/brand.png',
    ]);

    // Remove external URL and delete unrelated/traversal items
    $this->actingAs($ctx['owner'])
        ->patchJson(route('restaurant.menu-items.update', $externalItem), ['remove_image' => true])
        ->assertOk()
        ->assertJsonPath('data.image', null);

    $this->actingAs($ctx['owner'])
        ->deleteJson(route('restaurant.menu-items.destroy', $unrelatedPathItem))
        ->assertOk();

    $this->actingAs($ctx['owner'])
        ->deleteJson(route('restaurant.menu-items.destroy', $traversalItem))
        ->assertOk();

    // Unrelated file in public disk MUST remain completely intact
    Storage::disk('public')->assertExists('site/logo/brand.png');

    $service = app(MenuItemImageService::class);
    expect($service->isManagedStoragePath('https://cdn.example.com/menu-items/external.jpg'))->toBeFalse()
        ->and($service->isManagedStoragePath('site/logo/brand.png'))->toBeFalse()
        ->and($service->isManagedStoragePath('menu-items/../site/logo/brand.png'))->toBeFalse()
        ->and($service->isManagedStoragePath('menu-items/valid-file.webp'))->toBeTrue();
});

it('resets moderation to pending when changing or removing an approved item image while keeping operational edits approved', function () {
    Storage::fake('public');
    $ctx = createMenuUploadContext(5);

    $item = MenuItem::create([
        'restaurant_profile_id' => $ctx['restaurant']->id,
        'menu_category_id' => $ctx['category']->id,
        'name' => 'Approved Biryani',
        'base_price' => 7500,
        'image' => 'menu-items/existing-biryani.jpg',
    ]);
    Storage::disk('public')->put('menu-items/existing-biryani.jpg', 'img');
    $item->forceFill([
        'moderation_status' => MenuItem::MODERATION_APPROVED,
        'reviewed_at' => now(),
    ])->save();

    // Operational-only toggle (is_available) keeps approved status and keeps existing image intact
    $this->actingAs($ctx['owner'])
        ->patchJson(route('restaurant.menu-items.update', $item), [
            'is_available' => false,
            'remove_image' => false,
        ])
        ->assertOk()
        ->assertJsonPath('data.moderation_status', MenuItem::MODERATION_APPROVED)
        ->assertJsonPath('data.image', 'menu-items/existing-biryani.jpg');

    Storage::disk('public')->assertExists('menu-items/existing-biryani.jpg');

    // Uploading a new photo on an approved item resets moderation to pending
    $replaceRes = $this->actingAs($ctx['owner'])
        ->post(route('restaurant.menu-items.update', $item), [
            '_method' => 'PATCH',
            'image' => UploadedFile::fake()->image('updated-biryani.jpg', 400, 400),
        ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('data.moderation_status', MenuItem::MODERATION_PENDING);

    $newPath = $replaceRes->json('data.image');
    expect($item->refresh()->reviewed_at)->toBeNull();
    Storage::disk('public')->assertMissing('menu-items/existing-biryani.jpg');
    Storage::disk('public')->assertExists($newPath);

    // Re-approve, then remove_image -> resets moderation back to pending
    $item->forceFill([
        'moderation_status' => MenuItem::MODERATION_APPROVED,
        'reviewed_at' => now(),
    ])->save();

    $this->actingAs($ctx['owner'])
        ->patchJson(route('restaurant.menu-items.update', $item), [
            'remove_image' => true,
        ])
        ->assertOk()
        ->assertJsonPath('data.moderation_status', MenuItem::MODERATION_PENDING)
        ->assertJsonPath('data.image', null);

    Storage::disk('public')->assertMissing($newPath);
});

it('enforces ownership, subscription quota, and content policy rules without leaking orphan uploads', function () {
    Storage::fake('public');

    // 1. Unaccepted content policy blocks upload and leaves zero files on disk
    $unacceptedCtx = createMenuUploadContext(maxMenuItems: 5, acceptPolicy: false);

    $this->actingAs($unacceptedCtx['owner'])
        ->post(route('restaurant.menu-items.store'), [
            'menu_category_id' => $unacceptedCtx['category']->id,
            'name' => 'Blocked Policy Dish',
            'base_price' => 3500,
            'image' => UploadedFile::fake()->image('blocked.jpg', 300, 300),
        ], ['Accept' => 'application/json'])
        ->assertStatus(422);

    expect(Storage::disk('public')->allFiles('menu-items'))->toBe([]);

    // 2. Full menu quota blocks upload and leaves zero orphan files
    $quotaCtx = createMenuUploadContext(maxMenuItems: 1, acceptPolicy: true);

    $firstRes = $this->actingAs($quotaCtx['owner'])
        ->post(route('restaurant.menu-items.store'), [
            'menu_category_id' => $quotaCtx['category']->id,
            'name' => 'Slot One Dish',
            'base_price' => 3500,
            'image' => UploadedFile::fake()->image('slot-1.jpg', 300, 300),
        ], ['Accept' => 'application/json'])
        ->assertCreated();

    $firstItem = MenuItem::findOrFail($firstRes->json('data.id'));
    $firstPath = $firstItem->image;

    $this->actingAs($quotaCtx['owner'])
        ->post(route('restaurant.menu-items.store'), [
            'menu_category_id' => $quotaCtx['category']->id,
            'name' => 'Slot Two Blocked',
            'base_price' => 4000,
            'image' => UploadedFile::fake()->image('slot-2.jpg', 300, 300),
        ], ['Accept' => 'application/json'])
        ->assertStatus(422);

    expect(Storage::disk('public')->allFiles('menu-items'))->toBe([$firstPath]);

    // 3. Another restaurant owner cannot replace, remove, or delete this item's image
    $this->actingAs($quotaCtx['otherOwner'])
        ->post(route('restaurant.menu-items.update', $firstItem), [
            '_method' => 'PATCH',
            'image' => UploadedFile::fake()->image('hijack.jpg', 300, 300),
        ], ['Accept' => 'application/json'])
        ->assertForbidden();

    $this->actingAs($quotaCtx['otherOwner'])
        ->patchJson(route('restaurant.menu-items.update', $firstItem), ['remove_image' => true])
        ->assertForbidden();

    $this->actingAs($quotaCtx['otherOwner'])
        ->deleteJson(route('restaurant.menu-items.destroy', $firstItem))
        ->assertForbidden();

    // 4. Customer cannot upload or modify menu items
    $this->actingAs($quotaCtx['customer'])
        ->post(route('restaurant.menu-items.store'), [
            'menu_category_id' => $quotaCtx['category']->id,
            'name' => 'Customer Hack',
            'base_price' => 1000,
            'image' => UploadedFile::fake()->image('cust.jpg', 300, 300),
        ], ['Accept' => 'application/json'])
        ->assertForbidden();

    Storage::disk('public')->assertExists($firstPath);
    expect(Storage::disk('public')->allFiles('menu-items'))->toBe([$firstPath]);
});

it('handles storage failures safely without deleting the previous image or corrupting the record', function () {
    Storage::fake('public');
    $ctx = createMenuUploadContext(5);

    Storage::disk('public')->put('menu-items/safe-original.jpg', 'original-bytes');
    $item = MenuItem::create([
        'restaurant_profile_id' => $ctx['restaurant']->id,
        'menu_category_id' => $ctx['category']->id,
        'name' => 'Resilient Dish',
        'base_price' => 5500,
        'image' => 'menu-items/safe-original.jpg',
    ]);

    $failingService = Mockery::mock(MenuItemImageService::class)->makePartial();
    $failingService->shouldReceive('store')
        ->once()
        ->andThrow(new RuntimeException('Disk full'));
    $this->app->instance(MenuItemImageService::class, $failingService);

    $this->actingAs($ctx['owner'])
        ->post(route('restaurant.menu-items.update', $item), [
            '_method' => 'PATCH',
            'name' => 'Should Rollback',
            'image' => UploadedFile::fake()->image('replacement.jpg', 300, 300),
        ], ['Accept' => 'application/json'])
        ->assertStatus(500);

    $item->refresh();
    expect($item->name)->toBe('Resilient Dish')
        ->and($item->image)->toBe('menu-items/safe-original.jpg');
    Storage::disk('public')->assertExists('menu-items/safe-original.jpg');
});
