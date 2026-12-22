<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryPartnerProfile;
use App\Models\RestaurantProfile;
use App\Models\Settlement;
use App\Models\SettlementSetting;
use App\Services\AuditLogService;
use App\Services\Finance\PayoutExecutionService;
use App\Services\Finance\SettlementCalculationService;
use App\Services\Finance\SettlementCycleService;
use App\Services\Finance\SettlementPolicyService;
use App\Services\Finance\SettlementReconciliationService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class SettlementManagementController extends Controller
{
    public function __construct(
        private readonly SettlementPolicyService $policy,
        private readonly SettlementCalculationService $calculator,
        private readonly SettlementCycleService $cycles,
        private readonly PayoutExecutionService $execution,
        private readonly SettlementReconciliationService $reconciliation,
        private readonly AuditLogService $audit,
    ) {}

    public function settings(Request $request): JsonResponse
    {
        $this->policy->ensureDefaultsExist();

        return response()->json([
            'data' => SettlementSetting::query()->orderBy('recipient_type')->orderBy('id')->get(),
        ]);
    }

    public function updateSetting(Request $request, SettlementSetting $setting): JsonResponse
    {
        $validated = $request->validate([
            'minimum_amount' => ['sometimes', 'required', 'numeric', 'min:0', 'max:9999999999.99'],
            'cutoff_time' => ['sometimes', 'required', 'date_format:H:i:s'],
            'timezone' => ['sometimes', 'required', 'timezone:all'],
            'is_enabled' => ['sometimes', 'boolean'],
            'requires_approval' => ['sometimes', 'boolean'],
            'allow_recipient_selection' => ['sometimes', 'boolean'],
            'allow_below_threshold_manual' => ['sometimes', 'boolean'],
        ]);

        $old = $setting->only(array_keys($validated));
        $setting->forceFill($validated)->save();

        $this->audit->record($request, 'settlement.setting.updated', 'settlements', $setting, $old, $validated);

        return response()->json(['data' => $setting->refresh()]);
    }

    public function preview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'recipient_type' => ['required', Rule::in([SettlementSetting::RECIPIENT_RESTAURANT, SettlementSetting::RECIPIENT_BIKER])],
            'recipient_id' => ['required', 'integer', 'min:1'],
            'frequency' => ['nullable', 'string'],
        ]);

        if ($validated['recipient_type'] === SettlementSetting::RECIPIENT_RESTAURANT) {
            $restaurant = RestaurantProfile::query()->findOrFail($validated['recipient_id']);
            $calc = $this->calculator->calculateForRestaurant($restaurant);
            $pref = $this->policy->getOrCreatePreference(SettlementSetting::RECIPIENT_RESTAURANT, $restaurant->id);
            $freq = $validated['frequency'] ?? $pref->effectiveFrequencyAt();
            $setting = $this->policy->getSetting(SettlementSetting::RECIPIENT_RESTAURANT, $freq);

            return response()->json([
                'data' => [
                    'recipient_type' => 'restaurant',
                    'recipient_name' => $restaurant->name,
                    'frequency' => $freq,
                    'minimum_amount' => (float) $setting->minimum_amount,
                    'meets_threshold' => (float) $calc['net_payable'] >= (float) $setting->minimum_amount,
                    'gross_amount' => (float) $calc['gross_amount'],
                    'deductions_amount' => (float) $calc['deductions_amount'],
                    'adjustments_amount' => (float) $calc['adjustments_amount'],
                    'net_payable' => (float) $calc['net_payable'],
                    'transaction_count' => $calc['transaction_count'],
                ],
            ]);
        }

        $partner = DeliveryPartnerProfile::query()->with('user:id,name')->findOrFail($validated['recipient_id']);
        $calc = $this->calculator->calculateForBiker($partner);
        $pref = $this->policy->getOrCreatePreference(SettlementSetting::RECIPIENT_BIKER, $partner->id);
        $freq = $validated['frequency'] ?? $pref->effectiveFrequencyAt();
        $setting = $this->policy->getSetting(SettlementSetting::RECIPIENT_BIKER, $freq);

        return response()->json([
            'data' => [
                'recipient_type' => 'delivery_partner',
                'recipient_name' => $partner->user?->name ?? "Rider #{$partner->id}",
                'frequency' => $freq,
                'minimum_amount' => (float) $setting->minimum_amount,
                'meets_threshold' => ! $calc['cod_blocked'] && (float) $calc['net_payable'] >= (float) $setting->minimum_amount,
                'cod_blocked' => $calc['cod_blocked'],
                'unremitted_cod_amount' => (float) $calc['unremitted_cod_amount'],
                'gross_amount' => (float) $calc['gross_amount'],
                'deductions_amount' => (float) $calc['deductions_amount'],
                'adjustments_amount' => (float) $calc['adjustments_amount'],
                'net_payable' => (float) $calc['net_payable'],
                'transaction_count' => $calc['transaction_count'],
            ],
        ]);
    }

    public function generateCycle(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'recipient_type' => ['required', Rule::in([SettlementSetting::RECIPIENT_RESTAURANT, SettlementSetting::RECIPIENT_BIKER])],
            'frequency' => ['required', 'string'],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date', 'after_or_equal:period_start'],
            'cycle_key' => ['nullable', 'string', 'max:64'],
        ]);

        if (! in_array($validated['frequency'], SettlementSetting::allowedFrequenciesFor($validated['recipient_type']), true)) {
            return response()->json(['message' => 'Selected frequency is not allowed for this recipient type.'], 422);
        }

        $start = isset($validated['period_start']) ? CarbonImmutable::parse($validated['period_start'])->startOfDay() : null;
        $end = isset($validated['period_end']) ? CarbonImmutable::parse($validated['period_end'])->endOfDay() : null;

        $created = $validated['recipient_type'] === SettlementSetting::RECIPIENT_RESTAURANT
            ? $this->cycles->generateRestaurantCycle($validated['frequency'], $start, $end, $validated['cycle_key'] ?? null, $request->user()->id)
            : $this->cycles->generateBikerCycle($validated['frequency'], $start, $end, $validated['cycle_key'] ?? null, $request->user()->id);

        return response()->json(['data' => $created, 'count' => $created->count()], 201);
    }

    public function approve(Request $request, Settlement $settlement): JsonResponse
    {
        try {
            $updated = $this->execution->approve($settlement, $request->user(), $request);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $updated]);
    }

    public function startProcessing(Request $request, Settlement $settlement): JsonResponse
    {
        $validated = $request->validate([
            'payout_account_id' => ['required', 'integer', 'exists:payout_accounts,id'],
        ]);

        try {
            $exec = $this->execution->startProcessing($settlement, (int) $validated['payout_account_id'], $request->user(), $request);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $exec]);
    }

    public function confirmPaid(Request $request, Settlement $settlement): JsonResponse
    {
        $validated = $request->validate([
            'payout_account_id' => ['required', 'integer', 'exists:payout_accounts,id'],
            'external_transaction_reference' => ['required', 'string', 'max:150', Rule::unique('payout_executions', 'external_transaction_reference')],
            'transfer_receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ]);

        try {
            $updated = $this->execution->confirmPaid(
                $settlement,
                (int) $validated['payout_account_id'],
                $validated['external_transaction_reference'],
                $request->file('transfer_receipt'),
                $request->user(),
                $request
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $updated]);
    }

    public function markFailed(Request $request, Settlement $settlement): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        try {
            $updated = $this->execution->markFailed($settlement, $validated['reason'], $request->user(), $request);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $updated]);
    }

    public function reconciliation(): JsonResponse
    {
        return response()->json(['data' => $this->reconciliation->audit()]);
    }
}
