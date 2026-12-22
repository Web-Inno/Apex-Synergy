<?php

namespace App\Services\Ai;

use App\Models\AiConversation;
use App\Models\AiPendingAction;
use App\Models\BranchMenuItem;
use App\Models\Cart;
use App\Models\MenuItem;
use App\Models\MenuItemVariant;
use App\Models\Order;
use App\Models\RestaurantBranch;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\CartMutationService;
use App\Services\CartPricingService;
use App\Services\MenuPublicationService;
use App\Services\RestaurantMarketplaceEligibilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AiActionConfirmationService
{
    public function __construct(
        private readonly RestaurantMarketplaceEligibilityService $eligibility,
        private readonly MenuPublicationService $publication,
        private readonly CartPricingService $cartPricing,
        private readonly CartMutationService $cartMutation,
        private readonly AiEscalationService $escalation,
    ) {}

    /**
     * Prepare a signed, short-lived, customer-bound Add-to-Cart confirmation card.
     * Validates real item, branch eligibility, effective price, variants, addons, and branch-switch rule.
     *
     * @param  list<int>  $addonIds
     * @return array<string, mixed>
     */
    public function prepareAddToCart(
        User $user,
        ?AiConversation $conversation,
        int $branchId,
        int $menuItemId,
        int $quantity = 1,
        ?int $variantId = null,
        array $addonIds = [],
        ?string $specialInstructions = null,
    ): array {
        if (! $user->hasRole('customer')) {
            throw new InvalidArgumentException('Only customer accounts can add items to a cart.');
        }

        $quantity = max(1, min(99, $quantity));

        $branch = RestaurantBranch::query()->with('restaurantProfile')->find($branchId);
        if (! $branch || ! $branch->restaurantProfile || ! $this->eligibility->canAcceptOrders($branch->restaurantProfile, $branch)) {
            throw new InvalidArgumentException('This restaurant branch is currently unavailable for ordering.');
        }

        $item = MenuItem::query()->with(['variants', 'addonGroups.addons'])->find($menuItemId);
        if (! $item || $item->restaurant_profile_id !== $branch->restaurant_profile_id) {
            throw new InvalidArgumentException('The selected menu item does not belong to this branch.');
        }

        if (! $this->publication->isItemPubliclyOrderable($item, $branch->restaurantProfile)) {
            throw new InvalidArgumentException('This menu item is not currently available for ordering.');
        }

        $override = BranchMenuItem::query()
            ->where('restaurant_branch_id', $branch->id)
            ->where('menu_item_id', $item->id)
            ->first();

        $available = $override ? ($item->is_available && $override->is_available) : $item->is_available;
        if (! $available) {
            throw new InvalidArgumentException('This menu item is currently sold out at this branch.');
        }

        $variant = null;
        if ($variantId !== null) {
            $variant = MenuItemVariant::query()->find($variantId);
            if (! $variant || $variant->menu_item_id !== $item->id || ! $variant->is_available) {
                throw new InvalidArgumentException('The selected variant is invalid or unavailable.');
            }
        }

        $selectedAddonIds = collect($addonIds)->map(fn ($id) => (int) $id)->unique()->sort()->values();
        $allowedAddons = $item->addonGroups->flatMap(fn ($g) => $g->addons)->keyBy('id');
        $addonUnitTotal = 0.0;
        $addonNames = [];

        foreach ($selectedAddonIds as $aid) {
            $addon = $allowedAddons->get($aid);
            if (! $addon || ! $addon->is_available) {
                throw new InvalidArgumentException('One or more selected addons are invalid or unavailable.');
            }
            $addonUnitTotal += (float) $addon->price;
            $addonNames[] = $addon->name;
        }

        foreach ($item->addonGroups as $group) {
            $groupAddonIds = $group->addons->pluck('id')->all();
            $selectedInGroup = $selectedAddonIds->filter(fn ($id) => in_array($id, $groupAddonIds, true))->count();
            if ($group->min_selections > 0 && $selectedInGroup < $group->min_selections) {
                throw new InvalidArgumentException("Please choose at least {$group->min_selections} option(s) for {$group->name} on the restaurant menu page.");
            }
            if ($group->max_selections > 0 && $selectedInGroup > $group->max_selections) {
                throw new InvalidArgumentException("You may choose at most {$group->max_selections} option(s) for {$group->name}.");
            }
        }

        $unitPrice = $this->cartPricing->resolveUnitPrice($item, $variant, $override);
        $lineTotal = round(($unitPrice + $addonUnitTotal) * $quantity, 2);

        $existingCart = Cart::query()->with('branch:id,name')->where('user_id', $user->id)->first();
        $requiresCartReplace = $existingCart !== null && $existingCart->restaurant_branch_id !== $branch->id;

        $payload = [
            'restaurant_branch_id' => $branch->id,
            'menu_item_id' => $item->id,
            'menu_item_variant_id' => $variant?->id,
            'addon_ids' => $selectedAddonIds->all(),
            'quantity' => $quantity,
            'special_instructions' => $specialInstructions ? Str::limit(trim($specialInstructions), 250, '') : null,
            'requires_cart_replace' => $requiresCartReplace,
            'expected_unit_price' => $unitPrice,
            'expected_line_total' => $lineTotal,
        ];

        $summary = sprintf(
            'Add %d x %s%s from %s (%s MMK)',
            $quantity,
            $item->name,
            $variant ? " ({$variant->name})" : '',
            $branch->name,
            number_format($lineTotal, 0)
        );

        [$rawToken, $action] = $this->createPendingAction(
            $user,
            $conversation,
            AiPendingAction::TYPE_ADD_TO_CART,
            $payload,
            $summary
        );

        return [
            'type' => AiPendingAction::TYPE_ADD_TO_CART,
            'token' => $rawToken,
            'expires_at' => $action->expires_at->toIso8601String(),
            'summary' => $summary,
            'item_name' => $item->name,
            'item_image' => $item->image_url,
            'variant_name' => $variant?->name,
            'addon_names' => $addonNames,
            'restaurant_name' => $branch->restaurantProfile->name,
            'branch_name' => $branch->name,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'line_total' => $lineTotal,
            'requires_cart_replace' => $requiresCartReplace,
            'existing_cart_branch_name' => $requiresCartReplace ? $existingCart?->branch?->name : null,
        ];
    }

    /**
     * Prepare a signed, customer-bound Support Ticket confirmation card.
     * Enforces order ownership BEFORE preparing the card.
     *
     * @return array<string, mixed>
     */
    public function prepareSupportTicket(
        User $user,
        ?AiConversation $conversation,
        string $subject,
        string $description,
        ?int $orderId = null,
        string $priority = 'normal',
    ): array {
        $priority = in_array($priority, ['low', 'normal', 'high', 'urgent'], true) ? $priority : 'normal';
        $orderNumber = null;

        if ($orderId !== null) {
            $order = Order::query()
                ->whereKey($orderId)
                ->where('customer_id', $user->id)
                ->first();

            if (! $order) {
                throw new InvalidArgumentException('You can only link a support ticket to one of your own orders.');
            }

            $orderNumber = $order->order_number;
        }

        $cleanSubject = Str::limit(trim($subject), 200, '');
        $cleanDescription = Str::limit(trim($description), 1500, '');

        if ($cleanSubject === '' || $cleanDescription === '') {
            throw new InvalidArgumentException('Support ticket requires both a subject and issue description.');
        }

        $payload = [
            'order_id' => $orderId,
            'order_number' => $orderNumber,
            'subject' => $cleanSubject,
            'description' => $cleanDescription,
            'priority' => $priority,
        ];

        $summary = $orderNumber
            ? "Support ticket for Order {$orderNumber}: {$cleanSubject}"
            : "Support ticket: {$cleanSubject}";

        [$rawToken, $action] = $this->createPendingAction(
            $user,
            $conversation,
            AiPendingAction::TYPE_CREATE_SUPPORT_TICKET,
            $payload,
            $summary
        );

        return [
            'type' => AiPendingAction::TYPE_CREATE_SUPPORT_TICKET,
            'token' => $rawToken,
            'expires_at' => $action->expires_at->toIso8601String(),
            'summary' => $summary,
            'subject' => $cleanSubject,
            'description' => $cleanDescription,
            'order_id' => $orderId,
            'order_number' => $orderNumber,
            'priority' => $priority,
        ];
    }

    /**
     * Execute a customer-confirmed action atomically, preventing replay, expiry, cross-user use,
     * and client-side payload tampering.
     *
     * @return array{status: int, data: array<string, mixed>}
     */
    public function confirmAndExecute(
        Request $request,
        User $user,
        string $rawToken,
        bool $confirmReplaceCart = false,
        ?string $editedSummary = null,
    ): array {
        $tokenHash = hash('sha256', $rawToken);

        $action = DB::transaction(function () use ($tokenHash, $user) {
            $locked = AiPendingAction::query()
                ->where('token_hash', $tokenHash)
                ->lockForUpdate()
                ->first();

            if (! $locked) {
                throw new InvalidArgumentException('Confirmation token is invalid.');
            }

            if ($locked->user_id !== $user->id) {
                throw new InvalidArgumentException('You are not authorized to confirm this action.');
            }

            if ($locked->isConsumed()) {
                throw new InvalidArgumentException('This confirmation has already been used.');
            }

            if ($locked->isExpired()) {
                throw new InvalidArgumentException('This confirmation has expired. Please request the action again.');
            }

            // Mark consumed immediately inside transaction to prevent concurrent replay
            $locked->forceFill([
                'confirmed_at' => now(),
                'consumed_at' => now(),
            ])->save();

            return $locked;
        });

        if ($action->action_type === AiPendingAction::TYPE_ADD_TO_CART) {
            return $this->executeAddToCart($request, $user, $action, $confirmReplaceCart);
        }

        if ($action->action_type === AiPendingAction::TYPE_CREATE_SUPPORT_TICKET) {
            return $this->executeSupportTicket($user, $action, $editedSummary);
        }

        throw new InvalidArgumentException('Unsupported confirmation action.');
    }

    /**
     * @return array{status: int, data: array<string, mixed>}
     */
    private function executeAddToCart(
        Request $request,
        User $user,
        AiPendingAction $action,
        bool $confirmReplaceCart
    ): array {
        if (! $user->hasRole('customer')) {
            return ['status' => 403, 'data' => ['message' => 'Only customers can modify a cart.']];
        }

        $payload = $action->payload;
        $needsReplace = (bool) ($payload['requires_cart_replace'] ?? false);

        if ($needsReplace && ! $confirmReplaceCart) {
            // Re-open action for explicit replace confirmation without silently replacing cart
            $action->forceFill(['consumed_at' => null])->save();

            return [
                'status' => 409,
                'data' => [
                    'message' => 'Your cart contains items from another branch. Please explicitly confirm replacing your cart.',
                    'requires_cart_replace' => true,
                ],
            ];
        }

        // Delegate directly to shared CartMutationService using immutable server-stored payload
        $result = $this->cartMutation->addItem(
            user: $user,
            branchId: (int) $payload['restaurant_branch_id'],
            menuItemId: (int) $payload['menu_item_id'],
            quantity: (int) $payload['quantity'],
            variantId: isset($payload['menu_item_variant_id']) ? (int) $payload['menu_item_variant_id'] : null,
            addonIds: is_array($payload['addon_ids'] ?? null) ? $payload['addon_ids'] : [],
            specialInstructions: $payload['special_instructions'] ?? null,
            replaceCart: $confirmReplaceCart,
        );

        $status = $result['status'];
        $body = $result['body'];

        if ($status === 409) {
            // Cart changed between prepare & confirm -> require explicit replace confirmation
            $action->forceFill([
                'consumed_at' => null,
                'payload' => [...$payload, 'requires_cart_replace' => true],
            ])->save();

            return [
                'status' => 409,
                'data' => [
                    'message' => $body['message'] ?? 'Your cart contains items from another branch. Confirm to replace your cart.',
                    'requires_cart_replace' => true,
                ],
            ];
        }

        if ($status >= 400) {
            return [
                'status' => $status,
                'data' => [
                    'message' => $body['message'] ?? 'Could not add item to cart.',
                ],
            ];
        }

        return [
            'status' => 200,
            'data' => [
                'action_type' => AiPendingAction::TYPE_ADD_TO_CART,
                'message' => 'Added to your HuHu cart.',
                'cart' => $body,
                'checkout_url' => route('customer.orders.create'),
                'cart_url' => route('customer.cart.index'),
            ],
        ];
    }

    /**
     * @return array{status: int, data: array<string, mixed>}
     */
    private function executeSupportTicket(
        User $user,
        AiPendingAction $action,
        ?string $editedSummary
    ): array {
        $payload = $action->payload;
        $orderId = $payload['order_id'] ?? null;

        if ($orderId !== null) {
            $ownsOrder = Order::query()
                ->whereKey($orderId)
                ->where('customer_id', $user->id)
                ->exists();

            if (! $ownsOrder) {
                return [
                    'status' => 403,
                    'data' => ['message' => 'You can only link support tickets to your own orders.'],
                ];
            }
        }

        $description = $editedSummary !== null && trim($editedSummary) !== ''
            ? Str::limit(trim($editedSummary), 2000, '')
            : (string) ($payload['description'] ?? '');

        try {
            $ticket = SupportTicket::create([
                'user_id' => $user->id,
                'order_id' => $orderId,
                'subject' => (string) ($payload['subject'] ?? 'HuHu Customer Support Request'),
                'description' => $description,
                'priority' => (string) ($payload['priority'] ?? 'normal'),
                'status' => 'open',
            ]);
        } catch (\Throwable $e) {
            return [
                'status' => 500,
                'data' => [
                    'message' => 'We could not save your support ticket right now. Please try again or contact HuHu support directly.',
                ],
            ];
        }

        $this->escalation->notifySupportTicketCreated($ticket);

        return [
            'status' => 201,
            'data' => [
                'action_type' => AiPendingAction::TYPE_CREATE_SUPPORT_TICKET,
                'message' => "Support ticket #{$ticket->id} has been created and sent to the HuHu support team.",
                'ticket' => [
                    'id' => $ticket->id,
                    'subject' => $ticket->subject,
                    'priority' => $ticket->priority,
                    'status' => $ticket->status,
                    'order_id' => $ticket->order_id,
                    'created_at' => $ticket->created_at?->toIso8601String(),
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{0: string, 1: AiPendingAction}
     */
    private function createPendingAction(
        User $user,
        ?AiConversation $conversation,
        string $actionType,
        array $payload,
        string $summary,
    ): array {
        $rawToken = bin2hex(random_bytes(32));
        $ttlMinutes = max(2, (int) config('ai.pending_action_ttl_minutes', 10));

        $action = AiPendingAction::create([
            'token_hash' => hash('sha256', $rawToken),
            'user_id' => $user->id,
            'ai_conversation_id' => $conversation?->id,
            'action_type' => $actionType,
            'payload' => $payload,
            'summary' => Str::limit($summary, 480),
            'expires_at' => now()->addMinutes($ttlMinutes),
        ]);

        return [$rawToken, $action];
    }
}
