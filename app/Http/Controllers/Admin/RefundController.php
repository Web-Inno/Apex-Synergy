<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RefundController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Refund::query()->with('payment.order:id,order_number')->latest()->get(),
        ]);
    }

    public function store(Request $request, Payment $payment): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        if ((float) $validated['amount'] > (float) $payment->amount) {
            return response()->json([
                'message' => 'Refund amount cannot exceed the payment amount.',
            ], 422);
        }

        $refund = Refund::create([
            'payment_id' => $payment->id,
            'amount' => $validated['amount'],
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        return response()->json(['data' => $refund], 201);
    }

    public function process(Request $request, Refund $refund): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['approved', 'processed', 'rejected'])],
        ]);

        $updated = DB::transaction(function () use ($request, $refund, $validated) {
            $oldStatus = $refund->status;

            $refund->forceFill([
                'status' => $validated['status'],
                'processed_by' => $request->user()->id,
                'processed_at' => in_array($validated['status'], ['processed', 'rejected'], true) ? now() : null,
            ])->save();

            if ($validated['status'] === 'processed') {
                $payment = $refund->payment;
                $totalRefunded = (float) Refund::query()
                    ->where('payment_id', $payment->id)
                    ->where('status', 'processed')
                    ->sum('amount');
                $newPaymentStatus = $totalRefunded >= (float) $payment->amount ? 'refunded' : 'partially_refunded';

                $payment->forceFill(['status' => $newPaymentStatus])->save();
                $payment->order->forceFill(['payment_status' => $newPaymentStatus])->save();
            }

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'refund.'.$validated['status'],
                'module' => 'payments',
                'auditable_type' => Refund::class,
                'auditable_id' => $refund->id,
                'old_values' => ['status' => $oldStatus],
                'new_values' => ['status' => $validated['status']],
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);

            return $refund->refresh();
        });

        return response()->json(['data' => $updated]);
    }
}
