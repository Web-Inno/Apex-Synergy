<?php

namespace App\Console\Commands;

use App\Models\Advertisement;
use App\Models\Collaboration;
use App\Models\PromotionalCampaign;
use App\Models\Sponsorship;
use Illuminate\Console\Command;

class SyncGrowthSchedulesCommand extends Command
{
    protected $signature = 'growth:sync-schedules';

    protected $description = 'Activate scheduled growth items and expire ended advertisements, campaigns, sponsorships, and collaborations.';

    public function handle(): int
    {
        $now = now();

        // Activate scheduled advertisements whose start time has arrived and payment/approval are satisfied
        Advertisement::query()
            ->where('approval_status', Advertisement::APPROVAL_APPROVED)
            ->where('publication_status', Advertisement::PUB_SCHEDULED)
            ->where(fn ($q) => $q->where('is_house_ad', true)->orWhereIn('payment_status', [Advertisement::PAYMENT_PAID, Advertisement::PAYMENT_WAIVED]))
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->update(['publication_status' => Advertisement::PUB_ACTIVE]);

        // Complete expired advertisements
        Advertisement::query()
            ->whereIn('publication_status', [Advertisement::PUB_ACTIVE, Advertisement::PUB_SCHEDULED])
            ->whereNotNull('ends_at')
            ->where('ends_at', '<', $now)
            ->update(['publication_status' => Advertisement::PUB_COMPLETED]);

        // Complete expired campaigns
        PromotionalCampaign::query()
            ->whereIn('status', [PromotionalCampaign::STATUS_ACTIVE, PromotionalCampaign::STATUS_SCHEDULED])
            ->whereNotNull('ends_at')
            ->where('ends_at', '<', $now)
            ->update(['status' => PromotionalCampaign::STATUS_COMPLETED]);

        // Activate & expire sponsorships
        Sponsorship::query()
            ->where('approval_status', 'approved')
            ->where('payment_status', 'paid')
            ->where('status', Sponsorship::STATUS_SCHEDULED)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->update(['status' => Sponsorship::STATUS_ACTIVE]);

        Sponsorship::query()
            ->whereIn('status', [Sponsorship::STATUS_ACTIVE, Sponsorship::STATUS_SCHEDULED])
            ->whereNotNull('ends_at')
            ->where('ends_at', '<', $now)
            ->update(['status' => Sponsorship::STATUS_EXPIRED]);

        // Expire collaborations
        Collaboration::query()
            ->where('status', Collaboration::STATUS_ACTIVE)
            ->whereNotNull('ends_at')
            ->where('ends_at', '<', $now)
            ->update(['status' => Collaboration::STATUS_EXPIRED]);

        $this->info('Growth schedules synchronized.');

        return self::SUCCESS;
    }
}
