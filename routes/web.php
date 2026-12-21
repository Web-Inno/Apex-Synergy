<?php

use App\Http\Controllers\AccountPhoneController;
use App\Http\Controllers\Admin\AdminListController;
use App\Http\Controllers\Admin\ApprovalController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeliveryMonitorController;
use App\Http\Controllers\Admin\MenuModerationController;
use App\Http\Controllers\Admin\OrderDispatchController;
use App\Http\Controllers\Admin\PublicPageAdminController;
use App\Http\Controllers\Admin\RefundController;
use App\Http\Controllers\Admin\RoleManagementController;
use App\Http\Controllers\Admin\ServiceZoneController;
use App\Http\Controllers\Admin\SettlementController;
use App\Http\Controllers\Admin\SystemSettingController;
use App\Http\Controllers\Admin\VoucherController;
use App\Http\Controllers\BranchMenuController;
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\CustomerAddressController;
use App\Http\Controllers\Customer\CustomerPageController;
use App\Http\Controllers\Customer\FavouriteController;
use App\Http\Controllers\Customer\OrderController;
use App\Http\Controllers\Customer\OrderPhoneVerificationController;
use App\Http\Controllers\Customer\ReviewController;
use App\Http\Controllers\Delivery\DeliveryAvailabilityController;
use App\Http\Controllers\Delivery\DeliveryOrderController;
use App\Http\Controllers\Delivery\DeliveryPageController;
use App\Http\Controllers\Delivery\DeliveryRequestController;
use App\Http\Controllers\DeliveryLocationController;
use App\Http\Controllers\EarningsController;
use App\Http\Controllers\NearbyBranchController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\NrcController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\Restaurant\AddonGroupController;
use App\Http\Controllers\Restaurant\ContentPolicyController;
use App\Http\Controllers\Restaurant\MenuCategoryController;
use App\Http\Controllers\Restaurant\MenuItemController;
use App\Http\Controllers\Restaurant\RestaurantBranchController;
use App\Http\Controllers\Restaurant\RestaurantOrderController;
use App\Http\Controllers\Restaurant\RestaurantPageController;
use App\Http\Controllers\Restaurant\SubscriptionController;
use App\Http\Controllers\RestaurantController;
use App\Http\Controllers\SupportTicketController;
use App\Models\CuisineCategory;
use App\Services\SiteSettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1. Public Routes (No Authentication Required)
|--------------------------------------------------------------------------
*/

// Landing page
Route::get('/', function () {
    return view('pages.public.landing-page');
})->name('home');

// Restaurant directory, nearby branch discovery, menus, and public reviews
Route::get('/restaurants', function (Request $request, RestaurantController $controller) {
    if ($request->expectsJson()) {
        return $controller->index($request);
    }

    return view('pages.public.restaurants.index', [
        'cuisines' => CuisineCategory::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug']),
    ]);
})->name('restaurants.index');

Route::get('/restaurants/nearby', NearbyBranchController::class)->name('restaurants.nearby');

Route::get('/restaurants/{slug}', function (Request $request, RestaurantController $controller, string $slug) {
    if ($request->expectsJson()) {
        return $controller->show($slug);
    }

    return view('pages.public.restaurants.show', [
        'slug' => $slug,
    ]);
})->name('restaurants.show');

Route::get('/restaurants/{restaurant}/reviews', [ReviewController::class, 'indexByRestaurant'])
    ->name('restaurants.reviews.index');
Route::get('/branches/{slug}/menu', BranchMenuController::class)->name('branches.menu');

// Public site settings & CMS/policy pages (About, Contact, Privacy, Terms)
Route::get('/settings/public', [SystemSettingController::class, 'publicIndex'])->name('settings.public');
Route::get('/nrc/regions', [NrcController::class, 'index'])->name('nrc.regions');
Route::get('/pages', [PublicPageController::class, 'index'])->name('pages.index');
Route::get('/pages/{slug}', [PublicPageController::class, 'show'])->name('pages.show');

Route::get('/about-us', function (Request $request, PublicPageController $controller, SiteSettingsService $settingsService) {
    if ($request->expectsJson()) {
        return $controller->about($settingsService);
    }

    return view('pages.public.about', $controller->aboutData($settingsService));
})->name('about');

