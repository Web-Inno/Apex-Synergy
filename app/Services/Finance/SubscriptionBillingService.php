<?php

namespace App\Services\Finance;

use App\Models\FinancialTransaction;
use App\Models\RestaurantSubscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class SubscriptionBillingService
{
    public function __construct(
        private readonly FinancialLedgerService $ledger
    ) {}

    public function hasActiveOrScheduledLifetimeSubscription(
        int $restaurantProfileId,
        ?int $excludeSubscriptionId = null
    ): bool {
        return RestaurantSubscription::query()
            ->where('restaurant_profile_id', $restaurantProfileId)
            ->when($excludeSubscriptionId !== null, fn ($query) => $query->whereKeyNot($excludeSubscriptionId))
            ->where('status', 'active')
            ->confirmedPayment()
            ->whereNull('ends_at')
            ->whereHas('plan', fn ($planQuery) => $planQuery->where('is_lifetime', true))
            ->exists();
    }

    public function latestStackableEndDate(
        int $restaurantProfileId,
        ?int $excludeSubscriptionId = null,
        ?Carbon $now = null
    ): ?Carbon {
        $referenceNow = ($now ?? now())->copy();

        $latest = RestaurantSubscription::query()
            ->where('restaurant_profile_id', $restaurantProfileId)
            ->when($excludeSubscriptionId !== null, fn ($query) => $query->whereKeyNot($excludeSubscriptionId))
            ->where('status', 'active')
            ->confirmedPayment()
            ->whereNotNull('ends_at')
            ->where('ends_at', '>', $referenceNow)
            ->orderByDesc('ends_at')
            ->orderByDesc('id')
            ->first();

        return $latest?->ends_at?->copy();
    }

    public function calculateExpiryDate(Carbon $startsAt, ?SubscriptionPlan $plan): ?Carbon
    {
        if ($plan?->is_lifetime) {
            return null;
        }

        return $plan?->billing_cycle === 'yearly'
            ? $startsAt->copy()->addYear()
            : $startsAt->copy()->addMonth();
    }

    /**
     * Resolve activation starts_at and ends_at for a subscription.
     * Should be invoked inside a database transaction holding a lock on the restaurant profile.
     *
     * @return array{starts_at: Carbon, ends_at: ?Carbon}
     */
    public function resolveActivationWindow(
        RestaurantSubscription $subscription,
        ?Carbon $explicitStartsAt = null,
        ?Carbon $explicitEndsAt = null,
        ?Carbon $now = null
    ): array {
        $subscription->loadMissing('plan');
        $plan = $subscription->plan;
        $referenceNow = ($now ?? now())->copy();

        if ($explicitStartsAt !== null) {
            $startsAt = $explicitStartsAt->copy();
        } elseif ($subscription->status === 'active' && $subscription->starts_at !== null) {
            $startsAt = $subscription->starts_at->copy();
        } else {
            $latestEnd = $this->latestStackableEndDate(
                $subscription->restaurant_profile_id,
                $subscription->id,
                $referenceNow
            );

            $startsAt = ($latestEnd !== null && $latestEnd->gt($referenceNow))
                ? $latestEnd->copy()
                : $referenceNow->copy();
        }

        if ($plan?->is_lifetime) {
            return [
                'starts_at' => $startsAt,
                'ends_at' => null,
            ];
        }

        if ($explicitEndsAt !== null) {
            $endsAt = $explicitEndsAt->copy();
        } elseif ($subscription->status === 'active' && $subscription->ends_at !== null && $explicitStartsAt === null) {
            $endsAt = $subscription->ends_at->copy();
        } else {
            $endsAt = $this->calculateExpiryDate($startsAt, $plan);
        }

        if ($endsAt === null || $endsAt->lte($startsAt)) {
            throw new InvalidArgumentException('Time-based subscriptions must have an end date after starts_at.');
        }

        return [
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ];
    }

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
