<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Models\DeliveryLocation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeliveryMonitorController extends Controller
{
    private const ACTIVE_DELIVERY_STATUSES = ['assigned', 'accepted', 'picked_up', 'on_the_way'];

    private const MAX_BREADCRUMBS_PER_DELIVERY = 100;

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $perPage = (int) ($filters['per_page'] ?? 50);
        $maxAgeSeconds = (int) config('location.partner_location_max_age_seconds', 300);
        $staleBefore = now()->subSeconds($maxAgeSeconds);

        $paginator = Delivery::query()
            ->whereIn('status', self::ACTIVE_DELIVERY_STATUSES)
            ->with([
                'order:id,order_number,restaurant_branch_id,order_status,delivery_latitude,delivery_longitude',
                'order.branch:id,name,latitude,longitude',
                'deliveryPartner:id,vehicle_type,availability_status,current_latitude,current_longitude,location_updated_at',
            ])
            ->latest('assigned_at')
            ->paginate($perPage);

        $deliveries = collect($paginator->items());
        $trackingCodes = $deliveries->pluck('tracking_token')->filter()->values();
        $breadcrumbsByToken = $trackingCodes->isNotEmpty()
            ? DeliveryLocation::query()
                ->whereIn('tracking_code', $trackingCodes)
                ->orderByDesc('recorded_at')
                ->orderByDesc('id')
                ->limit($trackingCodes->count() * self::MAX_BREADCRUMBS_PER_DELIVERY)
                ->get()
                ->groupBy('tracking_code')
                ->map(fn ($points) => $points->take(self::MAX_BREADCRUMBS_PER_DELIVERY)->reverse()->values())
            : collect();

        $data = $deliveries->map(function (Delivery $delivery) use ($breadcrumbsByToken, $staleBefore): array {
            $partner = $delivery->deliveryPartner;
            $order = $delivery->order;
            $branch = $order?->branch;
            $updatedAt = $partner?->location_updated_at;
            $isStale = $updatedAt === null || $updatedAt->lt($staleBefore);
            $trail = $breadcrumbsByToken->get($delivery->tracking_token, collect());

            return [
                'delivery_id' => $delivery->id,
                'tracking_code' => $delivery->tracking_token,
                'status' => $delivery->status,
                'assigned_at' => $delivery->assigned_at?->toIso8601String(),
                'accepted_at' => $delivery->accepted_at?->toIso8601String(),
                'picked_up_at' => $delivery->picked_up_at?->toIso8601String(),
                'order' => $order ? [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'order_status' => $order->order_status,
                    'delivery_latitude' => $order->delivery_latitude !== null ? (float) $order->delivery_latitude : null,
                    'delivery_longitude' => $order->delivery_longitude !== null ? (float) $order->delivery_longitude : null,
                ] : null,
                'branch' => $branch ? [
                    'id' => $branch->id,
                    'name' => $branch->name,
                    'latitude' => $branch->latitude !== null ? (float) $branch->latitude : null,
                    'longitude' => $branch->longitude !== null ? (float) $branch->longitude : null,
                ] : null,
                'partner' => $partner ? [
                    'id' => $partner->id,
                    'vehicle_type' => $partner->vehicle_type,
                    'availability_status' => $partner->availability_status,
                    'current_latitude' => $partner->current_latitude !== null ? (float) $partner->current_latitude : null,
                    'current_longitude' => $partner->current_longitude !== null ? (float) $partner->current_longitude : null,
                    'location_updated_at' => $updatedAt?->toIso8601String(),
                    'is_stale' => $isStale,
                ] : null,
                'route' => $trail->map(fn (DeliveryLocation $point): array => [
                    'latitude' => (float) $point->latitude,
                    'longitude' => (float) $point->longitude,
                    'recorded_at' => $point->recorded_at?->toIso8601String(),
                ])->values(),
            ];
        })->values();

        return response()->json([
            'data' => $data,
            'meta' => [
                'count' => $data->count(),
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'max_breadcrumbs_per_delivery' => self::MAX_BREADCRUMBS_PER_DELIVERY,
                'polling_interval_seconds' => (int) config('location.tracking_poll_interval_seconds', 5),
                'stale_after_seconds' => $maxAgeSeconds,
            ],
        ]);
    }
}
