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

    /*
    |--------------------------------------------------------------------------
    | GPS Tracking Quality & Throttling Rules
    |--------------------------------------------------------------------------
    */

    'min_breadcrumb_distance_meters' => (float) env('LOCATION_MIN_BREADCRUMB_METERS', 25.0),
    'breadcrumb_retention_days' => (int) env('LOCATION_BREADCRUMB_RETENTION_DAYS', 14),
    'max_accuracy_meters' => (float) env('LOCATION_MAX_ACCURACY_METERS', 200.0),
    'max_reading_age_seconds' => (int) env('LOCATION_MAX_READING_AGE_SECONDS', 120),
    'max_future_skew_seconds' => (int) env('LOCATION_MAX_FUTURE_SKEW_SECONDS', 30),
    'tracking_poll_interval_seconds' => (int) env('LOCATION_POLL_INTERVAL_SECONDS', 5),

];
