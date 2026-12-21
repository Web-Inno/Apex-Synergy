<?php

namespace App\Policies;

use App\Models\RestaurantSubscription;
use App\Models\User;

class RestaurantSubscriptionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin')
            || ($user->hasRole('restaurant') && $user->restaurantProfile !== null);
    }

    public function view(User $user, RestaurantSubscription $subscription): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $user->hasRole('restaurant')
            && $user->restaurantProfile !== null
            && $subscription->restaurant_profile_id === $user->restaurantProfile->id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole('restaurant')
            && $user->restaurantProfile !== null;
    }

    public function update(User $user, RestaurantSubscription $subscription): bool
    {
        return $user->hasRole('admin');
    }
}
