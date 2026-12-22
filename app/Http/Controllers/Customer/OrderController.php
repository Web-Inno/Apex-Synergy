<?php

namespace App\Http\Controllers\Customer;

use App\Events\OrderPlaced;
use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CustomerAddress;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\VerifiedOrderPhone;
use App\Notifications\OrderStatusNotification;
use App\Services\CartPricingService;
use App\Services\ContactNormalizer;
use App\Services\DeliveryDispatchService;
use App\Services\DeliveryPricingService;
use App\Services\LocationService;
use App\Services\MenuPublicationService;
use App\Services\OrderStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            'payment_method' => ['required', 'string', Rule::in(['cash_on_delivery', 'kbzpay', 'wavepay', 'ayapay', 'bank_transfer'])],
            'customer_note' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();

        $address = null;
        if (! empty($validated['customer_address_id'])) {
            $address = CustomerAddress::query()
                ->where('user_id', $user->id)
                ->findOrFail($validated['customer_address_id']);
        }

        $result = DB::transaction(function () use ($user, $address, $validated, $pricing, $publicationService, $deliveryPricing, $normalizer) {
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
                $branch->approval_status !== 'approved'
                || $branch->operating_status !== 'online'
                || $branch->restaurantProfile?->approval_status !== 'approved'
            ) {
                return ['error' => 'This branch is not currently accepting orders.', 'status' => 422];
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

            try {
                $pricingResult = $deliveryPricing->calculateCustomerDeliveryFee($branch, $deliveryLat, $deliveryLng);
            } catch (InvalidArgumentException $e) {
                return ['error' => $e->getMessage(), 'status' => 422];
            }

            $deliveryFee = $pricingResult['fee'];

            $commissionRate = (float) $branch->restaurantProfile->commission_rate;
            $commissionAmount = round($subtotal * ($commissionRate / 100), 2);
            $totalAmount = round($subtotal + $deliveryFee, 2);

            $orderNumber = 'ORD-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));

            $order = Order::create([
                'order_number' => $orderNumber,
                'customer_id' => $user->id,
                'restaurant_branch_id' => $branch->id,
                'customer_address_id' => $address?->id,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'service_fee' => 0,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'total_amount' => $totalAmount,
                'commission_rate' => $commissionRate,
                'commission_amount' => $commissionAmount,
                'order_status' => 'pending',
                'payment_status' => 'unpaid',
                'payment_method' => $validated['payment_method'],
                'recipient_name' => $address?->recipient_name ?? $validated['recipient_name'],
                'recipient_phone' => $recipientPhone,
                'delivery_address' => $address?->address_line ?? $validated['delivery_address'],
                'delivery_latitude' => $deliveryLat,
                'delivery_longitude' => $deliveryLng,
                'customer_note' => $validated['customer_note'] ?? null,
                'placed_at' => now(),
            ]);

            foreach ($formatted['items'] as $line) {
                $order->items()->create([
                    'menu_item_id' => $line['menu_item_id'],
                    'menu_item_variant_id' => $line['menu_item_variant_id'],
                    'item_name' => $line['menu_item_name'],
                    'variant_name' => $line['variant_name'],
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'addon_total' => 0,
                    'line_total' => $line['line_total'],
                    'special_instructions' => $line['special_instructions'],
                ]);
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
                'amount' => $totalAmount,
                'status' => 'pending',
            ]);

            $cart->items()->delete();
            $cart->delete();

            return ['order' => $order->load(['items', 'statusHistories', 'payments'])];
        });

        if (isset($result['error'])) {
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
