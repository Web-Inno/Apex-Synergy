<?php

namespace App\Console\Commands;

use App\Models\SettlementSetting;
use App\Services\Finance\SettlementCycleService;
use Illuminate\Console\Command;

class GenerateScheduledSettlementsCommand extends Command
{
    protected $signature = 'settlements:generate {--frequency=all : daily, weekly, monthly, or all}';

    protected $description = 'Generate idempotent restaurant and biker settlement cycles from posted ledger transactions';

    public function handle(SettlementCycleService $cycles): int
    {
        $freq = (string) $this->option('frequency');
        $count = 0;

        if (in_array($freq, ['all', SettlementSetting::FREQ_DAILY], true)) {
            $count += $cycles->generateRestaurantCycle(SettlementSetting::FREQ_DAILY)->count();
        }

        if (in_array($freq, ['all', SettlementSetting::FREQ_WEEKLY], true)) {
            $count += $cycles->generateRestaurantCycle(SettlementSetting::FREQ_WEEKLY)->count();
            $count += $cycles->generateBikerCycle(SettlementSetting::FREQ_WEEKLY)->count();
        }

        if (in_array($freq, ['all', SettlementSetting::FREQ_MONTHLY], true)) {
            $count += $cycles->generateRestaurantCycle(SettlementSetting::FREQ_MONTHLY)->count();
            $count += $cycles->generateBikerCycle(SettlementSetting::FREQ_MONTHLY)->count();
        }

        $this->info("Generated {$count} settlement(s).");

        return self::SUCCESS;
    }
}
