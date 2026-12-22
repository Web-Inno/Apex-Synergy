<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CollaborationAgreement extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING_ACCEPTANCE = 'pending_acceptance';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUPERSEDED = 'superseded';

    public const STATUS_TERMINATED = 'terminated';

    protected $fillable = [
        'collaboration_id',
        'agreement_reference',
        'current_version_id',
        'status',
        'effective_from',
        'effective_to',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'effective_from' => 'datetime',
            'effective_to' => 'datetime',
        ];
    }

    public function collaboration(): BelongsTo
    {
        return $this->belongsTo(Collaboration::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(CollaborationAgreementVersion::class)->orderBy('version_number');
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(CollaborationAgreementVersion::class, 'current_version_id');
    }

    public function acceptances(): HasMany
    {
        return $this->hasMany(CollaborationAcceptance::class);
    }
}
