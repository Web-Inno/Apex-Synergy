<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EarningsController extends Controller
{
    public function restaurant(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.restaurants.earnings.index');
        }

        $profile = $request->user()?->restaurantProfile;
        abort_if(! $profile, 404, 'Restaurant profile not found.');

        $branchIds = $profile->branches()->pluck('id');

        $query = Order::query()
            ->whereIn('restaurant_branch_id', $branchIds)
            ->where('order_status', 'completed');

        $grossSales = (float) (clone $query)->sum('subtotal');
        $commission = (float) (clone $query)->sum('commission_amount');

        return response()->json([
            'data' => [
                'completed_orders' => (clone $query)->count(),
                'gross_sales' => round($grossSales, 2),
                'platform_commission' => round($commission, 2),
                'net_earnings' => round($grossSales - $commission, 2),
            ],
        ]);
    }

    public function deliveryPartner(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.delivery.earnings.index');
        }

        $profile = $request->user()?->deliveryPartnerProfile;
        abort_if(! $profile, 404, 'Delivery partner profile not found.');

        $query = $profile->deliveries()->where('status', 'delivered');

        return response()->json([
            'data' => [
                'completed_deliveries' => (clone $query)->count(),
                'total_earnings' => round((float) (clone $query)->sum('delivery_earning'), 2),
                'total_distance_km' => round((float) (clone $query)->sum('distance_km'), 2),
                'cash_collected' => round((float) (clone $query)->sum('cash_collected'), 2),
            ],
        ]);
    }
}