Route::get('/contact-us', function (Request $request, PublicPageController $controller, SiteSettingsService $settingsService) {
    if ($request->expectsJson()) {
        return $controller->contact($settingsService);
    }

    return view('pages.public.contact', $controller->contactData($settingsService));
})->name('contact');

Route::get('/privacy-policy', function (Request $request, PublicPageController $controller, SiteSettingsService $settingsService) {
    if (! $request->expectsJson() && view()->exists('pages.public.privacy')) {
        return view('pages.public.privacy', $controller->policyData(
            'privacy',
            'privacy-policy',
            'Privacy Policy',
            'Privacy policy details will be published here soon.',
            $settingsService
        ));
    }

    return $controller->privacy($settingsService);
})->name('privacy');

Route::get('/terms-and-conditions', function (Request $request, PublicPageController $controller, SiteSettingsService $settingsService) {
    if (! $request->expectsJson() && view()->exists('pages.public.terms')) {
        return view('pages.public.terms', $controller->policyData(
            'terms',
            'terms-and-conditions',
            'Terms and Conditions',
            'Terms and conditions will be published here soon.',
            $settingsService
        ));
    }

    return $controller->terms($settingsService);
})->name('terms');

/*
|--------------------------------------------------------------------------
| 2. Customer Routes
|--------------------------------------------------------------------------
*/

// Verified customer dashboard (redirects other roles to their own dashboard)
Route::get('/dashboard', function (Request $request) {
    $user = $request->user();
    if ($user && $user->dashboardRoute() !== 'dashboard') {
        return redirect()->route($user->dashboardRoute());
    }

    return view('pages.customers.dashboard');
})->middleware(['auth', 'verified', 'account.active'])->name('dashboard');

// Customer frontend Blade pages (GET-only; separate from JSON API endpoints)
Route::middleware(['auth', 'verified', 'account.active', 'role:customer'])
    ->prefix('customer')
    ->name('customer.')
    ->group(function () {
        Route::get('/dashboard', [CustomerPageController::class, 'dashboard'])->name('dashboard');

        Route::get('/restaurants', [CustomerPageController::class, 'restaurantsIndex'])->name('restaurants.index');
        Route::get('/restaurants/{slug}', [CustomerPageController::class, 'restaurantsShow'])->name('restaurants.show');

        Route::get('/cart', [CustomerPageController::class, 'cartIndex'])->name('cart.index');

        Route::get('/orders', [CustomerPageController::class, 'ordersIndex'])->name('orders.index');
        Route::get('/orders/create', [CustomerPageController::class, 'ordersCreate'])->name('orders.create');
        Route::get('/orders/{order}', [CustomerPageController::class, 'ordersShow'])
            ->whereNumber('order')
            ->name('orders.show');

        Route::get('/addresses', [CustomerPageController::class, 'addressesIndex'])->name('addresses.index');
        Route::get('/addresses/create', [CustomerPageController::class, 'addressesCreate'])->name('addresses.create');
        Route::get('/addresses/{address}', [CustomerPageController::class, 'addressesShow'])
            ->whereNumber('address')
            ->name('addresses.show');
        Route::get('/addresses/{address}/edit', [CustomerPageController::class, 'addressesEdit'])
            ->whereNumber('address')
            ->name('addresses.edit');

        Route::get('/favourites', [CustomerPageController::class, 'favouritesIndex'])->name('favourites.index');

        Route::get('/profile', [CustomerPageController::class, 'profileShow'])->name('profile.show');
        Route::get('/profile/edit', [CustomerPageController::class, 'profileEdit'])->name('profile.edit');

        Route::get('/reviews', [CustomerPageController::class, 'reviewsIndex'])->name('reviews.index');
        Route::get('/reviews/create', [CustomerPageController::class, 'reviewsCreate'])->name('reviews.create');
    });

// Shopping cart (single branch per cart)
Route::middleware(['auth', 'account.active', 'role:customer'])
    ->prefix('cart')
    ->name('cart.')
    ->group(function () {
        Route::get('/', [CartController::class, 'show'])->name('show');
        Route::delete('/', [CartController::class, 'clear'])->name('clear');
        Route::post('/items', [CartController::class, 'storeItem'])->name('items.store');
        Route::patch('/items/{cartItem}', [CartController::class, 'updateItem'])->name('items.update');
        Route::delete('/items/{cartItem}', [CartController::class, 'destroyItem'])->name('items.destroy');
    });

