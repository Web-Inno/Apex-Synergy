<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderStatusService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireAbandonedOrdersCommand extends Command
{
    protected $signature = 'orders:expire-abandoned';

    protected $description = 'Cancel abandoned unpaid pending orders after configurable timeout and release reserved voucher/campaign funding.';

    public function handle(OrderStatusService $statusService): int
    {
        $unpaidTimeoutMinutes = max(1, (int) config('delivery.abandoned_unpaid_timeout_minutes', 15));
        $cutoff = now()->subMinutes($unpaidTimeoutMinutes);

        $candidateIds = Order::query()
            ->where('order_status', 'pending')
            ->whereIn('payment_status', ['unpaid', 'pending'])
            ->where('payment_method', '!=', 'cash_on_delivery')
            ->where('placed_at', '<=', $cutoff)
            ->pluck('id');

        $expiredCount = 0;

        foreach ($candidateIds as $orderId) {
            $didExpire = DB::transaction(function () use ($orderId, $statusService): bool {
                $locked = Order::query()->whereKey($orderId)->lockForUpdate()->first();

                if ($locked === null || $locked->order_status !== 'pending' || ! in_array($locked->payment_status, ['unpaid', 'pending'], true)) {
                    return false;
                }

                // Race guard: never cancel if any payment has already been marked paid
                $hasPaidPayment = Payment::query()
                    ->where('order_id', $locked->id)
                    ->where('status', 'paid')
                    ->lockForUpdate()
                    ->exists();

                if ($hasPaidPayment) {
                    return false;
                }

                $statusService->transition(
                    $locked,
                    'cancelled',
                    null,
                    'Order expired automatically due to unpaid checkout timeout.'
                );

                return true;
            });

            if ($didExpire) {
                $expiredCount++;
            }
        }

        $this->info("Expired {$expiredCount} abandoned order(s).");

        return self::SUCCESS;
    }
}
