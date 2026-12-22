<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryPartnerProfile;
use App\Models\FinancialTransaction;
use App\Models\PayoutAccount;
use App\Models\RestaurantProfile;
use App\Models\Settlement;
use App\Services\AuditLogService;
use App\Services\Export\ExcelExportService;
use App\Services\Finance\FinancialLedgerService;
use App\Services\Finance\SettlementGenerationService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettlementController extends Controller
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function index(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.settlements.index');
        }

        $filters = $request->validate([
            'status' => ['nullable', 'string', Rule::in([Settlement::STATUS_PENDING, Settlement::STATUS_PROCESSED, Settlement::STATUS_CANCELLED])],
            'settlement_type' => ['nullable', 'string', Rule::in($this->settlementTypes())],
            'restaurant_profile_id' => ['nullable', 'integer', 'exists:restaurant_profiles,id'],
            'delivery_partner_id' => ['nullable', 'integer', 'exists:delivery_partner_profiles,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = Settlement::query()
            ->with([
                'restaurantProfile:id,name',
                'deliveryPartner:id,user_id,vehicle_type',
                'deliveryPartner.user:id,name',
                'processor:id,name',
                'transactions',
            ])
            ->when($filters['status'] ?? null, fn ($builder, string $status) => $builder->where('status', $status))
            ->when($filters['settlement_type'] ?? null, fn ($builder, string $type) => $builder->where('settlement_type', $type))
            ->when($filters['restaurant_profile_id'] ?? null, fn ($builder, int|string $id) => $builder->where('restaurant_profile_id', $id))
            ->when($filters['delivery_partner_id'] ?? null, fn ($builder, int|string $id) => $builder->where('delivery_partner_id', $id));

        $paginator = $query->latest('id')->paginate((int) ($filters['per_page'] ?? 15));

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'payout_execution' => 'manual',
            ],
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ]);
    }

    public function export(Request $request, ExcelExportService $excel): BinaryFileResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', 'string', Rule::in([Settlement::STATUS_PENDING, Settlement::STATUS_PROCESSED, Settlement::STATUS_CANCELLED])],
            'settlement_type' => ['nullable', 'string', Rule::in($this->settlementTypes())],
            'restaurant_profile_id' => ['nullable', 'integer', 'exists:restaurant_profiles,id'],
            'delivery_partner_id' => ['nullable', 'integer', 'exists:delivery_partner_profiles,id'],
        ]);

        $rows = [];
        Settlement::query()
            ->with(['restaurantProfile:id,name', 'deliveryPartner.user:id,name', 'processor:id,name'])
            ->when($filters['status'] ?? null, fn ($builder, string $status) => $builder->where('status', $status))
            ->when($filters['settlement_type'] ?? null, fn ($builder, string $type) => $builder->where('settlement_type', $type))
            ->when($filters['restaurant_profile_id'] ?? null, fn ($builder, int|string $id) => $builder->where('restaurant_profile_id', $id))
            ->when($filters['delivery_partner_id'] ?? null, fn ($builder, int|string $id) => $builder->where('delivery_partner_id', $id))
            ->latest('id')
            ->limit(10000)
            ->get()
            ->each(function (Settlement $settlement) use (&$rows): void {
                $recipient = $settlement->restaurantProfile?->name
                    ?? $settlement->deliveryPartner?->user?->name
                    ?? '—';

                $rows[] = [
                    $settlement->reference,
                    ucfirst(str_replace('_', ' ', (string) $settlement->settlement_type)),
                    $recipient,
                    (float) ($settlement->gross_amount ?? $settlement->amount),
                    (float) ($settlement->deductions_amount ?? 0),
                    (float) ($settlement->net_payable ?? $settlement->amount),
                    $settlement->currency ?: 'MMK',
                    ucfirst((string) $settlement->status),
                    $settlement->period_start?->format('Y-m-d'),
                    $settlement->period_end?->format('Y-m-d'),
                    $settlement->processor?->name,
                    $settlement->processed_at?->format('Y-m-d H:i:s'),
                ];
            });

        return $excel->download('settlements-'.now()->format('Y-m-d').'.xlsx', [
            [
                'name' => 'Settlements',
                'headers' => [
                    'Reference',
                    'Settlement Type',
                    'Recipient',
                    'Gross Amount',
                    'Deductions',
                    'Net Payable',
                    'Currency',
                    'Status',
                    'Period Start',
                    'Period End',
                    'Processed By',
                    'Processed At',
                ],
                'rows' => $rows,
            ],
        ]);
    }

    public function show(Request $request, Settlement $settlement): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.settlements.show', ['settlementId' => $settlement->id]);
        }

        $settlement->load([
            'restaurantProfile:id,name',
            'deliveryPartner:id,user_id,vehicle_type',
            'deliveryPartner.user:id,name',
            'processor:id,name',
            'transactions',
        ]);

        return response()->json([
            'data' => $settlement,
            'meta' => $this->limitationMeta($settlement->transactions->isNotEmpty()),
        ]);
    }

    /** Searchable, least-privilege recipient catalogue for settlement creation. */
    public function recipients(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(['restaurant', 'delivery_partner'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $term = trim((string) ($validated['q'] ?? ''));

        if ($validated['type'] === 'restaurant') {
            $rows = RestaurantProfile::query()
                ->with('user:id,name,email')
                ->when($term !== '', fn ($q) => $q->where(fn ($search) => $search->where('name', 'like', "%{$term}%")->orWhere('slug', 'like', "%{$term}%")->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"))))
                ->orderBy('name')->limit(20)->get(['id', 'user_id', 'name', 'slug', 'approval_status'])
                ->map(fn (RestaurantProfile $r) => ['id' => $r->id, 'label' => $r->name, 'detail' => '@'.$r->slug.' · '.($r->user?->name ?? 'No owner').' · '.ucfirst($r->approval_status)]);
        } else {
            $rows = DeliveryPartnerProfile::query()
                ->with('user:id,name,email,phone')
                ->when($term !== '', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")))
                ->orderByDesc('id')->limit(20)->get(['id', 'user_id', 'vehicle_type', 'vehicle_number', 'verification_status'])
                ->map(fn (DeliveryPartnerProfile $p) => ['id' => $p->id, 'label' => $p->user?->name ?? "Rider #{$p->id}", 'detail' => trim(($p->vehicle_type ?? 'Vehicle').' '.($p->vehicle_number ?? '')).' · '.ucfirst($p->verification_status)]);
        }

        return response()->json(['data' => $rows->values()]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'restaurant_profile_id' => ['nullable', 'integer', 'exists:restaurant_profiles,id', 'required_without:delivery_partner_id'],
            'delivery_partner_id' => ['nullable', 'integer', 'exists:delivery_partner_profiles,id', 'required_without:restaurant_profile_id'],
            'settlement_type' => ['required', 'string', Rule::in($this->settlementTypes())],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date', 'after_or_equal:period_start'],
            'financial_transaction_ids' => ['nullable', 'array'],
            'financial_transaction_ids.*' => ['integer', 'distinct', 'exists:financial_transactions,id'],
        ]);

        $hasRestaurant = ! empty($validated['restaurant_profile_id']);
        $hasPartner = ! empty($validated['delivery_partner_id']);

        if ($hasRestaurant && $hasPartner) {
            return response()->json([
                'message' => 'Specify exactly one recipient per settlement.',
            ], 422);
        }

        $type = $validated['settlement_type'];
        $isRestaurantPayout = $type === Settlement::TYPE_RESTAURANT_PAYOUT;

        if ($isRestaurantPayout && ! $hasRestaurant) {
            return response()->json([
                'message' => 'restaurant_payout settlements require a restaurant_profile_id.',
            ], 422);
        }

        if (! $isRestaurantPayout && ! $hasPartner) {
            return response()->json([
                'message' => "{$type} settlements require a delivery_partner_id.",
            ], 422);
        }

        $transactionIds = array_values(array_map('intval', $validated['financial_transaction_ids'] ?? []));

        $result = DB::transaction(function () use ($request, $validated, $transactionIds, $isRestaurantPayout) {
            $restaurant = $isRestaurantPayout
                ? RestaurantProfile::query()->findOrFail($validated['restaurant_profile_id'])
                : null;

            $partner = ! $isRestaurantPayout
                ? DeliveryPartnerProfile::query()->findOrFail($validated['delivery_partner_id'])
                : null;

            if ($transactionIds !== []) {
                $transactions = FinancialTransaction::query()
                    ->whereIn('id', $transactionIds)
                    ->lockForUpdate()
                    ->get();

                $validationError = $this->validateTransactions(
                    $transactions,
                    $transactionIds,
                    $validated['settlement_type'],
                    $restaurant,
                    $partner,
                    (float) $validated['amount'],
                    null
                );

                if ($validationError !== null) {
                    return ['error' => $validationError, 'status' => 422];
                }
            }

            $settlement = Settlement::create([
                'restaurant_profile_id' => $validated['restaurant_profile_id'] ?? null,
                'delivery_partner_id' => $validated['delivery_partner_id'] ?? null,
                'settlement_type' => $validated['settlement_type'],
                'amount' => $validated['amount'],
                'status' => Settlement::STATUS_PENDING,
                'reference' => 'STL-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                'period_start' => $validated['period_start'] ?? null,
                'period_end' => $validated['period_end'] ?? null,
            ]);

            if ($transactionIds !== []) {
                $settlement->transactions()->syncWithoutDetaching($transactionIds);
            }

            $settlement->load('transactions');

            $this->audit->record(
                $request,
                'settlement.created',
                'settlements',
                $settlement,
                null,
                [
                    'settlement_type' => $settlement->settlement_type,
                    'amount' => $settlement->amount,
                    'status' => $settlement->status,
                    'restaurant_profile_id' => $settlement->restaurant_profile_id,
                    'delivery_partner_id' => $settlement->delivery_partner_id,
                    'financial_transaction_ids' => $this->transactionIds($settlement->transactions),
                ]
            );

            return ['data' => $settlement];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], $result['status']);
        }

        return response()->json([
            'data' => $result['data'],
            'meta' => $this->limitationMeta($result['data']->transactions->isNotEmpty()),
        ], 201);
    }

    public function approvedPayoutAccounts(Settlement $settlement): JsonResponse
    {
        $ownerType = $settlement->settlement_type === Settlement::TYPE_RESTAURANT_PAYOUT
            ? RestaurantProfile::class
            : DeliveryPartnerProfile::class;
        $ownerId = $settlement->settlement_type === Settlement::TYPE_RESTAURANT_PAYOUT
            ? $settlement->restaurant_profile_id
            : $settlement->delivery_partner_id;

        if (! $ownerId) {
            return response()->json(['data' => []]);
        }

        $accounts = PayoutAccount::query()
            ->with('paymentMethod')
            ->where('owner_type', $ownerType)
            ->where('owner_id', $ownerId)
            ->where('verification_status', PayoutAccount::STATUS_APPROVED)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->latest('id')
            ->get()
            ->map(fn (PayoutAccount $account): array => [
                'id' => $account->id,
                'provider_name' => $account->paymentMethod?->name,
                'provider_code' => $account->paymentMethod?->code,
                'account_holder_name' => $account->account_holder_name,
                'masked_receiving_number' => $account->maskedReceivingPhone() ?? $account->maskedBankAccountNumber(),
                'is_default' => $account->is_default,
                'has_qr' => filled($account->qr_image_path),
                'qr_url' => filled($account->qr_image_path) ? route('admin.payout-accounts.qr', $account) : null,
            ]);

        return response()->json(['data' => $accounts]);
    }

    public function transferReceipt(Settlement $settlement): StreamedResponse
    {
        abort_if(blank($settlement->transfer_receipt_path) || ! Storage::disk('local')->exists($settlement->transfer_receipt_path), 404);

        return Storage::disk('local')->response($settlement->transfer_receipt_path);
    }

    public function process(Request $request, Settlement $settlement): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in([Settlement::STATUS_PROCESSED, Settlement::STATUS_CANCELLED])],
            'receipt' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'financial_transaction_ids' => ['nullable', 'array'],
            'financial_transaction_ids.*' => ['integer', 'distinct', 'exists:financial_transactions,id'],
            'payout_account_id' => ['nullable', 'integer', 'exists:payout_accounts,id'],
            'external_transaction_reference' => ['nullable', 'string', 'max:150'],
            'transfer_receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ]);

        $providedTransactionIds = array_values(array_map('intval', $validated['financial_transaction_ids'] ?? []));
        $newStatus = $validated['status'];

        if ($newStatus === Settlement::STATUS_CANCELLED && $providedTransactionIds !== []) {
            return response()->json([
                'message' => 'Financial transactions cannot be attached while cancelling a settlement.',
            ], 422);
        }
        $uploadedReceipt = $request->file('transfer_receipt') ?? $request->file('receipt');
        $receiptPath = $uploadedReceipt
            ? $uploadedReceipt->store('settlement-receipts/'.$settlement->id, 'local')
            : null;

        $result = DB::transaction(function () use ($request, $settlement, $newStatus, $providedTransactionIds, $validated, $receiptPath) {
            $locked = Settlement::query()
                ->whereKey($settlement->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isPending()) {
                return [
                    'error' => 'Settlement has already reached a terminal status and cannot be processed again.',
                    'status' => 422,
                ];
            }

            $locked->load(['restaurantProfile', 'deliveryPartner', 'transactions']);
            $oldStatus = $locked->status;
            $oldTransactionIds = $this->transactionIds($locked->transactions);

            if ($newStatus === Settlement::STATUS_CANCELLED) {
                $locked->transactions()->detach();
                $locked->forceFill([
                    'status' => Settlement::STATUS_CANCELLED,
                    'processed_by' => $request->user()->id,
                    'processed_at' => null,
                ])->save();

                $this->audit->record(
                    $request,
                    'settlement.cancelled',
                    'settlements',
                    $locked,
                    ['status' => $oldStatus, 'financial_transaction_ids' => $oldTransactionIds],
                    ['status' => Settlement::STATUS_CANCELLED, 'financial_transaction_ids' => []]
                );

                return [
                    'data' => $locked->refresh()->load(['restaurantProfile:id,name', 'deliveryPartner:id,user_id,vehicle_type', 'transactions']),
                    'ledger_reconciled' => false,
                ];
            }

            $allTransactionIds = array_values(array_unique(array_merge($oldTransactionIds, $providedTransactionIds)));

            if ($allTransactionIds !== []) {
                $transactions = FinancialTransaction::query()
                    ->whereIn('id', $allTransactionIds)
                    ->lockForUpdate()
                    ->get();

                $validationError = $this->validateTransactions(
                    $transactions,
                    $allTransactionIds,
                    $locked->settlement_type,
                    $locked->restaurantProfile,
                    $locked->deliveryPartner,
                    (float) $locked->amount,
                    $locked->id
                );

                if ($validationError !== null) {
                    return ['error' => $validationError, 'status' => 422];
                }

                $locked->transactions()->syncWithoutDetaching($allTransactionIds);
            }

            $payoutAccount = null;
            if (! empty($validated['payout_account_id'])) {
                $payoutAccount = PayoutAccount::query()
                    ->with('paymentMethod')
                    ->whereKey((int) $validated['payout_account_id'])
                    ->lockForUpdate()
                    ->first();

                $expectedOwnerType = $locked->settlement_type === Settlement::TYPE_RESTAURANT_PAYOUT
                    ? RestaurantProfile::class
                    : DeliveryPartnerProfile::class;
                $expectedOwnerId = $locked->settlement_type === Settlement::TYPE_RESTAURANT_PAYOUT
                    ? $locked->restaurant_profile_id
                    : $locked->delivery_partner_id;

                if (! $payoutAccount || $payoutAccount->owner_type !== $expectedOwnerType || (int) $payoutAccount->owner_id !== (int) $expectedOwnerId) {
                    return ['error' => 'Selected payout account does not belong to this settlement recipient.', 'status' => 422];
                }

                if (! $payoutAccount->isApprovedAndActive()) {
                    return ['error' => 'Selected payout account must be approved and active before processing payout.', 'status' => 422];
                }
            }

            $locked->forceFill([
                'status' => Settlement::STATUS_PROCESSED,
                'payout_account_id' => $payoutAccount?->id,
                'payout_account_snapshot' => $payoutAccount?->toSettlementSnapshot(),
                'external_transaction_reference' => $validated['external_transaction_reference'] ?? $locked->external_transaction_reference,
                'transfer_receipt_path' => $receiptPath ?? $locked->transfer_receipt_path,
                'processed_by' => $request->user()->id,
                'processed_at' => now(),
                'receipt_path' => $receiptPath ?? $locked->receipt_path,
                'receipt_original_name' => $uploadedReceipt?->getClientOriginalName() ?? $locked->receipt_original_name,
            ])->save();

            $this->recordSettlementPayoutLedger($locked, $request->user()->id);

            $locked->load('transactions');

            $this->audit->record(
                $request,
                'settlement.processed',
                'settlements',
                $locked,
                ['status' => $oldStatus, 'financial_transaction_ids' => $oldTransactionIds],
                [
                    'status' => Settlement::STATUS_PROCESSED,
                    'financial_transaction_ids' => $this->transactionIds($locked->transactions),
                    'ledger_reconciled' => $locked->transactions->isNotEmpty(),
                ]
            );

            return [
                'data' => $locked->refresh()->load(['restaurantProfile:id,name', 'deliveryPartner:id,user_id,vehicle_type', 'transactions']),
                'ledger_reconciled' => $locked->transactions->isNotEmpty(),
            ];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], $result['status']);
        }

        return response()->json([
            'data' => $result['data'],
            'meta' => $this->limitationMeta($result['ledger_reconciled']),
        ]);
    }

    public function uploadReceipt(Request $request, Settlement $settlement): JsonResponse
    {
        $request->validate(['receipt' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240']]);
        abort_unless($settlement->settlement_type === Settlement::TYPE_BIKER_PAYOUT && $settlement->status === Settlement::STATUS_PROCESSED, 422, 'Receipt can only be attached to a processed rider payout.');
        $path = $request->file('receipt')->store('settlement-receipts', 'local');
        if ($settlement->receipt_path) Storage::disk('local')->delete($settlement->receipt_path);
        $settlement->forceFill(['receipt_path' => $path, 'receipt_original_name' => $request->file('receipt')->getClientOriginalName()])->save();
        $this->audit->record($request, 'settlement.receipt_uploaded', 'settlements', $settlement, null, ['receipt_original_name' => $settlement->receipt_original_name]);
        return response()->json(['data' => ['receipt_available' => true]]);
    }

    public function generateWeeklyRestaurants(
        Request $request,
        SettlementGenerationService $generator
    ): JsonResponse {
        $validated = $request->validate([
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date', 'after_or_equal:period_start'],
        ]);

        $start = isset($validated['period_start']) ? CarbonImmutable::parse($validated['period_start'])->startOfDay() : null;
        $end = isset($validated['period_end']) ? CarbonImmutable::parse($validated['period_end'])->endOfDay() : null;

        $created = $generator->generateWeeklyRestaurantSettlements($start, $end);

        return response()->json([
            'data' => $created,
            'count' => $created->count(),
        ], 201);
    }

    public function generateMonthlyRiders(
        Request $request,
        SettlementGenerationService $generator
    ): JsonResponse {
        $validated = $request->validate([
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date', 'after_or_equal:period_start'],
        ]);

        $start = isset($validated['period_start']) ? CarbonImmutable::parse($validated['period_start'])->startOfDay() : null;
        $end = isset($validated['period_end']) ? CarbonImmutable::parse($validated['period_end'])->endOfDay() : null;

        $created = $generator->generateMonthlyRiderPayouts($start, $end);

        return response()->json([
            'data' => $created,
            'count' => $created->count(),
        ], 201);
    }

    private function recordSettlementPayoutLedger(Settlement $settlement, int $actorId): void
    {
        $amount = round((float) $settlement->amount, 2);
        if ($amount <= 0) {
            return;
        }

        $ledger = app(FinancialLedgerService::class);
        $riderUserId = $settlement->deliveryPartner?->user_id;

        $lines = match ($settlement->settlement_type) {
            Settlement::TYPE_RESTAURANT_PAYOUT => [
                ['account_code' => '2100', 'account_name' => 'Restaurant Payable', 'debit' => $amount, 'memo' => 'Restaurant payout '.$settlement->reference],
                ['account_code' => '1000', 'account_name' => 'Platform Cash / Bank', 'credit' => $amount, 'memo' => 'Disbursed '.$settlement->reference],
            ],
            Settlement::TYPE_BIKER_PAYOUT => [
                ['account_code' => '2200', 'account_name' => 'Rider Payable', 'debit' => $amount, 'memo' => 'Monthly rider payout '.$settlement->reference],
                ['account_code' => '1000', 'account_name' => 'Platform Cash / Bank', 'credit' => $amount, 'memo' => 'Disbursed '.$settlement->reference],
            ],
            Settlement::TYPE_CASH_REMITTANCE => [
                ['account_code' => '1000', 'account_name' => 'Platform Cash / Bank', 'debit' => $amount, 'memo' => 'Cash remittance '.$settlement->reference],
                ['account_code' => '1020', 'account_name' => 'Rider COD Cash Held', 'credit' => $amount, 'memo' => 'Cleared '.$settlement->reference],
            ],
            default => [],
        };

        $txType = $settlement->settlement_type === Settlement::TYPE_CASH_REMITTANCE
            ? FinancialTransaction::TYPE_COD_REMITTANCE
            : FinancialTransaction::TYPE_SETTLEMENT_PAYOUT;

        $ledger->record([
            'user_id' => $riderUserId,
            'rider_id' => $riderUserId,
            'restaurant_profile_id' => $settlement->restaurant_profile_id,
            'transaction_type' => $txType,
            'amount' => $amount,
            'reference' => 'PAYOUT-'.$settlement->reference,
            'idempotency_key' => 'settlement:'.$settlement->id.':payout',
            'source_type' => Settlement::class,
            'source_id' => $settlement->id,
            'description' => 'Processed settlement '.$settlement->reference,
            'created_by' => $actorId,
        ], $lines);
    }

    /**
     * @param  Collection<int, FinancialTransaction>  $transactions
     * @param  list<int>  $requestedIds
     */
    private function validateTransactions(
        Collection $transactions,
        array $requestedIds,
        string $settlementType,
        ?RestaurantProfile $restaurant,
        ?DeliveryPartnerProfile $partner,
        float $settlementAmount,
        ?int $currentSettlementId
    ): ?string {
        if ($transactions->count() !== count($requestedIds)) {
            return 'One or more selected financial transactions could not be found.';
        }

        $linkedElsewhere = DB::table('settlement_transactions')
            ->whereIn('financial_transaction_id', $requestedIds)
            ->when($currentSettlementId !== null, fn ($query) => $query->where('settlement_id', '!=', $currentSettlementId))
            ->pluck('financial_transaction_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($linkedElsewhere !== []) {
            return 'One or more selected financial transactions are already linked to another settlement.';
        }

        foreach ($transactions as $transaction) {
            if (! $this->transactionMatchesRecipient($transaction, $settlementType, $restaurant, $partner)) {
                return 'One or more selected financial transactions do not match the settlement recipient or type.';
            }
        }

        $transactionTotal = round($transactions->sum(fn (FinancialTransaction $transaction) => (float) $transaction->amount), 2);

        if (abs($transactionTotal - round($settlementAmount, 2)) > 0.001) {
            return "Selected financial transactions total {$transactionTotal}, which does not match the settlement amount of {$settlementAmount}.";
        }

        return null;
    }

    private function transactionMatchesRecipient(
        FinancialTransaction $transaction,
        string $settlementType,
        ?RestaurantProfile $restaurant,
        ?DeliveryPartnerProfile $partner
    ): bool {
        if ($settlementType === Settlement::TYPE_RESTAURANT_PAYOUT) {
            if (! $restaurant) {
                return false;
            }

            if ($transaction->restaurant_profile_id !== null) {
                return (int) $transaction->restaurant_profile_id === (int) $restaurant->id;
            }

            return $transaction->user_id !== null && (int) $transaction->user_id === (int) $restaurant->user_id;
        }

        if (! $partner) {
            return false;
        }

        return $transaction->user_id !== null && (int) $transaction->user_id === (int) $partner->user_id;
    }

    /**
     * @return list<string>
     */
    private function settlementTypes(): array
    {
        return [
            Settlement::TYPE_RESTAURANT_PAYOUT,
            Settlement::TYPE_BIKER_PAYOUT,
            Settlement::TYPE_CASH_REMITTANCE,
        ];
    }

    /**
     * @param  Collection<int, FinancialTransaction>  $transactions
     * @return list<int>
     */
    private function transactionIds(Collection $transactions): array
    {
        return $transactions
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function limitationMeta(bool $ledgerReconciled): array
    {
        return [
            'payout_execution' => 'manual',
            'ledger_reconciled' => $ledgerReconciled,
            'note' => $ledgerReconciled
                ? 'Settlement status is a bookkeeping record. This API does not execute an external payout; reconcile the recorded payout reference separately.'
                : 'No financial transactions are linked to this settlement. This API does not execute an external payout; ledger reconciliation is incomplete.',
        ];
    }
}