// Customer orders, saved addresses, and favourites
Route::middleware(['auth', 'account.active', 'role:customer'])
    ->group(function () {
        Route::prefix('orders')->name('orders.')->group(function () {
            Route::get('/', [OrderController::class, 'index'])->name('index');
            Route::post('/', [OrderController::class, 'store'])->name('store');
            Route::post('/phone-otp', [OrderPhoneVerificationController::class, 'sendOtp'])
                ->middleware('throttle:5,1')
                ->name('phone-otp.send');
            Route::post('/phone-otp/verify', [OrderPhoneVerificationController::class, 'verifyOtp'])
                ->middleware('throttle:10,1')
                ->name('phone-otp.verify');
            Route::get('/{order}', [OrderController::class, 'show'])->name('show');
            Route::post('/{order}/cancel', [OrderController::class, 'cancel'])->name('cancel');
            Route::post('/{order}/review', [ReviewController::class, 'store'])->name('review.store');
        });

        Route::prefix('addresses')->name('addresses.')->group(function () {
            Route::get('/', [CustomerAddressController::class, 'index'])->name('index');
            Route::post('/', [CustomerAddressController::class, 'store'])->name('store');
            Route::patch('/{address}', [CustomerAddressController::class, 'update'])->name('update');
            Route::patch('/{address}/default', [CustomerAddressController::class, 'setDefault'])->name('default');
            Route::delete('/{address}', [CustomerAddressController::class, 'destroy'])->name('destroy');
        });

        Route::get('/favourites', [FavouriteController::class, 'index'])->name('favourites.index');
        Route::post('/favourites/{restaurant}/toggle', [FavouriteController::class, 'toggle'])->name('favourites.toggle');
    });

/*
|--------------------------------------------------------------------------
| 3. Restaurant Owner Routes
|--------------------------------------------------------------------------
*/

// Restaurant Partner frontend Blade pages (GET-only; separate from /restaurant/* JSON APIs)
Route::middleware(['auth', 'account.active', 'role:restaurant'])
    ->prefix('partner')
    ->name('restaurant.pages.')
    ->group(function () {
        Route::get('/dashboard', [RestaurantPageController::class, 'dashboard'])->name('dashboard');

        Route::get('/orders', [RestaurantPageController::class, 'ordersIndex'])->name('orders.index');
        Route::get('/orders/{order}', [RestaurantPageController::class, 'ordersShow'])
            ->whereNumber('order')
            ->name('orders.show');

        Route::get('/menu', [RestaurantPageController::class, 'menuIndex'])->name('menu.index');
        Route::get('/menu/create', [RestaurantPageController::class, 'menuCreate'])->name('menu.create');
        Route::get('/menu/{menuItem}', [RestaurantPageController::class, 'menuShow'])
            ->whereNumber('menuItem')
            ->name('menu.show');
        Route::get('/menu/{menuItem}/edit', [RestaurantPageController::class, 'menuEdit'])
            ->whereNumber('menuItem')
            ->name('menu.edit');

        Route::get('/branches', [RestaurantPageController::class, 'branchesIndex'])->name('branches.index');
        Route::get('/branches/create', [RestaurantPageController::class, 'branchesCreate'])->name('branches.create');
        Route::get('/branches/{branch}', [RestaurantPageController::class, 'branchesShow'])
            ->whereNumber('branch')
            ->name('branches.show');
        Route::get('/branches/{branch}/edit', [RestaurantPageController::class, 'branchesEdit'])
            ->whereNumber('branch')
            ->name('branches.edit');

        Route::get('/subscriptions', [RestaurantPageController::class, 'subscriptionsIndex'])->name('subscriptions.index');
        Route::get('/subscriptions/{subscription}', [RestaurantPageController::class, 'subscriptionsShow'])
            ->whereNumber('subscription')
            ->name('subscriptions.show');

        Route::get('/earnings', [RestaurantPageController::class, 'earningsIndex'])->name('earnings.index');
        Route::get('/reviews', [RestaurantPageController::class, 'reviewsIndex'])->name('reviews.index');

        Route::get('/profile', [RestaurantPageController::class, 'profileShow'])->name('profile.show');
        Route::get('/profile/edit', [RestaurantPageController::class, 'profileEdit'])->name('profile.edit');
    });

