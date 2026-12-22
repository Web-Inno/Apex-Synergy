<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GrowthPublicDisplay extends Model
{
    public const TYPE_ADVERTISEMENT = 'advertisement';

    public const TYPE_SPONSOR = 'sponsor';

    public const TYPE_COLLABORATION = 'collaboration';

    public const TYPE_BUSINESS_PARTNER = 'business_partner';

    public const TYPES = [
        self::TYPE_ADVERTISEMENT,
        self::TYPE_SPONSOR,
        self::TYPE_COLLABORATION,
        self::TYPE_BUSINESS_PARTNERSHIP_ALIAS,
    ];

    private const TYPE_BUSINESS_PARTNERSHIP_ALIAS = self::TYPE_BUSINESS_PARTNER;

    public const PLACEMENT_HOMEPAGE_BANNER = 'homepage_banner';

    public const PLACEMENT_HOMEPAGE_SPONSOR = 'homepage_sponsor';

    public const PLACEMENT_HOMEPAGE_COLLABORATION = 'homepage_collaboration';

    public const PLACEMENT_RESTAURANT_LISTING = 'restaurant_listing';

    public const PLACEMENT_PUBLIC_PROMOTIONAL = 'public_promotional';

    public const PLACEMENTS = [
        self::PLACEMENT_HOMEPAGE_BANNER,
        self::PLACEMENT_HOMEPAGE_SPONSOR,
        self::PLACEMENT_HOMEPAGE_COLLABORATION,
        self::PLACEMENT_RESTAURANT_LISTING,
        self::PLACEMENT_PUBLIC_PROMOTIONAL,
    ];

    protected $fillable = [
        'proposal_id',
        'display_type',
        'title',
        'description',
        'business_name',
        'image_path',
        'destination_url',
        'placement',
        'priority',
        'starts_at',
        'ends_at',
        'is_enabled',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'priority' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_enabled' => 'boolean',
        ];
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(GrowthProposal::class, 'proposal_id');
    }

    public function scopeEligibleForPublic(Builder $query, ?CarbonInterface $now = null): Builder
    {
        $at = $now ?? now();

        return $query
            ->where('is_enabled', true)
            ->where('starts_at', '<=', $at)
            ->where('ends_at', '>', $at)
            ->whereHas('proposal', fn (Builder $p) => $p->where('status', GrowthProposal::STATUS_AGREEMENT_SUCCESSFUL));
    }

    public function effectiveStatus(?CarbonInterface $now = null): string
    {
        $at = $now ?? now();

        if (! $this->is_enabled) {
            return 'disabled';
        }
        if ($this->starts_at->gt($at)) {
            return 'scheduled';
        }
        if ($this->ends_at->lte($at)) {
            return 'expired';
        }

        return 'active';
    }
}
