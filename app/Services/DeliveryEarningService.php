<?php

namespace App\Services;

use App\Models\Delivery;
use App\Models\DeliveryLocation;

class DeliveryEarningService
{
    public const SOURCE_GPS_BREADCRUMBS = 'gps_breadcrumbs';

    public const SOURCE_STRAIGHT_LINE_ESTIMATE = 'branch_to_customer_estimate';

    public const SOURCE_MINIMUM_FALLBACK = 'minimum_payout_fallback';

    public function __construct(private readonly LocationService $locationService) {}

    /**
     * Calculate partner payout for a completed delivery from its pickup-to-dropoff GPS trail,
     * falling back to branch-to-customer straight-line distance when breadcrumbs are insufficient.
     *
     * @return array{delivery_earning: float, distance_km: float, distance_source: string}
     */
    public function calculateForCompletedDelivery(Delivery $delivery): array
    {
        $delivery->loadMissing(['order.branch']);

        $segmentStart = $delivery->picked_up_at ?? $delivery->accepted_at ?? $delivery->assigned_at;
        $segmentEnd = $delivery->delivered_at ?? now();

        $trackedDistanceKm = $this->calculateTrackedSegmentDistanceKm($delivery, $segmentStart, $segmentEnd);

        if ($trackedDistanceKm !== null && $trackedDistanceKm > 0.0) {
            $distanceKm = round($trackedDistanceKm, 2);
            $source = self::SOURCE_GPS_BREADCRUMBS;
        } else {
            $order = $delivery->order;
            $branch = $order?->branch;

            if (
                $branch !== null
                && $branch->latitude !== null
                && $branch->longitude !== null
                && $order->delivery_latitude !== null
                && $order->delivery_longitude !== null
            ) {
                $distanceKm = round(
                    $this->locationService->distanceKm(
                        (float) $branch->latitude,
                        (float) $branch->longitude,
                        (float) $order->delivery_latitude,
                        (float) $order->delivery_longitude
                    ),
                    2
                );
                $source = self::SOURCE_STRAIGHT_LINE_ESTIMATE;
            } else {
                $distanceKm = 0.0;
                $source = self::SOURCE_MINIMUM_FALLBACK;
            }
        }

        $base = (float) config('delivery.partner_compensation.base_earning', 1200.00);
        $perKm = (float) config('delivery.partner_compensation.per_km_rate', 350.00);
        $minPayout = (float) config('delivery.partner_compensation.minimum_payout', 1500.00);

        $earning = max($minPayout, round($base + ($distanceKm * $perKm), 2));

        return [
            'delivery_earning' => round($earning, 2),
            'distance_km' => $distanceKm,
            'distance_source' => $source,
        ];
    }

    private function calculateTrackedSegmentDistanceKm(Delivery $delivery, $segmentStart, $segmentEnd): ?float
    {
        $query = DeliveryLocation::query()
            ->where('delivery_partner_profile_id', $delivery->delivery_partner_id)
            ->where('tracking_code', $delivery->tracking_token)
            ->orderBy('recorded_at')
            ->orderBy('id');

        if ($segmentStart !== null) {
            $query->where('recorded_at', '>=', $segmentStart);
        }

        if ($segmentEnd !== null) {
            $query->where('recorded_at', '<=', $segmentEnd);
        }

        $points = $query->get();

        if ($points->count() < 2) {
            return null;
        }

        $maxSpeedKmh = (float) config('delivery.partner_compensation.max_plausible_speed_kmh', 150.0);
        $maxJumpKm = (float) config('delivery.partner_compensation.max_segment_jump_km', 50.0);

        $totalKm = 0.0;
        $validPointsUsed = 0;
        $prevLat = null;
        $prevLng = null;
        $prevTime = null;

        foreach ($points as $point) {
            $lat = (float) $point->latitude;
            $lng = (float) $point->longitude;

            if ($lat < -90.0 || $lat > 90.0 || $lng < -180.0 || $lng > 180.0) {
                continue;
            }

            if ($prevLat === null || $prevLng === null) {
                $prevLat = $lat;
                $prevLng = $lng;
                $prevTime = $point->recorded_at;
                $validPointsUsed = 1;

                continue;
            }

            // Skip exact duplicate coordinates
            if ($lat === $prevLat && $lng === $prevLng) {
                continue;
            }

            $segmentKm = $this->locationService->distanceKm($prevLat, $prevLng, $lat, $lng);

            if ($segmentKm > $maxJumpKm) {
                continue;
            }

            if ($prevTime !== null && $point->recorded_at !== null) {
                $seconds = max(0, $prevTime->diffInSeconds($point->recorded_at, false));
                if ($seconds > 0) {
                    $speedKmh = $segmentKm / ($seconds / 3600);
                    if ($speedKmh > $maxSpeedKmh) {
                        continue;
                    }
                }
            }

            $totalKm += $segmentKm;
            $prevLat = $lat;
            $prevLng = $lng;
            $prevTime = $point->recorded_at;
            $validPointsUsed++;
        }

        return $validPointsUsed >= 2 ? $totalKm : null;
    }
}
