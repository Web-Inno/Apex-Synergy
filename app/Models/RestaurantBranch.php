<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    public function isApproved(): bool
    {
        return $this->approval_status === 'approved';
    }
}
