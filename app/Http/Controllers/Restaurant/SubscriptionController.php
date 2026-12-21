<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\SubscriptionPlan;
use App\Services\MenuPublicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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

        return response()->json([
            'data' => $profile->subscriptions()->with('plan')->latest()->get(),
            'active_subscription' => $active?->loadMissing('plan'),
        ]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        $profile = $this->resolveProfile($request);
        Gate::authorize('create', RestaurantSubscription::class);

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
            'max_menu_items_snapshot' => $plan->max_menu_items,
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
