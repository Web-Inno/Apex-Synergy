<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TaxRemittance extends Model
{
    protected $fillable = [
        'reference',
        'jurisdiction',
        'period_start',
        'period_end',
        'total_amount',
        'payment_method',
        'payment_reference',
        'status',
        'remitted_by',
        'remitted_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'datetime',
            'period_end' => 'datetime',
            'total_amount' => 'decimal:2',
            'remitted_at' => 'datetime',
        ];
    }

    public function liabilities(): BelongsToMany
    {
        return $this->belongsToMany(TaxLiability::class, 'tax_remittance_items');
    }
}
