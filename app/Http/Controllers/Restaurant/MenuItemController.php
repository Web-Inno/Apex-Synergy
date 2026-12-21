<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Restaurant\StoreMenuItemRequest;
use App\Models\MenuItem;
use App\Models\RestaurantProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MenuItemController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $profile = $this->resolveProfile($request);

        $items = $profile->menuItems()
            ->with(['category:id,name', 'variants'])
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $items]);
    }

    public function store(StoreMenuItemRequest $request): JsonResponse
    {
        $profile = $this->resolveProfile($request);
        $validated = $request->validated();

        $categoryExists = $profile->menuCategories()
            ->whereKey($validated['menu_category_id'])
            ->exists();

        abort_unless($categoryExists, 422, 'The selected menu category does not belong to your restaurant.');

        $item = DB::transaction(function () use ($profile, $validated) {
            $item = $profile->menuItems()->create([
                'menu_category_id' => $validated['menu_category_id'],
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'image' => $validated['image'] ?? null,
                'base_price' => $validated['base_price'],
                'preparation_time' => $validated['preparation_time'] ?? null,
                'is_available' => $validated['is_available'] ?? true,
                'is_featured' => $validated['is_featured'] ?? false,
            ]);

            foreach ($validated['variants'] ?? [] as $variant) {
                $item->variants()->create([
                    'name' => $variant['name'],
                    'price' => $variant['price'],
                    'is_available' => $variant['is_available'] ?? true,
                ]);
            }

            return $item->load('variants');
        });

        return response()->json(['data' => $item], 201);
    }

    public function update(Request $request, MenuItem $menuItem): JsonResponse
    {
        $profile = $this->resolveProfile($request);
        abort_unless($menuItem->restaurant_profile_id === $profile->id, 403);

        $validated = $request->validate([
            'menu_category_id' => ['sometimes', 'integer'],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'string', 'max:255'],
            'base_price' => ['sometimes', 'numeric', 'min:0'],
            'preparation_time' => ['nullable', 'integer', 'min:1', 'max:300'],
            'is_available' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['menu_category_id'])) {
            $categoryExists = $profile->menuCategories()
                ->whereKey($validated['menu_category_id'])
                ->exists();

            abort_unless($categoryExists, 422, 'The selected menu category does not belong to your restaurant.');
        }

        $menuItem->update($validated);

        return response()->json(['data' => $menuItem->refresh()->load('variants')]);
    }

    public function destroy(Request $request, MenuItem $menuItem): JsonResponse
    {
        $profile = $this->resolveProfile($request);
        abort_unless($menuItem->restaurant_profile_id === $profile->id, 403);

        $menuItem->delete();

        return response()->json(['message' => 'Menu item deleted.']);
    }

    private function resolveProfile(Request $request): RestaurantProfile
    {
        $profile = $request->user()?->restaurantProfile;
        abort_if(! $profile, 404, 'Restaurant profile not found.');

        return $profile;
    }
}
