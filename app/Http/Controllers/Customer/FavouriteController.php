<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Favourite;
use App\Models\RestaurantProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavouriteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $favourites = Favourite::query()
            ->where('user_id', $request->user()->id)
            ->with('restaurantProfile:id,name,slug,description,logo,cover_image')
            ->latest('created_at')
            ->get();

        return response()->json(['data' => $favourites]);
    }

    public function toggle(Request $request, RestaurantProfile $restaurant): JsonResponse
    {
        $userId = $request->user()->id;

        $existing = Favourite::query()
            ->where('user_id', $userId)
            ->where('restaurant_profile_id', $restaurant->id)
            ->first();

        if ($existing) {
            $existing->delete();

            return response()->json(['favourited' => false]);
        }

        Favourite::create([
            'user_id' => $userId,
            'restaurant_profile_id' => $restaurant->id,
            'created_at' => now(),
        ]);

        return response()->json(['favourited' => true], 201);
    }
}
