<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'customer_id',
        'restaurant_branch_id',
        'customer_address_id',
        'subscription_plan_id',
        'voucher_id',
        'promotional_campaign_id',
        'collaboration_id',
        'subtotal',
        'delivery_fee',
        'service_fee',
        'discount_amount',
        'discount_funding_snapshot',
        'tax_amount',
        'total_amount',
        'commission_rate',
        'commission_amount',
        'restaurant_earning',
        'rider_earning',
        'delivery_margin',
        'order_status',
        'payment_status',
        'payment_method',
        'recipient_name',
        'recipient_phone',
        'delivery_address',
        'delivery_latitude',
        'delivery_longitude',
        'pickup_latitude',
        'pickup_longitude',
        'delivery_distance_km',
        'distance_method',
        'delivery_subsidy',
        'estimated_delivery_minutes',
        'applied_pricing_rule_id',
        'pricing_service_zone_id',
        'pricing_service_zone_name_snapshot',
        'pricing_rule_snapshot',
        'coverage_radius_snapshot',
        'customer_note',
        'cancellation_reason',
        'estimated_ready_at',
        'placed_at',
        'accepted_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'service_fee' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'discount_funding_snapshot' => 'array',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'commission_rate' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'restaurant_earning' => 'decimal:2',
            'rider_earning' => 'decimal:2',
            'delivery_margin' => 'decimal:2',
            'delivery_latitude' => 'decimal:7',
            'delivery_longitude' => 'decimal:7',
            'pickup_latitude' => 'decimal:7',
            'pickup_longitude' => 'decimal:7',
            'delivery_distance_km' => 'decimal:2',
            'delivery_subsidy' => 'decimal:2',
            'coverage_radius_snapshot' => 'decimal:2',
            'pricing_rule_snapshot' => 'array',
            'estimated_ready_at' => 'datetime',
            'placed_at' => 'datetime',
            'accepted_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function isPaymentClearedForDispatch(): bool
    {
        return $this->payment_method === 'cash_on_delivery' || $this->payment_status === 'paid';
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(RestaurantBranch::class, 'restaurant_branch_id');
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(CustomerAddress::class, 'customer_address_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function taxDetails(): HasMany
    {
        return $this->hasMany(OrderTaxDetail::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class);
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class);
    }

    public function deliveryRequests(): HasMany
    {
        return $this->hasMany(DeliveryRequest::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
