<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Delivery extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'tracking_token',
        'delivery_partner_id',
        'assigned_by',
        'status',
        'delivery_earning',
        'cash_collected',
        'assigned_at',
        'accepted_at',
        'picked_up_at',
        'delivered_at',
        'failure_reason',
    ];

    protected function casts(): array
    {
        return [
            'delivery_earning' => 'decimal:2',
            'cash_collected' => 'decimal:2',
            'assigned_at' => 'datetime',
            'accepted_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function deliveryPartner(): BelongsTo
    {
        return $this->belongsTo(DeliveryPartnerProfile::class, 'delivery_partner_id');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
