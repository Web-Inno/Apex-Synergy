<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryPartnerProfile;
use App\Models\Order;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\User;
use App\Services\RestaurantMarketplaceEligibilityService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminListController extends Controller
{
    public function restaurants(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.restaurants.index');
        }

        $filters = $request->validate([
            'approval_status' => ['nullable', 'string', Rule::in(['pending', 'approved', 'rejected', 'suspended'])],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $baseQuery = RestaurantProfile::query();

        if (! empty($filters['q']) && trim($filters['q']) !== '') {
            $term = '%'.trim($filters['q']).'%';
            $baseQuery->where(function (Builder $builder) use ($term): void {
                $builder
                    ->where('name', 'like', $term)
                    ->orWhere('slug', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('nrc_number', 'like', $term)
                    ->orWhereHas('user', function (Builder $userQuery) use ($term): void {
                        $userQuery
                            ->where('name', 'like', $term)
                            ->orWhere('email', 'like', $term)
                            ->orWhere('phone', 'like', $term);
                    });
            });
        }

        $rawCounts = (clone $baseQuery)
            ->selectRaw('approval_status, COUNT(*) as aggregate')
            ->groupBy('approval_status')
            ->pluck('aggregate', 'approval_status');

        $counts = [
            'all' => (int) $rawCounts->sum(),
            'pending' => (int) ($rawCounts['pending'] ?? 0),
            'approved' => (int) ($rawCounts['approved'] ?? 0),
            'rejected' => (int) ($rawCounts['rejected'] ?? 0),
            'suspended' => (int) ($rawCounts['suspended'] ?? 0),
        ];

        $query = (clone $baseQuery)
            ->select([
                'id',
                'user_id',
                'name',
                'slug',
                'description',
                'logo',
                'cover_image',
                'phone',
                'email',
                'nrc_number',
                'commission_rate',
                'commission_rate_override',
                'approval_status',
                'approved_by',
                'approved_at',
                'created_at',
                'updated_at',
            ])
            ->with('user:id,name,email,phone,status')
            ->withCount(['branches', 'menuItems'])
            ->when(
                $filters['approval_status'] ?? null,
                fn (Builder $builder, string $status) => $builder->where('approval_status', $status)
            );

        $paginator = $query->latest('id')->paginate($this->perPage($filters));
        $paginator->getCollection()->transform(function (RestaurantProfile $restaurant): array {
            $data = $restaurant->toArray();
            $data['logo_url'] = $this->resolvePublicMediaUrl($restaurant->logo);

            return $data;
        });

        return $this->respond($paginator, ['counts' => $counts]);
    }

    public function showRestaurant(
        Request $request,
        RestaurantProfile $restaurant,
        RestaurantMarketplaceEligibilityService $eligibility
    ): JsonResponse|View {
        $restaurant->load([
            'user:id,name,email,phone,status,email_verified_at,phone_verified_at,last_login_at,created_at',
            'approver:id,name,email',
            'cuisineCategories:id,name,slug',
            'branches' => fn ($q) => $q
                ->select([
                    'id',
                    'restaurant_profile_id',
                    'name',
                    'slug',
                    'phone',
                    'email',
                    'address',
                    'city',
                    'township',
                    'landmark',
                    'delivery_radius_km',
                    'minimum_order_amount',
                    'average_preparation_time',
                    'is_main',
                    'approval_status',
                    'operating_status',
                    'location_verification_status',
                    'coverage_suspended',
                    'approved_at',
                    'created_at',
                ])
                ->orderByDesc('is_main')
                ->latest('id'),
            'activeSubscription.plan:id,name,slug,price,billing_cycle,is_lifetime',
            'subscriptions' => fn ($q) => $q
                ->with('plan:id,name,slug,price,billing_cycle,is_lifetime')
                ->latest('id')
                ->limit(5),
            'policyAcceptances' => fn ($q) => $q
                ->with('publicPage:id,slug,title,version')
                ->latest('accepted_at')
                ->limit(10),
        ])->loadCount(['branches', 'menuCategories', 'menuItems']);

        $payload = [
            'id' => $restaurant->id,
            'name' => $restaurant->name,
            'slug' => $restaurant->slug,
            'description' => $restaurant->description,
            'logo_url' => $this->resolvePublicMediaUrl($restaurant->logo),
            'cover_image_url' => $this->resolvePublicMediaUrl($restaurant->cover_image),
            'phone' => $restaurant->phone,
            'email' => $restaurant->email,
            'nrc_number' => $restaurant->nrc_number,
            'commission_rate' => $restaurant->commission_rate,
            'commission_rate_override' => $restaurant->commission_rate_override,
            'commission_override_approved_at' => $restaurant->commission_override_approved_at,
            'approval_status' => $restaurant->approval_status,
            'approved_at' => $restaurant->approved_at,
            'approver' => $restaurant->approver ? [
                'id' => $restaurant->approver->id,
                'name' => $restaurant->approver->name,
                'email' => $restaurant->approver->email,
            ] : null,
            'created_at' => $restaurant->created_at,
            'updated_at' => $restaurant->updated_at,
            'branches_count' => (int) ($restaurant->branches_count ?? 0),
            'menu_categories_count' => (int) ($restaurant->menu_categories_count ?? 0),
            'menu_items_count' => (int) ($restaurant->menu_items_count ?? 0),
            'marketplace_eligible' => $eligibility->canAppearInMarketplace($restaurant),
            'eligibility_failure_reason' => $eligibility->getEligibilityFailureReason($restaurant),
            'user' => $restaurant->user ? [
                'id' => $restaurant->user->id,
                'name' => $restaurant->user->name,
                'email' => $restaurant->user->email,
                'phone' => $restaurant->user->phone,
                'status' => $restaurant->user->status,
                'email_verified_at' => $restaurant->user->email_verified_at,
                'phone_verified_at' => $restaurant->user->phone_verified_at,
                'last_login_at' => $restaurant->user->last_login_at,
                'created_at' => $restaurant->user->created_at,
            ] : null,
            'documents' => [
                'nrc_front' => $this->describeRestaurantDocument($restaurant, 'nrc_front', $restaurant->nrc_front_image),
                'nrc_back' => $this->describeRestaurantDocument($restaurant, 'nrc_back', $restaurant->nrc_back_image),
                'business_document' => $this->describeRestaurantDocument($restaurant, 'business_document', $restaurant->business_document),
            ],
            'cuisines' => $restaurant->cuisineCategories->map(fn ($cuisine) => [
                'id' => $cuisine->id,
                'name' => $cuisine->name,
                'slug' => $cuisine->slug,
            ])->values()->all(),
            'branches' => $restaurant->branches->values()->all(),
            'active_subscription' => $restaurant->activeSubscription,
            'subscriptions' => $restaurant->subscriptions->values()->all(),
            'policy_acceptances' => $restaurant->policyAcceptances->map(fn ($acceptance) => [
                'id' => $acceptance->id,
                'policy_version' => $acceptance->policy_version,
                'accepted_at' => $acceptance->accepted_at,
                'page_title' => $acceptance->publicPage?->title,
                'page_slug' => $acceptance->publicPage?->slug,
            ])->values()->all(),
            'read_only' => true,
        ];

        if ($request->expectsJson()) {
            return response()->json(['data' => $payload]);
        }

        return view('pages.admin.restaurants.show', [
            'restaurantId' => $restaurant->id,
            'restaurantData' => $payload,
        ]);
    }

    public function restaurantDocument(Request $request, RestaurantProfile $restaurant, string $type): StreamedResponse
    {
        $columnMap = [
            'nrc_front' => 'nrc_front_image',
            'nrc_back' => 'nrc_back_image',
            'business_document' => 'business_document',
        ];

        $column = $columnMap[$type] ?? null;
        if (! $column) {
            abort(404);
        }

        $path = $restaurant->{$column};
        if (! is_string($path) || trim($path) === '') {
            abort(404);
        }

        $disk = null;
        if (Storage::disk('local')->exists($path)) {
            $disk = 'local';
        } elseif (Storage::disk('public')->exists($path)) {
            $disk = 'public';
        }

        if (! $disk) {
            abort(404);
        }

        $filename = basename($path);

        return Storage::disk($disk)->response($path, $filename, [
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function branches(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.branches.index');
        }

        $filters = $request->validate([
            'approval_status' => ['nullable', 'string', Rule::in(['pending', 'approved', 'rejected', 'suspended'])],
            'operating_status' => ['nullable', 'string', Rule::in(['online', 'offline', 'busy'])],
            'restaurant_profile_id' => ['nullable', 'integer', 'exists:restaurant_profiles,id'],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = RestaurantBranch::query()
            ->select([
                'id',
                'restaurant_profile_id',
                'name',
                'slug',
                'phone',
                'email',
                'address',
                'city',
                'township',
                'latitude',
                'longitude',
                'delivery_radius_km',
                'business_document',
                'minimum_order_amount',
                'average_preparation_time',
                'is_main',
                'approval_status',
                'operating_status',
                'approved_by',
                'approved_at',
                'created_at',
                'updated_at',
            ])
            ->with('restaurantProfile:id,name,slug,approval_status');

        $this->applySearch($query, $filters['q'] ?? null, ['name', 'slug', 'phone', 'email', 'address', 'city', 'township']);

        $query
            ->when($filters['approval_status'] ?? null, fn (Builder $builder, string $status) => $builder->where('approval_status', $status))
            ->when($filters['operating_status'] ?? null, fn (Builder $builder, string $status) => $builder->where('operating_status', $status))
            ->when($filters['restaurant_profile_id'] ?? null, fn (Builder $builder, int|string $id) => $builder->where('restaurant_profile_id', $id));

        return $this->respond($query->latest('id')->paginate($this->perPage($filters)));
    }

    public function deliveryPartners(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.delivery-partners.index');
        }

        $filters = $request->validate([
            'verification_status' => ['nullable', 'string', Rule::in(['pending', 'approved', 'rejected', 'suspended'])],
            'availability_status' => ['nullable', 'string', Rule::in(['available', 'busy', 'offline'])],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = DeliveryPartnerProfile::query()
            ->select([
                'id',
                'user_id',
                'vehicle_type',
                'vehicle_number',
                'nrc_number',
                'nrc_front_image',
                'nrc_back_image',
                'identity_document',
                'license_document',
                'verification_status',
                'availability_status',
                'current_latitude',
                'current_longitude',
                'location_updated_at',
                'verified_by',
                'verified_at',
                'created_at',
                'updated_at',
            ])
            ->with('user:id,name,email,phone,status');

        if (! empty($filters['q'])) {
            $search = '%'.trim($filters['q']).'%';
            $query->where(function (Builder $builder) use ($search): void {
                $builder
                    ->where('vehicle_number', 'like', $search)
                    ->orWhere('nrc_number', 'like', $search)
                    ->orWhereHas('user', function (Builder $userQuery) use ($search): void {
                        $userQuery->where('name', 'like', $search)
                            ->orWhere('email', 'like', $search)
                            ->orWhere('phone', 'like', $search);
                    });
            });
        }

        $query
            ->when($filters['verification_status'] ?? null, fn (Builder $builder, string $status) => $builder->where('verification_status', $status))
            ->when($filters['availability_status'] ?? null, fn (Builder $builder, string $status) => $builder->where('availability_status', $status));

        return $this->respond($query->latest('id')->paginate($this->perPage($filters)));
    }

    public function subscriptions(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.subscriptions.index');
        }

        $filters = $request->validate([
            'status' => ['nullable', 'string', Rule::in(['pending', 'active', 'scheduled', 'suspended', 'cancelled', 'expired'])],
            'restaurant_profile_id' => ['nullable', 'integer', 'exists:restaurant_profiles,id'],
            'subscription_plan_id' => ['nullable', 'integer', 'exists:subscription_plans,id'],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $now = now();

        $query = RestaurantSubscription::query()
            ->with([
                'restaurantProfile:id,name,slug,phone,email,approval_status',
                'plan:id,name,slug,price,commission_rate,billing_cycle,is_lifetime,is_active',
                'previousPlan:id,name,slug,price,billing_cycle',
                'invoice:id,restaurant_subscription_id,previous_subscription_id,previous_plan_id,invoice_number,amount,original_plan_amount,remaining_unused_value,proration_credit_amount,billing_cycle,upgrade_type,upgrade_reference,status,payment_method,payment_reference,issued_at,due_at,paid_at',
            ]);

        if (! empty($filters['q'])) {
            $search = $filters['q'];
            $query->whereHas('restaurantProfile', function (Builder $builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['status'])) {
            $status = $filters['status'];
            if ($status === 'scheduled') {
                $query->where('status', 'active')
                    ->whereNotNull('starts_at')
                    ->where('starts_at', '>', $now);
            } elseif ($status === 'active') {
                $query->where('status', 'active')
                    ->whereNotNull('starts_at')
                    ->where('starts_at', '<=', $now)
                    ->where(function (Builder $activeQ) use ($now): void {
                        $activeQ->where('ends_at', '>', $now)
                            ->orWhereNull('ends_at');
                    });
            } elseif ($status === 'expired') {
                $query->where(function (Builder $expQ) use ($now): void {
                    $expQ->where('status', 'expired')
                        ->orWhere(function (Builder $overdueQ) use ($now): void {
                            $overdueQ->where('status', 'active')
                                ->whereNotNull('ends_at')
                                ->where('ends_at', '<=', $now);
                        });
                });
            } else {
                $query->where('status', $status);
            }
        }

        $query
            ->when($filters['restaurant_profile_id'] ?? null, fn (Builder $builder, int|string $id) => $builder->where('restaurant_profile_id', $id))
            ->when($filters['subscription_plan_id'] ?? null, fn (Builder $builder, int|string $id) => $builder->where('subscription_plan_id', $id));

        return $this->respond($query->latest('id')->paginate($this->perPage($filters)));
    }

    public function orders(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.orders.index');
        }

        $filters = $request->validate([
            'order_status' => ['nullable', 'string', Rule::in([
                'pending',
                'accepted',
                'preparing',
                'ready_for_pickup',
                'picked_up',
                'on_the_way',
                'delivered',
                'completed',
                'rejected',
                'cancelled',
                'failed',
            ])],
            'payment_status' => ['nullable', 'string', Rule::in([
                'unpaid',
                'pending',
                'paid',
                'failed',
                'partially_refunded',
                'refunded',
            ])],
            'payment_method' => ['nullable', 'string', 'max:30'],
            'restaurant_branch_id' => ['nullable', 'integer', 'exists:restaurant_branches,id'],
            'customer_id' => ['nullable', 'integer', 'exists:users,id'],
            'q' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = Order::query()
            ->with([
                'customer:id,name,email,phone',
                'branch:id,restaurant_profile_id,name,slug,phone',
                'branch.restaurantProfile:id,name,slug',
                'delivery:id,order_id,tracking_token,delivery_partner_id,status,delivery_earning',
                'payments:id,order_id,amount,payment_method,status,paid_at',
            ]);

        $this->applySearch($query, $filters['q'] ?? null, ['order_number', 'recipient_name', 'recipient_phone']);

        $query
            ->when($filters['order_status'] ?? null, fn (Builder $builder, string $status) => $builder->where('order_status', $status))
            ->when($filters['payment_status'] ?? null, fn (Builder $builder, string $status) => $builder->where('payment_status', $status))
            ->when($filters['payment_method'] ?? null, fn (Builder $builder, string $method) => $builder->where('payment_method', $method))
            ->when($filters['restaurant_branch_id'] ?? null, fn (Builder $builder, int|string $id) => $builder->where('restaurant_branch_id', $id))
            ->when($filters['customer_id'] ?? null, fn (Builder $builder, int|string $id) => $builder->where('customer_id', $id))
            ->when($filters['date_from'] ?? null, fn (Builder $builder, string $date) => $builder->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $builder, string $date) => $builder->whereDate('created_at', '<=', $date));

        return $this->respond($query->latest('id')->paginate($this->perPage($filters)));
    }

    public function users(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.users.index');
        }

        $filters = $request->validate([
            'status' => ['nullable', 'string', Rule::in(['active', 'suspended', 'deactivated'])],
            'role' => ['nullable', 'string', 'max:50'],
            'role_id' => ['nullable', 'integer', 'exists:roles,id'],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = User::query()
            ->select([
                'id',
                'role_id',
                'name',
                'email',
                'phone',
                'email_verified_at',
                'phone_verified_at',
                'status',
                'last_login_at',
                'created_at',
                'updated_at',
            ])
            ->with('role:id,slug,name');

        $this->applySearch($query, $filters['q'] ?? null, ['name', 'email', 'phone']);

        $query
            ->when($filters['status'] ?? null, fn (Builder $builder, string $status) => $builder->where('status', $status))
            ->when($filters['role_id'] ?? null, fn (Builder $builder, int|string $id) => $builder->where('role_id', $id))
            ->when($filters['role'] ?? null, fn (Builder $builder, string $slug) => $builder->whereHas('role', fn (Builder $roleQuery) => $roleQuery->where('slug', $slug)));

        return $this->respond($query->latest('id')->paginate($this->perPage($filters)));
    }

    /**
     * @param  list<string>  $columns
     */
    private function applySearch(Builder $query, ?string $search, array $columns): void
    {
        if ($search === null || trim($search) === '') {
            return;
        }

        $term = '%'.trim($search).'%';

        $query->where(function (Builder $builder) use ($term, $columns): void {
            foreach ($columns as $column) {
                $builder->orWhere($column, 'like', $term);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function perPage(array $filters): int
    {
        return (int) ($filters['per_page'] ?? 15);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function respond(LengthAwarePaginator $paginator, array $extra = []): JsonResponse
    {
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
            ...$extra,
        ]);
    }

    private function resolvePublicMediaUrl(?string $path): ?string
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

    /**
     * @return array{available: bool, exists: bool, url: ?string, is_pdf: bool, filename: ?string}
     */
    private function describeRestaurantDocument(RestaurantProfile $restaurant, string $type, ?string $path): array
    {
        if (! is_string($path) || trim($path) === '') {
            return [
                'available' => false,
                'exists' => false,
                'url' => null,
                'is_pdf' => false,
                'filename' => null,
            ];
        }

        $exists = Storage::disk('local')->exists($path) || Storage::disk('public')->exists($path);
        $filename = basename($path);
        $isPdf = str_ends_with(strtolower($filename), '.pdf');

        return [
            'available' => true,
            'exists' => $exists,
            'url' => $exists ? route('admin.restaurants.document', ['restaurant' => $restaurant->id, 'type' => $type]) : null,
            'is_pdf' => $isPdf,
            'filename' => $filename,
        ];
    }
}
