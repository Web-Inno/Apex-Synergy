<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryPartnerProfile;
use App\Models\Order;
use App\Models\RestaurantBranch;
use App\Models\RestaurantDeliveryZone;
use App\Models\RestaurantServiceArea;
use App\Models\RiderDeliveryZone;
use App\Models\ServiceZone;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LocationManagementController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit
    ) {}

    public function verifyBranchLocation(Request $request, RestaurantBranch $branch): JsonResponse
    {
        $validated = $request->validate([
            'location_verification_status' => ['required', 'string', Rule::in(['verified', 'rejected', 'pending'])],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'coverage_suspended' => ['sometimes', 'boolean'],
        ]);

        $old = $branch->only(['latitude', 'longitude', 'location_verification_status', 'coverage_suspended']);

        $branch->forceFill([
            'latitude' => $validated['latitude'] ?? $branch->latitude,
            'longitude' => $validated['longitude'] ?? $branch->longitude,
            'location_verification_status' => $validated['location_verification_status'],
            'location_verified_by' => $validated['location_verification_status'] === 'verified' ? $request->user()->id : null,
            'location_verified_at' => $validated['location_verification_status'] === 'verified' ? now() : null,
            'coverage_suspended' => $validated['coverage_suspended'] ?? $branch->coverage_suspended,
        ])->save();

        $this->audit->record($request, 'branch.location.verified', 'restaurant_branches', $branch, $old, $branch->only(['latitude', 'longitude', 'location_verification_status', 'coverage_suspended']));

        return response()->json(['data' => $branch->refresh()]);
    }

    public function upsertServiceArea(Request $request, RestaurantBranch $branch): JsonResponse
    {
        $validated = $request->validate([
            'coverage_type' => ['required', 'string', Rule::in(['radius', 'polygon', 'hybrid'])],
            'requested_radius_km' => ['required', 'numeric', 'min:0.5', 'max:50'],
            'approved_radius_km' => ['nullable', 'numeric', 'min:0.5', 'max:50'],
            'admin_max_radius_km' => ['nullable', 'numeric', 'min:0.5', 'max:50'],
            'boundary_geojson' => ['nullable', 'array'],
            'status' => ['required', 'string', Rule::in(['pending', 'approved', 'rejected', 'suspended'])],
        ]);

        $area = RestaurantServiceArea::query()->updateOrCreate(
            ['restaurant_branch_id' => $branch->id],
            [
                ...$validated,
                'approved_by' => $validated['status'] === 'approved' ? $request->user()->id : null,
                'approved_at' => $validated['status'] === 'approved' ? now() : null,
            ]
        );

        return response()->json(['data' => $area]);
    }

    public function syncBranchZones(Request $request, RestaurantBranch $branch): JsonResponse
    {
        $validated = $request->validate([
            'service_zone_ids' => ['required', 'array'],
            'service_zone_ids.*' => ['integer', 'distinct', 'exists:service_zones,id'],
        ]);

        DB::transaction(function () use ($request, $branch, $validated): void {
            $lockedBranch = RestaurantBranch::query()->whereKey($branch->id)->lockForUpdate()->firstOrFail();
            $zoneIds = collect($validated['service_zone_ids'])->map(fn ($id) => (int) $id)->sort()->values();
            $activeIds = ServiceZone::query()->whereIn('id', $zoneIds)->where('is_active', true)->lockForUpdate()->pluck('id')->sort()->values();
            if ($activeIds->all() !== $zoneIds->all()) {
                abort(422, 'Only active service zones can be assigned to a branch.');
            }
            $old = RestaurantDeliveryZone::query()->where('restaurant_branch_id', $lockedBranch->id)->pluck('service_zone_id')->sort()->values()->all();
            RestaurantDeliveryZone::query()->where('restaurant_branch_id', $lockedBranch->id)->delete();

            foreach ($zoneIds as $zoneId) {
                RestaurantDeliveryZone::create([
                    'restaurant_branch_id' => $branch->id,
                    'service_zone_id' => $zoneId,
                    'approval_status' => 'approved',
                    'is_active' => true,
                    'approved_by' => $request->user()->id,
                    'approved_at' => now(),
                ]);
            }
            $this->audit->record($request, 'branch.delivery_zones.synced', 'restaurant_branches', $lockedBranch,
                ['service_zone_ids' => $old], ['service_zone_ids' => $zoneIds->all()]);
        });

        return response()->json([
            'data' => RestaurantDeliveryZone::query()
                ->where('restaurant_branch_id', $branch->id)
                ->with('serviceZone:id,name')
                ->get(),
        ]);
    }

    public function syncRiderZones(Request $request, DeliveryPartnerProfile $deliveryPartner): JsonResponse
    {
        $validated = $request->validate([
            'service_zone_ids' => ['required', 'array'],
            'service_zone_ids.*' => ['integer', 'distinct', 'exists:service_zones,id'],
        ]);

        DB::transaction(function () use ($request, $deliveryPartner, $validated): void {
            $partner = DeliveryPartnerProfile::query()->whereKey($deliveryPartner->id)->lockForUpdate()->firstOrFail();
            $zoneIds = collect($validated['service_zone_ids'])->map(fn ($id) => (int) $id)->sort()->values();
            $activeIds = ServiceZone::query()->whereIn('id', $zoneIds)->where('is_active', true)->lockForUpdate()->pluck('id')->sort()->values();
            if ($activeIds->all() !== $zoneIds->all()) abort(422, 'Only active service zones can be assigned to a delivery partner.');
            $old = RiderDeliveryZone::query()->where('delivery_partner_id', $partner->id)->pluck('service_zone_id')->sort()->values()->all();
            RiderDeliveryZone::query()->where('delivery_partner_id', $partner->id)->delete();
            $zones = ServiceZone::query()->whereIn('id', $zoneIds)->get()->keyBy('id');
            foreach ($zoneIds as $zoneId) {
                $zone = $zones[$zoneId];
                RiderDeliveryZone::create([
                    'delivery_partner_id' => $partner->id,
                    'service_zone_id' => $zoneId,
                    'is_active' => true,
                    // Operating areas are snapshotted so pricing-zone edits do not silently
                    // change dispatch eligibility for configured riders.
                    'boundary_snapshot' => $zone->boundary,
                    'zone_name_snapshot' => $zone->name,
                ]);
            }
            $this->audit->record($request, 'delivery_partner.delivery_zones.synced', 'delivery_partner_profiles', $partner,
                ['service_zone_ids' => $old], ['service_zone_ids' => $zoneIds->all()]);
        });

        return response()->json(['data' => RiderDeliveryZone::query()->where('delivery_partner_id', $deliveryPartner->id)->with('serviceZone:id,name,base_delivery_fee,is_active')->get()]);
    }

    public function areaAnalytics(): JsonResponse
    {
        $ordersByBranchTownship = DB::table('orders')
            ->join('restaurant_branches', 'restaurant_branches.id', '=', 'orders.restaurant_branch_id')
            ->where('orders.order_status', 'completed')
            ->selectRaw('COALESCE(restaurant_branches.township, "Unknown") as township, COUNT(orders.id) as orders_count, SUM(orders.total_amount) as gross_sales, AVG(orders.delivery_distance_km) as avg_distance_km')
            ->groupBy('township')
            ->orderByDesc('orders_count')
            ->limit(20)
            ->get();

        $onlineRidersCount = DeliveryPartnerProfile::query()
            ->where('verification_status', 'approved')
            ->where('availability_status', 'online')
            ->count();

        $totalCompletedOrders = Order::query()->where('order_status', 'completed')->count();

        return response()->json([
            'data' => [
                'orders_by_township' => $ordersByBranchTownship,
                'online_riders_count' => $onlineRidersCount,
                'total_completed_orders' => $totalCompletedOrders,
            ],
        ]);
    }
}
