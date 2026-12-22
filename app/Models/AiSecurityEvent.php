<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiSecurityEvent extends Model
{
    public const SEVERITY_INFO = 'info';

    public const SEVERITY_LOW = 'low';

    public const SEVERITY_MEDIUM = 'medium';

    public const SEVERITY_HIGH = 'high';

    public const SEVERITY_CRITICAL = 'critical';

    public const REVIEW_NEW = 'new';

    public const REVIEW_INVESTIGATING = 'investigating';

    public const REVIEW_RESOLVED = 'resolved';

    public const REVIEW_DISMISSED = 'dismissed';

    protected $fillable = [
        'reference',
        'user_id',
        'ai_conversation_id',
        'order_id',
        'ip_address',
        'severity',
        'category',
        'action_taken',
        'redacted_summary',
        'metadata',
        'review_status',
        'admin_notes',
        'reviewed_by',
        'reviewed_at',
        'email_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'reviewed_at' => 'datetime',
            'email_sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'ai_conversation_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
