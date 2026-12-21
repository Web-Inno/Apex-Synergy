<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\CuisineCategory;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\RestaurantProfile;
use App\Services\RestaurantMarketplaceEligibilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerPageController extends Controller
{
    public function dashboard(): RedirectResponse
    {
        return redirect()->route('dashboard');
    }

    public function restaurantsIndex(): View
    {
        $cuisines = CuisineCategory::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        return view('pages.customers.restaurants.index', [
            'cuisines' => $cuisines,
        ]);
    }

    public function restaurantsShow(string $slug, RestaurantMarketplaceEligibilityService $eligibility): View
    {
        $restaurant = $eligibility->scopeMarketplaceEligible(RestaurantProfile::query())
            ->where('slug', $slug)
            ->firstOrFail(['id', 'name', 'slug']);

        return view('pages.customers.restaurants.show', [
            'slug' => $restaurant->slug,
            'restaurant' => $restaurant,
        ]);
    }

    public function cartIndex(): View
    {
        return view('pages.customers.cart.index');
    }

    public function ordersIndex(): View
    {
        return view('pages.customers.orders.index');
    }

    public function ordersCreate(): View
    {
        return view('pages.customers.orders.create');
    }

    public function ordersShow(Request $request, Order $order): View
    {
        abort_unless($order->customer_id === $request->user()->id, 403);

        return view('pages.customers.orders.show', [
            'order' => $order,
        ]);
    }

    public function addressesIndex(): View
    {
        return view('pages.customers.addresses.index');
    }

    public function addressesCreate(): View
    {
        return view('pages.customers.addresses.create');
    }

    public function addressesShow(Request $request, CustomerAddress $address): View
    {
        abort_unless($address->user_id === $request->user()->id, 403);

        return view('pages.customers.addresses.show', [
            'address' => $address,
        ]);
    }

    public function addressesEdit(Request $request, CustomerAddress $address): View
    {
        abort_unless($address->user_id === $request->user()->id, 403);

        return view('pages.customers.addresses.edit', [
            'address' => $address,
        ]);
    }

    public function favouritesIndex(): View
    {
        return view('pages.customers.favourites.index');
    }

    public function profileShow(Request $request): View
    {
        $user = $request->user()->loadMissing('customerProfile');

        return view('pages.customers.profile.show', [
            'user' => $user,
            'customerProfile' => $user->customerProfile,
        ]);
    }

    public function profileEdit(Request $request): View
    {
        return view('pages.customers.profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function reviewsIndex(): View
    {
        return view('pages.customers.reviews.index');
    }

    public function reviewsCreate(Request $request): View
    {
        $order = null;
        $requestedOrderId = $request->query('order_id');

        if (is_numeric($requestedOrderId)) {
            $order = Order::query()
                ->where('customer_id', $request->user()->id)
                ->find((int) $requestedOrderId);
        }

        return view('pages.customers.reviews.create', [
            'order' => $order,
        ]);
    }
}
