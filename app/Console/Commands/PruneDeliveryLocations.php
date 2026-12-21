<?php

namespace App\Console\Commands;

use App\Models\DeliveryLocation;
use Illuminate\Console\Command;

class PruneDeliveryLocations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'delivery:prune-locations {--days= : Retention period in days}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete delivery GPS breadcrumbs older than the configured retention period.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $days = (int) ($this->option('days') ?: config('location.breadcrumb_retention_days', 14));
        $cutoff = now()->subDays(max(1, $days));

        $deleted = DeliveryLocation::query()
            ->where('recorded_at', '<', $cutoff)
            ->delete();

        $this->info("Pruned {$deleted} delivery location record(s) older than {$days} day(s).");

        return self::SUCCESS;
    }
}
