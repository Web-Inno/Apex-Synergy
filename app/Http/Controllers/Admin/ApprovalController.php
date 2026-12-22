<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryPartnerProfile;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\SubscriptionInvoice;
use App\Services\AuditLogService;
use App\Services\Finance\SubscriptionBillingService;
use App\Services\RestaurantMarketplaceEligibilityService;
use App\Services\Subscription\SubscriptionBenefitService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ApprovalController extends Controller
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function updateRestaurant(Request $request, RestaurantProfile $restaurant): JsonResponse
    {
        $validated = $request->validate([
            'approval_status' => ['required', 'string', Rule::in(['approved', 'rejected', 'suspended'])],
        ]);

        DB::transaction(function () use ($request, $restaurant, $validated): void {
            $old = $restaurant->only(['approval_status', 'approved_by', 'approved_at']);

            $restaurant->forceFill([
                'approval_status' => $validated['approval_status'],
                'approved_by' => $request->user()->id,
                'approved_at' => $validated['approval_status'] === 'approved' ? now() : null,
            ])->save();

            $this->audit->record(
                $request,
                'restaurant.approval.updated',
                'restaurants',
                $restaurant,
                $old,
                $restaurant->only(['approval_status', 'approved_by', 'approved_at'])
            );
        });

        return response()->json(['data' => $restaurant->refresh()]);
    }

    public function updateBranch(Request $request, RestaurantBranch $branch): JsonResponse
    {
        $validated = $request->validate([
            'approval_status' => ['required', 'string', Rule::in(['approved', 'rejected', 'suspended'])],
        ]);

        DB::transaction(function () use ($request, $branch, $validated): void {
            $old = $branch->only(['approval_status', 'approved_by', 'approved_at']);

            $branch->forceFill([
                'approval_status' => $validated['approval_status'],
                'approved_by' => $request->user()->id,
                'approved_at' => $validated['approval_status'] === 'approved' ? now() : null,
            ])->save();

            $this->audit->record(
                $request,
                'branch.approval.updated',
                'branches',
                $branch,
                $old,
                $branch->only(['approval_status', 'approved_by', 'approved_at'])
            );
        });

        return response()->json(['data' => $branch->refresh()]);
    }

    public function updateDeliveryPartner(Request $request, DeliveryPartnerProfile $deliveryPartner): JsonResponse
    {
        $validated = $request->validate([
            'verification_status' => ['required', 'string', Rule::in(['approved', 'rejected', 'suspended'])],
        ]);

        DB::transaction(function () use ($request, $deliveryPartner, $validated): void {
            $old = $deliveryPartner->only(['verification_status', 'verified_by', 'verified_at']);

            $deliveryPartner->forceFill([
                'verification_status' => $validated['verification_status'],
                'verified_by' => $request->user()->id,
                'verified_at' => $validated['verification_status'] === 'approved' ? now() : null,
            ])->save();

            $this->audit->record(
                $request,
                'delivery_partner.verification.updated',
                'delivery_partners',
                $deliveryPartner,
                $old,
                $deliveryPartner->only(['verification_status', 'verified_by', 'verified_at'])
            );
        });

        return response()->json(['data' => $deliveryPartner->refresh()]);
    }

    public function updateSubscription(
        Request $request,
        RestaurantSubscription $subscription,
        SubscriptionBillingService $billing,
        RestaurantMarketplaceEligibilityService $eligibility
    ): JsonResponse {
        Gate::authorize('update', $subscription);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['active', 'cancelled', 'expired', 'suspended'])],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
            'is_complimentary' => ['sometimes', 'boolean'],
            'suspension_reason' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['nullable', 'string', 'max:30'],
            'payment_reference' => ['nullable', 'string', 'max:150'],
            'activation_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $result = DB::transaction(function () use ($request, $subscription, $validated, $billing, $eligibility): array {
            RestaurantProfile::query()
                ->whereKey($subscription->restaurant_profile_id)
                ->lockForUpdate()
                ->firstOrFail();

            $locked = RestaurantSubscription::query()
                ->with(['plan', 'invoice'])
                ->whereKey($subscription->id)
                ->lockForUpdate()
                ->firstOrFail();

            $updates = ['status' => $validated['status']];
            if (array_key_exists('is_complimentary', $validated)) {
                $updates['is_complimentary'] = (bool) $validated['is_complimentary'];
            }
            if ($validated['status'] === 'suspended') {
                $updates['suspension_reason'] = $validated['suspension_reason'] ?? 'Suspended by administrator.';
            }

            if ($validated['status'] === 'active') {
                $plan = $locked->plan;
                $isComplimentary = (bool) ($updates['is_complimentary'] ?? $locked->is_complimentary);
                $existingInvoice = $locked->invoice;
                $alreadyPaid = $existingInvoice !== null && $existingInvoice->status === SubscriptionInvoice::STATUS_PAID;
                $payableAmount = $existingInvoice !== null
                    ? (float) $existingInvoice->amount
                    : (float) ($plan?->price ?? 0);

                if (! $isComplimentary && $payableAmount > 0 && ! $alreadyPaid && empty($validated['payment_reference'])) {
                    return [
                        'error' => 'Verified payment reference or a paid subscription invoice is required before activating a paid subscription.',
                        'status' => 422,
                    ];
                }

                if ($billing->hasActiveOrScheduledLifetimeSubscription($locked->restaurant_profile_id, $locked->id)) {
                    return [
                        'error' => 'This restaurant already has an active lifetime subscription.',
                        'status' => 422,
                    ];
                }

                $isNewImmediateUpgrade = $locked->upgrade_type === RestaurantSubscription::UPGRADE_TYPE_IMMEDIATE
                    && $locked->status !== 'active';

                $previousToSupersede = null;
                if ($isNewImmediateUpgrade && $locked->previous_subscription_id !== null) {
                    $previousToSupersede = RestaurantSubscription::query()
                        ->whereKey($locked->previous_subscription_id)
                        ->lockForUpdate()
                        ->first();

                    if ($previousToSupersede !== null && $previousToSupersede->superseded_at !== null) {
                        return [
                            'error' => 'The previous subscription has already been superseded and its prorated credit cannot be applied twice.',
                            'status' => 422,
                        ];
                    }
                }

                $explicitStartsAt = isset($validated['starts_at']) ? Carbon::parse($validated['starts_at']) : null;
                $explicitEndsAt = isset($validated['ends_at']) ? Carbon::parse($validated['ends_at']) : null;

                try {
                    $window = $billing->resolveActivationWindow($locked, $explicitStartsAt, $explicitEndsAt);
                } catch (\InvalidArgumentException $e) {
                    return [
                        'error' => $e->getMessage(),
                        'status' => 422,
                    ];
                }

                $updates['starts_at'] = $window['starts_at'];
                $updates['ends_at'] = $window['ends_at'];

                if ($isNewImmediateUpgrade && $previousToSupersede !== null && $previousToSupersede->status === 'active') {
                    $previousToSupersede->forceFill([
                        'status' => 'expired',
                        'ends_at' => $window['starts_at'],
                        'superseded_at' => $window['starts_at'],
                    ])->save();
                }
            }

            $old = $locked->only(['status', 'starts_at', 'ends_at', 'is_complimentary', 'upgrade_type']);

            $locked->forceFill($updates)->save();

            if ($validated['status'] === 'active' && ! ($updates['is_complimentary'] ?? $locked->is_complimentary)) {
                $invoice = $billing->createInvoiceForSubscription($locked, $validated['payment_method'] ?? null);
                $billing->markInvoicePaid(
                    $invoice,
                    $request->user()->id,
                    $validated['payment_method'] ?? null,
                    $validated['payment_reference'] ?? null
                );
            }

            $eligibility->invalidateCache($locked->restaurant_profile_id);

            if ($validated['status'] === 'active' && $locked->restaurantProfile !== null) {
                app(SubscriptionBenefitService::class)->handleSubscriptionDowngrade($locked->restaurantProfile);
            }

            $this->audit->record(
                $request,
                'subscription.status.updated',
                'subscriptions',
                $locked,
                $old,
                [
                    ...$locked->only(['status', 'starts_at', 'ends_at', 'is_complimentary', 'upgrade_type', 'proration_credit_amount', 'upgrade_reference', 'previous_subscription_id']),
                    'payment_method' => $validated['payment_method'] ?? null,
                    'payment_reference' => $validated['payment_reference'] ?? null,
                    'activation_reason' => $validated['activation_reason'] ?? null,
                ]
            );

            return ['subscription' => $locked->refresh()->load(['plan', 'previousPlan', 'invoice'])];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], $result['status']);
        }

        $eligibility->invalidateCache($subscription->restaurant_profile_id);

        return response()->json(['data' => $result['subscription']]);
    }

    public function subscriptionOverview(Request $request, RestaurantMarketplaceEligibilityService $eligibility): JsonResponse
    {
        $now = now();

        $expiringSoon = RestaurantSubscription::query()
            ->with(['restaurantProfile:id,name,slug', 'plan:id,name,slug'])
            ->where('status', 'active')
            ->whereNotNull('ends_at')
            ->whereBetween('ends_at', [$now, $now->copy()->addDays(7)])
            ->orderBy('ends_at')
            ->get();

        $expired = RestaurantSubscription::query()
            ->with(['restaurantProfile:id,name,slug', 'plan:id,name,slug'])
            ->where(function ($q) use ($now) {
                $q->where('status', 'expired')
                    ->orWhere(fn ($sub) => $sub->where('status', 'active')->whereNotNull('ends_at')->where('ends_at', '<=', $now));
            })
            ->latest('ends_at')
            ->limit(25)
            ->get();

        $restaurants = RestaurantProfile::query()
            ->with('branches:id,restaurant_profile_id,approval_status,operating_status,coverage_suspended,location_verification_status')
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(fn (RestaurantProfile $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'slug' => $r->slug,
                'marketplace_eligible' => $eligibility->canAppearInMarketplace($r),
                'failure_reason' => $eligibility->getEligibilityFailureReason($r),
            ]);

        return response()->json([
            'data' => [
                'expiring_soon' => $expiringSoon,
                'expired' => $expired,
                'restaurant_eligibility' => $restaurants,
            ],
        ]);
    }
}
