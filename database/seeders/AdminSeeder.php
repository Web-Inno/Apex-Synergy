<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Seed the platform admin account for local/testing.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        if (! Role::where('slug', 'admin')->exists()) {
            $this->call(RolePermissionSeeder::class);
        }

        $adminRoleId = Role::where('slug', 'admin')->value('id');

        $admin = User::updateOrCreate(
            ['email' => 'admin@apexsynergy.test'],
            [
                'role_id' => $adminRoleId,
                'name' => 'Platform Admin',
                'phone' => '+959100000001',
                'password' => Hash::make('Password@123'),
                'status' => 'active',
            ]
        );

        $admin->forceFill([
            'email_verified_at' => $admin->email_verified_at ?? now(),
            'phone_verified_at' => $admin->phone_verified_at ?? now(),
        ])->save();
    }
}
