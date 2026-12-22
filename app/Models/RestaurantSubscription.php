<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RestaurantSubscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'restaurant_profile_id',
        'subscription_plan_id',
        'max_branches_snapshot',
        'max_menu_items_snapshot',
        'commission_rate_snapshot',
        'status',
        'is_complimentary',
        'starts_at',
        'ends_at',
        'suspension_reason',
        'notified_milestones',
    ];

    protected function casts(): array
    {
        return [
            'max_branches_snapshot' => 'integer',
            'max_menu_items_snapshot' => 'integer',
            'commission_rate_snapshot' => 'decimal:2',
            'is_complimentary' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'notified_milestones' => 'array',
        ];
    }

    public function restaurantProfile(): BelongsTo
    {
        return $this->belongsTo(RestaurantProfile::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(SubscriptionInvoice::class);
    }

    public function hasConfirmedPayment(): bool
    {
        if ($this->is_complimentary) {
            return true;
        }

        if ((float) ($this->plan?->price ?? 0) <= 0) {
            return true;
        }

        $invoice = $this->relationLoaded('invoice') ? $this->invoice : $this->invoice()->first();
        if ($invoice === null) {
            // Legacy subscriptions predate subscription invoices. New paid terms always
            // receive an invoice in the creation transaction and are checked there.
            return true;
        }

        return $invoice->status === SubscriptionInvoice::STATUS_PAID;
    }

    public function isActive(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if (! $this->hasConfirmedPayment()) {
            return false;
        }

        $now = now();

        if ($this->starts_at === null || $this->starts_at->gt($now)) {
            return false;
        }

        if ($this->ends_at === null) {
            return (bool) $this->plan?->is_lifetime;
        }

        return $this->ends_at->gt($now);
    }
}
