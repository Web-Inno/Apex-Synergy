<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Restaurant\StoreMenuItemRequest;
use App\Models\MenuItem;
use App\Models\RestaurantProfile;
use App\Services\MenuPublicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MenuItemController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.restaurants.menu.index');
        }

        $profile = $this->resolveProfile($request);

        $items = $profile->menuItems()
            ->with(['category:id,name', 'variants'])
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $items]);
    }

    public function store(StoreMenuItemRequest $request, MenuPublicationService $publicationService): JsonResponse
    {
        $profile = $this->resolveProfile($request);
        $validated = $request->validated();

        $categoryExists = $profile->menuCategories()
            ->whereKey($validated['menu_category_id'])
            ->exists();

        abort_unless($categoryExists, 422, 'The selected menu category does not belong to your restaurant.');

        $result = DB::transaction(function () use ($profile, $validated, $publicationService) {
            $lockedProfile = RestaurantProfile::query()
                ->whereKey($profile->id)
                ->lockForUpdate()
                ->firstOrFail();

            $blockReason = $publicationService->submissionBlockReason($lockedProfile, true);
            if ($blockReason !== null) {
                return ['error' => $blockReason, 'status' => 422];
            }

            $item = new MenuItem([
                'restaurant_profile_id' => $lockedProfile->id,
                'menu_category_id' => $validated['menu_category_id'],
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'image' => $validated['image'] ?? null,
                'base_price' => $validated['base_price'],
                'preparation_time' => $validated['preparation_time'] ?? null,
                'is_available' => $validated['is_available'] ?? true,
                'is_featured' => $validated['is_featured'] ?? false,
            ]);

            $item->forceFill([
                'moderation_status' => MenuItem::MODERATION_PENDING,
                'moderation_reason' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ])->save();

            foreach ($validated['variants'] ?? [] as $variant) {
                $item->variants()->create([
                    'name' => $variant['name'],
                    'price' => $variant['price'],
                    'is_available' => $variant['is_available'] ?? true,
                ]);
            }

            return ['data' => $item->load('variants')];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], $result['status']);
        }

        return response()->json(['data' => $result['data']], 201);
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
            'variants' => ['sometimes', 'array'],
            'variants.*.name' => ['required_with:variants', 'string', 'max:100'],
            'variants.*.price' => ['required_with:variants', 'numeric', 'min:0'],
            'variants.*.is_available' => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['menu_category_id'])) {
            $categoryExists = $profile->menuCategories()
                ->whereKey($validated['menu_category_id'])
                ->exists();

            abort_unless($categoryExists, 422, 'The selected menu category does not belong to your restaurant.');
        }

        $variantsInput = $validated['variants'] ?? null;
        unset($validated['variants']);

        $customerVisibleEdited = $variantsInput !== null
            || array_key_exists('menu_category_id', $validated)
            || array_key_exists('name', $validated)
            || array_key_exists('description', $validated)
            || array_key_exists('image', $validated)
            || array_key_exists('base_price', $validated);

        DB::transaction(function () use ($menuItem, $validated, $variantsInput, $customerVisibleEdited) {
            $menuItem->fill($validated);

            if ($customerVisibleEdited && $menuItem->moderation_status === MenuItem::MODERATION_APPROVED) {
                $menuItem->forceFill([
                    'moderation_status' => MenuItem::MODERATION_PENDING,
                    'moderation_reason' => null,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                ]);
            }

            $menuItem->save();

            if ($variantsInput !== null) {
                $menuItem->variants()->delete();
                foreach ($variantsInput as $variant) {
                    $menuItem->variants()->create([
                        'name' => $variant['name'],
                        'price' => $variant['price'],
                        'is_available' => $variant['is_available'] ?? true,
                    ]);
                }
            }
        });

        return response()->json(['data' => $menuItem->refresh()->load('variants')]);
    }

    public function resubmit(Request $request, MenuItem $menuItem, MenuPublicationService $publicationService): JsonResponse
    {
        $profile = $this->resolveProfile($request);
        abort_unless($menuItem->restaurant_profile_id === $profile->id, 403);

        if (! in_array($menuItem->moderation_status, [MenuItem::MODERATION_REJECTED, MenuItem::MODERATION_SUSPENDED], true)) {
            return response()->json([
                'message' => 'Only rejected or suspended menu items can be resubmitted.',
            ], 422);
        }

        $result = DB::transaction(function () use ($profile, $menuItem, $publicationService) {
            $lockedProfile = RestaurantProfile::query()
                ->whereKey($profile->id)
                ->lockForUpdate()
                ->firstOrFail();

            $blockReason = $publicationService->submissionBlockReason($lockedProfile, true);
            if ($blockReason !== null) {
                return ['error' => $blockReason, 'status' => 422];
            }

            $menuItem->forceFill([
                'moderation_status' => MenuItem::MODERATION_PENDING,
                'moderation_reason' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ])->save();

            return ['data' => $menuItem->refresh()->load('variants')];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], $result['status']);
        }

        return response()->json(['data' => $result['data']]);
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
