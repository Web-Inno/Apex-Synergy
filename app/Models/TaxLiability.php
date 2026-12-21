<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxLiability extends Model
{
    public const STATUS_ACCRUED = 'accrued';

    public const STATUS_REMITTED = 'remitted';

    public const STATUS_REVERSED = 'reversed';

    protected $fillable = [
        'order_id',
        'financial_transaction_id',
        'tax_rule_id',
        'restaurant_profile_id',
        'transaction_type',
        'jurisdiction',
        'collected_by',
        'taxable_base',
        'tax_amount',
        'refunded_amount',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'taxable_base' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'refunded_amount' => 'decimal:2',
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
