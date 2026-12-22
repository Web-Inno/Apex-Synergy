<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceZone extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'boundary',
        'base_delivery_fee',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'boundary' => 'array',
            'base_delivery_fee' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function feeRules(): HasMany
    {
        return $this->hasMany(DeliveryFeeRule::class);
    }

    public function branchAssignments(): HasMany
    {
        return $this->hasMany(RestaurantDeliveryZone::class);
    }

    public function riderAssignments(): HasMany
    {
        return $this->hasMany(RiderDeliveryZone::class);
    }
}
