<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestaurantBranch extends Model
{
    use HasFactory;

    protected $fillable = [
        'restaurant_profile_id',
        'name',
        'slug',
        'phone',
        'email',
        'address',
        'city',
        'township',
        'latitude',
        'longitude',
        'delivery_radius_km',
        'business_document',
        'minimum_order_amount',
        'average_preparation_time',
        'is_main',
        'approval_status',
        'operating_status',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'delivery_radius_km' => 'decimal:2',
            'minimum_order_amount' => 'decimal:2',
            'average_preparation_time' => 'integer',
            'is_main' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    public function restaurantProfile(): BelongsTo
    {
        return $this->belongsTo(RestaurantProfile::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function hours(): HasMany
    {
        return $this->hasMany(RestaurantHour::class);
    }

    public function menuOverrides(): HasMany
    {
        return $this->hasMany(BranchMenuItem::class);
    }

    public function isApproved(): bool
    {
        return $this->approval_status === 'approved';
    }
}
