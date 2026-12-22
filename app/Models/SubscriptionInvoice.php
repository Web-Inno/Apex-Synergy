<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionInvoice extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_VOID = 'void';

    public const STATUS_OVERDUE = 'overdue';

    protected $fillable = [
        'invoice_number',
        'restaurant_profile_id',
        'restaurant_subscription_id',
        'previous_subscription_id',
        'previous_plan_id',
        'subscription_plan_id',
        'amount',
        'original_plan_amount',
        'remaining_unused_value',
        'proration_credit_amount',
        'billing_cycle',
        'upgrade_type',
        'upgrade_reference',
        'status',
        'payment_method',
        'payment_reference',
        'issued_at',
        'due_at',
        'paid_at',
        'verified_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'original_plan_amount' => 'decimal:2',
            'remaining_unused_value' => 'decimal:2',
            'proration_credit_amount' => 'decimal:2',
            'issued_at' => 'datetime',
            'due_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function restaurantProfile(): BelongsTo
    {
        return $this->belongsTo(RestaurantProfile::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(RestaurantSubscription::class, 'restaurant_subscription_id');
    }

    public function previousSubscription(): BelongsTo
    {
        return $this->belongsTo(RestaurantSubscription::class, 'previous_subscription_id');
    }

    public function previousPlan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'previous_plan_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
