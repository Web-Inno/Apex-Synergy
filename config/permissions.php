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
        'admin' => [
            'name' => 'Admin Panel',
            'description' => 'Access the platform administration panel',
            'actions' => ['access'],
        ],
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
        'advertisements' => [
            'name' => 'Advertisements',
            'description' => 'Manage advertising packages, placements, ads, and billing',
            'actions' => ['view', 'create', 'update', 'approve', 'reject', 'pause', 'manage_packages', 'manage_placements', 'manage_billing', 'view_reports'],
        ],
        'collaborations' => [
            'name' => 'Collaborations',
            'description' => 'Manage commercial collaborations, proposals, agreements, and partners',
            'actions' => ['view', 'create', 'update', 'review', 'approve', 'manage_participants', 'manage_agreements', 'accept_agreements', 'terminate', 'view_reports'],
        ],
        'sponsorships' => [
            'name' => 'Sponsorships',
            'description' => 'Manage sponsorship packages, funding contributions, and invoices',
            'actions' => ['view', 'create', 'update', 'approve', 'manage_packages', 'manage_funding', 'verify_payment', 'view_reports'],
        ],
        'campaigns' => [
            'name' => 'Campaigns',
            'description' => 'Manage promotional campaigns, participants, and budgets',
            'actions' => ['view', 'create', 'update', 'approve', 'activate', 'pause', 'manage_budget', 'view_reports'],
        ],
        'support' => [
            'name' => 'Support Tickets',
            'description' => 'View and respond to customer support tickets',
            'actions' => ['view', 'manage'],
        ],
        'ai_assistant' => [
            'name' => 'AI Assistant Security & Operations',
            'description' => 'Review AI security events, operational health, and escalations',
            'actions' => ['view_alerts', 'manage'],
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
                'admin.access',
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
                'orders.cancel',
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
                'advertisements.view',
                'advertisements.create',
                'advertisements.update',
                'advertisements.approve',
                'advertisements.reject',
                'advertisements.pause',
                'advertisements.manage_packages',
                'advertisements.manage_placements',
                'advertisements.manage_billing',
                'advertisements.view_reports',
                'collaborations.view',
                'collaborations.create',
                'collaborations.update',
                'collaborations.review',
                'collaborations.approve',
                'collaborations.manage_participants',
                'collaborations.manage_agreements',
                'collaborations.terminate',
                'collaborations.view_reports',
                'sponsorships.view',
                'sponsorships.create',
                'sponsorships.update',
                'sponsorships.approve',
                'sponsorships.manage_packages',
                'sponsorships.manage_funding',
                'sponsorships.verify_payment',
                'sponsorships.view_reports',
                'campaigns.view',
                'campaigns.create',
                'campaigns.update',
                'campaigns.approve',
                'campaigns.activate',
                'campaigns.pause',
                'campaigns.manage_budget',
                'campaigns.view_reports',
                'support.view',
                'support.manage',
                'ai_assistant.view_alerts',
                'ai_assistant.manage',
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
                'advertisements.view',
                'advertisements.create',
                'advertisements.update',
                'advertisements.view_reports',
                'collaborations.view',
                'collaborations.create',
                'collaborations.accept_agreements',
                'collaborations.view_reports',
                'sponsorships.view',
                'sponsorships.create',
                'sponsorships.view_reports',
                'campaigns.view',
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
