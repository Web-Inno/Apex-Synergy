<?php

namespace App\Services\Campaigns;

use App\Models\PromotionalCampaign;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CampaignBudgetService
{
    public function reserve(PromotionalCampaign $campaign, float $amount): PromotionalCampaign
    {
        $amount = round($amount, 2);
        if ($amount <= 0 || (float) $campaign->budget <= 0) {
            return $campaign;
        }

        return DB::transaction(function () use ($campaign, $amount): PromotionalCampaign {
            $locked = PromotionalCampaign::query()->whereKey($campaign->id)->lockForUpdate()->firstOrFail();

            if ($locked->remainingBudget() + 0.001 < $amount) {
                throw new InvalidArgumentException("Campaign [{$locked->code}] has insufficient remaining budget.");
            }

            $locked->forceFill([
                'reserved_budget' => round((float) $locked->reserved_budget + $amount, 2),
            ])->save();

            return $locked->refresh();
        });
    }

    public function consume(PromotionalCampaign $campaign, float $amount, bool $fromReserved = true): PromotionalCampaign
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return $campaign;
        }

        return DB::transaction(function () use ($campaign, $amount, $fromReserved): PromotionalCampaign {
            $locked = PromotionalCampaign::query()->whereKey($campaign->id)->lockForUpdate()->firstOrFail();

            $newReserved = $fromReserved
                ? max(0.0, round((float) $locked->reserved_budget - $amount, 2))
                : (float) $locked->reserved_budget;

            if (! $fromReserved && (float) $locked->budget > 0 && $locked->remainingBudget() + 0.001 < $amount) {
                throw new InvalidArgumentException("Campaign [{$locked->code}] has insufficient remaining budget.");
            }

            $locked->forceFill([
                'reserved_budget' => $newReserved,
                'consumed_budget' => round((float) $locked->consumed_budget + $amount, 2),
            ])->save();

            return $locked->refresh();
        });
    }

    public function release(PromotionalCampaign $campaign, float $amount): PromotionalCampaign
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return $campaign;
        }

        return DB::transaction(function () use ($campaign, $amount): PromotionalCampaign {
            $locked = PromotionalCampaign::query()->whereKey($campaign->id)->lockForUpdate()->firstOrFail();
            $locked->forceFill([
                'reserved_budget' => max(0.0, round((float) $locked->reserved_budget - $amount, 2)),
            ])->save();

            return $locked->refresh();
        });
    }
}
