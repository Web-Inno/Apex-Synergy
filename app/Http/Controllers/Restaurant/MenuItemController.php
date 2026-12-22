<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Restaurant\StoreMenuItemRequest;
use App\Http\Requests\Restaurant\UpdateMenuItemRequest;
use App\Models\MenuItem;
use App\Models\RestaurantProfile;
use App\Services\MenuItemImageService;
use App\Services\MenuPublicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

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

    public function store(
        StoreMenuItemRequest $request,
        MenuPublicationService $publicationService,
        MenuItemImageService $imageService
    ): JsonResponse {
        $profile = $this->resolveProfile($request);
        $validated = $request->validated();

        $categoryExists = $profile->menuCategories()
            ->whereKey($validated['menu_category_id'])
            ->exists();

        abort_unless($categoryExists, 422, 'The selected menu category does not belong to your restaurant.');

        $uploadedFile = $request->hasFile('image') ? $request->file('image') : null;
        $storedImagePath = null;

        try {
            $result = DB::transaction(function () use (
                $profile,
                $validated,
                $publicationService,
                $imageService,
                $uploadedFile,
                &$storedImagePath
            ) {
                $lockedProfile = RestaurantProfile::query()
                    ->whereKey($profile->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $blockReason = $publicationService->submissionBlockReason($lockedProfile, true);
                if ($blockReason !== null) {
                    return ['error' => $blockReason, 'status' => 422];
                }

                $imagePath = $uploadedFile !== null
                    ? ($storedImagePath = $imageService->store($uploadedFile))
                    : ($validated['image'] ?? null);

                $item = new MenuItem([
                    'restaurant_profile_id' => $lockedProfile->id,
                    'menu_category_id' => $validated['menu_category_id'],
                    'name' => $validated['name'],
                    'description' => $validated['description'] ?? null,
                    'image' => $imagePath,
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
        } catch (RuntimeException $e) {
            if ($storedImagePath !== null) {
                $imageService->deleteIfManaged($storedImagePath);
            }
            report($e);

            return response()->json(['message' => 'Unable to upload menu item image. Please try again.'], 500);
        } catch (Throwable $e) {
            if ($storedImagePath !== null) {
                $imageService->deleteIfManaged($storedImagePath);
            }

            throw $e;
        }

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], $result['status']);
        }

        return response()->json(['data' => $result['data']], 201);
    }

    public function update(
        UpdateMenuItemRequest $request,
        MenuItem $menuItem,
        MenuItemImageService $imageService
    ): JsonResponse {
        $profile = $this->resolveProfile($request);
        abort_unless($menuItem->restaurant_profile_id === $profile->id, 403);

        $validated = $request->validated();

        if (isset($validated['menu_category_id'])) {
            $categoryExists = $profile->menuCategories()
                ->whereKey($validated['menu_category_id'])
                ->exists();

            abort_unless($categoryExists, 422, 'The selected menu category does not belong to your restaurant.');
        }

        $variantsInput = $validated['variants'] ?? null;
        $removeImage = (bool) ($validated['remove_image'] ?? false);
        $uploadedFile = $request->hasFile('image') ? $request->file('image') : null;
        $hasStringImageField = $uploadedFile === null && array_key_exists('image', $validated);
        $stringImageValue = $hasStringImageField ? $validated['image'] : null;

        unset($validated['variants'], $validated['remove_image'], $validated['image']);

        $storedNewPath = null;
        $previousImage = null;
        $finalImage = null;

        try {
            DB::transaction(function () use (
                $menuItem,
                $validated,
                $variantsInput,
                $removeImage,
                $uploadedFile,
                $hasStringImageField,
                $stringImageValue,
                $imageService,
                &$storedNewPath,
                &$previousImage,
                &$finalImage
            ) {
                $lockedItem = MenuItem::query()
                    ->whereKey($menuItem->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $previousImage = $lockedItem->image;
                $finalImage = $previousImage;
                $imageModified = false;

                if ($uploadedFile !== null) {
                    $storedNewPath = $imageService->store($uploadedFile);
                    $finalImage = $storedNewPath;
                    $validated['image'] = $finalImage;
                    $imageModified = true;
                } elseif ($removeImage) {
                    $finalImage = null;
                    $validated['image'] = null;
                    $imageModified = $previousImage !== null;
                } elseif ($hasStringImageField) {
                    $finalImage = $stringImageValue;
                    $validated['image'] = $finalImage;
                    $imageModified = $finalImage !== $previousImage;
                }

                $customerVisibleEdited = $variantsInput !== null
                    || $imageModified
                    || array_key_exists('menu_category_id', $validated)
                    || array_key_exists('name', $validated)
                    || array_key_exists('description', $validated)
                    || array_key_exists('base_price', $validated);

                $lockedItem->fill($validated);

                if ($customerVisibleEdited && $lockedItem->moderation_status === MenuItem::MODERATION_APPROVED) {
                    $lockedItem->forceFill([
                        'moderation_status' => MenuItem::MODERATION_PENDING,
                        'moderation_reason' => null,
                        'reviewed_by' => null,
                        'reviewed_at' => null,
                    ]);
                }

                $lockedItem->save();

                if ($variantsInput !== null) {
                    $lockedItem->variants()->delete();
                    foreach ($variantsInput as $variant) {
                        $lockedItem->variants()->create([
                            'name' => $variant['name'],
                            'price' => $variant['price'],
                            'is_available' => $variant['is_available'] ?? true,
                        ]);
                    }
                }
            });
        } catch (RuntimeException $e) {
            if ($storedNewPath !== null) {
                $imageService->deleteIfManaged($storedNewPath);
            }
            report($e);

            return response()->json(['message' => 'Unable to upload menu item image. Please try again.'], 500);
        } catch (Throwable $e) {
            if ($storedNewPath !== null) {
                $imageService->deleteIfManaged($storedNewPath);
            }

            throw $e;
        }

        if ($previousImage !== null && $previousImage !== $finalImage) {
            $imageService->deleteIfManaged($previousImage);
        }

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

    public function destroy(
        Request $request,
        MenuItem $menuItem,
        MenuItemImageService $imageService
    ): JsonResponse {
        $profile = $this->resolveProfile($request);
        abort_unless($menuItem->restaurant_profile_id === $profile->id, 403);

        $previousImage = null;

        DB::transaction(function () use ($menuItem, &$previousImage) {
            $lockedItem = MenuItem::query()
                ->whereKey($menuItem->id)
                ->lockForUpdate()
                ->firstOrFail();

            $previousImage = $lockedItem->image;
            $lockedItem->delete();
        });

        if ($previousImage !== null) {
            $imageService->deleteIfManaged($previousImage);
        }

        return response()->json(['message' => 'Menu item deleted.']);
    }

    private function resolveProfile(Request $request): RestaurantProfile
    {
        $profile = $request->user()?->restaurantProfile;
        abort_if(! $profile, 404, 'Restaurant profile not found.');

        return $profile;
    }
}
