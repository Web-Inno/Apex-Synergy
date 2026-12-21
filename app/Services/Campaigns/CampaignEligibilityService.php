<?php

namespace App\Services\Campaigns;

use App\Models\PromotionalCampaign;
use App\Models\RestaurantProfile;
use InvalidArgumentException;

class CampaignEligibilityService
{
    public function assertCanActivate(PromotionalCampaign $campaign): void
    {
        if (! in_array($campaign->status, [
            PromotionalCampaign::STATUS_APPROVED,
            PromotionalCampaign::STATUS_SCHEDULED,
            PromotionalCampaign::STATUS_PAUSED,
        ], true)) {
            throw new InvalidArgumentException("Campaign must be approved before activation (current: {$campaign->status}).");
        }

        if ($campaign->starts_at !== null && $campaign->ends_at !== null && $campaign->ends_at->lte($campaign->starts_at)) {
            throw new InvalidArgumentException('Campaign end date must be after start date.');
        }

        if ($campaign->ends_at !== null && $campaign->ends_at->lt(now())) {
            throw new InvalidArgumentException('Expired campaigns cannot be activated.');
        }

        $requireAll = (bool) ($campaign->eligibility_rules['require_all_participants'] ?? false);
        if ($requireAll && $campaign->participants()->where('status', '!=', 'accepted')->exists()) {
            throw new InvalidArgumentException('All required campaign participants must accept before activation.');
        }
    }

    public function isRestaurantEligible(PromotionalCampaign $campaign, RestaurantProfile $restaurant): bool
    {
        if ($campaign->status !== PromotionalCampaign::STATUS_ACTIVE) {
            return false;
        }

        $now = now();
        if ($campaign->starts_at !== null && $campaign->starts_at->gt($now)) {
            return false;
        }
        if ($campaign->ends_at !== null && $campaign->ends_at->lt($now)) {
            return false;
        }

        $hasAnyParticipants = $campaign->participants()->exists();
        if (! $hasAnyParticipants) {
            return true;
        }

        return $campaign->participants()
            ->where('restaurant_profile_id', $restaurant->id)
            ->where('status', 'accepted')
            ->exists();
    }
}
