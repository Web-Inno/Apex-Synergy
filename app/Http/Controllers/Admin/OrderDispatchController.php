<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Models\DeliveryPartnerProfile;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderDispatchController extends Controller
{
    public function assignDelivery(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'delivery_partner_id' => ['required', 'integer', 'exists:delivery_partner_profiles,id'],
        ]);

        if ($order->delivery()->exists()) {
            return response()->json([
                'message' => 'A delivery partner is already assigned to this order.',
            ], 422);
        }

        $partner = DeliveryPartnerProfile::query()->findOrFail($validated['delivery_partner_id']);

        if (! $partner->isApproved()) {
            return response()->json([
                'message' => 'The selected delivery partner is not approved.',
            ], 422);
        }

        $cashToCollect = $order->payment_method === 'cash_on_delivery'
            ? (float) $order->total_amount
            : 0.00;

        $delivery = Delivery::create([
            'order_id' => $order->id,
            'tracking_token' => 'TRK-'.Str::upper(Str::random(24)),
            'delivery_partner_id' => $partner->id,
            'assigned_by' => $request->user()->id,
            'status' => 'assigned',
            'delivery_earning' => $order->delivery_fee,
            'cash_collected' => $cashToCollect,
            'assigned_at' => now(),
        ]);

        return response()->json(['data' => $delivery], 201);
    }

    public function updatePaymentStatus(Request $request, Payment $payment, OrderStatusService $statusService): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['paid', 'failed', 'partially_refunded', 'refunded'])],
            'transaction_reference' => ['nullable', 'string', 'max:150'],
        ]);

        $updated = DB::transaction(function () use ($request, $payment, $validated, $statusService) {
            $payment->forceFill([
                'status' => $validated['status'],
                'transaction_reference' => $validated['transaction_reference'] ?? $payment->transaction_reference,
                'verified_by' => $request->user()->id,
                'paid_at' => $validated['status'] === 'paid' ? now() : $payment->paid_at,
            ])->save();

            $order = $payment->order;
            $order->forceFill([
                'payment_status' => $validated['status'] === 'paid' ? 'paid' : $validated['status'],
            ])->save();

            if ($validated['status'] === 'paid' && $order->order_status === 'delivered') {
                $statusService->transition($order->refresh(), 'completed', $request->user(), 'Payment verified and delivered order completed.');
            }

            return $payment->refresh()->load('order');
        });

        return response()->json(['data' => $updated]);
    }
}
