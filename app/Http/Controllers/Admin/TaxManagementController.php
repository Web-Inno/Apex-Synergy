<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TaxRule;
use App\Models\TaxRuleScope;
use App\Services\AuditLogService;
use App\Services\Export\ExcelExportService;
use App\Services\Finance\FinancialReconciliationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TaxManagementController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => TaxRule::query()->with('scopes')->orderBy('priority')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:60', 'unique:tax_rules,code'],
            'tax_type' => ['required', 'string', Rule::in(['commercial_tax', 'vat', 'service_tax'])],
            'rate_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'jurisdiction' => ['nullable', 'string', 'max:100'],
            'is_inclusive' => ['boolean'],
            'collection_responsibility' => ['nullable', 'string', Rule::in(['platform', 'restaurant'])],
            'registration_number' => ['nullable', 'string', 'max:100'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'is_active' => ['boolean'],
            'priority' => ['nullable', 'integer', 'min:1'],
            'scopes' => ['required', 'array', 'min:1'],
            'scopes.*.transaction_type' => ['required', 'string', Rule::in([
                TaxRuleScope::TX_FOOD_SALES,
                TaxRuleScope::TX_DELIVERY_FEES,
                TaxRuleScope::TX_SERVICE_FEES,
                TaxRuleScope::TX_RESTAURANT_COMMISSIONS,
                TaxRuleScope::TX_SUBSCRIPTION_FEES,
                TaxRuleScope::TX_ADVERTISEMENT_FEES,
                TaxRuleScope::TX_SPONSORSHIP_FEES,
            ])],
            'scopes.*.is_taxable' => ['boolean'],
            'scopes.*.taxable_base_mode' => ['nullable', 'string', Rule::in(['after_discount', 'before_discount'])],
        ]);

        $rule = DB::transaction(function () use ($request, $validated): TaxRule {
            $rule = TaxRule::create([
                'name' => $validated['name'],
                'code' => Str::upper($validated['code'] ?? Str::slug($validated['name'], '_').'_'.Str::random(4)),
                'tax_type' => $validated['tax_type'],
                'rate_percent' => $validated['rate_percent'],
                'jurisdiction' => $validated['jurisdiction'] ?? 'MM',
                'is_inclusive' => $validated['is_inclusive'] ?? false,
                'collection_responsibility' => $validated['collection_responsibility'] ?? 'platform',
                'registration_number' => $validated['registration_number'] ?? null,
                'starts_at' => $validated['starts_at'] ?? null,
                'ends_at' => $validated['ends_at'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
                'priority' => $validated['priority'] ?? 100,
                'created_by' => $request->user()->id,
            ]);

            foreach ($validated['scopes'] as $scope) {
                TaxRuleScope::create([
                    'tax_rule_id' => $rule->id,
                    'transaction_type' => $scope['transaction_type'],
                    'is_taxable' => $scope['is_taxable'] ?? true,
                    'taxable_base_mode' => $scope['taxable_base_mode'] ?? 'after_discount',
                ]);
            }

            return $rule->load('scopes');
        });

        $this->audit->record($request, 'tax_rule.created', 'tax_rules', $rule, null, $rule->toArray());

        return response()->json(['data' => $rule], 201);
    }

    public function update(Request $request, TaxRule $taxRule): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'rate_percent' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'is_inclusive' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
            'priority' => ['sometimes', 'integer', 'min:1'],
        ]);

        $old = $taxRule->toArray();
        $taxRule->update($validated);

        $this->audit->record($request, 'tax_rule.updated', 'tax_rules', $taxRule, $old, $taxRule->refresh()->toArray());

        return response()->json(['data' => $taxRule->load('scopes')]);
    }

    public function summary(FinancialReconciliationService $reconciliation): JsonResponse
    {
        return response()->json([
            'data' => $reconciliation->taxSummary(),
        ]);
    }

    public function remit(Request $request, FinancialReconciliationService $reconciliation): JsonResponse
    {
        $validated = $request->validate([
            'tax_liability_ids' => ['required', 'array', 'min:1'],
            'tax_liability_ids.*' => ['integer', 'distinct', 'exists:tax_liabilities,id'],
            'jurisdiction' => ['nullable', 'string', 'max:100'],
            'payment_method' => ['nullable', 'string', 'max:30'],
            'payment_reference' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $remittance = $reconciliation->remitLiabilities(
                $validated['tax_liability_ids'],
                $validated['jurisdiction'] ?? 'MM',
                $request->user()->id,
                $validated['payment_method'] ?? null,
                $validated['payment_reference'] ?? null,
                $validated['notes'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $this->audit->record($request, 'tax_remittance.created', 'tax_remittances', $remittance, null, $remittance->only(['id', 'reference', 'total_amount', 'jurisdiction']));

        return response()->json(['data' => $remittance], 201);
    }

    public function export(FinancialReconciliationService $reconciliation, ExcelExportService $excel): BinaryFileResponse
    {
        $summary = $reconciliation->taxSummary();
        $ruleRows = [];
        TaxRule::query()->with('scopes')->orderBy('priority')->orderBy('id')->get()->each(function (TaxRule $rule) use (&$ruleRows): void {
            $ruleRows[] = [
                $rule->code,
                $rule->name,
                ucfirst(str_replace('_', ' ', (string) $rule->tax_type)),
                (float) $rule->rate_percent,
                $rule->is_inclusive ? 'Inclusive' : 'Exclusive',
                ucfirst((string) $rule->collection_responsibility),
                $rule->jurisdiction,
                $rule->is_active ? 'Active' : 'Inactive',
                $rule->starts_at?->format('Y-m-d'),
                $rule->ends_at?->format('Y-m-d'),
            ];
        });

        $summaryRows = [
            ['Total Tax Collected', (float) ($summary['total_collected'] ?? 0)],
            ['Total Tax Remitted', (float) ($summary['total_remitted'] ?? 0)],
            ['Pending Tax Liability', (float) ($summary['pending_liability'] ?? 0)],
        ];

        return $excel->download('tax-report-'.now()->format('Y-m-d').'.xlsx', [
            [
                'name' => 'Tax Summary',
                'headers' => ['Metric', 'Amount (MMK)'],
                'rows' => $summaryRows,
            ],
            [
                'name' => 'Tax Rules',
                'headers' => ['Code', 'Name', 'Tax Type', 'Rate (%)', 'Mode', 'Responsibility', 'Jurisdiction', 'Status', 'Starts At', 'Ends At'],
                'rows' => $ruleRows,
            ],
        ]);
    }
}
