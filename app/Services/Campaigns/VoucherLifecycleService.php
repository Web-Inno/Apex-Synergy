<?php

namespace App\Services\Campaigns;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\PromotionalCampaign;
use App\Models\SponsorshipContribution;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use App\Services\Sponsorship\SponsorFundingService;
use Illuminate\Support\Facades\DB;
use LogicException;

class VoucherLifecycleService
{
    public function __construct(
        private readonly CampaignBudgetService $campaignBudget,
        private readonly SponsorFundingService $sponsorFunding
    ) {}

    public function canRedeem(VoucherUsage $usage): bool
    {
        return $usage->status === VoucherUsage::STATUS_RESERVED;
    }

    public function canRelease(VoucherUsage $usage): bool
    {
        return $usage->status === VoucherUsage::STATUS_RESERVED;
    }

    /**
     * Reserve voucher usage and campaign/sponsor budgets atomically for a new order.
     *
     * @param  array<string, mixed>  $calc
     */
    public function reserveForOrder(Order $order, User $customer, array $calc): VoucherUsage
    {
        return DB::transaction(function () use ($order, $customer, $calc): VoucherUsage {
            /** @var Voucher $voucher */
            $voucher = $calc['voucher'];

            $existing = VoucherUsage::query()->where('order_id', $order->id)->lockForUpdate()->first();
            if ($existing !== null) {
                return $existing;
            }

            if ($voucher->sponsorship_contribution_id !== null && $calc['sponsor_funded_amount'] > 0) {
                $contribution = SponsorshipContribution::query()->findOrFail($voucher->sponsorship_contribution_id);
                $this->sponsorFunding->reserve($contribution, (float) $calc['sponsor_funded_amount']);
            }

            if ($voucher->promotional_campaign_id !== null) {
                $campaign = PromotionalCampaign::query()->findOrFail($voucher->promotional_campaign_id);
                $campaignBudgetNeeded = round((float) $calc['platform_funded_amount'] + (float) $calc['sponsor_funded_amount'], 2);
                if ($campaignBudgetNeeded > 0) {
                    $this->campaignBudget->reserve($campaign, $campaignBudgetNeeded);
                }
            }

            $now = now();
            $usage = VoucherUsage::create([
                'voucher_id' => $voucher->id,
                'user_id' => $customer->id,
                'order_id' => $order->id,
                'discount_amount' => $calc['discount_amount'],
                'status' => VoucherUsage::STATUS_RESERVED,
                'restaurant_funded_amount' => $calc['restaurant_funded_amount'],
                'platform_funded_amount' => $calc['platform_funded_amount'],
                'sponsor_funded_amount' => $calc['sponsor_funded_amount'],
                'reserved_at' => $now,
                'created_at' => $now,
            ]);

            $this->recordAudit($voucher->id, $order->id, 'voucher.reserved', null, VoucherUsage::STATUS_RESERVED, 'Order placed', $customer->id);

            return $usage;
        });
    }

    /**
     * Transition a reserved voucher usage to redeemed upon order completion (idempotent).
     */
    public function redeemForOrder(Order $order, ?int $actorId = null): ?VoucherUsage
    {
        return DB::transaction(function () use ($order, $actorId): ?VoucherUsage {
            $usage = VoucherUsage::query()
                ->with('voucher')
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->first();

            if ($usage === null) {
                return null;
            }

            if ($usage->status === VoucherUsage::STATUS_REDEEMED) {
                return $usage;
            }

            if (! $this->canRedeem($usage)) {
                throw new LogicException("Voucher usage #{$usage->id} cannot be redeemed from status [{$usage->status}].");
            }

            $platformFunded = round((float) $usage->platform_funded_amount, 2);
            $sponsorFunded = round((float) $usage->sponsor_funded_amount, 2);

            if ($usage->voucher?->sponsorship_contribution_id !== null && $sponsorFunded > 0) {
                $contribution = SponsorshipContribution::query()->find($usage->voucher->sponsorship_contribution_id);
                if ($contribution !== null) {
                    $this->sponsorFunding->consume($contribution, $sponsorFunded, true);
                }
            }

            if ($order->promotional_campaign_id !== null) {
                $campaign = PromotionalCampaign::query()->find($order->promotional_campaign_id);
                $totalCampaignSpend = round($platformFunded + $sponsorFunded, 2);
                if ($campaign !== null && $totalCampaignSpend > 0) {
                    $this->campaignBudget->consume($campaign, $totalCampaignSpend, true);
                }
            }

            $usage->forceFill([
                'status' => VoucherUsage::STATUS_REDEEMED,
                'redeemed_at' => now(),
            ])->save();

            $this->recordAudit($usage->voucher_id, $order->id, 'voucher.redeemed', VoucherUsage::STATUS_RESERVED, VoucherUsage::STATUS_REDEEMED, 'Order completed', $actorId);

            return $usage->refresh();
        });
    }

    /**
     * Release a reserved voucher usage and restore campaign/sponsor funding on cancellation (idempotent).
     */
    public function releaseForOrder(Order $order, string $reason, ?int $actorId = null): ?VoucherUsage
    {
        return DB::transaction(function () use ($order, $reason, $actorId): ?VoucherUsage {
            $usage = VoucherUsage::query()
                ->with('voucher')
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->first();

            if ($usage === null) {
                return null;
            }

            if ($usage->status === VoucherUsage::STATUS_RELEASED) {
                return $usage;
            }

            if (! $this->canRelease($usage)) {
                throw new LogicException("Voucher usage #{$usage->id} in status [{$usage->status}] cannot be released via cancellation.");
            }

            $platformFunded = round((float) $usage->platform_funded_amount, 2);
            $sponsorFunded = round((float) $usage->sponsor_funded_amount, 2);

            if ($usage->voucher?->sponsorship_contribution_id !== null && $sponsorFunded > 0) {
                $contribution = SponsorshipContribution::query()->find($usage->voucher->sponsorship_contribution_id);
                if ($contribution !== null) {
                    $this->sponsorFunding->release($contribution, $sponsorFunded);
                }
            }

            if ($order->promotional_campaign_id !== null) {
                $campaign = PromotionalCampaign::query()->find($order->promotional_campaign_id);
                $totalCampaignReserved = round($platformFunded + $sponsorFunded, 2);
                if ($campaign !== null && $totalCampaignReserved > 0) {
                    $this->campaignBudget->release($campaign, $totalCampaignReserved);
                }
            }

            $usage->forceFill([
                'status' => VoucherUsage::STATUS_RELEASED,
                'released_at' => now(),
                'release_reason' => mb_substr($reason, 0, 255),
            ])->save();

            $this->recordAudit($usage->voucher_id, $order->id, 'voucher.released', VoucherUsage::STATUS_RESERVED, VoucherUsage::STATUS_RELEASED, $reason, $actorId);

            return $usage->refresh();
        });
    }

    private function recordAudit(
        int $voucherId,
        int $orderId,
        string $action,
        ?string $previousStatus,
        string $newStatus,
        string $reason,
        ?int $actorId
    ): void {
        AuditLog::create([
            'user_id' => $actorId,
            'action' => $action,
            'module' => 'vouchers',
            'auditable_type' => Voucher::class,
            'auditable_id' => $voucherId,
            'old_values' => $previousStatus !== null ? ['status' => $previousStatus, 'order_id' => $orderId] : null,
            'new_values' => ['status' => $newStatus, 'order_id' => $orderId, 'reason' => $reason],
            'created_at' => now(),
        ]);
    }
}
