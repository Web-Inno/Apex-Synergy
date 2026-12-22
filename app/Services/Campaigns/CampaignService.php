<?php

namespace App\Services\Campaigns;

use App\Models\CampaignParticipant;
use App\Models\PromotionalCampaign;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CampaignService
{
    public function __construct(
        private readonly CampaignEligibilityService $eligibility
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, int $actorId): PromotionalCampaign
    {
        $startsAt = isset($data['starts_at']) ? Carbon::parse($data['starts_at']) : null;
        $endsAt = isset($data['ends_at']) ? Carbon::parse($data['ends_at']) : null;

        if ($startsAt !== null && $endsAt !== null && $endsAt->lte($startsAt)) {
            throw new InvalidArgumentException('Campaign end date must be after start date.');
        }

        return PromotionalCampaign::create([
            'name' => $data['name'],
            'code' => Str::upper($data['code']),
            'description' => $data['description'] ?? null,
            'campaign_type' => $data['campaign_type'],
            'banner_image' => $data['banner_image'] ?? null,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'budget' => round((float) ($data['budget'] ?? 0), 2),
            'currency' => $data['currency'] ?? 'MMK',
            'funding_source' => $data['funding_source'] ?? 'platform',
            'eligibility_rules' => $data['eligibility_rules'] ?? null,
            'status' => PromotionalCampaign::STATUS_DRAFT,
            'created_by' => $actorId,
        ]);
    }

    public function addParticipant(
        PromotionalCampaign $campaign,
        ?int $restaurantProfileId,
        ?int $businessPartnerId,
        string $role = 'merchant',
        string $status = 'accepted'
    ): CampaignParticipant {
        return CampaignParticipant::query()->updateOrCreate(
            [
                'promotional_campaign_id' => $campaign->id,
                'restaurant_profile_id' => $restaurantProfileId,
            ],
            [
                'business_partner_id' => $businessPartnerId,
                'participant_role' => $role,
                'status' => $status,
                'invited_at' => now(),
                'responded_at' => $status === 'accepted' ? now() : null,
            ]
        );
    }

    public function attachVoucher(PromotionalCampaign $campaign, Voucher $voucher, array $fundingConfig = []): void
    {
        $restPct = round((float) ($fundingConfig['restaurant_share_pct'] ?? $voucher->restaurant_share_pct ?? 0), 2);
        $platPct = round((float) ($fundingConfig['platform_share_pct'] ?? $voucher->platform_share_pct ?? 100), 2);
        $sponPct = round((float) ($fundingConfig['sponsor_share_pct'] ?? $voucher->sponsor_share_pct ?? 0), 2);

        if (abs(($restPct + $platPct + $sponPct) - 100.0) > 0.01) {
            throw new InvalidArgumentException('Voucher funding percentages must sum to 100%.');
        }

        $campaign->vouchers()->syncWithoutDetaching([
            $voucher->id => [
                'funding_mode' => $fundingConfig['funding_mode'] ?? 'shared',
                'restaurant_share_pct' => $restPct,
                'platform_share_pct' => $platPct,
                'sponsor_share_pct' => $sponPct,
                'allocated_budget' => $fundingConfig['allocated_budget'] ?? null,
            ],
        ]);

        $voucher->forceFill([
            'promotional_campaign_id' => $campaign->id,
            'restaurant_share_pct' => $restPct,
            'platform_share_pct' => $platPct,
            'sponsor_share_pct' => $sponPct,
        ])->save();
    }

    public function review(
        PromotionalCampaign $campaign,
        string $action,
        int $adminUserId,
        ?string $reason = null
    ): PromotionalCampaign {
        return DB::transaction(function () use ($campaign, $action, $adminUserId, $reason): PromotionalCampaign {
            $locked = PromotionalCampaign::query()->whereKey($campaign->id)->lockForUpdate()->firstOrFail();

            if ($action === 'approve') {
                $locked->forceFill([
                    'status' => PromotionalCampaign::STATUS_APPROVED,
                    'approved_by' => $adminUserId,
                    'approved_at' => now(),
                    'rejection_reason' => null,
                ])->save();
            } elseif ($action === 'activate') {
                $this->eligibility->assertCanActivate($locked);
                $locked->forceFill(['status' => PromotionalCampaign::STATUS_ACTIVE])->save();
            } elseif ($action === 'pause') {
                $locked->forceFill(['status' => PromotionalCampaign::STATUS_PAUSED])->save();
            } elseif ($action === 'cancel') {
                $locked->forceFill(['status' => PromotionalCampaign::STATUS_CANCELLED])->save();
            } elseif ($action === 'reject') {
                $locked->forceFill([
                    'status' => PromotionalCampaign::STATUS_REJECTED,
                    'approved_by' => $adminUserId,
                    'approved_at' => now(),
                    'rejection_reason' => $reason,
                ])->save();
            } else {
                throw new InvalidArgumentException("Unsupported campaign action [{$action}].");
            }

            return $locked->refresh()->load(['participants', 'vouchers']);
        });
    }
}
