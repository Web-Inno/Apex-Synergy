<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use App\Models\VoucherClaim;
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
                'claims as claims_count' => fn ($q) => $q->where('status', VoucherClaim::STATUS_ACTIVE),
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

        $paginated->getCollection()->transform(function (Voucher $voucher): array {
            $data = $voucher->toArray();
            $claimsCount = (int) ($voucher->claims_count ?? 0);
            $reservedCount = (int) ($voucher->reserved_count ?? 0);
            $redeemedCount = (int) ($voucher->redeemed_count ?? 0);
            $releasedCount = (int) ($voucher->released_count ?? 0);

            $data['claims_count'] = $claimsCount;
            $data['remaining_claim_slots'] = $voucher->claim_limit !== null
                ? max(0, (int) $voucher->claim_limit - $claimsCount)
                : null;
            $data['reserved_count'] = $reservedCount;
            $data['redeemed_count'] = $redeemedCount;
            $data['released_count'] = $releasedCount;
            $data['remaining_redemption_slots'] = $voucher->usage_limit !== null
                ? max(0, (int) $voucher->usage_limit - ($reservedCount + $redeemedCount))
                : null;

            return $data;
        });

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
                'active_vouchers' => Voucher::query()->where('is_active', true)->where('is_revoked', false)->count(),
                'total_claims' => VoucherClaim::query()->where('status', VoucherClaim::STATUS_ACTIVE)->count(),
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

    public function claims(Voucher $voucher): JsonResponse
    {
        $claims = VoucherClaim::query()
            ->where('voucher_id', $voucher->id)
            ->with('customer:id,name,email,phone')
            ->latest('claimed_at')
            ->get();

        $usagesByCustomer = VoucherUsage::query()
            ->where('voucher_id', $voucher->id)
            ->selectRaw("
                user_id,
                SUM(CASE WHEN status = 'reserved' THEN 1 ELSE 0 END) as reserved_count,
                SUM(CASE WHEN status = 'redeemed' THEN 1 ELSE 0 END) as redeemed_count,
                SUM(CASE WHEN status = 'released' THEN 1 ELSE 0 END) as released_count,
                MAX(redeemed_at) as last_redeemed_at
            ")
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $claimsCount = $claims->where('status', VoucherClaim::STATUS_ACTIVE)->count();
        $reservedTotal = (int) VoucherUsage::query()->where('voucher_id', $voucher->id)->where('status', VoucherUsage::STATUS_RESERVED)->count();
        $redeemedTotal = (int) VoucherUsage::query()->where('voucher_id', $voucher->id)->where('status', VoucherUsage::STATUS_REDEEMED)->count();
        $releasedTotal = (int) VoucherUsage::query()->where('voucher_id', $voucher->id)->where('status', VoucherUsage::STATUS_RELEASED)->count();

        return response()->json([
            'data' => [
                'voucher' => [
                    'id' => $voucher->id,
                    'code' => $voucher->code,
                    'name' => $voucher->name,
                    'claim_limit' => $voucher->claim_limit,
                    'per_customer_claim_limit' => $voucher->per_customer_claim_limit,
                    'allow_multiple_customers' => (bool) $voucher->allow_multiple_customers,
                    'requires_claim' => (bool) $voucher->requires_claim,
                    'usage_limit' => $voucher->usage_limit,
                    'per_user_limit' => $voucher->per_user_limit,
                    'is_active' => (bool) $voucher->is_active,
                    'is_revoked' => (bool) $voucher->is_revoked,
                ],
                'stats' => [
                    'total_claim_limit' => $voucher->claim_limit,
                    'total_successful_claims' => $claimsCount,
                    'remaining_claim_slots' => $voucher->claim_limit !== null ? max(0, $voucher->claim_limit - $claimsCount) : null,
                    'total_redemption_limit' => $voucher->usage_limit,
                    'total_reserved_usages' => $reservedTotal,
                    'total_redeemed_usages' => $redeemedTotal,
                    'total_released_usages' => $releasedTotal,
                    'remaining_redemption_slots' => $voucher->usage_limit !== null ? max(0, $voucher->usage_limit - ($reservedTotal + $redeemedTotal)) : null,
                ],
                'claims' => $claims->map(function (VoucherClaim $claim) use ($usagesByCustomer): array {
                    $u = $usagesByCustomer->get($claim->customer_id);
                    $reserved = (int) ($u->reserved_count ?? 0);
                    $redeemed = (int) ($u->redeemed_count ?? 0);
                    $released = (int) ($u->released_count ?? 0);

                    return [
                        'id' => $claim->id,
                        'customer_id' => $claim->customer_id,
                        'customer' => $claim->customer,
                        'claimed_at' => $claim->claimed_at?->toIso8601String(),
                        'claim_status' => $claim->status,
                        'has_redeemed' => $redeemed > 0,
                        'reserved_count' => $reserved,
                        'redeemed_count' => $redeemed,
                        'released_count' => $released,
                        'last_redeemed_at' => $u->last_redeemed_at ?? null,
                    ];
                })->values()->all(),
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
            'claim_limit' => ['nullable', 'integer', 'min:1'],
            'per_customer_claim_limit' => ['nullable', 'integer', 'min:1'],
            'allow_multiple_customers' => ['sometimes', 'boolean'],
            'requires_claim' => ['sometimes', 'boolean'],
            'funded_by' => ['nullable', 'string', Rule::in(['platform', 'restaurant'])],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
            'is_revoked' => ['sometimes', 'boolean'],
            'allowed_payment_methods' => ['nullable', 'array'],
            'allowed_payment_methods.*' => ['string', Rule::in(['cash_on_delivery', 'kbzpay', 'wavepay', 'ayapay', 'bank_transfer'])],
        ]);

        $effectiveStartsAt = isset($validated['starts_at'])
            ? Carbon::parse($validated['starts_at'])
            : now();

        if (! empty($validated['expires_at']) && Carbon::parse($validated['expires_at'])->lte($effectiveStartsAt)) {
            throw ValidationException::withMessages([
                'expires_at' => 'The expiry date must be after the start date.',
            ]);
        }

        $allowMultiple = array_key_exists('allow_multiple_customers', $validated)
            ? (bool) $validated['allow_multiple_customers']
            : true;

        $claimLimit = $allowMultiple
            ? ($validated['claim_limit'] ?? null)
            : 1;

        $voucher = DB::transaction(function () use ($request, $validated, $effectiveStartsAt, $allowMultiple, $claimLimit) {
            $voucher = Voucher::create([
                ...$validated,
                'code' => $validated['code'],
                'minimum_order_amount' => $validated['minimum_order_amount'] ?? 0,
                'per_user_limit' => array_key_exists('per_user_limit', $validated) ? $validated['per_user_limit'] : 1,
                'claim_limit' => $claimLimit,
                'per_customer_claim_limit' => array_key_exists('per_customer_claim_limit', $validated) ? $validated['per_customer_claim_limit'] : 1,
                'allow_multiple_customers' => $allowMultiple,
                'requires_claim' => (bool) ($validated['requires_claim'] ?? false),
                'funded_by' => $validated['funded_by'] ?? 'platform',
                'starts_at' => $effectiveStartsAt,
                'is_active' => $validated['is_active'] ?? true,
                'is_revoked' => (bool) ($validated['is_revoked'] ?? false),
            ]);

            $this->audit->record(
                $request,
                'voucher.created',
                'vouchers',
                $voucher,
                null,
                $voucher->only([
                    'code', 'name', 'discount_type', 'discount_value', 'is_active', 'is_revoked',
                    'usage_limit', 'per_user_limit', 'claim_limit', 'per_customer_claim_limit',
                    'allow_multiple_customers', 'requires_claim', 'expires_at',
                ])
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
            'is_revoked' => ['sometimes', 'boolean'],
            'usage_limit' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'per_user_limit' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'claim_limit' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'per_customer_claim_limit' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'allow_multiple_customers' => ['sometimes', 'boolean'],
            'requires_claim' => ['sometimes', 'boolean'],
            'allowed_payment_methods' => ['sometimes', 'nullable', 'array'],
            'allowed_payment_methods.*' => ['string', Rule::in(['cash_on_delivery', 'kbzpay', 'wavepay', 'ayapay', 'bank_transfer'])],
            'starts_at' => ['sometimes', 'nullable', 'date'],
            'expires_at' => ['sometimes', 'nullable', 'date'],
        ]);

        if (array_key_exists('allow_multiple_customers', $validated) && ! $validated['allow_multiple_customers']) {
            $validated['claim_limit'] = 1;
        }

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
            $auditedKeys = [
                'name', 'is_active', 'is_revoked', 'usage_limit', 'per_user_limit',
                'claim_limit', 'per_customer_claim_limit', 'allow_multiple_customers',
                'requires_claim', 'starts_at', 'expires_at',
            ];
            $old = $voucher->only($auditedKeys);

            $voucher->update($validated);

            $this->audit->record(
                $request,
                'voucher.updated',
                'vouchers',
                $voucher,
                $old,
                $voucher->only($auditedKeys)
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
