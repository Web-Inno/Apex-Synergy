<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use App\Services\AuditLogService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function index(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.vouchers.index');
        }

        $query = Voucher::query()
            ->with(['restaurantProfile:id,name', 'campaign:id,name,code'])
            ->withCount([
                'usages as reserved_count' => fn ($q) => $q->where('status', VoucherUsage::STATUS_RESERVED),
                'usages as redeemed_count' => fn ($q) => $q->where('status', VoucherUsage::STATUS_REDEEMED),
                'usages as released_count' => fn ($q) => $q->where('status', VoucherUsage::STATUS_RELEASED),
            ])
            ->latest('id');

        if ($request->filled('q')) {
            $search = trim($request->string('q')->toString());
            $query->where(function ($sub) use ($search) {
                $sub->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('funded_by')) {
            $query->where('funded_by', $request->string('funded_by')->toString());
        }

        if ($request->filled('discount_type')) {
            $query->where('discount_type', $request->string('discount_type')->toString());
        }

        if ($request->has('is_active') && $request->input('is_active') !== '') {
            $query->where('is_active', filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->filled('promotional_campaign_id')) {
            $query->where('promotional_campaign_id', (int) $request->input('promotional_campaign_id'));
        }

        $perPage = min(100, max(1, (int) $request->input('per_page', 15)));
        $paginated = $query->paginate($perPage);

        $usageStats = VoucherUsage::query()
            ->selectRaw("
                SUM(CASE WHEN status = 'reserved' THEN 1 ELSE 0 END) as reserved_usages,
                SUM(CASE WHEN status = 'redeemed' THEN 1 ELSE 0 END) as redeemed_usages,
                SUM(CASE WHEN status = 'released' THEN 1 ELSE 0 END) as released_usages,
                COALESCE(SUM(CASE WHEN status = 'redeemed' THEN discount_amount ELSE 0 END), 0) as total_discount_issued,
                COALESCE(SUM(CASE WHEN status = 'redeemed' THEN platform_funded_amount ELSE 0 END), 0) as platform_funded_total,
                COALESCE(SUM(CASE WHEN status = 'redeemed' THEN restaurant_funded_amount ELSE 0 END), 0) as restaurant_funded_total,
                COALESCE(SUM(CASE WHEN status = 'redeemed' THEN sponsor_funded_amount ELSE 0 END), 0) as sponsor_funded_total
            ")
            ->first();

        return response()->json([
            'data' => $paginated->items(),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'last_page' => $paginated->lastPage(),
            ],
            'analytics' => [
                'total_vouchers' => Voucher::query()->count(),
                'active_vouchers' => Voucher::query()->where('is_active', true)->count(),
                'reserved_usages' => (int) ($usageStats->reserved_usages ?? 0),
                'redeemed_usages' => (int) ($usageStats->redeemed_usages ?? 0),
                'released_usages' => (int) ($usageStats->released_usages ?? 0),
                'total_discount_issued' => round((float) ($usageStats->total_discount_issued ?? 0), 2),
                'platform_funded_total' => round((float) ($usageStats->platform_funded_total ?? 0), 2),
                'restaurant_funded_total' => round((float) ($usageStats->restaurant_funded_total ?? 0), 2),
                'sponsor_funded_total' => round((float) ($usageStats->sponsor_funded_total ?? 0), 2),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if ($request->has('code')) {
            $request->merge([
                'code' => Str::upper(trim((string) $request->input('code'))),
            ]);
        }

        $fundedBy = $request->input('funded_by', 'platform');
        $discountType = $request->input('discount_type');

        $validated = $request->validate([
            'restaurant_profile_id' => [
                Rule::requiredIf(fn () => $fundedBy === 'restaurant'),
                'nullable',
                'integer',
                'exists:restaurant_profiles,id',
            ],
            'code' => ['required', 'string', 'max:50', 'unique:vouchers,code'],
            'name' => ['required', 'string', 'max:150'],
            'discount_type' => ['required', 'string', Rule::in(['fixed', 'percentage'])],
            'discount_value' => array_values(array_filter([
                'required',
                'numeric',
                'min:0.01',
                $discountType === 'percentage' ? 'max:100' : null,
            ])),
            'minimum_order_amount' => ['nullable', 'numeric', 'min:0'],
            'maximum_discount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_user_limit' => ['nullable', 'integer', 'min:1'],
            'funded_by' => ['nullable', 'string', Rule::in(['platform', 'restaurant'])],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $effectiveStartsAt = isset($validated['starts_at'])
            ? Carbon::parse($validated['starts_at'])
            : now();

        if (! empty($validated['expires_at']) && Carbon::parse($validated['expires_at'])->lte($effectiveStartsAt)) {
            throw ValidationException::withMessages([
                'expires_at' => 'The expiry date must be after the start date.',
            ]);
        }

        $voucher = DB::transaction(function () use ($request, $validated, $effectiveStartsAt) {
            $voucher = Voucher::create([
                ...$validated,
                'code' => $validated['code'],
                'minimum_order_amount' => $validated['minimum_order_amount'] ?? 0,
                'per_user_limit' => $validated['per_user_limit'] ?? 1,
                'funded_by' => $validated['funded_by'] ?? 'platform',
                'starts_at' => $effectiveStartsAt,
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
            'starts_at' => ['sometimes', 'nullable', 'date'],
            'expires_at' => ['sometimes', 'nullable', 'date'],
        ]);

        $effectiveStartsAt = array_key_exists('starts_at', $validated)
            ? ($validated['starts_at'] !== null ? Carbon::parse($validated['starts_at']) : null)
            : $voucher->starts_at;

        $effectiveExpiresAt = array_key_exists('expires_at', $validated)
            ? ($validated['expires_at'] !== null ? Carbon::parse($validated['expires_at']) : null)
            : $voucher->expires_at;

        if ($effectiveStartsAt !== null && $effectiveExpiresAt !== null && $effectiveExpiresAt->lte($effectiveStartsAt)) {
            throw ValidationException::withMessages([
                'expires_at' => 'The expiry date must be after the start date.',
            ]);
        }

        DB::transaction(function () use ($request, $voucher, $validated): void {
            $old = $voucher->only(['name', 'is_active', 'usage_limit', 'starts_at', 'expires_at']);

            $voucher->update($validated);

            $this->audit->record(
                $request,
                'voucher.updated',
                'vouchers',
                $voucher,
                $old,
                $voucher->only(['name', 'is_active', 'usage_limit', 'starts_at', 'expires_at'])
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
