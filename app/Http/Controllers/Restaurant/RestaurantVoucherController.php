<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\RestaurantProfile;
use App\Models\Voucher;
use App\Services\AuditLogService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RestaurantVoucherController extends Controller
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function index(Request $request): JsonResponse|View
    {
        $profile = $this->resolveProfile($request);

        if (! $request->expectsJson()) {
            return view('pages.restaurants.vouchers.index', [
                'profile' => $profile,
                'logoUrl' => $this->logoUrl($profile),
            ]);
        }

        $vouchers = Voucher::query()
            ->where('restaurant_profile_id', $profile->id)
            ->withCount([
                'usages as used_count' => fn ($query) => $query->whereIn('status', ['reserved', 'redeemed']),
            ])
            ->latest('id')
            ->get()
            ->map(fn (Voucher $voucher): array => [
                ...$voucher->toArray(),
                'can_manage' => $this->canManage($voucher),
            ])
            ->values();

        return response()->json(['data' => $vouchers]);
    }

    public function store(Request $request): JsonResponse
    {
        $profile = $this->resolveProfile($request);

        if ($request->filled('code')) {
            $request->merge([
                'code' => Str::upper(trim((string) $request->input('code'))),
            ]);
        }

        $discountType = $request->input('discount_type');

        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:50', 'unique:vouchers,code'],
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

        $voucher = DB::transaction(function () use ($request, $validated, $profile, $effectiveStartsAt): Voucher {
            $voucher = Voucher::create([
                ...$validated,
                'code' => $validated['code'] ?? $this->generateCode($profile),
                'restaurant_profile_id' => $profile->id,
                'funded_by' => 'restaurant',
                'restaurant_share_pct' => 100,
                'platform_share_pct' => 0,
                'sponsor_share_pct' => 0,
                'minimum_order_amount' => $validated['minimum_order_amount'] ?? 0,
                'per_user_limit' => $validated['per_user_limit'] ?? 1,
                'starts_at' => $effectiveStartsAt,
                'is_active' => $validated['is_active'] ?? true,
            ]);

            $this->audit->record(
                $request,
                'voucher.created',
                'vouchers',
                $voucher,
                null,
                $voucher->only([
                    'code',
                    'name',
                    'discount_type',
                    'discount_value',
                    'minimum_order_amount',
                    'maximum_discount',
                    'usage_limit',
                    'per_user_limit',
                    'funded_by',
                    'restaurant_profile_id',
                    'starts_at',
                    'expires_at',
                    'is_active',
                ])
            );

            return $voucher;
        });

        return response()->json(['data' => $voucher], 201);
    }

    public function update(Request $request, Voucher $voucher): JsonResponse
    {
        $profile = $this->resolveProfile($request);
        $this->ensureManageable($profile, $voucher);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_user_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['sometimes', 'nullable', 'date'],
            'expires_at' => ['sometimes', 'nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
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
            $old = $voucher->only(['name', 'is_active', 'usage_limit', 'per_user_limit', 'starts_at', 'expires_at']);

            $voucher->update($validated);

            $this->audit->record(
                $request,
                'voucher.updated',
                'vouchers',
                $voucher,
                $old,
                $voucher->only(['name', 'is_active', 'usage_limit', 'per_user_limit', 'starts_at', 'expires_at'])
            );
        });

        return response()->json(['data' => $voucher->refresh()]);
    }

    public function destroy(Request $request, Voucher $voucher): JsonResponse
    {
        $profile = $this->resolveProfile($request);
        $this->ensureManageable($profile, $voucher);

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

    public function printView(Request $request, Voucher $voucher): View
    {
        $profile = $this->resolveProfile($request);
        $this->ensureOwned($profile, $voucher);

        $copies = (int) $request->query('copies', 1);
        $copies = max(1, min(12, $copies));

        return view('pages.restaurants.vouchers.print', [
            'voucher' => $voucher,
            'profile' => $profile,
            'logoUrl' => $this->logoUrl($profile),
            'copies' => $copies,
        ]);
    }

    private function resolveProfile(Request $request): RestaurantProfile
    {
        $profile = $request->user()?->restaurantProfile;
        abort_if(! $profile, 404, 'Restaurant profile not found.');

        return $profile;
    }

    private function ensureOwned(RestaurantProfile $profile, Voucher $voucher): void
    {
        abort_unless(
            $voucher->restaurant_profile_id === $profile->id,
            403,
            'You do not have access to this voucher.'
        );
    }

    private function ensureManageable(RestaurantProfile $profile, Voucher $voucher): void
    {
        $this->ensureOwned($profile, $voucher);

        abort_unless(
            $this->canManage($voucher),
            403,
            'Only restaurant-funded vouchers can be managed from the restaurant panel.'
        );
    }

    private function canManage(Voucher $voucher): bool
    {
        return $voucher->funded_by === 'restaurant'
            && $voucher->promotional_campaign_id === null
            && $voucher->sponsorship_contribution_id === null;
    }

    private function generateCode(RestaurantProfile $profile): string
    {
        $prefix = Str::upper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', (string) $profile->name) ?: 'HUHU', 0, 6));

        do {
            $code = $prefix.'-'.Str::upper(Str::random(6));
        } while (Voucher::query()->where('code', $code)->exists());

        return $code;
    }

    private function logoUrl(RestaurantProfile $profile): ?string
    {
        $logo = $profile->logo;

        if (! $logo) {
            return null;
        }

        return preg_match('/^(https?:\/\/|data:|\/)/i', $logo)
            ? $logo
            : '/storage/'.ltrim($logo, '/');
    }
}
