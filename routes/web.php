<?php

use App\Http\Controllers\Admin\ApprovalController;
use App\Http\Controllers\Admin\AuditLogController;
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
use App\Http\Controllers\Customer\FavouriteController;
use App\Http\Controllers\Customer\OrderController;
use App\Http\Controllers\Customer\ReviewController;
use App\Http\Controllers\Delivery\DeliveryAvailabilityController;
use App\Http\Controllers\Delivery\DeliveryOrderController;
use App\Http\Controllers\Delivery\DeliveryRequestController;
use App\Http\Controllers\DeliveryLocationController;
use App\Http\Controllers\EarningsController;
use App\Http\Controllers\NearbyBranchController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\Restaurant\AddonGroupController;
use App\Http\Controllers\Restaurant\MenuCategoryController;
use App\Http\Controllers\Restaurant\MenuItemController;
use App\Http\Controllers\Restaurant\RestaurantBranchController;
use App\Http\Controllers\Restaurant\RestaurantOrderController;
use App\Http\Controllers\Restaurant\SubscriptionController;
use App\Http\Controllers\RestaurantController;
use App\Http\Controllers\SupportTicketController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public pages & directory endpoints
Route::get('/', function () {
    return view('pages.public.home');
})->name('home');

Route::get('/restaurants', function (Request $request, RestaurantController $controller) {
    if ($request->expectsJson()) {
        return $controller->index($request);
    }

    return view('pages.public.restaurants.index');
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

Route::get('/restaurants/{restaurant}/reviews', [ReviewController::class, 'indexByRestaurant'])->name('restaurants.reviews.index');
Route::get('/branches/{slug}/menu', BranchMenuController::class)->name('branches.menu');

Route::get('/settings/public', [SystemSettingController::class, 'publicIndex'])->name('settings.public');
Route::get('/pages', [PublicPageController::class, 'index'])->name('pages.index');
Route::get('/pages/{slug}', [PublicPageController::class, 'show'])->name('pages.show');

Route::get('/about-us', function (Request $request, PublicPageController $controller) {
    if ($request->expectsJson()) {
        return app()->call([$controller, 'about']);
    }

    return view('pages.public.about');
})->name('about');

Route::get('/contact-us', function (Request $request, PublicPageController $controller) {
    if ($request->expectsJson()) {
        return app()->call([$controller, 'contact']);
    }

    return view('pages.public.contact');
})->name('contact');

// Customer dashboard
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified', 'account.active'])->name('dashboard');

// Admin routes
Route::middleware(['auth', 'account.active', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', function () {
            return response()->json([
                'role' => 'admin',
                'message' => 'Admin dashboard endpoint ready.',
            ]);
        })->name('dashboard');

        // Approvals & Subscriptions
        Route::patch('/restaurants/{restaurant}/approval', [ApprovalController::class, 'updateRestaurant'])
            ->name('restaurants.approval');
        Route::patch('/branches/{branch}/approval', [ApprovalController::class, 'updateBranch'])
            ->name('branches.approval');
        Route::patch('/delivery-partners/{deliveryPartner}/verification', [ApprovalController::class, 'updateDeliveryPartner'])
            ->name('delivery-partners.verification');
        Route::patch('/subscriptions/{subscription}/status', [ApprovalController::class, 'updateSubscription'])
            ->name('subscriptions.status');

        // Order dispatch, delivery offers, payments, refunds
        Route::post('/orders/{order}/assign-delivery', [OrderDispatchController::class, 'assignDelivery'])
            ->name('orders.assign-delivery');
        Route::post('/orders/{order}/dispatch', [DeliveryRequestController::class, 'dispatchNearby'])
            ->name('orders.dispatch');
        Route::post('/orders/{order}/offer-delivery', [DeliveryRequestController::class, 'offer'])
            ->name('orders.offer-delivery');
        Route::patch('/payments/{payment}/status', [OrderDispatchController::class, 'updatePaymentStatus'])
            ->name('payments.status');
        Route::get('/refunds', [RefundController::class, 'index'])->name('refunds.index');
        Route::post('/payments/{payment}/refunds', [RefundController::class, 'store'])->name('refunds.store');
        Route::patch('/refunds/{refund}/process', [RefundController::class, 'process'])->name('refunds.process');

        // Vouchers
        Route::get('/vouchers', [VoucherController::class, 'index'])->name('vouchers.index');
        Route::post('/vouchers', [VoucherController::class, 'store'])->name('vouchers.store');
        Route::patch('/vouchers/{voucher}', [VoucherController::class, 'update'])->name('vouchers.update');
        Route::delete('/vouchers/{voucher}', [VoucherController::class, 'destroy'])->name('vouchers.destroy');

        // RBAC management & audit logs
        Route::get('/roles', [RoleManagementController::class, 'index'])->name('roles.index');
        Route::put('/roles/{role}/permissions', [RoleManagementController::class, 'syncPermissions'])->name('roles.permissions.sync');
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

        // Phase 3: Service zones, fee rules, settlements, system settings
        Route::get('/service-zones', [ServiceZoneController::class, 'index'])->name('service-zones.index');
        Route::post('/service-zones', [ServiceZoneController::class, 'store'])->name('service-zones.store');
        Route::post('/service-zones/{serviceZone}/fee-rules', [ServiceZoneController::class, 'storeFeeRule'])->name('service-zones.fee-rules.store');

        Route::get('/settlements', [SettlementController::class, 'index'])->name('settlements.index');
        Route::post('/settlements', [SettlementController::class, 'store'])->name('settlements.store');
        Route::patch('/settlements/{settlement}/process', [SettlementController::class, 'process'])->name('settlements.process');

        Route::middleware('permission:settings.manage')->group(function () {
            Route::get('/settings', [SystemSettingController::class, 'index'])->name('settings.index');
            Route::put('/settings', [SystemSettingController::class, 'upsert'])->name('settings.upsert');
            Route::post('/settings/logo', [SystemSettingController::class, 'uploadLogo'])->name('settings.logo.upload');

            Route::get('/public-pages', [PublicPageAdminController::class, 'index'])->name('public-pages.index');
            Route::post('/public-pages', [PublicPageAdminController::class, 'store'])->name('public-pages.store');
            Route::patch('/public-pages/{publicPage}', [PublicPageAdminController::class, 'update'])->name('public-pages.update');
            Route::delete('/public-pages/{publicPage}', [PublicPageAdminController::class, 'destroy'])->name('public-pages.destroy');

            Route::post('/public-pages/{publicPage}/faqs', [PublicPageAdminController::class, 'storeFaq'])->name('public-pages.faqs.store');
            Route::patch('/faqs/{faq}', [PublicPageAdminController::class, 'updateFaq'])->name('faqs.update');
            Route::delete('/faqs/{faq}', [PublicPageAdminController::class, 'destroyFaq'])->name('faqs.destroy');
        });
    });

