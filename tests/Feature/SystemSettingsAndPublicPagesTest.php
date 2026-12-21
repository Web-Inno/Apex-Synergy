<?php

use App\Models\Permission;
use App\Models\PublicPage;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingsAndPagesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('settings allowlist rejects arbitrary keys and invalid typed values', function () {
    $this->seed(RolePermissionSeeder::class);
    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);

    // Arbitrary key rejected
    $this->actingAs($admin)
        ->putJson(route('admin.settings.upsert'), [
            'key' => 'secret_api_key',
            'value' => 'should-fail',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['key']);

    // Invalid email rejected
    $this->actingAs($admin)
        ->putJson(route('admin.settings.upsert'), [
            'key' => 'contact_email',
            'value' => 'not-an-email',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['value']);

    // Invalid social URL rejected
    $this->actingAs($admin)
        ->putJson(route('admin.settings.upsert'), [
            'key' => 'social_links',
            'value' => ['facebook' => 'not-a-url'],
        ])
        ->assertUnprocessable();

    // Valid update persists and immediately invalidates public cache
    $this->getJson(route('settings.public'))
        ->assertOk()
        ->assertJsonPath('data.site_name', 'Apex Synergy');

    $this->actingAs($admin)
        ->putJson(route('admin.settings.upsert'), [
            'key' => 'site_name',
            'value' => 'Apex Food Express',
        ])
        ->assertOk()
        ->assertJsonPath('data.value', 'Apex Food Express');

    $this->getJson(route('settings.public'))
        ->assertOk()
        ->assertJsonPath('data.site_name', 'Apex Food Express');

    // Home view renders updated dynamic site name
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Apex Food Express');
});

test('public settings never expose non-public rows', function () {
    SystemSetting::create([
        'key' => 'internal_only_key',
        'value' => 'super-secret',
        'group' => 'internal',
        'type' => 'string',
        'is_public' => false,
    ]);

    $response = $this->getJson(route('settings.public'))->assertOk();

    expect($response->json('data'))->not->toHaveKey('internal_only_key');
});

test('logo upload stores image on public disk and saves only the path', function () {
    Storage::fake('public');
    $this->seed(RolePermissionSeeder::class);
    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);

    $file = UploadedFile::fake()->image('brand-logo.png', 200, 200);

    $res = $this->actingAs($admin)
        ->postJson(route('admin.settings.logo.upload'), ['logo' => $file])
        ->assertOk()
        ->assertJsonStructure(['data' => ['site_logo_path', 'site_logo_url']]);

    $path = $res->json('data.site_logo_path');
    Storage::disk('public')->assertExists($path);

    expect(SystemSetting::where('key', 'site_logo_path')->value('value'))->toBe($path);

    $this->getJson(route('settings.public'))
        ->assertOk()
        ->assertJsonPath('data.site_logo_path', $path);
});

test('admin settings and public pages require settings.manage permission', function () {
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $customerRole = Role::where('slug', 'customer')->firstOrFail();

    $customer = User::factory()->create(['role_id' => $customerRole->id]);
    $admin = User::factory()->create(['role_id' => $adminRole->id]);

    // Non-admin blocked
    $this->actingAs($customer)
        ->putJson(route('admin.settings.upsert'), ['key' => 'site_name', 'value' => 'Hacked'])
        ->assertForbidden();

    // Admin without settings.manage blocked
    $settingsPermId = Permission::where('slug', 'settings.manage')->value('id');
    $adminRole->permissions()->detach($settingsPermId);

    $this->actingAs($admin)
        ->putJson(route('admin.settings.upsert'), ['key' => 'site_name', 'value' => 'Blocked'])
        ->assertForbidden();

    $this->actingAs($admin)
        ->postJson(route('admin.public-pages.store'), ['slug' => 'terms', 'title' => 'Terms'])
        ->assertForbidden();
});

