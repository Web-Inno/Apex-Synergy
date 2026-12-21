<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Settlement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SettlementController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Settlement::query()->with(['restaurantProfile:id,name', 'deliveryPartner:id,vehicle_type'])->latest()->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'restaurant_profile_id' => ['nullable', 'integer', 'exists:restaurant_profiles,id', 'required_without:delivery_partner_id'],
            'delivery_partner_id' => ['nullable', 'integer', 'exists:delivery_partner_profiles,id', 'required_without:restaurant_profile_id'],
            'settlement_type' => ['required', 'string', Rule::in(['restaurant_payout', 'biker_payout', 'cash_remittance'])],
            'amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        if (! empty($validated['restaurant_profile_id']) && ! empty($validated['delivery_partner_id'])) {
            return response()->json([
                'message' => 'Specify exactly one recipient per settlement.',
            ], 422);
        }

        $settlement = Settlement::create([
            'restaurant_profile_id' => $validated['restaurant_profile_id'] ?? null,
            'delivery_partner_id' => $validated['delivery_partner_id'] ?? null,
            'settlement_type' => $validated['settlement_type'],
            'amount' => $validated['amount'],
            'status' => 'pending',
            'reference' => 'STL-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
        ]);

        return response()->json(['data' => $settlement], 201);
    }

    public function process(Request $request, Settlement $settlement): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['processed', 'cancelled'])],
        ]);

        $settlement->forceFill([
            'status' => $validated['status'],
            'processed_by' => $request->user()->id,
            'processed_at' => $validated['status'] === 'processed' ? now() : null,
        ])->save();

        return response()->json(['data' => $settlement->refresh()]);
    }
}
