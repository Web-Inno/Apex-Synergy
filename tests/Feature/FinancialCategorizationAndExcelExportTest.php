<?php

use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\Settlement;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\RestaurantSubscription;
use App\Models\User;
use App\Services\Export\ExcelExportService;
use Database\Seeders\RolePermissionSeeder;

function seedFinanceExportFixture(): array
{
    test()->seed(RolePermissionSeeder::class);

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Golden Bowl',
        'slug' => 'golden-bowl-fin-export',
        'phone' => '09111222099',
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main',
        'slug' => 'golden-bowl-main-fin-export',
        'phone' => '09111222098',
        'address' => 'Yangon',
        'latitude' => 16.8000000,
        'longitude' => 96.1500000,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    $order = Order::create([
        'order_number' => 'ORD-FIN-EXP-001',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 20000,
        'delivery_fee' => 2000,
        'tax_amount' => 1000,
        'total_amount' => 23000,
        'commission_rate' => 12,
        'commission_amount' => 2400,
        'payment_method' => 'mmqr',
        'payment_status' => 'paid',
        'order_status' => 'completed',
        'recipient_name' => 'Customer',
        'recipient_phone' => '09111222333',
        'delivery_address' => 'Yangon',
        'placed_at' => now(),
        'completed_at' => now(),
    ]);

    $payment = Payment::create([
        'order_id' => $order->id,
        'payment_method' => 'mmqr',
        'amount' => 23000,
        'status' => 'paid',
        'paid_at' => now(),
    ]);

    $refund = Refund::create([
        'payment_id' => $payment->id,
        'amount' => 2000,
        'reason' => '=SUM(1,2) late delivery',
        'status' => Refund::STATUS_PENDING,
    ]);

    $plan = SubscriptionPlan::create([
        'name' => 'Pro',
        'slug' => 'pro-fin-export',
        'price' => 30000,
        'commission_rate' => 10,
        'billing_cycle' => 'monthly',
        'max_branches' => 3,
        'is_active' => true,
    ]);

    $subscription = RestaurantSubscription::create([
        'restaurant_profile_id' => $restaurant->id,
        'subscription_plan_id' => $plan->id,
        'max_branches_snapshot' => 3,
        'commission_rate_snapshot' => 10,
        'status' => 'active',
    ]);

    $invoice = SubscriptionInvoice::create([
        'invoice_number' => 'INV-FIN-EXP-001',
        'restaurant_subscription_id' => $subscription->id,
        'restaurant_profile_id' => $restaurant->id,
        'subscription_plan_id' => $plan->id,
        'amount' => 30000,
        'billing_cycle' => 'monthly',
        'payment_method' => 'mmqr',
        'status' => SubscriptionInvoice::STATUS_PAID,
        'issued_at' => now(),
        'due_at' => now()->addDays(7),
        'paid_at' => now(),
    ]);

    Settlement::create([
        'restaurant_profile_id' => $restaurant->id,
        'settlement_type' => Settlement::TYPE_RESTAURANT_PAYOUT,
        'amount' => 17600,
        'gross_amount' => 20000,
        'deductions_amount' => 2400,
        'net_payable' => 17600,
        'currency' => 'MMK',
        'status' => Settlement::STATUS_PENDING,
        'reference' => 'STL-FIN-EXP-001',
        'period_start' => now()->subDays(7),
        'period_end' => now(),
    ]);

    $txRows = [
        ['type' => FinancialTransaction::TYPE_ORDER_PAYMENT, 'amount' => 23000, 'ref' => 'TX-ORD-1'],
        ['type' => FinancialTransaction::TYPE_COMMISSION, 'amount' => 2400, 'ref' => 'TX-COM-1'],
        ['type' => FinancialTransaction::TYPE_SUBSCRIPTION_FEE, 'amount' => 30000, 'ref' => 'TX-SUB-1'],
        ['type' => FinancialTransaction::TYPE_TAX_COLLECTED, 'amount' => 1000, 'ref' => 'TX-TAX-1'],
        ['type' => FinancialTransaction::TYPE_DELIVERY_MARGIN, 'amount' => 500, 'ref' => 'TX-DEL-1'],
        ['type' => FinancialTransaction::TYPE_ADVERTISEMENT_FEE, 'amount' => 5000, 'ref' => 'TX-ADV-1'],
    ];

    foreach ($txRows as $idx => $row) {
        FinancialTransaction::create([
            'order_id' => $order->id,
            'restaurant_profile_id' => $restaurant->id,
            'transaction_type' => $row['type'],
            'amount' => $row['amount'],
            'currency' => 'MMK',
            'status' => FinancialTransaction::STATUS_POSTED,
            'reference' => $row['ref'],
            'idempotency_key' => 'fin_export_test_' . $idx,
            'posted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    return compact('admin', 'customer', 'order', 'refund', 'invoice');
}

function readXlsxSheetXml(\Symfony\Component\HttpFoundation\BinaryFileResponse $response, int $sheet = 1): string
{
    $path = $response->getFile()->getPathname();
    $zip = new ZipArchive();
    expect($zip->open($path))->toBeTrue();
    $xml = $zip->getFromName("xl/worksheets/sheet{$sheet}.xml");
    $zip->close();

    expect($xml)->toBeString();

    return $xml;
}

test('financial summary categorizes incomes separately from order cashflow and tax liability', function () {
    $ctx = seedFinanceExportFixture();

    $res = $this->actingAs($ctx['admin'])
        ->getJson(route('admin.finance.summary'))
        ->assertOk()
        ->assertJsonPath('data.commission_revenue', 2400)
        ->assertJsonPath('data.subscription_revenue', 30000)
        ->assertJsonPath('data.delivery_margin_net', 500)
        ->assertJsonPath('data.advertisement_revenue', 5000)
        ->assertJsonPath('data.tax_collected', 1000)
        ->assertJsonPath('data.net_tax_payable', 1000)
        ->assertJsonPath('data.gross_platform_revenue', 37900)
        ->assertJsonPath('data.net_platform_revenue', 37900);

    $categories = collect($res->json('data.income_breakdown.categories'))->keyBy('key');
    expect($categories->get('commission')['amount'])->toBe(2400)
        ->and($categories->get('subscription')['amount'])->toBe(30000)
        ->and($categories->get('tax')['nature'])->toBe('tax')
        ->and($categories->get('order')['nature'])->toBe('cashflow');
});

test('financial ledger filters by category and appends category labels', function () {
    $ctx = seedFinanceExportFixture();

    $this->actingAs($ctx['admin'])
        ->getJson(route('admin.finance.ledger', ['category' => 'tax']))
        ->assertOk()
        ->assertJsonCount(1, 'data.data')
        ->assertJsonPath('data.data.0.transaction_type', FinancialTransaction::TYPE_TAX_COLLECTED)
        ->assertJsonPath('data.data.0.category', 'tax')
        ->assertJsonPath('data.data.0.category_label', 'Tax');

    $this->actingAs($ctx['admin'])
        ->getJson(route('admin.finance.ledger', ['category' => 'subscription']))
        ->assertOk()
        ->assertJsonCount(1, 'data.data')
        ->assertJsonPath('data.data.0.reference', 'TX-SUB-1');
});

test('admin can export financial summary, ledger, settlements, refunds, orders, invoices, and tax to xlsx', function () {
    $ctx = seedFinanceExportFixture();

    $summaryRes = $this->actingAs($ctx['admin'])
        ->get(route('admin.finance.summary.export'))
        ->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    $summaryXml = readXlsxSheetXml($summaryRes->baseResponse, 1);
    expect($summaryXml)->toContain('Commission Income')
        ->and($summaryXml)->toContain('Subscription Income')
        ->and($summaryXml)->toContain('Tax Collected');

    $ledgerRes = $this->actingAs($ctx['admin'])
        ->get(route('admin.finance.ledger.export', ['category' => 'commission']))
        ->assertOk();
    $ledgerXml = readXlsxSheetXml($ledgerRes->baseResponse, 1);
    expect($ledgerXml)->toContain('TX-COM-1')
        ->and($ledgerXml)->not->toContain('TX-SUB-1');

    $settlementsRes = $this->actingAs($ctx['admin'])
        ->get(route('admin.settlements.export'))
        ->assertOk();
    expect(readXlsxSheetXml($settlementsRes->baseResponse, 1))->toContain('STL-FIN-EXP-001');

    $refundsRes = $this->actingAs($ctx['admin'])
        ->get(route('admin.refunds.export'))
        ->assertOk();
    $refundsXml = readXlsxSheetXml($refundsRes->baseResponse, 1);
    // Formula injection must be neutralized with leading apostrophe
    expect($refundsXml)->toContain('ORD-FIN-EXP-001')
        ->and($refundsXml)->toContain('&apos;=SUM(1,2) late delivery');

    $ordersRes = $this->actingAs($ctx['admin'])
        ->get(route('admin.orders.export'))
        ->assertOk();
    expect(readXlsxSheetXml($ordersRes->baseResponse, 1))->toContain('ORD-FIN-EXP-001');

    $invoicesRes = $this->actingAs($ctx['admin'])
        ->get(route('admin.subscription-invoices.export'))
        ->assertOk();
    expect(readXlsxSheetXml($invoicesRes->baseResponse, 1))->toContain('INV-FIN-EXP-001');

    $taxRes = $this->actingAs($ctx['admin'])
        ->get(route('admin.tax.export'))
        ->assertOk();
    expect(readXlsxSheetXml($taxRes->baseResponse, 1))->toContain('Total Tax Collected');
});

test('non-admin customer is forbidden from accessing financial excel exports', function () {
    $ctx = seedFinanceExportFixture();

    $this->actingAs($ctx['customer'])
        ->get(route('admin.finance.summary.export'))
        ->assertForbidden();

    $this->actingAs($ctx['customer'])
        ->get(route('admin.finance.ledger.export'))
        ->assertForbidden();
});
