<?php

namespace App\Policies;

use App\Models\GrowthProposal;
use App\Models\User;

class GrowthProposalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role?->slug === 'admin' || $user->restaurantProfile !== null;
    }

    public function view(User $user, GrowthProposal $proposal): bool
    {
        if ($user->role?->slug === 'admin') {
            return true;
        }

        return $user->restaurantProfile !== null
            && (int) $proposal->restaurant_id === (int) $user->restaurantProfile->id;
    }

    public function submitRevision(User $user, GrowthProposal $proposal): bool
    {
        return $user->restaurantProfile !== null
            && (int) $proposal->restaurant_id === (int) $user->restaurantProfile->id
            && $proposal->status === GrowthProposal::STATUS_INFORMATION_REQUIRED;
    }

    public function manageAdmin(User $user): bool
    {
        return $user->role?->slug === 'admin';
    }
}
