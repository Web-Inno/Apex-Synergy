<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Customer Delivery Fee Pricing
    |--------------------------------------------------------------------------
    |
    | When active ServiceZones exist in the database, checkout resolves the
    | zone containing the delivery coordinates and selects the matching active
    | DeliveryFeeRule. When no active ServiceZones are configured, the explicit
    | fallback tiers below apply.
    |
    */

    'pricing' => [
        'require_active_zone' => (bool) env('DELIVERY_REQUIRE_ACTIVE_ZONE', false),
        'reject_missing_rule' => (bool) env('DELIVERY_REJECT_MISSING_RULE', true),
        'unlocated_fallback_fee' => (float) env('DELIVERY_UNLOCATED_FALLBACK_FEE', 2000.00),
        'fallback_tiers' => [
            ['max_km' => 3.0, 'fee' => 2000.00],
            ['max_km' => 5.0, 'fee' => 3000.00],
            ['max_km' => null, 'fee' => 5000.00],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Delivery-Partner Compensation Rules
    |--------------------------------------------------------------------------
    |
    | Partner earnings are calculated independently of customer delivery fees:
    |   payout = max(minimum_payout, base_earning + (distance_km * per_km_rate))
    |
    */

    'partner_compensation' => [
        'base_earning' => (float) env('PARTNER_BASE_EARNING', 1200.00),
        'per_km_rate' => (float) env('PARTNER_PER_KM_RATE', 350.00),
        'minimum_payout' => (float) env('PARTNER_MINIMUM_PAYOUT', 1500.00),
        'max_plausible_speed_kmh' => (float) env('PARTNER_MAX_PLAUSIBLE_SPEED_KMH', 150.0),
        'max_segment_jump_km' => (float) env('PARTNER_MAX_SEGMENT_JUMP_KM', 50.0),
    ],

];
