<?php

namespace App\Services\Campaigns;

use App\Models\Order;
use App\Models\PromotionalCampaign;
use App\Models\RestaurantBranch;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherClaim;
use App\Models\VoucherUsage;
use App\Services\Sponsorship\SponsorFundingService;
use Illuminate\Support\Str;
use InvalidArgumentException;

class VoucherCheckoutService
{
    public function __construct(
        private readonly CampaignEligibilityService $eligibility,
        private readonly CampaignBudgetService $campaignBudget,
        private readonly SponsorFundingService $sponsorFunding
    ) {}

    /**
     * Validate a voucher code and calculate discount + funding split server-side.
     *
     * @return array{
     *     voucher: Voucher,
     *     discount_amount: float,
     *     food_discount_amount: float,
     *     delivery_discount_amount: float,
     *     restaurant_funded_amount: float,
     *     platform_funded_amount: float,
     *     sponsor_funded_amount: float,
     *     commission_base_subtotal: float,
     *     promotional_campaign_id: int|null
     * }
     */
    public function validateAndCalculate(
        string $rawCode,
        User $customer,
        RestaurantBranch $branch,
        float $subtotal,
        float $deliveryFee,
        ?string $paymentMethod = null
    ): array {
        $code = Str::upper(trim($rawCode));
        $voucher = Voucher::query()->where('code', $code)->lockForUpdate()->first();

        if ($voucher === null || ! $voucher->is_active || $voucher->is_revoked) {
            throw new InvalidArgumentException('Voucher code is invalid, inactive, or revoked.');
        }

        $now = now();
        if ($voucher->starts_at !== null && $voucher->starts_at->gt($now)) {
            throw new InvalidArgumentException('Voucher is not active yet.');
        }
        if ($voucher->expires_at !== null && $voucher->expires_at->lt($now)) {
            throw new InvalidArgumentException('Voucher has expired.');
        }

        if ($voucher->requires_claim) {
            $hasActiveClaim = VoucherClaim::query()
                ->where('voucher_id', $voucher->id)
                ->where('customer_id', $customer->id)
                ->where('status', VoucherClaim::STATUS_ACTIVE)
                ->exists();

            if (! $hasActiveClaim) {
                throw new InvalidArgumentException('You must claim this voucher before using it at checkout.');
            }
        }

        if (! $voucher->allow_multiple_customers) {
            $claimedByOther = VoucherClaim::query()
                ->where('voucher_id', $voucher->id)
                ->where('status', VoucherClaim::STATUS_ACTIVE)
                ->where('customer_id', '!=', $customer->id)
                ->exists();

            $usedByOther = VoucherUsage::query()
                ->where('voucher_id', $voucher->id)
                ->whereIn('status', [VoucherUsage::STATUS_RESERVED, VoucherUsage::STATUS_REDEEMED])
                ->where('user_id', '!=', $customer->id)
                ->exists();

            if ($claimedByOther || $usedByOther) {
                throw new InvalidArgumentException('This voucher has already been claimed by another customer.');
            }
        }

        if (
            is_array($voucher->allowed_payment_methods) &&
            count($voucher->allowed_payment_methods) > 0 &&
            $paymentMethod !== null &&
            ! in_array($paymentMethod, $voucher->allowed_payment_methods, true)
        ) {
            throw new InvalidArgumentException('This voucher is not eligible for the selected payment method.');
        }

        if ($voucher->restaurant_profile_id !== null && $voucher->restaurant_profile_id !== $branch->restaurant_profile_id) {
            throw new InvalidArgumentException('Voucher is not valid for this restaurant.');
        }

        if ($voucher->promotional_campaign_id !== null) {
            $campaign = PromotionalCampaign::query()->find($voucher->promotional_campaign_id);
            if ($campaign === null || ! $this->eligibility->isRestaurantEligible($campaign, $branch->restaurantProfile)) {
                throw new InvalidArgumentException('Restaurant is not eligible for this campaign voucher.');
            }
        }

        if ($voucher->usage_limit !== null) {
            $usedCount = VoucherUsage::query()
                ->where('voucher_id', $voucher->id)
                ->whereIn('status', [VoucherUsage::STATUS_RESERVED, VoucherUsage::STATUS_REDEEMED])
                ->count();
            if ($usedCount >= $voucher->usage_limit) {
                throw new InvalidArgumentException('Voucher redemption limit has been reached.');
            }
        }

        if ($voucher->per_user_limit !== null) {
            $userUsedCount = VoucherUsage::query()
                ->where('voucher_id', $voucher->id)
                ->where('user_id', $customer->id)
                ->whereIn('status', [VoucherUsage::STATUS_RESERVED, VoucherUsage::STATUS_REDEEMED])
                ->count();

            if ($userUsedCount >= $voucher->per_user_limit) {
                throw new InvalidArgumentException('You have already reached the usage limit for this voucher.');
            }
        }

        if ($subtotal < (float) $voucher->minimum_order_amount) {
            throw new InvalidArgumentException('Order subtotal does not meet the voucher minimum order amount.');
        }

        $foodDiscount = 0.0;
        $deliveryDiscount = 0.0;

        if ($voucher->free_delivery) {
            $deliveryDiscount = round($deliveryFee, 2);
        } else {
            $foodDiscount = $voucher->calculateDiscount($subtotal);
        }

        $totalDiscount = round($foodDiscount + $deliveryDiscount, 2);

        $totalCents = (int) round($totalDiscount * 100);
        $restPct = (float) $voucher->restaurant_share_pct;
        $platPct = (float) $voucher->platform_share_pct;
        $sponPct = (float) $voucher->sponsor_share_pct;

        if (abs(($restPct + $platPct + $sponPct) - 100.0) > 0.01) {
            $restPct = $voucher->funded_by === 'restaurant' ? 100.0 : 0.0;
            $platPct = $voucher->funded_by === 'restaurant' ? 0.0 : 100.0;
            $sponPct = 0.0;
        }

        $restCents = (int) round(($totalCents * $restPct) / 100);
        $sponCents = (int) round(($totalCents * $sponPct) / 100);
        $platCents = max(0, $totalCents - $restCents - $sponCents);

        $restaurantFunded = round($restCents / 100, 2);
        $platformFunded = round($platCents / 100, 2);
        $sponsorFunded = round($sponCents / 100, 2);

        $commissionBase = $voucher->commission_base_mode === 'after_restaurant_discount'
            ? max(0.0, round($subtotal - min($foodDiscount, $restaurantFunded), 2))
            : round($subtotal, 2);

        return [
            'voucher' => $voucher,
            'discount_amount' => $totalDiscount,
            'food_discount_amount' => $foodDiscount,
            'delivery_discount_amount' => $deliveryDiscount,
            'restaurant_funded_amount' => $restaurantFunded,
            'platform_funded_amount' => $platformFunded,
            'sponsor_funded_amount' => $sponsorFunded,
            'commission_base_subtotal' => $commissionBase,
            'promotional_campaign_id' => $voucher->promotional_campaign_id,
        ];
    }

    /**
     * Reserve campaign/sponsor funding and create a reserved VoucherUsage record.
     *
     * @param  array<string, mixed>  $calc
     */
    public function reserveForOrder(Order $order, User $customer, array $calc): VoucherUsage
    {
        return app(VoucherLifecycleService::class)->reserveForOrder($order, $customer, $calc);
    }
}
