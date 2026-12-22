<?php

namespace App\Services;

use App\Events\DeliveryOfferUpdated;
use App\Events\OrderStatusUpdated;
use App\Models\DeliveryRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\Campaigns\VoucherLifecycleService;
use App\Services\Finance\OrderEarningsService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OrderStatusService
{
    /**
     * Allowed order status transitions.
     *
     * @var array<string, list<string>>
     */
    private const TRANSITIONS = [
        'pending' => ['accepted', 'rejected', 'cancelled'],
        'accepted' => ['preparing', 'cancelled'],
        'preparing' => ['ready_for_pickup', 'cancelled'],
        'ready_for_pickup' => ['picked_up', 'cancelled'],
        'picked_up' => ['on_the_way'],
        'on_the_way' => ['delivered', 'failed'],
        'delivered' => ['completed'],
        'completed' => [],
        'rejected' => [],
        'cancelled' => [],
        'failed' => [],
    ];

    public function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    public function transition(Order $order, string $newStatus, ?User $actor = null, ?string $remarks = null): Order
    {
        return DB::transaction(function () use ($order, $newStatus, $actor, $remarks) {
            $locked = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $previousStatus = $locked->order_status;

            if (! $this->canTransition($previousStatus, $newStatus)) {
                throw new InvalidArgumentException(
                    "Invalid order status transition from [{$previousStatus}] to [{$newStatus}]."
                );
            }

            $updates = ['order_status' => $newStatus];

            if ($newStatus === 'accepted' && $locked->accepted_at === null) {
                $updates['accepted_at'] = now();
            }

            if ($newStatus === 'completed' && $locked->completed_at === null) {
                $updates['completed_at'] = now();
            }

            if ($newStatus === 'cancelled' && $remarks !== null) {
                $updates['cancellation_reason'] = $remarks;
            }

            $locked->forceFill($updates)->save();

            $now = now();

            $locked->statusHistories()->create([
                'previous_status' => $previousStatus,
                'new_status' => $newStatus,
                'changed_by' => $actor?->id,
                'remarks' => $remarks,
                'created_at' => $now,
            ]);

            $locked->loadMissing(['branch', 'delivery']);

            $cancelledOffers = collect();
            if (in_array($newStatus, ['cancelled', 'rejected', 'failed'], true)) {
                app(VoucherLifecycleService::class)->releaseForOrder(
                    $locked,
                    $remarks ?? "Order {$newStatus}",
                    $actor?->id
                );

                $cancelledOffers = DeliveryRequest::query()
                    ->where('order_id', $locked->id)
                    ->where('status', 'pending')
                    ->get();

                if ($cancelledOffers->isNotEmpty()) {
                    DeliveryRequest::query()
                        ->whereKey($cancelledOffers->pluck('id'))
                        ->update(['status' => 'cancelled', 'responded_at' => $now]);

                    foreach ($cancelledOffers as $offer) {
                        $offer->status = 'cancelled';
                    }
                }

                if ($locked->delivery && ! in_array($locked->delivery->status, ['delivered', 'failed'], true)) {
                    $locked->delivery->forceFill([
                        'status' => 'failed',
                        'failure_reason' => $remarks ?? "Order {$newStatus}",
                    ])->save();
                }
            }

            if ($newStatus === 'completed') {
                app(OrderEarningsService::class)->postCompletionEarnings($locked, $actor?->id);
            }

            $restaurantProfileId = $locked->branch->restaurant_profile_id;
            $timestamp = $now->toIso8601String();

            DB::afterCommit(function () use ($locked, $restaurantProfileId, $previousStatus, $newStatus, $timestamp, $cancelledOffers) {
                foreach ($cancelledOffers as $offer) {
                    DeliveryOfferUpdated::dispatch($offer, 'pending', 'cancelled', $timestamp);
                }

                OrderStatusUpdated::dispatch(
                    $locked,
                    $restaurantProfileId,
                    $previousStatus,
                    $newStatus,
                    $timestamp
                );
            });

            return $locked->refresh();
        });
    }
}
