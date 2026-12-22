<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderTaxDetail extends Model
{
    protected $fillable = [
        'order_id',
        'tax_rule_id',
        'transaction_type',
        'tax_name_snapshot',
        'tax_type_snapshot',
        'rate_percent_snapshot',
        'is_inclusive_snapshot',
        'collection_responsibility_snapshot',
        'taxable_base',
        'tax_amount',
        'refunded_tax_amount',
    ];

    protected function casts(): array
    {
        return [
            'rate_percent_snapshot' => 'decimal:3',
            'is_inclusive_snapshot' => 'boolean',
            'taxable_base' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'refunded_tax_amount' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function taxRule(): BelongsTo
    {
        return $this->belongsTo(TaxRule::class);
    }
}
