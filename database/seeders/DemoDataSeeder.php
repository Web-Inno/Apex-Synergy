<?php

namespace Database\Seeders;

use App\Models\CuisineCategory;
use App\Models\CustomerAddress;
use App\Models\Delivery;
use App\Models\DeliveryLocation;
use App\Models\DeliveryPartnerProfile;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MenuItemVariant;
use App\Models\MerchantPolicyAcceptance;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PublicPage;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    /**
     * Seed a complete demo restaurant-discovery and ordering workflow.
     * Strictly limited to local and testing environments.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        if (! Role::where('slug', 'customer')->exists()) {
            $this->call(RolePermissionSeeder::class);
        }

        if (! SubscriptionPlan::where('slug', 'growth')->exists()) {
            $this->call(SubscriptionPlanSeeder::class);
        }

        if (! RestaurantProfile::where('slug', 'golden-bowl-noodle-house')->exists()) {
            $this->call(RestaurantProfileSeeder::class);
        }

        if (! PublicPage::where('slug', 'merchant-content-policy')->exists()) {
            $this->call(SiteSettingsAndPagesSeeder::class);
        }

        $contentPolicy = PublicPage::where('slug', 'merchant-content-policy')->first();

        $customerRole = Role::where('slug', 'customer')->firstOrFail();
        $bikerRole = Role::where('slug', 'delivery_partner')->firstOrFail();
        $growthPlan = SubscriptionPlan::where('slug', 'growth')->firstOrFail();

        // 1. Cuisine categories
        $cuisineDefinitions = [
            ['name' => 'Myanmar', 'slug' => 'myanmar'],
            ['name' => 'Chinese', 'slug' => 'chinese'],
            ['name' => 'Thai', 'slug' => 'thai'],
            ['name' => 'Japanese', 'slug' => 'japanese'],
            ['name' => 'Fast Food', 'slug' => 'fast-food'],
            ['name' => 'Cafe & Bakery', 'slug' => 'cafe-bakery'],
        ];

        $cuisines = [];
        foreach ($cuisineDefinitions as $def) {
            $cuisines[$def['slug']] = CuisineCategory::updateOrCreate(
                ['slug' => $def['slug']],
                ['name' => $def['name'], 'is_active' => true]
            );
        }

        // 2. Demo restaurants: active subscription, online branch + hours, cuisines, menu + variants
        $demoRestaurants = [
            [
                'slug' => 'golden-bowl-noodle-house',
                'cuisines' => ['myanmar', 'chinese'],
                'branch' => [
                    'name' => 'Golden Bowl Kamayut',
                    'slug' => 'golden-bowl-kamayut',
                    'phone' => '09500000001',
                    'address' => 'No. 45, Insein Road, Kamayut',
                    'city' => 'Yangon',
                    'township' => 'Kamayut',
                    'latitude' => 16.8205000,
                    'longitude' => 96.1350000,
                    'delivery_radius_km' => 6.00,
                    'minimum_order_amount' => 3000.00,
                    'average_preparation_time' => 20,
                ],
                'menu' => [
                    'Noodles' => [
                        [
                            'name' => 'Shan Noodles',
                            'description' => 'Classic sticky rice noodles with savory chicken sauce.',
                            'base_price' => 4500.00,
                            'is_featured' => true,
                            'variants' => [
                                ['name' => 'Regular', 'price' => 4500.00],
                                ['name' => 'Large', 'price' => 6000.00],
                            ],
                        ],
                        [
                            'name' => 'Mohinga',
                            'description' => 'Rich fish broth rice noodle soup with crispy fritters.',
                            'base_price' => 3500.00,
                            'is_featured' => false,
                            'variants' => [],
                        ],
                    ],
                    'Drinks' => [
                        [
                            'name' => 'Iced Milk Tea',
                            'description' => 'Sweet Myanmar-style chilled milk tea.',
                            'base_price' => 2000.00,
                            'is_featured' => false,
                            'variants' => [],
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'river-breeze-tea-room',
                'cuisines' => ['myanmar', 'cafe-bakery'],
                'branch' => [
                    'name' => 'River Breeze Sanchaung',
                    'slug' => 'river-breeze-sanchaung',
                    'phone' => '09500000002',
                    'address' => 'No. 12, Baho Road, Sanchaung',
                    'city' => 'Yangon',
                    'township' => 'Sanchaung',
                    'latitude' => 16.8035000,
                    'longitude' => 96.1365000,
                    'delivery_radius_km' => 5.00,
                    'minimum_order_amount' => 2500.00,
                    'average_preparation_time' => 15,
                ],
                'menu' => [
                    'Tea & Pastries' => [
                        [
                            'name' => 'Laphet Yay (Cho Seint)',
                            'description' => 'Rich brewed black tea with condensed milk.',
                            'base_price' => 1800.00,
                            'is_featured' => true,
                            'variants' => [],
                        ],
                        [
                            'name' => 'Crispy Samosa Set',
                            'description' => 'Four golden potato samosas with tamarind dip.',
                            'base_price' => 3000.00,
                            'is_featured' => false,
                            'variants' => [],
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'saffron-corner-kitchen',
                'cuisines' => ['thai', 'fast-food'],
                'branch' => [
                    'name' => 'Saffron Corner Bahan',
                    'slug' => 'saffron-corner-bahan',
                    'phone' => '09500000003',
                    'address' => 'No. 88, Kabar Aye Pagoda Road, Bahan',
                    'city' => 'Yangon',
                    'township' => 'Bahan',
                    'latitude' => 16.8150000,
                    'longitude' => 96.1560000,
                    'delivery_radius_km' => 7.00,
                    'minimum_order_amount' => 4000.00,
                    'average_preparation_time' => 25,
                ],
                'menu' => [
                    'Rice & Curry' => [
                        [
                            'name' => 'Chicken Basil Rice',
                            'description' => 'Stir-fried minced chicken with holy basil and fried egg.',
                            'base_price' => 5500.00,
                            'is_featured' => true,
                            'variants' => [
                                ['name' => 'Regular', 'price' => 5500.00],
                                ['name' => 'Spicy Large', 'price' => 7000.00],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $primaryBranch = null;
        $primaryItem = null;
        $primaryVariant = null;

        foreach ($demoRestaurants as $index => $def) {
            $restaurant = RestaurantProfile::where('slug', $def['slug'])->first();

            if (! $restaurant) {
                continue;
            }

            $cuisineIds = collect($def['cuisines'])
                ->map(fn (string $slug) => $cuisines[$slug]->id)
                ->all();
            $restaurant->cuisineCategories()->syncWithoutDetaching($cuisineIds);

            RestaurantSubscription::updateOrCreate(
                [
                    'restaurant_profile_id' => $restaurant->id,
                    'subscription_plan_id' => $growthPlan->id,
                ],
                [
                    'max_branches_snapshot' => $growthPlan->max_branches,
                    'max_menu_items_snapshot' => $growthPlan->max_menu_items,
                    'status' => 'active',
                    'starts_at' => now()->subDays(5),
                    'ends_at' => now()->addMonth(),
                ]
            );

            if ($contentPolicy) {
                MerchantPolicyAcceptance::firstOrCreate(
                    [
                        'restaurant_profile_id' => $restaurant->id,
                        'public_page_id' => $contentPolicy->id,
                        'policy_version' => $contentPolicy->version,
                    ],
                    [
                        'user_id' => $restaurant->user_id,
                        'accepted_at' => now(),
                    ]
                );
            }

            $branch = RestaurantBranch::updateOrCreate(
                ['slug' => $def['branch']['slug']],
                [
                    ...$def['branch'],
                    'restaurant_profile_id' => $restaurant->id,
                    'is_main' => true,
                    'approval_status' => 'approved',
                    'operating_status' => 'online',
                    'approved_at' => now(),
                ]
            );

            for ($day = 0; $day <= 6; $day++) {
                $branch->hours()->updateOrCreate(
                    ['day_of_week' => $day],
                    [
                        'opening_time' => '09:00:00',
                        'closing_time' => '21:00:00',
                        'is_closed' => false,
                        'ends_next_day' => false,
                    ]
                );
            }

            $sortOrder = 1;
            foreach ($def['menu'] as $categoryName => $items) {
                $category = MenuCategory::updateOrCreate(
                    [
                        'restaurant_profile_id' => $restaurant->id,
                        'name' => $categoryName,
                    ],
                    [
                        'sort_order' => $sortOrder++,
                        'is_active' => true,
                    ]
                );

                foreach ($items as $itemDef) {
                    $item = MenuItem::updateOrCreate(
                        [
                            'restaurant_profile_id' => $restaurant->id,
                            'menu_category_id' => $category->id,
                            'name' => $itemDef['name'],
                        ],
                        [
                            'description' => $itemDef['description'],
                            'base_price' => $itemDef['base_price'],
                            'preparation_time' => $def['branch']['average_preparation_time'],
                            'is_available' => true,
                            'is_featured' => $itemDef['is_featured'],
                        ]
                    );

                    $item->forceFill([
                        'moderation_status' => MenuItem::MODERATION_APPROVED,
                        'reviewed_at' => now(),
                    ])->save();

                    foreach ($itemDef['variants'] as $variantDef) {
                        $variant = MenuItemVariant::updateOrCreate(
                            [
                                'menu_item_id' => $item->id,
                                'name' => $variantDef['name'],
                            ],
                            [
                                'price' => $variantDef['price'],
                                'is_available' => true,
                            ]
                        );

                        if ($index === 0 && $primaryVariant === null && $variantDef['name'] === 'Large') {
                            $primaryVariant = $variant;
                        }
                    }

                    if ($index === 0 && $primaryItem === null) {
                        $primaryItem = $item;
                    }
                }
            }

            if ($index === 0) {
                $primaryBranch = $branch;
            }
        }

        // 3. Demo customer & saved address with coordinates
        $customer = User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'role_id' => $customerRole->id,
                'name' => 'Test User',
                'password' => Hash::make('Password@123'),
                'status' => 'active',
            ]
        );
        if (! $customer->email_verified_at) {
            $customer->forceFill(['email_verified_at' => now()])->save();
        }
        $customer->customerProfile()->firstOrCreate([]);

        $address = CustomerAddress::updateOrCreate(
            [
                'user_id' => $customer->id,
                'label' => 'Home',
            ],
            [
                'recipient_name' => 'Test User',
                'contact_phone' => '09900111222',
                'address_line' => 'No. 24, University Avenue, Kamayut',
                'city' => 'Yangon',
                'township' => 'Kamayut',
                'latitude' => 16.8100000,
                'longitude' => 96.1500000,
                'delivery_instructions' => 'Call when arriving at the gate.',
                'is_default' => true,
            ]
        );

        // 4. Approved, available delivery partner with fresh GPS coordinates
        $bikerUser = User::updateOrCreate(
            ['email' => 'biker@apexsynergy.test'],
            [
                'role_id' => $bikerRole->id,
                'name' => 'Demo Biker',
                'phone' => '09700111222',
                'password' => Hash::make('Password@123'),
                'status' => 'active',
            ]
        );
        if (! $bikerUser->email_verified_at) {
            $bikerUser->forceFill(['email_verified_at' => now()])->save();
        }

        $partner = DeliveryPartnerProfile::updateOrCreate(
            ['user_id' => $bikerUser->id],
            [
                'vehicle_type' => 'motorcycle',
                'vehicle_number' => 'YGN-DEMO-01',
                'verification_status' => 'approved',
                'availability_status' => 'available',
                'current_latitude' => 16.8140000,
                'current_longitude' => 96.1440000,
                'location_updated_at' => now(),
                'verified_at' => now(),
            ]
        );

        // 5. Sample active order with delivery, payment, history, and breadcrumbs
        if ($primaryBranch && $primaryItem) {
            $order = Order::updateOrCreate(
                ['order_number' => 'ORD-DEMO-000001'],
                [
                    'customer_id' => $customer->id,
                    'restaurant_branch_id' => $primaryBranch->id,
                    'customer_address_id' => $address->id,
                    'subtotal' => 12000.00,
                    'delivery_fee' => 2000.00,
                    'service_fee' => 0.00,
                    'discount_amount' => 0.00,
                    'tax_amount' => 0.00,
                    'total_amount' => 14000.00,
                    'commission_rate' => 15.00,
                    'commission_amount' => 1800.00,
                    'order_status' => 'on_the_way',
                    'payment_status' => 'unpaid',
                    'payment_method' => 'cash_on_delivery',
                    'recipient_name' => $address->recipient_name,
                    'recipient_phone' => $address->contact_phone,
                    'delivery_address' => $address->address_line,
                    'delivery_latitude' => $address->latitude,
                    'delivery_longitude' => $address->longitude,
                    'customer_note' => 'Extra lime please.',
                    'placed_at' => now()->subMinutes(20),
                    'accepted_at' => now()->subMinutes(17),
                ]
            );

            OrderItem::updateOrCreate(
                [
                    'order_id' => $order->id,
                    'item_name' => $primaryItem->name,
                ],
                [
                    'menu_item_id' => $primaryItem->id,
                    'menu_item_variant_id' => $primaryVariant?->id,
                    'variant_name' => $primaryVariant?->name ?? 'Large',
                    'unit_price' => 6000.00,
                    'quantity' => 2,
                    'addon_total' => 0.00,
                    'line_total' => 12000.00,
                ]
            );

            if ($order->statusHistories()->count() === 0) {
                $statuses = [
                    [null, 'pending', 'Order placed by demo customer.', 20],
                    ['pending', 'accepted', 'Accepted by restaurant.', 17],
                    ['accepted', 'preparing', 'Preparing food.', 14],
                    ['preparing', 'ready_for_pickup', 'Ready for pickup.', 8],
                    ['ready_for_pickup', 'picked_up', 'Picked up by biker.', 5],
                    ['picked_up', 'on_the_way', 'On the way to customer.', 2],
                ];

                foreach ($statuses as [$from, $to, $remarks, $minsAgo]) {
                    OrderStatusHistory::create([
                        'order_id' => $order->id,
                        'previous_status' => $from,
                        'new_status' => $to,
                        'changed_by' => $customer->id,
                        'remarks' => $remarks,
                        'created_at' => now()->subMinutes($minsAgo),
                    ]);
                }
            }

            Payment::updateOrCreate(
                [
                    'order_id' => $order->id,
                    'payment_method' => 'cash_on_delivery',
                ],
                [
                    'amount' => 14000.00,
                    'status' => 'pending',
                ]
            );

            $delivery = Delivery::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'tracking_token' => 'TRK-DEMO-000001',
                    'delivery_partner_id' => $partner->id,
                    'status' => 'on_the_way',
                    'delivery_earning' => 2000.00,
                    'cash_collected' => 14000.00,
                    'assigned_at' => now()->subMinutes(10),
                    'accepted_at' => now()->subMinutes(9),
                    'picked_up_at' => now()->subMinutes(5),
                ]
            );

            if (DeliveryLocation::where('tracking_code', $delivery->tracking_token)->count() === 0) {
                DeliveryLocation::create([
                    'delivery_partner_profile_id' => $partner->id,
                    'tracking_code' => $delivery->tracking_token,
                    'latitude' => 16.8205000,
                    'longitude' => 96.1350000,
                    'recorded_at' => now()->subMinutes(5),
                ]);

                DeliveryLocation::create([
                    'delivery_partner_profile_id' => $partner->id,
                    'tracking_code' => $delivery->tracking_token,
                    'latitude' => 16.8140000,
                    'longitude' => 96.1440000,
                    'recorded_at' => now()->subMinutes(1),
                ]);
            }
        }
    }
}
