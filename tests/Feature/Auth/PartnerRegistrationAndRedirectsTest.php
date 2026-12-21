<?php

use App\Contracts\SmsSender;
use App\Models\OtpCode;
use App\Models\PendingRegistration;
use App\Models\Role;
use App\Models\User;
use App\Services\OtpChallengeService;
use App\Services\Sms\FakeSmsSender;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->app->instance(SmsSender::class, new FakeSmsSender);
});

test('partner registration get endpoints render browser forms and return json metadata when requested', function () {
    $this->get(route('register.restaurant'))
        ->assertOk()
        ->assertSee('Restaurant Registration')
        ->assertSee(route('register.restaurant.store'));

    $this->get(route('register.delivery-partner'))
        ->assertOk()
        ->assertSee('Delivery Partner Registration')
        ->assertSee(route('register.delivery-partner.store'));

    $this->getJson(route('register.restaurant'))
        ->assertOk()
        ->assertJson([
            'role' => 'restaurant',
            'submit_url' => route('register.restaurant.store'),
        ]);

    $this->getJson(route('register.delivery-partner'))
        ->assertOk()
        ->assertJson([
            'role' => 'delivery_partner',
            'submit_url' => route('register.delivery-partner.store'),
        ]);
});

test('restaurant registration requires email otp verification, stores nrc, and remains pending admin approval', function () {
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

    $this->assertGuest();
    expect(User::where('email', 'owner@apexkitchen.test')->exists())->toBeFalse();

    $pending = PendingRegistration::where('email', 'owner@apexkitchen.test')->firstOrFail();
    $response->assertRedirect(route('register.verify.show', ['token' => $pending->token], absolute: false));

    $emailOtp = $pending->otpCodes()->where('channel', 'email')->firstOrFail();
    $emailOtp->forceFill(['code' => Hash::make('111222')])->save();
    $phoneOtp = $pending->otpCodes()->where('channel', 'sms')->firstOrFail();
    $phoneOtp->forceFill(['code' => Hash::make('555666')])->save();

    $this->post(route('register.verify.email', $pending->token), ['code' => '111222'])
        ->assertRedirect(route('register.verify.show', ['token' => $pending->token], absolute: false));

    $this->assertGuest();

    $this->post(route('register.verify.phone', $pending->token), ['code' => '555666'])
        ->assertRedirect(route('restaurant.dashboard', absolute: false));

    $this->assertAuthenticated();
    $user = User::where('email', 'owner@apexkitchen.test')->firstOrFail();
    $profile = $user->restaurantProfile;

    expect($user->hasRole('restaurant'))->toBeTrue()
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->phone)->toBe('+959111222333')
        ->and($user->last_login_at)->not->toBeNull()
        ->and($profile)->not->toBeNull()
        ->and($profile->approval_status)->toBe('pending')
        ->and($profile->name)->toBe('Apex Kitchen')
        ->and($profile->nrc_number)->toBe('12/LaMaNa(N)123456');

    Storage::disk('local')->assertExists($profile->nrc_front_image);
    Storage::disk('local')->assertExists($profile->nrc_back_image);
    Storage::disk('local')->assertExists($profile->business_document);

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('delivery partner registration requires email otp verification and remains pending verification', function () {
    Storage::fake('local');
    $this->seed(RolePermissionSeeder::class);

    $nrcFront = UploadedFile::fake()->image('biker_nrc_front.png');
    $nrcBack = UploadedFile::fake()->image('biker_nrc_back.png');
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
        'nrc_back_image' => $nrcBack,
        'license_document' => $licenseDoc,
    ]);

    $pending = PendingRegistration::where('email', 'joe@delivery.test')->firstOrFail();
    $response->assertRedirect(route('register.verify.show', ['token' => $pending->token], absolute: false));

    $emailOtp = $pending->otpCodes()->where('channel', 'email')->firstOrFail();
    $emailOtp->forceFill(['code' => Hash::make('333444')])->save();
    $phoneOtp = $pending->otpCodes()->where('channel', 'sms')->firstOrFail();
    $phoneOtp->forceFill(['code' => Hash::make('777888')])->save();

    $this->post(route('register.verify.email', $pending->token), ['code' => '333444'])
        ->assertRedirect(route('register.verify.show', ['token' => $pending->token], absolute: false));

    $this->post(route('register.verify.phone', $pending->token), ['code' => '777888'])
        ->assertRedirect(route('delivery.dashboard', absolute: false));

    $user = User::where('email', 'joe@delivery.test')->firstOrFail();
    $profile = $user->deliveryPartnerProfile;

    expect($user->hasRole('delivery_partner'))->toBeTrue()
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($profile->verification_status)->toBe('pending')
        ->and($profile->availability_status)->toBe('offline');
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
        'nrc_front_image' => UploadedFile::fake()->image('first_front.png'),
        'nrc_back_image' => UploadedFile::fake()->image('first_back.png'),
    ])->assertRedirect();

    $pending = PendingRegistration::where('email', 'first@delivery.test')->firstOrFail();
    $pending->otpCodes()->where('channel', 'email')->firstOrFail()->forceFill(['code' => Hash::make('123456')])->save();
    $pending->otpCodes()->where('channel', 'sms')->firstOrFail()->forceFill(['code' => Hash::make('654321')])->save();
    $this->post(route('register.verify.email', $pending->token), ['code' => '123456']);
    $this->post(route('register.verify.phone', $pending->token), ['code' => '654321']);
    $this->post('/logout');

    $this->post(route('register.delivery-partner.store'), [
        'name' => 'Second Biker',
        'email' => 'second@delivery.test',
        'phone' => '09200200200',
        'password' => 'Str0ng!Pass1',
        'password_confirmation' => 'Str0ng!Pass1',
        'vehicle_type' => 'bicycle',
        'nrc_number' => '12/KaMaYa(N)111111',
        'nrc_front_image' => UploadedFile::fake()->image('second_front.png'),
        'nrc_back_image' => UploadedFile::fake()->image('second_back.png'),
    ])->assertSessionHasErrors('nrc_number');
});

