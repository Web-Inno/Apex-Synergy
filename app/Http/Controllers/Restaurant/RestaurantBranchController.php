<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Restaurant\StoreRestaurantBranchRequest;
use App\Models\BranchMenuItem;
use App\Models\MenuItem;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RestaurantBranchController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.restaurants.branches.index');
        }

        $profile = $this->resolveProfile($request);

        $branches = $profile->branches()
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $branches,
            'meta' => [
                'can_create_branch' => $profile->canCreateBranch(),
                'max_branches' => $profile->activeSubscription?->max_branches_snapshot ?? 0,
            ],
        ]);
    }

    public function store(StoreRestaurantBranchRequest $request): JsonResponse
    {
        $profile = $this->resolveProfile($request);
        $validated = $request->validated();

        $businessDocumentPath = $request->file('business_document')?->store('documents/branches/business', 'local');

        $branch = DB::transaction(function () use ($profile, $validated, $businessDocumentPath) {
            // Re-fetch inside transaction to prevent concurrent quota bypass.
            $lockedProfile = RestaurantProfile::query()
                ->whereKey($profile->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedProfile->canCreateBranch()) {
                return null;
            }

            $slug = Str::slug($validated['name']).'-'.Str::lower(Str::random(6));

            return $lockedProfile->branches()->create([
                'name' => $validated['name'],
                'slug' => $slug,
                'phone' => $validated['phone'],
                'email' => $validated['email'] ?? null,
                'address' => $validated['address'],
                'city' => $validated['city'] ?? null,
                'township' => $validated['township'] ?? null,
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'delivery_radius_km' => $validated['delivery_radius_km'] ?? 5.00,
                'minimum_order_amount' => $validated['minimum_order_amount'] ?? 0,
                'average_preparation_time' => $validated['average_preparation_time'] ?? 20,
                'is_main' => $validated['is_main'] ?? false,
                'business_document' => $businessDocumentPath,
                'approval_status' => 'pending',
                'operating_status' => 'offline',
            ]);
        });

        if (! $branch) {
            return response()->json([
                'message' => 'Branch limit reached or no active subscription found.',
            ], 422);
        }

        return response()->json(['data' => $branch], 201);
    }

    public function updateStatus(Request $request, RestaurantBranch $branch): JsonResponse
    {
        $profile = $this->resolveProfile($request);
        abort_unless($branch->restaurant_profile_id === $profile->id, 403);

        $validated = $request->validate([
            'operating_status' => ['required', 'string', Rule::in(['online', 'offline', 'busy'])],
        ]);

        if ($validated['operating_status'] !== 'offline' && ! $branch->isApproved()) {
            return response()->json([
                'message' => 'This branch must be approved before going online.',
            ], 422);
        }

        $branch->forceFill(['operating_status' => $validated['operating_status']])->save();

        return response()->json(['data' => $branch->refresh()]);
    }

    public function updateHours(Request $request, RestaurantBranch $branch): JsonResponse
    {
        $profile = $this->resolveProfile($request);
        abort_unless($branch->restaurant_profile_id === $profile->id, 403);

        $validated = $request->validate([
            'hours' => ['required', 'array', 'min:1', 'max:7'],
            'hours.*.day_of_week' => ['required', 'integer', 'between:0,6', 'distinct'],
            'hours.*.opening_time' => ['nullable', 'date_format:H:i'],
            'hours.*.closing_time' => ['nullable', 'date_format:H:i'],
            'hours.*.is_closed' => ['sometimes', 'boolean'],
            'hours.*.ends_next_day' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($branch, $validated) {
            foreach ($validated['hours'] as $entry) {
                $branch->hours()->updateOrCreate(
                    ['day_of_week' => $entry['day_of_week']],
                    [
                        'opening_time' => ($entry['is_closed'] ?? false) ? null : ($entry['opening_time'] ?? null),
                        'closing_time' => ($entry['is_closed'] ?? false) ? null : ($entry['closing_time'] ?? null),
                        'is_closed' => (bool) ($entry['is_closed'] ?? false),
                        'ends_next_day' => (bool) ($entry['ends_next_day'] ?? false),
                    ]
                );
            }
        });

        return response()->json([
            'data' => $branch->hours()->orderBy('day_of_week')->get(),
        ]);
    }

    public function upsertMenuItemOverride(Request $request, RestaurantBranch $branch, MenuItem $menuItem): JsonResponse
    {
        $profile = $this->resolveProfile($request);
        abort_unless($branch->restaurant_profile_id === $profile->id, 403);
        abort_unless($menuItem->restaurant_profile_id === $profile->id, 403);

        $validated = $request->validate([
            'is_available' => ['required', 'boolean'],
            'price_override' => ['nullable', 'numeric', 'min:0'],
        ]);

        $override = BranchMenuItem::updateOrCreate(
            [
                'restaurant_branch_id' => $branch->id,
                'menu_item_id' => $menuItem->id,
            ],
            [
                'is_available' => $validated['is_available'],
                'price_override' => $validated['price_override'] ?? null,
            ]
        );

        return response()->json(['data' => $override]);
    }

    private function resolveProfile(Request $request): RestaurantProfile
    {
        $profile = $request->user()?->restaurantProfile;
        abort_if(! $profile, 404, 'Restaurant profile not found.');

        return $profile;
    }
}
