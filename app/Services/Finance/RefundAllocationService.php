<?php

namespace App\Services\Finance;

use App\Models\Order;
use App\Models\OrderTaxDetail;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\TaxRuleScope;
use InvalidArgumentException;

class RefundAllocationService
{
    /**
     * Allocate a refund against historical order snapshots using integer cents.
     *
     * Supported component-level refund types:
     * - item: specific order item quantity (food amount + proportional food tax)
     * - delivery_fee: remaining delivery fee + proportional delivery tax
     * - service_fee: remaining service fee + proportional service tax
     * - general: deterministic proportional allocation across the whole order
     *
     * @return array{
     *     amount: float,
     *     tax_refund_amount: float,
     *     restaurant_adjustment_amount: float,
     *     commission_adjustment_amount: float,
     *     allocation_snapshot: array<string, mixed>
     * }
     */
    public function allocate(
        Order $order,
        Payment $payment,
        string $type,
        ?int $orderItemId,
        ?int $quantity,
        float $requestedAmount
    ): array {
        $order->loadMissing(['items', 'taxDetails']);

        $requestedCents = $this->toCents($requestedAmount);
        if ($requestedCents <= 0) {
            throw new InvalidArgumentException('Refund amount must be positive.');
        }

        $committedCents = (int) round((float) Refund::query()
            ->where('payment_id', $payment->id)
            ->whereIn('status', [Refund::STATUS_PENDING, Refund::STATUS_APPROVED, Refund::STATUS_PROCESSED])
            ->sum('amount') * 100);

        $paymentCents = $this->toCents($payment->amount);
        $remainingCents = max(0, $paymentCents - $committedCents);

        if ($remainingCents <= 0) {
            throw new InvalidArgumentException('This payment has no remaining refundable amount.');
        }

        if ($requestedCents > $remainingCents) {
            throw new InvalidArgumentException('Refund amount cannot exceed the remaining refundable amount.');
        }

        return match ($type) {
            Refund::TYPE_ITEM => $this->allocateItem($order, $payment, $orderItemId, $quantity, $requestedCents),
            Refund::TYPE_DELIVERY_FEE => $this->allocateFee(
                $order,
                $payment,
                $requestedCents,
                Refund::TYPE_DELIVERY_FEE,
                TaxRuleScope::TX_DELIVERY_FEES,
                (float) $order->delivery_fee,
                'delivery_fee_amount'
            ),
            Refund::TYPE_SERVICE_FEE => $this->allocateFee(
                $order,
                $payment,
                $requestedCents,
                Refund::TYPE_SERVICE_FEE,
                TaxRuleScope::TX_SERVICE_FEES,
                (float) $order->service_fee,
                'service_fee_amount'
            ),
            default => $this->allocateGeneral($order, $payment, $requestedCents),
        };
    }

