<?php

namespace Database\Seeders;

use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class SubscriptionPlanSeeder extends Seeder
{
    /**
     * Seed default subscription plans for restaurant branch limits.
     */
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Starter',
                'slug' => 'starter',
                'description' => 'Ideal for single-location restaurants getting started.',
                'price' => 30000.00,
                'billing_cycle' => 'monthly',
                'is_lifetime' => false,
                'max_branches' => 1,
                'max_menu_items' => 20,
                'is_active' => true,
            ],
            [
                'name' => 'Growth',
                'slug' => 'growth',
                'description' => 'For expanding brands operating up to 3 branches.',
                'price' => 75000.00,
                'billing_cycle' => 'monthly',
                'is_lifetime' => false,
                'max_branches' => 3,
                'max_menu_items' => 60,
                'is_active' => true,
            ],
            [
                'name' => 'Pro',
                'slug' => 'pro',
                'description' => 'For established chains managing up to 10 branches.',
                'price' => 180000.00,
                'billing_cycle' => 'monthly',
                'is_lifetime' => false,
                'max_branches' => 10,
                'max_menu_items' => 200,
                'is_active' => true,
            ],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::updateOrCreate(
                ['slug' => $plan['slug']],
                $plan
            );
        }
    }
}
