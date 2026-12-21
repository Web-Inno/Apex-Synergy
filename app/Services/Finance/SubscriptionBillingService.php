<?php

namespace App\Services\Finance;

use App\Models\FinancialTransaction;
use App\Models\RestaurantSubscription;
use App\Models\SubscriptionInvoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SubscriptionBillingService
{
    public function __construct(
        private readonly FinancialLedgerService $ledger
    ) {}

    public function createInvoiceForSubscription(
        RestaurantSubscription $subscription,
        ?string $paymentMethod = null
    ): SubscriptionInvoice {
        $subscription->loadMissing('plan');
        $plan = $subscription->plan;
        $amount = round((float) ($plan?->price ?? 0), 2);
        $now = now();

        return SubscriptionInvoice::query()->firstOrCreate(
            ['restaurant_subscription_id' => $subscription->id],
            [
                'invoice_number' => 'INV-SUB-'.$now->format('Ymd').'-'.Str::upper(Str::random(6)),
                'restaurant_profile_id' => $subscription->restaurant_profile_id,
                'subscription_plan_id' => $subscription->subscription_plan_id,
                'amount' => $amount,
                'billing_cycle' => $plan?->billing_cycle ?? 'monthly',
                'status' => $amount <= 0 ? SubscriptionInvoice::STATUS_PAID : SubscriptionInvoice::STATUS_PENDING,
                'payment_method' => $paymentMethod,
                'issued_at' => $now,
                'due_at' => $amount <= 0 ? $now : $now->copy()->addDays(7),
                'paid_at' => $amount <= 0 ? $now : null,
            ]
        );
    }

    public function markInvoicePaid(
        SubscriptionInvoice $invoice,
        ?int $actorId = null,
        ?string $paymentMethod = null,
        ?string $paymentReference = null
    ): SubscriptionInvoice {
        return DB::transaction(function () use ($invoice, $actorId, $paymentMethod, $paymentReference): SubscriptionInvoice {
            $locked = SubscriptionInvoice::query()
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === SubscriptionInvoice::STATUS_PAID) {
                return $locked;
            }

            $now = now();
            $locked->forceFill([
                'status' => SubscriptionInvoice::STATUS_PAID,
                'paid_at' => $now,
                'verified_by' => $actorId ?? $locked->verified_by,
                'payment_method' => $paymentMethod ?? $locked->payment_method,
                'payment_reference' => $paymentReference ?? $locked->payment_reference,
            ])->save();

            $amount = round((float) $locked->amount, 2);
            if ($amount > 0) {
                $this->ledger->record([
                    'restaurant_profile_id' => $locked->restaurant_profile_id,
                    'transaction_type' => FinancialTransaction::TYPE_SUBSCRIPTION_FEE,
                    'amount' => $amount,
                    'reference' => 'SUBFEE-'.$locked->invoice_number,
                    'idempotency_key' => 'sub_invoice:'.$locked->id.':paid',
                    'source_type' => SubscriptionInvoice::class,
                    'source_id' => $locked->id,
                    'description' => 'Subscription fee paid for invoice '.$locked->invoice_number,
                    'created_by' => $actorId,
                ], [
                    [
                        'account_code' => '1000',
                        'account_name' => 'Platform Cash / Bank',
                        'debit' => $amount,
                        'memo' => 'Subscription invoice '.$locked->invoice_number,
                    ],
                    [
                        'account_code' => '4030',
                        'account_name' => 'Subscription Revenue',
                        'credit' => $amount,
                        'memo' => 'Subscription revenue '.$locked->invoice_number,
                    ],
                ]);
            }

            return $locked->refresh();
        });
    }
}
