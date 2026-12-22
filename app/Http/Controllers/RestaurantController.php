<?php

namespace App\Http\Controllers;

use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Services\LocationService;
use App\Services\Location\CoverageService;
use App\Services\RestaurantMarketplaceEligibilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class RestaurantController extends Controller
{
    private const PER_PAGE = 10;

    /**
     * Public listing of approved restaurant profiles.
     *
     * When customer coordinates are provided (lat/lng), only restaurants with
     * an approved, online branch that delivers to that location are returned,
     * sorted nearest first.
     */
    public function index(Request $request): JsonResponse
    {
        $locationService = app(LocationService::class);
        $coverageService = app(CoverageService::class);
        $maxSearchRadius = (float) config('location.max_search_radius_km', 50.0);
        $defaultSearchRadius = (float) config('location.default_search_radius_km', 5.0);

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'cuisine' => ['nullable', 'string', 'max:100'],
            'lat' => ['nullable', 'required_with:lng', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'required_with:lat', 'numeric', 'between:-180,180'],
            'radius_km' => ['nullable', 'numeric', 'min:0.5', 'max:'.$maxSearchRadius],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $search = trim((string) ($validated['q'] ?? ''));
        $cuisine = trim((string) ($validated['cuisine'] ?? ''));

        [$lat, $lng, $locationSource] = $this->resolveCustomerLocation($request, $validated);
        $searchRadiusKm = (float) ($validated['radius_km'] ?? $defaultSearchRadius);
        $filterByLocation = $lat !== null && $lng !== null;

        $query = app(RestaurantMarketplaceEligibilityService::class)
            ->scopeMarketplaceEligible(RestaurantProfile::query())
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
                'approval_status',
            ]);

        $locationMeta = [
            'filtered' => $filterByLocation,
            'source' => $locationSource,
            'center' => $filterByLocation ? ['lat' => $lat, 'lng' => $lng] : null,
            'radius_km' => $filterByLocation ? $searchRadiusKm : null,
        ];

        if ($filterByLocation) {
            $box = $locationService->boundingBox($lat, $lng, $searchRadiusKm);

            $branchConstraints = function ($branchQuery) use ($box) {
                $branchQuery->where('approval_status', 'approved')
                    ->where('operating_status', 'online')
                    ->whereBetween('latitude', [$box['min_lat'], $box['max_lat']])
                    ->whereBetween('longitude', [$box['min_lng'], $box['max_lng']]);
            };

            $restaurants = $query
                ->whereHas('branches', $branchConstraints)
                ->with(['branches' => function ($branchQuery) use ($branchConstraints) {
                    $branchConstraints($branchQuery);
                    $branchQuery->select([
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
                        'operating_status',
                        'location_verification_status',
                        'coverage_suspended',
                    ]);
                }])
                ->orderBy('name')
                ->orderBy('id')
                ->get();

            $ranked = $restaurants
                ->map(function (RestaurantProfile $restaurant) use ($locationService, $coverageService, $lat, $lng, $searchRadiusKm) {
                    $nearest = $restaurant->branches
                        ->map(function (RestaurantBranch $branch) use ($locationService, $lat, $lng, $restaurant) {
                            $branch->setRelation('restaurantProfile', $restaurant);
                            return [
                                'branch' => $branch,
                                'distance_km' => $locationService->distanceKm(
                                    $lat,
                                    $lng,
                                    (float) $branch->latitude,
                                    (float) $branch->longitude
                                ),
                            ];
                        })
                        ->filter(function (array $candidate) use ($searchRadiusKm, $coverageService, $lat, $lng) {
                            $maxAllowed = min($searchRadiusKm, $coverageService->effectiveRadiusKm($candidate['branch']));
                            if ($candidate['distance_km'] > $maxAllowed) return false;
                            return $coverageService->coversCoordinates($candidate['branch'], (float) $lat, (float) $lng);
                        })
                        ->sortBy('distance_km')
                        ->first();

                    if (! $nearest) {
                        return null;
                    }

                    $branch = $nearest['branch'];

                    return [
                        'id' => $restaurant->id,
                        'name' => $restaurant->name,
                        'slug' => $restaurant->slug,
                        'description' => $restaurant->description,
                        'logo' => $restaurant->logo,
                        'cover_image' => $restaurant->cover_image,
                        'phone' => $restaurant->phone,
                        'email' => $restaurant->email,
                        'distance_km' => round($nearest['distance_km'], 2),
                        'nearest_branch' => [
                            'id' => $branch->id,
                            'name' => $branch->name,
                            'slug' => $branch->slug,
                            'phone' => $branch->phone,
                            'address' => $branch->address,
                            'city' => $branch->city,
                            'township' => $branch->township,
                            'latitude' => (float) $branch->latitude,
                            'longitude' => (float) $branch->longitude,
                            'delivery_radius_km' => $coverageService->effectiveRadiusKm($branch),
                            'minimum_order_amount' => (float) $branch->minimum_order_amount,
                            'average_preparation_time' => $branch->average_preparation_time,
                            'operating_status' => $branch->operating_status,
                        ],
                    ];
                })
                ->filter()
                ->sortBy('distance_km')
                ->values();

            $paginator = $this->paginateCollection($ranked, $request);
        } else {
            $paginator = $query
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(self::PER_PAGE);
        }

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'location' => $locationMeta,
            ],
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ]);
    }

    /**
     * Public detail of a single approved restaurant profile and its approved online branches.
     */
    public function show(string $slug): JsonResponse
    {
        $restaurant = app(RestaurantMarketplaceEligibilityService::class)
            ->scopeMarketplaceEligible(RestaurantProfile::query())
            ->where('slug', $slug)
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

    /**
     * Resolve the customer's coordinates from explicit query params.
     *
     * @param  array<string, mixed>  $validated
     * @return array{0: float|null, 1: float|null, 2: string|null}
     */
    private function resolveCustomerLocation(Request $request, array $validated): array
    {
        if (isset($validated['lat'], $validated['lng'])) {
            return [(float) $validated['lat'], (float) $validated['lng'], 'query'];
        }

        return [null, null, null];
    }

    private function paginateCollection(Collection $items, Request $request): LengthAwarePaginator
    {
        $page = max(1, (int) $request->query('page', 1));

        return new LengthAwarePaginator(
            $items->forPage($page, self::PER_PAGE)->values(),
            $items->count(),
            self::PER_PAGE,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
    }
}
