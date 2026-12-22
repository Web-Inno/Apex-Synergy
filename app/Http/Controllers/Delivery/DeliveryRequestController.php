<?php

namespace App\Http\Controllers\Delivery;

use App\Events\DeliveryOfferCreated;
use App\Events\DeliveryOfferUpdated;
use App\Events\DeliveryPartnerAssigned;
use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Models\DeliveryPartnerProfile;
use App\Models\DeliveryRequest;
use App\Models\Order;
use App\Models\ServiceZone;
use App\Notifications\OrderStatusNotification;
use App\Services\AuditLogService;
use App\Services\DeliveryDispatchService;
use App\Services\DeliveryPricingService;
use App\Services\LocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DeliveryRequestController extends Controller
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function dispatchNearby(Request $request, Order $order, DeliveryDispatchService $dispatchService): JsonResponse
    {
        $maxRadius = (float) config('location.max_search_radius_km', 50.0);

        $validated = $request->validate([
            'radius_km' => ['nullable', 'numeric', 'min:0.5', 'max:'.$maxRadius],
        ]);

        if ($order->delivery()->exists()) {
            return response()->json([
                'message' => 'This order already has an assigned delivery partner.',
            ], 422);
        }

        $offers = $dispatchService->dispatchForOrder(
            $order,
            isset($validated['radius_km']) ? (float) $validated['radius_km'] : null
        );

        $this->audit->record(
            $request,
            'order.delivery_dispatched',
            'deliveries',
            $order,
            null,
            [
                'order_id' => $order->id,
                'offer_ids' => $offers->pluck('id')->values()->all(),
                'offers_sent' => $offers->count(),
                'dispatch_radius_km' => (float) ($validated['radius_km'] ?? config('location.dispatch_radius_km', 5.0)),
            ]
        );

        return response()->json([
            'data' => $offers,
            'meta' => [
                'offers_sent' => $offers->count(),
                'dispatch_radius_km' => (float) ($validated['radius_km'] ?? config('location.dispatch_radius_km', 5.0)),
            ],
        ], 201);
    }

    public function offer(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'delivery_partner_id' => ['required', 'integer', 'exists:delivery_partner_profiles,id'],
            'expires_in_seconds' => ['nullable', 'integer', 'min:15', 'max:600'],
        ]);

        if (! in_array($order->order_status, ['accepted', 'preparing', 'ready_for_pickup'], true)) {
            return response()->json([
                'message' => 'This order is not in a dispatchable status.',
            ], 422);
        }

        if ($order->delivery()->exists()) {
            return response()->json([
                'message' => 'This order already has an assigned delivery partner.',
            ], 409);
        }

        $partner = DeliveryPartnerProfile::query()->findOrFail($validated['delivery_partner_id']);

        if (! $partner->isApproved()) {
            return response()->json([
                'message' => 'Delivery partner is not approved.',
            ], 422);
        }

        if (! $partner->isAvailable()) {
            return response()->json([
                'message' => 'Delivery partner is currently offline or unavailable.',
            ], 422);
        }

        $hasPendingOffer = DeliveryRequest::query()
            ->where('order_id', $order->id)
            ->where('delivery_partner_id', $partner->id)
            ->where('status', 'pending')
            ->exists();

        if ($hasPendingOffer) {
            return response()->json([
                'message' => 'A pending delivery offer already exists for this partner.',
            ], 422);
        }

        $ttl = $validated['expires_in_seconds'] ?? (int) config('location.offer_ttl_seconds', 60);

        $offerResult = DB::transaction(function () use ($request, $order, $partner, $ttl) {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedOrder->order_status, ['accepted', 'preparing', 'ready_for_pickup'], true)) {
                return ['error' => 'This order is not in a dispatchable status.', 'status' => 422];
            }

            if (! $lockedOrder->isPaymentClearedForDispatch()) {
                return ['error' => 'Online payment must be approved before this order can be offered to a rider.', 'status' => 422];
            }

            if ($lockedOrder->delivery()->exists()) {
                return ['error' => 'This order already has an assigned delivery partner.', 'status' => 409];
            }

            $pendingOfferExists = DeliveryRequest::query()
                ->where('order_id', $lockedOrder->id)
                ->where('delivery_partner_id', $partner->id)
                ->where('status', 'pending')
                ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->exists();

            if ($pendingOfferExists) {
                return ['error' => 'A pending delivery offer already exists for this partner.', 'status' => 422];
            }

            $deliveryRequest = DeliveryRequest::create([
                'order_id' => $lockedOrder->id,
                'delivery_partner_id' => $partner->id,
                'status' => 'pending',
                'offered_at' => now(),
                'expires_at' => now()->addSeconds($ttl),
            ]);

            $this->audit->record(
                $request,
                'order.delivery_offered',
                'deliveries',
                $deliveryRequest,
                null,
                [
                    'order_id' => $order->id,
                    'delivery_partner_id' => $partner->id,
                    'status' => $deliveryRequest->status,
                    'expires_at' => $deliveryRequest->expires_at?->toIso8601String(),
                ]
            );

            return ['data' => $deliveryRequest];
        });

        if (isset($offerResult['error'])) {
            return response()->json(['message' => $offerResult['error']], $offerResult['status']);
        }

        $deliveryRequest = $offerResult['data'];

        $order->loadMissing('branch');
        $deliveryRequest->setRelation('order', $order);

        DeliveryOfferCreated::dispatch($deliveryRequest);

        return response()->json(['data' => $deliveryRequest], 201);
    }

    /**
     * List pending offers for the authenticated partner.
     * Deliberately omits customer full address and phone prior to assignment.
     */
    public function index(
        Request $request,
        LocationService $locationService,
        DeliveryPricingService $deliveryPricing,
        DeliveryDispatchService $dispatchService
    ): JsonResponse|View {
        if (! $request->expectsJson()) {
            return view('pages.delivery.requests.index');
        }

        $profile = $request->user()?->deliveryPartnerProfile;
        abort_if(! $profile, 404, 'Delivery partner profile not found.');

        try {
            $dispatchService->expireStaleOffersAndCascade(null, $profile->id);
        } catch (\Throwable $e) {
            report($e);
        }

        $activeZones = ServiceZone::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'name', 'boundary']);

        $baseEarning = (float) config('delivery.partner_compensation.base_earning', 1200.0);
        $perKmRate = (float) config('delivery.partner_compensation.per_km_rate', 350.0);
        $minPayout = (float) config('delivery.partner_compensation.minimum_payout', 1500.0);

        $requests = DeliveryRequest::query()
            ->where('delivery_partner_id', $profile->id)
            ->with([
                'order:id,order_number,restaurant_branch_id,delivery_fee,delivery_latitude,delivery_longitude,order_status',
                'order.branch:id,name,address,city,township,latitude,longitude',
            ])
            ->latest('offered_at')
            ->get()
            ->map(function (DeliveryRequest $req) use ($locationService, $deliveryPricing, $activeZones, $baseEarning, $perKmRate, $minPayout): array {
                $branch = $req->order?->branch;
                $orderLat = $req->order?->delivery_latitude;
                $orderLng = $req->order?->delivery_longitude;

                $distanceKm = null;
                $zoneName = null;

                if ($branch && $branch->latitude !== null && $branch->longitude !== null && $orderLat !== null && $orderLng !== null) {
                    $distanceKm = round($locationService->distanceKm(
                        (float) $branch->latitude,
                        (float) $branch->longitude,
                        (float) $orderLat,
                        (float) $orderLng
                    ), 2);

                    $matchedZone = $activeZones->first(
                        fn (ServiceZone $z) => $deliveryPricing->zoneContainsPoint($z->boundary ?? [], (float) $orderLat, (float) $orderLng)
                    );
                    $zoneName = $matchedZone?->name;
                }

                $estimatedEarning = $distanceKm !== null
                    ? round(max($minPayout, $baseEarning + ($distanceKm * $perKmRate)), 2)
                    : round($minPayout, 2);

                return [
                    'id' => $req->id,
                    'status' => $req->status,
                    'offered_at' => $req->offered_at?->toIso8601String(),
                    'expires_at' => $req->expires_at?->toIso8601String(),
                    'responded_at' => $req->responded_at?->toIso8601String(),
                    'estimated_distance_km' => $distanceKm,
                    'estimated_earning' => $estimatedEarning,
                    'service_zone_name' => $zoneName,
                    'order' => [
                        'id' => $req->order->id,
                        'order_number' => $req->order->order_number,
                        'delivery_fee' => (float) $req->order->delivery_fee,
                        'order_status' => $req->order->order_status,
                        'branch' => $req->order->branch,
                    ],
                ];
            });

        return response()->json(['data' => $requests]);
    }

    /**
     * Read-only active service zones and rider compensation schedule for authenticated delivery partners.
     */
    public function serviceZones(): JsonResponse
    {
        $zones = ServiceZone::query()
            ->where('is_active', true)
            ->with([
                'feeRules' => fn ($q) => $q
                    ->where('is_active', true)
                    ->orderBy('minimum_distance_km')
                    ->orderBy('id'),
            ])
            ->orderBy('name')
            ->get(['id', 'name', 'base_delivery_fee', 'is_active']);

        return response()->json([
            'data' => [
                'compensation' => [
                    'base_earning' => (float) config('delivery.partner_compensation.base_earning', 1200.0),
                    'per_km_rate' => (float) config('delivery.partner_compensation.per_km_rate', 350.0),
                    'minimum_payout' => (float) config('delivery.partner_compensation.minimum_payout', 1500.0),
                ],
                'zones' => $zones,
            ],
        ]);
    }

    public function respond(
        Request $request,
        DeliveryRequest $deliveryRequest,
        DeliveryDispatchService $dispatchService
    ): JsonResponse {
        $profile = $request->user()?->deliveryPartnerProfile;
        abort_if(! $profile || $deliveryRequest->delivery_partner_id !== $profile->id, 403);

        $validated = $request->validate([
            'action' => ['required', 'string', Rule::in(['accepted', 'rejected'])],
        ]);

        $cascadeOrder = null;

        $result = DB::transaction(function () use ($deliveryRequest, $profile, $validated, &$cascadeOrder) {
            // Keep the order-first lock order used by dispatch/cancellation flows to avoid deadlocks.
            $lockedOrder = null;
            if ($validated['action'] === 'accepted') {
                $lockedOrder = Order::query()
                    ->whereKey($deliveryRequest->order_id)
                    ->lockForUpdate()
                    ->with(['branch.restaurantProfile.user', 'customer'])
                    ->firstOrFail();
            }

            $locked = DeliveryRequest::query()
                ->whereKey($deliveryRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'pending') {
                // A client retry after a committed acceptance should resolve to the same assignment.
                if ($validated['action'] === 'accepted' && $locked->status === 'accepted') {
                    $existingDelivery = Delivery::query()
                        ->where('order_id', $locked->order_id)
                        ->where('delivery_partner_id', $profile->id)
                        ->first();

                    if ($existingDelivery !== null) {
                        return ['data' => $locked, 'delivery' => $existingDelivery, 'idempotent_replay' => true];
                    }
                }

                return ['error' => 'This delivery request is no longer pending.', 'status' => 422];
            }

            $now = now();

            if ($locked->expires_at !== null && $locked->expires_at->isPast()) {
                $locked->forceFill(['status' => 'expired', 'responded_at' => $now])->save();

                $expiredIso = $now->toIso8601String();
                DB::afterCommit(fn () => DeliveryOfferUpdated::dispatch($locked, 'pending', 'expired', $expiredIso));

                $cascadeOrder = Order::query()->find($locked->order_id);

                return ['error' => 'This delivery request has expired.', 'status' => 422];
            }

            if ($validated['action'] === 'rejected') {
                $locked->forceFill(['status' => 'rejected', 'responded_at' => $now])->save();

                $rejectedIso = $now->toIso8601String();
                DB::afterCommit(fn () => DeliveryOfferUpdated::dispatch($locked, 'pending', 'rejected', $rejectedIso));

                $cascadeOrder = Order::query()->find($locked->order_id);

                return ['data' => $locked->refresh()];
            }

            if (! $profile->isApproved() || ! $profile->isAvailable()) {
                return ['error' => 'Your delivery partner profile must be approved and online to accept offers.', 'status' => 422];
            }

            if (! in_array($lockedOrder->order_status, ['pending', 'accepted', 'preparing', 'ready_for_pickup'], true)) {
                $locked->forceFill(['status' => 'cancelled', 'responded_at' => $now])->save();
                $cancelledIso = $now->toIso8601String();
                DB::afterCommit(fn () => DeliveryOfferUpdated::dispatch($locked, 'pending', 'cancelled', $cancelledIso));

                return ['error' => 'This order is no longer active for delivery.', 'status' => 422];
            }

            if (! $lockedOrder->isPaymentClearedForDispatch()) {
                $locked->forceFill(['status' => 'cancelled', 'responded_at' => $now])->save();
                $cancelledIso = $now->toIso8601String();
                DB::afterCommit(fn () => DeliveryOfferUpdated::dispatch($locked, 'pending', 'cancelled', $cancelledIso));

                return ['error' => 'Online payment has not been approved yet.', 'status' => 422];
            }

            if ($lockedOrder->delivery()->exists()) {
                $locked->forceFill(['status' => 'cancelled', 'responded_at' => $now])->save();
                $cancelledIso = $now->toIso8601String();
                DB::afterCommit(fn () => DeliveryOfferUpdated::dispatch($locked, 'pending', 'cancelled', $cancelledIso));

                return ['error' => 'This order has already been assigned.', 'status' => 409];
            }

            $locked->forceFill(['status' => 'accepted', 'responded_at' => $now])->save();

            $acceptedIso = $now->toIso8601String();
            DB::afterCommit(fn () => DeliveryOfferUpdated::dispatch($locked, 'pending', 'accepted', $acceptedIso));

            $competingOffers = DeliveryRequest::query()
                ->where('order_id', $lockedOrder->id)
                ->whereKeyNot($locked->id)
                ->where('status', 'pending')
                ->get();

            if ($competingOffers->isNotEmpty()) {
                DeliveryRequest::query()
                    ->whereKey($competingOffers->pluck('id'))
                    ->update(['status' => 'cancelled', 'responded_at' => $now]);

                foreach ($competingOffers as $competing) {
                    $competing->status = 'cancelled';
                    $cancelledIso = $now->toIso8601String();
                    DB::afterCommit(fn () => DeliveryOfferUpdated::dispatch($competing, 'pending', 'cancelled', $cancelledIso));
                }
            }

            $delivery = Delivery::create([
                'order_id' => $lockedOrder->id,
                'tracking_token' => 'TRK-'.Str::upper(Str::random(24)),
                'delivery_partner_id' => $profile->id,
                'status' => 'accepted',
                'delivery_earning' => 0,
                'cash_collected' => $lockedOrder->payment_method === 'cash_on_delivery' ? $lockedOrder->total_amount : 0,
                'assigned_at' => now(),
                'accepted_at' => now(),
            ]);

            $delivery->setRelation('deliveryPartner', $profile);
            $restaurantProfileId = $lockedOrder->branch->restaurant_profile_id;

            DB::afterCommit(function () use ($delivery, $lockedOrder, $restaurantProfileId, $profile) {
                DeliveryPartnerAssigned::dispatch($delivery, $restaurantProfileId);

                $lockedOrder->customer?->notify(new OrderStatusNotification(
                    $lockedOrder,
                    'Delivery partner assigned',
                    "A delivery partner has accepted order {$lockedOrder->order_number}."
                ));
                $lockedOrder->branch->restaurantProfile->user?->notify(new OrderStatusNotification(
                    $lockedOrder,
                    'Delivery partner assigned',
                    "A delivery partner is on the way to pick up order {$lockedOrder->order_number}."
                ));
                $profile->user?->notify(new OrderStatusNotification(
                    $lockedOrder,
                    'Delivery confirmed',
                    "You are assigned to order {$lockedOrder->order_number}."
                ));
            });

            return ['data' => $locked->refresh(), 'delivery' => $delivery];
        });

        if ($cascadeOrder !== null) {
            try {
                $dispatchService->dispatchNextForOrder($cascadeOrder);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], $result['status']);
        }

        return response()->json($result);
    }
}
