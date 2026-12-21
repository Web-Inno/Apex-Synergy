<?php

namespace Database\Seeders;

use App\Models\DeliveryPartnerProfile;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DeliveryPartnerSeeder extends Seeder
{
    /**
     * Seed test delivery partner accounts and profiles for design/testing.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        if (! Role::where('slug', 'delivery_partner')->exists()) {
            $this->call(RolePermissionSeeder::class);
        }

        $bikerRoleId = Role::where('slug', 'delivery_partner')->value('id');

        $partners = [
            [
                'email' => 'biker@apexsynergy.test',
                'name' => 'Demo Biker',
                'phone' => '+959700111222',
                'profile' => [
                    'vehicle_type' => 'motorcycle',
                    'vehicle_number' => 'YGN-DEMO-01',
                    'nrc_number' => '12/KaMaYa(N)900001',
                    'verification_status' => 'approved',
                    'availability_status' => 'available',
                    'current_latitude' => 16.8140000,
                    'current_longitude' => 96.1440000,
                    'location_updated_at' => now(),
                    'verified_at' => now(),
                ],
            ],
            [
                'email' => 'rider2@apexsynergy.test',
                'name' => 'Kyaw Zin',
                'phone' => '+959700222333',
                'profile' => [
                    'vehicle_type' => 'bicycle',
                    'vehicle_number' => null,
                    'nrc_number' => '12/BaHaNa(N)900002',
                    'verification_status' => 'approved',
                    'availability_status' => 'available',
                    'current_latitude' => 16.8090000,
                    'current_longitude' => 96.1520000,
                    'location_updated_at' => now(),
                    'verified_at' => now(),
                ],
            ],
            [
                'email' => 'rider-pending@apexsynergy.test',
                'name' => 'Min Thu (Pending)',
                'phone' => '+959700333444',
                'profile' => [
                    'vehicle_type' => 'car',
                    'vehicle_number' => 'YGN-PEND-03',
                    'nrc_number' => '12/LaMaNa(N)900003',
                    'verification_status' => 'pending',
                    'availability_status' => 'offline',
                    'current_latitude' => null,
                    'current_longitude' => null,
                    'location_updated_at' => null,
                    'verified_at' => null,
                ],
            ],
        ];

        foreach ($partners as $item) {
            $user = User::updateOrCreate(
                ['email' => $item['email']],
                [
                    'role_id' => $bikerRoleId,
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

            DeliveryPartnerProfile::updateOrCreate(
                ['user_id' => $user->id],
                $item['profile']
            );
        }
    }
}