Route::middleware(['auth', 'account.active', 'role:restaurant'])
    ->prefix('restaurant')
    ->name('restaurant.')
    ->group(function () {
        Route::get('/dashboard', function (Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'role' => 'restaurant',
                    'approval_status' => auth()->user()?->restaurantProfile?->approval_status,
                    'message' => 'Restaurant dashboard endpoint ready.',
                ]);
            }

            return view('pages.restaurants.dashboard');
        })->name('dashboard');

        // Menu categories, items, resubmission, and add-ons
        Route::get('/menu-categories', [MenuCategoryController::class, 'index'])->name('menu-categories.index');
        Route::post('/menu-categories', [MenuCategoryController::class, 'store'])->name('menu-categories.store');
        Route::patch('/menu-categories/{menuCategory}', [MenuCategoryController::class, 'update'])->name('menu-categories.update');
        Route::delete('/menu-categories/{menuCategory}', [MenuCategoryController::class, 'destroy'])->name('menu-categories.destroy');

        Route::get('/menu-items', [MenuItemController::class, 'index'])->name('menu-items.index');
        Route::post('/menu-items', [MenuItemController::class, 'store'])->name('menu-items.store');
        Route::patch('/menu-items/{menuItem}', [MenuItemController::class, 'update'])->name('menu-items.update');
        Route::post('/menu-items/{menuItem}/resubmit', [MenuItemController::class, 'resubmit'])->name('menu-items.resubmit');
        Route::delete('/menu-items/{menuItem}', [MenuItemController::class, 'destroy'])->name('menu-items.destroy');

        Route::get('/addon-groups', [AddonGroupController::class, 'index'])->name('addon-groups.index');
        Route::post('/addon-groups', [AddonGroupController::class, 'store'])->name('addon-groups.store');
        Route::post('/menu-items/{menuItem}/addon-groups/{addonGroup}', [AddonGroupController::class, 'attachToItem'])
            ->name('menu-items.addon-groups.attach');

        // Merchant Content Policy acceptance
        Route::get('/content-policy', [ContentPolicyController::class, 'show'])->name('content-policy.show');
        Route::post('/content-policy/accept', [ContentPolicyController::class, 'accept'])->name('content-policy.accept');

        // Branches, operating hours, and branch-level menu overrides
        Route::get('/branches', [RestaurantBranchController::class, 'index'])->name('branches.index');
        Route::get('/branches/create', fn () => view('pages.restaurants.branches.create'))->name('branches.create');
        Route::post('/branches', [RestaurantBranchController::class, 'store'])->name('branches.store');
        Route::patch('/branches/{branch}/status', [RestaurantBranchController::class, 'updateStatus'])->name('branches.status');
        Route::put('/branches/{branch}/hours', [RestaurantBranchController::class, 'updateHours'])->name('branches.hours');
        Route::put('/branches/{branch}/menu-items/{menuItem}', [RestaurantBranchController::class, 'upsertMenuItemOverride'])
            ->name('branches.menu-items.override');

        // Subscriptions, incoming orders, and earnings
        Route::get('/subscription-plans', [SubscriptionController::class, 'plans'])->name('subscription-plans.index');
        Route::get('/subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::post('/subscriptions', [SubscriptionController::class, 'subscribe'])->name('subscriptions.store');

        Route::get('/orders', [RestaurantOrderController::class, 'index'])->name('orders.index');
        Route::patch('/orders/{order}/status', [RestaurantOrderController::class, 'updateStatus'])->name('orders.status');

        Route::get('/earnings', [EarningsController::class, 'restaurant'])->name('earnings');
    });

/*
|--------------------------------------------------------------------------
| 4. Delivery Partner Routes
|--------------------------------------------------------------------------
*/

