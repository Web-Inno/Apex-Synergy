<?php

namespace App\Services\Finance;

use App\Models\RestaurantProfile;
use App\Models\TaxRuleScope;

class CheckoutCalculationService
{
    public function __construct(
        private readonly TaxCalculationService $tax,
        private readonly CommissionService $commission
    ) {}

    /**
     * Compute complete server-side order financial breakdown including exclusive/inclusive tax,
     * service fee, delivery fee, discounts, commission (excluding tax), and restaurant earning.
     *
     * @return array<string, mixed>
     */
    public function calculate(
        RestaurantProfile $restaurant,
        float $subtotal,
        float $deliveryFee,
        float $foodDiscountAmount = 0.0,
        float $deliveryDiscountAmount = 0.0,
        float $restaurantFundedFoodDiscount = 0.0,
        ?float $commissionBaseSubtotal = null,
        ?float $serviceFeeOverride = null
    ): array {
        $subtotalCents = max(0, (int) round($subtotal * 100));
        $foodDiscountCents = max(0, (int) round($foodDiscountAmount * 100));
        $deliveryFeeCents = max(0, (int) round($deliveryFee * 100));
        $deliveryDiscountCents = max(0, (int) round($deliveryDiscountAmount * 100));

        $serviceFee = $serviceFeeOverride ?? (float) config('delivery.pricing.service_fee', 0.0);
        $serviceFeeCents = max(0, (int) round($serviceFee * 100));

        $taxDetails = [];
        $exclusiveTaxCents = 0;
        $totalTaxCents = 0;

        // 1. Food sales tax
        $foodRule = $this->tax->findActiveRule(TaxRuleScope::TX_FOOD_SALES);
        if ($foodRule !== null) {
            $baseMode = $foodRule['scope']->taxable_base_mode ?? 'after_discount';
            $foodBaseCents = $baseMode === 'before_discount'
                ? $subtotalCents
                : max(0, $subtotalCents - $foodDiscountCents);

            $foodTax = $this->tax->calculate($foodBaseCents / 100, TaxRuleScope::TX_FOOD_SALES, $foodRule['rule']);
            if ($foodTax['tax_amount'] > 0) {
                $taxDetails[] = $foodTax;
                $taxCents = (int) round($foodTax['tax_amount'] * 100);
                $totalTaxCents += $taxCents;
                if (! $foodTax['is_inclusive']) {
                    $exclusiveTaxCents += $taxCents;
                }
            }
        }

        // 2. Delivery fee tax
        $netDeliveryCents = max(0, $deliveryFeeCents - $deliveryDiscountCents);
        $deliveryRule = $this->tax->findActiveRule(TaxRuleScope::TX_DELIVERY_FEES);
        if ($deliveryRule !== null && $netDeliveryCents > 0) {
            $delTax = $this->tax->calculate($netDeliveryCents / 100, TaxRuleScope::TX_DELIVERY_FEES, $deliveryRule['rule']);
            if ($delTax['tax_amount'] > 0) {
                $taxDetails[] = $delTax;
                $taxCents = (int) round($delTax['tax_amount'] * 100);
                $totalTaxCents += $taxCents;
                if (! $delTax['is_inclusive']) {
                    $exclusiveTaxCents += $taxCents;
                }
            }
        }

        // 3. Service fee tax
        $serviceRule = $this->tax->findActiveRule(TaxRuleScope::TX_SERVICE_FEES);
        if ($serviceRule !== null && $serviceFeeCents > 0) {
            $svcTax = $this->tax->calculate($serviceFeeCents / 100, TaxRuleScope::TX_SERVICE_FEES, $serviceRule['rule']);
            if ($svcTax['tax_amount'] > 0) {
                $taxDetails[] = $svcTax;
                $taxCents = (int) round($svcTax['tax_amount'] * 100);
                $totalTaxCents += $taxCents;
                if (! $svcTax['is_inclusive']) {
                    $exclusiveTaxCents += $taxCents;
                }
            }
        }

        // Commission is calculated on food subtotal (never on collected tax unless explicitly configured)
        $resolvedRate = $this->commission->resolveEffectiveRate($restaurant);
        $effectiveCommissionBase = $commissionBaseSubtotal !== null ? $commissionBaseSubtotal : $subtotal;

        // If food tax is inclusive, commission base excludes the inclusive tax portion by default
        $foodTaxEntry = collect($taxDetails)->firstWhere('transaction_type', TaxRuleScope::TX_FOOD_SALES);
        if ($foodTaxEntry !== null && $foodTaxEntry['is_inclusive']) {
            $effectiveCommissionBase = max(0.0, round($effectiveCommissionBase - $foodTaxEntry['tax_amount'], 2));
        }

        $calcCommission = $this->commission->calculateForOrder(
            $effectiveCommissionBase,
            $resolvedRate['rate'],
            0,
            $deliveryFee,
            0
        );

        $restFundedFoodCents = max(0, (int) round($restaurantFundedFoodDiscount * 100));
        $foodBaseForRestCents = ($foodTaxEntry !== null && $foodTaxEntry['is_inclusive'])
            ? max(0, $subtotalCents - (int) round($foodTaxEntry['tax_amount'] * 100))
            : $subtotalCents;
        $commissionCents = (int) round($calcCommission['commission_amount'] * 100);
        $restaurantEarningCents = max(0, $foodBaseForRestCents - $restFundedFoodCents - $commissionCents);

        $totalDiscountCents = $foodDiscountCents + $deliveryDiscountCents;
        $totalPayableCents = max(0, $subtotalCents - $totalDiscountCents + $deliveryFeeCents + $serviceFeeCents + $exclusiveTaxCents);

        return [
            'subtotal' => round($subtotalCents / 100, 2),
            'discount_amount' => round($totalDiscountCents / 100, 2),
            'delivery_fee' => round($deliveryFeeCents / 100, 2),
            'service_fee' => round($serviceFeeCents / 100, 2),
            'tax_amount' => round($totalTaxCents / 100, 2),
            'exclusive_tax_amount' => round($exclusiveTaxCents / 100, 2),
            'total_amount' => round($totalPayableCents / 100, 2),
            'tax_details' => $taxDetails,
            'subscription_plan_id' => $resolvedRate['subscription_plan_id'],
            'collaboration_id' => $resolvedRate['collaboration_id'] ?? null,
            'commission_rate' => $calcCommission['commission_rate'],
            'commission_amount' => $calcCommission['commission_amount'],
            'restaurant_earning' => round($restaurantEarningCents / 100, 2),
            'delivery_margin' => $calcCommission['delivery_margin'],
        ];
    }
}
