<?php

namespace App\Services\Sponsorship;

use App\Models\SponsorshipContribution;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SponsorFundingService
{
    public function reserve(SponsorshipContribution $contribution, float $amount): SponsorshipContribution
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return $contribution;
        }

        return DB::transaction(function () use ($contribution, $amount): SponsorshipContribution {
            $locked = SponsorshipContribution::query()->whereKey($contribution->id)->lockForUpdate()->firstOrFail();

            if ($locked->availableAmount() + 0.001 < $amount) {
                throw new InvalidArgumentException('Insufficient authorized sponsor funding available.');
            }

            $locked->forceFill([
                'reserved_amount' => round((float) $locked->reserved_amount + $amount, 2),
            ])->save();

            return $locked->refresh();
        });
    }

    public function consume(SponsorshipContribution $contribution, float $amount, bool $fromReserved = true): SponsorshipContribution
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return $contribution;
        }

        return DB::transaction(function () use ($contribution, $amount, $fromReserved): SponsorshipContribution {
            $locked = SponsorshipContribution::query()->whereKey($contribution->id)->lockForUpdate()->firstOrFail();

            if ($fromReserved) {
                $newReserved = max(0.0, round((float) $locked->reserved_amount - $amount, 2));
            } else {
                if ($locked->availableAmount() + 0.001 < $amount) {
                    throw new InvalidArgumentException('Insufficient authorized sponsor funding available.');
                }
                $newReserved = (float) $locked->reserved_amount;
            }

            $newConsumed = round((float) $locked->consumed_amount + $amount, 2);
            $locked->forceFill([
                'reserved_amount' => $newReserved,
                'consumed_amount' => $newConsumed,
            ])->save();

            if ($locked->availableAmount() <= 0.001 && (float) $locked->reserved_amount <= 0.001) {
                $locked->forceFill(['status' => SponsorshipContribution::STATUS_EXHAUSTED])->save();
            }

            return $locked->refresh();
        });
    }

    public function release(SponsorshipContribution $contribution, float $amount): SponsorshipContribution
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return $contribution;
        }

        return DB::transaction(function () use ($contribution, $amount): SponsorshipContribution {
            $locked = SponsorshipContribution::query()->whereKey($contribution->id)->lockForUpdate()->firstOrFail();
            $locked->forceFill([
                'reserved_amount' => max(0.0, round((float) $locked->reserved_amount - $amount, 2)),
            ])->save();

            return $locked->refresh();
        });
    }
}
