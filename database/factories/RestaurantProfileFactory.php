<?php

namespace Database\Factories;

use App\Models\RestaurantProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<RestaurantProfile>
 */
class RestaurantProfileFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->company().' Kitchen';

        return [
            'user_id' => User::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'description' => fake()->sentence(10),
            'phone' => '095'.fake()->numerify('########'),
            'email' => fake()->unique()->safeEmail(),
            'commission_rate' => 15.00,
            'approval_status' => 'approved',
            'approved_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => [
            'approval_status' => 'pending',
            'approved_at' => null,
        ]);
    }
}
