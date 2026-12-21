<?php

namespace App\Services\Advertising;

use App\Models\Advertisement;
use App\Models\AdvertisementInvoice;
use App\Models\FinancialTransaction;
use App\Services\Finance\FinancialLedgerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdvertisingBillingService
{
    public function __construct(
        private readonly FinancialLedgerService $ledger
    ) {}

    public function createInvoiceForAdvertisement(Advertisement $ad): ?AdvertisementInvoice
    {
        if ($ad->is_house_ad || (float) $ad->price_snapshot <= 0) {
            return null;
        }

        $now = now();

        return AdvertisementInvoice::query()->firstOrCreate(
            ['advertisement_id' => $ad->id],
            [
                'invoice_number' => 'INV-AD-'.$now->format('Ymd').'-'.Str::upper(Str::random(6)),
                'restaurant_profile_id' => $ad->restaurant_profile_id,
                'business_partner_id' => $ad->business_partner_id,
                'amount' => round((float) $ad->price_snapshot, 2),
                'currency' => $ad->currency ?? 'MMK',
                'status' => AdvertisementInvoice::STATUS_PENDING,
                'issued_at' => $now,
                'due_at' => $now->copy()->addDays(7),
            ]
        );
    }

    public function markInvoicePaid(
        AdvertisementInvoice $invoice,
        int $actorId,
        ?string $paymentMethod = null,
        ?string $paymentReference = null
    ): AdvertisementInvoice {
        return DB::transaction(function () use ($invoice, $actorId, $paymentMethod, $paymentReference): AdvertisementInvoice {
            $locked = AdvertisementInvoice::query()
                ->with('advertisement')
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === AdvertisementInvoice::STATUS_PAID) {
                return $locked;
            }

            $now = now();
            $locked->forceFill([
                'status' => AdvertisementInvoice::STATUS_PAID,
                'paid_at' => $now,
                'verified_by' => $actorId,
                'payment_method' => $paymentMethod ?? $locked->payment_method,
                'payment_reference' => $paymentReference ?? $locked->payment_reference,
            ])->save();

            $amount = round((float) $locked->amount, 2);
            if ($amount > 0) {
                $this->ledger->record([
                    'restaurant_profile_id' => $locked->restaurant_profile_id,
                    'transaction_type' => FinancialTransaction::TYPE_ADVERTISEMENT_FEE,
                    'amount' => $amount,
                    'reference' => 'ADFEE-'.$locked->invoice_number,
                    'idempotency_key' => 'ad_invoice:'.$locked->id.':paid',
                    'source_type' => AdvertisementInvoice::class,
                    'source_id' => $locked->id,
                    'description' => 'Advertising invoice paid '.$locked->invoice_number,
                    'created_by' => $actorId,
                ], [
                    [
                        'account_code' => '1000',
                        'account_name' => 'Platform Cash / Bank',
                        'debit' => $amount,
                        'memo' => 'Ad invoice '.$locked->invoice_number,
                    ],
                    [
                        'account_code' => '4040',
                        'account_name' => 'Advertising Revenue',
                        'credit' => $amount,
                        'memo' => 'Advertising revenue '.$locked->invoice_number,
                    ],
                ]);
            }

            $ad = $locked->advertisement;
            if ($ad !== null) {
                $adUpdates = ['payment_status' => Advertisement::PAYMENT_PAID];
                if ($ad->approval_status === Advertisement::APPROVAL_APPROVED) {
                    $adUpdates['publication_status'] = ($ad->starts_at !== null && $ad->starts_at->gt($now))
                        ? Advertisement::PUB_SCHEDULED
                        : Advertisement::PUB_ACTIVE;
                }
                $ad->forceFill($adUpdates)->save();
            }

            return $locked->refresh()->load('advertisement');
        });
    }
}
