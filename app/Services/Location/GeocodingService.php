<?php

namespace App\Services\Location;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class GeocodingService
{
    /**
     * Search addresses/landmarks using configured geocoding provider with caching and graceful fallback.
     *
     * @return list<array{display_name: string, latitude: float, longitude: float, city: ?string, township: ?string, state_region: ?string}>
     */
    public function search(string $query, int $limit = 5): array
    {
        $trimmed = trim($query);
        if (mb_strlen($trimmed) < 2) {
            return [];
        }

        $driver = (string) config('location.geocoding.driver', 'nominatim');
        if ($driver === 'disabled') {
            return [];
        }

        $cacheKey = 'geocode:search:'.md5(mb_strtolower($trimmed).':'.$limit);
        $ttl = (int) config('location.geocoding.cache_ttl_seconds', 86400);

        return Cache::remember($cacheKey, $ttl, function () use ($trimmed, $limit): array {
            $baseUrl = rtrim((string) config('location.geocoding.base_url', 'https://nominatim.openstreetmap.org'), '/');
            $userAgent = (string) config('location.geocoding.user_agent', 'ApexSynergyFoodDelivery/1.0');

            try {
                $response = Http::withHeaders(['User-Agent' => $userAgent])
                    ->timeout(5)
                    ->get("{$baseUrl}/search", [
                        'q' => $trimmed,
                        'format' => 'jsonv2',
                        'addressdetails' => 1,
                        'limit' => $limit,
                        'countrycodes' => config('location.geocoding.country_codes', 'mm'),
                    ]);

                if (! $response->successful()) {
                    return [];
                }

                $items = $response->json();
                if (! is_array($items)) {
                    return [];
                }

                return collect($items)
                    ->filter(fn ($row) => isset($row['lat'], $row['lon']))
                    ->map(function (array $row): array {
                        $addr = $row['address'] ?? [];

                        return [
                            'display_name' => (string) ($row['display_name'] ?? ''),
                            'latitude' => round((float) $row['lat'], 7),
                            'longitude' => round((float) $row['lon'], 7),
                            'city' => $addr['city'] ?? $addr['town'] ?? $addr['state'] ?? null,
                            'township' => $addr['suburb'] ?? $addr['city_district'] ?? $addr['township'] ?? null,
                            'state_region' => $addr['state'] ?? null,
                        ];
                    })
                    ->values()
                    ->all();
            } catch (Throwable) {
                return [];
            }
        });
    }

    /**
     * Reverse geocode coordinates with caching and graceful null fallback.
     *
     * @return array{display_name: string, address_line: string, city: ?string, township: ?string, state_region: ?string}|null
     */
    public function reverse(float $latitude, float $longitude): ?array
    {
        $driver = (string) config('location.geocoding.driver', 'nominatim');
        if ($driver === 'disabled') {
            return null;
        }

        $roundedLat = round($latitude, 5);
        $roundedLng = round($longitude, 5);
        $cacheKey = "geocode:reverse:{$roundedLat}:{$roundedLng}";
        $ttl = (int) config('location.geocoding.cache_ttl_seconds', 86400);

        return Cache::remember($cacheKey, $ttl, function () use ($roundedLat, $roundedLng): ?array {
            $baseUrl = rtrim((string) config('location.geocoding.base_url', 'https://nominatim.openstreetmap.org'), '/');
            $userAgent = (string) config('location.geocoding.user_agent', 'ApexSynergyFoodDelivery/1.0');

            try {
                $response = Http::withHeaders(['User-Agent' => $userAgent])
                    ->timeout(5)
                    ->get("{$baseUrl}/reverse", [
                        'lat' => $roundedLat,
                        'lon' => $roundedLng,
                        'format' => 'jsonv2',
                        'addressdetails' => 1,
                    ]);

                if (! $response->successful()) {
                    return null;
                }

                $data = $response->json();
                if (! is_array($data) || empty($data['display_name'])) {
                    return null;
                }

                $addr = $data['address'] ?? [];
                $road = trim(($addr['house_number'] ?? '').' '.($addr['road'] ?? $addr['neighbourhood'] ?? ''));

                return [
                    'display_name' => (string) $data['display_name'],
                    'address_line' => $road !== '' ? $road : (string) $data['display_name'],
                    'city' => $addr['city'] ?? $addr['town'] ?? $addr['state'] ?? null,
                    'township' => $addr['suburb'] ?? $addr['city_district'] ?? $addr['township'] ?? null,
                    'state_region' => $addr['state'] ?? null,
                ];
            } catch (Throwable) {
                return null;
            }
        });
    }
}
