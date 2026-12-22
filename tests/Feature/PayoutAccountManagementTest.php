<?php

use App\Models\AuditLog;
use App\Models\DeliveryPartnerProfile;
use App\Models\PaymentMethod;
use App\Models\PayoutAccount;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\Settlement;
use App\Models\User;
use Database\Seeders\PaymentMethodSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function seedPayoutContext(): array
{
    test()->seed(RolePermissionSeeder::class);
    test()->seed(PaymentMethodSeeder::class);

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $owner1 = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $owner2 = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $rider1User = User::factory()->create(['role_id' => Role::where('slug', 'delivery_partner')->value('id')]);
    $rider2User = User::factory()->create(['role_id' => Role::where('slug', 'delivery_partner')->value('id')]);

    $restaurant1 = RestaurantProfile::create([
        'user_id' => $owner1->id,
        'name' => 'Golden Kitchen',
        'slug' => 'golden-kitchen-payout',
        'phone' => '09500111001',
        'approval_status' => 'approved',
    ]);
    $restaurant2 = RestaurantProfile::create([
        'user_id' => $owner2->id,
        'name' => 'Silver Kitchen',
        'slug' => 'silver-kitchen-payout',
        'phone' => '09500111002',
        'approval_status' => 'approved',
    ]);

    $rider1 = DeliveryPartnerProfile::create([
        'user_id' => $rider1User->id,
        'vehicle_type' => 'motorcycle',
        'verification_status' => 'approved',
        'availability_status' => 'available',
    ]);
    $rider2 = DeliveryPartnerProfile::create([
        'user_id' => $rider2User->id,
        'vehicle_type' => 'bicycle',
        'verification_status' => 'approved',
        'availability_status' => 'available',
    ]);

    $kbz = PaymentMethod::where('code', 'kbzpay')->firstOrFail();
    $wave = PaymentMethod::where('code', 'wavepay')->firstOrFail();
    $bank = PaymentMethod::where('code', 'bank_transfer')->firstOrFail();

    return compact('admin', 'owner1', 'owner2', 'rider1User', 'rider2User', 'restaurant1', 'restaurant2', 'rider1', 'rider2', 'kbz', 'wave', 'bank');
}

test('restaurant and rider can register multiple providers with the same phone and duplicates are blocked', function () {
    Storage::fake('local');
    $ctx = seedPayoutContext();

    // Restaurant registers KBZPay and WavePay with the exact same phone number
    $kbzRes = $this->actingAs($ctx['owner1'])
        ->postJson(route('restaurant.payout-accounts.store'), [
            'payment_method_id' => $ctx['kbz']->id,
            'account_holder_name' => 'Aung Aung',
            'receiving_phone' => '09123456789',
            'qr_image' => UploadedFile::fake()->image('kbz-qr.png', 200, 200),
        ])
        ->assertCreated()
        ->assertJsonPath('data.is_default', true)
        ->assertJsonPath('data.verification_status', 'pending');

    $this->actingAs($ctx['owner1'])
        ->postJson(route('restaurant.payout-accounts.store'), [
            'payment_method_id' => $ctx['wave']->id,
            'account_holder_name' => 'Aung Aung',
            'receiving_phone' => '09123456789',
        ])
        ->assertCreated()
        ->assertJsonPath('data.is_default', false);

    // Duplicate same provider + same phone for same restaurant is rejected
    $this->actingAs($ctx['owner1'])
        ->postJson(route('restaurant.payout-accounts.store'), [
            'payment_method_id' => $ctx['kbz']->id,
            'account_holder_name' => 'Aung Aung',
            'receiving_phone' => '09123456789',
        ])
        ->assertStatus(422);

    // Rider registers multiple accounts (KBZPay + Bank)
    $this->actingAs($ctx['rider1User'])
        ->postJson(route('delivery.payout-accounts.store'), [
            'payment_method_id' => $ctx['kbz']->id,
            'account_holder_name' => 'Rider One',
            'receiving_phone' => '09123456789',
        ])
        ->assertCreated();

    $this->actingAs($ctx['rider1User'])
        ->postJson(route('delivery.payout-accounts.store'), [
            'payment_method_id' => $ctx['bank']->id,
            'account_holder_name' => 'Rider One',
            'bank_account_number' => '112233445566',
        ])
        ->assertCreated();

    expect(PayoutAccount::where('owner_type', RestaurantProfile::class)->where('owner_id', $ctx['restaurant1']->id)->count())->toBe(2)
        ->and(PayoutAccount::where('owner_type', DeliveryPartnerProfile::class)->where('owner_id', $ctx['rider1']->id)->count())->toBe(2);

    // QR image stored privately on local disk
    $account = PayoutAccount::findOrFail($kbzRes->json('data.id'));
    Storage::disk('local')->assertExists($account->qr_image_path);
});

