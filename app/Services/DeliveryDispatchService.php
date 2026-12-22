<?php

namespace App\Services;

use App\Events\DeliveryOfferCreated;
use App\Models\DeliveryPartnerProfile;
use App\Models\DeliveryRequest;
use App\Models\Order;
use Illuminate\Support\Collection;

class DeliveryDispatchService
{
    public function __construct(
        private LocationService $locationService
    ) {}

    /**
     * Offer an order to eligible, nearby, recently-located delivery partners.
     *
     * @return Collection<int, DeliveryRequest>
     */
    public function dispatchForOrder(Order $order, ?float $radiusKm = null): Collection
    {
        $order->loadMissing('branch');

        // Riders need to be near the restaurant pickup point, not the customer's dropoff.
        $centerLat = $order->branch?->latitude;
        $centerLng = $order->branch?->longitude;

        if ($centerLat === null || $centerLng === null) {
            return collect();
        }

        $centerLat = (float) $centerLat;
        $centerLng = (float) $centerLng;

        $dispatchRadiusKm = $radiusKm ?? (float) config('location.dispatch_radius_km', 5.0);
        $maxAgeSeconds = (int) config('location.partner_location_max_age_seconds', 300);
        $offerTtlSeconds = (int) config('location.offer_ttl_seconds', 60);

        $freshAfter = now()->subSeconds($maxAgeSeconds);
        $box = $this->locationService->boundingBox($centerLat, $centerLng, $dispatchRadiusKm);

        $partners = DeliveryPartnerProfile::query()
            ->where('verification_status', 'approved')
            ->where('availability_status', 'available')
            ->whereNotNull('current_latitude')
            ->whereNotNull('current_longitude')
            ->where('location_updated_at', '>=', $freshAfter)
            ->whereBetween('current_latitude', [$box['min_lat'], $box['max_lat']])
            ->whereBetween('current_longitude', [$box['min_lng'], $box['max_lng']])
            ->get()
            ->filter(function (DeliveryPartnerProfile $partner) use ($centerLat, $centerLng, $dispatchRadiusKm) {
                $distanceKm = $this->locationService->distanceKm(
                    $centerLat,
                    $centerLng,
                    (float) $partner->current_latitude,
                    (float) $partner->current_longitude
                );

                return $distanceKm <= $dispatchRadiusKm;
            });

        $created = collect();

        foreach ($partners as $partner) {
            $alreadyPending = DeliveryRequest::query()
                ->where('order_id', $order->id)
                ->where('delivery_partner_id', $partner->id)
                ->where('status', 'pending')
                ->where(function ($query) {
                    $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->exists();

            if ($alreadyPending) {
                continue;
            }

            $offer = DeliveryRequest::create([
                'order_id' => $order->id,
                'delivery_partner_id' => $partner->id,
                'status' => 'pending',
                'offered_at' => now(),
                'expires_at' => now()->addSeconds($offerTtlSeconds),
            ]);

            $offer->setRelation('order', $order);
            DeliveryOfferCreated::dispatch($offer);

            $created->push($offer);
        }

        return $created;
    }
}
