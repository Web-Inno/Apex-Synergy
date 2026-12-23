<?php

use App\Http\Controllers\AccountPhoneController;
use App\Http\Controllers\Admin\AdminListController;
use App\Http\Controllers\Admin\AdminStaffController;
use App\Http\Controllers\Admin\AiOperationsController;
use App\Http\Controllers\Admin\ApprovalController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BulkActionController;
use App\Http\Controllers\Admin\CodRemittanceController as AdminCodRemittanceController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeliveryMonitorController;
use App\Http\Controllers\Admin\FinancialReportController;
use App\Http\Controllers\Admin\Growth\AdvertisementAdminController;
use App\Http\Controllers\Admin\Growth\AdvertisementInvoiceController;
use App\Http\Controllers\Admin\Growth\AdvertisingPackageController;
use App\Http\Controllers\Admin\Growth\AdvertisingPlacementController;
use App\Http\Controllers\Admin\Growth\BusinessPartnerController;
use App\Http\Controllers\Admin\Growth\CampaignAdminController;
use App\Http\Controllers\Admin\Growth\CollaborationAdminController;
use App\Http\Controllers\Admin\Growth\GrowthAnalyticsController;
use App\Http\Controllers\Admin\Growth\SponsorshipAdminController;
use App\Http\Controllers\Admin\Growth\SponsorshipInvoiceController;
use App\Http\Controllers\Admin\Growth\SponsorshipPackageController;
use App\Http\Controllers\Admin\LocationManagementController;
use App\Http\Controllers\Admin\MenuModerationController;
use App\Http\Controllers\Admin\OrderDispatchController;
use App\Http\Controllers\Admin\PayoutAccountAdminController;
use App\Http\Controllers\Admin\PublicPageAdminController;
use App\Http\Controllers\Admin\RefundController;
use App\Http\Controllers\Admin\RoleManagementController;
use App\Http\Controllers\Admin\ServiceZoneController;
use App\Http\Controllers\Admin\SettlementController;
use App\Http\Controllers\Admin\SettlementManagementController;
use App\Http\Controllers\Admin\SubscriptionInvoiceController as AdminSubscriptionInvoiceController;
use App\Http\Controllers\Admin\SubscriptionPlanController as AdminSubscriptionPlanController;
use App\Http\Controllers\Admin\SystemSettingController;
use App\Http\Controllers\Admin\TaxManagementController;
use App\Http\Controllers\Admin\VoucherController;
use App\Http\Controllers\AiAssistantController;
use App\Http\Controllers\BranchMenuController;
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\CustomerAddressController;
use App\Http\Controllers\Customer\CustomerPageController;
use App\Http\Controllers\Customer\CustomerRefundController;
use App\Http\Controllers\Customer\FavouriteController;
use App\Http\Controllers\Customer\OrderController;
use App\Http\Controllers\Customer\OrderPhoneVerificationController;
use App\Http\Controllers\Customer\ReviewController;
use App\Http\Controllers\Customer\VoucherWalletController;
use App\Http\Controllers\Delivery\CodRemittanceController as DeliveryCodRemittanceController;
use App\Http\Controllers\Delivery\DeliveryAvailabilityController;
use App\Http\Controllers\Delivery\DeliveryOrderController;
use App\Http\Controllers\Delivery\DeliveryPageController;
use App\Http\Controllers\Delivery\DeliveryRequestController;
use App\Http\Controllers\Delivery\RiderPayoutController;
use App\Http\Controllers\DeliveryLocationController;
use App\Http\Controllers\EarningsController;
use App\Http\Controllers\GeocodingController;
use App\Http\Controllers\GrowthHub\AdminGrowthDisplayController;
use App\Http\Controllers\GrowthHub\AdminProposalController;
use App\Http\Controllers\GrowthHub\PublicProposalController;
use App\Http\Controllers\GrowthHub\RestaurantProposalController;
use App\Http\Controllers\MmpayCollectionController;
use App\Http\Controllers\MmpayController;
use App\Http\Controllers\NearbyBranchController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\NrcController;
use App\Http\Controllers\PartnerSettlementController;
use App\Http\Controllers\PayoutAccountController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public\AdvertisementTrackingController;
use App\Http\Controllers\Public\PublicGrowthController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\Restaurant\AddonGroupController;
use App\Http\Controllers\Restaurant\ContentPolicyController;
use App\Http\Controllers\Restaurant\CoverageController;
use App\Http\Controllers\Restaurant\Growth\RestaurantGrowthController;
use App\Http\Controllers\Restaurant\MenuCategoryController;
use App\Http\Controllers\Restaurant\MenuItemController;
use App\Http\Controllers\Restaurant\RestaurantBranchController;
use App\Http\Controllers\Restaurant\RestaurantOrderController;
use App\Http\Controllers\Restaurant\RestaurantPageController;
use App\Http\Controllers\Restaurant\RestaurantProfileMediaController;
use App\Http\Controllers\Restaurant\RestaurantVoucherController;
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
Route::get('/location/geocode/search', [GeocodingController::class, 'search'])
    ->middleware('throttle:30,1')
    ->name('location.geocode.search');
