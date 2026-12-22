<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Services\Finance\SubscriptionBillingService;
use App\Services\MenuPublicationService;
use App\Services\RestaurantMarketplaceEligibilityService;
use App\Services\Subscription\SubscriptionBenefitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function plans(): JsonResponse
    {
        $plans = SubscriptionPlan::query()
            ->where('is_active', true)
            ->orderBy('price')
            ->get();

        return response()->json(['data' => $plans]);
    }

    public function index(
        Request $request,
        MenuPublicationService $publicationService,
        SubscriptionBillingService $billing
    ): JsonResponse|View {
        if (! $request->expectsJson()) {
            Gate::authorize('viewAny', RestaurantSubscription::class);

            return view('pages.restaurants.subscriptions.index');
        }

        $profile = $this->resolveProfile($request);
        Gate::authorize('viewAny', RestaurantSubscription::class);

        $active = $publicationService->validSubscription($profile);
        $eligibility = app(RestaurantMarketplaceEligibilityService::class);
        $benefits = app(SubscriptionBenefitService::class);
        $scheduled = $eligibility->scheduledSubscriptions($profile);
        $pending = $billing->findUnresolvedPendingSubscription($profile->id);

        $remainingDays = ($active !== null && $active->ends_at !== null)
            ? max(0, (int) now()->startOfDay()->diffInDays($active->ends_at->startOfDay(), false))
            : null;

        return response()->json([
            'data' => $profile->subscriptions()->with(['plan', 'previousPlan', 'invoice.previousPlan'])->latest('id')->get(),
            'active_subscription' => $active?->loadMissing(['plan', 'previousPlan', 'invoice']),
            'scheduled_subscription' => $scheduled->first()?->loadMissing(['plan', 'previousPlan', 'invoice']),
            'scheduled_subscriptions' => $scheduled->loadMissing(['plan', 'previousPlan', 'invoice'])->values(),
            'pending_subscription' => $pending,
            'eligibility' => [
                'marketplace_eligible' => $eligibility->canAppearInMarketplace($profile),
                'failure_reason' => $eligibility->getEligibilityFailureReason($profile),
                'remaining_days' => $remainingDays,
                'delivery_radius_km' => $benefits->getMaximumDeliveryRadius($profile),
                'can_create_promotions' => $benefits->canCreatePromotion($profile),
                'can_view_advanced_reports' => $benefits->canViewAdvancedReports($profile),
            ],
        ]);
    }

    public function upgradePreview(Request $request, SubscriptionBillingService $billing): JsonResponse
    {
        $profile = $this->resolveProfile($request);
        Gate::authorize('viewAny', RestaurantSubscription::class);

        $validated = $request->validate([
            'subscription_plan_id' => ['required', 'integer', 'exists:subscription_plans,id'],
        ]);

        $plan = SubscriptionPlan::query()
            ->where('is_active', true)
            ->findOrFail($validated['subscription_plan_id']);

        return response()->json([
            'data' => $billing->calculateUpgradePreview($profile, $plan),
        ]);
    }

    public function subscribe(Request $request, SubscriptionBillingService $billing): JsonResponse
    {
        $profile = $this->resolveProfile($request);
        Gate::authorize('create', RestaurantSubscription::class);

        $validated = $request->validate([
            'subscription_plan_id' => ['required', 'integer', 'exists:subscription_plans,id'],
            'payment_method' => ['nullable', 'string', 'max:30'],
            'upgrade_mode' => ['nullable', 'string', Rule::in([
                RestaurantSubscription::UPGRADE_TYPE_STANDARD,
                RestaurantSubscription::UPGRADE_TYPE_IMMEDIATE,
            ])],
        ]);

        $plan = SubscriptionPlan::query()
            ->where('is_active', true)
            ->findOrFail($validated['subscription_plan_id']);

        $requestedMode = $validated['upgrade_mode'] ?? RestaurantSubscription::UPGRADE_TYPE_STANDARD;

        $result = DB::transaction(function () use ($profile, $plan, $validated, $requestedMode, $billing): array {
            RestaurantProfile::query()
                ->whereKey($profile->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($billing->hasActiveOrScheduledLifetimeSubscription($profile->id)) {
                return [
                    'error' => 'This restaurant already has an active lifetime subscription.',
                    'status' => 422,
                ];
            }

            $existingPending = $billing->findUnresolvedPendingSubscription($profile->id);
            if ($existingPending !== null) {
                return [
                    'error' => 'You already have an unresolved pending subscription request. Complete payment or cancel it before requesting another plan.',
                    'status' => 422,
                    'pending_subscription' => $existingPending,
                ];
            }

            $preview = $billing->calculateUpgradePreview($profile, $plan);

            if ($requestedMode === RestaurantSubscription::UPGRADE_TYPE_IMMEDIATE) {
                if (! $preview['immediate_upgrade']['eligible']) {
                    return [
                        'error' => $preview['immediate_upgrade']['reason'] ?? 'This plan is not eligible for an immediate upgrade.',
                        'status' => 422,
                    ];
                }

                $upgradeRef = 'UPG-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
                $immediateCalc = $preview['immediate_upgrade'];

                $subscription = RestaurantSubscription::create([
                    'restaurant_profile_id' => $profile->id,
                    'subscription_plan_id' => $plan->id,
                    'previous_subscription_id' => $preview['current_subscription_id'],
                    'previous_plan_id' => $preview['current_plan']?->id,
                    'max_branches_snapshot' => $plan->max_branches,
                    'max_menu_items_snapshot' => $plan->max_menu_items,
                    'commission_rate_snapshot' => $plan->commission_rate,
                    'proration_credit_amount' => $immediateCalc['applied_credit'],
                    'upgrade_reference' => $upgradeRef,
                    'status' => 'pending',
                    'upgrade_type' => RestaurantSubscription::UPGRADE_TYPE_IMMEDIATE,
                ]);

                $invoice = $billing->createInvoiceForSubscription(
                    $subscription,
                    $validated['payment_method'] ?? null,
                    [
                        'previous_subscription_id' => $preview['current_subscription_id'],
                        'previous_plan_id' => $preview['current_plan']?->id,
                        'amount' => $immediateCalc['final_payable_amount'],
                        'original_plan_amount' => $immediateCalc['original_plan_amount'],
                        'remaining_unused_value' => $immediateCalc['remaining_unused_value'],
                        'proration_credit_amount' => $immediateCalc['applied_credit'],
                        'upgrade_type' => RestaurantSubscription::UPGRADE_TYPE_IMMEDIATE,
                        'upgrade_reference' => $upgradeRef,
                    ]
                );

                return [
                    'subscription' => $subscription->load(['plan', 'previousPlan']),
                    'invoice' => $invoice,
                ];
            }

            $standardType = $preview['standard_stacking']['upgrade_type'];

            $subscription = RestaurantSubscription::create([
                'restaurant_profile_id' => $profile->id,
                'subscription_plan_id' => $plan->id,
                'previous_subscription_id' => $preview['current_subscription_id'],
                'previous_plan_id' => $preview['current_plan']?->id,
                'max_branches_snapshot' => $plan->max_branches,
                'max_menu_items_snapshot' => $plan->max_menu_items,
                'commission_rate_snapshot' => $plan->commission_rate,
                'proration_credit_amount' => 0,
                'status' => 'pending',
                'upgrade_type' => $standardType,
            ]);

            $invoice = $billing->createInvoiceForSubscription(
                $subscription,
                $validated['payment_method'] ?? null,
                [
                    'previous_subscription_id' => $preview['current_subscription_id'],
                    'previous_plan_id' => $preview['current_plan']?->id,
                    'amount' => round((float) $plan->price, 2),
                    'original_plan_amount' => round((float) $plan->price, 2),
                    'remaining_unused_value' => 0,
                    'proration_credit_amount' => 0,
                    'upgrade_type' => $standardType,
                ]
            );

            return [
                'subscription' => $subscription->load(['plan', 'previousPlan']),
                'invoice' => $invoice,
            ];
        });

        if (isset($result['error'])) {
            $body = ['message' => $result['error']];
            if (isset($result['pending_subscription'])) {
                $body['pending_subscription'] = $result['pending_subscription'];
            }

            return response()->json($body, $result['status']);
        }

        return response()->json([
            'data' => $result['subscription'],
            'invoice' => $result['invoice'],
        ], 201);
    }

    public function cancelPending(Request $request, RestaurantSubscription $subscription): JsonResponse
    {
        $profile = $this->resolveProfile($request);
        Gate::authorize('view', $subscription);
        abort_unless($subscription->restaurant_profile_id === $profile->id, 403);

        $result = DB::transaction(function () use ($profile, $subscription): array {
            RestaurantProfile::query()
                ->whereKey($profile->id)
                ->lockForUpdate()
                ->firstOrFail();

            $locked = RestaurantSubscription::query()
                ->with(['plan', 'invoice'])
                ->whereKey($subscription->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'pending') {
                return [
                    'error' => 'Only unpaid pending subscription requests can be cancelled.',
                    'status' => 422,
                ];
            }

            $invoice = $locked->invoice !== null
                ? SubscriptionInvoice::query()->whereKey($locked->invoice->id)->lockForUpdate()->first()
                : null;

            if ($invoice !== null && $invoice->status === SubscriptionInvoice::STATUS_PAID) {
                return [
                    'error' => 'Paid subscription invoices cannot be cancelled. Please contact platform support.',
                    'status' => 422,
                ];
            }

            $locked->forceFill(['status' => 'cancelled'])->save();

            if ($invoice !== null && $invoice->status !== SubscriptionInvoice::STATUS_VOID) {
                $invoice->forceFill([
                    'status' => SubscriptionInvoice::STATUS_VOID,
                    'notes' => trim(($invoice->notes ? $invoice->notes.' | ' : '').'Cancelled by restaurant owner before payment.'),
                ])->save();
            }

            return [
                'subscription' => $locked->refresh()->load(['plan', 'previousPlan', 'invoice']),
            ];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], $result['status']);
        }

        return response()->json([
            'message' => 'Pending subscription request cancelled.',
            'data' => $result['subscription'],
        ]);
    }

    public function invoices(Request $request): JsonResponse
    {
        $profile = $this->resolveProfile($request);
        Gate::authorize('viewAny', RestaurantSubscription::class);

        $invoices = SubscriptionInvoice::query()
            ->where('restaurant_profile_id', $profile->id)
            ->with([
                'plan:id,name,slug,price,commission_rate',
                'previousPlan:id,name,slug,price',
            ])
            ->latest('id')
            ->get();

        return response()->json(['data' => $invoices]);
    }

    private function resolveProfile(Request $request): RestaurantProfile
    {
        $profile = $request->user()?->restaurantProfile;
        abort_if(! $profile, 404, 'Restaurant profile not found.');

        return $profile;
    }
}
