<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Services\Location\CoverageService;
use App\Services\Subscription\SubscriptionBenefitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CoverageController extends Controller
{
    public function show(
        Request $request,
        CoverageService $coverage,
        SubscriptionBenefitService $benefits
    ): JsonResponse|View {
        if (! $request->expectsJson()) {
            return view('pages.restaurants.coverage.index');
        }

        $restaurant = $request->user()?->restaurantProfile;
        abort_if(! $restaurant, 404, 'Restaurant profile not found.');

        $maxSubscriptionRadius = $benefits->getMaximumDeliveryRadius($restaurant);
        $rankingBoost = $benefits->getRankingBoost($restaurant);
        $activeSub = $benefits->activeSubscription($restaurant);

        $branches = $restaurant->branches()
            ->get()
            ->map(fn ($branch) => [
                'id' => $branch->id,
                'name' => $branch->name,
                'address' => $branch->address,
                'latitude' => (float) $branch->latitude,
                'longitude' => (float) $branch->longitude,
                'requested_radius_km' => (float) $branch->delivery_radius_km,
                'effective_radius_km' => $coverage->effectiveRadiusKm($branch, true),
                'location_verification_status' => $branch->location_verification_status,
                'coverage_suspended' => (bool) $branch->coverage_suspended,
            ]);

        return response()->json([
            'data' => [
                'subscription_plan' => $activeSub?->plan?->only(['id', 'name', 'slug']),
                'subscription_max_radius_km' => $maxSubscriptionRadius,
                'ranking_boost' => $rankingBoost,
                'can_view_advanced_reports' => $benefits->canViewAdvancedReports($restaurant),
                'branches' => $branches,
            ],
        ]);
    }
}