Route::get('/location/geocode/reverse', [GeocodingController::class, 'reverse'])
    ->middleware('throttle:30,1')
    ->name('location.geocode.reverse');
Route::get('/offers', [PublicGrowthController::class, 'offers'])->name('offers.index');
Route::get('/growth-proposals/submit', [PublicProposalController::class, 'create'])->name('growth-proposals.create');
Route::post('/growth-proposals', [PublicProposalController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('growth-proposals.store');
Route::get('/growth-proposals/track/{token}', [PublicProposalController::class, 'track'])
    ->middleware('throttle:30,1')
    ->name('growth-proposals.track');
Route::post('/growth-proposals/track/{token}/revision', [PublicProposalController::class, 'submitRevision'])
    ->middleware('throttle:10,1')
    ->name('growth-proposals.track.revision');
Route::get('/campaigns/{code}', [PublicGrowthController::class, 'campaignShow'])->name('campaigns.show');
Route::post('/ads/{advertisement}/track', [AdvertisementTrackingController::class, 'track'])
    ->middleware('throttle:60,1')
    ->name('ads.track');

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

Route::get('/cookie-policy', function (Request $request, PublicPageController $controller, SiteSettingsService $settingsService) {
    $data = $controller->policyData(
        'cookie-policy',
        'cookie-policy',
        'Cookie Policy',
        'Demo cookie policy placeholder. Replace with reviewed legal text before production launch.',
        $settingsService
    );

    if ($request->expectsJson()) {
        return response()->json($data);
    }

    return view('pages.public.cookie-policy', $data);
})->name('cookie-policy');
// HuHu AI Customer Assistant (Guest + Authenticated Customer; strict server-side auth & rate limits)
Route::prefix('ai')->name('ai.')->group(function () {
    Route::get('/history', [AiAssistantController::class, 'history'])->name('history');
    Route::post('/chat', [AiAssistantController::class, 'chat'])
        ->middleware('throttle:ai-assistant')
        ->name('chat');
    Route::delete('/history', [AiAssistantController::class, 'clearHistory'])->name('history.clear');

    Route::middleware(['auth', 'account.active'])->group(function () {
        Route::post('/actions/cart/prepare', [AiAssistantController::class, 'prepareCartAction'])
            ->middleware(['role:customer', 'throttle:ai-assistant'])
            ->name('actions.cart.prepare');
        Route::post('/actions/confirm', [AiAssistantController::class, 'confirmAction'])
            ->middleware('throttle:30,1')
            ->name('actions.confirm');
    });
});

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

        Route::get('/refunds', [CustomerRefundController::class, 'index'])->name('refunds.index');
        Route::post('/refunds', [CustomerRefundController::class, 'storeRefund'])->name('refunds.store');
        Route::patch('/refunds/{refund}/destination', [CustomerRefundController::class, 'updateRefundDestination'])->name('refunds.destination');
        Route::post('/refund-destinations', [CustomerRefundController::class, 'storeDestination'])->name('refund-destinations.store');
        Route::get('/refund-destinations/{destination}/qr', [CustomerRefundController::class, 'qrImage'])->name('refund-destinations.qr');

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
            Route::post('/delivery-fee-preview', [OrderController::class, 'previewDeliveryFee'])
                ->middleware('throttle:60,1')
                ->name('delivery-fee-preview');
            Route::post('/quote-preview', [OrderController::class, 'previewQuote'])
                ->middleware('throttle:60,1')
                ->name('quote-preview');
            Route::post('/voucher-preview', [OrderController::class, 'previewVoucher'])
                ->middleware('throttle:30,1')
                ->name('voucher-preview');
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

        Route::post('/payments/mmpay/create', [MmpayController::class, 'createPayment'])
            ->name('mmpay.create');
        Route::get('/payments/mmpay/{gatewayOrderId}/status', [MmpayController::class, 'status'])
            ->name('mmpay.status');

        Route::prefix('addresses')->name('addresses.')->group(function () {
            Route::get('/', [CustomerAddressController::class, 'index'])->name('index');
            Route::post('/', [CustomerAddressController::class, 'store'])->name('store');
            Route::patch('/{address}', [CustomerAddressController::class, 'update'])->name('update');
            Route::patch('/{address}/default', [CustomerAddressController::class, 'setDefault'])->name('default');
            Route::delete('/{address}', [CustomerAddressController::class, 'destroy'])->name('destroy');
        });

        Route::get('/favourites', [FavouriteController::class, 'index'])->name('favourites.index');
        Route::post('/favourites/{restaurant}/toggle', [FavouriteController::class, 'toggle'])->name('favourites.toggle');

        // Customer voucher wallet & claiming
        Route::get('/customer/vouchers', [VoucherWalletController::class, 'index'])->name('customer.vouchers.index');
        Route::post('/customer/vouchers/claim', [VoucherWalletController::class, 'claim'])
            ->middleware('throttle:30,1')
            ->name('customer.vouchers.claim');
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

        Route::get('/vouchers', [RestaurantPageController::class, 'vouchersIndex'])->name('vouchers.index');
        Route::get('/vouchers/{voucher}/print', [RestaurantVoucherController::class, 'printView'])
            ->whereNumber('voucher')
            ->name('vouchers.print');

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

        // Store profile media (logo & cover banner)
        Route::post('/profile/media', [RestaurantProfileMediaController::class, 'update'])
            ->name('profile.media.update');

        // Subscriptions, incoming orders, and earnings
        Route::get('/subscription-plans', [SubscriptionController::class, 'plans'])->name('subscription-plans.index');
        Route::get('/subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::post('/subscriptions', [SubscriptionController::class, 'subscribe'])->name('subscriptions.store');
        Route::get('/subscription-invoices', [SubscriptionController::class, 'invoices'])->name('subscription-invoices.index');
        Route::post('/subscription-invoices/{invoice}/mmqr', [MmpayCollectionController::class, 'initiateRestaurantSubscriptionInvoice'])
            ->middleware('throttle:30,1')
            ->name('subscription-invoices.mmqr');

        Route::get('/orders', [RestaurantOrderController::class, 'index'])->name('orders.index');
        Route::get('/proposals', [RestaurantProposalController::class, 'index'])->name('proposals.index');
        Route::post('/proposals', [RestaurantProposalController::class, 'store'])->name('proposals.store');
        Route::get('/proposals/{proposal}', [RestaurantProposalController::class, 'show'])->name('proposals.show');
        Route::post('/proposals/{proposal}/revision', [RestaurantProposalController::class, 'submitRevision'])->name('proposals.revision');
        Route::get('/proposals/{proposal}/documents/{document}', [RestaurantProposalController::class, 'downloadDocument'])->name('proposals.documents.download');
        Route::patch('/orders/{order}/status', [RestaurantOrderController::class, 'updateStatus'])->name('orders.status');

        // Restaurant-funded vouchers (branded printable coupons)
        Route::get('/vouchers', [RestaurantVoucherController::class, 'index'])->name('vouchers.index');
        Route::post('/vouchers', [RestaurantVoucherController::class, 'store'])->name('vouchers.store');
        Route::patch('/vouchers/{voucher}', [RestaurantVoucherController::class, 'update'])
            ->whereNumber('voucher')
            ->name('vouchers.update');
        Route::delete('/vouchers/{voucher}', [RestaurantVoucherController::class, 'destroy'])
            ->whereNumber('voucher')
            ->name('vouchers.destroy');

        Route::get('/earnings', [EarningsController::class, 'restaurant'])->name('earnings');
        Route::get('/settlements', [PartnerSettlementController::class, 'restaurant'])->name('settlements.index');
        Route::patch('/settlements/preference', [PartnerSettlementController::class, 'updateRestaurantPreference'])->name('settlements.preference');
        Route::get('/payout-accounts', [PayoutAccountController::class, 'index'])->name('payout-accounts.index');
        Route::post('/payout-accounts', [PayoutAccountController::class, 'store'])->name('payout-accounts.store');
        Route::patch('/payout-accounts/{payoutAccount}', [PayoutAccountController::class, 'update'])->name('payout-accounts.update');
        Route::patch('/payout-accounts/{payoutAccount}/default', [PayoutAccountController::class, 'setDefault'])->name('payout-accounts.default');
        Route::get('/payout-accounts/{payoutAccount}/qr', [PayoutAccountController::class, 'qrImage'])->name('payout-accounts.qr');
        Route::get('/coverage', [CoverageController::class, 'show'])->name('coverage.show');

        // Business Growth (Restaurant)
        Route::prefix('growth')->name('growth.')->group(function () {
            Route::get('/overview', [RestaurantGrowthController::class, 'overview'])->name('overview');
            Route::post('/advertisements', [RestaurantGrowthController::class, 'storeAdvertisement'])->name('advertisements.store');
            Route::post('/collaboration-proposals', [RestaurantGrowthController::class, 'submitProposal'])->name('collaboration-proposals.store');
            Route::patch('/collaboration-participants/{participant}/respond', [RestaurantGrowthController::class, 'respondInvitation'])->name('collaboration-participants.respond');
            Route::post('/collaboration-agreements/{agreement}/accept', [RestaurantGrowthController::class, 'acceptAgreement'])->name('collaboration-agreements.accept');
            Route::post('/sponsorships', [RestaurantGrowthController::class, 'storeSponsorship'])->name('sponsorships.store');
            Route::patch('/campaigns/{campaign}/respond', [RestaurantGrowthController::class, 'respondCampaign'])->name('campaigns.respond');
        });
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
        Route::get('/service-zones', [DeliveryRequestController::class, 'serviceZones'])->name('service-zones.index');

        Route::get('/deliveries', [DeliveryOrderController::class, 'index'])->name('deliveries.index');
        Route::patch('/deliveries/{delivery}/status', [DeliveryOrderController::class, 'updateStatus'])->name('deliveries.status');

        Route::get('/earnings', [EarningsController::class, 'deliveryPartner'])->name('earnings');
        Route::get('/settlements', [PartnerSettlementController::class, 'deliveryPartner'])->name('settlements.index');
        Route::patch('/settlements/preference', [PartnerSettlementController::class, 'updateDeliveryPartnerPreference'])->name('settlements.preference');
        Route::get('/payout-accounts', [PayoutAccountController::class, 'index'])->name('payout-accounts.index');
        Route::post('/payout-accounts', [PayoutAccountController::class, 'store'])->name('payout-accounts.store');
        Route::patch('/payout-accounts/{payoutAccount}', [PayoutAccountController::class, 'update'])->name('payout-accounts.update');
        Route::patch('/payout-accounts/{payoutAccount}/default', [PayoutAccountController::class, 'setDefault'])->name('payout-accounts.default');
        Route::get('/payout-accounts/{payoutAccount}/qr', [PayoutAccountController::class, 'qrImage'])->name('payout-accounts.qr');
        Route::get('/payout-details', [RiderPayoutController::class, 'details'])->name('payout-details.show');
        Route::put('/payout-details', [RiderPayoutController::class, 'updateDetails'])->name('payout-details.update');
        Route::get('/payout-details/qr', [RiderPayoutController::class, 'qr'])->name('payout-details.qr');
        Route::get('/payout-history', [RiderPayoutController::class, 'history'])->name('payout-history.index');
        Route::get('/payout-history/{settlement}/receipt', [RiderPayoutController::class, 'receipt'])->name('payout-history.receipt');
        Route::get('/cod-remittances', [DeliveryCodRemittanceController::class, 'index'])->name('cod-remittances.index');
        Route::post('/cod-remittances/{remittance}/submit', [DeliveryCodRemittanceController::class, 'submit'])->name('cod-remittances.submit');
        Route::post('/cod-remittances/{remittance}/mmqr', [MmpayCollectionController::class, 'initiateRiderCodRemittance'])
            ->middleware('throttle:30,1')
            ->name('cod-remittances.mmqr');
    });

/*
|--------------------------------------------------------------------------
| 5. Admin Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'account.active', 'admin.staff'])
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
        Route::get('/restaurants/{restaurant}', [AdminListController::class, 'showRestaurant'])
            ->whereNumber('restaurant')
            ->middleware('permission:restaurants.view')
            ->name('restaurants.show');
        Route::get('/restaurants/{restaurant}/documents/{type}', [AdminListController::class, 'restaurantDocument'])
            ->whereNumber('restaurant')
            ->whereIn('type', ['nrc_front', 'nrc_back', 'business_document'])
            ->middleware('permission:restaurants.view')
            ->name('restaurants.document');
        Route::get('/branches', [AdminListController::class, 'branches'])
            ->middleware('permission:branches.view')
            ->name('branches.index');
        Route::get('/branches/{branch}', [AdminListController::class, 'showBranch'])
            ->whereNumber('branch')
            ->middleware('permission:branches.view')
            ->name('branches.show');
        Route::get('/branches/{branch}/documents/{type}', [AdminListController::class, 'branchDocument'])
            ->whereNumber('branch')
            ->whereIn('type', ['business_document'])
            ->middleware('permission:branches.view')
            ->name('branches.document');
        Route::get('/delivery-partners', [AdminListController::class, 'deliveryPartners'])
            ->middleware('permission:delivery_partners.view')
            ->name('delivery-partners.index');
        Route::get('/delivery-partners/{deliveryPartner}', [AdminListController::class, 'showDeliveryPartner'])
            ->whereNumber('deliveryPartner')
            ->middleware('permission:delivery_partners.view')
            ->name('delivery-partners.show');
        Route::get('/delivery-partners/{deliveryPartner}/documents/{type}', [AdminListController::class, 'deliveryPartnerDocument'])
            ->whereNumber('deliveryPartner')
            ->whereIn('type', ['nrc_front', 'nrc_back', 'identity_document', 'license_document'])
            ->middleware('permission:delivery_partners.view')
            ->name('delivery-partners.document');
        Route::get('/subscriptions', [AdminListController::class, 'subscriptions'])
            ->middleware('permission:subscriptions.view')
            ->name('subscriptions.index');
        Route::get('/subscriptions/{subscription}', [AdminListController::class, 'showSubscription'])
            ->whereNumber('subscription')
            ->middleware('permission:subscriptions.view')
            ->name('subscriptions.show');
        Route::get('/orders', [AdminListController::class, 'orders'])
            ->middleware('permission:orders.view')
            ->name('orders.index');
        Route::get('/orders/export', [AdminListController::class, 'exportOrders'])
            ->middleware('permission:orders.view')
            ->name('orders.export');
        Route::get('/orders/{order}', [AdminListController::class, 'showOrder'])
            ->whereNumber('order')
            ->middleware('permission:orders.view')
            ->name('orders.show');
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

        // Safe bulk actions
        Route::post('/restaurants/bulk', [BulkActionController::class, 'restaurants'])
            ->middleware('permission:restaurants.approve')
            ->name('restaurants.bulk');
        Route::post('/branches/bulk', [BulkActionController::class, 'branches'])
            ->middleware('permission:branches.approve')
            ->name('branches.bulk');
        Route::post('/delivery-partners/bulk', [BulkActionController::class, 'deliveryPartners'])
            ->middleware('permission:delivery_partners.verify')
            ->name('delivery-partners.bulk');
        Route::post('/subscriptions/bulk', [BulkActionController::class, 'subscriptions'])
            ->middleware('permission:subscriptions.manage')
            ->name('subscriptions.bulk');
        Route::post('/orders/bulk', [BulkActionController::class, 'orders'])
            ->middleware('permission:orders.cancel')
            ->name('orders.bulk');
        Route::get('/subscriptions/eligibility', [ApprovalController::class, 'subscriptionOverview'])
            ->middleware('permission:subscriptions.view')
            ->name('subscriptions.eligibility');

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
        Route::get('/payments/{payment}/receipt', [OrderDispatchController::class, 'paymentReceipt'])
            ->middleware('permission:payments.view')
            ->name('payments.receipt');
        Route::get('/cod-remittances', [AdminCodRemittanceController::class, 'index'])
            ->middleware('permission:payments.view')
            ->name('cod-remittances.index');
        Route::patch('/cod-remittances/{remittance}/verify', [AdminCodRemittanceController::class, 'verify'])
            ->middleware('permission:payments.manage')
            ->name('cod-remittances.verify');
        Route::get('/refunds', [RefundController::class, 'index'])
            ->middleware('permission:payments.view')
            ->name('refunds.index');
        Route::get('/refunds/export', [RefundController::class, 'export'])
            ->middleware('permission:payments.view')
            ->name('refunds.export');
        Route::get('/refunds/{refund}/qr', [RefundController::class, 'destinationQr'])
            ->middleware('permission:payments.view')
            ->name('refunds.qr');
        Route::get('/refunds/{refund}/receipt', [RefundController::class, 'transferReceipt'])
            ->middleware('permission:payments.view')
            ->name('refunds.receipt');
        Route::post('/payments/{payment}/refunds', [RefundController::class, 'store'])
            ->middleware('permission:payments.refund')
            ->name('refunds.store');
        Route::patch('/refunds/{refund}/process', [RefundController::class, 'process'])
            ->middleware('permission:payments.refund')
            ->name('refunds.process');

        // Promotional vouchers
        Route::middleware('permission:vouchers.manage')->group(function () {
            Route::get('/vouchers', [VoucherController::class, 'index'])->name('vouchers.index');
            Route::get('/vouchers/{voucher}/claims', [VoucherController::class, 'claims'])->name('vouchers.claims');
            Route::post('/vouchers', [VoucherController::class, 'store'])->name('vouchers.store');
            Route::patch('/vouchers/{voucher}', [VoucherController::class, 'update'])->name('vouchers.update');
            Route::delete('/vouchers/{voucher}', [VoucherController::class, 'destroy'])->name('vouchers.destroy');
        });

        // RBAC management & audit logs
        Route::middleware('permission:roles.manage')->group(function () {
            Route::get('/roles', [RoleManagementController::class, 'index'])->name('roles.index');
            Route::post('/roles', [RoleManagementController::class, 'store'])->name('roles.store');
            Route::put('/roles/{role}/permissions', [RoleManagementController::class, 'syncPermissions'])->name('roles.permissions.sync');

            Route::get('/staff', [AdminStaffController::class, 'index'])->name('staff.index');
            Route::post('/staff', [AdminStaffController::class, 'store'])->name('staff.store');
            Route::patch('/staff/{user}/role', [AdminStaffController::class, 'updateRole'])->name('staff.role.update');
            Route::patch('/staff/{user}/status', [AdminStaffController::class, 'updateStatus'])->name('staff.status.update');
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
        Route::get('/settlements/export', [SettlementController::class, 'export'])
            ->middleware('permission:settlements.view')
            ->name('settlements.export');
        Route::get('/settlements/recipients/search', [SettlementController::class, 'recipients'])
            ->middleware('permission:settlements.manage')
            ->name('settlements.recipients.search');
        Route::get('/settlements/{settlement}', [SettlementController::class, 'show'])
            ->middleware('permission:settlements.view')
            ->name('settlements.show');
        Route::middleware('permission:settlements.manage')->group(function () {
            Route::post('/settlements', [SettlementController::class, 'store'])->name('settlements.store');
            Route::post('/settlements/generate-weekly-restaurants', [SettlementController::class, 'generateWeeklyRestaurants'])
                ->name('settlements.generate-weekly-restaurants');
            Route::post('/settlements/generate-monthly-riders', [SettlementController::class, 'generateMonthlyRiders'])
                ->name('settlements.generate-monthly-riders');
            Route::patch('/settlements/{settlement}/process', [SettlementController::class, 'process'])->name('settlements.process');
            Route::get('/settlements/{settlement}/payout-accounts', [SettlementController::class, 'approvedPayoutAccounts'])->name('settlements.payout-accounts');
            Route::get('/settlements/{settlement}/receipt', [SettlementController::class, 'transferReceipt'])->name('settlements.receipt');

            Route::get('/settlement-settings', [SettlementManagementController::class, 'settings'])->name('settlement-settings.index');
            Route::patch('/settlement-settings/{setting}', [SettlementManagementController::class, 'updateSetting'])->name('settlement-settings.update');
            Route::get('/settlements-preview', [SettlementManagementController::class, 'preview'])->name('settlements.preview');
            Route::post('/settlements/generate-cycle', [SettlementManagementController::class, 'generateCycle'])->name('settlements.generate-cycle');
            Route::post('/settlements/{settlement}/approve', [SettlementManagementController::class, 'approve'])->name('settlements.approve');
            Route::post('/settlements/{settlement}/start-processing', [SettlementManagementController::class, 'startProcessing'])->name('settlements.start-processing');
            Route::post('/settlements/{settlement}/confirm-paid', [SettlementManagementController::class, 'confirmPaid'])->name('settlements.confirm-paid');
            Route::post('/settlements/{settlement}/mark-failed', [SettlementManagementController::class, 'markFailed'])->name('settlements.mark-failed');
            Route::get('/settlements-reconciliation', [SettlementManagementController::class, 'reconciliation'])->name('settlements.reconciliation');
            Route::post('/settlements/{settlement}/receipt', [SettlementController::class, 'uploadReceipt'])->name('settlements.receipt');
        });

        // Payout account verification (admin)
        Route::get('/payout-accounts', [PayoutAccountAdminController::class, 'index'])
            ->middleware('permission:settlements.view')
            ->name('payout-accounts.index');
        Route::get('/payout-accounts/{payoutAccount}/qr', [PayoutAccountAdminController::class, 'qrImage'])
            ->middleware('permission:settlements.view')
            ->name('payout-accounts.qr');
        Route::patch('/payout-accounts/{payoutAccount}/verify', [PayoutAccountAdminController::class, 'verify'])
            ->middleware('permission:settlements.manage')
            ->name('payout-accounts.verify');

        // Subscription plans & invoices
        Route::get('/subscription-plans', [AdminSubscriptionPlanController::class, 'index'])
            ->middleware('permission:restaurants.approve')
            ->name('subscription-plans.index');
        Route::post('/subscription-plans', [AdminSubscriptionPlanController::class, 'store'])
            ->middleware('permission:restaurants.approve')
            ->name('subscription-plans.store');
        Route::patch('/subscription-plans/{plan}', [AdminSubscriptionPlanController::class, 'update'])
            ->middleware('permission:restaurants.approve')
            ->name('subscription-plans.update');
        Route::get('/subscription-invoices', [AdminSubscriptionInvoiceController::class, 'index'])
            ->middleware('permission:payments.view')
            ->name('subscription-invoices.index');
        Route::get('/subscription-invoices/export', [AdminSubscriptionInvoiceController::class, 'export'])
            ->middleware('permission:payments.view')
            ->name('subscription-invoices.export');
        Route::patch('/subscription-invoices/{invoice}/pay', [AdminSubscriptionInvoiceController::class, 'markPaid'])
            ->middleware('permission:payments.manage')
            ->name('subscription-invoices.pay');
        Route::post('/mmpay/collections', [MmpayCollectionController::class, 'initiateAdminCollection'])
            ->middleware('throttle:30,1')
            ->name('mmpay.collections.initiate');

        // Financial reports, ledger & restaurant commission overrides
        Route::get('/finance/summary', [FinancialReportController::class, 'summary'])
            ->middleware('permission:reports.view')
            ->name('finance.summary');
        Route::get('/finance/summary/export', [FinancialReportController::class, 'exportSummary'])
            ->middleware('permission:reports.view')
            ->name('finance.summary.export');
        Route::get('/finance/ledger', [FinancialReportController::class, 'ledger'])
            ->middleware('permission:reports.view')
            ->name('finance.ledger');
        Route::get('/finance/ledger/export', [FinancialReportController::class, 'exportLedger'])
            ->middleware('permission:reports.view')
            ->name('finance.ledger.export');
        Route::get('/finance/reconciliation', [FinancialReportController::class, 'reconciliation'])
            ->middleware('permission:reports.view')
            ->name('finance.reconciliation');

        // Tax Configuration & Remittance Reconciliation
        Route::get('/tax-rules', [TaxManagementController::class, 'index'])
            ->middleware('permission:settings.manage')
            ->name('tax-rules.index');
        Route::post('/tax-rules', [TaxManagementController::class, 'store'])
            ->middleware('permission:settings.manage')
            ->name('tax-rules.store');
        Route::patch('/tax-rules/{taxRule}', [TaxManagementController::class, 'update'])
            ->middleware('permission:settings.manage')
            ->name('tax-rules.update');
        Route::get('/tax/summary', [TaxManagementController::class, 'summary'])
            ->middleware('permission:reports.view')
            ->name('tax.summary');
        Route::get('/tax/export', [TaxManagementController::class, 'export'])
            ->middleware('permission:reports.view')
            ->name('tax.export');
        Route::post('/tax/remittances', [TaxManagementController::class, 'remit'])
            ->middleware('permission:settlements.manage')
            ->name('tax.remittances.store');
        Route::patch('/restaurants/{restaurant}/commission-override', [FinancialReportController::class, 'updateCommissionOverride'])
            ->middleware('permission:restaurants.approve')
            ->name('restaurants.commission-override');

        // Location & Delivery Coverage Management
        Route::patch('/branches/{branch}/verify-location', [LocationManagementController::class, 'verifyBranchLocation'])
            ->middleware('permission:branches.approve')
            ->name('branches.verify-location');
        Route::put('/branches/{branch}/service-area', [LocationManagementController::class, 'upsertServiceArea'])
            ->middleware('permission:branches.approve')
            ->name('branches.service-area');
        Route::put('/branches/{branch}/delivery-zones', [LocationManagementController::class, 'syncBranchZones'])
            ->middleware('permission:branches.approve')
            ->name('branches.delivery-zones');
        Route::put('/delivery-partners/{deliveryPartner}/delivery-zones', [LocationManagementController::class, 'syncRiderZones'])
            ->middleware('permission:service_zones.manage')
            ->name('delivery-partners.delivery-zones');
        Route::get('/location/analytics', [LocationManagementController::class, 'areaAnalytics'])
            ->middleware('permission:reports.view')
            ->name('location.analytics');

        // Business Growth: Advertisements
        Route::prefix('growth')->name('growth.')->group(function () {
            Route::get('/analytics', [GrowthAnalyticsController::class, 'overview'])
                ->middleware('permission:advertisements.view_reports')
                ->name('analytics');
            Route::get('/advertising-packages', [AdvertisingPackageController::class, 'index'])
                ->middleware('permission:advertisements.view')
                ->name('advertising-packages.index');
            Route::post('/advertising-packages', [AdvertisingPackageController::class, 'store'])
                ->middleware('permission:advertisements.manage_packages')
                ->name('advertising-packages.store');
            Route::patch('/advertising-packages/{package}', [AdvertisingPackageController::class, 'update'])
                ->middleware('permission:advertisements.manage_packages')
                ->name('advertising-packages.update');

            Route::get('/advertising-placements', [AdvertisingPlacementController::class, 'index'])
                ->middleware('permission:advertisements.view')
                ->name('advertising-placements.index');
            Route::post('/advertising-placements', [AdvertisingPlacementController::class, 'store'])
                ->middleware('permission:advertisements.manage_placements')
                ->name('advertising-placements.store');
            Route::patch('/advertising-placements/{placement}', [AdvertisingPlacementController::class, 'update'])
                ->middleware('permission:advertisements.manage_placements')
                ->name('advertising-placements.update');

            Route::get('/advertisements', [AdvertisementAdminController::class, 'index'])
                ->middleware('permission:advertisements.view')
                ->name('advertisements.index');
            Route::post('/advertisements', [AdvertisementAdminController::class, 'store'])
                ->middleware('permission:advertisements.create')
                ->name('advertisements.store');
            Route::patch('/advertisements/{advertisement}/review', [AdvertisementAdminController::class, 'review'])
                ->middleware('permission:advertisements.approve')
                ->name('advertisements.review');

            // Growth Hub Proposals & Public Displays (manual agreement workflow, no MMQR)
            Route::get('/proposals', [AdminProposalController::class, 'index'])->name('proposals.index');
            Route::get('/proposals/{proposal}', [AdminProposalController::class, 'show'])->name('proposals.show');
            Route::patch('/proposals/{proposal}/review', [AdminProposalController::class, 'review'])->name('proposals.review');
            Route::post('/proposals/{proposal}/confirm-agreement', [AdminProposalController::class, 'confirmAgreement'])->name('proposals.confirm-agreement');
            Route::get('/proposals/{proposal}/documents/{document}', [AdminProposalController::class, 'downloadDocument'])->name('proposals.documents.download');
            Route::post('/proposals/{proposal}/tracking-token', [AdminProposalController::class, 'reissueTrackingToken'])->name('proposals.tracking-token');

            Route::get('/displays', [AdminGrowthDisplayController::class, 'index'])->name('displays.index');
            Route::post('/displays', [AdminGrowthDisplayController::class, 'store'])->name('displays.store');
            Route::patch('/displays/{display}', [AdminGrowthDisplayController::class, 'update'])->name('displays.update');
            Route::patch('/displays/{display}/toggle', [AdminGrowthDisplayController::class, 'toggle'])->name('displays.toggle');
            Route::post('/advertisements/bulk', [BulkActionController::class, 'advertisements'])
                ->middleware('permission:advertisements.view')
                ->name('advertisements.bulk');

            Route::get('/advertisement-invoices', [AdvertisementInvoiceController::class, 'index'])
                ->middleware('permission:advertisements.manage_billing')
                ->name('advertisement-invoices.index');
            Route::patch('/advertisement-invoices/{invoice}/pay', [AdvertisementInvoiceController::class, 'markPaid'])
                ->middleware('permission:advertisements.manage_billing')
                ->name('advertisement-invoices.pay');

            // Collaborations & External Business Partners
            Route::get('/business-partners', [BusinessPartnerController::class, 'index'])
                ->middleware('permission:collaborations.view')
                ->name('business-partners.index');
            Route::post('/business-partners', [BusinessPartnerController::class, 'store'])
                ->middleware('permission:collaborations.manage_participants')
                ->name('business-partners.store');
            Route::patch('/business-partners/{partner}', [BusinessPartnerController::class, 'update'])
                ->middleware('permission:collaborations.manage_participants')
                ->name('business-partners.update');

            Route::get('/collaborations', [CollaborationAdminController::class, 'index'])
                ->middleware('permission:collaborations.view')
                ->name('collaborations.index');
            Route::post('/collaborations', [CollaborationAdminController::class, 'store'])
                ->middleware('permission:collaborations.create')
                ->name('collaborations.store');
            Route::post('/collaborations/{collaboration}/agreements', [CollaborationAdminController::class, 'publishAgreementVersion'])
                ->middleware('permission:collaborations.manage_agreements')
                ->name('collaborations.agreements.publish');
            Route::patch('/collaborations/{collaboration}/activate', [CollaborationAdminController::class, 'activate'])
                ->middleware('permission:collaborations.approve')
                ->name('collaborations.activate');
            Route::patch('/collaboration-proposals/{proposal}/review', [CollaborationAdminController::class, 'reviewProposal'])
                ->middleware('permission:collaborations.review')
                ->name('collaboration-proposals.review');

            // Sponsorships
            Route::get('/sponsorship-packages', [SponsorshipPackageController::class, 'index'])
                ->middleware('permission:sponsorships.view')
                ->name('sponsorship-packages.index');
            Route::post('/sponsorship-packages', [SponsorshipPackageController::class, 'store'])
                ->middleware('permission:sponsorships.manage_packages')
                ->name('sponsorship-packages.store');
            Route::patch('/sponsorship-packages/{package}', [SponsorshipPackageController::class, 'update'])
                ->middleware('permission:sponsorships.manage_packages')
                ->name('sponsorship-packages.update');

            Route::get('/sponsorships', [SponsorshipAdminController::class, 'index'])
                ->middleware('permission:sponsorships.view')
                ->name('sponsorships.index');
            Route::post('/sponsorships', [SponsorshipAdminController::class, 'store'])
                ->middleware('permission:sponsorships.create')
                ->name('sponsorships.store');
            Route::patch('/sponsorships/{sponsorship}/review', [SponsorshipAdminController::class, 'review'])
                ->middleware('permission:sponsorships.approve')
                ->name('sponsorships.review');

            Route::get('/sponsorship-invoices', [SponsorshipInvoiceController::class, 'index'])
                ->middleware('permission:sponsorships.verify_payment')
                ->name('sponsorship-invoices.index');
            Route::patch('/sponsorship-invoices/{invoice}/pay', [SponsorshipInvoiceController::class, 'markPaid'])
                ->middleware('permission:sponsorships.verify_payment')
                ->name('sponsorship-invoices.pay');

            // Promotional Campaigns
            Route::get('/campaigns', [CampaignAdminController::class, 'index'])
                ->middleware('permission:campaigns.view')
                ->name('campaigns.index');
            Route::post('/campaigns', [CampaignAdminController::class, 'store'])
                ->middleware('permission:campaigns.create')
                ->name('campaigns.store');
            Route::get('/campaigns/{campaign}', [CampaignAdminController::class, 'show'])
                ->middleware('permission:campaigns.view')
                ->name('campaigns.show');
            Route::post('/campaigns/{campaign}/participants', [CampaignAdminController::class, 'addParticipant'])
                ->middleware('permission:campaigns.update')
                ->name('campaigns.participants.store');
            Route::post('/campaigns/{campaign}/vouchers', [CampaignAdminController::class, 'attachVoucher'])
                ->middleware('permission:campaigns.manage_budget')
                ->name('campaigns.vouchers.attach');
            Route::patch('/campaigns/{campaign}/review', [CampaignAdminController::class, 'review'])
                ->middleware('permission:campaigns.approve')
                ->name('campaigns.review');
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

        // Menu management & moderation
        Route::middleware('permission:menu.moderate')->group(function () {
            Route::get('/menu-items', [MenuModerationController::class, 'index'])->name('menu-items.index');
            Route::get('/menu-items/restaurants', [MenuModerationController::class, 'restaurants'])->name('menu-items.restaurants');
            Route::get('/menu-items/pending', [MenuModerationController::class, 'pending'])->name('menu-items.pending');
            Route::patch('/menu-items/{menuItem}/moderate', [MenuModerationController::class, 'moderate'])->name('menu-items.moderate');
        });

        // Customer Support Queue & AI Security Escalation Center
        Route::get('/support-tickets', [AiOperationsController::class, 'supportIndex'])
            ->middleware('permission:support.view')
            ->name('support-tickets.index');
        Route::get('/ai-alerts', [AiOperationsController::class, 'alertsIndex'])
            ->middleware('permission:ai_assistant.view_alerts')
            ->name('ai-alerts.index');
        Route::patch('/ai-alerts/{event}', [AiOperationsController::class, 'reviewAlert'])
            ->middleware('permission:ai_assistant.manage')
            ->name('ai-alerts.review');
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

Route::middleware(['auth', 'account.active'])->group(function () {
    Route::get('/mmpay/collections/{gatewayOrderId}/status', [MmpayCollectionController::class, 'status'])
        ->middleware('throttle:60,1')
        ->name('mmpay.collections.status');
});

Route::post('/api/mmpay/webhook', [MmpayController::class, 'webhook'])
    ->name('mmpay.webhook');

require __DIR__.'/auth.php';
