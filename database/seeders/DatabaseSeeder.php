<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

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

        $isDemoEnv = app()->environment(['local', 'testing']);

        if (! $isDemoEnv) {
            return;
        }

        $adminRoleId = Role::where('slug', 'admin')->value('id');
        $customerRoleId = Role::where('slug', 'customer')->value('id');

        $admin = User::updateOrCreate(
            ['email' => 'admin@apexsynergy.test'],
            [
                'role_id' => $adminRoleId,
                'name' => 'Platform Admin',
                'password' => Hash::make('password'),
                'status' => 'active',
            ]
        );

        if (! $admin->email_verified_at) {
            $admin->forceFill(['email_verified_at' => now()])->save();
        }

        $testUser = User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'role_id' => $customerRoleId,
                'name' => 'Test User',
                'password' => Hash::make('password'),
                'status' => 'active',
            ]
        );

        if (! $testUser->email_verified_at) {
            $testUser->forceFill(['email_verified_at' => now()])->save();
        }

        $testUser->customerProfile()->firstOrCreate([]);

        $this->call(RestaurantProfileSeeder::class);
        $this->call(DemoDataSeeder::class);
    }
}
