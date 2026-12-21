<?php

namespace App\Services\Sponsorship;

use App\Models\Sponsorship;
use App\Models\SponsorshipContribution;
use App\Models\SponsorshipPackage;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class SponsorshipService
{
    public function __construct(
        private readonly SponsorshipBillingService $billing
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, int $actorId): Sponsorship
    {
        return DB::transaction(function () use ($data, $actorId): Sponsorship {
            $package = isset($data['sponsorship_package_id'])
                ? SponsorshipPackage::query()->findOrFail($data['sponsorship_package_id'])
                : null;

            $agreed = round((float) ($data['agreed_contribution'] ?? $package?->default_contribution ?? 0), 2);
            $serviceFee = round((float) ($data['service_fee_amount'] ?? 0), 2);
            $restricted = round((float) ($data['restricted_funding_amount'] ?? max(0, $agreed - $serviceFee)), 2);

            if (abs(($serviceFee + $restricted) - $agreed) > 0.01) {
                throw new InvalidArgumentException('Service fee plus restricted funding must equal agreed contribution.');
            }

            $startsAt = isset($data['starts_at']) ? Carbon::parse($data['starts_at']) : null;
            $endsAt = isset($data['ends_at']) ? Carbon::parse($data['ends_at']) : null;
            if ($startsAt !== null && $endsAt !== null && $endsAt->lte($startsAt)) {
                throw new InvalidArgumentException('Sponsorship end date must be after start date.');
            }

            $sponsorship = Sponsorship::create([
                'reference' => 'SPN-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                'sponsor_type' => $data['sponsor_type'] ?? 'business_partner',
                'restaurant_profile_id' => $data['restaurant_profile_id'] ?? null,
                'business_partner_id' => $data['business_partner_id'] ?? null,
                'promotional_campaign_id' => $data['promotional_campaign_id'] ?? null,
                'sponsorship_package_id' => $package?->id,
                'title' => $data['title'],
                'sponsorship_type' => $data['sponsorship_type'] ?? 'campaign',
                'agreed_contribution' => $agreed,
                'service_fee_amount' => $serviceFee,
                'restricted_funding_amount' => $restricted,
                'currency' => $package?->currency ?? 'MMK',
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'deliverables' => $data['deliverables'] ?? $package?->benefits,
                'payment_status' => 'unpaid',
                'approval_status' => 'proposed',
                'status' => Sponsorship::STATUS_PROPOSED,
                'agreement_reference' => $data['agreement_reference'] ?? null,
                'created_by' => $actorId,
            ]);

            if ($restricted > 0) {
                SponsorshipContribution::create([
                    'sponsorship_id' => $sponsorship->id,
                    'promotional_campaign_id' => $sponsorship->promotional_campaign_id,
                    'purpose' => $data['funding_purpose'] ?? 'customer_discounts',
                    'committed_amount' => $restricted,
                    'status' => SponsorshipContribution::STATUS_COMMITTED,
                ]);
            }

            $this->billing->createInvoiceForSponsorship($sponsorship);

            return $sponsorship->load(['package', 'contributions', 'invoice']);
        });
    }

    public function review(
        Sponsorship $sponsorship,
        string $action,
        int $adminUserId,
        ?string $reason = null
    ): Sponsorship {
        return DB::transaction(function () use ($sponsorship, $action, $adminUserId, $reason): Sponsorship {
            $locked = Sponsorship::query()->whereKey($sponsorship->id)->lockForUpdate()->firstOrFail();

            if ($action === 'approve') {
                $status = $locked->payment_status !== 'paid'
                    ? Sponsorship::STATUS_AWAITING_PAYMENT
                    : (($locked->starts_at !== null && $locked->starts_at->gt(now()))
                        ? Sponsorship::STATUS_SCHEDULED
                        : Sponsorship::STATUS_ACTIVE);

                $locked->forceFill([
                    'approval_status' => 'approved',
                    'status' => $status,
                    'approved_by' => $adminUserId,
                    'approved_at' => now(),
                    'rejection_reason' => null,
                ])->save();
            } elseif ($action === 'reject') {
                $locked->forceFill([
                    'approval_status' => 'rejected',
                    'status' => Sponsorship::STATUS_REJECTED,
                    'approved_by' => $adminUserId,
                    'approved_at' => now(),
                    'rejection_reason' => $reason,
                ])->save();
            } elseif ($action === 'suspend') {
                $locked->forceFill(['status' => Sponsorship::STATUS_SUSPENDED])->save();
            } elseif ($action === 'cancel') {
                $locked->forceFill(['status' => Sponsorship::STATUS_CANCELLED])->save();
            } else {
                throw new InvalidArgumentException("Unsupported sponsorship review action [{$action}].");
            }

            return $locked->refresh()->load(['package', 'contributions', 'invoice']);
        });
    }
}
