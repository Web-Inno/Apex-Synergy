<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaxRule extends Model
{
    protected $fillable = [
        'name',
        'code',
        'tax_type',
        'rate_percent',
        'jurisdiction',
        'is_inclusive',
        'collection_responsibility',
        'registration_number',
        'starts_at',
        'ends_at',
        'is_active',
        'priority',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'rate_percent' => 'decimal:3',
            'is_inclusive' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'priority' => 'integer',
        ];
    }

    public function scopes(): HasMany
    {
        return $this->hasMany(TaxRuleScope::class);
    }
}
