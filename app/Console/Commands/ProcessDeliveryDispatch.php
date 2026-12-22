<?php

namespace App\Console\Commands;

use App\Services\DeliveryDispatchService;
use Illuminate\Console\Command;

class ProcessDeliveryDispatch extends Command
{
    protected $signature = 'delivery:process-dispatch';

    protected $description = 'Expire timed-out delivery offers and retry automatic rider dispatch for waiting orders';

    public function handle(DeliveryDispatchService $dispatchService): int
    {
        $result = $dispatchService->processPendingDispatches();

        $this->info(sprintf(
            'Processed delivery dispatch: %d expired offer(s), %d new offer(s) dispatched.',
            $result['expired'],
            $result['dispatched']
        ));

        return self::SUCCESS;
    }
}
