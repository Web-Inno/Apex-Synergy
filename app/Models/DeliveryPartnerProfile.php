<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryPartnerProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'vehicle_type',
        'vehicle_number',
        'nrc_number',
        'nrc_front_image',
        'nrc_back_image',
        'identity_document',
        'license_document',
        'verification_status',
        'availability_status',
        'current_latitude',
        'current_longitude',
        'location_updated_at',
        'verified_by',
        'verified_at',
        'payout_method',
        'payout_details',
        'payout_qr_path',
    ];

    protected function casts(): array
    {
        return [
            'current_latitude' => 'decimal:7',
            'current_longitude' => 'decimal:7',
            'location_updated_at' => 'datetime',
            'verified_at' => 'datetime',
            'payout_details' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function locations(): HasMany
    {
        return $this->hasMany(DeliveryLocation::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class, 'delivery_partner_id');
    }

    public function deliveryZones(): HasMany
    {
        return $this->hasMany(RiderDeliveryZone::class, 'delivery_partner_id');
    }

    public function isApproved(): bool
    {
        return $this->verification_status === 'approved';
    }

    public function isAvailable(): bool
    {
        return $this->availability_status === 'available';
    }
}
