<?php

use App\Models\Delivery;
use App\Models\DeliveryPartnerProfile;
use App\Models\DeliveryStatusHistory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemAddon;
use App\Models\OrderStatusHistory;
use App\Models\OrderTaxDetail;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RestaurantBranch;
use App\Models\RestaurantDeliveryZone;
use App\Models\RestaurantProfile;
use App\Models\RestaurantServiceArea;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\ServiceZone;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $restaurantRole = Role::where('slug', 'restaurant')->firstOrFail();
    $customerRole = Role::where('slug', 'customer')->firstOrFail();

    $this->admin = User::factory()->create(['role_id' => $adminRole->id]);
    $this->owner = User::factory()->create(['role_id' => $restaurantRole->id, 'name' => 'Owner One']);
    $this->customer = User::factory()->create(['role_id' => $customerRole->id, 'name' => 'Customer One']);

    $this->restaurant = RestaurantProfile::factory()->create([
        'user_id' => $this->owner->id,
        'name' => 'Saffron Kitchen',
        'slug' => 'saffron-kitchen',
        'approval_status' => 'approved',
    ]);
});

test('admin list pages expose view detail links', function () {
    $branch = RestaurantBranch::factory()->create(['restaurant_profile_id' => $this->restaurant->id]);
    $partner = DeliveryPartnerProfile::factory()->create();
    $plan = SubscriptionPlan::create([
        'name' => 'Standard',
        'slug' => 'standard-list-test',
        'price' => 30000,
        'commission_rate' => 12,
        'billing_cycle' => 'monthly',
        'is_lifetime' => false,
        'max_branches' => 3,
        'max_menu_items' => 100,
        'is_active' => true,
    ]);
    $subscription = RestaurantSubscription::create([
        'restaurant_profile_id' => $this->restaurant->id,
        'subscription_plan_id' => $plan->id,
        'max_branches_snapshot' => 3,
        'max_menu_items_snapshot' => 100,
        'commission_rate_snapshot' => 12,
        'status' => 'pending',
    ]);
    $order = makeAdminWorkflowOrder($branch, $this->customer->id);

    foreach ([
        route('admin.restaurants.index'),
        route('admin.branches.index'),
        route('admin.delivery-partners.index'),
        route('admin.subscriptions.index'),
        route('admin.orders.index'),
    ] as $url) {
        $this->actingAs($this->admin)
            ->get($url)
            ->assertOk()
            ->assertSee('detailUrlTemplate')
            ->assertSee('View');
    }

    expect($branch->id)->toBeGreaterThan(0)
        ->and($partner->id)->toBeGreaterThan(0)
        ->and($subscription->id)->toBeGreaterThan(0)
        ->and($order->id)->toBeGreaterThan(0);
});