    /**
     * @return array{amount: float, tax_refund_amount: float, restaurant_adjustment_amount: float, commission_adjustment_amount: float, allocation_snapshot: array<string, mixed>}
     */
    private function allocateItem(
        Order $order,
        Payment $payment,
        ?int $orderItemId,
        ?int $quantity,
        int $requestedCents
    ): array {
        if ($orderItemId === null) {
            throw new InvalidArgumentException('An order item is required for an item-level refund.');
        }

        if ($quantity === null || $quantity < 1) {
            throw new InvalidArgumentException('A positive refund quantity is required for an item-level refund.');
        }

        $item = $order->items->firstWhere('id', $orderItemId);
        if ($item === null) {
            throw new InvalidArgumentException('The selected order item does not belong to this order.');
        }

        $committedQty = (int) Refund::query()
            ->where('payment_id', $payment->id)
            ->where('order_item_id', $item->id)
            ->whereIn('status', [Refund::STATUS_PENDING, Refund::STATUS_APPROVED, Refund::STATUS_PROCESSED])
            ->sum('quantity');

        $remainingQty = max(0, (int) $item->quantity - $committedQty);
        if ($remainingQty <= 0) {
            throw new InvalidArgumentException('This order item has no remaining refundable quantity.');
        }

        if ($quantity > $remainingQty) {
            throw new InvalidArgumentException("Refund quantity cannot exceed the remaining refundable quantity ({$remainingQty}).");
        }

        $lineCents = $this->toCents($item->line_total);
        $itemCents = (int) round($lineCents * $quantity / max(1, (int) $item->quantity));
        if ($itemCents <= 0) {
            throw new InvalidArgumentException('Refundable item amount must be positive.');
        }

        $subtotalCents = $this->toCents($order->subtotal);
        $foodTaxRemaining = $this->remainingTaxCents($order, [TaxRuleScope::TX_FOOD_SALES], $payment->id);
        $taxCents = $subtotalCents > 0
            ? min($foodTaxRemaining, (int) round($foodTaxRemaining * $itemCents / $subtotalCents))
            : 0;

        $remainingRestaurantCents = $this->remainingRestaurantEarningCents($order, $payment->id);
        $remainingCommissionCents = $this->remainingCommissionCents($order, $payment->id);

        $restaurantCents = $subtotalCents > 0
            ? min($remainingRestaurantCents, (int) round($remainingRestaurantCents * $itemCents / $subtotalCents))
            : 0;
        $commissionCents = $subtotalCents > 0
            ? min($remainingCommissionCents, (int) round($remainingCommissionCents * $itemCents / $subtotalCents))
            : 0;

        $grossCents = $itemCents + $taxCents;
        if ($grossCents !== $requestedCents) {
            $expected = number_format($grossCents / 100, 2, '.', '');
            throw new InvalidArgumentException(
                "Refund amount for this item must equal the historical item amount plus applicable tax ({$expected})."
            );
        }

        return [
            'amount' => round($grossCents / 100, 2),
            'tax_refund_amount' => round($taxCents / 100, 2),
            'restaurant_adjustment_amount' => round($restaurantCents / 100, 2),
            'commission_adjustment_amount' => round($commissionCents / 100, 2),
            'allocation_snapshot' => [
                'refund_type' => Refund::TYPE_ITEM,
                'order_item_id' => $item->id,
                'quantity' => $quantity,
                'food_amount' => round($itemCents / 100, 2),
                'delivery_fee_amount' => 0.0,
                'service_fee_amount' => 0.0,
                'tax_amount' => round($taxCents / 100, 2),
                'restaurant_adjustment' => round($restaurantCents / 100, 2),
                'commission_adjustment' => round($commissionCents / 100, 2),
                'rider_adjustment' => 0.0,
            ],
        ];
    }

    /**
     * @return array{amount: float, tax_refund_amount: float, restaurant_adjustment_amount: float, commission_adjustment_amount: float, allocation_snapshot: array<string, mixed>}
     */
    private function allocateFee(
        Order $order,
        Payment $payment,
        int $requestedCents,
        string $refundType,
        string $taxTransactionType,
        float $fullFee,
        string $snapshotKey
    ): array {
        $feeCents = $this->toCents($fullFee);
        if ($feeCents <= 0) {
            throw new InvalidArgumentException("This order has no refundable {$refundType} amount.");
        }

        $alreadyRefundedFeeCents = $this->alreadyRefundedComponentCents($payment->id, $snapshotKey);
        $remainingFeeCents = max(0, $feeCents - $alreadyRefundedFeeCents);
        if ($remainingFeeCents <= 0) {
            throw new InvalidArgumentException("This order has no remaining refundable {$refundType} amount.");
        }

        $taxRemaining = $this->remainingTaxCents($order, [$taxTransactionType], $payment->id);
        $taxCents = (int) round($taxRemaining * $remainingFeeCents / $feeCents);
        $grossCents = $remainingFeeCents + $taxCents;

        if ($grossCents !== $requestedCents) {
            $expected = number_format($grossCents / 100, 2, '.', '');
            throw new InvalidArgumentException(
                "Refund amount for the {$refundType} must equal the remaining fee plus applicable tax ({$expected})."
            );
        }

        return [
            'amount' => round($grossCents / 100, 2),
            'tax_refund_amount' => round($taxCents / 100, 2),
            'restaurant_adjustment_amount' => 0.0,
            'commission_adjustment_amount' => 0.0,
            'allocation_snapshot' => [
                'refund_type' => $refundType,
                'order_item_id' => null,
                'quantity' => null,
                'food_amount' => 0.0,
                'delivery_fee_amount' => $refundType === Refund::TYPE_DELIVERY_FEE ? round($remainingFeeCents / 100, 2) : 0.0,
                'service_fee_amount' => $refundType === Refund::TYPE_SERVICE_FEE ? round($remainingFeeCents / 100, 2) : 0.0,
                'tax_amount' => round($taxCents / 100, 2),
                'restaurant_adjustment' => 0.0,
                'commission_adjustment' => 0.0,
                'rider_adjustment' => 0.0,
            ],
        ];
    }

