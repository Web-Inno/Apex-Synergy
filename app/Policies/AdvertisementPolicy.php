<?php

namespace App\Policies;

use App\Models\Advertisement;
use App\Models\User;

class AdvertisementPolicy
{
    public function view(User $user, Advertisement $advertisement): bool
    {
        if ($user->hasRole('admin') && $user->hasPermission('advertisements.view')) {
            return true;
        }

        return $user->hasRole('restaurant')
            && $user->restaurantProfile !== null
            && $advertisement->restaurant_profile_id === $user->restaurantProfile->id;
    }

    public function update(User $user, Advertisement $advertisement): bool
    {
        if ($user->hasRole('admin') && $user->hasPermission('advertisements.update')) {
            return true;
        }

        return $user->hasRole('restaurant')
            && $user->restaurantProfile !== null
            && $advertisement->restaurant_profile_id === $user->restaurantProfile->id
            && in_array($advertisement->approval_status, [
                Advertisement::APPROVAL_DRAFT,
                Advertisement::APPROVAL_REVISION_REQUESTED,
            ], true);
    }
}
