<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\SubscriptionPlan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

    public function index(Request $request): JsonResponse
    {
        $profile = $this->resolveProfile($request);

        return response()->json([
            'data' => $profile->subscriptions()->with('plan')->latest()->get(),
            'active_subscription' => $profile->activeSubscription()->with('plan')->first(),
        ]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        $profile = $this->resolveProfile($request);

        $validated = $request->validate([
            'subscription_plan_id' => ['required', 'integer', 'exists:subscription_plans,id'],
        ]);

        $plan = SubscriptionPlan::query()
            ->where('is_active', true)
            ->findOrFail($validated['subscription_plan_id']);

        $subscription = RestaurantSubscription::create([
            'restaurant_profile_id' => $profile->id,
            'subscription_plan_id' => $plan->id,
            'max_branches_snapshot' => $plan->max_branches,
            'status' => 'pending',
        ]);

        return response()->json(['data' => $subscription->load('plan')], 201);
    }

    private function resolveProfile(Request $request): RestaurantProfile
    {
        $profile = $request->user()?->restaurantProfile;
        abort_if(! $profile, 404, 'Restaurant profile not found.');

        return $profile;
    }
}
