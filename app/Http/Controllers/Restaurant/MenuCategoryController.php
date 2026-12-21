<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\MenuCategory;
use App\Models\RestaurantProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MenuCategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $profile = $this->resolveProfile($request);

        $categories = $profile->menuCategories()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $categories]);
    }

    public function store(Request $request): JsonResponse
    {
        $profile = $this->resolveProfile($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $category = $profile->menuCategories()->create($validated);

        return response()->json(['data' => $category], 201);
    }

    public function update(Request $request, MenuCategory $menuCategory): JsonResponse
    {
        $profile = $this->resolveProfile($request);
        abort_unless($menuCategory->restaurant_profile_id === $profile->id, 403);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $menuCategory->update($validated);

        return response()->json(['data' => $menuCategory->refresh()]);
    }

    public function destroy(Request $request, MenuCategory $menuCategory): JsonResponse
    {
        $profile = $this->resolveProfile($request);
        abort_unless($menuCategory->restaurant_profile_id === $profile->id, 403);

        $menuCategory->delete();

        return response()->json(['message' => 'Menu category deleted.']);
    }

    private function resolveProfile(Request $request): RestaurantProfile
    {
        $profile = $request->user()?->restaurantProfile;
        abort_if(! $profile, 404, 'Restaurant profile not found.');

        return $profile;
    }
}
