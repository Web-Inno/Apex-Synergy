<?php

namespace App\Services\Finance;

use App\Models\FinancialTransaction;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;

class FinancialLedgerService
{
    /**
     * Record an immutable financial transaction and optional balanced double-entry journal.
     *
     * @param  array<string, mixed>  $txData
     * @param  array<int, array{account_code: string, account_name: string, debit?: float|int|string, credit?: float|int|string, currency?: string, memo?: string|null}>  $journalLines
     */
    public function record(array $txData, array $journalLines = []): FinancialTransaction
    {
        $idempotencyKey = $txData['idempotency_key'] ?? null;

        return DB::transaction(function () use ($txData, $journalLines, $idempotencyKey): FinancialTransaction {
            if ($idempotencyKey !== null) {
                $existing = FinancialTransaction::query()
                    ->where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existing !== null) {
                    return $existing->load('journalEntry.lines');
                }
            }

            if ($journalLines !== []) {
                $this->assertBalancedLines($journalLines);
            }

            $now = now();
            $reference = $txData['reference'] ?? ('FTX-'.$now->format('YmdHis').'-'.Str::upper(Str::random(6)));

            $transaction = FinancialTransaction::create([
                'order_id' => $txData['order_id'] ?? null,
                'user_id' => $txData['user_id'] ?? null,
                'restaurant_profile_id' => $txData['restaurant_profile_id'] ?? null,
                'rider_id' => $txData['rider_id'] ?? null,
                'customer_id' => $txData['customer_id'] ?? null,
                'transaction_type' => $txData['transaction_type'],
                'amount' => round((float) $txData['amount'], 2),
                'currency' => $txData['currency'] ?? 'MMK',
                'status' => FinancialTransaction::STATUS_POSTED,
                'reversed_transaction_id' => $txData['reversed_transaction_id'] ?? null,
                'reference' => $reference,
                'idempotency_key' => $idempotencyKey,
                'source_type' => $txData['source_type'] ?? null,
                'source_id' => $txData['source_id'] ?? null,
                'description' => $txData['description'] ?? null,
                'created_by' => $txData['created_by'] ?? null,
                'posted_at' => $txData['posted_at'] ?? $now,
                'created_at' => $txData['created_at'] ?? $now,
                'updated_at' => $now,
            ]);

            if ($journalLines !== []) {
                $entry = JournalEntry::create([
                    'financial_transaction_id' => $transaction->id,
                    'reference' => 'JRN-'.$reference,
                    'idempotency_key' => $idempotencyKey !== null ? 'jrn:'.$idempotencyKey : null,
                    'description' => $transaction->description,
                    'status' => JournalEntry::STATUS_POSTED,
                    'posted_at' => $transaction->posted_at,
                    'created_by' => $transaction->created_by,
                ]);

                foreach ($journalLines as $line) {
                    JournalLine::create([
                        'journal_entry_id' => $entry->id,
                        'account_code' => $line['account_code'],
                        'account_name' => $line['account_name'],
                        'debit' => round((float) ($line['debit'] ?? 0), 2),
                        'credit' => round((float) ($line['credit'] ?? 0), 2),
                        'currency' => $line['currency'] ?? $transaction->currency,
                        'memo' => $line['memo'] ?? null,
                    ]);
                }
            }

            return $transaction->load('journalEntry.lines');
        });
    }

    /**
     * Reverse a posted financial transaction by creating an offsetting adjustment entry.
     */
    public function reverse(
        FinancialTransaction $original,
        string $reason,
        ?int $actorId = null,
        ?string $idempotencyKey = null
    ): FinancialTransaction {
        return DB::transaction(function () use ($original, $reason, $actorId, $idempotencyKey): FinancialTransaction {
            $locked = FinancialTransaction::query()
                ->with('journalEntry.lines')
                ->whereKey($original->id)
                ->lockForUpdate()
                ->firstOrFail();

            $resolvedKey = $idempotencyKey ?? ('rev:'.$locked->id);

            $existingReversal = FinancialTransaction::query()
                ->where('idempotency_key', $resolvedKey)
                ->lockForUpdate()
                ->first();

            if ($existingReversal !== null) {
                return $existingReversal->load('journalEntry.lines');
            }

            if ($locked->status === FinancialTransaction::STATUS_REVERSED) {
                throw new LogicException('Financial transaction has already been reversed.');
            }

            $reversalLines = [];
            if ($locked->journalEntry !== null) {
                foreach ($locked->journalEntry->lines as $line) {
                    $reversalLines[] = [
                        'account_code' => $line->account_code,
                        'account_name' => $line->account_name,
                        'debit' => (float) $line->credit,
                        'credit' => (float) $line->debit,
                        'currency' => $line->currency,
                        'memo' => 'Reversal: '.$reason,
                    ];
                }
            }

            $reversal = $this->record([
                'order_id' => $locked->order_id,
                'user_id' => $locked->user_id,
                'restaurant_profile_id' => $locked->restaurant_profile_id,
                'rider_id' => $locked->rider_id,
                'customer_id' => $locked->customer_id,
                'transaction_type' => FinancialTransaction::TYPE_ADJUSTMENT,
                'amount' => round(-((float) $locked->amount), 2),
                'currency' => $locked->currency,
                'reversed_transaction_id' => $locked->id,
                'reference' => 'REV-'.$locked->reference.'-'.Str::upper(Str::random(4)),
                'idempotency_key' => $resolvedKey,
                'source_type' => $locked->source_type,
                'source_id' => $locked->source_id,
                'description' => $reason,
                'created_by' => $actorId,
            ], $reversalLines);

            $locked->status = FinancialTransaction::STATUS_REVERSED;
            $locked->updated_at = now();
            $locked->save();

            if ($locked->journalEntry !== null) {
                $locked->journalEntry->update(['status' => JournalEntry::STATUS_REVERSED]);
            }

            return $reversal;
        });
    }

    /**
     * @param  array<int, array{account_code: string, account_name: string, debit?: float|int|string, credit?: float|int|string}>  $lines
     */
    private function assertBalancedLines(array $lines): void
    {
        $debitCents = 0;
        $creditCents = 0;

        foreach ($lines as $line) {
            $debit = round((float) ($line['debit'] ?? 0), 2);
            $credit = round((float) ($line['credit'] ?? 0), 2);

            if ($debit < 0 || $credit < 0) {
                throw new InvalidArgumentException('Journal line amounts cannot be negative.');
            }

            if ($debit > 0 && $credit > 0) {
                throw new InvalidArgumentException('A journal line cannot have both debit and credit values.');
            }

            if ($debit === 0.0 && $credit === 0.0) {
                throw new InvalidArgumentException('A journal line must have a non-zero debit or credit.');
            }

            $debitCents += (int) round($debit * 100);
            $creditCents += (int) round($credit * 100);
        }

        if ($debitCents <= 0 || $debitCents !== $creditCents) {
            throw new InvalidArgumentException('Journal entry is unbalanced: debits must equal credits.');
        }
    }
}
