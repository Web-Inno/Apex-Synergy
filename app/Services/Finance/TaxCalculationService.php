<?php

namespace App\Services\Finance;

use App\Models\TaxRule;
use App\Models\TaxRuleScope;
use Carbon\CarbonInterface;

class TaxCalculationService
{
    /**
     * Find the highest-priority active tax rule for a given transaction type.
     *
     * @return array{rule: TaxRule, scope: TaxRuleScope}|null
     */
    public function findActiveRule(string $transactionType, ?CarbonInterface $at = null, string $jurisdiction = 'MM'): ?array
    {
        $now = $at ?? now();

        $rule = TaxRule::query()
            ->where('is_active', true)
            ->where('jurisdiction', $jurisdiction)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->whereHas('scopes', fn ($q) => $q->where('transaction_type', $transactionType)->where('is_taxable', true))
            ->with(['scopes' => fn ($q) => $q->where('transaction_type', $transactionType)])
            ->orderBy('priority')
            ->orderBy('id')
            ->first();

        if ($rule === null) {
            return null;
        }

        $scope = $rule->scopes->first();
        if ($scope === null || ! $scope->is_taxable) {
            return null;
        }

        return ['rule' => $rule, 'scope' => $scope];
    }

    /**
     * Calculate tax using integer-scaled minor units (cents & basis points) to eliminate float drift.
     *
     * @return array{
     *     tax_rule_id: int|null,
     *     transaction_type: string,
     *     tax_name: string|null,
     *     tax_type: string|null,
     *     rate_percent: float,
     *     is_inclusive: bool,
     *     collection_responsibility: string,
     *     taxable_base: float,
     *     tax_amount: float,
     *     gross_amount: float
     * }
     */
    public function calculate(float|int|string $amount, string $transactionType, ?TaxRule $overrideRule = null): array
    {
        $amountCents = max(0, (int) round(((float) $amount) * 100));

        $resolved = $overrideRule !== null
            ? ['rule' => $overrideRule, 'scope' => null]
            : $this->findActiveRule($transactionType);

        if ($resolved === null || $amountCents <= 0) {
            return [
                'tax_rule_id' => null,
                'transaction_type' => $transactionType,
                'tax_name' => null,
                'tax_type' => null,
                'rate_percent' => 0.0,
                'is_inclusive' => false,
                'collection_responsibility' => 'platform',
                'taxable_base' => round($amountCents / 100, 2),
                'tax_amount' => 0.0,
                'gross_amount' => round($amountCents / 100, 2),
            ];
        }

        /** @var TaxRule $rule */
        $rule = $resolved['rule'];
        $ratePercent = max(0.0, (float) $rule->rate_percent);
        $rateMilliBps = (int) round($ratePercent * 1000); // e.g. 5.000% = 5000 (out of 100,000)

        if ($rule->is_inclusive) {
            $netBaseCents = (int) round(($amountCents * 100000) / (100000 + $rateMilliBps));
            $taxCents = max(0, $amountCents - $netBaseCents);
            $grossCents = $amountCents;
        } else {
            $netBaseCents = $amountCents;
            $taxCents = (int) round(($amountCents * $rateMilliBps) / 100000);
            $grossCents = $netBaseCents + $taxCents;
        }

        return [
            'tax_rule_id' => $rule->id,
            'transaction_type' => $transactionType,
            'tax_name' => $rule->name,
            'tax_type' => $rule->tax_type,
            'rate_percent' => round($ratePercent, 3),
            'is_inclusive' => (bool) $rule->is_inclusive,
            'collection_responsibility' => $rule->collection_responsibility,
            'taxable_base' => round($netBaseCents / 100, 2),
            'tax_amount' => round($taxCents / 100, 2),
            'gross_amount' => round($grossCents / 100, 2),
        ];
    }
}
