<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdvertisementEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'advertisement_id',
        'advertising_placement_id',
        'event_type',
        'session_hash',
        'ip_hash',
        'user_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function advertisement(): BelongsTo
    {
        return $this->belongsTo(Advertisement::class);
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(AdvertisingPlacement::class, 'advertising_placement_id');
    }
}
