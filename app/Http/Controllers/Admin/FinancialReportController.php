<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FinancialTransaction;
use App\Models\RestaurantProfile;
use App\Services\AuditLogService;
use App\Services\Export\ExcelExportService;
use App\Services\Finance\FinancialReconciliationService;
use App\Services\Finance\FinancialReportingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FinancialReportController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit
    ) {}

    public function summary(Request $request, FinancialReportingService $reporting): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = isset($validated['from']) ? CarbonImmutable::parse($validated['from'])->startOfDay() : null;
        $to = isset($validated['to']) ? CarbonImmutable::parse($validated['to'])->endOfDay() : null;

        return response()->json([
            'data' => $reporting->platformSummary($from, $to),
            'trial_balance' => $reporting->trialBalance(),
            'categories' => FinancialTransaction::categoryLabels(),
        ]);
    }

    public function ledger(Request $request): JsonResponse
    {
        $query = $this->buildLedgerQuery($request);

        return response()->json([
            'data' => $query->paginate(25),
        ]);
    }

    public function exportSummary(
        Request $request,
        FinancialReportingService $reporting,
        ExcelExportService $excel
    ): BinaryFileResponse {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = isset($validated['from']) ? CarbonImmutable::parse($validated['from'])->startOfDay() : null;
        $to = isset($validated['to']) ? CarbonImmutable::parse($validated['to'])->endOfDay() : null;

        $summary = $reporting->platformSummary($from, $to);
        $trialBalance = $reporting->trialBalance();

        $categoryRows = [];
        foreach ($summary['income_breakdown']['categories'] ?? [] as $cat) {
            $categoryRows[] = [
                $cat['label'],
                ucfirst(str_replace('_', ' ', (string) $cat['nature'])),
                (float) $cat['amount'],
                'MMK',
                $cat['description'],
            ];
        }
        $categoryRows[] = ['Gross Platform Revenue', 'Subtotal', (float) ($summary['gross_platform_revenue'] ?? 0), 'MMK', 'Commission + Subscription + Delivery Margin + Growth'];
        $categoryRows[] = ['Net Platform Revenue', 'Net Total', (float) ($summary['net_platform_revenue'] ?? 0), 'MMK', 'Gross Platform Revenue minus Refunds & Platform Discounts'];
        $categoryRows[] = ['Net Tax Payable', 'Liability', (float) ($summary['net_tax_payable'] ?? 0), 'MMK', 'Tax Collected minus Tax Remitted & Tax Refunded'];

        $trialRows = [];
        foreach ($trialBalance['accounts'] ?? [] as $acct) {
            $trialRows[] = [
                $acct['account_code'],
                $acct['account_name'],
                (float) $acct['debit'],
                (float) $acct['credit'],
                (float) $acct['net_balance'],
            ];
        }

        return $excel->download('financial-summary-'.now()->format('Y-m-d').'.xlsx', [
            [
                'name' => 'Income Breakdown',
                'headers' => ['Category', 'Nature', 'Amount', 'Currency', 'Notes'],
                'rows' => $categoryRows,
            ],
            [
                'name' => 'Trial Balance',
                'headers' => ['Account Code', 'Account Name', 'Debit (MMK)', 'Credit (MMK)', 'Net Balance (MMK)'],
                'rows' => $trialRows,
            ],
        ]);
    }

    public function exportLedger(Request $request, ExcelExportService $excel): BinaryFileResponse
    {
        $rows = [];
        $this->buildLedgerQuery($request)
            ->limit(10000)
            ->get()
            ->each(function (FinancialTransaction $tx) use (&$rows): void {
                $rows[] = [
                    $tx->reference ?: '#'.$tx->id,
                    $tx->category_label,
                    ucfirst(str_replace('_', ' ', (string) $tx->transaction_type)),
                    ucfirst((string) $tx->status),
                    (float) $tx->amount,
                    $tx->currency ?: 'MMK',
                    $tx->order_id,
                    $tx->restaurant_profile_id,
                    $tx->rider_id,
                    $tx->description,
                    $tx->posted_at ?? $tx->created_at,
                ];
            });

        return $excel->download('financial-ledger-'.now()->format('Y-m-d').'.xlsx', [
            [
                'name' => 'Financial Ledger',
                'headers' => [
                    'Reference',
                    'Category',
                    'Transaction Type',
                    'Status',
                    'Amount',
                    'Currency',
                    'Order ID',
                    'Restaurant ID',
                    'Rider ID',
                    'Description',
                    'Posted At',
                ],
                'rows' => $rows,
            ],
        ]);
    }

    private function buildLedgerQuery(Request $request)
    {
        $query = FinancialTransaction::query()
            ->with(['journalEntry.lines'])
            ->latest('id');

        if ($request->filled('category')) {
            $query->category($request->string('category')->toString());
        }

        if ($request->filled('transaction_type')) {
            $query->where('transaction_type', $request->string('transaction_type')->toString());
        }

        if ($request->filled('restaurant_profile_id')) {
            $query->where('restaurant_profile_id', (int) $request->input('restaurant_profile_id'));
        }

        if ($request->filled('rider_id')) {
            $query->where('rider_id', (int) $request->input('rider_id'));
        }

        if ($request->filled('from')) {
            $query->where('posted_at', '>=', CarbonImmutable::parse($request->string('from')->toString())->startOfDay());
        }

        if ($request->filled('to')) {
            $query->where('posted_at', '<=', CarbonImmutable::parse($request->string('to')->toString())->endOfDay());
        }

        return $query;
    }

    public function reconciliation(Request $request, FinancialReconciliationService $reconciliation): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = isset($validated['from']) ? CarbonImmutable::parse($validated['from'])->startOfDay() : null;
        $to = isset($validated['to']) ? CarbonImmutable::parse($validated['to'])->endOfDay() : null;

        return response()->json([
            'data' => $reconciliation->reconcile($from, $to),
        ]);
    }

    public function updateCommissionOverride(Request $request, RestaurantProfile $restaurant): JsonResponse
    {
        $validated = $request->validate([
            'commission_rate_override' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $old = $restaurant->only([
            'commission_rate_override',
            'commission_override_approved_by',
            'commission_override_approved_at',
        ]);

        $override = $validated['commission_rate_override'];

        $restaurant->forceFill([
            'commission_rate_override' => $override,
            'commission_override_approved_by' => $override !== null ? $request->user()->id : null,
            'commission_override_approved_at' => $override !== null ? now() : null,
        ])->save();

        $this->audit->record(
            $request,
            'restaurant.commission_override.updated',
            'restaurant_profiles',
            $restaurant,
            $old,
            $restaurant->only([
                'commission_rate_override',
                'commission_override_approved_by',
                'commission_override_approved_at',
            ])
        );

        return response()->json(['data' => $restaurant->refresh()]);
    }
}
