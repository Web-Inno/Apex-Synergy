<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VoucherController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Voucher::query()->latest()->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'restaurant_profile_id' => ['nullable', 'integer', 'exists:restaurant_profiles,id'],
            'code' => ['required', 'string', 'max:50', 'unique:vouchers,code'],
            'name' => ['required', 'string', 'max:150'],
            'discount_type' => ['required', 'string', Rule::in(['fixed', 'percentage'])],
            'discount_value' => ['required', 'numeric', 'min:0.01'],
            'minimum_order_amount' => ['nullable', 'numeric', 'min:0'],
            'maximum_discount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_user_limit' => ['nullable', 'integer', 'min:1'],
            'funded_by' => ['nullable', 'string', Rule::in(['platform', 'restaurant'])],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:starts_at'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $voucher = Voucher::create([
            ...$validated,
            'code' => strtoupper($validated['code']),
            'minimum_order_amount' => $validated['minimum_order_amount'] ?? 0,
            'per_user_limit' => $validated['per_user_limit'] ?? 1,
            'funded_by' => $validated['funded_by'] ?? 'platform',
            'starts_at' => $validated['starts_at'] ?? now(),
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json(['data' => $voucher], 201);
    }

    public function update(Request $request, Voucher $voucher): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'is_active' => ['sometimes', 'boolean'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $voucher->update($validated);

        return response()->json(['data' => $voucher->refresh()]);
    }

    public function destroy(Voucher $voucher): JsonResponse
    {
        $voucher->forceFill(['is_active' => false])->save();

        return response()->json(['message' => 'Voucher deactivated.']);
    }
}
