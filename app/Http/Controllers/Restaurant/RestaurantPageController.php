<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\AddonGroup;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RestaurantPageController extends Controller
{
    public function dashboard(): RedirectResponse
    {
        return redirect()->route('restaurant.dashboard');
    }

    public function ordersIndex(Request $request): View
    {
        $profile = $this->resolveProfile($request);

        return view('pages.restaurants.orders.index', [
            'profile' => $profile,
        ]);
    }

    public function ordersShow(Request $request, Order $order): View
    {
        $profile = $this->resolveProfile($request);
        $branchBelongsToOwner = $profile->branches()
            ->whereKey($order->restaurant_branch_id)
            ->exists();

        abort_unless($branchBelongsToOwner, 403);

        $order->load([
            'branch:id,name,slug,phone,address',
            'items',
            'statusHistories',
            'delivery:id,order_id,tracking_token,status,assigned_at,accepted_at,picked_up_at,delivered_at',
            'payments:id,order_id,payment_method,amount,status,paid_at',
        ]);

        return view('pages.restaurants.orders.show', [
            'order' => $order,
            'profile' => $profile,
        ]);
    }

    public function menuIndex(Request $request): View
    {
        $profile = $this->resolveProfile($request);

        return view('pages.restaurants.menu.index', [
            'profile' => $profile,
        ]);
    }

    public function menuCreate(Request $request): View
    {
        $profile = $this->resolveProfile($request);

        return view('pages.restaurants.menu.create', [
            'profile' => $profile,
        ]);
    }

    public function menuShow(Request $request, MenuItem $menuItem): View
    {
        $profile = $this->resolveProfile($request);
        abort_unless($menuItem->restaurant_profile_id === $profile->id, 403);

        $menuItem->load(['category:id,name', 'variants']);
        $addonGroups = AddonGroup::query()
            ->where('restaurant_profile_id', $profile->id)
            ->whereHas('menuItems', fn ($query) => $query->whereKey($menuItem->id))
            ->with('addons')
            ->get();

        return view('pages.restaurants.menu.show', [
            'menuItem' => $menuItem,
            'addonGroups' => $addonGroups,
            'profile' => $profile,
        ]);
    }

    public function menuEdit(Request $request, MenuItem $menuItem): View
    {
        $profile = $this->resolveProfile($request);
        abort_unless($menuItem->restaurant_profile_id === $profile->id, 403);

        $menuItem->load(['category:id,name', 'variants']);

        return view('pages.restaurants.menu.edit', [
            'menuItem' => $menuItem,
            'profile' => $profile,
        ]);
    }

    public function branchesIndex(Request $request): View
    {
        $profile = $this->resolveProfile($request);

        return view('pages.restaurants.branches.index', [
            'profile' => $profile,
        ]);
    }

    public function branchesCreate(Request $request): View
    {
        $profile = $this->resolveProfile($request);

        return view('pages.restaurants.branches.create', [
            'profile' => $profile,
        ]);
    }

    public function branchesShow(Request $request, RestaurantBranch $branch): View
    {
        $profile = $this->resolveProfile($request);
        abort_unless($branch->restaurant_profile_id === $profile->id, 403);

        $branch->load([
            'hours' => fn ($query) => $query->orderBy('day_of_week'),
            'menuOverrides.menuItem:id,name,base_price,is_available,moderation_status',
        ]);

        return view('pages.restaurants.branches.show', [
            'branch' => $branch,
            'profile' => $profile,
        ]);
    }

    public function branchesEdit(Request $request, RestaurantBranch $branch): View
    {
        $profile = $this->resolveProfile($request);
        abort_unless($branch->restaurant_profile_id === $profile->id, 403);

        $branch->load([
            'hours' => fn ($query) => $query->orderBy('day_of_week'),
            'menuOverrides.menuItem:id,name,base_price,is_available,moderation_status',
        ]);

        return view('pages.restaurants.branches.edit', [
            'branch' => $branch,
            'profile' => $profile,
        ]);
    }

    public function subscriptionsIndex(Request $request): View
    {
        $profile = $this->resolveProfile($request);

        return view('pages.restaurants.subscriptions.index', [
            'profile' => $profile,
        ]);
    }

    public function subscriptionsShow(Request $request, RestaurantSubscription $subscription): View
    {
        $profile = $this->resolveProfile($request);
        abort_unless($subscription->restaurant_profile_id === $profile->id, 403);

        $subscription->load(['plan', 'previousPlan', 'invoice.previousPlan']);

        return view('pages.restaurants.subscriptions.show', [
            'subscription' => $subscription,
            'profile' => $profile,
        ]);
    }

    public function vouchersIndex(Request $request): View
    {
        $profile = $this->resolveProfile($request);

        $logoUrl = null;
        if ($profile->logo) {
            $logoUrl = preg_match('/^(https?:\/\/|data:|\/)/i', $profile->logo)
                ? $profile->logo
                : '/storage/'.ltrim($profile->logo, '/');
        }

        return view('pages.restaurants.vouchers.index', [
            'profile' => $profile,
            'logoUrl' => $logoUrl,
        ]);
    }

    public function earningsIndex(Request $request): View
    {
        $profile = $this->resolveProfile($request);

        return view('pages.restaurants.earnings.index', [
            'profile' => $profile,
        ]);
    }

    public function reviewsIndex(Request $request): View
    {
        $profile = $this->resolveProfile($request);

        return view('pages.restaurants.reviews.index', [
            'profile' => $profile,
        ]);
    }

    public function profileShow(Request $request): View
    {
        $profile = $this->resolveProfile($request);
        $profile->loadMissing(['cuisineCategories:id,name,slug', 'activeSubscription.plan']);

        return view('pages.restaurants.profile.show', [
            'user' => $request->user(),
            'profile' => $profile,
        ]);
    }

    public function profileEdit(Request $request): View
    {
        $profile = $this->resolveProfile($request);

        return view('pages.restaurants.profile.edit', [
            'user' => $request->user(),
            'profile' => $profile,
        ]);
    }

    private function resolveProfile(Request $request): RestaurantProfile
    {
        $profile = $request->user()?->restaurantProfile;
        abort_if(! $profile, 404, 'Restaurant profile not found.');

        return $profile;
    }
}
