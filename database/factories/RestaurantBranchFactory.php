<?php

namespace Database\Factories;

use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<RestaurantBranch>
 */
class RestaurantBranchFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->city().' Branch';

        return [
            'restaurant_profile_id' => RestaurantProfile::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'phone' => '095'.fake()->numerify('########'),
            'address' => fake()->streetAddress().', Yangon',
            'city' => 'Yangon',
            'township' => fake()->randomElement(['Kamayut', 'Sanchaung', 'Bahan', 'Kyauktada', 'Tamwe']),
            'latitude' => fake()->randomFloat(7, 16.77, 16.86),
            'longitude' => fake()->randomFloat(7, 96.12, 96.19),
            'delivery_radius_km' => 5.00,
            'minimum_order_amount' => 3000.00,
            'average_preparation_time' => 20,
            'is_main' => false,
            'approval_status' => 'approved',
            'operating_status' => 'online',
            'approved_at' => now(),
        ];
    }
}