// Delivery Partner additional frontend Blade pages (GET-only; existing /delivery/* routes untouched)
Route::middleware(['auth', 'account.active', 'role:delivery_partner'])
    ->prefix('rider')
    ->name('rider.')
    ->group(function () {
        Route::get('/tracking', [DeliveryPageController::class, 'tracking'])->name('tracking');
        Route::get('/requests/{deliveryRequest}', [DeliveryPageController::class, 'requestDetails'])
            ->whereNumber('deliveryRequest')
            ->name('requests.show');
        Route::get('/deliveries/{delivery}', [DeliveryPageController::class, 'deliveryDetails'])
            ->whereNumber('delivery')
            ->name('deliveries.show');
        Route::get('/profile', [DeliveryPageController::class, 'profile'])->name('profile.show');
        Route::get('/profile/edit', [DeliveryPageController::class, 'editProfile'])->name('profile.edit');
        Route::get('/reviews', [DeliveryPageController::class, 'reviews'])->name('reviews.index');
        Route::get('/notifications', [DeliveryPageController::class, 'notifications'])->name('notifications.index');
        Route::get('/support', [DeliveryPageController::class, 'support'])->name('support.index');
    });

Route::middleware(['auth', 'account.active', 'role:delivery_partner'])
    ->prefix('delivery')
    ->name('delivery.')
    ->group(function () {
        Route::get('/dashboard', function (Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'role' => 'delivery_partner',
                    'verification_status' => auth()->user()?->deliveryPartnerProfile?->verification_status,
                    'message' => 'Delivery partner dashboard endpoint ready.',
                ]);
            }

            return view('pages.delivery.dashboard');
        })->name('dashboard');

        // Availability & throttled live GPS reporting
        Route::patch('/availability', [DeliveryAvailabilityController::class, 'update'])->name('availability.update');
        Route::post('/location', [DeliveryLocationController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('location.store');

        // Dispatch offers, assigned deliveries, and earnings
        Route::get('/requests', [DeliveryRequestController::class, 'index'])->name('requests.index');
        Route::patch('/requests/{deliveryRequest}/respond', [DeliveryRequestController::class, 'respond'])->name('requests.respond');

        Route::get('/deliveries', [DeliveryOrderController::class, 'index'])->name('deliveries.index');
        Route::patch('/deliveries/{delivery}/status', [DeliveryOrderController::class, 'updateStatus'])->name('deliveries.status');

        Route::get('/earnings', [EarningsController::class, 'deliveryPartner'])->name('earnings');
    });