test('partner registration requires both NRC card images', function () {
    $this->seed(RolePermissionSeeder::class);

    $this->post(route('register.delivery-partner.store'), [
        'name' => 'Missing NRC Images',
        'email' => 'missing-images@delivery.test',
        'phone' => '09300300300',
        'password' => 'Str0ng!Pass1',
        'password_confirmation' => 'Str0ng!Pass1',
        'vehicle_type' => 'bicycle',
        'nrc_number' => '12/KaMaYa(N)222222',
    ])->assertSessionHasErrors(['nrc_front_image', 'nrc_back_image']);
});

test('login redirects each role to its own dashboard route', function () {
    Mail::fake();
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

        $response->assertRedirect(route('otp.verify.form', ['email' => $user->email]));
        $this->assertGuest();

        $otp = OtpCode::where('channel', OtpChallengeService::CHANNEL_EMAIL)
            ->where('purpose', OtpChallengeService::PURPOSE_LOGIN_EMAIL)
            ->where('user_id', $user->id)
            ->whereNull('used_at')
            ->firstOrFail();
        $otp->forceFill(['code' => Hash::make('123456')])->save();

        $verifyResponse = $this->post(route('otp.verify'), [
            'email' => $user->email,
            'code' => '123456',
        ]);

        $verifyResponse->assertRedirect(route($expectedRoute, absolute: false));

        $this->post('/logout');
    }
});

test('each role dashboard renders its own starting page and customer dashboard redirects other roles', function () {
    $this->seed(RolePermissionSeeder::class);

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $restaurant = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $delivery = User::factory()->create(['role_id' => Role::where('slug', 'delivery_partner')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);

    $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Platform Administration');
    $this->actingAs($restaurant)->get(route('restaurant.dashboard'))->assertOk()->assertSee('Restaurant Partner');
    $this->actingAs($delivery)->get(route('delivery.dashboard'))->assertOk()->assertSee('Rider Hub');
    $this->actingAs($customer)->get(route('dashboard'))->assertOk()->assertSee('Customer Portal');

    $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
    $this->actingAs($restaurant)->get(route('dashboard'))->assertRedirect(route('restaurant.dashboard'));
    $this->actingAs($delivery)->get(route('dashboard'))->assertRedirect(route('delivery.dashboard'));
});

test('nrc regions api returns all 14 myanmar states and township codes', function () {
    $res = $this->getJson(route('nrc.regions'))->assertOk();

    expect($res->json('regions'))->toHaveCount(14)
        ->and($res->json('regions.12.townships'))->toContain('KaMaYa')
        ->and(array_column($res->json('types'), 'code'))->toContain('N', 'E', 'P');
});

test('partner registration rejects oversized nrc images, invalid phone, and invalid nrc format', function () {
    $this->seed(RolePermissionSeeder::class);

    $oversizedFront = UploadedFile::fake()->create('front.jpg', 5000, 'image/jpeg');
    $oversizedBack = UploadedFile::fake()->create('back.png', 5000, 'image/png');

    $this->post(route('register.restaurant.store'), [
        'name' => 'Owner',
        'email' => 'invalid@apexkitchen.test',
        'phone' => 'abc',
        'password' => 'Str0ng!Pass1',
        'password_confirmation' => 'Str0ng!Pass1',
        'restaurant_name' => 'Apex Kitchen',
        'restaurant_phone' => 'xyz',
        'nrc_number' => 'bad-nrc',
        'nrc_front_image' => $oversizedFront,
        'nrc_back_image' => $oversizedBack,
    ])->assertSessionHasErrors([
        'phone',
        'restaurant_phone',
        'nrc_number',
        'nrc_front_image',
        'nrc_back_image',
    ]);
});