test('public pages and faqs support slug lookup, publish gating, and fallback placeholders', function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(SiteSettingsAndPagesSeeder::class);
    $this->seed(SiteSettingsAndPagesSeeder::class);

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);

    // Seeded demo pages start unpublished and marked is_demo
    $about = PublicPage::where('slug', 'about-us')->firstOrFail();
    expect($about->is_published)->toBeFalse()
        ->and($about->is_demo)->toBeTrue();

    // Unpublished slug returns 404
    $this->getJson(route('pages.show', 'privacy-policy'))->assertNotFound();

    // /about-us and /contact-us fall back cleanly when unpublished
    $this->getJson(route('about'))
        ->assertOk()
        ->assertJsonPath('page', 'about')
        ->assertJsonPath('site.site_name', 'Apex Synergy');

    $this->getJson(route('contact'))
        ->assertOk()
        ->assertJsonPath('page', 'contact')
        ->assertJsonStructure(['contact' => ['contact_email', 'contact_phone', 'contact_address', 'social_links']]);

    // Admin publishes page & adds published FAQ
    $this->actingAs($admin)
        ->patchJson(route('admin.public-pages.update', $about), [
            'title' => 'About Us Official',
            'content' => 'Official about content.',
            'is_published' => true,
        ])
        ->assertOk();

    $this->actingAs($admin)
        ->postJson(route('admin.public-pages.faqs.store', $about), [
            'question' => 'Is delivery fast?',
            'answer' => 'Yes, typically under 35 minutes.',
            'is_published' => true,
        ])
        ->assertCreated();

    $this->getJson(route('about'))
        ->assertOk()
        ->assertJsonPath('data.title', 'About Us Official')
        ->assertJsonCount(1, 'data.faqs');

    $this->getJson(route('pages.show', 'about-us'))
        ->assertOk()
        ->assertJsonPath('data.slug', 'about-us')
        ->assertJsonCount(1, 'data.faqs');
});

test('admin can dynamically update and publish privacy policy and terms and conditions', function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(SiteSettingsAndPagesSeeder::class);

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);

    $privacy = PublicPage::where('slug', 'privacy-policy')->firstOrFail();
    $terms = PublicPage::where('slug', 'terms-and-conditions')->firstOrFail();

    // Unpublished pages fall back cleanly on public routes
    $this->getJson(route('privacy'))
        ->assertOk()
        ->assertJsonPath('page', 'privacy')
        ->assertJsonPath('data.slug', 'privacy-policy');

    $this->getJson(route('terms'))
        ->assertOk()
        ->assertJsonPath('page', 'terms')
        ->assertJsonPath('data.slug', 'terms-and-conditions');

    // Admin fetches and updates both pages via admin dashboard endpoints
    $this->actingAs($admin)
        ->getJson(route('admin.public-pages.show', $privacy))
        ->assertOk()
        ->assertJsonPath('data.slug', 'privacy-policy');

    $this->actingAs($admin)
        ->patchJson(route('admin.public-pages.update', $privacy), [
            'version' => '2.1.0',
            'title' => 'Apex Synergy Privacy Policy',
            'content' => 'Updated privacy notice from admin.',
            'is_published' => true,
        ])
        ->assertOk()
        ->assertJsonPath('data.is_demo', false);

    $this->actingAs($admin)
        ->patchJson(route('admin.public-pages.update', $terms), [
            'version' => '1.2.0',
            'title' => 'Apex Synergy Terms & Conditions',
            'content' => 'Updated terms and conditions from admin.',
            'is_published' => true,
        ])
        ->assertOk()
        ->assertJsonPath('data.is_demo', false);

    $this->getJson(route('privacy'))
        ->assertOk()
        ->assertJsonPath('data.version', '2.1.0')
        ->assertJsonPath('data.title', 'Apex Synergy Privacy Policy')
        ->assertJsonPath('data.content', 'Updated privacy notice from admin.');

    $this->getJson(route('terms'))
        ->assertOk()
        ->assertJsonPath('data.version', '1.2.0')
        ->assertJsonPath('data.title', 'Apex Synergy Terms & Conditions')
        ->assertJsonPath('data.content', 'Updated terms and conditions from admin.');
});
