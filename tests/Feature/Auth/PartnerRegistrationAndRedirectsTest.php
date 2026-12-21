<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('partner registration get endpoints return form metadata', function () {
    $this->get(route('register.restaurant'))
        ->assertOk()
        ->assertJson([
            'role' => 'restaurant',
            'submit_url' => route('register.restaurant.store'),
        ]);

    $this->get(route('register.delivery-partner'))
        ->assertOk()
        ->assertJson([
            'role' => 'delivery_partner',
            'submit_url' => route('register.delivery-partner.store'),
        ]);
});

test('restaurant registration creates user, stores nrc and documents, and redirects to restaurant dashboard', function () {
    Storage::fake('local');
    $this->seed(RolePermissionSeeder::class);

    $nrcFront = UploadedFile::fake()->image('nrc_front.jpg');
    $nrcBack = UploadedFile::fake()->image('nrc_back.jpg');
    $businessDoc = UploadedFile::fake()->create('business.pdf', 100, 'application/pdf');

    $response = $this->post(route('register.restaurant.store'), [
        'name' => 'Restaurant Owner',
        'email' => 'owner@apexkitchen.test',
        'phone' => '09111222333',
        'password' => 'Str0ng!Pass1',
        'password_confirmation' => 'Str0ng!Pass1',
        'restaurant_name' => 'Apex Kitchen',
        'restaurant_phone' => '09444555666',
        'description' => 'Local fusion food',
        'nrc_number' => '12/LaMaNa(N)123456',
        'nrc_front_image' => $nrcFront,
        'nrc_back_image' => $nrcBack,
        'business_document' => $businessDoc,
    ]);

    $response->assertRedirect(route('restaurant.dashboard', absolute: false));

    $user = User::where('email', 'owner@apexkitchen.test')->firstOrFail();
    $profile = $user->restaurantProfile;

    expect($user->hasRole('restaurant'))->toBeTrue()
        ->and($user->last_login_at)->not->toBeNull()
        ->and($profile)->not->toBeNull()
        ->and($profile->approval_status)->toBe('pending')
        ->and($profile->name)->toBe('Apex Kitchen')
        ->and($profile->nrc_number)->toBe('12/LaMaNa(N)123456');

    Storage::disk('local')->assertExists($profile->nrc_front_image);
    Storage::disk('local')->assertExists($profile->nrc_back_image);
    Storage::disk('local')->assertExists($profile->business_document);

    $this->actingAs($user)
        ->get(route('restaurant.dashboard'))
        ->assertOk()
        ->assertJson([
            'role' => 'restaurant',
            'approval_status' => 'pending',
        ]);

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('delivery partner registration creates user, stores nrc and documents, and redirects to delivery dashboard', function () {
    Storage::fake('local');
    $this->seed(RolePermissionSeeder::class);

    $nrcFront = UploadedFile::fake()->image('biker_nrc_front.png');
    $licenseDoc = UploadedFile::fake()->create('license.pdf', 120, 'application/pdf');

    $response = $this->post(route('register.delivery-partner.store'), [
        'name' => 'Biker Joe',
        'email' => 'joe@delivery.test',
        'phone' => '09777888999',
        'password' => 'Str0ng!Pass1',
        'password_confirmation' => 'Str0ng!Pass1',
        'vehicle_type' => 'motorcycle',
        'vehicle_number' => 'YGN-1234',
        'nrc_number' => '9/MaHaMa(N)654321',
        'nrc_front_image' => $nrcFront,
        'license_document' => $licenseDoc,
    ]);

    $response->assertRedirect(route('delivery.dashboard', absolute: false));

    $user = User::where('email', 'joe@delivery.test')->firstOrFail();
    $profile = $user->deliveryPartnerProfile;

    expect($user->hasRole('delivery_partner'))->toBeTrue()
        ->and($user->last_login_at)->not->toBeNull()
        ->and($profile)->not->toBeNull()
        ->and($profile->verification_status)->toBe('pending')
        ->and($profile->availability_status)->toBe('offline')
        ->and($profile->nrc_number)->toBe('9/MaHaMa(N)654321');

    Storage::disk('local')->assertExists($profile->nrc_front_image);
    Storage::disk('local')->assertExists($profile->license_document);

    $this->actingAs($user)
        ->get(route('delivery.dashboard'))
        ->assertOk()
        ->assertJson([
            'role' => 'delivery_partner',
            'verification_status' => 'pending',
        ]);

    $this->actingAs($user)
        ->get(route('restaurant.dashboard'))
        ->assertForbidden();
});

test('partner registration requires a unique nrc number', function () {
    $this->seed(RolePermissionSeeder::class);

    $this->post(route('register.delivery-partner.store'), [
        'name' => 'First Biker',
        'email' => 'first@delivery.test',
        'phone' => '09100100100',
        'password' => 'Str0ng!Pass1',
        'password_confirmation' => 'Str0ng!Pass1',
        'vehicle_type' => 'bicycle',
        'nrc_number' => '12/KaMaYa(N)111111',
    ])->assertRedirect(route('delivery.dashboard', absolute: false));

    $this->post('/logout');

    $this->post(route('register.delivery-partner.store'), [
        'name' => 'Second Biker',
        'email' => 'second@delivery.test',
        'phone' => '09200200200',
        'password' => 'Str0ng!Pass1',
        'password_confirmation' => 'Str0ng!Pass1',
        'vehicle_type' => 'bicycle',
        'nrc_number' => '12/KaMaYa(N)111111',
    ])->assertSessionHasErrors('nrc_number');
});

test('login redirects each role to its own dashboard route', function () {
    $this->seed(RolePermissionSeeder::class);

    $cases = [
        'admin' => 'admin.dashboard',
        'restaurant' => 'restaurant.dashboard',
        'delivery_partner' => 'delivery.dashboard',
        'customer' => 'dashboard',
    ];

    foreach ($cases as $roleSlug => $expectedRoute) {
        $role = Role::where('slug', $roleSlug)->firstOrFail();
        $user = User::factory()->create(['role_id' => $role->id]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route($expectedRoute, absolute: false));

        $this->post('/logout');
    }
});
