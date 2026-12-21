<?php

namespace Database\Factories;

use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerAddress>
 */
class CustomerAddressFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'label' => 'Home',
            'recipient_name' => fake()->name(),
            'contact_phone' => '099'.fake()->numerify('########'),
            'address_line' => fake()->streetAddress(),
            'city' => 'Yangon',
            'township' => 'Kamayut',
            'latitude' => 16.8100000,
            'longitude' => 96.1500000,
            'is_default' => true,
        ];
    }
}