test('admin can view branch and delivery partner detail pages with coverage and documents', function () {
    Storage::fake('local');
    Storage::disk('local')->put('documents/branches/business.pdf', 'branch-pdf');
    Storage::disk('local')->put('documents/partners/nrc-front.jpg', 'nrc-image');

    $branch = RestaurantBranch::factory()->create([
        'restaurant_profile_id' => $this->restaurant->id,
        'name' => 'Saffron Downtown',
        'slug' => 'saffron-downtown',
        'business_document' => 'documents/branches/business.pdf',
        'approval_status' => 'pending',
        'approved_by' => null,
        'approved_at' => null,
    ]);

    RestaurantServiceArea::create([
        'restaurant_branch_id' => $branch->id,
        'coverage_type' => 'radius',
        'requested_radius_km' => 6,
        'approved_radius_km' => 5,
        'admin_max_radius_km' => 8,
        'boundary_geojson' => [
            'type' => 'Polygon',
            'coordinates' => [[[96.1, 16.8], [96.2, 16.8], [96.2, 16.9], [96.1, 16.8]]],
        ],
        'status' => 'approved',
        'approved_by' => $this->admin->id,
        'approved_at' => now(),
    ]);

    $zone = ServiceZone::create([
        'name' => 'Downtown Zone',
        'boundary' => ['type' => 'Polygon', 'coordinates' => [[[96.1, 16.8], [96.2, 16.8], [96.2, 16.9], [96.1, 16.8]]]],
        'base_delivery_fee' => 1500,
        'is_active' => true,
    ]);

    RestaurantDeliveryZone::create([
        'restaurant_branch_id' => $branch->id,
        'service_zone_id' => $zone->id,
        'approval_status' => 'approved',
        'is_active' => true,
        'approved_by' => $this->admin->id,
        'approved_at' => now(),
    ]);

    $rider = User::factory()->create(['name' => 'Rider One']);
    $partner = DeliveryPartnerProfile::factory()->create([
        'user_id' => $rider->id,
        'nrc_number' => '12/KaMaYa(N)123456',
        'nrc_front_image' => 'documents/partners/nrc-front.jpg',
        'verification_status' => 'pending',
        'verified_by' => null,
        'verified_at' => null,
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.branches.show', $branch))
        ->assertOk()
        ->assertSee('Branch Details')
        ->assertSee('Saffron Downtown');

    $branchDetail = $this->actingAs($this->admin)
        ->getJson(route('admin.branches.show', $branch))
        ->assertOk()
        ->assertJsonPath('data.read_only', true)
        ->assertJsonPath('data.name', 'Saffron Downtown')
        ->assertJsonPath('data.restaurant.name', 'Saffron Kitchen')
        ->assertJsonPath('data.documents.business_document.exists', true)
        ->assertJsonPath('data.documents.business_document.is_pdf', true)
        ->assertJsonPath('data.service_areas.0.coverage_type', 'radius')
        ->assertJsonPath('data.service_areas.0.boundary_summary.present', true)
        ->assertJsonPath('data.service_areas.0.boundary_summary.type', 'Polygon')
        ->assertJsonPath('data.service_areas.0.boundary_summary.point_count', 4)
        ->assertJsonPath('data.delivery_zones.0.service_zone.name', 'Downtown Zone')
        ->assertJsonPath('data.approval_history', []);

    expect($branchDetail->json('data.documents.business_document.url'))->not->toBeNull();

    $this->actingAs($this->admin)
        ->get(route('admin.delivery-partners.show', $partner))
        ->assertOk()
        ->assertSee('Delivery Partner Details')
        ->assertSee('Rider One');

    $partnerDetail = $this->actingAs($this->admin)
        ->getJson(route('admin.delivery-partners.show', $partner))
        ->assertOk()
        ->assertJsonPath('data.read_only', true)
        ->assertJsonPath('data.user.name', 'Rider One')
        ->assertJsonPath('data.documents.nrc_front.exists', true)
        ->assertJsonPath('data.documents.nrc_back.available', false)
        ->assertJsonPath('data.delivery_summary.total_deliveries', 0);

    expect($partnerDetail->json('data.documents.nrc_front.url'))->not->toBeNull();

    $this->actingAs($this->admin)
        ->get(route('admin.branches.document', ['branch' => $branch->id, 'type' => 'business_document']))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->actingAs($this->admin)
        ->get(route('admin.delivery-partners.document', ['deliveryPartner' => $partner->id, 'type' => 'nrc_front']))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->actingAs($this->admin)
        ->get(route('admin.delivery-partners.document', ['deliveryPartner' => $partner->id, 'type' => 'identity_document']))
        ->assertNotFound();

    $this->actingAs($this->admin)
        ->get(route('admin.branches.document', ['branch' => $branch->id, 'type' => 'nrc_front']))
        ->assertNotFound();

    $this->actingAs($this->customer)
        ->get(route('admin.branches.show', $branch))
        ->assertForbidden();

    $this->actingAs($this->customer)
        ->get(route('admin.delivery-partners.show', $partner))
        ->assertForbidden();

    $this->actingAs($this->customer)
        ->get(route('admin.branches.document', ['branch' => $branch->id, 'type' => 'business_document']))
        ->assertForbidden();
});

test('admin can view order details with items payments refunds delivery and histories', function () {
    $branch = RestaurantBranch::factory()->create([
        'restaurant_profile_id' => $this->restaurant->id,
        'name' => 'Saffron Downtown',
    ]);

    $rider = User::factory()->create(['name' => 'Rider One', 'email' => 'rider@example.test', 'phone' => '0999999999']);
    $partner = DeliveryPartnerProfile::factory()->create([
        'user_id' => $rider->id,
        'vehicle_type' => 'motorcycle',
        'vehicle_number' => 'YGN-4321',
    ]);

    $order = makeAdminWorkflowOrder($branch, $this->customer->id, [
        'order_status' => 'completed',
        'payment_status' => 'paid',
        'payment_method' => 'cash_on_delivery',
        'recipient_name' => 'Customer One',
        'recipient_phone' => '09123456789',
        'delivery_address' => 'No. 1 Road, Yangon',
        'customer_note' => 'Please ring the bell.',
    ]);

    $item = OrderItem::create([
        'order_id' => $order->id,
        'item_name' => 'Chicken Biryani',
        'variant_name' => 'Large',
        'unit_price' => 10000,
        'quantity' => 1,
        'refunded_quantity' => 0,
        'addon_total' => 500,
        'line_total' => 10500,
        'special_instructions' => 'Less spicy',
    ]);

    OrderItemAddon::create([
        'order_item_id' => $item->id,
        'addon_name' => 'Extra Raita',
        'unit_price' => 500,
        'quantity' => 1,
    ]);

    OrderTaxDetail::create([
        'order_id' => $order->id,
        'transaction_type' => 'food_sales',
        'tax_name_snapshot' => 'Commercial Tax',
        'tax_type_snapshot' => 'commercial_tax',
        'rate_percent_snapshot' => 5,
        'is_inclusive_snapshot' => false,
        'collection_responsibility_snapshot' => 'platform',
        'taxable_base' => 10000,
        'tax_amount' => 500,
        'refunded_tax_amount' => 0,
    ]);

    $payment = Payment::create([
        'order_id' => $order->id,
        'payment_method' => 'cash_on_delivery',
        'transaction_reference' => 'COD-0001',
        'amount' => 13000,
        'status' => 'paid',
        'verified_by' => $this->admin->id,
        'paid_at' => now(),
    ]);

    Refund::create([
        'payment_id' => $payment->id,
        'order_item_id' => $item->id,
        'refund_type' => Refund::TYPE_ITEM,
        'quantity' => 1,
        'amount' => 2000,
        'tax_refund_amount' => 100,
        'reason' => 'Missing side dish',
        'status' => Refund::STATUS_PROCESSED,
        'requested_by' => $this->admin->id,
        'processed_by' => $this->admin->id,
        'processed_at' => now(),
    ]);

    $delivery = Delivery::create([
        'order_id' => $order->id,
        'tracking_token' => 'TRK-TEST-0001',
        'delivery_partner_id' => $partner->id,
        'assigned_by' => $this->admin->id,
        'status' => 'delivered',
        'delivery_earning' => 1000,
        'cash_collected' => 13000,
        'cash_collected_recorded_at' => now(),
        'assigned_at' => now()->subHour(),
        'delivered_at' => now(),
    ]);

    OrderStatusHistory::create([
        'order_id' => $order->id,
        'previous_status' => 'on_the_way',
        'new_status' => 'completed',
        'changed_by' => $this->admin->id,
        'remarks' => 'Delivered successfully',
        'created_at' => now(),
    ]);

    DeliveryStatusHistory::create([
        'delivery_id' => $delivery->id,
        'previous_status' => 'picked_up',
        'new_status' => 'delivered',
        'changed_by' => $this->admin->id,
        'remarks' => 'Handed to customer',
        'created_at' => now(),
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.orders.show', $order))
        ->assertOk()
        ->assertSee('Order Details')
        ->assertSee($order->order_number)
        ->assertSee('Chicken Biryani')
        ->assertSee('Missing side dish');

    $detail = $this->actingAs($this->admin)
        ->getJson(route('admin.orders.show', $order))
        ->assertOk()
        ->assertJsonPath('data.read_only', true)
        ->assertJsonPath('data.order_number', $order->order_number)
        ->assertJsonPath('data.customer.name', 'Customer One')
        ->assertJsonPath('data.restaurant.restaurant_name', 'Saffron Kitchen')
        ->assertJsonPath('data.restaurant.branch_name', 'Saffron Downtown')
        ->assertJsonPath('data.items.0.item_name', 'Chicken Biryani')
        ->assertJsonPath('data.items.0.addons.0.addon_name', 'Extra Raita')
        ->assertJsonPath('data.tax_details.0.tax_amount', '500.00')
        ->assertJsonPath('data.payments.0.status', 'paid')
        ->assertJsonPath('data.payments.0.refunds.0.reason', 'Missing side dish')
        ->assertJsonPath('data.payments.0.refunds.0.order_item.item_name', 'Chicken Biryani')
        ->assertJsonPath('data.delivery.status', 'delivered')
        ->assertJsonPath('data.delivery.partner.name', 'Rider One')
        ->assertJsonPath('data.delivery.cash_collected', '13000.00')
        ->assertJsonPath('data.order_status_history.0.new_status', 'completed')
        ->assertJsonPath('data.delivery_status_history.0.new_status', 'delivered')
        ->assertJsonMissingPath('data.customer.password')
        ->assertJsonMissingPath('data.delivery.partner.password');

    expect($detail->json('data.items'))->toHaveCount(1)
        ->and($detail->json('data.payments.0.refunds'))->toHaveCount(1);

    $this->actingAs($this->admin)
        ->getJson(route('admin.delivery-partners.show', $partner))
        ->assertOk()
        ->assertJsonPath('data.delivery_summary.total_deliveries', 1)
        ->assertJsonPath('data.delivery_summary.completed_deliveries', 1)
        ->assertJsonPath('data.delivery_summary.total_earnings', 1000)
        ->assertJsonPath('data.delivery_summary.total_cash_collected', 13000)
        ->assertJsonPath('data.recent_deliveries.0.order.order_number', $order->order_number);

    $this->actingAs($this->customer)
        ->get(route('admin.orders.show', $order))
        ->assertForbidden();
});

test('admin can approve and reject branches and verify delivery partners', function () {
    $branch = RestaurantBranch::factory()->create([
        'restaurant_profile_id' => $this->restaurant->id,
        'approval_status' => 'pending',
        'approved_by' => null,
        'approved_at' => null,
    ]);
    $partner = DeliveryPartnerProfile::factory()->create([
        'verification_status' => 'pending',
        'verified_by' => null,
        'verified_at' => null,
    ]);

    $this->actingAs($this->admin)
        ->patchJson(route('admin.branches.approval', $branch), ['approval_status' => 'approved'])
        ->assertOk()
        ->assertJsonPath('data.approval_status', 'approved');

    expect($branch->refresh()->approval_status)->toBe('approved')
        ->and($branch->approved_by)->toBe($this->admin->id)
        ->and($branch->approved_at)->not->toBeNull();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'branch.approval.updated',
        'auditable_type' => RestaurantBranch::class,
        'auditable_id' => $branch->id,
    ]);

    $this->actingAs($this->admin)
        ->patchJson(route('admin.branches.approval', $branch), ['approval_status' => 'rejected'])
        ->assertOk()
        ->assertJsonPath('data.approval_status', 'rejected');

    expect($branch->refresh()->approval_status)->toBe('rejected')
        ->and($branch->approved_at)->toBeNull();

    $this->actingAs($this->admin)
        ->patchJson(route('admin.branches.approval', $branch), ['approval_status' => 'invalid'])
        ->assertStatus(422);

    $this->actingAs($this->admin)
        ->patchJson(route('admin.delivery-partners.verification', $partner), ['verification_status' => 'approved'])
        ->assertOk()
        ->assertJsonPath('data.verification_status', 'approved');

    expect($partner->refresh()->verification_status)->toBe('approved')
        ->and($partner->verified_by)->toBe($this->admin->id)
        ->and($partner->verified_at)->not->toBeNull();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'delivery_partner.verification.updated',
        'auditable_type' => DeliveryPartnerProfile::class,
        'auditable_id' => $partner->id,
    ]);

    $this->actingAs($this->admin)
        ->patchJson(route('admin.delivery-partners.verification', $partner), ['verification_status' => 'suspended'])
        ->assertOk()
        ->assertJsonPath('data.verification_status', 'suspended');

    expect($partner->refresh()->verification_status)->toBe('suspended')
        ->and($partner->verified_at)->toBeNull();

    $this->actingAs($this->customer)
        ->patchJson(route('admin.branches.approval', $branch), ['approval_status' => 'approved'])
        ->assertForbidden();

    $this->actingAs($this->customer)
        ->patchJson(route('admin.delivery-partners.verification', $partner), ['verification_status' => 'approved'])
        ->assertForbidden();
});

