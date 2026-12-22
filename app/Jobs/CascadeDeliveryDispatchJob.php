<?php

namespace App\Jobs;

use App\Services\DeliveryDispatchService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CascadeDeliveryDispatchJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 10;

    public int $uniqueFor = 120;

    public function __construct(
        public int $deliveryRequestId
    ) {
        $this->afterCommit();
    }

    public function uniqueId(): string
    {
        return 'cascade-delivery-offer-'.$this->deliveryRequestId;
    }

    public function handle(DeliveryDispatchService $dispatchService): void
    {
        $dispatchService->expireOfferAndCascade($this->deliveryRequestId);
    }
}
