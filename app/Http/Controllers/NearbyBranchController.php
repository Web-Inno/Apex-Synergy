<?php

namespace App\Http\Controllers;

use App\Models\RestaurantBranch;
use App\Services\Location\CoverageService;
use App\Services\LocationService;
use App\Services\Restaurant\RestaurantRankingService;
use App\Services\RestaurantMarketplaceEligibilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NearbyBranchController extends Controller
{
    public function __invoke(
        Request $request,
        LocationService $locationService,
        CoverageService $coverageService,
        RestaurantRankingService $rankingService
    ): JsonResponse {
        $maxSearchRadius = (float) config('location.max_search_radius_km', 50.0);
        $defaultSearchRadius = (float) config('location.default_search_radius_km', 5.0);

        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'radius_km' => ['nullable', 'numeric', 'min:0.5', 'max:'.$maxSearchRadius],
            'sort' => ['nullable', 'string', 'in:recommended,distance,fastest,rating,lowest_fee'],
        ]);

        $lat = (float) $validated['lat'];
        $lng = (float) $validated['lng'];
        $searchRadiusKm = (float) ($validated['radius_km'] ?? $defaultSearchRadius);
        $sortBy = (string) ($validated['sort'] ?? 'distance');

        $box = $locationService->boundingBox($lat, $lng, $searchRadiusKm);

        $branches = RestaurantBranch::query()
            ->with('restaurantProfile:id,name,slug,logo')
            ->where('approval_status', 'approved')
            ->where('operating_status', 'online')
            ->where('coverage_suspended', false)
            ->whereNotIn('location_verification_status', ['pending', 'rejected'])
            ->whereHas('restaurantProfile', function ($query) {
                app(RestaurantMarketplaceEligibilityService::class)->scopeMarketplaceEligible($query);
            })
            ->whereBetween('latitude', [$box['min_lat'], $box['max_lat']])
            ->whereBetween('longitude', [$box['min_lng'], $box['max_lng']])
            ->select([
                'id',
                'restaurant_profile_id',
                'name',
                'slug',
                'phone',
                'address',
                'city',
                'township',
                'latitude',
                'longitude',
                'delivery_radius_km',
                'minimum_order_amount',
                'average_preparation_time',
                'operating_status',
            ])
            ->get()
            ->map(function (RestaurantBranch $branch) use ($locationService, $coverageService, $lat, $lng) {
                $distanceKm = $locationService->distanceKm(
                    $lat,
                    $lng,
                    (float) $branch->latitude,
                    (float) $branch->longitude
                );
                $effectiveRadiusKm = $coverageService->effectiveRadiusKm($branch, true);
                $prepMinutes = (int) ($branch->average_preparation_time ?? 20);
                $etaMinutes = max(15, $prepMinutes + (int) ceil(($distanceKm / 20.0) * 60));

                return [
                    'id' => $branch->id,
                    'name' => $branch->name,
                    'slug' => $branch->slug,
                    'phone' => $branch->phone,
                    'address' => $branch->address,
                    'city' => $branch->city,
                    'township' => $branch->township,
                    'latitude' => (float) $branch->latitude,
                    'longitude' => (float) $branch->longitude,
                    'delivery_radius_km' => $effectiveRadiusKm,
                    'distance_km' => round($distanceKm, 2),
                    'estimated_minutes' => $etaMinutes,
                    'minimum_order_amount' => (float) $branch->minimum_order_amount,
                    'average_preparation_time' => $branch->average_preparation_time,
                    'operating_status' => $branch->operating_status,
                    '_restaurant_model' => $branch->restaurantProfile,
                    'restaurant' => [
                        'id' => $branch->restaurantProfile->id,
                        'name' => $branch->restaurantProfile->name,
                        'slug' => $branch->restaurantProfile->slug,
                        'logo' => $branch->restaurantProfile->logo,
                    ],
                ];
            })
            ->filter(function (array $branch) use ($searchRadiusKm) {
                $maxAllowed = min($searchRadiusKm, $branch['delivery_radius_km']);

                return $branch['distance_km'] <= $maxAllowed;
            })
            ->values();

        $ranked = $rankingService->rank($branches, $sortBy);

        return response()->json([
            'data' => $ranked,
            'meta' => [
                'center' => ['lat' => $lat, 'lng' => $lng],
                'lat' => $lat,
                'lng' => $lng,
                'search_radius_km' => $searchRadiusKm,
                'radius_km' => $searchRadiusKm,
                'sort' => $sortBy,
                'count' => $ranked->count(),
            ],
        ]);
    }
}
