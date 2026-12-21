<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\AddonGroup;
use App\Models\MenuItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddonGroupController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $profile = $request->user()?->restaurantProfile;
        abort_if(! $profile, 404, 'Restaurant profile not found.');

        $groups = AddonGroup::query()
            ->where('restaurant_profile_id', $profile->id)
            ->with('addons')
            ->get();

        return response()->json(['data' => $groups]);
    }

    public function store(Request $request): JsonResponse
    {
        $profile = $request->user()?->restaurantProfile;
        abort_if(! $profile, 404, 'Restaurant profile not found.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'min_selections' => ['sometimes', 'integer', 'min:0'],
            'max_selections' => ['sometimes', 'integer', 'min:1'],
            'addons' => ['nullable', 'array'],
            'addons.*.name' => ['required_with:addons', 'string', 'max:100'],
            'addons.*.price' => ['required_with:addons', 'numeric', 'min:0'],
        ]);

        $group = DB::transaction(function () use ($profile, $validated) {
            $group = AddonGroup::create([
                'restaurant_profile_id' => $profile->id,
                'name' => $validated['name'],
                'min_selections' => $validated['min_selections'] ?? 0,
                'max_selections' => $validated['max_selections'] ?? 1,
            ]);

            foreach ($validated['addons'] ?? [] as $addon) {
                $group->addons()->create([
                    'name' => $addon['name'],
                    'price' => $addon['price'],
                    'is_available' => true,
                ]);
            }

            return $group->load('addons');
        });

        return response()->json(['data' => $group], 201);
    }

    public function attachToItem(Request $request, MenuItem $menuItem, AddonGroup $addonGroup): JsonResponse
    {
        $profile = $request->user()?->restaurantProfile;
        abort_if(! $profile, 404, 'Restaurant profile not found.');
        abort_unless($menuItem->restaurant_profile_id === $profile->id, 403);
        abort_unless($addonGroup->restaurant_profile_id === $profile->id, 403);

        $addonGroup->menuItems()->syncWithoutDetaching([$menuItem->id]);

        if ($menuItem->moderation_status === MenuItem::MODERATION_APPROVED) {
            $menuItem->forceFill([
                'moderation_status' => MenuItem::MODERATION_PENDING,
                'moderation_reason' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ])->save();
        }

        return response()->json(['message' => 'Add-on group attached to menu item.']);
    }
}