// Restaurant routes
Route::middleware(['auth', 'account.active', 'role:restaurant'])
    ->prefix('restaurant')
    ->name('restaurant.')
    ->group(function () {
        Route::get('/dashboard', function () {
            return response()->json([
                'role' => 'restaurant',
                'approval_status' => auth()->user()?->restaurantProfile?->approval_status,
                'message' => 'Restaurant dashboard endpoint ready.',
            ]);
        })->name('dashboard');

        Route::get('/menu-categories', [MenuCategoryController::class, 'index'])->name('menu-categories.index');
        Route::post('/menu-categories', [MenuCategoryController::class, 'store'])->name('menu-categories.store');
        Route::patch('/menu-categories/{menuCategory}', [MenuCategoryController::class, 'update'])->name('menu-categories.update');
        Route::delete('/menu-categories/{menuCategory}', [MenuCategoryController::class, 'destroy'])->name('menu-categories.destroy');

        Route::get('/menu-items', [MenuItemController::class, 'index'])->name('menu-items.index');
        Route::post('/menu-items', [MenuItemController::class, 'store'])->name('menu-items.store');
        Route::patch('/menu-items/{menuItem}', [MenuItemController::class, 'update'])->name('menu-items.update');
        Route::delete('/menu-items/{menuItem}', [MenuItemController::class, 'destroy'])->name('menu-items.destroy');

        Route::get('/addon-groups', [AddonGroupController::class, 'index'])->name('addon-groups.index');
        Route::post('/addon-groups', [AddonGroupController::class, 'store'])->name('addon-groups.store');
        Route::post('/menu-items/{menuItem}/addon-groups/{addonGroup}', [AddonGroupController::class, 'attachToItem'])->name('menu-items.addon-groups.attach');

        Route::get('/branches', [RestaurantBranchController::class, 'index'])->name('branches.index');
        Route::post('/branches', [RestaurantBranchController::class, 'store'])->name('branches.store');
        Route::patch('/branches/{branch}/status', [RestaurantBranchController::class, 'updateStatus'])->name('branches.status');
        Route::put('/branches/{branch}/hours', [RestaurantBranchController::class, 'updateHours'])->name('branches.hours');
        Route::put('/branches/{branch}/menu-items/{menuItem}', [RestaurantBranchController::class, 'upsertMenuItemOverride'])->name('branches.menu-items.override');

        Route::get('/subscription-plans', [SubscriptionController::class, 'plans'])->name('subscription-plans.index');
        Route::get('/subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::post('/subscriptions', [SubscriptionController::class, 'subscribe'])->name('subscriptions.store');

        Route::get('/orders', [RestaurantOrderController::class, 'index'])->name('orders.index');
        Route::patch('/orders/{order}/status', [RestaurantOrderController::class, 'updateStatus'])->name('orders.status');

        Route::get('/earnings', [EarningsController::class, 'restaurant'])->name('earnings');
    });

// Delivery partner routes
Route::middleware(['auth', 'account.active', 'role:delivery_partner'])
    ->prefix('delivery')
    ->name('delivery.')
    ->group(function () {
        Route::get('/dashboard', function () {
            return response()->json([
                'role' => 'delivery_partner',
                'verification_status' => auth()->user()?->deliveryPartnerProfile?->verification_status,
                'message' => 'Delivery partner dashboard endpoint ready.',
            ]);
        })->name('dashboard');

        Route::patch('/availability', [DeliveryAvailabilityController::class, 'update'])->name('availability.update');
        Route::post('/location', [DeliveryLocationController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('location.store');

        Route::get('/requests', [DeliveryRequestController::class, 'index'])->name('requests.index');
        Route::patch('/requests/{deliveryRequest}/respond', [DeliveryRequestController::class, 'respond'])->name('requests.respond');

        Route::get('/deliveries', [DeliveryOrderController::class, 'index'])->name('deliveries.index');
        Route::patch('/deliveries/{delivery}/status', [DeliveryOrderController::class, 'updateStatus'])->name('deliveries.status');

        Route::get('/earnings', [EarningsController::class, 'deliveryPartner'])->name('earnings');
    });

// Customer cart & orders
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

Route::middleware(['auth', 'account.active', 'role:customer'])
    ->group(function () {
        Route::prefix('orders')->name('orders.')->group(function () {
            Route::get('/', [OrderController::class, 'index'])->name('index');
            Route::post('/', [OrderController::class, 'store'])->name('store');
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

// Shared authenticated routes (tracking, notifications, support, profile)
Route::middleware(['auth', 'account.active'])->group(function () {
    Route::get('/tracking/{trackingCode}', [DeliveryLocationController::class, 'show'])->name('tracking.show');
    Route::get('/orders/{order}/tracking', [DeliveryLocationController::class, 'showByOrder'])->name('orders.tracking');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notificationId}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    Route::get('/support-tickets', [SupportTicketController::class, 'index'])->name('support-tickets.index');
    Route::post('/support-tickets', [SupportTicketController::class, 'store'])->name('support-tickets.store');
    Route::post('/support-tickets/{supportTicket}/reply', [SupportTicketController::class, 'reply'])->name('support-tickets.reply');
    Route::patch('/support-tickets/{supportTicket}/status', [SupportTicketController::class, 'updateStatus'])->name('support-tickets.status');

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

require __DIR__.'/auth.php';
