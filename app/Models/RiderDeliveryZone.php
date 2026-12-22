<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiderDeliveryZone extends Model
{
    protected $fillable = [
        'delivery_partner_id',
        'service_zone_id',
        'is_active',
        'boundary_snapshot',
        'zone_name_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'boundary_snapshot' => 'array',
        ];
    }

    public function deliveryPartner(): BelongsTo
    {
        return $this->belongsTo(DeliveryPartnerProfile::class, 'delivery_partner_id');
    }

    public function serviceZone(): BelongsTo
    {
        return $this->belongsTo(ServiceZone::class);
    }
}
