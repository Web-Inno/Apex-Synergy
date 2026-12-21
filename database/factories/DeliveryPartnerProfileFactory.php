<?php

namespace Database\Factories;

use App\Models\DeliveryPartnerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeliveryPartnerProfile>
 */
class DeliveryPartnerProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'vehicle_type' => fake()->randomElement(['bicycle', 'motorcycle', 'car']),
            'vehicle_number' => 'YGN-'.fake()->numerify('####'),
            'verification_status' => 'approved',
            'availability_status' => 'available',
            'current_latitude' => fake()->randomFloat(7, 16.77, 16.86),
            'current_longitude' => fake()->randomFloat(7, 96.12, 96.19),
            'location_updated_at' => now(),
            'verified_at' => now(),
        ];
    }
}
