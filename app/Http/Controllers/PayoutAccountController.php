<?php

namespace App\Http\Controllers;

use App\Models\DeliveryPartnerProfile;
use App\Models\PaymentMethod;
use App\Models\PayoutAccount;
use App\Models\RestaurantProfile;
use App\Services\Finance\PayoutAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayoutAccountController extends Controller
{
    public function __construct(private readonly PayoutAccountService $service) {}

    public function index(Request $request): JsonResponse|View
    {
        $owner = $this->resolveOwner($request);
        $this->service->ensurePaymentMethodsExist();

        if (! $request->expectsJson()) {
            $view = $owner instanceof RestaurantProfile
                ? 'pages.restaurants.payout-accounts.index'
                : 'pages.delivery.payout-accounts.index';

            return view($view, [
                'paymentMethods' => PaymentMethod::query()->where('is_active', true)->orderBy('sort_order')->get(),
            ]);
        }

        $accounts = PayoutAccount::query()
            ->where('owner_type', $owner::class)
            ->where('owner_id', $owner->id)
            ->with(['paymentMethod', 'verifications.actor:id,name'])
            ->orderByDesc('is_default')
            ->latest('id')
            ->get()
            ->map(fn (PayoutAccount $account) => $this->formatForOwner($account));

        return response()->json([
            'data' => $accounts,
            'payment_methods' => PaymentMethod::query()->where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $owner = $this->resolveOwner($request);

        $validated = $request->validate([
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'account_holder_name' => ['required', 'string', 'max:150'],
            'receiving_phone' => ['nullable', 'string', 'max:30'],
            'bank_account_number' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_default' => ['sometimes', 'boolean'],
            'qr_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        try {
            $account = $this->service->createForOwner(
                $owner,
                $validated,
                $request->file('qr_image'),
                $request->user(),
                $request
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'data' => $this->formatForOwner($account),
            'message' => 'Payout account submitted for admin verification.',
        ], 201);
    }

    public function update(Request $request, PayoutAccount $payoutAccount): JsonResponse
    {
        Gate::authorize('update', $payoutAccount);

        $validated = $request->validate([
            'payment_method_id' => ['sometimes', 'required', 'integer', 'exists:payment_methods,id'],
            'account_holder_name' => ['sometimes', 'required', 'string', 'max:150'],
            'receiving_phone' => ['nullable', 'string', 'max:30'],
            'bank_account_number' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:500'],
            'qr_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        try {
            $updated = $this->service->updateForOwner(
                $payoutAccount,
                $validated,
                $request->file('qr_image'),
                $request->user(),
                $request
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'data' => $this->formatForOwner($updated),
            'message' => 'Payout account updated.',
        ]);
    }

    public function setDefault(Request $request, PayoutAccount $payoutAccount): JsonResponse
    {
        Gate::authorize('update', $payoutAccount);

        try {
            $updated = $this->service->setDefaultForOwner($payoutAccount, $request->user(), $request);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'data' => $this->formatForOwner($updated),
            'message' => 'Default payout account updated.',
        ]);
    }

    public function qrImage(Request $request, PayoutAccount $payoutAccount): StreamedResponse
    {
        Gate::authorize('view', $payoutAccount);

        abort_if(blank($payoutAccount->qr_image_path) || ! Storage::disk('local')->exists($payoutAccount->qr_image_path), 404);

        return Storage::disk('local')->response($payoutAccount->qr_image_path);
    }

    private function resolveOwner(Request $request): RestaurantProfile|DeliveryPartnerProfile
    {
        $user = $request->user();

        if ($user?->hasRole('restaurant') && $user->restaurantProfile) {
            return $user->restaurantProfile;
        }

        if ($user?->hasRole('delivery_partner') && $user->deliveryPartnerProfile) {
            return $user->deliveryPartnerProfile;
        }

        abort(403, 'A restaurant or delivery partner profile is required.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formatForOwner(PayoutAccount $account): array
    {
        $qrRoute = $account->owner_type === RestaurantProfile::class
            ? route('restaurant.payout-accounts.qr', $account)
            : route('delivery.payout-accounts.qr', $account);

        return [
            'id' => $account->id,
            'payment_method_id' => $account->payment_method_id,
            'payment_method' => $account->paymentMethod,
            'account_holder_name' => $account->account_holder_name,
            'receiving_phone' => $account->receiving_phone,
            'bank_account_number' => $account->bank_account_number,
            'has_qr' => filled($account->qr_image_path),
            'qr_url' => filled($account->qr_image_path) ? $qrRoute : null,
            'description' => $account->description,
            'verification_status' => $account->verification_status,
            'is_active' => $account->is_active,
            'is_default' => $account->is_default,
            'rejection_reason' => $account->rejection_reason,
            'suspension_reason' => $account->suspension_reason,
            'verified_at' => $account->verified_at?->toIso8601String(),
            'verifications' => $account->relationLoaded('verifications') ? $account->verifications : [],
        ];
    }
}
