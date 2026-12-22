<?php

namespace App\Services\Finance;

use App\Models\FinancialTransaction;
use App\Models\RestaurantSubscription;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionInvoice;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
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

            // Payment verification is the only path that makes a paid term effective.
            // Locking the restaurant in activateSubscription prevents two verified invoices
            // from creating overlapping terms.
            $subscription = RestaurantSubscription::query()->whereKey($locked->restaurant_subscription_id)->first();
            if ($subscription !== null) {
                $this->activateSubscription($subscription, null);
            }

            return $locked->refresh();
        });
    }

    /**
     * Make a verified/free subscription effective. A future-dated active record is a queued
     * renewal; RestaurantSubscription::isActive keeps it out of marketplace eligibility until
     * its exact start time.
     */
    public function activateSubscription(RestaurantSubscription $subscription, ?string $requestedStartDate = null): RestaurantSubscription
    {
        return DB::transaction(function () use ($subscription, $requestedStartDate): RestaurantSubscription {
            $locked = RestaurantSubscription::query()->with(['plan', 'invoice'])->whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            $restaurant = $locked->restaurantProfile()->lockForUpdate()->firstOrFail();
            $plan = $locked->plan;

            if (! $plan instanceof SubscriptionPlan || ! $plan->is_active) {
                throw ValidationException::withMessages(['subscription_plan_id' => 'The subscription plan is no longer available.']);
            }

            $requiresInvoice = ! $locked->is_complimentary && (float) $plan->price > 0;
            if (($requiresInvoice && $locked->invoice === null) || ! $locked->hasConfirmedPayment()) {
                throw ValidationException::withMessages(['payment_reference' => 'Payment must be verified before this paid subscription can activate.']);
            }

            $now = $this->businessNow();
            $active = RestaurantSubscription::query()
                ->with('plan')
                ->where('restaurant_profile_id', $restaurant->id)
                ->whereKeyNot($locked->id)
                ->where('status', 'active')
                ->whereNotNull('starts_at')
                ->where('starts_at', '<=', $now)
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $now))
                ->lockForUpdate()
                ->first();

            if ($active?->plan?->is_lifetime) {
                throw ValidationException::withMessages(['status' => 'A lifetime subscription is already effective. Use the explicit plan-change workflow before creating another plan.']);
            }

            if ($active !== null && $active->subscription_plan_id !== $locked->subscription_plan_id) {
                throw ValidationException::withMessages(['subscription_plan_id' => 'An active plan cannot be changed silently. Create an explicit plan-change request instead.']);
            }

            $startsAt = $active?->ends_at !== null
                ? $active->ends_at->copy()->setTimezone(config('app.timezone', 'UTC'))
                : $this->newActivationStart($requestedStartDate, $now);

            $endsAt = $this->endsAt($plan, $startsAt);

            $overlap = RestaurantSubscription::query()
                ->where('restaurant_profile_id', $restaurant->id)
                ->whereKeyNot($locked->id)
                ->where('status', 'active')
                ->whereNotNull('starts_at')
                ->where(function ($query) use ($startsAt, $endsAt): void {
                    $query->whereNull('ends_at');
                    if ($endsAt !== null) {
                        $query->orWhere(function ($term) use ($startsAt, $endsAt): void {
                            $term->where('starts_at', '<', $endsAt)->where('ends_at', '>', $startsAt);
                        });
                    } else {
                        $query->orWhere('ends_at', '>', $startsAt);
                    }
                })
                ->lockForUpdate()
                ->exists();

            if ($overlap) {
                throw ValidationException::withMessages(['status' => 'This activation would overlap an existing effective subscription term.']);
            }

            $locked->forceFill([
                'status' => 'active',
                'starts_at' => $startsAt->setTimezone('UTC'),
                'ends_at' => $endsAt?->setTimezone('UTC'),
            ])->save();

            return $locked->refresh()->load('plan');
        });
    }

    public function newActivationStart(?string $requestedStartDate = null, ?Carbon $now = null): Carbon
    {
        $now ??= $this->businessNow();
        $today = $now->toDateString();
        if ($requestedStartDate !== null && $requestedStartDate !== $today) {
            throw ValidationException::withMessages(['starts_at' => 'The activation start date must be today. The server schedules it at 10:00 in the business timezone.']);
        }

        $start = $now->copy()->startOfDay()->setTime(10, 0, 0);
        return $now->gt($start) ? $start->addDay() : $start;
    }

    public function endsAt(SubscriptionPlan $plan, Carbon $startsAt): ?Carbon
    {
        if ($plan->is_lifetime || $plan->billing_cycle === 'lifetime') return null;

        return $plan->billing_cycle === 'yearly'
            ? $startsAt->copy()->addYearNoOverflow()
            : $startsAt->copy()->addMonthNoOverflow();
    }

    private function businessNow(): Carbon
    {
        return now(config('app.timezone', 'UTC'));
    }
}
