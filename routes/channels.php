<?php

use App\Models\DeliveryPartnerProfile;
use App\Models\Order;
use App\Models\RestaurantProfile;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('orders.{order}', function (User $user, Order $order): bool {
    if ($user->hasRole('admin') && $user->hasPermission('orders.track')) {
        return true;
    }

    if ($order->customer_id === $user->id) {
        return true;
    }

    $order->loadMissing(['branch.restaurantProfile', 'delivery.deliveryPartner']);

    if ($order->branch?->restaurantProfile?->user_id === $user->id) {
        return true;
    }

    return $order->delivery?->deliveryPartner?->user_id === $user->id;
});

Broadcast::channel('restaurants.{restaurantProfile}', function (User $user, RestaurantProfile $restaurantProfile): bool {
    return $user->hasRole('admin') || $restaurantProfile->user_id === $user->id;
});

Broadcast::channel('delivery-partners.{deliveryPartnerProfile}', function (User $user, DeliveryPartnerProfile $deliveryPartnerProfile): bool {
    return $user->hasRole('admin') || $deliveryPartnerProfile->user_id === $user->id;
});

Broadcast::channel('dispatch.admin', function (User $user): bool {
    return $user->hasRole('admin')
        && ($user->hasPermission('deliveries.assign') || $user->hasPermission('orders.track'));
});
