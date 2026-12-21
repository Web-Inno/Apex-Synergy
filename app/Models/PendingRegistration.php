<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PendingRegistration extends Model
{
    protected $fillable = [
        'token',
        'role_slug',
        'name',
        'email',
        'phone',
        'password_hash',
        'payload',
        'email_verified_at',
        'phone_verified_at',
        'expires_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'expires_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function otpCodes(): HasMany
    {
        return $this->hasMany(OtpCode::class);
    }

    public function requiresPhoneVerification(): bool
    {
        return in_array($this->role_slug, ['restaurant', 'delivery_partner'], true);
    }

    public function isReadyToComplete(): bool
    {
        if ($this->email_verified_at === null) {
            return false;
        }

        if ($this->requiresPhoneVerification() && $this->phone_verified_at === null) {
            return false;
        }

        return true;
    }
}
