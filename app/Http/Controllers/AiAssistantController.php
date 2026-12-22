<?php

namespace App\Http\Controllers;

use App\Http\Requests\AiChatRequest;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\AiSecurityEvent;
use App\Services\Ai\AiActionConfirmationService;
use App\Services\Ai\AiAssistantOrchestrator;
use App\Services\Ai\AiEscalationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use InvalidArgumentException;

class AiAssistantController extends Controller
{
    private const GUEST_COOKIE = 'huhu_ai_guest_token';

    public function __construct(
        private readonly AiAssistantOrchestrator $orchestrator,
        private readonly AiActionConfirmationService $confirmations,
        private readonly AiEscalationService $escalation,
    ) {}

    public function history(Request $request): JsonResponse
    {
        $user = $request->user();
        [$guestToken, $createdNewGuestCookie] = $this->resolveGuestToken($request, false);

        if ($user === null && $guestToken === null) {
            return response()->json([
                'enabled' => (bool) config('ai.enabled', false),
                'actor_type' => 'guest',
                'messages' => [],
            ]);
        }

        $conversation = $this->findOwnedConversation($user?->id, $guestToken);

        $messages = $conversation
            ? $conversation->messages()
                ->latest('id')
                ->limit(30)
                ->get()
                ->reverse()
                ->map(fn (AiMessage $m): array => [
                    'id' => $m->id,
                    'role' => $m->role,
                    'content' => $m->content,
                    'cards' => $m->structured_payload ?? [
                        'restaurant_cards' => [],
                        'food_cards' => [],
                        'order_cards' => [],
                        'confirmation_cards' => [],
                    ],
                    'created_at' => $m->created_at?->toIso8601String(),
                ])
                ->values()
                ->all()
            : [];

        $response = response()->json([
            'enabled' => (bool) config('ai.enabled', false),
            'actor_type' => $user !== null ? ($user->hasRole('customer') ? 'customer' : $user->role?->slug) : 'guest',
            'messages' => $messages,
        ]);

        if ($createdNewGuestCookie && $guestToken !== null) {
            $response->withCookie($this->makeGuestCookie($guestToken));
        }

        return $response;
    }

    public function chat(AiChatRequest $request): JsonResponse
    {
        $user = $request->user();
        [$guestToken, $createdNewGuestCookie] = $this->resolveGuestToken($request, $user === null);

        $conversation = $this->orchestrator->resolveConversation($request, $user, $guestToken);
        $result = $this->orchestrator->handleMessage(
            $request,
            $user,
            $conversation,
            (string) $request->validated('message')
        );

        $response = response()->json([
            'reply' => $result['reply'],
            'cards' => $result['cards'],
            'request_reference' => $result['request_reference'],
        ], $result['status']);

        if ($createdNewGuestCookie && $guestToken !== null) {
            $response->withCookie($this->makeGuestCookie($guestToken));
        }

        return $response;
    }

    public function clearHistory(Request $request): JsonResponse
    {
        $user = $request->user();
        [$guestToken] = $this->resolveGuestToken($request, false);

        if ($user !== null) {
            AiConversation::query()->where('user_id', $user->id)->delete();
        } elseif ($guestToken !== null) {
            AiConversation::query()
                ->whereNull('user_id')
                ->where('guest_token_hash', hash('sha256', $guestToken))
                ->delete();
        }

        return response()->json(['message' => 'Conversation history cleared.']);
    }

    /**
     * Prepare an explicit confirmation card when a customer clicks "Add to Cart" on a food result card.
     */
    public function prepareCartAction(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->hasRole('customer'), 403, 'Customer login required.');

        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'min:1'],
            'menu_item_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
            'variant_id' => ['nullable', 'integer', 'min:1'],
            'addon_ids' => ['nullable', 'array'],
            'addon_ids.*' => ['integer', 'min:1'],
            'special_instructions' => ['nullable', 'string', 'max:250'],
        ]);

        $conversation = $this->findOwnedConversation($user->id, null);

        try {
            $card = $this->confirmations->prepareAddToCart(
                user: $user,
                conversation: $conversation,
                branchId: (int) $validated['branch_id'],
                menuItemId: (int) $validated['menu_item_id'],
                quantity: (int) ($validated['quantity'] ?? 1),
                variantId: isset($validated['variant_id']) ? (int) $validated['variant_id'] : null,
                addonIds: $validated['addon_ids'] ?? [],
                specialInstructions: $validated['special_instructions'] ?? null,
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['confirmation_card' => $card], 201);
    }

    /**
     * Execute a previously prepared confirmation token after explicit customer confirmation.
     * Any unexpected client attempt to tamper with item/price/branch/order_id is rejected.
     */
    public function confirmAction(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        // Reject payload tampering fields explicitly so the browser cannot alter confirmed targets
        $forbiddenTamperFields = ['menu_item_id', 'restaurant_branch_id', 'branch_id', 'price', 'unit_price', 'amount', 'order_id', 'user_id'];
        foreach ($forbiddenTamperFields as $field) {
            if ($request->has($field)) {
                $this->escalation->recordSecurityEvent(
                    $request,
                    $user,
                    null,
                    AiSecurityEvent::SEVERITY_HIGH,
                    'confirmation_payload_tampering',
                    'confirmation_rejected',
                    "Rejected tampered confirmation payload containing forbidden field '{$field}'."
                );

                return response()->json([
                    'message' => 'Confirmation payload cannot be modified after creation.',
                ], 422);
            }
        }

        $validated = $request->validate([
            'token' => ['required', 'string', 'min:32', 'max:128'],
            'replace_cart' => ['sometimes', 'boolean'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);

        try {
            $result = $this->confirmations->confirmAndExecute(
                request: $request,
                user: $user,
                rawToken: $validated['token'],
                confirmReplaceCart: (bool) ($validated['replace_cart'] ?? false),
                editedSummary: $validated['description'] ?? null,
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($result['data'], $result['status']);
    }

    /**
     * @return array{0: string|null, 1: bool}
     */
    private function resolveGuestToken(Request $request, bool $createIfMissing): array
    {
        if ($request->user() !== null) {
            return [null, false];
        }

        $existing = $request->cookie(self::GUEST_COOKIE);
        if (is_string($existing) && strlen($existing) >= 32) {
            return [$existing, false];
        }

        if (! $createIfMissing) {
            return [null, false];
        }

        return [bin2hex(random_bytes(32)), true];
    }

    private function makeGuestCookie(string $token): \Symfony\Component\HttpFoundation\Cookie
    {
        return Cookie::make(
            self::GUEST_COOKIE,
            $token,
            60 * 24 * 7,
            '/',
            null,
            request()->isSecure(),
            true,
            false,
            'Lax'
        );
    }

    private function findOwnedConversation(?int $userId, ?string $guestToken): ?AiConversation
    {
        if ($userId !== null) {
            return AiConversation::query()
                ->where('user_id', $userId)
                ->latest('last_activity_at')
                ->latest('id')
                ->first();
        }

        if ($guestToken !== null) {
            return AiConversation::query()
                ->whereNull('user_id')
                ->where('guest_token_hash', hash('sha256', $guestToken))
                ->latest('id')
                ->first();
        }

        return null;
    }
}