    /**
     * @return array{amount: float, tax_refund_amount: float, restaurant_adjustment_amount: float, commission_adjustment_amount: float, allocation_snapshot: array<string, mixed>}
     */
    private function allocateGeneral(Order $order, Payment $payment, int $requestedCents): array
    {
        $totalCents = $this->toCents($order->total_amount);
        $taxRemaining = $this->remainingTaxCents($order, null, $payment->id);
        $taxCents = $totalCents > 0
            ? min($taxRemaining, (int) round($taxRemaining * $requestedCents / $totalCents))
            : 0;

        $remainingRestaurantCents = $this->remainingRestaurantEarningCents($order, $payment->id);
        $remainingCommissionCents = $this->remainingCommissionCents($order, $payment->id);

        $restaurantCents = $totalCents > 0
            ? min($remainingRestaurantCents, (int) round($remainingRestaurantCents * $requestedCents / $totalCents))
            : 0;
        $commissionCents = $totalCents > 0
            ? min($remainingCommissionCents, (int) round($remainingCommissionCents * $requestedCents / $totalCents))
            : 0;

        return [
            'amount' => round($requestedCents / 100, 2),
            'tax_refund_amount' => round($taxCents / 100, 2),
            'restaurant_adjustment_amount' => round($restaurantCents / 100, 2),
            'commission_adjustment_amount' => round($commissionCents / 100, 2),
            'allocation_snapshot' => [
                'refund_type' => Refund::TYPE_GENERAL,
                'order_item_id' => null,
                'quantity' => null,
                'food_amount' => round($requestedCents / 100, 2),
                'delivery_fee_amount' => 0.0,
                'service_fee_amount' => 0.0,
                'tax_amount' => round($taxCents / 100, 2),
                'restaurant_adjustment' => round($restaurantCents / 100, 2),
                'commission_adjustment' => round($commissionCents / 100, 2),
                'rider_adjustment' => 0.0,
            ],
        ];
    }

    /**
     * @param  list<string>|null  $types
     */
    private function remainingTaxCents(Order $order, ?array $types, int $paymentId): int
    {
        $details = $order->taxDetails->filter(
            fn ($detail) => $types === null || in_array($detail->transaction_type, $types, true)
        );

        $remaining = 0;
        foreach ($details as $detail) {
            $remaining += max(0, $this->toCents($detail->tax_amount) - $this->toCents($detail->refunded_tax_amount));
        }

        $pendingTax = (int) round((float) Refund::query()
            ->where('payment_id', $paymentId)
            ->whereIn('status', [Refund::STATUS_PENDING, Refund::STATUS_APPROVED])
            ->sum('tax_refund_amount') * 100);

        return max(0, $remaining - $pendingTax);
    }

    private function remainingRestaurantEarningCents(Order $order, int $paymentId): int
    {
        $total = $this->toCents($order->restaurant_earning);
        $committed = (int) round((float) Refund::query()
            ->where('payment_id', $paymentId)
            ->whereIn('status', [Refund::STATUS_PENDING, Refund::STATUS_APPROVED, Refund::STATUS_PROCESSED])
            ->sum('restaurant_adjustment_amount') * 100);

        return max(0, $total - $committed);
    }

    private function remainingCommissionCents(Order $order, int $paymentId): int
    {
        $total = $this->toCents($order->commission_amount);
        $committed = (int) round((float) Refund::query()
            ->where('payment_id', $paymentId)
            ->whereIn('status', [Refund::STATUS_PENDING, Refund::STATUS_APPROVED, Refund::STATUS_PROCESSED])
            ->sum('commission_adjustment_amount') * 100);

        return max(0, $total - $committed);
    }

    private function alreadyRefundedComponentCents(int $paymentId, string $snapshotKey): int
    {
        $refunds = Refund::query()
            ->where('payment_id', $paymentId)
            ->whereIn('status', [Refund::STATUS_PENDING, Refund::STATUS_APPROVED, Refund::STATUS_PROCESSED])
            ->get();

        $total = 0;
        foreach ($refunds as $refund) {
            $snapshot = $refund->allocation_snapshot;
            if (is_array($snapshot) && isset($snapshot[$snapshotKey])) {
                $total += $this->toCents($snapshot[$snapshotKey]);
            }
        }

        return $total;
    }

    private function toCents(float|int|string|null $amount): int
    {
        return (int) round(((float) ($amount ?? 0)) * 100);
    }
}
