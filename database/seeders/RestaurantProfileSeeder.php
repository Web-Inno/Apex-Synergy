<?php

namespace Database\Seeders;

use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RestaurantProfileSeeder extends Seeder
{
    /**
     * Seed fictional approved restaurant profiles for the public directory.
     */
    public function run(): void
    {
        $restaurantRole = Role::where('slug', 'restaurant')->first();

        if (! $restaurantRole) {
            $this->call(RolePermissionSeeder::class);
            $restaurantRole = Role::where('slug', 'restaurant')->firstOrFail();
        }

        $restaurants = [
            [
                'owner_name' => 'Golden Bowl Owner',
                'owner_email' => 'golden-bowl@example.test',
                'name' => 'Golden Bowl Noodle House',
                'slug' => 'golden-bowl-noodle-house',
                'description' => 'Warm handmade noodle bowls and savory broths prepared fresh daily.',
                'phone' => '09500000001',
                'email' => 'hello@golden-bowl.example.test',
            ],
            [
                'owner_name' => 'River Breeze Owner',
                'owner_email' => 'river-breeze@example.test',
                'name' => 'River Breeze Tea Room',
                'slug' => 'river-breeze-tea-room',
                'description' => 'Traditional tea blends paired with crispy pastries and light snacks.',
                'phone' => '09500000002',
                'email' => 'hello@river-breeze.example.test',
            ],
            [
                'owner_name' => 'Saffron Corner Owner',
                'owner_email' => 'saffron-corner@example.test',
                'name' => 'Saffron Corner Kitchen',
                'slug' => 'saffron-corner-kitchen',
                'description' => 'Fragrant rice dishes, slow-simmered curries, and house-made flatbreads.',
                'phone' => '09500000003',
                'email' => 'hello@saffron-corner.example.test',
            ],
            [
                'owner_name' => 'Green Leaf Owner',
                'owner_email' => 'green-leaf@example.test',
                'name' => 'Green Leaf Garden Cafe',
                'slug' => 'green-leaf-garden-cafe',
                'description' => 'Fresh seasonal salads, grain bowls, and cold-pressed juices.',
                'phone' => '09500000004',
                'email' => 'hello@green-leaf.example.test',
            ],
            [
                'owner_name' => 'Harbor Grill Owner',
                'owner_email' => 'harbor-grill@example.test',
                'name' => 'Harbor Grill & Skewers',
                'slug' => 'harbor-grill-and-skewers',
                'description' => 'Charcoal-grilled skewers, seafood plates, and smoky dipping sauces.',
                'phone' => '09500000005',
                'email' => 'hello@harbor-grill.example.test',
            ],
            [
                'owner_name' => 'Morning Crumb Owner',
                'owner_email' => 'morning-crumb@example.test',
                'name' => 'Morning Crumb Bakery',
                'slug' => 'morning-crumb-bakery',
                'description' => 'Artisan loaves, butter croissants, and freshly brewed coffee.',
                'phone' => '09500000006',
                'email' => 'hello@morning-crumb.example.test',
            ],
            [
                'owner_name' => 'Sunset Wok Owner',
                'owner_email' => 'sunset-wok@example.test',
                'name' => 'Sunset Wok Express',
                'slug' => 'sunset-wok-express',
                'description' => 'Quick stir-fries, fried rice specials, and family combo boxes.',
                'phone' => '09500000007',
                'email' => 'hello@sunset-wok.example.test',
            ],
            [
                'owner_name' => 'Copper Kettle Owner',
                'owner_email' => 'copper-kettle@example.test',
                'name' => 'Copper Kettle Soup Bar',
                'slug' => 'copper-kettle-soup-bar',
                'description' => 'Hearty daily soups, toasted sandwiches, and wholesome combo meals.',
                'phone' => '09500000008',
                'email' => 'hello@copper-kettle.example.test',
            ],
            [
                'owner_name' => 'Mango Tree Owner',
                'owner_email' => 'mango-tree@example.test',
                'name' => 'Mango Tree Desserts',
                'slug' => 'mango-tree-desserts',
                'description' => 'Tropical fruit desserts, shaved ice bowls, and sweet milk drinks.',
                'phone' => '09500000009',
                'email' => 'hello@mango-tree.example.test',
            ],
            [
                'owner_name' => 'Lantern Street Owner',
                'owner_email' => 'lantern-street@example.test',
                'name' => 'Lantern Street Dumplings',
                'slug' => 'lantern-street-dumplings',
                'description' => 'Steamed and pan-fried dumplings crafted in small batches.',
                'phone' => '09500000010',
                'email' => 'hello@lantern-street.example.test',
            ],
            [
                'owner_name' => 'Cloud Nine Owner',
                'owner_email' => 'cloud-nine@example.test',
                'name' => 'Cloud Nine Pizza Co.',
                'slug' => 'cloud-nine-pizza-co',
                'description' => 'Stone-baked pizzas with classic and local-inspired toppings.',
                'phone' => '09500000011',
                'email' => 'hello@cloud-nine.example.test',
            ],
            [
                'owner_name' => 'Spice Market Owner',
                'owner_email' => 'spice-market@example.test',
                'name' => 'Spice Market Eatery',
                'slug' => 'spice-market-eatery',
                'description' => 'Bold homestyle plates, aromatic broths, and toasted spice blends.',
                'phone' => '09500000012',
                'email' => 'hello@spice-market.example.test',
            ],
        ];

        $password = app()->environment(['local', 'testing'])
            ? 'Str0ng!Pass1'
            : Str::random(40);

        foreach ($restaurants as $data) {
            $owner = User::updateOrCreate(
                ['email' => $data['owner_email']],
                [
                    'role_id' => $restaurantRole->id,
                    'name' => $data['owner_name'],
                    'phone' => $data['phone'],
                    'password' => Hash::make($password),
                    'status' => 'active',
                ]
            );

            if (! $owner->email_verified_at) {
                $owner->forceFill(['email_verified_at' => now()])->save();
            }

            RestaurantProfile::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'user_id' => $owner->id,
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'phone' => $data['phone'],
                    'email' => $data['email'],
                    'logo' => null,
                    'cover_image' => null,
                    'nrc_number' => null,
                    'nrc_front_image' => null,
                    'nrc_back_image' => null,
                    'business_document' => null,
                    'approval_status' => 'approved',
                    'approved_by' => null,
                    'approved_at' => now(),
                ]
            );
        }
    }
}
