<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryFeeRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_zone_id',
        'minimum_distance_km',
        'maximum_distance_km',
        'fee',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'minimum_distance_km' => 'decimal:2',
            'maximum_distance_km' => 'decimal:2',
            'fee' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function serviceZone(): BelongsTo
    {
        return $this->belongsTo(ServiceZone::class);
    }
}
