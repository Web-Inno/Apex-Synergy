<?php

namespace App\Http\Controllers;

use App\Models\RestaurantProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RestaurantController extends Controller
{
    private const PER_PAGE = 10;

    /**
     * Public listing of approved restaurant profiles.
     */
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q', ''));
        $cuisine = trim((string) $request->query('cuisine', ''));

        $restaurants = RestaurantProfile::query()
            ->where('approval_status', 'approved')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($cuisine !== '', function ($query) use ($cuisine) {
                $query->whereHas('cuisineCategories', function ($subQuery) use ($cuisine) {
                    $subQuery->where('slug', $cuisine);
                });
            })
            ->select([
                'id',
                'name',
                'slug',
                'description',
                'logo',
                'cover_image',
                'phone',
                'email',
            ])
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(self::PER_PAGE);

        return response()->json([
            'data' => $restaurants->items(),
            'meta' => [
                'current_page' => $restaurants->currentPage(),
                'per_page' => $restaurants->perPage(),
                'total' => $restaurants->total(),
                'last_page' => $restaurants->lastPage(),
                'from' => $restaurants->firstItem(),
                'to' => $restaurants->lastItem(),
            ],
            'links' => [
                'first' => $restaurants->url(1),
                'last' => $restaurants->url($restaurants->lastPage()),
                'prev' => $restaurants->previousPageUrl(),
                'next' => $restaurants->nextPageUrl(),
            ],
        ]);
    }

    /**
     * Public detail of a single approved restaurant profile and its approved online branches.
     */
    public function show(string $slug): JsonResponse
    {
        $restaurant = RestaurantProfile::query()
            ->where('slug', $slug)
            ->where('approval_status', 'approved')
            ->with([
                'cuisineCategories:id,name,slug',
                'branches' => function ($query) {
                    $query->where('approval_status', 'approved')
                        ->where('operating_status', 'online')
                        ->select([
                            'id',
                            'restaurant_profile_id',
                            'name',
                            'slug',
                            'phone',
                            'address',
                            'city',
                            'township',
                            'latitude',
                            'longitude',
                            'delivery_radius_km',
                            'minimum_order_amount',
                            'average_preparation_time',
                            'is_main',
                            'operating_status',
                        ])
                        ->orderByDesc('is_main')
                        ->orderBy('name');
                },
            ])
            ->select([
                'id',
                'name',
                'slug',
                'description',
                'logo',
                'cover_image',
                'phone',
                'email',
            ])
            ->firstOrFail();

        return response()->json([
            'data' => [
                'id' => $restaurant->id,
                'name' => $restaurant->name,
                'slug' => $restaurant->slug,
                'description' => $restaurant->description,
                'logo' => $restaurant->logo,
                'cover_image' => $restaurant->cover_image,
                'phone' => $restaurant->phone,
                'email' => $restaurant->email,
                'cuisines' => $restaurant->cuisineCategories->map(fn ($cuisine) => [
                    'id' => $cuisine->id,
                    'name' => $cuisine->name,
                    'slug' => $cuisine->slug,
                ])->values(),
                'branches' => $restaurant->branches->map(fn ($branch) => [
                    'id' => $branch->id,
                    'name' => $branch->name,
                    'slug' => $branch->slug,
                    'phone' => $branch->phone,
                    'address' => $branch->address,
                    'city' => $branch->city,
                    'township' => $branch->township,
                    'latitude' => (float) $branch->latitude,
                    'longitude' => (float) $branch->longitude,
                    'delivery_radius_km' => (float) $branch->delivery_radius_km,
                    'minimum_order_amount' => (float) $branch->minimum_order_amount,
                    'average_preparation_time' => $branch->average_preparation_time,
                    'is_main' => $branch->is_main,
                    'operating_status' => $branch->operating_status,
                ])->values(),
            ],
        ]);
    }
}
