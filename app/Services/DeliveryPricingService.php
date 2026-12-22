<?php

namespace App\Services;

use App\Models\DeliveryFeeRule;
use App\Models\RestaurantBranch;
use App\Models\ServiceZone;
use App\Services\Location\CoverageService;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class DeliveryPricingService
{
    public function __construct(private readonly LocationService $locationService) {}

    /**
     * Calculate customer delivery fee from branch coverage, active service zones, and fee rules.
     *
     * @return array{fee: float, distance_km: ?float, service_zone_id: ?int, service_zone_name: ?string, delivery_fee_rule_id: ?int, rule_snapshot: ?array}
     *
     * @throws InvalidArgumentException
     */
    public function calculateCustomerDeliveryFee(
        RestaurantBranch $branch,
        ?float $deliveryLat,
        ?float $deliveryLng
    ): array {
        if ($deliveryLat === null || $deliveryLng === null) {
            if (config('delivery.pricing.require_active_zone', false)) {
                throw new InvalidArgumentException('Delivery coordinates are required to determine service zone pricing.');
            }

            return [
                'fee' => round((float) config('delivery.pricing.unlocated_fallback_fee', 2000.00), 2),
                'distance_km' => null,
                'service_zone_id' => null,
                'service_zone_name' => null,
                'delivery_fee_rule_id' => null,
                'rule_snapshot' => null,
            ];
        }

        $distanceKm = round(
            $this->locationService->distanceKm(
                (float) $branch->latitude,
                (float) $branch->longitude,
                $deliveryLat,
                $deliveryLng
            ),
            2
        );

        // Coverage (branch area/radius plus subscription cap) and pricing are intentionally
        // separate. A zone only prices a delivery that coverage has already allowed.
        app(CoverageService::class)->validateCoverage($branch, $deliveryLat, $deliveryLng);

        $activeZones = ServiceZone::query()
            ->where('is_active', true)
            ->with([
                'feeRules' => fn ($query) => $query->where('is_active', true),
            ])
            ->orderBy('id')
            ->get();

        if ($activeZones->isEmpty()) {
            if (config('delivery.pricing.require_active_zone', false)) {
                throw new InvalidArgumentException('No active service zones are currently configured for delivery.');
            }

            return [
                'fee' => $this->resolveFallbackTierFee($distanceKm),
                'distance_km' => $distanceKm,
                'service_zone_id' => null,
                'service_zone_name' => null,
                'delivery_fee_rule_id' => null,
                'rule_snapshot' => null,
            ];
        }

        $matchedZone = $activeZones->first(
            fn (ServiceZone $zone) => $this->zoneContainsPoint($zone->boundary ?? [], $deliveryLat, $deliveryLng)
        );

        if (! $matchedZone) {
            throw new InvalidArgumentException('Delivery address is outside all active service zones.');
        }

        $matchedRule = $this->selectRuleForDistance($matchedZone->feeRules, $distanceKm);

        if (! $matchedRule) {
            if (config('delivery.pricing.reject_missing_rule', true)) {
                throw new InvalidArgumentException(
                    "No active delivery fee rule covers {$distanceKm} km in service zone [{$matchedZone->name}]."
                );
            }

            return [
                'fee' => round((float) $matchedZone->base_delivery_fee, 2),
                'distance_km' => $distanceKm,
                'service_zone_id' => $matchedZone->id,
                'service_zone_name' => $matchedZone->name,
                'delivery_fee_rule_id' => null,
                'rule_snapshot' => null,
            ];
        }

        return [
            'fee' => round((float) $matchedRule->fee, 2),
            'distance_km' => $distanceKm,
            'service_zone_id' => $matchedZone->id,
            'service_zone_name' => $matchedZone->name,
            'delivery_fee_rule_id' => $matchedRule->id,
            'rule_snapshot' => [
                'minimum_distance_km' => (float) $matchedRule->minimum_distance_km,
                'maximum_distance_km' => $matchedRule->maximum_distance_km !== null ? (float) $matchedRule->maximum_distance_km : null,
                'fee' => (float) $matchedRule->fee,
                'base_delivery_fee' => (float) $matchedZone->base_delivery_fee,
            ],
        ];
    }

    /**
     * Deterministically pick the most specific active rule when ranges overlap.
     *
     * @param  Collection<int, DeliveryFeeRule>  $rules
     */
    private function selectRuleForDistance($rules, float $distanceKm): ?DeliveryFeeRule
    {
        return $rules
            ->filter(function (DeliveryFeeRule $rule) use ($distanceKm) {
                if (! $rule->is_active) {
                    return false;
                }

                $min = (float) $rule->minimum_distance_km;
                $max = $rule->maximum_distance_km !== null ? (float) $rule->maximum_distance_km : null;

                return $distanceKm >= $min && ($max === null || $distanceKm <= $max);
            })
            ->sort(function (DeliveryFeeRule $a, DeliveryFeeRule $b) {
                // Highest minimum_distance_km first (more specific lower bound)
                $minCmp = (float) $b->minimum_distance_km <=> (float) $a->minimum_distance_km;
                if ($minCmp !== 0) {
                    return $minCmp;
                }

                // Bounded rule before open-ended (null maximum)
                $aHasMax = $a->maximum_distance_km !== null;
                $bHasMax = $b->maximum_distance_km !== null;
                if ($aHasMax !== $bHasMax) {
                    return $aHasMax ? -1 : 1;
                }

                // Narrowest upper bound next, then lowest ID
                if ($aHasMax && $bHasMax) {
                    $maxCmp = (float) $a->maximum_distance_km <=> (float) $b->maximum_distance_km;
                    if ($maxCmp !== 0) {
                        return $maxCmp;
                    }
                }

                return $a->id <=> $b->id;
            })
            ->first();
    }

    /**
     * @param  array<mixed>  $boundary
     */
    public function zoneContainsPoint(array $boundary, float $lat, float $lng): bool
    {
        // Bounding box format: ['min_lat' => ..., 'max_lat' => ..., 'min_lng' => ..., 'max_lng' => ...]
        if (isset($boundary['min_lat'], $boundary['max_lat'], $boundary['min_lng'], $boundary['max_lng'])) {
            return $lat >= (float) $boundary['min_lat']
                && $lat <= (float) $boundary['max_lat']
                && $lng >= (float) $boundary['min_lng']
                && $lng <= (float) $boundary['max_lng'];
        }

        // Circle format: ['center_lat' => ..., 'center_lng' => ..., 'radius_km' => ...]
        if (isset($boundary['center_lat'], $boundary['center_lng'], $boundary['radius_km'])) {
            $dist = $this->locationService->distanceKm(
                (float) $boundary['center_lat'],
                (float) $boundary['center_lng'],
                $lat,
                $lng
            );

            return $dist <= (float) $boundary['radius_km'];
        }

        // GeoJSON Polygon: ['type' => 'Polygon', 'coordinates' => [[[lng, lat], ...]]]
        if (($boundary['type'] ?? null) === 'Polygon' && ! empty($boundary['coordinates'][0]) && is_array($boundary['coordinates'][0])) {
            $ring = array_map(
                fn (array $pair) => [(float) $pair[1], (float) $pair[0]],
                array_filter($boundary['coordinates'][0], fn ($p) => is_array($p) && count($p) >= 2)
            );

            return $this->pointInPolygon($ring, $lat, $lng);
        }

        // Simple polygon array: [[lat, lng], ...] or [['lat' => ..., 'lng' => ...], ...]
        $points = [];
        foreach ($boundary as $vertex) {
            if (! is_array($vertex)) {
                continue;
            }

            if (isset($vertex['lat'], $vertex['lng'])) {
                $points[] = [(float) $vertex['lat'], (float) $vertex['lng']];
            } elseif (isset($vertex[0], $vertex[1])) {
                $points[] = [(float) $vertex[0], (float) $vertex[1]];
            }
        }

        if (count($points) >= 3) {
            return $this->pointInPolygon($points, $lat, $lng);
        }

        return false;
    }

    /**
     * Ray-casting algorithm for point-in-polygon checks.
     *
     * @param  list<array{0: float, 1: float}>  $polygon
     */
    private function pointInPolygon(array $polygon, float $lat, float $lng): bool
    {
        $count = count($polygon);
        if ($count < 3) {
            return false;
        }

        $inside = false;
        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            [$yi, $xi] = $polygon[$i];
            [$yj, $xj] = $polygon[$j];

            $intersects = (($yi > $lat) !== ($yj > $lat))
                && ($lng < ($xj - $xi) * ($lat - $yi) / (($yj - $yi) ?: 1e-12) + $xi);

            if ($intersects) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }

    private function resolveFallbackTierFee(float $distanceKm): float
    {
        $tiers = config('delivery.pricing.fallback_tiers', []);

        foreach ($tiers as $tier) {
            $maxKm = $tier['max_km'] ?? null;
            if ($maxKm === null || $distanceKm <= (float) $maxKm) {
                return round((float) $tier['fee'], 2);
            }
        }

        return round((float) config('delivery.pricing.unlocated_fallback_fee', 2000.00), 2);
    }
}
