<?php

namespace App\Services\Sponsorship;

use App\Models\FinancialTransaction;
use App\Models\Sponsorship;
use App\Models\SponsorshipContribution;
use App\Models\SponsorshipInvoice;
use App\Services\Finance\FinancialLedgerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SponsorshipBillingService
{
    public function __construct(
        private readonly FinancialLedgerService $ledger
    ) {}

    public function createInvoiceForSponsorship(Sponsorship $sponsorship): ?SponsorshipInvoice
    {
        $amount = round((float) $sponsorship->agreed_contribution, 2);
        if ($amount <= 0) {
            return null;
        }

        $now = now();

        return SponsorshipInvoice::query()->firstOrCreate(
            ['sponsorship_id' => $sponsorship->id],
            [
                'invoice_number' => 'INV-SPN-'.$now->format('Ymd').'-'.Str::upper(Str::random(6)),
                'restaurant_profile_id' => $sponsorship->restaurant_profile_id,
                'business_partner_id' => $sponsorship->business_partner_id,
                'amount' => $amount,
                'currency' => $sponsorship->currency ?? 'MMK',
                'status' => SponsorshipInvoice::STATUS_PENDING,
                'issued_at' => $now,
                'due_at' => $now->copy()->addDays(7),
            ]
        );
    }

    public function markInvoicePaid(
        SponsorshipInvoice $invoice,
        int $actorId,
        ?string $paymentMethod = null,
        ?string $paymentReference = null
    ): SponsorshipInvoice {
        return DB::transaction(function () use ($invoice, $actorId, $paymentMethod, $paymentReference): SponsorshipInvoice {
            $locked = SponsorshipInvoice::query()
                ->with('sponsorship.contributions')
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === SponsorshipInvoice::STATUS_PAID) {
                return $locked;
            }

            $now = now();
            $locked->forceFill([
                'status' => SponsorshipInvoice::STATUS_PAID,
                'paid_at' => $now,
                'verified_by' => $actorId,
                'payment_method' => $paymentMethod ?? $locked->payment_method,
                'payment_reference' => $paymentReference ?? $locked->payment_reference,
            ])->save();

            $sponsorship = $locked->sponsorship;
            $serviceFee = round((float) ($sponsorship?->service_fee_amount ?? 0), 2);
            $restrictedFunding = round((float) ($sponsorship?->restricted_funding_amount ?? $locked->amount), 2);

            if ($serviceFee > 0) {
                $this->ledger->record([
                    'restaurant_profile_id' => $locked->restaurant_profile_id,
                    'transaction_type' => FinancialTransaction::TYPE_SPONSORSHIP_FEE,
                    'amount' => $serviceFee,
                    'reference' => 'SPNFEE-'.$locked->invoice_number,
                    'idempotency_key' => 'spn_invoice:'.$locked->id.':service_fee',
                    'source_type' => SponsorshipInvoice::class,
                    'source_id' => $locked->id,
                    'description' => 'Sponsorship service fee '.$locked->invoice_number,
                    'created_by' => $actorId,
                ], [
                    ['account_code' => '1000', 'account_name' => 'Platform Cash / Bank', 'debit' => $serviceFee, 'memo' => 'Sponsorship fee '.$locked->invoice_number],
                    ['account_code' => '4060', 'account_name' => 'Sponsorship Service Revenue', 'credit' => $serviceFee, 'memo' => 'Sponsorship service revenue'],
                ]);
            }

            if ($restrictedFunding > 0) {
                $this->ledger->record([
                    'restaurant_profile_id' => $locked->restaurant_profile_id,
                    'transaction_type' => FinancialTransaction::TYPE_SPONSORSHIP_FUNDING,
                    'amount' => $restrictedFunding,
                    'reference' => 'SPNFUND-'.$locked->invoice_number,
                    'idempotency_key' => 'spn_invoice:'.$locked->id.':restricted_funding',
                    'source_type' => SponsorshipInvoice::class,
                    'source_id' => $locked->id,
                    'description' => 'Restricted sponsor promotional funding '.$locked->invoice_number,
                    'created_by' => $actorId,
                ], [
                    ['account_code' => '1000', 'account_name' => 'Platform Cash / Bank', 'debit' => $restrictedFunding, 'memo' => 'Sponsor funding '.$locked->invoice_number],
                    ['account_code' => '2300', 'account_name' => 'Restricted Sponsor Funding Liability', 'credit' => $restrictedFunding, 'memo' => 'Restricted sponsor budget held'],
                ]);
            }

            if ($sponsorship !== null) {
                foreach ($sponsorship->contributions as $contribution) {
                    $contribution->forceFill([
                        'received_amount' => $contribution->committed_amount,
                        'status' => SponsorshipContribution::STATUS_RECEIVED,
                    ])->save();
                }

                $updates = ['payment_status' => 'paid'];
                if ($sponsorship->approval_status === 'approved') {
                    $updates['status'] = ($sponsorship->starts_at !== null && $sponsorship->starts_at->gt($now))
                        ? Sponsorship::STATUS_SCHEDULED
                        : Sponsorship::STATUS_ACTIVE;
                }
                $sponsorship->forceFill($updates)->save();
            }

            return $locked->refresh()->load('sponsorship.contributions');
        });
    }
}
