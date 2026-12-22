<?php

use App\Models\CodRemittance;
use App\Models\Delivery;
use App\Models\DeliveryPartnerProfile;
use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function createFinanceTestOrder(string $paymentMethod = 'cash_on_delivery', float $total = 12000): array
{
    $customerRole = Role::where('slug', 'customer')->firstOrFail();
    $ownerRole = Role::where('slug', 'restaurant')->firstOrFail();
    $riderRole = Role::where('slug', 'delivery_partner')->firstOrFail();

    $customer = User::factory()->create(['role_id' => $customerRole->id]);
    $owner = User::factory()->create(['role_id' => $ownerRole->id]);
    $rider = User::factory()->create(['role_id' => $riderRole->id]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'COD Kitchen',
        'slug' => 'cod-kitchen-'.uniqid(),
        'phone' => '09111222333',
        'commission_rate' => 15.00,
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main',
        'slug' => 'cod-kitchen-main-'.uniqid(),
        'phone' => '09111222333',
        'address' => 'Yangon',
        'latitude' => 16.8409,
        'longitude' => 96.1735,
        'approval_status' => 'approved',
        'is_online' => true,
        'delivery_radius_km' => 5,
    ]);

    $partner = DeliveryPartnerProfile::create([
        'user_id' => $rider->id,
        'vehicle_type' => 'motorcycle',
        'vehicle_number' => 'YGN-9988',
        'verification_status' => 'approved',
        'is_available' => true,
    ]);

    $order = Order::create([
        'order_number' => 'ORD-COD-'.uniqid(),
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => $total - 2000,
        'delivery_fee' => 2000,
        'total_amount' => $total,
        'commission_rate' => 15.00,
        'commission_amount' => ($total - 2000) * 0.15,
        'restaurant_earning' => ($total - 2000) * 0.85,
        'order_status' => 'on_the_way',
        'payment_status' => 'unpaid',
        'payment_method' => $paymentMethod,
        'recipient_name' => 'Customer',
        'recipient_phone' => '09999888777',
        'delivery_address' => 'Yangon',
    ]);

    $payment = Payment::create([
        'order_id' => $order->id,
        'payment_method' => $paymentMethod,
        'amount' => $total,
        'status' => 'pending',
    ]);

    $delivery = Delivery::create([
        'order_id' => $order->id,
        'delivery_partner_id' => $partner->id,
        'tracking_token' => 'trk_'.uniqid(),
        'delivery_earning' => 1500,
        'status' => 'on_the_way',
        'assigned_at' => now()->subMinutes(15),
        'accepted_at' => now()->subMinutes(12),
        'picked_up_at' => now()->subMinutes(8),
    ]);

    return compact('customer', 'owner', 'rider', 'partner', 'order', 'payment', 'delivery');
}

it('records online payment verification in the ledger idempotently', function () {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $admin = User::factory()->create(['role_id' => $adminRole->id]);
    ['payment' => $payment, 'order' => $order] = createFinanceTestOrder('kbzpay', 15000);

    $this->actingAs($admin)
        ->patchJson(route('admin.payments.status', $payment), [
            'status' => 'paid',
            'transaction_reference' => 'KBZ-123456',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'paid');

    $tx = FinancialTransaction::where('idempotency_key', 'payment:'.$payment->id.':paid')->first();
    expect($tx)->not->toBeNull()
        ->and($tx->transaction_type)->toBe(FinancialTransaction::TYPE_ORDER_PAYMENT)
        ->and((float) $tx->amount)->toBe(15000.0)
        ->and((float) $tx->journalEntry->lines->sum('debit'))->toBe(15000.0)
        ->and((float) $tx->journalEntry->lines->sum('credit'))->toBe(15000.0);
});

it('tracks COD cash collection on delivery and verifies rider COD remittance', function () {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $admin = User::factory()->create(['role_id' => $adminRole->id]);
    ['rider' => $rider, 'order' => $order, 'delivery' => $delivery] = createFinanceTestOrder('cash_on_delivery', 12000);

    // 1. Rider marks delivery delivered -> COD collected + CodRemittance created
    $this->actingAs($rider)
        ->patchJson(route('delivery.deliveries.status', $delivery), [
            'status' => 'delivered',
            'cash_collected' => 12000,
        ])
        ->assertOk();

    $remittance = CodRemittance::where('order_id', $order->id)->first();
    expect($remittance)->not->toBeNull()
        ->and($remittance->status)->toBe(CodRemittance::STATUS_PENDING)
        ->and((float) $remittance->amount_collected)->toBe(12000.0);

    $collectTx = FinancialTransaction::where('idempotency_key', 'cod:collect:order:'.$order->id)->first();
    expect($collectTx)->not->toBeNull()
        ->and($collectTx->transaction_type)->toBe(FinancialTransaction::TYPE_COD_COLLECTION);

    // 2. Rider views & submits COD remittance
    $this->actingAs($rider)
        ->getJson(route('delivery.cod-remittances.index'))
        ->assertOk()
        ->assertJsonPath('summary.pending_amount', 12000);

    $this->actingAs($rider)
        ->postJson(route('delivery.cod-remittances.submit', $remittance), [
            'remittance_reference' => 'BANK-DEP-001',
            'notes' => 'Deposited at KBZ counter',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', CodRemittance::STATUS_SUBMITTED);

    // 3. Admin verifies COD remittance -> posts TYPE_COD_REMITTANCE ledger entry
    $this->actingAs($admin)
        ->patchJson(route('admin.cod-remittances.verify', $remittance), [
            'notes' => 'Verified on bank statement',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', CodRemittance::STATUS_VERIFIED);

    $remitTx = FinancialTransaction::where('idempotency_key', 'cod:remit:'.$remittance->id)->first();
    expect($remitTx)->not->toBeNull()
        ->and($remitTx->transaction_type)->toBe(FinancialTransaction::TYPE_COD_REMITTANCE)
        ->and((float) $remitTx->amount)->toBe(12000.0)
        ->and((float) $remitTx->journalEntry->lines->sum('debit'))->toBe(12000.0)
        ->and((float) $remitTx->journalEntry->lines->sum('credit'))->toBe(12000.0);
});
