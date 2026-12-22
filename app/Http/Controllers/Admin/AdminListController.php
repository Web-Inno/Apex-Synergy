<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DeliveryPartnerProfile;
use App\Models\DeliveryStatusHistory;
use App\Models\Order;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\SubscriptionInvoice;
use App\Models\User;
use App\Services\Export\ExcelExportService;
use App\Services\RestaurantMarketplaceEligibilityService;
use App\Services\Finance\SubscriptionBillingService;
use App\Services\Subscription\SubscriptionBenefitService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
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

    public function showBranch(Request $request, RestaurantBranch $branch): JsonResponse|View
    {
        $branch->load([
            'restaurantProfile:id,user_id,name,slug,phone,email,approval_status,commission_rate',
            'restaurantProfile.user:id,name,email,phone,status',
            'approver:id,name,email',
            'serviceAreas' => fn ($query) => $query->latest('id'),
            'deliveryZones' => fn ($query) => $query
                ->with('serviceZone:id,name,base_delivery_fee,is_active')
                ->latest('id'),
        ]);

        $approvalHistory = AuditLog::query()
            ->where('auditable_type', RestaurantBranch::class)
            ->where('auditable_id', $branch->id)
            ->with('user:id,name,email')
            ->latest('created_at')
            ->limit(10)
            ->get();

        $payload = [
            'id' => $branch->id,
            'name' => $branch->name,
            'slug' => $branch->slug,
            'phone' => $branch->phone,
            'email' => $branch->email,
            'address' => $branch->address,
            'city' => $branch->city,
            'township' => $branch->township,
            'landmark' => $branch->landmark,
            'latitude' => $branch->latitude,
            'longitude' => $branch->longitude,
            'delivery_radius_km' => $branch->delivery_radius_km,
            'minimum_order_amount' => $branch->minimum_order_amount,
            'average_preparation_time' => $branch->average_preparation_time,
            'is_main' => $branch->is_main,
            'approval_status' => $branch->approval_status,
            'operating_status' => $branch->operating_status,
            'location_verification_status' => $branch->location_verification_status,
            'location_verified_at' => $branch->location_verified_at,
            'coverage_suspended' => $branch->coverage_suspended,
            'approved_at' => $branch->approved_at,
            'created_at' => $branch->created_at,
            'updated_at' => $branch->updated_at,
            'approver' => $branch->approver ? [
                'id' => $branch->approver->id,
                'name' => $branch->approver->name,
                'email' => $branch->approver->email,
            ] : null,
            'restaurant' => $branch->restaurantProfile ? [
                'id' => $branch->restaurantProfile->id,
                'name' => $branch->restaurantProfile->name,
                'slug' => $branch->restaurantProfile->slug,
                'phone' => $branch->restaurantProfile->phone,
                'email' => $branch->restaurantProfile->email,
                'approval_status' => $branch->restaurantProfile->approval_status,
                'commission_rate' => $branch->restaurantProfile->commission_rate,
                'owner' => $branch->restaurantProfile->user ? [
                    'id' => $branch->restaurantProfile->user->id,
                    'name' => $branch->restaurantProfile->user->name,
                    'email' => $branch->restaurantProfile->user->email,
                    'phone' => $branch->restaurantProfile->user->phone,
                    'status' => $branch->restaurantProfile->user->status,
                ] : null,
            ] : null,
            'documents' => [
                'business_document' => $this->describeDocument(
                    $branch->business_document,
                    route('admin.branches.document', ['branch' => $branch->id, 'type' => 'business_document'])
                ),
            ],
            'service_areas' => $branch->serviceAreas->map(fn ($area) => [
                'id' => $area->id,
                'coverage_type' => $area->coverage_type,
                'requested_radius_km' => $area->requested_radius_km,
                'approved_radius_km' => $area->approved_radius_km,
                'admin_max_radius_km' => $area->admin_max_radius_km,
                'status' => $area->status,
                'approved_at' => $area->approved_at,
                'boundary_summary' => $this->summarizeBoundary($area->boundary_geojson),
            ])->values()->all(),
            'delivery_zones' => $branch->deliveryZones->map(fn ($zone) => [
                'id' => $zone->id,
                'service_zone_id' => $zone->service_zone_id,
                'approval_status' => $zone->approval_status,
                'is_active' => $zone->is_active,
                'approved_at' => $zone->approved_at,
                'service_zone' => $zone->serviceZone ? [
                    'id' => $zone->serviceZone->id,
                    'name' => $zone->serviceZone->name,
                    'base_delivery_fee' => $zone->serviceZone->base_delivery_fee,
                    'is_active' => $zone->serviceZone->is_active,
                ] : null,
            ])->values()->all(),
            'approval_history' => $approvalHistory->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'user' => $log->user ? [
                    'id' => $log->user->id,
                    'name' => $log->user->name,
                    'email' => $log->user->email,
                ] : null,
                'old_values' => $log->old_values,
                'new_values' => $log->new_values,
                'created_at' => $log->created_at,
            ])->values()->all(),
            'read_only' => true,
        ];

        if ($request->expectsJson()) {
            return response()->json(['data' => $payload]);
        }

        return view('pages.admin.branches.show', [
            'branchId' => $branch->id,
            'branchData' => $payload,
        ]);
    }

    public function branchDocument(Request $request, RestaurantBranch $branch, string $type): StreamedResponse
    {
        if ($type !== 'business_document') {
            abort(404);
        }

        return $this->streamDocument($branch->business_document);
    }

    public function showDeliveryPartner(Request $request, DeliveryPartnerProfile $deliveryPartner): JsonResponse|View
    {
        $deliveryPartner->load([
            'user:id,name,email,phone,status,email_verified_at,phone_verified_at,last_login_at,created_at',
            'verifier:id,name,email',
            'deliveryZones.serviceZone:id,name,base_delivery_fee,is_active',
        ]);

        $deliveryStats = $deliveryPartner->deliveries()
            ->selectRaw(
                "COUNT(*) as total,
                SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status IN ('assigned', 'accepted', 'picked_up', 'on_the_way') THEN 1 ELSE 0 END) as active,
                COALESCE(SUM(delivery_earning), 0) as total_earnings,
                COALESCE(SUM(cash_collected), 0) as total_cash_collected"
            )
            ->first();

        $recentDeliveries = $deliveryPartner->deliveries()
            ->with('order:id,order_number,total_amount,order_status,payment_status')
            ->latest('id')
            ->limit(10)
            ->get([
                'id',
                'order_id',
                'status',
                'delivery_earning',
                'cash_collected',
                'assigned_at',
                'picked_up_at',
                'delivered_at',
            ]);

        $approvalHistory = AuditLog::query()
            ->where('auditable_type', DeliveryPartnerProfile::class)
            ->where('auditable_id', $deliveryPartner->id)
            ->with('user:id,name,email')
            ->latest('created_at')
            ->limit(10)
            ->get();

        $documentTypes = [
            'nrc_front' => 'nrc_front_image',
            'nrc_back' => 'nrc_back_image',
            'identity_document' => 'identity_document',
            'license_document' => 'license_document',
        ];

        $documents = [];
        foreach ($documentTypes as $type => $column) {
            $documents[$type] = $this->describeDocument(
                $deliveryPartner->{$column},
                route('admin.delivery-partners.document', ['deliveryPartner' => $deliveryPartner->id, 'type' => $type])
            );
        }

        $payload = [
            'id' => $deliveryPartner->id,
            'vehicle_type' => $deliveryPartner->vehicle_type,
            'vehicle_number' => $deliveryPartner->vehicle_number,
            'nrc_number' => $deliveryPartner->nrc_number,
            'verification_status' => $deliveryPartner->verification_status,
            'availability_status' => $deliveryPartner->availability_status,
            'current_latitude' => $deliveryPartner->current_latitude,
            'current_longitude' => $deliveryPartner->current_longitude,
            'location_updated_at' => $deliveryPartner->location_updated_at,
            'verified_at' => $deliveryPartner->verified_at,
            'created_at' => $deliveryPartner->created_at,
            'updated_at' => $deliveryPartner->updated_at,
            'user' => $deliveryPartner->user ? [
                'id' => $deliveryPartner->user->id,
                'name' => $deliveryPartner->user->name,
                'email' => $deliveryPartner->user->email,
                'phone' => $deliveryPartner->user->phone,
                'status' => $deliveryPartner->user->status,
                'email_verified_at' => $deliveryPartner->user->email_verified_at,
                'phone_verified_at' => $deliveryPartner->user->phone_verified_at,
                'last_login_at' => $deliveryPartner->user->last_login_at,
                'created_at' => $deliveryPartner->user->created_at,
            ] : null,
            'verifier' => $deliveryPartner->verifier ? [
                'id' => $deliveryPartner->verifier->id,
                'name' => $deliveryPartner->verifier->name,
                'email' => $deliveryPartner->verifier->email,
            ] : null,
            'documents' => $documents,
            'delivery_zones' => $deliveryPartner->deliveryZones->map(fn ($zone) => [
                'id' => $zone->id,
                'service_zone_id' => $zone->service_zone_id,
                'is_active' => $zone->is_active,
                'service_zone' => $zone->serviceZone ? [
                    'id' => $zone->serviceZone->id,
                    'name' => $zone->serviceZone->name,
                    'base_delivery_fee' => $zone->serviceZone->base_delivery_fee,
                    'is_active' => $zone->serviceZone->is_active,
                ] : null,
            ])->values()->all(),
            'delivery_summary' => [
                'total_deliveries' => (int) ($deliveryStats->total ?? 0),
                'completed_deliveries' => (int) ($deliveryStats->completed ?? 0),
                'active_deliveries' => (int) ($deliveryStats->active ?? 0),
                'total_earnings' => round((float) ($deliveryStats->total_earnings ?? 0), 2),
                'total_cash_collected' => round((float) ($deliveryStats->total_cash_collected ?? 0), 2),
            ],
            'recent_deliveries' => $recentDeliveries->map(fn ($delivery) => [
                'id' => $delivery->id,
                'status' => $delivery->status,
                'delivery_earning' => $delivery->delivery_earning,
                'cash_collected' => $delivery->cash_collected,
                'assigned_at' => $delivery->assigned_at,
                'picked_up_at' => $delivery->picked_up_at,
                'delivered_at' => $delivery->delivered_at,
                'order' => $delivery->order ? [
                    'id' => $delivery->order->id,
                    'order_number' => $delivery->order->order_number,
                    'total_amount' => $delivery->order->total_amount,
                    'order_status' => $delivery->order->order_status,
                    'payment_status' => $delivery->order->payment_status,
                ] : null,
            ])->values()->all(),
            'approval_history' => $approvalHistory->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'user' => $log->user ? [
                    'id' => $log->user->id,
                    'name' => $log->user->name,
                    'email' => $log->user->email,
                ] : null,
                'old_values' => $log->old_values,
                'new_values' => $log->new_values,
                'created_at' => $log->created_at,
            ])->values()->all(),
            'read_only' => true,
        ];

        if ($request->expectsJson()) {
            return response()->json(['data' => $payload]);
        }

        return view('pages.admin.delivery-partners.show', [
            'deliveryPartnerId' => $deliveryPartner->id,
            'deliveryPartnerData' => $payload,
        ]);
    }

    public function deliveryPartnerDocument(Request $request, DeliveryPartnerProfile $deliveryPartner, string $type): StreamedResponse
    {
        $columnMap = [
            'nrc_front' => 'nrc_front_image',
            'nrc_back' => 'nrc_back_image',
            'identity_document' => 'identity_document',
            'license_document' => 'license_document',
        ];

        $column = $columnMap[$type] ?? null;
        if (! $column) {
            abort(404);
        }

        return $this->streamDocument($deliveryPartner->{$column});
    }

    public function showSubscription(Request $request, RestaurantSubscription $subscription): JsonResponse|View
    {
        $subscription->load([
            'restaurantProfile:id,user_id,name,slug,phone,email,approval_status',
            'restaurantProfile.user:id,name,email,phone,status',
            'plan:id,name,slug,price,commission_rate,billing_cycle,is_lifetime,is_active,max_branches,max_menu_items',
            'invoice.verifier:id,name,email',
        ]);

        $plan = $subscription->plan;
        $invoice = $subscription->invoice;
        $planPrice = round((float) ($plan?->price ?? 0), 2);
        $isComplimentary = (bool) $subscription->is_complimentary;
        $invoicePaid = $invoice !== null && $invoice->status === SubscriptionInvoice::STATUS_PAID;
        $hasPaymentReference = is_string($invoice?->payment_reference) && trim($invoice->payment_reference) !== '';
        $requiresPayment = $planPrice > 0 && ! $isComplimentary;
        $paymentConfirmed = $isComplimentary || $planPrice <= 0 || $invoicePaid;
        $canActivate = ! $requiresPayment || $invoicePaid;

        $blockReason = null;
        if (! $canActivate) {
            $blockReason = 'Verify the paid subscription invoice before activation. A payment reference by itself is not verification.';
        }

        $billing = app(SubscriptionBillingService::class);
        $benefits = app(SubscriptionBenefitService::class);
        $maxRadiusKm = $benefits->getPlanMaximumDeliveryRadius($plan);
        $current = RestaurantSubscription::query()
            ->where('restaurant_profile_id', $subscription->restaurant_profile_id)
            ->whereKeyNot($subscription->id)
            ->where('status', 'active')
            ->whereNotNull('starts_at')
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>', now())
            ->latest('ends_at')
            ->first();
        $projectedStart = $current?->ends_at ?? $billing->newActivationStart();
        $projectedEnd = $plan ? $billing->endsAt($plan, $projectedStart) : null;

        $approvalHistory = AuditLog::query()
            ->where('auditable_type', RestaurantSubscription::class)
            ->where('auditable_id', $subscription->id)
            ->with('user:id,name,email')
            ->latest('created_at')
            ->limit(10)
            ->get();

        $payload = [
            'id' => $subscription->id,
            'status' => $subscription->status,
            'is_complimentary' => $subscription->is_complimentary,
            'starts_at' => $subscription->starts_at,
            'ends_at' => $subscription->ends_at,
            'suspension_reason' => $subscription->suspension_reason,
            'max_branches_snapshot' => $subscription->max_branches_snapshot,
            'max_menu_items_snapshot' => $subscription->max_menu_items_snapshot,
            'commission_rate_snapshot' => $subscription->commission_rate_snapshot,
            'created_at' => $subscription->created_at,
            'updated_at' => $subscription->updated_at,
            'restaurant' => $subscription->restaurantProfile ? [
                'id' => $subscription->restaurantProfile->id,
                'name' => $subscription->restaurantProfile->name,
                'slug' => $subscription->restaurantProfile->slug,
                'phone' => $subscription->restaurantProfile->phone,
                'email' => $subscription->restaurantProfile->email,
                'approval_status' => $subscription->restaurantProfile->approval_status,
                'owner' => $subscription->restaurantProfile->user ? [
                    'id' => $subscription->restaurantProfile->user->id,
                    'name' => $subscription->restaurantProfile->user->name,
                    'email' => $subscription->restaurantProfile->user->email,
                    'phone' => $subscription->restaurantProfile->user->phone,
                    'status' => $subscription->restaurantProfile->user->status,
                ] : null,
            ] : null,
            'plan' => $plan ? [
                'id' => $plan->id,
                'name' => $plan->name,
                'slug' => $plan->slug,
                'price' => $plan->price,
                'commission_rate' => $plan->commission_rate,
                'billing_cycle' => $plan->billing_cycle,
                'is_lifetime' => $plan->is_lifetime,
                'is_active' => $plan->is_active,
                'max_branches' => $plan->max_branches,
                'max_menu_items' => $plan->max_menu_items,
                'max_delivery_radius_km' => $maxRadiusKm,
            ] : null,
            'invoice' => $invoice ? [
                'id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'amount' => $invoice->amount,
                'billing_cycle' => $invoice->billing_cycle,
                'status' => $invoice->status,
                'payment_method' => $invoice->payment_method,
                'payment_reference' => $invoice->payment_reference,
                'issued_at' => $invoice->issued_at,
                'due_at' => $invoice->due_at,
                'paid_at' => $invoice->paid_at,
                'verifier' => $invoice->verifier ? [
                    'id' => $invoice->verifier->id,
                    'name' => $invoice->verifier->name,
                    'email' => $invoice->verifier->email,
                ] : null,
            ] : null,
            'activation' => [
                'plan_price' => $planPrice,
                'is_free' => $planPrice <= 0,
                'is_complimentary' => $isComplimentary,
                'requires_payment' => $requiresPayment,
                'invoice_paid' => $invoicePaid,
                'payment_reference_present' => $hasPaymentReference,
                'payment_confirmed' => $paymentConfirmed,
                'can_activate' => $canActivate,
                'block_reason' => $blockReason,
                'mode' => $current ? 'renewal' : ($projectedStart->isToday() ? 'scheduled_today' : 'scheduled_next_day'),
                'effective_starts_at' => $projectedStart,
                'effective_ends_at' => $projectedEnd,
                'schedule_message' => $current
                    ? 'Payment verification queues this renewal at the current subscription end; it will not overlap the current term.'
                    : 'Activation is scheduled by the server at 10:00 in the business timezone.',
            ],
            'approval_history' => $approvalHistory->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'user' => $log->user ? [
                    'id' => $log->user->id,
                    'name' => $log->user->name,
                    'email' => $log->user->email,
                ] : null,
                'old_values' => $log->old_values,
                'new_values' => $log->new_values,
                'created_at' => $log->created_at,
            ])->values()->all(),
            'read_only' => true,
        ];

        if ($request->expectsJson()) {
            return response()->json(['data' => $payload]);
        }

        return view('pages.admin.subscriptions.show', [
            'subscriptionId' => $subscription->id,
            'subscriptionData' => $payload,
        ]);
    }

    public function showOrder(Request $request, Order $order): JsonResponse|View
    {
        $order->load([
            'customer:id,name,email,phone,status,created_at',
            'branch:id,restaurant_profile_id,name,slug,phone,email,address,city,township',
            'branch.restaurantProfile:id,name,slug,phone,email,approval_status',
            'items' => fn ($query) => $query->with('addons')->orderBy('id'),
            'payments' => fn ($query) => $query
                ->with([
                    'verifier:id,name',
                    'refunds' => fn ($refundQuery) => $refundQuery
                        ->with(['requester:id,name', 'processor:id,name', 'orderItem:id,item_name'])
                        ->latest('id'),
                ])
                ->latest('id'),
            'delivery' => fn ($query) => $query->with('deliveryPartner.user:id,name,email,phone'),
            'statusHistories' => fn ($query) => $query->with('changer:id,name')->latest('created_at'),
            'taxDetails',
        ]);

        $delivery = $order->delivery;

        $deliveryHistory = $delivery !== null
            ? DeliveryStatusHistory::query()
                ->where('delivery_id', $delivery->id)
                ->with('changer:id,name')
                ->latest('created_at')
                ->get()
            : collect();

        $payload = [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'order_status' => $order->order_status,
            'payment_status' => $order->payment_status,
            'payment_method' => $order->payment_method,
            'subtotal' => $order->subtotal,
            'delivery_fee' => $order->delivery_fee,
            'service_fee' => $order->service_fee,
            'discount_amount' => $order->discount_amount,
            'tax_amount' => $order->tax_amount,
            'total_amount' => $order->total_amount,
            'commission_rate' => $order->commission_rate,
            'commission_amount' => $order->commission_amount,
            'restaurant_earning' => $order->restaurant_earning,
            'rider_earning' => $order->rider_earning,
            'delivery_margin' => $order->delivery_margin,
            'recipient_name' => $order->recipient_name,
            'recipient_phone' => $order->recipient_phone,
            'delivery_address' => $order->delivery_address,
            'delivery_latitude' => $order->delivery_latitude,
            'delivery_longitude' => $order->delivery_longitude,
            'customer_note' => $order->customer_note,
            'cancellation_reason' => $order->cancellation_reason,
            'placed_at' => $order->placed_at,
            'accepted_at' => $order->accepted_at,
            'completed_at' => $order->completed_at,
            'created_at' => $order->created_at,
            'updated_at' => $order->updated_at,
            'customer' => $order->customer ? [
                'id' => $order->customer->id,
                'name' => $order->customer->name,
                'email' => $order->customer->email,
                'phone' => $order->customer->phone,
                'status' => $order->customer->status,
                'created_at' => $order->customer->created_at,
            ] : null,
            'restaurant' => $order->branch ? [
                'branch_id' => $order->branch->id,
                'branch_name' => $order->branch->name,
                'branch_slug' => $order->branch->slug,
                'branch_phone' => $order->branch->phone,
                'branch_email' => $order->branch->email,
                'branch_address' => $order->branch->address,
                'city' => $order->branch->city,
                'township' => $order->branch->township,
                'restaurant_profile_id' => $order->branch->restaurantProfile?->id,
                'restaurant_name' => $order->branch->restaurantProfile?->name,
                'restaurant_slug' => $order->branch->restaurantProfile?->slug,
                'restaurant_phone' => $order->branch->restaurantProfile?->phone,
                'restaurant_email' => $order->branch->restaurantProfile?->email,
                'restaurant_approval_status' => $order->branch->restaurantProfile?->approval_status,
            ] : null,
            'items' => $order->items->map(fn ($item) => [
                'id' => $item->id,
                'item_name' => $item->item_name,
                'variant_name' => $item->variant_name,
                'unit_price' => $item->unit_price,
                'quantity' => $item->quantity,
                'refunded_quantity' => $item->refunded_quantity,
                'addon_total' => $item->addon_total,
                'line_total' => $item->line_total,
                'special_instructions' => $item->special_instructions,
                'addons' => $item->addons->map(fn ($addon) => [
                    'id' => $addon->id,
                    'addon_name' => $addon->addon_name,
                    'unit_price' => $addon->unit_price,
                    'quantity' => $addon->quantity,
                ])->values()->all(),
            ])->values()->all(),
            'tax_details' => $order->taxDetails->map(fn ($detail) => [
                'id' => $detail->id,
                'transaction_type' => $detail->transaction_type,
                'rate_percent_snapshot' => $detail->rate_percent_snapshot,
                'taxable_base' => $detail->taxable_base,
                'tax_amount' => $detail->tax_amount,
                'refunded_tax_amount' => $detail->refunded_tax_amount,
            ])->values()->all(),
            'payments' => $order->payments->map(fn ($payment) => [
                'id' => $payment->id,
                'payment_method' => $payment->payment_method,
                'transaction_reference' => $payment->transaction_reference,
                'amount' => $payment->amount,
                'status' => $payment->status,
                'paid_at' => $payment->paid_at,
                'created_at' => $payment->created_at,
                'verifier' => $payment->verifier ? [
                    'id' => $payment->verifier->id,
                    'name' => $payment->verifier->name,
                ] : null,
                'refunds' => $payment->refunds->map(fn ($refund) => [
                    'id' => $refund->id,
                    'amount' => $refund->amount,
                    'refund_type' => $refund->refund_type,
                    'quantity' => $refund->quantity,
                    'tax_refund_amount' => $refund->tax_refund_amount,
                    'status' => $refund->status,
                    'reason' => $refund->reason,
                    'processed_at' => $refund->processed_at,
                    'created_at' => $refund->created_at,
                    'order_item' => $refund->orderItem ? [
                        'id' => $refund->orderItem->id,
                        'item_name' => $refund->orderItem->item_name,
                    ] : null,
                    'requester' => $refund->requester ? [
                        'id' => $refund->requester->id,
                        'name' => $refund->requester->name,
                    ] : null,
                    'processor' => $refund->processor ? [
                        'id' => $refund->processor->id,
                        'name' => $refund->processor->name,
                    ] : null,
                ])->values()->all(),
            ])->values()->all(),
            'delivery' => $delivery ? [
                'id' => $delivery->id,
                'tracking_token' => $delivery->tracking_token,
                'status' => $delivery->status,
                'delivery_earning' => $delivery->delivery_earning,
                'distance_km' => $delivery->distance_km,
                'distance_source' => $delivery->distance_source,
                'cash_collected' => $delivery->cash_collected,
                'cash_collected_recorded_at' => $delivery->cash_collected_recorded_at,
                'assigned_at' => $delivery->assigned_at,
                'accepted_at' => $delivery->accepted_at,
                'picked_up_at' => $delivery->picked_up_at,
                'delivered_at' => $delivery->delivered_at,
                'failure_reason' => $delivery->failure_reason,
                'partner' => $delivery->deliveryPartner?->user ? [
                    'id' => $delivery->deliveryPartner->id,
                    'name' => $delivery->deliveryPartner->user->name,
                    'email' => $delivery->deliveryPartner->user->email,
                    'phone' => $delivery->deliveryPartner->user->phone,
                    'vehicle_type' => $delivery->deliveryPartner->vehicle_type,
                    'vehicle_number' => $delivery->deliveryPartner->vehicle_number,
                ] : null,
            ] : null,
            'order_status_history' => $order->statusHistories->map(fn ($history) => [
                'id' => $history->id,
                'previous_status' => $history->previous_status,
                'new_status' => $history->new_status,
                'remarks' => $history->remarks,
                'created_at' => $history->created_at,
                'changed_by' => $history->changer ? [
                    'id' => $history->changer->id,
                    'name' => $history->changer->name,
                ] : null,
            ])->values()->all(),
            'delivery_status_history' => $deliveryHistory->map(fn ($history) => [
                'id' => $history->id,
                'previous_status' => $history->previous_status,
                'new_status' => $history->new_status,
                'remarks' => $history->remarks,
                'created_at' => $history->created_at,
                'changed_by' => $history->changer ? [
                    'id' => $history->changer->id,
                    'name' => $history->changer->name,
                ] : null,
            ])->values()->all(),
            'read_only' => true,
        ];

        if ($request->expectsJson()) {
            return response()->json(['data' => $payload]);
        }

        return view('pages.admin.orders.show', [
            'orderId' => $order->id,
            'orderData' => $payload,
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

        return $this->streamDocument($restaurant->{$column});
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
            ->with('user:id,name,email,phone,status,avatar');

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

        $paginator = $query->latest('id')->paginate($this->perPage($filters));
        $paginator->getCollection()->transform(function (DeliveryPartnerProfile $partner): array {
            $data = $partner->toArray();
            $data['avatar_url'] = $this->resolvePublicMediaUrl($partner->user?->avatar);

            return $data;
        });

        return $this->respond($paginator);
    }

    public function subscriptions(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.subscriptions.index');
        }

        $filters = $request->validate([
            'status' => ['nullable', 'string', Rule::in(['pending', 'active', 'suspended', 'cancelled', 'expired'])],
            'restaurant_profile_id' => ['nullable', 'integer', 'exists:restaurant_profiles,id'],
            'subscription_plan_id' => ['nullable', 'integer', 'exists:subscription_plans,id'],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = RestaurantSubscription::query()
            ->with([
                'restaurantProfile:id,name,slug,phone,email,approval_status',
                'plan:id,name,slug,price,commission_rate,billing_cycle,is_lifetime,is_active',
                'invoice:id,restaurant_subscription_id,invoice_number,amount,status,payment_method,payment_reference,paid_at',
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

        $paginator = $query->latest('id')->paginate($this->perPage($filters));
        $billing = app(SubscriptionBillingService::class);
        $benefits = app(SubscriptionBenefitService::class);

        $paginator->getCollection()->transform(function (RestaurantSubscription $subscription) use ($billing, $benefits): array {
            $arr = $subscription->toArray();
            $plan = $subscription->plan;
            $planPrice = round((float) ($plan?->price ?? 0), 2);
            $isComplimentary = (bool) $subscription->is_complimentary;
            $invoicePaid = $subscription->invoice !== null && $subscription->invoice->status === SubscriptionInvoice::STATUS_PAID;
            $requiresPayment = $planPrice > 0 && ! $isComplimentary;
            $canActivate = ! $requiresPayment || $invoicePaid;

            $current = RestaurantSubscription::query()
                ->where('restaurant_profile_id', $subscription->restaurant_profile_id)
                ->whereKeyNot($subscription->id)
                ->where('status', 'active')
                ->whereNotNull('starts_at')
                ->where('starts_at', '<=', now())
                ->where('ends_at', '>', now())
                ->latest('ends_at')
                ->first();
            $projectedStart = $current?->ends_at ?? $billing->newActivationStart();
            $projectedEnd = $plan ? $billing->endsAt($plan, $projectedStart) : null;

            if (isset($arr['plan']) && is_array($arr['plan'])) {
                $arr['plan']['max_delivery_radius_km'] = $benefits->getPlanMaximumDeliveryRadius($plan);
            }

            $arr['activation'] = [
                'requires_payment' => $requiresPayment,
                'invoice_paid' => $invoicePaid,
                'can_activate' => $canActivate,
                'effective_starts_at' => $projectedStart->toIso8601String(),
                'effective_ends_at' => $projectedEnd?->toIso8601String(),
                'schedule_message' => $current
                    ? 'Stacked renewal: starts automatically when current coverage ends.'
                    : 'Scheduled by server at 10:00 in the business timezone.',
            ];

            return $arr;
        });

        return $this->respond($paginator);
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

    public function exportOrders(Request $request, ExcelExportService $excel): BinaryFileResponse
    {
        $filters = $request->validate([
            'order_status' => ['nullable', 'string'],
            'payment_status' => ['nullable', 'string'],
            'payment_method' => ['nullable', 'string', 'max:30'],
            'q' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $query = Order::query()
            ->with([
                'customer:id,name,phone',
                'branch:id,restaurant_profile_id,name',
                'branch.restaurantProfile:id,name',
            ]);

        $this->applySearch($query, $filters['q'] ?? null, ['order_number', 'recipient_name', 'recipient_phone']);

        $query
            ->when($filters['order_status'] ?? null, fn (Builder $builder, string $status) => $builder->where('order_status', $status))
            ->when($filters['payment_status'] ?? null, fn (Builder $builder, string $status) => $builder->where('payment_status', $status))
            ->when($filters['payment_method'] ?? null, fn (Builder $builder, string $method) => $builder->where('payment_method', $method))
            ->when($filters['date_from'] ?? null, fn (Builder $builder, string $date) => $builder->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $builder, string $date) => $builder->whereDate('created_at', '<=', $date));

        $rows = [];
        $query->latest('id')->limit(10000)->get()->each(function (Order $order) use (&$rows): void {
            $rows[] = [
                $order->order_number,
                $order->customer?->name ?? $order->recipient_name,
                $order->branch?->restaurantProfile?->name,
                $order->branch?->name,
                (float) $order->subtotal,
                (float) $order->delivery_fee,
                (float) $order->discount_amount,
                (float) $order->tax_amount,
                (float) $order->total_amount,
                (float) $order->commission_amount,
                $order->payment_method,
                ucfirst((string) $order->payment_status),
                ucfirst(str_replace('_', ' ', (string) $order->order_status)),
                $order->placed_at?->format('Y-m-d H:i:s') ?? $order->created_at?->format('Y-m-d H:i:s'),
            ];
        });

        return $excel->download('orders-'.now()->format('Y-m-d').'.xlsx', [
            [
                'name' => 'Orders',
                'headers' => [
                    'Order Number',
                    'Customer',
                    'Restaurant',
                    'Branch',
                    'Subtotal (MMK)',
                    'Delivery Fee (MMK)',
                    'Discount (MMK)',
                    'Tax (MMK)',
                    'Total (MMK)',
                    'Commission (MMK)',
                    'Payment Method',
                    'Payment Status',
                    'Order Status',
                    'Placed At',
                ],
                'rows' => $rows,
            ],
        ]);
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
        return $this->describeDocument(
            $path,
            route('admin.restaurants.document', ['restaurant' => $restaurant->id, 'type' => $type])
        );
    }

    /**
     * @return array{available: bool, exists: bool, url: ?string, is_pdf: bool, filename: ?string}
     */
    private function describeDocument(?string $path, ?string $url): array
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
            'url' => $exists ? $url : null,
            'is_pdf' => $isPdf,
            'filename' => $filename,
        ];
    }

    private function streamDocument(?string $path): StreamedResponse
    {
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

    /**
     * @return array{present: bool, type: ?string, point_count: int}
     */
    private function summarizeBoundary(mixed $boundary): array
    {
        if (! is_array($boundary) || $boundary === []) {
            return ['present' => false, 'type' => null, 'point_count' => 0];
        }

        $countPoints = function (mixed $coordinates) use (&$countPoints): int {
            if (! is_array($coordinates)) {
                return 0;
            }

            if (isset($coordinates[0], $coordinates[1]) && is_numeric($coordinates[0]) && is_numeric($coordinates[1])) {
                return 1;
            }

            $total = 0;
            foreach ($coordinates as $coordinate) {
                $total += $countPoints($coordinate);
            }

            return $total;
        };

        $coordinates = $boundary['coordinates'] ?? [];
        $type = is_string($boundary['type'] ?? null) ? $boundary['type'] : null;

        return [
            'present' => true,
            'type' => $type,
            'point_count' => $countPoints($coordinates),
        ];
    }
}
