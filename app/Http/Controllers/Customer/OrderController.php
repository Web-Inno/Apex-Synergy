<?php

namespace App\Http\Controllers\Customer;

use App\Events\OrderPlaced;
use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CustomerAddress;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderTaxDetail;
use App\Models\RestaurantBranch;
use App\Models\VerifiedOrderPhone;
use App\Notifications\OrderStatusNotification;
use App\Services\Campaigns\VoucherCheckoutService;
use App\Services\CartPricingService;
use App\Services\ContactNormalizer;
use App\Services\DeliveryDispatchService;
use App\Services\DeliveryPricingService;
use App\Services\Finance\CheckoutCalculationService;
use App\Services\Location\CoverageService;
use App\Services\LocationService;
use App\Services\MenuPublicationService;
use App\Services\OrderStatusService;
use App\Services\RestaurantMarketplaceEligibilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $orders = Order::query()
            ->where('customer_id', $request->user()->id)
            ->with([
                'branch:id,name,slug',
                'items',
                'delivery:id,order_id,tracking_token,status,delivery_partner_id',
            ])
            ->latest('placed_at')
            ->get();

        return response()->json(['data' => $orders]);
    }

    public function previewDeliveryFee(
        Request $request,
        DeliveryPricingService $deliveryPricing
    ): JsonResponse {
        $validated = $request->validate([
            'customer_address_id' => ['nullable', 'integer', 'exists:customer_addresses,id'],
            'restaurant_branch_id' => ['nullable', 'integer', 'exists:restaurant_branches,id'],
            'delivery_latitude' => ['nullable', 'required_with:delivery_longitude', 'numeric', 'between:-90,90'],
            'delivery_longitude' => ['nullable', 'required_with:delivery_latitude', 'numeric', 'between:-180,180'],
        ]);

        $branchId = $validated['restaurant_branch_id'] ?? null;
        if (! $branchId) {
            $cart = Cart::query()
                ->where('user_id', $request->user()->id)
                ->latest('id')
                ->first();
            $branchId = $cart?->restaurant_branch_id;
        }

        if (! $branchId) {
            return response()->json([
                'data' => [
                    'deliverable' => false,
                    'reason' => 'No active restaurant branch in cart.',
                    'delivery_fee' => null,
                    'distance_km' => null,
                    'service_zone_id' => null,
                    'service_zone_name' => null,
                ],
            ]);
        }

        $branch = RestaurantBranch::query()->findOrFail($branchId);

        $lat = isset($validated['delivery_latitude']) ? (float) $validated['delivery_latitude'] : null;
        $lng = isset($validated['delivery_longitude']) ? (float) $validated['delivery_longitude'] : null;

        if (! empty($validated['customer_address_id'])) {
            $address = CustomerAddress::query()
                ->where('user_id', $request->user()->id)
                ->findOrFail($validated['customer_address_id']);
            $lat = $address->latitude !== null ? (float) $address->latitude : null;
            $lng = $address->longitude !== null ? (float) $address->longitude : null;
        }

        try {
            $quote = $deliveryPricing->calculateCustomerDeliveryFee($branch, $lat, $lng);
            $zoneName = $quote['service_zone_name'];

            return response()->json([
                'data' => [
                    'deliverable' => true,
                    'reason' => null,
                    'delivery_fee' => $quote['fee'],
                    'distance_km' => $quote['distance_km'],
                    'service_zone_id' => $quote['service_zone_id'],
                    'service_zone_name' => $zoneName,
                    'delivery_fee_rule_id' => $quote['delivery_fee_rule_id'],
                    'has_coordinates' => $lat !== null && $lng !== null,
                ],
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'data' => [
                    'deliverable' => false,
                    'reason' => $e->getMessage(),
                    'delivery_fee' => null,
                    'distance_km' => null,
                    'service_zone_id' => null,
                    'service_zone_name' => null,
                    'delivery_fee_rule_id' => null,
                    'has_coordinates' => $lat !== null && $lng !== null,
                ],
            ]);
        }
    }

    public function previewQuote(
        Request $request,
        CartPricingService $pricing,
        DeliveryPricingService $deliveryPricing,
        VoucherCheckoutService $voucherCheckout,
        CheckoutCalculationService $checkoutCalculation
    ): JsonResponse {
        $validated = $request->validate([
            'customer_address_id' => ['nullable', 'integer', 'exists:customer_addresses,id'],
            'restaurant_branch_id' => ['nullable', 'integer', 'exists:restaurant_branches,id'],
            'delivery_latitude' => ['nullable', 'required_with:delivery_longitude', 'numeric', 'between:-90,90'],
            'delivery_longitude' => ['nullable', 'required_with:delivery_latitude', 'numeric', 'between:-180,180'],
            'payment_method' => ['nullable', 'string', Rule::in(['cash_on_delivery', 'mmqr', 'kbzpay', 'wavepay', 'ayapay', 'bank_transfer'])],
            'voucher_code' => ['nullable', 'string', 'max:50'],
        ]);

        $cart = Cart::query()
            ->where('user_id', $request->user()->id)
            ->with([
                'branch.restaurantProfile',
                'items.menuItem',
                'items.variant',
            ])
            ->latest('id')
            ->first();

        if (! $cart || $cart->items->isEmpty() || ! $cart->branch) {
            return response()->json([
                'data' => [
                    'deliverable' => false,
                    'reason' => 'No active items in cart.',
                    'subtotal' => 0.0,
                    'delivery_fee' => null,
                    'service_fee' => 0.0,
                    'discount_amount' => 0.0,
                    'tax_amount' => 0.0,
                    'exclusive_tax_amount' => 0.0,
                    'tax_details' => [],
                    'total_amount' => 0.0,
                    'distance_km' => null,
                    'service_zone_id' => null,
                    'service_zone_name' => null,
                    'voucher_code' => null,
                    'voucher_error' => null,
                ],
            ]);
        }

        $branch = $cart->branch;
        $formatted = $pricing->formatCart($cart);
        $subtotal = (float) $formatted['summary']['subtotal'];

        $lat = isset($validated['delivery_latitude']) ? (float) $validated['delivery_latitude'] : null;
        $lng = isset($validated['delivery_longitude']) ? (float) $validated['delivery_longitude'] : null;

        if (! empty($validated['customer_address_id'])) {
            $address = CustomerAddress::query()
                ->where('user_id', $request->user()->id)
                ->findOrFail($validated['customer_address_id']);
            $lat = $address->latitude !== null ? (float) $address->latitude : null;
            $lng = $address->longitude !== null ? (float) $address->longitude : null;
        }

        try {
            $quote = $deliveryPricing->calculateCustomerDeliveryFee($branch, $lat, $lng);
            $deliveryFee = (float) $quote['fee'];
            $deliverable = true;
            $reason = null;
            $distanceKm = $quote['distance_km'];
            $serviceZoneId = $quote['service_zone_id'];
            $serviceZoneName = $quote['service_zone_name'];
        } catch (InvalidArgumentException $e) {
            $deliveryFee = 0.0;
            $deliverable = false;
            $reason = $e->getMessage();
            $distanceKm = null;
            $serviceZoneId = null;
            $serviceZoneName = null;
        }

        $voucherCalc = null;
        $voucherError = null;
        $voucherCode = trim((string) ($validated['voucher_code'] ?? ''));

        if ($voucherCode !== '') {
            try {
                $voucherCalc = $voucherCheckout->validateAndCalculate(
                    $voucherCode,
                    $request->user(),
                    $branch,
                    $subtotal,
                    $deliveryFee,
                    $validated['payment_method'] ?? null
                );
            } catch (InvalidArgumentException $e) {
                $voucherError = $e->getMessage();
            }
        }

        $restaurantFundedFood = $voucherCalc !== null
            ? min($voucherCalc['food_discount_amount'], $voucherCalc['restaurant_funded_amount'])
            : 0.0;

        $checkoutCalc = $checkoutCalculation->calculate(
            $branch->restaurantProfile,
            $subtotal,
            $deliveryFee,
            (float) ($voucherCalc['food_discount_amount'] ?? 0.0),
            (float) ($voucherCalc['delivery_discount_amount'] ?? 0.0),
            (float) $restaurantFundedFood,
            (float) ($voucherCalc['commission_base_subtotal'] ?? $subtotal)
        );

        return response()->json([
            'data' => [
                'deliverable' => $deliverable,
                'reason' => $reason,
                'distance_km' => $distanceKm,
                'service_zone_id' => $serviceZoneId,
                'service_zone_name' => $serviceZoneName,
                'has_coordinates' => $lat !== null && $lng !== null,
                'subtotal' => $checkoutCalc['subtotal'],
                'delivery_fee' => $deliverable ? $checkoutCalc['delivery_fee'] : null,
                'service_fee' => $checkoutCalc['service_fee'],
                'discount_amount' => $checkoutCalc['discount_amount'],
                'tax_amount' => $checkoutCalc['tax_amount'],
                'exclusive_tax_amount' => $checkoutCalc['exclusive_tax_amount'],
                'tax_details' => $checkoutCalc['tax_details'],
                'total_amount' => $deliverable ? $checkoutCalc['total_amount'] : null,
                'voucher_code' => $voucherCalc !== null ? $voucherCalc['voucher']->code : null,
                'voucher_error' => $voucherError,
            ],
        ]);
    }

    public function previewVoucher(
        Request $request,
        VoucherCheckoutService $voucherCheckout
    ): JsonResponse {
        $validated = $request->validate([
            'voucher_code' => ['required', 'string', 'max:50'],
            'restaurant_branch_id' => ['required', 'integer', 'exists:restaurant_branches,id'],
            'subtotal' => ['required', 'numeric', 'min:0'],
            'delivery_fee' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', Rule::in(['cash_on_delivery', 'mmqr', 'kbzpay', 'wavepay', 'ayapay', 'bank_transfer'])],
        ]);

        $branch = RestaurantBranch::query()
            ->with('restaurantProfile')
            ->findOrFail($validated['restaurant_branch_id']);

        try {
            $calc = $voucherCheckout->validateAndCalculate(
                $validated['voucher_code'],
                $request->user(),
                $branch,
                (float) $validated['subtotal'],
                (float) ($validated['delivery_fee'] ?? 0),
                $validated['payment_method'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'data' => [
                'voucher_code' => $calc['voucher']->code,
                'discount_amount' => $calc['discount_amount'],
                'food_discount_amount' => $calc['food_discount_amount'],
                'delivery_discount_amount' => $calc['delivery_discount_amount'],
                'free_delivery' => (bool) $calc['voucher']->free_delivery,
            ],
        ]);
    }

    public function show(Request $request, Order $order, DeliveryDispatchService $dispatchService): JsonResponse
    {
        abort_unless($order->customer_id === $request->user()->id, 403);

        try {
            $dispatchService->expireStaleOffersAndCascade($order->id);
        } catch (\Throwable $e) {
            report($e);
        }

        $order->load([
            'branch:id,name,slug,phone,address,latitude,longitude',
            'items',
            'statusHistories',
            'delivery:id,order_id,tracking_token,delivery_partner_id,status,assigned_at,accepted_at,picked_up_at,delivered_at',
            'payments:id,order_id,payment_method,amount,status,paid_at',
        ]);

        return response()->json([
            'data' => $order,
            'dispatch' => $dispatchService->getDispatchState($order),
        ]);
    }

    public function store(
        Request $request,
        CartPricingService $pricing,
        LocationService $locationService,
        MenuPublicationService $publicationService,
        DeliveryPricingService $deliveryPricing,
        ContactNormalizer $normalizer,
        DeliveryDispatchService $dispatchService
    ): JsonResponse {
        $validated = $request->validate([
            'customer_address_id' => ['nullable', 'integer', 'exists:customer_addresses,id'],
            'recipient_name' => ['required_without:customer_address_id', 'nullable', 'string', 'max:150'],
            'recipient_phone' => ['required_without:customer_address_id', 'nullable', 'string', 'max:20'],
            'delivery_address' => ['required_without:customer_address_id', 'nullable', 'string', 'max:1000'],
            'delivery_latitude' => ['nullable', 'required_with:delivery_longitude', 'numeric', 'between:-90,90'],
            'delivery_longitude' => ['nullable', 'required_with:delivery_latitude', 'numeric', 'between:-180,180'],

            'payment_method' => ['required', 'string', Rule::in(['cash_on_delivery', 'mmqr', 'kbzpay', 'wavepay', 'ayapay', 'bank_transfer'])],
            'payment_transaction_id' => ['required_unless:payment_method,cash_on_delivery,mmqr', 'nullable', 'string', 'max:150'],
            'payment_receipt' => ['required_unless:payment_method,cash_on_delivery,mmqr', 'prohibited_if:payment_method,cash_on_delivery,mmqr', 'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'voucher_code' => ['nullable', 'string', 'max:50'],
            'customer_note' => ['nullable', 'string', 'max:500'],
            'expected_total_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $user = $request->user();
        $receiptPath = $request->file('payment_receipt')?->store('order-payment-receipts', 'local');
        $receiptOriginalName = $request->file('payment_receipt')?->getClientOriginalName();

        $address = null;
        if (! empty($validated['customer_address_id'])) {
            $address = CustomerAddress::query()
                ->where('user_id', $user->id)
                ->findOrFail($validated['customer_address_id']);
        }

        $result = DB::transaction(function () use ($user, $address, $validated, $pricing, $publicationService, $deliveryPricing, $normalizer, $receiptPath, $receiptOriginalName) {
            $cart = Cart::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->with([
                    'branch.restaurantProfile',
                    'branch.menuOverrides',
                    'items.menuItem',
                    'items.variant',
                ])
                ->first();

            if (! $cart || $cart->items->isEmpty()) {
                return ['error' => 'Your cart is empty.', 'status' => 422];
            }

            $branch = $cart->branch;

            if (
                $branch->restaurantProfile === null
                || ! app(RestaurantMarketplaceEligibilityService::class)->canAcceptOrders($branch->restaurantProfile, $branch)
            ) {
                return ['error' => 'This restaurant is currently unavailable. Please choose another restaurant.', 'status' => 422];
            }

            if (! $publicationService->canPublishMenu($branch->restaurantProfile)) {
                return ['error' => 'This restaurant does not currently meet menu publication requirements.', 'status' => 422];
            }

            $overridesByItemId = $branch->menuOverrides->keyBy('menu_item_id');

            foreach ($cart->items as $cartItem) {
                $item = $cartItem->menuItem;

                if (! $item || $item->restaurant_profile_id !== $branch->restaurant_profile_id) {
                    return ['error' => 'One or more cart items do not belong to this branch.', 'status' => 422];
                }

                if ($item->moderation_status !== MenuItem::MODERATION_APPROVED) {
                    return ['error' => "Menu item [{$item->name}] is not currently approved for ordering.", 'status' => 422];
                }

                $override = $overridesByItemId->get($item->id);
                $isAvailable = $override
                    ? ($item->is_available && $override->is_available)
                    : $item->is_available;

                if (! $isAvailable) {
                    return ['error' => "Menu item [{$item->name}] is no longer available at this branch.", 'status' => 422];
                }

                if ($cartItem->menu_item_variant_id !== null) {
                    $variant = $cartItem->variant;

                    if (! $variant || $variant->menu_item_id !== $item->id || ! $variant->is_available) {
                        return ['error' => "Selected variant for [{$item->name}] is no longer available.", 'status' => 422];
                    }
                }
            }

            $formatted = $pricing->formatCart($cart);
            $subtotal = (float) $formatted['summary']['subtotal'];

            if ($branch->minimum_order_amount > 0 && $subtotal < (float) $branch->minimum_order_amount) {
                return ['error' => 'Order subtotal is below the branch minimum order amount.', 'status' => 422];
            }

            $deliveryLat = $address?->latitude !== null
                ? (float) $address->latitude
                : (isset($validated['delivery_latitude']) ? (float) $validated['delivery_latitude'] : null);

            $deliveryLng = $address?->longitude !== null
                ? (float) $address->longitude
                : (isset($validated['delivery_longitude']) ? (float) $validated['delivery_longitude'] : null);

            $rawRecipientPhone = $address?->contact_phone ?? $validated['recipient_phone'];

            try {
                $recipientPhone = $normalizer->normalizePhone((string) $rawRecipientPhone);
            } catch (InvalidArgumentException $e) {
                return ['error' => $e->getMessage(), 'status' => 422];
            }

            $matchesAccountPhone = $user->phone_verified_at !== null
                && $user->phone !== null
                && $user->phone === $recipientPhone;

            $matchesVerifiedAddressPhone = $address !== null
                && $address->phone_verified_at !== null
                && $address->contact_phone === $recipientPhone;

            $matchesOrderPhoneChallenge = VerifiedOrderPhone::query()
                ->where('user_id', $user->id)
                ->where('phone', $recipientPhone)
                ->where('expires_at', '>', now())
                ->exists();

            if (! $matchesAccountPhone && ! $matchesVerifiedAddressPhone && ! $matchesOrderPhoneChallenge) {
                return [
                    'error' => 'Please verify your delivery contact phone number via SMS OTP before placing this order.',
                    'status' => 422,
                    'extra' => [
                        'requires_phone_verification' => true,
                        'verification_phone' => $recipientPhone,
                    ],
                ];
            }

            $coverageInfo = null;
            if ($deliveryLat !== null && $deliveryLng !== null) {
                try {
                    $coverageInfo = app(CoverageService::class)->validateCoverage(
                        $branch,
                        (float) $deliveryLat,
                        (float) $deliveryLng,
                        true
                    );
                } catch (InvalidArgumentException $e) {
                    return ['error' => $e->getMessage(), 'status' => 422];
                }
            }

            try {
                $pricingResult = $deliveryPricing->calculateCustomerDeliveryFee($branch, $deliveryLat, $deliveryLng);
            } catch (InvalidArgumentException $e) {
                return ['error' => $e->getMessage(), 'status' => 422];
            }

            $deliveryFee = $pricingResult['fee'];

            $voucherCalc = null;
            if (! empty($validated['voucher_code'])) {
                try {
                    $voucherCalc = app(VoucherCheckoutService::class)->validateAndCalculate(
                        (string) $validated['voucher_code'],
                        $user,
                        $branch,
                        (float) $subtotal,
                        (float) $deliveryFee,
                        $validated['payment_method']
                    );
                } catch (InvalidArgumentException $e) {
                    return ['error' => $e->getMessage(), 'status' => 422];
                }
            }

            $restaurantFundedFood = $voucherCalc !== null
                ? min($voucherCalc['food_discount_amount'], $voucherCalc['restaurant_funded_amount'])
                : 0.0;

            $checkoutCalc = app(CheckoutCalculationService::class)->calculate(
                $branch->restaurantProfile,
                (float) $subtotal,
                (float) $deliveryFee,
                (float) ($voucherCalc['food_discount_amount'] ?? 0.0),
                (float) ($voucherCalc['delivery_discount_amount'] ?? 0.0),
                (float) $restaurantFundedFood,
                (float) ($voucherCalc['commission_base_subtotal'] ?? $subtotal)
            );

            $commissionRate = $checkoutCalc['commission_rate'];
            $commissionAmount = $checkoutCalc['commission_amount'];
            $totalAmount = $checkoutCalc['total_amount'];

            if (array_key_exists('expected_total_amount', $validated) && $validated['expected_total_amount'] !== null) {
                $expectedTotal = round((float) $validated['expected_total_amount'], 2);
                if (abs((float) $totalAmount - $expectedTotal) > 0.01) {
                    return [
                        'error' => 'Your order total has been updated based on the latest fees, discounts, or taxes. Please review the updated summary before placing your order.',
                        'status' => 409,
                        'extra' => [
                            'total_changed' => true,
                            'quote' => [
                                'deliverable' => true,
                                'distance_km' => $pricingResult['distance_km'],
                                'service_zone_id' => $pricingResult['service_zone_id'],
                                'service_zone_name' => $pricingResult['service_zone_name'],
                                'subtotal' => $checkoutCalc['subtotal'],
                                'delivery_fee' => $checkoutCalc['delivery_fee'],
                                'service_fee' => $checkoutCalc['service_fee'],
                                'discount_amount' => $checkoutCalc['discount_amount'],
                                'tax_amount' => $checkoutCalc['tax_amount'],
                                'exclusive_tax_amount' => $checkoutCalc['exclusive_tax_amount'],
                                'tax_details' => $checkoutCalc['tax_details'],
                                'total_amount' => $checkoutCalc['total_amount'],
                                'voucher_code' => $voucherCalc !== null ? $voucherCalc['voucher']->code : null,
                            ],
                        ],
                    ];
                }
            }

            $orderNumber = 'ORD-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));

            $order = Order::create([
                'order_number' => $orderNumber,
                'customer_id' => $user->id,
                'restaurant_branch_id' => $branch->id,
                'customer_address_id' => $address?->id,
                'subscription_plan_id' => $checkoutCalc['subscription_plan_id'],
                'voucher_id' => $voucherCalc !== null ? $voucherCalc['voucher']->id : null,
                'promotional_campaign_id' => $voucherCalc['promotional_campaign_id'] ?? null,
                'collaboration_id' => $checkoutCalc['collaboration_id'] ?? null,
                'subtotal' => $subtotal,
                'delivery_fee' => $checkoutCalc['delivery_fee'],
                'service_fee' => $checkoutCalc['service_fee'],
                'discount_amount' => $checkoutCalc['discount_amount'],
                'discount_funding_snapshot' => $voucherCalc !== null ? [
                    'voucher_code' => $voucherCalc['voucher']->code,
                    'restaurant_funded' => $voucherCalc['restaurant_funded_amount'],
                    'platform_funded' => $voucherCalc['platform_funded_amount'],
                    'sponsor_funded' => $voucherCalc['sponsor_funded_amount'],
                    'commission_base_mode' => $voucherCalc['voucher']->commission_base_mode,
                ] : null,
                'tax_amount' => $checkoutCalc['tax_amount'],
                'total_amount' => $totalAmount,
                'commission_rate' => $commissionRate,
                'commission_amount' => $commissionAmount,
                'restaurant_earning' => $checkoutCalc['restaurant_earning'],
                'rider_earning' => 0,
                'delivery_margin' => $checkoutCalc['delivery_margin'],
                'order_status' => 'pending',
                'payment_status' => $validated['payment_method'] === 'cash_on_delivery' ? 'unpaid' : 'pending',
                'payment_method' => $validated['payment_method'],
                'recipient_name' => $address?->recipient_name ?? $validated['recipient_name'],
                'recipient_phone' => $recipientPhone,
                'delivery_address' => $address?->address_line ?? $validated['delivery_address'],
                'delivery_latitude' => $deliveryLat,
                'delivery_longitude' => $deliveryLng,
                'pickup_latitude' => $branch->latitude,
                'pickup_longitude' => $branch->longitude,
                'delivery_distance_km' => $coverageInfo['distance_km'] ?? $pricingResult['distance_km'] ?? null,
                'distance_method' => $deliveryLat !== null ? 'haversine' : null,
                'estimated_delivery_minutes' => $coverageInfo['estimated_minutes'] ?? null,
                'applied_pricing_rule_id' => $pricingResult['delivery_fee_rule_id'] ?? null,
                'pricing_service_zone_id' => $pricingResult['service_zone_id'] ?? null,
                'pricing_service_zone_name_snapshot' => $pricingResult['service_zone_name'] ?? null,
                'pricing_rule_snapshot' => $pricingResult['rule_snapshot'] ?? null,
                'coverage_radius_snapshot' => $coverageInfo['effective_radius_km'] ?? $branch->delivery_radius_km,
                'customer_note' => $validated['customer_note'] ?? null,
                'placed_at' => now(),
            ]);

            foreach ($formatted['items'] as $line) {
                $orderItem = $order->items()->create([
                    'menu_item_id' => $line['menu_item_id'],
                    'menu_item_variant_id' => $line['menu_item_variant_id'],
                    'item_name' => $line['menu_item_name'],
                    'variant_name' => $line['variant_name'],
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'addon_total' => $line['addon_total'] ?? 0,
                    'line_total' => $line['line_total'],
                    'special_instructions' => $line['special_instructions'],
                ]);

                foreach ($line['addons'] ?? [] as $addon) {
                    $orderItem->addons()->create([
                        'addon_id' => $addon['addon_id'],
                        'addon_name' => $addon['name'] ?? 'Addon',
                        'unit_price' => $addon['unit_price'],
                        'quantity' => $addon['quantity'],
                    ]);
                }
            }

            $order->statusHistories()->create([
                'previous_status' => null,
                'new_status' => 'pending',
                'changed_by' => $user->id,
                'remarks' => 'Order placed by customer.',
                'created_at' => now(),
            ]);

            $order->payments()->create([
                'payment_method' => $validated['payment_method'],
                'transaction_reference' => $validated['payment_transaction_id'] ?? null,
                'receipt_path' => $receiptPath,
                'receipt_original_name' => $receiptOriginalName,
                'amount' => $totalAmount,
                'status' => 'pending',
            ]);

            if ($voucherCalc !== null) {
                app(VoucherCheckoutService::class)->reserveForOrder($order, $user, $voucherCalc);
            }

            foreach ($checkoutCalc['tax_details'] as $taxRow) {
                OrderTaxDetail::create([
                    'order_id' => $order->id,
                    'tax_rule_id' => $taxRow['tax_rule_id'],
                    'transaction_type' => $taxRow['transaction_type'],
                    'tax_name_snapshot' => $taxRow['tax_name'] ?? 'Tax',
                    'tax_type_snapshot' => $taxRow['tax_type'] ?? 'commercial_tax',
                    'rate_percent_snapshot' => $taxRow['rate_percent'],
                    'is_inclusive_snapshot' => $taxRow['is_inclusive'],
                    'collection_responsibility_snapshot' => $taxRow['collection_responsibility'],
                    'taxable_base' => $taxRow['taxable_base'],
                    'tax_amount' => $taxRow['tax_amount'],
                ]);
            }

            $cart->items()->delete();
            $cart->delete();

            return ['order' => $order->load(['items', 'statusHistories', 'payments', 'taxDetails'])];
        });

        if (isset($result['error'])) {
            if ($receiptPath) Storage::disk('local')->delete($receiptPath);
            return response()->json([
                'message' => $result['error'],
                ...($result['extra'] ?? []),
            ], $result['status']);
        }

        $order = $result['order'];
        $restaurantProfileId = $order->branch->restaurant_profile_id;
        $restaurantOwner = $order->branch->restaurantProfile->user;

        OrderPlaced::dispatch($order, $restaurantProfileId);

        $restaurantOwner?->notify(new OrderStatusNotification(
            $order,
            'New order received',
            "Order {$order->order_number} has been placed."
        ));

        try {
            $dispatchService->dispatchNextForOrder($order);
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'data' => $order,
            'dispatch' => $dispatchService->getDispatchState($order),
        ], 201);
    }

    public function cancel(
        Request $request,
        Order $order,
        OrderStatusService $statusService,
        DeliveryDispatchService $dispatchService
    ): JsonResponse {
        abort_unless($order->customer_id === $request->user()->id, 403);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $reason = $validated['reason'] ?? 'Cancelled by customer.';

        try {
            $updated = DB::transaction(function () use ($order, $request, $statusService, $dispatchService, $reason) {
                $lockedOrder = Order::query()
                    ->whereKey($order->id)
                    ->lockForUpdate()
                    ->with('branch.restaurantProfile.user')
                    ->firstOrFail();

                if ($lockedOrder->order_status !== 'pending') {
                    throw new InvalidArgumentException(
                        'Orders can only be cancelled before the restaurant accepts them.'
                    );
                }

                $cancelledOrder = $statusService->transition(
                    $lockedOrder,
                    'cancelled',
                    $request->user(),
                    $reason
                );

                $dispatchService->cancelDispatchForOrder(
                    $cancelledOrder,
                    $request->user(),
                    $reason,
                    false
                );

                $restaurantOwner = $lockedOrder->branch?->restaurantProfile?->user;

                DB::afterCommit(function () use ($cancelledOrder, $restaurantOwner, $reason, $request) {
                    if ($restaurantOwner && $restaurantOwner->id !== $request->user()->id) {
                        $restaurantOwner->notify(new OrderStatusNotification(
                            $cancelledOrder,
                            'Order cancelled by customer',
                            "Order {$cancelledOrder->order_number} was cancelled by the customer ({$reason})."
                        ));
                    }
                });

                return $cancelledOrder;
            });
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $updated->refresh()]);
    }
}
