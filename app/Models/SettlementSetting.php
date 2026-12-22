<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SettlementSetting extends Model
{
    use HasFactory;

    public const RECIPIENT_RESTAURANT = 'restaurant';

    public const RECIPIENT_BIKER = 'delivery_partner';

    public const FREQ_DAILY = 'daily';

    public const FREQ_WEEKLY = 'weekly';

    public const FREQ_MONTHLY = 'monthly';

    public const RESTAURANT_FREQUENCIES = [
        self::FREQ_DAILY,
        self::FREQ_WEEKLY,
        self::FREQ_MONTHLY,
    ];

    public const BIKER_FREQUENCIES = [
        self::FREQ_WEEKLY,
        self::FREQ_MONTHLY,
    ];

    protected $fillable = [
        'recipient_type',
        'frequency',
        'minimum_amount',
        'cutoff_time',
        'timezone',
        'is_enabled',
        'requires_approval',
        'allow_recipient_selection',
        'allow_below_threshold_manual',
    ];

    protected function casts(): array
    {
        return [
            'minimum_amount' => 'decimal:2',
            'is_enabled' => 'boolean',
            'requires_approval' => 'boolean',
            'allow_recipient_selection' => 'boolean',
            'allow_below_threshold_manual' => 'boolean',
        ];
    }

    /**
     * @return list<string>
     */
    public static function allowedFrequenciesFor(string $recipientType): array
    {
        return $recipientType === self::RECIPIENT_RESTAURANT
            ? self::RESTAURANT_FREQUENCIES
            : self::BIKER_FREQUENCIES;
    }
}
