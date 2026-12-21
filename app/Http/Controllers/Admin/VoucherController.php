<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function index(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.vouchers.index');
        }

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

        $voucher = DB::transaction(function () use ($request, $validated) {
            $voucher = Voucher::create([
                ...$validated,
                'code' => strtoupper($validated['code']),
                'minimum_order_amount' => $validated['minimum_order_amount'] ?? 0,
                'per_user_limit' => $validated['per_user_limit'] ?? 1,
                'funded_by' => $validated['funded_by'] ?? 'platform',
                'starts_at' => $validated['starts_at'] ?? now(),
                'is_active' => $validated['is_active'] ?? true,
            ]);

            $this->audit->record(
                $request,
                'voucher.created',
                'vouchers',
                $voucher,
                null,
                $voucher->only(['code', 'name', 'discount_type', 'discount_value', 'is_active', 'usage_limit', 'expires_at'])
            );

            return $voucher;
        });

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

        DB::transaction(function () use ($request, $voucher, $validated): void {
            $old = $voucher->only(['name', 'is_active', 'usage_limit', 'expires_at']);

            $voucher->update($validated);

            $this->audit->record(
                $request,
                'voucher.updated',
                'vouchers',
                $voucher,
                $old,
                $voucher->only(['name', 'is_active', 'usage_limit', 'expires_at'])
            );
        });

        return response()->json(['data' => $voucher->refresh()]);
    }

    public function destroy(Request $request, Voucher $voucher): JsonResponse
    {
        DB::transaction(function () use ($request, $voucher): void {
            $old = ['is_active' => $voucher->is_active];

            $voucher->forceFill(['is_active' => false])->save();

            $this->audit->record(
                $request,
                'voucher.deactivated',
                'vouchers',
                $voucher,
                $old,
                ['is_active' => false]
            );
        });

        return response()->json(['message' => 'Voucher deactivated.']);
    }
}