test('unauthorized users cannot view or modify another restaurant or rider payout account', function () {
    $ctx = seedPayoutContext();

    $res = $this->actingAs($ctx['owner1'])
        ->postJson(route('restaurant.payout-accounts.store'), [
            'payment_method_id' => $ctx['kbz']->id,
            'account_holder_name' => 'Owner One',
            'receiving_phone' => '09777888999',
        ])
        ->assertCreated();

    $accountId = $res->json('data.id');

    $this->actingAs($ctx['owner2'])
        ->patchJson(route('restaurant.payout-accounts.update', $accountId), [
            'account_holder_name' => 'Hijacked',
        ])
        ->assertForbidden();

    $this->actingAs($ctx['rider1User'])
        ->patchJson(route('delivery.payout-accounts.default', $accountId))
        ->assertForbidden();
});

test('admin approval, rejection, suspension, and owner edit re-verification work with audit logs', function () {
    $ctx = seedPayoutContext();

    $res = $this->actingAs($ctx['owner1'])
        ->postJson(route('restaurant.payout-accounts.store'), [
            'payment_method_id' => $ctx['kbz']->id,
            'account_holder_name' => 'Owner One',
            'receiving_phone' => '09777888999',
        ])
        ->assertCreated();
    $accountId = $res->json('data.id');

    // Rejection requires reason
    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.payout-accounts.verify', $accountId), [
            'verification_status' => 'rejected',
        ])
        ->assertStatus(422);

    // Approve account
    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.payout-accounts.verify', $accountId), [
            'verification_status' => 'approved',
        ])
        ->assertOk()
        ->assertJsonPath('data.verification_status', 'approved');

    // Admin list masks sensitive receiving phone
    $this->actingAs($ctx['admin'])
        ->getJson(route('admin.payout-accounts.index'))
        ->assertOk()
        ->assertJsonMissing(['receiving_phone' => '+959777888999']);

    // Editing sensitive details on an approved account resets it to pending for re-verification
    $this->actingAs($ctx['owner1'])
        ->patchJson(route('restaurant.payout-accounts.update', $accountId), [
            'receiving_phone' => '09666555444',
        ])
        ->assertOk()
        ->assertJsonPath('data.verification_status', 'pending');

    expect(AuditLog::where('action', 'payout_account.approved')->where('auditable_id', $accountId)->exists())->toBeTrue()
        ->and(AuditLog::where('action', 'payout_account.updated')->where('auditable_id', $accountId)->exists())->toBeTrue();
});

test('settlements require approved active payout accounts and preserve immutable payout snapshots', function () {
    Storage::fake('local');
    $ctx = seedPayoutContext();

    $accRes = $this->actingAs($ctx['owner1'])
        ->postJson(route('restaurant.payout-accounts.store'), [
            'payment_method_id' => $ctx['kbz']->id,
            'account_holder_name' => 'Aung Aung',
            'receiving_phone' => '09123456789',
        ])
        ->assertCreated();
    $accountId = $accRes->json('data.id');

    $settlement = Settlement::create([
        'restaurant_profile_id' => $ctx['restaurant1']->id,
        'settlement_type' => Settlement::TYPE_RESTAURANT_PAYOUT,
        'amount' => 50000,
        'status' => Settlement::STATUS_PENDING,
        'reference' => 'STL-PAYOUT-1',
    ]);

    // Pending (unapproved) account cannot be used to process settlement
    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.settlements.process', $settlement), [
            'status' => 'processed',
            'payout_account_id' => $accountId,
        ])
        ->assertStatus(422);

    // Approve the account
    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.payout-accounts.verify', $accountId), [
            'verification_status' => 'approved',
        ])
        ->assertOk();

    // Process settlement with approved account + external ref + receipt
    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.settlements.process', $settlement), [
            'status' => 'processed',
            'payout_account_id' => $accountId,
            'external_transaction_reference' => 'KBZ-EXT-9988',
            'transfer_receipt' => UploadedFile::fake()->image('receipt.png'),
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'processed')
        ->assertJsonPath('data.external_transaction_reference', 'KBZ-EXT-9988')
        ->assertJsonPath('data.payout_account_snapshot.account_holder_name', 'Aung Aung')
        ->assertJsonPath('data.payout_account_snapshot.provider_code', 'kbzpay');

    // Subsequent edit to payout account does NOT mutate historical settlement snapshot
    $this->actingAs($ctx['owner1'])
        ->patchJson(route('restaurant.payout-accounts.update', $accountId), [
            'account_holder_name' => 'Changed Name',
            'receiving_phone' => '09999888777',
        ])
        ->assertOk();

    expect($settlement->refresh()->payout_account_snapshot['account_holder_name'])->toBe('Aung Aung')
        ->and($settlement->payout_account_snapshot['receiving_phone'])->toBe('+959123456789');

    // Suspended account cannot be used for a new settlement
    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.payout-accounts.verify', $accountId), [
            'verification_status' => 'suspended',
            'reason' => 'Suspected compromise',
        ])
        ->assertOk();

    $settlement2 = Settlement::create([
        'restaurant_profile_id' => $ctx['restaurant1']->id,
        'settlement_type' => Settlement::TYPE_RESTAURANT_PAYOUT,
        'amount' => 25000,
        'status' => Settlement::STATUS_PENDING,
        'reference' => 'STL-PAYOUT-2',
    ]);

    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.settlements.process', $settlement2), [
            'status' => 'processed',
            'payout_account_id' => $accountId,
        ])
        ->assertStatus(422);
});
