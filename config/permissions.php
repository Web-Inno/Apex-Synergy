<?php

return [

    /*
    |--------------------------------------------------------------------------
    | System Modules & Allowed Actions
    |--------------------------------------------------------------------------
    |
    | Single source of truth for RBAC modules and permission slugs.
    | Each permission slug is automatically generated as "{module}.{action}".
    | Run `php artisan db:seed --class=RolePermissionSeeder` after changes.
    |
    */

    'modules' => [
        'users' => [
            'name' => 'Users',
            'description' => 'Manage platform user accounts',
            'actions' => ['view', 'manage'],
        ],
        'roles' => [
            'name' => 'Roles',
            'description' => 'Manage roles and permission assignments',
            'actions' => ['manage'],
        ],
        'restaurants' => [
            'name' => 'Restaurants',
            'description' => 'Manage restaurant profiles and approvals',
            'actions' => ['view', 'approve', 'update'],
        ],
        'branches' => [
            'name' => 'Branches',
            'description' => 'Review and approve restaurant branches',
            'actions' => ['view', 'approve'],
        ],
        'delivery_partners' => [
            'name' => 'Delivery Partners',
            'description' => 'Manage biker profiles and verification',
            'actions' => ['view', 'verify'],
        ],
        'subscriptions' => [
            'name' => 'Subscriptions',
            'description' => 'Review and manage restaurant subscriptions',
            'actions' => ['view', 'manage'],
        ],
        'menu' => [
            'name' => 'Menu',
            'description' => 'Manage restaurant menu categories and items',
            'actions' => ['view', 'create', 'update', 'delete', 'moderate'],
        ],
        'orders' => [
            'name' => 'Orders',
            'description' => 'Manage customer orders and lifecycle',
            'actions' => ['create', 'view', 'accept', 'prepare', 'cancel', 'track'],
        ],
        'deliveries' => [
            'name' => 'Deliveries',
            'description' => 'Manage delivery assignment and fulfillment',
            'actions' => ['assign', 'accept', 'pickup', 'complete'],
        ],
        'payments' => [
            'name' => 'Payments',
            'description' => 'View payments and process refunds',
            'actions' => ['view', 'manage', 'refund'],
        ],
        'settlements' => [
            'name' => 'Settlements',
            'description' => 'Review and process payout settlements',
            'actions' => ['view', 'manage'],
        ],
        'service_zones' => [
            'name' => 'Service Zones',
            'description' => 'Manage service zones and delivery fee rules',
            'actions' => ['view', 'manage'],
        ],
        'audit_logs' => [
            'name' => 'Audit Logs',
            'description' => 'View administrative audit trails',
            'actions' => ['view'],
        ],
        'vouchers' => [
            'name' => 'Vouchers',
            'description' => 'Manage promotional vouchers and discounts',
            'actions' => ['manage'],
        ],
        'reviews' => [
            'name' => 'Reviews',
            'description' => 'Submit and moderate ratings and reviews',
            'actions' => ['create'],
        ],
        'reports' => [
            'name' => 'Reports',
            'description' => 'View earnings and platform analytics',
            'actions' => ['view'],
        ],
        'settings' => [
            'name' => 'Settings',
            'description' => 'Manage system settings',
            'actions' => ['manage'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | System Roles & Default Permissions
    |--------------------------------------------------------------------------
    */

    'roles' => [
        'admin' => [
            'name' => 'Admin',
            'description' => 'Platform administrator',
            'is_system' => true,
            'permissions' => [
                'users.view',
                'users.manage',
                'roles.manage',
                'restaurants.view',
                'restaurants.approve',
                'branches.view',
                'branches.approve',
                'delivery_partners.view',
                'delivery_partners.verify',
                'subscriptions.view',
                'subscriptions.manage',
                'menu.moderate',
                'orders.view',
                'orders.track',
                'deliveries.assign',
                'payments.view',
                'payments.manage',
                'payments.refund',
                'settlements.view',
                'settlements.manage',
                'service_zones.view',
                'service_zones.manage',
                'audit_logs.view',
                'vouchers.manage',
                'reports.view',
                'settings.manage',
            ],
        ],
        'restaurant' => [
            'name' => 'Restaurant',
            'description' => 'Restaurant owner and order management',
            'is_system' => true,
            'permissions' => [
                'restaurants.update',
                'menu.view',
                'menu.create',
                'menu.update',
                'menu.delete',
                'orders.view',
                'orders.accept',
                'orders.prepare',
                'orders.cancel',
                'orders.track',
                'reports.view',
            ],
        ],
        'customer' => [
            'name' => 'Customer',
            'description' => 'Customer food ordering and tracking',
            'is_system' => true,
            'permissions' => [
                'menu.view',
                'orders.create',
                'orders.view',
                'orders.cancel',
                'orders.track',
                'reviews.create',
            ],
        ],
        'delivery_partner' => [
            'name' => 'Delivery Partner',
            'description' => 'Delivery biker and cash collection',
            'is_system' => true,
            'permissions' => [
                'orders.track',
                'deliveries.accept',
                'deliveries.pickup',
                'deliveries.complete',
                'reports.view',
            ],
        ],
    ],

];
