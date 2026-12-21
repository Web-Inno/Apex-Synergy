<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsOtpCode extends Model
{
    protected $fillable = [
        'phone',
        'role',
        'code',
        'attempts',
        'expires_at',
        'used_at',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }
}
