<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\RestaurantProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MenuModerationController extends Controller
{
    public const STATUSES = [
        MenuItem::MODERATION_PENDING,
        MenuItem::MODERATION_APPROVED,
        MenuItem::MODERATION_REJECTED,
        MenuItem::MODERATION_SUSPENDED,
    ];

    public const SORT_PRESETS = [
        'newest',
        'oldest',
        'name_asc',
        'name_desc',
        'restaurant_asc',
        'restaurant_desc',
        'status_asc',
        'price_asc',
        'price_desc',
    ];

    public function index(Request $request): JsonResponse|View
    {
        return $this->handleListing($request, null);
    }

    /**
     * Backward-compatible pending queue alias (defaults to moderation_status=pending).
     */
    public function pending(Request $request): JsonResponse|View
    {
        return $this->handleListing($request, MenuItem::MODERATION_PENDING);
    }

    /**
     * Endpoint-backed searchable restaurant lookup for the admin menu filter.
     * Exposes only safe, non-sensitive restaurant identifiers and category options.
     */
    public function restaurants(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
            'restaurant_profile_id' => ['nullable', 'integer', 'exists:restaurant_profiles,id'],
        ]);

        $limit = (int) ($validated['limit'] ?? 20);

        $query = RestaurantProfile::query()
            ->select(['id', 'name', 'slug', 'approval_status'])
            ->withCount('menuItems')
            ->with([
                'menuCategories' => fn ($q) => $q
                    ->select(['id', 'restaurant_profile_id', 'name', 'is_active'])
                    ->orderBy('sort_order')
                    ->orderBy('name'),
            ]);

        if (! empty($validated['restaurant_profile_id'])) {
            $query->whereKey((int) $validated['restaurant_profile_id']);
        } elseif (! empty($validated['q']) && trim($validated['q']) !== '') {
            $term = '%'.trim($validated['q']).'%';
            $query->where(function (Builder $builder) use ($term): void {
                $builder->where('name', 'like', $term)
                    ->orWhere('slug', 'like', $term);
            });
        }

        $restaurants = $query
            ->orderBy('name')
            ->limit($limit)
            ->get();

        return response()->json([
            'data' => $restaurants,
        ]);
    }

    public function moderate(Request $request, MenuItem $menuItem): JsonResponse
    {
        $validated = $request->validate([
            'status' => [
                'required',
                'string',
                Rule::in([
                    MenuItem::MODERATION_APPROVED,
                    MenuItem::MODERATION_REJECTED,
                    MenuItem::MODERATION_SUSPENDED,
                ]),
            ],
            'reason' => [
                Rule::requiredIf(fn () => in_array($request->input('status'), [
                    MenuItem::MODERATION_REJECTED,
                    MenuItem::MODERATION_SUSPENDED,
                ], true)),
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $updated = DB::transaction(function () use ($request, $menuItem, $validated) {
            $locked = MenuItem::query()->whereKey($menuItem->id)->lockForUpdate()->firstOrFail();

            $oldValues = [
                'moderation_status' => $locked->moderation_status,
                'moderation_reason' => $locked->moderation_reason,
                'reviewed_by' => $locked->reviewed_by,
                'reviewed_at' => $locked->reviewed_at?->toIso8601String(),
            ];

            $newStatus = $validated['status'];
            $newReason = $newStatus === MenuItem::MODERATION_APPROVED
                ? null
                : ($validated['reason'] ?? null);

            $locked->forceFill([
                'moderation_status' => $newStatus,
                'moderation_reason' => $newReason,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ])->save();

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => "menu_item.{$newStatus}",
                'module' => 'menu',
                'auditable_type' => MenuItem::class,
                'auditable_id' => $locked->id,
                'old_values' => $oldValues,
                'new_values' => [
                    'moderation_status' => $locked->moderation_status,
                    'moderation_reason' => $locked->moderation_reason,
                    'reviewed_by' => $locked->reviewed_by,
                    'reviewed_at' => $locked->reviewed_at?->toIso8601String(),
                ],
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);

            return $locked->refresh()->load([
                'restaurantProfile:id,name,slug,approval_status',
                'category:id,restaurant_profile_id,name',
                'reviewer:id,name,email',
                'variants:id,menu_item_id,name,price,is_available',
            ]);
        });

        $payload = $updated->toArray();
        $payload['image_url'] = $this->resolveMediaUrl($updated->image);

        return response()->json(['data' => $payload]);
    }

    private function handleListing(Request $request, ?string $defaultStatus): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.menu-items.index', [
                'defaultStatus' => $defaultStatus ?? '',
            ]);
        }

        $filters = $request->validate([
            'restaurant_profile_id' => ['nullable', 'integer', 'exists:restaurant_profiles,id'],
            'restaurant_q' => ['nullable', 'string', 'max:100'],
            'moderation_status' => ['nullable', 'string', Rule::in(self::STATUSES)],
            'q' => ['nullable', 'string', 'max:120'],
            'menu_category_id' => ['nullable', 'integer', 'exists:menu_categories,id'],
            'category' => ['nullable', 'string', 'max:100'],
            'is_available' => ['nullable', 'string', Rule::in(['1', '0', 'true', 'false'])],
            'is_featured' => ['nullable', 'string', Rule::in(['1', '0', 'true', 'false'])],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'sort' => ['nullable', 'string', Rule::in(self::SORT_PRESETS)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $effectiveStatus = array_key_exists('moderation_status', $filters) && $filters['moderation_status'] !== null && $filters['moderation_status'] !== ''
            ? $filters['moderation_status']
            : $defaultStatus;

        $baseQuery = MenuItem::query();

        // Apply non-status filters first so status tab counts reflect current restaurant/search/category/etc. filters
        $this->applyFilters($baseQuery, $filters);

        $rawCounts = (clone $baseQuery)
            ->selectRaw('moderation_status, COUNT(*) as aggregate')
            ->groupBy('moderation_status')
            ->pluck('aggregate', 'moderation_status');

        $counts = [
            'all' => (int) $rawCounts->sum(),
            MenuItem::MODERATION_PENDING => (int) ($rawCounts[MenuItem::MODERATION_PENDING] ?? 0),
            MenuItem::MODERATION_APPROVED => (int) ($rawCounts[MenuItem::MODERATION_APPROVED] ?? 0),
            MenuItem::MODERATION_REJECTED => (int) ($rawCounts[MenuItem::MODERATION_REJECTED] ?? 0),
            MenuItem::MODERATION_SUSPENDED => (int) ($rawCounts[MenuItem::MODERATION_SUSPENDED] ?? 0),
        ];

        $selectedRestaurant = null;
        if (! empty($filters['restaurant_profile_id'])) {
            $selectedRestaurant = RestaurantProfile::query()
                ->select(['id', 'name', 'slug', 'approval_status'])
                ->withCount('menuItems')
                ->find((int) $filters['restaurant_profile_id']);
        }

        $query = (clone $baseQuery)
            ->select('menu_items.*')
            ->with([
                'restaurantProfile:id,name,slug,approval_status',
                'category:id,restaurant_profile_id,name',
                'reviewer:id,name,email',
                'variants:id,menu_item_id,name,price,is_available',
            ]);

        if ($effectiveStatus !== null && $effectiveStatus !== '') {
            $query->where('menu_items.moderation_status', $effectiveStatus);
        }

        $this->applySorting($query, $filters['sort'] ?? 'newest');

        $perPage = (int) ($filters['per_page'] ?? 15);
        $paginator = $query->paginate($perPage);

        $paginator->getCollection()->transform(function (MenuItem $item): array {
            $data = $item->toArray();
            $data['image_url'] = $this->resolveMediaUrl($item->image);

            return $data;
        });

        $categories = $this->availableCategories($filters['restaurant_profile_id'] ?? null);

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
            'counts' => $counts,
            'selected_restaurant' => $selectedRestaurant,
            'categories' => $categories,
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['restaurant_profile_id'])) {
            $query->where('menu_items.restaurant_profile_id', (int) $filters['restaurant_profile_id']);
        }

        if (! empty($filters['restaurant_q']) && trim($filters['restaurant_q']) !== '') {
            $restaurantTerm = '%'.trim($filters['restaurant_q']).'%';
            $query->whereHas('restaurantProfile', function (Builder $builder) use ($restaurantTerm): void {
                $builder->where('name', 'like', $restaurantTerm)
                    ->orWhere('slug', 'like', $restaurantTerm);
            });
        }

        if (! empty($filters['q']) && trim($filters['q']) !== '') {
            $term = '%'.trim($filters['q']).'%';
            $query->where(function (Builder $builder) use ($term): void {
                $builder->where('menu_items.name', 'like', $term)
                    ->orWhere('menu_items.description', 'like', $term)
                    ->orWhereHas('restaurantProfile', function (Builder $restaurantQuery) use ($term): void {
                        $restaurantQuery->where('name', 'like', $term);
                    })
                    ->orWhereHas('category', function (Builder $catQuery) use ($term): void {
                        $catQuery->where('name', 'like', $term);
                    });
            });
        }

        if (! empty($filters['menu_category_id'])) {
            $query->where('menu_items.menu_category_id', (int) $filters['menu_category_id']);
        } elseif (! empty($filters['category']) && trim($filters['category']) !== '') {
            $catTerm = '%'.trim($filters['category']).'%';
            $query->whereHas('category', function (Builder $builder) use ($catTerm): void {
                $builder->where('name', 'like', $catTerm);
            });
        }

        if (isset($filters['is_available']) && $filters['is_available'] !== '') {
            $boolVal = in_array($filters['is_available'], ['1', 'true'], true);
            $query->where('menu_items.is_available', $boolVal);
        }

        if (isset($filters['is_featured']) && $filters['is_featured'] !== '') {
            $boolVal = in_array($filters['is_featured'], ['1', 'true'], true);
            $query->where('menu_items.is_featured', $boolVal);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('menu_items.created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('menu_items.created_at', '<=', $filters['date_to']);
        }
    }

    private function applySorting(Builder $query, string $sort): void
    {
        match ($sort) {
            'oldest' => $query->orderBy('menu_items.created_at', 'asc')->orderBy('menu_items.id', 'asc'),
            'name_asc' => $query->orderBy('menu_items.name', 'asc')->orderBy('menu_items.id', 'asc'),
            'name_desc' => $query->orderBy('menu_items.name', 'desc')->orderBy('menu_items.id', 'desc'),
            'restaurant_asc' => $query
                ->leftJoin('restaurant_profiles as rp_sort', 'rp_sort.id', '=', 'menu_items.restaurant_profile_id')
                ->orderBy('rp_sort.name', 'asc')
                ->orderBy('menu_items.name', 'asc')
                ->orderBy('menu_items.id', 'asc'),
            'restaurant_desc' => $query
                ->leftJoin('restaurant_profiles as rp_sort', 'rp_sort.id', '=', 'menu_items.restaurant_profile_id')
                ->orderBy('rp_sort.name', 'desc')
                ->orderBy('menu_items.name', 'asc')
                ->orderBy('menu_items.id', 'desc'),
            'status_asc' => $query->orderBy('menu_items.moderation_status', 'asc')->orderByDesc('menu_items.id'),
            'price_asc' => $query->orderBy('menu_items.base_price', 'asc')->orderBy('menu_items.id', 'asc'),
            'price_desc' => $query->orderBy('menu_items.base_price', 'desc')->orderBy('menu_items.id', 'desc'),
            default => $query->orderByDesc('menu_items.created_at')->orderByDesc('menu_items.id'),
        };
    }

    /**
     * @return list<array{id: int, name: string, restaurant_profile_id: int}>
     */
    private function availableCategories(int|string|null $restaurantProfileId): array
    {
        $query = MenuCategory::query()
            ->select(['id', 'name', 'restaurant_profile_id'])
            ->orderBy('name');

        if (! empty($restaurantProfileId)) {
            $query->where('restaurant_profile_id', (int) $restaurantProfileId);
        }

        return $query->limit(100)->get()->map(fn (MenuCategory $cat) => [
            'id' => $cat->id,
            'name' => $cat->name,
            'restaurant_profile_id' => $cat->restaurant_profile_id,
        ])->values()->all();
    }

    private function resolveMediaUrl(?string $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $trimmed = trim($path);
        if (preg_match('/^(https?:\/\/|data:|\/)/i', $trimmed)) {
            return $trimmed;
        }

        return '/storage/'.ltrim($trimmed, '/');
    }
}