test('subscription detail requires verified payment before activation and invoice payment requires a reference', function () {
    $plan = SubscriptionPlan::create([
        'name' => 'Standard',
        'slug' => 'standard-detail-test',
        'price' => 30000,
        'commission_rate' => 12,
        'billing_cycle' => 'monthly',
        'is_lifetime' => false,
        'max_branches' => 3,
        'max_menu_items' => 100,
        'is_active' => true,
    ]);

    $subscription = RestaurantSubscription::create([
        'restaurant_profile_id' => $this->restaurant->id,
        'subscription_plan_id' => $plan->id,
        'max_branches_snapshot' => 3,
        'max_menu_items_snapshot' => 100,
        'commission_rate_snapshot' => 12,
        'status' => 'pending',
        'is_complimentary' => false,
    ]);

    $invoice = SubscriptionInvoice::create([
        'invoice_number' => 'INV-SUB-TEST-001',
        'restaurant_profile_id' => $this->restaurant->id,
        'restaurant_subscription_id' => $subscription->id,
        'subscription_plan_id' => $plan->id,
        'amount' => 30000,
        'billing_cycle' => 'monthly',
        'status' => SubscriptionInvoice::STATUS_PENDING,
        'payment_method' => 'kbzpay',
        'issued_at' => now(),
        'due_at' => now()->addDays(7),
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.subscriptions.show', $subscription))
        ->assertOk()
        ->assertSee('Subscription Details')
        ->assertSee('Saffron Kitchen');

    $detail = $this->actingAs($this->admin)
        ->getJson(route('admin.subscriptions.show', $subscription))
        ->assertOk()
        ->assertJsonPath('data.read_only', true)
        ->assertJsonPath('data.restaurant.name', 'Saffron Kitchen')
        ->assertJsonPath('data.plan.name', 'Standard')
        ->assertJsonPath('data.invoice.status', 'pending')
        ->assertJsonPath('data.invoice.payment_reference', null)
        ->assertJsonPath('data.activation.requires_payment', true)
        ->assertJsonPath('data.activation.invoice_paid', false)
        ->assertJsonPath('data.activation.can_activate', false);

    expect($detail->json('data.activation.block_reason'))->not->toBeNull();

    $this->actingAs($this->admin)
        ->patchJson(route('admin.subscriptions.status', $subscription), ['status' => 'active'])
        ->assertStatus(422);

    expect($subscription->refresh()->status)->toBe('pending');

    $this->actingAs($this->admin)
        ->patchJson(route('admin.subscription-invoices.pay', $invoice), [
            'payment_method' => 'kbzpay',
            'payment_reference' => '',
        ])
        ->assertStatus(422);

    expect($invoice->refresh()->status)->toBe(SubscriptionInvoice::STATUS_PENDING);

    $this->actingAs($this->admin)
        ->patchJson(route('admin.subscription-invoices.pay', $invoice), [
            'payment_method' => 'kbzpay',
            'payment_reference' => 'KBZ-REF-001',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'paid')
        ->assertJsonPath('data.payment_reference', 'KBZ-REF-001');

    $this->actingAs($this->admin)
        ->getJson(route('admin.subscriptions.show', $subscription))
        ->assertOk()
        ->assertJsonPath('data.activation.invoice_paid', true)
        ->assertJsonPath('data.activation.can_activate', true)
        ->assertJsonPath('data.activation.block_reason', null);

    $this->actingAs($this->admin)
        ->patchJson(route('admin.subscriptions.status', $subscription), [
            'status' => 'active',
            'payment_method' => 'kbzpay',
            'payment_reference' => 'KBZ-REF-001',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'active');

    expect($subscription->refresh()->status)->toBe('active')
        ->and($subscription->starts_at)->not->toBeNull()
        ->and($subscription->ends_at)->not->toBeNull()
        ->and($invoice->refresh()->status)->toBe(SubscriptionInvoice::STATUS_PAID);

    $this->actingAs($this->customer)
        ->get(route('admin.subscriptions.show', $subscription))
        ->assertForbidden();

    $this->actingAs($this->customer)
        ->patchJson(route('admin.subscription-invoices.pay', $invoice), [
            'payment_method' => 'kbzpay',
            'payment_reference' => 'HACK-REF',
        ])
        ->assertForbidden();
});

test('complimentary subscription activation does not require a payment reference', function () {
    $plan = SubscriptionPlan::create([
        'name' => 'Premium',
        'slug' => 'premium-complimentary-test',
        'price' => 50000,
        'commission_rate' => 10,
        'billing_cycle' => 'monthly',
        'is_lifetime' => false,
        'max_branches' => 5,
        'max_menu_items' => 200,
        'is_active' => true,
    ]);

    $subscription = RestaurantSubscription::create([
        'restaurant_profile_id' => $this->restaurant->id,
        'subscription_plan_id' => $plan->id,
        'max_branches_snapshot' => 5,
        'max_menu_items_snapshot' => 200,
        'commission_rate_snapshot' => 10,
        'status' => 'pending',
        'is_complimentary' => false,
    ]);

    $this->actingAs($this->admin)
        ->patchJson(route('admin.subscriptions.status', $subscription), [
            'status' => 'active',
            'is_complimentary' => true,
            'activation_reason' => 'Promotional partner',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'active');

    $subscription->refresh();
    expect($subscription->status)->toBe('active')
        ->and($subscription->is_complimentary)->toBeTrue()
        ->and($subscription->starts_at)->not->toBeNull()
        ->and($subscription->invoice()->exists())->toBeFalse();

    $this->actingAs($this->admin)
        ->getJson(route('admin.subscriptions.show', $subscription))
        ->assertOk()
        ->assertJsonPath('data.activation.is_complimentary', true)
        ->assertJsonPath('data.activation.requires_payment', false)
        ->assertJsonPath('data.activation.can_activate', true);
});

function makeAdminWorkflowOrder(RestaurantBranch $branch, int $customerId, array $overrides = []): Order
{
    return Order::create(array_merge([
        'order_number' => 'ORD-TEST-'.strtoupper(bin2hex(random_bytes(4))),
        'customer_id' => $customerId,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 10000,
        'delivery_fee' => 1500,
        'service_fee' => 500,
        'discount_amount' => 0,
        'tax_amount' => 500,
        'total_amount' => 12500,
        'commission_rate' => 15,
        'commission_amount' => 1500,
        'restaurant_earning' => 8500,
        'rider_earning' => 1000,
        'delivery_margin' => 500,
        'order_status' => 'pending',
        'payment_status' => 'unpaid',
        'payment_method' => 'cash_on_delivery',
        'recipient_name' => 'Customer One',
        'recipient_phone' => '09123456789',
        'delivery_address' => 'No. 1 Road, Yangon',
        'placed_at' => now(),
    ], $overrides));
}
