<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SettlementPreference extends Model
{
    use HasFactory;

    protected $fillable = [
        'recipient_type',
        'recipient_id',
        'frequency',
        'pending_frequency',
        'effective_from',
        'status',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'effective_from' => 'datetime',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function effectiveFrequencyAt(?CarbonInterface $at = null): string
    {
        $moment = $at ?? now();

        if ($this->pending_frequency !== null && $this->effective_from !== null && $moment->gte($this->effective_from)) {
            return $this->pending_frequency;
        }

        return $this->frequency;
    }
}
