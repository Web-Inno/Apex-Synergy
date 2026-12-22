<?php

use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Js;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class]);
});

function createMenuBladeContext(): array
{
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $otherOwner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Golden Bowl Kitchen',
        'slug' => 'golden-bowl-'.uniqid(),
        'phone' => '09540001111',
        'approval_status' => 'approved',
    ]);

    RestaurantProfile::create([
        'user_id' => $otherOwner->id,
        'name' => 'Other Kitchen',
        'slug' => 'other-kitchen-'.uniqid(),
        'phone' => '09540002222',
        'approval_status' => 'approved',
    ]);

    $category = MenuCategory::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Noodles',
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $itemWithPhoto = MenuItem::create([
        'restaurant_profile_id' => $restaurant->id,
        'menu_category_id' => $category->id,
        'name' => 'Shan Noodles',
        'description' => 'Classic Shan noodles with chicken.',
        'image' => 'menu-items/shan-noodles.jpg',
        'base_price' => 4500,
        'is_available' => true,
    ]);
    $itemWithPhoto->forceFill([
        'moderation_status' => MenuItem::MODERATION_APPROVED,
        'reviewed_at' => now(),
    ])->save();

    $itemWithoutPhoto = MenuItem::create([
        'restaurant_profile_id' => $restaurant->id,
        'menu_category_id' => $category->id,
        'name' => 'Mohinga',
        'base_price' => 3500,
        'is_available' => true,
    ]);

    return compact('owner', 'otherOwner', 'customer', 'restaurant', 'category', 'itemWithPhoto', 'itemWithoutPhoto');
}

it('renders the menu management index page with photo upload, edit/view/delete actions, and wired endpoints', function () {
    $ctx = createMenuBladeContext();

    $this->actingAs($ctx['owner'])
        ->get(route('restaurant.pages.menu.index'))
        ->assertOk()
        ->assertSee('Quick Add Menu Item')
        ->assertSee('Add Dish (Full Form)')
        ->assertSee('Upload Photo')
        ->assertSee('accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"', false)
        ->assertSee('Delete Menu Item')
        ->assertSee(Js::from(route('restaurant.menu-items.index'))->toHtml(), false)
        ->assertSee(Js::from(route('restaurant.menu-items.store'))->toHtml(), false)
        ->assertSee(route('restaurant.pages.menu.create'), false);

    $this->actingAs($ctx['customer'])
        ->get(route('restaurant.pages.menu.index'))
        ->assertForbidden();
});

it('renders the menu create page with real file picker and multipart submission', function () {
    $ctx = createMenuBladeContext();

    $this->actingAs($ctx['owner'])
        ->get(route('restaurant.pages.menu.create'))
        ->assertOk()
        ->assertSee('Add New Menu Item')
        ->assertSee('Choose Image File')
        ->assertSee('type="file"', false)
        ->assertSee('new FormData()', false)
        ->assertSee(Js::from(route('restaurant.menu-items.store'))->toHtml(), false);
});

it('renders menu show and edit pages with dish photo preview, replace/remove controls, and ownership protection', function () {
    $ctx = createMenuBladeContext();

    // Show page with uploaded photo
    $this->actingAs($ctx['owner'])
        ->get(route('restaurant.pages.menu.show', $ctx['itemWithPhoto']))
        ->assertOk()
        ->assertSee('Shan Noodles')
        ->assertSee('/storage/menu-items/shan-noodles.jpg', false)
        ->assertSee('Edit Item');

    // Show page without photo displays placeholder + Upload Photo link
    $this->actingAs($ctx['owner'])
        ->get(route('restaurant.pages.menu.show', $ctx['itemWithoutPhoto']))
        ->assertOk()
        ->assertSee('No Dish Photo')
        ->assertSee('Upload Photo');

    // Edit page for approved item renders photo manager, remove_image support, and moderation re-review modal
    $this->actingAs($ctx['owner'])
        ->get(route('restaurant.pages.menu.edit', $ctx['itemWithPhoto']))
        ->assertOk()
        ->assertSee('Edit Menu Item')
        ->assertSee('Confirm Moderation Re-Review')
        ->assertSee('Remove Photo')
        ->assertSee('remove_image')
        ->assertSee(Js::from('/storage/menu-items/shan-noodles.jpg')->toHtml(), false);

    // Other restaurant owner receives 403 on show and edit
    $this->actingAs($ctx['otherOwner'])
        ->get(route('restaurant.pages.menu.show', $ctx['itemWithPhoto']))
        ->assertForbidden();

    $this->actingAs($ctx['otherOwner'])
        ->get(route('restaurant.pages.menu.edit', $ctx['itemWithPhoto']))
        ->assertForbidden();
});
