<?php

namespace App\Services\Finance;

use App\Models\CodRemittance;
use App\Models\Delivery;
use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PaymentLedgerService
{
    public function __construct(
        private readonly FinancialLedgerService $ledger
    ) {}

    public function recordOnlinePaymentPaid(Payment $payment, Order $order, ?int $actorId = null): FinancialTransaction
    {
        $amount = round((float) $payment->amount, 2);

        return $this->ledger->record([
            'order_id' => $order->id,
            'user_id' => $order->customer_id,
            'customer_id' => $order->customer_id,
            'restaurant_profile_id' => $order->branch?->restaurant_profile_id,
            'transaction_type' => FinancialTransaction::TYPE_ORDER_PAYMENT,
            'amount' => $amount,
            'reference' => 'PAY-'.$order->order_number.'-'.$payment->id,
            'idempotency_key' => 'payment:'.$payment->id.':paid',
            'source_type' => Payment::class,
            'source_id' => $payment->id,
            'description' => 'Customer payment verified for order '.$order->order_number,
            'created_by' => $actorId,
        ], [
            [
                'account_code' => '1010',
                'account_name' => 'Platform Clearing',
                'debit' => $amount,
                'memo' => 'Payment '.$payment->payment_method.' verified',
            ],
            [
                'account_code' => '2000',
                'account_name' => 'Order Clearing Liability',
                'credit' => $amount,
                'memo' => 'Order '.$order->order_number.' funds held',
            ],
        ]);
    }

    public function recordCodCollection(
        Order $order,
        Delivery $delivery,
        ?Payment $payment,
        int $riderUserId,
        float $amountCollected
    ): CodRemittance {
        return DB::transaction(function () use ($order, $delivery, $payment, $riderUserId, $amountCollected): CodRemittance {
            $order->loadMissing('branch');

            $amount = round($amountCollected, 2);
            if ($amount <= 0) {
                throw new InvalidArgumentException('COD collection amount must be positive.');
            }

            $remittance = CodRemittance::query()->firstOrCreate(
                ['order_id' => $order->id],
                [
                    'delivery_partner_id' => $delivery->delivery_partner_id,
                    'rider_id' => $riderUserId,
                    'payment_id' => $payment?->id,
                    'amount_collected' => $amount,
                    'amount_remitted' => 0,
                    'status' => CodRemittance::STATUS_PENDING,
                    'collected_at' => now(),
                ]
            );

            if (! $remittance->wasRecentlyCreated && round((float) $remittance->amount_collected, 2) !== $amount) {
                throw new InvalidArgumentException('COD collection has already been recorded with a different amount.');
            }

            $transaction = $this->ledger->record([
                'order_id' => $order->id,
                'user_id' => $riderUserId,
                'rider_id' => $riderUserId,
                'customer_id' => $order->customer_id,
                'restaurant_profile_id' => $order->branch?->restaurant_profile_id,
                'transaction_type' => FinancialTransaction::TYPE_COD_COLLECTION,
                'amount' => $amount,
                'reference' => 'COD-COL-'.$order->order_number,
                'idempotency_key' => 'cod:collect:order:'.$order->id,
                'source_type' => CodRemittance::class,
                'source_id' => $remittance->id,
                'description' => 'COD cash collected by rider for order '.$order->order_number,
                'created_by' => $riderUserId,
            ], [
                [
                    'account_code' => '1020',
                    'account_name' => 'Rider COD Cash Held',
                    'debit' => $amount,
                    'memo' => 'Rider collected COD for '.$order->order_number,
                ],
                [
                    'account_code' => '2000',
                    'account_name' => 'Order Clearing Liability',
                    'credit' => $amount,
                    'memo' => 'Order '.$order->order_number.' COD collected',
                ],
            ]);

            if (round((float) $transaction->amount, 2) !== $amount) {
                throw new InvalidArgumentException('COD collection ledger entry already exists with a different amount.');
            }

            return $remittance;
        });
    }

    public function outstandingCodBalanceForPartner(int $deliveryPartnerId): float
    {
        return round((float) CodRemittance::query()
            ->where('delivery_partner_id', $deliveryPartnerId)
            ->whereIn('status', [
                CodRemittance::STATUS_PENDING,
                CodRemittance::STATUS_SUBMITTED,
                CodRemittance::STATUS_DISPUTED,
            ])
            ->sum('amount_collected'), 2);
    }

    public function submitCodRemittance(
        CodRemittance $remittance,
        string $reference,
        ?string $notes = null
    ): CodRemittance {
        return DB::transaction(function () use ($remittance, $reference, $notes): CodRemittance {
            $locked = CodRemittance::query()->whereKey($remittance->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== CodRemittance::STATUS_PENDING) {
                throw new InvalidArgumentException("Only pending COD remittances can be submitted (current: {$locked->status}).");
            }

            if (round((float) $locked->amount_collected - (float) $locked->amount_remitted, 2) <= 0) {
                throw new InvalidArgumentException('COD remittance has no outstanding cash balance to submit.');
            }

            $locked->forceFill([
                'status' => CodRemittance::STATUS_SUBMITTED,
                'remittance_reference' => $reference,
                'submitted_at' => now(),
                'notes' => $notes ?? $locked->notes,
            ])->save();

            return $locked->refresh();
        });
    }

    public function verifyCodRemittance(
        CodRemittance $remittance,
        int $adminUserId,
        ?string $notes = null
    ): CodRemittance {
        return DB::transaction(function () use ($remittance, $adminUserId, $notes): CodRemittance {
            $locked = CodRemittance::query()
                ->with('order.branch')
                ->whereKey($remittance->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, [CodRemittance::STATUS_PENDING, CodRemittance::STATUS_SUBMITTED], true)) {
                throw new InvalidArgumentException("COD remittance cannot be verified from status [{$locked->status}].");
            }

            $outstanding = round((float) $locked->amount_collected - (float) $locked->amount_remitted, 2);
            if ($outstanding <= 0) {
                throw new InvalidArgumentException('COD remittance has no outstanding cash balance to verify.');
            }

            $amount = round($outstanding, 2);

            $locked->forceFill([
                'status' => CodRemittance::STATUS_VERIFIED,
                'amount_remitted' => round((float) $locked->amount_remitted + $amount, 2),
                'verified_by' => $adminUserId,
                'verified_at' => now(),
                'notes' => $notes ?? $locked->notes,
            ])->save();

            $this->ledger->record([
                'order_id' => $locked->order_id,
                'user_id' => $locked->rider_id,
                'rider_id' => $locked->rider_id,
                'customer_id' => $locked->order?->customer_id,
                'restaurant_profile_id' => $locked->order?->branch?->restaurant_profile_id,
                'transaction_type' => FinancialTransaction::TYPE_COD_REMITTANCE,
                'amount' => $amount,
                'reference' => 'COD-REM-'.$locked->id.'-'.($locked->order?->order_number ?? $locked->order_id),
                'idempotency_key' => 'cod:remit:'.$locked->id,
                'source_type' => CodRemittance::class,
                'source_id' => $locked->id,
                'description' => 'COD cash remitted by rider and verified by admin',
                'created_by' => $adminUserId,
            ], [
                [
                    'account_code' => '1000',
                    'account_name' => 'Platform Cash / Bank',
                    'debit' => $amount,
                    'memo' => 'COD remittance verified #'.$locked->id,
                ],
                [
                    'account_code' => '1020',
                    'account_name' => 'Rider COD Cash Held',
                    'credit' => $amount,
                    'memo' => 'Rider COD balance cleared #'.$locked->id,
                ],
            ]);

            return $locked->refresh();
        });
    }
}
