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

    public function updateSubscription(Request $request, RestaurantSubscription $subscription): JsonResponse
    {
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

        $updates = ['status' => $validated['status']];
        if (array_key_exists('is_complimentary', $validated)) {
            $updates['is_complimentary'] = (bool) $validated['is_complimentary'];
        }
        if ($validated['status'] === 'suspended') {
            $updates['suspension_reason'] = $validated['suspension_reason'] ?? 'Suspended by administrator.';
        }

        if ($validated['status'] === 'active') {
            $plan = $subscription->plan;
            $isComplimentary = (bool) ($updates['is_complimentary'] ?? $subscription->is_complimentary);
            $existingInvoice = $subscription->invoice;
            $alreadyPaid = $existingInvoice !== null && $existingInvoice->status === SubscriptionInvoice::STATUS_PAID;

            if (! $isComplimentary && (float) ($plan?->price ?? 0) > 0 && ! $alreadyPaid && empty($validated['payment_reference'])) {
                return response()->json([
                    'message' => 'Verified payment reference or a paid subscription invoice is required before activating a paid subscription.',
                ], 422);
            }

            $startsAt = isset($validated['starts_at'])
                ? Carbon::parse($validated['starts_at'])
                : ($subscription->starts_at ?? now());

            $updates['starts_at'] = $startsAt;

            if ($plan->is_lifetime) {
                $updates['ends_at'] = isset($validated['ends_at']) ? Carbon::parse($validated['ends_at']) : null;
            } else {
                $endsAt = isset($validated['ends_at'])
                    ? Carbon::parse($validated['ends_at'])
                    : ($plan->billing_cycle === 'yearly' ? $startsAt->copy()->addYear() : $startsAt->copy()->addMonth());

                if ($endsAt->lte($startsAt)) {
                    return response()->json([
                        'message' => 'Time-based subscriptions must have an end date after starts_at.',
                    ], 422);
                }

                $updates['ends_at'] = $endsAt;
            }
        }

        DB::transaction(function () use ($request, $subscription, $updates, $validated): void {
            $old = $subscription->only(['status', 'starts_at', 'ends_at', 'is_complimentary']);

            $subscription->forceFill($updates)->save();

            if ($validated['status'] === 'active' && ! ($updates['is_complimentary'] ?? $subscription->is_complimentary)) {
                $billing = app(SubscriptionBillingService::class);
                $invoice = $billing->createInvoiceForSubscription($subscription, $validated['payment_method'] ?? null);
                $billing->markInvoicePaid(
                    $invoice,
                    $request->user()->id,
                    $validated['payment_method'] ?? null,
                    $validated['payment_reference'] ?? null
                );
            }

            app(RestaurantMarketplaceEligibilityService::class)->invalidateCache($subscription->restaurant_profile_id);

            $this->audit->record(
                $request,
                'subscription.status.updated',
                'subscriptions',
                $subscription,
                $old,
                [
                    ...$subscription->only(['status', 'starts_at', 'ends_at', 'is_complimentary']),
                    'payment_method' => $validated['payment_method'] ?? null,
                    'payment_reference' => $validated['payment_reference'] ?? null,
                    'activation_reason' => $validated['activation_reason'] ?? null,
                ]
            );
        });

        return response()->json(['data' => $subscription->refresh()->load('plan')]);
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
