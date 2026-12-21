<?php

namespace App\Services\Finance;

use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\OrderTaxDetail;
use App\Models\TaxLiability;
use App\Models\VoucherUsage;
use App\Services\Campaigns\VoucherLifecycleService;
use Illuminate\Support\Facades\DB;

class OrderEarningsService
{
    public function __construct(
        private readonly FinancialLedgerService $ledger
    ) {}

    /**
     * Post immutable, idempotent completion earnings for a completed order.
     *
     * @return array<string, FinancialTransaction|null>
     */
    public function postCompletionEarnings(Order $order, ?int $actorId = null): array
    {
        return DB::transaction(function () use ($order, $actorId): array {
            $locked = Order::query()
                ->with(['branch', 'delivery.deliveryPartner'])
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->order_status !== 'completed') {
                return [
                    'restaurant_earning' => null,
                    'commission' => null,
                    'rider_earning' => null,
                    'delivery_margin' => null,
                ];
            }

            $restaurantProfileId = $locked->branch?->restaurant_profile_id;
            $riderUserId = $locked->delivery?->deliveryPartner?->user_id;

            $commissionAmount = round((float) $locked->commission_amount, 2);
            $hasExplicitSnapshot = (float) $locked->restaurant_earning > 0
                || (float) $locked->discount_amount > 0
                || $locked->voucher_id !== null
                || (float) $locked->tax_amount > 0
                || (float) $locked->service_fee > 0
                || (float) $locked->subtotal <= 0;

            $restaurantEarning = $hasExplicitSnapshot
                ? round((float) $locked->restaurant_earning, 2)
                : max(0.0, round((float) $locked->subtotal - $commissionAmount, 2));

            $riderEarning = round((float) ($locked->delivery?->delivery_earning ?? $locked->rider_earning ?? 0), 2);
            $deliveryMargin = round((float) $locked->delivery_fee - $riderEarning, 2);

            $locked->forceFill([
                'restaurant_earning' => $restaurantEarning,
                'rider_earning' => $riderEarning,
                'delivery_margin' => $deliveryMargin,
            ])->save();

            $this->finalizeDiscountFunding($locked, $restaurantProfileId, $actorId);
            $this->recordTaxCollected($locked, $restaurantProfileId, $actorId);

            $restaurantTx = null;
            if ($restaurantEarning > 0 && $restaurantProfileId !== null) {
                $restaurantTx = $this->ledger->record([
                    'order_id' => $locked->id,
                    'restaurant_profile_id' => $restaurantProfileId,
                    'customer_id' => $locked->customer_id,
                    'transaction_type' => FinancialTransaction::TYPE_RESTAURANT_EARNING,
                    'amount' => $restaurantEarning,
                    'reference' => 'REARN-'.$locked->order_number,
                    'idempotency_key' => 'order:'.$locked->id.':restaurant_earning',
                    'source_type' => Order::class,
                    'source_id' => $locked->id,
                    'description' => 'Restaurant net food earning for order '.$locked->order_number,
                    'created_by' => $actorId,
                ], [
                    [
                        'account_code' => '2000',
                        'account_name' => 'Order Clearing Liability',
                        'debit' => $restaurantEarning,
                        'memo' => 'Allocate restaurant earning for '.$locked->order_number,
                    ],
                    [
                        'account_code' => '2100',
                        'account_name' => 'Restaurant Payable',
                        'credit' => $restaurantEarning,
                        'memo' => 'Payable to restaurant #'.$restaurantProfileId,
                    ],
                ]);
            }

            $commissionTx = null;
            if ($commissionAmount > 0) {
                $commissionTx = $this->ledger->record([
                    'order_id' => $locked->id,
                    'restaurant_profile_id' => $restaurantProfileId,
                    'customer_id' => $locked->customer_id,
                    'transaction_type' => FinancialTransaction::TYPE_COMMISSION,
                    'amount' => $commissionAmount,
                    'reference' => 'COMM-'.$locked->order_number,
                    'idempotency_key' => 'order:'.$locked->id.':commission',
                    'source_type' => Order::class,
                    'source_id' => $locked->id,
                    'description' => 'Platform commission for order '.$locked->order_number,
                    'created_by' => $actorId,
                ], [
                    [
                        'account_code' => '2000',
                        'account_name' => 'Order Clearing Liability',
                        'debit' => $commissionAmount,
                        'memo' => 'Commission recognized for '.$locked->order_number,
                    ],
                    [
                        'account_code' => '4010',
                        'account_name' => 'Commission Revenue',
                        'credit' => $commissionAmount,
                        'memo' => 'Platform commission revenue',
                    ],
                ]);
            }

            $riderTx = null;
            if ($riderEarning > 0 && $riderUserId !== null) {
                $riderTx = $this->ledger->record([
                    'order_id' => $locked->id,
                    'user_id' => $riderUserId,
                    'rider_id' => $riderUserId,
                    'restaurant_profile_id' => $restaurantProfileId,
                    'transaction_type' => FinancialTransaction::TYPE_RIDER_EARNING,
                    'amount' => $riderEarning,
                    'reference' => 'RIDER-'.$locked->order_number,
                    'idempotency_key' => 'order:'.$locked->id.':rider_earning',
                    'source_type' => Order::class,
                    'source_id' => $locked->id,
                    'description' => 'Delivery rider earning for order '.$locked->order_number,
                    'created_by' => $actorId,
                ], [
                    [
                        'account_code' => '2000',
                        'account_name' => 'Order Clearing Liability',
                        'debit' => $riderEarning,
                        'memo' => 'Allocate rider earning for '.$locked->order_number,
                    ],
                    [
                        'account_code' => '2200',
                        'account_name' => 'Rider Payable',
                        'credit' => $riderEarning,
                        'memo' => 'Payable to rider #'.$riderUserId,
                    ],
                ]);
            }

            $marginTx = null;
            if ($deliveryMargin !== 0.0) {
                $absMargin = round(abs($deliveryMargin), 2);
                $lines = $deliveryMargin > 0
                    ? [
                        [
                            'account_code' => '2000',
                            'account_name' => 'Order Clearing Liability',
                            'debit' => $absMargin,
                            'memo' => 'Delivery margin for '.$locked->order_number,
                        ],
                        [
                            'account_code' => '4020',
                            'account_name' => 'Delivery Margin Revenue',
                            'credit' => $absMargin,
                            'memo' => 'Delivery fee margin revenue',
                        ],
                    ]
                    : [
                        [
                            'account_code' => '5020',
                            'account_name' => 'Delivery Subsidy Expense',
                            'debit' => $absMargin,
                            'memo' => 'Delivery subsidy for '.$locked->order_number,
                        ],
                        [
                            'account_code' => '2000',
                            'account_name' => 'Order Clearing Liability',
                            'credit' => $absMargin,
                            'memo' => 'Cover rider payout excess for '.$locked->order_number,
                        ],
                    ];

                $marginTx = $this->ledger->record([
                    'order_id' => $locked->id,
                    'restaurant_profile_id' => $restaurantProfileId,
                    'transaction_type' => FinancialTransaction::TYPE_DELIVERY_MARGIN,
                    'amount' => $deliveryMargin,
                    'reference' => 'DMARG-'.$locked->order_number,
                    'idempotency_key' => 'order:'.$locked->id.':delivery_margin',
                    'source_type' => Order::class,
                    'source_id' => $locked->id,
                    'description' => 'Delivery fee margin for order '.$locked->order_number,
                    'created_by' => $actorId,
                ], $lines);
            }

            return [
                'restaurant_earning' => $restaurantTx,
                'commission' => $commissionTx,
                'rider_earning' => $riderTx,
                'delivery_margin' => $marginTx,
            ];
        });
    }

    private function finalizeDiscountFunding(Order $order, ?int $restaurantProfileId, ?int $actorId): void
    {
        $usage = app(VoucherLifecycleService::class)->redeemForOrder($order, $actorId);

        if ($usage === null) {
            return;
        }

        $platformFunded = round((float) $usage->platform_funded_amount, 2);
        $sponsorFunded = round((float) $usage->sponsor_funded_amount, 2);

        if ($platformFunded > 0) {
            $this->ledger->record([
                'order_id' => $order->id,
                'restaurant_profile_id' => $restaurantProfileId,
                'customer_id' => $order->customer_id,
                'transaction_type' => FinancialTransaction::TYPE_PLATFORM_DISCOUNT_EXPENSE,
                'amount' => $platformFunded,
                'reference' => 'PDISC-'.$order->order_number,
                'idempotency_key' => 'order:'.$order->id.':platform_discount',
                'source_type' => VoucherUsage::class,
                'source_id' => $usage->id,
                'description' => 'Platform-funded voucher discount for '.$order->order_number,
                'created_by' => $actorId,
            ], [
                ['account_code' => '5030', 'account_name' => 'Promotional Discount Expense', 'debit' => $platformFunded, 'memo' => 'Platform discount '.$order->order_number],
                ['account_code' => '2000', 'account_name' => 'Order Clearing Liability', 'credit' => $platformFunded, 'memo' => 'Fund clearing for '.$order->order_number],
            ]);
        }

        if ($sponsorFunded > 0) {
            $this->ledger->record([
                'order_id' => $order->id,
                'restaurant_profile_id' => $restaurantProfileId,
                'customer_id' => $order->customer_id,
                'transaction_type' => FinancialTransaction::TYPE_SPONSOR_DISCOUNT_SUBSIDY,
                'amount' => $sponsorFunded,
                'reference' => 'SDISC-'.$order->order_number,
                'idempotency_key' => 'order:'.$order->id.':sponsor_discount',
                'source_type' => VoucherUsage::class,
                'source_id' => $usage->id,
                'description' => 'Sponsor-funded voucher subsidy for '.$order->order_number,
                'created_by' => $actorId,
            ], [
                ['account_code' => '2300', 'account_name' => 'Restricted Sponsor Funding Liability', 'debit' => $sponsorFunded, 'memo' => 'Consume sponsor budget '.$order->order_number],
                ['account_code' => '2000', 'account_name' => 'Order Clearing Liability', 'credit' => $sponsorFunded, 'memo' => 'Fund clearing for '.$order->order_number],
            ]);
        }
    }

    private function recordTaxCollected(Order $order, ?int $restaurantProfileId, ?int $actorId): void
    {
        $taxAmount = round((float) $order->tax_amount, 2);
        if ($taxAmount <= 0) {
            return;
        }

        $tx = $this->ledger->record([
            'order_id' => $order->id,
            'restaurant_profile_id' => $restaurantProfileId,
            'customer_id' => $order->customer_id,
            'transaction_type' => FinancialTransaction::TYPE_TAX_COLLECTED,
            'amount' => $taxAmount,
            'reference' => 'TAX-'.$order->order_number,
            'idempotency_key' => 'order:'.$order->id.':tax',
            'source_type' => Order::class,
            'source_id' => $order->id,
            'description' => 'Tax collected for order '.$order->order_number,
            'created_by' => $actorId,
        ], [
            ['account_code' => '2000', 'account_name' => 'Order Clearing Liability', 'debit' => $taxAmount, 'memo' => 'Tax allocation '.$order->order_number],
            ['account_code' => '2400', 'account_name' => 'Tax Payable Liability', 'credit' => $taxAmount, 'memo' => 'Tax liability accrued '.$order->order_number],
        ]);

        $details = OrderTaxDetail::query()->where('order_id', $order->id)->get();
        foreach ($details as $detail) {
            TaxLiability::query()->firstOrCreate(
                [
                    'order_id' => $order->id,
                    'transaction_type' => $detail->transaction_type,
                ],
                [
                    'financial_transaction_id' => $tx->id,
                    'tax_rule_id' => $detail->tax_rule_id,
                    'restaurant_profile_id' => $restaurantProfileId,
                    'jurisdiction' => $detail->taxRule?->jurisdiction ?? 'MM',
                    'collected_by' => $detail->collection_responsibility_snapshot,
                    'taxable_base' => $detail->taxable_base,
                    'tax_amount' => $detail->tax_amount,
                    'status' => TaxLiability::STATUS_ACCRUED,
                ]
            );
        }
    }
}
