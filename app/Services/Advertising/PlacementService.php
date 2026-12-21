<?php

namespace App\Services\Advertising;

use App\Models\Advertisement;
use App\Models\AdvertisingPlacement;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class PlacementService
{
    /**
     * Ensure the placement is active and has capacity for the requested schedule.
     */
    public function assertCapacityAvailable(
        AdvertisingPlacement $placement,
        CarbonInterface $startsAt,
        CarbonInterface $endsAt,
        ?int $ignoreAdvertisementId = null
    ): void {
        if (! $placement->is_active) {
            throw new InvalidArgumentException("Placement [{$placement->code}] is currently inactive.");
        }

        $overlappingCount = Advertisement::query()
            ->where('advertising_placement_id', $placement->id)
            ->where('approval_status', Advertisement::APPROVAL_APPROVED)
            ->whereIn('publication_status', [Advertisement::PUB_SCHEDULED, Advertisement::PUB_ACTIVE])
            ->when($ignoreAdvertisementId !== null, fn ($q) => $q->whereKeyNot($ignoreAdvertisementId))
            ->where(function ($q) use ($startsAt, $endsAt) {
                $q->where(function ($inner) use ($endsAt) {
                    $inner->whereNull('starts_at')->orWhere('starts_at', '<=', $endsAt);
                })->where(function ($inner) use ($startsAt) {
                    $inner->whereNull('ends_at')->orWhere('ends_at', '>=', $startsAt);
                });
            })
            ->lockForUpdate()
            ->count();

        if ($overlappingCount >= $placement->max_concurrent_ads) {
            throw new InvalidArgumentException(
                "Placement [{$placement->code}] has reached its maximum concurrent capacity ({$placement->max_concurrent_ads})."
            );
        }
    }
}
