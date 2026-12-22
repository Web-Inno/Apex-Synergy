<?php

namespace App\Services\Finance;

use App\Models\FinancialTransaction;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Services\RestaurantMarketplaceEligibilityService;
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

    /**
     * Find an unresolved pending subscription request that has an active (non-void) invoice.
     * Active-but-future scheduled subscriptions are NOT counted as pending.
     */
    public function findUnresolvedPendingSubscription(
        int $restaurantProfileId,
        ?int $excludeSubscriptionId = null
    ): ?RestaurantSubscription {
        return RestaurantSubscription::query()
            ->with(['plan', 'previousPlan', 'invoice'])
            ->where('restaurant_profile_id', $restaurantProfileId)
            ->when($excludeSubscriptionId !== null, fn ($query) => $query->whereKeyNot($excludeSubscriptionId))
            ->where('status', 'pending')
            ->whereHas('invoice', fn ($query) => $query->where('status', '!=', SubscriptionInvoice::STATUS_VOID))
            ->latest('id')
            ->first();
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

    public function monthlyEquivalentPrice(SubscriptionPlan $plan): float
    {
        if ($plan->is_lifetime) {
            return PHP_FLOAT_MAX;
        }

        $price = (float) $plan->price;

        return $plan->billing_cycle === 'yearly'
            ? round($price / 12, 4)
            : $price;
    }

    public function isHigherTierUpgrade(SubscriptionPlan $currentPlan, SubscriptionPlan $targetPlan): bool
    {
        if ($targetPlan->id === $currentPlan->id || $currentPlan->is_lifetime) {
            return false;
        }

        if ($targetPlan->is_lifetime) {
            return true;
        }

        $currentPrice = round((float) $currentPlan->price, 2);
        $targetPrice = round((float) $targetPlan->price, 2);
        $currentMonthly = $this->monthlyEquivalentPrice($currentPlan);
        $targetMonthly = $this->monthlyEquivalentPrice($targetPlan);

        if ($currentPlan->billing_cycle === $targetPlan->billing_cycle) {
            return $targetPrice > $currentPrice;
        }

        // Monthly -> Yearly upgrade (higher total commitment and equal/higher tier or >= 70% monthly equiv for annual discount)
        if ($currentPlan->billing_cycle === 'monthly' && $targetPlan->billing_cycle === 'yearly') {
            return $targetPrice > $currentPrice
                && ($targetMonthly >= ($currentMonthly * 0.7) || (int) $targetPlan->max_branches >= (int) $currentPlan->max_branches);
        }

        // Yearly -> Monthly upgrade (strictly higher monthly tier and non-reduced branch quota)
        if ($currentPlan->billing_cycle === 'yearly' && $targetPlan->billing_cycle === 'monthly') {
            return $targetMonthly > $currentMonthly
                && (int) $targetPlan->max_branches >= (int) $currentPlan->max_branches
                && $targetPrice > 0;
        }

        return $targetPrice > $currentPrice;
    }

    public function isLowerTierDowngrade(SubscriptionPlan $currentPlan, SubscriptionPlan $targetPlan): bool
    {
        if ($targetPlan->id === $currentPlan->id || $targetPlan->is_lifetime) {
            return false;
        }

        if ($currentPlan->is_lifetime) {
            return true;
        }

        if ($this->isHigherTierUpgrade($currentPlan, $targetPlan)) {
            return false;
        }

        return $this->monthlyEquivalentPrice($targetPlan) < $this->monthlyEquivalentPrice($currentPlan)
            || (int) $targetPlan->max_branches < (int) $currentPlan->max_branches;
    }

    public function resolvePaidBasisAmount(RestaurantSubscription $subscription): float
    {
        if ($subscription->is_complimentary) {
            return 0.0;
        }

        $subscription->loadMissing(['plan', 'invoice']);
        $invoice = $subscription->invoice;

        if ($invoice !== null) {
            if ($invoice->status !== SubscriptionInvoice::STATUS_PAID) {
                return 0.0;
            }

            $effectivePaid = round(
                (float) $invoice->amount + (float) ($invoice->proration_credit_amount ?? 0),
                2
            );

            if ($invoice->original_plan_amount !== null) {
                return round(min((float) $invoice->original_plan_amount, $effectivePaid), 2);
            }

            return $effectivePaid;
        }

        return round((float) ($subscription->plan?->price ?? 0), 2);
    }

    /**
     * Authoritative backend calculation for Standard Stacking vs Immediate Upgrade preview.
     *
     * @return array<string, mixed>
     */
    public function calculateUpgradePreview(
        RestaurantProfile $profile,
        SubscriptionPlan $targetPlan,
        ?Carbon $now = null
    ): array {
        $referenceNow = ($now ?? now())->copy();
        $eligibility = app(RestaurantMarketplaceEligibilityService::class);
        $current = $eligibility->activeValidSubscription($profile);
        $scheduled = $eligibility->scheduledSubscriptions($profile);
        $hasLifetime = $this->hasActiveOrScheduledLifetimeSubscription($profile->id);

        $latestEnd = $this->latestStackableEndDate($profile->id, null, $referenceNow);
        $stackedStartsAt = ($latestEnd !== null && $latestEnd->gt($referenceNow))
            ? $latestEnd->copy()
            : $referenceNow->copy();
        $stackedEndsAt = $this->calculateExpiryDate($stackedStartsAt, $targetPlan);

        $isDowngrade = $current !== null
            && $current->plan !== null
            && $this->isLowerTierDowngrade($current->plan, $targetPlan);

        $standardUpgradeType = $isDowngrade
            ? RestaurantSubscription::UPGRADE_TYPE_SCHEDULED_DOWNGRADE
            : RestaurantSubscription::UPGRADE_TYPE_STANDARD;

        $originalPlanAmount = round((float) $targetPlan->price, 2);

        $immediate = [
            'eligible' => false,
            'reason' => null,
            'original_plan_amount' => $originalPlanAmount,
            'current_paid_amount' => 0.0,
            'total_period_seconds' => 0,
            'remaining_seconds' => 0,
            'remaining_unused_value' => 0.0,
            'applied_credit' => 0.0,
            'final_payable_amount' => $originalPlanAmount,
        ];

        if ($hasLifetime) {
            $immediate['reason'] = 'This restaurant already has an active lifetime subscription.';
        } elseif ($current === null || $current->plan === null) {
            $immediate['reason'] = 'No active subscription is running. Standard Stacking will start immediately upon activation.';
        } elseif ($current->is_complimentary) {
            $immediate['reason'] = 'Complimentary subscriptions are not eligible for prorated immediate upgrades. Choose Standard Stacking instead.';
        } elseif ($current->plan->is_lifetime || $current->ends_at === null || $current->starts_at === null) {
            $immediate['reason'] = 'Current subscription does not have a time-based billing period eligible for proration.';
        } elseif ($scheduled->isNotEmpty()) {
            $immediate['reason'] = 'Immediate upgrade is unavailable while future subscriptions are already queued. Use Standard Stacking instead.';
        } elseif ($current->ends_at->lte($referenceNow)) {
            $immediate['reason'] = 'Current subscription period has already ended.';
        } elseif ($current->subscription_plan_id === $targetPlan->id) {
            $immediate['reason'] = 'You are already subscribed to this plan. Use Standard Stacking to renew.';
        } elseif (! $this->isHigherTierUpgrade($current->plan, $targetPlan)) {
            $immediate['reason'] = $isDowngrade
                ? 'Downgrades take effect after your current plan ends via Standard Stacking so your existing benefits remain intact.'
                : 'Immediate upgrade is only available for eligible higher-tier plans.';
        } else {
            $paidBasis = $this->resolvePaidBasisAmount($current);

            if ($paidBasis <= 0) {
                $immediate['reason'] = 'Current subscription has no paid value eligible for prorated credit.';
            } else {
                $totalSeconds = max(1, (int) $current->starts_at->diffInSeconds($current->ends_at, false));
                $remainingSeconds = max(0, min($totalSeconds, (int) $referenceNow->diffInSeconds($current->ends_at, false)));
                $remainingUnusedValue = round($paidBasis * ($remainingSeconds / $totalSeconds), 2);
                $appliedCredit = round(min($remainingUnusedValue, $originalPlanAmount), 2);
                $finalPayableAmount = round(max(0.0, $originalPlanAmount - $appliedCredit), 2);

                $immediate = [
                    'eligible' => true,
                    'reason' => null,
                    'original_plan_amount' => $originalPlanAmount,
                    'current_paid_amount' => $paidBasis,
                    'total_period_seconds' => $totalSeconds,
                    'remaining_seconds' => $remainingSeconds,
                    'remaining_unused_value' => $remainingUnusedValue,
                    'applied_credit' => $appliedCredit,
                    'final_payable_amount' => $finalPayableAmount,
                ];
            }
        }

        return [
            'current_subscription_id' => $current?->id,
            'current_plan' => $current?->plan,
            'target_plan' => $targetPlan,
            'is_downgrade' => $isDowngrade,
            'standard_stacking' => [
                'eligible' => ! $hasLifetime,
                'reason' => $hasLifetime ? 'This restaurant already has an active lifetime subscription.' : null,
                'upgrade_type' => $standardUpgradeType,
                'estimated_starts_at' => $stackedStartsAt->toIso8601String(),
                'estimated_ends_at' => $stackedEndsAt?->toIso8601String(),
                'payable_amount' => $originalPlanAmount,
            ],
            'immediate_upgrade' => $immediate,
        ];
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
        } elseif ($subscription->upgrade_type === RestaurantSubscription::UPGRADE_TYPE_IMMEDIATE) {
            $startsAt = $referenceNow->copy();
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

    /**
     * @param  array<string, mixed>  $pricingOverrides
     */
    public function createInvoiceForSubscription(
        RestaurantSubscription $subscription,
        ?string $paymentMethod = null,
        array $pricingOverrides = []
    ): SubscriptionInvoice {
        $subscription->loadMissing('plan');
        $plan = $subscription->plan;
        $originalPlanAmount = round((float) ($pricingOverrides['original_plan_amount'] ?? $plan?->price ?? 0), 2);
        $remainingUnusedValue = round((float) ($pricingOverrides['remaining_unused_value'] ?? 0), 2);
        $prorationCredit = round((float) ($pricingOverrides['proration_credit_amount'] ?? $subscription->proration_credit_amount ?? 0), 2);
        $amount = array_key_exists('amount', $pricingOverrides)
            ? round((float) $pricingOverrides['amount'], 2)
            : round(max(0.0, $originalPlanAmount - $prorationCredit), 2);

        $upgradeType = (string) ($pricingOverrides['upgrade_type'] ?? $subscription->upgrade_type ?? RestaurantSubscription::UPGRADE_TYPE_STANDARD);
        $upgradeReference = $pricingOverrides['upgrade_reference'] ?? $subscription->upgrade_reference;
        $isImmediateUpgrade = $upgradeType === RestaurantSubscription::UPGRADE_TYPE_IMMEDIATE;
        $autoMarkPaid = $amount <= 0 && ! $isImmediateUpgrade;
        $now = now();

        return SubscriptionInvoice::query()->firstOrCreate(
            ['restaurant_subscription_id' => $subscription->id],
            [
                'invoice_number' => 'INV-SUB-'.$now->format('Ymd').'-'.Str::upper(Str::random(6)),
                'restaurant_profile_id' => $subscription->restaurant_profile_id,
                'previous_subscription_id' => $pricingOverrides['previous_subscription_id'] ?? $subscription->previous_subscription_id,
                'previous_plan_id' => $pricingOverrides['previous_plan_id'] ?? $subscription->previous_plan_id,
                'subscription_plan_id' => $subscription->subscription_plan_id,
                'amount' => $amount,
                'original_plan_amount' => $originalPlanAmount,
                'remaining_unused_value' => $remainingUnusedValue,
                'proration_credit_amount' => $prorationCredit,
                'billing_cycle' => $plan?->billing_cycle ?? 'monthly',
                'upgrade_type' => $upgradeType,
                'upgrade_reference' => $upgradeReference,
                'status' => $autoMarkPaid ? SubscriptionInvoice::STATUS_PAID : SubscriptionInvoice::STATUS_PENDING,
                'payment_method' => $paymentMethod,
                'issued_at' => $now,
                'due_at' => $autoMarkPaid ? $now : $now->copy()->addDays(7),
                'paid_at' => $autoMarkPaid ? $now : null,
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

            $payableAmount = round((float) $locked->amount, 2);
            $prorationCredit = round((float) ($locked->proration_credit_amount ?? 0), 2);
            $grossAmount = round($payableAmount + $prorationCredit, 2);

            if ($grossAmount > 0) {
                $lines = [];
                if ($payableAmount > 0) {
                    $lines[] = [
                        'account_code' => '1000',
                        'account_name' => 'Platform Cash / Bank',
                        'debit' => $payableAmount,
                        'memo' => 'Subscription invoice '.$locked->invoice_number,
                    ];
                }
                if ($prorationCredit > 0) {
                    $lines[] = [
                        'account_code' => '4035',
                        'account_name' => 'Subscription Proration Credit Applied',
                        'debit' => $prorationCredit,
                        'memo' => 'Prorated upgrade credit '.$locked->invoice_number.($locked->upgrade_reference ? ' ('.$locked->upgrade_reference.')' : ''),
                    ];
                }
                $lines[] = [
                    'account_code' => '4030',
                    'account_name' => 'Subscription Revenue',
                    'credit' => $grossAmount,
                    'memo' => 'Subscription revenue '.$locked->invoice_number,
                ];

                $description = $prorationCredit > 0
                    ? "Subscription upgrade fee paid for invoice {$locked->invoice_number} (payable {$payableAmount}, proration credit {$prorationCredit})"
                    : 'Subscription fee paid for invoice '.$locked->invoice_number;

                $this->ledger->record([
                    'restaurant_profile_id' => $locked->restaurant_profile_id,
                    'transaction_type' => FinancialTransaction::TYPE_SUBSCRIPTION_FEE,
                    'amount' => $payableAmount,
                    'reference' => 'SUBFEE-'.$locked->invoice_number,
                    'idempotency_key' => 'sub_invoice:'.$locked->id.':paid',
                    'source_type' => SubscriptionInvoice::class,
                    'source_id' => $locked->id,
                    'description' => $description,
                    'created_by' => $actorId,
                ], $lines);
            }

            return $locked->refresh();
        });
    }
}
