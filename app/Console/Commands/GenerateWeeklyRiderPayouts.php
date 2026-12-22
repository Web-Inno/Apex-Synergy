<?php

namespace App\Console\Commands;

use App\Services\Finance\SettlementGenerationService;
use Illuminate\Console\Command;

class GenerateWeeklyRiderPayouts extends Command
{
    protected $signature = 'settlements:generate-weekly-riders';
    protected $description = 'Create pending rider payout batches for the previous Yangon week';

    public function handle(SettlementGenerationService $generator): int
    {
        $created = $generator->generateWeeklyRiderPayouts();
        $this->info("Created {$created->count()} weekly rider payout(s).");
        return self::SUCCESS;
    }
}
