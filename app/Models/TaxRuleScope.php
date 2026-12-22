<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxRuleScope extends Model
{
    public const TX_FOOD_SALES = 'food_sales';

    public const TX_DELIVERY_FEES = 'delivery_fees';

    public const TX_SERVICE_FEES = 'service_fees';

    public const TX_RESTAURANT_COMMISSIONS = 'restaurant_commissions';

    public const TX_SUBSCRIPTION_FEES = 'subscription_fees';

    public const TX_ADVERTISEMENT_FEES = 'advertisement_fees';

    public const TX_SPONSORSHIP_FEES = 'sponsorship_fees';

    protected $fillable = [
        'tax_rule_id',
        'transaction_type',
        'is_taxable',
        'taxable_base_mode',
    ];

    protected function casts(): array
    {
        return [
            'is_taxable' => 'boolean',
        ];
    }

    public function taxRule(): BelongsTo
    {
        return $this->belongsTo(TaxRule::class);
    }
}
