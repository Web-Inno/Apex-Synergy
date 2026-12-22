<?php

namespace App\Http\Controllers;

use App\Events\DeliveryLocationUpdated;
use App\Models\Delivery;
use App\Models\DeliveryLocation;
use App\Models\Order;
use App\Services\DeliveryDispatchService;
use App\Services\LocationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeliveryLocationController extends Controller
{
    private const ACTIVE_DELIVERY_STATUSES = ['assigned', 'accepted', 'picked_up', 'on_the_way'];

    public function store(
        Request $request,
        LocationService $locationService,
        DeliveryDispatchService $dispatchService
    ): JsonResponse {
        $maxAccuracy = (float) config('location.max_accuracy_meters', 200.0);
        $maxAgeSeconds = (int) config('location.max_reading_age_seconds', 120);
        $maxFutureSkewSeconds = (int) config('location.max_future_skew_seconds', 30);
        $minDistanceMeters = (float) config('location.min_breadcrumb_distance_meters', 25.0);

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy_meters' => ['nullable', 'numeric', 'min:0', 'max:'.$maxAccuracy],
            'recorded_at' => ['nullable', 'date'],
            'tracking_code' => ['nullable', 'string', 'max:64'],
        ]);

        $recordedAt = isset($validated['recorded_at'])
            ? Carbon::parse($validated['recorded_at'])
            : now();

        if ($recordedAt->lt(now()->subSeconds($maxAgeSeconds))) {
            return response()->json([
                'message' => 'GPS reading is too old.',
            ], 422);
        }

        if ($recordedAt->gt(now()->addSeconds($maxFutureSkewSeconds))) {
            return response()->json([
                'message' => 'GPS reading timestamp cannot be in the future.',
            ], 422);
        }

        $profile = $request->user()?->deliveryPartnerProfile;

        if (! $profile) {
            return response()->json([
                'message' => 'Delivery partner profile not found.',
            ], 404);
        }

        if ($profile->verification_status !== 'approved') {
            return response()->json([
                'message' => 'Only approved delivery partners can submit location updates.',
            ], 403);
        }

        $trackingCode = $validated['tracking_code'] ?? null;
        $delivery = null;

        if (($trackingCode === null || $trackingCode === '') && $profile->availability_status === 'offline') {
            return response()->json([
                'message' => 'Go online or have an active delivery before sending location updates.',
            ], 422);
        }

        if ($trackingCode !== null && $trackingCode !== '') {
            $delivery = Delivery::query()
                ->where('tracking_token', $trackingCode)
                ->first();

            if (! $delivery) {
                return response()->json([
                    'message' => 'Tracking route not found.',
                ], 404);
            }

            abort_unless($delivery->delivery_partner_id === $profile->id, 403);

            if (! in_array($delivery->status, self::ACTIVE_DELIVERY_STATUSES, true)) {
                return response()->json([
                    'message' => 'Cannot record tracking locations for an inactive delivery.',
                ], 422);
            }
        }

        $lat = (float) $validated['latitude'];
        $lng = (float) $validated['longitude'];
        $accuracy = isset($validated['accuracy_meters']) ? (float) $validated['accuracy_meters'] : null;

        // Always update the hot current position on the biker profile.
        $profile->forceFill([
            'current_latitude' => $lat,
            'current_longitude' => $lng,
            'location_updated_at' => $recordedAt,
        ])->save();

        $breadcrumbRecorded = false;

        if ($delivery !== null) {
            $lastPoint = DeliveryLocation::query()
                ->where('delivery_partner_profile_id', $profile->id)
                ->where('tracking_code', $delivery->tracking_token)
                ->latest('recorded_at')
                ->latest('id')
                ->first();

            $shouldRecord = $locationService->shouldRecordBreadcrumb(
                $lastPoint ? (float) $lastPoint->latitude : null,
                $lastPoint ? (float) $lastPoint->longitude : null,
                $lat,
                $lng,
                $minDistanceMeters
            );

            if ($shouldRecord) {
                DeliveryLocation::create([
                    'delivery_partner_profile_id' => $profile->id,
                    'tracking_code' => $delivery->tracking_token,
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'recorded_at' => $recordedAt,
                ]);

                $breadcrumbRecorded = true;
            }

            DeliveryLocationUpdated::dispatch(
                $delivery,
                $lat,
                $lng,
                $recordedAt->toIso8601String(),
                $accuracy
            );
        }

        if ($delivery === null && $profile->availability_status === 'available') {
            try {
                $dispatchService->retrySearchingOrdersForPartner($profile);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return response()->json([
            'current_location' => [
                'latitude' => $lat,
                'longitude' => $lng,
                'accuracy_meters' => $accuracy,
                'updated_at' => $recordedAt->toIso8601String(),
            ],
            'breadcrumb_recorded' => $breadcrumbRecorded,
            'tracking_code' => $delivery?->tracking_token,
        ]);
    }

    public function show(Request $request, string $trackingCode): JsonResponse
    {
        $delivery = Delivery::query()
            ->with([
                'order.branch.restaurantProfile',
                'deliveryPartner:id,user_id,vehicle_type,vehicle_number,availability_status,current_latitude,current_longitude,location_updated_at',
                'deliveryPartner.user:id,name,phone',
            ])
            ->where('tracking_token', $trackingCode)
            ->first();

        if (! $delivery) {
            return response()->json([
                'message' => 'Tracking route not found.',
            ], 404);
        }

        return $this->formatAuthorizedTracking($request, $delivery);
    }

    public function showByOrder(Request $request, Order $order): JsonResponse
    {
        $delivery = $order->delivery()
            ->with([
                'order.branch.restaurantProfile',
                'deliveryPartner:id,user_id,vehicle_type,vehicle_number,availability_status,current_latitude,current_longitude,location_updated_at',
                'deliveryPartner.user:id,name,phone',
            ])
            ->first();

        if (! $delivery) {
            return response()->json([
                'message' => 'No delivery assigned to this order yet.',
            ], 404);
        }

        return $this->formatAuthorizedTracking($request, $delivery);
    }

    private function formatAuthorizedTracking(Request $request, Delivery $delivery): JsonResponse
    {
        $user = $request->user();
        $isAuthorized = $user !== null && (
            ($user->hasRole('admin') && $user->hasPermission('orders.track'))
            || $delivery->order->customer_id === $user->id
            || $delivery->deliveryPartner->user_id === $user->id
            || $delivery->order->branch->restaurantProfile->user_id === $user->id
        );

        abort_unless($isAuthorized, 403);

        $trail = DeliveryLocation::query()
            ->where('delivery_partner_profile_id', $delivery->delivery_partner_id)
            ->where('tracking_code', $delivery->tracking_token)
            ->orderBy('recorded_at')
            ->orderBy('id')
            ->get();

        $partner = $delivery->deliveryPartner;
        $isLive = in_array($delivery->status, self::ACTIVE_DELIVERY_STATUSES, true);

        return response()->json([
            'tracking_code' => $delivery->tracking_token,
            'order_id' => $delivery->order_id,
            'delivery_status' => $delivery->status,
            'is_live' => $isLive,
            'partner' => [
                'name' => $isLive ? $partner->user?->name : null,
                'vehicle_type' => $partner->vehicle_type,
                'vehicle_number' => $isLive ? $partner->vehicle_number : null,
                'phone' => $isLive ? $partner->user?->phone : null,
                'availability_status' => $isLive ? $partner->availability_status : null,
                // Never expose global live biker coordinates or phone once a delivery is completed, cancelled, or failed.
                'current_latitude' => $isLive && $partner->current_latitude !== null ? (float) $partner->current_latitude : null,
                'current_longitude' => $isLive && $partner->current_longitude !== null ? (float) $partner->current_longitude : null,
                'location_updated_at' => $isLive ? $partner->location_updated_at?->toIso8601String() : null,
            ],
            'route' => $trail->map(fn (DeliveryLocation $point) => [
                'latitude' => (float) $point->latitude,
                'longitude' => (float) $point->longitude,
                'recorded_at' => $point->recorded_at?->toIso8601String(),
            ])->values(),
            'polling' => [
                'interval_seconds' => (int) config('location.tracking_poll_interval_seconds', 5),
                'fallback_url' => route('orders.tracking', $delivery->order_id),
            ],
        ]);
    }
}
