<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryPartnerProfile;
use App\Models\Order;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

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

        $query = RestaurantProfile::query()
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
                'commission_rate',
                'approval_status',
                'approved_by',
                'approved_at',
                'created_at',
                'updated_at',
            ])
            ->with('user:id,name,email,phone,status');

        $this->applySearch($query, $filters['q'] ?? null, ['name', 'slug', 'phone', 'email']);

        $query->when($filters['approval_status'] ?? null, fn (Builder $builder, string $status) => $builder->where('approval_status', $status));

        return $this->respond($query->latest('id')->paginate($this->perPage($filters)));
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
            'status' => ['nullable', 'string', Rule::in(['pending', 'active', 'cancelled', 'expired'])],
            'restaurant_profile_id' => ['nullable', 'integer', 'exists:restaurant_profiles,id'],
            'subscription_plan_id' => ['nullable', 'integer', 'exists:subscription_plans,id'],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = RestaurantSubscription::query()
            ->with([
                'restaurantProfile:id,name,slug,phone,email,approval_status',
                'plan:id,name,slug,price,billing_cycle,is_lifetime,is_active',
            ]);

        if (! empty($filters['q'])) {
            $search = $filters['q'];
            $query->whereHas('restaurantProfile', function (Builder $builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        $query
            ->when($filters['status'] ?? null, fn (Builder $builder, string $status) => $builder->where('status', $status))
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

    private function respond(LengthAwarePaginator $paginator): JsonResponse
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
        ]);
    }
}
