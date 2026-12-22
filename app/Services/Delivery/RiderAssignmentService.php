<?php

namespace App\Services\Delivery;

use App\Events\DeliveryOfferUpdated;
use App\Models\Delivery;
use App\Models\DeliveryPartnerProfile;
use App\Models\DeliveryRequest;
use App\Models\Order;
use App\Services\LocationService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RiderAssignmentService
{
    public function __construct(
        private readonly LocationService $location
    ) {}

    /**
     * Find eligible online riders prioritized by proximity to the restaurant branch.
     *
     * @return Collection<int, array{partner: DeliveryPartnerProfile, distance_to_branch_km: float}>
     */
    public function findEligibleRiders(Order $order, ?float $radiusKm = null): Collection
    {
        $order->loadMissing('branch');
        $branch = $order->branch;
        if ($branch === null) {
            return collect();
        }

        $dispatchRadius = $radiusKm ?? (float) config('location.dispatch_radius_km', 5.0);
        $maxAgeSeconds = (int) config('location.partner_location_max_age_seconds', 300);
        $cutoff = now()->subSeconds($maxAgeSeconds);

        $alreadyOfferedIds = DeliveryRequest::query()
            ->where('order_id', $order->id)
            ->whereIn('status', ['pending', 'accepted', 'rejected', 'expired'])
            ->pluck('delivery_partner_id')
            ->all();

        $box = $this->location->boundingBox((float) $branch->latitude, (float) $branch->longitude, $dispatchRadius);

        return DeliveryPartnerProfile::query()
            ->where('verification_status', 'approved')
            ->where('availability_status', 'online')
            ->whereNotNull('current_latitude')
            ->whereNotNull('current_longitude')
            ->where(function ($query): void {
                $query->whereNull('location_accuracy')
                    ->orWhere('location_accuracy', '<=', (float) config('location.max_accuracy_meters', 200.0));
            })
            ->where('location_updated_at', '>=', $cutoff)
            ->whereBetween('current_latitude', [$box['min_lat'], $box['max_lat']])
            ->whereBetween('current_longitude', [$box['min_lng'], $box['max_lng']])
            ->whereNotIn('id', $alreadyOfferedIds)
            ->whereDoesntHave('deliveries', fn ($q) => $q->whereIn('status', ['assigned', 'accepted', 'picked_up', 'on_the_way']))
            ->get()
            ->map(function (DeliveryPartnerProfile $partner) use ($branch): array {
                $distance = $this->location->distanceKm(
                    (float) $branch->latitude,
                    (float) $branch->longitude,
                    (float) $partner->current_latitude,
                    (float) $partner->current_longitude
                );

                return [
                    'partner' => $partner,
                    'distance_to_branch_km' => round($distance, 2),
                ];
            })
            ->filter(fn (array $row) => $row['distance_to_branch_km'] <= $dispatchRadius)
            ->sortBy('distance_to_branch_km')
            ->values();
    }

    /**
     * Automatically offer an order to the nearest eligible rider (with row locking).
     */
    public function autoOfferNext(Order $order): ?DeliveryRequest
    {
        return DB::transaction(function () use ($order): ?DeliveryRequest {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $lockedOrder->isPaymentClearedForDispatch()) {
                return null;
            }

            if (Delivery::query()->where('order_id', $lockedOrder->id)->exists()) {
                return null;
            }

            $candidate = $this->findEligibleRiders($lockedOrder)->first();
            if ($candidate === null) {
                return null;
            }

            /** @var DeliveryPartnerProfile $partner */
            $partner = $candidate['partner'];
            $ttl = (int) config('location.offer_ttl_seconds', 60);

            $offer = DeliveryRequest::create([
                'order_id' => $lockedOrder->id,
                'delivery_partner_id' => $partner->id,
                'status' => 'pending',
                'offered_at' => now(),
                'expires_at' => now()->addSeconds($ttl),
                'distance_km' => $candidate['distance_to_branch_km'],
            ]);

            DeliveryOfferUpdated::dispatch($offer, $partner->id, $lockedOrder->id, 'offered');

            return $offer;
        });
    }
}
