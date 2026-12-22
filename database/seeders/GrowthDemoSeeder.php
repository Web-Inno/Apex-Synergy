<?php

namespace Database\Seeders;

use App\Models\AdvertisingPackage;
use App\Models\AdvertisingPlacement;
use App\Models\BusinessPartner;
use App\Models\PromotionalCampaign;
use App\Models\SponsorshipPackage;
use Illuminate\Database\Seeder;

class GrowthDemoSeeder extends Seeder
{
    /**
     * Seed realistic Business Growth demo data in local/testing environments only.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $placements = [
            ['code' => 'homepage_hero', 'name' => 'Homepage Hero', 'max_concurrent_ads' => 3, 'display_order' => 1],
            ['code' => 'homepage_featured', 'name' => 'Homepage Featured Section', 'max_concurrent_ads' => 6, 'display_order' => 2],
            ['code' => 'restaurant_listing', 'name' => 'Restaurant Listing', 'max_concurrent_ads' => 5, 'display_order' => 3],
            ['code' => 'offers_page', 'name' => 'Offers Page', 'max_concurrent_ads' => 6, 'display_order' => 4],
            ['code' => 'campaign_landing', 'name' => 'Campaign Landing Page', 'max_concurrent_ads' => 4, 'display_order' => 5],
        ];

        foreach ($placements as $placement) {
            AdvertisingPlacement::updateOrCreate(['code' => $placement['code']], [...$placement, 'is_active' => true]);
        }

        $adPackages = [
            ['slug' => 'sponsored-restaurant-7d', 'name' => 'Sponsored Restaurant (7 Days)', 'price' => 15000, 'duration_days' => 7, 'placement_eligibility' => ['restaurant_listing']],
            ['slug' => 'homepage-banner-7d', 'name' => 'Homepage Banner (7 Days)', 'price' => 30000, 'duration_days' => 7, 'placement_eligibility' => ['homepage_hero']],
            ['slug' => 'featured-restaurant-14d', 'name' => 'Featured Restaurant (14 Days)', 'price' => 45000, 'duration_days' => 14, 'placement_eligibility' => ['homepage_featured']],
            ['slug' => 'premium-campaign-30d', 'name' => 'Premium Campaign (30 Days)', 'price' => 100000, 'duration_days' => 30, 'placement_eligibility' => ['homepage_hero', 'offers_page', 'campaign_landing']],
        ];

        foreach ($adPackages as $pkg) {
            AdvertisingPackage::updateOrCreate(['slug' => $pkg['slug']], [...$pkg, 'currency' => 'MMK', 'is_active' => true]);
        }

        $spnPackages = [
            ['slug' => 'bronze-sponsor', 'name' => 'Bronze', 'default_contribution' => 50000, 'benefits' => ['Sponsor logo placement']],
            ['slug' => 'silver-sponsor', 'name' => 'Silver', 'default_contribution' => 150000, 'benefits' => ['Sponsor logo placement', 'Homepage visibility']],
            ['slug' => 'gold-sponsor', 'name' => 'Gold', 'default_contribution' => 300000, 'benefits' => ['Homepage visibility', 'Campaign banner', 'Exclusive offers']],
            ['slug' => 'platinum-sponsor', 'name' => 'Platinum', 'default_contribution' => 500000, 'benefits' => ['Sponsored campaign naming', 'Homepage visibility', 'Campaign performance reports']],
        ];

        foreach ($spnPackages as $pkg) {
            SponsorshipPackage::updateOrCreate(['slug' => $pkg['slug']], [...$pkg, 'currency' => 'MMK', 'is_active' => true]);
        }

        BusinessPartner::updateOrCreate(
            ['slug' => 'example-digital-wallet'],
            [
                'name' => 'Example Digital Wallet',
                'partner_type' => 'digital_wallet',
                'verification_status' => 'verified',
                'is_active' => true,
            ]
        );

        PromotionalCampaign::updateOrCreate(
            ['code' => 'THINGYAN-FEST-DEMO'],
            [
                'name' => 'Apex Synergy Thingyan Food Festival',
                'description' => 'Seasonal Thingyan festival featuring restaurant discounts, sponsored free delivery, and featured partners.',
                'campaign_type' => 'thingyan_promotion',
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addDays(14),
                'budget' => 500000,
                'currency' => 'MMK',
                'funding_source' => 'shared',
                'status' => PromotionalCampaign::STATUS_ACTIVE,
            ]
        );
    }
}
