<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Customer Search & Branch Coverage Settings
    |--------------------------------------------------------------------------
    */

    'default_search_radius_km' => (float) env('LOCATION_DEFAULT_SEARCH_RADIUS_KM', 5.0),
    'max_search_radius_km' => (float) env('LOCATION_MAX_SEARCH_RADIUS_KM', 50.0),

    /*
    |--------------------------------------------------------------------------
    | Delivery Partner Dispatch Settings
    |--------------------------------------------------------------------------
    */

    'dispatch_radius_km' => (float) env('LOCATION_DISPATCH_RADIUS_KM', 5.0),
    'partner_location_max_age_seconds' => (int) env('LOCATION_PARTNER_MAX_AGE_SECONDS', 300),
    'offer_ttl_seconds' => (int) env('LOCATION_OFFER_TTL_SECONDS', 60),
    'estimated_rider_speed_kmh' => (float) env('LOCATION_ESTIMATED_RIDER_SPEED_KMH', 20.0),

    /*
    |--------------------------------------------------------------------------
    | GPS Tracking Quality & Throttling Rules
    |--------------------------------------------------------------------------
    */

    'min_breadcrumb_distance_meters' => (float) env('LOCATION_MIN_BREADCRUMB_METERS', 25.0),
    'breadcrumb_retention_days' => (int) env('LOCATION_BREADCRUMB_RETENTION_DAYS', 14),
    'max_accuracy_meters' => (float) env('LOCATION_MAX_ACCURACY_METERS', 350.0),
    'max_reading_age_seconds' => (int) env('LOCATION_MAX_READING_AGE_SECONDS', 120),
    'max_future_skew_seconds' => (int) env('LOCATION_MAX_FUTURE_SKEW_SECONDS', 30),
    'tracking_poll_interval_seconds' => (int) env('LOCATION_POLL_INTERVAL_SECONDS', 5),

    /*
    |--------------------------------------------------------------------------
    | Customer Location Accuracy, Map Tiles & Geocoding
    |--------------------------------------------------------------------------
    */

    'accuracy_thresholds' => [
        'good_max_meters' => (float) env('LOCATION_GOOD_ACCURACY_METERS', 30.0),
        'moderate_max_meters' => (float) env('LOCATION_MODERATE_ACCURACY_METERS', 100.0),
    ],
    'default_viewport' => [
        'lat' => (float) env('LOCATION_DEFAULT_VIEWPORT_LAT', 16.805),
        'lng' => (float) env('LOCATION_DEFAULT_VIEWPORT_LNG', 96.15),
        'zoom' => (int) env('LOCATION_DEFAULT_VIEWPORT_ZOOM', 13),
    ],
    'tile_provider' => [
        'url' => env('MAP_TILE_URL', 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'attribution' => env('MAP_TILE_ATTRIBUTION', '&copy; OpenStreetMap contributors'),
    ],
    'geocoding' => [
        'driver' => env('GEOCODING_DRIVER', 'nominatim'),
        'base_url' => env('GEOCODING_BASE_URL', 'https://nominatim.openstreetmap.org'),
        'user_agent' => env('GEOCODING_USER_AGENT', 'ApexSynergyFoodDelivery/1.0'),
        'country_codes' => env('GEOCODING_COUNTRY_CODES', 'mm'),
        'cache_ttl_seconds' => (int) env('GEOCODING_CACHE_TTL_SECONDS', 86400),
    ],

];
