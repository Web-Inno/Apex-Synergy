<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FinancialTransaction;
use App\Models\RestaurantProfile;
use App\Services\AuditLogService;
use App\Services\Finance\FinancialReconciliationService;
use App\Services\Finance\FinancialReportingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
        ]);
    }

    public function ledger(Request $request): JsonResponse
    {
        $query = FinancialTransaction::query()
            ->with(['journalEntry.lines'])
            ->latest('id');

        if ($request->filled('transaction_type')) {
            $query->where('transaction_type', $request->string('transaction_type')->toString());
        }

        if ($request->filled('restaurant_profile_id')) {
            $query->where('restaurant_profile_id', (int) $request->input('restaurant_profile_id'));
        }

        if ($request->filled('rider_id')) {
            $query->where('rider_id', (int) $request->input('rider_id'));
        }

        return response()->json([
            'data' => $query->paginate(25),
        ]);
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
