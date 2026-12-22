<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\RestaurantProfile;
use App\Services\DeliveryDispatchService;
use App\Services\OrderStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class RestaurantOrderController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.restaurants.orders.index');
        }

        $profile = $this->resolveProfile($request);
        $branchIds = $profile->branches()->pluck('id');

        $orders = Order::query()
            ->whereIn('restaurant_branch_id', $branchIds)
            ->with(['branch:id,name', 'items', 'delivery:id,order_id,status'])
            ->latest('placed_at')
            ->get();

        return response()->json(['data' => $orders]);
    }

    public function updateStatus(
        Request $request,
        Order $order,
        OrderStatusService $statusService,
        DeliveryDispatchService $dispatchService
    ): JsonResponse {
        $profile = $this->resolveProfile($request);
        $branchBelongsToOwner = $profile->branches()->whereKey($order->restaurant_branch_id)->exists();

        abort_unless($branchBelongsToOwner, 403);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['accepted', 'rejected', 'preparing', 'ready_for_pickup', 'cancelled'])],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = $statusService->transition(
                $order,
                $validated['status'],
                $request->user(),
                $validated['remarks'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $offers = $validated['status'] === 'ready_for_pickup'
            ? $dispatchService->dispatchForOrder($updated)
            : collect();

        if (in_array($validated['status'], ['rejected', 'cancelled'], true)) {
            $defaultReason = $validated['status'] === 'rejected'
                ? 'Rejected by restaurant.'
                : 'Cancelled by restaurant.';

            $dispatchService->cancelDispatchForOrder(
                $updated,
                $request->user(),
                $validated['remarks'] ?? $defaultReason,
                true
            );
        }

        return response()->json([
            'data' => $updated->refresh()->load('delivery:id,order_id,status'),
            'dispatch' => $validated['status'] === 'ready_for_pickup'
                ? ['offers_sent' => $offers->count()]
                : null,
        ]);
    }

    private function resolveProfile(Request $request): RestaurantProfile
    {
        $profile = $request->user()?->restaurantProfile;
        abort_if(! $profile, 404, 'Restaurant profile not found.');

        return $profile;
    }
}
