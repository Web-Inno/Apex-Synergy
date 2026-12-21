<?php

namespace Database\Seeders;

use App\Models\CustomerAddress;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CustomerSeeder extends Seeder
{
    /**
     * Seed test customer accounts and sample delivery addresses for design/testing.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        if (! Role::where('slug', 'customer')->exists()) {
            $this->call(RolePermissionSeeder::class);
        }

        $customerRoleId = Role::where('slug', 'customer')->value('id');

        $customers = [
            [
                'email' => 'test@example.com',
                'name' => 'Test User',
                'phone' => '+959900111222',
                'address' => [
                    'label' => 'Home',
                    'recipient_name' => 'Test User',
                    'contact_phone' => '+959900111222',
                    'address_line' => 'No. 24, University Avenue, Kamayut',
                    'city' => 'Yangon',
                    'township' => 'Kamayut',
                    'latitude' => 16.8100000,
                    'longitude' => 96.1500000,
                    'delivery_instructions' => 'Call when arriving at the gate.',
                ],
            ],
            [
                'email' => 'customer@apexsynergy.test',
                'name' => 'Su Su Hlaing',
                'phone' => '+959900222333',
                'address' => [
                    'label' => 'Office',
                    'recipient_name' => 'Su Su Hlaing',
                    'contact_phone' => '+959900222333',
                    'address_line' => 'No. 18, Kabar Aye Pagoda Road, Bahan',
                    'city' => 'Yangon',
                    'township' => 'Bahan',
                    'latitude' => 16.8055000,
                    'longitude' => 96.1560000,
                    'delivery_instructions' => 'Leave at reception desk.',
                ],
            ],
        ];

        foreach ($customers as $item) {
            $user = User::updateOrCreate(
                ['email' => $item['email']],
                [
                    'role_id' => $customerRoleId,
                    'name' => $item['name'],
                    'phone' => $item['phone'],
                    'password' => Hash::make('Password@123'),
                    'status' => 'active',
                ]
            );

            $user->forceFill([
                'email_verified_at' => $user->email_verified_at ?? now(),
                'phone_verified_at' => $user->phone_verified_at ?? now(),
            ])->save();

            $user->customerProfile()->firstOrCreate([]);

            CustomerAddress::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'label' => $item['address']['label'],
                ],
                [
                    ...$item['address'],
                    'phone_verified_at' => now(),
                    'is_default' => true,
                ]
            );
        }
    }
}
