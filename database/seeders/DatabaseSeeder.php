<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);
        $this->call(SubscriptionPlanSeeder::class);
        $this->call(SiteSettingsAndPagesSeeder::class);

        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $this->call([
            AdminSeeder::class,
            CustomerSeeder::class,
            RestaurantProfileSeeder::class,
            DeliveryPartnerSeeder::class,
            DemoDataSeeder::class,
        ]);
    }
}
