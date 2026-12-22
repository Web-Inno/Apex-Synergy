<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryPartnerProfile;
use App\Models\PaymentMethod;
use App\Models\PayoutAccount;
use App\Models\RestaurantProfile;
use App\Services\Finance\PayoutAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayoutAccountAdminController extends Controller
{
    public function __construct(private readonly PayoutAccountService $service) {}

    public function index(Request $request): JsonResponse|View
    {
        $this->service->ensurePaymentMethodsExist();

        if (! $request->expectsJson()) {
            return view('pages.admin.payout-accounts.index', [
                'paymentMethods' => PaymentMethod::query()->where('is_active', true)->orderBy('sort_order')->get(),
            ]);
        }

        $filters = $request->validate([
            'payment_method_id' => ['nullable', 'integer', 'exists:payment_methods,id'],
            'verification_status' => ['nullable', 'string', Rule::in([
                PayoutAccount::STATUS_PENDING,
                PayoutAccount::STATUS_APPROVED,
                PayoutAccount::STATUS_REJECTED,
                PayoutAccount::STATUS_SUSPENDED,
            ])],
            'owner_type' => ['nullable', 'string', Rule::in(['restaurant', 'delivery_partner'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = PayoutAccount::query()
            ->with(['paymentMethod', 'owner', 'verifier:id,name', 'verifications.actor:id,name'])
            ->when($filters['payment_method_id'] ?? null, fn ($q, $id) => $q->where('payment_method_id', $id))
            ->when($filters['verification_status'] ?? null, fn ($q, $st) => $q->where('verification_status', $st))
            ->when($filters['owner_type'] ?? null, function ($q, string $type) {
                $class = $type === 'restaurant' ? RestaurantProfile::class : DeliveryPartnerProfile::class;
                $q->where('owner_type', $class);
            })
            ->latest('id');

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 15));

        $rows = collect($paginator->items())->map(fn (PayoutAccount $account): array => [
            'id' => $account->id,
            'owner_type' => $account->owner_type === RestaurantProfile::class ? 'restaurant' : 'delivery_partner',
            'owner_id' => $account->owner_id,
            'owner_name' => $account->owner instanceof RestaurantProfile
                ? $account->owner->name
                : ($account->owner?->user?->name ?? "Rider #{$account->owner_id}"),
            'payment_method' => $account->paymentMethod,
            'account_holder_name' => $account->account_holder_name,
            'masked_receiving_phone' => $account->maskedReceivingPhone(),
            'masked_bank_account_number' => $account->maskedBankAccountNumber(),
            'has_qr' => filled($account->qr_image_path),
            'qr_url' => filled($account->qr_image_path) ? route('admin.payout-accounts.qr', $account) : null,
            'description' => $account->description,
            'verification_status' => $account->verification_status,
            'is_active' => $account->is_active,
            'is_default' => $account->is_default,
            'rejection_reason' => $account->rejection_reason,
            'suspension_reason' => $account->suspension_reason,
            'verified_at' => $account->verified_at?->toIso8601String(),
            'verifier' => $account->verifier,
            'verifications' => $account->verifications,
        ])->values();

        return response()->json([
            'data' => $rows,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function verify(Request $request, PayoutAccount $payoutAccount): JsonResponse
    {
        $validated = $request->validate([
            'verification_status' => ['required', 'string', Rule::in([
                PayoutAccount::STATUS_APPROVED,
                PayoutAccount::STATUS_REJECTED,
                PayoutAccount::STATUS_SUSPENDED,
            ])],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->service->verify(
                $payoutAccount,
                $validated['verification_status'],
                $validated['reason'] ?? null,
                $request->user(),
                $request
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'data' => $updated,
            'message' => "Payout account marked as {$updated->verification_status}.",
        ]);
    }

    public function qrImage(PayoutAccount $payoutAccount): StreamedResponse
    {
        abort_if(blank($payoutAccount->qr_image_path) || ! Storage::disk('local')->exists($payoutAccount->qr_image_path), 404);

        return Storage::disk('local')->response($payoutAccount->qr_image_path);
    }
}
