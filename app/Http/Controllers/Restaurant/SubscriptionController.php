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
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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

    public function index(Request $request, MenuPublicationService $publicationService): JsonResponse|View
    {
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

        $remainingDays = ($active !== null && $active->ends_at !== null)
            ? max(0, (int) now()->startOfDay()->diffInDays($active->ends_at->startOfDay(), false))
            : null;

        return response()->json([
            'data' => $profile->subscriptions()->with(['plan', 'invoice'])->latest()->get(),
            'active_subscription' => $active?->loadMissing(['plan', 'invoice']),
            'scheduled_subscription' => $scheduled->first(),
            'scheduled_subscriptions' => $scheduled->values(),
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

    public function subscribe(Request $request, SubscriptionBillingService $billing): JsonResponse
    {
        $profile = $this->resolveProfile($request);
        Gate::authorize('create', RestaurantSubscription::class);

        $validated = $request->validate([
            'subscription_plan_id' => ['required', 'integer', 'exists:subscription_plans,id'],
            'payment_method' => ['nullable', 'string', 'max:30', Rule::in(['mmqr'])],
        ], [
            'payment_method.in' => 'Only MMQR payment is supported for restaurant subscriptions.',
        ]);

        $plan = SubscriptionPlan::query()
            ->where('is_active', true)
            ->findOrFail($validated['subscription_plan_id']);

        $result = DB::transaction(function () use ($profile, $plan, $validated, $billing): array {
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

            $subscription = RestaurantSubscription::create([
                'restaurant_profile_id' => $profile->id,
                'subscription_plan_id' => $plan->id,
                'max_branches_snapshot' => $plan->max_branches,
                'max_menu_items_snapshot' => $plan->max_menu_items,
                'commission_rate_snapshot' => $plan->commission_rate,
                'status' => 'pending',
            ]);

            $invoice = $billing->createInvoiceForSubscription(
                $subscription,
                (float) $plan->price > 0 ? 'mmqr' : null
            );

            return [
                'subscription' => $subscription->load('plan'),
                'invoice' => $invoice,
            ];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], $result['status']);
        }

        return response()->json([
            'data' => $result['subscription'],
            'invoice' => $result['invoice'],
        ], 201);
    }

    public function invoices(Request $request): JsonResponse
    {
        $profile = $this->resolveProfile($request);
        Gate::authorize('viewAny', RestaurantSubscription::class);

        $invoices = SubscriptionInvoice::query()
            ->where('restaurant_profile_id', $profile->id)
            ->with('plan:id,name,slug,price,commission_rate')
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
