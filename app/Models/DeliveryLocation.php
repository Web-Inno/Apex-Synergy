<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryLocation extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'delivery_partner_profile_id',
        'tracking_code',
        'latitude',
        'longitude',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'recorded_at' => 'datetime',
        ];
    }

    public function deliveryPartnerProfile(): BelongsTo
    {
        return $this->belongsTo(DeliveryPartnerProfile::class);
    }
}
