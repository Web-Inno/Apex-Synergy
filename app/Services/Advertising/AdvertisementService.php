<?php

namespace App\Services\Advertising;

use App\Models\Advertisement;
use App\Models\AdvertisingPackage;
use App\Models\AdvertisingPlacement;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AdvertisementService
{
    public function __construct(
        private readonly PlacementService $placements,
        private readonly AdvertisingBillingService $billing
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, int $actorId, bool $submitImmediately = true): Advertisement
    {
        return DB::transaction(function () use ($data, $actorId, $submitImmediately): Advertisement {
            $placement = AdvertisingPlacement::query()->lockForUpdate()->findOrFail($data['advertising_placement_id']);
            $package = isset($data['advertising_package_id'])
                ? AdvertisingPackage::query()->findOrFail($data['advertising_package_id'])
                : null;

            $isHouseAd = (bool) ($data['is_house_ad'] ?? false);
            $price = $isHouseAd ? 0.0 : round((float) ($package?->price ?? $data['price_snapshot'] ?? 0), 2);

            $startsAt = isset($data['starts_at']) ? Carbon::parse($data['starts_at']) : now();
            $endsAt = isset($data['ends_at'])
                ? Carbon::parse($data['ends_at'])
                : $startsAt->copy()->addDays($package?->duration_days ?? 7);

            if ($endsAt->lte($startsAt)) {
                throw new InvalidArgumentException('Advertisement end date must be after start date.');
            }

            if ($package !== null && is_array($package->placement_eligibility) && $package->placement_eligibility !== []) {
                if (! in_array($placement->code, $package->placement_eligibility, true)) {
                    throw new InvalidArgumentException("Package [{$package->slug}] is not eligible for placement [{$placement->code}].");
                }
            }

            $this->placements->assertCapacityAvailable($placement, $startsAt, $endsAt);

            $ad = Advertisement::create([
                'name' => $data['name'],
                'advertiser_type' => $data['advertiser_type'] ?? 'restaurant',
                'restaurant_profile_id' => $data['restaurant_profile_id'] ?? null,
                'business_partner_id' => $data['business_partner_id'] ?? null,
                'promotional_campaign_id' => $data['promotional_campaign_id'] ?? null,
                'advertising_package_id' => $package?->id,
                'advertising_placement_id' => $placement->id,
                'ad_type' => $data['ad_type'] ?? 'homepage_banner',
                'is_house_ad' => $isHouseAd,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'desktop_image' => $data['desktop_image'] ?? null,
                'mobile_image' => $data['mobile_image'] ?? null,
                'destination_url' => $data['destination_url'] ?? null,
                'target_restaurant_id' => $data['target_restaurant_id'] ?? null,
                'target_menu_item_id' => $data['target_menu_item_id'] ?? null,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'price_snapshot' => $price,
                'currency' => $package?->currency ?? 'MMK',
                'payment_status' => $isHouseAd || $price <= 0 ? Advertisement::PAYMENT_WAIVED : Advertisement::PAYMENT_UNPAID,
                'approval_status' => $submitImmediately ? Advertisement::APPROVAL_SUBMITTED : Advertisement::APPROVAL_DRAFT,
                'publication_status' => $isHouseAd || $price <= 0 ? Advertisement::PUB_DRAFT : Advertisement::PUB_AWAITING_PAYMENT,
                'created_by' => $actorId,
            ]);

            if (! $isHouseAd && $price > 0) {
                $this->billing->createInvoiceForAdvertisement($ad);
            }

            return $ad->load(['package', 'placement', 'invoice']);
        });
    }

    public function review(
        Advertisement $advertisement,
        string $action,
        int $adminUserId,
        ?string $reason = null
    ): Advertisement {
        return DB::transaction(function () use ($advertisement, $action, $adminUserId, $reason): Advertisement {
            $locked = Advertisement::query()
                ->with('placement')
                ->whereKey($advertisement->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($action === 'approve') {
                if ($locked->starts_at !== null && $locked->ends_at !== null) {
                    $this->placements->assertCapacityAvailable(
                        $locked->placement,
                        $locked->starts_at,
                        $locked->ends_at,
                        $locked->id
                    );
                }

                $isPaidOrWaived = $locked->is_house_ad
                    || in_array($locked->payment_status, [Advertisement::PAYMENT_PAID, Advertisement::PAYMENT_WAIVED], true);

                $pubStatus = ! $isPaidOrWaived
                    ? Advertisement::PUB_AWAITING_PAYMENT
                    : (($locked->starts_at !== null && $locked->starts_at->gt(now()))
                        ? Advertisement::PUB_SCHEDULED
                        : Advertisement::PUB_ACTIVE);

                $locked->forceFill([
                    'approval_status' => Advertisement::APPROVAL_APPROVED,
                    'publication_status' => $pubStatus,
                    'approved_by' => $adminUserId,
                    'approved_at' => now(),
                    'rejection_reason' => null,
                ])->save();
            } elseif ($action === 'reject') {
                $locked->forceFill([
                    'approval_status' => Advertisement::APPROVAL_REJECTED,
                    'publication_status' => Advertisement::PUB_CANCELLED,
                    'approved_by' => $adminUserId,
                    'approved_at' => now(),
                    'rejection_reason' => $reason,
                ])->save();
            } elseif ($action === 'revision') {
                $locked->forceFill([
                    'approval_status' => Advertisement::APPROVAL_REVISION_REQUESTED,
                    'rejection_reason' => $reason,
                ])->save();
            } elseif ($action === 'pause') {
                $locked->forceFill(['publication_status' => Advertisement::PUB_PAUSED])->save();
            } elseif ($action === 'cancel') {
                $locked->forceFill(['publication_status' => Advertisement::PUB_CANCELLED])->save();
            } else {
                throw new InvalidArgumentException("Unsupported advertisement review action [{$action}].");
            }

            return $locked->refresh()->load(['package', 'placement', 'invoice']);
        });
    }
}
