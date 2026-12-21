<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryPartnerProfile;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ApprovalController extends Controller
{
    public function updateRestaurant(Request $request, RestaurantProfile $restaurant): JsonResponse
    {
        $validated = $request->validate([
            'approval_status' => ['required', 'string', Rule::in(['approved', 'rejected', 'suspended'])],
        ]);

        $restaurant->forceFill([
            'approval_status' => $validated['approval_status'],
            'approved_by' => $request->user()->id,
            'approved_at' => $validated['approval_status'] === 'approved' ? now() : null,
        ])->save();

        return response()->json(['data' => $restaurant->refresh()]);
    }

    public function updateBranch(Request $request, RestaurantBranch $branch): JsonResponse
    {
        $validated = $request->validate([
            'approval_status' => ['required', 'string', Rule::in(['approved', 'rejected', 'suspended'])],
        ]);

        $branch->forceFill([
            'approval_status' => $validated['approval_status'],
            'approved_by' => $request->user()->id,
            'approved_at' => $validated['approval_status'] === 'approved' ? now() : null,
        ])->save();

        return response()->json(['data' => $branch->refresh()]);
    }

    public function updateDeliveryPartner(Request $request, DeliveryPartnerProfile $deliveryPartner): JsonResponse
    {
        $validated = $request->validate([
            'verification_status' => ['required', 'string', Rule::in(['approved', 'rejected', 'suspended'])],
        ]);

        $deliveryPartner->forceFill([
            'verification_status' => $validated['verification_status'],
            'verified_by' => $request->user()->id,
            'verified_at' => $validated['verification_status'] === 'approved' ? now() : null,
        ])->save();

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

        $subscription->forceFill($updates)->save();

        return response()->json(['data' => $subscription->refresh()->load('plan')]);
    }
}
