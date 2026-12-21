<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\RestaurantProfile;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function indexByRestaurant(RestaurantProfile $restaurant): JsonResponse
    {
        $reviews = Review::query()
            ->where('restaurant_profile_id', $restaurant->id)
            ->where('status', 'published')
            ->with('customer:id,name')
            ->latest()
            ->paginate(10);

        $avgRating = Review::query()
            ->where('restaurant_profile_id', $restaurant->id)
            ->where('status', 'published')
            ->avg('restaurant_rating');

        return response()->json([
            'data' => $reviews->items(),
            'meta' => [
                'average_restaurant_rating' => $avgRating !== null ? round((float) $avgRating, 2) : null,
                'total' => $reviews->total(),
                'current_page' => $reviews->currentPage(),
            ],
        ]);
    }

    public function store(Request $request, Order $order): JsonResponse
    {
        abort_unless($order->customer_id === $request->user()->id, 403);

        if ($order->order_status !== 'completed') {
            return response()->json([
                'message' => 'Only completed orders can be reviewed.',
            ], 422);
        }

        if (Review::query()->where('order_id', $order->id)->exists()) {
            return response()->json([
                'message' => 'This order has already been reviewed.',
            ], 422);
        }

        $validated = $request->validate([
            'restaurant_rating' => ['required', 'integer', 'between:1,5'],
            'delivery_rating' => ['nullable', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $order->loadMissing(['branch', 'delivery']);

        $review = Review::create([
            'order_id' => $order->id,
            'customer_id' => $request->user()->id,
            'restaurant_profile_id' => $order->branch->restaurant_profile_id,
            'delivery_partner_id' => $order->delivery?->delivery_partner_id,
            'restaurant_rating' => $validated['restaurant_rating'],
            'delivery_rating' => $validated['delivery_rating'] ?? null,
            'comment' => $validated['comment'] ?? null,
            'status' => 'published',
        ]);

        return response()->json(['data' => $review], 201);
    }
}
