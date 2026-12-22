<?php

namespace App\Services\Campaigns;

use App\Models\AuditLog;
use App\Models\PromotionalCampaign;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherClaim;
use App\Models\VoucherUsage;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class VoucherClaimService
{
    public const WALLET_AVAILABLE = 'available';

    public const WALLET_RESERVED = 'reserved';

    public const WALLET_USED = 'used';

    public const WALLET_EXPIRED = 'expired';

    public const WALLET_UNAVAILABLE = 'unavailable';

    /**
     * Claim a voucher into a customer's wallet with transaction + row locking.
     * Claiming is strictly separate from redemption and never consumes redemption slots.
     */
    public function claim(string $rawCode, User $customer, ?string $ipAddress = null): VoucherClaim
    {
        $code = Str::upper(trim($rawCode));

        if ($code === '') {
            throw new InvalidArgumentException('Voucher code is required.');
        }

        if (($customer->status ?? 'active') !== 'active') {
            throw new InvalidArgumentException('Your account is not eligible to claim vouchers.');
        }

        return DB::transaction(function () use ($code, $customer, $ipAddress): VoucherClaim {
            $voucher = Voucher::query()
                ->where('code', $code)
                ->lockForUpdate()
                ->first();

            if ($voucher === null) {
                throw new InvalidArgumentException('Voucher code was not found.');
            }

            if ($voucher->is_revoked) {
                throw new InvalidArgumentException('This voucher has been revoked.');
            }

            if (! $voucher->is_active) {
                throw new InvalidArgumentException('This voucher is currently inactive.');
            }

            $now = now();
            if ($voucher->starts_at !== null && $voucher->starts_at->gt($now)) {
                throw new InvalidArgumentException('This voucher is not available to claim yet.');
            }

            if ($voucher->expires_at !== null && $voucher->expires_at->lt($now)) {
                throw new InvalidArgumentException('This voucher has expired.');
            }

            if ($voucher->promotional_campaign_id !== null) {
                $campaign = PromotionalCampaign::query()->find($voucher->promotional_campaign_id);
                if ($campaign === null || $campaign->status !== 'active') {
                    throw new InvalidArgumentException('The promotional campaign for this voucher is not active.');
                }
                if ($campaign->starts_at !== null && $campaign->starts_at->gt($now)) {
                    throw new InvalidArgumentException('The promotional campaign for this voucher has not started yet.');
                }
                if ($campaign->ends_at !== null && $campaign->ends_at->lt($now)) {
                    throw new InvalidArgumentException('The promotional campaign for this voucher has ended.');
                }
            }

            $existingForCustomer = VoucherClaim::query()
                ->where('voucher_id', $voucher->id)
                ->where('customer_id', $customer->id)
                ->first();

            if ($existingForCustomer !== null) {
                if ($existingForCustomer->status === VoucherClaim::STATUS_REVOKED) {
                    throw new InvalidArgumentException('Your claim for this voucher has been revoked.');
                }

                throw new InvalidArgumentException('You have already claimed this voucher.');
            }

            $activeClaimsCount = VoucherClaim::query()
                ->where('voucher_id', $voucher->id)
                ->where('status', VoucherClaim::STATUS_ACTIVE)
                ->count();

            if (! $voucher->allow_multiple_customers && $activeClaimsCount >= 1) {
                throw new InvalidArgumentException('This voucher has already been claimed by another customer.');
            }

            if ($voucher->claim_limit !== null && $activeClaimsCount >= $voucher->claim_limit) {
                throw new InvalidArgumentException('This voucher has reached its total claim limit.');
            }

            try {
                $claim = VoucherClaim::create([
                    'voucher_id' => $voucher->id,
                    'customer_id' => $customer->id,
                    'claimed_at' => $now,
                    'status' => VoucherClaim::STATUS_ACTIVE,
                ]);
            } catch (QueryException $e) {
                throw new InvalidArgumentException('You have already claimed this voucher.');
            }

            AuditLog::create([
                'user_id' => $customer->id,
                'action' => 'voucher.claimed',
                'module' => 'vouchers',
                'auditable_type' => Voucher::class,
                'auditable_id' => $voucher->id,
                'old_values' => null,
                'new_values' => [
                    'voucher_claim_id' => $claim->id,
                    'customer_id' => $customer->id,
                    'code' => $voucher->code,
                ],
                'ip_address' => $ipAddress,
                'created_at' => $now,
            ]);

            return $claim->load('voucher.restaurantProfile:id,name,slug');
        });
    }

    /**
     * Build the customer's voucher wallet with distinct statuses:
     * available | reserved | used | expired | unavailable
     *
     * @return list<array<string, mixed>>
     */
    public function walletForCustomer(User $customer): array
    {
        $claims = VoucherClaim::query()
            ->where('customer_id', $customer->id)
            ->with([
                'voucher' => fn ($q) => $q
                    ->with('restaurantProfile:id,name,slug')
                    ->withCount([
                        'usages as active_usages_count' => fn ($u) => $u->whereIn('status', [
                            VoucherUsage::STATUS_RESERVED,
                            VoucherUsage::STATUS_REDEEMED,
                        ]),
                    ]),
            ])
            ->latest('claimed_at')
            ->get();

        $voucherIds = $claims->pluck('voucher_id')->unique()->values()->all();

        $customerUsagesByVoucher = VoucherUsage::query()
            ->where('user_id', $customer->id)
            ->whereIn('voucher_id', $voucherIds)
            ->selectRaw("
                voucher_id,
                SUM(CASE WHEN status = 'reserved' THEN 1 ELSE 0 END) as reserved_count,
                SUM(CASE WHEN status = 'redeemed' THEN 1 ELSE 0 END) as redeemed_count,
                SUM(CASE WHEN status = 'released' THEN 1 ELSE 0 END) as released_count
            ")
            ->groupBy('voucher_id')
            ->get()
            ->keyBy('voucher_id');

        $now = now();

        return $claims->map(function (VoucherClaim $claim) use ($customerUsagesByVoucher, $now): array {
            $voucher = $claim->voucher;
            $usageStats = $customerUsagesByVoucher->get($claim->voucher_id);

            $reservedCount = (int) ($usageStats->reserved_count ?? 0);
            $redeemedCount = (int) ($usageStats->redeemed_count ?? 0);
            $releasedCount = (int) ($usageStats->released_count ?? 0);
            $customerActiveUsages = $reservedCount + $redeemedCount;

            $perUserLimit = $voucher?->per_user_limit;
            $remainingForCustomer = $perUserLimit !== null
                ? max(0, $perUserLimit - $customerActiveUsages)
                : null;

            $totalLimit = $voucher?->usage_limit;
            $totalActiveUsages = (int) ($voucher?->active_usages_count ?? 0);
            $totalExhausted = $totalLimit !== null && $totalActiveUsages >= $totalLimit;

            $walletStatus = $this->resolveWalletStatus(
                $claim,
                $voucher,
                $reservedCount,
                $redeemedCount,
                $perUserLimit,
                $totalExhausted,
                $now
            );

            return [
                'claim_id' => $claim->id,
                'claimed_at' => $claim->claimed_at?->toIso8601String(),
                'claim_status' => $claim->status,
                'wallet_status' => $walletStatus,
                'reserved_count' => $reservedCount,
                'redeemed_count' => $redeemedCount,
                'released_count' => $releasedCount,
                'remaining_customer_redemptions' => $remainingForCustomer,
                'voucher' => $voucher ? [
                    'id' => $voucher->id,
                    'code' => $voucher->code,
                    'name' => $voucher->name,
                    'discount_type' => $voucher->discount_type,
                    'discount_value' => (float) $voucher->discount_value,
                    'free_delivery' => (bool) $voucher->free_delivery,
                    'minimum_order_amount' => (float) $voucher->minimum_order_amount,
                    'maximum_discount' => $voucher->maximum_discount !== null ? (float) $voucher->maximum_discount : null,
                    'per_user_limit' => $voucher->per_user_limit,
                    'usage_limit' => $voucher->usage_limit,
                    'starts_at' => $voucher->starts_at?->toIso8601String(),
                    'expires_at' => $voucher->expires_at?->toIso8601String(),
                    'is_active' => (bool) $voucher->is_active,
                    'is_revoked' => (bool) $voucher->is_revoked,
                    'requires_claim' => (bool) $voucher->requires_claim,
                    'allowed_payment_methods' => $voucher->allowed_payment_methods,
                    'restaurant_profile' => $voucher->restaurantProfile,
                ] : null,
            ];
        })->values()->all();
    }

    private function resolveWalletStatus(
        VoucherClaim $claim,
        ?Voucher $voucher,
        int $reservedCount,
        int $redeemedCount,
        ?int $perUserLimit,
        bool $totalExhausted,
        \Illuminate\Support\Carbon $now
    ): string {
        if ($voucher === null || $claim->status !== VoucherClaim::STATUS_ACTIVE || $voucher->is_revoked) {
            return self::WALLET_UNAVAILABLE;
        }

        if ($reservedCount > 0) {
            return self::WALLET_RESERVED;
        }

        if ($perUserLimit !== null && $redeemedCount >= $perUserLimit) {
            return self::WALLET_USED;
        }

        if ($voucher->expires_at !== null && $voucher->expires_at->lt($now)) {
            return self::WALLET_EXPIRED;
        }

        if (! $voucher->is_active || $totalExhausted) {
            return self::WALLET_UNAVAILABLE;
        }

        if ($voucher->starts_at !== null && $voucher->starts_at->gt($now)) {
            return self::WALLET_UNAVAILABLE;
        }

        return self::WALLET_AVAILABLE;
    }
}
