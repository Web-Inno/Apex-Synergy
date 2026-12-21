<?php

namespace Database\Factories;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\RestaurantProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuItem>
 */
class MenuItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'restaurant_profile_id' => RestaurantProfile::factory(),
            'menu_category_id' => MenuCategory::factory(),
            'name' => fake()->words(3, true),
            'description' => fake()->sentence(8),
            'base_price' => fake()->randomElement([3000, 4500, 5500, 7000, 8500]),
            'preparation_time' => fake()->numberBetween(10, 35),
            'is_available' => true,
            'is_featured' => false,
        ];
    }
}
