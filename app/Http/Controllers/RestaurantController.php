<?php

namespace App\Http\Controllers;

use App\Models\RestaurantProfile;
use Illuminate\Http\JsonResponse;

class RestaurantController extends Controller
{
    private const PER_PAGE = 10;

    /**
     * Public listing of approved restaurant profiles.
     */
    public function index(): JsonResponse
    {
        $restaurants = RestaurantProfile::query()
            ->where('approval_status', 'approved')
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
}