/*
|--------------------------------------------------------------------------
| 5. Admin Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'account.active', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'show'])
            ->middleware('permission:reports.view')
            ->name('dashboard');

        // Admin review lists (read-only, paginated)
        Route::get('/restaurants', [AdminListController::class, 'restaurants'])
            ->middleware('permission:restaurants.view')
            ->name('restaurants.index');
        Route::get('/branches', [AdminListController::class, 'branches'])
            ->middleware('permission:branches.view')
            ->name('branches.index');
        Route::get('/delivery-partners', [AdminListController::class, 'deliveryPartners'])
            ->middleware('permission:delivery_partners.view')
            ->name('delivery-partners.index');
        Route::get('/subscriptions', [AdminListController::class, 'subscriptions'])
            ->middleware('permission:subscriptions.view')
            ->name('subscriptions.index');
        Route::get('/orders', [AdminListController::class, 'orders'])
            ->middleware('permission:orders.view')
            ->name('orders.index');
        Route::get('/deliveries/monitor', fn () => view('pages.admin.deliveries.monitor'))
            ->middleware('permission:orders.track')
            ->name('deliveries.monitor');
        Route::get('/deliveries/active', [DeliveryMonitorController::class, 'index'])
            ->middleware('permission:orders.track')
            ->name('deliveries.active');
        Route::get('/users', [AdminListController::class, 'users'])
            ->middleware('permission:users.view')
            ->name('users.index');

        // Partner approvals, branch approvals, and subscription activation
        Route::patch('/restaurants/{restaurant}/approval', [ApprovalController::class, 'updateRestaurant'])
            ->middleware('permission:restaurants.approve')
            ->name('restaurants.approval');
        Route::patch('/branches/{branch}/approval', [ApprovalController::class, 'updateBranch'])
            ->middleware('permission:branches.approve')
            ->name('branches.approval');
        Route::patch('/delivery-partners/{deliveryPartner}/verification', [ApprovalController::class, 'updateDeliveryPartner'])
            ->middleware('permission:delivery_partners.verify')
            ->name('delivery-partners.verification');
        Route::patch('/subscriptions/{subscription}/status', [ApprovalController::class, 'updateSubscription'])
            ->middleware('permission:subscriptions.manage')
            ->name('subscriptions.status');

        // Order dispatch, delivery offers, payments, and refunds
        Route::post('/orders/{order}/assign-delivery', [OrderDispatchController::class, 'assignDelivery'])
            ->middleware('permission:deliveries.assign')
            ->name('orders.assign-delivery');
        Route::post('/orders/{order}/dispatch', [DeliveryRequestController::class, 'dispatchNearby'])
            ->middleware('permission:deliveries.assign')
            ->name('orders.dispatch');
        Route::post('/orders/{order}/offer-delivery', [DeliveryRequestController::class, 'offer'])
            ->middleware('permission:deliveries.assign')
            ->name('orders.offer-delivery');
        Route::patch('/payments/{payment}/status', [OrderDispatchController::class, 'updatePaymentStatus'])
            ->middleware('permission:payments.manage')
            ->name('payments.status');
        Route::get('/refunds', [RefundController::class, 'index'])
            ->middleware('permission:payments.view')
            ->name('refunds.index');
        Route::post('/payments/{payment}/refunds', [RefundController::class, 'store'])
            ->middleware('permission:payments.refund')
            ->name('refunds.store');
        Route::patch('/refunds/{refund}/process', [RefundController::class, 'process'])
            ->middleware('permission:payments.refund')
            ->name('refunds.process');

        // Promotional vouchers
        Route::middleware('permission:vouchers.manage')->group(function () {
            Route::get('/vouchers', [VoucherController::class, 'index'])->name('vouchers.index');
            Route::post('/vouchers', [VoucherController::class, 'store'])->name('vouchers.store');
            Route::patch('/vouchers/{voucher}', [VoucherController::class, 'update'])->name('vouchers.update');
            Route::delete('/vouchers/{voucher}', [VoucherController::class, 'destroy'])->name('vouchers.destroy');
        });

        // RBAC management & audit logs
        Route::middleware('permission:roles.manage')->group(function () {
            Route::get('/roles', [RoleManagementController::class, 'index'])->name('roles.index');
            Route::put('/roles/{role}/permissions', [RoleManagementController::class, 'syncPermissions'])->name('roles.permissions.sync');
        });
        Route::get('/audit-logs', [AuditLogController::class, 'index'])
            ->middleware('permission:audit_logs.view')
            ->name('audit-logs.index');

        // Service zones, fee rules, and settlements
        Route::get('/service-zones', [ServiceZoneController::class, 'index'])
            ->middleware('permission:service_zones.view')
            ->name('service-zones.index');
        Route::get('/service-zones/{serviceZone}', [ServiceZoneController::class, 'show'])
            ->middleware('permission:service_zones.view')
            ->name('service-zones.show');
        Route::middleware('permission:service_zones.manage')->group(function () {
            Route::post('/service-zones', [ServiceZoneController::class, 'store'])->name('service-zones.store');
            Route::match(['put', 'patch'], '/service-zones/{serviceZone}', [ServiceZoneController::class, 'update'])
                ->name('service-zones.update');
            Route::patch('/service-zones/{serviceZone}/status', [ServiceZoneController::class, 'updateStatus'])
                ->name('service-zones.status');
            Route::delete('/service-zones/{serviceZone}', [ServiceZoneController::class, 'destroy'])
                ->name('service-zones.destroy');
            Route::post('/service-zones/{serviceZone}/fee-rules', [ServiceZoneController::class, 'storeFeeRule'])
                ->name('service-zones.fee-rules.store');
            Route::match(['put', 'patch'], '/service-zones/{serviceZone}/fee-rules/{feeRule}', [ServiceZoneController::class, 'updateFeeRule'])
                ->name('service-zones.fee-rules.update');
            Route::patch('/service-zones/{serviceZone}/fee-rules/{feeRule}/status', [ServiceZoneController::class, 'updateFeeRuleStatus'])
                ->name('service-zones.fee-rules.status');
            Route::delete('/service-zones/{serviceZone}/fee-rules/{feeRule}', [ServiceZoneController::class, 'destroyFeeRule'])
                ->name('service-zones.fee-rules.destroy');
        });

        Route::get('/settlements', [SettlementController::class, 'index'])
            ->middleware('permission:settlements.view')
            ->name('settlements.index');
        Route::get('/settlements/{settlement}', [SettlementController::class, 'show'])
            ->middleware('permission:settlements.view')
            ->name('settlements.show');
        Route::middleware('permission:settlements.manage')->group(function () {
            Route::post('/settlements', [SettlementController::class, 'store'])->name('settlements.store');
            Route::patch('/settlements/{settlement}/process', [SettlementController::class, 'process'])->name('settlements.process');
        });

        // Site settings, public CMS/policy pages, and FAQs
        Route::middleware('permission:settings.manage')->group(function () {
            Route::get('/settings', [SystemSettingController::class, 'index'])->name('settings.index');
            Route::put('/settings', [SystemSettingController::class, 'upsert'])->name('settings.upsert');
            Route::post('/settings/logo', [SystemSettingController::class, 'uploadLogo'])->name('settings.logo.upload');

            Route::get('/public-pages', [PublicPageAdminController::class, 'index'])->name('public-pages.index');
            Route::get('/public-pages/{publicPage}', [PublicPageAdminController::class, 'show'])->name('public-pages.show');
            Route::post('/public-pages', [PublicPageAdminController::class, 'store'])->name('public-pages.store');
            Route::patch('/public-pages/{publicPage}', [PublicPageAdminController::class, 'update'])->name('public-pages.update');
            Route::delete('/public-pages/{publicPage}', [PublicPageAdminController::class, 'destroy'])->name('public-pages.destroy');

            Route::post('/public-pages/{publicPage}/faqs', [PublicPageAdminController::class, 'storeFaq'])->name('public-pages.faqs.store');
            Route::patch('/faqs/{faq}', [PublicPageAdminController::class, 'updateFaq'])->name('faqs.update');
            Route::delete('/faqs/{faq}', [PublicPageAdminController::class, 'destroyFaq'])->name('faqs.destroy');
        });

        // Menu-item moderation queue
        Route::middleware('permission:menu.moderate')->group(function () {
            Route::get('/menu-items/pending', [MenuModerationController::class, 'pending'])->name('menu-items.pending');
            Route::patch('/menu-items/{menuItem}/moderate', [MenuModerationController::class, 'moderate'])->name('menu-items.moderate');
        });
    });

/*
|--------------------------------------------------------------------------
| 6. Shared Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'account.active'])->group(function () {
    // Live delivery tracking (WebSocket polling fallback)
    Route::get('/tracking/{trackingCode}', [DeliveryLocationController::class, 'show'])->name('tracking.show');
    Route::get('/orders/{order}/tracking', [DeliveryLocationController::class, 'showByOrder'])->name('orders.tracking');

    // In-app notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notificationId}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Support tickets
    Route::get('/support-tickets', [SupportTicketController::class, 'index'])->name('support-tickets.index');
    Route::post('/support-tickets', [SupportTicketController::class, 'store'])->name('support-tickets.store');
    Route::post('/support-tickets/{supportTicket}/reply', [SupportTicketController::class, 'reply'])->name('support-tickets.reply');
    Route::patch('/support-tickets/{supportTicket}/status', [SupportTicketController::class, 'updateStatus'])
        ->name('support-tickets.status');

    // User profile & phone verification
    Route::post('/account/phone/otp', [AccountPhoneController::class, 'sendOtp'])
        ->middleware('throttle:5,1')
        ->name('account.phone.otp');
    Route::post('/account/phone/verify', [AccountPhoneController::class, 'verifyOtp'])
        ->middleware('throttle:10,1')
        ->name('account.phone.verify');

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->middleware('throttle:30,1')
        ->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])
        ->middleware('throttle:10,1')
        ->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->middleware('throttle:5,1')
        ->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| 7. Authentication Routes
|--------------------------------------------------------------------------
*/

require __DIR__.'/auth.php';
