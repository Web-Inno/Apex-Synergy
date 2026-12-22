<?php

use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Js;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class]);
});

function createStoreProfileMediaContext(): array
{
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Golden Bowl Noodle House',
        'slug' => 'golden-bowl-'.uniqid(),
        'phone' => '09500000001',
        'approval_status' => 'approved',
    ]);

    return compact('owner', 'customer', 'restaurant');
}

it('renders the partner store profile page with logo and cover upload controls', function () {
    $ctx = createStoreProfileMediaContext();

    $this->actingAs($ctx['owner'])
        ->get(route('restaurant.pages.profile.show'))
        ->assertOk()
        ->assertSee('Golden Bowl Noodle House')
        ->assertSee('Upload Store Logo')
        ->assertSee('Upload Cover')
        ->assertSee(Js::from(route('restaurant.profile.media.update'))->toHtml(), false);
});

it('uploads, replaces, and removes store logo and cover banner safely while protecting external and unrelated files', function () {
    Storage::fake('public');
    $ctx = createStoreProfileMediaContext();

    // 1. Upload logo + cover
    $uploadRes = $this->actingAs($ctx['owner'])
        ->post(route('restaurant.profile.media.update'), [
            'logo' => UploadedFile::fake()->image('store-logo.png', 300, 300),
            'cover_image' => UploadedFile::fake()->image('store-cover.webp', 1200, 400),
        ], ['Accept' => 'application/json'])
        ->assertOk();

    $logoPath1 = $uploadRes->json('data.logo');
    $coverPath1 = $uploadRes->json('data.cover_image');

    expect($logoPath1)->toStartWith('restaurants/logos/')
        ->and($uploadRes->json('data.logo_url'))->toBe('/storage/'.$logoPath1)
        ->and($coverPath1)->toStartWith('restaurants/covers/')
        ->and($uploadRes->json('data.cover_image_url'))->toBe('/storage/'.$coverPath1);

    Storage::disk('public')->assertExists($logoPath1);
    Storage::disk('public')->assertExists($coverPath1);

    // 2. Replace logo -> old logo deleted, cover untouched
    $replaceRes = $this->actingAs($ctx['owner'])
        ->post(route('restaurant.profile.media.update'), [
            'logo' => UploadedFile::fake()->image('new-logo.jpg', 300, 300),
        ], ['Accept' => 'application/json'])
        ->assertOk();

    $logoPath2 = $replaceRes->json('data.logo');
    expect($logoPath2)->not->toBe($logoPath1);
    Storage::disk('public')->assertMissing($logoPath1);
    Storage::disk('public')->assertExists($logoPath2);
    Storage::disk('public')->assertExists($coverPath1);

    // 3. Remove logo and cover -> both cleared & managed files deleted
    $this->actingAs($ctx['owner'])
        ->postJson(route('restaurant.profile.media.update'), [
            'remove_logo' => true,
            'remove_cover_image' => true,
        ])
        ->assertOk()
        ->assertJsonPath('data.logo', null)
        ->assertJsonPath('data.cover_image', null);

    Storage::disk('public')->assertMissing($logoPath2);
    Storage::disk('public')->assertMissing($coverPath1);

    // 4. External URL & unrelated file are NEVER deleted
    Storage::disk('public')->put('site/logo/brand.png', 'keep-me');
    $ctx['restaurant']->forceFill([
        'logo' => 'https://cdn.example.com/logo.png',
        'cover_image' => 'site/logo/brand.png',
    ])->save();

    $this->actingAs($ctx['owner'])
        ->postJson(route('restaurant.profile.media.update'), [
            'remove_logo' => true,
            'remove_cover_image' => true,
        ])
        ->assertOk();

    Storage::disk('public')->assertExists('site/logo/brand.png');
});

it('validates format, 2MB size limit, empty requests, and restaurant role authorization', function () {
    Storage::fake('public');
    $ctx = createStoreProfileMediaContext();

    // Empty request -> 422
    $this->actingAs($ctx['owner'])
        ->postJson(route('restaurant.profile.media.update'), [])
        ->assertStatus(422);

    // Invalid format -> 422
    $this->actingAs($ctx['owner'])
        ->post(route('restaurant.profile.media.update'), [
            'logo' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['logo']);

    // Oversized (> 2MB) -> 422
    $this->actingAs($ctx['owner'])
        ->post(route('restaurant.profile.media.update'), [
            'cover_image' => UploadedFile::fake()->image('huge.jpg', 1200, 600)->size(2049),
        ], ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['cover_image']);

    // Customer forbidden -> 403
    $this->actingAs($ctx['customer'])
        ->post(route('restaurant.profile.media.update'), [
            'logo' => UploadedFile::fake()->image('cust.jpg', 200, 200),
        ], ['Accept' => 'application/json'])
        ->assertForbidden();

    expect(Storage::disk('public')->allFiles('restaurants'))->toBe([]);
});
