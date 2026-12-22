<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerRefundDestination extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'payment_method_id',
        'account_holder_name',
        'receiving_phone',
        'bank_account_number',
        'qr_image_path',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function maskedReceivingPhone(): ?string
    {
        return PayoutAccount::maskNumber($this->receiving_phone);
    }

    public function maskedBankAccountNumber(): ?string
    {
        return PayoutAccount::maskNumber($this->bank_account_number);
    }

    /**
     * @return array<string, mixed>
     */
    public function toSnapshot(): array
    {
        $this->loadMissing('paymentMethod');

        return [
            'destination_id' => $this->id,
            'payment_method_id' => $this->payment_method_id,
            'provider_code' => $this->paymentMethod?->code,
            'provider_name' => $this->paymentMethod?->name,
            'account_holder_name' => $this->account_holder_name,
            'receiving_phone' => $this->receiving_phone,
            'masked_receiving_phone' => $this->maskedReceivingPhone(),
            'bank_account_number' => $this->bank_account_number,
            'masked_bank_account_number' => $this->maskedBankAccountNumber(),
            'qr_image_path' => $this->qr_image_path,
            'captured_at' => now()->toIso8601String(),
        ];
    }
}
