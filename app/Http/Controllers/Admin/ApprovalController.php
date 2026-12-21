<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryPartnerProfile;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Services\AuditLogService;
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
            'status' => ['required', 'string', Rule::in(['active', 'cancelled', 'expired'])],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
        ]);

        $updates = ['status' => $validated['status']];

        if ($validated['status'] === 'active') {
            $plan = $subscription->plan;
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

        DB::transaction(function () use ($request, $subscription, $updates): void {
            $old = $subscription->only(['status', 'starts_at', 'ends_at']);

            $subscription->forceFill($updates)->save();

            $this->audit->record(
                $request,
                'subscription.status.updated',
                'subscriptions',
                $subscription,
                $old,
                $subscription->only(['status', 'starts_at', 'ends_at'])
            );
        });

        return response()->json(['data' => $subscription->refresh()->load('plan')]);
    }
}
