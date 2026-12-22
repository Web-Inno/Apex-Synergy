<?php

namespace App\Services;

use App\Events\DeliveryOfferCreated;
use App\Events\DeliveryOfferUpdated;
use App\Events\PaymentStatusUpdated;
use App\Jobs\CascadeDeliveryDispatchJob;
use App\Models\Delivery;
use App\Models\DeliveryPartnerProfile;
use App\Models\DeliveryRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Notifications\OrderStatusNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DeliveryDispatchService
{
    public const ACTIVE_DELIVERY_STATUSES = ['assigned', 'accepted', 'picked_up', 'on_the_way'];

    public const DISPATCHABLE_ORDER_STATUSES = ['pending', 'accepted', 'preparing', 'ready_for_pickup'];

    public const RETRY_WINDOW_MINUTES = 30;

    public const MAX_OFFERS_PER_ORDER = 10;

    public function __construct(
        private LocationService $locationService
    ) {}

    /**
     * Backward-compatible wrapper that offers the order to the single nearest eligible rider.
     *
     * @return Collection<int, DeliveryRequest>
     */
    public function dispatchForOrder(Order $order, ?float $radiusKm = null): Collection
    {
        $offer = $this->dispatchNextForOrder($order, $radiusKm);

        return $offer ? collect([$offer]) : collect();
    }

    /**
     * Offer an order to the nearest eligible delivery partner using restaurant pickup coordinates.
     * Enforces single active pending offer, excludes already-attempted/busy riders, and schedules timeout cascade.
     */
    public function dispatchNextForOrder(Order $order, ?float $radiusKm = null): ?DeliveryRequest
    {
        $dispatchRadiusKm = $radiusKm ?? (float) config('location.dispatch_radius_km', 5.0);
        $maxAgeSeconds = (int) config('location.partner_location_max_age_seconds', 300);
        $offerTtlSeconds = max(15, (int) config('location.offer_ttl_seconds', 60));

        return DB::transaction(function () use ($order, $dispatchRadiusKm, $maxAgeSeconds, $offerTtlSeconds) {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->with('branch')
                ->first();

            if (! $lockedOrder) {
                return null;
            }

            if (! in_array($lockedOrder->order_status, self::DISPATCHABLE_ORDER_STATUSES, true)) {
                return null;
            }

            if (! $lockedOrder->isPaymentClearedForDispatch()) {
                return null;
            }

            if ($lockedOrder->delivery()->exists()) {
                return null;
            }

            $now = now();

            // Expire any past-due pending offers on this order before evaluating eligibility.
            $staleOffers = DeliveryRequest::query()
                ->where('order_id', $lockedOrder->id)
                ->where('status', 'pending')
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', $now)
                ->lockForUpdate()
                ->get();

            foreach ($staleOffers as $stale) {
                $stale->forceFill([
                    'status' => 'expired',
                    'responded_at' => $now,
                ])->save();

                $expiredIso = $now->toIso8601String();
                DB::afterCommit(function () use ($stale, $expiredIso) {
                    DeliveryOfferUpdated::dispatch($stale, 'pending', 'expired', $expiredIso);
                });
            }

            // Prevent duplicate active offers for the same order.
            $hasActiveOffer = DeliveryRequest::query()
                ->where('order_id', $lockedOrder->id)
                ->where('status', 'pending')
                ->where(function ($query) use ($now) {
                    $query->whereNull('expires_at')->orWhere('expires_at', '>', $now);
                })
                ->exists();

            if ($hasActiveOffer) {
                return null;
            }

            // Bounded attempt cap to prevent infinite dispatch loops.
            $totalAttempts = DeliveryRequest::query()
                ->where('order_id', $lockedOrder->id)
                ->count();

            if ($totalAttempts >= self::MAX_OFFERS_PER_ORDER) {
                return null;
            }

            $pickup = $this->resolvePickupCoordinates($lockedOrder);
            if ($pickup === null) {
                return null;
            }

            $partner = $this->findNearestEligiblePartner(
                $lockedOrder->id,
                $pickup['lat'],
                $pickup['lng'],
                $dispatchRadiusKm,
                $maxAgeSeconds
            );

            if (! $partner) {
                return null;
            }

            $offer = DeliveryRequest::create([
                'order_id' => $lockedOrder->id,
                'delivery_partner_id' => $partner->id,
                'status' => 'pending',
                'offered_at' => $now,
                'expires_at' => $now->copy()->addSeconds($offerTtlSeconds),
            ]);

            $offer->setRelation('order', $lockedOrder);

            DB::afterCommit(function () use ($offer, $offerTtlSeconds) {
                DeliveryOfferCreated::dispatch($offer);
                CascadeDeliveryDispatchJob::dispatch($offer->id)
                    ->delay(now()->addSeconds($offerTtlSeconds));
            });

            return $offer;
        });
    }

    /**
     * Expire a specific timed-out offer and automatically cascade to the next eligible rider.
     */
    public function expireOfferAndCascade(int $offerId): ?DeliveryRequest
    {
        $orderToCascade = DB::transaction(function () use ($offerId) {
            $offer = DeliveryRequest::query()
                ->whereKey($offerId)
                ->lockForUpdate()
                ->first();

            if (! $offer || $offer->status !== 'pending') {
                return null;
            }

            if ($offer->expires_at === null || $offer->expires_at->isFuture()) {
                return null;
            }

            $now = now();
            $offer->forceFill([
                'status' => 'expired',
                'responded_at' => $now,
            ])->save();

            $expiredIso = $now->toIso8601String();
            DB::afterCommit(function () use ($offer, $expiredIso) {
                DeliveryOfferUpdated::dispatch($offer, 'pending', 'expired', $expiredIso);
            });

            return Order::query()->find($offer->order_id);
        });

        if (! $orderToCascade) {
            return null;
        }

        return $this->dispatchNextForOrder($orderToCascade);
    }

    /**
     * Expire all stale pending offers (optionally scoped to a partner or order) and cascade next riders.
     */
    public function expireStaleOffersAndCascade(?int $orderId = null, ?int $partnerId = null): int
    {
        $staleOfferIds = DeliveryRequest::query()
            ->where('status', 'pending')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->when($orderId !== null, fn ($q) => $q->where('order_id', $orderId))
            ->when($partnerId !== null, fn ($q) => $q->where('delivery_partner_id', $partnerId))
            ->pluck('id');

        $expiredCount = 0;

        foreach ($staleOfferIds as $offerId) {
            $wasPending = DeliveryRequest::query()
                ->whereKey($offerId)
                ->where('status', 'pending')
                ->exists();

            if ($wasPending) {
                $this->expireOfferAndCascade((int) $offerId);
                $expiredCount++;
            }
        }

        return $expiredCount;
    }

    /**
     * Scheduled/periodic dispatch processor: expires stale offers and retries bounded waiting orders.
     *
     * @return array{expired: int, dispatched: int}
     */
    public function processPendingDispatches(): array
    {
        $expired = $this->expireStaleOffersAndCascade();
        $dispatched = 0;

        $cutoff = now()->subMinutes(self::RETRY_WINDOW_MINUTES);

        $waitingOrders = Order::query()
            ->whereIn('order_status', self::DISPATCHABLE_ORDER_STATUSES)
            ->where('placed_at', '>=', $cutoff)
            ->whereDoesntHave('delivery')
            ->whereDoesntHave('deliveryRequests', function ($query) {
                $query->where('status', 'pending')
                    ->where(function ($sub) {
                        $sub->whereNull('expires_at')->orWhere('expires_at', '>', now());
                    });
            })
            ->with('branch')
            ->orderBy('placed_at')
            ->limit(25)
            ->get();

        foreach ($waitingOrders as $order) {
            if ($this->dispatchNextForOrder($order) !== null) {
                $dispatched++;
            }
        }

        return [
            'expired' => $expired,
            'dispatched' => $dispatched,
        ];
    }

    /**
     * Triggered when an approved rider becomes available or submits fresh GPS.
     * Safely attempts to offer one waiting order within the bounded retry window.
     */
    public function retrySearchingOrdersForPartner(DeliveryPartnerProfile $partner): ?DeliveryRequest
    {
        $maxAgeSeconds = (int) config('location.partner_location_max_age_seconds', 300);

        if (
            $partner->verification_status !== 'approved'
            || $partner->availability_status !== 'available'
            || $partner->current_latitude === null
            || $partner->current_longitude === null
            || $partner->location_updated_at === null
            || $partner->location_updated_at->lt(now()->subSeconds($maxAgeSeconds))
        ) {
            return null;
        }

        if ($partner->deliveries()->whereIn('status', self::ACTIVE_DELIVERY_STATUSES)->exists()) {
            return null;
        }

        $hasActiveOffer = DeliveryRequest::query()
            ->where('delivery_partner_id', $partner->id)
            ->where('status', 'pending')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->exists();

        if ($hasActiveOffer) {
            return null;
        }

        $cutoff = now()->subMinutes(self::RETRY_WINDOW_MINUTES);
        $dispatchRadiusKm = (float) config('location.dispatch_radius_km', 5.0);

        $waitingOrders = Order::query()
            ->whereIn('order_status', self::DISPATCHABLE_ORDER_STATUSES)
            ->where('placed_at', '>=', $cutoff)
            ->whereDoesntHave('delivery')
            ->whereDoesntHave('deliveryRequests', function ($query) {
                $query->where('status', 'pending')
                    ->where(function ($sub) {
                        $sub->whereNull('expires_at')->orWhere('expires_at', '>', now());
                    });
            })
            ->with('branch')
            ->orderBy('placed_at')
            ->limit(15)
            ->get();

        foreach ($waitingOrders as $order) {
            $pickup = $this->resolvePickupCoordinates($order);
            if ($pickup === null) {
                continue;
            }

            $distance = $this->locationService->distanceKm(
                $pickup['lat'],
                $pickup['lng'],
                (float) $partner->current_latitude,
                (float) $partner->current_longitude
            );

            if ($distance > $dispatchRadiusKm) {
                continue;
            }

            $offer = $this->dispatchNextForOrder($order, $dispatchRadiusKm);
            if ($offer !== null && $offer->delivery_partner_id === $partner->id) {
                return $offer;
            }
        }

        return null;
    }

    /**
     * Safely cancel all pending offers, cancel any active delivery assignment, notify affected users,
     * and handle payment/refund records idempotently when an order is rejected or cancelled.
     */
    public function cancelDispatchForOrder(
        Order $order,
        ?User $actor = null,
        ?string $reason = null,
        bool $notifyCustomer = true
    ): void {
        DB::transaction(function () use ($order, $actor, $reason, $notifyCustomer) {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->with(['customer', 'delivery.deliveryPartner.user', 'payments'])
                ->first();

            if (! $lockedOrder) {
                return;
            }

            $now = now();
            $cancelReason = $reason ?: 'Order was cancelled.';

            // 1. Cancel all pending delivery offers.
            $pendingOffers = DeliveryRequest::query()
                ->where('order_id', $lockedOrder->id)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->get();

            foreach ($pendingOffers as $offer) {
                $offer->forceFill([
                    'status' => 'cancelled',
                    'responded_at' => $now,
                ])->save();

                $cancelledIso = $now->toIso8601String();
                DB::afterCommit(function () use ($offer, $cancelledIso) {
                    DeliveryOfferUpdated::dispatch($offer, 'pending', 'cancelled', $cancelledIso);
                });
            }

            // 2. Cancel active delivery assignment if present.
            $assignedRiderUser = null;
            $delivery = Delivery::query()
                ->where('order_id', $lockedOrder->id)
                ->lockForUpdate()
                ->with('deliveryPartner.user')
                ->first();

            if ($delivery && ! in_array($delivery->status, ['delivered', 'cancelled'], true)) {
                $delivery->forceFill([
                    'status' => 'cancelled',
                    'failure_reason' => $cancelReason,
                ])->save();

                $assignedRiderUser = $delivery->deliveryPartner?->user;
            }

            // 3. Apply idempotent payment / refund handling.
            $payments = Payment::query()
                ->where('order_id', $lockedOrder->id)
                ->lockForUpdate()
                ->get();

            $hasPaidPayment = false;

            foreach ($payments as $payment) {
                if ($payment->status === 'pending') {
                    $payment->forceFill(['status' => 'failed'])->save();

                    $ts = $now->toIso8601String();
                    DB::afterCommit(function () use ($payment, $ts) {
                        PaymentStatusUpdated::dispatch($payment, 'pending', 'failed', $ts);
                    });
                } elseif ($payment->status === 'paid') {
                    $hasPaidPayment = true;

                    $alreadyCommitted = (float) Refund::query()
                        ->where('payment_id', $payment->id)
                        ->whereIn('status', [
                            Refund::STATUS_PENDING,
                            Refund::STATUS_APPROVED,
                            Refund::STATUS_PROCESSED,
                        ])
                        ->sum('amount');

                    $remaining = round((float) $payment->amount - $alreadyCommitted, 2);

                    if ($remaining > 0.009) {
                        Refund::create([
                            'payment_id' => $payment->id,
                            'amount' => $remaining,
                            'reason' => $cancelReason,
                            'status' => Refund::STATUS_PENDING,
                        ]);
                    }
                }
            }

            if (! $hasPaidPayment && $lockedOrder->payment_status === 'unpaid') {
                $lockedOrder->forceFill(['payment_status' => 'failed'])->save();
            }

            // 4. Send notifications after commit.
            DB::afterCommit(function () use ($lockedOrder, $assignedRiderUser, $cancelReason, $notifyCustomer, $actor) {
                if ($assignedRiderUser && $assignedRiderUser->id !== $actor?->id) {
                    $assignedRiderUser->notify(new OrderStatusNotification(
                        $lockedOrder,
                        'Delivery cancelled',
                        "Order {$lockedOrder->order_number} was cancelled ({$cancelReason}). Do not proceed with pickup."
                    ));
                }

                if ($notifyCustomer && $lockedOrder->customer && $lockedOrder->customer->id !== $actor?->id) {
                    $lockedOrder->customer->notify(new OrderStatusNotification(
                        $lockedOrder,
                        'Order cancelled',
                        "Order {$lockedOrder->order_number} was cancelled ({$cancelReason})."
                    ));
                }
            });
        });
    }

    /**
     * Compute a clear read-only dispatch state summary for Customer / Admin views.
     *
     * @return array{status: string, label: string, retrying: bool, offers_attempted: int}
     */
    public function getDispatchState(Order $order): array
    {
        $order->loadMissing('delivery');

        if (in_array($order->order_status, ['cancelled', 'rejected', 'failed'], true) || $order->delivery?->status === 'cancelled') {
            return [
                'status' => 'cancelled',
                'label' => 'Delivery cancelled',
                'retrying' => false,
                'offers_attempted' => DeliveryRequest::query()->where('order_id', $order->id)->count(),
            ];
        }

        if ($order->delivery !== null) {
            return [
                'status' => 'assigned',
                'label' => 'Delivery partner assigned',
                'retrying' => false,
                'offers_attempted' => DeliveryRequest::query()->where('order_id', $order->id)->count(),
            ];
        }

        $now = now();
        $offersAttempted = DeliveryRequest::query()->where('order_id', $order->id)->count();

        $hasActiveOffer = DeliveryRequest::query()
            ->where('order_id', $order->id)
            ->where('status', 'pending')
            ->where(function ($q) use ($now) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', $now);
            })
            ->exists();

        if ($hasActiveOffer) {
            return [
                'status' => 'offered',
                'label' => 'Offer sent to nearby rider',
                'retrying' => true,
                'offers_attempted' => $offersAttempted,
            ];
        }

        $withinWindow = $order->placed_at !== null
            && $order->placed_at->gte($now->copy()->subMinutes(self::RETRY_WINDOW_MINUTES));
        $canRetry = in_array($order->order_status, self::DISPATCHABLE_ORDER_STATUSES, true)
            && $withinWindow
            && $offersAttempted < self::MAX_OFFERS_PER_ORDER;

        if ($offersAttempted === 0 && $canRetry) {
            return [
                'status' => 'no_riders_available',
                'label' => 'No riders available right now — retrying automatically',
                'retrying' => true,
                'offers_attempted' => 0,
            ];
        }

        return [
            'status' => $canRetry ? 'searching' : 'no_riders_available',
            'label' => $canRetry
                ? 'Searching for nearby delivery partner'
                : 'No nearby riders available right now',
            'retrying' => $canRetry,
            'offers_attempted' => $offersAttempted,
        ];
    }

    /**
     * Validate and return restaurant branch pickup coordinates (primary dispatch reference).
     *
     * @return array{lat: float, lng: float}|null
     */
    private function resolvePickupCoordinates(Order $order): ?array
    {
        $branch = $order->branch;

        if (! $branch || $branch->latitude === null || $branch->longitude === null) {
            return null;
        }

        if (! is_numeric($branch->latitude) || ! is_numeric($branch->longitude)) {
            return null;
        }

        $lat = (float) $branch->latitude;
        $lng = (float) $branch->longitude;

        if ($lat < -90.0 || $lat > 90.0 || $lng < -180.0 || $lng > 180.0) {
            return null;
        }

        return ['lat' => $lat, 'lng' => $lng];
    }

    private function findNearestEligiblePartner(
        int $orderId,
        float $pickupLat,
        float $pickupLng,
        float $dispatchRadiusKm,
        int $maxAgeSeconds
    ): ?DeliveryPartnerProfile {
        $freshAfter = now()->subSeconds($maxAgeSeconds);
        $box = $this->locationService->boundingBox($pickupLat, $pickupLng, $dispatchRadiusKm);

        $attemptedPartnerIds = DeliveryRequest::query()
            ->where('order_id', $orderId)
            ->pluck('delivery_partner_id')
            ->all();

        $candidates = DeliveryPartnerProfile::query()
            ->where('verification_status', 'approved')
            ->where('availability_status', 'available')
            ->whereNotNull('current_latitude')
            ->whereNotNull('current_longitude')
            ->where(function ($query): void {
                $maxAccuracy = (float) config('location.max_accuracy_meters', 200.0);
                $query->whereNull('location_accuracy')->orWhere('location_accuracy', '<=', $maxAccuracy);
            })
            ->where('location_updated_at', '>=', $freshAfter)
            ->whereBetween('current_latitude', [$box['min_lat'], $box['max_lat']])
            ->whereBetween('current_longitude', [$box['min_lng'], $box['max_lng']])
            ->when(! empty($attemptedPartnerIds), fn ($q) => $q->whereNotIn('id', $attemptedPartnerIds))
            ->whereDoesntHave('deliveries', fn ($q) => $q->whereIn('status', self::ACTIVE_DELIVERY_STATUSES))
            ->with('deliveryZones')
            ->get();

        $nearest = $candidates
            ->map(function (DeliveryPartnerProfile $partner) use ($pickupLat, $pickupLng) {
                $distanceKm = $this->locationService->distanceKm(
                    $pickupLat,
                    $pickupLng,
                    (float) $partner->current_latitude,
                    (float) $partner->current_longitude
                );

                return [
                    'partner' => $partner,
                    'distance_km' => $distanceKm,
                ];
            })
            ->filter(fn (array $entry) => $entry['distance_km'] <= $dispatchRadiusKm && $this->isEligibleForOperatingArea($entry['partner'], $pickupLat, $pickupLng))
            ->sort(function (array $a, array $b) {
                $cmp = $a['distance_km'] <=> $b['distance_km'];

                return $cmp !== 0 ? $cmp : ($a['partner']->id <=> $b['partner']->id);
            })
            ->first();

        return $nearest ? $nearest['partner'] : null;
    }

    private function isEligibleForOperatingArea(DeliveryPartnerProfile $partner, float $pickupLat, float $pickupLng): bool
    {
        $assignments = $partner->deliveryZones->where('is_active', true);
        // Compatibility rollout: riders with no assignments (or legacy assignments without
        // an operating-area snapshot) remain eligible until an admin explicitly configures
        // them. This avoids silently excluding the existing fleet.
        $snapshotted = $assignments->filter(fn ($zone) => is_array($zone->boundary_snapshot) && $zone->boundary_snapshot !== []);
        if ($snapshotted->isEmpty()) return true;
        $pricing = app(\App\Services\DeliveryPricingService::class);
        return $snapshotted->contains(fn ($zone) => $pricing->zoneContainsPoint($zone->boundary_snapshot, $pickupLat, $pickupLng));
    }
}
