<?php

namespace Database\Factories;

use App\Models\MenuCategory;
use App\Models\RestaurantProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuCategory>
 */
class MenuCategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'restaurant_profile_id' => RestaurantProfile::factory(),
            'name' => fake()->randomElement(['Mains', 'Noodles', 'Rice', 'Drinks', 'Desserts']),
            'description' => fake()->sentence(6),
            'sort_order' => fake()->numberBetween(1, 10),
            'is_active' => true,
        ];
    }
}
