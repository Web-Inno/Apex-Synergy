<?php

namespace App\Services;

class LocationService
{
    private const EARTH_RADIUS_KM = 6371.0;

    /**
     * Compute a lat/lng bounding box for fast indexed SQL pre-filtering.
     *
     * @return array{min_lat: float, max_lat: float, min_lng: float, max_lng: float}
     */
    public function boundingBox(float $latitude, float $longitude, float $radiusKm): array
    {
        $latDelta = $radiusKm / 111.045;
        $cosLat = max(0.01, abs(cos(deg2rad($latitude))));
        $lngDelta = $radiusKm / (111.045 * $cosLat);

        return [
            'min_lat' => max(-90.0, $latitude - $latDelta),
            'max_lat' => min(90.0, $latitude + $latDelta),
            'min_lng' => max(-180.0, $longitude - $lngDelta),
            'max_lng' => min(180.0, $longitude + $lngDelta),
        ];
    }

    /**
     * Calculate great-circle distance in kilometers using the Haversine formula.
     */
    public function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1 - $a)));

        return self::EARTH_RADIUS_KM * $c;
    }

    /**
     * Decide whether a GPS breadcrumb moved far enough to be stored in history.
     */
    public function shouldRecordBreadcrumb(
        ?float $lastLat,
        ?float $lastLng,
        float $newLat,
        float $newLng,
        float $minDistanceMeters = 25.0
    ): bool {
        if ($lastLat === null || $lastLng === null) {
            return true;
        }

        $distanceMeters = $this->distanceKm($lastLat, $lastLng, $newLat, $newLng) * 1000;

        return $distanceMeters >= $minDistanceMeters;
    }
}
