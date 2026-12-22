<?php

namespace App\Services\Location;

use App\Models\RestaurantBranch;
use App\Models\RestaurantDeliveryZone;
use App\Models\RestaurantServiceArea;
use App\Services\DeliveryPricingService;
use App\Services\LocationService;
use App\Services\Subscription\SubscriptionBenefitService;
use InvalidArgumentException;

class CoverageService
{
    public function __construct(
        private readonly LocationService $location,
        private readonly SubscriptionBenefitService $benefits
    ) {}

    public function effectiveRadiusKm(RestaurantBranch $branch, bool $enforceSubscriptionCap = true): float
    {
        $branchRadius = (float) $branch->delivery_radius_km;

        $serviceArea = RestaurantServiceArea::query()
            ->where('restaurant_branch_id', $branch->id)
            ->where('status', 'approved')
            ->latest('id')
            ->first();

        $limits = [$branchRadius];
        if ($serviceArea !== null) {
            if ($serviceArea->approved_radius_km !== null) {
                $limits[] = (float) $serviceArea->approved_radius_km;
            }
            if ($serviceArea->admin_max_radius_km !== null) {
                $limits[] = (float) $serviceArea->admin_max_radius_km;
            }
        }

        if ($enforceSubscriptionCap && $branch->restaurantProfile !== null) {
            $limits[] = $this->benefits->getMaximumDeliveryRadius($branch->restaurantProfile);
        }

        return round(max(0.5, min($limits)), 2);
    }

    /**
     * Validate whether a branch can deliver to the given coordinates.
     *
     * @return array{distance_km: float, effective_radius_km: float, estimated_minutes: int}
     */
    public function validateCoverage(
        RestaurantBranch $branch,
        float $customerLat,
        float $customerLng,
        bool $enforceSubscriptionCap = true
    ): array {
        // Listing queries often select branches beneath an already-approved restaurant and
        // omit the relation; load it here so coverage has the same result as checkout.
        $branch->loadMissing('restaurantProfile');

        if ($branch->approval_status !== 'approved' || $branch->restaurantProfile?->approval_status !== 'approved') {
            throw new InvalidArgumentException('Restaurant is not approved for delivery.');
        }

        if ($branch->operating_status !== 'online') {
            throw new InvalidArgumentException('Branch is currently offline.');
        }

        if ($branch->location_verification_status === 'rejected' || $branch->location_verification_status === 'pending') {
            throw new InvalidArgumentException('Branch location has not been verified for delivery.');
        }

        if ($branch->coverage_suspended) {
            throw new InvalidArgumentException('Delivery coverage for this branch is temporarily suspended.');
        }

        $distanceKm = round(
            $this->location->distanceKm(
                (float) $branch->latitude,
                (float) $branch->longitude,
                $customerLat,
                $customerLng
            ),
            2
        );

        $effectiveRadius = $this->effectiveRadiusKm($branch, $enforceSubscriptionCap);
        if ($distanceKm > $effectiveRadius) {
            throw new InvalidArgumentException("Customer location ({$distanceKm} km) is outside effective delivery coverage ({$effectiveRadius} km).");
        }

        $approvedZones = RestaurantDeliveryZone::query()
            ->with('serviceZone')
            ->where('restaurant_branch_id', $branch->id)
            ->where('approval_status', 'approved')
            ->where('is_active', true)
            ->get();

        if ($approvedZones->isNotEmpty()) {
            $pricing = app(DeliveryPricingService::class);
            $insideZone = $approvedZones->contains(function (RestaurantDeliveryZone $rdz) use ($pricing, $customerLat, $customerLng) {
                $zone = $rdz->serviceZone;
                if ($zone === null || ! $zone->is_active) {
                    return false;
                }

                return $pricing->zoneContainsPoint($zone->boundary ?? [], $customerLat, $customerLng);
            });

            if (! $insideZone) {
                throw new InvalidArgumentException('Customer location is outside this branch approved delivery zones.');
            }
        }

        $prepMinutes = (int) ($branch->average_preparation_time ?? 20);
        $travelMinutes = (int) ceil(($distanceKm / 20.0) * 60);

        return [
            'distance_km' => $distanceKm,
            'effective_radius_km' => $effectiveRadius,
            'estimated_minutes' => max(15, $prepMinutes + $travelMinutes),
        ];
    }

    /** Customer discovery shares the same radius/area calculation as checkout, while its
     * query already applies approval/online visibility filters. */
    public function coversCoordinates(RestaurantBranch $branch, float $customerLat, float $customerLng): bool
    {
        $distance = $this->location->distanceKm((float) $branch->latitude, (float) $branch->longitude, $customerLat, $customerLng);
        if ($distance > $this->effectiveRadiusKm($branch)) return false;
        $zones = RestaurantDeliveryZone::query()->with('serviceZone')->where('restaurant_branch_id', $branch->id)->where('approval_status', 'approved')->where('is_active', true)->get();
        if ($zones->isEmpty()) return true;
        $pricing = app(DeliveryPricingService::class);
        return $zones->contains(fn (RestaurantDeliveryZone $assignment) => $assignment->serviceZone?->is_active && $pricing->zoneContainsPoint($assignment->serviceZone->boundary ?? [], $customerLat, $customerLng));
    }
}
