<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantServiceArea extends Model
{
    protected $fillable = [
        'restaurant_branch_id',
        'coverage_type',
        'requested_radius_km',
        'approved_radius_km',
        'admin_max_radius_km',
        'boundary_geojson',
        'status',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_radius_km' => 'decimal:2',
            'approved_radius_km' => 'decimal:2',
            'admin_max_radius_km' => 'decimal:2',
            'boundary_geojson' => 'array',
            'approved_at' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(RestaurantBranch::class, 'restaurant_branch_id');
    }
}
