<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CollaborationAgreementVersion extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'collaboration_agreement_id',
        'version_number',
        'terms_text',
        'commission_rate_override',
        'discount_arrangement',
        'revenue_share_arrangement',
        'financial_responsibilities',
        'supporting_document',
        'created_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'commission_rate_override' => 'decimal:2',
            'discount_arrangement' => 'array',
            'revenue_share_arrangement' => 'array',
            'financial_responsibilities' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(CollaborationAgreement::class, 'collaboration_agreement_id');
    }

    public function acceptances(): HasMany
    {
        return $this->hasMany(CollaborationAcceptance::class, 'collaboration_agreement_version_id');
    }
}
