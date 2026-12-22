<?php

namespace App\Policies;

use App\Models\DeliveryPartnerProfile;
use App\Models\PayoutAccount;
use App\Models\RestaurantProfile;
use App\Models\User;

class PayoutAccountPolicy
{
    public function view(User $user, PayoutAccount $account): bool
    {
        if ($user->hasRole('admin') && ($user->hasPermission('settlements.view') || $user->hasPermission('settlements.manage'))) {
            return true;
        }

        return $this->ownsAccount($user, $account);
    }

    public function update(User $user, PayoutAccount $account): bool
    {
        return $this->ownsAccount($user, $account);
    }

    public function verify(User $user, PayoutAccount $account): bool
    {
        return $user->hasRole('admin') && $user->hasPermission('settlements.manage');
    }

    private function ownsAccount(User $user, PayoutAccount $account): bool
    {
        if ($account->owner_type === RestaurantProfile::class) {
            return $user->restaurantProfile?->id === (int) $account->owner_id;
        }

        if ($account->owner_type === DeliveryPartnerProfile::class) {
            return $user->deliveryPartnerProfile?->id === (int) $account->owner_id;
        }

        return false;
    }
}
